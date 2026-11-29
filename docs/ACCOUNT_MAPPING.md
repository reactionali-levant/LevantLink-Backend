# DeviceAccount ↔ starlink_accounts field mapping

Phase 3 identity map: `App\Services\Accounts\AccountIdentityMap` resolves
`DeviceAccount` by `acc_number` / serial and exposes safe + billing field views.

Source of truth in st-helper: `starlink_accounts` (`StarlinkAccount`).  
Target in backend-starlink: `device_accounts` + related `customer_devices` / `devices`.

## Identity / identifiers

| st-helper `starlink_accounts` | backend-starlink | Notes |
| --- | --- | --- |
| `id` | `device_accounts.id` | Surrogate PK; not portable across systems |
| `acc_number` | `device_accounts.acc_number` | Starlink ACC; provider billing snapshots this as `acc_snapshot` (added 2026_11_18_210000) |
| `account_number` | `device_accounts.account_number` | Internal / book number (added 2026_11_18_210000) |
| `ut_number` | *(missing — Phase 3)* | User terminal id |
| `serial_number` | `customer_devices.serial_number` | Via `device_accounts.customer_device_id` |
| `kit_number` | *(missing — Phase 3)* | Often on dish / kit; may live on `devices` later |
| `account_name` | *(customer name via relation)* | `device_accounts → customers.name` is approximate, not 1:1 |

## Billing / financial

| st-helper | backend-starlink | Notes |
| --- | --- | --- |
| `billing_account` | `device_accounts.billing_account` | Canonical `bg.{day}` / `bg.{day}.NN` (see `BillingAccountKey`) |
| `financial_value_amount` | `device_accounts.financial_value_amount` | Used by `CustomerDueAmount` 65-branch / invoice fallback |
| `financial_status` | `device_accounts.financial_status` | Free (مجاني) drives `accountIsFree` |
| `payment_due_date` / `payment_date` | `device_accounts.payment_due_date` / `payment_date` | Billing day + projected due; refreshed by `accounts:refresh-current-due-dates` |
| `ameen_code` | `device_accounts.alameen_code` | Stored and edited on the device account |

## Operational / classification

| st-helper | backend-starlink | Notes |
| --- | --- | --- |
| `classification_id` | `customers.classification_id` | Via account → customer; invoice export groups by this |
| `service_status` | `device_accounts.status` | Enum vocabularies differ — map explicitly |
| `device_type` | `device_types` / `device_models` via device | Indirect |
| `is_active` / allocation fields | order / device status | Not 1:1; Phase 3 decides |

## Provider billing FK

Greenfield `provider_billing_entries.device_account_id` → `device_accounts.id`  
(st-helper used `starlink_account_id` → `starlink_accounts.id`).

`acc_snapshot` remains the durable financial identity when the relational link is null or moves.

## Phase 3 follow-ups

1. Wire capture + invoice population through `AccountIdentityMap` consistently.
2. Map free-status and commercial price sources into `CustomerDueAmount` inputs (tables exist; writers pending).
