# Shop Billing System

Adapted from AROMA Cafe Billing into a simple purchase-based POS for a
mobile shop / general retail store. No recipes, no kitchen, no wastage —
just purchase → stock → sale.

## Setup

1. Create a MySQL database (default name expected: `shop_billing` —
   change in `includes/config.php` if you use a different name).
2. Import `shop_billing.sql` into it.
3. Edit `includes/config.php` with your DB host/user/password.
4. Log in with:
   - `admin` / `password` (Admin)
   - `cashier1` / `password` (Cashier)
   - `cashier2` / `password` (Cashier)
   **Change these passwords immediately** via Admin > User Management.
5. Go to **Admin > Settings** and set your shop name, address, and phone.
6. Go to **Admin > Purchase Entry** and add your first product — this is
   how products get created (see below).

## What changed from the cafe system

**Core model:** `items` (menu) + `ingredients_master` (stock) merged into
one `products` table. A purchase entry both creates the product (the
first time you buy something new) and adds to its stock. A sale deducts
directly from that same stock — no recipe/BOM layer in between.

**Removed entirely:** recipes, recipe costing reports, wastage tracking,
the kitchen module (kitchen order screen, kitchen-status locking, dual
kitchen+customer receipt printing), the customer-facing "Main View"
display, dine-in/table numbers/order type. Billing is a simple
over-the-counter sale.

**Units:** PCS, KG, GRAM, LITRE, ML, POCKET, BOX (in that priority order
in every dropdown).

**Roles:** just `admin` and `cashier` — add as many cashier accounts as
you like (cashier1, cashier2, ...), all with identical permissions.

**Kept as-is:** purchase entry (now doubles as product creation),
purchase report, stock report, thermal report (sales/purchase/stock/
expense/P&L), expenses, employees & salary, profit & loss, cashier bill
editing with full audit log, cancelled-bills log, printer settings
(QZ Tray / ESC-POS), backup, error logs.

## Notes / things worth reviewing

- **Purchase Entry** (`admin/purchase.php`) is the only place new
  products get created — there's no separate "add product" form,
  deliberately, so stock and product creation can never drift apart.
  You can rename a product / change its unit or price afterwards on the
  **Products** page, but stock only ever changes via Purchase Entry or
  a sale.
- The billing screen (`cashier/billing.php`) was rewritten from scratch
  rather than patched — it's ~700 lines lighter than the cafe version
  since the DINE-IN/table/kitchen-copy logic touched almost every
  function in it. It keeps the multi-tab "Sale 1 / Sale 2 / ..." cart
  system, percentage discount, cash/UPI + change calculation, keyboard
  shortcuts (F2 search, F4 complete, Esc clear search, Ctrl+R reprint),
  and arrow-key navigation on the product grid.
- Grand total rounding still rounds **up** to the nearest rupee, same
  as before (₹90.10 → ₹91, ₹90.00 stays ₹90).
- If a purchase entry isn't linked to a product (very old/legacy data),
  its stock column shows "not linked" and only delete is offered — this
  shouldn't happen with new data since every purchase now requires a
  product.
