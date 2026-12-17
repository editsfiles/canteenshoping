# Improvement Roadmap

This roadmap describes work that is not yet complete. Items are not represented as implemented until code and tests are merged.

## P0 — Release blockers

- [x] Remove hardcoded payment and mail credentials from current configuration files.
- [x] Remove embedded database connection strings and password-guessing fallbacks.
- [x] Remove unauthenticated `skip-grant-tables` database startup from the web container.
- [x] Remove default plaintext admin/student accounts from the initial schema.
- [x] Remove the browser-visible OTP fallback.
- [x] Require password hashes for website and admin login.
- [x] Add a CLI-only administrator provisioning script.
- [x] Stop committing user spreadsheets, SQL exports and APK build artifacts.
- [ ] Rotate every previously committed SMTP, UroPay and database credential.
- [ ] Clean exposed secrets and personal data from Git history.
- [ ] Verify UroPay webhook signature, order ID, amount and currency against provider documentation.
- [ ] Audit every API endpoint for authentication, ownership checks, rate limits and input validation.
- [ ] Replace hardcoded Android LAN URLs and disable cleartext traffic in release builds.

## P1 — Core business functionality

- [ ] Add product stock quantity, stock movement history and low-stock alerts.
- [ ] Add category create/edit/archive management in the admin portal.
- [ ] Add staff accounts and granular roles (owner/admin, kitchen, cashier, read-only reports).
- [ ] Add customer order cancellation requests with policy checks.
- [ ] Implement real gateway refund requests and provider-confirmed refund status.
- [ ] Add coupon/offer rules with server-side validation and usage limits.
- [ ] Add favorites and reorder for customers.
- [ ] Add ratings and reviews with moderation.
- [ ] Add a notification inbox for order and account events.

## P2 — Android and API parity

- [ ] Define and publish an OpenAPI contract for all API endpoints.
- [ ] Add API versioning and consistent error response envelopes.
- [ ] Add secure token/session lifecycle, logout/revocation and refresh behaviour.
- [ ] Add categories, payments, notification, favorites and cancellation endpoints.
- [ ] Add push notifications for order status and payment events.
- [ ] Add offline/error/retry handling and accessibility checks in Android.
- [ ] Add environment-specific debug and release API configuration.

## P3 — Reliability and operations

- [ ] Move runtime schema alterations into numbered migrations.
- [ ] Add automated PHP unit/integration tests with a disposable test database.
- [ ] Add Android unit tests and an emulator build job.
- [ ] Add structured logs with sensitive-data redaction and correlation IDs.
- [ ] Add database backup/restore automation outside the repository.
- [ ] Add health/readiness endpoints and deployment smoke tests.
- [ ] Add dependency update automation and a documented release process.
- [ ] Add privacy/retention policy, terms, and an explicit open-source license.

## Suggested feature backlog

| Feature | Customer benefit | Admin benefit |
|---|---|---|
| Inventory | Accurate availability | Stock control and low-stock alerts |
| Categories | Easier menu browsing | Manage food groups |
| Coupons | Transparent offers | Campaigns and redemption limits |
| Favorites/reorder | Faster repeat orders | Better retention |
| Reviews | Better food choices | Quality feedback |
| Refund workflow | Clear refund tracking | Auditable payment operations |
| Notifications | Timely order updates | Fewer support enquiries |
| Staff roles | No customer-facing change | Safer delegated operations |
| Audit log | More trustworthy service | Trace every sensitive change |
