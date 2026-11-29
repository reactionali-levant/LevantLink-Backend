# Provider billing / intake gates

## Live (Phases 0–5 thin)

| Surface | Status |
| --- | --- |
| `/api/accounts/provider-billing/*` | Live — ledger, corrections, full-corrections, invoices |
| `/api/starlink/provider-billing/*` | Live — capture / daily / review (token ability) |
| `/api/starlink/billing-account/reservations` | Live — shared `BillingAccountKey::CAPACITY` (75) + day-28 clamp |
| `/api/starlink/operations/*` | Live thin — provider-sync (allow-listed fields, never `financial_status`), events, account-context, plan-change claim/result |
| `/api/starlink/intake/requests*` | Live thin — status machine + reactivation due-date rule on complete |
| `accounts:refresh-current-due-dates` | Scheduled daily ~00:10 |
| Provider-billing pricing | New whole-month rows use the saved subscription line price from the matching monthly customer invoice. Issued batches keep their snapshots. |

See also `docs/MAILBOX_OCCUPANCY.md` and `docs/PHASES_STATUS.md`.

## Gated / not production-ready

| Surface | Gate |
| --- | --- |
| Telegram account lookup webhook | `TELEGRAM_ACCOUNT_LOOKUP_ENABLED` (default false); secret header required |
| Excel lab `/api/excel-lab/*` | `EXCEL_LAB_ENABLED=false` → 404 `excel_lab_disabled` |
| IMAP latest-code / fetch-reset-link | Returns structured `mail_not_configured` (503) until IMAP is configured |
| Full intake Telegram bot / Excel bulk | Not ported — agent routes above are the thin API only |

## Existing supplier-billing

Legacy `/api/supplier-billing/*` and order/invoice routes are unchanged. New finance surface is `/api/accounts/provider-billing/*`.
