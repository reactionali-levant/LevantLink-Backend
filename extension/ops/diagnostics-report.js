/*
 * «تشخيص الحساب» — one read-only pass that answers "is this account's service
 * actually working, and if not, why?", for Hermes and for a person.
 *
 * ## Why this exists beside «تقرير الجرد»
 *
 * The inventory report lists what an account HAS. This report judges what
 * Starlink is DOING to it right now, and that answer does not live in one
 * field. A line can read `subscription.active: true` while Starlink's network
 * is holding the dish back, while a travel allowance has run out, or while a
 * registration is still required — three different conditions, from three
 * different reads, that "Active" hides. Observed live (2026-10-28):
 *   - M1951: subscription active, registration Completed, yet the dish alert
 *     is `disabled_account_disabled` (95) — a contradiction inside Starlink's
 *     own data that needs a person.
 *   - 1359: a roam restriction ENFORCED (`ViolatingRoamRestriction`, 54/30
 *     days, `disablement_reason: 1`), subscription still "active"; the device
 *     telemetry was 72 hours stale.
 *   - 1358: a roam restriction only APPROACHING (`PendingRoamRestriction`,
 *     10 of 30 days left), the service working.
 *
 * So this report keeps every condition as its own finding, with its own
 * evidence, and never collapses them into a single status. An "active"
 * subscription never conceals a current disabling condition.
 *
 * ## Everything the extension can read about the account (0.26.0)
 *
 * The owner (2026-11-22): pressing «تشخيص الحساب» must bring every fact the
 * extension is able to read, because it is Hermes's main read and a fact left
 * out is a question Hermes cannot answer. So beside the verdict's own sources
 * (the line list and each line, roam, obligations, suspensions, telemetry) it
 * now carries every other read some surface of this extension already makes —
 * the panel, the inventory report, the reactivation dialog: the billing cycle,
 * what is owed, whether a payment method is on file, recent payments, the
 * account's name and data-sharing setting, Starlink's outage notices, the
 * account's users and their roles, the signed-in profile, the order count and
 * the support tickets; and per line its nickname and service address, the
 * device identity (UT, dish serial, KIT), the line's one state
 * (OPS_LINE_STATE), what Starlink lets be done next, the cycle's usage and
 * priority data with the cycle history, the subscription and data-pool
 * evidence the inventory derives, the router readings and the reactivation
 * demand surcharge. No read is new to the extension; each goes through a door
 * ops.js already had.
 *
 * Each of those sections carries its OWN status (ok / empty / unreadable /
 * error / unavailable / not_collected). They are evidence, not the verdict:
 * none enters `sources`, so a failed usage read says so in its section and
 * never turns a diagnosis whose verdict sources all read into `partial`.
 *
 * ## What it carries of LEVANT: nothing
 *
 * No LEVANT hierarchy name — Classification, Entity, «الجهة الفرعية»
 * (Distribution Place) — may reach Hermes until those names are encoded
 * (owner, 2026-11-22): what Hermes reads goes to its model provider. The
 * diagnosis holds that by construction: it asks LEVANT nothing. ops.js hands
 * it Starlink reads only (the package test holds the action to that), so no
 * LEVANT record can enter it.
 *
 * Starlink's own data is carried whole, the text people typed into Starlink
 * included: the account's registered name, the line's nickname and display
 * name, the service address, the signed-in profile's name, email and phone,
 * and each ticket's subject, description and latest comment. (A first reading
 * of the owner's rule left those out; the owner corrected it the same day —
 * the rule is LEVANT's hierarchy, not Starlink's data.) Payment and card details stay
 * as the shared parsers narrow them for every surface: a payment method is
 * PRESENT or not, a payment row has no payer and no card.
 *
 * ## Read-only and pure
 *
 * This builder is handed read functions and the shaped parsers; it never
 * fetches, names a verb, reaches a browser-extension API, or writes anything.
 * Everything that touches the network stays in ops.js, through its read-only
 * door set (the GETs and the one telemetry cache query the panel already
 * uses). The classification is pure and is exported on its own so the three
 * observed cases can be regression-tested from fixtures.
 *
 * Executed under Node by `tests/Support/ops-diagnostics.mjs`.
 */
