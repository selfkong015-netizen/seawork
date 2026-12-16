# إعداد تسجيل الدخول بحساب Google

## آلية الأمان

يستخدم SEAWORK تدفق OAuth 2.0 Authorization Code مع OpenID Connect وPKCE، ويطلب نطاقات `openid email profile` فقط. يُختار الحساب من صفحة Google عبر `prompt=select_account`. يتحقق الخادم من توقيع ID token بمفتاح Google العام ومن `issuer` و`audience` و`expiry` و`nonce` والبريد الموثّق. لا يُطلب من التطبيق ولا يُرسل إليه ولا يُخزّن أيٌّ من كلمات مرور Google أو access tokens أو ID tokens.

يربط التطبيق هوية Google بمعرّفها الثابت `sub`، لا بعنوان البريد وحده. لإنشاء مستخدم جديد يختار «المتابعة باستخدام Google». لربط حساب SEAWORK قائم: سجّل الدخول لذلك الحساب بالطريقة الحالية، ثم افتح `login.php` أثناء بقاء الجلسة مفتوحة واختر «ربط حساب Google بحساب SEAWORK الحالي». لا يُربط بريد Google تلقائياً بحساب محلي موجود؛ يجب إثبات ملكية الحساب المحلي أولاً.

## متطلبات إعداد Google Cloud

1. أنشئ OAuth Client من النوع **Web application** في Google Cloud Console.
2. سجّل أصل الموقع الرسمي ضمن Authorized JavaScript origins، مثلاً `https://seawork-team.freehosting.dev`.
3. سجّل رابط العودة حرفياً ضمن Authorized redirect URIs: `https://seawork-team.freehosting.dev/google_oauth.php` (استبدل اسم النطاق إذا كان عنوان الموقع الفعلي مختلفاً).
4. أكمل إعداد OAuth consent screen واختبر بحساب Google مخوّل. يجب أن يكون الموقع يعمل عبر HTTPS.

## إعداد InfinityFree

ضع القيم في `config/local.php` على الاستضافة، ولا ترفع هذا الملف إلى GitHub ولا ترسل سر العميل في المحادثات:

```php
<?php
return [
    'APP_URL' => 'https://seawork-team.freehosting.dev',
    'GOOGLE_CLIENT_ID' => 'CLIENT_ID_FROM_GOOGLE',
    'GOOGLE_CLIENT_SECRET' => 'CLIENT_SECRET_FROM_GOOGLE',
    // أضف هنا DB_HOST وDB_USERNAME وDB_PASSWORD وDB_DATABASE الحالية دون تغييرها.
];
```

خذ نسخة احتياطية أولاً، ثم استورد `database/migrations/20261216_google_oidc.sql` إلى قاعدة الموقع بواسطة phpMyAdmin. لا يحتوي الترحيل على بيانات حسابات أو تغييرات حذف.

## تحقق بعد الإعداد

- افتح `login.php?mode=login` و`login.php?mode=register` وتحقق من ظهور زر Google.
- اختبر مستخدم Google جديداً بعنوان غير موجود مسبقاً، ثم سجّل خروجه وأعد الدخول عبر اختيار الحساب.
- جرّب بريد Google يطابق حساب SEAWORK موجوداً غير مربوط؛ ينبغي رفض الربط التلقائي وتوجيه المستخدم لتسجيل الدخول المحلي وربط الحساب يدوياً.
- اختبر ربط حساب محلي بعد الدخول، ومنع ربط هوية Google نفسها بحساب محلي آخر.
- اختبر رفض `state`/`nonce` غير الصحيحين، وتأكد من وجود سجل هوية واحد لكل مزوّد ومستخدم.

إنشاء مستخدم عبر Google يملأ الاسم والبريد من ملف Google، ويضع الجنس `unspecified` والعمر `0` والسيرة الذاتية فارغة لأن Google لا يزوّد هذه البيانات؛ لا تُستخدم كلمة مرور Google مطلقاً. يجب مراجعة حقول الملف الشخصي لاحقاً إن كانت هناك حاجة إليها.

## مراجع Google الرسمية

- [Using OAuth 2.0 for Web Server Applications](https://developers.google.com/identity/protocols/oauth2/web-server)
- [OpenID Connect: Sign in with Google](https://developers.google.com/identity/openid-connect/openid-connect)
