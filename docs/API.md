# Z-TACOS REST API

Base path: `/api`. Development Vite forwards it to PHP; Apache uses the root rewrite rule. JSON request bodies use UTF-8. Money is MAD. Error responses include an `error` string. Mutations require the session's CSRF token in `X-CSRF-Token`.

## Session and menu

- `GET /health` — service and configured DB driver.
- `GET /csrf` — `{token,user}`; starts or resumes the session and returns the current CSRF token.
- `GET /auth/me` — current user and CSRF token, or `user:null`.
- `GET /menu` — `{categories,products}` with category names, prices, images, availability and product option groups.
- `GET /config` — active delivery zones, public restaurant settings and allowed cash-payment methods.

## Customers

- `POST /auth/register` — `{name,email,phone?,password}`. Password length: at least 10. Returns the newly signed-in customer.
- `POST /auth/login` — `{email,password}`. Session ID is regenerated on success.
- `POST /auth/logout` — clears the session.
- `POST /orders` — a guest or signed-in customer may order. Each item must include `{product_id,quantity,customizations}`. Server validates products/options and calculates all amounts from the database. Delivery requires `delivery_zone_id` and `address`; pickup uses `fulfillment:"pickup"` and `payment_method:"pay_at_pickup"`. Returns an order reference and complete totals.
- `GET /orders` — signed-in customer's last 50 orders, including historical item snapshots.
- `POST /orders/lookup` — `{reference,phone}` for guest tracking.
- `POST /orders/{reference}/cancel` — order owner may cancel only while `pending`.

## Administrators

All `/admin/*` routes enforce `users.role='admin'` server-side.

- `GET /admin/stats` — today's order and revenue totals, total orders, customer count, best sellers.
- `GET /admin/orders` — latest 150 orders; `PATCH /admin/orders/{id}` with an allowed `status` updates order progress.
- `GET /admin/products`; `POST /admin/products`; `PUT /admin/products/{id}`; `DELETE /admin/products/{id}`. Delete deactivates availability. Product request fields include `category_id`, `name`, `description`, `price`, `compare_at_price?`, `image_url?`, `is_available`, `is_featured`, and `options:{groups:[{name,required,choices:[{name,price}]}]}`.
- `GET /admin/categories`; `POST /admin/categories`; `PATCH /admin/categories/{id}`; `DELETE /admin/categories/{id}`. Category delete hides it and preserves existing order history.
- `GET /admin/customers` — customer contact list.
- `GET /admin/promos`; `POST /admin/promos` with `code`, `discount_type` (`percent`, `fixed`, `delivery`), `discount_value`, `min_order`, `usage_limit?`.
- `GET /admin/zones`; `POST /admin/zones` with `name`, `fee`, `minimum_order`.
- `GET /admin/settings`; `PUT /admin/settings` with `{settings:{restaurant_name,phone,opening_hours,pickup_enabled}}`.
- `POST /admin/upload` — multipart image field `image`; JPEG, PNG, or WebP up to 5 MB. The API assigns a random filename.

## Order status values

`pending`, `confirmed`, `preparing`, `ready`, `out_for_delivery`, `delivered`, `cancelled`.
