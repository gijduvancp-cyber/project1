# Phase D5 · ADETTO store operations

Operations are linked from the administration sidebar and served under `/admin/store-operations`. Every write requires a current staff session and the same permission check as its page. No schema, seed or dependency changes are required. Existing installs can update the application directly, clear stale application caches, and continue using their current MySQL data. Do not reseed a live database.

## Staff and settings

An active super administrator with `users.manage` can create staff accounts, assign one seeded staff role, activate/deactivate accounts and rotate credentials. Enter the acting administrator’s password for each write. Customer accounts cannot be edited here. Staff may not remove their own administrator access and another usable super administrator must remain before one can be demoted or deactivated. Close a cashier’s shift before changing their privileges or disabling them. Credential rotation revokes remembered login and existing database sessions and records only the fact of rotation. Use the configured database session driver for immediate revocation across devices.

`users.manage` can change the displayed storefront name, announcement, approved contact and information pages, and the COD reservation period used for new orders. Clear both fields on an information page to hide it. These values are escaped plain text. Payment credentials remain environment settings. The original ADETTO logo file is still unavailable. Branding retains the text fallback and the existing local asset configuration for future owner-provided artwork.

## Physical counts

With `inventory.manage`, search by exact SKU, record counted physical units and a reason, and post. The submitted baseline must match the locked inventory balance. Recount if stock changed. The count may not reduce physical units below the sum of web reservations and offline allocations. The existing weighted average is used for both gains and losses, so the per-unit average remains unchanged. A variant with no cost basis starts at zero. This is a stock adjustment, not a supplier receipt. The immutable movement records the delta. The audit log retains baseline, observed quantity, actor, reason and movement ID and also records zero-difference counts.

## Money already collected and exchanges

`finance.manage` can use a completed return UUID to record a payout or exchange collection. Refund limits use each returned unit’s historical net line price, with cumulative cent rounding. An existing reduction of unpaid COD is excluded. Previously succeeded and pending refunds reserve both return and original-payment capacity. Partial amounts are supported. A retry of the same request UUID and settlement inputs reuses the result.

- **Cash refunds:** Record only after paying from the selected open drawer. The payout checks available drawer cash and is subtracted once.
- **External card refunds:** Record only after terminal completion, with a terminal refund reference. This is a manager’s confirmation and does not verify with a card network.
- **Payme or Click:** A record is a pending manual reconciliation item only. No gateway call or completed refund is recorded. Pending entries reserve capacity. Manual confirmation or cancellation of provider refunds is deferred until merchant evidence and an approved reconciliation process are available.
- **New exchanges:** D5 snapshots the replacement’s current discount-adjusted value when the exchange is posted. A positive difference on an already paid original can be collected as cash or terminal payment on the linked replacement order. A negative difference is eligible for the bounded refund workflow. A zero difference requires no posting. The original and replacement order totals remain intact, and the separate payment and audit record show the settlement. Older exchanges lacked a replacement price snapshot and cannot be priced retroactively here. Uncollected COD exchange differences and chains without a compatible paid original remain outside the supported settlement workflow.

Successful payouts update the original order’s payment status. Pending provider rows have no drawer effect. Use each payment and terminal reference only for the actual confirmed transaction.

## Expenses, drawers and audit

Finance management creates expense categories and logs actual expenses. A same-day drawer expense names the open shift where cash was taken. Other expenses leave the shift blank. Do not also record the same payout as a cash movement. Expected cash is opening cash plus successful session POS cash payments and exchange collections, plus adjustments in, minus adjustments out, completed cash refunds and drawer expenses. Online website payments, terminal card payments and provider pending items do not count.

Audit entries are tied to the responsible user and subject. Staff and settings history are shown on their authorized pages, stock counts show their own history, and finance sees settlement and expense audit entries. No passwords, provider credentials or raw callbacks are recorded.

## Local backup and recovery

1. Reconcile all offline devices and close their pairings before scheduling a backup. Record the device IDs, shift IDs, latest acknowledged sequences and any missing-device decisions. Put the application in maintenance mode and stop workers, scheduled jobs and any other writers while taking the backup. This keeps catalog paths and database records aligned. A database-only transaction does not freeze uploaded files.
2. Use a private directory outside the repository and document root, with restricted permissions. Configure MySQL credentials interactively with `mysql_config_editor set --login-path=adetto-backup --host=localhost --user=backup --password`. Use a dedicated reader account with privileges needed for the chosen dump options. For a local InnoDB installation, run `mysqldump --login-path=adetto-backup --single-transaction --no-tablespaces project1 > /private/adetto-backup/store.sql`. Substitute the actual database and private path. Retain a dated copy of files under the configured catalog storage disk, preserving paths. If the disk is remote, use its approved export tool and retain the export manifest alongside the same database snapshot.
3. Keep the dump and catalog archive together. Protect both as sensitive. Keep Laravel configuration and application keys in the controlled secret store, separately from this repository. Record the code revision and archive hashes.
4. Restore to a new isolated database with `mysql --login-path=adetto-restore restored_database < /private/adetto-backup/store.sql`. Restore matching images into a separate storage location. Use isolated application configuration and keep workers, callbacks and terminals disconnected until reconciliation. Never restore onto the live database as a first step.
5. Compare inventory, order/payment totals, catalog path samples and each POS cursor before switching. A restored database cannot know about sales committed after the snapshot or sales that only existed on an offline device. Keep all queues, provisional receipts and terminal records, block sync against the restored DB, reconcile post-snapshot sales and device allocations with management, and only then re-pair devices. Never automatically replay an unknown queue, reset sequence counters or clear a browser’s unreconciled sales.

Hosting backup schedules and the restore drill are deferred.

## Phase E1 scenarios

- Staff role changes with simultaneous administrators, last administrator protection, cashier/customer privilege boundaries, inactive login, session and remembered-login revocation.
- Owner information visibility, whitelist and input escaping, COD expiry after a setting change.
- Counts racing with receipts, orders and offline sales, stale baseline, zero count, zero difference and weighted-average behavior.
- Split returns and payouts, cents, reused UUID and terminal references, provider pending capacity, negative and positive exchange settlement, legacy exchanges, order history consistency.
- Drawer closure racing against cash refunds, expenses and exchange payments. Check every cash source exactly once.
- Restore a paired database and matching image snapshot in isolation, including an unreconciled post-snapshot device.
