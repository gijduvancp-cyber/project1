# Database v2.2.0

**Current pooled-color rule:** `product_variants.pool_variant_id` points every size in one color to its canonical `inventory.product_variant_id`. Only `inventory.is_legacy=0` rows represent current stock. The [upgrade guide](simplified-store-workflow.md) keeps older per-size inventory snapshots and transaction history. New purchase cost and related valuation may be `NULL` when unknown. Historical phase notes below describe the earlier per-variant design where they conflict with this rule.

## Model

44 business tables + 8 Laravel infrastructure tables. MySQL 8.4 LTS, InnoDB/DYNAMIC/utf8mb4, UTC timestamps, decimal UZS amounts, BINARY(16) UUIDs, unique SKU and barcode per color-size combination, shared inventory primary key. Physical photos live in object/file storage, never BLOB columns. No warehouses table (one warehouse).

| Module | Business tables |
|---|---|
| Catalog (9) | categories, brands, colors, sizes, products, product_colors, product_images, product_variants, product_discounts |
| Inventory (6) | inventory, suppliers, stock_receipts, stock_receipt_items, stock_movements, stock_reservations |
| Identity (8) | users, roles, permissions, model_has_roles, model_has_permissions, role_has_permissions, addresses, otp_codes |
| Sales (6) | carts, cart_items, orders, order_items, order_status_histories, deliveries |
| Returns (2) | returns, return_items |
| Finance (5) | payments, payment_transactions, refunds, expense_categories, expenses |
| POS (6) | cash_registers, pos_devices, cashier_sessions, cash_movements, offline_allocations, pos_sync_operations |
| System (2) | settings, audit_logs |

Infrastructure tables: migrations, password_reset_tokens, sessions, cache, cache_locks, jobs, job_batches, failed_jobs.

The SQL file is the authoritative physical specification, including required/nullable relationships, indexes, checks, composite keys, and delete behavior. Unspecified FK delete/update actions use MySQL's restrictive defaults; CASCADE only for ephemeral carts, addresses, images and permission pivots, SET NULL for optional brand references. Source polymorphic references cannot use one conventional FK; service validation and allowlisted morph maps are required. Spatie's model_type/model_id polymorphic structure is retained. The User model uses the short morph alias user.

## Status/type codes

All status values below are stable application enum codes, not strings; backend enum classes will implement these mappings.

| Field | Codes |
|---|---|
| orders.source | 1 website, 2 admin, 3 pos |
| orders.status | 1 pending, 2 confirmed, 3 processing, 4 shipped, 5 completed, 6 cancelled, 7 partially returned, 8 returned |
| orders.payment_condition | 1 prepaid, 2 cash on delivery, 3 in-store |
| orders.payment_status | 0 unpaid, 1 pending, 2 partial, 3 paid, 4 partially refunded, 5 refunded |
| payments.method | 1 cash, 2 card, 3 Payme, 4 Click |
| payments.status / payment_transactions.status / refunds.status | 1 pending, 2 succeeded, 3 failed, 4 cancelled |
| payment_transactions.provider | 1 Payme, 2 Click |
| stock_receipts.status | 1 draft, 2 received, 3 cancelled |
| stock_movements.type | 1 receipt, 2 sale, 3 return, 4 adjustment, 5 write-off |
| stock_reservations.status | 1 active, 2 consumed, 3 released, 4 expired |
| product_discounts.type | 1 percentage, 2 fixed-amount |
| cashier_sessions.status | 1 open, 2 closed |
| cash_movements.type | 1 adjustment-in, 2 adjustment-out; do not double-count payments/refunds |
| offline_allocations.status | 1 active, 2 closed/reconciled |
| pos_sync_operations.status | 1 pending, 2 applied, 3 rejected |
| pos_sync_operations.operation_type | 1 sale, 2 session-open, 3 session-close, 4 cash-adjustment; future codes via reviewed migrations |
| deliveries.status | 1 pending, 2 preparing, 3 dispatched, 4 delivered, 5 cancelled |
| returns.type | 1 return, 2 exchange |
| returns.status | 1 pending, 2 completed, 3 cancelled |
| return_items.condition | 1 saleable, 2 damaged |
| otp_codes.purpose | 1 sign-in/register |
| settings.type | 1 string, 2 integer, 3 decimal, 4 JSON, 5 boolean |

