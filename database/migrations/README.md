# Database migrations

Put forward-only, numbered SQL changes in this directory, for example:

`20261218_001_add_inventory_columns.sql`

Before applying a migration:

1. Take a database backup outside this repository.
2. Test the migration against a copy of the current database.
3. Confirm the SQL is safe to run against the existing schema.
4. Apply it once through a database administration tool or controlled deployment job.
5. Record the migration version in the deployment log.

Do not put production data, credentials, or full database dumps in this directory. Do not use DROP TABLE in routine feature migrations. Runtime PHP requests should not perform schema migrations.
