# Mailbox occupancy

Every allocator that picks or validates a `bg.{day}` / `bg.{day}.NN` mailbox
shares two rules from `App\Support\BillingAccountKey`:

1. **Capacity = 75** (`BillingAccountKey::CAPACITY`) — a hard ceiling, not config.
2. **Days 29–31 clamp to 28** (`BillingAccountKey::normalizeDay` / `dayFromDate`).

## What counts as occupied

Effective occupancy for a canonical mailbox is:

| Source | Table / column | When counted |
| --- | --- | --- |
| Persisted assignments | `device_accounts.billing_account` | Always (all spellings of the family) |
| Active reservations | `billing_account_reservations` with `holding()` | Until commit / release / expiry |
| Capturer rows (authority only) | `provider_billing_capturers.billing_account` | Optional diagnostic — does **not** consume capacity; names who may capture |
| Supplier bill rows (legacy path) | `supplier_bills.billing_account` for a calendar day | Used only by `BillingMailboxAssigner` when minting supplier-bill mailboxes |

`DeviceAccountMailboxAllocator` and any shared `MailboxOccupancy` helper sum
**accounts + holding reservations**. A mailbox with `accounts + reservations >= 75`
is full and is never topped up.

## Call sites

- `App\Services\Device\DeviceAccountMailboxAllocator` — operations / extension reservations
- `App\Services\Supplier\BillingMailboxAssigner` — legacy supplier-bill assignment
- `accounts:assign-provider-billing-capturer` — parses mailboxes through `BillingAccountKey`
  (same day clamp / grammar); does not invent capacity outside the key
