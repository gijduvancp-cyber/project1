# Phase D1 · Admin panel

Open `/admin` with an existing staff account. The panel uses the configured application name, an indigo accent, collapsible navigation and Filament’s light and dark modes. Navigation and common labels use Uzbek Latin script. Display dates use Asia/Tashkent and monetary amounts use UZS.

| Navigation | Pages and access |
| --- | --- |
| Dashboard | Booked sales, inventory valuation and sales charts use `reports.view`. Recorded receipts use `finance.view`. Pending orders and recent orders use `orders.manage`. Recent sales use `pos.sell`. Low stock uses `inventory.manage` or `reports.view`. |
| Mahsulotlar | Products, categories, brands, colors and sizes use `products.manage`. |
| Ombor | Stock balances, movements, suppliers and receipt history use `inventory.manage`. Balances and movements show costs only with `finance.view`. Receipt posting and receipt history use the existing inventory permission, which includes receipt costs. |
| Savdo | Sales, web orders and returns use the existing `pos.sell`, `orders.manage` and `returns.manage` policies. Create sales and receipts from their history pages. |
| Moliya | Read-only payments use `finance.view`. Management reports use `reports.view`. |
| Foydalanuvchilar | Read-only customer and staff lists require `users.manage`. |

The dashboard distinguishes recorded successful payments from booked sales. Daily, monthly and channel charts reuse C6 definitions. The previous calendar month’s bestseller chart deducts completed returns using those same rules. Low stock retains the existing five-unit threshold.

Create a product or open **Variantlar qo‘shish** on an existing product. Add one row per selected color and size pair, or choose a color and several sizes to add its rows together. Enter individual SKU, barcode and price overrides, or enter a common price for rows without an individual override. Blank identifiers get a unique ULID-based SKU and a printable Code128-compatible internal barcode. Manual barcodes are strings and retain leading zeros. Duplicate pairs or identifiers reject the batch. Existing records are preserved, and new variants receive a zero balance in the same transaction.

Open a product color to manage images and existing variants. Images use the configured catalog disk and remain grouped by color. JPEG, PNG and WebP uploads up to 5 MB are supported. Ordering and primary image selection use the existing catalog writer. Removing or replacing an image record leaves physical file cleanup to storage maintenance so other references remain intact.

Stock balances and movements are read-only. Availability subtracts reservations and offline allocations from physical quantity. Receipts support supplier history, product/SKU/barcode lookup, preview totals and posting confirmation. The posting service calculates actual costs and weighted averages. Existing posted receipts stay read-only.

Web orders display payment, delivery, reservations, line pricing and status history. Fulfillment remains subject to the existing service rules. Returns show completed return quantities and remaining quantities when selecting an original line. Exchanges retain the current one-for-one replacement workflow. The payment list shows provider references and excludes callback payloads.

The variant interface uses explicit rows, so only selected pairs are created. Some secondary controls and report copy remain English. Roles, settings, staff editing, inventory adjustments, collected-payment refunds, label printing, dedicated POS and full localization are deferred. D1 introduces no schema or permission seed changes.

## E1 verification

- Verify each role’s navigation, direct routes, Livewire actions, bulk authorization and financial or personal data exposure.
- Exercise product creation and editing with mixed colors and sizes, duplicate rollback, leading zeros, pricing, images and empty inventory initialization.
- Check dashboard values against C6 around Tashkent day and month boundaries, including returned sales and users with limited permissions.
- Verify tablet and mobile navigation, keyboard access, dark mode and chart readability.
- Walk through supplier-filtered history, receipt confirmation and weighted costs, sale history, prepaid and COD fulfillment, returns, and related payment displays.