## Integrity contracts for next milestones

- Availability = physical color quantity minus active reserved and offline allocated units, across every size of that color. All writers lock the shared canonical inventory row in a transaction.
- Use weighted-average cost at receipt posting and snapshot realized cost on each order item at fulfillment. Offline allocation cost snapshots preserve the planned accounting option; exact behavior with concurrent new receipts and disconnected POS must be validated with the business before implementing financial posting. No financial posting engine is implemented yet.
- All sizes of a color reference one current inventory row. Older noncanonical rows remain as legacy snapshots. Use a transaction at variant creation; reconcile stock movements by color. A product image belongs to a product color, not each size.
- Confirm order source/actor/session/fulfillment requirements, cart has user or guest token, category tree is acyclic, one active discount schedule per item, unique default address, totals reconcile, and returns/refunds cannot exceed original sales/payments. DB constraints handle row-level checks and important same-order/same-variant relationships; cross-row logic requires service-layer transactions.
- MySQL generated columns and unique indexes enforce one primary image per color and one open session per register/cashier. Composite FKs enforce reservation-to-item variant, return item-to-original order, refund-to-original order, allocation-to-item variant and session device-to-register.
- For POS, authorize registered devices, store all unsent operations durably in IndexedDB, require unique UUID and monotonically increasing device sequence, compare immutable payload hashes, atomically consume per-device allocations and update inventory. Never reclaim stock merely because a device is offline; reconcile or explicitly close the device allocation first. Server checks prices, actor, session and allocation ownership. Offline payments cannot be considered provider-confirmed without server confirmation.
- Use explicit posting rules for sales, cash receipts and refunds; do not count a POS cash payment plus its cash movement twice. Only successful payments count as cash receipts; completed sales and refunded orders use their own dates. Preserve history and decimal precision.
- Payment provider callbacks must be authenticated; external transaction IDs must be unique; never store card PAN, CVV, provider secrets or OTP plaintext. For OTP use keyed hashing/HMAC, expiry, retry and throttling (Redis if necessary). Use no cache as source of truth for current stock/payment state.
- Housekeeping, backup/restore, production query benchmarks, fiscal requirements, customer-data retention, provider integration and offline operation recovery remain later milestones.

A conceptual ERD and full schema are supplied by the SQL relationships; the business table count is fixed for the initial baseline, not for future versioned requirements.

## Phase A Eloquent conventions

The 39 custom models map the 44 business tables after the five Spatie Permission tables are left to Spatie. Integer IDs remain primary keys except `inventory.product_variant_id`. UUIDs are stored as 16 bytes in MySQL's unswapped `UUID_TO_BIN` order. Use `byUuid()` for lookups; ordinary query builder predicates do not apply attribute casts.

Model fillable lists permit only ordinary input fields. Posting services must set guarded quantities, prices, monetary totals, statuses, hashes, and audit data explicitly after validation and authorization. API resources must use explicit field allowlists and policy checks; hidden attributes only guard default serialization. Eager load needed relationships in API resources and lists to avoid query growth. `effective_base_price` is a base price before discounts; `sold_at` is the actual sale timestamp, while the order `betweenDates` scope filters `created_at` in UTC.

The database's composite foreign keys remain authoritative. Eloquent uses the unique single-column IDs for navigation. Transactional services in later phases must validate same-order return/refund references, same-variant reservation/allocation references, POS session device/register ownership, and all aggregate totals under row locks. The models do not post inventory or financial entries.
