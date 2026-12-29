#!/bin/bash
set -e

echo "🚀 Starting Laravel Application..."

echo "🧹 Clearing file-based caches..."
rm -f bootstrap/cache/*.php

echo "🔗 Creating storage symlink (skip if it already exists)..."
if [ ! -L "public/storage" ]; then
    php artisan storage:link || true
fi

echo "🗄 Running database migrations..."
php artisan migrate --force

# شغّل السطر ده مرة واحدة بس في أول Deploy (أدمن + إعدادات).
# بعدها خليه معلّق تاني عشان ميتكررش في كل إعادة تشغيل.
# php artisan db:seed --force

echo "⚡️ Caching config/routes/views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "🚀 Starting PHP server..."
# Serve several requests at once (the default is one at a time).
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-8}"
exec php artisan serve --host=0.0.0.0 --port=$PORT --no-reload
