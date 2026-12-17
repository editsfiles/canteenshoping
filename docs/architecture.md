# Architecture Overview

## Current application shape

The repository currently contains three clients/surfaces:

1. **PHP website** — customer registration, menu, cart, checkout, orders, invoices, OTP password reset and support.
2. **Admin/kitchen portal** — dashboard, product/customer/order management, payment reconciliation, reports and messages.
3. **Android client** — Kotlin and Jetpack Compose screens backed by Retrofit API calls.

The PHP application and REST endpoints share the MySQL database through the shared helper in `php/db.php`. PHPMailer sends password-reset and order emails. UroPay handles the payment-provider integration and webhook callbacks.

## Main directories

| Path | Responsibility |
|---|---|
| `admin/` | Administrator and kitchen pages |
| `android_app/` | Native Android application |
| `api/` | JSON endpoints consumed by Android and other clients |
| `php/` | Database, mail, OTP and shared PHP helpers |
| `phpmailer/` | PHPMailer dependency |
| `uploads/` | Product images |
| `database_setup.sql` | Initial database schema |
| `scripts/` | CLI-only maintenance tools |
| `docs/` | Project documentation |

## Deployment model

The web container should be stateless. MySQL must run as a separate managed service or a separate Docker Compose service with a persistent volume. Do not package an unauthenticated database server inside the PHP web container.

Configure the same database connection using either:

- `DATABASE_URL`, or
- `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD`.

Production secrets belong in Render environment settings, not in tracked files.

## Important boundaries to preserve

- The server calculates order totals from database product prices; never trust client-submitted prices.
- The payment provider is authoritative for payment status. A browser redirect or user-supplied UTR alone must not mark an order paid.
- Every user-specific order/profile operation must derive the user identity from a verified session or API token, not an arbitrary request body field.
- Admin operations must require an authenticated administrator and a role/permission check.
- Schema changes should be versioned migrations, not opportunistic DDL executed on every page request.

## Known integration work

The Android API URL is currently a developer LAN URL and must be replaced with environment-specific build configuration. The existing API has limited coverage and should be expanded through a versioned contract shared by web and Android clients.
