# Manuel Furniture Works: furniture and home décor store

An online store for a furniture workshop and home décor retailer in Obuasi, Ghana.
The business makes its own furniture and sources home décor from trusted suppliers,
so every product says which it is.

Built with PHP 8 and MySQL/MariaDB (no framework), in a model–controller–view layout,
with Paystack for card and mobile money payments.

## What it does

**Customers can**
- browse Furniture and Home Décor by room or category, search (with **suggestions as they type**), filter and sort
- **compare** up to three pieces side by side, and see **"Complete the look"** suggestions (matching
  furniture and home décor) on every product
- ask questions by **WhatsApp**, phone, email or the contact form, and find the workshop on a
  **Google Map** with "Get directions"
- choose product options (size, colour, material, finish), each with its own price and stock; choosing a
  colour **shows the piece in that colour** (when the shop has added a photo for it), and choosing a size
  **updates the width, depth and height**
- on customisable pieces, **enter their own measurements** ("Need a different size?") and send them to the
  workshop as a custom request for a quotation
- shop as a guest: the cart is remembered for 30 days (even after closing the browser) and moves
  into their account when they sign in; recently viewed pieces are shown on product pages
- create an account with their **region** (Ghana's 16 regions) and town, or **continue with Google**
- check out with **delivery** (fee depends on the area, anywhere in Ghana) or **free pickup** from the workshop
- pay with **card or mobile money** through Paystack, using a **promo code** if they have one,
  or **pay with MoMo directly** to the shop's own number (the admin confirms the money arrived)
- follow their orders (each step shows the date it was reached), which email them at each step, and **print or save a receipt** (PDF) for any order
- **save pieces to a wishlist** with the heart on any product
- **review pieces they have bought** (1 to 5 stars); reviews appear once the shop approves them
- **sign up for the newsletter** in the footer, and unsubscribe with one click
- **request a custom piece** (description, sizes, materials, budget, up to 5 private photos),
  which the workshop reviews first; if it can be made they receive a quotation and pay a **50% deposit**
  online or in person; the balance is paid online or in person when the piece is ready
- manage their account: details, password, password reset by email, closing the account

**The admin can**
- see a dashboard of this month's money and everything that needs attention
- **edit the whole site without touching code** in Settings → **Site content**: store name, logo,
  email, phone, WhatsApp, address, hours, social links, payment methods, the custom-order deposit
  and low-stock level, and the words and photos of the homepage (each section can be switched off),
  About, Contact, Custom furniture, Shop banner, FAQs, Delivery and returns, Terms and Privacy.
  Lists (FAQs, steps, About sections, contact-form choices) can be added to, removed and reordered.
  Formatted text supports headings, bullets, bold and links, and words like `{phone}` or `{deposit}`
  are filled in everywhere. Each tab can be reset to the starting text.
- give each category a **photo, a short line and a "show on the homepage" tick**; the menu, homepage
  cards and shop banners are built from the categories
- manage products (photos, gallery, options, prices, stock), categories and product options
- update stock for every product option on one **Inventory** page
- manage orders through their stages (pickup orders get "Ready for pickup" and "Collected"); the shop
  is emailed about every paid order, with a warning if stock ran short; checkouts left unpaid for a
  day are closed automatically (a late payment is still recorded)
- manage **custom requests** through Pending review → Under review → Quotation sent → Accepted →
  In production → Ready → Completed, or reject a request with a reason, or cancel it; record payments
  taken at the workshop
- answer **enquiries** from the Contact page by email (replies are kept with the message)
- keep a list of **suppliers** for sourced home décor (furniture we make never has a supplier)
- set **delivery areas** and their fees
- **approve, hide or reply to reviews** (the sidebar counts the ones waiting)
- create **promo codes** (percentage or amount off, minimum spend, dates, use limit) and see how much each gave away
- see **newsletter subscribers** and download them as CSV for a mailing service
- print an **invoice** for any order
- read **analytics** for any dates (money received, best sellers, categories, delivery vs pickup,
  payment methods, custom-order pipeline) and **download sales as CSV**

## Folder layout

| Folder | What's in it |
|---|---|
| `views/` | Pages. `views/admin/` is the admin area, `views/account/` the customer's account, `views/layout/` the shared header, footer and admin frame |
| `actions/` | Form handlers (every POST goes here; each checks the form token and who is signed in) |
| `controllers/` | Business rules, used by the actions and pages |
| `classes/` | Database models (all queries use prepared statements) and the email classes |
| `core/` | Start-up, settings, helpers, Paystack client, email layout |
| `css/` | `app.css` holds the brand colours and fonts (`--brand-*`); `base.css` and `storefront.css` style the shop; `admin.css` the Workshop Manager |
| `database/` | `install.sql` (full install), `schema.sql` (structure) and `migrations/` |
| `core/site_content.php` | Every field on the Site content page, with its starting text (saved edits live in `hm_settings`) |
| `tools/` | Command-line helpers (blocked from the web) |
| `uploads/custom/` | Photos sent with custom requests (blocked from the web; shown only to their customer and the admin) |
| `images/products/` | Product photos |
| `images/site/`, `images/categories/` | Photos uploaded on the Site content and category pages |

## Setting it up on XAMPP

1. **Copy the project** into `C:\xampp\htdocs\` and start Apache and MySQL.
2. **Create the database.** In phpMyAdmin, create an empty database (for example `furniture_store`,
   collation `utf8mb4_general_ci`), select it, and import **`database/install.sql`**.
   This creates every table and adds the categories, 15 sample products and 19 sample delivery areas.
3. **Database settings.** Copy `core/db_cred_example.php` to `core/db_cred.php` and enter the database
   name, user and password.
4. **Paystack.** Copy `core/paystack_config_example.php` to `core/paystack_config.php` and paste your
   **test** keys from the Paystack dashboard (Settings → API Keys & Webhooks).
   **Pay with MoMo directly (optional):** copy `core/momo_config_example.php` to
   `core/momo_config.php`, set `MOMO_ENABLED` to `true` and fill in the shop's MoMo number and the
   name MoMo shows for it. Checkout then offers both ways to pay.
5. **Email (PHPMailer).** Copy `core/mail_config_example.php` to `core/mail_config.php` and fill in
   `SMTP_USER` (the store's Gmail address) and `SMTP_PASS` (a Gmail
   [app password](https://myaccount.google.com/apppasswords); 2-Step Verification must be on).
   Check it with `C:\xampp\php\php.exe tools/send_test_email.php you@example.com`.
   Until both are filled in, every email is written to `error/mail.log` instead of being sent.
6. **Sign in with Google (optional).** Copy `core/google_config_example.php` to `core/google_config.php`
   and follow the steps in it to get a Client ID and secret from Google Cloud Console (free). The
   "Continue with Google" button appears once both are filled in.
7. **Create the first admin** (from the project folder, in a terminal):
   ```
   C:\xampp\php\php.exe tools/create_admin.php "Your Name" you@example.com
   ```
   You are asked for a password. No terminal? Register on the site, then in phpMyAdmin set that
   account's `user_role` to `1` in the `hm_customer` table.
8. Open `http://localhost/<folder>/` for the store and sign in as the admin to reach the admin area.

`db_cred.php`, `paystack_config.php`, `momo_config.php`, `mail_config.php`, `google_config.php`, `app_secret.php` (made
automatically to sign cookies), `error/*.log` and uploaded request photos are ignored by Git, so
passwords and keys are never committed.

### Testing payments

With test keys, Paystack's checkout page accepts its test cards and test mobile money numbers
(see Paystack's "Test payments" documentation). After paying, Paystack sends the customer back to the
store, which checks the payment with Paystack before recording it.

The **webhook** (`actions/paystack_webhook.php`) confirms payments even if the customer closes the
browser before coming back. Paystack can't reach `localhost`, so it only works once the site is online:
add `https://<your-site>/<folder>/actions/paystack_webhook.php` as the webhook URL in the Paystack dashboard.

### Pay with MoMo directly

A way to take real money before live Paystack is set up. Paystack stays as it is.

1. At checkout the customer picks **Pay with MoMo directly**. The order is saved, its items are
   **reserved** (taken out of stock) for `MOMO_HOLD_HOURS` (48 by default) and the cart is emptied.
2. `views/momo_pay.php` shows the amount, the shop's number and name, and the order number to use as
   the reference. On a phone, a button opens the dialler with `*170#` ready. The customer pays on
   their own phone (their PIN never touches the site), then types in the **transaction ID** from
   their MoMo SMS.
3. The shop is emailed, and **Admin → Orders** lists the payment under "MoMo payments to check".
   The admin finds it in the MoMo messages, then clicks **Confirm payment received** (the order becomes
   paid and the customer gets the usual receipt) or **Not received** (the customer is asked to check and
   send the details again).
4. If nothing is confirmed in time, the order closes and the items go back on sale.

A transaction ID can only be used on one order. Nothing is marked paid until a person confirms it.
Refunds for cancelled MoMo orders are sent back by MoMo by hand.

## Security (OWASP Top 10)

| OWASP risk | What the store does |
|---|---|
| A01 Broken access control | Every admin page and action calls `require_admin()`; customers only ever see their own orders, requests, invoices and photos (the customer ID is part of every lookup); sign-in redirects only follow addresses inside the store |
| A02 Cryptographic failures | Passwords hashed with bcrypt; reset links stored only as SHA-256 hashes and valid for one hour; cookies signed with HMAC-SHA256; session cookie HttpOnly, SameSite=Lax and Secure on HTTPS; HSTS on HTTPS |
| A03 Injection (SQL, XSS) | All queries are prepared statements in `classes/`; all output escaped with `e()`; admin-written text goes through a safe formatter; a Content Security Policy only runs the store's own scripts (inline scripts carry a per-request nonce) |
| A04 Insecure design | Prices, delivery fees, promo codes and stock are always re-checked on the server; Paystack payments are verified with Paystack and the amount and currency compared before an order is marked paid; stock moves exactly once |
| A05 Security misconfiguration | Security headers on every page (`core/security.php`); folder listings off; `core/`, `classes/`, `controllers/`, `database/`, `tools/`, `error/` and private uploads closed to the web; scripts can never run from `images/`; error details only on localhost |
| A07 Identification and authentication failures | Failed sign-ins limited per email and network address; the same message for a wrong email or password; session ID renewed at sign-in; idle sign-out after 30 minutes; one reset email per account every two minutes; Google sign-in uses PKCE and a one-time state |
| A08 Software and data integrity failures | Paystack webhooks accepted only with a valid signature; every form carries a CSRF token; uploads checked by their real file type and renamed |
| A09 Security logging and monitoring | Refused form tokens, blocked admin access, sign-in lockouts, refused Google sign-ins, bad webhook signatures and payment mismatches are written to `error/security.log` |

## Cookies

Only cookies the shop needs, never for advertising or tracking (listed in `core/cookies.php`,
explained in the cookie notice and the privacy policy): the session (until the browser closes), a
guest's cart (signed, 30 days), recently viewed products (30 days) and the closed cookie notice (1 year).

## Changing the database later

Add a numbered file to `database/migrations/` (for example `009_….sql`, safe to run twice), run it on
your database, then rebuild the full installer:

```
C:\xampp\php\php.exe tools/build_install_sql.php
```

## The live database

The live database is already imported on the server. Its connection details live in
`core/db_cred.php` on the server (made from `core/db_cred_example.php`), which is never committed.

To change the live database later, run the new migration file on it in phpMyAdmin
(select the database → **SQL** or **Import**).

## Before going live

To confirm with the business owner before going live:

- [ ] **Business details** in Admin → Settings → Site content → Store details: the defaults are the business's
      email (manuelfurnitureworks@gmail.com), phone (059 592 3704) and WhatsApp number (233595923704);
      confirm the address and opening hours.
- [ ] **Map**: in the same place, set "Location on the map" to the workshop's exact pin (latitude, longitude
      from Google Maps) and, if the business has one, its Google Maps link for directions.
- [ ] **Google sign-in** (optional): create `core/google_config.php` and add the live site's
      `actions/google_callback.php` address as an authorised redirect URI in Google Cloud Console.
- [ ] **Paystack live keys** in `core/paystack_config.php`, and the live **webhook URL** in the Paystack dashboard.
      Then decide whether to keep "Pay with MoMo directly" (`MOMO_ENABLED` in `core/momo_config.php`).
- [ ] **Real email**: enter the app password for manuelfurnitureworks@gmail.com in `core/mail_config.php`, then run
      `tools/send_test_email.php` to confirm. Contact messages and new custom requests go to that inbox.
- [ ] **Delivery fees and times**: the 19 areas use sample fees. Set the real ones in Admin → Sales → Delivery areas.
- [ ] **Products and categories**: replace the 15 sample products and photos (and "Sample supplier A/B/C")
      with real ones, and give each category its own photo in Catalogue → Categories.
- [ ] **Pages and photos**: in Site content, replace the sample photos and check the homepage, About
      (write the business's own story), FAQs, Delivery and returns, Terms and Privacy. Customer reviews
      on the homepage appear only once real customers leave approved reviews.
- [ ] **Accounts**: create the real admin with `tools/create_admin.php` and remove any test accounts.
- [ ] **Server**: PHP 8.0 or newer with `mysqli`, `curl`, `fileinfo` and `mbstring`; HTTPS switched on;
      `images/products/`, `uploads/custom/` and `error/` writable by the web server.
- [ ] **Promo codes**: the sample code `WELCOME10` (10% off orders over GH₵500) can be changed or switched
      off in Admin → Marketing → Promo codes.
- [ ] **Search engines**: submit `https://<your-domain>/<folder>/sitemap.php` in Google Search Console.
- [ ] **Errors**: detailed error messages only appear on `localhost`; on the live site visitors see a
      friendly error page and details go to the server's error log.

## Checked locally

Before handover the whole store was tested on XAMPP (PHP 8.0, MariaDB 10.4): every page as a guest,
customer and admin; sign-up, sign-in and password reset; cart and checkout (delivery and pickup) to
Paystack; payment confirmation, stock changes and cancellations; the full custom-order journey with
in-person and online payments; admin catalogue, inventory, delivery areas and reports; wishlist,
reviews (buyers only, approval, replies), promo codes through to a paid order, newsletter sign-up,
unsubscribe and export, invoices (only the customer who ordered and admins can open them); and a fresh
install from `database/install.sql`.
