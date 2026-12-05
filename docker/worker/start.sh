#!/bin/sh

set -e

echo "[worker] Waiting for vendor/autoload.php..."
while [ ! -f /var/www/html/vendor/autoload.php ]; do
	sleep 2
done

echo "[worker] Waiting for database connection and jobs table..."
max_tries=60
count=0
until php -r "
	\$host = getenv('DB_HOSTNAME') ?: 'db';
	\$user = getenv('DB_USERNAME') ?: 'root';
	\$pass = getenv('DB_PASSWORD') ?: '';
	\$db   = getenv('DB_DATABASE') ?: 'io-edu';
	\$mysqli = @new mysqli(\$host, \$user, \$pass, \$db);
	if (\$mysqli->connect_error) {
		exit(1);
	}
	\$res = @\$mysqli->query(\"SHOW TABLES LIKE 'jobs'\");
	\$has_table = (\$res && \$res->num_rows > 0);
	\$mysqli->close();
	exit(\$has_table ? 0 : 1);
" > /dev/null 2>&1; do
	count=$((count + 1))
	if [ "$count" -ge "$max_tries" ]; then
		echo "[worker] Timeout waiting for database and jobs table."
		exit 1
	fi
	echo "[worker] Database or jobs table not ready yet... retrying in 2 seconds ($count/$max_tries)"
	sleep 2
done

trap 'echo "[worker] Stop signal received, exiting..."; exit 0' TERM INT

while true; do
	echo "[worker] Starting queue worker process..."
	php /var/www/html/index.php cli/queue work --queue=high,default,low --sleep=1 --max-jobs=500 --max-memory=128
	exit_code=$?
	echo "[worker] Queue worker exited with code $exit_code. Restarting in 2 seconds..."
	sleep 2
done
