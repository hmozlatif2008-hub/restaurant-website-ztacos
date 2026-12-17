# Z-TACOS

Premium, multi-category ordering site for a Moroccan restaurant. Frontend: React + Vite. API: PHP 8+ / PDO. Production database: MySQL 8+ (InnoDB). Currency MAD; customer copy is French, with a layout ready for Arabic/RTL later.

## Start a local demo

This workspace has PHP 8.5 and PDO SQLite but does not have the MySQL PHP extension or a MySQL server. The demo profile uses SQLite so the complete ordering flow can be run here. The supplied production schema and `.env.example` are MySQL-first; setting `DB_DRIVER=mysql` uses MySQL and never silently falls back.

1. Install Node.js 20+ and PHP 8+.
2. Copy `.env.demo.example` to `.env`. Replace `APP_SECRET` with a long random value.
3. Run `npm install`.
4. Terminal 1: `npm run api` (PHP API on `127.0.0.1:18080`). The SQLite demo database and sample menu are created automatically on first request.
5. Terminal 2: `npm run dev` (Vite displays the site at `http://localhost:5173`). To preview the optimized production bundle instead, run `npm run build` and `npm run preview`; open `http://127.0.0.1:18081/`.

The demo creates sample customers only when someone registers. There is no built-in administrator password. Register normally, then promote your own account from the project directory:

```powershell
php backend/scripts/promote_admin.php you@example.ma
```

Sign out and sign back in to load the administrator role. Never add a real administrator password to source control or a frontend file.

## XAMPP + MySQL setup

1. Put the project under `C:\xampp\htdocs\z-tacos` and enable Apache `mod_rewrite` and PHP PDO MySQL in XAMPP.
2. Start Apache and MySQL. In phpMyAdmin, import `database/schema.mysql.sql` (the script creates and selects the `ztacos` database).
3. Copy `.env.example` to `.env`. Set `DB_DRIVER=mysql`, database credentials, and a private random `APP_SECRET`.
4. Install dependencies and build the site. From PowerShell: `$env:ZTACOS_BASE_PATH='/z-tacos/'; npm install; npm run build`. If you install the project at the web root instead, leave `ZTACOS_BASE_PATH` unset.
5. Copy the contents of `dist` into the project web root (`C:\xampp\htdocs\z-tacos`). Keep `backend`, `database`, and `.htaccess` beside it. Apache rewrites `/api/*` to the PHP API.
6. Seed the menu from the project folder using the PHP CLI that has PDO MySQL enabled: `php database/seed.php`.
7. Open `http://localhost/z-tacos/`, create your account, then run the admin promotion command above.

If XAMPP uses a different PHP CLI, run the commands with `C:\xampp\php\php.exe`. Keep `.env`, SQLite files, uploads, and `node_modules` private. Set `SESSION_SECURE=true` only when HTTPS is configured.

## Main features

- Full customer site: expanded homepage and brand story, 31 editable categories and 200 recipes (including Moroccan pastries, crêpes, brunch, desserts, ice cream and shakes), searchable/sortable menu with progressive loading, product options, account registration/login, persistent cart, promo codes, delivery/pickup checkout, order receipt/history, pending cancellation and guest lookup.
- Admin: sales/order overview, order status management, product CRUD, safe image uploads, category creation/deactivation, customer list, promo codes, delivery zones and restaurant settings. Every admin route checks the role on the server.
- Server re-reads products, stock availability, choices, delivery zones and discounts; client-provided prices are ignored. Order writes and promo usage are transactional. Historical item names, prices and customizations are snapshotted.
- Payment is cash on delivery or cash at pickup. No online card provider is configured, so the UI does not offer card payment.
- Photos use high-resolution Unsplash CDN image IDs (up to 1,500 px), automatic format conversion, lazy loading and a branded fallback if an image fails. They are sample photos, not bespoke restaurant photography.

## API overview

All application routes start with `/api`. JSON errors use `{"error":"…"}` and an appropriate HTTP status. Session cookies are HttpOnly/SameSite=Lax; state-changing requests require `X-CSRF-Token`, obtained from `GET /api/csrf`. Do not enable wildcard CORS.

