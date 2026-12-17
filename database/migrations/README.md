# Database migrations

This directory is reserved for reviewed, ordered schema changes.

## Naming

Use one migration per change:

```text
YYYYMMDDHHMM_description.sql
```

## Rules

- Never use `DROP TABLE` or destructive column changes in routine upgrades.
- Make migrations safe to review and, where possible, safe to re-run.
- Back up production before applying a migration.
- Test each migration against a disposable copy of the current schema.
- Record the migration identifier in a schema-migrations table in the future migration runner.
- Do not commit production data, credentials, or database backups.

The application currently has legacy runtime schema checks in `php/db.php`. Moving those checks into this directory and adding a migration runner is still outstanding work in `docs/roadmap.md`.
