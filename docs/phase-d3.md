# Phase D3 · ADETTO kassasi

> Tarixiy D3 tavsifi. Hozirgi yagona Kassa va yangilash tartibi: [single-online-cashier.md](single-online-cashier.md).

Open `/pos` over HTTPS or on localhost. Cashiers sign in with the staff email and password. An active staff account with `pos.sell` can sell. The seeded cashier role needs no `admin.access`. The POS uses the existing web staff guard, while customer accounts keep their own guard. Set staff passwords through the established staff account process. Demo accounts without passwords cannot sign in.

## Registers and shifts

Staff with both `admin.access` and `finance.manage` can provision a named register and active device together. Use a unique register code. Select the register/device and enter counted opening cash. Each cashier and register can have only one open shift. Cashiers see their own history. Finance managers can see other shifts, record reasoned cash movements and close a shift on behalf of a cashier.

At closing, count cash in the drawer. Expected cash is opening cash plus successful POS cash payments for that shift, plus cash adjustments in and minus adjustments out. Card and website payments are excluded. The counted amount and expected amount are stored and their difference is displayed. Closed shifts and posted sales have read-only history. Posting, closing and cash movements coordinate through the shift row lock. Old sales without a shift can still be read and reprinted where authorized.

## Scanning and collecting payment

Focus the barcode input. Set a keyboard-HID scanner to append Enter. The value is matched exactly as a string, including leading zeros. Each genuine scan enters a queue and attempts to add one unit. Product search finds SKU, product name and article and identifies color and size. Edit quantities, remove rows or refresh the quote before taking payment. The cart does not reserve inventory. The server checks stock, prices and discounts again when posting.

For cash, enter tender and review change. For card, first obtain approval on the external terminal for the displayed amount. Confirm that payment when posting. There is no terminal connection. Filament sale posting also requires an open shift. Filament card posting requires confirmation and the terminal amount.

If the browser loses confirmation, keep the POS tab open and retry the same request from its recovery panel. The tab retains the exact pending payload across reloads. A sale posted under that UUID returns the original receipt, including after shift closure. Before abandoning a request or taking any payment again, compare the order history and terminal record with the request and amount. A captured card transaction with no matching posted sale must be reconciled by authorized staff. Do not silently replace it with another charge. Cash tender and change are shown at the register. Stored payment amounts are the amounts retained, and the receipt uses stored order data.

## Printing

Use the receipt’s 58 or 80 mm link, match the browser printer paper width and print at actual size. This is a store receipt and is not a fiscal receipt. Cashiers can reprint their own sales, and finance managers can reprint authorized sales from history.

On the labels page, select variants and quantities on the current page, then print at actual size. Labels render Code 128 from the exact stored printable ASCII strings, with the checksum and quiet zones. Longer barcodes need wider label stock. The page does not alter catalog identifiers. Label access uses POS sales permission or authorized catalog management.

The original ADETTO logo file is still unavailable. The shared brand partial uses the text fallback. D3 requires no schema, permission seed or dependency changes. It does not add offline POS, terminal integration, vendor printer drivers, gateway refunds or exchange price settlement.

## Phase E1 verification

- Test cashier versus admin login, direct routes, own versus other shift/receipt access, duplicate opening and management cash movements.
- Verify cash reconciliation with cash, card and website payments, repeated closing and concurrent post/close requests.
- Scan rapidly with real HID devices, including leading zeros, unknown codes, repeated scans, quantity edits and stale stock or discount changes.
- Simulate dropped responses, replays after closure, tab refresh, payment collected with rejected posting and same-key payload mismatch.
- Print and re-scan labels and both receipt widths on actual printers. Verify printable ASCII, paper margins, quiet zones and long codes on suitable label stock.
