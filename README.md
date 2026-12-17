# College Canteen — Online Ordering and Management

A PHP/MySQL canteen ordering platform with a student/customer website, administrator and kitchen portal, UroPay payment integration, REST endpoints, and a native Android application built with Kotlin and Jetpack Compose.

> **Deployment warning:** Do not deploy this repository until you have rotated credentials previously committed to Git, configured fresh environment variables, and reviewed the production database. A new commit does not erase secrets from Git history.

## Current modules

### Student/customer website
- Registration and login
- Food menu, product availability, cart and checkout
- Order history, order tracking and invoices
- UPI/UroPay payment pages and payment status callbacks
- Email OTP password recovery
- Contact and support form

### Admin and kitchen portal
- Dashboard metrics
- Product and customer management
- Order and kitchen status management
- Payment callback reconciliation
- Sales reports and customer messages
- Application settings

### Android application
- Kotlin and Jetpack Compose UI
- Retrofit/OkHttp API client
- Login, registration and password recovery screens
- Menu, cart, checkout, profile and order screens

### Backend and deployment
- PHP 8.2 and MySQL 8.4 compatible database
- REST API under `api/`
- PHPMailer SMTP integration
- Docker web container and separate MySQL service
- Render deployment manifest
- Progressive Web App manifest and service worker

## Technology stack

| Layer | Technology |
|---|---|
| Website | PHP 8.2, HTML, CSS, JavaScript |
| Database | MySQL 8.4 / compatible MariaDB |
| Android | Kotlin, Jetpack Compose, Material 3 |
| Android networking | Retrofit, OkHttp, Gson |
| Email | PHPMailer over SMTP |
| Payments | UroPay integration |
| Container | Docker, Docker Compose |
| Hosting configuration | Render |

## Local setup with Docker

1. Install Docker Desktop.
2. Copy `.env.example` to `.env`.
3. Set strong, unique values for `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD`.
4. Configure the database values used by Docker Compose.
5. Start the services:

   ```bash
   docker compose up --build -d
   ```

6. Import the initial schema into the MySQL container. For example:

   ```bash
   docker compose exec -T db sh -c 'exec mysql -u root -p"$MYSQL_ROOT_PASSWORD" canteen_db' < database_setup.sql
   ```

7. Create an administrator from the web container using environment variables:

   ```bash
   In PowerShell, set temporary environment variables in your terminal, then pass them into the container:

   ```powershell
   $env:ADMIN_USERNAME = "admin"
   $env:ADMIN_PASSWORD = "your-unique-password-of-at-least-14-characters"
   docker compose exec -e ADMIN_USERNAME -e ADMIN_PASSWORD web php scripts/create_admin.php
   Remove-Item Env:ADMIN_USERNAME
   Remove-Item Env:ADMIN_PASSWORD
   ```
   ```

   Set `ADMIN_SETUP_PASSWORD` in the local environment before running the command. Use a unique password of at least 14 characters.

8. Open [http://localhost:8080](http://localhost:8080).

For a non-Docker XAMPP setup, configure the same `DB_*` variables in your local `.env` file, import `database_setup.sql`, and run the PHP site through Apache.

## Required production environment variables

Never put real values in tracked files.

| Variable | Purpose |
|---|---|
| `DATABASE_URL` | External MySQL connection URL; alternatively use `DB_HOST`, `DB_USER`, `DB_PASSWORD`, `DB_NAME`, `DB_PORT` |
| `SITE_URL` | Canonical HTTPS site URL |
| `UROPAY_API_KEY` | Fresh payment gateway API key |
| `UROPAY_SECRET` | Fresh payment gateway signing secret |
| `UROPAY_WEBHOOK_URL` | Public webhook URL |
| `CANTEEN_UPI_ID` | Merchant UPI VPA |
| `SMTP_USER`, `SMTP_PASSWORD` | SMTP credentials |
| `SMTP_FROM_EMAIL` | Verified sender address |
| `REMEMBER_ME_SECRET` | Random private key for website persistent-login tokens |
| `API_TOKEN_SECRET` | Separate random private key for 30-day Android/API access tokens |
| `CORS_ALLOWED_ORIGINS` | Comma-separated allow-list of browser origins |

Configure these in Render's environment settings. Do not commit `.env`, database exports, user spreadsheets, APKs, or backups.

## Android setup

Open `android_app/` in Android Studio. Debug builds target the Android emulator host at `10.0.2.2`. For a release build, set `CANTEEN_API_BASE_URL` and `CANTEEN_IMAGE_BASE_URL` to the deployed HTTPS endpoints before building (for example, `https://your-domain.example/api/` and `https://your-domain.example/`). Do not use a developer's private LAN IP for a release build.

## Project structure

```text
admin/                 Admin and kitchen portal
android_app/           Kotlin / Jetpack Compose Android application
api/                   JSON API endpoints
css/                   Website styles
database_setup.sql     Initial schema and non-sensitive catalogue seed
docs/                  Architecture, security and roadmap documentation
php/                   Database, email, OTP and shared PHP helpers
phpmailer/             PHPMailer library
scripts/               CLI maintenance and setup scripts
tests/                 Automated checks
uploads/               Product images
```

## Security and operational notes

- Rotate every credential that was previously committed, including payment gateway, database and SMTP credentials.
- Review and remove exposed values from Git history; removing a value from the current file is not enough.
- Use HTTPS in production.
- Use hashed passwords only. The application no longer supports plaintext password comparison.
- Do not expose OTP values in the browser if email delivery fails.
- Keep database schema changes in reviewed migrations rather than destructive import scripts.
- Back up production databases outside this repository and test restoration.
- Verify payment callbacks against the gateway's documented signature and amount rules before marking orders paid.

See [SECURITY.md](SECURITY.md), [docs/architecture.md](docs/architecture.md), and [docs/roadmap.md](docs/roadmap.md).

## Development checks

GitHub Actions runs PHP syntax checks and shell script syntax checks on pushes and pull requests.

## License

No license file is currently included. Add an explicit license before redistributing this project.
