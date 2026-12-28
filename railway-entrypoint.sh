#!/bin/bash
set -e

echo "🚀 Starting Laravel Application..."

echo "🧹 Clearing any stale cache from the build step..."
php artisan optimize:clear

echo "🔗 Creating storage symlink (skip if it already exists)..."
if [ ! -L "public/storage" ]; then
    php artisan storage:link
fi

echo "🗄  Running database migrations..."
php artisan migrate --force

# شغّل السطر ده مرة واحدة بس في أول Deploy (أدمن + إعدادات).
# بعدها خليه معلّق تاني عشان ميتكررش في كل إعادة تشغيل.
# php artisan db:seed --force

echo "⚡️ Caching config/routes/views (now that runtime env vars are available)..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "🚀 Starting PHP server..."
php artisan serve --host=0.0.0.0 --port=$PORT