# ----------------------------------------------------------------------------
# Dockerfile: AI Training Report
#
# อิมเมจ production สำหรับระบบ AI Training Report แบ่งเป็น 3 ขั้นตอน (multi-stage build):
#   1. vendor  - ติดตั้ง Composer dependencies (ไม่รวม dev) แยกต่างหาก เพื่อให้ Docker
#                cache layer นี้ไว้ และไม่ต้องติดตั้งใหม่ทุกครั้งที่แก้โค้ด PHP
#   2. frontend - build เอเซ็ต Tailwind/Vite (CSS/JS) ด้วย Node.js
#   3. app      - อิมเมจสุดท้าย (PHP-FPM) ที่รวมโค้ดแอป, vendor, และเอเซ็ตที่ build แล้ว
#                 ใช้รันจริงบนเซิร์ฟเวอร์ ไม่มี Node.js/Composer ติดมาด้วยเพื่อลดขนาดอิมเมจ
# ----------------------------------------------------------------------------

# ---------- Stage 1: Composer dependencies ----------
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

# ติดตั้งเฉพาะ production dependencies และข้ามการรัน artisan script ในขั้นตอนนี้
# เนื่องจากโค้ดแอปพลิเคชันยังไม่ถูกคัดลอกเข้ามา (จะรันซ้ำอีกครั้งใน stage app)
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --no-interaction \
    --prefer-dist

# ---------- Stage 2: Frontend assets (Tailwind CSS / Vite) ----------
FROM node:22-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY resources resources
COPY vite.config.js ./

# Tailwind CSS v4 สแกนหาคลาสที่ใช้งานจริงผ่าน directive @source ใน resources/css/app.css
# ซึ่งอ้างอิงไฟล์ Blade ของ vendor/laravel/framework ด้วย จึงต้องคัดลอก vendor เข้ามา
# ใน stage นี้ (นำมาจาก stage "vendor" ที่ composer install ไว้แล้ว) ก่อนสั่ง build
COPY --from=vendor /app/vendor ./vendor

RUN npm run build

# ---------- Stage 3: Application image (PHP-FPM) ----------
FROM php:8.4-fpm-alpine AS app

LABEL maintainer="AI Training Report"

# ติดตั้ง system package และ PHP extension ที่จำเป็นสำหรับ Laravel + MySQL + DomPDF/PHPWord
# รวมถึง nginx และ supervisor เพื่อให้คอนเทนเนอร์นี้เป็นเว็บเซิร์ฟเวอร์ที่สมบูรณ์ในตัวเอง
RUN apk add --no-cache \
        bash \
        curl \
        freetype-dev \
        icu-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
        nginx \
        oniguruma-dev \
        supervisor \
        zip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_mysql \
        zip

# ตั้งค่า OPCache ให้เหมาะสมกับสภาพแวดล้อม production
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache-custom.ini
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini

# ตั้งค่า Nginx ให้ proxy คำขอ PHP ไปยัง PHP-FPM ที่ทำงานอยู่ในคอนเทนเนอร์เดียวกัน (127.0.0.1:9000)
# และตั้งค่า Supervisor ให้ดูแลทั้ง Nginx และ PHP-FPM ให้ทำงานพร้อมกัน
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisord.conf

WORKDIR /var/www/html

# คัดลอก vendor ที่ติดตั้งไว้แล้วจาก stage "vendor"
COPY --from=vendor /app/vendor ./vendor

# คัดลอกโค้ดแอปพลิเคชันทั้งหมด
COPY . .

# คัดลอกเอเซ็ตหน้าเว็บที่ build แล้วจาก stage "frontend"
COPY --from=frontend /app/public/build ./public/build

# สร้าง autoloader ฉบับสมบูรณ์ (จำเป็นต้องมีโค้ดแอปครบก่อนจึงจะ dump-autoload ได้ถูกต้อง)
# และปรับสิทธิ์ให้ผู้ใช้ www-data (php-fpm) เขียนไฟล์ใน storage/bootstrap/cache ได้
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/{cache,sessions,testing,views} storage/logs storage/fonts bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# หมายเหตุ: คอนเทนเนอร์นี้ยังคงรันเป็น root เพื่อให้ Supervisor ควบคุม Nginx (bind พอร์ต 80)
# และ PHP-FPM ได้ อย่างไรก็ตาม worker process ของทั้งสองบริการถูกกำหนดให้ลดสิทธิ์ลงเป็น
# www-data/nginx โดยอัตโนมัติผ่านค่าคอนฟิกเริ่มต้นของแต่ละโปรแกรม (www.conf และ nginx.conf)
EXPOSE 80

ENTRYPOINT ["entrypoint.sh"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
