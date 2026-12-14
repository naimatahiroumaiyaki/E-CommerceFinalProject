# Local setup

1. Start MySQL and create a database named `binta_time_tell`.
2. Copy `config/db_cred.example.php` to `config/db_cred.php` and set the
   credentials for your environment. The local credentials file is ignored by
   Git and must not be committed.
3. Import `database/binta_time_tell_local_schema.sql`. It uses
   `CREATE TABLE IF NOT EXISTS`; for an existing database, apply any new SQL
   files in `database/migrations/` before using the updated features.
4. Set `APP_BASE_URL` to the full site URL, including any install subdirectory
   (for example `http://localhost/binta_time_tell`).
5. Configure PHP's `mail()` transport and set `APP_MAIL_FROM` to a valid sender
   address. Email is used for password resets, new-order alerts to active admin
   accounts, and customer order-status updates. Reset links expire after one
   hour. Optional `APP_SUPPORT_EMAIL` and `APP_SUPPORT_PHONE` environment
   variables override the public contact details shown to customers.

The registration and password reset forms require passwords of at least 12
characters with uppercase and lowercase letters, a number, and a special
character. “Remember me” persists a login for up to 30 days.

## Admin setup

1. Register the account that should manage the store.
2. Using a trusted database client, promote that account. Replace the example
   email with the exact address used during registration:

   ```sql
   UPDATE fp_users
   SET account_role = 'admin'
   WHERE email = 'your-admin-email@example.com'
     AND account_role = 'customer'
     AND account_status = 'active';
   ```

3. Sign out and sign back in. Admins are sent to the dashboard and can manage
   products, inventory, orders, payments, wholesale applications and pricing,
   reviews, and reports.

Admin privileges are deliberately not selectable in public registration. Only
promote an account you control, and verify that the update affected exactly one
row.

The admin sidebar shows orders awaiting action (`pending_payment` or `paid`) and
refreshes the count while an admin page is open. Customers receive email when
an admin changes an order's status.

Create at least one active category and product with stock before opening the
storefront to customers.

Customers can review completed purchases. Reviews publish immediately; customers
can edit or delete their own reviews, and admins can hide or permanently delete
reviews from the administration area.

Products can use an optional SKU (Stock Keeping Unit), an internal code used
to identify and track a product, such as `BEV-ROSE-50ML`. Admins can upload
JPEG, PNG, or WebP product photos up to 5 MB; uploaded images are stored under
`uploads/products/`, which must be writable by PHP in production. Uploaded
images are runtime files and are not committed to Git. The directory-level
`.htaccess` disables directory listings and denies script-like files there.

## Paystack setup

1. Copy `config/paystack_cred.example.php` to the ignored file
   `config/paystack_cred.php` and add your Paystack public and secret keys
   there. Never commit or share the private file.
2. Use Paystack test keys and test transactions while developing. Replace
   them with live keys only after the business account and live checkout have
   been verified.
3. Configure the public HTTPS webhook URL
   `https://your-domain.example/controllers/paystack_webhook.php` in the
   Paystack dashboard. Webhooks cannot reach a localhost development URL.
4. Ensure production uses a public HTTPS `APP_BASE_URL`, a valid database,
   PHP cURL, and a working email transport before opening sales.

Implementation follows Paystack's official [hosted checkout and transaction
verification](https://docs-v2.paystack.com/docs/payments/accept-payments/),
[verification API](https://docs-v2.paystack.com/docs/payments/verify-payments/),
and [signed webhook](https://docs-v2.paystack.com/docs/payments/webhooks/)
guidance.

The checkout sends customers to Paystack's hosted checkout for card or Ghana
Mobile Money. Card and provider availability, including Telecel, depend on the
Paystack account settings and transaction. The app verifies transactions
server-to-server and processes signed Paystack webhooks before marking an
order paid. Products are always paid online. Customers can include delivery
in the Paystack charge or pay the delivery fee in cash when the order arrives;
that cash collection is tracked as a separate manual payment.

Delivery fees are calculated by region at checkout; pickup at Nima Market is
free. The public delivery, pickup, and returns terms are listed at
`views/policies/store_policy.php`. Confirm these business details remain
current before opening production sales.

## Wholesale accounts

Wholesale applicants provide a business name, business type, city, and region;
website/social profile, estimated monthly order volume, and an application note
are optional. Admin approval is required before quantity-tier prices apply.
Admins manage the per-product price tiers. There is no minimum order or credit:
products are paid online at checkout, with the same delivery-fee options as
retail orders. Apply `database/migrations/001_add_wholesale_application_details.sql`
to existing databases before enabling the updated application form.

## Application logs

The application writes JSON-line activity, security, error, and payment logs
under `logs/` when those events are recorded. Entries can include timestamps,
user IDs, IP addresses, request paths, and event context. These files are
ignored by Git and blocked from direct web access; the admin interface does not
provide a raw-log viewer.

Raw technical/security logs should be accessible only to the developer or an
authorized hosting operator. The business owner should use the admin dashboard
for business records such as orders and payments. Restrict server-side file access and
configure log rotation and retention for production; do not share raw logs
without removing personal or security-sensitive details.