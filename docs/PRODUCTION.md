# PRODUCTION — نشر كَلِّمنا Pro

## قائمة الفحص قبل النشر
1. `APP_ENV=production` و `APP_DEBUG=false` و `APP_KEY` متولّد على السيرفر.
2. `composer install --no-dev --optimize-autoloader`
3. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
4. `php artisan migrate --force`
5. `npm ci && npm run build` ونتيجة الـ build متخزنة في `public/build`.
6. `php artisan storage:link`
7. Redis شغال و `QUEUE_CONNECTION=redis` و `BROADCAST_CONNECTION=reverb`.
8. Horizon شغال كخدمة نظام (systemd أو supervisor)، مش في ترمينال مفتوح.
9. HorizonServiceProvider: بدّل شرط `local` بصلاحيات أدمن حقيقية قبل ما تفتح /horizon.
10. شهادة TLS: WebSocket في الإنتاج لازم wss مش ws، والـ Push API مش هيشتغل على http أصلًا.
11. VAPID keys حقيقية في .env (مش القيم الفاضية بتاعة التطوير).
12. راجع حدود الرفع (php.ini: upload_max_filesize و post_max_size) مع حد الـ 10MB بتاعنا.

## docker-compose.prod.yml
- ملف منفصل للإنتاج: من غير volumes بتاعة الكود، من غير Xdebug، وبخدمات worker و reverb منفصلة.
- شغّله: docker compose -f docker-compose.prod.yml up -d --build

## النسخ الاحتياطي
- قاعدة البيانات: mysqldump مجدول (cron) + تخزين خارج السيرفر.
- الملفات: لو S3 فهي خارجية أصلًا؛ لو محلي، rsync مجدول لـ storage/app.

## المراقبة
- Horizon dashboard للطوابير.
- failed_jobs: راجعها يوميًا في البداية (php artisan queue:failed).
- logs: storage/logs + log rotation على مستوى النظام.

## التراجع (Rollback)
- النشر بـ releases (كل نشرة في مجلد) عشان التراجع يبقى تبديل symlink.
- migrations لازم تكون قابلة للتراجع (down مكتوب — وعندنا كده في كل ملفات السلسلة).

## أسرار
- مفيش سر في الريبو: .env خارج git، و VAPID_PRIVATE_KEY و APP_KEY ومفاتيح قاعدة البيانات تتولد على السيرفر.
- GitHub: الريبو النهائي بيتدفع بحساب المستخدم (شخص تاني مسؤول عنه — مش جزء من الفيديوهات).
