# Test strategy

The current GitHub Actions workflow performs PHP syntax checks for every PHP file and validates the Docker entrypoint shell syntax.

Automated behavioural tests are not yet implemented. Add tests in these groups before treating a release as production-ready:

- **Authentication:** registration, hashed password verification, lockout/rate limiting, token expiry and password reset.
- **Authorization:** a customer cannot read another customer's profile or orders; unauthenticated API requests are rejected.
- **Ordering:** only available products can be ordered; quantities are bounded; totals are recalculated from database prices; transaction rollback works.
- **Payments:** invalid webhook signatures, wrong amounts, duplicate callbacks, failed payments and refund outcomes.
- **Admin:** role checks, CSRF protection, product uploads and audit history.
- **Deployment:** missing environment variables fail safely; HTTPS is enforced; database connectivity and backup restoration are verified.

Use a disposable test database. Never run integration tests against production data or live payment credentials.
