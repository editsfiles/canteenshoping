# Production security checklist

The repository previously included credentials, database exports, student exports, and build artifacts. The hardening branch removes several exposed artifacts from the current tree and moves application secrets to environment variables. Removing a file from the latest commit does **not** erase it from Git history.

## Actions required outside GitHub

1. Rotate the database password that was embedded in the old database helper. Update the managed database and Render environment variables together.
2. Revoke the previously committed Gmail app password. Create a replacement and set SMTP_USER, SMTP_PASS, and MAIL_FROM_EMAIL.
3. Rotate the UroPay API key and secret. Set UROPAY_API_KEY and UROPAY_SECRET in the hosting environment.
4. Generate a fresh application signing key with `openssl rand -hex 32`, set it as APP_TOKEN_SECRET, and redeploy. Existing API and remember-me tokens signed with the old hardcoded key will become invalid; users must sign in again.
5. Review the public repository's Git history. Use a coordinated history rewrite (for example, git filter-repo) to remove exposed database exports and credentials, then force-push only after coordinating collaborators.
6. Review database accounts, admin accounts, and any spreadsheet data previously committed. Notify affected users when required by institutional policy.

## Required environment variables

- APP_ENV=production
- APP_TOKEN_SECRET — random secret, at least 32 characters
- APP_ALLOWED_ORIGINS — comma-separated exact trusted website origins
- DATABASE_URL or DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD
- SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, MAIL_FROM_EMAIL, MAIL_FROM_NAME
- UROPAY_API_URL, UROPAY_API_KEY, UROPAY_SECRET, CANTEEN_UPI_ID, SITE_URL, UROPAY_WEBHOOK_URL

Do not put production values in .env.example, source files, APKs, SQL exports, or screenshots.

## Password compatibility

Login recognizes an old plaintext password only to upgrade that account immediately to password_hash(). Once upgraded, future logins use password_verify(). Remove this transitional path after all legacy accounts have been migrated.

## Deployment notes

- Use HTTPS only.
- Set APP_TOKEN_SECRET before enabling Android/API logins.
- Set APP_ALLOWED_ORIGINS to the exact production frontend origin(s), not *.
- Keep database backups outside the public repository and encrypt them at rest.
- Do not deploy a release APK signed with the Android debug key.
- Do not run destructive SQL setup scripts against a production database.

## Existing database upgrade

The database helper no longer runs ALTER TABLE statements during web requests. For an existing installation:

1. Take and verify a backup outside this repository.
2. Select the existing `canteen_db` database in your SQL client.
3. Run `database/migrations/20261218_001_schema_compatibility.sql` once. The migration checks INFORMATION_SCHEMA before adding the compatibility columns.
4. Deploy the new application code only after the migration succeeds.

For a new installation, import `database_setup.sql`; do not run the compatibility migration unless upgrading an older schema.
