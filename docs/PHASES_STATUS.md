# Phases status (backend-starlink)

| Phase | Scope | Status |
| --- | --- | --- |
| 0–1c | Billing foundation, routes, CustomerDueAmount | Done |
| 2 | Mailbox occupancy unification, due-date schedule, full-corrections, commercial plan tables | Done (thin) |
| 3 | AccountIdentityMap, operations deepen, operation_events / plan_change_executions, mail_not_configured | Done (thin) |
| 4 | Intake requests status machine + ReactivationPaymentRule on complete | Done (thin) |
| 5 | Telegram lookup webhook (gated), Excel lab (gated), docs | Done (thin) |

## Not yet

- Full st-helper ProviderSyncService / plan-change verification trees
- IMAP mailbox reader
- Production Telegram bot send path
- Excel workbook sync tools
