# Phase D2 · ADETTO storefront

The customer site uses Blade and local CSS and JavaScript in `public/store`, separate from Filament. The palette is centered on green `#205C46`, hover green `#174635`, white, mint `#F0FFF0` and neutral `#F5F7F5`. Configure the brand, logo, favicon, announcement, campaign image and informational content in `config/storefront.php`. The logo shown in chat was not available as a workspace file when this change was prepared. A temporary text wordmark is centralized in the brand partial. Add the original artwork locally and set the asset paths once the file is available.

- `/` shows active categories and current catalog products. Best sellers come from the previous Tashkent calendar month’s retained units using C6. The sale section uses current discounts and purchasable variants.
- `/catalog` supports search, category, brand, color, size, stock, discount and price filters, and creation date or effective price sorting. Color, size and price constraints apply to the same purchasable variant. Price sorting uses the lowest matching single-unit price. Catalog paging preserves filters. Header suggestions return up to six current public products.
- `/products/{slug}` shows images only for the current color, thumbnails and valid size choices. Color and size links work without JavaScript and request authoritative prices. Out-of-stock variants have disabled choices. Server-side cart and checkout checks do not accept browser prices.
- `/wishlist` stores up to 50 product slugs in the current browser. The server resolves public product data on each visit. The wishlist does not store prices, account data or payment details.
- `/cart` keeps the existing session cart through sign-in and registration. It shows previews and current availability. The checkout service still locks the cart and inventory, recalculates totals, creates reservations and clears the cart in one transaction. The checkout form disables repeat clicks while submitting. Guest confirmation is session scoped.
- `/customer/login`, `/customer/register`, `/account` and owned order pages retain phone/password authentication and ownership checks. Orders show historical prices, discounts, shipment details and customer-visible history. Payme and Click still use authenticated hosted payment and verified server callbacks. Guest checkout uses COD.
- `/info/{page}` serves owner-configured information only. Contact information, social links, policies and campaign imagery need approved owner content.
- Public pages have ADETTO titles, description and canonical metadata. `/sitemap.xml` includes currently public products. The robots file and private page metadata exclude cart, account, wishlist and administration paths.

No schema or package changes are required. Catalog SQL mirrors the existing pricing service’s single-unit rounding for sorting and filters, while checkout uses the existing service for quantity-based totals. The catalog offers out-of-stock public cards without a purchasable price. Cross-device favorites, customer profile editing, refunds, full localization and hosting remain outside this phase.

## Phase E1 scenarios

- Check mobile navigation, keyboard focus, logo display, high-contrast states and error recovery.
- Verify allowed public products, search, combined variant filters, sort order, decimal rounding, expired discounts, and gallery ownership by color.
- Verify local wishlist persistence and removal, cart continuity across sign-in, repricing and stale stock, and double checkout under concurrency.
- Walk through guest COD, authenticated Payme and Click, expired reservations, rejected or cancelled payments and private order access.
- Check sitemap, public and private metadata, alternate storage disks and configured owner content.