| Method | Path | Purpose | Access |
| --- | --- | --- | --- |
| GET | `/health`, `/csrf`, `/menu`, `/config` | Health, session token, catalogue and settings | Public |
| POST | `/auth/register`, `/auth/login`, `/auth/logout` | Customer account | Public / current session |
| GET | `/auth/me` | Current session | Public |
| POST | `/orders` | Reprice and place a delivery/pickup order | Guest or customer |
| GET | `/orders` | Current user's history | Customer |
| POST | `/orders/lookup` | Lookup by reference and phone | Public |
| POST | `/orders/{reference}/cancel` | Cancel while pending | Order owner |
| GET | `/admin/stats`, `/admin/orders`, `/admin/products`, `/admin/categories`, `/admin/customers`, `/admin/promos`, `/admin/zones`, `/admin/settings` | Dashboard data | Admin |
| POST | `/admin/products`, `/admin/categories`, `/admin/promos`, `/admin/zones`, `/admin/upload` | Create/upload | Admin |
| PUT | `/admin/products/{id}`, `/admin/settings` | Update | Admin |
| PATCH | `/admin/categories/{id}`, `/admin/orders/{id}` | Update category/order | Admin |
| DELETE | `/admin/categories/{id}`, `/admin/products/{id}` | Deactivate | Admin |

Order body (price fields are deliberately omitted):

```json
{
  "customer_name": "Amine Benali",
  "phone": "0612345678",
  "fulfillment": "delivery",
  "delivery_zone_id": 1,
  "address": "Agdal, Rabat",
  "payment_method": "cash_on_delivery",
  "promo_code": "BIENVENUE10",
  "note": "Sans oignons",
  "items": [{"product_id": 1, "quantity": 1, "customizations": {"Taille": "L · 2 viandes"}}]
}
```

Supported order statuses: `pending`, `confirmed`, `preparing`, `ready`, `out_for_delivery`, `delivered`, and `cancelled`.

## Database layout

`database/schema.mysql.sql` defines normalized InnoDB tables for users, categories, products, product images/options/values, promo codes and usage, delivery zones, orders, line items and customization snapshots, and settings. Money uses `DECIMAL(10,2)`, with foreign keys and query indexes. Product option definitions are also mirrored into a JSON column for a compact menu response; relational option rows are maintained when a new seed catalogue is imported.

## Checks and limitations

- `npm run build` checks the production React bundle.
- PHP files can be checked with `php -l <file>`.
- The SQLite demo exercises API routes without a MySQL service. For production, import the MySQL schema and use the XAMPP PHP binary with `pdo_mysql` enabled.
- Sample opening hours, delivery zones, reviews, phone number, prices, and menu entries are demonstration values. Edit them in admin before taking real orders.
- Image uploads accept JPEG, PNG, and WebP up to 5 MB. Product option groups support required/optional choices and per-choice price deltas.
- No delivery aggregator, SMS/WhatsApp notifications, card processor, inventory deduction, or live map is configured.

## Chno howa l'API? (b Darija)

L'API hiya serveur PHP li kayrbet l'interface dyal site b base de données. Menha kaytchargaw les 200 plats, w katkhddem l'inscription, connexion, panier, commandes, suivi, w données dyal l'administration. Khassha tbqa khddama bach had les fonctionnalités ykhdmo.

F Git Bash, 7ell jouj fenêtres w dkhol l dossier dyal projet f kol wa7da:

```bash
cd /c/Users/HP/Documents/Codex/2026-10-14/lovable-plugin-lovable-openai-curated-remote
```

F l'fenêtre l'oula, chghal serveur PHP (l'API):

```bash
npm run api
```

F fenêtre tania, chghal l'interface dyal site:

```bash
npm run dev
```

7ell l'adresse li katban f fenêtre tania, ghaliban `http://localhost:5173`. Khalli jouj fenêtres khddamin; bach twa9ef chi serveur, rje3 l fenêtre dyalo w dghat `Ctrl+C`.
