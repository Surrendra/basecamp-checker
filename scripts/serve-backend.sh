#!/bin/sh
set -eu

project_root=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
# Preserve installed PHP extensions and add project-specific upload limits.
php_scan_directory=${PHP_INI_SCAN_DIR:-$(php -r 'echo PHP_CONFIG_FILE_SCAN_DIR;')}
export PHP_INI_SCAN_DIR="$php_scan_directory:$project_root/infra/php"
cd "$project_root/apps/backend"
exec php artisan serve --host=127.0.0.1 --port=8000 "$@"
