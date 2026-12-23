# Brew & Brine — PHP/MySQL multi-vendor marketplace

## Included
- Customer and seller registration/login (password hashing)
- Seller dashboard and product create/edit/delete
- Product moderation by administrator
- Tea and pickle-only catalog, search and category filters
- Session cart, stock validation and checkout
- COD orders and Razorpay Checkout integration with server-side signature verification
- Separate seller IDs on order items for multi-vendor order visibility
- Seller-specific shipping parcels, courier-company management and customer parcel tracking
- Manual courier dispatch plus Shiprocket API order creation, AWB assignment, pickup request and tracking sync
- Configurable flat checkout shipping fee and optional customer shipping email notifications

## Requirements
PHP 8.1+, MySQL 5.7+/MariaDB, Apache/Nginx, PHP extensions `mysqli`, `fileinfo`, `curl`.
Use HTTPS in production.

## Install locally
1. Copy `assam_taste_market` into your web root (e.g. `htdocs/`).
2. Create/import the database by importing `database.sql` in phpMyAdmin.
3. Edit `config/config.php`: database host/name/user/password and `BASE_URL`.
4. For an existing installation, import `shipping_migration.sql` once in phpMyAdmin. Fresh installs can import the updated `database.sql`.
5. Configure `config/shipping.php` (details below) and ensure `uploads/products/` is writable by PHP.
6. Open `/assam_taste_market/`.

## Create the first administrator
Generate a password hash with PHP:
`php -r "echo password_hash('ChangeThisStrongPassword!', PASSWORD_DEFAULT), PHP_EOL;"`
Then run this SQL, replacing the email and hash:
`INSERT INTO admins(email,password) VALUES('admin@example.com','PASTE_HASH_HERE');`
Login at `/admin/login.php`. Delete/disable any temporary credentials after setup.

## Razorpay setup
1. Create a Razorpay account and obtain API Key ID and Key Secret.
2. Put the test keys in `config/config.php` first. Do not commit or share the secret.
3. Test successful, failed and cancelled payments in test mode.
4. Before live use, configure live keys and HTTPS. For a production-grade deployment, add Razorpay webhooks and reconcile payment status server-to-server; this starter verifies Checkout signatures but does not implement webhook reconciliation.

## Important production work before accepting real orders
- Configure shipping rates, delivery zones, return/refund policy, seller commission/payouts, tax/GST invoices and customer support.
- COD and online checkout currently create one marketplace order containing line items from multiple sellers. The starter displays each seller their own line items; it does not split settlements or transfer payments to sellers.
- Add order status management, seller fulfilment updates, email/SMS notifications, address book, password reset, rate limiting, audit logs and admin user management.
- Review food business compliance (including FSSAI licensing/registration and labelling) for the marketplace and each seller as applicable.
- Add CSRF-protected POST actions for admin moderation in a hardened deployment; current approval links are a starter convenience and should be changed to POST before public launch.
- Set correct file permissions; never allow PHP execution inside uploads. Validate all configuration and use HTTPS.
- Shipping checkout fee is a configurable flat amount (default ₹0); live courier-rate quotation is not yet automated. Admin records the actual carrier charge against each parcel.


## Shipping setup
1. Import `shipping_migration.sql` into the existing `assam_taste_market` database. It creates shipping companies, seller-level shipments, tracking history, and adds the address/state/country fields expected by checkout when absent.
2. Open `config/shipping.php`. Set `SHIPROCKET_EMAIL` and `SHIPROCKET_PASSWORD` to the API user credentials created under Shiprocket Settings → API. Do not use your normal account password. Keep this file private and never commit real credentials.
3. Set `SHIPROCKET_PICKUP_LOCATION` to the exact pickup-location name already registered and active in your Shiprocket account. Shiprocket credentials and pickup location are required before creating a live courier order.
4. Optionally set `SHIPPING_FLAT_RATE` to a flat INR shipping fee per customer order. It defaults to `0` (free shipping). The courier's actual cost is stored separately per seller shipment and is not automatically charged to the buyer.
5. Admin: open `admin/shipping_companies.php` to manage courier companies, then `admin/shipments.php` to assign manual couriers or create Shiprocket orders. The Shiprocket workflow is Create Order → Generate AWB → Request Pickup → Generate Label → Sync Tracking.
6. Seller: open Seller Studio → My Shipments and mark the seller parcel ready for dispatch. Dispatch becomes available after order/payment confirmation.
7. Customer: use `track_order.php` while signed in to see each seller parcel, AWB/tracking number, courier and event history.
8. Optional email updates: set `SHIPPING_EMAIL_NOTIFICATIONS` to `1` and configure PHP mail delivery on the server. Test email delivery before launch.

Shiprocket API calls create real shipments in your Shiprocket account. Test with a test/low-risk order first and verify pickup address, product weights/dimensions, COD settings, courier availability and charges. Shiprocket uses default package dimensions/weight until the administrator edits the parcel measurements in `admin/shipments.php`; enter accurate packed measurements before creating a live shipment. Courier status sync is initiated by the admin from the shipment screen; automatic webhook delivery is not enabled in this version.

## Brand
Suggested brand: **Brew & Brine** — “Assam tea, artisan pickles, honest flavours.”
Replace contact details and brand copy before launch.
