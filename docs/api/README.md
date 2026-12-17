# REST API

The PHP JSON endpoints currently live under `api/auth/`, `api/orders/`, and `api/products/`.

The shared `api/bootstrap.php` now provides:

- JSON response headers and OPTIONS handling.
- Exact-origin CORS allow-listing via `CORS_ALLOWED_ORIGINS`.
- 30-day signed user tokens using `API_TOKEN_SECRET`.
- Bearer token extraction, with legacy body/query token compatibility.

## Current endpoints

| Method | Endpoint | Access |
|---|---|---|
| POST | `auth/login.php` | Public |
| POST | `auth/register.php` | Public |
| POST | `auth/send_otp.php` | Public, rate limiting still required |
| POST | `auth/verify_otp.php` | Public, rate limiting still required |
| POST | `auth/reset_password.php` | Public, OTP required |
| GET | `auth/get_profile.php` | Signed user token |
| POST | `auth/update_profile.php` | Signed user token |
| GET | `products/list.php` | Public |
| POST | `orders/create.php` | Signed user token |
| GET | `orders/list.php` | Signed user token |
| GET | `orders/details.php` | Signed user token |

The API is not yet versioned. The next API milestone is to publish an OpenAPI contract, move tokens exclusively to the Authorization header, add rate limiting, and add integration tests for ownership checks and payment flows.
