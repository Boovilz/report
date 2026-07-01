#!/bin/bash
# ----------------------------------------------------------------------------
# docker/entrypoint.sh
#
# สคริปต์เริ่มต้นของทุกคอนเทนเนอร์ที่ใช้อิมเมจนี้ (php-fpm, queue worker, scheduler)
# ทำหน้าที่รอฐานข้อมูลพร้อมใช้งาน, รัน migration/cache เฉพาะเมื่อได้รับคำสั่งชัดเจน
# ผ่านตัวแปรแวดล้อม แล้วจึงส่งต่อการควบคุมไปยังคำสั่งจริงของคอนเทนเนอร์ (CMD)
#
# การแยกหน้าที่ด้วยตัวแปรแวดล้อมแทนการรัน migrate ในทุกคอนเทนเนอร์ ป้องกันปัญหา
# หลายคอนเทนเนอร์ (web + queue + scheduler) แข่งกันรัน migration พร้อมกันตอน deploy
# ----------------------------------------------------------------------------
set -e

# รอให้ฐานข้อมูล MySQL พร้อมรับการเชื่อมต่อก่อนดำเนินการขั้นตอนถัดไป (สูงสุด 60 วินาที)
if [ "${WAIT_FOR_DB:-true}" = "true" ]; then
    echo "[entrypoint] Waiting for database connection..."

    for i in $(seq 1 30); do
        if php artisan db:show > /dev/null 2>&1; then
            echo "[entrypoint] Database is ready."
            break
        fi

        if [ "$i" -eq 30 ]; then
            echo "[entrypoint] ERROR: Database did not become ready in time." >&2
            exit 1
        fi

        sleep 2
    done
fi

# รัน migration เฉพาะคอนเทนเนอร์ที่ตั้งค่า RUN_MIGRATIONS=true ไว้อย่างชัดเจน
# (ปกติคือคอนเทนเนอร์ app/web เท่านั้น เพื่อไม่ให้หลายคอนเทนเนอร์รันซ้ำกัน)
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "[entrypoint] Running database migrations..."
    php artisan migrate --force
fi

# แคช config/route/view/event เพื่อประสิทธิภาพสูงสุดในสภาพแวดล้อม production
if [ "${RUN_OPTIMIZE:-false}" = "true" ]; then
    echo "[entrypoint] Caching configuration, routes, views, and events..."
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    php artisan event:cache
fi

# สร้าง symbolic link storage/app/public -> public/storage หากยังไม่มี
if [ "${RUN_MIGRATIONS:-false}" = "true" ] && [ ! -L /var/www/html/public/storage ]; then
    echo "[entrypoint] Linking public storage..."
    php artisan storage:link
fi

echo "[entrypoint] Starting: $*"
exec "$@"
