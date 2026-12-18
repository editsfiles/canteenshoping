# Canteen project improvement roadmap

This roadmap records customer/admin features that are not yet fully implemented by the hardening branch. It is separate from the security and deployment changes.

## Customer website

- Favorites and reorder from order history
- Food ratings and reviews with moderation
- Coupon/promotion codes with usage limits and expiry
- Cancellation requests and customer-visible refund status
- Order tracking timeline and notifications

## Admin and kitchen

- Quantity-based inventory with low-stock alerts
- Category management with image and sort order
- Staff accounts and permission-based access (owner, manager, kitchen)
- Audit history for price, menu, order, and refund changes
- Payment-gateway refund workflow, not just a local status field
- Sales exports with date filters and server-side pagination

## Android

- Environment-based HTTPS API URL (configured in this branch)
- Secure token storage and logout/revocation
- Push notifications for order/payment state
- Network retry, empty/error states, and offline read-only menu cache
- Release signing configured from protected CI secrets, never the debug key

## Backend and operations

- Versioned API routes and an OpenAPI contract
- Central request validation and consistent JSON error responses
- Database migrations instead of schema changes on every request
- Integration tests for registration, login, order totals, callbacks, and authorization
- Deployment checks, health monitoring, and encrypted backups
