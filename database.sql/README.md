# Database schema

The canonical initial schema is `../database_setup.sql`.

Import it into a newly created empty database. The script uses non-destructive `CREATE TABLE IF NOT EXISTS` statements and does not seed a default administrator or demo student.

Create an administrator only after the schema is installed:

```bash
ADMIN_USERNAME=admin ADMIN_PASSWORD='use-a-unique-password-of-at-least-14-characters' php scripts/create_admin.php
```

Never import an old database export over a production database. Use reviewed, numbered migrations for upgrades and keep backups outside Git.
