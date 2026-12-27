# ==============================================================
# Backend Dockerfile – Laravel dengan FrankenPHP (Nilai Tambahan +10)
# Base image versi spesifik PHP 8.4 (bukan latest)
# ==============================================================
FROM dunglas/frankenphp:1.14.3-php8.4-alpine AS runner

# Tambal CVE-2026-124747 (busybox) yang belum masuk ke image resmi
RUN apk upgrade --no-cache busybox busybox-binsh ssl_client

# Install ekstensi PHP yang dibutuhkan Laravel
RUN install-php-extensions \
    pdo_mysql \
    zip \
    intl \
    bcmath \
    pcntl \
    opcache

WORKDIR /app

# Salin binary Composer versi spesifik dari official image
COPY --from=composer:2.11.4 /usr/bin/composer /usr/bin/composer

# Cache layer: salin composer.json dan composer.lock terlebih dahulu
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

# Salin seluruh kode aplikasi backend
COPY . .

# Regenerasi cache bootstrap agar package/route/config cache dari mesin lokal
# (yang mungkin menunjuk paket dev seperti Boost) tidak terbawa ke image produksi.
RUN rm -f bootstrap/cache/*.php \
    && php artisan package:discover --ansi --no-interaction

# Salin entrypoint script untuk runtime migration
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Aplikasi berjalan sebagai www-data (non-root), jadi HANYA folder yang perlu
# ditulis saat runtime yang dimiliki www-data. Kode aplikasi tetap milik root
# sehingga proses yang dibobol tidak bisa mengubahnya.
#   storage          : upload, cache, session, view
#   bootstrap/cache  : manifest paket Laravel
#   /data, /config   : data dan konfigurasi Caddy
COPY --chown=www-data:www-data storage ./storage
RUN mkdir -p storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache /data/caddy /config/caddy \
    && ln -s /app/storage/app/public public/storage

# Konfigurasi FrankenPHP melayani port 8000
# Catatan: document root TIDAK diatur lewat FRANKENPHP_CONFIG (bukan subdirektif
# yang valid di blok frankenphp), melainkan oleh Caddyfile bawaan image:
#   root * public/
# Mengisinya akan membuat FrankenPHP gagal listen dan server tidak pernah start.
ENV SERVER_NAME="http://:8000"

EXPOSE 8000

# Semua langkah yang butuh root sudah selesai
USER www-data

# Entrypoint menjalankan migrasi saat runtime, lalu mengeksekusi CMD
ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
