<?php
require_once __DIR__ . '/config/config.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>السياسات والمساعدة | SEAWORK</title>
    <meta name="robots" content="noindex, follow">
    <link rel="stylesheet" href="/frontend/css/job.css?v=2.1">
    <style>
        .policy-page{max-width:900px;margin:32px auto;padding:0 16px;color:#26364a;line-height:1.85}
        .policy-page section{background:#fff;border:1px solid #d8e0ea;border-radius:14px;padding:22px;margin:18px 0;scroll-margin-top:90px}
        .policy-page h1,.policy-page h2{color:#173b62}
        .draft-note{padding:12px 16px;background:#fff7df;border:1px solid #edc86b;border-radius:10px;color:#664d03}
        .policy-page a{color:#0759a6}
        body:not(.light-mode) .policy-page{color:#e2e8f0}
        body:not(.light-mode) .policy-page section{background:#111c33;border-color:#334155}
        body:not(.light-mode) .policy-page h1,body:not(.light-mode) .policy-page h2{color:#7dd3fc}
    </style>
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
<main class="policy-page">
    <h1>السياسات والمساعدة</h1>
    <p class="draft-note"><strong>مسودة معاينة:</strong> هذه النصوص أولية للمراجعة الداخلية وليست اعتماداً نهائياً لشروط قانونية. راجعها واعتمدها قبل إتاحتها على موقع الإنتاج.</p>
    <section id="privacy">
        <h2>سياسة الخصوصية</h2>
        <p>تستخدم المنصة البيانات التي يقدمها المستخدم لتشغيل الحساب، عرض طلبات التوظيف، وتمكين التواصل المرتبط بالوظائف. لا ترفع مستندات تحتوي بيانات لا ترغب بمشاركتها، واستخدم السيرة الذاتية المخصصة للتقديم المهني.</p>
        <p>يمكن للمستخدم مراجعة بيانات حسابه أو طلب المساعدة بشأنها عبر <a href="mailto:selfkong015@gmail.com?subject=استفسار%20حول%20الخصوصية">البريد المخصص للتواصل</a>. يجب على إدارة المنصة اعتماد مدد الاحتفاظ وآلية حذف البيانات قبل نشر هذه السياسة.</p>
    </section>
    <section id="terms">
        <h2>شروط الاستخدام</h2>
        <p>استخدم المنصة بمعلومات صحيحة، واحترم حقوق الآخرين، ولا ترفع ملفات ضارة أو محتوى لا تملك حق مشاركته. يراجع المستخدم تفاصيل الوظيفة وجهة العمل مباشرة قبل اتخاذ قرار مهني أو مالي.</p>
        <p>ينبغي لإدارة المنصة تحديد آلية التحقق من الجهات، حدود مسؤولية الخدمة، والرسوم إن وجدت، ثم اعتماد الصياغة النهائية قبل النشر.</p>
    </section>
    <section id="help">
        <h2>مركز المساعدة</h2>
        <p>للمساعدة في الدخول أو التقديم أو تحديث الحساب، اكتب إلى <a href="mailto:selfkong015@gmail.com?subject=طلب%20مساعدة%20SEAWORK">selfkong015@gmail.com</a> مع ذكر الصفحة والخطوة التي واجهت فيها المشكلة، ولا ترسل كلمة المرور.</p>
    </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
