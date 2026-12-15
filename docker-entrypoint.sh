#!/bin/sh
set -e

php artisan storage:link --force
php artisan migrate --force

USERS=$(php artisan tinker --execute 'echo "USERS=".\App\Models\User::count();' | grep -o 'USERS=[0-9]*' | tail -n 1 | cut -d= -f2)
if [ "${USERS:-0}" = "0" ]; then
    php artisan db:seed --force
fi

(php artisan schedule:work &)
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
