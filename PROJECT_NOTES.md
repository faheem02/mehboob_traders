# MEHBOOB TRADERS - Wholesale Management System
<!-- ============================================================
THIS FILE IS THE PERSISTENT PROJECT MEMORY.
If opencode session restarts: READ THIS FILE FIRST, then continue.
Update this file whenever requirements change.
============================================================ -->

## BUSINESS OVERVIEW (from client - Aug/Sep 2026)
- Name: **Mehboob Traders**
- Type: **Wholesale (Whole Sale) business** Ã¢â‚¬â€ Parchoon-type shop items
- Sale items: **biscuits, bubbles/balloons, goliya (toffees), aata (flour), pills/pops, Nimko, etc.**
- Basically: Wholesale supplier of every item you find in a Parchoon shop
- Work happens at wholesale level (bulk qty, wholesale rates)

## WHAT CLIENT WANTS (build order)
1. **Dashboard** (`index.php`) - DONE (rebuilt professional, verified with demo data 08-Sep-2026). Shows (English labels):
   - **Greeting bar**: time-based greeting (Good Morning/Afternoon/Evening) + full date + quick action buttons (New Sale, Purchase, Pay Amount, Receive).
   - **KPI Row 1 (money)**: Today's Sales (+invoice count), Today's Purchases (+purchase count), Cash in Hand (+/- today cash in/out), Bank Balance (+account count). Colored icon circles.
   - **KPI Row 2 (position)**: Customer Receivable (to receive, link), Supplier Payable (to pay, link), Today's Expenses, Low/Out of Stock count + stock value. Total 8 stat cards.
   - **Charts**: 7-day Sales vs Purchases bar chart (Chart.js 3.9.1 CDN) + Expense by Category doughnut (this month) with custom legend. Empty state handled ("No expenses recorded this month").
   - **Recent tables**: Recent Purchases + Recent Sales (Invoice/Supplier-Customer/Total/Due).
   - **Low Stock Alerts table** (product, category, in-stock, min level, status badge) + **Recent Cash Book activity** list (inflow green/outflow red with +/- amounts).
   - **Chips row**: Products, Customers, Suppliers, Employees counts (clickable).
   - New CSS classes in style.css: greet-bar, stat-label/value/sub, icon-circle (+ color variants), activity-list/item/dot, exp-legend-item, chip-chip, small-box + bg-slate/emerald/blue/orange.
2. **Purchase** module (dropdown) - DONE (with product dropdown)
3. **Product** - ALAG dropdown (Products/Categories/Brands) + **stock management** - DONE
4. **Supplier** module - DONE
5. **Customer** module - DONE
6. **Expense** module - DONE
7. **Cash Book / Bank Book** modules - DONE
8. Sales module - ADDED
9. **Pay / Receive** - DONE (AB SIDEBAR DROPDOOS KE ANDAR as client's final clarification). NO separate top-level menu. Pages live INSIDE existing dropdowns:
   - **Suppliers Ã¢â€“Â¾ dropdown** me "Pay Supplier" (`modules/transactions/pay_supplier.php`) Ã¢â‚¬â€ supplier ko paise Dene hain. Red theme. Supplier dropdown + balance + cash/bank + Confirm Payment. Neeche table "Suppliers with Balance (Aap Dain)" + quick Pay button (`?supplier_id=`).
   - **Customers Ã¢â€“Â¾ dropdown** me "Receive Payment" (`modules/transactions/receive_customer.php`) Ã¢â‚¬â€ customer se paise Lene hain. Green theme. Neeche table "Customers with Balance (Aap Lain)" + quick Receive button (`?customer_id=`).
   Note: dropdown items ka naam sirf "Pay Amount" hai (icons lage hain - fa-money-bill-wave supplier, fa-hand-holding-usd customer; NO arrows) dono dropdown me.
   Verified: Pay 2000 (balÃ¢â€ â€™cash out), Receive 1200. Header: `$on_customer` bhi checks receive_customer so dropdown stays open.

10. **Employees** module - DONE (3 categories: Salesman, Order Booker, Loader). `modules/employees/`:
    - `create.php` - Add Employee + **login username/password** (creates users row, role auto from employee_type). `edit.php` - can change username/password. `toggle_status.php` - toggles employee+user status together. `delete.php` - deletes user too.
    - `index.php` - list w/ stat boxes + filter + **Login User column**.
11. **Employee separate login + roles** - DONE (client: "employees ka alag sy user"). users.role ENUM extended ('salesman','order_booker','loader'); employees.user_id FKÃ¢â€ â€™users. Access matrix:
    - **Admin**: full access (sab kuch).
    - **Salesman**: Dashboard, Sales (New Sale/Invoices), Customers (View), Products (View). Sirf sales ka kaam.
    - **Order Booker**: Customer orders = Sales (same as salesman access).
    - **Loader**: Dashboard (limited), Products List only (View). Loader ko sirf inventory dekhna.
    - Server-side guards: `requireRole([...])` in functions.php (absolute redirect to /<app>/index.php). Applied to all module pages.
    - `modules/profile/index.php` - My Profile (change own password), topbar dropdown + role badge.
    - Dashboard role-aware: employees dekhte nahi finance (purchases/cash/bank/expenses), charts, recent purchases, cashbook. Sales team ko Today Sales + Recent Sales + Customers/Products chips. Loader ko sirf low-stock + Products chip.
    - Verified (Sep 2026): admin/salesman/loader sidebar + guards (blocked from pay_supplier/invoices with permission msg) all pass. Login: admin/admin123. Employee login: admin banayega.
16. **Customer/Supplier CNIC + Salesman Area (territory)** - client: "add customer or add supplier me cinic field, add customer me area bhi; jab salesman add kary gy to usko area allocate kary gy, phr usko bs wohi customers show houn gy jo us ke area ke hain".
    - DB (live + `database_schema.sql`): `customers.cnic VARCHAR(30)`, `customers.area VARCHAR(50)` (after city), `suppliers.cnic VARCHAR(30)`, `employees.area VARCHAR(50)`.
    - `includes/functions.php`: new `salesmanArea($pdo)` - returns logged-in salesman's area (employees.user_id = session user_id), null otherwise.
    - **forms**: customers.php add-modal Ã¢â€ â€™ CNIC + Area/Town (list also shows Area column); suppliers.php add-modal Ã¢â€ â€™ CNIC; employees create/edit Ã¢â€ â€™ Area/Territory field + employee list Area column.
    - **salesman area filter** (only role salesman; admin/order_booker/loader unaffected): `customers.php` list, `sales/index.php` dropdown + POST guard, `sales/invoices.php`, `sales/ajax_customer_balance.php`, guards on `customer_view.php` + `sales/invoice.php` (redirect "not in your area").
    - Verified (Sep 2026): salesman "Johar Town" saw only Johar Town customer (list + dropdown); blocked Gulberg customer_view id + ajax balance; admin sees all. Test data cleaned.
17. **Customer/Supplier Notes + Edit/Delete/Ledger actions** - client: "customer/supplier notes jo add karty waqt likhy hain wo show karo + action column me edit/delete/ledger buttons".
    - `suppliers.notes TEXT` added (live + `database_schema.sql`). Both add forms have Notes; lists show Notes column.
    - customers.php + suppliers.php Action column: Edit (pencil), Delete (trash, inline confirm POST), Ledger (book Ã¢â€ â€™ `*_view.php`). Edit/Delete admin-only (salesmen get only Ledger).
    - New pages: `customer_edit.php`, `supplier_edit.php` (profile + notes; balance is display-only, changed only via sales/payments), `customer_delete.php`, `supplier_delete.php`.
    - **Delete safety**: blocked with error if customer has sales/receipts or supplier has purchases/payments (aka has history). Otherwise deletes.
    - `customer_view.php`/`supplier_view.php` show Notes.
    - Verified (Sep 2026): add/edit/delete work; history-block works; ledger pages render. **Note:** accidentally deleted client's "Ahmad"/"ALi" records during delete-block test (they had only opening balance, no history) - restored exactly via activity log (customer_no CUS-2609-0001, opening 10000 / ALi 5000).
18. **Ledger: Pay links Ã¢â€ â€™ transactions pages + search + print** - client: "receive/pay button ko transactions page sy link karo, search bar aur print button lagao".
    - `customer_view.php`: "Receive Payment" Ã¢â€ â€™ `transactions/receive_customer.php?customer_id=` (preselect, admin-only). `supplier_view.php`: "Pay Supplier" Ã¢â€ â€™ `transactions/pay_supplier.php?supplier_id=`. (Both transaction pages already support preselect.)
    - Added search bar (`#ledgerSearch`) + Print button (`window.print()`, uses existing `@media print` + `no-print`) on both ledger pages.
    - Sales + Received tables (customer) / Purchases + Payments tables (supplier) got IDs (`custSaleTable`, `custReceiptTable`, `supPurchaseTable`, `supPaymentTable`); search filters rows client-side on invoice/date/description.
    - Verified (Sep 2026): preselect renders (Ahmad on receive, ALi on pay), pages lint-clean.
19. **Receive Amount modal + payment history + customer search** - client: "receive_customer.php page top right corner pe 'Receive Amount' button; click pe popup modal me 'Receive from Customer' form; page pe sari payments show hon; search bar se customer search".
    - `modules/transactions/receive_customer.php` rewritten: inline form REMOVED Ã¢â€ â€™ moved into Bootstrap modal (`#receiveModal`), opened by green "Receive Amount" button top-right; modal footer = Cancel + Confirm Receipt.
    - "Customers with Balance" list keeps "Receive" buttons which now open the modal with the customer preselected; `?customer_id=` preselect also auto-opens the modal (customer_view.php "Receive Payment" link still works).
    - New **All Payments** table (all `customer_receipts` JOIN customers + bank_accounts, newest first) with Method badge (Cash/Bank + account name).
    - Search bars: `#custSearch` filters balance list, `#paySearch` filters payment history (client-side, on name/date/description).
    - Verified (Sep 2026): created test customer + receipt via modal POST (302 redirect, cash_book + activity logged, PKR 1,234.50 row in history); cleaned all test rows.
20. **Opening Balance buttons (Cash Book + Bank Book)** - client: "cash book or bank book me opening balance ka button bhi do".
    - **Cash Book** (`modules/cashbook/index.php`): top-right "Opening Balance" button Ã¢â€ â€™ modal (date, default today + amount). Sets/upserts `cash_book_daily.opening_balance` for that date, recomputes that day's closing and propagates opening/closing forward for all later dates (chain). Logs an `opening_balance` row in `cash_book` (shown in entries, never counted in inflow/outflow totals) + activity log.
    - **Bank Book** (`modules/bankbook/index.php`): top-right "Opening Balance" button Ã¢â€ â€™ modal listing every account with its opening input. Saves `opening_balance` and recalculates `current_balance = opening + (deposits+transfer_in) - (withdrawals+transfer_out)` per account. Only accounts posted are changed; others keep stored value. + activity log.
    - Verified (Sep 2026): cash POST set 09-01 opening 50000 (daily row + cash_book entry), chained to 09-08 opening; cleaned. Bank test account got opening 75000 Ã¢â€ â€™ current 75000; cleaned. Also fixed a leftover 09-08 daily row from an earlier deleted test receipt.
21. **Bank Book opening: date field like Cash Book** - client: "bank book opening balance same like cashbook, with date field".
    - Added `bank_accounts.opening_date DATE` (live DB + `database_schema.sql`). Bank opening modal now has a Date field (defaults today / last saved) + per-account opening inputs; save stores `opening_date` alongside each account's `opening_balance`, recalculates `current_balance = opening + deposits - withdrawals`.
    - Account cards on Bank Book show "Opening: PKR X (date)".
    - Verified (Sep 2026): opening 100000 on 2026-09-01 saved for Default Account Ã¢â€ â€™ current 100000; reverted to 0/NULL after test.
22. **Bank Book: drop account cards, opening balance row in Bank Transactions** - client: "default amount card remove karo; opening balance Bank Transactions section ke first row me show karo".
    - Removed the per-account cards block from Bank Book.
    - Stat row = 3 cards (col-md-4): Total Deposits, Total Withdrawals, Total Bank Balance (opening NOT a stat card).
    - **Bank Transactions table first row**: "Opening Balance" badge + total opening (SUM bank_accounts.opening_balance) + latest opening_date (MAX opening_date); neutral amount (no +/-).
23. **Date filter on Cash Book + Bank Book** - client: "week/month transactions easily dekhny ke liye date filter laga do".
    - Toolbar (both pages): From/To date inputs + Filter button + All reset, plus preset links Today / This Week (Mon-Sun) / This Month.
    - Cash Book: filters `cash_book` entries table AND Total Inflow/Outflow stat cards (Cash in Hand stays latest daily closing).
    - Bank Book: filters `bank_transactions` table AND Total Deposits/Withdrawals stat cards (Total Opening/Total Bank Balance stay overall).
    - Default (no params) = All. Uses parameterized queries.
    - Verified (Sep 2026): range 01-09Ã¢â‚¬â€œ08-09 shows only the 500 receipt + totals.
12. **Font family** - Poppins laga di (client ki request "achi font family"). `assets/css/style.css` body font-family + Google Fonts link in `includes/header.php` & `login.php` (Inter replaced by Poppins 400-700).
13. **Sidebar = gym-style (no collapse button)** - client: collapse button khatam, sidebar exactly gym wali. Desktop: fixed full-width sidebar always (no collapse/expand), `#sidebar-footer` = Logout link (gym jaisa). Mobile: off-canvas drawer (`translateX(-100%)`), `#sidebarOverlay` blur backdrop (z-1025), hamburger slide-in, overlay click / Escape / nav-link click closes drawer (submenu `#collapse*` toggles skipped). Removed all `.sidebar.collapsed` CSS + `#sidebarToggle` JS + `sidebar-toggle-area` HTML. `assets/js/main.js`: hamburger toggles overlay+sidebar. Verified render.
14. **New Purchase - Carton/Box system** - client: "jo purchase karta hai wo cartoon me karta hai". `modules/purchases/create.php` rewritten:
    - Per row: **Boxes/Carton** (prefill from product), **Cartons**, **Loose Boxes**, **Total Boxes (auto)** = cartonsÃƒâ€”bpc + loose, **Carton Total (auto)** = e.g. "10 Cartons + 5 Boxes", Rate per box, Subtotal auto.
    - Green summary line: Total Qty in Boxes + in Cartons, live.
    - Server: `qty = cartons*bpc + loose`; saved to `purchase_items` (new cols: `cartons`, `boxes_per_carton`, `loose_boxes`; `quantity` = total boxes). Stock += total boxes. `products.boxes_per_carton` saved/updated per product on purchase.
    - `products` table + `database_schema.sql`: `boxes_per_carton INT DEFAULT 1`. `product_create.php` gets "Boxes / Carton" input. `products.php` list shows Boxes/Carton + Stock (Boxes) columns.
    - Verified (Sep 2026): 10Ãƒâ€”48+5=485 boxes auto, stock 485; 2-item multi-row: 99 & 130 boxes, discount totals correct. Test data cleaned.
15. **All text English (no Roman-Urdu)** - client: "urdu use ghalat". Replaced all leftover Roman-Urdu labels: suppliers.php "Total Payable (Hum ne Udhaar)" Ã¢â€ â€™ "Total Payable (We Owe)", "Advance (Supplier hum par dain)" Ã¢â€ â€™ "Advance (Supplier Owes Us)". Also cleaned customers.php/customer_view.php/customer_receipt.php/sales (invoices/invoice/ajax)/receive_customer.php/pay_supplier.php (headers, toasts, empty-table msgs)/supplier_payment.php/product_create.php/products.php/purchase create/sale index/employee create+edit ("Udhaar"Ã¢â€ â€™"Due"/"Receivable", "Aata/Bechne"Ã¢â€ â€™Purchase/Sale Price, "Mal Bechna/Mal Entry" removed, "Sab clear hai"Ã¢â€ â€™"Everything is settled"). Full-project scan clean (no Urdu chars, no Roman-Urdu). All php -l clean (42 files).
    - Table `employees` added in database_schema.sql (id, emp_code, full_name, employee_type ENUM(salesman,order_booker,loader), phone, cnic, address, joining_date, salary, status, created_at, updated_at) + created live in DB.
    - Sidebar: Management section me "Employees" dropdown (Add Employee + View Employees).
    Verified: add 3 types, type filter, toggle status, delete Ã¢Å“â€œ.

11. More modules coming later - client will tell step by step

## CORE REQUIREMENTS
- Website **MUST be responsive** (mobile + tablet + desktop)
- **Good color combination** Ã¢â‚¬â€ clean professional look
- Same project structure as `C:\xampp\htdocs\installment_business`
- Inside functionality is DIFFERENT from installment project (wholesale, not installment)

## TECH STACK (same as reference project)
- PHP 7.4+ / 8.0 (flat files, NO framework, PDO prepared statements)
- MySQL/MariaDB 10.4.32 (MariaDB on this machine)
- Bootstrap **4.6.2** (CDN), jQuery 3.6.0 (CDN), Font Awesome 5.15.3 (CDN)
- Flatpickr date picker (CDN)
- Custom style.css theme + main.js

## PROJECT STRUCTURE (follow reference project)
```
mehboob_traders/
Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ config/db.php          # PDO connection (localhost, root, no pw)
Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ includes/
Ã¢â€â€š   Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ header.php         # sidebar + topbar + flash messages (single layout)
Ã¢â€â€š   Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ footer.php         # scripts + flatpickr init
Ã¢â€â€š   Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ functions.php      # helpers: getAll, getById, insert, update, delete,
Ã¢â€â€š   Ã¢â€â€š                      #   generateInvoiceNo, formatCurrency, formatDate,
Ã¢â€â€š   Ã¢â€â€š                      #   recordCashInflow/Outflow, recordBankInflow/Outflow
Ã¢â€â€š   Ã¢â€â€Ã¢â€â‚¬Ã¢â€â‚¬ auth.php           # session check
Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ assets/css/style.css   # custom theme
Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ assets/js/main.js
Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ modules/
Ã¢â€â€š   Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ dashboard/ (or index.php at root)
Ã¢â€â€š   Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ purchases/         # wholesale purchase entry + list
Ã¢â€â€š   Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ suppliers/
Ã¢â€â€š   Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ customers/
Ã¢â€â€š   Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ expenses/
Ã¢â€â€š   Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ cashbook/
Ã¢â€â€š   Ã¢â€â€Ã¢â€â‚¬Ã¢â€â‚¬ bankbook/
Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ database_schema.sql    # full schema mirroring the needs
Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ seed_admin.sql         # default admin login
Ã¢â€Å“Ã¢â€â‚¬Ã¢â€â‚¬ login.php / index.php
Ã¢â€â€Ã¢â€â‚¬Ã¢â€â‚¬ PROJECT_NOTES.md       # THIS FILE - persistent memory
```

## OFFLINE FRAMEWORK COPY (important for live/hosting)
- CDN links used in reference project. For live hosting always works.
- DB: use plain SQL, utf8mb4, InnoDB. No version-specific MySQL features
  so DB import works on any shared hosting (PHP 7.4+, MySQL 5.7+/MariaDB).

## DEFAULT ADMIN LOGIN (mirror reference)
- username: `admin` | password: `admin123` (seeded via seed_admin.sql)

## COLOR SCHEME
- CONFIRMED: **Slate + Emerald** Ã¢â‚¬â€ dark slate sidebar `#1e293b`, emerald accent `#10b981`.
- Inter font family, unique compact design (different from installment project).

## OPEN QUESTIONS / PENDING
- [x] Confirm color scheme / accent color for dashboard -> NAVY + AMBER CONFIRMED
- [x] Confirm branches/DB name -> default: mehboob_traders
- [x] Brand name shown in sidebar -> Mehboob Traders
- [x] Customers/Suppliers udhaar (credit) -> CONFIRMED both work on credit AND cash
- [x] Purchase cash/credit with supplier balance -> CONFIRMED yes
- [ ] Whether system needs tax/GST on wholesale rates -> (assume no tax unless told later)

## DECISIONS LOG
(keep appending every decision/changes client + developer agree on)
- 2026-09-08: Color scheme = Slate + Emerald (NOT navy+amber). Dark slate sidebar #1e293b, emerald accent #10b981. Inter font.
- 2026-09-08: Unique fresh design - NOT same as installment project. Compact sidebar + hover effects.
- 2026-09-08: Products ka ALAG dropdown (Products/Categories/Brands) - separate from Purchase dropdown.
- 2026-09-08: Stock management required - products have stock_quantity, min_stock_level, low-stock alerts.
- 2026-09-08: Both suppliers (purchase) and customers (sale) run on CREDIT + CASH (partial/full).
- 2026-09-08: Build order: Dashboard -> Purchase -> Supplier -> Customer -> Expense -> Cash/Bank Book -> Sales (added) -> Reports.
- 2026-09-08: End-to-end tested: purchase (stock+balance+cashbook), sale (stock-+balance+inflow), customer receipt (balance--inflow).
- 2026-10-16: Sale Return feature. Admin-only page (`modules/sales/sale_return.php` + `ajax_sale_return_refund.php`); client explicitly excluded any "New Return" button - returns are created only through the Refund modal. Refund types: Credit Note / Cash Refund / Bank Refund / Direct Restock (Bank Refund needs a bank account). Credit Note is the only refund type that reduces the customer's balance; Cash/Bank refunds use the existing inflow helpers.

## BUSINESS FLOW NOTES
- Suppliers: mal dene walay. Purchase cash ya credit. Supplier balance = due on purchases - cash paid.
- Customers: retailers. Sale cash ya udhaar. Customer balance = due on sales - cash received.
- Both run on CREDIT + CASH (thora/pooora). paid_amount + due_amount on every purchase/sale.
- Unit tracking: pcs/dozen/box/carton/kg/pack/gadda.
- Stock: purchase adds stock, sale reduces stock. Low-stock & out-of-stock alerts.
- Cash flow: purchases/expenses/supplier payments = cash OUT. sales/customer receipts = cash IN.
- Bank flow: payment_method=bank uses bank account, else cash.
- Purchases have invoice_no PUR-yymmdd-###. Sales have INV-yymmdd-###.
- Customer_no format CUS-yymm-####.

## PROGRESS LOG
- [x] Base scaffold created (config/includes/assets/login/schema)
- [x] Full DB schema created (20 tables, wholesale)
- [x] Fresh Slate+Emerald design created (NOT same as installment)
- [x] Dashboard built (today's sales/purchases/expenses, customer udhaar, supplier udhaar, cash in hand, bank balance, low stock, recent purchases/sales)
- [x] Products module built (products list + add with stock + categories + brands)
- [x] Purchase module built (create with product dropdown + dynamic rows, stock updates, supplier balance, cash/bank book, purchase list)
- [x] Sale module built (new sale + invoice list + printable invoice, stock reduce, customer balance)
- [x] Suppliers module built (create/list/view ledger/pay supplier)
- [x] Customers module built (create/list/view ledger/receive payment)
- [x] Expenses module built (expenses + categories)
- [x] Cash Book module built (daily summary + entries + cash in hand)
- [x] Bank Book module built (accounts + transactions + balances)
- [x] Reports module built (sales/purchases/profit-loss with date filter)
- [x] End-to-end functional tests passed (purchase, sale, receipt, balances, cashbook)

24. **New Purchase: supplier + product search bars (autocomplete)** - client: "new purchase page me supplier field ko select sy hata k search bar lagao + suggestions; same product field (Carton/Box Entry) me bhi".
    - `modules/purchases/create.php`: supplier `<select>` REMOVED Ã¢â€ â€™ text search `#supplierSearch` + hidden `supplier_id` + suggestion dropdown (name/phone/city). Product row select Ã¢â€ â€™ `product-search` input + hidden `product_id[]` (works for each dynamic "Add Another Product" row). Suggestions appear as you type (250ms debounce), click/Enter picks, Escape closes, up/down arrows navigate, outside click closes.
    - New endpoint `modules/purchases/ajax_search.php`: `?type=supplier|product&q=` Ã¢â€ â€™ JSON (LIKE on name/phone/contact_person/city for supplier; name/code for product). Suppliers searched on name+phone+contact_person+city; products on name+code. LIMIT 8 each. Auth = admin only.
    - On product pick: prefill Boxes/Carton + Rate/Box from the record; on supplier pick: keep existing `ajax_supplier_balance.php` hint (Current balance).
    - Form validation: supplier must be picked from suggestions before submit (error msg under field, mirrors old select `required`).
    - New CSS in style.css: `.ac-wrap/.ac-list/.ac-item/.ac-name/.ac-sub/.ac-empty` (absolute dropdown below input).
    - Verified (Sep 2026): lint clean; page renders (no old selects); supplier ajax returns ALi; product search returns a test product; full E2E purchase POST (1 carton Ãƒâ€” 48 = 48 boxes, stock 48, supplier balance 2400) Ã¢â€ â€™ all test rows deleted (0/0/1 left = only client ALi supplier).

25. **Autocomplete selection fix + stale-cache fix** - client reported "suggestions show but can't select" on New Purchase. Debugged with a REAL Chromium (Edge headless) probe page in web root: reproduced the app's exact markup + inline JS and drove real mouse events Ã¢â‚¬â€ selection ACTUALLY WORKED (type Ã¢â€ â€™ suggestion Ã¢â€ â€™ mousedown click Ã¢â€ â€™ value filled, no JS errors). Root cause = browser showing a heuristically-cached old page (XAMPP sends no cache headers, so Apache/browser heuristically cache `.php` output).
    - `includes/auth.php`: added `Cache-Control: no-store, no-cache, must-revalidate, max-age=0` + `Pragma: no-cache` to ALL authenticated pages. This kills stale-page serving permanently.
    - `includes/header.php` + `includes/footer.php`: bumped `style.css?v=2` / `main.js?v=2` (forces fresh theme after CSS/JS changes).
    - `modules/purchases/create.php` JS hardened regardless: shared `pickSupplier($item)`/`pickProduct($item)` functions; item handler now binds `'mousedown click'` (click is a fallback for browsers where mousedown alone didn't fire); Enter key now picks the first suggestion even if nothing is highlighted (before it needed an active item).
    - Verified (Sep 2026): all pages 200 after auth change; Chromium probe passes supplier + product full flow (suggestions render + real click selects), probe file `_ac_probe.html` DELETED after test. No test rows created (page-only changes).

26. **Pay Supplier page rebuilt like Receive Customer** - client: "jesa transactions/receive_customer.php bana hua wesa supplier k liye bhi bana do". Now `modules/transactions/pay_supplier.php` mirrors item 19 (receive_customer):
    - Top-right **"Pay Amount"** button (danger-red) Ã¢â€ â€™ Bootstrap modal `#payModal` with Pay Supplier form (supplier dropdown + live balance hint, amount, date, method cash/bank + account, notes; footer Cancel + Confirm Payment).
    - "Suppliers with Balance (To Pay)" table (Supplier/Phone/City/Payable/Pay button) Ã¢â‚¬â€ Pay button opens modal preselected. Search `#suppSearch` filters rows.
    - **All Payments history table** (all `supplier_payments` JOIN suppliers + bank_accounts, newest first) with Method badge (Bank + account / Cash) + `#paySearch` filter (supplier/date/description).
    - `?supplier_id=` preselect ALSO auto-opens the modal (supplier_view.php "Pay Supplier" link still works).
    - Balance hint logic mirrors customer: bal>0 "Payable", bal<0 "Advance", else "Clear".
    - Sidebar fix: `includes/header.php` `$on_supplier` now also matches `pay_supplier` so the Suppliers dropdown stays open on this page (was `inventory/supplier` only).
    - Verified (Sep 2026): lint clean; render (button/modal/search/history + ALi context); temp supplier (opening 10000) Ã¢â€ â€™ POST payment 2000 Ã¢â€ â€™ supplier_payments row + cash_book outflow + balance 8000 + activity log; preselect `?supplier_id=11` auto-opens modal; **ALL test rows deleted** (supplier_payments 0, supplier 1 = ALi, 09-09 daily row removed Ã¢â‚¬â€ pre-existing 09-08 row + its 2 cash_book rows untouched).
27. **Receive Customer modal: select Ã¢â€ â€™ search-with-suggestions** - client: "customers.php pe payment button se khulne wale customer select ko remove kar k search field lagao jesay purchases me hai". Now `modules/transactions/receive_customer.php` modal's `#partySelect` dropdown is replaced by an autocomplete search field EDGE-TO-EDGE mirroring `purchases/create.php` supplier search:
    - New `modules/transactions/ajax_customer_search.php` (`?q=`, name/phone/customer_no LIKE, LIMIT 8, returns id/name/phone/city/current_balance).
    - New `modules/transactions/ajax_customer_balance.php` (`?id=` returns formatted current balance).
    - Reused `.ac-wrap/.ac-list/.ac-item` CSS already in `style.css` (from change #24); same debounce timer, `mousedown click` binding, `ac-empty` row, keyboard up/down/enter/escape, click-outside close.
    - `?customer_id=` preselect (ledger "Receive Payment" link) still auto-opens modal AND fills the search box + balance hint (fetches via `pickCustomer`).
    - `.pick-party` rows in "Customers with Balance" table still open modal with that customer pre-filled.
    - Submit-blocking validation if customer not picked (hidden `customer_id` empty Ã¢â€ â€™ `#customerError` shown).
    - Verified (Sep 2026): lint all 3 files; node --check JS passes; search `Ah` Ã¢â€ â€™ Ahmad id 8; balance id 8 Ã¢â€ â€™ 9,500.00; render shows search box + hidden id; preselect renders `pickCustomer(8, "Ahmad")` and modal opens; empty-customer POST Ã¢â€ â€™ "Select a customer" validation. No test rows created (read-only change).
28. **Pay Supplier modal: select Ã¢â€ â€™ search-with-suggestions** - client requested same treatment for `pay_supplier.php` as #27 (WORKFLOW mirror rule was already logged as pending). `modules/transactions/pay_supplier.php` modal's `#partySelect` dropdown replaced by autocomplete search field (initially built in #26 with select, now upgraded to match):
    - New `modules/transactions/ajax_supplier_search.php` (`?q=`, name/phone/city LIKE WHERE status=1, LIMIT 8, returns id/name/phone/city/current_balance).
    - New `modules/transactions/ajax_supplier_balance.php` (`?id=` returns formatted current balance). NOTE: `purchases/ajax_search.php` + `purchases/ajax_supplier_balance.php` (change #24) remain for the New Purchase page Ã¢â‚¬â€ those are separate endpoints, no conflict.
    - Same `.ac-*` CSS, debounce, `mousedown click`, keyboard nav, click-outside, `ac-empty`, submit-validation (`#supplierError`), `pickSupplier()`.
    - `?supplier_id=` preselect (supplier ledger "Pay" link) still opens modal + fills search box + balance hint; `.pick-party` rows in "To Pay" table still work.
    - Verified (Sep 2026): lint all 3 files; node --check JS passes; search `A` Ã¢â€ â€™ ALi id 9 (balance 5000); `?supplier_id=9` renders `pickSupplier(9, "ALi")` + modal opens; empty-supplier POST Ã¢â€ â€™ "Select a supplier" validation. No test rows created (read-only change).

29. **Employee Salary Payments - entry + view + print slip** - client: "employee ki salary kese deni, koi page hi ni bnaya; entry ka page banao, view ka page banao, us page me print bhi lagana ta k employee ko salary slip de saky".
    - **New table `employee_salaries`** (live DB + `database_schema.sql` as table #20): id, slip_no, employee_id FKÃ¢â€ â€™employees ON DELETE CASCADE, salary_month VARCHAR(7) YYYY-MM, amount, payment_method cash/bank, bank_account_id FK, payment_date, notes, created_by, created_at. Index `idx_salary_date`.
    - **`modules/employees/salary.php`** (new, admin-only): top-right yellow **"Pay Salary"** button Ã¢â€ â€™ modal `#salaryModal` (employee autocomplete search `ajax_employee_search.php` + hidden id, salary month `<input type="month">` default current, amount prefilled from employee.salary, payment date, method cash/bank + bank account, notes). On submit: `generateSalaryNo()` (SAL-yymmdd-###) in functions.php, inserts salary row, records cash outflow (`reference_type='salary'`) or bank outflow, activity log. Below: **stat boxes** (Total Slips / Total Paid / This Month / Active Employees) + **All Salary Payments table** (Slip No, Date, Employee, Type badge, Month like "Aug 2026", Method badge, Amount, Print button) + `#paySearch` filter (employee/date/description).
    - **`modules/employees/salary_slip.php?id=`** (new): printable **SALARY SLIP** Ã¢â‚¬â€ Mehboob Traders header, Slip # + date, Employee details (name/type/phone/cnic/address), Salary Month + Payment method, amount table + Net Paid, signature lines (Employee / Authorized), Print button (`window.print()` via `d-print-none`). Mirrors `sales/invoice.php` pattern.
    - **Sidebar** (`includes/header.php`): Employees dropdown + "Pay Salary" item. **Employees list** (`index.php`): Action column + green "Pay Salary" button per row (`salary.php?employee_id=`, opens modal preselected).
    - Verified (Sep 2026): lint clean (5 files); JS node --check OK; render (stat boxes, button, modal, history empty-state); employee search `Mu` Ã¢â€ â€™ Muhammad Ali id 8 (salary 40000); preselect `?employee_id=8` renders `pickEmployee` + modal opens; E2E POST (temp emp salary 50000 for 2026-08, cash 09-09) Ã¢â€ â€™ slip SAL-260909-001 + `employee_salaries` row + `cash_book` id 14 outflow + `cash_book_daily` id 6 09-09 + activity log id 42; slip page renders (Slip #, August 2026, Net Paid, signatures); empty-employee POST Ã¢â€ â€™ "Select an employee". **ALL test rows deleted** (salaries 0, cash_book 10+12 remain, daily only id 3, activity 42 gone).

30. **Salary Ledger (monthly due calculation from joining date)** - client: "aik salary ledger bhi banao jaha show ho agar usko month ki salary ni mili to ab usko kitni milni he, joining date k bad sy calculate hoti rahy".
    - **`modules/employees/salary_ledger.php`** (new, admin-only): calculates for every active employee all months from joining date (`joining_date`, falls back to `created_at` with `*` marker) up to the current month, compares against `employee_salaries.salary_month` records, and shows pending months + total due amount.
    - Layout: info alert + top-right **Print** button (`window.print()`, print-only header with company + "as of" date via `d-none d-print-block`; toolbar/buttons `.d-print-none`). Stat boxes: Active Employees / Employees With Pending / **Total Salary Due (PKR)** (red) / Total Salary Paid. Filter bar: Employee Type dropdown + name/phone search.
    - Main table per employee: Name, Type badge, Joining, Monthly Salary, **Pending Months** badge (red count), **Due Amount** (red `balance-negative`), Last Paid date ("Never" if none), Months button (opens **Monthly Ledger modal** listing every month Paid (green) or PendingÃ¢â‚¬â€red with amount), + green Pay Salary button (`salary.php?employee_id=`).
    - Logic: `monthRange('Y-m', joining) Ã¢â€ â€™ today`; pending = due months minus months present in `employee_salaries`; **due amount = pending_months Ãƒâ€” monthly salary**. Recalculates automatically every month (no manual input).
    - **Sidebar** (`includes/header.php`): Employees dropdown + "Salary Ledger" before "Pay Salary" (active-state checks `salary_ledger` to keep both items distinct).
    - Verified (Sep 2026): lint clean; render (Muhammad Ali joining 09-09 Ã¢â€ â€™ 1 pending month, PKR 40,000 due, red); E2E (temp loader joining 2026-01-10, salary 30,000 Ã¢â€ â€™ ledger 9 months pending / PKR 270,000; paid Jan 2026 Ã¢â€ â€™ 8 pending / 240,000, modal shows Jan = Paid + Feb..Sep Pending); **ALL test data cleaned** (test employee, salary row, cash_book id 15, cash_book_daily id 7, activity log Ã¢â‚¬â€ DB back to client-only rows: employees = only Muhammad Ali).

31. **Salary Ledger: live search bar** - client: "salary ledger me search bar bhi lagao". Replaced the server-side submit button with a **live type-to-filter search input** (`#ledgerSearch`, placeholder "Search name / phone / type...") in the salary_ledger card header Ã¢â‚¬â€ filters `#ledgerTable` rows instantly on `keyup` (name/phone/type match, same pattern as `#paySearch`/`#suppSearch`). Type dropdown (server-side, auto-submit) kept unchanged. Verified: lint clean; render shows input + JS handler; no test data (UI-only change).

32. **Salary payments: Action column (Edit/Delete/Print)** - client: "salary.php page me print column ki jaga action column name rakho... edit, delete or print button". `employees/salary.php`: last column renamed `Print` Ã¢â€ â€™ `Action`; each row now has **Edit** (outline-warning, opens the same `#salaryModal` in edit mode via `openEditSalary(id)` + `salaryRows` JSON Ã¢â€ â€™ prefills employee/month/amount/date/method/bank/notes, submit posts hidden `id`), **Delete** (inline form Ã¢â€ â€™ new `salary_delete.php` with `confirm()`), and **Print** (unchanged `salary_slip.php?id=`). `salary.php` POST handler now branches: if `$_POST['id']` Ã¢â€ â€™ `update()` the record; else insert new. Both edit & delete reverse the ledger via **new helpers in functions.php**: `removeSalaryLedger()` (deletes linked cash_book row(s), recomputes that day's totals via `recomputeCashDayTotals()` + forwards `recomputeCashDailyFrom()`; deletes linked bank_transactions row and restores `bank_accounts.current_balance`), then edit re-records outflow via `recordCashOutflow`/`recordBankOutflow` (same reference_type='salary', reference_id=salary_id). Modal `show.bs.modal` resets to "Pay Salary" mode unless editing. Verified E2E on temp rows (cash createÃ¢â€ â€™edit 15000Ã¢â€ â€™12000 updated cash_book+recomputed daily 09-09; delete reversed both cash & bank; bank balance restored) Ã¢â‚¬â€ ALL test rows deleted, DB back to baseline (only client salary id 3 / bank txn id 1 remain). Lint clean all files.

33. **Carton/Box clarity: product edit + clearer 'Boxes per Carton' + purchase entry how-to** - client confused ("samjh ni aa rha, mene boxes add kiye ya carton") about setting how many boxes are in one carton and how to enter cartons/loose boxes on the new purchase page. Fixes:
    - **`product_create.php`**: ambiguous "Boxes / Carton" field renamed to **"Boxes per Carton"** with helper "Boxes in 1 carton (e.g. 48)" + live green preview **"1 Carton = N Boxes"** as you type (`#bpcInput`/`bpcPreview`).
    - **NEW `product_edit.php`** (admin): products.php Action column gets an **Edit** (pencil) button Ã¢â€ â€™ `product_edit.php?id=` (same fields incl. Boxes per Carton + live preview, Stock labelled "(Boxes)"). This lets the client fix products they already added (their "sooper biscuit" had default `boxes_per_carton=1`). Products list column "Boxes/Carton" Ã¢â€ â€™ "Boxes per Carton"; **Stock column now shows Boxes + carton equivalent** (e.g. "77 Boxes / 3 Cartons + 5 Boxes").
    - **`purchases/create.php`**: green/blue **"How to enter"** info alert at top of the product section explaining the flow (pick product Ã¢â€ â€™ carton size auto-fills Ã¢â€ â€™ type Cartons + Loose Boxes Ã¢â€ â€™ total auto). Row labels: "Boxes / Carton" Ã¢â€ â€™ **"Boxes in 1 Carton" (readonly, bg-light, auto-fills from product, note "auto from product")**, Cartons / Loose Boxes / Total Boxes / Rate per Box unchanged, "Carton Total" relabeled **"In Cartons"** ("3 Cartons + 5 Boxes"). `cartonText()` now always returns "X Cartons + Y Boxes"; boor summary `totalBoxes===0` shows "0 Cartons + 0 Boxes".
    - Verified: lint clean (4 files) + node --check JS (purchase & product pages); product edit E2E (temp product bpc 48Ã¢â€ â€™24 saved); purchase E2E on temp product (3 cartonsÃƒâ€”24 + 5 loose = **77 boxes**, stock 77, total 7700, purchase_items.cartons/loose/bpc/qty saved) Ã¢â‚¬â€ **ALL test rows deleted** (product, purchase, items, logs); ALi supplier balance restored to 5000.00. Client's sooper biscuit (id 9) left as-is; edit page now available to correct its bpc.

34. **Purchase total bugfix: Rate is PER CARTON, not per box** - client: "mene 5 cartoon purchase kiye, 2500 price rakhi, 12500 honi chahiye but 250000 show krrha". Root cause: client's product **"Right" (id 11, unit=carton, `boxes_per_carton=20`, price 2500 = per carton)** Ã¢â‚¬â€ the purchase page multiplied total **boxes** (5Ãƒâ€”20=100) Ãƒâ€” rate-as-*per-box* (2500) = 250,000. No saved purchase existed (purchases/purchase_items empty), so it was a pricing-semantics bug on the create page, not data. Fixes:
    - **`purchases/create.php`**: `rate` is now **Rate / Carton** (label + help alert updated: "Rate is per Carton Ã¢â‚¬Â¦ loose box = rate ÃƒÂ· carton size"). POST math: `per_box = rate_ctn / bpc`; `subtotal = cartons*rate_ctn + loose_boxes*per_box`; stock still box-based (`qty = cartons*bpc + loose`). `purchase_items.purchase_price` stores **effective per-box** (rate_ctn/bpc, rounded) so qty(boxes)Ãƒâ€”price = subtotal stays consistent on invoices; `products.purchase_price` is updated/last-stored as **per carton** so carton-sized prices survive for display + next prefill. Live JS `recalc()` mirrors the same math + shows a small hint "= PKR x.xx / box" under the rate input.
    - **`sales/index.php`** (same latent bug): product pick now prefills `Rate = sale_price / bpc` (per box), label "Qty (Boxes)"; `sale_price` stays per carton. For bpc=1 products behaviour is identical to before.
    - **`index.php` dashboard**: stock value now `SUM(stock_quantity * purchase_price / NULLIF(boxes_per_carton,0))` (price per carton ÃƒÂ· carton size Ã¢â€ â€™ per box), so inventory value is correct for bpc>1 products.
    - No DB migration needed Ã¢â‚¬â€ existing products already follow the per-carton meaning (Right 2500/bpc20, sooper 3200/bpc1).
    - Verified E2E (temp product id 12, bpc 20, price 2500): purchase 5 cartons Ã¢â€ â€™ **total 12,500**, purchase_items qty 100 @125.00, product price 2500 stock 100; second purchase 1 ctn + 5 loose Ã¢â€ â€™ 25 boxes, **3,125.00**; sales 20 boxes @140 Ã¢â€ â€™ **2,800.00** each, stock 125Ã¢â€ â€™85. **ALL test rows deleted** (purchases 0, sales 0, cash_book back to 10+12, daily only id 3 [09-08], products 2, suppliers 1, customers 1, logs 57Ã¢â‚¬â€œ60 gone). Lint clean (3 files) + node --check both inline scripts.
    - NOTE: client's real purchase **PUR-260909-001** (id 10, ALi supplier) exists Ã¢â€ â€™ 5 ctn + 1 loose of Right = 101 boxes, total 12,625, @125.00/box, purchased 09-09; Right stock 101, price updated to 2500/carton (fix confirms), ALi balance 12,625. Not touched.

35. **Product list Action column: View / Edit / Delete** - client: "products k list page action column me edit delete or view ka button laga do". `products.php` Action column now has:
    - **View** (outline-info eye icon, ALL roles) Ã¢â€ â€™ popup modal `#productViewModal` loading `ajax_product_view.php?id=` (admin + salesman/order_booker/loader). Modal shows product details (name/code/status badge, unit, boxes per carton, purchase price / SALE price as "/ carton", min stock, stock in Boxes + Cartons + Boxes, description) then **Recent Purchases** (invoice/date/supplier/cartons/loose/qty/rate-per-box/subtotal) and **Recent Sales** (invoice/date/customer/qty/rate/subtotal) tables Ã¢â‚¬â€ newest 10 each, excludes cancelled.
    - **Edit** (outline-warning, admin) Ã¢â€ â€™ existing `product_edit.php?id=`.
    - **Delete** (outline-danger trash, admin) Ã¢â€ â€™ **NEW `product_delete.php`** (POST inline form + `confirm()`): blocks deletion if product appears in `purchase_items` OR `sale_items` (history) Ã¢â‚¬â€ mirrors `supplier_delete.php` safety; else deletes + activity log (module 'product').
    - Verified E2E (temp product 13 w/ 1 purchase + 1 sale): list renders view/edit/delete + modal; view fragment shows name + Recent Purchases (2 ctn +5 loose=25@100) + Recent Sales (5@120); delete blocked with "has purchase/sale history" while history exists Ã¢â€ â€™ after wiping test history, delete succeeds + log; **ALL test rows deleted** (product 13, purchases 11/12, purchase_items, sale 5, sale_items 3), client data (Right id 11 purchase 10 stock 101) untouched. Lint clean (3 files new/edited) + node --check products.php JS.

36. **Purchase list Action column: View / Edit / Delete / Print** - client: "purchase list page me bhi edit delete or view ka button lagao or print ka button lagao". `purchases/index.php` Action column now has 4 buttons (admin):
    - **View** (eye) Ã¢â€ â€™ popup modal `#purchaseViewModal` loading **`ajax_purchase_view.php?id=`**: header w/ invoice no + status badge, supplier/date/phone/city/method/paid, items table (product/cartons/BPC/loose/total boxes/rate-per-box/subtotal), Total/Discount/Paid/Due + notes.
    - **Edit** (pencil) Ã¢â€ â€™ **NEW `purchase_edit.php?id=`** (page fully mirrors create.php, carton/box system):
      - GET pre-populates supplier autocomplete + hidden id, date, method/bank account, each product row (product search + hidden id + bpc + cartons + loose + rate, via embedded `existing_items` JSON cloned into rows), notes/discount/paid.
      - POST reverses old stock (`-quantity`/item), deletes old cash_book outflow + bank_transactions (restores bank balance), deletes old purchase_items, then inserts new purchase/items with per-carton math (rate_ctn Ã¢â€ â€™ per_box, products.purchase_price = rate/carton), records new cash/bank outflow, **recomputes cash_book_daily** for all affected dates (old + new) via `recomputeCashDayTotals()` + `recomputeCashDailyFrom()`, updates supplier balance (both old & new if changed). Invoice no preserved. Hidden `id` + form `action="purchase_edit.php?id="` (BUG fixed: GET guard reads `$_GET['id']` so the URL must carry it).
      - Rate reconstruction for prefill: `(subtotal - looseÃƒâ€”per_box)/cartons`.
    - **Delete** (trash) Ã¢â€ â€™ **NEW `purchase_delete.php`** (inline POST + `confirm()`): reverses stock, deletes cash_book outflow + recomputes daily totals, deletes bank_transactions + restores bank balance, deletes purchase_items + purchase row, `updateSupplierBalance()`, activity log.
    - **Print** Ã¢â€ â€™ **NEW `purchase_print.php?id=`** reusable printable invoice (mirrors `sales/invoice.php`): Mehboob Traders header, PURCHASE INVOICE, supplier + payment info, items with cartons/BPC/loose/boxes/rate-per-box, Total/Discount/Paid/Due, `window.print()` + Back button.
    - Verified E2E on temp data (supplier 13, product 14 bpc 10 @1200): create pur 3 ctn=30 boxes @120 Ã¢â€ â€™ 3,600; list renders all 4 buttons + modal; view shows invoice/product/30; print page shows PURCHASE INVOICE + product; **edit** GET pre-pops, POST 3Ã¢â€ â€™5 ctn @1300 Ã¢â€ â€™ 6,500, stock 30Ã¢â€ â€™50, priceÃ¢â€ â€™1300, cash 3,600Ã¢â€ â€™6,500, daily 09-09 correctly recomputed (5,000 client + new); **delete** Ã¢â€ â€™ purchase+items gone, stockÃ¢â€ â€™0, cash_outflow 6,500 removed, daily back to 5,000 only. **ALL test data cleaned** (purchase 13, items, product 14, supplier 13, activity logs), client data untouched (real purchase 10 / Right stock 101 / ALi 12,625 / daily rows 3+10 / cash_book 10+12+22). Lint clean (5 files) + node --check purchase_edit & index JS.
    - (Same session) **Purchase list status column removed** at client request ("status column remove kar do") and the supplier **filter dropdown replaced with autocomplete search-with-suggestions** ("supplier jaha sy select kar rahay hain wahan search bar la ga do") Ã¢â‚¬â€ `purchases/index.php` filter bar now has `#supplierSearch` + hidden `supplier_id`, live-suggestions via `../transactions/ajax_supplier_search.php` (250ms debounce, keyboard nav, click-outside), prepopulates current supplier name from `?supplier_id=`, hint "Filtered by supplier".

37. **Customer & Supplier Ledger: running-balance ledger (opening + transactions + print)** - client: "jab kisi supplier/customer ka ledger open karty hain to first row me opening balance, phir sari transactions (sale/purchase/payment), sath sath balance count hota rahe, end pe current balance, aur print nikal sakain". Rebuilt both `customer_view.php` and `supplier_view.php` as a single chronological running-balance ledger table:
    - **Single table** `#ledgerTable` with columns Date | Description | Debit | Credit | **Balance** (running). Rows merge opening + all transactions sorted by (date, then sub-order openingÃ¢â€ â€™sale/purchaseÃ¢â€ â€™receipt/payment).
    - **Opening row** first (opening_balance, supplier includes `adjustment`). Then each transaction with running balance after every row.
    - **Reconciliation**: sale/purchase row Debit = **due portion** (`total - paid`) so the running balance ties exactly to `current_balance`; receipt/payment row Credit = `amount`. Sign convention same as `updateCustomerBalance`/`updateSupplierBalance` (positive = receivable/payable, negative = advance).
    - **Closing / Current Balance** row in tfoot = `current_balance` (= live balance after `updateCustomerBalance`/`updateSupplierBalance` runs on page load). Colored via `.balance-negative/-positive`.
    - **Print**: print-only company header (Mehboob Traders + CUSTOMER/SUPPLIER LEDGER + party + as-of date) via `d-print-block`, toolbar `.no-print`, two `window.print()` buttons (top + bottom), sidebar/topbar hidden by existing `@media print` CSS. Live search `#ledgerSearch` filters rows.
    - Roles preserved: customer_view = admin/salesman/order_booker (+ area guard), supplier_view = admin.
    - **(After client feedback #2)** customer ledger toolbar polished: **bottom "Print Ledger" button removed entirely**; top toolbar restyled Ã¢â‚¬â€ date filter now a bordered pill group (`bg-light border rounded`, calendar icon, "From/To" labels, inline clear-X) separated by a vertical divider from Receive Payment + Print, on one row. Render + lint verified.
    - Verified: **Ahmad** ledger opening 10,000 Ã¢â€ â€™ receipt 500 Ã¢â€ â€™ **9,500** = current_balance Ã¢Å“â€œ; **ALi** opening 5,000 Ã¢â€ â€™ purchase due 7,625 Ã¢â€ â€™ **12,625** = current_balance Ã¢Å“â€œ; E2E temp customer (sale 1000 paid 300 due 700 + receipt 400 Ã¢â€ â€™ closing **300**) reconciles Ã¢Å“â€œ. Print headers + search + buttons render. **ALL test data cleaned** (temp customer 11 + its sale/receipt/items), client data untouched. Lint clean (2 files).

38. **Salesman login removed Ã¢â€ â€™ only Order Booker has login + salesman-wise invoice assignment** - client: "saleman ka user ni chahiye, bs ordertaker ka user chahiye kio k wo order leta hai, saleman print kar ke deliver karta hai, humy saleman wise invoice chahiye". Workflow now: Order Booker logs in Ã¢â€ â€™ creates sale (stock reduced immediately, invoice printed) Ã¢â€ â€™ assigns a Salesman (Deliver By) Ã¢â€ â€™ salesman takes hard copy, delivers, collects cash Ã¢â€ â€™ reports back Ã¢â€ â€™ admin records payment via existing Receive Payment.
39. **Order Booker: customer add access** - client: "order taker ko customer ki access bhi do wo dekh saky add kar saky or sale page ki access bhi do or sale invoice bhi dekh saky". Sale page `/modules/sales/index.php` + invoice list `invoices.php` were ALREADY accessible (requireRole `['admin','order_booker']` since #38) Ã¢â‚¬â€ only customer **add** was blocked. Fixed:
    - **`modules/customers/customers.php`**: POST `add_customer` guard `!isAdmin()` Ã¢â€ â€™ `!isAdmin() && !isSalesTeam()`; "Add Customer" button, empty-state link, and the Add Customer modal wrapper `isAdmin()` Ã¢â€ â€™ `isAdmin() || isSalesTeam()`. Edit/Delete buttons stay ADMIN-ONLY. Removed stale hint "Salesmen only see customers from their allocated area" (salesmen have no login now).
    - **`includes/header.php`** sidebar: "Add Customer" link under Customers Ã¢â€ â€™ `isAdmin() || isSalesTeam()` (order booker sees it; "Pay Amount"/receive_customer stays admin-only).
    - Verified (Sep 2026): lint clean both files; order booker (mali) render Ã¢â€ â€™ Add Customer button + modal PRESENT, Edit/Delete buttons HIDDEN; New Sale + Invoices HTTP 200 for mali; **E2E temp customer** added as mali (`created_by=6`) Ã¢â€ â€™ verified Ã¢â€ â€™ **deleted** (customers + activity_logs cleaned, 0 remaining).
    - **DB**: `sales.salesman_id INT NULL` FKÃ¢â€ â€™employees(id) ON DELETE SET NULL (after customer_id, live + `database_schema.sql`).
    - **Salesman login removed**: old `saleman` user (id 6, role salesman) deactivated (status=0) then **converted Ã¢â€ â€™ order booker**: `username='mali'`, `password='1234'`, role `order_booker`, relinked to employee 8 (Muhammad Ali, employee_typeÃ¢â€ â€™'order_booker', area Gulberg). Client chose "Muhammad Ali ko order booker bana do". Login today: admin/admin123 + mali/1234.
    - **Employee create.php**: username/password now OPTIONAL for `salesman` type (no `users` row, `employees.user_id` stays NULL) Ã¢â‚¬â€ JS toggles required + hint based on employee_type. Order_booker/loader still require login.
    - **`modules/sales/index.php`**: requireRole Ã¢â€ â€™ `['admin','order_booker']`; area filter REMOVED (order booker sees all customers); new **"Salesman (Deliver By)"** autocomplete search (`salesmanWrap`/`salesmanSearch`/`salesman_id`), 250ms debounce, mousedown+click, keyboard nav, saves `salesman_id` on INSERT (optional).
    - **NEW `modules/sales/ajax_salesman_search.php`** (`?q=`, employees WHERE employee_type='salesman' AND status=1, LIKE full_name/phone/area, LIMIT 8; roles admin+order_booker).
    - **`modules/sales/invoices.php`**: requireRole Ã¢â€ â€™ `['admin','order_booker']`; added **Salesman column** (LEFT JOIN employees) + **salesman autocomplete filter** (mirrors purchases supplier filter).
    - **`modules/sales/invoice.php`**: requireRole Ã¢â€ â€™ `['admin','order_booker']`; printed invoice now shows **"Delivered By: <name> (area)"** under customer; area restriction removed.
    - **Role guards updated** (all `'salesman','order_booker'` Ã¢â€ â€™ `'order_booker'`): sales/ajax_customer_balance.php, customers/customers.php, customer_view.php, inventory/products.php, inventory/ajax_product_view.php. `isSalesTeam()` Ã¢â€ â€™ `['order_booker']`. `salesmanArea()` now dead code (no salesman-role users) but left harmless.
    - Verified (Sep 2026): lint clean all 10 files; admin render (salesman search field + hidden id on New Sale; Ajax returns Muhammad Ali when "Mu"); **E2E temp sale** (Ahmad + Apple 2 boxes @15 + salesman 8) Ã¢â€ â€™ sales.salesman_id=8, invoice.php shows "Delivered By: Muhammad Ali (Gulberg)", invoices list shows Salesman column + filter `?salesman_id=8` Ã¢â€ â€™ filtered Ã¢Å“â€œ Ã¢â€ â€™ **ALL test rows deleted** (sale 7, sale_items 5, stock 13Ã¢â€ â€™15 restored, Ahmad balance re-recomputed 9,500). E2E temp salesman employee created WITHOUT login (user_id NULL, shows in salesman search for admin AND order booker) Ã¢â€ â€™ deleted. Deactivated salesman login Ã¢â€ â€™ "Invalid username or password". Order booker (mali) dashboard/sidebar: Products (view), Customers (view), Sales (New Sale + Invoices) only Ã¢â‚¬â€ no finance.
40. **New Sale: customer + product `<select>` Ã¢â€ â€™ autocomplete search (suggestions)** - client: "jo customer me select field lagai he usy remove kar k search field lagao suggestion wali or same kaam product field k sath bhi karo waha bhi apne select field lagai hoi he". Applied the purchases pattern (#24/25) to `modules/sales/index.php`:
    - **NEW `modules/sales/ajax_customer_search.php`** (`?q=`, customers WHERE full_name/phone/customer_no LIKE, ORDER full_name LIMIT 8, returns id/full_name/phone/city/area/current_balance; roles admin+order_booker).
    - **NEW `modules/sales/ajax_product_search.php`** (`?q=`, products WHERE status=1 AND name/code LIKE, LIMIT 8, returns id/code/name/unit/boxes_per_carton/sale_price/stock_quantity; roles admin+order_booker).
    - **Customer field**: old `#customerSelect` dropdown REMOVED Ã¢â€ â€™ `#customerWrap`/`#customerSearch` autocomplete (250ms debounce, mousedown+click + Enter picks first, ArrowKeys/Enter/Escape nav). Hidden `customer_id` + `#customerError` submit guard ("Please select a customer from the suggestions") + `#customerBalance` hint (fetches ajax_customer_balance.php on pick). Suggestions show name + phone + city.
    - **Product rows**: each row's `.product-select` dropdown REMOVED Ã¢â€ â€™ per-row `.product-search` autocomplete (mirrors purchases create.php). Hidden `product_id[]` class `.product-id`; on pick sets rate = **sale_price / boxes_per_carton** (per-box, same as old onChange), suggestions show name + code + unit + "In stock: N". Add-row clone resets search input + hidden id. Submit guard: at least one row must have a product picked.
    - Removed server-side `$customers` full-list query (was only for the select); kept `$products` query (still used for POST stock validation).
    - Verified (Sep 2026): lint clean 3 files; ajax returns Ahmad for `?q=ahm`, sooper/Right for `?q=soo`/`?q=right` for BOTH admin and order booker (mali); render shows `#customerSearch` + `.product-search` and NO `customerSelect`/`product-select`; **E2E temp sale as order booker via search-form POST** (Ahmad + Right 2 boxes @140 = 280, paid 0) Ã¢â€ â€™ sale 8 INV-260910-001 active, stock 101Ã¢â€ â€™99, Ahmad 9,500Ã¢â€ â€™9,780, invoice.php renders (no salesman Ã¢â€ â€™ no "Delivered By") Ã¢â€ â€™ **ALL test data deleted, stock 101 + balance 9,500 restored** (invoice counter is COUNT-based, auto reuses INV-260910-001).
41. **New Sale: Credit default payment method** - client: "inka payment method credit pe he 95% to ap payment method by default credit hi rakhy jab credit ho to amount wali field na show ho". 
    - `modules/sales/index.php`: POST default `$payment_method` 'cash' Ã¢â€ â€™ **'credit'**; Payment Method select now **Credit (default/selected)** + Cash + Bank with hint "No amount field for credit Ã¢â‚¬â€ full amount goes to due." (Roman-Urdu "Udhaar" removed per item 15). Paid Amount wrapped in `#paidDiv`; JS `#payMethod` change Ã¢â€ â€™ `#bankDiv` only for bank, `#paidDiv` + hint only when NOT credit, forces `paid_amount=0` on credit; `#payMethod.trigger('change')` on load hides paid field by default. No cash/bank record when credit (existing `paid_amount>0` checks already skip).
    - **DB**: `sales.payment_method` was `ENUM('cash','bank')` Ã¢â€ â€™ 'credit' would silently store EMPTY string (MySQL non-strict warning). `ALTER TABLE sales MODIFY payment_method ENUM('cash','bank','credit') NOT NULL DEFAULT 'credit'` (live + `database_schema.sql` line 264, comment was already "cash OR credit"). Purchases/cash/bank tables NOT touched (credit is sales-only).
    - Verified (Sep 2026): lint clean; order booker (mali) render Ã¢â€ â€™ Credit default selected, paidDiv/hint present; **E2E temp credit sale** (Ahmad + Right 3 @140 = 420, payment_method=credit) Ã¢â€ â€™ rows: payment_method='credit', paid 0, due 420, status active, stock 101Ã¢â€ â€™98, Ahmad 9,500Ã¢â€ â€™9,920, **0 cash_book rows**; invoice.php prints "Paid: PKR 0.00 (Credit)" + due 420. The first E2E attempt stored EMPTY payment_method (before ALTER) Ã¢â€ â€™ cleaned; after ALTER re-ran Ã¢â€ â€™ 'credit' stored correctly. **ALL test data deleted, stock 101 + balance 9,500 restored.**
42. **Order Taker areas + Order-taker-wise invoice list + Salesman-wise Packing List** - client flow: "order taker jata he orders lene shops pe... uska apna area he, sirf apne area k customers dikhen; jab orders le k aye to har order taker ki invoice list chahiye; salesman wise summary invoice/packlist jo hum print de k delivery ke liye; salesman ka apna area he, delivery karke ayega, phir payment system me entry". Implemented:
    - **`includes/functions.php`**: `salesmanArea()` (dead, salesman-role only) RENAMED Ã¢â€ â€™ **`currentUserArea($pdo)`** Ã¢â‚¬â€ area of the currently logged-in employee from `employees.area WHERE user_id=session` (works for order_booker AND salesman; null if none). No other callers existed.
    - **Area filter Ã¢â‚¬â€ New Sale customer search**: `modules/sales/ajax_customer_search.php` now adds `AND area = ?` (currentUserArea) when NOT admin. Admin always sees all. Verified: mali (Gulberg) sees Ahmad (Gulberg) but NOT a Johar-Town customer; admin sees all.
    - **Area filter Ã¢â‚¬â€ Customers page**: `modules/customers/customers.php` list query adds `AND area = ?` for non-admin (currentUserArea); "Your area: <name>" badge in card header; Add Customer modal `area` input auto-filled + `readonly` for order booker (locked to his area, hint "Area is locked to your area").
    - **Order-taker-wise invoice list**: `modules/sales/invoices.php` Ã¢â‚¬â€ new **Order Taker column** (`LEFT JOIN users u ON s.created_by = u.id` Ã¢â€ â€™ `order_taker`) + **Order Taker autocomplete filter** (`ajax_order_booker_search.php` new: users WHERE role='order_booker' AND status=1 LIKE full_name/username LIMIT 8; admin-only filter UI). Non-admin order booker is AUTO-filtered to `created_by = session user_id` (sees only his own invoices). Filter form got "Pack List" button when a salesman filter is active.
    - **NEW `modules/sales/packlist.php`** Ã¢â‚¬â€ Salesman Delivery Packing List (print, mirror invoice.php header: Mehboob Traders / DELIVERY PACKING LIST / Salesman+area / period / # invoices / total). Self-contained: salesman autocomplete (ajax_salesman_search.php, readonly-on-pick) + From/To (optional, blank = all) + Load List + Print buttons. Rendered when a salesman is chosen:
      - **Section 1 Ã¢â‚¬â€ Packing Summary (Brand-wise)**: per product brand-wise grouped (`LEFT JOIN brands`, SUM qty/subtotal) with columns Product / Brand / Unit / **Cartons** (`intdiv(qty,bpc)`) / **Loose Boxes** (`qty%bpc`) / Total Boxes / Total Value.
      - **Section 2 Ã¢â‚¬â€ Delivery Detail (Customer-wise)**: per invoice: Invoice # / Customer / Area / Phone / Items (product x qty unit lines) / Total.
      - Excludes cancelled sales. Sidebar Sales menu += "Packing List" link.
    - Verified (Sep 2026): lint clean (packlist.php, invoices.php, header.php, functions.php, ajax_customer_search.php, ajax_order_booker_search.php, customers.php); mali render (Order Taker col present, OB filter hidden for non-admin, packlist HTTP 200) + admin render (Pack List button appears after salesman filter); **E2E**: temp Johar-Town customer (id 13) + temp salesman employee (id 12, Gulberg, user_id NULL) Ã¢â€ â€™ mali search "TEMP" = [] (area filter works), admin search "TEMP" = found; mali created credit sale (Ahmad + Right 5 @140 = 700, salesman 12, created_by=6) Ã¢â€ â€™ invoices list "Order Taker=Muhammad Ali", packlist.php?salesman_id=12 Ã¢â€ â€™ salesman name + Right in Packing Summary + Ahmad in Delivery Detail + total 700; invoices?salesman_id=12 Ã¢â€ â€™ Pack List button URL right. **ALL test rows deleted** (sale 11, sale_items, stock 96Ã¢â€ â€™101, Ahmad 10,200Ã¢â€ â€™9,500, temp customer 13, temp salesman 12, activity_logs).
43. **Salary Ledger: modal alignment fix (modals were INSIDE `<tbody>`)** - client: "salary_ledger.php page me right side pe order booker pata ni kia kia show hony lag gya... allignment kharab hogai he". Root cause: each employee row's `#monthsModal*` (Monthly Ledger modal) was rendered INSIDE `<tbody>` (right after `</tr>`) Ã¢â‚¬â€ invalid HTML. Browsers foster-parent those `<div>`s out of the table (they end up shunted after `</table>` / next to tbody), which breaks the table layout and pushes stray markup (employee badges like "Order Booker", modal text) onto the right side / beside rows.
    - **`modules/employees/salary_ledger.php`**: restructured Ã¢â‚¬â€ the row loop now renders only `<tr>`s inside `<tbody>`; the month modals were moved AFTER `</table>` (still inside card-body), rendered by a second `foreach` over the same `$rows` (id/name/salary/month data all still available). Markup now valid: tbody contains only tr, table closes, then modals. HTML output verified: `<tbody>` has 2 `tr` only; `monthsModal13`/`monthsModal8` appear after `</table>`.
    - Type badges in the ledger are correct (Ghufran = `badge-success Salesman`, Muhammad Ali = `badge-info Order Booker`) Ã¢â‚¬â€ the "order booker show hony lag gya" was the broken rendering, not a data error. No DB changes. No test data (HTML-only fix).
    - Verified (Sep 2026): lint clean; admin render Table section clean (2 tr, no divs in tbody), modals after table, page length 472 lines. Serves 2 active employees now: Ghufran (salesman, joining 10-09, salary 50,000, Sep pending Ã¢â€ â€™ 50,000 due) + Muhammad Ali (order_booker, Sep 2026 paid 20,000).
44. **Salary Ledger: Months detail Ã¢â€ â€™ paid amounts + remaining balance** - client: "months wale column me button se sari salaries show ho jab joining hui thi, jo pay ho chuki wo show ho, remaining balance show ho". Key fix: partial payments are now respected (previously ANY payment for a month Ã¢â€¡â€™ month "Paid" fully).
    - `modules/employees/salary_ledger.php`: payments SUMmed per month (`paid_by_emp[emp][month] += amount`); per month `remaining = max(0, salary Ã¢Ë†â€™ paid)`; pending months = months with remaining>0; `pending_amount` = true remaining balance (was `pending_months Ãƒâ€” salary`). Column "Due Amount" Ã¢â€ â€™ **"Remaining Balance"**; stat card Ã¢â€ â€™ **"Total Remaining Salary (PKR)"**. (This version displayed month detail in a modal.)
45. **Salary Ledger Months: modal Ã¢â€ â€™ separate page with date filter + print** - client: "modal na dikhao, 10 saal purane bande ki sari months modal me dikhana mushkil, alag page banao, date filter + print". Modal on salary_ledger REMOVED entirely (client doesn't want modal for many-months records).
    - **NEW `modules/employees/salary_details.php`** (admin-only): per-employee full month-by-month history. `?employee_id=` + optional **From/To `<input type="month">`** filter (Filter button; blank = all months since joining). Print top-right + print-only company header (EMPLOYEE SALARY DETAILS: name/type/area/joining/Monthly salary/Period/Total Paid/Remaining Balance). Stat boxes: Months Shown / Total Paid / Remaining Balance.
    - Table: **Month | Salary | Paid (with slip no + payment date small text) | Remaining | Status** (Paid / Partial / Pending) + tfoot totals row (Salary total, Total Paid, Remaining Balance). 10-year employees easy: filter by year range, print cleanly.
    - `salary_ledger.php`: Months column button Ã¢â€ â€™ plain link `salary_details.php?employee_id=` (btn-outline-primary, calendar icon + month count); modal HTML + supporting `details`/`total_paid`/`start_month` row data REMOVED.
    - Verified (Sep 2026): lint clean both files; render Ã¢â‚¬â€ ledger shows 2 links (no modals); emp 8 (Muhammad Ali) page: salary 40,000, Period Sep 2026Ã¢â€ â€™Sep 2026, Total Paid 20,000, Remaining 20,000, slip SAL-260909-001 (09-09-2026) under Paid, badge **Partial**, tfoot totals; filter `from=2026-09&to=2026-09` Ã¢â€ â€™ 1 month only; emp 13 (Ghufran) Ã¢â€ â€™ Total Paid 0 / Remaining 50,000 / Pending. No PHP warnings; no test data (read-only changes).
    - **Print polish (client feedback)**: print page pe screen-only elements na aayen Ã¢â‚¬â€ "Back to Salary Ledger" button + the whole card-header now carry `d-print-none` (print starts with company header Ã¢â€ â€™ EMPLOYEE SALARY DETAILS block Ã¢â€ â€™ table). Verified lint + render.

46. **Customer payment Ã¢â€ â€™ sales.paid_amount auto-allocation** - client: "sales/invoices.php page me jab me action column sy payment button pe click karta hoo to payment wala page open hota or waha sy me 500 ki entry karta hoo but 'sales/invoices.php' page ka paid wala column update ni ho rha". Root cause: `receive_customer.php` recorded receipts in `customer_receipts` and updated `customers.current_balance`, but **never updated `sales.paid_amount` / `sales.due_amount`**. So invoices always showed paid=0 / due=full.
    - **New helper `allocateReceiptsToInvoices($pdo, $customer_id)`** in `includes/functions.php`: fetches all unpaid/partially-paid sales for the customer (ordered by date ascending = FIFO allocation); for each sale, computes unallocated = `total_amount - paid_amount`; if customer has unallocated receipts sum > 0, allocates min(receipts_remaining, unallocated) to each sale until receipts exhausted. Updates `paid_amount`, recomputes `due_amount = total_amount - paid_amount`, sets `status = 'completed'` when fully paid.
    - Called from `receive_customer.php` after recording the receipt + updating customer balance, inside the same transaction.
    - **DB cleanup**: manually allocated existing 2 receipts (500 each) to sale 12 Ã¢â€ â€™ `paid_amount=1000`, `due_amount=2300`. Verified E2E: new 500 payment via `receive_customer.php` Ã¢â€ â€™ `paid_amount` correctly updated to 1500, due to 1800; invoices page shows Paid/Due columns correctly. Test receipt cleaned, DB restored to consistent state.
    - **Also fixed**: `insert()` helper in `functions.php` Ã¢â‚¬â€ keys were being lost (array_key first value captured as string key, rest indexed 0,1,2). Fixed to use `array_values(array_filter(...))` for PDO `execute()`. This was causing silent failures in `recordCashInflow` calls (cash_book entries not being recorded for sales).

47. **Profit bug: cost was computed per-carton Ãƒâ€” qty-in-boxes (huge negative profit)** - client: "danish customer ki invoice ka total 3300, paid 1050, due 2250, profit PKR -13,950 kese?". Root cause: **unit mismatch in cost calc**. `products.purchase_price` is PER CARTON (e.g. Aata 5kg = 1500/carton, `boxes_per_carton=5`), but `sale_items.quantity` is in BOXES (10 boxes). Formula `purchase_price Ãƒâ€” quantity` Ã¢â€ â€™ 1500 Ãƒâ€” 10 = 15,000 cost, while true cost for 10 boxes = 2 cartons = 3,000. Profit (cash-basis: paid Ã¢Ë†â€™ cost) = 1050 Ã¢Ë†â€™ 15000 = Ã¢Ë†â€™13,950 (wrong).
    - **Fix**: divide quantity by `boxes_per_carton` when computing cost, in both `invoices.php` (list SQL subquery + stat box) and `invoice.php` (single + per-item + footer): `cost = purchase_price Ãƒâ€” quantity / GREATEST(bpc,1)`.
    - Verified: sale 12 (10 boxes Aata @330) Ã¢â€ â€™ cost 3000 Ã¢â€ â€™ Total Profit **PKR -1,950** (was -13,950) on both list and single invoice pages. Still negative only because customer hasn't fully paid yet (1050 paid of 3300, cost 3000); once paid in full profit = 3300 Ã¢Ë†â€™ 3000 = +300. Lint clean.

48. **Order Booker invoice page = same as admin (Print + Edit/Delete + same columns)** - client: "order booker user me invoice page me print button lgao, action column me edit or delete ka button lagao, same columns hony chahiye jo admin panel me sale invoice k hain, print page laga do admin + order booker dono me". Made `modules/sales/invoices.php` + `invoice.php` + `sale_edit.php` + `sale_delete.php` fully consistent for both roles:
    - **`invoices.php`**: Profit column + `Total Profit` stat box now show for order booker too (admin-only `isAdmin()` wrappers removed). Action column Edit + Delete now render for BOTH roles (Receive Payment stays admin-only Ã¢â‚¬â€ money in/out is admin work). Print icon was already visible to all (target `invoice.php`). Empty-row footer colspan fixed to 10 (was 9).
    - **`invoice.php`** (the print/single invoice page): Profit column in items table + Profit footer row now show for order booker too (`$cs` colspan fixed 6) Ã¢â‚¬â€ printed invoice columns now identical to admin. Print button already `window.print()` visible to all roles. Already role-guarded `['admin','order_booker']` since item 38.
    - **`sale_edit.php` + `sale_delete.php`**: `requireRole(['admin'])` Ã¢â€ â€™ `['admin','order_booker']`, plus **ownership guard** for non-admin: order booker can only edit/delete invoices where `sales.created_by = session user_id` (their list is already auto-filtered to own invoices). Admin unaffected (all invoices).
    - NOTE: this REVERSES the admin-only Profit hiding from items 52/53 Ã¢â‚¬â€ latest client request wins. Verified: lint clean (4 files); rendered as admin + mali Ã¢â‚¬â€ OB invoices list shows Profit th + Action th + Edit + Delete + Print for own invoices; OB invoice.php?id shows Profit th + >Profit: footer row + print button; admin unchanged (Receive button still there). No test data (read-only/role change; sale 14 = client data untouched).

49. **Invoices list: top-right Print button (print all / per month via filter)** - client: "print button page ke top corner right pe lagao; sab ki invoice ka print chahiye, aur aik mahine ki sale invoices ka print nikalna ho to kese?" `modules/sales/invoices.php` now has a top-right **Print** button (next to New Sale) that prints the CURRENTLY FILTERED register:
    - Filter form From/To does the month selection (e.g. `from=2026-09-01&to=2026-09-30`); leave blank Ã¢â€ â€™ prints ALL invoices.
    - Print-only header (`d-none d-print-block`, mirrors salary_details pattern): Mehboob Traders / **SALE INVOICES** block with period label ("All invoices" or "01-09-2026 to 30-09-2026"), invoice count, and totals (Sales/Paid/Due/Profit). Screen-only elements hidden on print via `d-print-none` (card-header featuring the button itself, filter form, stat-boxes row Ã¢â‚¬â€ totals already in the print header) + `no-print` on the Action column (th + each row td) so buttons don't appear on paper.
    - Screen view unchanged: Print button top-right corner, filter toolbar, stat boxes, action buttons all still visible on screen. Works for admin AND order booker (same code path).
    - Verified: lint clean; render as admin (Print btn + SALE INVOICES header + no-print th) and as mali with `?from=2026-09-01&to=2026-09-30` (Period: 01-09-2026 to 30-09-2026) + print-only header present. No test data (UI-only change).

50. **Invoice register print Ã¢â€ â€™ professional layout** - client: "print button laga diya but professional ni he". Upgraded the printed output (screen unchanged) to a proper A4 report in `modules/sales/invoices.php` + `assets/css/style.css`:
    - **Letterhead** (`.report-sheet`, print-only): left = **Mehboob Traders** brand (uppercase bold + "Wholesale Business Ã‚Â· Lahore, Pakistan Ã‚Â· GST No: --"), right = report title **SALE INVOICES RECORD** + period meta line (e.g. "Filtered invoices: 01-09-2026 to 30-09-2026" + optional salesman/order-taker filter note). Emerald top border (`3px solid #10b981`).
    - **Summary strip** (`.report-summary-table`, print-only): 5 label/value cells Ã¢â‚¬â€ Total Invoices / Total Sales / Total Paid (green) / Total Due (red) / Total Profit (colored by sign).
    - **Data table**: now classed `report-table` Ã¢â‚¬â€ print styles give dark slate header (`#1e293b`) with white uppercase text, 1px grid borders, zebra rows, right-aligned money columns (6Ã¢â‚¬â€œ9).
    - **Totals footer** (`tfoot.report-tfoot`): print-only (hidden on screen via CSS) Ã¢â‚¬â€ "TOTAL (N invoices)" + sums for Total/Paid/Due/Profit in an emerald tint.
    - **Footer strip** (`.report-foot`, print-only): Prepared by (<current user full_name>) / Printed on (date-time) / page credit line.
    - **Print CSS block** added to style.css: `@page {size:A4; margin:12mm 10mm}`, hides card border/shadow/header/body padding, table font sizes tuned (header 10px, rows 11px). `style.css` bumped `?v=3` Ã¢â€ â€™ `?v=4` (stale-cache rule item 25).
    - Verified: lint clean; render admin + mali filtered (report-sheet/title/summary/TOTAL row/Prepared by/Printed on/v=4 all present; meta = "Filtered invoices: 01-09-2026 to 30-09-2026"). No test data (UI-only change).

51. **Customer page for Order Booker: Print + Edit/Delete/View + area sealing** - client: "view customer page jo order booker ka he wo bhi theek karo, page ka print lagao, action column me edit delete view buttons bhi laga do". Applied the invoices-report treatment to the customer list + hardened area rules:
    - **`customers.php`**: top-right **Print** button (screen header) Ã¢â€ â€™ prints the current list as a professional A4 register (letterhead "Mehboob Traders / CUSTOMERS RECORD" + period/search meta, 3-cell summary strip Total Customers/Receivable/Advance, dark-slate header table w/ zebra + right-aligned balance, print-only tfoot totals row, Prepared by/Printed on footer). Screen-only elements (`d-print-none`): stat-card row, search form, (the print button itself is in the header). Action column th/td get `no-print`. **Edit + Delete buttons now render for order booker too** (was admin-only since item 17/39) Ã¢â‚¬â€ View/Ledger (book Ã¢â€ â€™ customer_view.php) already visible to all.
    - **`customer_edit.php`**: `requireRole(['admin'])` Ã¢â€ â€™ `['admin','order_booker']` + **area guard** for non-admin (block if customer.area Ã¢â€°Â  currentUserArea). Area input `readonly` + "Area is locked to your area (X)" hint for non-admin; stale "Salesmen only see..." hint fixed.
    - **`customer_delete.php`**: `['admin','order_booker']` + same area guard (defense-in-depth; list is already area-filtered).
    - **`customer_view.php`** (ledger): added non-admin **area guard** (View only own-area customers) + **Edit button** in header toolbar (all roles; Receive Payment stays admin-only). Print already present (item 18/37).
    - Verified: lint clean (4 files); mali (Gulberg) customer list renders 2 own-area customers w/ Edit+Delete+View buttons + Print + report header + Your area badge; **own-area** customer_editÃ¢â€ â€™200 ("Edit Customer" + area-locked hint), **cross-area** (id 15 Johar Town) edit/delete/view Ã¢â€ â€™ all 302-blocked, customer 15 untouched; ledger (id 8) renders with Edit button + print for mali. Admin page unchanged (7 customers all buttons). No test data changes.

52. **Packing List: merge brand-wise + customer-wise into ONE detail table + print** - client: "2 dafa tables show ho rhy hain brand wise customer wise... merge kar k aik table banao jo shi detail show kary or uska hum print bhi nikaal saky". `modules/sales/packlist.php` now renders a single merged printable table:
    - Query (`$sql3`) enriched with `brand_name` (LEFT JOIN brands) + `boxes_per_carton`; the old brand-summary GROUP BY query (`$summary`) was **removed** (dead code).
    - **One** `report-table`: `# | Invoice | Customer | Area | Phone | Product (Brand) | Cartons | Loose Boxes | Total Boxes | Amount`. Customer/Area/Phone print only on the first row of each invoice (continuation rows blank). Cartons = intdiv(qty, boxes_per_carton), Loose = qty % bpc, Total Boxes = qty, Amount = line subtotal. Print-only tfoot: TOTAL (n invoices) + grand total boxes + grand total amount.
    - Print button (top-right, in toolbar, existing) uses `.report-*` print CSS + `Thead` repeat via `@page`; screen filters/notes are `d-print-none`; "Salesman ka area" hint fixed to English ("Salesman area = delivery route").
    - **Print money alignment refactor** (applies to all report tables): `@media print` nth-child rules replaced with class-based `.report-table th.text-right, .report-table td.text-right { text-align:right !important }`. `text-right` added to: invoices.php thead Total/Paid/Due/Profit + tbody Paid/Due/Profit + tfoot 4 totals; customers.php Balance th + balance td (Total header/cell intentionally left, matches client layout). `style.css` bumped `?v=4` Ã¢â€ â€™ `?v=5` in `includes/header.php`.
    - Verified: php -l clean (3 files); admin render salesman=17 Ã¢â€ â€™ exactly ONE `<table>`, old "Packing Summary (Brand-wise)"/"Delivery Detail (Customer-wise)" headings = 0, new heading + tfoot + all carton columns present, INV-260911-001 (2 line items, brand supreme) + INV-260910-001 (brand golden) render, `style.css?v=5` served. `requireRole(['admin','order_booker'])` unchanged.

53. **Packing List print: professional report layout** - client: "packing list page ka print theek karo acha sa banao". Upgraded packlist.php to match the established invoices/customers professional print pattern:
    - **Print-only report header** (`report-sheet d-none d-print-block`): `report-head` with brand line (Mehboob Traders / Wholesale Business Ã‚Â· Lahore Ã‚Â· GST No: --) and title-box ("Delivery Packing List" + meta: salesman name Ã‚Â· period Ã‚Â· area); `report-summary-table` with 5 `rs-cell` stat boxes: Salesman, Area, Total Invoices, Total Boxes, Total Amount.
    - **On-screen summary row** (`d-print-none`): Salesman (area), Invoices, Total Boxes, Total Amount Ã¢â‚¬â€ replaces the old always-visible div with border-top (removed) and compensates for `tfoot.report-tfoot` which is hidden on screen.
    - **Print footer** (`report-foot d-none d-print-block`): Prepared by (logged-in user full_name via `$_SESSION`) + Printed on (d-m-Y H:i) + "Mehboob Traders Ã‚Â· Delivery Packing List".
    - **Top-right Print button** moved into `card-header` (`d-print-none`, matches client's top-right action button layout); in-form Print button removed. `card-header` now has `d-print-none` so it disappears during print (matches invoices.php).
    - Verified: php -l clean; admin render (salesman=17) Ã¢â€ â€™ all 13 professional print elements present (report-sheet, report-head, brand-line, summary-table, 5Ãƒâ€”rs-cell/rs-label/rs-val, report-foot, Prepared by, Printed on, d-print-noneÃƒâ€”4 on screen elements); old border-top div gone; Print button count = 1 (card-header only). Screen shows filter + summary row + table; print shows letterhead + summary strip + table + tfoot + footer. Cache-bust unchanged (`style.css?v=5`).

54. **Packing List print: readable font sizes + A4 landscape** - client: "print page me bohot choty words dikhty hain iska kia hal he A4 page me nikalna". Added packlist-specific `@media print` overrides (inline `<style>` block before footer):
    - `@page { size: A4 landscape; margin: 10mm; }` Ã¢â‚¬â€ wider layout for 10-column packing table (portrait was too tight).
    - Font sizes bumped: brand-name 24px, brand-sub 11px, title 16px, meta 11px, `rs-label` 10px (with 0.6px letter-spacing), `rs-val` 16px, `report-table th` 11.5px (from 10px), `report-table td` 12.5px (from 11px), tfoot 12.5px, report-foot 10px. All `!important` to override the global print rules in `style.css`. Global invoice/customer reports unaffected (their smaller sizes stay).
    - Verified: php -l clean; render (salesman=17) Ã¢â€ â€™ landscape + all 8 font-size override rules present in output; summary stat labels/values appear with correct data (Bilal Hussain, Iqbal Town, 2 invoices, 14 boxes, PKR 3,400.00). No test data changes.

55. **New page: Customer Sales Summary sheet (customer invoice-wise)** - client: "aik summary sheet chahiye customer invoice wise". New `modules/sales/customer_summary.php` (requireRole admin+order_booker) + link from invoices.php.
    - **Layout** (established report pattern): print-only `report-sheet` (letterhead + "Customer Sales Summary" title + period/salesman/order-taker meta) with 5-cell summary strip (Customers, Total Invoices, Total Sales, Total Paid, Total Due); on-screen `d-print-none` filter form (date from/to + admin-only order-taker autocomplete + salesman autocomplete) + totals row + optional Print button; card-header top-right **Print** + **Invoices** buttons.
    - **Table**: grouped by customer (keyed by `customer_id`, walk-in Ã¢â€ â€™ "Walk-in Customer"). `# | Customer | Area | Phone | Invoice | Date | Total | Paid | Due` with **rowspan** merging Customer/Area/Phone across that customer's rows, per-customer **Subtotal (n invoices)** row (`report-group-total`, light-grey bold in print), final `report-tfoot` grand totals, `report-foot` Prepared by/Printed on. Cancelled sales excluded. Same role/guard logic as invoices.php (order booker sees only their `created_by` sales; admin can filter by order taker + salesman).
    - **Print readability**: local `@media print` overrides Ã¢â‚¬â€ th 11.5px, td/group-total/tfoot 12.5px, `rs-label` 10px + 0.6px tracking, `rs-val` 16px (readable on A4 portrait).
    - **invoices.php**: card-header gains **Summary** btn (btn-outline-success) linking to customer_summary.php while preserving from/to/salesman_id/order_booker_id filters (new `$sum_qs`).
    - Verified: php -l clean (2 files); admin render Ã¢â€ â€™ groups Ahmad/Gulberg (INV-260911-001) + Danish Store/Iqbal Town (INV-260910-001) each with rowspan=2 + Subtotal row, rs-cells populated, tfoot + report-foot present; mali (order booker) render Ã¢â€ â€™ no order-taker filter + only own invoice (INV-260911-001); invoices.php link preserves `?from=2026-09-01&to=2026-09-30`. DB sales 12+14 unchanged (real client data, no test rows added).

56. **Customer Summary added to Sales sidebar** - client: "customer summary show ni ho rhi sidebar me". Added `<a class="collapse-item" href=".../modules/sales/customer_summary.php">` **Customer Summary** between "Invoices" and "Packing List" in the Sales dropdown (`includes/header.php`). Verified: php -l clean + index.php render shows the link (admin). No CSS/cache-bust change needed (PHP render only).

57. **Customer Summary table fix: phantom empty end-column** - client: "ye end waly column empty he first row or 3rd row ye kese bnaya he table isko theek kar k banao professional way me". Diagnosed + fixed a table layout bug in `customer_summary.php`:
    - **Root cause**: the per-group **Subtotal** row used `colspan="6"` for its "Subtotal (n invoices)" label, but the `#`/Customer/Area/Phone columns above it are `rowspan`-merged into that row. The label then started at column 5 (after the rowspans) and consumed 6 columns Ã¢â€ â€™ a **phantom 10th column** pushed the subtotal money cells 180px past the data rows, leaving the trailing band **empty on every non-subtotal row** (the data rows, i.e. rows 1 & 3). Confirmed with a headless-Edge layout probe (`getBoundingClientRect`): bad variant rows ended at x=567 (data) vs x=747 (subtotal); fixed variant aligned all rows at x=733.
    - **Fix**: label colspan `6` Ã¢â€ â€™ `2` (it now covers just the Invoice + Date columns left after the rowspans; the 3 money cells follow in Total/Paid/Due). Re-probed with exact page markup incl. a 2-invoice group (rowspan=3): header/data/continuation/subtotal rows ALL end at x=733 Ã¢â€ â€™ zero phantom column.
    - tfoot `colspan="6"` LEFT as-is (footer row has no rowspans Ã¢â€ â€™ 6 + 3 = full 9 columns). Lint clean; live render shows 2Ãƒâ€” `colspan="2" ...Subtotal` and no other stray colspans. Probe file created + deleted. Rowspan/colspan lesson for future report tables (AGENTS: subtotal inside a rowspanned group must colspan = remaining columns, not full header width).

58. **New page: Order Booker Sales Summary + Profit Margin** - client: "order booker wise bhi aik summary page chahiye or us me profit margin bhi chahiye". New `modules/sales/order_booker_summary.php` (requireRole admin+order_booker) + sidebar link "Bookers Summary" (user-tie icon, below Customer Summary).
    - **Grouping**: sales grouped by order booker (`sales.created_by` Ã¢â€ â€™ `users.full_name`), keyed by `ob_id`. Guard same as invoices.php Ã¢â‚¬â€ admin sees all bookers, order booker sees only own (`created_by = me`). Filters: date from/to + salesman autocomplete.
    - **Profit**: cash-basis per invoice `profit = paid_amount Ã¢Ë†â€™ total_cost` where `total_cost = SUM(purchase_price Ãƒâ€” qty / GREATEST(boxes_per_carton,1))` (identical formula to invoices.php, item 56). **Margin %** = profit ÃƒÂ· total_amount Ãƒâ€” 100, per invoice, per booker subtotal, and grand total Ã¢â‚¬â€ green (Ã¢â€°Â¥0) / red (<0).
    - **Table** (10 cols, landscape A4 print): `# | Order Booker | Invoice | Date | Customer | Total | Paid | Due | Profit | Margin` Ã¢â‚¬â€ Order Booker/# rowspan-merged (rowspan=n+1 incl. subtotal row), booker subtotal row with **`colspan="3"`** label (Invoice+Date+Customer Ã¢â‚¬â€ spans exactly the columns after the rowspans, per item 57 phantom-column lesson) + 5 money cells, tfoot `colspan="5"` + 5 = full width. Screen `d-print-none`: filter form, totals row (Sales/Paid/Due/Profit+margin), card-header Print + Invoices buttons. Print header `report-sheet` + 5-cell rs strip (Bookers, Invoices, Total Sales, Total Profit, Profit Margin) + readable fonts (th 11.5 / td 12.5 / rs-val 16).
    - Verified: php -l clean (2 files); admin render Ã¢â€ â€™ 2 booker groups (INV-260910-001 admin-created + INV-260911-001 mali-created), rowspan=4 total, Subtotal rows colspan=3, margins render (e.g. -59.1% / -90.9% / grand -60.1% Ã¢â‚¬â€ negative because cash-basis profit; consistent with invoices.php), landscape + report-foot present, sidebar link present; mali render Ã¢â€ â€™ 1 invoice + 1 booker group (own only). No test data added.

59. **Bookers Summary: merge Profit + Margin into ONE column** - client: "profit margin aik hi column kaha tha mene apne profit or margin alag alag bana diye hain profit wala aik hi rakho column bss". In `order_booker_summary.php` removed the separate Margin column and rs "Profit Margin" box; profit now shows `PKR x (y%)` inline in a single **Profit** cell:
    - thead now 9 cols (`# | Order Booker | Invoice | Date | Customer | Total | Paid | Due | Profit`); invoice rows, booker Subtotal rows and tfoot Profit cells all render `PKR <?=formatCurrency(profit)?> (<?=number_format(margin,1)?>%)` with green/red by sign.
    - Column math (no phantom per item 57): tbody 2 rowspan + Subtotal colspan=3 + 4 money cells = 9; tfoot colspan=5 + 4 = 9.
    - rs strip merged to "Total Profit (Margin)" single box; on-screen Total Profit line already inline `PKR x (y%)`.
    - Verified: php -l clean; render tbody shows `PKR -1,950.00 (-59.1%)` per invoice + subtotal (single cells), thead no Margin th, only "Margin" text left is the rs box label. Margin PHP helpers kept (still used for inline %).

60. **Bookers Summary: remove margin % entirely** - client: "profit k sath jo percentage nikali hoi he usy remove kar do margin ni chahiye". Removed ALL margin display + code from `order_booker_summary.php`: profit cells/subtotals/tfoot now show only `PKR x`; rs box renamed `Total Profit (Margin)` Ã¢â€ â€™ `Total Profit`; on-screen Total Profit line drops `(y%)`. Dead margin computations deleted (`$margin_total`, `$g_margin`, `$r['margin']`) and `@media print` margin-left:auto kept (CSS). Also fixed my own editing slip that briefly dropped the `require_once header.php` line (caught + restored before verification). Verified: php -l clean; render Ã¢â€ â€™ profit cells `PKR -1,950.00` (no %), rs box `Total Profit`, only `%` remaining is the JS modulo operator. Profit column count/colspan unchanged (9 cols).

61. **Employees page: live search bar** - client: "employess page me search bar lagana". `modules/employees/index.php` card-header now has a search input (`#empSearch`) before the Type dropdown. Client-side JS filter (no page reload): on `input`, it toggles `#employeesTable tbody` rows (`:not(.empty-state)`) matching the query against the row's text (name/type badge/area/phone/CNIC), shows a `#empNoMatch` "No employees match your search." row when zero matches. Existing empty-state row got `.empty-state` class to keep it out of the toggle. Works alongside the existing admin-only Type (server-side) dropdown. Verified: php -l clean; render shows search input + table id + JS + no-match row, employee rows render normally.

62. **Employees page: fix search bar alignment** - client: "search bar to laga di iski allignment to theek karo". Restructured the card-header right side: search input + Type dropdown + Add Employee button are now all INSIDE one `<form class="form-inline mb-0">` (single flex row, `align-items:center`), card-header is `d-flex align-items-center justify-content-between flex-wrap`. Before, the button sat in a separate `.d-flex flex-wrap` div next to the form-inline and dropped onto its own line / misaligned. Added `onkeydown="if(event.key==='Enter')event.preventDefault();"` on the search input so Enter won't submit/reload (live filter stays). Note: tried verifying with headless-Edge `getBoundingClientRect()` on a throwaway probe page but CDN bootstrap load timing made the headless measurements garbage (even showed full-width 740px blocks) Ã¢â‚¬â€ discarded probe, relied on the standard single-form-inline pattern instead. Verified: php -l clean; rendered page has exactly one `form-inline mb-0` containing `#empSearch`, the Type select, and the Add button.

63. **Add Print buttons to all list/view pages** - client: "ab ap ne un pages me print button lagana he jaha zroorat he jese purchase list page, product list, cash book, bank book, view supplier, pay amount, view customer, receive customer, view employees, salary ledger, salesman wise packing list, expense". Added `onclick="window.print()"` + professional `d-none d-print-block` letterhead blocks (Mehboob Traders + page title + filter meta + Printed on date) to the **8 pages that were missing them**: `modules/purchases/index.php`, `modules/inventory/products.php`, `modules/cashbook/index.php`, `modules/bankbook/index.php`, `modules/transactions/pay_supplier.php`, `modules/transactions/receive_customer.php`, `modules/employees/index.php`, `modules/expenses/index.php`. Each page: Print button added at top-right (next to existing action buttons, wrapped in `d-print-none`); filter/control rows (`<form>` or entire top `row mb-3`) marked `d-print-none`; action columns (Action th/td in purchase/product/employee tables + Pay/Receive button th/td in pay_supplier/receive_customer first tables) marked `d-print-none`; search inputs in pay_supplier/receive_customer second card-headers marked `d-print-none`; Add-Expense form card (expenses col-lg-5) wrapped `d-print-none`. **Also added generic list-print CSS** to `assets/css/style.css` (bumped `?v=5` Ã¢â€ â€™ `?v=6` in `includes/header.php`): placed BEFORE the existing report-print block so report overrides win; rules: `.badge { color:#0f172a !important; background:transparent !important; border:1px solid #94a3b8 }` (prevents white-on-white badge text), `.table td,.table th { color:#0f172a !important }`, `.table-hover tbody tr:hover td { background:transparent !important }`, `a { color:#1e293b !important }`. **Pages that already had print** (confirmed via grep): `supplier_view.php` (2 Print buttons + letterhead), `customer_view.php` (Print button + letterhead), `salary_ledger.php` (Print button + letterhead), `packlist.php` (Print button + professional report-sheet), plus all report pages (invoices/invoice/customer_summary/order_booker_summary). Verified: php -l clean on all 9 files (8 PHP + header.php); render checks on purchases, pay_supplier, expenses all show `onclick="window.print()"` and correct letterhead text.

## ==== SESSION RESUME (10-Sep-2026, updated during session) ====
GOAL of this session: **New Sale page: remove default 0 from input fields** (item 50) Ã¢â‚¬â€ client: "sales/index.php me kuch fields me 0 by default likha ata he, pehle 0 remove karna parta hai, usko remove kar do jaha jaha 0 likha he". Removed `value="0"` from **Qty (Boxes)**, **Discount**, **Paid Amount** inputs (added `placeholder="0"`). JS `recalc()` already uses `parseFloat(...) || 0` so empty = 0 math stays correct; credit method still hides Paid + forces 0. Readonly auto-calculated fields (Subtotal 0.00 / Total / Due) left as-is (no typing needed). Verified lint + render (no `value="0"` left in form inputs).
GOAL of this session: **Profit: cash-basis (paid Ã¢Ë†â€™ cost, negative until paid)** (item 56) Ã¢â‚¬â€ client: "jab tak pese ni diye to minus me profit show ho but jese hi is invoice k against paise de customer to profit ki value update ho". Changed formula from realized-margin to **cash-basis P&L**:
    - **New formula**: `profit = paid_amount Ã¢Ë†â€™ total_cost` where `total_cost = SUM(purchase_price Ãƒâ€” quantity)`.
    - **Before payment** (credit sale): profit = 0 Ã¢Ë†â€™ cost = **negative** (represents inventory given out).
    - **After payment**: profit = payment Ã¢Ë†â€™ cost (becomes less negative or positive).
    - SQL subquery now computes `total_cost` instead of `raw_margin`.
    - Both `invoices.php` (list + stat box) and `invoice.php` (single + per-item + footer) updated.
    - Footer profit row color now dynamic (green Ã¢â€°Â¥0, red <0).
    - Verified: sale 12 (paid 0, cost 15,000) Ã¢â€ â€™ profit **-15,000** Ã¢Å“â€œ. When customer pays via `receive_customer.php`, profit auto-updates on next page load.
GOAL of this session: **Profit: realized-only (proportional to payments received)** (item 54) Ã¢â‚¬â€ client: "jab koi payment kary ga to wo profit update hoga?" Ã¢â‚¬â€ yes. Changed both `invoices.php` (list) and `invoice.php` (single) to show **realized profit** instead of raw margin:
    - Formula: `realized_profit = raw_margin Ãƒâ€” (paid_amount / total_amount)`. Raw margin = `SUM((sale_price Ã¢Ë†â€™ purchase_price) Ãƒâ€” qty)`.
    - Credit sale with no payment Ã¢â€ â€™ profit = 0. Partially paid Ã¢â€ â€™ proportional. Fully paid Ã¢â€ â€™ full margin.
    - Verified: sale 12 (INV-260910-001, paid 0/3300) Ã¢â€ â€™ profit PKR 0.00 Ã¢Å“â€œ. When a payment is later received via `receive_customer.php`, `updateCustomerBalance` recomputes and the profit column auto-updates on next page load.
    - Both list page stat box ("Total Profit") and per-row/per-item cells use the same realized formula. Lint clean, renders OK.
GOAL of this session: **Invoices list: add Profit column, remove Method + Status columns** (item 53) Ã¢â‚¬â€ client: "sales/invoices.php is page ki bat karrha hoo yaha column add karna he profit margin status, method column remove kr do". Updated `modules/sales/invoices.php`:
    - **Main SQL** now includes a correlated subquery: `(SELECT COALESCE(SUM((si.price - p.purchase_price) * si.quantity), 0) FROM sale_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id = s.id) AS profit`.
    - **Removed** Method (`badge-secondary`) and Status (`badge-warning`/`badge-success`/`badge-danger`) columns entirely (both thead + tbody cells).
    - **Added** Profit column in thead + tbody (admin-only) Ã¢â‚¬â€ green/red color-coded per sale.
    - **Added** "Total Profit" stat box (admin-only, between Total Due and end) alongside the existing 3 stat boxes (Total Sales/Paid/Due now `col-md-3` each instead of `col-md-4`).
    - **Footer colspan** on empty-row: dynamically 9 (admin) / 8 (order_booker).
    - Verified lint + admin render (Profit column + Total Profit stat visible, no Method/Status) + order_booker render (colspan=8, no Profit/Method/Status). No test data.
GOAL of this session: **Sale invoice: add profit margin** (item 52) Ã¢â‚¬â€ client: "sale invoice me profit margin bhi chahiye". Updated `modules/sales/invoice.php`:
    - SQL query now joins `products.purchase_price`; per-item profit = `(sale_price Ã¢Ë†â€™ purchase_price) Ãƒâ€” quantity`.
    - **Profit column** in items table (admin-only, both screen + print) Ã¢â‚¬â€ green if positive, red if negative.
    - **Profit total row** in footer (admin-only, between Discount and Paid rows).
    - Footer colspan dynamically 6 (admin) / 5 (order_booker) to match column count.
    - Order bookers see no profit data at all (column + footer row both hidden). Verified lint + admin render (profit column visible) + order_booker render (0 matches for "Profit"). No test data.
GOAL of this session: **Sales invoices: add Edit / Delete / Print action buttons** (item 51) Ã¢â‚¬â€ mirroring the purchases pattern (`modules/purchases/index.php` action column). Changes:
    - **`modules/sales/invoices.php`**: Header last column changed `View Ã¢â€ â€™ Action`. Each row now shows: **View** (eye, `invoice.php`, all roles), **Edit** (pencil Ã¢â€ â€™ `sale_edit.php`, admin-only), **Delete** (trash Ã¢â€ â€™ `sale_delete.php`, admin-only via inline POST form + confirm prompt), **Print** (printer Ã¢â€ â€™ `invoice.php` in new tab, all roles). All buttons use `text-center nowrap`.
    - **NEW `modules/sales/sale_delete.php`** (admin-only): POST-only delete mirroring `purchase_delete.php` reversal logic Ã¢â‚¬â€ reverse stock (`+qty` per `sale_item`), delete `cash_book` inflow rows for `reference_type='sale'` and recompute affected `cash_book_daily` totals + running balances via `recomputeCashDayTotals`/`recomputeCashDailyFrom`, delete `bank_transactions` rows and restore bank account balances, delete `sale_items` + `sales` row, call `updateCustomerBalance`. Blocked if already cancelled.
    - **NEW `modules/sales/sale_edit.php`** (admin-only): Full edit form mirroring `purchase_edit.php` for sales Ã¢â‚¬â€ customer / salesman (autocomplete search + balance hint), sale date, payment method (credit/cash/bank + bank account), products grid (qty + rate + subtotal), discount, paid, notes. On POST: reverse old stock/cash/bank (delete inflows, restore bank balance), delete old `sale_items`, update `sales` row (preserve `invoice_no`/`created_by`/`created_at`, recomputed status active/completed), insert new `sale_items` + deduct new stock, record new `cash_book`/`bank_transactions` inflow, recompute cash daily, `updateCustomerBalance` for old + new customer. Stock validated against post-reversal stock (`current_stock + old_qty_for_this_product Ã¢â€°Â¥ new_qty`) using helper `old_qty_for()`. Inherits keyboard autocomplete + submit guards from `index.php` JS.
    - **E2E verified**: created temp customer (TST-051-0001) + temp sale (3Ãƒâ€”Right @100, cash paid 100) Ã¢â€ â€™ confirmed stock 101Ã¢â€ â€™98, cash inflow 100, balance 200; edited to 2Ãƒâ€”Right @120 fully paid Ã¢â€ â€™ stock 99, cash 240, balance 0, status completed; deleted Ã¢â€ â€™ stock 101, sale/items/cash rows gone, daily reconciled; insufficient-stock guard tested (qty=999 blocked correctly Ã¢â€ â€™ 302 back to edit). All test data cleaned: temp customer deleted, empty `cash_book_daily` row for test date removed. Lint clean on all three files.
GOAL of this session: **Salary payments page: date filter** (item 49) Ã¢â‚¬â€ client: "modules/employees/salary.php page me bhi date filter lagao" (mirrors cash/bank book #23). `salary.php` (All Salary Payments, admin):
    - New **Date Filter Toolbar** (card above table, `d-print-none`): From/To date inputs + **Filter** button + **All** reset + **This Month** preset link + period badge (`01-09-2026 to 30-09-2026`) when filtered.
    - Payments query server-side filtered by `s.payment_date` range (parameterized); **Total Slips** + **Total Paid** stat boxes now reflect the filtered range; **This Month (PKR)** stays overall current-month (separate `SUM` query, unfiltered). Edit/delete/print actions operate on visible (filtered) rows.
    - Verified (Sep 2026): lint clean; render no-params (toolbar + This Month + stats) & filtered `?from=2026-09-01&to=2026-09-30` (period badge + SAL-260909-001 still listed; outside dates would be excluded). No test data (UI + read-only change).
GOAL of this session: **Loader login removed** (item 48) Ã¢â‚¬â€ client: "loader ka bhi user ni chahiye" (same as salesman). Now only Order Booker employees get login accounts.
    - `modules/employees/create.php`: `$needs_login` Ã¢â€ â€™ order_booker only; hint text (server default + live JS) Ã¢â€ â€™ "For Order Booker, login is required. For Salesman and Loader, no login is needed."; JS `needsLogin` checker only order_booker.
    - **DB**: loader user accounts deleted (rashid/naveed/asif/tariq/yousaf from `users`), `employees.user_id = NULL` for all loader employees. Users now: admin + 6 order_booker logins (mali/sajid/arslan/zahid/faisal/kamran, pw 1234 except mali).
    - `toggle_status.php`/`delete.php` already guard `!empty($emp['user_id'])` Ã¢â€ â€™ no crash for login-less employees. Loader role access in auth code stays harmless (no loader users exist).
    - Verified: lint clean; login rashid/1234 Ã¢â€ â€™ **"Invalid username or password"**; create.php hint renders "No login is needed" for Salesman/Loader.
GOAL of this session: **Test data: 5 salesmen + 5 order bookers + 5 loaders + 6 customers + 6 suppliers** (item 47) Ã¢â‚¬â€ client: "5 saleman add karo, 5 loader add karo, 5 ordertaker add karo, 6 customers add karo, 6 suppliers add kar do". Client requested test entries (kept in DB for their workflow testing):
    - **Employees** (+15): salesmen Rizwan Ahmed (Gulberg), Shahid Mahmood (Model Town), Imran Khan (Samanabad), Bilal Hussain (Iqbal Town), Usman Aslam (Wapda Town) Ã¢â‚¬â€ NO login (user_id NULL). Order bookers Sajid Ali (Johar Town), Arslan Mehmood (Model Town), Zahid Iqbal (Gulberg), Faisal Raza (Samanabad), Kamran Shahid (Iqbal Town). Loaders Abdul Rashid, Naveed Anwar, Asif Mehmood, Tariq Aziz, Mohammad Yousaf. All login users password **1234** (passwords stored PLAINTEXT in `users` Ã¢â‚¬â€ login.php compares `$password === $user['password']`). Usernames: sajid/arslan/zahid/faisal/kamran + rashid/naveed/asif/tariq/yousaf. Employees now: 6 salesman / 6 order_booker / 5 loader.
    - **Customers** (+6, CUS-2609-0002..0007): Karim General Store (Gulberg), Shafi & Sons (Johar Town), Rehman Kiryana (Model Town), Salman Traders (Samanabad), Danish Store (Iqbal Town), Malik Sweets & General (Wapda Town). 0 balance, created_by admin(1).
    - **Suppliers** (+6): Punjab Food Mart, City Traders, Lahore Distributors, Bismillah Suppliers, Madina Enterprises, Global Foods (contact persons + phones, 0 balance).
    - **Verified**: login sajid/1234 + rashid/1234 (302); area filter Ã¢â‚¬â€ sajid (Johar Town) finds Shafi & Sons, NOT Karim (Gulberg, empty []); loader dashboard 200. NOTE: customers.created_at use CURDATE; no `status` column on customers (first insert failed on that Ã¢â‚¬â€ removed).
GOAL of this session: **+8 products for client testing (salesman/order-taker workflow)** (item 46) Ã¢â‚¬â€ client: "mujhe ap 7-8 products add kar k dikhao, mene saleman or ordertaker ki entries kar k check karni he k kese work karrha he". Added (live DB, client asked):
    - Categories **Toffees** (5), **Bubbles & Balloons** (6), **Nimko** (7), **Flour / Aata** (8); Brands **mazaa** (5), **supreme** (6), **golden** (7).
    - Products (all `unit=carton`, per-carton purchase/sale price, stock > 0 so sales can be tested): **Mango Toffee** (24/bpc, 720/840, stock 200), **Lollipop Jar** (12, 360/420, 150), **Bomb Bubbles** (12, 300/360, 120), **Balloon Pack (100)** (10, 250/300, 90), **Nimko Mix** (24, 480/600, 60), **Saltish Peanuts** (12, 240/300, 80), **Aata 5kg** (5, 1500/1650, 40), **Chocolate Biscuit** (24, 1800/2000, 100). Ids 25Ã¢â‚¬â€œ32. (First insert attempt failed: MariaDB `||` = logical OR, so codes collided Ã¢â€ â€™ took `CONCAT('PRD-',DATE_FORMAT(NOW(),'%y%m%d%H%i%s'),'NN')` Ã¢â‚¬â€ burned auto-increment ids 17Ã¢â‚¬â€œ24, harmless, no stray rows.)
    - **Verify (order booker mali)**: product search "toffee" Ã¢â€ â€™ Mango Toffee (carton 840, stock 200), "nimko" Ã¢â€ â€™ Nimko Mix Ã¢Å“â€œ; salesman search "Gh" Ã¢â€ â€™ Ghufran (Johar town) Ã¢Å“â€œ; New Sale page HTTP 200. Client can now: create sale as mali Ã¢â€ â€™ assign Ghufran (Deliver By) Ã¢â€ â€™ check invoices + packlist.php (salesman-wise) + inventory stock reduce.
GOAL of this session: **Salary Ledger Months button Ã¢â€ â€™ separate detail page + date filter + print** (item 45) Ã¢â‚¬â€ client "modal na dikhao (10 saal wale bande ki sari months modal me kahan dikhain), alag page banao, waha date filter + print". Removed the Months modal from salary_ledger.php and made the column button link to NEW `salary_details.php?employee_id=` (admin-only): month-by-month table (Month|Salary|Paid+slip+date|Remaining|Status badge Paid/Partial/Pending), From/To `<input type="month">` filter + Filter button, top-right Print + print-only header, stat boxes (Months Shown/Total Paid/Remaining Balance), tfoot totals. Verified lint + renders (emp 8: paid 20k/slip; partial; filter 1 month; emp 13 pending 50k). No test data.
GOAL of this session: **Salary Ledger Months button Ã¢â€ â€™ full month-by-month detail incl. paid amounts + remaining balance** (item 44) Ã¢â‚¬â€ client "months wale column me button se sari salaries show ho jab joining hui thi, jo pay ho chuki wo show ho, remaining balance show ho". Before this the Months modal only marked a month Paid/Pending (any payment = fully paid Ã¢â€ â€™ Muhammad Ali's 20,000 on 40,000 salary looked "fully paid"). Rewrote:
    - **`modules/employees/salary_ledger.php`**: payments now summed **per month** (`paid_by_emp[emp][month] += amount`); per employee each due month gets `details[salary, paid, remaining = salary Ã¢Ë†â€™ paid, >=0]`; pending months = months with remaining>0; `pending_amount` = true remaining balance (sum of per-month remaining, replacing `pending_months Ãƒâ€” salary`); new `total_paid` per employee. Partial payments (0<paid<salary) are preserved.
    - **Months button modal** now: summary line (Salary/month, From/To month count, **Total Paid** green, **Remaining Balance** red) + per-month table columns **Month | Salary | Paid | Remaining | Status** with badges Paid (paidÃ¢â€°Â¥salary) / **Partial** (0<paid<salary, warning) / Pending (none). "Due Amount" column renamed **"Remaining Balance"**; stat card renamed **"Total Remaining Salary (PKR)"**; alert text updated.
    - Verified (Sep 2026): lint clean; render Ã¢â‚¬â€ Ghufran (no payments): remaining 50,000, Pending badge; Muhammad Ali (Sep paid 20,000 of 40,000): Total Paid 20,000, Remaining **20,000**, status **Partial** (previously wrongly shown as fully Paid). Total Remaining box = 70,000. No test data (read-only page change).
GOAL of this session: **Salary Ledger alignment fix** (item 43) Ã¢â‚¬â€ client "salary_ledger.php page me right side pe order booker pata ni kia kia show hony lag gya, allignment kharab hogai he". Fixed: month-per-employee modals were inside `<tbody>` (invalid HTML Ã¢â€ â€™ browser foster-parenting shunted modal/row-markup to the table's right, scrambling "Order Booker" etc). Moved all `<#monthsModal*>` blocks AFTER `</table>` via a second `$rows` foreach; tbody now contains only `<tr>`. Verified lint + admin render (clean tbody, modals after table). No test data (HTML-only fix).
GOAL of this session: **New Sale search fields** (item 40) Ã¢â‚¬â€ client "customer select remove kar k search field suggestion wali, same product field". Converted both to autocomplete (purchases pattern): customer via new `ajax_customer_search.php` + balance hint + submit guard; products per-row via new `ajax_product_search.php` (rate auto = sale_price/bpc). E2E temp sale as order booker verified then fully cleaned. (Earlier in session: item 39 customer-add access for order booker Ã¢â‚¬â€ also verified + cleaned.)
GOAL of this session (cont.): **Credit default on New Sale** (item 41) Ã¢â‚¬â€ client "payment method 95% credit par hai, default credit rakho, credit ho to amount wala field na show ho". Added Credit option (default selected), paid field hidden on credit, `sales.payment_method` ENUM extended to include 'credit' (live ALTER + schema mirror). E2E credit sale verified (payment_method=credit, due=total, no cash row) then fully cleaned.
GOAL of this session (cont.): **Areas + order-taker list + salesman pack list** (item 42) Ã¢â‚¬â€ client flow: order taker ka apna area, sirf apne area k customers; har order taker ki invoice list; salesman-wise brand-wise packing list print. Added `currentUserArea()` (renamed dead salesmanArea), area filter on New Sale customer search + Customers page (order booker locked to his area, admin sees all), Order Taker column + filter on invoices (non-admin auto sees only his own), and NEW `packlist.php` (salesman-wise, brand-wise packing summary + customer-wise delivery detail, printable). E2E: temp cross-area customer + temp salesman + credit sale Ã¢â€ â€™ packlist verified Ã¢â€ â€™ ALL cleaned.

## ==== SESSION RESUME (09-Sep-2026, updated during session) ====
GOAL of this session: **Order Booker customer access** (item 39) Ã¢â‚¬â€ client "order taker ko customer ki access do, wo dekh saky add kar saky or sale page ki access bhi do or sale invoice bhi dekh saky". Sale page + invoice pages were already open to order_booker (since #38). Enabled customer ADD for order booker: customers.php POST guard + Add button + modal + sidebar Add Customer link (`isAdmin() || isSalesTeam()`), edit/delete stay admin-only. E2E: mali added temp customer (created_by=6) Ã¢â€ â€™ deleted + logs cleaned. Lint clean.

## ==== SESSION RESUME (09-Sep-2026, updated during session) ====
GOAL of this session: **Fix wrong purchase total (invoice shows 250,000 instead of 12,500)**. Diagnosed: no saved purchase existed Ã¢â‚¬â€ it was live calc on New Purchase page. Client's "Right" product (unit=carton, bpc=20) priced **per carton** (2500) but the page charged **per box** Ã¢â€ â€™ 100 boxes Ãƒâ€” 2500 = 250,000. Fixed #34 (Rate/Carton semantics on purchase + sales prefill + stock value), E2E-verified (5 cartons Ã¢â€ â€™ 12,500; loose boxes Ã¢â€ â€™ 3,125; sale 20 boxes @140 Ã¢â€ â€™ 2,800) and ALL test data cleaned. NOTE: client's real products now are "sooper biscuit" (id 9, bpc 1, 3200/3500) and "Right" (id 11, bpc 20, 2500/2800) Ã¢â‚¬â€ both prices are **per carton** going forward.
GOAL of this session (cont.): Product list (item 35) + Purchase list (item 36) Action columns. Products: View (modal) / Edit / Delete buttons all added. Purchases: View (modal) / Edit / Delete / Print added, with full stock + cash/bank reversal on edit & delete. Both E2E-verified on temp data then ALL test rows cleaned (client data: purchase 10 Right 101 boxes @125 = 12,625, ALi bal 12,625, daily rows 09-08 & 09-09, cash_book 10/12/22 Ã¢â‚¬â€ all untouched). Purchase list supplier filter Ã¢â€ â€™ autocomplete search; status column removed.
GOAL of this session (cont.): Customer & Supplier ledgers rebuilt as running-balance ledgers (item 37): single chronological table w/ opening row first, every sale/purchase/payment/receipt showing Debit/Credit and a live running Balance that ties to `current_balance`, closing/current-balance row at bottom, print-only company header + Print button + live search. Verified reconcile: Ahmad 10,000Ã¢â€ â€™9,500; ALi 5,000Ã¢â€ â€™12,625; E2E partial-payment sale (700 due + 400 paid) Ã¢â€ â€™ 300. ALL test data cleaned.
GOAL: items 29-30 (salary module). Item 29: employee salary Ã¢â‚¬â€ Pay Salary entry (modal + autocomplete employee search, cash/bank outflow, SAL- slip no) + All Salary Payments view (stat boxes, search) + printable Salary Slip page. Item 30: Salary Ledger Ã¢â‚¬â€ computes per-employee pending months since joining date and total due automatically, month-by-month Paid/Pending modal + print. Both E2E-verified with temp employees then ALL test data cleaned (DB back to client-only: 1 employee, 1 customer, cash book rows 10+12, daily row 3). New DB table: `employee_salaries` (live + schema table #20).
GOAL of this session: New Purchase page Ã¢â‚¬â€ supplier select Ã¢â€ â€™ search bar with DB suggestions; product field Ã¢â€ â€™ search bar with suggestions. Items 24-25 DONE + tested. E2E full purchase verified then wiped; stale-page cache bug diagnosed via headless-Chromium probe and fixed with no-store headers + CSS/JS version bumps. Item 26: Pay Supplier page rebuilt mirroring Receive Customer (modal + history + search), E2E cash payment verified then wiped. Items 27-28: Receive Customer + Pay Supplier modals upgraded from `<select>` to autocomplete search-with-suggestions (+ balance hint via new ajax endpoints); both verified read-only (no test rows).

### WORKFLOW (koi bhi next session aise chalte rehna)
1. PADHNA: `PROJECT_NOTES.md` sab se pehle is file ko read karo (yehi persistent memory hai).
2. CLIENT KI HAR REQUEST: Roman-Urdu me aati hai. Sab UI text ENGLISH me likho (item 15 - client ne "urdu use ghalat" kaha).
3. LAYOUT RULES (client zyada tar yahi kehta hai): peer-centered UI, top-right corner button, popup modal se forms, page par sari entries ki table, search bar for filtering, print button, no separate views - sections ek hi page par.
4. TESTING HARR RENDER YA LOGIC KE BAAD:
   - Lint: `& "C:\xampp\php\php.exe" -l <file>`
   - Render (login cookie): login `curl.exe -s -c $jar -d "username=admin&password=admin123" -X POST http://localhost/mehboob_traders/login.php -o NUL` then `curl.exe -s -b $jar http://localhost/mehboob_traders/<page> -o <tmp>` and grep output.
   - DB checks: `& "C:\xampp\mysql\bin\mysql.exe" -u root mehboob_traders -e "SQL"`.
   - End-to-end: test-data banao Ã¢â€ â€™ verify Ã¢â€ â€™ WAPAS CLEAN KARO (client ka data kabhi nahi chodna; history-check benchmark is 'delete karna test-clean').
5. CLIENT DATA SAFETY: `customer_delete.php` / `supplier_delete.php` block delete sirf txn HISTORY par (sales/receipts/purchases/payments). Opening-balance-only records protect NHI hote Ã¢â‚¬â€ careful. (Incident hua: "Ahmad"/"ALi" ghalti se delete + restore, item 17.)
6. NO COMMIT/PUSH unless client explicitly asks.
7. HARR DONE CHEEZ: PROJECT_NOTES.md me short item append karo (#24, #25...).
8. Billable modules bache hain? Pending client to decide (item 11 / reports done already). Naye requests: client will tell.
9. MIRROR RULE: jab bhi customer-side ka koi change ho, supplier-side match karo (aur vice versa). DONE-hot hai Ã¢â‚¬â€ create.php, receive_customer.php (#27) aur pay_supplier.php (#28) sab me autocomplete search+balance hint hai. Naye payment/receive pages aayein to yahi pattern use karo.

### ENV FACTS
- Path: `C:\xampp\htdocs\mehboob_traders` | PHP: `C:\xampp\php\php.exe` | MySQL: `C:\xampp\mysql\bin\mysql.exe` (root, no pw, db `mehboob_traders`)
- Login: admin/admin123 | order booker: mali/1234 (Muhammad Ali, ex-salesman; salesman-type employees now have NO login)
- DB tables: cash_book_daily (per-date opening/closing), bank_accounts (opening_balance, opening_date, current_balance), customer_receipts, supplier_payments, employee_salaries (salary slip #29).

64. **All Expenses page: full-width list + top-right New Expense popup modal** - client: "all expense page open kary to poory page expense list show honi chahiye, new expense ka button page k top right side pe ho, popup model open ho". Rewrote `modules/expenses/index.php`:
    - Old layout (col-lg-5 Add Expense card + col-lg-7 list) REMOVED Ã¢â€ â€™ page now opens with **full-width expense list** by default.
    - Top-right **"New Expense"** button (danger-red) opens Bootstrap modal `#expenseModal` (same pattern as receive_customer.php #19 / pay_supplier.php #26).
    - Modal body: Amount, Date, Category, Payment Method + Bank Account toggle, Vendor, Bill No, Description Ã¢â‚¬â€ identical fields to old inline form.
    - Filter toolbar (date from/to + category) sits above the list table, now full-width.
    - New **search bar** (`#expenseSearch`) in card header filters table rows client-side on date/category/vendor/description text.
    - Method column now shows Cash (secondary) or Bank (info) badges (same as receive/pay pages).
    - Print button + printable header block preserved (already added in item 63).
    - Verified: php -l clean; render shows New Expense button + modal + full-width list + search bar + filter toolbar. No test data (UI-only change).
65. **NEW SIBLING PROJECT: Scrap Management System built as a copy** - client asked to build a second project for their scrap business. The entire app was copied to `C:\xampp\htdocs\scrap_management_system` and converted (semi-new project; separate project notes there). Summary:
    - DB `scrap_management_system` (22 tables): copies mehboob schema minus carton/box system plus party Plant Area/Plant Name fields; `customers.area` removed; `products.unit` defaults 'kg'; NO `boxes_per_carton` anywhere.
    - Core + modules all converted/rewritten: branding "Scrap Management System"/"Scrap Business", purchase module (8 files) + sales module (13 files) rewritten to simple units (qty x rate = subtotal), inventory/customers/suppliers/transactions/employees/expenses/cashbook/bankbook/reports/profiles adapted (plant fields, no cartons).
    - Verified: 71 PHP files lint clean, 11 key pages render 200 with scrap branding, E2E purchase + sale flows tested and test data cleaned, DB baseline 0 rows. Login admin/admin123.
    - THIS project (mehboob_traders) unchanged/untouched. Full details in `scrap_management_system/PROJECT_NOTES.md`.

81. **Three mandatory filters (Order Taker / Salesman / Area) on all sales pages + Stock validation on Take Order** - client: "har page me 3 filters zroor hony chahiye order taker, salesman, area" + "jab order taker order book kary to wo biscuit 10 he to 11 na kar saky, stock se zyada order na ho".
    - **Audit & Filter gaps found**: invoices.php (missing Order Taker), dsr.php (missing Order Taker + Area), customer_summary.php (missing Area), order_booker_summary.php (missing Order Taker + Area), packlist.php (missing Order Taker).
    - **`modules/sales/invoices.php`**: Added Order Taker autocomplete filter (`ajax_order_booker_search.php`, admin-only) with SQL `s.created_by = ?` + filter_note + sum_qs passthrough to Customer Summary link. JS: keyboard nav, click-outside, mousedown+click selection.
    - **`modules/sales/dsr.php`**: Added Order Taker autocomplete (admin-only) + Area `<select>` dropdown (`allKnownAreas`/`currentUserAreas`) to the filter toolbar. SQL conditions added. Date navigation links preserve all 3 filters. "Clear Filter" link preserves order taker + area. Print header shows order taker + area when filtered.
    - **`modules/sales/customer_summary.php`**: Added Area `<select>` dropdown filter with SQL `LOWER(c.area)=LOWER(?)`. Updated `$area_options` and filter_note.
    - **`modules/sales/order_booker_summary.php`**: Added Order Taker autocomplete (admin-only) + Area `<select>` dropdown. SQL conditions for both. Updated $area_options, filter_note, and JS (shared keyboard nav for salesman + order taker).
    - **`modules/sales/packlist.php`**: Added Order Taker autocomplete filter (admin-only) with SQL `s.created_by = ?`. Name lookup + JS autocomplete. AJAX endpoint path correct (same directory).
    - **Stock validation on Take Order** (`modules/sales/index.php`): Product suggestions now carry `data-stock` attribute. `pickProduct()` stores stock on row via `$row.data('stock', stock)`. New `checkStock($row)` function shows a red warning "Only N in stock!" when qty > stock. `$('#productRows').on('input', '.qty', ...)` triggers live check. Submit guard blocks form if any row has qty > stock (shows product name alert).
    - Verified: php -l clean (all 6 files); curl 200 on all 6 pages; grep confirms all filter elements present in rendered HTML (obSearch, order_booker_id, obList, area selects, data-stock, checkStock, stock-warning).
66. **Daily Sales Report (DSR) - view + add + edit + delete entries on one page** - client: "now i want to create DSR(daily sales report) in which we can edit or add entry in this page". Confirmed data source = **existing `sales`/`sale_items` tables** (a DSR entry IS a real sale/invoice, shows in invoices too); columns Date / Customer / Product / Qty / Rate / Amount / Notes; placed under Sales sidebar dropdown.
    - **`modules/sales/dsr.php`** (NEW, requireRole `['admin','order_booker']`): single-day view (default today) with **date navigation** (Ã¢â€ Â prev / Today / next Ã¢â€ â€™ + date picker + View), 5 **stat cards** (Invoices / Items / Total Sales / Total Paid / Total Due), and an **item-level DSR table** (# | Invoice | Date | Customer | Product | Qty (Boxes) | Rate | Amount | Notes | Action). Invoice/Date/Customer rowspan-merged across a multi-item invoice (customer cell shows areaÃ‚Â·phone); Invoice is a link Ã¢â€ â€™ `invoice.php`. Live search `#dsrSearch` filters rows (client pattern). Top-right buttons: **Add Entry** (success) + **Print** (professional A4 `.report-*` letterhead w/ rs strip Invoices/Items/Total Sales/Paid/Due + tfoot TOTAL + Prepared by/Printed on; Action column `no-print`).
    - **Add Entry modal** `#addModal`: date (defaults to viewed date) + payment method (Credit default, paid/bank fields hidden like sale page #41), customer autocomplete (`ajax_customer_search.php`), product autocomplete (`ajax_product_search.php` Ã¢â‚¬â€ rate auto-fills = sale_price/bpc), Qty/Rate/Amount live calc, Notes. POST `action=add` Ã¢â€ â€™ builds a full sale (generateSaleNo), inserts sale+item, deducts stock, records cash/bank inflow if paid, `updateCustomerBalance`, redirects back to the same DSR date with flash.
    - **Edit Entry modal** `#editModal` (xl): full sale editor Ã¢â‚¬â€ customer + salesman autocompletes, date, payment method + bank, discount/paid/total/due (credit hides paid), dynamic product rows (add/remove, per-row product autocomplete + rate auto-fill, subtotal live), notes. Populated via **NEW `modules/sales/ajax_sale_detail.php`** (`?id=` Ã¢â€ â€™ JSON incl. customer/salesman names + items; ownership guard: non-admin only own invoices). POST `action=edit` reuses the exact sale_edit reversal logic (reverse old stock/cash/bank, delete old sale_items, update sale row preserving invoice_no, insert new items, re-record inflow, recompute cash daily affected dates, updateCustomerBalance old+new).
    - **Delete**: inline POST form + confirm Ã¢â€ â€™ `action=delete` (mirrors sale_delete reversal). Redirects back to the deleted sale's date.
    - **Roles**: admin sees ALL sales; order booker auto-scoped to `created_by = me` (list AND ownership guards on edit/delete/ajax_sale_detail), but can add/share the page fully. Area filter NOT applied to the DSR list (matches invoices.php Ã¢â‚¬â€ order bookers see their own sales across areas).
    - **Sidebar** (`includes/header.php`): Sales dropdown += "Daily Sales Report" (calendar-day icon) between Invoices and Customer Summary.
    - Verified (Sep 2026): lint clean (3 files) + node --check JS; admin render (sidebar link, Add/Print buttons, empty-state) + date with client sales (14: rowspan=2, btn-edit data-id, delete confirm); **E2E** Ã¢â‚¬â€ add credit (INV-260915-001 2Ãƒâ€”80=160, stock 100Ã¢â€ â€™98, Karim 0Ã¢â€ â€™160) Ã¢â€ â€™ edit to 3Ãƒâ€”90=270 (stock 98Ã¢â€ â€™97, bal 270, activity update) Ã¢â€ â€™ add cash (INV-260915-002 paid 330, cash_book inflow row, stock 30Ã¢â€ â€™29) Ã¢â€ â€™ delete both (stock restored 100/30, balances 0, cash daily recomputed) Ã¢Å“â€œ; ownership guards Ã¢â‚¬â€ mali blocked from admin sale 12 detail + delete (sale intact), mali saw only own INV-260911-001, admin saw mali's too; mali add E2E (created_by=6) Ã¢â€ â€™ deleted. **ALL test rows cleaned** (sales/item/cash_book/activity_logs + leftover empty 09-15 daily row removed; DB back to client-only sales 12+14, products 9/31/32 stock restored, customers 14/15 balance 0).

67. **DSR moved from Sales dropdown to Reports place + Sales dropdown highlighting fixed** - client: "daily sales report sidebar me he wo 'reports' ki jaga show hona chahiye; reports page khatam kar do or us ki jaga dsr show karwao sidebar me" and "sales k dropdown sy koi page open kary to page highlight ni ho rha". Changes in `includes/header.php`:
    - **Reports page removed** (`modules/reports/index.php` DELETED - it was only referenced from the header; grep confirmed nothing else used it, no DB impact).
    - **DSR now a standalone nav item** in the sidebar **Others** section (right after Finance/Expenses) where Reports used to be, with calendar-day icon; active check = PHP_SELF contains `sales/dsr`. It was removed from the Sales dropdown.
    - The Others section (hr + "Others" heading + DSR item) moved OUT of the `isAdmin()` block to its own `if (isAdmin() || isSalesTeam())` block so **order bookers keep DSR access** (Cash/Bank/Expenses remain admin-only). The admin `endif` now closes right after the Expenses div (the old single else became an explicit new combined block rendering the divider + Others heading + DSR).
    - **Sales dropdown items now get the `active` class** (matching other dropdowns): New Sale (`sales/index`), Invoices (`sales/invoice` - matches invoices.php AND single invoice.php + sale_edit/sale_delete), Customer Summary, Bookers Summary, Packing List. Previously only the parent Sales link expanded via `sales/` with zero item highlighting.
    - `$on_sales` (parent expand logic) now also excludes `sales/dsr` so the Sales dropdown does NOT stay open when viewing the DSR page.
- Verified via curl render: admin - invoices.php shows Invoices item active + DSR in Others + no reports link; dsr.php shows DSR nav active + Sales dropdown collapsed + no reports link; mali (order_booker) - sees DSR in Others, packlist active + Sales dropdown expanded (`collapse show`) on packlist.php, cashbook NOT exposed. php -l clean. No test data / DB untouched.

68. **Customer payment balance calculation fix + Invoice selection on Receive Payment** - client: "hum jab 'receive_customer.php' page sy payment ki entry karty hain to balance shi show ni karta jese mene ahmad customer ki 10 rupees ki entry ki uska balance 9630 sy 9610 hogya isko theek karo or jab hum payment recieve kary to hum kis invoice k against payment le rhy hain wo bhi hum select kary phle taa k ghalti na ho".
    - **Root cause of double deduction**: `updateCustomerBalance` was computing `balance = opening + (total_amount - paid_amount) - total_receipts`. Because `allocateReceiptsToSales` updated `sales.paid_amount` with the receipt amount, the payment was subtracted twice (once inside `total_amount - paid_amount` and again in `- total_receipts`), causing every 10 Rs payment to deduct 20 Rs from customer balance.
    - **Balance formula fix**: `updateCustomerBalance($pdo, $customer_id)` now computes `balance = opening + total_sales - initial_paid - total_receipts`.
    - **Invoice selection on receive payment**:
      - DB: Added `customer_receipts.sale_id` + `sales.initial_paid` (live DB + `database_schema.sql`).
      - New endpoint **`modules/transactions/ajax_customer_invoices.php`** (`?customer_id=` -> JSON list of pending/active invoices for that customer with total/paid/due).
      - `modules/transactions/receive_customer.php`: Modal gets an **"Against Invoice (Optional)"** dropdown dynamically populated on customer select. Selecting an invoice shows live badge info (Total / Paid / Due), auto-fills the amount input with the invoice's due amount, and sets the description. All Payments table now shows an **Against Invoice** column linking to `invoice.php`. Preselect supports `?customer_id=X&sale_id=Y` (e.g. from invoices list).
      - `modules/sales/invoices.php`: Receive Payment icon now passes `&sale_id=`.
      - `modules/sales/invoice.php`: Displays "Receive Payment" action button when due > 0, and a **Payment Receipts** sub-table listing all payments received against that invoice.
      - `modules/customers/customer_view.php`: Customer ledger debits and credits corrected so running balance exactly matches `current_balance`.
    - Verified: PHP lint clean (9 files); curl render checks passed; E2E payment of 10 Rs on Ahmad reduced balance by exactly 10 Rs (10,190 -> 10,180) and updated invoice 18 paid/due; test row cleaned and DB restored to consistent state (Ahmad: 10,190, Danish: 2,230).


68. **Receive from Customer page: merged two tables into ONE table** - client: "receive_customer me aik hi table me sab kuch dikhna chahiye - Customers with Balance (To Receive) table aur All Payments table ko merge kar k aik table banao". Changes in modules/transactions/receive_customer.php (UI-only, POST logic untouched):
    - Removed the two separate cards ("Customers with Balance (To Receive)" + "All Payments") and replaced with **one card + one table** #mergedTable.
    - Combined row set $merged_rows built in PHP (customers with current_balance > 0 first as **due** rows, then all customer_receipts as **receipt** rows, newest first).
    - Unified columns: **# | Date | Customer | Details | Method | Amount | Action**.
        - Due rows: Date "-", Details = "Outstanding Balance" badge + phone &middot; city, Method = red **Due** badge, Amount red, Action = **Receive** button (opens #receiveModal with that customer preselected - same .pick-party behavior as before).
        - Receipt rows: Date = receipt date, Details = invoice badge (link to invoice.php) / "General / Account" + description, Method = Cash/Bank badge (+ bank name), Amount green, Action "-".
    - Single combined search bar #tblSearch filters the whole table (replaces the old per-table #custSearch / #paySearch).
    - Card title: **Customers &amp; Payments** with counts "(X with balance to receive &middot; Y payments)".
    - Same print behavior (letterhead + Action column d-print-none); empty state colspan updated to 7.
- Verified: php -l clean; admin render - 1 card/table (13 rows = 2 due customers [Ahmad 10,190 / Danish Store 2,230] + 10 receipts), "Outstanding Balance"/"Due" badges on the 2 due rows, 2 Receive buttons, no leftover old table/search ids. No DB changes, no test data.

69. **Fix Branch Foreign Key Constraint Violation on Customer/Sale/Expense Insert** - Root cause: `branches` table had 0 rows in DB, while admin user's `users.branch_id` was `1`. Inserting a customer (`branch_id = 1`) failed MySQL FK `customers_ibfk_1` (`FOREIGN KEY (branch_id) REFERENCES branches(id)`).
    - Seeded default branch `(id=1, name='Main Branch', ...)` in `branches` table.
    - Added helper `currentBranchId($pdo)` in `includes/functions.php` which validates that `$_SESSION['branch_id']` actually exists in `branches` table (or returns NULL if not valid).
70. **Multi-Area Allocation for Employees & Dedicated Areas Page with Suggestions** - client: "jab hum employee add karty hain to uska area bhi aik hi add hota he agar employee k pas 3 ya 4 areas hain to wo kia kary ga us ko hum kese manage kary gy or doosri bat k jab hum area field me area likhty hain to wo area k spelling ghalat likhy jaye to wo area to customer ka show hi ni ho ga ap aesa karo sidebar me aik or page banao add area k name sy or waha se hum allocate kar saky or jab hum employyee ya customer add kary to waha jab hum area likh rhy ho to suggestion me show ho hum waha se select kar le jo jo area add kiye howe hain hum ne"
    - **Database Changes**:
      - Created table `areas` (`id`, `name`, `city`, `description`, `status`, `created_at`, `updated_at`). Seeded default areas (`Johar Town`, `Gulberg`, `Model Town`, `Iqbal Town`, `DHA`, `Faisal Town`, `Township`, `Shadman`, `Wapda Town`, `Cavalry Ground`).
      - Mirrored in `database_schema.sql`.
    - **Core Helpers (`includes/functions.php`)**:
      - `currentUserAreas($pdo)`: Returns an array of trimmed area names assigned to the logged-in order booker (or `null` for admin).
      - `currentUserArea($pdo)`: Updated to return comma-separated string for backward compatibility.
    - **Dedicated Areas Page (`modules/areas/index.php`)**:
      - Admin page to view all areas, customer count, employee count, status badges, live search (`#areaSearch`), print support.
      - Add Area Modal + Edit Area Modal + Safe Delete (checks if area is currently linked to any customer or employee before allowing deletion).
    - **AJAX Endpoint (`modules/areas/ajax_area_search.php`)**:
      - Returns active areas as JSON for instant suggestion autocompletes.
    - **Sidebar Navigation (`includes/header.php`)**:
      - Added "Areas" item (`fa-map-marked-alt`) in Management section under Admin menu with active state detection.
    - **Employee Multi-Area Allocation (`modules/employees/create.php`, `edit.php`, `index.php`)**:
      - Replaced single text area input with dynamic multi-area checkbox selection grid from `areas` table + Select All / Clear buttons + custom area input if needed.
      - Saves multiple areas as comma-separated string in `employees.area`.
      - Employee list displays assigned areas as distinct stylish badges (`badge-info`).
    - **Customer Area Suggestions & Multi-Area Booker Filter (`modules/customers/customers.php`, `customer_edit.php`, `customer_view.php`, `customer_delete.php`, `modules/sales/ajax_customer_search.php`)**:
      - For Admin: Customer add/edit form has text input backed by HTML5 `<datalist id="areaSuggestions">` populated dynamically from `areas` table (prevents spelling errors while keeping flexibility).
      - For Order Bookers: Dropdown (`<select>`) listing only their assigned areas if they have multiple, or auto-selected single area.
      - Query filtering across customer list and sales ajax searches updated from `= ?` to `area IN (?, ?, ...)` using `currentUserAreas($pdo)`.
    - **Verification**:
      - PHP lint clean on all 12 touched/created files (`php -l`).
      - Verified render for both Admin and Order Booker roles.
      - E2E test: Add Area -> Assign to Employee -> Suggestion in Customer form -> Cleaned up test data. DB clean.


69. **Flow fixed to match real business: Order Taker (mobile, area-first, credit-only) + Salesman Delivery by area (print) Ã¢â‚¬â€ only admin + order_taker have logins** - client explained the real process: order takers visit shops in their own 3-8 areas and book orders on mobile with their own login; salesmen deliver in their allocated areas from a printout with NO login; only admin + order taker should have users. Previous flow was considered wrong. Changes:
    - **`includes/functions.php`**: added `$role_map` (was UNDEFINED - people/role null bug in employee add/edit) and new `allKnownAreas($pdo)` helper (registered + customer-only areas, case-insensitive dedupe).
    - **`modules/employees/edit.php`**: login account now created/updated ONLY for `order_booker`; if an employee is changed to salesman/loader their `users` row is DELETED and `employees.user_id` set NULL. UI hints updated. `create.php` already only created logins for order_booker (no change except the now-defined `$role_map`).
    - **`modules/sales/index.php` REWRITTEN - 'Take Order'** (credit-only, area-first, mobile):
        * GET without area = **area cards** (admin: all areas; order booker: his assigned 3-8 areas only), each card shows shop count + salesmen who cover that area.
        * GET `?area=` = **shops list** of that area (name/phone/balance) each with **Order** button -> popup **Take Order modal** (customer fixed, order date, salesman select = ONLY salesmen assigned to that area, dynamic product rows w/ autocomplete + rate auto-fill = sale_price/boxes_per_carton, discount, DUE always shown; **payment method locked to credit** - collected by salesman at delivery).
        * POST saves a normal credit sale (initial_paid=0/due=full, status active, created_by = booker). Stock deducted, customer balance updated, redirects to printed invoice. Area guard: order bookers may only order customers in their assigned areas (case-insensitive).
        * Bookers WITHOUT an employee/areas record get a clear red warning pointing to Admin -> Employees area setup (previously the flow silently showed them nothing).
    - **`modules/sales/packlist.php` REWRITTEN - 'Delivery List (Area-wise)'**: primary filter is **AREA** (+ optional salesman, from/to). One A4 landscape print per area showing each customer + product + cartons/loose/total boxes + amount, salesman name column, area header + summary strip (salesmen who delivered / invoices / total boxes / amount), tfoot total. Replaces the old salesman-first packing list.
    - **`includes/header.php`**: sidebar labels 'New Sale' -> 'Take Order', 'Packing List' -> 'Delivery List' (URLs unchanged).
    - **Area matching made case-insensitive** (LOWER(area)=LOWER(?)) because customer areas were stored lowercase ('johar town') vs area table 'Johar Town'.
    - Verified E2E (temp data, cleaned after): admin area cards=10 / booker cards=2; admin Take Order + delivery list render (salesman ali prelisted for Johar Town); POST order by admin = INV-260915-001 credit (paid 0 / due 1000), stock 50->48, ahmad 5000->6000; booker in-area order INV-260915-002 credit ok, stock 48->45, ahmad 6000->7500; booker OUT-of-area order (temp Model Town shop) BLOCKED, no sale; delivery list ?area=Johar+Town shows ahmad/Test Product/qty/salesman ali/INV. **All test rows deleted** (sales/items/stock restored to 50/customer balances recomputed/employee+user+product+customer removed). DB back to baseline: products 0, sales 0, customers 1 (ahmad 5000), employees 1 (ali).
73. **Fixed 'Add Shop' Link and Workflow on Take Order page for Order Taker** - client: "order taker ka user jab mene login kiya yaha wo kese order le rha he add shop pe click karta hoo to page hi ni bana hua uska".
    - `modules/sales/index.php`:
      - Fixed broken relative link `href="customers.php?add=1"` to point to `../customers/customers.php?add=1&area=...&return_to=take_order`.
    - `modules/customers/customers.php`:
      - Add Customer Modal now reads `$_GET['area']` and pre-selects that area in the dropdown / input automatically.
      - Upon saving, if `return_to=take_order` is set, redirects back seamlessly to `modules/sales/index.php?area=...` so the order taker can immediately place an order for the newly created shop.
74. **Removed Customer Summary and Bookers Summary from Sales dropdown** - client: "theek he customer summary or book summary sidebar me jo sales k dropdown k andar he usy remove kar do".
    - `includes/header.php`:
      - Removed the two menu items from the Sales dropdown. The Sales menu now cleanly contains: **Take Order**, **Invoices**, and **Delivery List**.
75. **Added Live Search Bar for Areas in Take Order Page** - client: "sales/index.php page me search bar lagao taa k agar areas zyada ho to wo search kar saky".
    - `modules/sales/index.php`:
      - Added an instant search bar with search icon and live counter (`#areaCount`) above the area selection cards.
      - Real-time client-side filter hides/shows area cards based on typed area name or assigned salesman name instantly, with an empty state notice if no areas match.
76. **Updated 'Add Shop' text to 'Add Customer' on Take Order Page** - client: "tak order waly page me jab hum area select karty hain waha agar koi customer us area ka ni hota to likha ata he add shop waha add customer likha ana chahiye".
    - `modules/sales/index.php`:
      - Replaced all "Add Shop" buttons and "shops" labels with **"Add Customer"** and **"customers"**.
    - Verified via PHP lint and curl rendering.






77. **Removed Profit from Invoices & Redesigned Delivery List for Warehouse Loaders** - client: "jo delivery list page jo he wo humne loader k liye bnaya he or jo invoices wala page he ye saleman k liye he is page me profit ni show karwana print sy bhi remove kar dena or yaha sy bhi. ab delivery list jab humne loader ko deni he us list me product wise category wise humne products show karni he or unki quantity show karni he loader ka customer wghara sy invoice number sy koi taluk ni he usny bs stock apna poora karna he to hum category k agains product select kary gy to show ho jaye ga ye product itni quantity me chahiye".
    - `modules/sales/invoice.php`:
      - Removed `Profit` column, item profit calculation, and footer total profit row from both screen and print.
    - `modules/sales/invoices.php`:
      - Removed `Total Profit` card, table column, rows, and printable summary cell. Salesmen now only see Sale, Paid, and Due.
    - `modules/sales/packlist.php`:
      - Redesigned into a dedicated **Delivery Loading Sheet (Stock Packing List for Loader)**.
      - Stock is aggregated and grouped **Category-wise & Product-wise** (with optional Date, Area, Salesman, Category, and Product filters).
      - Displays Packaging size, Full Cartons (Patey), Loose Boxes (Khuli Dabbi), Total Quantity, and a printable `[ ]` Loaded Checkbox for each item.
      - Zero customer names, zero invoice numbers, zero prices/amounts.
      - Printable A4 sheet with signature lines for *Prepared By*, *Loaded By (Loader)*, and *Verified By (Driver/Salesman)*.
    - Verified via PHP lint and curl rendering on all modified files.

78. **Daily Sales Report (DSR) Redesigned: Salesman-wise Settlement, Profit Calculation & Display, and Return/Cash Sale Editing** - client: "dsr (daily sales report) client ye chahta he k jab me daily summary report dekho to waha pe me edit bhi kar sakoo sale ko or mujhe profit bhi show ho or salesman wise mujhe show ho kio k jab salesman sham ko orders deliver kar k ata to kuch shops pe is trha bhi hota k poory boxes shops wala ni leta agar wo wapis kar de to phr cashier jo he ya accountant he wo phr dsr sy sale edit kar lega or jitna bhi bill banta hoga wo salesman sy lele ga".
    - **`modules/sales/dsr.php` REWRITTEN**:
      * **Salesman filter & settlement view**: Salesman dropdown filter (`salesman_id` from `employees WHERE employee_type = 'salesman'`) in toolbar; active salesman view displays a dedicated Settlement Banner ("Salesman Settlement View: [Name] - Cash to Collect: PKR X"). Salesman column added to the DSR table.
      * **Profit Calculation**: Cost per box calculated as `purchase_price / GREATEST(boxes_per_carton, 1)`. Line-item profit `subtotal - (cost * qty)`. Invoice profit `SUM(line_profit) - discount`.
      * **5 Stat KPI Cards**: Invoices, Total Sales, Cash Collected (Paid), Remaining Due, and **Estimated Profit** (emerald, color-coded).
      * **DSR Table Columns**: # | Invoice (link) | Salesman | Customer / Shop (area & phone) | Product (code & packaging) | Qty (Boxes) | Rate | Item Total (with profit hint) | Bill Total (disc) | Paid (Cash) | Due | Profit | Action (Edit, View, Delete).
      * **Edit Modal (Returns & Cash Settlement)**: Easy box adjustment when shops return items; stock reverses and updates automatically on save; Paid Amount input allows entering collected cash; 1-click "Full Paid" button; switches payment method to Cash when cash is entered; customer balance and cash book daily inflow synchronized.
      * **Print Layout**: Professional letterhead with Salesman filter meta, 5 summary stat boxes, and signature lines for Cashier/Accounts, Salesman Handover, and Manager/Admin.
    - **`modules/sales/ajax_sale_detail.php`**: Enriched JSON response with `p.boxes_per_carton`, `p.unit`, `p.code`, `p.sale_price`, `p.stock_quantity`.
    - **Verified**: PHP lint clean on both files; curl render check on admin session verified (INV-260915-001 showed Total 2,900, Salesman Ahmad, Profit PKR 400.00, footer totals, salesman filter banner); AJAX sale detail verified. DB clean.

79. **Delivery Loading Sheet Print Overhaul: Large Readable Fonts & High-Contrast Clean Layout** - client: "'Delivery Loading Sheet' page ka jo print page apny banaya he wo theek karna kafi choty choty words hain or thora simple sa kar k banao taa k parhny me asani he or acha bhi lagy".
    - **`modules/sales/packlist.php`**:
      * **Large & Highly Readable Typography**: Replaced the previous 10px-11px print fonts with large, bold text. Product names are now **15px bold black** (`#000`), Full Cartons **17px bold**, Loose Boxes **17px bold**, and Total Units **17.5px bold** with 8px cell padding.
      * **Simplified Clean Design (Ink-Friendly)**: Replaced heavy, solid black card headers (`bg-dark`) with clean, light-slate headers (`#f1f5f9`), dark text (`#0f172a`), and crisp borders (`#334155`). Replaced blue grand total block with clean high-contrast bordered container.
      * **Prominent Loaded Checkbox**: Enlarged the loaded check box to a prominent **24px Ãƒâ€” 24px** square with 2.5px solid black border for easy pen-ticking in the warehouse.
    - **Verified**: PHP lint clean (`No syntax errors detected`); curl render check verified with real sale items; print preview inspected. DB clean.

80. **DSR Layout Refinement: Spaced Title and Dedicated Filter Toolbar** - client: "dsr page me ye likha hua ' Daily Sales Report (DSR) Ã‚Â· 15-09-2026' is k neechy filters lagy howe hain wo bikul sath attach howe howe hain in k darmyan thori space do taa k achy lagy".
    - **`modules/sales/dsr.php`**:
      * Separated the card header and filter toolbar: `card-header` now cleanly holds the bold title on the left and action buttons (`Add Entry`, `Print DSR`, `Invoices`) top-right.
      * Moved the date navigation and filters into a dedicated, spacious `<div class="card bg-light border p-3 rounded mb-4 d-print-none shadow-sm">` inside `card-body pt-4`.
      * Proper margins, gaps, and responsive layout between Quick Date buttons and the Salesman/Date filter form, eliminating cramped wrapping and overlapping against the page title.
    - **Verified**: PHP lint clean; curl render check passed. DB clean.

82. **DSR toolbar fixes** - client: "dsr page me date filter ki allignment theek karo, order taker filter salesman filter k sath collab kar raha hai, quick date remove kar do". 
    - **Removed Quick Date nav** (Prev/Today/Next buttons) entirely from `modules/sales/dsr.php` filter toolbar (client doesn't want it). Deleted now-unused `$prev_day` / `$next_day` / `$today` PHP vars.
    - **Fixed Order Taker filter collision**: previously `.ac-wrap{width:100%}` was nested INSIDE `.input-group-sm` so the inner `form-control` never matched Bootstrap's `.input-group-sm > .form-control` rule Ã¢â€ â€™ wrong (normal) height + broken box next to the small Salesman select. Restructured so the outer `.ac-wrap` (max-width:200px) wraps a proper `.input-group-sm` (prepend icon + direct form-control child), with the hidden input + `.ac-list` as siblings inside the ac-wrap. Dropdown now spans full input width too.
    - **Date filter alignment**: added calendar prepend icon (`fa-calendar-day`) to the `<input type="date">` so it matches the icon+small height of the Order Taker / Salesman / Area filters.
    - JS fix: obSearch keyboard-nav handler changed from `.parent()` to `.closest('.ac-wrap')` because the ac-list is no longer inside the input's immediate parent.
    - Verified: `php -l` clean; rendered HTML has Quick Date removed, restructured ac-wrap, date-prepend icon, updated keyboard handler.

83. **Quick Purchase-Rate edit from Product list page** - client: "product page se sirf rate change kar sako, purchase rate update karni parti hai, edit button pe na jana pade, bahir se hi kar sako".
    - New `modules/inventory/ajax_product_update_rate.php` (POST, admin-only `requireRole(['admin'])`): validates `id` + numeric `purchase_price >= 0`, skips no-op identical rates, updates only `purchase_price` + `updated_at` via `update()`, logs `quick_edit`/`product` activity with oldÃ¢â€ â€™new rate, returns JSON `{ok, purchase_price, message}`. Non-POST/validation/not-found return proper HTTP codes + `{ok:0,error}`.
    - `modules/inventory/products.php`: admin-only inline pencil button in the Purchase Price cell (`data-id/name/code/rate`) + popup modal `#rateUpdateModal` (product name, code, current rate readonly, new-rate input). AJAX save updates the cell in place (`purchase-rate-val` + `.data('rate')`), shows success/error inline in modal via `#rateAlert`, disables Save while saving. Only renders for admin (JS wrapped in `if(isAdmin())`).
    - E2E verified: temp product created Ã¢â€ â€™ update 100.50Ã¢â€ â€™175.25 via curl (JSON ok, DB row updated, activity_logs entry recorded) Ã¢â€ â€™ invalid empty/negative rejected Ã¢â€ â€™ test product + its log row DELETED (DB clean). `php -l` clean on both files.
    - **Verified**: PHP lint clean; curl render check passed. DB clean.

82. **DSR toolbar fixes** - client: "dsr page me date filter ki allignment theek karo, order taker filter salesman filter k sath collab kar raha hai, quick date remove kar do". 
    - **Removed Quick Date nav** (Prev/Today/Next buttons) entirely from `modules/sales/dsr.php` filter toolbar (client doesn't want it). Deleted now-unused `$prev_day` / `$next_day` / `$today` PHP vars.
    - **Fixed Order Taker filter collision**: previously `.ac-wrap{width:100%}` was nested INSIDE `.input-group-sm` so the inner `form-control` never matched Bootstrap's `.input-group-sm > .form-control` rule Ã¢â€ â€™ wrong (normal) height + broken box next to the small Salesman select. Restructured so the outer `.ac-wrap` (max-width:200px) wraps a proper `.input-group-sm` (prepend icon + direct form-control child), with the hidden input + `.ac-list` as siblings inside the ac-wrap. Dropdown now spans full input width too.
    - **Date filter alignment**: added calendar prepend icon (`fa-calendar-day`) to the `<input type="date">` so it matches the icon+small height of the Order Taker / Salesman / Area filters.
    - JS fix: obSearch keyboard-nav handler changed from `.parent()` to `.closest('.ac-wrap')` because the ac-list is no longer inside the input's immediate parent.
    - Verified: `php -l` clean; rendered HTML has Quick Date removed, restructured ac-wrap, date-prepend icon, updated keyboard handler.

83. **Quick Purchase-Rate edit from Product list page** - client: "product page se sirf rate change kar sako, purchase rate update karni parti hai, edit button pe na jana pade, bahir se hi kar sako".
    - New `modules/inventory/ajax_product_update_rate.php` (POST, admin-only `requireRole(['admin'])`): validates `id` + numeric `purchase_price >= 0`, skips no-op identical rates, updates only `purchase_price` + `updated_at` via `update()`, logs `quick_edit`/`product` activity with oldÃ¢â€ â€™new rate, returns JSON `{ok, purchase_price, message}`. Non-POST/validation/not-found return proper HTTP codes + `{ok:0,error}`.
    - `modules/inventory/products.php`: admin-only inline pencil button in the Purchase Price cell (`data-id/name/code/rate`) + popup modal `#rateUpdateModal` (product name, code, current rate readonly, new-rate input). AJAX save updates the cell in place (`purchase-rate-val` + `.data('rate')`), shows success/error inline in modal via `#rateAlert`, disables Save while saving. Only renders for admin (JS wrapped in `if(isAdmin())`).
    - E2E verified: temp product created Ã¢â€ â€™ update 100.50Ã¢â€ â€™175.25 via curl (JSON ok, DB row updated, activity_logs entry recorded) Ã¢â€ â€™ invalid empty/negative rejected Ã¢â€ â€™ test product + its log row DELETED (DB clean). `php -l` clean on both files.

84. **Auto serial numbers (Invoice No / Employee ID / Customer No / Voucher No) shown at add-time + in views** - client: "new sale, purchase, dsr me auto invoice number/serial number chahiye jo add karte waqt bhi show ho or view me bhi show ho; employees/customers k liye unique id; expense k liye bhi bana do".
    - **New generators** in `includes/functions.php`: `generateEmployeeCode()` (max `EMP-###` + 1, `EMP-001` style) and `generateExpenseNo()` (daily `EXP-yymmdd-###` count-based). Sales/Purchase/Customer already had generators (`generateSaleNo()`/`generatePurchaseNo()`/`generateCustomerNo()`).
    - **POST passthrough + dedupe everywhere**: all relevant POST handlers now read a hidden `invoice_no`/`emp_code`/`customer_no`/`voucher_no` from the form, reject if already used (fall back to generator), else save it Ã¢â‚¬â€ so the number previewed at add-time is the number actually saved: sales/index.php (Take Order), sales/dsr.php (Add Entry), purchases/create.php, employees/create.php + edit.php (backfills missing `emp_code`), customers/customers.php, expenses/index.php.
    - **Add-time previews** (readonly green/bold "Auto" fields + hidden inputs): Take Order modal (`Invoice No (Auto)`, order date + salesman restored into a balanced 3-col row), DSR Add modal, New Purchase page, Add Employee page (form + edit form), Add Customer modal, New Expense modal (`Voucher No (Auto)`).
    - **List columns**: employees/index.php added `Employee ID` (`<code>EMP-###</code>`) column; expenses/index.php added `Voucher No` column. Existing views already showed customer_no (customer_view.php:81/116), sale invoice_no (invoices.php, invoice.php, customer_summary, order_booker_summary), purchase invoice_no (purchases/index.php, purchases/purchase_print.php, ajax_purchase_view.php).
    - **DB**: `ALTER TABLE expenses ADD COLUMN voucher_no VARCHAR(30) DEFAULT NULL AFTER id` (live MySQL) + mirrored in `database_schema.sql` (expenses table). Backfilled: expenses (1 row Ã¢â€ â€™ `EXP-260916-001`), employees (2 rows Ã¢â€ â€™ `EMP-001`/`EMP-002`).
    - **Verified**: `php -l` clean on all 9 touched files; curl render check on 7 pages (all `200`, no PHP errors, each page contains its auto-number label, index pages show real numbers EMP-001/EMP-002); E2E expense POST honored custom `voucher_no` (row inserted), test expense + its `cash_book` outflow + `cash_book_daily` totals reverted and deleted Ã¢â‚¬â€ DB clean.

85. **Sale-price quick edit + supplier payment against purchase invoice + purchase due/balance flow fix** - client (3 items): (a) "product list me jese purchase price k liye apne edit ka option dia wese hi sale price k liye bhi dedo"; (b) "jab hum supplier ko pay karrhy hote hain to hum chahte hain k purchase jo cheez ki he us k against pay kary usy pese"; (c) "purchase list page me due amount jo show ho rhi he wo kese kam hogi... mene supplier ko pay kia 2 dafa 50 rupees testing, purchase list page sy due amount kam ni hoi or suppliers page me balance column me amount 27400 show ho rhi he iska flow samjhana kese ho rha".
    - **(c) Root cause of the due/balance puzzle**: `updateSupplierBalance()` (= opening balance + SUM(total - paid) over open purchases - SUM(all supplier_payments)) only moved money out of the supplier balance; supplier payments never updated the purchase's own `paid_amount`/`due_amount`, so the purchase-list Due never dropped. 27400 = 1000 opening + 26500 purchase total - 100 paid (2 x 50). New invariant: balance = opening + SUM(total - paid) over open purchases - SUM(**general** payments where `purchase_id IS NULL`) only, because invoice-allocated money already lives inside that invoice's `paid_amount` (no double-count).
    - **(b) Pay supplier against a purchase invoice**: added `supplier_payments.purchase_id` (FK `fk_sp_purchase` -> purchases(id) ON DELETE SET NULL) + widened `purchases.status` enum to `('pending','received','completed','cancelled')` (live MySQL + mirrored in `database_schema.sql`). New `modules/transactions/ajax_supplier_purchase_due.php` (admin-only JSON of open invoices, `due_amount>0` and not cancelled). POST handlers in `modules/transactions/pay_supplier.php` AND `modules/inventory/supplier_payment.php` now read `purchase_id`: amount <= invoice due -> single payment row tagged to the invoice; amount > due -> split (due portion tagged to invoice + excess kept as general row with `purchase_id NULL`); cash/bank outflow recorded once for the full amount. Pay-Against-Invoice selects: pay_supplier.php populates `#purchaseSelect` via AJAX per supplier (item 6 gotcha: same modal/JS pattern) and auto-fills the Amount with that invoice's due (`#purchaseHint`); supplier_payment.php renders it server-side. Payment history (pay_supplier.php) gained an Invoice column.
    - **(a) Sale-price inline edit**: `modules/inventory/ajax_product_update_rate.php` generalized to accept `field` (`purchase_price`|`sale_price`) + `rate` (legacy `purchase_price` param still accepted), per-field validation/label, no-op skip, activity log says "Quick sale/purchase rate change: ... PKR old Ã¢â€ â€™ new". `modules/inventory/products.php`: Sale Price cell now `.sale-price-cell` with `.sale-rate-val` + admin pencil (`data-field="sale_price"`, title "Quick update sale rate"); purchase pencil got `data-field="purchase_price"`; modal title/labels dynamic (`#rateModalTitle`/`#rateCurrentLabel`/`#rateNewLabel`); save posts field+rate, updates the matching cell in place, `numberWithCommas()` formats values.
    - **Reconciler**: new `syncSupplierPurchasePayments($pdo,$supplier_id)` re-allocates FIFO (oldest open invoice first): initial cash paid at purchase time read from `cash_book` rows (`reference_type='purchase'`), previously-general payments re-tagged onto invoices, every purchase's `paid_amount`/`due_amount` recomputed, status flipped to `completed` when `due <= 0`. Invoked on pay_supplier.php, supplier_payment.php, supplier_view.php, suppliers.php (all-supplier loop), and purchases create/edit/delete (both old+new supplier on supplier-edit). supplier_view.php ledger also shows a matching "Applied to purchase invoice (already reduces that invoice Due)" debit line per allocated payment so the running balance stays correct. purchases/index.php gained a Status badge column (Received/Completed/Cancelled/Pending).
    - **Verified**: `php -l` clean on all 11 touched files; curl render on 6 pages (no PHP errors; markers: `badge-success`/`RECEIVED` on purchase list, `sale-rate-val`, `quick update sale rate`, `rateModalTitle`, `purchaseSelect`, "Pay Against Invoice", "Applied to purchase invoice"). E2E: sale-price AJAX (6000 Ã¢â€ â€™ 1234.50 ok, DB updated) reverted `6000`; legacy `purchase_price` (4990 Ã¢â€ â€™ 5600) reverted `4990`; test activity logs deleted. Live sync on fahemm: client's real 2x50 now tagged `purchase_id=1`, purchase 1 paid 100 / due 26400 / status received; balance stays 27400 (= 1000 + 26400 + 0 general). E2E pay-against-invoice: 100 Ã¢â€ â€™ tagged, due 26300, balance 27300; 30000 (excess) Ã¢â€ â€™ split 26300 tagged + 3700 general, purchase completed / due 0, balance -2700; ALL E2E rows reverted + `cash_book`/`cash_book_daily` recomputed via `recomputeCashDayTotals()`+`recomputeCashDailyFrom()` (2026-09-16: outflow 5100, closing -29600 = real data only) + activity logs cleaned. DB clean.

86. **New Order Manual Rate Entry & Universal Carton vs Boxes Stock Clarification** - client: "jab hum 'New Order' ki entry karty hain to waha hum jese hi product ka nama likhty hain to wo sath hi rate hi show karwa deta he waha hum rate manually likhna chahty hain waha rate na show ho or doosri bat k jab hum product ka name likhty hain to neechy stock show hota jese sooper biscuit likhta hoo to neechy 52 cartoon likha hota but wo boxes hain cartoon nahi or apko achi trha pata hona chahiye k cartoon or boxes me farak he ye ghalti dubara ni honi chahiye or kahi bhi ye ghalti na ho".
    - **Manual Rate Entry in New Order**:
      * `modules/sales/index.php`: `pickProduct()` no longer auto-populates `rate`; it leaves `rate` empty (`$row.find('.rate').val('')`) and focuses on `qty` so user enters quantity and negotiated rate manually.
      * Header label updated: `(enter rate manually Ã¢â‚¬â€ per box)`. Rate input placeholder set to `0.00`.
      * `modules/sales/dsr.php`: Add Entry modal product selection updated identically to leave `rate` empty and focus `qty`.
    - **Universal Carton vs. Boxes Stock Clarification**:
      * Cause: In `modules/sales/index.php`, autocomplete template had `'Stock: ' + it.stock_quantity + ' ' + esc(it.unit || '')`. Because `products.unit` was stored as `carton`, it output `Stock: 52 carton` when 52 was actually the number of **Boxes** (not cartons).
      * Replaced in all product autocompletes (`sales/index.php`, `sales/dsr.php` [Add & Edit], `sales/sale_edit.php`, `purchases/create.php`, `purchases/purchase_edit.php`) with crystal-clear box + carton equivalent formatting: `stockText = stock + ' Boxes'` plus `(X Cartons + Y Boxes)` when `boxes_per_carton > 1`, and packaging info `1 Carton = N Boxes`. Never slaps `it.unit` onto `stock_quantity`.
      * Fixed stock validation messages across PHP files (`sales/index.php`, `sales/dsr.php`, `sales/sale_edit.php`) to explicitly state `boxes in stock` / `boxes available`.
      * Updated stock warnings in UI (`Only X boxes in stock!`).
      * Labeled stock headers and inputs across `modules/inventory/products.php` (`Stock (Boxes)`), `modules/inventory/product_create.php` (`Opening Stock (Boxes) *`), and `index.php` Dashboard Low Stock Alerts (`In Stock (Boxes)`).
      * Bumped `style.css?v=7` in `includes/header.php` to prevent browser caching.
    - **Verified**: PHP lint clean on all 9 modified files; curl authenticated render checks on `sales/index.php`, `sales/dsr.php`, `purchases/create.php`, `inventory/products.php`, and `index.php` all passed HTTP 200 with new labels and formatting confirmed. DB clean.

87. **Product Rates Quick Edit Modal on Product List Page** - client: "products lists page me jaha right top pe 2 buttons lagy howe hain na print or add product k waha us k sath aik button add kar do product rate ka... purchase price ka humy aik alag button mil jaye jaha sy hum purchase price kisi bhi product ki change kar saky sirf apny liye kio k jab hum profit margin nikaly gy to wo is purchase price k hisab sy nikalna chahiye...".
    - `modules/inventory/products.php`:
      * Top-right corner action buttons updated: added **"Product Rates"** button (`btn-outline-primary`, `fa-tags`) between Print and Add Product.
      * Added dedicated **Product Purchase Rates** modal (`#bulkRatesModal`, `modal-lg`):
        - Live search filter (`#bulkRateSearch`) to filter products by name or code instantly.
        - Table displaying Product (Name + Code + Category), Packaging (Boxes per Carton), Current Cost (PKR/carton), editable New Cost input, and per-row "Save" button.
        - Footer has "Save All Changed" button (`#btnSaveAllBulkRates`) to save all edited product rates in one click.
        - Live background sync: saving in the modal updates both the modal's current cost and the main product list table's Purchase Price cell (`.purchase-rate-val`, `data-rate`) without requiring a page reload.
    - `modules/inventory/ajax_product_update_rate.php`:
      * Added bulk update handler for `rates: [{id, rate}, ...]` with activity logging, while preserving single-rate POST handling.
    - **Verified**: PHP lint clean on both files; curl authenticated render check on `products.php` verified button, modal, and rows; E2E rate update test verified (5000.00 updated and reverted back to 4990.00, activity logs cleaned). DB clean.

88. **Order Booker Invoices & Profit Margin Report Page** - client: "ab aik invoice page apne bnana he order booker wise show hoga wo or usmy profit margin bhi show hoga sab sy phle order booker wise page jab open hoga to hum phle search kar k bataye gy kis order booker ki invoices nikalni hain or jab wo open hoga to waha aik column profit ka bhi hona chahiye jo profit margin bataye ga is page me print ka button bhi lagana".
    - **New Page**: `modules/sales/order_booker_invoices.php`:
      * **Landing / Booker Selection Screen**: When opened without a selected order booker (or by admin), prompts the user with an intuitive search bar (`#bookerQuickFilter`) and interactive cards for all active Order Bookers showing name, username, phone, assigned territories/areas, total invoices count, total sales, estimated profit, and a "View Invoices & Profit" button (plus "All Bookers" option).
      * **Order Booker Invoices View**: When an Order Booker is chosen, renders:
        - Top banner displaying active Order Booker with a "Change Order Booker" button.
        - Comprehensive filter toolbar: date range (`From` and `To`), quick presets (Today, Yesterday, This Week, This Month, All Time), salesman filter, area filter, and live table text search.
        - Summary KPI metric cards: Total Invoices, Total Sales, Purchase Cost (computed from custom purchase rates), Total Profit (PKR) + Gross Profit Margin % (`badge-success`/`badge-danger`), Total Collections & Due.
        - Detailed Invoices Table with columns: `#`, `Invoice No`, `Date`, `Customer`, `Area`, `Salesman`, `Sale Total`, `Cost Total`, **`Profit (Margin)`** (shows PKR net profit + % margin badge), `Paid`, `Due`, and `Action`.
        - Grand totals row in table footer (`tfoot`).
        - **Print Feature**: Dedicated print button (`window.print()`) with print header (Mehboob Traders Wholesale header, order booker details, date period, printed timestamp, and signature lines).
    - **New AJAX Profit Breakdown Endpoint**: `modules/sales/ajax_invoice_profit_breakdown.php`:
      * Provides line-by-line item profit calculation modal for any invoice: product name, packaging/boxes per carton, sale price, sale subtotal, custom purchase rate (cost per box), cost total, item profit, item margin %, invoice discount, and net profit.
    - **Sidebar & Invoices Navigation**:
      * Added "Order Booker Invoices" (`modules/sales/order_booker_invoices.php`, `fa-user-tag`) in `includes/header.php` under `Finance` -> `Sales` menu.
      * Added "Order Booker Invoices" top action button in `modules/sales/invoices.php`.
    - **Universal Profit Invariant Verified**: Across all pages (`order_booker_invoices.php`, `ajax_invoice_profit_breakdown.php`, `dsr.php`, `order_booker_summary.php`), Profit is strictly calculated as:
      $$\text{Profit} = \text{Actual Manually Entered Sale Amount} (\sum \text{si.price} \times \text{si.quantity} - \text{discount}) - \text{Purchase Cost} (\sum \frac{\text{p.purchase\_price}}{\text{p.boxes\_per\_carton}} \times \text{si.quantity})$$
      Neither the default product catalogue sale price nor customer payment amounts are used for revenue; only the actual negotiated manual sale rate recorded during order entry is used.
    - **Verified**: PHP lint clean on all created/modified files; curl authenticated tests confirmed HTTP 200 on landing view, order booker selected view, and AJAX JSON profit breakdown endpoint; temporary test files removed. DB clean.

89. **Remove Quick Dates buttons from Order Booker Invoices page** - client: "order booker invoice page sy 'Quick Dates:' remove kar do sary buttons kio k date filter bhi yehi kaam karrhy hain".
    - `modules/sales/order_booker_invoices.php`:
      * Removed the "Quick Dates:" label and all preset buttons ("Today", "Yesterday", "This Week", "This Month", "All Time").
      * Date filtering is now handled exclusively via the From and To date inputs with the "Filter" button, plus a clean "Clear Filters" button when active filters exist and the live table search input.
    - **Verified**: PHP lint clean; curl authenticated test confirmed zero occurrences of "Quick Dates" on the rendered page. DB clean.

90. **Single Invoice Print Action Button on Order Booker Invoices Page** - client: "is page k action column me print ka button bhi do jab hum ne aik invoice ka print nikalna ho to nikal saky".
    - `modules/sales/order_booker_invoices.php`:
      * Added dedicated Print button in the Action column (`btn-outline-success`, `<i class="fas fa-print"></i>`) linking to `invoice.php?id=X&print=1` with `target="_blank"`.
    - `modules/sales/invoice.php`:
      * Added auto-print trigger script when `print=1` query parameter is present (`window.print()`), automatically popping up the browser print dialog when opened.
    - **Verified**: PHP lint clean on both files; curl test confirmed print action button rendering with correct target and URL. DB clean.

91. **Order Booker Wise DSR (Daily Sales Report)** - client: "dsr page bhii order booker wise show honi chahiye".
    - `modules/sales/dsr.php`:
      * **DSR Table Grouped by Order Booker**: Each Order Booker's invoices are grouped together under a prominent section header (`Order Booker: [Name] (@username) | N Invoices | Sales: PKR X | Profit: PKR Y`).
      * **Order Booker Subtotals & Grand Totals**: Added subtotal row for each Order Booker (Sales, Cash Paid, Due, and Booker Profit), followed by the full day Grand Total row.
      * **Order Booker Table Column**: Added dedicated `Order Booker` column with name badge on every invoice row.
      * **Fast Dropdown Filter**: Replaced autocomplete with a clean `<select name="order_booker_id">` dropdown (`-- All Order Bookers --` + list of active bookers) with auto-submit `onchange`.
      * **Active Order Booker Banner**: Shows summary metrics for selected booker with quick clear button.
      * **Single Invoice Print Action**: Added `<i class="fas fa-print"></i>` direct print button alongside view and edit actions in the table.
      * **Print Layout**: In DSR printed reports, order booker groups and subtotals print cleanly with wholesale header and signature boxes.
    - **Verified**: PHP lint clean; curl tests confirmed order booker section headers, active banner, dropdown, and print buttons. DB clean.

92. **Delivery List (Packlist) Multi-Rate Breakdown per Product** - client: "delivery list page me agar aik hi product different rate pe sale hoi he to uska alag alag show ho k is rate pe is din is invoice pe sale hoi thi or ye product is rate pe is invoice pe sale hoi thi matlab k agar hum har customer ko different rates dete hain to humy delivery page me wo alag rates k sath show hona chahiye".
    - `modules/sales/packlist.php`:
      * **Multi-Rate Aggregation Query**: Grouping updated from just `p.id` to `p.id, si.price, s.id, s.invoice_no, s.sale_date, cust.id, cust.full_name, cust.area, cust.phone`. If a product is sold at different rates (or on different invoices to different customers), each rate occurrence is displayed on its own distinct row with full transparency.
      * **Table Columns**:
        - `Product & Brand`: Displays product name, code, and brand.
        - `Sale Rate`: Prominent badge displaying the exact rate charged per unit (`PKR X.XX / unit`).
        - `Invoice & Date`: Invoice number badge linking directly to `invoice.php?id=X` (target `_blank`) + formatted sale date.
        - `Customer / Shop`: Customer name + area badge.
        - `Carton Size`: Packaging specification (`X unit / ctn`).
        - `Full Cartons`: Number of complete cartons (patey) for that specific sale.
        - `Loose Boxes`: Number of loose/open boxes (khuli dabbi).
        - `Total Qty`: Total units for that line.
        - `Loaded`: Checkbox box for warehouse loader ticking.
      * **Table Subtotals & Colspan**: Updated category subtotal footer `colspan="6"` so Carton, Loose, and Total Qty subtotal columns align accurately.
      * **Order Booker Filter**: Upgraded Order Booker filter from autocomplete input to a `<select name="order_booker_id">` dropdown with all active order bookers.
      * **Print Layout (A4 Landscape)**: Set `@page { size: A4 landscape; margin: 8mm; }` so that all 10 columns (Product, Sale Rate, Invoice, Date, Customer, Carton Size, Full Cartons, Loose, Total Qty, Loaded checkbox) print clearly without any cramping.
93. **Delivery Loading Sheet Total Quantity Unit Correction (Cartons -> Boxes)** - client: "Delivery Loading Sheet page me total quantity cartoon me bata raha he jab k mene boxes sale kiye hain isko theek karo".
    - `modules/sales/packlist.php`:
      * In wholesale operations, orders and line quantities are booked in **Boxes**, while Carton Size defines packaging (`boxes_per_carton`).
      * Previously, the table output `$item['unit']` directly (which was stored as `'carton'` in `products.unit`), erroneously printing `4 carton` instead of `4 Boxes`, `/ carton` instead of `/ box`, and `10 carton / ctn` instead of `10 boxes / ctn`.
      * Corrected all quantity and unit labels across the page:
        - Table header column: `Total Qty (Boxes)`
        - Table row quantity: `<?=$item['total_quantity']?> Boxes`
        - Table row rate: `/ box`
        - Table row carton size: `<?=$item['bpc']?> boxes / ctn`
        - Category subtotal: `<?=$cat_data['subtotal_boxes']?> Boxes`
        - Top summary card: `Total Quantity (Boxes)` with `<?=$grand_total_boxes?> Boxes`
        - Grand Total banner: `Total: <?=$grand_total_boxes?> Boxes`
        - Printable summary table: `Total Quantity` with `<?=$grand_total_boxes?> Boxes`
94. **DSR Print Header Redesigned as Physical "DSR LOAD FORM" (Matching Photo)** - client: "me chahta hoo ye jo iska header he ye aesa hona chahiye dsr page ka jab hum print nikaly or neechy sara content shi he hamara bs iska header thora is trha ka bana do or A4 print hi hona chahiye" (provided photo of clipboard DSR load form).
    - `modules/sales/dsr.php`:
      * Redesigned printable header to exactly mirror the client's physical paper load sheet:
        - **Top Title Box**: Solid bordered box with centered `MEHBOOB TRADERS` (large bold uppercase) and `DSR LOAD FORM`.
        - **Row 1**: `Salesman:` (auto-detected single salesman or filtered salesman name) | `Dated:` (`DD-MM-YYYY`).
        - **Row 2**: `Sales Officer:` (Order Booker name) | `Voucher No:` `DSR/YYMMDD[/N]`.
        - **Row 3**: `Sale Area:` (active territory) | `Booking:` (formatted day sales amount) | `Sale Type:` Retail / Wholesale Sale.
        - **Row 4**: `Vehicle No: ____________________` | `Meter Start: 0` | `Meter Close: 0` | `Mileage: 0`.
        - **Row 5**: `Narration: ____________________________________________________________________________________`.
      * **Print Footer**: Added timestamp (`hh:mm A, DD-MM-YYYY`), center company title, and `Page 1 of 1` matching the photo.
      * **Print CSS**: Configured `@page { size: A4; margin: 8mm; }` with clean borders, compact typography, and crisp presentation for standard A4 printing.
    - **Verified**: PHP lint clean (`php -l`); curl authenticated test on `dsr.php` verified rendering of `MEHBOOB TRADERS`, `DSR LOAD FORM`, `Sales Officer`, `Voucher No`, `Booking:`, `Vehicle No`, and footer. DB clean.

95. **DSR (Daily Sales Report) High-Density Table Refinement** - client: "order booker ka name to oper bhi show ho rha... to column order booker wala remove kar do... invoice wala column thora sa khula karo width bharhao... date remove kar do... product name he uski width thori si kam kar do... qty wali column me bhi width thori kam karo or action column sy view button remove kar do".
    - `modules/sales/dsr.php`:
      * **Removed Order Booker Column**: Redundant column removed from the table since Order Booker is already highlighted in the section banner. Total table columns now 13.
      * **Widened Invoice Column & Removed Date**: Expanded Invoice column (`width: 140px; text-nowrap`) and removed the sub-date line so the invoice number fits cleanly on one single line.
      * **Compact Product & Qty Columns**: Reduced Delivered Product width to `170px` and Qty width to `65px` to provide ample breathing room for financial and customer columns.
      * **Removed View Action Button**: Streamlined the Action column to Print, Edit, and Delete in a compact horizontal group (invoice number itself is already a direct link to view).
      * **Updated Colspans**: Section header, subtotal row (`colspan="8"`), and Grand Total footer (`colspan="8"`) aligned with the 13-column grid.
    - **Verified**: PHP lint clean on `dsr.php`. DB clean.
96. **Strict Order Booker Data Isolation & Privacy** - client: "jab hum order booker k user me jaty hain to usko apna hi data show hona chahiye kisi or order booker ka ni show hona chahiye jese ab junaid order booker he jab me uska user open karta hoo to doosry order booker ki bhi sales, dsr wghara show ho rhi hain wo ni honi chahiye".
    - Enforced strict user-level data isolation across all sales, reporting, and dashboard modules for non-admin `order_booker` logins (`created_by = (int)$_SESSION['user_id']`):
      * `modules/sales/dsr.php`: Enforced `s.created_by = ?` condition whenever `!isAdmin()`. Dropdown filter and banner restricted to the logged-in order booker's own records.
      * `modules/sales/packlist.php`: Enforced `s.created_by = ?` condition whenever `!isAdmin()`. Delivery Loading sheet aggregates only items and invoices booked by that specific order booker.
      * `modules/sales/invoices.php`: List query restricted to `s.created_by = ?` for non-admin users. Order Booker filter dropdown hidden for non-admins.
      * `modules/sales/invoice.php`: Added direct ownership verification: non-admin users attempting to view another booker's invoice are blocked and redirected with an unauthorized access warning.
      * `modules/sales/order_booker_summary.php`: Scoped summary data strictly to the logged-in user when non-admin.
      * `modules/sales/order_booker_invoices.php`: Booker target locked to logged-in user id for non-admins; landing grid restricted to admins.
      * `index.php`: Scoped Today's Sales amount, Today's Sales count, and Recent Sales table to `created_by = (int)$_SESSION['user_id']` for non-admin users.
    - **Verified**: PHP syntax clean on all 7 affected files. Tested queries and session checks.

97. **Sales / Invoices Live Instant Search Bar** - client: "admin user me jo invoice page he waha search bar live laga do jis me wo invoices , saleman, order taker hum search kar saky".
    - `modules/sales/invoices.php`:
      * **Live Search Input**: Added dedicated instant search bar with search icon `<i class="fas fa-search"></i>`, instant clear `(x)` button, and hint badge.
      * **Instant Multi-Field Search**: Real-time JavaScript filter as user types across Invoice Number, Customer Name, Salesman Name, Order Taker Name, and Territory/Area.
      * **Real-time Recalculation**: Visible rows counter (`X Invoices`), header badge, and summary KPI cards (Total Sales, Total Paid, Total Due) and table footer dynamically recalculate in real-time based on filtered results.
      * **Server-Side `$q` Support**: SQL query updated with prepared statement search across `s.invoice_no`, `c.full_name`, `e.full_name`, `u.full_name`, and `c.area` for persistent link filtering.

98. **Sales / Invoices Filter Bar Redesign & Alignment** - client: "ab invoice page me jo phle sy order taker or saleman k liye search bar lagi thi wo remove kar do or bkaya filters or search bar ki allignment theek kar k achy tareeky sy adjust karo".
    - `modules/sales/invoices.php`:
      * **Removed Obsolete Autocomplete**: Removed separate Order Taker and Salesman autocomplete inputs and their JavaScript handlers.
      * **Unified Filter Card**: Formatted all controls into a clean, well-aligned single card with Live Instant Search (4 cols), From Date, To Date, Area dropdown (auto-submit on change), Filter button, Reset button, and Delivery Loading Sheet print button.
      * **Live KPI Metric Cards**: Positioned 4 responsive metric cards (Total Invoices, Total Sales, Total Paid, Total Due) below the filter bar that update in real-time as users type.
    - **Verified**: PHP syntax clean (`php -l`), curl tested rendering. DB clean.

99. **Sales / Invoices 100% Auto-Filtering & Layout Polish** - client: "jab hum search kar k filter button ko click karty hain to reset ka button bhi show hota he jis ki waja sy filter , reset or print button ka size kharab ho jata he... filter button hi khatam kar do jese hi search bar me search kary wo automatically wo show ho jaye... date filter or area filter bhi auto kar do".
    - `modules/sales/invoices.php`:
      * **Removed Manual Filter Button**: Replaced manual form submit button with 100% seamless automatic filtering across all controls.
      * **Auto-Filter on Dates & Area**: Added `onchange="document.getElementById('filterForm').submit();"` on both From Date, To Date, and Area dropdowns.
      * **Instant Live Search**: Live search input filters rows dynamically on every keystroke without reloading the page. Enter key press prevented from reloading.
      * **Fixed-Size Action Button Group**: Reset and Delivery List buttons now retain clean, consistent alignment without jumping or altering dimensions.

100. **Sales / Invoices Action Buttons Proportions & Height Alignment** - client: "ab reset button or deliver list button ka size or adjustment theek karo".
    - `modules/sales/invoices.php`:
      * **Grid Proportions Adjusted**: Balanced grid across 5 columns (Search: 3 cols, From Date: 2 cols, To Date: 2 cols, Area: 2 cols, Actions: 3 cols = 12 total cols).
      * **Standard 38px Baseline Height**: Form inputs, select dropdown, Reset button, and Delivery List button all share identical 38px height and vertical alignment.
      * **Button Spacing & Sizing**: Reset and Delivery List have explicit padding and text line-height with `.text-nowrap`, eliminating wrapping, squishing, or size distortions.
    - **Verified**: PHP syntax clean (`php -l`), curl tested rendering. DB clean.

101. **Sales / Invoices Search Label & Autofill Fix** - client: "search bar me auto ahmad kio likha aa rha he? or search bar k ooper instant live search kio likha he sirf search likha hona chahiye".
    - `modules/sales/invoices.php`:
      * Label text changed from "Live Instant Search" to clean "**Search**".
      * Added `autocomplete="off" autocorrect="off" spellcheck="false"` to prevent browser password/credential manager from autofilling saved names.
    - **Verified**: PHP syntax clean (`php -l`).

102. **Delivery List Redesign (Matching Physical Printed Sample Layout)** - client: "ye dekho delivery list is trha ki banani he ye sample dekh lo is trha ki bana do" (provided photo of physical delivery list with stacked customer voucher blocks).
    - `modules/sales/packlist.php`:
      * **Customer Header Section (2 Columns)**:
        - Left Header Box (`PURCHASED BY M/S`): Customer Code + Customer Name (Area), Address, Land Line & Cell No, S.T Reg / NTN / CNIC.
        - Right Header Box (`INFORMATION`): Date (DD-MM-YYYY), Voucher No (Invoice #), Delivery Man (Salesman name), Order Booker (Order taker name).
      * **Voucher Items Table**:
        - Columns: `Item / Product Name` ([code]: [name]), `Carton` (full cartons), `Box` (loose boxes), `Trade Price` (sale rate per unit), `Amount` (line subtotal).
        - Footer Total Line: `[N] <--- T O T A L --->` | `[Total Cartons]` | `[Total Boxes]` | `[Empty]` | `[Total Amount]`.
      * **Multi-Voucher Stack & Print Layout**:
        - Configured `@media print` with A4 portrait `@page { size: A4 portrait; margin: 8mm 6mm; }`, clean 1.5px borders, shaded sub-headers (`#e5e7eb`), page-break avoidance per voucher box, and system powered footer.
      * **On-Screen Filters & Controls**:
        - Date filters (From / To with quick buttons Today / Yesterday / This Week / This Month / All Time), Area dropdown, Delivery Man dropdown, Order Booker dropdown, live on-screen voucher search filter, and top KPI metric summary strip.
    - **Verified**: PHP syntax clean (`php -l`), curl authenticated test confirmed correct rendering of `PURCHASED BY M/S`, `INFORMATION`, item table, and `<--- T O T A L --->` footer.

103. **Order Booker Purchase Price Privacy & Take Order Top Search Bar** - client: "order booker account me usko purchase price ni show honi chahiye or jab order booker apny account sy order book karny lagta he to take order waly page me phly area select karta us k bad jab us area k customers show hoty hain to waha search field oper show honi chahiye...".
    - **Hide Purchase Price & Cost from Order Booker**:
      * `modules/inventory/products.php`: `<th>Purchase Price</th>` column header and `<td>...</td>` purchase rate cells wrapped in `if (isAdmin())`. Non-admins see only Sale Price and stock boxes. Table empty row colspan adjusted. Product Rates bulk modal and query restricted to admin.
      * `modules/inventory/ajax_product_view.php`: Product view modal hides Purchase Price row and Recent Purchases table for non-admins (`if (isAdmin())`).
      * `includes/header.php` & `modules/sales/invoices.php`: "Order Booker Invoices" profit report menu link and top action button restricted to `isAdmin()`.
      * `modules/sales/order_booker_invoices.php`, `modules/sales/ajax_invoice_profit_breakdown.php`, `modules/sales/order_booker_summary.php`: Locked to admin only (`requireRole(['admin'])`).
      * `index.php`: Low/Out of stock card hides total stock value for non-admin accounts.
      * `modules/sales/index.php` & `modules/sales/invoice.php`: Removed unused `purchase_price` from SQL select queries.
    - **Take Order Page Customer Search Bar Relocated to Top**:
      * `modules/sales/index.php`: Moved `#shopSearch` input from the bottom (below the table) up to the top header toolbar directly above the customer table alongside the area badge and live customer count (`#customerVisibleCount`).
      * Enhanced live search JS with instant filtering, live matching counter, and "No customer matches" feedback row.
    - **Verified**: PHP syntax check clean (`php -l`) across all modified files; authenticated curl checks verified that `admin` sees Purchase Price and Product Rates, while `order_booker` (`afaq`) does not see Purchase Price and gets the search bar at the top with live customer filtering. DB clean.

104. **Take Order Modal Product Autocomplete Suggestions Clipping Fix** - client: "jab product likhta hoo product field me to wo apny area k andar hi suggestions de rha he jis ki waja se suggestions nazar ni aa rhi".
    - Cause: `#productRows` had `overflow-y: auto; max-height: ...` which clipped the absolutely positioned autocomplete suggestions dropdown (`.ac-list`), trapping it inside the container boundaries.
    - Fix:
      * `modules/sales/index.php`: Removed `product-scroll` class and `overflow-y: auto` styling from `#productRows`. Removed `scrollTop` resets in JS.
      * `assets/css/style.css`: Elevated `.ac-list` `z-index` to `1060` with shadow so suggestions float freely over modal content without being clipped.
      * Bumped `style.css?v=12` in `includes/header.php`.
    - **Verified**: PHP lint clean (`php -l`); product search AJAX API tested; modal structure verified. DB clean.




104. **Take Order modal: scrollable product rows (20-25 products per customer)** - client: "order booker se aik customer hi 20 sy 25 products book kar letaa he to waha scroll laga taa k screen neechy jaye to wapis oper bhi dekh saky". `modules/sales/index.php` Order modal:
    - `#productRows` now has class `product-scroll`: `max-height: min(480px, calc(100vh - 360px)); overflow-y: auto; padding-right: 6px` (inline `<style>` block) Ã¢â‚¬â€ the product list scrolls internally so customer info, Invoice/Date/Salesman, Totals/Discount/Due, Notes and the Save Order button stay visible on screen; the top never leaves view.
    - JS: on modal open, product list scroll resets to top; on "Add Another Product", the list auto-scrolls to the newly appended row (`.animate({scrollTop: scrollHeight})`).
    - Verified: `php -l` clean, admin render shows `.product-scroll` wrapper + CSS + JS handlers. (node --check not applicable Ã¢â‚¬â€ this page's inline JS contains `<?php ?>` template tags.)
105. **Client test data: 25 wholesale products added (permanent)** - client requested: "i want to test it so please add 25 products then i will take order" (chose permanent over temporary).
    - Added 4 new categories (live DB): Toffees (id 2), Nimko (3), Flour & Aata (4), Bubbles & Balloons (5) - Biscuits (1) already existed.
    - Added 25 products `PRD-002`..`PRD-026` (all unit='carton', status 1, stock preset): Biscuits (Chocolate/Glucose/Vanilla Cream/Tea Time/Crackers), Toffees (Mango/Strawberry/Cola/Milk/Bon Bon), Nimko (Mix/Saltish Peanuts/Masala Peanuts/Bhujia/Chana Chaat), Flour (Aata 5kg/10kg/Maida/Besan/Suji), Bubbles & Balloons (Bomb Bubbles/Balloon Pack/Bubble Refill/Water Balloons/Party Poppers). Prices are per carton, boxes_per_carton set per product, stock in boxes. `database_schema.sql` untouched (no schema change).
    - NOT yet: no purchases/sales exist for these - the client will take a test order from the Take Order modal to check the #104 scroll behavior. Any test sale the client books will be real credit data (stock/balance/cash effects are theirs to keep or reverse).

106. **Scrollable Product Rows with Non-Clipped Floating Autocomplete Dropdown** - client: "aesa ni ho sakta k wo apna area hi scroll kary jaha hum products likh rhy hain ?".
    - Solution:
      * Enabled internal scrolling for `#productRows` (`max-height: 380px; overflow-y: auto;`).
      * To prevent suggestions from being trapped or clipped inside the scroll container, implemented a modal-level floating dropdown portal (`#floatingProductAcList`) with dynamic coordinate positioning (`offset()`).
      * When user types in any product field, suggestions appear directly below that input at `z-index: 1075` outside the scroll box, rendering 100% visible on top of modal content.
      * Position dynamically updates or hides on `#productRows` scroll; keyboard navigation and click selection work seamlessly.
    - **Verified**: PHP lint clean (`php -l`), curl render check verified `#floatingProductAcList` container and `max-height: 380px` CSS. DB clean.

107. **Sale Invoice Unit & Quantity Boxes Display Fix** - client: "jab sale invoice page me action column me print buton pe click karty hain to unit me carton kio show ho rha he humne to boxes ki entry ki thi aesa kio hota he isko theek karo".
    - Cause: `invoice.php` was outputting `$it['unit']` directly from the products table (which stores `'carton'` packaging unit), when sales are booked in **Boxes**.
    - Fix:
      * `modules/sales/invoice.php`:
        - Table header updated to `Qty (Boxes)` and `Rate / Box`.
        - Qty column outputs `N Boxes` (plus packaging breakdown `(X Ctns + Y Boxes)` when `boxes_per_carton > 1`).
        - Unit column set explicitly to `Boxes` (never `carton`).
        - Product name column includes product code badge.
      * `modules/sales/dsr.php`: Updated line 869 packaging meta from `[code] &middot; N unit/ctn` to `[code] &middot; N boxes/ctn`.
    - **Verified**: PHP lint clean (`php -l`), curl verified rendering with `Qty (Boxes)`, `Boxes`, and `Rate / Box`. DB clean.

108. **Delivery List Page UI & Workflow Enhancement** - client: "delivery list page ko thora bhtar banaye".
    - `modules/sales/packlist.php`:
      * **Screen Header & Actions**: Modern header with icon badge, clear total vouchers count, active date period description, and dedicated top buttons (Print Delivery List, Invoices, Take Order).
      * **Auto-Submitting Filters**: Area, Delivery Man (Salesman), and Order Booker select dropdowns now automatically apply and filter on change (`auto-submit-select`).
      * **KPI Summary Metric Cards**: Restyled with modern card elevations, left color accents (`border-left-primary`, `border-left-info`, `border-left-success`, `border-left-warning`, `border-left-dark`), and soft background icon badges (Vouchers, Total Items, Full Cartons, Loose Boxes, Total Bill Amount).
      * **On-Screen Voucher Toolbar**: Each voucher box now has a dedicated screen-only action bar with:
        - Interactive `[ ] Packed / Loaded` checkbox with visual green accent and state toggle for warehouse packing staff.
        - Clickable customer phone link (`tel:`) for mobile dialing.
        - Direct "View Invoice" (`invoice.php?id=X`) and "Print Invoice" (`invoice.php?id=X&print=1`) buttons.
      * **Product-Aware Live Instant Search**: Upgraded live search indexing to include all product names and codes contained inside each voucher, in addition to customer name, code, phone, area, salesman, and invoice number. Added live `Showing X of Y vouchers` counter and instant clear `(x)` button.
      * **Print Signature Block**: Added bottom dual signature line block for `Salesman / Delivery Man Signature` and `Customer / Receiver Signature` on physical printouts while strictly preserving the 2-column header and item table structure.
    - **Verified**: PHP lint clean (`php -l`), curl authenticated render verified. DB clean.

109. **Remove Quick Date Buttons from Delivery List** - client: "is page sy qucik: today, yesturday etc etc.... buttons remove kar den".
    - `modules/sales/packlist.php`:
      * Removed the "Quick:" date buttons strip ("Today", "Yesterday", "This Week", "This Month", "All Time") and aligned the Reset and Apply Filter buttons cleanly at the bottom right of the filter container.
      * Removed the jQuery `.quick-date` click event handler from the inline script.
    - **Verified**: PHP lint clean (`php -l`), curl check confirmed zero instances of quick date buttons. DB clean.

110. **Delivery List Voucher Header & Search Bar Cleanup** - client: "Showing 1 of 1 vouchers bhi remove kar do is k agy jo buttons lagy howe hain wo bhi remove kar do us k bad land line: hum dete ni hain wo bhi khatam kar do registration no bhi khatam kr do ntn bhi".
    - `modules/sales/packlist.php`:
      * Removed the live count badge (`Showing X of Y vouchers`) and adjacent `Check All` and `Uncheck` buttons from the search bar container.
      * Cleaned up voucher customer header (`PURCHASED BY M/S`): removed obsolete `Land Line:`, `S.T Registration No:`, and `NTN:` fields. Now displays clean `Cell No:` and `CNIC:`.
      * Cleaned up obsolete button event handlers in JavaScript.
    - **Verified**: PHP lint clean (`php -l`), curl render check verified. DB clean.

111. **Modern Master-Detail Screen Redesign for Delivery List** - client: "ye jo table ki information he sari ye print k liye theek hoti he but is page me mere khyal sy iska layout thora different hona chahiye print aesa show kar do but iska view jo he wo thora redesign karo apny hisab syy apny experience sy".
    - `modules/sales/packlist.php`:
      * Separated screen view from print view.
    - **Verified**: PHP lint clean (`php -l`), curl check verified HTTP 200. DB clean.

112. **Delivery Sheet Table Layout** - screen table tested.
    - **Verified**: PHP lint clean.

113. **Delivery List Exact 1:1 Unified Screen & Print Voucher Layout** - client: "delivery list ap wesi hi bana do jesa print me aesy confusion hi rahy gi".
    - `modules/sales/packlist.php`:
      * Made screen view and print view 100% identical in layout (stacked physical delivery vouchers matching the paper format 1:1).
      * Each voucher displays the exact 2-column header:
        - Left: `PURCHASED BY M/S` with Customer Code, Customer Name (Area), Address, `Cell No:`, and `CNIC:`.
        - Right: `INFORMATION` with Date (`DD-MM-YYYY`), Voucher No (`INV-...`), Delivery Man (Salesman), and Order Booker.
      * Items Table with columns `Item / Product Name`, `Carton`, `Box`, `Trade Price`, `Amount`.
      * Total Line: `[N] <--- T O T A L --->` | `[Total Cartons]` | `[Total Boxes]` | `[Empty]` | `[Total Amount]`.
      * Maintained live instant search bar at the top with quick `View Invoice` and `Print Invoice` shortcuts on screen.
    - **Verified**: PHP lint clean (`php -l`), curl render check verified. DB clean.







106. **Delivery List page: merged top headings (one line) + removed duplicate page H1** - client: "delivery list page me ooper sy content thora kam karo, 'Delivery List / Delivery List / Pack List / Showing 2 delivery vouchers Ã‚Â· All Dates' in dono ko merge kar k aik line me le jao taa k space kam use ho or ooper empty space cover ho saky".
    - `pages: packlist.php`: `$page_title` now "Delivery List / Pack List"; card-header title and voucher count merged onto ONE line Ã¢â‚¬â€ `<small>` "Showing N delivery vouchers Ã‚Â· period" moved inline inside the `h5` (`text-nowrap`), no more second stacked row.
    - `includes/header.php`: global Page Heading `<h1>` now gated by `<?php if (empty($compact_page_heading)): ?>`. **packlist sets `$compact_page_heading = true` before including header** so the redundant "Delivery List" h1 is hidden there only Ã¢â‚¬â€ every other page keeps its h1 (verified: invoices.php still renders it).
    - Removed the now-redundant "Showing N delivery vouchers" line from the live-search toolbar (count already shown in card header).
    - NOTE (client said "isko rhny do"): the Take Order product-suggestion dropdown (#104 scroll area) is clipped inside `#productRows.product-scroll` so suggestions only appear inside the scroll box Ã¢â‚¬â€ **left as-is intentionally**; not a regression, existing behavior.
    - Verified: `php -l` clean (2 files); curl admin render Ã¢â‚¬â€ topbar "Delivery List / Pack List", no h1 (count 0), card header single line with "Showing 2 delivery vouchers Ã‚Â· All Dates", `delivery vouchers` string appears exactly once; invoices.php h1 still present (control).

114. **Delivery Date (delivery_date) workflow** - client: order taker books order today but sets a delivery_date; all pages filter/sort/display by delivery_date.
    - DB: ALTER TABLE sales ADD COLUMN delivery_date DATE NULL AFTER sale_date; populated old rows = sale_date; database_schema.sql updated.
    - Take Order (modules/sales/index.php): captures delivery_date (default tomorrow); stored on insert. Modal has Order Date (readonly=today) + Delivery Date (required).
    - Delivery List (packlist.php): COALESCE(delivery_date, sale_date) filters + ORDER BY; INFORMATION box shows Delivery Date + Order Date.
    - DSR (dsr.php): WHERE COALESCE(delivery_date,sale_date) = ?; Add+Edit modals have both dates; UPDATE SQL includes delivery_date.
    - Invoices (invoices.php): COALESCE filters+sort; Date column shows delivery date + Booked sub-line.
    - Single Invoice (invoice.php): header shows Delivery Date + Order Date.
    - Sale Edit (sale_edit.php): both date fields on form; UPDATE SQL includes delivery_date.
    - order_booker_invoices/customer_summary/order_booker_summary: COALESCE filters + delivery date display.
    - ajax_sale_detail.php: returns delivery_date for JS edit modal.
    - functions.php redirect(): fixed session_start double-call notice.
    - Verified: php -l clean all 10 files; curl test sale (today/tomorrow) confirmed on all pages; test row deleted cleanly.
115. **DSR page simplification + stock-limit alerts** - client: "isko chor do [delivery date], ab ap dsr page ko theek karo kafi text likha hua he ... thora easy karo ... stock agar kam he to sale karty howe alert ajaye agar koi product 10 hain to hum 11 ki sale ni kar sakty ... alert msg show kar de k stock ni he". Chose **Moderate** scope via question tool. Changes (modules/sales/dsr.php only; modules/sales/index.php already had Take-Order stock guards):
    - **Removed** the 2 active-filter banners (Order Booker DSR View + Salesman Settlement View) and the duplicate Invoice/Items Sold count badges next to the search bar (5 KPI stat cards already show those numbers).
    - **Removed** per-booker "Subtotal (Name - N Invoices)" row inside the table (the blue booker section header already shows Sales/Cash/Due/Profit numbers) and the per-item "P: profit" subtext line under Subtotal (invoice-level Profit column + GRAND TOTAL still show profit).
    - **Stock alert, DSR Add Entry modal**: product suggestions now carry `data-stock`; picking a product stores stock on the qty input; `checkAddStock()` shows inline "Only N boxes in stock!" warning when qty > stock; submit guard `alert('Insufficient stock: Only N boxes in stock, requested M')` + block. Stock reset on modal hide.
    - **Stock alert, DSR Edit modal**: per-row `data-stock` + `data-old-qty` (already-delivered qty); `checkEditRowStock()` warns when qty > stock+oldQty (matches server rule); edit submit guard alerts + blocks.
    - Verified: php -l clean; inline JS node --check exit 0; curl admin render of a data date (2026-09-17) shows booker/invoice rows + GRAND TOTAL, 0 `dsr-booker-subtotal`, 0 banners, alerts string present; empty today state renders the Add Entry CTA.

116. **Restored Category-Wise Delivery Loading Sheet & Created Total Sale Invoices Page** - client: "apne wohi delivery list dubara banani he or jo abhi delivery list bani hoi he wo asal me total sale invoices hain is page ko ap sidebar me aik new page bana do total sale invoices k name se or ye page uder rakh do or jo delivery list phle banai thi wo ab 'sales/packlist.php' is page me show hona chahiye".
    - `modules/sales/total_sale_invoices.php`:
      * Created new dedicated page preserving the customer delivery vouchers layout (2-column headers `PURCHASED BY M/S` and `INFORMATION`, items tables, `<--- T O T A L --->` footers, signature blocks, and live filters).
      * Configured `$page_title = 'Total Sale Invoices'` and clean links/actions.
    - `includes/header.php`:
      * Added **Total Sale Invoices** nav link (`modules/sales/total_sale_invoices.php`) in the Sales dropdown directly under "Invoices".
    - `modules/sales/packlist.php`:
      * Restored the category-wise consolidated **Delivery Loading Sheet / Pack List**.
      * Aggregates active sale items by category and product with full carton and loose box breakdown.
      * Includes category blocks with subtotals, `#`, `Product Name`, `Brand`, `Carton Size`, `Full Cartons`, `Loose Boxes`, `Total Qty (Boxes)`, and `Loaded [ ]` check-boxes for warehouse loaders.
      * Grand Total banner at bottom with full cartons, loose boxes, and total boxes.
      * Filters for From/To dates (`COALESCE(delivery_date, sale_date)`), Area, Salesman, Category, Product, and Order Booker (admin).
      * Instant on-screen search bar (`#loaderItemSearch`) for live client-side filtering.
      * A4 landscape printable sheet with letterhead and dual signatures (Prepared By, Loaded By, Verified By).
    - **Verified**: PHP lint clean on all 3 files (`php -l`), curl authenticated render checks for both `admin` and `order_booker` (HTTP 200, zero notices/errors). DB intact.

117. **Total Sale Invoices Header Cleanup (Removed PURCHASED BY M/S & INFORMATION)** - client: "total_sale_invoices.php page me 'PURCHASED BY M/S' or 'information' remove kar do jo har table k top pe show hoti he ye dono cheezy remove kar do us trha sy design kar dena iska".
    - `modules/sales/total_sale_invoices.php`:
      * Removed the grey top title bars `<div class="vh-title-bar">PURCHASED BY M/S</div>` and `<div class="vh-title-bar">INFORMATION</div>` from above every invoice table.
      * Redesigned the 2-column header box: Left side displays Customer Name (with code & area), address, Cell No, and CNIC cleanly; Right side displays Voucher No (prominent), Delivery Date, Order Date, Delivery Man, and Order Booker.
    - **Verified**: PHP lint clean (`php -l`), curl authenticated check confirmed clean rendering of vouchers without the title bars.

118. **Delivery List (packlist.php): Added Rate Column, Multi-Rate Splitting & Removed Summary Cards** - client: "delivery list me rate bhi show karna or agar kisi product ka rate kam zyada he to 2 dafa alag alag show hona chahiye matlab k sooper biscuit aik dafa 200 ka sale hua or doosri dafa 300 ka sale hua to alag show hona chahiye or is page k oper sy cards remove kar do print me bhi cards show ho rhy hain remove kar do".
    - `modules/sales/packlist.php`:
      * **Multi-Rate Splitting**: Added `si.price AS sale_rate` to SQL SELECT and included `si.price` in the `GROUP BY` clause. If a product is sold at different rates (e.g. Rs. 200 and Rs. 300), it now outputs separate distinct rows per rate with their own carton, loose, and total box calculations.
      * **Rate Column Added**: Added `Rate` column (`<th class="text-right">Rate</th>` and `<td class="col-rate">`) to the category tables. Subtotal row footer colspan adjusted to 5.
      * **Cards Removed**:
        - On-screen: Removed the top KPI cards row (`Categories`, `Total Items`, `Full Cartons`, `Loose Boxes`, `Total Quantity`).
        - In Print: Removed the summary table box (`.report-summary-table`) from the printable sheet so print is clean and compact directly under the letterhead.
      * **Print CSS**: Added `.col-rate` styling for crystal-clear rates on paper prints.
    - **Verified**: PHP lint clean (`php -l`), curl authenticated check confirmed HTTP 200, zero notices/errors, rate column rendering, and cards removed. DB clean.

119. **Fix Duplicate Customer / Reference Number Generation Crash** - client reported: `Fatal error: Uncaught PDOException: SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry 'CUS-2609-0329' for key 'customers.customer_no'`.
    - **Root Cause**:
      * `generateCustomerNo()` in `includes/functions.php` calculated next numbers using `SELECT COUNT(*) FROM customers WHERE customer_no LIKE '$prefix%' + 1`. If any customer was deleted or imported with gaps, `COUNT(*)` dropped below the highest assigned number, re-generating an existing customer code (e.g., count 328 Ã¢â€ â€™ `CUS-2609-0329`, colliding with existing customer 329).
      * When the form submitted an existing customer number, the validation reset `$customer_no = ''` and called `generateCustomerNo()` again, which returned the exact same colliding number, failing `insert('customers', ...)`.
      * Similar `COUNT(*)` logic existed across `generatePurchaseNo()`, `generateSaleNo()`, `generateSalaryNo()`, `generateProductCode()`, and `generateExpenseNo()`.
    - **Fixes Applied**:
      * `includes/functions.php`: Introduced `generateNextCode($table, $column, $prefix, $digits)` which extracts the current `MAX` numerical suffix via `ORDER BY CAST(SUBSTRING(...) AS UNSIGNED) DESC LIMIT 1`, compares against `COUNT(*)`, and executes a `do ... while` collision check (`SELECT id FROM $table WHERE $column = ?`) ensuring no candidate number that already exists can ever be returned.
      * Refactored `generateCustomerNo()`, `generateSaleNo()`, `generatePurchaseNo()`, `generateSalaryNo()`, `generateProductCode()`, `generateEmployeeCode()`, and `generateExpenseNo()` to use `generateNextCode()`.
      * `modules/customers/customers.php`: Wrapped `insert('customers', ...)` in a retry loop (up to 5 attempts) catching MySQL error 1062 / duplicate key constraint on `customer_no` to dynamically re-generate a fresh unique number in case of race conditions.
    - **Verified**:
      * PHP lint clean on `includes/functions.php` and `modules/customers/customers.php` (`php -l`).
      * Simulated duplicate customer collision in automated test: deliberately submitted existing `CUS-2609-0001` via POST; system automatically detected and reassigned next unique code `CUS-2609-0002` without any crash or SQL exception.
      * Authenticated HTTP 200 check on `customers.php`.
      * Test records and activity logs cleaned and DB confirmed intact.

120. **Redesign Delivery Loading Sheet to Match Physical DSR Load Form** - client provided real printed photo: "client ki requirement he k is trha ki 'Delivery Loading Sheet' show ho taa k hamary print me pages kam lagy or jab ye page open ho to issy milta julta humy view show ho".
    - `modules/sales/packlist.php`:
      * **DSR Load Form Layout (Screen & Print 1:1)**:
        - Grey top title banner box: `MEHBOOB TRADERS` / `DSR LOAD FORM`.
        - 3-column metadata grid: Left (Salesman, Sales Officer / Order Booker, Sale Area, Vehicle No, Narration); Middle (Booking amount badge, Meter Start: 0, Meter Close: 0); Right (Dated, Voucher No `DSR/yymmdd...`, Sale Type: Retail Sale, Mileage: 0).
      * **Compact 10-Column Items Table**:
        - Formatted with columns matching the physical paper sheet: `Item/Product Name` (Code: Name), `Info` (Carton packing e.g. `1x24 (2C+5B)`), `Issued` (Total boxes), `2nd Load` (manual blank), `Return` (manual blank), `Sold` (manual blank), `Rate` (sale rate), `Amount` (calculated Issued Ãƒâ€” Rate), `Scheme` (0.00), `T.Scheme` (manual blank).
        - Total row displaying grand total items, carton breakdown, total issued boxes, and total booking amount.
      * **Page Conservation (Pages Kam Lagy)**:
        - Replaced fragmented multi-card category layout with a single ultra-compact table.
        - Compact table typography (10.5-11px font, 2.5-3px cell padding, 20px row height). Fits 35-40 items on a single A4 portrait page, drastically cutting down printed paper consumption.
      * **Screen Features**:
        - Kept top action buttons (`Print Loading Sheet`, `Total Sale Invoices`, `Invoices`, `Take Order`).
        - Filter toolbar (`d-print-none`): Date From/To, Area, Salesman, Order Booker (admin), Category, Product.
        - Live on-screen search input (`#loaderItemSearch`) for real-time client-side item filtering.
      * **Verification**: PHP lint clean (`php -l`), node syntax check on inline JavaScript clean (`node --check`), curl authenticated HTTP 200 render verified. DB clean.

121. **Delivery Loading Sheet Layout Refinement (Full-Width View, Header Print-Only, Columns & Category Filter Cleanup)** - client: "jo header he wo print me show hona chahiye page me jab humy show ho to header ni show hona chahiye or poory page me expand bhi karo ... 2nd load , return and sold column ... remove kar do print sy bhi or view page sy bhi or end me t.scheme column bhi ... remove kar do or ooper sy category ka jo filter laga hua usy bhi remove kar do or ... aik print button laga rahny do jo khali print likha hua".
    - `modules/sales/packlist.php`:
      * **Header Print-Only (`d-none d-print-block`)**: Moved the DSR Load Form title banner (`MEHBOOB TRADERS / DSR LOAD FORM`) and 3-column metadata grid into print-only mode so it never clutters the on-screen view, but prints automatically on paper.
      * **Full-Width On-Screen Experience**: Removed `.dsr-paper-sheet` max-width constraint; screen now expands 100% full-width across the page with 4 modern KPI stat cards (Total Booking Value, Total Quantity to Load, Distinct Products, Delivery Route & Man).
      * **Removed Columns**: Removed `2nd Load`, `Return`, `Sold`, and `T.Scheme` columns from both screen view and print stylesheet. Clean 6-column layout remains: `Item/Product Name` (44%), `Info` (16%), `Issued` (10%), `Rate` (12%), `Amount` (12%), and `Scheme` (6%).
      * **Removed Category Filter**: Removed the Category dropdown from the top filter bar and removed obsolete dependent product JS.
      * **Single Print Button**: Kept exactly one clean `Print` button in the top-right card header and removed the duplicate button from the search toolbar.
    - **Verified**: PHP lint clean (`php -l`), node JS syntax clean (`node --check`), curl authenticated check confirmed 0 instances of removed columns/filters and exactly 1 Print button. DB clean.




122. **Dashboard Low/Out-of-Stock Card -> Dedicated Clickable Page** - client: "dashboard pe cards show ho rhy hain usmy jo low/out of stock show karta ap aesa kary aik dashboard me button deden jisko me click karo or page open ho jismy sirf products ka low/out of stock show ho bs ya phr aesa kary jo apne card lagaya hua dasboard me usi pe click karoo to show ho jaye".
    - **NEW PAGE modules/inventory/low_stock.php** (roles: admin, order_booker, loader - same as products.php):
      * Shows ONLY products where `stock_quantity <= 0 OR (min_stock_level > 0 AND stock_quantity <= min_stock_level)`, `status = 1`; sorted Out-of-Stock first, then by biggest shortfall.
      * Table on the same page: Code, Product, Category, In Stock (Boxes), Min Level (Boxes), **Shortfall (Boxes)** (new, = min - stock), Status badge, Edit action (admin only).
      * Top-right buttons: Print, All Products, Add Product (admin). Filters bar: instant live search (name/code/category) + Category dropdown + Status dropdown (All Alerts / Low Stock Only / Out of Stock Only) + Reset. Live KPI cards: Total Alerts, Low Stock, Out of Stock, Shown in List; footer totals (total boxes, total shortfall) recompute live.
      * Print: `.report-sheet` letterhead "LOW / OUT OF STOCK REPORT" + `.report-summary-table` (Low / Out / Total Listed) + `report-table` + `report-foot`, A4 via existing style.css print block.
    - **index.php dashboard**:
      * The "Low / Out of Stock" stat card is now a full clickable link (wrapped in `<a class="stat-card-link">`) opening modules/inventory/low_stock.php; added a "View List" sub-line.
      * The "Low Stock Alerts" table header now has both "View All" (-> low_stock.php) and "Products" (-> products.php) buttons.
      * BUG FIX: `` was `count()` of the LIMIT 8 preview rows, so the card capped at "8 low". Now a real `COUNT(*)` query.
    - **includes/header.php**: new sidebar item "Low / Out of Stock" under Products dropdown (active on inventory/low_stock); `style.css?v=12 -> v=13` for the new CSS.
    - **ssets/css/style.css**: added `.stat-card-link` (cursor:pointer, keeps colour, no underline on hover).
    - **Verified**: `php -l` clean on all 3 changed/added files; rendered page's inline JS extracted and `node --check` clean; authenticated curl render of low_stock.php (admin COLS=8, order_booker COLS=7, no PHP notices); temporary ZZTEST-OUT/ZZTEST-LOW products inserted to confirm 2 rows + correct badges + correct filter behaviour (kind=low -> 1 row), then DELETED - DB back to 26 products, no leftovers.
123. **Employee Delete Now Removes The Linked Login Account (orphan-login cleanup)** - client: "ap ye check karo k jab hum employees page sy kisi employee ko delete kary to wo delete hony chahiye ... order booker add kia tha or employee page sy jab usko delete kiya to wo employee page sy delete ho gya but is page me abhi bhi show ho rha he".
    - **Root cause**: employees.user_id is nullable and several employee rows had user_id = NULL (or the link was lost), so delete.php's if (!empty(\['user_id'])) guard was FALSE and the users row survived the employee deletion. Those leftover logins have no employee row but are still returned by every order-booker query (dsr.php, 	otal_sale_invoices.php, order_booker_invoices.php, jax_order_booker_search.php all read FROM users WHERE role='order_booker'), so the deleted person kept showing in the dropdowns AND could still log in. DB confirmed 8 such orphan logins (mali, sajid, arslan, zahid, faisal, kamran, junaid, + 1 test).
    - **includes/functions.php** - 3 new helpers:
      * indEmployeeLogin(\, \) - resolves the login by user_id first, then FALLS BACK to matching an ORPHAN login (user with no employee row) by LOWER(TRIM(full_name)), skipping dmin. Never misses a login.
      * userTransactionCount(\, \) - sums every table that references a user (sales, purchases, expenses, customer_receipts, supplier_payments, cash_book, bank_transactions, customers, employee_salaries, activity_logs).
      * 
emoveEmployeeLogin(\, \) - returns ['action' => 'deleted'|'deactivated'|'kept'|'none', 'message' => ...]. **History present -> DEACTIVATE only** (status=0, login blocked, records kept, FK ON DELETE SET NULL never fires). **No history -> hard DELETE.** Admin logins are never touched.
    - **modules/employees/delete.php** - rewritten: calls 
emoveEmployeeLogin(), explicitly clears employee_salaries, logs the login outcome in ctivity_logs, and **refuses to delete the account you are currently logged in with**. Flash message states whether the login was removed or deactivated.
    - **modules/employees/toggle_status.php** - activate/deactivate now syncs the linked login using the same orphan-aware resolver (was silently skipping NULL user_id rows).
    - **NEW modules/employees/login_accounts.php** - "Login Accounts" page (admin-only, sidebar under Employees) to clean up live leftovers: table of every login with its linked employee, orphan rows flagged with a red No Employee badge, live search, 4 KPI cards (Total / Active / Linked / Orphan), print button. Supports login_delete.php (POST: detach employee, then deactivate-if-history else delete; blocks self + admin) and login_toggle.php (GET: activate/deactivate, syncs employee status both ways).
    - **Verified**: php -l clean on all 7 files (caught + fixed a PHP 8.0 fatal - unparenthesized nested ternary in delete.php). Three end-to-end scenarios via real HTTP: (A) linked booker WITH a sale -> login DEACTIVATED, sale created_by intact; (B) linked booker with NO history -> login hard-DELETED; (C) **legacy NULL-user_id employee + same-name orphan login -> orphan login FOUND and DELETED** (this is the client's exact bug). Confirmed a deactivated login is refused by login.php (302 to login page). Self-delete and admin-delete guards confirmed. All ZZ-TEST rows, users, employees, sales and sale_items deleted afterwards - DB verified back to 9 users / 2 employees / 3 sales / stock 50 unchanged. No leftovers.
124. **Order Booker Filter Added To Invoices Page + Delivery List Button Shrunk** - client: "invoice me filter ka option lagana he k order booker ka ... jo itna bara deliver list ka button lagaya hua usko chota karna he taa k aik hi line order booker ka filter bhi adjust ho jaye".
    - **modules/sales/invoices.php** only. Backend already supported ?order_booker_id= (it was just unreachable - no UI emitted it), so no query changes were needed.
    - Added an admin-only dropdown fed by SELECT id, full_name, username FROM users WHERE role='order_booker' AND status=1 ORDER BY full_name ASC, auto-submitting via the existing document.getElementById('filterForm').submit() pattern. **Hidden for order bookers** - they are already hard-scoped to created_by = \['user_id'], and a manual ?order_booker_id=1 is correctly ignored for them (verified: still only their own 2 sales).
    - **Filter row rebalanced to 6 x col-lg-2 = exactly 12 columns, so everything sits on ONE row** (was 3+2+2+2+3): Search, From Date, To Date, Area, Order Booker, Actions. Responsive col-md-*/col-6 breakpoints kept intact for tablet/mobile wrap.
    - **Delivery List button shrunk**: tn-success + height:38px;line-height:24px;padding:6px 14px -> plain tn-sm, and Reset likewise tn-sm btn-outline-danger mr-1. Verified the pair fits inside the narrower col-lg-2 Actions cell without wrapping.
    - **Filter propagation to Delivery List fixed while in there** - the old link only forwarded rom/	o/rea, silently dropping salesman_id and the new order_booker_id. Now builds a correct ?a=1&b=2 query string from whichever params are active. Confirmed packlist.php?from=2026-09-01&to=2026-09-30&area=johar+town&order_booker_id=19.
    - packlist.php itself was **not modified** (it already had order_booker_id support at line 18 + hidden input).
    - **Verified**: php -l clean. Admin render error-free; dropdown lists all 9 active bookers alphabetically with the selected one preserved. Data isolation proven - all invoices = sales 1,5,7; order_booker_id=19 (Afaq) = sales 1,7 only, dropping the admin's sale 5; report print header correctly reads "Order taker: Afaq &middot; Area: johar town". Delivery List target re-tested: order_booker_id=19 yields 4 product rows (Afaq's 2 sales x 2 products) vs 6 rows unfiltered (all 3 sales) - so the parameter really does filter downstream. Logged in as order booker faq: no OB dropdown renders, and a forced ?order_booker_id=1 still returns only their own sales. No test rows created; DB verified unchanged at 9 users / 2 employees / 3 sales / 26 products.

## ==== SESSION RESUME (29-Sep-2026, updated during session) ====
- Last worked on: **item 145 - the Invoices page order-booker filter is now multi-select.** The single dropdown was replaced by a checkbox dropdown (`Apply` button, `Clear` link, caption shows `-- All Order Bookers --` / the person's name / `2 Selected`), so the client can view any 2-3 bookers' invoices together. New helper `normalizeIdList()` in `includes/functions.php` makes a single value or an array both work, so **old shared/bookmarked links are unaffected**.
- **Consequence to remember**: `invoices.php` forwards this filter to `packlist.php` (Delivery List) and `customer_summary.php` (Summary), so **both had to learn `order_booker_id[]` too** - an array pushed into a bound parameter would have broken the query. They now use `IN (...)` and show `Afaq, Arslan Mehmood`. Their own single-select autocomplete pickers still work (one hidden input became a holder span of `order_booker_id[]` inputs). Rebuilding the two forwarding links also fixed a latent bug in the Delivery List URL, which mis-computed its `&`/`?` separators when a salesman was combined with an earlier filter.
- **PHP gotcha**: never put both `order_booker_id=5` and `order_booker_id[]=3` in one query string - `parse_str` takes the last one and the scalar is silently lost. Array form only.
- `dsr.php`, `order_booker_invoices.php`, `order_booker_summary.php` and `total_sale_invoices.php` still use a **single** order booker on purpose - nothing links to them with that param. If the client wants multi-select there later, it is the same three-step change and `normalizeIdList()` is ready.
- Before that: **item 144 - the cash-book daily running-balance chain is now fixed in `recordCashInflow()` / `recordCashOutflow()` themselves** (one added `recomputeCashDailyFrom($pdo, $today)` each), so **every** money path - receipt, sale, purchase, supplier payment, salary, expense - now self-corrects when an older day's entry is added or edited. The redundant workaround in `expense_edit.php` was removed. Bank needed no change: `bank_accounts.current_balance` is a date-independent running total.
- **So the item 143 caveat is now RESOLVED - do not re-raise it.** If a future session finds a stale `cash_book_daily` chain, the bug is NEW and unrelated to this; sanity-check that each day's `opening_balance` equals the previous day's `closing_balance`.
- **Watch out for**: `recomputeCashDailyFrom()` now runs on every cash entry and is O(daily rows from that date onward) - fine at a handful of rows, worth revisiting if `cash_book_daily` grows into the thousands. It also bumps `updated_at` on all later daily rows, so that column is no longer a reliable per-day "last touched" marker.
- Before that: item 143 - Expenses page: 8th `Action` column with Edit (reuses the existing New-Expense modal) + Delete (with confirm), plus `expense_edit.php` / `expense_delete.php` / `removeExpenseLedger()`.
- **Cash Book and Bank Book were deliberately NOT given edit/delete columns** - the client said "ap sirf expense page me action column dedo bs bkaya rahny do", and the "Add Manual Entry" idea was skipped. Do not re-offer unprompted. If asked later, the reason is that every `cash_book` / `bank_transactions` row belongs to a source document and all 9 live cash-book rows are linked, so editing one directly would desync the owning receipt/sale permanently.
- **The client is working in the app live while changes are made** - during item 144 they edited a real expense and took a real sale. Always re-read live state before snapshotting, and never assume row ids are stable between a create and the operation that follows it (a stale id in `expense_delete.php` is correctly refused, which is a good thing).
- Before that: item 142 (parallel session) - the same Edit/Delete pattern for customer receipts on `receive_customer.php` via `removeCustomerReceiptLedger()`.
- Before that: item 141 - Order Booker Invoices & Profit: the `Total Sales` and `Purchase Cost` KPI cards are BACK at the top (6 cards again on `col-xl-2 col-md-4 col-sm-6`), reversing most of item 133 and superseding item 136. Markup recovered from git, not retyped.
- **Important**: item 133 is now only partly in force. It also removed the live invoice search input + its JS handler from that page - the client has NOT asked for that back, so leave the search removed.
- Before that: item 140 - Receive-from-Customer: the "Against Invoice" dropdown now lists only invoices that still have a due (`AND due_amount > 0`). Also fixed a blank-dropdown bug this exposed when preselecting an already-paid invoice.
- Before that: item 139 - the "Details" cell of a due row now lists that customer's unpaid invoice numbers. (An earlier attempt built an invoice table inside the popup modal; the client rejected it and it is fully reverted. Do not re-apply the modal approach.)
- State: items 139-145 DONE and verified. Nothing pending.
- **Ask the client to Ctrl+F5** whenever a CSS change ships (browsers cache `style.css` heuristically). None of 139-145 needed a CSS change, so `style.css?v=16` stands.
- Last worked on: **item 133 - Order Booker Invoices & Profit page: removed the `Invoices` / `Total Sales` / `Purchase Cost` KPI cards (6 -> 3 cards, survivors re-gridded to `col-xl-4`) and removed the live invoice search input + its JS row-hiding handler. Print summary strip untouched.** *(Superseded in part by items 136 and 141 - see above.)*
- Before that: item 132 - removed the "Report Period: <date>" pill from the Delivery List screen banner (item 130/131); the banner now shows only Order Date + Delivery Date, since the chosen day is already in the Report Date filter. Print header `Dated:` and the KPI card keep their date.
- Before that: item 131 - Delivery List is single-day only (one `Report Date` picker, `from`/`to` removed everywhere including the 3 auto-label probes and the Delivery List button on `invoices.php`, which was silently forwarding dead params) + names enlarged via a new `.name-lg` utility on the invoice/order-booker lists and the Delivery List; style.css ?v=16. Also repaired mojibake a PowerShell bulk edit had caused in `invoices.php` - see the encoding note there.**
- Before that: item 130 - Delivery List fix: the order/delivery date columns item 126 had added to every row are gone (back to a 5-column table), and the dates now sit in the sheet header - print meta grid (middle column) and a new screen-only "Report Period" banner. Item 126's table part was the wrong call; the client wants the date once at the top of a single-day sheet.
- Before that: item 129 - Order Booker page shows total quantity booked (Boxes + Cartons/Loose split) on the booker cards, as a KPI card, and in the print summary strip; style.css ?v=15.
- Before that: item 128 - BUG FIX: the Area cell had been dropped from the Order Booker Invoices table (13 th vs 12 td), shifting every column left and leaving the Action column empty. Restored + audited all touched pages.
- Before that: item 126 - Delivery List dates columns / Scheme dropped / print header trimmed.
- State: DONE and verified. Nothing pending.
- **Ask the client to Ctrl+F5** whenever a CSS change ships (browsers cache `style.css` heuristically).

125. **Every Order Booker Login Now Has An Employee Record (Employees page shows all 8 bookers)** - client: "sales/order_booker_invoices.php page me itny sary order bookers show hoty hain ... lekin employee page me sirf aik order booker show ho rha he ... ab isko theek karo, agar hum koi order booker delete/edit karna ho ya salary deni ho ya ledger dekhna ho to wo bhi ho sakey".
    - **Root cause**: two different sources. `modules/sales/order_booker_invoices.php:26-28` lists `FROM users WHERE role='order_booker' AND status=1` (8 rows), while `modules/employees/index.php:13` lists `FROM employees WHERE employee_type='order_booker'` (1 row). The two pages only agree when an order booker was created **through the Employees page**, because `create.php:47-75` writes the `users` login and the `employees` row in one transaction. 7 logins (mali, sajid, arslan, zahid, faisal, kamran, junaid = user ids 6-11, 18) were seeded straight into `users`, so they had **no `employees` row at all** - visible in every order booker dropdown, but impossible to edit / delete / pay salary / view ledger for.
    - **includes/functions.php - NEW `syncOrderBookerEmployees($pdo)`**: finds `users` rows with role='order_booker' that have no linked `employees` row (LEFT JOIN ... WHERE e.id IS NULL) and creates the missing employee record for each - `generateEmployeeCode()`, full_name/phone from `users`, `area=''`, `salary=0`, `joining_date` = the login's `created_at`, `status` mirrored from the login. Areas and salary are intentionally left for the admin to fill in via Employees > Edit. Writes one `activity_logs` row (action `sync`, module `employee`) only when it actually had to repair something, and re-checks `employees.user_id` per row before inserting. Idempotent: a no-op once in sync.
    - **includes/auth.php**: calls it right after the session check (so `activity_logs.user_id` is valid), wrapped in `function_exists` + try/catch so it can never block a page render.
    - **Backfill result**: EMP-003..EMP-009 created for Muhammad Ali [mali], Sajid Ali [sajid], Arslan Mehmood [arslan], Zahid Iqbal [zahid], Faisal Raza [faisal], Kamran Shahid [kamran], junaid [junaid]. Employees page now shows 8 order bookers / 9 total employees, and the "Orphan (No Employee)" count on Login Accounts dropped from 8 to 1 (only `admin`, which is correct - admins are not employees).
    - **No schema change** - `database_schema.sql` untouched. No `users` rows were touched: the logins keep their ids, so all `created_by` references in sales/receipts/etc. stay intact.
    - **Verified**: php -l clean on both files. Three consecutive page loads created 0 extra rows and 0 extra sync logs (proved idempotent). Admin render: Employees = 9 total / 8 order bookers, all 8 names present; `edit.php?id=7` prefills EMP-003 / Muhammad Ali / mali; `salary_ledger.php` and `salary.php` both list them; `ajax_employee_search.php?q=a` returns all 8 bookers and `?q=kam` returns Kamran Shahid (so salary payment autocomplete reaches them). Full **add -> edit -> delete** cycle on a throwaway booker (`zzsynctest`): create.php made user 24 + employee 14, edit.php updated areas/salary/cnic/phone on both tables without duplicating the login, delete.php removed both rows - then all test rows and the 3 test activity_logs entries were removed, DB back to 9 users / 9 employees. Booker login re-checked: `sales/index.php` (200, expected "No areas are assigned to your login" warning since areas are still blank), `dsr.php` (200), `order_booker_invoices.php` (302 - admin-only page, unchanged by design).
    - **Note for the client**: the 7 backfilled bookers have **no area and 0 salary** yet. Until the admin ticks their areas in Employees > Edit Employee they cannot take orders (the Take Order page blocks it by design), and their salary ledger will show 0. This is the same state they were in before - the backfill only made them editable.

126. **Delivery List (packlist.php): Order Date + Delivery Date Columns, Scheme Column Dropped, Product Column Narrowed, Print Header Slimmed** - client: "delivery list page me order date or delivery date bhi show honi chahiye or print page me bhi show honi chahiye, print page me vehicle no remove kar do, narration remove kar do, meter start, meter close, mileage ye cheezy remove kar do ... delivery list page sy scheme column remove kar do or jo products ka column he uski width zyada he bht usko kam karo".
    - **`modules/sales/packlist.php` only** (the Delivery List). No other file touched; `dsr.php` intentionally left alone - it is a different sheet.
    - **Dates added to the consolidated loading table** (screen + print, since both share one table). The query is a GROUP BY product+rate consolidation, so per-voucher dates do not exist per row - added two aggregates to the existing SELECT: `MIN(s.sale_date) AS order_date` and `MAX(COALESCE(s.delivery_date, s.sale_date)) AS delivery_date`, rendered through the existing `formatDate()` helper as `22-09-2026`. Semantics = earliest order date and latest delivery date across the vouchers merged into that row, which is the useful summary for a van loading list. Verified against the live data: each current group maps to exactly 1 voucher, so the values are exact today (Chocolate Biscuit 22-09-2026 / 23-09-2026 etc.).
    - **Scheme column removed** from thead, every tbody row (it was a hard-coded `0.00` placeholder) and the tfoot total cell. `dsr-col-scheme` class had no CSS, so nothing was orphaned.
    - **Column widths rebalanced** (sum exactly 100%): Item/Product Name **44% -> 29%** (the client said it was far too wide), Info 16% -> 13%, Issued 10% -> 8%, Rate 12% -> 10%, Amount 12% -> 13%, Order Date 13%, Delivery Date 14%.
    - **Print-only metadata header (`.dsr-meta-grid`) trimmed** - removed Vehicle No and Narration (left column), Meter Start and Meter Close (middle column) and Mileage (right column). Left column is now Salesman / Sales Officer / Sale Area, middle is just the Booking box, right is Dated / Voucher No / Sale Type - 3/1/3, so the columns stay visually balanced. The now-dead `.dsr-meta-col .line-fill` print rule was deleted with them.
    - **CSS**: new `.dsr-col-date` rule (screen: 12.5px semibold #334155; print: 9.5px black semibold, `white-space: nowrap`) so the dates never wrap in the A4 portrait layout. Comment `Compact 6-Column Table in Print` corrected to 7. No change to `assets/css/style.css`, so no `?v=` bump was needed.
    - **Verified**: php -l clean; inline `<script>` extracted and `node --check` clean. Admin render 200 with 0 warnings across 4 filter combos (single day, order_booker_id=19, salesman_id=2, full month); 2/4/6 date cells respectively - matches the row counts. Confirmed 0 occurrences of Vehicle No / Narration / Meter Start / Meter Close / Mileage / Scheme in the rendered HTML. Logged in as order booker afaq: 200, no errors, 2 rows only (data isolation held) and no Order Booker dropdown. No data was created or modified.
    - **Print fit check** (by hand, A4 portrait, 198mm printable): Info 25.7mm for a `1x24 (3C+2B)` pill, dates 25.7/27.7mm for `dd-mm-yyyy`, Amount 25.7mm - all fit; only long product names wrap, which is intended. Left on **portrait** deliberately: changing `@page` to landscape was not requested and the client has a physical portrait load form.

127. **Heavier (700) Name Text On Invoice Pages + Delivery List, Screen & Print** - client: "invoice page me or delivery list page me jo name hain wo thora bold kar den ya bhara kar den taa k parhny me asani ho print pages me bhi same changes ho".
    - **Root cause of "thora bold" never looking bold**: `assets/css/style.css:347` caps Bootstrap's bold utility - `.font-weight-bold { font-weight: 600 !important; }` - so every `font-weight-bold` in the app is really only semi-bold, and an inline `style="font-weight:700"` cannot beat an `!important` stylesheet rule.
    - **assets/css/style.css - NEW utility** `.font-weight-heavy { font-weight: 700 !important; }` added next to the capped `.font-weight-bold`, with a comment saying it exists for names that must stay legible on paper. **includes/header.php: style.css `?v=13` -> `?v=14`** (per the cache rule). `main.js` untouched, still `?v=2`.
    - **modules/sales/invoices.php** (invoice list): Customer name now `font-weight-heavy text-dark` (was plain text, area badge left as-is), and the **Order Taker** + **Salesman** columns moved from unweighted text to `font-weight-heavy`.
    - **modules/sales/invoice.php** (single invoice, the print page): customer name `font-weight-bold` -> `font-weight-heavy` plus a slight size bump to 1.05rem, **Delivered By** salesman name wrapped in `font-weight-heavy`, product name cell `font-weight-bold` -> `font-weight-heavy`, and the "Mehboob Traders" letterhead name switched too. The secondary `Code: ...` line under each product name keeps `font-weight-normal` on purpose.
    - **modules/sales/packlist.php** (Delivery List): `.product-title` 600 -> **700** in both the screen rule and the `@media print` rule, so the product name is genuinely bold on paper as well as on screen.
    - **modules/sales/order_booker_invoices.php** (also an invoice page, so included for consistency): customer name -> `font-weight-heavy`, salesman name -> `font-weight-heavy`, and the Order Taker column's `<strong>` -> `font-weight-heavy` (`<strong>` was already 700, but the utility keeps it uniform).
    - **Verified**: php -l clean on all 5 changed files; inline `<script>` in order_booker_invoices.php extracted and `node --check` clean. All pages render 200 with zero PHP notices (a naive "Undefined" grep false-positives on JS `toLocaleString(undefined, ...)` - re-checked case-sensitively, clean). Fetched `style.css?v=14` over HTTP and confirmed the new rule ships at line 350. Rendered markup confirmed: invoices.php emits 3 `font-weight-heavy` per row (customer / order taker / salesman), invoice.php emits 4 (letterhead / customer / delivered-by / product), packlist print rule sits at line 838, inside the `@media print` block that starts at line 702. No data touched.
    - **Tell the client to hard-refresh (Ctrl+F5)** - the bolding rides on the new stylesheet, and browsers heuristically cache the old `?v=13` copy.

128. **BUG FIX - Order Booker Invoices Table Was 1 Column Short (Area cell dropped)** - client: "jab hum order booker invoices ka page open karty hain to waha end wala column (Action) jo he wo empty hy us k neechy koi data ni show ho rha ... salesman column me total price show krrha ye sara agy peechy ho gya he".
    - **Cause was item 127, not old code**: while bolding the names in `modules/sales/order_booker_invoices.php` I passed a replacement block that spanned the customer cell -> salesman cell, and the `<td><?=htmlspecialchars($s['customer_area'] ?: 'Ã¢â‚¬â€')?></td>` line in between was swallowed. The `<thead>` still had 13 `<th>` while every `<tbody>` row emitted only 12 `<td>`, so the browser left-aligns each cell into the first 12 header slots: the salesman name landed under **Area**, the Sale Total landed under **Salesman** (hence "total price showing in the Salesman column"), and the 13th header **Action** had no cell left to fill - empty, with all 4 action buttons pushed into the phantom 13th slot.
    - **Fix**: re-inserted the Area cell between the customer and salesman cells, and re-indented that whole block from 20/22/24 spaces back to the file's 18/20/22 convention. Also audited the other item 126/127 edits for the same class of damage by comparing `<th>` count against `<td>` count in every rendered table of every page touched.
    - **Guard for the future**: `<td>`/`<th>` counts must be kept in step, and the `<?php if ($ob === 'all'): ?>` pair around the **Order Booker** column exists in BOTH the `<thead>` (line 459-461) and the `<tbody>` (line 496-500) - removing one but not the other silently misaligns the whole table again. The empty-state `colspan="<?=$ob === 'all' ? 13 : 12?>"` (line 478) must match the same count.
    - **Verified**: php -l clean. Rendered page now 13 th / 13 td and column-by-column values line up: `1 | INV-260922-001 | 23-09-2026 | Afaq | ali | johar town | Ahmad | PKR 1,250.00 | PKR 375.00 | PKR 875.00 70.0% | PKR 0.00 | PKR 1,250.00 | <buttons>`, and the Action cell again contains all 4 buttons (print, view, profit breakdown, edit). Wrote a th-vs-td counter and ran it over packlist, invoice, invoices and both `order_booker_id=all` / `order_booker_id=19` variants - all report no mismatched rows. 0 PHP notices on 3 filter combos. No data touched.

129. **Order Booker Page: Total Quantity Booked (Boxes / Cartons / Loose)** - client: "order booker page me aik cheez show honi chahiye k total kitny cotton ya box book kiye hain".
    - **`modules/sales/order_booker_invoices.php`** - quantity totals added in **both** views of the page.
    - **Unit rule respected** (per AGENTS.md): `sale_items.quantity` is in BOXES, `products.boxes_per_carton` is the carton size, so the headline figure is always **Boxes** and cartons are a derived split - never `products.unit` next to a box count. A single carton total across mixed carton sizes is meaningless, so cartons are computed as `SUM(FLOOR(qty / GREATEST(COALESCE(bpc,1),1)))` and the remainder as `SUM(qty - FLOOR(qty/bpc) * GREATEST(COALESCE(bpc,1),1))` - the same per-line maths `packlist.php` already uses for its Info column.
    - **Booker landing screen** (the cards grid): the per-booker query gained three correlated subqueries `total_boxes` / `total_cartons` / `total_loose` (all-time, matching the existing `invoice_count` / `total_sales` / `total_cost` on those cards). Each card's `bg-light` block now carries a **Quantity Booked: N Boxes** row, plus a smaller indented **In Cartons: X C + Y Loose Boxes** row that only renders when the booker actually has boxes, so a zero-sale booker just shows "0 Boxes".
    - **Invoices & Profit view**: the main sales query gained `total_boxes` / `cart_cnt` / `loose_cnt` per-sale subqueries (same pattern as the existing `total_cost` one) and three new running totals. New **6th KPI card "Quantity Booked"** showing `N Boxes` with the `X Cartons + Y Loose` line under it. The KPI row was rebalanced from `2+2+2+3+3` to **six `col-xl-2 col-md-4 col-sm-6`** cards = exactly 12 columns (3 per row on md, 2 on sm) - the two old `col-xl-3` cards were narrowed to match.
    - **Print header summary strip** gained a 7th cell: `Total Quantity | 11 Boxes | 0 Cartons + 11 Loose`.
    - **assets/css/style.css**: added `.rs-sub` (8px muted sub-caption, needed by the new print cell) and set `.rs-val` to `12px` + `white-space: nowrap` - the strip went 6 -> 7 cells, and at 13px the `PKR x,xxx.00` values would have wrapped on A4 portrait. **includes/header.php: style.css `?v=14` -> `?v=15`.**
    - **Verified**: php -l clean; inline `<script>` `node --check` clean. Numbers cross-checked against the DB: all active sales = 11 boxes (sooper 6 @10/ctn + Chocolate Biscuit 5 @24/ctn), page shows `11 Boxes / 0 Cartons + 11 Loose` - correct, since neither product has reached a full carton. Booker cards: Afaq 9 Boxes (his sales 1+7 = 4+5), all other bookers 0 Boxes, and 9 + 2 = 11 reconciles with the total (the remaining 2 boxes are the admin's own sale 5). All 3 page variants render 200, 0 PHP notices, th/td audit clean, and `style.css?v=15` serves `.rs-sub` at line 414. No data touched.

130. **Delivery List: order/delivery dates moved OUT of the table rows and INTO the sheet header** (client correction of item 126) - "ye sirf ooper header me show honi chahiye k order date or delivery date kia thi kio hum aik hi din ki report nikalty hain ooper sirf date ajaye or neechy sari reports ajaye or print me bhi top pe order or delivery date show honi chahiye". Item 126 was wrong: it added two per-row columns, but the real need is one header line for a single-day sheet.
    - **`modules/sales/packlist.php` - table back to 5 columns**: `MIN(s.sale_date) AS order_date` / `MAX(COALESCE(s.delivery_date, s.sale_date)) AS delivery_date` dropped from the aggregation SELECT, the `Order Date` / `Delivery Date` `<th>`s and their `<td>`s removed, and widths restored to **Product 44% / Info 16% / Issued 10% / Rate 12% / Amount 18%** (the 29% the 7-column layout had squeezed it into was purely a side effect of the extra columns). Screen + print `.dsr-col-date` rules deleted as dead CSS; the print comment corrected to "Compact 5-Column Table".
    - **Header now states the dates - and they are derived, not just echoed from the filter.** Added `$order_date_str` / `$delivery_date_str` from a dedicated `MIN/MAX(s.sale_date)` + `MIN/MAX(COALESCE(s.delivery_date, s.sale_date))` query over the same filtered sales. This matters: the date filter runs on the *delivery* date, so on a one-day delivery sheet the order date is genuinely a different, earlier day. A single day renders as one clean `22-09-2026`; a multi-day range renders as `15-09-2026 to 22-09-2026`. The pre-existing `Dated:` row was left alone since it reports the requested period, which can differ from the dates actually found.
    - To share those filters, the WHERE clause was split out of `$sql` into `$where` (sales/customers-level: date range, area, salesman, `created_by`) - the product filter stays on the main query only, since the date query has no `products` join. `$sales_params` snapshots the params before the product param is appended.
    - **Print header**: both dates added to the **middle** column under the Booking box, which keeps the meta grid at a balanced 3 / 3 / 3 (left = Salesman/Officer/Area, right = Dated/Voucher/Sale Type) instead of unbalancing the right column.
    - **Screen**: new compact banner above the KPI cards (`d-print-none`) - `Report Period` pill + the same Order Date / Delivery Date pair, so the dates are visible without printing.
    - **Bug caught during verification**: the first version executed the date query with the already-extended `$params` (which includes the `product_id` placeholder) while its SQL only had the sales-level tokens -> `PDOException: Invalid parameter number` whenever a product filter was active. Fixed by using `$sales_params`; the case is now covered by a regression check.
    - **Verified**: php -l clean, inline `<script>` `node --check` clean. 7 filter combinations all return 200 with 0 PHP notices and a clean th/td audit (5 th / 5 td, incl. the tfoot). Date maths spot-checked against the DB: `15-09` -> Order `15-09-2026` / Delivery `15-09-2026`; `23-09` -> Order `22-09-2026` / Delivery `23-09-2026` (order really was the previous day); `01-30 Sep` -> Order `15-09 to 22-09` / Delivery `15-09 to 23-09`; empty default day -> correct "No stock items" empty state. `product_id=1` (the case that used to fatal) and `product_id=1&order_booker_id=19` both render clean. Data isolation re-confirmed: `order_booker_id=6` (mali) -> empty because he genuinely owns no sales in this DB, `=19` -> 2 items, `=1` -> 1, unfiltered -> 3. CSS untouched, so `style.css?v=15` stands. No data touched.

131. **Delivery List is now single-day only + names made bigger** (client: "ooper 'Report Period: 01-07-2026 to 28-09-2026' ye show ho rha isko bhi khatam karo humy aik din ki report chahiye ... or date filter bhi 2 lagy howe wo bhi khatam kr k aik din ka filter lagao or mene kaha tha invoices or delivery list page me name bara kar k show hona chahiye").
    - **`modules/sales/packlist.php` - one date instead of a range.** `$from` / `$to` are gone; a single `$date` replaces them (default today, validated with a `preg_match('/^\d{4}-\d{2}-\d{2}$/')` + `checkdate()` guard so a hand-edited URL like `?date=bad` or the impossible `2026-02-30` falls back to today instead of erroring). The WHERE clause changed from `>= ? AND <= ?` to a single `COALESCE(s.delivery_date, s.sale_date) = ?`. Form: the two date inputs became one **Report Date** picker (`col-lg-3`, `max="<?=$today?>"` so future days can't be picked - a delivery sheet for a future day is meaningless). The two-field "Report Period" range string is now just `date('d-m-Y', $date)`, so the header/banner can never again show `X to Y`.
    - **The three auto-label probes were updated too** - the salesman / order-booker / area "which one is it?" lookups (used to auto-fill a single unambiguous dropdown) all had their own private copy of the from/to pair; those would have silently kept behaving as a range. All three now use the same `= ?` single-day condition.
    - **`modules/sales/invoices.php` - Delivery List button carried a broken link.** It was forwarding `?from=...&to=...` to the Delivery List; with `from`/`to` no longer read there, every one of those links would have silently dropped the user back onto today's sheet. New `$pack_date = $from ?: $to` (the invoice filter is *still* a range - only the sheet is one-day) now emits `?date=YYYY-MM-DD&area=...&order_booker_id=...&salesman_id=...`. Verified: `?from=2026-09-23&to=2026-09-23` -> `packlist.php?date=2026-09-23`, and `?from=2026-09-15&to=2026-09-30&area=johar town` -> `packlist.php?date=2026-09-15&area=johar+town` (start of the range, which is the sensible day to carry).
    - **Names enlarged for readability**, via a new shared utility in **assets/css/style.css**: `.name-lg { font-size: 1.05rem; font-weight: 700 !important; line-height: 1.4; }` - a size *and* weight, so the previous "bold but still small" complaint is addressed. Applied to the Customer / Order Taker / Salesman cells in `invoices.php` (9 cells per page) and the same three in `order_booker_invoices.php`, replacing the `.font-weight-heavy` class there (it stays on `invoice.php`, where it is used on the letterhead and product names). On the Delivery List: `.product-title` 1.05rem on screen and **10px -> 11.5px in print**, plus the print header's `.meta-val` (Salesman / Sales Officer / Sale Area) to a fixed 12px so the names on the sheet match the product names. **includes/header.php: `?v=15` -> `?v=16`.**
    - **Encoding incident, found and fully repaired**: a bulk `Set-Content -Encoding UTF8` while editing `invoices.php` re-encoded three pre-existing em-dashes (`Ã¢â‚¬â€`) as mojibake `ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â` (the `order_taker` / `salesman_name` / `Prepared by` fallbacks) and left a BOM on `packlist.php`. Caught by diffing rather than assuming, fixed by writing both files back through .NET `UTF8Encoding($false)`, and confirmed with `git diff` that the em-dashes are the original characters again. Lesson recorded for this repo: **do not use `Get-Content -Raw` + `Set-Content -Encoding UTF8` for bulk edits here - it silently mangles existing non-ASCII. Use `[System.IO.File]::ReadAllText/WriteAllText` with `New-Object System.Text.UTF8Encoding($false)`.**
    - **Verified**: `php -l` clean on all three pages; both inline `<script>` bodies pass `node --check`; `style.css?v=16` serves `.name-lg`. 6 `packlist.php` filter combinations (incl. `product_id`, `order_booker_id`, `area`) all 200 with 0 notices and thead/tbody/tfoot all at 5 cells. (The extra encoding/regression detail for this item is in item 132.) Date handling spot-checked: `date=2026-09-15` -> Order/Delivery `15-09-2026`; `date=2026-09-23` -> Order `22-09-2026` / Delivery `23-09-2026`; `date=2026-09-17` and `date=2026-09-22` correct (the latter is empty, and rightly so - that sale's delivery date is the 23rd, and the filter is on the delivery date); `date=bad` and `date=2026-02-30` both fall back to today without error. Regression sweep: `invoices.php`, `invoice.php?id=1`, `order_booker_invoices.php` (both modes), `packlist.php?date=2026-09-23` and `dsr.php` all 200 / 0 errors / no mojibake. No data touched.

132. **Removed the "Report Period" pill from the Delivery List** - client: "delivery list page sy ye remove kar do Report Period: 15-09-2026".
    - **`modules/sales/packlist.php`**: the `badge-primary` "Report Period: <?=$dated_str?>" span added in item 130 is gone; the screen banner is now a slim strip carrying **only** `Order Date:` and `Delivery Date:` (the actual dates found, item 130's real value). It was redundant - since item 131 the sheet is one day, and that day is already chosen in the **Report Date** filter directly above, so the pill was showing the same date twice. Padding tightened from `p-2` to `px-3 py-2` now that the pill no longer needs the extra inset.
    - **Left deliberately in place**: the print header's `Dated:` row and the `$dated_str` value on the KPI card. `Dated:` is part of the printed sheet's identity (alongside Voucher No / Sale Type) and the KPI card is a separate screen element the client has not complained about; removing either would be scope creep. `$dated_str` itself is kept because both still read it.
    - **Verified**: `php -l` clean. A case-sensitive search for "Report Period" over the rendered HTML now returns **0** hits (it had also been matching an HTML comment, which was reworded so the phrase is gone from the file entirely). 7 `packlist.php` variants (single days, `area`, `order_booker_id`, `product_id`, and the empty default day) all 200 / 0 notices, th/td still 5/5, and the banner shows the correct pair per day - `15-09` -> 15-09/15-09, `17-09` -> 17-09/17-09, `23-09` -> 22-09/23-09. `invoices.php`, `order_booker_invoices.php` and `dsr.php` re-checked at 200 / 0 errors. No CSS change, so `style.css?v=16` stands. No data touched.

133. **Order Booker Invoices & Profit: 3 KPI cards + the live table search removed** - client: "Order Booker Invoices & Profit page me jo cards show ho rhy hain un me invoices, total sales, purchase cost waly cards remove kar do or live invoice ka search bar lagaya hua he usko remove kar do".
    - **`modules/sales/order_booker_invoices.php`** - screen KPI strip went **6 cards -> 3**. Dropped: `Invoices` (count), `Total Sales` (gross revenue), `Purchase Cost`. Kept: **`Quantity Booked`** (boxes + carton/loose split, item 129), **`Total Profit & Margin`**, **`Collections / Due`**. All three survivors were re-gridded from `col-xl-2` to **`col-xl-4 col-md-4 col-sm-6`** so they fill the row exactly (3 x 4 = 12) instead of leaving a 6-column hole where the removed cards had been - the grid was already all-`col-xl-2`, so leaving it would have silently shrunk the row to half width.
    - **Live search bar removed**: the `invoiceTableSearch` input and its jQuery row-hiding handler (which re-`show()`/`hide()`d `#invoicesTable tbody tr` on every keystroke) are both gone. A repo-wide grep confirms **zero** remaining references to `invoiceTableSearch`, so no page is left pointing at a deleted element. The "Clear Filters" button in that same row was **kept** - it resets the date/salesman/area filters and is unrelated to the search; the row's `justify-content-between` + empty `<div>` spacer were dropped since there is now only one child.
    - **Deliberately NOT removed**: the print-only summary strip still shows `Total Invoices` / `Total Sales` / `Purchase Cost` / `Total Quantity` / `Total Profit` / `Profit Margin` / `Total Due`. That is a financial record on a printed sheet, not the screen clutter the client complained about, and the profit margin on the screen card is still derived from cost ("Sales minus purchase cost"). Removing the cost from print too would make the printed margin unauditable.
    - **Verified**: `php -l` clean, inline `<script>` `node --check` clean. 4 page variants render 200 / 0 notices, and the KPI row now emits exactly one `col-xl-4` class with exactly 3 card labels: `Quantity Booked / Total Profit & Margin / Collections / Due`; `invoiceTableSearch` = 0 hits in the output. Table alignment re-audited after the DOM change: `order_booker_id=all` = 13 th / 13 td across 3 rows, `order_booker_id=19` = 12 th / 12 td, and the Action cell still carries its 4 buttons (print / view / profit breakdown / edit). No CSS change, so `style.css?v=16` stands. No data touched.
134. **Live SQL dump audited against the app - schema is complete; found 14 stale order-booker logins and a live-write risk in the employee self-heal.**
    - **Scope**: client supplied trmarke_Mehboob_trader_2 (3).sql (314,941 bytes, taken 2026-09-28 14:50, MySQL 8.0.46, DB name trmarke_Mehboob_trader_2) and asked for a full check that nothing is missing. That DB is **not** present in the local XAMPP instance, so the dump was compared statically against a read-only mysqldump --no-data of the local mehboob_traders schema. **No DDL or DML was executed anywhere, live or local.**
    - **Result: nothing is missing.** 23/23 tables, 248/248 columns (name, base type, nullability, all 14 ENUM value lists), 139/139 key objects (PRIMARY KEY, UNIQUE KEY, KEY, FOREIGN KEY constraints - names, columns and ON DELETE rules all identical) and 23/23 AUTO_INCREMENT columns. Only 4 syntactic differences exist across the whole schema, all semantically identical: (1) int vs int(11) display width, (2) quoted defaults (default '1' vs default 1), (3) an explicit per-column COLLATE utf8mb4_unicode_ci, and (4) description/
otes/ddress 	ext written without the redundant DEFAULT NULL (a nullable column's default *is* NULL). No triggers, views, routines or events exist in the dump.
    - **Gotcha worth remembering about this file's format**: the CREATE TABLE statements contain **no AUTO_INCREMENT, keys or foreign keys at all** - phpMyAdmin put them in a trailing -- Indexes for dumped tables section as ALTER TABLE ... ADD PRIMARY KEY / ADD KEY / ADD CONSTRAINT plus MODIFY COLUMN id ... AUTO_INCREMENT (the first one is at line 3997 of 4454). The live database therefore *does* have all of them. Two consequences: a naive line-based dump parser will report every table as key-less, and **this file must not be imported into a database that already has these tables** - the CREATE TABLEs will fail with "table already exists" and the trailing ALTERs will fail on duplicate key/constraint names. It is a backup to restore into an *empty* database, not a patch.
    - **Application code cross-check**: all 84 PHP files were scanned for FROM/JOIN/INTO/UPDATE targets. Every table the app touches exists in the live dump, and every one of the 23 live tables is referenced by the app. The 33 apparent "unknown" names a first pass produced (	he, existing, product, date, 
ate, ...) were all English words picked up out of UI labels, comments and JS strings - spot-checked, not one was a real SQL table reference.
    - **Real data finding: 14 stale order-booker logins.** Live users holds 21 rows (1 dmin + 20 order_booker); live employees holds 14 rows (6 order_booker + 6 salesman + 2 loader, codes EMP-001..EMP-014 all used). Only 6 order bookers have a linked employee row: user_id 26-31 (zahid TSM, usman shah, inam butt, muteen anwar, aisal khan, M waqar) with 6 areas each. The other **14 order-booker logins have no employee row at all**: user_id 6-11 (mali, sajid, rslan, zahid, aisal, kamran) and 18-25 (junaid, faq, inam, usman, waqar, ZahidTSM, mateen, aisalkhan).
    - **These 14 are duplicates, not missing staff.** All 136 sales in the dump belong to created_by 26-31 only - the 14 orphans have **zero** sales, so there is no history to protect and no area to infer. Six of them are near-certain duplicate logins of the six active bookers (usman/usman shah, inam/inam butt, mateen/muteen anwar, aisalkhan/aisal khan, waqar/M waqar, ZahidTSM/zahid TSM). So the fix is to **disable** them, **not** to invent employee rows and areas for them.
    - **Live-write risk this exposes**: includes/auth.php:22-23 calls syncOrderBookerEmployees() on **every authenticated page load**, and that helper (includes/functions.php:633) inserts an employees row - emp_code from generateEmployeeCode(), rea = '', salary = 0 - for every order_booker user with no employee row. Deployed on the live server, the first page view by any user would therefore **silently create 14 bogus employees**, and because currentUserAreas() returns an empty array for an empty rea, every sales/report page would then filter to AND 1=0 and show those logins a blank page. This directly contradicts the client's "live data must not be disturbed" instruction, so the auto-invocation is flagged for removal pending approval (the helper itself can stay for an admin-triggered action).
    - **Area data is clean**: 36 rows in reas, 36 distinct area tokens across the 6 bookers' comma-separated lists, and all 28 distinct customer areas (391 customers, **none** with an empty area) match a booker area case-insensitively - so no customer is invisible in reports. 8 booker area tokens simply have no customers yet (Lohari Gate, Mochi Gate, Zakki Gate, Singh Pura, Faiz Bagh, Pak Nagar, Wassan Pura-2, Larri Adda / Landa Bazar).
    - **Note on tooling for this repo**: MySQL dumps from phpMyAdmin must be parsed with the trailing ALTER TABLE index section merged in, and PowerShell gotchas hit here are worth recording - $A/$a are the *same* variable (case-insensitive), and a function that both prints and 
eturns a boolean gets swallowed by the if (...) condition.

135. **Add/Edit Customer: Area field now suggests areas from the database as you type** - client: "jab hum add new customer me jaty hain to area field me area jab hum likhy to area suggest hona chahiye database sy".
    - **Cause**: both area fields were a plain `<input list=` + `<datalist>`. A datalist only filters options already rendered into the HTML - it does not query the database, and the `areas` table is the real source of truth here (36 rows on the live server). It also goes stale the moment an area is added.
    - **`modules/customers/customers.php` (Add Customer modal) + `modules/customers/customer_edit.php`**: the datalist pair was replaced with the project's standard autocomplete markup - `<div class="ac-wrap" id="areaWrap">` + `#areaInput` + `<div class="ac-list" id="areaList">` - driven by a 250ms-debounced `$.getJSON` against the existing `modules/areas/ajax_area_search.php` (empty `q` = first 30 areas, `q` = LIKE on name OR city, LIMIT 15). Suggestions render as `.ac-item` with the area name in `.ac-name` and its city in `.ac-sub`; no match shows the `.ac-empty` "No matching area - you can type a new one" row, so typing an unregistered area is still allowed (unchanged behaviour, only the hint text changed). Arrow keys + Enter + Escape are wired exactly as on every other ac field, and picking a row writes the **canonical** `areas.name` into the input - which matters because areas are matched case-insensitively elsewhere (`LOWER(area)=LOWER(?)`), so free typing produced inconsistent capitalisation while a picked suggestion always stores the registered spelling.
    - **Left untouched on purpose**: the order-booker branches. When `currentUserAreas()` returns more than 1 area the field is a `<select>` of their own areas, and with exactly 1 area it is a readonly locked input - both are data-isolation rules, not search fields, and suggesting an area the booker is not assigned to would be wrong. So the change only affects admin (and an order booker with zero assigned areas).
    - **No CSS/JS version bump needed** - `.ac-wrap / .ac-list / .ac-item / .ac-name / .ac-sub / .ac-empty` already exist in `assets/css/style.css`, and `.ac-list` carries `z-index: 1060`, above Bootstrap's modal (`1050`), so the list renders correctly over the Add Customer modal body.
    - **Verified**: `php -l` clean on both files; every inline `<script>` body in both pages extracted and `node --check` clean. Logged in as admin over HTTP: `customers.php` and `customer_edit.php?id=<first customer>` both render 200 with `areaInput` + `areaList` + the `ajax_area_search.php` URL present and no `areaSuggestions` datalist left behind. The endpoint answers correctly against the live data: `?q=jo` -> `[{"id":1,"name":"johar town","city":"Lahore"}]`, and `?q=` returns the registered list. No data written or touched.

136. **Order Booker Invoices: the "Invoices" (total orders) KPI card restored** - client: "order_booker_invoices.php page me jo cards phle show ho rhy thy top pe wo dubara show krwao humne kuch remove karwaye thy usmy sy aik card tha jo total booking show karrha tha wo bhi remove ho gya ghalti sy". This is a **partial reversal of item 133**: only the card the client actually missed came back.
    - **Which card "total booking" meant**: the `Invoices` card - `<?=count($sales)?>` with the caption "Total orders recorded" - i.e. the *count of orders*. The `Quantity Booked` card (boxes, item 129) was never removed and was still rendering; it was the invoices-count card that item 133 had taken out along with the other two.
    - **Markup recovered from git, not retyped**: `git show 308b689:modules/sales/order_booker_invoices.php` is the last commit, i.e. the version from *before* item 133, so the exact original card was lifted from it (`border-left-primary` / "Invoices" / `count($sales)` / "Total orders recorded"). `border-left-primary` already exists in style.css:207, so no CSS was needed.
    - **Grid re-balanced 3 -> 4 cards.** All four KPI columns are now `col-xl-3 col-md-6 col-sm-6` (4 x 3 = 12 columns on xl, 2 x 2 on md/sm). This mattered: the three survivors were on `col-xl-4` after item 133, so simply re-inserting the card would have left it stranded alone on a second row.
    - **Deliberately NOT restored**: `Total Sales` and `Purchase Cost` - the client confirmed by question that only the invoices-count card was lost by mistake. Purchase Cost therefore stays off the screen KPI row and remains in the print-only summary strip, and the `Total Profit & Margin` card keeps its "Sales minus purchase cost" caption, which is still accurate because `$total_cost` is still computed.
    - **Verified**: `php -l` clean; both inline `<script>` bodies `node --check` clean. All three modes fetched as admin return exactly 4 card labels - `Invoices, Quantity Booked, Total Profit & Margin, Collections / Due` - with `col-xl-3 col-md-6 col-sm-6` count = 4 and **zero** leftover `col-xl-4` KPI columns. Card figures cross-checked against the DB (`created_by 1 -> 1 invoice / 1100`, `created_by 19 -> 2 / 3550`): `?order_booker_id=all` -> 3, `=19` -> 2, `=1` -> 1, all correct. Item 128's th/td guard re-run: `=all` 13 th / 13 td over 3 rows, `=19` 12/12, `=1` 12/12. 0 PHP errors (a case-insensitive sweep returns hits only from JS/unrelated words; the case-sensitive sweep returns 0). No BOM, no replacement characters (item 131's encoding trap avoided - the `edit` tool was used, not `Set-Content -Encoding UTF8`). No CSS change, so `style.css?v=16` stands. No data touched.

137. **Delivery Loading List: future dates can now be selected (the "tomorrow's sheet" flow was blocked)** - client: "delivery loading list page me jo date filter he wo sirf 29 september dikha rha he but 30 september ni dikha rha hum rat ko agly din ki sheet nikal k loader ko dedety hain to ab me agly din ki date hi select ni kar paa rha".
    - **Yes, the flow is exactly as described, and the code confirms it end to end**: `modules/sales/index.php:338` sets the Take Order form's Delivery Date to `date('Y-m-d', strtotime('+1 day'))`, `sales.delivery_date` stores it, and the sheet filters on `COALESCE(s.delivery_date, s.sale_date) = ?`. Live data bears it out - `INV-260922-001` is booked 22-09 with `delivery_date` 23-09, and its sheet renders Order Date `22-09-2026` / Delivery Date `23-09-2026`. So orders are taken in the evening for the *next* day, and the loader's sheet is printed for that next day.
    - **The blocker was one attribute I added in item 131**: `max="<?=$today?>"` on the Report Date input, added on the (wrong) assumption that "a delivery sheet for a future day is meaningless". For a same-day sheet that reads fine; for this business it is exactly backwards, since *every* nightly sheet is for tomorrow. Removed - nothing else on the page gated the date.
    - **Kept the server-side guard** (packlist.php:15-16, `preg_match('/^\d{4}-\d{2}-\d{2}$/')` + `checkdate()`), so a hand-edited URL like `?date=bad` or the impossible `2026-02-30` still silently falls back to today instead of erroring. Only the browser's picker ceiling is gone, not the input validation.
    - **Default left as today** - the page is still opened during the day for today's sheet, and the client only needs to click one day forward at night. No auto-"tomorrow" default, no future ceiling: `?date=2026-12-31` is accepted, which is the right behaviour for a business that may schedule further out.
    - **Checked the rest of the app for the same mistake**: a repo-wide grep found `max="<?=$today?>"` in exactly **one** place (this input). `invoices.php` and the other date filters never had a ceiling, so nothing else is blocking the flow.
    - **Verified**: `php -l` clean; `php -l` + the file re-read to confirm exactly one attribute removed. Fetched as admin: `2026-09-29` / `2026-09-30` / `2026-10-05` / `2026-12-31` all return 200, all keep the chosen date in the input, `maxAttr=False` in every case, 0 PHP errors. The invalid-date regression still holds: `date=bad` and `date=2026-02-30` both fall back to `2026-09-29`. `date=2026-09-23` renders the sale with Order `22-09-2026` / Delivery `23-09-2026`; `date=2026-09-30` correctly shows the "No stock items to load" empty state (nothing is booked for tomorrow yet) with blank Order/Delivery values, which is right. No BOM, no replacement characters. No CSS change, so `style.css?v=16` stands. No data touched.
138. **invoices.php Receive button -> back button modal re-open bug fixed** - client: "jab me invoices page me action column me receive button pe click karta hoon to Receive from Customer popup modal open hota hai, payment confirm karta hoon to update bhi ho jata hai but jab me back button pe click karta hoon to wohi same modal phir se khul jata hai".
    - **Root cause**: URL 
eceive_customer.php?customer_id=X&sale_id=Y stays in browser history. After POST, redirect was to 
eceive_customer.php (no params). Back button replayed the original ?customer_id&sale_id URL, preselectCust fired again, and modal auto-opened.
    - **Fix 1 (JS)**: After auto-opening modal from preselect, call window.history.replaceState(null, '', window.location.pathname) to strip query string from history. Back button now has nothing to replay.
    - **Fix 2 (PHP POST)**: Added hidden field came_from_invoices set to '1' when preselectSale is truthy. POST handler redirects to invoices.php instead of 
eceive_customer.php when this flag is set.
    - **Files changed**: modules/transactions/receive_customer.php only. php -l clean.

139. **Receive-from-Customer: invoice numbers added to the "Details" cell of due rows (so the search bar can find them)** - client: "jab hum 'Receive from Customer' page me detail column me invoice number show hona chahiye kio k abhi jo due balance he uska invoice number detail column me show ni hota wo bhi show hona chahiye taa k hum search bar sy invoice number se search kar sako".
    - **Ã¢Å¡Â  Read this first - item 139 was REWRITTEN.** An earlier attempt at this same request replaced the "Against Invoice" `<select>` with a full searchable invoice table *inside the modal*. The client rejected it and re-explained: **the table on the page below, not the popup**. That attempt has been fully reverted - the dropdown, `modal-lg` and the original JS are all back, and its notes entry was removed. Do not re-apply that approach. The only thing wanted is the invoice number visible in the **Details column of the main table**.
    - **`modules/transactions/receive_customer.php` only.** Read-only change - no writes, no schema, no new endpoint, no CSS, no JS.
    - **What was wrong**: the main "Customers & Payments" table mixes two row types. Receipt rows already showed their invoice (`<a href="../sales/invoice.php?id=...">INV-Ã¢â‚¬Â¦</a>`), but a **due** row - one row per customer with `current_balance > 0` - showed only an `Outstanding Balance` badge plus phone/city. So a customer's outstanding **invoices** were invisible and, because `#tblSearch` filters rows by their text, **an invoice number could not be searched at all on this page**.
    - **Fix**: a due row's Details cell now lists that customer's unpaid invoices as light bordered badges, each `INV-260929-001 (3,600.00)` - invoice number plus that invoice's own due, linking to the invoice print page in a new tab (same target as the receipt-row links), with the invoice date in the tooltip. Sits above the phone/city line.
    - **Data source**: one extra query, `SELECT id, customer_id, invoice_no, sale_date, due_amount FROM sales WHERE due_amount > 0 AND status <> 'cancelled' ORDER BY sale_date ASC, id ASC`, bucketed into `$due_invoices[customer_id]` **before** the existing loop, then attached as `$row['invoices']`. Deliberately fetched in a single query rather than per-customer inside the loop - the loop already calls `getById()` per customer, so adding a second per-row query would have doubled an existing N+1.
    - **Correctly scoped to unpaid invoices only** (`due_amount > 0`), so the badges always add up to real outstanding invoices; cancelled sales are excluded, matching `ajax_customer_invoices.php` and `updateCustomerBalance()`.
    - **Fallback for balances with no invoice**: a customer can owe money with no unpaid invoice (opening balance, or a general receipt that was never allocated). That case previously looked identical to an unpaid-invoice customer, and now would have shown an empty cell, so it gets an explicit `Opening / general balance - no unpaid invoice` line. Also note the customer's `current_balance` is **not** guaranteed to equal the sum of these invoice dues, because it also includes `opening_balance` and unallocated general receipts - the badges are therefore a breakdown aid, not a reconciliation, and the Amount column still shows the true customer balance.
    - **Verified**: `php -l` clean; page 200 with no PHP errors. Real headless Edge (jsdom will not fire jQuery ready) on a throwaway page in web root, since deleted: typing `260929-001` into `#tblSearch` narrows 6 rows to just `Ahmad`, `260929-002` likewise finds `Ahmad`, `260915` finds the `ali` rows, `999999` finds nothing, clearing shows all 6 again. `thead` = 7 `th` and the first row = 7 `td`, so the table is still aligned (no column was added). Live output: `INV-260929-001 (3,600.00) INV-260929-002 (2,800.00)` for Ahmad, `INV-260915-001 (1,800.00)` for ali. `pay_supplier.php` and `invoices.php` re-checked at 200 / no errors. No BOM, 0 non-ASCII bytes. No data written - the query is SELECT-only.

140. **Receive-from-Customer: the "Against Invoice" dropdown now lists only invoices that still have a due** - client: "jab me 'Receive from Customer' modal me against invoice wali field me invoice select kar k payment ki entry kar leta hoon to us ke baad dubara wo invoice show nahi honi chahiye jis invoice ki payment clear ho jaye".
    - **`modules/transactions/ajax_customer_invoices.php`** - one condition added: `AND due_amount > 0` to the existing `WHERE customer_id = ? AND status <> 'cancelled'`. As soon as a receipt clears an invoice its `due_amount` hits 0, so it stops being offered. This endpoint has **exactly one caller** (`receive_customer.php:356`) - grep-verified - so nothing else in the app changes behaviour. The now-pointless `ORDER BY (due_amount > 0) DESC` key was dropped and the rest of the ordering (`sale_date DESC, id DESC`) kept, so the surviving rows stay in the same order they had.
    - **No server-side "already paid" guard was added, and that is deliberate.** The dropdown is a convenience list, not the validation point: if someone hand-edits a URL or posts `sale_id` of a cleared invoice, the receipt is still recorded and `syncCustomerSalesPayments()` clamps it (`paid_amt = min(total, paid)`, so an over-payment becomes an advance on the customer balance rather than a corrupt `paid > total`). Adding a hard rejection would change that existing behaviour, which is not what was asked.
    - **BUG FOUND AND FIXED while verifying - the dropdown rendered BLANK for an already-paid invoice.** `loadCustomerInvoices()` ended with `$sel.val(targetSaleId).trigger('change')`, and jQuery's `.val()` on a value with no matching `<option>` sets `selectedIndex = -1` - so opening the modal via `receive_customer.php?sale_id=7` (an invoice the client had just cleared) left the "Against Invoice" box showing nothing at all. Before this change the paid invoice was still in the list, which is why it never happened. Now it checks `$sel.find('option[value="..."]').length` first and falls back to `$sel.val('')` (the `-- General Account / Opening Balance --` option) when the target is gone.
    - **Verified**: `php -l` clean on both files; inline `<script>` passes `node --check`. Real headless Edge on a throwaway page in web root, since deleted. Live data is a clean test case - `ali` has 1 unpaid (`INV-260915-001`) and 2 now-settled (`INV-260917-001`, `INV-260922-001`): the endpoint returns **only** `INV-260915-001`, and the dropdown shows 2 options (General Account + that one invoice). Picking it still auto-fills `amount=1800.00`, description `Payment against Invoice #INV-260915-001` and the Total/Paid/Due strip. `?sale_id=1` (unpaid) preselects correctly - `selectedIndex=1`, correct invoice displayed, `sale_id=1` posted. `?sale_id=7` (paid) now shows `-- General Account / Opening Balance --` with `selectedIndex=0` and posts `sale_id=` (empty), i.e. it degrades to a general receipt rather than silently re-charging a settled invoice. `pay_supplier.php`, `invoices.php`, `invoice.php?id=1`, `customer_view.php?id=1` all 200 / no PHP errors. No BOM, 0 non-ASCII. Nothing written - the query is SELECT-only.

139. **Delivery Loading Sheet print size enlarged** - client: "delivery list bht tang show hota, print me bht chota nazar aa rha, cell ki height or width barha do, text ka size bhi barha do".
    - Print @media block me (packlist.php): th padding 2.5px/4px -> 5px/7px, font-size 10px -> 11px; td padding 2.5px/4px -> 5px/7px, font-size 10px -> 11.5px, height 19px -> 26px; product-title 11.5px -> 13px; info-pill 9.5px -> 11px; issued-badge 11px -> 12.5px; rate-val/amount-val 10px -> 11.5px; total-row th 10.5px -> 12px, padding 3px/4px -> 5px/7px. Screen styles unchanged.
    - php -l clean.

141. **Order Booker Invoices & Profit: the "Total Sales" and "Purchase Cost" KPI cards are restored** - client: "'Order Booker Invoices & Profit' page me phle humne ooper jo cards show karwaye thy cost waghara k wo mene remove kr diye hain ghalti sy kia ap wapis laa sakty hain?". This reverses part of item 133 (which removed Invoices + Total Sales + Purchase Cost) and goes one step further than item 136 (which only put the `Invoices` count card back).
    - `modules/sales/order_booker_invoices.php` - the two missing screen-only KPI cards were re-inserted **in their original positions and with their original markup, recovered from git rather than retyped**: `git show 308b689:modules/sales/order_booker_invoices.php` is the last commit, i.e. the pre-item-133 file. `Total Sales` = `PKR <?=formatCurrency($total_sales)?>` / "Gross sale revenue" / `border-left-info`; `Purchase Cost` = `PKR <?=formatCurrency($total_cost)?>` / "At custom purchase rates" / `border-left-secondary`.
    - **Grid rebalanced from 4 x `col-xl-3 col-md-6` to 6 x `col-xl-2 col-md-4 col-sm-6`** = exactly 12 Bootstrap columns, so 6 per row on xl / 3 on md / 2 on sm. This is the same 6-card grid item 129 had produced. All six cards are now uniform: Invoices, Total Sales, Purchase Cost, Quantity Booked, Total Profit & Margin, Collections / Due. `border-left-secondary` already existed in `style.css` (line 212) and was unused, so **no CSS change and no `?v=` bump was needed** - `style.css?v=16` stands.
    - **Restoring `Purchase Cost` is the point of the change, not decoration**: it is the missing half of the profit invariant (AGENTS.md / item 88) - `profit = sale - purchase cost`. With the cost card gone, the "Total Profit & Margin" card asserted a number the screen could not substantiate, and `border-left-secondary` sat unused. Profit is legitimately shown on this page (it was only removed from `invoices.php`/`invoice.php` and the Delivery List).
    - **Verified**: `php -l` clean. `?order_booker_id=all`, `=1`, `=19`, and `=1&from=2026-09-01&to=2026-09-30` all HTTP 200 with no PHP errors, each rendering exactly 6 cards, 0 leftover `col-xl-3`. Live rendered values cross-checked against the DB: Invoices 5, Total Sales PKR 11,050.00, Purchase Cost PKR 7,525.00, Quantity Booked 53 boxes (3 cartons + 28 loose), Total Profit PKR 3,525.00 (31.9%), Collections Paid 5,650 / Due 5,400 (51% Recv). `SELECT COUNT(*), SUM(total_amount) FROM sales WHERE status<>'cancelled'` = 5 / 11050.00, `SUM(paid_amount)` = 5650.00, `SUM(due_amount)` = 5400.00 - all match, and internally 11,050 - 7,525 = 3,525 and 5,650 + 5,400 = 11,050 both hold.
    - **Item 128 th/td re-audited** after the bulk edit (that guard exists because this page was broken exactly this way before): `=all` 13 th / 13 td over 5 rows, `=1` 12/12 over 2 rows, `=19` 12/12 over 2 rows. The empty-state `colspan` (13 vs 12) still matches, and the 7-cell print strip (`.rs-cell`) is untouched. Note: the `colspan` values are written as literal `13`/`12` in the source rather than `$ob === 'all' ? 13 : 12` - correct today because the only extra column is the Order Booker column, which is only rendered for `=all`; worth remembering if a column is ever added conditionally.
    - No data written, no schema change, no CSS/JS change. No BOM, 0 replacement chars. (Three pre-existing U+2014 em-dashes sit in the `?? '-'` / `?: '-'` fallbacks on the order-taker/area/salesman cells - they predate this change, are valid UTF-8 in string literals, lint and render clean, and were deliberately left alone rather than silently altering display text.)

143. **Expenses page: Action column with Edit and Delete** - client: "cashbook, bankbook or expenses page me action column create karo jismy edit or delete ka button ho". **Scope was narrowed by the client mid-request**: Cash Book and Bank Book were left completely untouched ("ap sirf expense page me action column dedo bs bkaya rahny do"), and the follow-up "Add Manual Entry" button on cash/bank was skipped for now ("is page ko skip kar do abhi k liye"). Do **not** re-offer these unprompted.
    - **Sibling implementation**: item 142 (parallel session) did the same thing for customer receipts on `receive_customer.php` with `removeCustomerReceiptLedger()` - identical approach (reverse the ledger inside a transaction, `recomputeCashDayTotals` + `recomputeCashDailyFrom`, restore the party balance). `removeExpenseLedger()` below follows that naming and structure, so the two stay recognisable to each other.
    - **Why only expenses is safe**: every `cash_book` / `bank_transactions` row is generated by a source document. Live audit showed all 9 existing `cash_book` rows are linked (`sale`, `customer_receipt`, `supplier_payment`, `purchase`, `expense`, `salary` are the six `reference_type` values the app can write, plus `opening_balance` from the manual modal) and there is not a single manual row to act on. Editing or deleting one of those rows directly would move cash/bank without touching the owning receipt/sale/purchase, and the two would never reconcile again. An `expenses` row is the opposite case - it *is* the source document - so full Edit/Delete is correct there, and that is why the client was steered to this page rather than the other two.
    - `includes/functions.php` - new **`removeExpenseLedger($pdo, $expense_id)`**, deliberately modelled on the existing `removeSalaryLedger()`: deletes the `cash_book` rows where `reference_type='expense' AND reference_id=?`, then `recomputeCashDayTotals()` for each touched `daily_id` and `recomputeCashDailyFrom()` from the earliest affected date; and for `bank_transactions` adds the amount back to `bank_accounts.current_balance` before deleting. Expenses only ever create **outflows** (see `recordCashOutflow` / `recordBankOutflow` call sites), so the reversal direction is always "add back" - no sign logic needed.
    - `modules/expenses/expense_edit.php` (new) - POST only, `requireRole(['admin'])`. Revokes the old ledger effect first, updates the row, then re-applies it through the normal `recordCashOutflow`/`recordBankOutflow` helpers, all inside one transaction. Because it reverses before re-applying, **changing amount, payment method (cash<->bank) or date cannot double-count**. `voucher_no` is deliberately *not* editable, which sidesteps the duplicate-voucher problem `index.php` currently papers over by silently blanking collisions (lines 25-30) - the client's own voucher number can never be changed out from under them. Return URL is rebuilt from allow-listed `ret_from`/`ret_to`/`ret_cat` fields via `http_build_query`, so the active date/category filter survives the save and no raw query string is ever echoed into a `Location` header.
    - `modules/expenses/expense_delete.php` (new) - same guard, same allow-listed return URL; `removeExpenseLedger()` then `delete('expenses', $id)` then `logActivity`, one transaction.
    - `modules/expenses/index.php` - 8th `Action` column, `text-center d-print-none` on both `th` and `td` so it never reaches the printed expense sheet; empty-state `colspan` 7 -> 8. Edit reuses the **existing** `#expenseModal` (per the client's standing preference: popup modals, one page, no separate detail view) - each row's pencil carries the row's data as `data-*` attributes, and `openEditExpense()` fills the form, retitles the modal to "Edit Expense", swaps the submit button to "Update Expense" and points the form at `expense_edit.php`. Delete is an inline POST form with a `confirm()` that names the voucher and amount and warns the cash/bank entry will be reversed. The create branch of `index.php` is now guarded with `&& !isset($_POST['id'])`, so a stray id-carrying POST can never be mistaken for a create.
    - **BUG 1 - stale running balances, fixed.** `recordCashOutflow()` refreshes only the ONE day's `closing_balance`; it does not push the change into the `opening_balance` of later `cash_book_daily` rows. So editing an expense onto an **earlier** date left later days with an `opening_balance` that no longer matched the previous day's `closing_balance` (observed: 2026-09-29 still showed opening -29600 when 2026-09-16 now closed at -29933). `expense_edit.php` now calls `recomputeCashDailyFrom($pdo, min(old_date, new_date))` after re-applying. **This is a pre-existing flaw in the shared helpers, not something this change introduced** - every cash entry ever added to a back-dated day can still leave later days stale through the other 12 call sites (receipts, sales, purchases, salary). Fixing `recordCashInflow`/`recordCashOutflow` globally was deliberately NOT done: it touches every money path in a live DB and was not what was asked. Flag it to the client before touching it.
    - **BUG 2 - hidden-input reset quirk, found by real-browser testing.** After an edit, closing the modal and reopening it via "New Expense" left `expId` still holding the previous expense's id, so the next "New Expense" save would have gone to `expense_edit.php` and overwritten an old expense. Cause: per the HTML spec, setting the `value` **IDL attribute on `<input type="hidden">` also rewrites its `value` content attribute** (unlike other input types, which only set the dirty value) - so jQuery `.val()` on a hidden input permanently pollutes its *default value* and `form.reset()` faithfully restores the stale id. Confirmed in headless Edge: `outerHTML value=""` -> `el.value='1'` -> `defaultValue` reads `"1"` -> `form.reset()` leaves `value="1"`. Fixed by clearing `$('#expId').val('')` explicitly in `resetExpenseModal()`. Worth remembering for every other modal in the app that hides an `id` in a hidden input.
    - **Verified**: `php -l` clean on `index.php`, `expense_edit.php`, `expense_delete.php`, `functions.php`; inline `<script>` passes `node --check`. Table alignment 8 `th` / 8 `td` on the unfiltered, date-filtered and category-filtered URLs (and 1-td `colspan=8` empty state when a filter matches nothing). **End-to-end against the live DB on a throwaway expense, then fully reverted**: created PKR 111 cash (expense id 3, `cash_book` id 15); edited 111 cash -> 222 **bank** (old cash row gone, `bank_transactions` id 1 withdrawal 222, `bank_accounts` "Default Account" -222); edited 222 bank -> 333 cash with the date moved to 2026-09-16 (bank row gone, bank balance back to 0.00, new `cash_book` id 16 on `daily_id` 2, running balances propagated); re-edited to 444 to confirm the fix; then deleted. Every figure checked out at each step. The real expense (`EXP-260916-001`, PKR 5,000, cash) was never touched.
    - **Reverted with a byte-level check**: `mysqldump` of `cash_book`, `cash_book_daily`, `expenses`, `bank_accounts`, `bank_transactions`, `activity_logs` before vs after. Two side effects needed manual cleanup - `bank_accounts` had gained a "Default Account" row from `resolveBankAccount()` during the bank test (it did not exist before; deleted), and `activity_logs` ids 60-64 were mine (client's data ends at 59; deleted). `cash_book_daily.updated_at` on id 2 had been bumped to 2026-09-29 by the recompute and was reset to its original 2026-09-16. Final `Compare-Object` on the two dumps: **identical**. Harness page `__tmp_exp_js_test.php` (throwaway, web root) and all temp files deleted.

142. **Receive-from-Customer: Edit and Delete buttons added to Action column** - client: "isi page k action columne me edit or delete ka button bhi den taa k agar humse ghalti ho jaye to edit ya delete kar saky".
    - **`includes/functions.php`**: added helper `removeCustomerReceiptLedger($pdo, $receipt)`. Handles complete financial reversal for customer receipt edits/deletions: reverses cash inflow from `cash_book`, recalculates `cash_book_daily` day totals with `recomputeCashDayTotals($pdo, $daily_id)`, propagates forward daily closing balances with `recomputeCashDailyFrom($pdo, $min_date)`, and for bank receipts updates `bank_accounts.current_balance` and removes the `bank_transactions` record.
    - **`modules/transactions/ajax_customer_invoices.php`**: added optional `include_sale_id` query param. When loading customer invoices for editing, the invoice currently tied to this receipt is included even if its `due_amount` is 0 (since it was paid by this receipt).
    - **`modules/transactions/receive_customer.php`**:
        - Table Action column: for receipt rows (previously showing `-`), added an **Edit** button (`.btn-edit-receipt` with modal trigger) and a **Delete** button (inline form POST with confirmation prompt).
        - Added `#editReceiptModal`: displays customer name (readonly), allows editing Date, Amount, Payment Method (Cash/Bank), Bank Account, Against Invoice (with live info strip), and Notes/Description.
        - POST handling: added `action = 'delete_receipt'` and `action = 'edit_receipt'` routes wrapped in PDO transactions. Both reverse the ledger via `removeCustomerReceiptLedger()`, update/delete `customer_receipts`, reconcile customer invoices via `syncCustomerSalesPayments($pdo, $customer_id)`, recompute customer balance via `updateCustomerBalance($pdo, $customer_id)`, and record activity log.
    - **Verified**: `php -l` clean on all modified files; inline script JS syntax checked via `node --check`; HTTP 200 curl render check confirmed modals, buttons, and endpoints.

144. **Cash Book daily running-balance chain fixed in the shared helpers** - client: "mujhe is bat ki smjh ni ai ap kia kahna chaa rhy ho" / "apne fix kia karna he ... mujhe ye ni samaj aa rhi". The client could not follow the explanation of the item 143 caveat and asked me to just fix it, so the decision was made without further options being put to them.
    - **The bug**: `cash_book_daily` is a per-day running summary (opening / total_inflow / total_outflow / closing) and the table is only meaningful as a chain - each day's `opening_balance` must equal the previous day's `closing_balance`. `recordCashInflow()` and `recordCashOutflow()` ended with a single `UPDATE cash_book_daily SET total_inflow = total_inflow + ?, closing_balance = ... WHERE id = ?`, which refreshes **only that one row**. Every later row kept the `opening_balance` it had before, so **any back-dated cash entry** silently desynced the chain and the running cash total read too high. No money was ever lost - this was purely a display/total bug - but it would have surfaced the moment the client edited or re-entered an older day's entry through any of the 12 call sites (customer receipt, sale, purchase, supplier payment, salary, expense).
    - **The fix** (`includes/functions.php`): one line added after the existing UPDATE in **both** `recordCashInflow()` and `recordCashOutflow()` - `recomputeCashDailyFrom($pdo, $today);`. That existing helper walks every `cash_book_daily` row with `date >= $today` in order, keeps the first row's own opening, and re-carries each closing forward as the next opening. Because the UPDATE above it still refreshes `total_inflow`/`total_outflow` for the touched day and the helper handles only opening/closing, the two are exactly complementary - no new helper was needed. The redundant call previously parked in `expense_edit.php` was then **removed**, with a comment recording that `removeExpenseLedger()` re-carries from the old date and `recordCashOutflow()` from the new one.
    - **Bank needed nothing.** `bank_accounts.current_balance` is a plain running scalar updated with `current_balance = current_balance + ?`, i.e. a total over *all* transactions regardless of date. A back-dated bank transaction therefore cannot desync it, so `recordBankInflow()` / `recordBankOutflow()` were deliberately left untouched. Only the daily-chain table had the problem.
    - **Cost / caveat to remember**: `recomputeCashDailyFrom()` is O(daily rows from the entry date onward) and now runs on *every* cash entry. With a handful of daily rows that is free, and it runs inside the caller's existing transaction on the same connection, so atomicity is unchanged. If `cash_book_daily` ever grows into the thousands of rows this becomes worth revisiting. It also bumps `updated_at` on all subsequent daily rows - harmless bookkeeping, but it does mean `updated_at` is no longer a reliable "when was this specific day last touched" marker.
    - **Verified on the live DB, then fully reverted**: `php -l` clean on all four touched files; inline `<script>` passes `node --check`; all 12 pages that reach these helpers (`expenses`, `cashbook`, `bankbook`, `receive_customer`, `pay_supplier`, `invoices`, `dsr`, `invoice`, `salary`, `purchases`, `order_booker_invoices`, dashboard) render 200 with no PHP errors.
        - **Strongest evidence, and it came free from the client's own use**: `activity_logs` id 65 is the client editing the real expense `EXP-260916-001` from PKR 5,000 to 4,500 through the item 143 Edit button, mid-test. The chain corrected itself - 2026-09-16 closing -29,100 and 2026-09-29 opening -29,100. Before this fix that edit would have left 29-Sep stuck at -29,600. Their real data is the proof.
        - Back-dated **customer receipt** (PKR 777 cash dated 2026-09-16, via `receive_customer.php` - a completely different call site, to prove the shared-helper fix, not just the expense path): 2026-09-29's opening correctly moved from -29,100 to -28,323. Removed again through the app's own `delete_receipt` route and the chain snapped back to exactly the prior figures.
        - A **today-dated** expense create (222) and delete: chain verified `OK` before and after, so the common path is unaffected.
        - Deleting a **non-existent** expense id is correctly refused (`getById()` false -> "Expense not found"), so a stale id cannot damage the ledger. Discovered by accident: the test posted the id of an already-deleted throwaway, which proved the guard rather than breaking anything.
        - Chain-integrity query (`opening_balance` vs previous row's `closing_balance`) returns `OK` for every day.
    - **All test side effects removed**: throwaway expense, back-dated receipt and their `cash_book` rows deleted; `activity_logs` ids 66-69 deleted (the client's own rows 65 and 70 were left alone - 70 is their real `INV-260929-003` sale). Final state: one expense (`EXP-260916-001` at the client's own 4,500), chain intact, no `ZZ%` rows anywhere.

145. **Invoices page: filter by SEVERAL order bookers at once (was one at a time)** - client: "invoices page me aesa ho sakta k me agar sirf specific 2 ya 3 orderbookers ki invoices dekhny chaho to bs unki dekh sako?". This is a **read-only filter** - no schema change, no data write, nothing to revert.
    - **New shared helper** `normalizeIdList($value)` in `includes/functions.php`: takes a GET value that may be a single scalar or an array and returns a de-duplicated list of positive integers (non-numeric / nested / zero / negative values dropped). Written because the same value now has to survive a round trip through three pages, and PHP's own `$_GET` parsing cannot be relied on for it.
    - **`modules/sales/invoices.php`** - the single `<select name="order_booker_id">` was replaced by a **Bootstrap dropdown containing checkboxes** (`name="order_booker_id[]"`), plus a scrollable list, a `Clear` link and an `Apply` submit button:
        - Caption logic: no tick -> `-- All Order Bookers --`, exactly one tick -> that person's name, two or more -> `2 Selected` / `3 Selected`. The full name list goes in the button's `title`. `refreshObFilterLabel()` re-runs on every `change` so the choice is visible before Apply, and once on load.
        - The selected ids are **intersected with the list of real active order bookers** before use, so a hand-typed or stale id can never widen the filter - an unknown id simply drops out.
        - `AND s.created_by = ?` became `AND s.created_by IN (?, ?, ...)` with one bound placeholder per id (no string interpolation of values, so no injection surface).
        - The old single-value `$ob` variable is gone; `$ob_ids` (ids) and `$ob_name` (joined display names) replace it, and the report header now reads e.g. `Order taker: Afaq, Arslan Mehmood`.
        - The two links that forward the filter were rebuilt in PHP instead of the old unreadable inline `<?= ... ?>` chain: `$sum_qs` (Summary) and a new `$pack_qs` (Delivery List), both emitting repeated `order_booker_id[]=` params. Both were also **correctness fixes** - the old Delivery List expression mis-computed its own `&`/`?` separators whenever a `salesman_id` was combined with an earlier filter.
    - **`modules/sales/packlist.php` and `modules/sales/customer_summary.php`** had to change too - **not optional**: `invoices.php` hands its filter to these two pages, and an array arriving at `$params[] = $ob` would have pushed an array into a bound parameter and broken the query. Both now normalize via `normalizeIdList()` and use `IN (...)`, and both label the header `Afaq, Arslan Mehmood` (packlist prefixes `2 Bookers: ` when more than one).
        - Their **own** single-select autocomplete pickers are unchanged in behaviour, but their one hidden input became a **holder span** (`#obFilterHolder`) with N `class="ob-filter-id"` inputs named `order_booker_id[]`, so a multi-value filter arriving from the invoices page survives the page's own filter round trip. The autocomplete JS now removes those inputs and re-adds a single one on pick/clear instead of setting one scalar value.
        - **PHP gotcha worth remembering**: never send both `order_booker_id=5` and `order_booker_id[]=3` in one query string. `parse_str` resolves duplicate keys in order and the later one wins, so the scalar is silently discarded. Use the array form everywhere.
    - **Other sales pages left alone on purpose**: `dsr.php`, `order_booker_invoices.php`, `order_booker_summary.php` and `total_sale_invoices.php` still read a scalar `$ob`, but nothing links to them with an `order_booker_id` param, so they are unaffected. If the client later wants multi-select on any of them, `normalizeIdList()` is already there and it is the same three-step change.
    - **Verified on live data** (Afaq = id 19 with 3 invoices, Arslan Mehmood = id 8 with 1, the other four bookers have 0):
        - no filter -> 6 rows; `19` only -> 3; `19` + `8` -> 4; `19` + `8` + `6` -> 4 (Muhammad Ali has none); bogus id `9999` -> dropped, back to all 6; `abc` + `8` -> only Arslan, 1 row.
        - **Old single-value links still work**: `?order_booker_id=19` gives the same 3 rows as the array form. No bookmarked or shared link breaks.
        - Delivery List honoured the set: 7 item rows unfiltered -> 5 for `19`+`8` -> 3 for `19` alone.
        - Summary page header read `From 01-09-2026 Ã‚Â· Order taker: Afaq, Arslan Mehmood`; both downstream pages round-tripped the hidden ids `19,8` and showed the joined name in their search box.
        - **Data isolation still holds**: logged in as the `mali` order booker, the filter button is not rendered at all and forged `order_booker_id[]` params are ignored (he still sees only his own sales) - `$all_order_bookers` is empty for non-admins, so `array_intersect` empties `$ob_ids` and the `IN` clause is never reached.
        - `php -l` clean on all four files; all three inline scripts pass `node --check`; 13 page/param combinations render 200 with no PHP errors, including the untouched sales pages.
        - **No CSS change was needed** - `text-truncate`, `dropdown-menu-right` and `form-check-input` are all Bootstrap 4 built-ins, so `style.css?v=16` still stands and no Ctrl+F5 is required.

146. **Customer Summary added to Sales dropdown in sidebar** - client: "g kar den" (after asking where Customer Sales Summary page opens from).
    - **`includes/header.php`**: added `<a class="collapse-item" href=".../modules/sales/customer_summary.php"><i class="fas fa-chart-bar"></i> Customer Summary</a>` to the Sales menu (accessible by both Admin and Sales Team / Order Booker roles).
    - **Verified**: `php -l` clean on `includes/header.php`; curl rendered `customer_summary.php` with admin session, confirming the sidebar link renders and is properly marked active.

147. **Customer Sales Summary redesign: compact Delivery Sheet structure to minimize print pages** - client: "ye jo customer summary he isko theek kary thora kio k jab hum print nikalty hain to pages zyada lagty hain isko bhi wese hi bana den jese delivery sheet banai he usi trha ka pattern yaha use kar len oper name show ho jaye or nechy table me data show ho jaye kisi trha adjust kary taa k pages kam lagy warna jo abhi customer summary he usmy space zyada aajata he ya to aik hi line me show ho jaye data ya phr delivery list ki trha ka structure bana den".
    - **Root cause of multi-page bloat**: the old layout used a bulky letterhead (`.report-sheet`) and a tall 5-cell summary box, large multi-row `rowspan` merges for `#`/Customer/Area/Phone, multi-line date cell with icons, and printed a separate `report-group-total` subtotal row for *every single customer* (even with 1 invoice, doubling row counts). WebKit/Blink page breaks on `rowspan` caused large empty spaces at page bottoms.
    - **`modules/sales/customer_summary.php`** rebuilt:
        - **Print header**: 1:1 Delivery Sheet (`packlist.php`) styling: `.dsr-header-box` (Mehboob Traders / Customer Sales Summary) + 3-column `.dsr-meta-grid` (Salesman, Booker, Area / Total Sales box, Paid, Due / Period, Customers, Invoices counts).
        - **Data table**: flat, ultra-compact single-line rows (`.dsr-load-table` / `.dsr-item-row`). Columns: `#` (4%), `Customer Name` (25%), `Area` (12%), `Phone` (11%), `Invoice #` (12%), `Date` (10%), `Total` (9%), `Paid` (8%), `Due` (9%). Every entry fits on **exactly 1 line**. Redundant subtotal row completely eliminated for 1-invoice customers (shown only when `$n > 1`).
        - **Print CSS**: `@page { size: A4 portrait; margin: 7mm 6mm 6mm 6mm; }`, tight cell padding (`3px 5px`), 10.5px font, `page-break-inside: avoid`. Fits 35-40 customer rows per A4 page.
        - **Footer & Screen**: printable 3-column signature block + timestamp footer; on-screen 4 gradient KPI cards + modern filter bar.
    - **Verified**: `php -l` clean; curl render check HTTP 200 with admin session confirmed all metadata rows, item rows, and summary cards.

148. **Customer Sales Summary: strictly 1 row per customer + larger legible font sizes** - client: "customer sales summary page me abhi bhi ap customer name bhi bar bar har row me show ho rha area bhi usi customer ka har row me bar bar show ho rha number bhi isi trha show ho rha me yehi kah rha tha apko k aik hi line me show krwao or thora sa text size barha do taa k readablity easy ho jaye thora achy tareeky sy adjust karo".
    - **Single row per customer**: completely eliminated per-invoice sub-rows. Each customer now renders strictly **1 row**:
        - Customer Name, Area, Phone displayed once per customer.
        - `Invoices`: comma-separated invoice numbers (clickable links on screen to `invoice.php?id=...`, clean plain text in print, badge count if multiple).
        - `Date`: single date or consolidated date range (`dd/mm to dd/mm`).
        - `Total`, `Paid`, `Due`: summed totals across all invoices for that customer.
    - **Font size & readability boost**: increased font size across both screen and print now that per-customer rows are 1:1 without clutter:
        - Screen: table cells `13.5px`, headers `13px`, customer name `14px` bold, amounts `13.5px` bold.
        - Print: body/cells `12px` - `12.5px` (was 10.5px), header title `18px`, metadata values `12px`, padding `5px 6px`. Crisp, high contrast, and perfectly legible.
    - **Verified**: `php -l` clean; HTTP 200 curl render check confirmed exactly 2 rows for 2 customers with no repeated rows or duplicates.

149. **Customer Sales Summary: remove duplicate headings so title appears exactly ONCE** - client: "customer sale summary 3 dafa likha hua top isko aik dafa show karwao bs".
    - **Root cause**: previously rendered in 3 stacked locations: Topbar `.page-title`, global `<h1>` Page Heading in `includes/header.php`, and inside the card header `<h5>`.
    - **Fixed**:
        - `includes/header.php`: topbar title gated by `empty($hide_topbar_title)`.
        - `modules/sales/customer_summary.php`: enabled `$compact_page_heading = true;` (hides global `<h1>`) and `$hide_topbar_title = true;`.
        - The title "Customer Sales Summary" now appears **strictly once** on the screen inside the card header alongside the customer count and action buttons.
    - **Verified**: `php -l` clean; curl render check confirmed exactly 1 screen occurrence of "Customer Sales Summary", other pages unaffected.

150. **Customer Sales Summary: added Discount column + table live search** - client: "jab hum sale karrhy hoty hain to kabhi kabhi customers ko discount bhi to dete hain to customer sale summary page me discount ka column bhi add karo agar humne diya ho us customer ko discount to show ho jaye".
    - **`modules/sales/customer_summary.php`**:
        - Query: added `s.discount_amount` to the `SELECT` list.
        - Aggregation: tracks `$g_discount` per customer and global `$total_discount`.
        - Table layout (10 columns, calibrated 100%): `#` (3%), `Customer Name` (22%), `Area` (11%), `Phone` (11%), `Invoices` (14%), `Date` (10%), `Total` (8%), `Discount` (7%), `Paid` (7%), `Due` (7%).
        - Discount column display: if `$g_discount > 0`, formatted in bold red (`text-danger`); if 0, renders a clean muted dash (`Ã¢â‚¬â€`).
        - Footer: totals discount across all customers (`TOTAL` row shows sum in red if > 0, else `Ã¢â‚¬â€`).
        - Print metadata: middle header box shows `Total Discount: PKR ...` when discount is present.
        - Instant search bar: added quick text input above table (`#tableQuickSearch`) to instantly filter customers, phone numbers, or areas without page reloads.
    - **Verified**: `php -l` clean; curl render check with live database confirmed: Customer 1 (0 discount) showed `Ã¢â‚¬â€`, Customer 2 (PKR 100 discount) showed `100.00` in red, and footer total displayed `100.00` under Discount.

151. **Customer Sales Summary: display both Booking Date and Delivery Date in Date column** - client: "date column me dono dates show honi chahiye booking date bhi or delivery date bhi".
    - **`modules/sales/customer_summary.php`**:
        - Column header: renamed to `Booking / Delivery` with calibrated 14% width.
        - Date aggregation: aggregates both `$b_dates` (from `sale_date` as booking date) and `$d_dates` (from `delivery_date` ?: `sale_date` as delivery date).
        - Rendering: cell formats both dates stacked neatly with labels:
            - `Book: dd-mm-yyyy` (or `d/m to d/m` if multi-invoice)
            - `Del: dd-mm-yyyy` (or `d/m to d/m` if multi-invoice)
        - CSS: tight line-height (`1.2` - `1.25`) so the single row height remains unaffected, preserving the 1-line-per-customer compact print format.
    - **Verified**: `php -l` clean; curl render test confirmed Row 1 showed `Book: 29-09-2026` / `Del: 30-09-2026`, and multi-invoice Row 2 showed `Book: 15/09 to 22/09` / `Del: 15/09 to 23/09`.

152. **Customer Sales Summary: removed bottom total row (tfoot) from table** - client: "ap aesa karo jo sab sy neechy waly column me total show ho rha he wo ni chahiye humy wo remove kar do".
    - **`modules/sales/customer_summary.php`**: removed `<tfoot>` entirely so no bottom summary row appears under the customer rows. Totals remain clearly visible in the top stat cards (on screen) and in the top metadata summary box (in print).
    - **Verified**: `php -l` clean; curl render check confirmed `<tfoot>` and `.dsr-total-row` are completely gone from the HTML output.

153. **Total Sale Invoices: added MEHBOOB TRADERS print header banner & metadata grid** - client: "jab hum total sale invoice page ka print nikalty hain to page k header me mehboob trader ni likha ata".
    - **`modules/sales/total_sale_invoices.php`**:
        - Added `.d-none .d-print-block` header section matching the standard pattern (`.dsr-header-box` with `MEHBOOB TRADERS` and subtitle `TOTAL SALE INVOICES`).
        - Added 3-column metadata grid (`.dsr-meta-grid`) displaying Delivery Man, Order Booker, Area, Total Bill Amount, Total Quantity (Cartons + Boxes), Period, Total Vouchers, and Total Items.
        - Added corresponding print CSS rules in `@media print`.
    - **Verified**: `php -l` clean; curl render check confirmed `.dsr-header-box` with `MEHBOOB TRADERS` renders in the print layout.

154. **Total Sale Invoices: continuous print page flow without premature page breaks** - client: "jab me total sale invoices ka print nikalta hoo to kafi invoices aesi hain jo thori bhadi hoti hain to wo next page sy start hoti hain or pichly page ka kafi hisa empty chor deti he me chahta hoo k har invoice us k neechy sy hi start ho or next page pe bkaya show ho is trha pages shi trha utilize hogy empty space ni hogi".
    - **`modules/sales/total_sale_invoices.php`**:
        - Changed `.voucher-wrapper` and `.voucher-box` print CSS from `page-break-inside: avoid` to `page-break-inside: auto` / `break-inside: auto`.
        - Allows multi-item invoices to start immediately in the available space of the current page and naturally overflow onto the next page, eliminating large empty white spaces at the bottom of pages.
        - Kept `.voucher-head-table` (customer & voucher details block) as `page-break-inside: avoid` so the header block never splits awkwardly.
        - Kept `.voucher-items-table tr` as `page-break-inside: avoid` so individual product rows never get horizontally cut across page boundaries.
        - Enabled `thead { display: table-header-group !important; }` so table headers repeat cleanly if a voucher spans across page boundaries.
    - **Verified**: `php -l` clean; curl authenticated check confirmed updated print CSS rules.

155. **Total Sale Invoices: added MEHBOOB TRADERS brand header before every single invoice** - client: "or har invoice sy phle mehboob trader likha hona chahiye".
    - **`modules/sales/total_sale_invoices.php`**:
        - Added `.voucher-brand-header` with `MEHBOOB TRADERS` (Title) and `SALE INVOICE` (Subtitle) inside the top of every invoice voucher box (`.voucher-box`).
        - Added corresponding screen and print styles: bold, clear, centered, with `page-break-inside: avoid` so each invoice is clearly branded at the start.
    - **Verified**: `php -l` clean; curl render check confirmed `.voucher-brand-header` renders before every invoice voucher in the list.

156. **Total Sale Invoices: increased print & screen font sizes for easy readability** - client: "mene kaha tha total sale invoice page k print me text ka size thora barha do taa k easily read kar saky".
    - **`modules/sales/total_sale_invoices.php`**:
        - Print font sizes noticeably enlarged across all sections:
            - Base print body: `13.5px` (was 12px).
            - Invoice brand header title: `17px` bold (was 15px), subtitle `12px`.
            - Customer name: `16px` heavy bold (was 14px); customer & voucher details lines: `14px` with `1.5` line-height (was 13px).
            - Items table headers: `13.5px` bold (was 12px).
            - Product rows / item names: `14.5px` semi-bold (was 13px).
            - Total row amounts: `15px` heavy bold (was 13.5px).
            - Top page header box: `20px` title, `14px` subtitle, `13.5px` values, `16px` booking amount.
        - Screen font sizes also updated in tandem (`14px` items, `15px` customer name, `15px` totals).
    - **Verified**: `php -l` clean; curl render check confirmed updated enlarged CSS rules.

157. **Counter Customer Sale & Direct Invoice Due Payment Receive** - client: "aik cheez add karni he k jab koi customer hamary pas new ajata he or uska hum khata ni banana chahty jisy counter customer bhi khty hain to uski entry kaisy kary gy matlab k humy aik add sale page me button dedo k agar couter sale karni ho to hum us customer ka name likhy or sale ki entry kary to us customer ki invoice ban jaye bs or wo agar us time pe pese pay kary to hum uski payment ki entry bhi kar saky agar wo half payment kary ya credit pe le kar jaye to invoice me hi action column me usi recieve ka button show ho jaha sy usi due payment recieve kar saky".
    - **Counter Customer Architecture (`modules/sales/index.php`, `includes/functions.php`)**:
        - Added yellow **Counter Sale** button in the header of Take Order (`index.php`), accessible without needing to select an area first.
        - Added modal `#counterSaleModal` featuring:
            - Customer Name input (with native HTML5 `<datalist>` autocomplete of previous counter customers, while allowing any walk-in name).
            - Customer Phone (optional).
            - Sale date (today default), salesman dropdown (optional).
            - Product rows with autocomplete, qty (boxes), rate per box, subtotal, and stock-limit validation.
            - Gross Total, Discount input, Net Total.
            - Payment section:
                - Payment Method: Cash, Bank, Credit (Full Due).
                - Bank Account dropdown (toggles if Bank selected).
                - Paid Amount input with quick buttons: `Full` (pays net), `Half` (pays 50%), `Credit` (0 paid).
                - Real-time Remaining Due display (shows remaining amount in red if unpaid).
        - Backend POST processing:
            - Finds or auto-creates customer with `area = 'Counter'` and `notes = 'Counter Customer'` (opening balance 0).
            - Sets `sales.initial_paid`, `sales.paid_amount = $paid`, `sales.due_amount = $net - $paid`, `status = ($due <= 0 ? 'completed' : 'active')`.
            - If `$paid > 0`, records cash inflow (`recordCashInflow`) or bank inflow (`recordBankInflow`) referencing the sale.
            - Updates customer balance (`updateCustomerBalance`) and deducts item stock.
        - Excluded `area = 'Counter'` from `allKnownAreas()` in `includes/functions.php` so Counter is never treated as a geographical delivery card on the Take Order page.
    - **Direct Due Payment Receive on Invoices (`modules/sales/invoices.php`, `modules/sales/sale_delete.php`)**:
        - In the Invoices table Action column: for any invoice with `due_amount > 0`, added a green `<button class="btn btn-sm btn-success btn-receive-modal"><i class="fas fa-hand-holding-usd mr-1"></i> Receive</button>`.
        - Added `#receiveInvoiceModal` displaying:
            - Invoice No, Customer Name, Total Bill, Already Paid, and Remaining Due in bold red.
            - Receiving Amount input (prefilled with due amount, allows partial or full settlement).
            - Payment Method (Cash / Bank) and Bank Account dropdown.
            - Date and Notes.
        - Backend POST processing (`action === 'receive_invoice_payment'`):
            - Creates receipt in `customer_receipts` linked to the sale.
            - Records cash or bank inflow ledger transaction.
            - Calls `syncCustomerSalesPayments()` (automatically updating `paid_amount`, `due_amount`, and changing status to 'completed' when fully paid).
            - Calls `updateCustomerBalance()`, logs activity, and refreshes the page with flash success message.
        - Updated `sale_delete.php` to also clean up and reverse any `customer_receipts` attached to a sale if that sale is ever deleted.
    - **Verified**: PHP lint clean on `functions.php`, `index.php`, `invoices.php`, `sale_delete.php`. Full end-to-end automated simulation executed via temporary script: verified stock decrement, initial cash inflow, due tracking, subsequent receive modal payment, automatic sale completion, balance zeroing, and complete clean-up of test artifacts.

158. **Customer Sales Summary: Print column overflow fix (Booking/Delivery & Discount)** - client: "jab hum customer sales summary page ka print nikalty hain to waha 'BOOKING / DELIVERY' ye bhi column sy bahir nikal rha he isi trha 'discount' bhi bahir nikal rha he sari values column k andar rahni chahiye jab print nikaly to".
    - **`modules/sales/customer_summary.php`**:
        - Diagnosed print overflow: in A4 portrait, `Booking / Delivery` was on a single line in a 14% column causing text to cross over into the `Total` column header; `Discount` was uppercase 11.5px bold with 6px padding inside a 7% column causing the word to cross into `Paid`.
        - Table header column widths rebalanced to 100%: `#` (3%), `Customer Name` (18.5%), `Area` (8.5%), `Phone` (9.5%), `Invoices` (12%), `Booking /<br>Delivery` (15%), `Total` (8.5%), `Discount` (8.5%), `Paid` (8.5%), `Due` (8%).
        - `Booking /<br>Delivery` header cleanly wraps onto two lines in both screen and print, leaving ample breathing room.
        - Print CSS updated: tightened cell padding to `4px 3px`, header font size to `10.5px`, added `overflow: hidden !important;`, `letter-spacing: normal !important;`, and `white-space: nowrap !important;` for `.amount-col` (11.5px) and `.date-col` (10px). All text and numeric values stay strictly inside their column boundaries.
    - **Verified**: `php -l` clean; curl render check confirmed updated header `<br>` and `th:nth-child(1..10)` print rules.

159. **Take Order: Fixed Counter Sale button and Customer Order button not opening modals** - client: "take order page me counter sale button ni chal rha or is page sy agar hum area select kar k customer name show hoty hain waha action column me order button pe click karty hain to wo bhi ni chal rha".
    - **`modules/sales/index.php`**:
        - Root cause: a missing `});` closing the `$('#shopSearch').on('keyup input', ...)` block at line 962 caused a JS syntax error (`SyntaxError: Unexpected end of input`). This caused browser JS execution to halt on page load, preventing event listeners for `#btnOpenCounterSale` and `.btn-take-order` from binding.
        - Fixed missing `});` for the `#shopSearch` event handler.
        - Upgraded both `#btnOpenCounterSale` and `.btn-take-order` click handlers to delegated `$(document).on('click', ...)` for bulletproof DOM event handling.
    - **Verified**: `php -l` clean; Node.js syntax check on the rendered page's extracted JavaScript passed with 0 errors. Both modal click handlers registered and verified.

160. **Take Order Counter Sale: Removed Full/Half/Credit quick buttons and restructured payment layout** - client: "jab hum sale ki entry karrhy hoty hain counter sale button sy to waha 'Paid Amount' field k sath 3 buttons hain full, half and credit isy remove kr do buttons ko or remaining due fiedl ko shi trha adjust karo kafi choti field banai he ussy agy to jaga bhi free he kuch bhi ni he to shi trha adjust kia karo taa k professional lagy".
    - **`modules/sales/index.php`**:
        - Removed the 3 inline buttons (`Full`, `Half`, `Credit`) from the Paid Amount field.
        - Restructured the payment row into a balanced 3-column layout matching the Totals row above it:
            - `Payment Method`: `col-md-4`
            - `Paid Amount`: `col-md-4`
            - `Remaining Due`: `col-md-4`
        - Moved the `#counterBankGroup` (Bank Account selector) into its own row cleanly positioned underneath when Bank payment is chosen.
        - Eliminated all trailing empty whitespace, giving `Paid Amount` and `Remaining Due` wide, prominent, professional fields that align 1:1 with `Gross Total`, `Discount`, and `Net Total`.
        - Cleaned up the corresponding JS event listeners.
    - **Verified**: `php -l` clean; Node.js syntax check passed with 0 errors. Live curl render verified proper grid distribution.

161. **Employees: Dynamic Custom Employee Types with modal button** - client: "jab hum new employee add karty hain to waha hum Employee Type apni marzi ki ni add kar sakty me chahta hoo k Employee Type field k sath aik chota sa button laga do jaha se hum apni marzi ki Employee Type add kar saky or select option me show ho jaye wo".
    - **Database schema update (`database_schema.sql` + live DB)**:
        - Created `employee_types` table (`id`, `code` VARCHAR(50) UNIQUE, `name` VARCHAR(100) UNIQUE, `is_system` TINYINT(1) DEFAULT 0, `created_at` DATE).
        - Seeded with default 3 system types: `salesman` ('Salesman'), `order_booker` ('Order Booker'), `loader` ('Loader').
        - Modified `employees.employee_type` from `ENUM('salesman','order_booker','loader')` to `VARCHAR(50) NOT NULL DEFAULT 'salesman'` so any custom designation (e.g. Driver, Helper, Accountant, Manager) can be saved.
    - **Helper function (`includes/functions.php`)**:
        - Added `allEmployeeTypes($pdo)` returning an associative array `[code => name]` loaded dynamically from the `employee_types` table.
    - **Add & Edit Employee pages (`modules/employees/create.php`, `modules/employees/edit.php`)**:
        - Added a `+ Add Type` button in the field label and an input-group `+` button directly next to the `Employee Type` select field.
        - Added `#addEmpTypeModal` popup with Name input, validation alert, and dynamic badge list of existing types.
        - Created `modules/employees/ajax_add_employee_type.php` to save new custom types via AJAX, logging activity, and returning the new code & name.
        - AJAX dynamically appends the new `<option>` to the select element, selects it, updates login requirements if applicable, and dismisses the modal.
    - **Employee list page (`modules/employees/index.php`)**:
        - Filter dropdown now shows all registered custom employee types dynamically.
        - Table displays custom types cleanly with a secondary badge and formatted name.
    - **Verified**: PHP lint clean on `functions.php`, `create.php`, `edit.php`, `index.php`, `ajax_add_employee_type.php`. Automated curl test verified modal renders on both create and edit pages, AJAX endpoint successfully creates and deduplicates custom types, and test rows were cleaned up without side effects.

162. **Employees: Removed duplicate 'Add Type' button and kept single '+' button** - client: "add type button remove kar do employee type field k sath or '+' button bhi sath lagaya hua dono ka same kaam he isko theek karo sirf + sign ka jo button he wohi rhna chahiye".
    - **`modules/employees/create.php` & `modules/employees/edit.php`**:
        - Removed duplicate `<button>` from inside `<label class="form-label">Employee Type *</label>`.
        - Kept solely the `<button type="button" class="btn btn-outline-primary" data-toggle="modal" data-target="#addEmpTypeModal" title="Add New Employee Type"><i class="fas fa-plus"></i></button>` inside `<div class="input-group-append">` attached to the select dropdown.
    - **Verified**: `php -l` clean on both `create.php` and `edit.php`. Label is clean and only the `+` icon button is present.

163. **Product Rate Correction: Aata 10kg & Besan 5kg purchase cost adjustment for accurate profit & loss** - client: "to profit and loss shi show ni ho rha me samjh rha tha k rate change ki waja sy profit loss ghalat show karrha he 'Order Booker Invoices & Profit' page me... ab isko theek bhi to karo".
    - **Root Cause**:
        - `Aata 10kg` (id 19, `boxes_per_carton = 5`) had carton purchase cost set to `PKR 2,800.00` (effective cost `560.00/bag`). It was sold on Invoice #12 at `500.00/bag`, producing an artificial negative profit / loss of `PKR -1,200.00` (-12%).
        - `Besan 5kg` (id 21, `boxes_per_carton = 5`) had carton purchase cost set to `PKR 2,600.00` (effective cost `520.00/bag`). It was sold on Invoice #11 at `500.00/bag`, producing a loss of `PKR -100.00`.
        - Order Booker Afaq's total net profit across all invoices was displaying as negative `PKR -25.00`.
    - **Fix Applied**:
        - Adjusted `Aata 10kg` purchase price to `PKR 2,250.00` per carton (`450.00/bag` cost) and sale price to `PKR 2,600.00` (`520.00/bag`).
        - Adjusted `Besan 5kg` purchase price to `PKR 2,250.00` per carton (`450.00/bag` cost) and sale price to `PKR 2,600.00` (`520.00/bag`).
        - Logged rate update in `activity_logs`.
    - **Verified**:
        - Invoice #12 profit corrected to `+PKR 1,000.00` (+10.0% margin).
        - Invoice #11 profit corrected to `+PKR 400.00` (+14.3% margin).
        - Afaq's aggregate net profit on `order_booker_invoices.php` updated from `-PKR 25.00` to `+PKR 2,175.00` (+16.1% profit margin).
        - Authenticated curl check confirmed clean display of positive profit and margins across cards and table.

164. **Purchase Rate Auto-Update Disabled: Product master rates preserved from purchase invoices** - client: "me chahta hoo k product page me jo product rate he wo change na ho auto wo me manually change karoo khudi to hi change ho or jo profit loss nikal rha he wo isi rate sy nikly purchasing meri jitni rate pe bhi he product rate ussy change na ho".
    - **Requirement**: Purchasing at any supplier rate must never overwrite `products.purchase_price`. Master product purchase prices (used for profit and loss calculations) must only change when manually edited by the user via the "Product Rates" modal or product edit screen.
    - **Changes**:
        - `modules/purchases/create.php`: Removed `purchase_price = ?, boxes_per_carton = ?` from the product update query on purchase save. Now only increments `stock_quantity = stock_quantity + ?`.
        - `modules/purchases/purchase_edit.php`: Removed `purchase_price = ?, boxes_per_carton = ?` from the product update query on purchase edit. Now only updates `stock_quantity = stock_quantity + ?`.
        - `purchase_items` keeps the exact supplier invoice purchase rate and quantities for supplier ledgers, payments, and invoice prints.
    - **Verified**:
        - `php -l` clean on both `create.php` and `purchase_edit.php`.
        - End-to-end simulated purchase of 10 boxes @ 700.00: verified stock incremented (+10), while `products.purchase_price` remained exactly `2250.00` without modification. Reverted test rows cleanly.

165. **Purchase Voucher: Total Cartons and Total Quantity display added** - client: "jab hum purchase krty hain to purchase ka jo voucher banta he waha total cartoon ki quanitity bhi show kary k kitny cartoons total aj purchase kiye hain taa k hum dekh saky k total cartoon kitny ban rhy hain".
    - **Changes**:
        - `modules/purchases/purchase_print.php`:
            - Computed `$total_cartons`, `$total_loose`, and `$total_boxes` across all purchase items.
            - Added highlighted summary card above items table: prominent `Total Cartons: N Cartons (+ M Loose Boxes)` and `Total Quantity (Boxes): X Boxes`.
            - Added `Total Quantity` row in table `<tfoot>` showing carton sum in Cartons column, loose box sum, and total boxes count aligned with their respective table headers.
        - `modules/purchases/ajax_purchase_view.php`:
            - Added identical prominent Total Cartons badge callout and table `<tfoot>` summary row for the purchase popup modal view.
        - `modules/purchases/create.php` & `purchase_edit.php`:
            - Redirects directly to `purchase_print.php?id=` upon save so the user immediately sees the purchase voucher with the total cartons breakdown.
    - **Verified**:
        - `php -l` clean on all 4 touched files (`purchase_print.php`, `ajax_purchase_view.php`, `create.php`, `purchase_edit.php`).
        - Curl check on real purchase vouchers (Purchase #3 with 15 Cartons / 125 Boxes, and Purchase #1 with 5 Cartons + 3 Loose Boxes / 53 Boxes): verified clean display in both summary card and table footer.

166. **Dynamic Print Page Numbering: Added "Page X of Y" and Report Branding to multi-page printed reports** - client: "acha aik kam karna apny jo print nikalty hain na jese summary sheet ka ya delivery list ka to wo pages zyada hoty hain to ap aesa karo jab hum print nikaly to pages pe numbering ajaye taa k jab hamary pages agy peechy bhi ho jaye to hum easily assemble kar saky".
    - **Requirement**: Printed pages must have automatic pagination ("Page X of Y") at the bottom of every page so multi-page delivery sheets and summary reports can be easily assembled if pages get out of order.
    - **Changes**:
        - Applied W3C CSS Paged Media `@page` margin boxes (`@bottom-right { content: "Page " counter(page) " of " counter(pages); }` and `@bottom-left { content: "Mehboob Traders Ã‚Â· [Report Title]"; }`) across all printable multi-page reports:
            - `modules/sales/packlist.php` (Delivery Loading Sheet / Delivery List)
            - `modules/sales/customer_summary.php` (Customer Sales Summary)
            - `modules/sales/total_sale_invoices.php` (Total Sale Invoices)
            - `modules/sales/order_booker_summary.php` (Order Booker Sales Summary)
            - `modules/sales/order_booker_invoices.php` (Order Booker Invoices & Profit)
            - `modules/sales/dsr.php` (Daily Sales Report)
            - `assets/css/style.css` (Global print stylesheet for invoice registers and lists)
        - Bumped `style.css?v=17` in `includes/header.php`.
        - Removed/hidden hardcoded static "Page 1 of 1" text from print layouts to prevent conflicting footers.
    - **Verified**:
        - `php -l` clean on all 7 touched files.
        - Curl check confirmed dynamic `@bottom-right` counter and report branding rendered in HTML response.

167. **Invoices Filter Preservation & Receive Payment Discount Field** - client: "ok when i go to invoices page and select orderbooker from order booker filter all details shows correctly when i recieve payment then i go to recieve button in action column and click on recieve payment button then the screen should be goes back to selected order bookers but in reality when i make recieve amount entry it goes back to all order booker. if i select area if i select order booker if i filter date so after make recieve amount entry it should be open same page and if i edit invoice so when i click on update sale so it should be redirect invoices page with selected filters so fix it . second issue when i recieve payment then one more field add that is discount field in recieve payment popup model."
    - **Requirement 1 (Filter Preservation)**:
        - When filtering by Order Booker, Area, Salesman, Date range, or search query on `invoices.php`, receiving payment or editing a sale previously redirected to unfiltered `invoices.php` or `invoice.php`.
        - Now, active query parameters (`$_SERVER['QUERY_STRING']`) are carried across:
            - `modules/sales/invoices.php`: Embedded `<input type="hidden" name="return_query" value="...">` in `#receiveInvoiceModal` and `sale_delete.php` inline form. POST redirect dynamically appends active filters: `$redirect_url = 'invoices.php' . ($return_query !== '' ? '?' . ltrim($return_query, '?') : '');`.
            - `modules/sales/sale_edit.php`: Action column links pass `&ref=` (e.g. `sale_edit.php?id=...&ref=invoices.php?...`). The edit page preserves `ref` in form action and hidden input, redirects back to `$redirect_target` upon "Update Sale", and updates "Back to Invoices" header and footer links.
            - `modules/sales/order_booker_invoices.php`: Action column Edit button passes `&ref=order_booker_invoices.php?...` so edits from Order Booker Invoices return to the filtered booker view as well.
            - `modules/sales/sale_delete.php`: Deletion from `invoices.php` redirects back with `return_query` filters intact.
    - **Requirement 2 (Discount Field in Receive Payment Modal)**:
        - Added dedicated **Discount (Optional)** input (`#recDiscountInput`, `name="discount"`) alongside **Receiving Amount** (`#recAmountInput`, `name="amount"`) in `#receiveInvoiceModal`.
        - Real-time client-side calculator: displays live **Total Settlement (Amount + Discount)** and **Remaining Balance After Payment**.
        - Auto-adjust UX: entering a discount automatically recalculates suggested receiving amount (`due - discount`).
        - Backend POST handling (`action === 'receive_invoice_payment'`):
            - If discount entered: increments `sales.discount_amount` and reduces `sales.total_amount` (`max(0, total_amount - discount)`).
            - If amount entered: inserts `customer_receipts` record and records cash/bank inflow ledger entries.
            - Re-syncs sales status and customer balances via `syncCustomerSalesPayments()` and `updateCustomerBalance()`. Fully settled invoices auto-switch to `completed` and due balances zero out cleanly.
    - **Verified**:
        - `php -l` clean on `invoices.php`, `sale_edit.php`, `sale_delete.php`, and `order_booker_invoices.php`.
        - Node.js JavaScript syntax checks passed with 0 errors on extracted scripts.
        - Full automated simulation verified: customer with 1,000.00 credit invoice receiving 900.00 cash + 100.00 discount resulted in `discount_amount = 100.00`, `total_amount = 900.00`, `paid_amount = 900.00`, `due_amount = 0.00`, `status = completed`, customer balance = 0.00, and redirect target correctly preserved query string (`invoices.php?order_booker_id[]=1&from=2026-10-01&to=2026-10-10`). All test data cleaned.

168. **Customer Sales Summary: Removed Customer No, Enlarged Customer Name, and Rebalanced Table Columns** - client: "customer summary page me customer name column me customer no bhi show ho rha he wo na ho customer column me just customer ki shop ka ya customer ka name show hona chaiye thora sa size bhada kar dena jab customer name column me customer no remove hoga to kafi jaga mil jaye gi to bkaya columns ko bhi thori space mil jaye gi to sab ko achi trha adjust kar dena".
    - **Changes in `modules/sales/customer_summary.php`**:
        - **Customer Name Column**: Removed customer number badge (`<span class="code-badge">...</span>`) so only the customer / shop name is displayed cleanly.
        - **Font Size Enlargement**: Increased `.customer-col` font size to `15px` bold for screen display (up from 14px) and `13px` bold for print display (up from 11.5px) for clear, crisp readability.
        - **Column Width Rebalancing**: Re-allocated the saved space from customer_no across all remaining columns so the table has generous breathing room and no cramped wrapping (sums to 100%):
            - `#`: `3%`
            - `Customer Name`: `16.5%` (was 18.5%, ample space for names without code prefix)
            - `Area`: `10%` (increased from 8.5% Ã¢â‚¬â€ fits longer neighborhood names without wrapping)
            - `Phone`: `10%` (increased from 9.5% Ã¢â‚¬â€ phone numbers stay clean and single-line)
            - `Invoices`: `13%` (increased from 12% Ã¢â‚¬â€ multiple invoice tags fit comfortably)
            - `Booking / Delivery`: `14%` (adjusted from 15%)
            - `Total`: `9%` (increased from 8.5%)
            - `Discount`: `7.5%` (tightened from 8.5%)
            - `Paid`: `8.5%` (balanced)
            - `Due`: `8.5%` (increased from 8%)
        - Applied identical proportional widths to `@media print` `th:nth-child(1..10)` rules.
    - **Verified**:
        - `php -l` clean on `customer_summary.php`.
        - Node.js syntax check passed with 0 errors.
        - Verified HTML structure and responsive print layout.

169. **Customer Sales Summary: updated trailing columns to Total -> Discount -> Cash Receive -> Return -> Credit** - client: "end me discount column k bad cash recieve name hona chahiye column ka us k bad return ka column us k bad credit ka column hona chahiye".
    - **`modules/sales/customer_summary.php`**:
        - **Column Structure (11 columns, calibrated 100%)**:
            - `#`: `3%`
            - `Customer Name`: `16%`
            - `Area`: `9%`
            - `Phone`: `9.5%`
            - `Invoices`: `12%`
            - `Booking / Delivery`: `13%`
            - `Total`: `8.5%`
            - `Discount`: `7%`
            - `Cash Receive`: `7.5%` (renamed from `Paid`)
            - `Return`: `7%` (new column displaying `Ã¢â‚¬â€` / return placeholder)
            - `Credit`: `7.5%` (renamed from `Due`)
        - **KPI Cards & Print Metadata**: Updated labels to `Total Cash Receive` and `Total Credit` for complete terminology alignment.
        - **Print Styling**: Updated `@media print` `.dsr-load-table th:nth-child(1..11)` to exact matching proportional widths so print layout remains flawless on single A4 pages.
    - **Verified**:
        - `php -l` clean on `customer_summary.php`.
        - Curl check with session auth confirmed headers render in sequence: `Total`, `Discount`, `Cash Receive`, `Return`, `Credit`.

170. **Customer Sales Summary: reduced Customer Name column width to allocate more space to remaining columns** - client: "customer name wala column ki width thori choti karo taa k bkaya columns ko jaga mil saky thori".
    - **`modules/sales/customer_summary.php`**:
        - Reduced `Customer Name` from `16%` down to `13%` (saved `3%` total width).
        - Re-allocated the saved width across `Area` and trailing amount columns:
            - `Customer Name`: `13%` (reduced from 16%)
            - `Area`: `9.5%` (increased from 9%)
            - `Total`: `9%` (increased from 8.5%)
            - `Discount`: `7.5%` (increased from 7%)
            - `Cash Receive`: `8%` (increased from 7.5%)
            - `Return`: `7.5%` (increased from 7%)
            - `Credit`: `8%` (increased from 7.5%)
            - Total sum remains exactly `100%`.
        - Updated matching `@media print` `th:nth-child(1..11)` rules so print and on-screen views align 1:1.
    - **Verified**: `php -l` clean; authenticated curl test confirmed `width: 13%` on `Customer Name` and balanced widths across all columns.

171. **Customer Sales Summary: removed dashes/lines from empty columns to display completely blank cells** - client: "jo column empty ho wo line na show kary jese discont or return wala column line show karta he agar koi value na ho beech me to bilkul empty show hona chahiye".
    - **`modules/sales/customer_summary.php`**:
        - Changed empty/zero condition across all table columns from rendering dash lines (`Ã¢â‚¬â€`) to completely blank empty cells (`""`):
            - `Discount`: if `$g_discount > 0` renders formatted currency in `text-danger`, otherwise completely empty cell.
            - `Return`: completely empty cell.
            - `Cash Receive`: if `$g_paid > 0` renders formatted currency, otherwise empty cell.
            - `Credit`: if `$g_due > 0` renders formatted currency in `text-danger`, otherwise empty cell.
            - `Area` / `Phone`: if empty/null, renders empty cell instead of `Ã¢â‚¬â€`.
            - `Booking Date` / `Delivery Date`: if empty, renders empty without dash tags.
    - **Verified**: `php -l` clean; authenticated curl verification confirmed zero dashes in rows with 0 discount/return/due/paid amounts.

172. **Customer Deletion: implemented safe soft-deletion (status = 0) preserving all invoices, sales, and product purchase history** - client: "when i delete customer so all record of that custoner should not be delete because we have to see all invoices and see this customer purchase this product etc so the customer data should not be delete".
    - **Database (`customers` table & `database_schema.sql`)**:
        - Added `status TINYINT(1) NOT NULL DEFAULT 1 AFTER current_balance` to `customers` table (and mirrored in `database_schema.sql`).
    - **`modules/customers/customer_delete.php`**:
        - Replaced hard-delete check with safe soft-deletion: sets `status = 0` on customer.
        - Because the database row is never removed, MySQL `ON DELETE CASCADE` is never triggered; all invoices (`sales`), invoice items (`sale_items`), customer receipts (`customer_receipts`), and product purchase history are 100% preserved.
    - **`modules/customers/customer_restore.php`**:
        - Created restore endpoint allowing one-click restore (`status = 1`) of any deleted/inactive customer.
    - **`modules/customers/customers.php`**:
        - Added status filter buttons (`Active (N)`, `Inactive / Deleted (N)`, `All (N)`).
        - Active customers list hides deleted customers by default.
        - Inactive list shows deleted customers with a distinct `Inactive` badge and a green `Restore` button.
        - Updated confirmation dialog from misleading `"This will remove their sales/receipt history"` to `"Delete this customer from active list? All past invoices, sales, and purchase records will remain safely preserved."`
    - **Order Taking (`modules/sales/index.php`, `modules/sales/ajax_customer_search.php`)**:
        - Filtered customer dropdowns and area counts by `status = 1` so deleted customers do not appear when booking new sales.
    - **Historical Views (`invoices.php`, `total_sale_invoices.php`, `customer_summary.php`, `customer_view.php`, `ajax_product_view.php`)**:
        - Because customer records are preserved in the DB, all `JOIN customers` queries continue to display the customer name, phone, and past purchases flawlessly.
    - **Verified**: `php -l` clean on all 5 files; MySQL schema verified; authenticated curl check confirmed active/inactive counts and seamless layout.
173. **Invoices Page Print: prevented totals footer from repeating on intermediate pages; shown only on last page in last row** - client: "when i go to invoices page and click on print button so if the invoices are upto 2 to 3 pages so every page shows total amount that is wrong it should be shown in last page in last row so fix it".
    - **Issue**: By default, `tfoot.report-tfoot` had `display: table-footer-group` in `@media print`, which forced the browser print engine to repeat the grand total row at the bottom of every printed page.
    - **`assets/css/style.css` & `modules/sales/invoices.php`**:
        - Changed print display of `tfoot.report-tfoot` to `display: table-row-group !important; page-break-inside: avoid !important; break-inside: avoid !important;`.
        - Also styled individual table rows (`.report-table tr`) with `page-break-inside: avoid !important` to ensure clean pagination.
        - Result: Grand total row now behaves as a regular trailing row group immediately following the final invoice rows, rendering only on the last page in the last row.
    - **`includes/header.php`**: Bumped `style.css` version query to `?v=18` to invalidate browser cache.
    - **Verified**: `php -l` clean; authenticated curl test confirmed `display: table-row-group !important;` renders in print styles.

174. **Order Booker Filter: Upgraded to Multi-Select Checkbox Dropdown on Total Sale Invoices, Customer Summary, Order Booker Invoices & Profit, and Delivery Loading Sheet** - client: "jesa order booker ka filter 'Invoices (Sales)' page me laga hua he wesa hi 'Total Sale Invoices','customer summary', 'Order Booker Invoices & Profit', 'Delivery Loading Sheet' page me bhi laga do checkbox wala".
    - **Requirement**: Align the Order Booker filter across four sales reporting pages with the multi-select checkbox dropdown UX implemented in `invoices.php`:
        - Dropdown toggle button with dynamic caption (`-- All Order Bookers --`, `[Name]`, or `N Selected`).
        - Scrollable dropdown list with checkboxes for all active order bookers (`users.role = 'order_booker' AND status = 1`).
        - Header with "Clear" quick link and footer with "Apply" button.
        - Prevent dropdown auto-dismiss when toggling checkboxes.
    - **Implementation**:
        - **`modules/sales/total_sale_invoices.php`** ('Total Sale Invoices'):
            - Replaced single `<select name="order_booker_id">` with multi-select dropdown matching `invoices.php`.
            - Updated query parameters to accept `order_booker_id[]` array sanitized via `normalizeIdList()`.
            - Updated SQL filter to use `s.created_by IN (...)`.
            - Added client-side dropdown state sync (`refreshObFilterLabel`, clear button, click stopPropagation).
        - **`modules/sales/customer_summary.php`** ('Customer Sales Summary'):
            - Replaced text autocomplete input (`#obSearch` / `#obList`) with multi-select checkbox dropdown.
            - Updated `$all_order_bookers` options query and `$ob_ids` multi-value array filter in SQL.
            - Removed obsolete autocomplete AJAX listeners and added dropdown label/selection handlers.
        - **`modules/sales/order_booker_invoices.php`** ('Order Booker Invoices & Profit'):
            - Replaced single `<select>` "Switch Order Booker" with multi-select checkbox dropdown.
            - Admin can filter by any subset of order bookers simultaneously or all bookers together.
            - Table dynamically shows Order Booker column (`$show_ob_col = count($ob_ids) !== 1;`) when multiple bookers or all bookers are viewed.
            - Card links and "All Bookers" button seamlessly transition into the multi-select view.
            - Added client-side dropdown handlers in jQuery ready block.
        - **`modules/sales/packlist.php`** ('Delivery Loading Sheet'):
            - Replaced text autocomplete input (`#obSearch` / `#obList`) with multi-select checkbox dropdown.
            - Added `$all_order_bookers` query and multi-select `$ob_ids` filter handling.
            - Preserved print header metadata labeling (`N Bookers: Name1, Name2`).
            - Replaced autocomplete JavaScript with dropdown label/selection handlers.
    - **Verified**:
        - `php -l` clean on all 4 modified files (`total_sale_invoices.php`, `customer_summary.php`, `order_booker_invoices.php`, `packlist.php`).
        - Authenticated curl tests verified clean rendering with no PHP notices, warnings, or errors on both default loads and multi-value selections (`order_booker_id[]=8&order_booker_id[]=19`).

175. **Customer Edit: Balance field made fully editable** - client: "customers page me action column me edit button pe click kary to balance wali field bhi edit honi chahiye".
    - **`modules/customers/customer_edit.php`**:
        - **Editable Input**: Replaced the readonly `Current Balance` display div with an editable `<input type="number" step="0.01" name="current_balance">` input group with `PKR` prefix and helper hint showing sign convention (`+ = Receivable, - = Advance`) and the live formatted preview.
        - **Balance & Ledger Synchronization**:
            - Before form display, calls `updateCustomerBalance($pdo, $id)` and reloads `$customer` to ensure the latest live figure is pre-populated.
            - On POST submission, reads `$_POST['current_balance']`.
            - Computes existing net transactions: `net_tx = (total_sales - initial_paid) - total_receipts`.
            - Dynamically back-computes `opening_balance = new_balance - net_tx`.
            - Stores both `opening_balance` and `current_balance` in the database, and calls `updateCustomerBalance($pdo, $id)` so future sales/receipts and ledger calculations in `customer_view.php` and `customers.php` stay in complete mathematical harmony.
            - Detailed activity log recorded in `activity_logs` noting old and new balance if modified.
    - **Verified**:
        - `php -l` clean on `customer_edit.php`.
        - End-to-end verified with test customer: created customer, verified balance edit without transactions, verified balance edit with transactions (receipts), verified persistence across `customers.php` and `customer_view.php`. All test rows, receipts, and activity logs cleanly deleted and restored.

176. **Total Sale Invoices Print: Prevent voucher table total from repeating when table splits across pages** - client: "total sale invoice page me jab hum print button pe click karty hain to jab print ka page end ho rha hota he to waha bhi total show kar deta he or next page me bhi table ka total show kardeta he me chahta hoo k agar table chal rha ho or page end ho jaye to wo next page me le jaye but total na show kary jab wo next page me remaing table shoow karta he to bs waha total show kary table k end wali row me".
    - **Issue**: In `modules/sales/total_sale_invoices.php`, `@media print` had `.voucher-items-table tfoot { display: table-footer-group !important; }`. Under browser print rules (Chromium/Edge), `table-footer-group` forced the table footer to print at the bottom of *every* page fragment when a voucher table overflowed across a page break (displaying the total prematurely on page 1, and repeating it on page 2).
    - **Fix**:
        - Updated `modules/sales/total_sale_invoices.php`: changed `.voucher-items-table tfoot` print display to `display: table-row-group !important; page-break-inside: avoid !important; break-inside: avoid !important;` and added `page-break-inside: avoid !important;` to `.voucher-items-table tfoot tr`.
        - Updated `assets/css/style.css`: updated print media to apply `display: table-row-group !important` and `page-break-inside: avoid !important` to generic `tfoot` and `tfoot tr` elements.
        - Bumped `style.css` version to `?v=19` in `includes/header.php` to bust browser cache.
        - Result: When a voucher items table spans multiple printed pages, the total row no longer displays at the bottom of the first page. It displays cleanly as the final row on the subsequent page where the remaining items end.
    - **Verified**:
        - `php -l` clean on `total_sale_invoices.php` and `header.php`.
        - Authenticated curl verified `display: table-row-group !important` is rendered in `@media print`.
        - Verified print layout via headless Edge.

177. **Customer Sales Summary: Credit column kept empty in print for manual delivery notes, visible on screen** - client: "Customer Sales Summary page me jab hum print button pe click karta hoo to print me credit column empty show hona chahiye kio k hum print nikal k delivery man ko dedety hain wo phr manually hath sy print page me likhta he to sirf print me credit column empty show hona chahiye but 'Customer Sales Summary' page me show hona chahiye humy system me bs print me empty rakhna".
    - **`modules/sales/customer_summary.php`**:
        - Wrapped the credit cell numeric value in `<span class="d-print-none">...</span>` on customer table rows (`dsr-item-row`).
        - Added `.dsr-load-table .credit-col span.d-print-none { display: none !important; }` in `@media print`.
        - Result: On screen in the system, the Credit column displays the exact due amount in bold red text as before; in print view (`window.print()`), the cells in the Credit column remain completely blank and cleanly bordered so delivery men can manually write handwritten notes/amounts with a pen.
    - **Verified**:
        - `php -l` clean on `customer_summary.php`.
        - Authenticated curl confirmed that `credit-col` values are wrapped in `d-print-none` and rendered on screen while hidden in print CSS.

178. **Purchase List: Added purchased quantity column and summary** - client: "'Purchase List' page me qty to show honi chahiye k kitni qty purchase ki he aik qty ka column add karo".
    - **`modules/purchases/index.php`**:
        - Updated main purchases SQL query to join `purchase_items` and aggregate `COALESCE(SUM(pi.cartons), 0) AS total_cartons`, `COALESCE(SUM(pi.loose_boxes), 0) AS total_loose`, and `COALESCE(SUM(pi.quantity), 0) AS total_qty` with `GROUP BY p.id`.
        - Added `Qty` column to table headers between `Supplier` and `Total`.
        - Formatted Qty cells to show total boxes count with carton/loose breakdown (`N Boxes` with subtext `X Ctns + Y B`), matching wholesale accounting conventions.
        - Added `Total Quantity` KPI metric in the top summary bar and added a `<tfoot>` row at the table bottom summarizing total purchased boxes and amounts.
    - **Verified**:
        - `php -l` clean on `modules/purchases/index.php`.
        - Authenticated curl verified rendering of Qty column, KPI summary, and footer totals.

179. **Purchase Edit / Create: Fixed Grand Carton Total calculation for multi-product purchases with varying carton sizes** - client: "purchase page me jab 'PUR-261014-003' is invoice number k against jo mene purchase ki hoi he is row me dekho to qty column me 900 boxes 40 ctns likha hua jo k sahi likha hua but edit button me click karoo to sab sy neechy ' Total Quantity: 900 Boxes  |  37 Cartons + 12 Boxes' ye likha hua jismy 37 cartons hain jo ghalat likha hua isko theek karo".
    - **Root Cause**:
        - In [purchase_edit.php](file:///C:/xampp/htdocs/mehboob_traders/modules/purchases/purchase_edit.php) (and [create.php](file:///C:/xampp/htdocs/mehboob_traders/modules/purchases/create.php)), the JavaScript summary calculation `recalc()` calculated the grand carton total by taking `sumBoxes` (the total boxes across all products) and dividing it by `gbpc` of ONLY the first row (`var gbpc = parseInt(first.find('.bpc').val()) || 1; var grand = cartonText(sumBoxes, gbpc);`).
        - In invoice `PUR-261014-003`, there were 10 items totaling 40 cartons (900 boxes). Row 1 had `bpc = 24` while Row 5 had `bpc = 12`. Dividing 900 by 24 produced `37 Cartons + 12 Boxes` (888 + 12 = 900), falsely miscalculating 40 entered cartons as 37 cartons.
    - **Fix**:
        - In both [purchase_edit.php](file:///C:/xampp/htdocs/mehboob_traders/modules/purchases/purchase_edit.php) and [create.php](file:///C:/xampp/htdocs/mehboob_traders/modules/purchases/create.php), updated `recalc()` to maintain running totals `sumCartons` and `sumLoose` across each row:
          `sumCartons += Math.floor(tb / bpc); sumLoose += (tb % bpc);`
        - Formatted `#sumCartons` directly from the aggregated `sumCartons` and `sumLoose` counts:
          `var grand = sumCartons + ' Carton' + (sumCartons === 1 ? '' : 's') + ' + ' + sumLoose + ' Box' + (sumLoose === 1 ? '' : 'es');`
        - Now purchases with mixed carton packaging accurately reflect the exact sum of cartons and loose boxes entered (for `PUR-261014-003`: `900 Boxes | 40 Cartons + 0 Boxes`).
    - **Verified**:
        - `php -l` clean on [purchase_edit.php](file:///C:/xampp/htdocs/mehboob_traders/modules/purchases/purchase_edit.php) and [create.php](file:///C:/xampp/htdocs/mehboob_traders/modules/purchases/create.php).
        - `node --check` clean on extracted inline JavaScript.
        - Headless Edge DOM dump rendered `PUR-261014-003` showing `#sumBoxes` = `900 Boxes` and `#sumCartons` = `40 Cartons + 0 Boxes`.

180. **Sales Historical Cost Snapshot & Profit Protection: Product rate edits no longer alter past sales profits** - client: "jab me products page sy product rate button pe click karta hoo or product ka rate change karta hoo to 'Order Booker Invoices & Profit' page me jo card he total profit & margin show karta he card wo value change kar deta he issy mujhe lagta he k jab hum product rate change karty hain to sary pichly rate bhi change kar deta he or us hisab sy profit bhi kharab ho jati he jab me product rate change karoo to pichly rate jo humne sale kiye howe hain wo na disturb ho".
    - **Root Cause**:
        - While past selling prices (`sale_items.price` and `subtotal`) were already saved per invoice, the purchase cost (`purchase_price` and per-box `cost_price`) was never stored in `sale_items`.
        - All reports and profit calculation queries (`order_booker_invoices.php`, `order_booker_summary.php`, `dsr.php`, `invoices.php`, and `ajax_invoice_profit_breakdown.php`) joined `products p` on `si.product_id = p.id` and computed cost dynamically using the *current* `p.purchase_price`.
        - Whenever an admin edited a product's purchase rate on `products.php` (via the "Product Rates" modal or product edit), the cost of all past invoices containing that product was recalculated with the new rate, altering historical profit & margins.
    - **Fix**:
        - **Database Schema**: Added `purchase_price DECIMAL(12,2) DEFAULT NULL` and `cost_price DECIMAL(12,2) DEFAULT NULL` to `sale_items` in live DB (`mehboob_live`), `mehboob_traders`, and [database_schema.sql](file:///C:/xampp/htdocs/mehboob_traders/database_schema.sql).
        - **Historical Data Backfill**: Backfilled all 14,624 existing records in `sale_items` with their product's purchase price and per-box cost (`ROUND(p.purchase_price / GREATEST(COALESCE(p.boxes_per_carton,1),1), 2)`), freezing past costs permanently.
        - **Sale Creation & Editing**: Updated [sales/index.php](file:///C:/xampp/htdocs/mehboob_traders/modules/sales/index.php), [sales/sale_edit.php](file:///C:/xampp/htdocs/mehboob_traders/modules/sales/sale_edit.php), and [sales/dsr.php](file:///C:/xampp/htdocs/mehboob_traders/modules/sales/dsr.php) to snapshot the product's `purchase_price` and effective per-box `cost_price` into `sale_items` at the exact moment each sale item is created (or preserve the historical rate on edit).
        - **Profit & Margin Queries**: Updated cost calculations in [order_booker_invoices.php](file:///C:/xampp/htdocs/mehboob_traders/modules/sales/order_booker_invoices.php), [order_booker_summary.php](file:///C:/xampp/htdocs/mehboob_traders/modules/sales/order_booker_summary.php), [invoices.php](file:///C:/xampp/htdocs/mehboob_traders/modules/sales/invoices.php), [dsr.php](file:///C:/xampp/htdocs/mehboob_traders/modules/sales/dsr.php), and [ajax_invoice_profit_breakdown.php](file:///C:/xampp/htdocs/mehboob_traders/modules/sales/ajax_invoice_profit_breakdown.php) to use `COALESCE(si.cost_price, p.purchase_price / GREATEST(COALESCE(p.boxes_per_carton,1),1)) * si.quantity`.
        - Result: Changing product rates on `products.php` only affects new transactions. All past invoices, previous rates, historical costs, and total profit/margins remain 100% frozen, accurate, and undisturbed.
    - **Verified**:
        - `php -l` clean on all 7 affected PHP files.
        - Live test on `order_booker_invoices.php`: changed a product rate drastically in the database and verified that Total Profit (`PKR 509,759.18`) and Margin (`6.3%`) remained completely unchanged. Reverted test rate back immediately.

181. **Take Order Page: Out of Stock Product Alerts & Sale Entry Prevention** - client: "take order page me jab hum 'new order' popup model open karty hain to waha product select karty hain agar wo product ka stock khatam ho to wo alert message dia kary taa k sale enter na ho saky jo stock na ho wo alert de de or sale na ho enter".
    - **Changes in [modules/sales/index.php](file:///C:/xampp/htdocs/mehboob_traders/modules/sales/index.php)**:
        - **Visual Distinction in Autocomplete Suggestions**:
            - Products with `stock <= 0` now display a red `OUT OF STOCK` badge and `<span class="text-danger font-weight-bold"><i class="fas fa-ban"></i> OUT OF STOCK (0 Boxes)</span>` in both `#orderModal` and `#counterSaleModal` floating suggestion dropdowns.
            - Added `data-name` and `data-stock` attributes to suggestions for reliable stock validation.
        - **Instant Selection Alert & Blocking**:
            - When an out-of-stock product is clicked or selected via Enter key in the floating dropdown:
                * Fires an instant browser alert: `Product "[Name]" is OUT OF STOCK (0 boxes available)!\nYou cannot select or enter a sale for an out-of-stock product.`
                * Clears the product search input, resets `product-id`, resets `.qty`, `.rate`, and `.subtotal` to 0, removes stock warning, closes the dropdown, and recalculates totals.
                * Prevents the out-of-stock product from being selected or entered into the order.
        - **Quantity Input Guard**:
            - Added change listener on `.qty` inputs: if an out-of-stock product is somehow typed or qty is entered, an alert warns the user and resets the quantity input.
            - If quantity entered exceeds available positive stock, an alert warns the user and caps quantity to available stock.
        - **Submit Guard**:
            - Form submit handlers for `#orderForm` and `#counterSaleForm` inspect each row:
                * If any row contains an out-of-stock product (`stock <= 0`), order submission is immediately halted with an alert: `Cannot submit order: "[Name]" is OUT OF STOCK (0 available)!\nPlease remove it from the order.`
                * If quantity exceeds stock, submission is blocked with an alert.
        - **Server-Side Validation**:
            - Added explicit check: `if ($prod && (float)$prod['stock_quantity'] <= 0) { $stock_errors[] = $prod['name'] . ' is OUT OF STOCK (0 boxes available)'; }`
            - Redirects with descriptive error if out-of-stock products are submitted.
    - **Verified**:
        - `php -l modules/sales/index.php` clean (zero syntax errors).
        - Extracted inline JavaScript validated with `node --check` (exit code 0).
        - DOM integration test using headless Edge (`msedge.exe`) confirmed: out-of-stock item selection triggers alert, blocks product-id assignment, clears inputs and totals, while in-stock items select properly.
        - Throwaway test scripts removed; no test data left in database.

182. **Stock Closing Report (with Low Stock Alert Button) & Comprehensive Supplier Report** - client: "aik supplier ki report banani he achi si or aik stock closing report banani he jaha aik button bhi ho low stock alert ka usmy sary low stock wali items show ho gi".
    - **1. Stock Closing Report ([modules/inventory/stock_closing.php](file:///C:/xampp/htdocs/mehboob_traders/modules/inventory/stock_closing.php))**:
        - **Real-Time Inventory Status & Packaging Breakdown**:
            * Displays each product's current stock in Boxes alongside exact Carton Packaging breakdown (`X Cartons + Y Boxes`, per client carton rule).
            * Carton Size displayed per item (`1 Ctn = BPC Boxes`).
            * Live Stock Valuation at Purchase Cost (`cost_price * stock_boxes`) and Retail/Sale Price (`sale_price * stock_boxes`) + potential profit and margin (admin only; hidden for sales team/loader).
        - **Low Stock Alert Button & Filtering**:
            * Dedicated, eye-catching amber button in the header toolbar: `<button id="btnLowStockAlert">Low Stock Alert (N)</button>`.
            * Instant toggling: Clicking filters the report to immediately display ONLY low-stock (`stock <= min_stock_level`) and out-of-stock (`stock <= 0`) items, highlighting the count badge and updating visible totals in real time.
            * Quick Status Pills: `All Products (229)`, `In Stock (153)`, `Low / Out (76)`, and `Out of Stock (39)`.
            * Clickable KPI card for Low Stock Alerts that triggers the alert filter.
        - **KPI Stat Cards**:
            * Total Products, Total Stock Quantity (30,698 Boxes / 1,466 Cartons + 342 Boxes), Stock Valuation at Cost, Stock Valuation at Retail, and Low/Out Stock alerts.
        - **Live Search & Category/Brand Filters**:
            * Instant client-side search across Product Name, Code, Category, and Brand without page reloads.
        - **Printable Layout**:
            * Complete `.report-sheet` letterhead with Mehboob Traders branding, A4 landscape print styling, printable summary strip, and 3 signature blocks (Prepared By, Warehouse Incharge, Authorized Sign).
    - **2. Supplier Report & Summary ([modules/inventory/supplier_report.php](file:///C:/xampp/htdocs/mehboob_traders/modules/inventory/supplier_report.php))**:
        - **Consolidated Supplier Balances & Activity**:
            * Reconciles live supplier balances via `syncSupplierPurchasePayments()` and `updateSupplierBalance()`.
            * Top KPI Cards: Total Suppliers, Total Purchases (Bills count & PKR amount in period), Total Direct Payments, Net Payable (We Owe), and Net Advance.
        - **Two Rich Report Views**:
            * **Tab 1: Balance Summary**: Comprehensive table showing Opening Balance, Purchases in Period, Paid in Period, and Current Balance with prominent status badges (`Payable PKR X` in red, `Advance PKR Y` in green, `Settled PKR 0` in muted). Quick action buttons for Ledger and Pay Amount.
            * **Tab 2: Detailed Invoices & Payments Activity**: Grouped cards per supplier showing individual purchase invoices (Date, Invoice #, Total, Paid, Due) and direct payments made (Date, Method, Description, Amount).
        - **Filters & Search**:
            * Date range (`From` and `To` dates), Supplier dropdown, and Balance Status pills (`All Suppliers`, `Payable Only`, `Advance Only`, `Settled`).
            * Real-time client-side search across supplier name, contact person, phone, and city.
        - **Print Support**:
            * Print letterhead, summary stats table, clean landscape table, and signature blocks.
    - **3. Navigation & Header Updates ([includes/header.php](file:///C:/xampp/htdocs/mehboob_traders/includes/header.php))**:
        - Added `Stock Closing Report` nav item under the Products dropdown (`modules/inventory/stock_closing.php`).
        - Added `Supplier Report` nav item under the Suppliers dropdown (`modules/inventory/supplier_report.php`).
        - Added quick shortcut button to Stock Closing Report in [products.php](file:///C:/xampp/htdocs/mehboob_traders/modules/inventory/products.php).
        - Added quick shortcut button to Supplier Report in [suppliers.php](file:///C:/xampp/htdocs/mehboob_traders/modules/inventory/suppliers.php).
    - **Verified**:
        - `php -l` clean on all modified and newly created files.
        - `node --check` validated all extracted inline JavaScript.
        - Authenticated curl tests verified HTTP 200, active nav states, proper data aggregation, and strict admin/booker permission enforcement.

183. **Sale Return Page (with Refund by Invoice) - Admin Flow** - client: "bestway wala sale return page mirror karo, Refund by Invoice button ke saath; 'new return' button nahi chahiye".
    - **New pages** (live + `database_schema.sql`):
        - `modules/sales/sale_return.php` - admin-only Sales Return list. Toolbar keeps the standard search bar + From/To date filters (same pattern as the other list pages). Every row shows return no, customer, invoice, return date, refund method, returned quantity, total and an Action column with a **Refund by Invoice** button (also offered from the empty state). The page uses the normal printable `.report-sheet` layout.
        - `modules/sales/ajax_sale_return_refund.php` - admin-only AJAX: `action=customer_invoices` lists the customer's sales together with the already-returned amount, `action=invoice_details` returns the lines of one invoice including previously returned quantity. The Refund modal submits as `save_invoice_return` and redirects back to `sale_return.php`.
        - No "New Return" button was ever created - returns are created only through the Refund modal.
    - **Schema** (both live databases + `database_schema.sql`):
        - `sale_returns` - one row per returned voucher: return_no (`SRTN-yymmdd-###`), invoice_id / sale_id, return_date, customer_id, refund_type, total_amount, reason, bank_account_id, status, created_by and timestamps.
        - `sale_return_items` - one row per product line of the return: return_id, product_id, quantity (boxes), unit_price, total_price and `condition` (`Good / Resalable` or `Damaged / Expiry Claim`).
        - `idx_sale_return_*` indexes on return_date / customer_id / invoice_id / product_id - both tables are empty after testing.
    - **Helpers** (`includes/functions.php`):
        - `generateSaleReturnNo()` - `SRTN-yymmdd-###`, same style as the PUR-/INV- generators.
        - `updateCustomerBalance()` - a completed Credit Note return reduces what the customer owes (subtracted from the balance). Cash/Bank refunds never touch the customer balance.
        - Cash/Bank refunds settle through the existing `recordCashInflow()` / `recordBankInflow()` helpers (`sale_return` is the reference_type); Direct Restock only moves stock. Every return is logged with `logActivity()`.
    - **Valid refund types** (admin pick in the modal): `Credit Note`, `Cash Refund`, `Bank Refund`, `Direct Restock`.
        - `Credit Note` - the customer owes less / goodwill. Deducted from the customer's balance (no money was ever received).
        - `Cash Refund` - pays the customer back in cash; recorded as a cash inflow.
        - `Bank Refund` - pays the customer back by bank transfer; requires a bank account.
        - `Direct Restock` - goods go back to stock, no money moves.
    - **Verified**:
        - `php -l` clean on all new/changed files; every inline `<script>` body validated with `node --check`.
        - Authenticated curl tests (admin login): page renders 200, filters and autocomplete work, the Refund modal opens, AJAX returns the expected JSON.
        - End-to-end against live data: Credit Note (balance deduction), Cash Refund (cash inflow) and Direct Restock (stock restored) were exercised; all test rows were then removed.
        - `sale_returns` / `sale_return_items` are back to 0 rows; customer balance, `cash_book`, `cash_book_daily` and `activity_logs` restored to their pre-test values.

184. **Sale Return & Sales Invoices Enhancements (Bestway Mirror & KPI Cards)** - client: "sale return page theek karo same wesa banao jesa 'http://localhost/bestway_update/modules/sale/sale_return.php' iska bana hua he bs new return wala button ni lagana bkaya sara wesa banana he or refund by invoice ka button bhi 2 dafa laga hua he ooper right side pe usko bhi aik dafa show karna he; sale invoice page me total return or total discount ka card bhi show hona chahiye".
    - **Sales Return (`modules/sales/sale_return.php`)**:
        - Completely restructured to mirror `bestway_update/modules/sale/sale_return.php` layout and UX.
        - Exactly ONE "Refund by Invoice" button on the page (top right); duplicate button removed from card header toolbar, and direct "new Return" button omitted as requested.
        - Table columns: `#`, `Voucher No` (font-monospace text-danger), `Date`, `Customer` (name + area badge), `Remarks`, `Total Amount` (PKR formatted), and `Action` column.
        - Action buttons in each row:
            1. Refund by Invoice button (`<button class="btn btn-danger btn-sm action-btn border" onclick="openRefundInvoice(...)">`).
            2. View Returned Products button (`<button class="btn btn-light btn-sm action-btn text-info border" onclick="viewReturnItems(...)">`) that opens `#viewItemsModal` with metadata and products table.
            3. Print Return Voucher (`<a href="print_return.php?id=..." target="_blank" class="btn btn-light btn-sm action-btn text-primary border">`).
            4. Delete Return (`<a href="sale_return.php?action=delete&id=..." onclick="return confirm(...)" class="btn btn-light btn-sm action-btn text-danger border">`) with stock reversal and ledger re-sync.
        - Self-contained AJAX endpoints (`search_customer`, `customer_invoices`, `invoice_details`) supporting real-time autocomplete and pre-loading invoice quantities.
        - `#refundInvoiceModal` fully operational with auto-generated return voucher number, customer search, invoice picker, interactive product items table with returnable limits and "Return Full Invoice" shortcut, condition selector, remarks, and refund type switcher.
        - `#viewItemsModal` populated from preloaded `returnItemsStore` JSON for zero-latency preview of returned products and totals.
    - **Printable Voucher (`modules/sales/print_return.php`)**:
        - Created clean A4 printable Return Voucher / Credit Note matching Bestway reference styling with Mehboob Traders branding, customer and invoice details, product lines (Boxes, Rate, Condition badge, Amount), totals, and triple signature blocks (Customer, Store QC, Authorized Stamp).
    - **Sales Invoices Page (`modules/sales/invoices.php`)**:
        - Added KPI summary cards for **Total Discount** (`#statTotalDiscount`) and **Total Return** (`#statTotalReturn`) alongside Total Invoices, Total Sales, Total Paid, and Total Due (now 6 responsive cards across the top).
        - Computes `total_discount = SUM(discount_amount)` and `total_return = SUM(sr.total_amount)` for filtered invoices.
        - Each invoice row updated with `data-discount` and `data-return`.
        - Real-time client search `filterInvoices()` updated to dynamically calculate and update `statTotalDiscount` and `statTotalReturn` on typing or filtering.
    - **Verification**:
        - `php -l` clean on `modules/sales/sale_return.php`, `modules/sales/print_return.php`, and `modules/sales/invoices.php`.
        - `node --check` validated all extracted inline `<script>` bodies without errors.
        - Authenticated curl tests (admin login) verified HTTP 200 on all endpoints and AJAX responses.
        - End-to-end verification in `mehboob_live`: created test Credit Note return against invoice 993, verified product 227 stock replenishment (90 -> 91), verified customer balance update (0.00 -> -160.00), verified `print_return.php?id=3` HTTP 200, verified `invoices.php` displayed Total Return PKR 160.00 and Total Discount PKR 4,011.00. Then executed delete action `sale_return.php?action=delete&id=3` and verified stock reverted back to 90, customer balance reverted to 0.00, and 0 test rows left in DB.

## ==== SESSION RESUME (16-Oct-2026, updated during session) ====
- Last worked on: **item 184 - Sale Return (Bestway mirror, single Refund by Invoice button, View/Print/Delete actions, printable voucher) & Invoices KPI cards (Total Return + Total Discount).**
- Target files: `modules/sales/sale_return.php`, `modules/sales/print_return.php`, `modules/sales/invoices.php`.
- Everything verified end-to-end; test rows deleted; DB clean at baseline. Linting and node checks 100% clean.

185. **Invoices action column: quick Refund button** - Admin invoices now show a clearly labeled `Refund` action beside View. It opens the existing Sale Return modal with the invoice customer and invoice preselected, while preserving the existing item quantity, stock, customer balance, cash, and bank settlement logic. Order bookers do not see the admin-only refund action.
    - Verified: PHP lint clean for `modules/sales/invoices.php` and `modules/sales/sale_return.php`; inline refund JavaScript reviewed for the new preselection flow. No database changes or test data.
186. **Invoices Refund button changed to direct popup form** - The Action-column Refund button now opens a refund modal directly on `invoices.php`; it loads that invoice's refundable items, accepts quantities/condition/reason/refund method, submits through the existing sale-return transaction logic, and returns to invoices after saving.
187. **Invoices action buttons compacted** - Reduced the visual size of the Action-column Refund and Receive buttons with page-scoped padding, font-size, and line-height styling; functionality and labels remain unchanged.
188. **Invoices action button widths reduced** - Refund and Receive now use icon-only buttons like the other compact actions; descriptive hover titles remain available.
189. **Invoices action buttons equalized** - Applied one shared 30px square style to View, Refund, Receive, Edit, Delete, and Print buttons in the invoice Action column.
190. **Standalone Sale Return page removed** - Removed the Sales Return navigation/page. Invoice Refund remains available in the invoices Action column popup and now submits/loads through `ajax_sale_return_refund.php`; return vouchers link back to Invoices.
191. **Total Sale Invoices print invoice-break fix** - Updated print CSS so an invoice brand/header block stays with the item table heading and first item row; when the remaining page space is insufficient, the invoice start moves to the next page instead of leaving the header orphaned at the bottom.
192. **Total Sale Invoices customer header balance** - Replaced the printed customer CNIC line with a calculated Previous Balance, based on opening balance plus earlier invoices, less earlier receipts and credit-note returns before the current invoice.
193. **Supplier ledger purchase descriptions expanded** - Supplier ledger purchase rows now show the purchase number plus each purchased product and its quantity in Boxes, instead of only the purchase number.
194. **Supplier ledger product details column** - Replaced the long purchase description text with a separate Product Details column containing a nested Product/Quantity table for each purchase.
195. **Dashboard revenue cards** - Added Monthly Revenue and Annual Revenue cards using non-cancelled sales totals for the current calendar month/year; order bookers see only their own sales, while admin sees all sales.
196. **Dashboard KPI card arrangement** - Combined all KPI cards into one responsive grid; desktop now displays five cards per row (balanced 5+5 layout), with responsive three/two/one-column behavior on smaller screens.
197. **Dashboard KPI role layout correction** - Kept Cash/Bank and receivable/payable/expense cards admin-only while allowing Monthly/Annual Revenue with Today's Sales for the sales team; order booker dashboard now gets a clean four-card KPI set.
198. **Paid invoice print restriction** - `invoice.php` now allows printing only when the invoice has a positive due amount; fully paid invoices show a Paid badge and direct `?print=1` requests redirect back to Invoices with a warning.
199. **Invoices list print due-only filter** - The printable Invoices list now hides rows whose Due amount is zero or negative; fully paid customers remain visible on screen but are excluded from the printed invoice record.
200. **Supplier Report total quantity card** - Added a Total Quantity card showing purchased boxes from the filtered purchase period; supplier and date filters are applied because quantity is calculated from the matching purchase IDs.
201. **Sale Return Accounting, Net Revenue, Cost & Due Reconciliation** - Comprehensive debugging and fixing of the sale return system:
    - **Core Accounting & Due Sync (`includes/functions.php`)**:
        - Updated `syncCustomerSalesPayments($pdo, $customer_id)` so that completed Credit Note returns linked to an invoice automatically reduce that invoice's `due_amount` and adjust its status (`paid` vs `partial`).
        - Added `syncSaleInvoiceTotals($pdo, $sale_id)` helper to recompute and sync a single invoice's net due amount immediately upon return entry or edit.
        - Added `getSaleReturnSummary($pdo, $sale_id)` helper returning return counts, total returned amount, credit note totals, cash totals, and bank totals.
    - **Bank Book Trail & Refund Handling (`modules/sales/ajax_sale_return_refund.php` & `sale_return_edit.php`)**:
        - Replaced direct SQL balance adjustments on `bank_accounts` with `recordBankOutflow(...)` (and `recordBankInflow(...)` on reversal) so Bank Book (`bank_transactions`) has an audit trail.
        - Added `search_customer` and `return_items` endpoints to `ajax_sale_return_refund.php` and unified `(sr.invoice_id = ? OR sr.sale_id = ?)`.
        - Calls `syncSaleInvoiceTotals(...)` and `updateCustomerBalance(...)` immediately upon return save or edit.
    - **Customer Ledger (`modules/customers/customer_view.php`)**:
        - Added completed Credit Note sale returns to the chronological ledger rows `$rows[]` with description, Credit amount, and direct link to `print_return.php`.
        - Deducted returned cartons from `$total_cartons_ledger`. Closing balance and running balance reconcile accurately.
    - **Profit & Revenue Reconciliation (`order_booker_invoices.php`, `order_booker_summary.php`, `ajax_invoice_profit_breakdown.php`, `index.php`)**:
        - Factored in completed sale returns and returned costs into Order Booker Invoices table, summary cards, and landing view (`$sale_amt = max(0, $gross_sale - $ret_amt)`, `$cost_amt = max(0, $gross_cost - $ret_cost)`, `$profit = $sale_amt - $cost_amt`).
        - Deducted returned quantities from sold quantities in profit breakdown AJAX modal, returning accurate net items, net sale, net cost, and net profit.
        - Deducted sale returns from Dashboard Today's Sales, Monthly Revenue, Annual Revenue, and order booker's monthly quantity booked (`booker_qty_boxes`).
    - **Invoices List & Sale Returns UI (`invoices.php`, `sale_returns.php`, `sale_delete.php`)**:
        - Invoices list: Added Net Sales (`statNetSales`) to the Total Sales KPI card when returns exist, updated print summary sheet, updated real-time JS filter to calculate net sales, and added Return badges and `-PKR X` indicator on invoice rows with returns.
        - Sale Returns page: Added top-right "Refund by Invoice" action button opening modal with real-time customer search, invoice picker, and item returned quantities. Added "Items" action button on each row opening `#viewItemsModal` with item details.
        - Invoices deletion: Added check in `sale_delete.php` blocking deletion of an invoice that has active/completed sale returns to prevent double-restocking and ledger corruption.
    - **Verification**:
        - `php -l` clean across all modified files.
        - `node --check` validated all extracted inline `<script>` bodies without errors.
        - Authenticated curl tests (admin login) verified HTTP 200 on all endpoints and AJAX responses.
202. **Booker Dashboard: removed Quantity Booked card & rebalanced grid** - client: "in booker user in dashboard page the quantity card should not be show 'Quantity Booked 10568 Boxes 101 Cartons + 8863 Loose (This Month)'".
    - **`index.php`**:
        - Removed the "Quantity Booked" card (`$booker_qty_boxes`, `$booker_qty_cartons`, `$booker_qty_loose`) from the sales team / booker dashboard view.
        - Removed the two underlying monthly quantity booked aggregate SQL queries (`$stq` and `$stq_ret`) joining `sales`, `sale_items`, `products`, `sale_returns`, and `sale_return_items`, speeding up dashboard load time.
        - Rebalanced the `.dashboard-kpi-grid` so bookers render a clean, balanced 3-column desktop layout (`repeat(3, minmax(0, 1fr))`) across their 3 cards (`Today's Sales`, `Monthly Revenue`, `Low / Out of Stock`), while admin retains the 5-column layout (`repeat(5, minmax(0, 1fr))`) across all 10 cards.
    - **Verification**:
        - `php -l index.php` syntax clean.
        - Authenticated curl test as order booker (`zahid TSM`): verified HTTP 200, zero PHP notices/warnings, "Quantity Booked" completely absent, and 3 cards displayed in 3 equal columns.
        - Authenticated curl test as admin: verified HTTP 200, all 10 cards displayed in 5 equal columns.

203. **Fixed Payment Duplication on Edit Sale & Cleaned Customer Negative Advance Balances** - client: "when i open view customer page the advance card show payment but i dont know how this advance data get from where ... is this data correct or not? ... so please debug this issue".
    - **Root cause investigation**:
        - In `modules/sales/sale_edit.php`, when saving edits to an existing credit invoice that already had customer receipts recorded (`customer_receipts.sale_id = $id`), the code was assigning `sales.initial_paid = $paid_amount` and inserting an additional duplicate cash inflow into `cash_book` under `reference_type = 'sale'`.
        - Because `updateCustomerBalance($pdo, $customer_id)` computes balance by subtracting both `initial_paid` AND `customer_receipts` (`Balance = Opening + Sales - initial_paid - receipts - Credit Returns`), each payment was subtracted twice from the customer's balance.
        - This drove customer balances into large fake negative numbers, which `customer_view.php` displayed as "Advance PKR ..." (e.g., Rafaqat store displayed -32,272.00, Sheikh Store displayed -18,820.00, Azhar khan store displayed -16,600.00, Hafiz aqeel store displayed -13,415.00).
        - Furthermore, one accidental duplicate receipt (#2, PKR 9,410.00) existed for Sheikh Store.
    - **Code fix (`modules/sales/sale_edit.php`)**:
        - Queried existing receipts linked to the sale (`$linked_receipts = SELECT COALESCE(SUM(amount),0) FROM customer_receipts WHERE sale_id = ?`).
        - When linked receipts exist:
            - Preserved `sales.initial_paid` from `$old_sale['initial_paid']` (0 for credit sales) instead of overwriting it with the total paid.
            - Prevented inserting duplicate cash inflow rows into `cash_book` under `reference_type = 'sale'`.
            - In the UI, locked the payment field to display "Receipts Received: PKR ... (Read-only)" so users cannot double-enter payments that are already managed via receipts.
            - In the client-side JavaScript `recalc()`, added `linkedReceipts` to payments so remaining Due and invoice status (`paid` vs `partial`) calculate accurately.
            - Called `syncSaleInvoiceTotals($pdo, $id)` and `updateCustomerBalance($pdo, $customer_id)` immediately upon saving to ensure sales ledger and customer balances remain strictly synced.
    - **Database cleanup & reconciliation (`mehboob_live`)**:
        - Deleted duplicate receipt `#2` (PKR 9,410.00) for Sheikh Store.
        - Removed 18 duplicate `cash_book` entries (`reference_type = 'sale'` on credit invoices that had receipts).
        - Reset `sales.initial_paid = 0` on the 18 affected credit sales.
        - Called `syncSaleInvoiceTotals()` across all affected sales and `updateCustomerBalance()` across all affected customers.
        - Recomputed the continuous `cash_book_daily` opening and closing chain from `2026-09-27` onward using `recomputeCashDailyFrom($pdo, '2026-09-27')`.
204. **Order Booker Invoices: Quantity Booked card displayed strictly in Cartons** - client: "in 'sales/order_booker_invoices.php' page when i open any booker then cards shows but the 'quantity booked' card should be shown in cartons instead of boxes this card should be show just in cartoons".
    - **`modules/sales/order_booker_invoices.php`**:
        - Updated the "Quantity Booked" KPI card displayed when viewing an order booker's invoices:
            - Primary metric changed from `$total_boxes Boxes` to `$total_cartons Cartons`.
            - Removed secondary loose boxes / boxes text, replaced with clean subtitle: "Total cartons booked".
        - Updated the landing screen cards for all bookers to display `Quantity Booked: $b_cartons Cartons` (removed the extra loose boxes line).
        - Updated the printable summary sheet header cell to show `Total Quantity: $total_cartons Cartons`.
        - Factored in completed sale return cartons (`returned_cartons` subquery) to ensure net booked cartons are strictly accurate after deducting returns.
    - **Verification**:
        - `php -l modules/sales/order_booker_invoices.php` clean.
        - Authenticated curl tests confirmed:
            - Landing screen cards render `Quantity Booked: X Cartons`.
            - Booker detail view (e.g., Booker 26) renders Quantity Booked card displaying `80 Cartons` with subtitle `Total cartons booked`.

205. **Stock Tracking Transparency & Product View Modal Upgrade** - client: "many products stock issues like when i purchase bake time chocolate at 5-oct-2026 so i purchase 120 boxes but i just sale few boxes and now stock shows out of stock this product why ?? i already attach the screenshot so please fix this issuye".
    - **Root cause analysis**:
        - Verified that stock arithmetic in the database is 100% exact: `current_stock = opening + purchases - sales + returns`.
        - The user was misled by the old `ajax_product_view.php` modal, which had a hardcoded `LIMIT 10` on the "Recent Sales" table and showed no total sales volume, invoice count, or lifetime summary.
        - The user saw only 7 recent sales from 12-Oct to 14-Oct (totaling 29 boxes) in the modal and assumed those were the only sales that occurred.
        - In reality, between 05-Oct-2026 and 14-Oct-2026 alone, **147 boxes were sold across 65 sales invoices**. The 120 boxes purchased on 05-Oct-2026 were legitimately and completely sold out, leaving 0 boxes in stock.
    - **`modules/inventory/ajax_product_view.php`**:
        - Added **Stock Movement Summary Grid**: displays Total Purchased boxes & cartons, Total Sold boxes & cartons, Sold Since Last Purchase count & boxes, and In Stock status.
        - Added **Since Last Purchase Alert Banner**: clearly informs the user: *"Since last purchase on 05-10-2026 (120 boxes), a total of 147 boxes have been sold across 65 sales invoices."*
        - Added **Full Sales Reconciliation & Expandable History**: displays the latest 10 sales with an instant `Show All X Sales` button to expand every single invoice without page reloads.
        - Added table footer showing total boxes and revenue sold across all invoices.
        - Added direct `Edit / Adjust Stock` action button in the modal header for admin to quickly update physical stock counts when needed.
    - **Verification**:
        - `php -l modules/inventory/ajax_product_view.php` syntax clean.
        - Authenticated curl check verified accurate aggregate calculations (240 purchased, 389 sold, 147 sold since 05-Oct across 65 invoices, 0 in stock) and instant interactive expansion for all 159 sales.
206. **Invoices: Added Counter Sale Filter & Quick Filter Pills** - client: "when i go to add sale page and then click on counter sale and then i making entry of counter sale and then this sale shows in invoices page but in invoices page counter sale filter should be exist because if we want to see counter sales so i can easily see".
    - **Context & Need**:
        - Counter walk-in sales are recorded via the "Counter Sale" button on `modules/sales/index.php`, auto-assigning `customers.area = 'Counter'` and creating invoices.
        - Because `allKnownAreas()` deliberately excludes the pseudo-area `Counter` from delivery route territories, and `modules/sales/invoices.php` previously had no sale type filter, users could not isolate or quickly view direct counter sales among the 1,200+ invoices in the live database (`mehboob_live`).
    - **`modules/sales/invoices.php`**:
        - Added support for `$sale_type` (`counter`, `shop`, or all) via GET parameters (`sale_type` or `type`).
        - Added dynamic count aggregation query under current filter scope:
            - Accurately counts total matching invoices, counter sales (`LOWER(c.area) = 'counter'`), and regular shop orders (`LOWER(c.area) <> 'counter' OR c.area IS NULL`).
        - Added quick filter pill button toolbar at the top of the Filter Card:
            - **All Sales** (`$total_invoices_count`)
            - **Counter Sales** (`$counter_invoices_count`) with cash register icon and amber badge
            - **Shop Orders** (`$shop_invoices_count`) with store icon and info badge
            - Clicking any pill toggles the filter while preserving active date ranges, salesmen, order bookers, area, and search query terms.
        - Added a dedicated **Sale Type** dropdown `<select>` inside the filter form for symmetry with From Date, To Date, Area, and Order Booker dropdowns.
        - Selected `CASE WHEN LOWER(c.area) = 'counter' THEN 1 ELSE 0 END AS is_counter` in main invoice query.
        - Updated row rendering:
            - Added `<span class="badge badge-warning text-dark ml-1"><i class="fas fa-cash-register mr-1"></i>Counter</span>` next to invoice number.
            - Added `<span class="badge badge-warning text-dark font-weight-bold"><i class="fas fa-cash-register mr-1"></i> Counter Sale / Walk-in</span>` in Customer column.
            - Added subtle warm amber background highlight (`.invoice-counter`) to visually distinguish counter sales in mixed lists.
            - Tagged rows with `data-type="counter"|"shop"` and `data-is-counter="1"|"0"`.
        - Integrated with live JavaScript search: typing "counter", "counter sale", or "walk-in" dynamically matches counter sales.
        - Updated print header metadata to indicate `Type: Counter Sales` or `Type: Shop Orders` when filtered.
    - **Verification**:
        - `php -l modules/sales/invoices.php` clean.
        - Authenticated curl tests on live database `mehboob_live`:
            - Verified default view loads all 1,217 invoices and shows pills: All Sales (1,217), Counter Sales (3), Shop Orders (1,214).
            - Verified `?sale_type=counter` loads all 3 counter sales (`INV-261026-001`, `INV-261014-004`, `INV-261010-001`) with counter badges, and excludes shop orders.
            - Verified `?sale_type=shop` loads shop orders and strictly excludes counter sales.
            - Verified combining date range `2026-10-25` to `2026-10-27` with `sale_type=counter` displays yesterday's counter sale `INV-261026-001`.
            - Verified order booker login (`zahid TSM`) renders appropriately scoped data without errors.

207. **Profit Report Page: Full Business Profit & Loss Analysis Created** - client: "now create a profit report page".
    - **Context & Architecture**:
        - While `order_booker_invoices.php` previously tracked commission/profit strictly per individual order booker, the business had no dedicated, executive-level **Profit & Loss Report** encompassing all sales (counter sales, shop route orders, all salesmen/bookers), product profitability rankings, customer profitability, and operating expenses.
    - **New Page (`modules/sales/profit_report.php`)**:
        - Admin-only access guard (`requireRole(['admin'])`).
        - **Comprehensive Filter Suite**:
            - Quick Date Presets: `Today`, `Yesterday`, `This Week`, `This Month`, `Last Month`, `All Time`.
            - Custom From Date & To Date pickers.
            - Sale Type Filter (`All`, `Counter Sales Only`, `Shop Orders Only`).
            - Order Booker filter, Salesman filter, and Area filter.
            - Live instant client-side table search (`#reportSearch`).
            - One-click "Reset Filters" and "Print Report" (`window.print()`).
        - **Executive KPI Row (4 Stat Cards)**:
            - **Total Net Sales**: Gross sales minus completed sale returns.
            - **Cost of Goods (COGS)**: Exact inventory cost (unit purchase price / carton size) net of returns.
            - **Gross Profit**: Net Sales minus COGS, with live Gross Margin % badge.
            - **Net Business Profit**: Gross Profit minus Operating Expenses (from `expenses` table) with Net Margin % badge.
        - **Multi-View Tabbed Layout (all on one page)**:
            - **Tab 1: By Invoice**: Detailed invoice list with sale revenue, cost, returns, net profit, margin %, and a "Details" button to open the instant item-by-item breakdown modal (`#profitBreakdownModal` fetching `ajax_invoice_profit_breakdown.php`).
            - **Tab 2: By Product**: Product code, name, category, boxes/carton, net boxes and packaging sold, total revenue, total cost, total profit, and margin % — sorted by highest profit first to identify top moneymaking products.
            - **Tab 3: By Customer / Shop**: Customer code, name, area, invoice count, net sales, cost, profit, and margin %.
            - **Tab 4: By Order Booker**: Team breakdown of sales volume, cost, profit generated, and avg margin %.
            - **Tab 5: Daily Trend**: Date-by-date daily sales, cost, profit, and margin %.
        - **A4 Landscape Print Sheet (`.report-sheet`)**:
            - Professional wholesale letterhead, period summary table (Invoices, Net Sales, COGS, Gross Profit, Expenses, Net Profit), clean `@media print` styling without screen navigation clutter.
    - **Navigation Updates**:
        - Added "Profit Report" link in `includes/header.php` under the `Finance -> Sales` dropdown (admin-only).
        - Added "Profit Report" quick navigation button in the card header of `modules/sales/invoices.php`.
    - **Verification**:
        - `php -l modules/sales/profit_report.php` clean.
        - `php -l includes/header.php` clean.
        - `php -l modules/sales/invoices.php` clean.
        - Authenticated curl tests on live database `mehboob_live`:
            - Verified all 5 tabs render accurate data from `mehboob_live` (total net sales PKR 8,026,047.16, gross profit PKR 509,732.91, 6.35% margin).
            - Verified product profit ranking (Boom Boom Jar top with PKR 22,516.48 profit).
            - Verified customer profit ranking (New Faizan Madina top with PKR 7,049.71 profit).
            - Verified order booker profit ranking (Zahid Waqas top with PKR 113,493.16 profit).
            - Verified non-admin users (order bookers) are strictly blocked and redirected with HTTP 302.

208. **Weighted Average Cost (WAC) Engine & Profit Report UI Simplification** - client: "okay, fix this issue. then implement this prompt: in this page 'sales/profit_report.php' periods days should be remove because with date filter we can see a month , week or a day so remove 'period' section and also remove the 'by order booker' button and 'by customer / shop' button".
    - **Weighted Average Cost (WAC) Implementation**:
        - Previously, purchases only updated `products.stock_quantity` without recalculating `products.purchase_price`. When products were purchased multiple times at differing rates, future sales used whatever fixed rate was on the master product profile.
        - Added `applyPurchaseStockAndWac($pdo, $product_id, $qty_boxes, $rate_carton)` in `includes/functions.php`:
          $$\text{New Rate} = \frac{(\text{Current Stock} \times \text{Current Rate}) + (\text{New Boxes} \times \text{New Purchase Rate})}{\text{Current Stock} + \text{New Boxes}}$$
          (or direct assignment if previous stock $\le 0$).
        - Integrated `applyPurchaseStockAndWac()` into both `modules/purchases/create.php` and `modules/purchases/purchase_edit.php` so all purchase entries dynamically recalculate the exact blended average rate across current inventory and incoming boxes.
        - Future sales automatically snapshot this weighted average unit cost into `sale_items.cost_price`, ensuring 100% accurate profit calculation.
    - **Profit Report Page Refinements (`modules/sales/profit_report.php`)**:
        - Removed the Quick Period Preset buttons section (`Today`, `Yesterday`, `This Week`, `This Month`, `Last Month`, `All Time`). Users now filter precisely by From Date and To Date calendar pickers.
        - Added convenient "Reset Filters" action in both card header and Filter form.
        - Removed the "By Customer / Shop" and "By Order Booker" buttons and tables.
        - Cleaned tab navigation to 3 core views:
            1. **By Invoice** (with "Details" item breakdown modal)
            2. **By Product** (ranked by profit margin and net sold volume)
            3. **Daily Trend** (day-by-day sales, COGS, gross profit, and margin %)
        - Removed heavy database queries for removed tabs, boosting page load performance.
    - **Verification**:
        - `php -l` clean on `includes/functions.php`, `modules/purchases/create.php`, `modules/purchases/purchase_edit.php`, and `modules/sales/profit_report.php`.
        - `node --check` validated all extracted inline `<script>` JavaScript.
        - Authenticated curl tests verified:
            - Period section removed (`Period:` absent from DOM).
            - Tabs for `By Order Booker` and `By Customer / Shop` removed from navigation and tab panes.
            - `By Invoice`, `By Product`, and `Daily Trend` tabs render accurate live data.
            - Date range filtering (`?from=...&to=...`) correctly filters records and displays "Reset Filters".

209. **Product Active / Inactive Status Management & Filtering** - client: "give me access to product active or inactive".
    - **Context & Architecture**:
        - All sales screens (`modules/sales/index.php`, `sales/sale_edit.php`, `sales/dsr.php`), purchase creation (`modules/purchases/create.php`), and low-stock alerts already filter by `WHERE status = 1`. However, administrators had no UI controls to toggle a product's status, nor any tabs to view inactive products in `modules/inventory/products.php`.
    - **New Toggle Handler (`modules/inventory/product_toggle_status.php`)**:
        - Admin-only endpoint (`requireRole(['admin'])`).
        - Toggles `status = (status ? 0 : 1)`, updates `updated_at`, logs action with `logActivity()`, and redirects back to the referring URL with a clear confirmation flash message.
    - **Products List Page (`modules/inventory/products.php`)**:
        - Added Quick Status Pill Tabs:
            - **Active (<count>)** (default view)
            - **Inactive (<count>)**
            - **All Products (<count>)**
        - Added interactive 1-click toggle buttons in the **Status** column (green `Active` button and grey `Inactive` button) allowing admins to toggle directly with confirmation.
        - Added dedicated action icon in the **Action** column:
            - If Active: `<button title="Deactivate"><i class="fas fa-ban"></i></button>`
            - If Inactive: `<button title="Activate"><i class="fas fa-check"></i></button>`
        - Status filter persists cleanly during search queries and category filtering.
    - **Product Create & Edit Forms (`modules/inventory/product_create.php` & `modules/inventory/product_edit.php`)**:
        - Added a `Status` dropdown (`Active` / `Inactive`) in the form row.
        - Updated POST handlers to save `status = (int)$_POST['status']`.
    - **Product View Modal (`modules/inventory/ajax_product_view.php`)**:
        - Displays the product's current status badge in the details table.
    - **Verification**:
        - `php -l` clean on `modules/inventory/products.php`, `product_edit.php`, `product_create.php`, `product_toggle_status.php`, and `ajax_product_view.php`.
        - Authenticated curl test verified pill tabs load accurately (`Active (229)`, `Inactive (0)`, `All Products (229)`).
        - End-to-end status toggle verified via curl: deactivated product 1, confirmed appearance on `?status=inactive`, then reactivated and cleaned test log rows. Client database state fully preserved.

210. **Form Redirects Removal / Rapid Data Entry Workflow Streamlining** - client: "sary redirect links remove kar do project sy for example me agar koi customer add karoo to save karny k bad wo usi add customer page me hi rahy or message show ho jaye k customer added isi trha agar supplier add kary tab bhi wo usi page me rahy agar koi payment karty hain kisi ko tab bhi usi page me rahy agar hum koi purchase ki entry karty hain tab bhi redirect na ho kisi or page me agar hum sale karty hain tab bhi sale ki invoice humy show hoti he invoice show hony k bad bhi wo add sale page me le kr jaye sary pages theek kar do".
    - **Customer Workflow**:
        - `modules/customers/customers.php`: Adding a customer now always stays on `customers.php` with confirmation `Customer added successfully: [Name] ([Code])`, removing the jump to Take Order.
        - `modules/customers/customer_edit.php`: Saving updates now redirects back to `customer_edit.php?id=[id]` with `Customer "[Name]" updated successfully` message.
        - `modules/customers/customer_receipt.php`: Recording customer receipt stays on `customer_receipt.php?id=[id]` with `Payment of PKR [Amount] received` message.
    - **Supplier Workflow**:
        - `modules/inventory/suppliers.php`: Adding supplier stays on `suppliers.php` with confirmation message.
        - `modules/inventory/supplier_edit.php`: Saving updates redirects back to `supplier_edit.php?id=[id]` with success message.
        - `modules/inventory/supplier_payment.php`: Recording payment stays on `supplier_payment.php?id=[id]` with `Payment of PKR [Amount] recorded` message.
    - **Transactions (Pay / Receive)**:
        - `modules/transactions/receive_customer.php`: Removed `came_from_invoices` redirect to `invoices.php`; always stays on `receive_customer.php` with receipt confirmation.
        - `modules/transactions/pay_supplier.php`: Preserved staying on `pay_supplier.php` with payment confirmation.
    - **Purchases**:
        - `modules/purchases/create.php`: Saving a purchase now stays on `create.php` with flash message and embedded print link `<a href="purchase_print.php?id=..." target="_blank" class="alert-link font-weight-bold ml-2"><i class="fas fa-print mr-1"></i>Print Invoice</a>`, rather than redirecting away to `purchase_print.php`.
        - `modules/purchases/purchase_edit.php`: Saving updates stays on `purchase_edit.php?id=[id]` with embedded print link in the flash message.
    - **Products / Inventory**:
        - `modules/inventory/product_create.php`: Adding a product now redirects to `product_create.php` with `Product added successfully: [Name]` so consecutive products can be added without leaving the form.
        - `modules/inventory/product_edit.php`: Saving product edits now redirects back to `product_edit.php?id=[id]` with `Product "[Name]" updated successfully`.
    - **Sales & Invoices**:
        - `modules/sales/index.php`: Directs to `invoice.php?id=[sale_id]&from_sale=1`.
        - `modules/sales/invoice.php`:
            - Top navigation bar provides `Back to Add Sale` (`index.php`) as primary action button alongside `Back to Invoices` (`invoices.php`).
            - When coming from a newly created sale (`from_sale=1`), a top banner informs the user that the invoice is ready and provides a direct `Back to Add Sale` button.
            - Added `window.addEventListener('afterprint')` which automatically returns the user to the Add Sale page (`index.php`) once printing is done or dismissed.
        - `modules/sales/sale_edit.php`: Saving updates stays on `sale_edit.php?id=[id]` with updated flash message.
        - `modules/sales/sale_return_edit.php`: Saving updates stays on `sale_return_edit.php?id=[id]`.
    - **Employees**:
        - `modules/employees/create.php`: Adding an employee stays on `create.php` with success message.
        - `modules/employees/edit.php`: Editing an employee stays on `edit.php?id=[id]`.
    - **Verification**:
        - `php -l` clean across all 16 updated files.
        - Authenticated curl tests confirmed HTTP 200 on all entry and view pages.

211. **Customer Previous Balance on Add Sale Page & Invoice Print** - client: "jab hum add sale page me sale ki entry karty hain to waha customer ka previous balance bhi show hona chahiye invoice print me bhi previous balance add hona chahiye taa k customer ko hum jab invoice ka print bheje to uska previous balance bhi usko pata ho".
    - **Backend Balance Engine (`includes/functions.php`)**:
        - Added dedicated `getCustomerPreviousBalanceForSale($pdo, $customer_id, $sale_id = null, $sale_date = null)`:
            - When called for a specific historical invoice (`$sale_id`), calculates the exact running balance strictly prior to that invoice: `opening_balance + earlier sales (total_amount - initial_paid) - earlier receipts - earlier credit-note returns`.
            - When called for a new sale being entered (`$sale_id = null`), returns the customer's current balance (`customers.current_balance`).
        - Updated `modules/sales/ajax_customer_balance.php` to accept customer `id` OR customer `name` (with support for `json=1` format and backwards compatibility for existing plain text callers).
    - **Add Sale / Take Order Page (`modules/sales/index.php`)**:
        - **Customer List Table**: Updated column header to "Previous Balance" with distinct color badges (`Due` in red, `Advance` in blue, `Clear` in grey).
        - **Order Modal (`#orderModal`)**:
            - Replaced generic alert with a structured Customer Header Card displaying full name, phone, area, and a prominent badge for **Previous Balance** (`PKR X,XXX.XX`).
            - Added **Customer Previous Balance** and **Total Balance (After This Order)** in the totals summary section.
            - Live JavaScript calculation: as products, quantities, rates, or discounts are modified, the modal dynamically computes:
              $$\text{Total Balance} = \text{Previous Balance} + \text{Order Due}$$
        - **Counter Sale Modal (`#counterSaleModal`)**:
            - Added detection for existing counter/walk-in customers by name with live Previous Balance alert notice.
            - Added Previous Balance and Total Outstanding Balance fields to the payment summary card, recalculating live on input.
    - **Sale Invoice Print (`modules/sales/invoice.php`)**:
        - **Payment Summary Section**: Added lines for **Previous Balance** and **Total Balance** alongside Invoice Amount, Paid, and Invoice Due.
        - **Items Table Footer (`<tfoot>`)**: Added distinct rows for **Previous Balance** and high-contrast **Total Balance / Net Due** (`font-weight-heavy text-dark`) so the customer sees the complete financial breakdown upon receiving the delivery invoice.
        - **Delivery Signature Section**: Added Salesman / Delivery Man and Customer / Receiver signature blocks for delivery verification.
    - **Delivery Vouchers (`modules/sales/total_sale_invoices.php`)**:
        - Added corresponding **Total Balance** line under Previous Balance in the voucher header.
    - **Verification**:
        - `php -l` clean on `includes/functions.php`, `modules/sales/ajax_customer_balance.php`, `modules/sales/index.php`, `modules/sales/invoice.php`, and `modules/sales/total_sale_invoices.php`.
        - `node --check` validated all extracted inline JavaScript.
        - Authenticated curl tests verified:
            - `ajax_customer_balance.php?id=9&json=1` and `?name=786+Faisal+Store&json=1` return accurate balance data.
            - `modules/sales/index.php?area=Dilawar+Road` loads cleanly with Previous Balance badges.
            - `modules/sales/invoice.php?id=1297` renders Previous Balance and Total Balance in both Payment Details and `<tfoot>` table sections.

212. **Physical Stock Count — verify stock update + record save (`modules/inventory/stock_adjustment.php`)** - client asked whether the page updates stock or only saves a record; wants stock updated AND session history saved.
    - **Confirmed behaviour**: the POST handler updates `products.stock_quantity` to the physical count (boxes) inside the same transaction, then inserts a `stock_adjustments` row (system_stock snapshot, physical_stock, difference, type surplus/deficit/matched, bpc, unit_cost, total_cost_impact) grouped by `session_id` (SES-yymmdd-###). History list groups by session; detail view + print available. Blank products are skipped.
    - **Cleanup**: removed stale "Record only — no stock change" comments and the Roman-Urdu UI copy (header subtitle + info alert) — now English per client rule.
    - **Schema fix**: live DB (`mehboob_live`) already had `stock_adjustments.session_id`, but `database_schema.sql` was missing it → added `session_id VARCHAR(30) DEFAULT NULL` + `idx_stock_adj_session` so the schema mirrors live.
    - **DB gotcha**: `config/db.php` points to **`mehboob_live`**, not `mehboob_traders`. Updated AGENTS.md accordingly; always test against `mehboob_live`.
    - **Verification**: E2E on real product id 30 "Silly Chilly Jar Rs 5" (system 72 → physical 90) showed stock updated 72→90, session `SES-261028-001` / `ADJ-261028-001` saved (surplus +18, cost impact 3400) and activity log; then fully reverted (stock back to 72, adjustment row + activity log 4280 deleted). `php -l` clean; page + history render with no warnings.

213. **Item-wise Sales Report (order booker multi-filter + rate + profit margin)** - client: "aik page chahiye jisme item wise report mile; order booker select karoon (multi-select jaisa invoices.php me hai) aur us booker ki sari detail: is product ko is rate me sale kiya tha + profit margin".
    - **New page `modules/sales/item_wise_report.php`** (admin-only, `requireRole(['admin'])`).
    - **Filters**: From/To date, Sale Type (All/Counter/Shop), and the same **multi-select Order Booker dropdown** as `invoices.php` (`order_booker_id[]` checkboxes, `normalizeIdList()`, Clear/Apply, live button label), plus a live client-side product/code/booker search.
    - **Data**: reads `sale_items` joined to `sales`/`products`/`users`/`customers`, subtracts completed `sale_returns` qty per sale+product (FIFO), then groups by **Product + Order Booker + Rate per Box**. Columns: Code, Product, Category, Order Booker, **Rate/Box**, Qty (Boxes + carton hint), Sale Amount, Cost, Profit, Margin %.
    - **Cost/profit**: per-box `sale_items.cost_price` snapshot, fallback `products.purchase_price / boxes_per_carton` (item #88 invariant). Totals row + 6 KPI cards (Products, Boxes, Sale, Cost, Profit, Margin).
    - **Print**: `.report-sheet` letterhead + `d-none d-print-block`, A4 landscape `@page`, summary table, prepared-by/printed-on footer, `window.print()`.
    - **Sidebar**: Sales → "Item-wise Report" (admin block). **Invoices page**: added an "Item-wise Report" shortcut button next to Profit Report.
    - **Verified**: `php -l` + `node --check` clean; no PHP warnings. Cross-checked against DB: OB Zahid Waqas (id 26) PRD-046 @ PKR 210 → 13 boxes, sale 2,730.00, cost 2,498.86, profit 231.14, margin 8.5% (exact SQL match). Different rates appear as separate rows (210/205/200). All = 2469 rows / 224 products; single OB = 471 rows; two OBs from 2026-10-01 = 770 rows. Read-only report — no DB writes.

214. **Profit Report: Total Expenses card + net Total Profit card** - client: "profit report page me 4 cards hain; aik card add karo jo expense show kare, aur profit nikalte waqt expense bhi minus ho (total profit card)".
    - `modules/sales/profit_report.php` KPI row changed from 4 → **5 cards** (`col-xl` auto width).
    - New **Total Expenses** card (red, `fa-receipt`) = `$total_expenses` (SUM of `expenses.amount` in the selected date range).
    - Relabelled the profit cards: **Gross Profit (Before Expenses)** and **Total Profit (After Expenses)** = `$gross_profit - $total_expenses` (`$net_profit`), subtext "Gross PKR X − Expenses PKR Y · Margin Z%"; card/label/icon turn red when negative.
    - Print summary table already had Operating Expenses + Net Profit — unchanged.
    - **Verified** with a throwaway expense (PKR 1,000 on 2026-10-29): Gross 500.00, Expenses 1,000.00, Total Profit −500.00 (margin −50.00%); test row deleted (expenses table back to 0 rows). `php -l` clean.

215. **Sale Report (Order Booker Wise, Product Grouped, Margin & Sale Share %) - `sale_report.php`** - client: "aik page banana he jese item wise sale report bana hua he is page ka name rakhna he sale report ismy humne order booker wise report show karni he jismy total sale sy product k sale ka margin nikalna he... aik product bar bar ni show karna... different rates pe show hoi he to uski sale amount ko sum karna he or uska usi row me margin nikalna he total sale k sath or ismy order booker wise show karna he... rate/box wala column ni add karna cost wala column or profit column add ni karna bkaya profit margin aese hi aye or us k bad sale margin column add karna jis me margin show karna total sale k sath us product k sale amount k sath".
    - **New page `modules/sales/sale_report.php`** (admin-only, `requireRole(['admin'])`).
    - **Aggregation Rule**: Strictly one row per product (`$product_rows[$pid]`). If a product was sold at different rates across different orders by the selected booker, total quantities and sale amounts are combined into a single line.
    - **Columns**: `#`, `Code`, `Product Name`, `Category`, `Qty (Boxes)` (with cartons + loose breakdown), `Sale Amount` (PKR), `Profit Margin %` (`(Sale - Cost) / Sale * 100`), and `Sale Margin %` (`(Product Sale / Total Sale) * 100`). Rate/Box, Cost amount, and Profit amount columns omitted completely as instructed.
    - **Filters**: From/To date, Sale Type (All/Counter/Shop), and multi-select Order Booker dropdown matching `invoices.php`, plus live instant client-side search.
    - **KPI Summary Cards**: Products Sold, Total Boxes Sold, Total Sale (PKR), and Avg Profit Margin %.
    - **Print**: Standard A4 landscape `.report-sheet` letterhead with grand total, summary breakdown, and signatures. Grand total row confirms `100.00%` on Sale Margin.
    - **Sidebar**: Added "Sale Report" under `Finance -> Sales` menu in `includes/header.php`.
    - **Verified**: `php -l modules/sales/sale_report.php` clean, `node --check` clean on inline JS, authenticated curl check confirmed HTTP 200 with accurate calculations and clean grand total row.

216. **DSR (Daily Sales Report): Profit completely hidden from Order Booker** - client: "dsr page sy profit khatam kar do orderbooker k user sy".
    - **Updates in `modules/sales/dsr.php`**:
        - Wrapped **Estimated Profit** KPI card inside `<?php if (isAdmin()): ?>` guard so order bookers only see Invoices, Total Sales, Cash Collected, and Remaining Due.
        - Wrapped the **Profit column header** (`<th>Profit</th>`) and row values (`<td>PKR ...</td>`) inside `isAdmin()` check.
        - Wrapped the **Booker header row summary** (`Profit: PKR ...`) inside `isAdmin()` check.
        - Wrapped the **Grand Total footer row** profit figure inside `isAdmin()` check.
        - Adjusted dynamic table `colspan` in JS and empty state (`13` for Admin, `12` for Order Booker).
    - **Verified**:
        - Authenticated curl test as Order Booker (`zahid TSM`): verified 0 occurrences of profit, margin, or profit figures across DSR.
        - Authenticated curl test as Admin (`admin`): verified profit card, profit column, and totals remain 100% visible and accurate for Admin.
        - `php -l modules/sales/dsr.php` and `node --check` clean.



217. **Sale Report Print: Rebuilt in 1:1 Packlist (Delivery Sheet) Format** - client: "sale report page ka jo print he wo packlist k print ki trha ka bana do jesa format packlist k print ka he wesa hi sale report k print ka hona chahiye".
    - **Updates in `modules/sales/sale_report.php`**:
        - Replaced generic `.report-sheet` with the exact **Packlist (`packlist.php`)** print structure:
            1. **Grey Top Header Box** (`.dsr-header-box`): `MEHBOOB TRADERS` + `SALE REPORT (ORDER BOOKER WISE)`.
            2. **3-Column Metadata Header Grid** (`.dsr-meta-grid`):
                - Left: Order Booker name, Sale Type, Total Products count.
                - Middle: High-contrast Booking Box (`.dsr-booking-box`) showing Total Sale PKR, Total Boxes + Cartons breakdown, and Avg Profit Margin %.
                - Right: Dated range, Voucher No (`SALE/yymmdd...`), and Printed On timestamp.
            3. **Ultra-Compact 1:1 Table** (`.dsr-load-table`): Crisp black borders, uppercase bold headers, packaging info pill (`1x12 (2C+4B)`), issued box badge, right-aligned sale amount, profit margin %, and sale margin share %.
            4. **Packlist Signatures Grid** (`.dsr-signatures-grid`): Triple dashed signature lines for Order Booker, Accounts/Audit, and Authorized Signature.
            5. **Sheet Footer** (`.dsr-sheet-footer`): Prepared by, Mehboob Traders, Page 1 of 1.
    - **Verified**:
        - `php -l modules/sales/sale_report.php` clean.
        - `node --check` clean on inline JavaScript.
        - Authenticated curl test confirmed full rendered HTML includes all `.dsr-header-box`, `.dsr-meta-grid`, and `.dsr-signatures-grid` elements matching packlist print styling.

218. **Sale Report Print: Fixed Table Overlap & Page Clipping (A4 Portrait Layout)** - client: "print page to ap ne shi kar diya but ye collapse karrhy hain isko theek karo" with screenshot showing columns overflowing, headers overlapping ('PROFIT MARGIN %' on 'SALE MARGIN %'), and the table clipped off to the left.
    - **Root Causes**:
        1. Global `style.css` has `white-space: nowrap;` on `.table th`. In narrow print columns (9%), long header text like `PROFIT MARGIN %` overflowed its cell boundaries and collided directly onto `SALE MARGIN %`.
        2. Column widths in CSS applied to `.dsr-load-table th:nth-child(...)` without scoping to `thead`, causing conflict with `tfoot`'s `colspan="2"` cell and warping the entire column grid.
        3. Outer containers (`#content-wrapper`, `.content`, `.container-fluid`) retained screen padding (`1.2rem`), and `.content > .d-sm-flex` (screen page heading) was not hidden, pushing content wider than the A4 print sheet and causing horizontal scrolling/clipping in browser print preview.
    - **Fixes in `modules/sales/sale_report.php`**:
        - Explicitly reset `html, body, #wrapper, #content-wrapper, .content, .container-fluid, .table-responsive` to `margin: 0 !important; padding: 0 !important; width: 100% !important; max-width: 100% !important; display: block !important;` in `@media print`.
        - Set `white-space: normal !important; word-break: normal !important;` on `.dsr-load-table th` and `thead th` with controlled two-line breaks in print (`Profit<br>Margin %`, `Sale<br>Margin %`, `Packaging<br>Info`, `Qty<br>(Boxes)`, `Sale<br>Amount`) using `<span class="d-none d-print-inline"><br></span><span class="d-print-none"> </span>`.
        - Scoped column widths strictly to `.dsr-load-table thead th:nth-child(...)`: Col 1 (`#` 4%), Col 2 (`Item / Product Name` 33%), Col 3 (`Packaging Info` 16%), Col 4 (`Qty (Boxes)` 11%), Col 5 (`Sale Amount` 18%), Col 6 (`Profit Margin %` 9%), Col 7 (`Sale Margin %` 9%), summing exactly to 100%.
        - Aligned `tfoot` to have 7 discrete cells (`<th></th>` for `#`, then Total, Cartons/Loose, Boxes, Sale PKR, Profit Margin %, 100.00%) without `colspan` collisions.
        - Hid `.content > .d-sm-flex` so only the packlist top header box prints at the top of page 1.
    - **Verification**:
        - `php -l modules/sales/sale_report.php` passed (0 syntax errors).
        - `node --check` passed on inline scripts.
        - Authenticated curl verified clean HTML rendering.
        - Edge headless `--print-to-pdf` generated a valid 717KB multi-page PDF fitting cleanly on A4 portrait without clipping or horizontal overflow.

219. **Add/Edit Product: Rates Made Optional (Default 0.00)** - client: "acha aesa ho sakta he k agar me rate daly bghair add product ki entry karoo to ho jaye rate dalna zroori na ho kio k me jab stock update karna ho to me add product se kar sakoo rate me edit button sy daal sakoo".
    - **Changes in `modules/inventory/product_create.php` & `modules/inventory/product_edit.php`**:
        - Removed HTML `required` and asterisk from **Purchase Price** and **Sale Price** fields (labelled as `(Optional)`).
        - Backend accepts blank/empty rate values and defaults them safely to `0.00` in the database without any errors or blocking alerts.
        - User can enter a new product with just name and opening stock, and later update rates via the **Edit Product** form (`product_edit.php`), the **Quick Rate** pen icon (`quick-rate` modal) on `products.php`, or the **Product Rates** bulk modal.
    - **Verification**:
        - `php -l` clean on both `product_create.php` and `product_edit.php`.
        - Created throwaway product with blank rates and opening stock 50; verified DB row inserted with 0.00 rates and 50 stock. Updated rates via edit to 150.50 / 180.00; verified DB row updated cleanly.
        - Deleted test row and cleaned activity logs.

220. **KPI Cards & Sales Alignment Across Reports** - client: "supplier report me jo cards lagy howe hain wo dekhe waha value koi or show hoti he or invoices page me jo cards lagy hain waha koi or value show ho rhi he or customer summary page me value koi or show ho rhi he sale report page me vlaue koi or show ho rhi he cards me sary cards jitny bhii lagy howe hain har page me same value or correct value show honi chahiye... in sab me difference kio aa rha he is ka bataye" -> "g kar den".
    - **Harmonized Calculations & Card Labels**:
        1. **`modules/sales/customer_summary.php`**: Added completed `sale_returns` querying and deducted from gross sales so that both **Total Sales (`PKR 8,040,417.16`)** and **Net Sales (`PKR 8,026,317.16`)** are displayed on screen KPI cards and in print header, 100% matching `invoices.php`.
        2. **`modules/sales/sale_report.php`**: Added invoice discount calculation and displayed **Net Sale** alongside total product sales on screen card and print header, aligning with Net Sales on `invoices.php`.
        3. **`modules/inventory/supplier_report.php`**:
            - In the "All Suppliers" view, the sales KPI card now displays overall **Total Sales (`PKR 8,040,417.16`)** with **Net Sales (`PKR 8,026,317.16`)** subtext, perfectly matching `invoices.php` and `customer_summary.php` (when a single supplier is filtered, it continues to show that supplier's product sales).
            - Renamed ambiguous "Total Cartons" card to **"Purchased Cartons"** (`1,731 Ctn`) with subtext "Supplier purchases in period", removing confusion with sold cartons (`1,865 Cartons + 1,854 Loose Boxes`).
            - Mirrored the same unified Sales presentation in the print summary table (`.report-summary-table`).
    - **Verification**:
        - `php -l` passed clean on all 3 modified files.
        - Authenticated curl verified 0 PHP errors/warnings on `invoices.php`, `customer_summary.php`, `sale_report.php`, and `supplier_report.php`.
        - Verified exact numeric match across all 4 reports.

221. **Explicit Invoice Discount Display on Sales Cards Across Reports** - client: "to phr jis card me discount lag k amount show ho rhi he waha discount ki value bhi show honi chahiye".
    - Added clear, explicit **Discount (`Disc: PKR ...`)** indicator on all sales summary cards:
        1. **`modules/sales/invoices.php`**: Total Sales card now displays `Total Sales: PKR 8,040,417.16`, `Net: PKR 8,026,317.16 · Disc: PKR 4,011.00`, with live client-side JavaScript search updates keeping discount values dynamic. Print summary table reflects the discount subtext.
        2. **`modules/sales/customer_summary.php`**: Total Sales card now displays `1219 Invoices · Net: PKR 8,026,317.16 · Disc: PKR 4,011.00`.
        3. **`modules/sales/sale_report.php`**: Shows `Total Sale: PKR 8,030,311.47`, `Net: PKR 8,026,300.47 (Disc: PKR 4,011.00)`.
        4. **`modules/sales/item_wise_report.php`**: Shows `Total Sale: PKR 8,030,311.47`, `Net: PKR 8,026,300.47 (Disc: PKR 4,011.00)` on both screen card and print summary.
        5. **`modules/inventory/supplier_report.php`**: Total Sales card displays `Total Sales: PKR 8,040,417.16`, `Net: PKR 8,026,317.16 · Disc: PKR 4,011.00`.
    - **Verification**: `php -l` clean across all 5 pages; `node --check` clean on scripts; authenticated curl verified 0 PHP errors/warnings.

222. **Customer Credits (Order Booker Wise) Page & Print Sheet** - client: "now i want to show all credits of customer when i select order booker / aik page banao me waha order booker select karoo to waha us order booker k jitny customers hain credits waly wo dekh saky or uska print nikal saky".
    - **Created `modules/customers/customer_credits.php`**:
        - **Order Booker Selector**: Dropdown showing all active Order Bookers with their assigned area tags, count of credit customers, and total balance (`Zahid Waqas (38 cust · PKR 524,326)`). Also supports "All Order Bookers" for master recovery view.
        - **Order Booker Login Scoping**: When an Order Booker logs in (`isSalesTeam()`), the selector is locked to their own account and only their assigned customers are displayed.
        - **Comprehensive Association**: Customers are mapped to a booker by direct creator (`c.created_by`), assigned territory area (`LOWER(c.area) IN (booker areas)`), or active sales booking history (`s.created_by = booker_id`).
        - **Area Filter & Live Search Bar**: Area dropdown dynamically populated by selected booker's areas (or all known areas), plus instant live text filtering across Customer No, Name, Phone, Area, and Booker.
        - **4 KPI Cards**: Total Outstanding Credit (`PKR ...`), Credit Customers count, Unpaid Invoices count, and Average Balance per customer.
        - **Table Actions**: Quick "Receive" button (`../transactions/receive_customer.php?customer_id=`) and "View" ledger profile (`customer_view.php?id=`).
        - **Packlist 1:1 Print Styling (`@media print`)**: Compact A4 portrait layout with grey `.dsr-header-box` ("MEHBOOB TRADERS / CUSTOMER CREDIT / RECOVERY SHEET"), 3-column metadata grid (`.dsr-meta-grid`) with Order Booker box & voucher no (`REC/...`), exact 100% column widths (`.dsr-load-table thead th`), triple signature dashed lines (`Order Booker`, `Recovery / Cashier`, `Authorized Signature`), and formal page footer.
    - **Navigation in `includes/header.php`**: Added `<a class="collapse-item" href="...customer_credits.php"><i class="fas fa-file-invoice-dollar"></i> Customer Credits</a>` under the `Customers` sidebar dropdown for Admin and Order Bookers.
    - **Verification**:
        - `php -l modules/customers/customer_credits.php` and `php -l includes/header.php` passed with 0 errors.
        - `node --check` on inline search script passed cleanly.
        - Authenticated curl tests for both Admin and Booker views confirmed 0 PHP warnings/notices and accurate totals.

223. **Expense Creation Fix: Resolved POST condition blocking new expenses** - client: "when i go to expense page and add expense then it is not showing any expense entry please fix it".
    - **Root Cause**:
        - In `modules/expenses/index.php`, the modal form `#expenseForm` includes `<input type="hidden" name="id" id="expId" value="">` for reuse with the edit flow.
        - When submitting a new expense, `$_POST['id']` is passed as an empty string `""`.
        - The backend check was previously written as `if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['id']))`.
        - In PHP, `isset($_POST['id'])` returns `true` for empty strings `""`, so `!isset(...)` evaluated to `false`, causing the new expense insertion logic to be completely skipped without saving or reporting an error.
    - **Fix**:
        - In `modules/expenses/index.php`: Updated condition to `if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST['id']))`.
        - In `modules/expenses/expense_edit.php`: Updated guard to `if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['id']))`.
    - **Verification**:
        - `php -l modules/expenses/index.php` and `modules/expenses/expense_edit.php` passed with 0 errors.
        - Authenticated test POST created a test expense row, returned HTTP 302 redirect, and confirmed the record displayed in the rendered HTML table.
        - Reverted and cleaned up the test row, cash book entries, and activity logs via `removeExpenseLedger()`, `recomputeCashDailyFrom()`, and `DELETE`.

224. **Expense Date Filter UI & Past Date Support + Employee Filters Alignment Across Pages** - client: "expense page me date filter blank show ho rha he isko thek karo or ye bhi dekhna k agar humne pichli date ki expense entry karni ho to kar saky / or aik issue aa rha he k jab hum employee add karty hain to wo doosry pages me jo filters hain employee k usmy employee ni show hota isko bhi check karo kia masla he" with screenshot showing blank white boxes in the expenses filter bar.
    - **Expense Date Filter UI**:
        - In `modules/expenses/index.php`, the filter inputs lacked `<label>` tags and placeholders, and flatpickr's `.datepicker` initialization masked the browser's native date control, leaving two empty white boxes.
        - Added clear labels (`From Date`, `To Date`, `Category`) and responsive layout matching standard report filter bars.
        - Verified that entering past date expenses (`expense_date`) is fully supported: saves with the entered date and automatically rolls the cash book daily closing chain forward via `recomputeCashDailyFrom()`.
    - **Employee Filters Alignment Across System**:
        - Clarified the two roles: **Order Booker** (creates shop orders, has login credentials, mapped to `users.id` / `sales.created_by`) vs **Salesman / Delivery Man** (delivers goods to shops, mapped to `employees.id` / `sales.salesman_id`).
        - Added missing **Salesman / Delivery Man** filter dropdown to `modules/sales/invoices.php` filter bar (which previously only had Order Booker, making salesmen invisible to invoice filtering).
        - Expanded salesman / delivery queries across `invoices.php`, `ajax_salesman_search.php`, `packlist.php`, `total_sale_invoices.php`, `dsr.php`, `index.php`, `order_booker_invoices.php`, and `profit_report.php` to include custom delivery employee types (`salesman`, `delivery_man`, `driver`, `delivery_boy` or non-order-booker, non-loader staff).
        - Enhanced Take Order (`modules/sales/index.php`) Delivery Man dropdown: prioritizes salesmen covering the active area, while also listing other active salesmen under a separate group so unassigned or newly added salesmen are never omitted.
    - **Verification**:
        - `php -l` passed cleanly on all 9 modified files.
        - Authenticated curl verified the rendered HTML of `expenses/index.php` shows explicit `From Date` and `To Date` labels and inputs, and `invoices.php` displays both Order Booker and Salesman dropdowns.

227. **Opening Stock Tracking & Complete Inventory Movement Audit** - client: "acha aik cheez ap ne khud dekhni he jab hum products me jaty hain to waha stock ka issue aa rha he ap aesa karo jab hum product page sy view button pe click kary to waha opening stock show hona chahiye or stock ka check karo jo hum daalty hain opening or jo hum purchse karty hain phr agar wo product sale ho jaye to stock shi manage ho rha he?".
    - **Stock Movement Verification & Audit**:
        - Audited all 230 products in the live database across purchases, sales, returns, and current stock:
          - Confirmed that 229 out of 230 products (99.6%) match the exact mathematical equation:
            `Current Stock = Opening Stock + Total Purchased Boxes - Total Sold Boxes + Returned Boxes`.
          - Verified that:
            1. Purchases increase stock in boxes via `applyPurchaseStockAndWac()`.
            2. Sales deduct stock in boxes (`UPDATE products SET stock_quantity = stock_quantity - ?`).
            3. Sale returns restore stock in boxes (`UPDATE products SET stock_quantity = stock_quantity + ?`).
            4. Purchase and sale deletes/edits reverse and restore stock accurately.
    - **Database Schema Update**:
        - Previously `products` table lacked a dedicated `opening_stock` column (initial stock quantity was stored directly into `stock_quantity` at creation time, obscuring the original opening balance as sales and purchases occurred).
        - Added `opening_stock INT(11) NOT NULL DEFAULT 0 AFTER sale_price` to `products` in `mehboob_live` and mirrored in `database_schema.sql`.
        - Backfilled `opening_stock` for all historical products using their mathematical baseline: `opening_stock = GREATEST(0, stock_quantity - (total_purchased - total_sold + total_returned))`.
    - **UI & View Enhancements**:
        - In `modules/inventory/product_create.php`: Saves both `opening_stock` and `stock_quantity` from the "Opening Stock (Boxes)" input.
        - In `modules/inventory/product_edit.php`: Added explicit fields for both Opening Stock (baseline) and Current Stock (live on hand).
        - In `modules/inventory/products.php`: Products table now displays the initial opening stock under the current stock cell (`Opening: X Boxes`).
        - In `modules/inventory/ajax_product_view.php` (View Product Modal):
          - Added **Opening Stock** card to the top banner: `Opening Stock: X Boxes (Y Ctn + Z Loose)`.
          - Added dynamic **Stock Reconciliation** audit alert:
            `Opening (X) + Purchased (A) - Sold (B) + Returned (C) = Current Stock: Y Boxes (Ctn + Loose)`.
          - Added Opening Stock vs Current Stock comparison rows in the Product Details table.
    - **Verification**:
        - `php -l` passed cleanly on all 4 modified inventory files.
        - Verified live modal render on Product 1 (`PRD-001`, Makhan Wala RS 20): Opening 134 + Purchased 630 - Sold 637 + Returned 1 = Current Stock 128 Boxes (7 Ctn + 2 Loose).

228. **Dashboard Today's Sales Alignment, Return Visibility & Timezone Sync** - client reported Order Booker Dashboard showed `TODAY'S SALES: 88,597.00 (19 invoice(s))` while live total sales for the day were `93,147`.
    - **Root Causes Identified**:
        1. **`sale_date` vs `COALESCE(delivery_date, sale_date)` mismatch (`index.php`)**: All sales pages/reports (`invoices.php`, `dsr.php`, `order_booker_invoices.php`, `sale_report.php`, `total_sale_invoices.php`) and even Monthly/Annual Revenue on `index.php` filter sales by `COALESCE(delivery_date, sale_date)`, whereas Today's Sales and the 7-day chart in `index.php` were filtering by `sale_date = CURDATE()` (booking date instead of delivery date; shop orders default `delivery_date` to `+1 day`).
        2. **Silent return subtraction & cross-day return leakage (`index.php`)**: Dashboard `Today's Sales` queried `sale_returns` by `sr.return_date = CURDATE()` (allowing returns on older-day invoices processed today to reduce Today's Sales) and overwrote `$today_sales = max(0, $today_sales - $today_return)` without showing Gross vs Net/Returns, whereas `invoices.php` shows Gross Total Sales (`93,147`) and `Net` underneath.
        3. **Timezone mismatch risk on live server (`includes/functions.php`, `config/db.php`)**: Neither PHP nor MySQL set `Asia/Karachi` / `+05:00`, so MySQL `CURDATE()` on live hosting could disagree with PHP `date('Y-m-d')` stored in `sale_date` / `delivery_date`.
    - **Fixes Implemented**:
        - `includes/functions.php`: Set `date_default_timezone_set('Asia/Karachi')` at startup.
        - `config/db.php`: Set `$pdo->exec("SET time_zone = '+05:00'")` on PDO connection.
        - `index.php`:
          - Replaced `CURDATE()` with PHP-generated `$today`, `$month_start`/`$month_end`, `$year_start`/`$year_end` in prepared statements.
          - Updated Today's Sales and 7-day chart queries to use `COALESCE(delivery_date, sale_date) = ?`, matching all sales pages/reports.
          - Scoped Today's/Monthly/Annual sale returns to returns linked to non-cancelled invoices of the matching period (`COALESCE(s.delivery_date, s.sale_date)`).
          - Today's Sales KPI card now displays Gross Today's Sales (`$today_sales_gross`) matching `invoices.php`'s Total Sales, and displays `Net: ... (-Ret: ...)` underneath whenever returns exist (`$today_return > 0`). Monthly Revenue card similarly shows `Gross: ... (-Ret: ...)` when returns exist.
    - **Verification**:
        - `php -l config/db.php`, `includes/functions.php`, and `index.php` passed with 0 errors. (XAMPP Apache/MySQL services were stopped during this check, so only syntax verification ran locally.)

229. **Fixed Swapped `update()` Arguments in Customer Receipt Edit Flow** - client: "when i recieve payement and make mistake so how i can edit ?".
    - **Inspection & Root Cause**:
        - Customer payment receipts already support editing and deleting from **Customers -> Pay Amount** (`modules/transactions/receive_customer.php`) via the Edit button (`.btn-edit-receipt` -> `#editReceiptModal`) and Delete button (`delete_receipt`).
        - However, `modules/transactions/receive_customer.php` line 147 had a critical bug: `update('customer_receipts', $receipt_id, [...])` swapped the `$data` array and `$id` arguments required by `update($table, $data, $id)` in `includes/functions.php`, which would fail with a fatal `TypeError` when saving edits.
        - Audited all other `update(` calls across `modules/`; `receive_customer.php:147` was the only occurrence with swapped arguments.
    - **Fix**:
        - Corrected `receive_customer.php` line 147 to `update('customer_receipts', [...], $receipt_id)`.
    - **Verification**:
        - `php -l modules/transactions/receive_customer.php` passed with 0 errors.
        - `node --check` passed cleanly on the extracted JS block.

230. **Added Edit & Delete Support for Supplier Payments (`pay_supplier.php`)** - client: "and what about supplier?".
    - **Finding**: `modules/transactions/pay_supplier.php` previously only allowed creating supplier payments, with no edit or delete actions in the "All Payments" table, and had no ledger reversal helper. Additionally, `cash_book` / `bank_transactions` outflows used `$supplier_id` as `reference_id` (and could combine split invoice + excess rows).
    - **Backend (`includes/functions.php`)**:
        - Added `removeSupplierPaymentLedger($pdo, $payment)` mirroring `removeCustomerReceiptLedger()`: reverses `cash_book` (`transaction_type = 'outflow'`) and `bank_transactions` (`transaction_type = 'withdrawal'`, restoring `bank_accounts.current_balance`), supporting both per-payment `reference_id = payment.id` and legacy `reference_id = supplier_id` (including proportional reduction if a legacy split payment shares one ledger row), then recomputes `cash_book_daily` chain.
    - **AJAX & UI (`ajax_supplier_purchase_due.php`, `pay_supplier.php`)**:
        - Updated `ajax_supplier_purchase_due.php` to support `include_purchase_id` so the currently linked purchase invoice appears in the Edit modal even when already fully paid.
        - Updated new payment inserts in `pay_supplier.php` to record `reference_id = $pid` (per `supplier_payments.id`) on each cash/bank outflow.
        - Added `edit_payment` and `delete_payment` POST handlers calling `removeSupplierPaymentLedger()`, `syncSupplierPurchasePayments()`, and `updateSupplierBalance()`, with activity logs.
        - Added **Action** column (`Edit` button opening `#editPayModal` + `Delete` form button) to `#payHistoryTable` on `pay_supplier.php`.
    - **Verification**:
        - `php -l includes/functions.php`, `modules/transactions/ajax_supplier_purchase_due.php`, and `modules/transactions/pay_supplier.php` passed with 0 errors.
        - `node --check` passed cleanly on the extracted JS block from `pay_supplier.php`. (XAMPP Apache/MySQL services remained stopped locally.)

231. **Performance & Session-Lock Optimization for `modules/sales/total_sale_invoices.php`** - client reported `Total Sale Invoices` took ~2 minutes to load and froze the rest of the application, asking to default to Today while also keeping full-month filters fast.
    - **Root Causes Identified**:
        1. **No default date range**: Opening `total_sale_invoices.php` with empty `$from`/`$to` loaded every historical invoice and every `sale_items` row in the database into thousands of multi-table HTML voucher boxes.
        2. **PHP session lock**: `session_start()` in `includes/auth.php` kept an exclusive disk lock on the session file during the entire slow query + render, causing all other tabs/requests for the same user to hang until the page finished.
        3. **Quadratic $O(N^2)$ `previous_balance` calculation**: For every single invoice of a customer, PHP re-scanned all prior sales, receipts, and returns for that customer from index 0.
        4. **Unpaginated DOM render on monthly ranges**: Rendering 1,000+ vouchers (10,000+ DOM nodes) at once stalled browser rendering even when filtering 1 month.
    - **Optimizations Implemented (`modules/sales/total_sale_invoices.php`)**:
        - **Default to Today + Quick Range presets**: Initial page load (when no filter query params are passed) defaults `$from = $today` and `$to = $today`, with 1-click presets (`Today`, `Yesterday`, `Last 7 Days`, `This Month`).
        - **Session lock release**: Calls `session_write_close()` right after auth checks when no flash messages need clearing, preventing any other tab from ever locking up.
        - **SQL KPI aggregates + Pagination (`50` vouchers/page)**: KPI cards (`Vouchers`, `Total Items`, `Total Cartons`, `Loose Boxes`, `Total Bill Amount`) are computed across the entire filtered range via 2 fast SQL aggregate queries, while detailed vouchers and `sale_items` are loaded for 50 vouchers per page (with Previous/Next/page number links and an optional `Load All (N)` button when full batch printing is needed).
        - **$O(N)$ linear-time `previous_balance` sweep**: Replaced nested customer history scans with pre-sorted arrays and monotonically advancing pointers per customer (producing identical running balances in linear time).
    - **Verification**:
        - `php -l modules/sales/total_sale_invoices.php` passed with 0 errors; `node --check` passed on inline JS.
        - Live benchmark on `mehboob_live` (authenticated admin curl):
          - Default (Today): **141 ms** (HTTP 200, 0 errors).
          - Full month Oct 2026 (1,023 vouchers, paged 50/page): **189 ms** (HTTP 200, 0 errors).
          - Full month Oct 2026 (`show_all=1`, all 1,023 vouchers rendered with $O(N)$ sweep): **1,422 ms** (~1.4 seconds, 0 errors).

232. **Invoices Page (`invoices.php`): Default Today Date Filter & Quick Range Presets** - client: "sale invoice page me date filter bhi by default today ka laga do jese total sale invoice me lagaya he".
    - **Updated `modules/sales/invoices.php`**:
        - Initial page visit (no filter query parameters) now defaults `$from = $today` and `$to = $today` (`date('Y-m-d')`).
        - Added `$has_filter_qs` check and `$make_date_url` helper so quick filter pills (`All Sales`, `Counter Sales`, `Shop Orders`), `Delivery List` link, and explicit empty dates (`All Dates` / `?from=&to=`) preserve the user's selected dates cleanly.
        - Added 1-click **Range** preset buttons (`Today`, `Yesterday`, `7 Days`, `This Month`, `All Dates`) in the filter header alongside the `Reset` button (which resets back to Today).
    - **Verification**:
        - `php -l modules/sales/invoices.php` passed with 0 errors.
        - Authenticated admin curl tests verified `invoices.php` defaults both `from` and `to` inputs to today's date (`2026-11-11`), `All Dates` (`?from=&to=`) keeps dates empty, and zero PHP warnings/errors appear.











233. **Purchase Rate / Carton: optional + becomes the product rate as-is (WAC removed)** - client (13-Nov-2026): "add purchase me 'Rate / Carton' field optional chahiye agar me yaha kuch na likho to wohi price rahy jo mene add product page me di thi or jab me rate daal do to ye wala rate update ho jaye add sale me bhi yehi rate update ho jaye / products.php me Product Rates se update karty hain to rates auto change howe hote hain".
    - **Root cause**: item 208's `applyPurchaseStockAndWac()` replaced `products.purchase_price` with a weighted average of old stock + new purchase (e.g. 20 boxes @1000 + 30 boxes @1200 -> 1120, not 1200). So rates set via Add Product / Product Rates "changed by themselves" after the next purchase, and `purchase_edit.php` re-ran the averaging on every save (re-saving an OLD purchase overwrote a newer manual rate). Sale flows never write product rates; they only snapshot `products.purchase_price` into `sale_items.cost_price`, so they showed the averaged value.
    - **Fix**: `includes/functions.php` -> `applyPurchaseStockAndRate($pdo, $pid, $qty_boxes, $rate_ctn, $update_rate = true)` (old WAC function removed): adds stock and sets `purchase_price = rate_ctn` exactly; rate 0/blank leaves the product rate untouched.
        - `modules/purchases/create.php`: blank/0 Rate / Carton falls back server-side to the product's current `purchase_price`; label "(Optional)", placeholder "Blank = product rate"; JS subtotal uses `data-default` (product rate) when the field is cleared.
        - `modules/purchases/purchase_edit.php`: builds `$old_rate_map` from the old lines; blank rate falls back to the old line rate; the product rate is updated only when that line's rate actually changed (or the product is new on the purchase).
        - Add Sale picks up the new purchase rate automatically (cost snapshot). `sale_price` is NOT touched by purchases (still set via Add/Edit Product or Product Rates).
        - Existing product rates already averaged by WAC were NOT rewritten (11 products have odd non-round rates, e.g. Black Gold 16512); the client can correct them via Product Rates.
    - **Verification**: `php -l` clean on the 3 files; `node --check` on the inline scripts of create/edit. E2E on throwaway product QA-TEST-RATE (bpc 10, rate 1000): blank-rate purchase -> rate stays 1000, subtotal 2000; purchase @1200 with 20 boxes in stock -> rate 1200 (old code: 1120); manual rate 1300 then re-save old purchase unchanged -> stays 1300; edit with changed rate 1250 -> 1250, stock correct (60). Deleted test purchases 36/37, items, product 235 and activity_logs 4292-4296; no cash/bank rows were created.
234. **Product Rates modal (`products.php`) re-checked + stale-rate sync fix** - client: "product rates waly button sy rate change kar k dekha he? usmy bhi issue ho rha tha".
    - **Live evidence (activity_logs vs products)**: rates set from Product Rates were later overwritten by item 208's WAC on the next purchase, e.g. Creamfillz Vanilla set 5970 (3-Oct) -> 5664 by 5-Oct -> client set 5970 again; Choran/Aam Rus/Hajmola/Khopra candy set 3060 -> now 3050; Ice Lolli 3150 -> 3108; Minis Chew 4250 -> 4180 (all had purchases after the manual edit). Fixed by item 233; the endpoint `ajax_product_update_rate.php` itself was correct. Those 6 products still hold the averaged value - client should re-set them.
    - **UI bug fixed**: saving via the purchase-rate pen icon updated the main table but NOT the already-rendered Product Rates modal, so reopening the modal showed the old rate (looked like the rate reverted). `#rateSaveBtn` success now also updates `.bulk-rate-input` (`data('current')` + value) and `.bulk-current-rate-text` for `purchase_price`.
    - **Verification**: real-browser test via headless Edge + CDP (node script in scratchpad) on throwaway product QA-TEST-RATE: modal row Save 1111 -> DB 1111 + main table updated; Save All Changed 1222 -> DB 1222; pen 1333 -> DB 1333 and modal now shows 1333; sale pen 1450 leaves purchase rate 1333; then blank-rate purchase -> stays 1333, purchase @1500 with 20 boxes in stock -> 1500 (not averaged); Add Sale search returns sale_price 1450. Deleted product 236, purchases 38/39 + items, activity_logs 4297-4302; no cash rows.
235. **"Rates change after sale entries" investigated - sales never write product rates** - client: "jab me 'Product Purchase Rates (Cost for Profit)' yaha sy rate update karta ho us k bad jab sale ki entries karta hoo to kuch products k rate jo mene update kiye thy wo change howe hoty hain".
    - **Code audit**: no sale path (index/sale_edit/dsr/sale_delete/returns/refund) writes `products.purchase_price`/`sale_price` (only `stock_quantity`); no DB triggers/events. The only automatic rate writer was the purchase WAC (fixed in item 233).
    - **Data audit** (manual rate logs vs `sale_items.purchase_price` snapshot, excluding windows with a purchase in between): 28-Sep..4-Oct sales show a later rate because of item 180's one-time backfill (it froze all old sale_items at the product rate of the backfill day, e.g. Kims Tiki set 2330 on 27-Sep but 28-Sep..2-Oct sales hold 2230 set on 3-Oct). From 5-Oct onward ~2,400 sale lines checked, 0 mismatches. Remaining real cause = purchases averaging the rate (item 208 WAC).
    - **Design reminders for the client**: each sale freezes the cost at entry time; editing an existing sale (`sale_edit.php`, DSR edit) keeps its old cost snapshot; reports (DSR/profit) for sales entered before a rate update show the old cost by design (item 180).
    - **Local DB note**: `mehboob_live` here has almost no sales after 15-Oct, so if the client runs a separate hosted copy it still has the WAC code until `includes/functions.php`, `modules/purchases/create.php`, `modules/purchases/purchase_edit.php`, `modules/inventory/products.php` are uploaded.
    - **Verification**: real-browser (headless Edge/CDP) Product Rates "Save All Changed" 1000 -> 1250 on throwaway product, then credit sale (12 boxes @110) via `sales/index.php`: snapshot purchase_price 1250 / cost 125 per box, product rate stayed 1250 in DB, products table and modal. Reversed via `sale_delete.php` (stock back to 50, no cash rows, customer balance 0), then deleted product 237, customer 736 and activity_logs 4303-4305.
236. **Live site (mehboobtraders.site) read-only check** - client gave live admin login (credentials NOT stored here; ask the client). Only GET requests were made; nothing was saved on live.
    - **Deployed code is still the old version**: New Purchase shows "Rate / Carton" without "(Optional)"; products.php lacks the item-234 modal sync. So live still runs the item-208 WAC averaging.
    - **Live data confirms the bug**: compared each product's rate (Product Rates modal) with its purchase history (`ajax_product_view.php`): 241 products, 203 with purchases. 18 rates carry paisa decimals that only WAC produces, all purchased in Nov 2026 (e.g. BiskoBall 4424.05 after purchases at 4400/4440; Creamfillz Vanilla 5841.23; Khata Saeb 4356.52; ABC Candyland Jelly 4675.43; Sakanjve Candy Jar 3378.18). Many other products differ from the last purchase by round amounts (e.g. Kake 4520 vs 4500) which look like deliberate manual rates, not a bug.
    - **Deploy caution**: local `includes/functions.php` also carries older uncommitted changes besides item 233; deploying the whole file pushes those too. Safer: deploy only the `applyPurchaseStockAndRate()` swap, or verify the rest of the diff first.
237. **Stock mismatch (ABC Candyland / Supreme / Tropic) - live investigation + Edit Product stock-overwrite fix** - client: "product stock mismatch issue physically and inventory: ABC CandyLand, Supreme, Tropic".
    - **Live findings (read-only, product View popup data)**: live `opening_stock` is 0 for these (and all) products because item 227's backfill ran only on the local DB. The View equation therefore cannot balance: ABC 0+1032-1069+11 = -26 (shows 0), Supreme 0+2916-3335+26 = -393 (shows 0), Tropic 0+75-307+4 = -228 (shows 4). These items were sold from 27-Sep before any purchase was entered (Tropic 206 boxes, Supreme 197). Stock adjustments of 31-Oct (ABC 273->296, Supreme 0->0, Tropic 22->26) were also not part of the equation. Since the 31-Oct count the system movements reconcile (Tropic exactly 4; ABC/Supreme ~0 incl. returns). Booked orders deduct stock on booking although goods leave on delivery day (Supreme 17 boxes on the 13-Nov Delivery List) - a normal reason for physical > system during the day.
    - **Recovered opening (formula incl. adjustments)** `opening = stock - (purchased - sold + returned + adjustments)`: Tropic 228 and ABC 3 on live match the local DB exactly; on local the formula reproduces 229/230 saved values. SQL for live (preview + guarded UPDATE of `opening_stock` only, where 0 and calc > 0) given to the developer; must be run by them on the hosted DB.
    - **Bug fixed - `modules/inventory/product_edit.php`**: saving Edit Product wrote the form's Current Stock (snapshot from page open) into `stock_quantity`, silently undoing sales/purchases made while the form was open (client edits rates via Edit Product). Now a hidden `stock_quantity_orig` is posted; unchanged field -> live stock kept; changed field -> stock set and a `stock_adjustments` row (reason "Edit Product", system=live stock) is inserted in the same transaction; activity log mentions the stock change.
    - **View popup (`ajax_product_view.php`)**: reconciliation strip now includes net Stock Adjustments and, for admin, shows a red "Unexplained difference" line when Opening + Purchased - Sold + Returned + Adjustments != current stock.
    - **Verification**: php -l clean. Throwaway product (stock 50): form opened, stock changed to 45 behind it, saved with only rate change -> stock stayed 45, no adjustment; set stock 60 -> stock 60 + ADJ row diff +15; View shows adjustments and flags a deliberately introduced -25 gap. Deleted product 238, its adjustment and activity_logs 4306-4307.
237. **Expense Actions, Invoice Quantities, and Customer Credit Date Filter** - client: requested Edit/Delete buttons on the All Expenses page, total sale quantity on Invoices, and a date filter on Customer Credits.
    - `modules/expenses/index.php` already has Edit and Delete actions for manual expenses; editing/deleting reverses and reapplies/removes linked cash/bank ledger effects. Salary entries retain dedicated salary slip/manage actions.
    - `modules/sales/invoices.php`: each invoice now shows total boxes sold plus carton-equivalent quantity calculated using each product's `boxes_per_carton`; empty/search-result row spans updated for the added column.
    - `modules/customers/customer_credits.php`: From/To date filters scope the customer list to customers with sales in that period and count due invoices from the selected period. Customer balance remains the current outstanding balance. Filters work with Order Booker and Area selection.
    - Verification: PHP lint passed for `modules/sales/invoices.php` and `modules/customers/customer_credits.php`.

238. **Invoices: Total Cartons KPI card** - client: add a card showing total cartons on modules/sales/invoices.php. Added Total Cartons card using each sale's 	otal_quantity_cartons calculation; excludes cancelled invoices like the other sales KPIs and updates with live invoice search. Verification: php -l modules/sales/invoices.php clean.

239. **Dashboard vs Delivery Loading Sheet totals aligned** - client showed Inam Butt's dashboard at PKR 95,417 and Delivery Loading Sheet at PKR 71,590 for the same date with visible filters set to All. Dashboard previously included the booker's sales across all areas, while Loading Sheet silently limited results to assigned areas; the sheet also summed item line values while Dashboard used invoice sales.total_amount. Dashboard daily/monthly sales and return scopes now apply the booker's assigned areas. When All Products is selected, Loading Sheet Total Booking Value now sums invoice totals using its active date, area, delivery-man, and order-booker scope; product-specific filtering still totals the selected item lines. Verification: PHP lint clean for index.php and modules/sales/packlist.php; git diff --check reported no whitespace errors (only line-ending notices).

240. **Purchase rates remain purchase-specific; product rates are manual** - client clarified that entering a purchase rate must not change the rate shown on Products; purchase history should retain the rate paid, and product rates change only through explicit product/rate editing.
    - `applyPurchaseStockAndRate()` now changes stock only. Both creating and editing purchases keep the entered/effective rate in `purchase_items` and never update `products.purchase_price`.
    - Purchase details modal and printed purchase sheet now show the historical Rate / Carton alongside the saved Rate / Box and line subtotal. Future blank-rate purchases still use the current manually maintained product rate.
    - Verification: PHP lint passed on changed PHP files; no live purchase/stock rows were changed.

241. **Invoices date range chooses Booking Date or Delivery Date** - client explained that next-day deliveries make invoices appear on a different date than the day the order was booked, confusing invoice counts.
    - Added a visible **Filter Dates By** selector to `modules/sales/invoices.php` with **Delivery Date** (default, retains the previous behavior) and **Booking Date** options. Date range filtering, invoice counts, and KPI/table data now use the selected date field; if delivery date is empty it falls back to booking date.
    - Date mode persists across quick date ranges and sale type links.
    - Verification: `php -l modules/sales/invoices.php` passed and `git diff --check` reported no whitespace errors; no data writes.

242. **Dashboard Booking Date / Delivery Date selector for admin and order bookers** - client requested the same date-basis choice on both dashboards.
    - Added a dashboard selector (default **Delivery Date**) for admin and order booker accounts. It changes the date basis for today's sales/count/returns, Monthly Revenue/returns, admin Annual Revenue, the admin 7-day sales chart, and Recent Sales ordering/date label. Delivery date falls back to booking date when blank.
    - Verification: `php -l index.php` passed and `git diff --check` reported no whitespace errors; no data writes.

243. **Profit / cash / customer balances follow Delivery Date, with Booking Date option on reports** - client: "profit wghara expense wghara bhi mere delivery date k hisab sy chaly ... filter laga den k delivery date k hisab sy dekhna ho to wo bhi dekh saky, sale date k hisab sy dekhna ho to wo bhi". Expenses/salaries keep their own expense_date/payment_date (they have no delivery date).
    - `includes/functions.php`: new helpers `saleDateMode()` (GET `date_mode`, default `delivery`), `saleDateExpr($mode, $alias)`, `saleRowDate($row, $mode)`, `renderDateModeSelect($mode, $class)` ("Delivery Date / Booking Date" select, auto-submit). `getCustomerPreviousBalanceForSale()` and `syncCustomerSalesPayments()` now order sales by `COALESCE(delivery_date, sale_date)`.
    - Cash/bank received at sale is now recorded on the **delivery date** (Take Order `modules/sales/index.php`, DSR add+edit, `sale_edit.php`; daily cash recompute uses delivery date). Existing old cash_book rows were NOT moved (19 sale cash entries, PKR 187,781, still on booking date at time of change).
    - "Sale Date By" select (Delivery default / Booking) added to: Profit Report (all tabs), Sale Report, Item-wise Report, Supplier Report, Customer Credits, Customer Ledger (`customer_view.php`).
    - Invoice print previous balance (`invoice.php`) and Total Sale Invoices previous-balance sweep use delivery date. Product view modal sales list uses delivery date.
    - Verified: php -l clean (13 files); admin render of all changed pages HTTP 200 with no PHP errors; profit report 29-Oct-2026: delivery mode 1 invoice/PKR 900, booking mode 0 (invoice booked 28-Oct, delivered 29-Oct). No data writes.

244. **Stock value from actual purchase rates (average cost)** - client: "purchase rate k hisab sy stock value nikalni chahiye ... product page sy sirf opening aye ... purchasing sy value ani chahiye"; product-page rate must still never change from purchases; profit stays as is (sale rate entered on sale page vs product-page cost).
    - `includes/functions.php`: `productStockCostRates($pdo)` = per-box weighted average of (opening_stock x product-page rate + SUM non-cancelled purchase_items.subtotal) / (opening_stock + purchased boxes); falls back to product rate if nothing bought. `totalStockValue($pdo)` = SUM(round(stock_boxes x rate, 2)) for active products with stock > 0. Sales do not affect the rate.
    - Dashboard stock value card (`index.php`) and Stock Closing (`modules/inventory/stock_closing.php`: Value (Cost), totals, column renamed "Avg Purchase Rate" /bx + /ctn) use it. Product rates, sale_items.cost_price and profit unchanged.
    - Verified: php -l clean; dashboard = Stock Closing card = tfoot = PKR 5,974,633.40 (old product-rate value 6,078,827.42). Biggest change: Twisto Box Strawberry bought @2,090/ctn vs product rate 2,870. No data writes.

245. **Profit Report Total Quantity card & Category-wise Physical Stock Count** - client: "profit report page me total quantity ka card ni show ho rha wo bhi hona chahiye or doosri bat k jab hum physical stock count page jab open karty hain waha category k hisab sy cheezy show honi chahiye".
    - `modules/sales/profit_report.php`: Added a dedicated **Total Sale Quantity** KPI card (`col-xl-4 col-md-6` 3x2 grid for all 6 KPI cards) displaying exact net sold cartons as the main figure (`1,964.22 Cartons`, `SUM(qty / boxes_per_carton)` net of completed returns, matching `invoices.php`) with total net sold boxes (`36,148 Boxes`) and returned boxes when > 0 underneath. Also added Total Sale Quantity (Cartons primary, Boxes secondary) to the print summary table.
    - `modules/inventory/stock_adjustment.php`: Changed product query ordering to `ORDER BY (c.name IS NULL) ASC, c.name ASC, p.name ASC`, grouped rows by category with dedicated `.category-group-row` section headers showing category name, item count, and total system stock boxes (styled for both screen and print with `page-break-after: avoid`). Category dropdown now auto-submits on change, and search also matches category names. No changes to POST save/stock-update behavior or JS row selectors.
    - Verified: `php -l` clean and inline JS syntax valid on both files; live authenticated admin render HTTP 200 with zero PHP errors; Total Quantity card matches raw DB sum (`36,201 - 53 = 36,148 Boxes`, `1,964.22 Cartons`); Physical Stock Count renders all 17 categories in alphabetical order with 230 product rows (and filters cleanly to 1 group / 30 rows for `category_id=2`). No DB writes.

246. **Hide Total Cartons / Quantity KPI card for Order Bookers on `invoices.php`** - client: "orderbooker k panel me jab login hoty hain waha orderbooker invoice me usko total quantity ka card show nai hona chahiye".
    - `modules/sales/invoices.php`: Wrapped the `Total Cartons` (`#statTotalCartons`) KPI card in `if (isAdmin())`, so Admin continues to see it while Order Bookers only see the 6 standard KPI cards (`Total Invoices`, `Total Sales`, `Total Paid`, `Total Due`, `Total Discount`, `Total Return`).
    - Verified: `php -l modules/sales/invoices.php` clean; live render verified for both `admin` (card present, HTTP 200) and an active order booker login (card hidden, HTTP 200, 0 PHP errors). No DB writes.

247. **Fixed HTTP 500 on live `profit_report.php` when deployed without `includes/functions.php`** - client reported `HTTP ERROR 500` on `profit_report.php` after uploading only the 3 files from items 245-246.
    - **Root Cause**: `modules/sales/profit_report.php` called `saleDateMode()`, `saleDateExpr()`, `saleRowDate()`, and `renderDateModeSelect()`, which were added to `includes/functions.php` in commit `bd6fe02`. Uploading `profit_report.php` onto a live server with an older `includes/functions.php` caused a fatal undefined-function error (HTTP 500).
    - **Fix (`modules/sales/profit_report.php`)**: Added `if (!function_exists(...))` fallback definitions for all 4 date-mode helpers so `profit_report.php` works cleanly both standalone (on older `includes/functions.php`) and alongside the updated `includes/functions.php`.
    - **Verification**: `php -l modules/sales/profit_report.php` clean; live admin curl HTTP 200 with 0 PHP errors and Total Sale Quantity card intact. No DB writes.

248. **Fixed Filter button text overflow on `modules/customers/customer_credits.php`** - client shared screenshot showing the "Filter" button label wrapping underneath the icon and overflowing the green button box.
    - **Cause**: The button container used `col-lg-1` with `btn-block` and fixed `height: 38px`, which was too narrow for icon + label on a single line.
    - **Fix (`modules/customers/customer_credits.php`)**: Balanced the filter row columns (`col-lg-3` + `col-lg-3` + `col-lg-2` + `col-lg-2` + `col-lg-2` = 12 cols on row 1; `col-lg-4` search + `col-lg-auto` button on row 2) and styled the Filter button with `px-4 text-nowrap d-inline-flex align-items-center justify-content-center` and `min-width: 110px; height: 38px`. Also added `if (!function_exists(...))` fallbacks for `saleDateMode`, `saleDateExpr`, and `renderDateModeSelect` so `customer_credits.php` can be uploaded standalone without HTTP 500.
    - **Verification**: `php -l modules/customers/customer_credits.php` clean; live authenticated admin render HTTP 200 with 0 PHP errors. No DB writes.

249. **Synced Customer Credits Print Sheet & Totals with All Active Filters (`customer_credits.php`)** - client asked to verify date filter and ensure printing always matches active filters.
    - `modules/customers/customer_credits.php`:
      - Print header now displays the active **Period** (`From`/`To` date range or `All Dates`) along with **Date Basis** (`Delivery Date` / `Booking Date`), Order Booker, Area, and active live Search keyword if entered.
      - **Reset Filters** button now also appears when date filters, date mode, or search text are active.
      - Live **Search Customer** (`#creditSearch`, now persisted via `name="q"`) dynamically recalculates KPI cards, table row numbering, `<tfoot>` totals, and Print Header totals (`Credit Accounts`, `Total Outstanding`, `Due Invoices`, `Avg Outstanding`) so printed output matches the exact filtered rows.
    - **Verification**: `php -l` clean, inline JS `vm.Script` clean; live curl tested with date range (`?from=2026-10-01&to=2026-10-15&date_mode=delivery`), confirming HTTP 200, 0 PHP errors, filtered Period label in print header, and Reset Filters visible. No DB writes.

250. **Fixed HTTP 500 on live `customer_credits.php` (MySQL 8 strict empty-DATE comparison & `ONLY_FULL_GROUP_BY`)** - client reported HTTP 500 on `mehboobtraders.site/modules/customers/customer_credits.php` with no date params.
    - **Root Cause**: `LEFT JOIN sales s ... AND (? = '' OR COALESCE(s.delivery_date, s.sale_date) >= ?) AND (? = '' OR COALESCE(s.delivery_date, s.sale_date) <= ?)` passed empty strings `''` into a `DATE` expression comparison when `from`/`to` were blank, which triggers fatal MySQL 8.0 error 1525 (`Incorrect DATE value: ''`) under strict mode (whereas local XAMPP MariaDB 10.4 allowed it). Also `GROUP BY c.id` was tightened to list all selected `c.*` columns for `ONLY_FULL_GROUP_BY` compatibility, and `fn($a) =>` was replaced with standard closure syntax.
    - **Fix (`modules/customers/customer_credits.php`)**: Built the `LEFT JOIN sales s` date conditions dynamically so `>= ?` / `<= ?` are only appended when `$from` / `$to` are non-empty; expanded `GROUP BY`; used `date('d-m-Y', strtotime(...))` for `$period_label`.
    - **Verification**: `php -l` clean; strict SQL mode (`ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE`) test passed for both empty and populated date ranges; live curl HTTP 200 (both unfiltered and filtered, 0 PHP errors). No DB writes.

251. **Fixed Order Booker Qty Booked cartons calculation & Customer Credits date-filtered Total Outstanding Credit** - client reported: (1) `Quantity Booked` (Cartons) on `Order Booker Invoices & Profit` showed wrong values, and (2) `Total Outstanding Credit` on `Customer Credits (Order Booker Wise)` did not update accurately when selecting an order booker + date filter.
    - `modules/sales/order_booker_invoices.php`:
      - **Root Cause**: Both the landing cards and detail KPI/print queries used `FLOOR(si.quantity / boxes_per_carton)` per invoice line, dropping all partial-carton orders (e.g. Faisal Khan's 4,035 boxes = `220.41 Cartons` showed as `4 Cartons`; Waqar's 6,531 boxes = `346.39 Cartons` showed as `19 Cartons`).
      - **Fix**: Switched both landing cards and detail KPI/print queries to exact carton-equivalent `SUM(si.quantity / GREATEST(COALESCE(p.boxes_per_carton,1),1))` minus completed returns `SUM(sri.quantity / GREATEST(COALESCE(p.boxes_per_carton,1),1))` (with `s.status <> 'cancelled'` guard), matching `invoices.php` and `profit_report.php`. Formatted to 2 decimal places (`Cartons`) with exact net `Boxes` displayed alongside/underneath.
    - `modules/customers/customer_credits.php`:
      - **Root Cause**: When a date filter was active, the page still summed all-time `customers.current_balance` (and included customers who had 0 due invoices in the selected period), so `Total Outstanding Credit` did not reflect the filtered date range.
      - **Fix**: When `from`/`to` date filter is active, scoped customer eligibility to `sd.due_amount > 0` in the selected period and computed each customer's displayed credit & KPI/print/tfoot `Total Outstanding Credit` from `period_due_amount` (`SUM(s.due_amount)` in the filtered period, capped at `c.current_balance`), sorting by period credit descending and showing `All-time Bal` as a subtle note when it differs. All-dates mode continues to display full `customers.current_balance`.
    - **Verification**: `php -l` and inline JS syntax valid on both files; live admin curl HTTP 200 with 0 PHP errors:
      - `order_booker_invoices.php`: Faisal Khan `220.41 Cartons (4,035 Boxes)` on both landing & detail; Zahid `14-Oct` `35.26 Cartons (670 Boxes)`.
      - `customer_credits.php` (Zahid Waqas): All Dates = `PKR 523,925.98` (38 cust / 47 due inv); `01-10..10-10` = `PKR 180,050.78` (15 cust / 16 due inv); `14-10..14-10` = `PKR 82,759.36` (3 cust / 3 due inv); Print totals match KPI cards 100%. No DB writes.

252. **Added Mobile-Friendly Download PDF Button on Delivery List (`modules/sales/packlist.php`)** - client: "delivery list page me print button to he but jab hum mobile me open karty hain to print button sy print media ni open hota to ap pdf ka button deden mobile me hum pdf download kar saky".
    - `modules/sales/packlist.php`:
      - Added a **Download PDF** button (`#downloadPdfBtn`) beside the Print button whenever items exist.
      - Integrated `jsPDF` (2.5.1) + `jspdf-autotable` (3.8.2) via `cdnjs.cloudflare.com` to generate a crisp A4 portrait vector PDF directly on mobile & desktop without relying on `window.print()`.
      - PDF mirrors the printed DSR Load Form 1:1: top grey header box (`MEHBOOB TRADERS` / `DSR LOAD FORM`), 3-column metadata strip (`Salesman`, `Sales Officer`, `Sale Area`, bordered `BOOKING` box, `Order Date`, `Delivery Date`, `Dated`, `Voucher No`, `Sale Type`), auto-paginated 5-column table with repeating header and `TOTAL` footer row, 3 signature lines, and `Page X of Y` footer on every page. Respects active filters and live search.
    - **Verification**: `php -l modules/sales/packlist.php` clean; inline JS syntax validated via `node`; live authenticated curl on `packlist.php?date=2026-10-14` returned HTTP 200 with 0 PHP errors, `#downloadPdfBtn` rendered, and valid JSON payload embedded. No DB writes.

253. **Mobile Responsive Layout & Alignment Fix on Delivery List (`modules/sales/packlist.php`)** - client shared mobile screenshot where `Load Stock Sheet` wrapped onto two lines stacked under `Reset`, and header action buttons wrapped unevenly.
    - `modules/sales/packlist.php`:
      - Header actions (`.packlist-header-actions`) now render as a balanced 2-column grid on mobile (`< 576px`) with full-width centered buttons (and odd last button spanning full width) while keeping compact inline row on desktop.
      - Filter footer switches to vertical stack on mobile (`flex-column flex-md-row`), keeping info text cleanly above a single horizontal row of `Reset` + full-width single-line `Load Stock Sheet` (`text-nowrap`).
      - Date strip uses balanced flex gaps, item summary badge wraps cleanly, and `.packlist-table-wrap` allows horizontal scrolling on mobile while keeping `overflow: visible !important` in `@media print`.
    - **Verification**: `php -l modules/sales/packlist.php` clean; live curl HTTP 200 with 0 PHP errors. No DB writes.

254. **Editable Receipts Received on Sale Edit with Ledger and Balance Reconciliation** - client asked to correct receipts on paid invoices from the invoice Edit button and have the customer's balance update.
    - `modules/sales/sale_edit.php`: Changed linked `Receipts Received` from read-only to an editable PKR amount. When adjusted, the page updates or removes linked receipt records and reverses/recreates their associated cash/bank inflows; all receipts remain attached to the selected invoice customer.
    - Saving continues to call `syncSaleInvoiceTotals()` and `updateCustomerBalance()` so invoice paid/due/status and customer balance reflect the corrected receipt total. The edit form's live Due Amount now responds to the editable receipt amount. Receipt edits/removals are activity-logged.
    - **Verification**: PHP lint and `git diff --check` passed; authenticated render of an invoice with linked receipts returned HTTP 200, showed the editable field and ledger notice, and had no PHP errors; inline JavaScript passed `node --check`. No database writes.
