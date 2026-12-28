# ADETTO · E1 readiness handoff

D6 merged into `main` at `195635edac8ecf6accbda02077cf7835e71d18ee`. This follow-up translates the remaining return detail and list labels and the staff email label. It clarifies that POS and offline POS are implemented while real-device verification remains in E1. It adds no business rules, schema, permissions or dependencies.

Start with [the Windows/XAMPP guide](windows-xampp.md), then use the [role guides](user-guides.md) and [E1 checklist](phase-e1-checklist.md).

## Owner inputs still required

The authorized workspace contains no original logo file or approved commercial, contact, or legal copy. The checked-in defaults identify the store as **ADETTO** and contain no information-page content. Keep the text wordmark and leave unavailable links hidden until the material is approved.

| Supply | Where it will appear |
| --- | --- |
| Exact original ADETTO logo file, ideally SVG or a high-resolution PNG | Storefront and POS shared brand display, Filament branding, and favicon where the source artwork supports a legible crop. Preserve the original unchanged. |
| Public store name confirmation, physical address, public phone and email | Approved **Aloqa** page linked from the storefront footer. |
| Official social profile URLs, or confirmation that none should be listed | Initially the approved **Aloqa** copy. A dedicated clickable social component is not present. |
| Approved store description | **Do‘kon haqida** page, if desired. |
| Approved delivery areas, charges and timing | **Yetkazib berish** page. Publishing text does not add a checkout pricing rule. |
| Approved return and exchange conditions | **Qaytarish** page. |
| Approved privacy notice and terms of use | **Maxfiylik** and **Shartlar** pages. |

After approval, enter each page’s title and plain text in **Do‘kon sozlamalari** with an authorized account. Verify publication links in E1. The exact logo file still requires asset integration. No policy or fee has been invented.

## Prepare before E1

- A disposable MySQL 8.4 instance and Windows PHP 8.4 workstation with fixtures for every seeded role, two separate customers, and two registered cashier devices.
- A wired or wireless keyboard HID scanner configured to send Enter, 58 mm and 80 mm receipt stock or matching printers, and Code 128 label stock. Include barcodes with leading zeros and long values.
- A browser profile with durable storage, an actual network-disconnect setup, two simultaneous sessions, and a separate safe environment for the database and catalog-image restore drill.
- Payme and Click sandbox merchant access, approved callback credentials supplied outside Git, and a reachable HTTPS sandbox callback endpoint. Use only vendor test data and mock external terminal records.
- Catalog variants with color-specific images, fixed and percentage discounts, stocked and exhausted variants, web reservations and offline allocations. Include partial returns, a rejected offline sale, cash and terminal postings, and reports around Asia/Tashkent day and month boundaries.

Known limitations include pending manual Payme/Click refunds, historical exchanges without a replacement price snapshot, unverified phone ownership, residual framework fallback copy, and offline revocation that only reaches the device when it reconnects. Start comprehensive testing after the follow-up is merged and required owner inputs are resolved. Hosting remains E2.
