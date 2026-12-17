# QA checklist

Run the checklist after starting both PHP and Vite. These are verification steps, not claims that an external payment service or production MySQL server has been exercised.

- [ ] `GET /api/health` returns `ok:true` and the selected DB driver.
- [ ] `GET /api/menu` returns all 31 seed categories and exactly 200 sample products.
- [ ] Search and category filters produce matching catalogue results; sorting by price works.
- [ ] Mobile header, product card, customization dialog, cart, and checkout fit a 375 px viewport.
- [ ] A selected taco size changes the cart line price; a required option is enforced.
- [ ] Manipulating a submitted unit price does not change the server-calculated order total.
- [ ] An unavailable product, invalid quantity, non-existent delivery zone, and under-minimum order are rejected.
- [ ] A valid delivery and pickup order returns a unique reference and expected totals.
- [ ] `BIENVENUE10` applies at its minimum; `ZLIVRAISON` discounts delivery when its minimum is met.
- [ ] A guest can look up an order using its matching reference and phone, but not a different phone.
- [ ] A registered customer's order appears in `/orders`; a different customer cannot read/cancel it.
- [ ] Registration hashes passwords; login rotates session ID; invalid CSRF and invalid credentials are rejected.
- [ ] A normal account receives `403` on admin APIs; an administrator can list and edit categories/products.
- [ ] Admin product option edits update both the product response and normalized option tables.
- [ ] Admin uploads reject unsupported content types and images over 5 MB.
- [ ] Admin order status transitions appear in the customer order list and guest lookup.
- [ ] PHP syntax and `npm run build` complete without errors.

Known environment gap: this workspace has PDO SQLite only; MySQL schema and XAMPP instructions are delivered, but MySQL-specific integration should be run with XAMPP's PHP CLI and MySQL service before production use.
