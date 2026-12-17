# Security Policy

## Supported deployment

Security fixes should target the current default branch and the active improvement branch.

## Reporting a vulnerability

Do not open a public issue containing credentials, personal information, payment references, or exploit details. Contact the repository owner privately through GitHub's private vulnerability reporting feature where available.

## Production requirements

- Rotate all credentials that have ever been committed to this repository.
- Store database, SMTP and payment credentials only in deployment environment variables.
- Use HTTPS for all website, API, Android and payment traffic.
- Use a dedicated database account with only the permissions the application needs.
- Do not enable MySQL `skip-grant-tables`.
- Do not publish database dumps, spreadsheets containing personal data, APK build outputs, or logs.
- Keep administrator passwords hashed with `password_hash()` and verify with `password_verify()`.
- Verify payment webhook signatures and compare the provider-confirmed amount and currency with the stored order before changing an order to paid.
- Restrict API CORS to explicitly configured origins and authenticate every protected endpoint.
- Keep production backups outside GitHub and test restoration regularly.

## Credential exposure response

Removing a secret from the current file does not revoke it and does not erase it from Git history. Immediately revoke or rotate the exposed credential at its provider, then clean repository history and coordinate the force-push with all collaborators.