(() => {
  const REPORT_VERSION = 1;

  // How old a device telemetry reading may be before it is "the last we heard",
  // not "now". 1359's dish had not reported for 72 hours; presenting that as a
  // current fact would be a lie. Six hours matches the inventory report's own
  // staleness thinking.
  const TELEMETRY_FRESH_MS = 6 * 60 * 60 * 1000;

  // Starlink's own `disabled_*` dish-alert family means the network is holding
  // the dish back now. `data_overage_rate_limited` is NOT in it: it only slows
  // the line. Matched by the name prefix the telemetry answer carries.
  const isDisablingAlertKey = (key) => typeof key === 'string' && /^disabled_/.test(key);

  // The line's one state (OPS_LINE_STATE) as a finding. Before 0.26.0 a line
  // Starlink reported ended (`active: false`) or paused, with no disablement
  // reason and no fresh dish alert, read `operational` — a diagnosis that
  // called a line with no service working. `active` is no finding at all.
  const LINE_STATE_FINDING = Object.freeze({
    inactive: { kind: 'service_line_inactive', effect: 'disabling_now' },
    paused: { kind: 'service_paused', effect: 'disabling_now' },
    suspended: { kind: 'service_suspended', effect: 'disabling_now' },
    standby: { kind: 'service_standby', effect: 'restricting_now' },
    standby_pending: { kind: 'service_standby_pending', effect: 'upcoming' },
    unknown: { kind: 'service_state_unknown', effect: 'unknown' },
  });

  // Bounds — the report is finite whatever the account holds.
  const MAX_PAYMENTS = 10;
  const MAX_USERS = 20;
  const MAX_USAGE_CYCLES = 12;
  const MAX_LIST = 10;
  const MAX_NAME = 255;
  const MAX_LINE_NAME = 120;

  // The effect an account's service is under, worst-first. A finding never
  // lowers another: the strongest effect wins for the summary, every finding
  // is kept.
  const EFFECT_RANK = Object.freeze({ disabling_now: 4, restricting_now: 3, upcoming: 2, unknown: 1, operational: 0 });
  const worst = (effects) => effects.reduce((a, b) => (EFFECT_RANK[b] > EFFECT_RANK[a] ? b : a), 'operational');

  const isObject = (v) => v !== null && typeof v === 'object' && !Array.isArray(v);
  const content = (payload) => (isObject(payload) && 'content' in payload ? payload.content : undefined);
  // Text as Starlink holds it, trimmed and bounded; absent or blank is null.
  const bounded = (v, max) => (typeof v === 'string' && v.trim() !== '' ? v.trim().slice(0, max) : null);

  /** A source's status from a thrown read error — never its message (a URL can carry a token). */
  function statusFromError(error) {
    const message = String((error && error.message) || '');
    if (/^HTTP (4\d\d|5\d\d)$/.test(message)) return 'error';
    return 'unavailable';
  }

  // Account identity, exactly as the inventory report binds it (same strings).
  const accountEquals = (a, b) => typeof a === 'string' && typeof b === 'string' && a === b && a !== '';
  const foreignOwner = (ref, pinned) => typeof ref === 'string' && ref.trim() !== '' && ref !== pinned;
  const bad = (status) => status === 'error' || status === 'unavailable' || status === 'unreadable';
  // `listServiceLines` reports `ok:false` with a reason from `readErrorReason`
  // (`http_4xx`/`http_5xx`/`network`/`unreadable`); map it to a source status.
  const discoveryStatus = (reason) => (/^http_[45]/.test(String(reason)) ? 'error' : 'unavailable');

  // ---- classification (pure) -----------------------------------------------

  /**
   * Turns the collected, already-parsed facts into a flat list of findings and
   * a per-line effect. Each finding is {kind, scope, …location, effect,
   * confirmed, evidence:[{source, field, value}]}. Nothing here reads the
   * network or invents a field.
   *
   * @param {{account:{number:string|null}, obligations:object[]|null,
   *   suspensions:object[]|null, outages:object[]|undefined,
   *   service_lines:object[], now:number}} input
   * @returns {{conditions:object[], line_effects:object, account_effect:string}}
   */
  function classify(input) {
    const now = typeof input.now === 'number' ? input.now : Date.now();
    const conditions = [];
    const push = (c) => { conditions.push(c); return c; };

    // ---- account-wide: suspensions. Each category Starlink names is its own
    // finding; billing/kyc/manual/loa disable the whole account.
    const suspensions = Array.isArray(input.suspensions) ? input.suspensions : [];
    for (const s of suspensions) {
      push({
        kind: 'account_suspension', scope: 'account',
        suspension_kind: s.kind, suspension_code: s.code,
        effect: 'disabling_now', confirmed: true,
        evidence: [{ source: 'suspensions', field: s.kind === 'text' ? 'text' : 'category', value: s.kind === 'text' ? s.text : s.code }],
      });
    }
    const accountSuspended = suspensions.length > 0;

    // ---- account-wide: registration obligations. Completed rows are KEPT
    // (they explain, or fail to explain, a device the network is disabling).
    const obligations = Array.isArray(input.obligations) ? input.obligations : [];
    let anyRegistrationRestricting = false;
    const registrationAllDone = obligations.length > 0 && obligations.every((o) => o.done && !o.restricted);
    for (const o of obligations) {
      if (o.done && !o.restricted) {
        push({
          kind: 'registration_complete', scope: 'account',
          registration_type: o.type, region: o.region, effect: 'operational', confirmed: true,
          evidence: [{ source: 'obligations', field: 'verificationState', value: o.state }],
        });
      } else {
        anyRegistrationRestricting = anyRegistrationRestricting || o.restricted;
        push({
          kind: 'registration_incomplete', scope: 'account',
          registration_type: o.type, region: o.region, state: o.state, deadline: o.deadline, restricting: o.restricted,
          effect: o.restricted ? 'restricting_now' : 'upcoming', confirmed: true,
          evidence: [
            { source: 'obligations', field: 'verificationState', value: o.state },
            { source: 'obligations', field: 'isRestricted', value: o.restricted },
          ],
        });
      }
    }

    // ---- per service line.
    const lineEffects = {};
    for (const line of input.service_lines) {
      const sl = line.service_line_number;
      const effects = accountSuspended ? ['disabling_now'] : [];
      const sub = line.subscription || {};
      const roam = line.roam || null;

      // The travel/roam restriction: enforced vs approaching, from Starlink's
      // own enum and its disablement flag — never from the word alone.
      if (roam) {
        const violating = typeof roam.result === 'string' && /violat/i.test(roam.result);
        const pending = typeof roam.result === 'string' && /pending/i.test(roam.result);
        const held = Number.isInteger(roam.disablement_reason);
        if (violating || held) {
          effects.push('restricting_now');
          push({
            kind: 'travel_allowance_exhausted', scope: 'service_line', service_line_number: sl,
            region: roam.region, days_used: roam.days_used, allowance_days: roam.allowance_days, days_remaining: roam.days_remaining,
            effect: 'restricting_now', confirmed: true,
            evidence: [
              { source: `roam:${sl}`, field: 'result', value: roam.result },
              ...(held ? [{ source: `roam:${sl}`, field: 'disablement_reason', value: roam.disablement_reason }] : []),
            ],
          });
        } else if (pending) {
          effects.push('upcoming');
          push({
            kind: 'travel_restriction_upcoming', scope: 'service_line', service_line_number: sl,
            region: roam.region, days_used: roam.days_used, allowance_days: roam.allowance_days, days_remaining: roam.days_remaining,
            check_again_in_days: roam.check_again_in_days,
            effect: 'upcoming', confirmed: true,
            evidence: [
              { source: `roam:${sl}`, field: 'result', value: roam.result },
              { source: `roam:${sl}`, field: 'notification_type', value: roam.notification_type },
            ],
          });
        }
      }

      // The line's own state — only when the line itself was read
      // (`line_state` is null otherwise, and the unreadable source already
      // leaves the line unknown).
      const stateFinding = typeof line.line_state === 'string' ? LINE_STATE_FINDING[line.line_state] : undefined;
      if (stateFinding) {
        effects.push(stateFinding.effect);
        push({
          kind: stateFinding.kind, scope: 'service_line', service_line_number: sl,
          line_state: line.line_state, effect: stateFinding.effect, confirmed: true,
          evidence: [{ source: `line:${sl}`, field: 'subscription', value: line.line_state }],
        });
      }

      // The subscription's own disablement flag, independent of roam.
      if (Number.isInteger(sub.disablement_reason)) {
        effects.push('disabling_now');
        push({
          kind: 'subscription_disabled', scope: 'service_line', service_line_number: sl,
          disablement_reason: sub.disablement_reason, effect: 'disabling_now', confirmed: true,
          evidence: [{ source: `line:${sl}`, field: 'subscription.disablementReason', value: sub.disablement_reason }],
        });
      }

      // A scheduled end in the future: the service is ending, not ended.
      if (sub.active === true && typeof sub.end_date === 'string') {
        const endMs = Date.parse(sub.end_date);
        if (Number.isFinite(endMs) && endMs > now) {
          effects.push('upcoming');
          push({
            kind: 'service_ending', scope: 'service_line', service_line_number: sl,
            end_date: sub.end_date, effect: 'upcoming', confirmed: true,
            evidence: [{ source: `line:${sl}`, field: 'subscription.endDate', value: sub.end_date }],
          });
        }
      }

      // The devices: a `disabled_*` dish alert means the network is holding the
      // dish — but only a FRESH reading can establish that it is disabled NOW.
      // A stale or undated reading keeps the alert visible as uncertain
      // evidence and never drives the aggregate to a confirmed disabling state.
      for (const dev of line.devices || []) {
        const dish = dev.dish || null;
        if (!dish) continue;
        const keys = Array.isArray(dish.alertKeys) ? dish.alertKeys : [];
        const disabling = keys.filter(isDisablingAlertKey);
        const reportedMs = dish.reportedAt ? Date.parse(dish.reportedAt) : NaN;
        const ageMs = Number.isFinite(reportedMs) ? now - reportedMs : null;
        // Fresh only when the reading is DATED and recent; a missing or invalid
        // timestamp is "not fresh", never treated as current.
        const fresh = ageMs !== null && ageMs <= TELEMETRY_FRESH_MS;
        for (const key of disabling) {
          effects.push(fresh ? 'disabling_now' : 'unknown');
          push({
            kind: 'device_reports_disabled', scope: 'device', service_line_number: sl, device_id: dev.device_id,
            alert: key, effect: fresh ? 'disabling_now' : 'unknown', confirmed: fresh,
            evidence: [{ source: `telemetry:${dev.device_id}`, field: 'ActiveAlerts', value: key }],
          });
        }
        // Starlink's own `data_overage_rate_limited` alert: the line works, but
        // slowly — out of priority data. Not a disabling alert; a restriction,
        // and like every alert it is current only on a fresh reading.
        if (dish.rate_limited === true) {
          effects.push(fresh ? 'restricting_now' : 'unknown');
          push({
            kind: 'data_rate_limited', scope: 'device', service_line_number: sl, device_id: dev.device_id,
            effect: fresh ? 'restricting_now' : 'unknown', confirmed: fresh,
            evidence: [{ source: `telemetry:${dev.device_id}`, field: 'ActiveAlerts', value: 'data_overage_rate_limited' }],
          });
        }
        // A dish that is not fresh: the uncertainty is recorded. It drags the
        // line's effect to unknown only when it is caveating an alert — a
        // healthy line with a merely old reading stays operational.
        if (!fresh) {
          if (disabling.length || dish.rate_limited === true) effects.push('unknown');
          push({
            kind: 'telemetry_stale', scope: 'device', service_line_number: sl, device_id: dev.device_id,
            hours: ageMs !== null ? Math.round(ageMs / 36e5) : null, reported_at: dish.reportedAt || null,
            effect: 'unknown', confirmed: true,
            evidence: [{ source: `telemetry:${dev.device_id}`, field: 'reportedAt', value: dish.reportedAt || null }],
          });
        }
      }

      // Any source this line needed and could not read leaves its effect
      // unknown, never "operational".
      if ((line.unreadable_sources || []).length) effects.push('unknown');

      lineEffects[sl] = worst(effects.length ? effects : ['operational']);
    }

    // ---- the contradiction a person must see (M1951): the network reports the
    // account itself disabled (`disabled_account_disabled`, alert 95 — whose
    // Starlink banner is the Travel-Registration text) while every registration
    // is Completed and nothing suspends the account. It is SPECIFIC to that
    // alert: a `disabled_no_active_service_line` or a blocked-country disable is
    // not a registration contradiction and must not be labelled one.
    const accountDisabledConfirmed = conditions.some((c) => c.kind === 'device_reports_disabled' && c.alert === 'disabled_account_disabled' && c.confirmed);
    if (accountDisabledConfirmed && registrationAllDone && !accountSuspended && !anyRegistrationRestricting) {
      push({
        kind: 'disabled_despite_complete_registration', scope: 'account',
        effect: 'review', confirmed: true,
        evidence: [
          { source: 'telemetry', field: 'ActiveAlerts', value: 'disabled_account_disabled' },
          { source: 'obligations', field: 'verificationState', value: 'Completed' },
        ],
      });
    }

    // Starlink's own outage notices for the account: a person (or Hermes) must
    // look, but a notice alone does not say THIS service is down — `review`,
    // like the contradiction above, never moves the summary.
    const outages = Array.isArray(input.outages) ? input.outages : [];
    if (outages.length) {
      push({
        kind: 'provider_outage_notice', scope: 'account', notices: outages.length,
        effect: 'review', confirmed: true,
        evidence: [{ source: 'outages', field: 'outages', value: outages.length }],
      });
    }

    let accountEffect = accountSuspended ? 'disabling_now'
      : worst(Object.values(lineEffects).concat(obligations.length ? [anyRegistrationRestricting ? 'restricting_now' : 'operational'] : []));
    // Missing essential account-level evidence cannot read as "healthy": if a
    // source that could hide a problem (obligations, suspensions, the service
    // line discovery) was unreadable, an otherwise-clean summary is unknown,
    // never operational. A worse KNOWN effect still stands.
    if (input.evidence_incomplete && EFFECT_RANK[accountEffect] <= EFFECT_RANK.operational) accountEffect = 'unknown';
    return { conditions, line_effects: lineEffects, account_effect: accountEffect };
  }

  // ---- evidence (read-only, reads injected) --------------------------------

  /**
   * One evidence read: the payload shaped, or the read's status. The read is
   * caught; the SHAPE is not — a parser that throws is a defect to see, not a
   * source to mark unreadable.
   */
  async function evidence(fn, shape) {
    let payload;
    try { payload = await fn(); } catch (e) { return { status: statusFromError(e) }; }
    return shape(payload);
  }

  const listSection = (items, max) => (items === null || items === undefined ? { status: 'unreadable' }
    : items.length === 0 ? { status: 'empty', items: [] } : { status: 'ok', items: items.slice(0, max) });

  /**
   * The account document — only the row that NAMES this account. Nothing
   * proves Starlink honours the `accountNumber` filter; a row for another
   * account, or an unnamed one, is never read as this one's. One read, two
   * sections: the data-sharing setting and the account's registered name.
   */
  async function accountDocument(io, account) {
    const both = (section) => ({ data_sharing: section, account_name: { ...section } });
    let payload;
    try { payload = await io.getAccount(); } catch (e) { return both({ status: statusFromError(e) }); }
    const c = content(payload);
    const rows = isObject(c) && Array.isArray(c.results) ? c.results : isObject(c) ? [c] : null;
    if (!rows) return both({ status: 'unreadable' });
    const row = rows.find((r) => isObject(r) && accountEquals(r.accountNumber, account));
    if (!row) return both({ status: 'unreadable', reason: 'account_row_missing' });
    const sharing = globalThis.OPS_PROVIDER_READS.dataSharing({ content: row });
    const name = bounded(row.accountName, MAX_NAME);
    return {
      data_sharing: sharing === null ? { status: 'unreadable' } : { status: 'ok', value: sharing },
      account_name: name === null ? { status: 'empty' } : { status: 'ok', value: name },
    };
  }

  /**
   * The account's support tickets through the inventory report's own pager —
   * its bounds, its recency window and its owner binding (a ticket or a
   * detail naming another account withholds the report) — with its codes,
   * dates, reply state and its words: the subject, the description and the
   * latest comment, bounded as the inventory bounds them.
   */
  async function ticketsOf(io, now, account) {
    const t = await globalThis.OPS_INVENTORY_REPORT.collectTickets(io, now, account);
    if (t.owner_mismatch) return { status: 'error', reason: 'account_mismatch', foreign: true };
    return {
      status: t.status,
      ...(t.reason ? { reason: t.reason } : {}),
      recent_days: t.recent_days,
      total_count: t.total_count,
      truncated: t.truncated,
      recent: t.recent.map((r) => ({
        reference_id: r.reference_id,
        subject: r.subject,
        status_code: r.status_code,
        priority_code: r.priority_code,
        type_code: r.type_code,
        created_date: r.created_date,
        modified_date: r.modified_date,
        last_comment_date: r.last_comment_date,
        closed_date: r.closed_date,
        has_unread_messages: r.has_unread_messages,
        kind: r.kind,
        detail: isObject(r.detail) ? {
          status: r.detail.status,
          ...(r.detail.reason ? { reason: r.detail.reason } : {}),
          description: r.detail.description === undefined ? null : r.detail.description,
          last_comment_excerpt: r.detail.last_comment_excerpt === undefined ? null : r.detail.last_comment_excerpt,
          last_comment_date: r.detail.last_comment_date === undefined ? null : r.detail.last_comment_date,
          last_comment_from_agent: r.detail.last_comment_from_agent === undefined ? null : r.detail.last_comment_from_agent,
          comment_count: r.detail.comment_count === undefined ? null : r.detail.comment_count,
        } : null,
      })),
    };
  }

  /**
   * Every account-wide read beyond the verdict's own, side by side. Returns
   * the sections, and whether any read named ANOTHER account (the billing
   * document's owner, a ticket's) — the caller then withholds everything.
   */
  async function collectAccountEvidence(io, account, now) {
    const R = globalThis.OPS_PROVIDER_READS;
    const I = globalThis.OPS_INVENTORY_REPORT;
    const [billing_cycle, balances, payment_method, payments, accountDoc, outages, users, profile, orders, tickets] = await Promise.all([
      evidence(() => io.getBilling(), (p) => {
        if (foreignOwner(I.billingOwner(p), account)) return { status: 'error', reason: 'account_mismatch', foreign: true };
        const v = R.billingCycle(p, account);
        return v ? { status: 'ok', cycle_start: v.start, cycle_end: v.end, payment_due: v.paymentDue, billing_day_of_month: v.billingDay } : { status: 'unreadable' };
      }),
      evidence(() => io.getBalances(), (p) => listSection(R.balances(p), MAX_LIST)),
      evidence(() => io.getPaymentMethod(), (p) => {
        const present = R.paymentMethodPresent(p);
        return present === null ? { status: 'unreadable' } : { status: 'ok', present };
      }),
      evidence(() => io.getPayments(), (p) => listSection(R.payments(p), MAX_PAYMENTS)),
      accountDocument(io, account),
      evidence(() => io.getOutages(), (p) => listSection(R.outages(p), MAX_LIST)),
      evidence(() => io.getContacts(), async (p) => listSection(await R.users(async () => p), MAX_USERS)),
      // The signed-in Starlink user (the login), as Starlink's Settings shows
      // it — the panel's own parser. It describes the session, not a customer.
      evidence(() => io.getCurrentUser(), async (p) => {
        const v = await R.contact(async () => p, null);
        return v.name === null && v.email === null && v.phone === null ? { status: 'unreadable' } : { status: 'ok', name: v.name, email: v.email, phone: v.phone };
      }),
      evidence(() => io.getOrders(), (p) => {
        const v = R.orders(p);
        return v === null ? { status: 'unreadable' } : { status: v.count === 0 ? 'empty' : 'ok', count: v.count };
      }),
      ticketsOf(io, now, account),
    ]);
    const sections = { billing_cycle, balances, payment_method, payments, ...accountDoc, outages, users, profile, orders, tickets };
    const foreign = Object.values(sections).some((s) => s.foreign === true);
    for (const s of Object.values(sections)) delete s.foreign;
    return { sections, foreign };
  }

  /**
   * One line's reads beyond the verdict's own, from its identity-bound
   * detail: what can be read in parallel is (usage, change options, demand
   * surcharge, the data pool the line names). Pure shaping through the shared
   * parsers; nothing here decides the verdict but `line_state`, the one
   * classifier every surface uses.
   */
  async function collectLineEvidence(io, sl, detail, now, observedAt) {
    const R = globalThis.OPS_PROVIDER_READS;
    const I = globalThis.OPS_INVENTORY_REPORT;
    const SE = globalThis.OPS_SUBSCRIPTION_EVIDENCE;
    const L = globalThis.OPS_LINE_STATE;
    const X = globalThis.OPS_REACTIVATION;
    const DI = globalThis.OPS_DEVICE_IDENTITY;

    const rawSub = isObject(detail.subscription) ? detail.subscription : null;
    const poolId = SE.poolIdOf(rawSub);
    const settle = async (fn) => {
      try { return { payload: await fn() }; } catch (e) { return { failed: { status: statusFromError(e) } }; }
    };
    const [usageRead, optionsRead, surchargeRead, poolRead] = await Promise.all([
      settle(() => io.getUsage(sl)),
      settle(() => io.getChangeOptions(sl)),
      settle(() => io.getDemandSurcharge(sl)),
      poolId ? settle(() => io.getDataPool(poolId)) : Promise.resolve(null),
    ]);

    let usage;
    if (usageRead.failed) {
      usage = usageRead.failed;
    } else {
      const current = R.usage(usageRead.payload, now);
      const cycles = R.usageCycles(usageRead.payload) || [];
      usage = current === null ? { status: 'unreadable' } : {
        status: 'ok',
        current_cycle_used_gb: current.usedGB,
        priority: current.priority ? { allowance_gb: current.priority.allowanceGB, used_gb: current.priority.usedGB } : null,
        overage_add_on: current.extra ? { name: current.extra.name, on: current.extra.on, price_per_gb: current.extra.pricePerGB, currency: current.extra.currency } : null,
        cycles: cycles.slice(-MAX_USAGE_CYCLES).map((c) => ({ start: c.start, end: c.end, total_gb: c.totalGB, service_started_mid_cycle: c.serviceStartedMidCycle })),
      };
    }

    let demandSurcharge;
    if (surchargeRead.failed) {
      demandSurcharge = surchargeRead.failed;
    } else {
      const v = X.surchargeOf(surchargeRead.payload);
      demandSurcharge = v ? { status: 'ok', amount: v.amount, currency: v.currency } : { status: 'unreadable' };
    }

    const optionsPayload = optionsRead.failed ? null : optionsRead.payload;
    const subscriptionEvidence = SE.build({
      subscription: rawSub,
      poolId,
      dataPoolPayload: poolRead && !poolRead.failed ? poolRead.payload : null,
      dataPoolStatus: poolRead && poolRead.failed ? poolRead.failed : null,
      changeOptionsPayload: optionsPayload,
      changeOptionsStatus: optionsRead.failed || { status: 'ok' },
      observedAt,
    });

    const summary = I.serviceLineSummary(detail);
    const selected = DI.selectTerminal({ content: detail });
    const schedule = R.schedule(detail, now);
    return {
      line_state: L.fromProvider(rawSub, optionsPayload || undefined),
      selected_user_terminal_id: selected.terminal && typeof selected.terminal.userTerminalId === 'string' ? selected.terminal.userTerminalId : null,
      terminal_selection: selected.terminal ? 'selected' : selected.reason,
      terminals: summary ? summary.devices : [],
      nickname: bounded(detail.nickname, MAX_LINE_NAME),
      display_name: bounded(detail.displayName, MAX_LINE_NAME),
      service_address: summary ? summary.service_address : null,
      region: summary ? summary.region : null,
      region_code: summary ? summary.region_code : null,
      subscription_extra: summary && summary.subscription ? {
        product_id: summary.subscription.product_id,
        subscription_class: summary.subscription.subscription_class,
        start_date: summary.subscription.start_date,
        can_change_service: summary.subscription.can_change_service,
        is_standby_pending: rawSub && typeof rawSub.isStandbyPending === 'boolean' ? rawSub.isStandbyPending : null,
      } : null,
      schedule: schedule ? {
        end_date: schedule.endDate,
        stop_scheduled: schedule.stopScheduled,
        ended: schedule.ended,
        can_pause: schedule.canPause,
        can_resume: schedule.canResume,
        can_change_plan: schedule.canChangePlan,
      } : null,
      usage,
      demand_surcharge: demandSurcharge,
      subscription_evidence: subscriptionEvidence,
    };
  }

  // ---- collection (read-only, reads injected) ------------------------------

  /**
   * Reads the signed-in account and builds the full diagnostic report. Every
   * read is through a function the caller hands in; this builder opens no
   * connection of its own.
   *
   * @param io {now, extensionVersion, accountNumberBefore, accountNumberAfter,
   *   logins, listServiceLines, getServiceLine, getRoam, getObligations,
   *   getSuspensions, getTelemetry} — the verdict's reads — and the evidence
   *   reads {getBilling, getBalances, getPaymentMethod, getPayments,
   *   getAccount, getOutages, getContacts, getCurrentUser, getOrders,
   *   queryTickets, getTicket, getUsage, getChangeOptions, getDemandSurcharge,
   *   getDataPool}
   */
  async function collect(io) {
    const R = globalThis.OPS_PROVIDER_READS;
    const now = typeof io.now === 'number' ? io.now : Date.now();
    const account = io.accountNumberBefore || null;
    const sources = {};

    // A read's own status, from the PARSED value. The parsers return null for
    // a shape they could not read, and an empty collection (or, for roam, a
    // legitimate null) for a genuine absence — these are not the same answer,
    // and only the unreadable one must count as missing evidence. So the caller
    // maps the value to 'ok' | 'empty' | 'unreadable' itself; a 200 with a body
    // we did not understand never passes as a clean empty read.
    const readSource = async (key, fn, parse, statusOf) => {
      try {
        const value = parse(await fn());
        sources[key] = statusOf(value);
        return value;
      } catch (e) {
        sources[key] = statusFromError(e);
        return null;
      }
    };

    const report = {
      report_kind: 'levant_ops_diagnostics',
      report_version: REPORT_VERSION,
      generated_at: new Date(now).toISOString(),
      extension_version: typeof io.extensionVersion === 'string' ? io.extensionVersion : null,
      account: { account_number: account, signed_in_logins: Array.isArray(io.logins) ? io.logins.slice(0, 5) : [], account_changed: false },
      sources,
      account_conditions: { registrations: [], suspension_categories: [] },
      account_evidence: {},
      service_lines: [],
      conditions: [],
      starlink_summary: { account_effect: 'operational' },
    };

    // Withhold: the session's account could not be confirmed as the one we
    // read. Carry NO account-scoped data out — not a half-read set, not the
    // per-line / per-device source map, not the logins gathered before the
    // mismatch — only the pinned number, the after-value, and the unknown
    // verdict. Mirrors the inventory report's withhold, so a session that
    // changed under the read can never surface another account's JSON.
    const withhold = (afterValue) => {
      report.account.account_changed = true;
      if (afterValue !== undefined) report.account.account_number_after = afterValue;
      report.account.signed_in_logins = [];
      report.account_conditions = { registrations: [], suspension_categories: [] };
      report.account_evidence = {};
      report.service_lines = [];
      report.conditions = [];
      report.sources = {};
      report.starlink_summary = { account_effect: 'unknown' };
      return report;
    };

    if (!account) return withhold();

    const obligations = await readSource('obligations', () => io.getObligations(), R.allObligations,
      (v) => (v === null ? 'unreadable' : v.length === 0 ? 'empty' : 'ok'));
    const suspensions = await readSource('suspensions', () => io.getSuspensions(), R.suspensions,
      (v) => (v === null ? 'unreadable' : v.length === 0 ? 'empty' : 'ok'));
    report.account_conditions.registrations = obligations || [];
    report.account_conditions.suspension_categories = suspensions || [];

    // `listServiceLines` returns the NORMALIZED contract {ok, lines, complete},
    // each row carrying `service_line_id` and `account_reference_id` — NOT a
    // bare array of raw entries. A discovery that failed, or a row owned by
    // another account, or a list that never said it was complete must never
    // read as a clean, empty, operational report.
    let list;
    try { list = await io.listServiceLines(); } catch (e) { list = { ok: false, reason: statusFromError(e) === 'error' ? 'http_500' : 'network' }; }
    let lineEntries = [];
    if (!list || !list.ok) {
      sources.service_lines = discoveryStatus(list && list.reason);
    } else {
      const normalized = Array.isArray(list.lines) ? list.lines : [];
      if (normalized.some((l) => foreignOwner(l && l.account_reference_id, account))) {
        return withhold(); // the session moved to another account under the read
      }
      lineEntries = normalized;
      // Zero lines on a COMPLETE list is a real empty account; zero (or any) on
      // an INCOMPLETE list is a read we could not finish — partial, not clean.
      sources.service_lines = !list.complete ? 'unavailable' : normalized.length === 0 ? 'empty' : 'ok';
    }

    for (const entry of lineEntries) {
      const sl = entry && typeof entry.service_line_id === 'string' ? entry.service_line_id : null;
      if (!sl) continue;
      const lineOut = { service_line_number: sl, account_reference_id: entry.account_reference_id || null, subscription: null, line_status_code: null, line_network_status_code: null, line_state: null, roam: null, devices: [], unreadable_sources: [] };

      let detailContent = null;
      try {
        const raw = content(await io.getServiceLine(sl));
        // A usable detail is an object that NAMES the line it is for — the same
        // identity binding the inventory report uses. A present-but-empty body
        // (`{content: {}}`) or one carrying another line's number is only
        // "truthy", not a successful read, and its content is discarded; an
        // inactive or otherwise unusual line still carries its own
        // `serviceLineNumber`, so this keeps those legitimate states.
        if (isObject(raw) && raw.serviceLineNumber === sl) {
          detailContent = raw;
          sources[`line:${sl}`] = 'ok';
        } else {
          // This line is in the discovered list, so a missing or unidentified
          // detail is a line we could not read — never a clean operational line.
          sources[`line:${sl}`] = 'unreadable';
          lineOut.unreadable_sources.push(`line:${sl}`);
        }
      } catch (e) {
        sources[`line:${sl}`] = statusFromError(e);
        lineOut.unreadable_sources.push(`line:${sl}`);
      }
      if (detailContent) {
        const s = isObject(detailContent.subscription) ? detailContent.subscription : {};
        lineOut.line_status_code = Number.isInteger(detailContent.status) ? detailContent.status : null;
        lineOut.line_network_status_code = Number.isInteger(detailContent.networkStatus) ? detailContent.networkStatus : null;
        lineOut.subscription = {
          active: typeof s.active === 'boolean' ? s.active : null,
          end_date: typeof s.endDate === 'string' ? s.endDate : null,
          disablement_reason: Number.isInteger(s.disablementReason) ? s.disablementReason : null,
          can_resume_service: typeof s.canResumeService === 'boolean' ? s.canResumeService : null,
          is_paused: typeof s.isPaused === 'boolean' ? s.isPaused : null,
          is_suspended: typeof s.isSuspended === 'boolean' ? s.isSuspended : null,
          is_standby: typeof s.isStandby === 'boolean' ? s.isStandby : null,
          product_description: typeof s.productDescription === 'string' ? s.productDescription.slice(0, 120) : null,
        };
        // Everything else this line's reads say (see the header): evidence
        // beside the verdict, and the line's one state, which the verdict reads.
        const lineEvidence = await collectLineEvidence(io, sl, detailContent, now, report.generated_at);
        const { subscription_extra: extra, ...rest } = lineEvidence;
        if (extra) Object.assign(lineOut.subscription, extra);
        Object.assign(lineOut, rest);
      }

      // The travel/roam read. A null parse is a CONFIRMED "no restriction" only
      // when Starlink actually answered `{content: null}` (M1951); a null from a
      // missing `content` key or a non-object content is a shape we could not
      // read, and must NOT pass as a confirmed absence of a restriction.
      let roam = null;
      try {
        const payload = await io.getRoam(sl);
        roam = R.roamRestriction(payload);
        if (roam) {
          sources[`roam:${sl}`] = 'ok';
        } else if (isObject(payload) && 'content' in payload && payload.content === null) {
          sources[`roam:${sl}`] = 'empty';
        } else {
          sources[`roam:${sl}`] = 'unreadable';
          lineOut.unreadable_sources.push(`roam:${sl}`);
        }
      } catch (e) {
        sources[`roam:${sl}`] = statusFromError(e);
        lineOut.unreadable_sources.push(`roam:${sl}`);
      }
      lineOut.roam = roam;

      const devices = detailContent ? R.telemetryDevices(detailContent) : null;
      if (devices && devices.dish) {
        const ids = [devices.dish].concat(devices.routers || []);
        let telemetry = null;
        try {
          telemetry = R.telemetry(await io.getTelemetry(ids), devices);
          if (telemetry && telemetry.dish) {
            sources[`telemetry:${devices.dish}`] = 'ok';
          } else {
            // Starlink's own line document named this dish, so a 200 with no
            // readable dish telemetry is "could not read the device", not "no
            // device". The dish health is unknown; the line must not read
            // operational on the strength of a missing answer.
            sources[`telemetry:${devices.dish}`] = 'unreadable';
            lineOut.unreadable_sources.push(`telemetry:${devices.dish}`);
          }
        } catch (e) {
          sources[`telemetry:${devices.dish}`] = statusFromError(e);
          lineOut.unreadable_sources.push(`telemetry:${devices.dish}`);
        }
        if (telemetry && telemetry.dish) {
          lineOut.devices.push({
            device_id: devices.dish,
            dish: {
              reportedAt: telemetry.dish.reportedAt,
              alertKeys: telemetry.dish.alertKeys,
              alerts: telemetry.dish.alerts,
              rate_limited: telemetry.dish.rateLimited,
              obstruction_pct: telemetry.dish.obstructionPct,
              latency_ms: telemetry.dish.latencyMs,
              drop_rate: telemetry.dish.dropRate,
              uptime_s: telemetry.dish.uptimeS,
              software: telemetry.dish.software,
            },
            // The line's routers, from the SAME telemetry answer.
            routers: (telemetry.routers || []).map((r) => ({
              reported_at: r.reportedAt,
              uptime_s: r.uptimeS,
              clients: r.clients,
              software: r.software,
              alerts: r.alerts,
            })),
          });
        }
      }

      report.service_lines.push(lineOut);
    }

    // The account-wide evidence. A billing document or a ticket naming another
    // account means the session moved under the read: withhold everything.
    const accountEvidence = await collectAccountEvidence(io, account, now);
    if (accountEvidence.foreign) return withhold();
    report.account_evidence = accountEvidence.sections;

    // Fail closed, exactly as the inventory report does: a final account that
    // does not equal the one we started on — including an unreadable one (null
    // on a throw) — withholds rather than silently substituting the original.
    let after = null;
    try { after = await io.accountNumberAfter(); } catch { after = null; }
    if (!accountEquals(after, account)) return withhold(after);

    // Essential account-wide evidence that, if unreadable, could hide a problem.
    const evidenceIncomplete = bad(sources.obligations) || bad(sources.suspensions) || bad(sources.service_lines);
    const outageNotices = report.account_evidence.outages.status === 'ok' ? report.account_evidence.outages.items : [];
    const verdict = classify({ account: { number: account }, obligations, suspensions, outages: outageNotices, service_lines: report.service_lines, now, evidence_incomplete: evidenceIncomplete });
    report.conditions = verdict.conditions;
    for (const line of report.service_lines) line.service_effect = verdict.line_effects[line.service_line_number] || 'operational';
    report.starlink_summary.account_effect = verdict.account_effect;
    return report;
  }

  globalThis.OPS_DIAGNOSTICS = {
    REPORT_VERSION,
    TELEMETRY_FRESH_MS,
    classify,
    collect,
    isDisablingAlertKey,
  };
})();
