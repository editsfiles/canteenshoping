#!/usr/bin/env bash
set -Eeuo pipefail

echo "=== Starting College Canteen container ==="

APACHE_PORT="${PORT:-80}"
if ! [[ "$APACHE_PORT" =~ ^[0-9]{1,5}$ ]] || [ "$APACHE_PORT" -lt 1 ] || [ "$APACHE_PORT" -gt 65535 ]; then
    echo "Invalid PORT value." >&2
    exit 1
fi

echo "Configuring Apache to listen on port ${APACHE_PORT}..."
sed -i "s/Listen [0-9]*/Listen ${APACHE_PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \\*:[0-9]*>/<VirtualHost *:${APACHE_PORT}>/g" /etc/apache2/sites-available/000-default.conf

DB_NAME="${DB_NAME:-canteen_db}"
DB_USER="${DB_USER:-canteen_app}"
DB_PASSWORD="${DB_PASSWORD:-}"

if ! [[ "$DB_NAME" =~ ^[A-Za-z0-9_]+$ ]]; then
    echo "DB_NAME may contain only letters, numbers, and underscores." >&2
    exit 1
fi
if ! [[ "$DB_USER" =~ ^[A-Za-z0-9_]+$ ]]; then
    echo "DB_USER may contain only letters, numbers, and underscores." >&2
    exit 1
fi

if [ -n "${DATABASE_URL:-}" ] || { [ -n "${DB_HOST:-}" ] && [ "${DB_HOST}" != "localhost" ] && [ "${DB_HOST}" != "127.0.0.1" ]; }; then
    echo "Using the externally configured database."
else
    echo "Starting the private MariaDB service for local/container use..."
    mkdir -p /run/mysqld /var/run/mysqld /var/lib/mysql /var/log/mysql /etc/mysql/conf.d
    chown -R mysql:mysql /run/mysqld /var/run/mysqld /var/lib/mysql /var/log/mysql
    chmod 755 /run/mysqld /var/run/mysqld

    # Never use the MariaDB root account from the PHP application.
    if [ "$DB_USER" = "root" ]; then
        DB_USER="canteen_app"
    fi

    # Generate a persistent local application password when no secret was supplied.
    PASSWORD_FILE="/var/lib/mysql/.canteen-app-db-password"
    if [ -z "$DB_PASSWORD" ] && [ -s "$PASSWORD_FILE" ]; then
        DB_PASSWORD="$(cat "$PASSWORD_FILE")"
    fi
    if [ -z "$DB_PASSWORD" ]; then
        DB_PASSWORD="$(od -An -N32 -tx1 /dev/urandom | tr -d ' \\n')"
        (umask 077; printf '%s' "$DB_PASSWORD" > "$PASSWORD_FILE")
    fi
    if ! [[ "$DB_PASSWORD" =~ ^[A-Za-z0-9._~!@#%+=-]{16,}$ ]]; then
        echo "DB_PASSWORD must be at least 16 characters and use letters, numbers, or . _ ~ ! @ # % + = -." >&2
        exit 1
    fi

    export DB_HOST="127.0.0.1"
    export DB_PORT="3306"
    export DB_NAME DB_USER DB_PASSWORD

    cat <<'EOF' > /etc/mysql/conf.d/canteen.cnf
[mysqld]
performance_schema = OFF
innodb_buffer_pool_size = 32M
innodb_log_buffer_size = 1M
innodb_stats_on_metadata = OFF
key_buffer_size = 8M
max_connections = 50
table_open_cache = 100
query_cache_size = 0
bind-address = 127.0.0.1
EOF

    if [ ! -d "/var/lib/mysql/mysql" ]; then
        echo "Initializing MariaDB system tables..."
        mariadb-install-db --user=mysql --datadir=/var/lib/mysql --skip-test-db >/dev/null
    fi

    echo "Starting MariaDB daemon..."
    /usr/sbin/mariadbd --user=mysql --datadir=/var/lib/mysql --socket=/run/mysqld/mysqld.sock --pid-file=/run/mysqld/mysqld.pid > /var/log/mysql.log 2>&1 &

    echo "Waiting for MariaDB..."
    READY=0
    for i in $(seq 1 45); do
        if mysqladmin --protocol=socket --socket=/run/mysqld/mysqld.sock ping --silent 2>/dev/null; then
            READY=1
            break
        fi
        sleep 1
    done

    if [ "$READY" != "1" ]; then
        echo "MariaDB did not become ready. See /var/log/mysql.log." >&2
        exit 1
    fi

    # Root uses the local Unix socket for administration only. The web application
    # receives a separate password-protected account restricted to this database.
    DB_PASSWORD_SQL="${DB_PASSWORD//\\/\\\\}"
    DB_PASSWORD_SQL="${DB_PASSWORD_SQL//\\'/\\'\\'}"
    mysql --protocol=socket --socket=/run/mysqld/mysqld.sock -uroot <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASSWORD_SQL}';
ALTER USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASSWORD_SQL}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

    TABLES_EXIST="$(mysql --protocol=socket --socket=/run/mysqld/mysqld.sock -uroot -N -s -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '${DB_NAME}';")"
    if [ "${TABLES_EXIST:-0}" = "0" ]; then
        if [ -f "/var/www/html/database_setup.sql" ]; then
            echo "Importing the non-destructive initial database schema..."
            mysql --protocol=socket --socket=/run/mysqld/mysqld.sock -uroot "${DB_NAME}" < /var/www/html/database_setup.sql
        else
            echo "database_setup.sql was not found." >&2
            exit 1
        fi
    else
        echo "Database ${DB_NAME} already has ${TABLES_EXIST} tables; no schema changes are made at startup."
    fi
fi

echo "Launching Apache on port ${APACHE_PORT}..."
exec "$@"
