# Baytna

Rental management for Dubai landlords and small property management companies, with a phone-first tenant portal. English and Arabic.

- **Landlord panel** (`/app`): properties, units, rooms, partitions and beds; tenants and owners; leases with post-dated cheque schedules (1–12 cheques, 5% VAT for commercial, Ejari number); cheque tracking (deposited, cleared, bounced, replaced); payment proofs from tenants; expenses; maintenance; dashboard; owner statements. One login can manage several business accounts; each account's data is separate.
- **Tenant portal** (`/portal`): "Needs you" home screen, cheque schedule, send proof of payment, report repairs with photos, printable lease summary and receipts. Tenants are invited by email and set their own password.

Built with Laravel 13, Filament 5, Tailwind CSS 4 and SQLite.

## Requirements

- PHP 8.3 or newer with the `intl`, `mbstring`, `pdo_sqlite`, `fileinfo`, `zip` and `gd` extensions
- Composer 2
- Node.js 20.19 or newer with npm (needed by Vite 8)

Check PHP extensions with `php -m`.

## Setup

The app lives in the `baytna` folder.

```bash
git clone https://github.com/0xLantern/baytna-rentals.git
cd baytna-rentals/baytna
composer setup
php artisan db:seed
php artisan serve
```

`composer setup` installs PHP and JavaScript packages, creates `.env` from `.env.example`, generates the app key, creates the SQLite database (`database/database.sqlite`), runs migrations and builds the CSS.

`php artisan db:seed` adds demo data. Skip it for a clean install.

Then open:

| | URL | Demo login |
|---|---|---|
| Landlord panel | http://localhost:8000/app | `demo@baytna.test` / `password` |
| Tenant portal | http://localhost:8000/portal | `joel@baytna.test` / `password` |

Without demo data, sign up at http://localhost:8000/app/register. Tenants get portal access from **Tenants → (a tenant) → Invite to tenant portal**.

## Everyday commands

Run these inside `baytna/baytna`.

| Task | Command |
|---|---|
| Start the app | `php artisan serve` |
| Rebuild CSS after editing portal views | `npm run build` |
| Run tests | `php artisan test` |
| Reset the database with demo data | `php artisan migrate:fresh --seed` |

## Configuration

Settings live in `baytna/.env`.

- **App name:** `APP_NAME` (shown in the panel, portal and emails).
- **Email:** `MAIL_MAILER=log` writes emails, including tenant invites, to `storage/logs/laravel.log` instead of sending them. To send real email, set `MAIL_MAILER=smtp` and the `MAIL_*` host, port, username, password and from address for your provider. The invite link is also shown to the landlord on screen, so it can be shared by WhatsApp either way.
- **WhatsApp reminders:** **Operations → WhatsApp reminders** lists what to send today: payment due within 3 days, bounced cheque, payment proof approved or rejected, and lease ending within 90 days. **Open WhatsApp** opens a chat with the tenant (via a `wa.me` link) with the message already written in the tenant's language; you press send. Nothing is sent automatically and no WhatsApp account or API key is needed. UAE numbers like `050 123 4567` are converted automatically. The portal link in messages comes from `APP_URL`, so set it to your real domain.
- **Card payments (Stripe):** tenants can pay an instalment by card (and Apple Pay / Google Pay where Stripe offers them) from the portal. Each landlord links **their own** Stripe account under **Business settings** (the account menu), so rent goes straight to them; Baytna never holds tenant money. To turn it on for the whole app:
  1. Create a Stripe account for Baytna and enable **Connect** (Standard accounts) in the Stripe Dashboard.
  2. Put the secret key in `STRIPE_SECRET` (use `sk_test_...` while testing).
  3. In Stripe → Developers → Webhooks, add an endpoint for **connected accounts** pointing to `https://your-domain/stripe/webhook`, listening to `checkout.session.completed`, `checkout.session.async_payment_succeeded` and `checkout.session.expired`. Put its signing secret in `STRIPE_WEBHOOK_SECRET`.
  4. Each landlord opens **Business settings → Connect Stripe**, finishes Stripe's onboarding, and sets the card fee charged to the tenant (default 3%, shown to the tenant before paying; 0 absorbs it).

  A paid card payment marks the instalment as received (a bounced cheque is replaced first) once Stripe confirms the full amount in AED. Without `STRIPE_SECRET` the card option is hidden.
- **Landlord subscriptions:** every new business account gets a 30-day free trial with no card. After that the landlord picks a plan under **Account → Plan and billing** and pays monthly by card through Stripe (Baytna's own Stripe account, not a connected one).
  - Plans and prices live in `baytna/config/plans.php` (Starter AED 49 up to 10 units, Growth AED 149 up to 50, Portfolio AED 349 unlimited; "units" counts units, rooms, partitions and beds). Changing a price there affects new subscriptions and plan switches; existing subscribers keep their price until they switch.
  - Landlords can pay monthly or yearly. Yearly costs `annual_months` monthly prices (default 10, so two months free: Starter AED 490 a year). Switching between monthly and yearly bills the new period right away, minus the unused part of the current one; going from yearly back to monthly leaves the unused time as Stripe credit on later invoices, not a refund.
  - When the trial ends or a payment fails, the account is **read-only**: everything can be viewed, nothing added or changed, nothing deleted. Tenants can still view their portal but cannot send proof, repairs or card payments. Card payments already made are still recorded.
  - Switching plan changes the existing subscription (Stripe prorates). **Card, invoices or cancel** opens Stripe's billing page.
  - Setup: besides `STRIPE_SECRET`, add a second webhook endpoint in Stripe for **your account** (not connected accounts) at the same URL `https://your-domain/stripe/webhook`, listening to `checkout.session.completed` and `customer.subscription.created/updated/deleted`. Put its signing secret in `STRIPE_BILLING_WEBHOOK_SECRET`.
- **Landing page WhatsApp:** set `SALES_WHATSAPP` (for example `050 123 4567` or `+971501234567`) to show "Chat with us on WhatsApp" links on the landing page, opening a chat with a greeting in the visitor's language. Empty hides them.
- **Time zone:** `APP_TIMEZONE` defaults to `Asia/Dubai`, so "today" and due dates follow UAE time.
- **Language:** each user picks English or العربية from the user menu (landlord) or the header (tenant). Arabic switches the layout to right to left.
- **Uploaded files:** tenant payment proofs and repair photos are stored privately in `storage/app/private/portal`. They are only served to the tenant who uploaded them and to staff of that landlord's account.

## Going live

- Set `APP_ENV=production`, `APP_DEBUG=false` and `APP_URL` to your domain in `.env`.
- Run `composer install --no-dev --optimize-autoloader`, `npm run build`, `php artisan migrate --force` and `php artisan optimize`.
- Point the web server at `baytna/public`.
- Back up `database/database.sqlite` and `storage/app/private` regularly.

## Project docs

- [PRODUCT.md](baytna/PRODUCT.md): users, purpose and product principles
- [DESIGN.md](baytna/DESIGN.md): tenant portal design system and rules
