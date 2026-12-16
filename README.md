# SEAWORK

منصة توظيف مبنية بـ PHP وMySQL.

## التشغيل المحلي

1. اضبط بيانات MySQL عبر متغيرات بيئة PHP أو ملف `config/local.php` المستبعد من Git؛ `.env.example` مرجع للأسماء ولا يُحمّل تلقائياً.
2. أنشئ قاعدة البيانات والجداول المطلوبة في بيئة MySQL.
3. شغّل خادم PHP من جذر المشروع: `php -S 127.0.0.1:8000`.
4. افتح `http://127.0.0.1:8000/main.php`.

## تسجيل الدخول باستخدام Google

يستخدم التطبيق OAuth 2.0/OpenID Connect ولا يستقبل كلمة مرور Google. إعداد بيانات OAuth وترحيل جدول الربط موضحان في [دليل Google OAuth](GOOGLE_OAUTH_SETUP_AR.md). لا تضع `GOOGLE_CLIENT_SECRET` أو كلمة مرور قاعدة البيانات في Git؛ على استضافة InfinityFree ضعهما في `config/local.php` غير المتتبع، ثم استورد ترحيل `database/migrations/20261216_google_oidc.sql` بعد أخذ نسخة احتياطية.

يجب توفير مجلد `uploads` بصلاحية كتابة في الاستضافة، واستخدام تخزين دائم للملفات في بيئة serverless.

## متطلبات الإنتاج

- PHP 8.1+ مع امتداد `mysqli`.
- MySQL/MariaDB.
- متغيرات البيئة الموجودة في `.env.example`.
- HTTPS، حماية CSRF، وتخزين ملفات دائم خارج نظام ملفات الوظيفة عند استخدام serverless.
