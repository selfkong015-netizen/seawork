<?php

session_start();
include 'config/config.php';

/* =========================================================
   آخر نتيجة طلب توظيف للمستخدم
   ========================================================= */
$application_status = null;
$application_job = null;

if (isset($_SESSION['user_id'])) {

    $user_id = (int)$_SESSION['user_id'];

    $stmt = $conn->prepare(
        "SELECT a.status, j.job_title
         FROM iapplications AS a
         INNER JOIN ijobs AS j ON j.job_id = a.job_id
         WHERE a.user_id = ?
         ORDER BY a.app_id DESC
         LIMIT 1"
    );

    if ($stmt) {
        $stmt->bind_param('i', $user_id);

        if ($stmt->execute()) {
            $stmt->store_result();
            $application_job='';
            $application_status='';

            if ($stmt->num_rows === 1) {
                $stmt->bind_result($application_status,$application_job);
                $stmt->fetch();
            }
        }

        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1200, initial-scale=1.0">
    <title>seawork</title>

    <link rel="stylesheet" type="text/css" href="/jops/frontend/css/job.css">

    <style>
        .application-result { width:90%; max-width:900px; margin:25px auto; padding:25px; border-radius:15px; text-align:center; box-sizing:border-box; animation:resultAppear .5s ease; }
        .application-result h2 { margin:8px 0 12px; font-size:26px; }
        .application-result p { font-size:17px; line-height:1.8; margin:7px 0; }
        .application-result strong { font-weight:bold; }
        .result-icon { font-size:45px; margin-bottom:5px; }
        .accepted { background:#e8f8ee; border:2px solid #2ecc71; color:#176b36; }
        .rejected { background:#fff4e5; border:2px solid #f39c12; color:#754c00; }
        .pending { background:#eef6ff; border:2px solid #4db8ff; color:#155b87; }
        @keyframes resultAppear { from{opacity:0;transform:translateY(-15px)} to{opacity:1;transform:translateY(0)} }
        @media (max-width:600px) { .application-result{width:94%;padding:18px} .application-result h2{font-size:21px} .application-result p{font-size:15px} }
        
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<?php if ($application_status === 'accepted'): ?>
    <div class="application-result accepted">
        <div class="result-icon">🎉</div>
        <h2>مبارك! تم قبولك</h2>
        <p>تم قبول طلبك في وظيفة: <strong><?= htmlspecialchars($application_job, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <p>نتمنى لك التوفيق والنجاح في مسيرتك المهنية.</p>
    </div>
<?php elseif ($application_status === 'rejected'): ?>
    <div class="application-result rejected">
        <div class="result-icon">💪</div>
        <h2>لا تيأس!</h2>
        <p>لم يتم قبول طلبك في وظيفة: <strong><?= htmlspecialchars($application_job, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <p>حاول مرة أخرى، فهناك فرص أخرى بانتظارك. استمر في التقدم وستصل إلى فرصتك بإذن الله.</p>
    </div>
<?php elseif ($application_status === 'pending'): ?>
    <div class="application-result pending">
        <div class="result-icon">⏳</div>
        <h2>طلبك قيد المراجعة</h2>
        <p>طلبك في وظيفة <strong><?= htmlspecialchars($application_job, ENT_QUOTES, 'UTF-8') ?></strong> وصل إلى إدارة الموقع.</p>
        <p>سيظهر قرار المدير هنا بعد المراجعة.</p>
    </div>
<?php endif; ?>

<main>

    <section class="hero">
        <h1>ابحث عن وظيفتك المثالية</h1>
        <p>انضم إلى أكبر منصة للتوظيف واستكشف آلاف الوظائف في مختلف التخصصات والشركات.</p>
        <button onclick="window.location.href='info.jobs.php';">تصفح الوظائف</button>
    </section>

    <section class="statistics">
        <div class="box"><h2>5000+</h2><p>وظيفة متاحة</p></div>
        <div class="box"><h2>250+</h2><p>شركة</p></div>
        <div class="box"><h2>12000+</h2><p>مستخدم</p></div>
        <div class="box"><h2>300+</h2><p>وظيفة جديدة أسبوعياً</p></div>
    </section>

    <section class="categories">
        <h2>التخصصات الأكثر طلباً</h2>
        <div class="cards">
            <div class="card">💻 تطوير الويب</div>
            <div class="card">📱 تطوير التطبيقات</div>
            <div class="card">🖥 الأمن السيبراني</div>
            <div class="card">🤖 الذكاء الاصطناعي</div>
            <div class="card">🎨 التصميم الجرافيكي</div>
            <div class="card">📊 المحاسبة</div>
            <div class="card">⚙ الهندسة</div>
            <div class="card">🏥 الطب</div>
        </div>
    </section>

    <section class="jobs">
        <h2>أحدث الوظائف</h2>

        <div class="job">
            <h3>مطور مواقع ويب</h3>
            <p>شركة المستقبل</p>
            <p>الراتب: 1200$</p>
            <button onclick="window.location.href='info.jobs.php';">عرض التفاصيل</button>
        </div>

        <div class="job">
            <h3>مصمم جرافيك</h3>
            <p>شركة الإبداع</p>
            <p>الراتب: 900$</p>
            <button onclick="window.location.href='info.jobs.php';">عرض التفاصيل</button>
        </div>

        <div class="job">
            <h3>محاسب</h3>
            <p>شركة الخليج</p>
            <p>الراتب: 1000$</p>
            <button onclick="window.location.href='info.jobs.php';">عرض التفاصيل</button>
        </div>
    </section>

    <?php if (!empty($latest_posts)): ?>
    <section class="latest-articles" style="padding:35px 20px; background:rgba(24, 38, 65, 0.95); margin:30px auto; border-radius:16px; border:1px solid rgba(77, 184, 255, 0.25); max-width:1150px; width:92%;">
        <h2 style="text-align:center; color:#00c6ff; font-size:26px; margin-bottom:25px;">🎬 أحدث المقالات والفيديوهات المنشورة</h2>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:22px;">
            <?php foreach ($latest_posts as $post): ?>
                <?php
                $p_img = !empty($post['image']) ? attachment_url($post['image']) : '';
                $p_video = !empty($post['youtube_url']) ? get_youtube_embed_url($post['youtube_url']) : '';
                ?>
                <div style="background:#111c33; padding:20px; border-radius:12px; border:1px solid rgba(255,255,255,0.1); display:flex; flex-direction:column; justify-content:space-between; box-shadow:0 6px 20px rgba(0,0,0,0.3);">
                    <div>
                        <h3 style="color:#4db8ff; font-size:18px; margin-top:0; margin-bottom:10px; border-bottom:1px solid rgba(77,184,255,0.2); padding-bottom:8px;">
                            <?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <p style="color:#cbd5e1; font-size:14px; line-height:1.6; max-height:80px; overflow:hidden;">
                            <?= htmlspecialchars(mb_strimwidth($post['content'], 0, 140, '...'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>

                    <?php if ($p_video): ?>
                        <div style="position:relative; padding-bottom:56.25%; height:0; overflow:hidden; border-radius:8px; margin:12px 0; background:#000;">
                            <iframe src="<?= htmlspecialchars($p_video, ENT_QUOTES, 'UTF-8') ?>" frameborder="0" allowfullscreen style="position:absolute; top:0; left:0; width:100%; height:100%;"></iframe>
                        </div>
                    <?php elseif ($p_img): ?>
                        <div style="margin:12px 0; text-align:center;">
                            <img src="<?= htmlspecialchars($p_img, ENT_QUOTES, 'UTF-8') ?>" alt="صورة المقال" style="width:100%; height:160px; object-fit:cover; border-radius:8px; border:1px solid rgba(77,184,255,0.3);">
                        </div>
                    <?php endif; ?>

                    <div style="margin-top:12px; display:flex; justify-content:space-between; align-items:center; border-top:1px solid rgba(255,255,255,0.08); padding-top:10px;">
                        <span style="color:#94a3b8; font-size:12px;">✍️ <?= htmlspecialchars($post['author'] ?? 'مدير النظام', ENT_QUOTES, 'UTF-8') ?></span>
                        <a href="show.php" style="color:#00c6ff; text-decoration:none; font-weight:bold; font-size:13px;">اقرأ المزيد ➔</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="features">
        <h2>لماذا تختار SEAWORK ؟</h2>
        <div class="cards">
            <div class="card"><h3>✔ وظائف محدثة</h3><p>إضافة وظائف جديدة بشكل يومي.</p></div>
            <div class="card"><h3>✔ شركات موثوقة</h3><p>نتعاون مع أفضل الشركات.</p></div>
            <div class="card"><h3>✔ بحث سريع</h3><p>اعثر على الوظيفة المناسبة بسهولة.</p></div>
        </div>
    </section>

    <section class="steps">
        <h2>كيف تبدأ؟</h2>
        <div class="cards">
            <div class="card"><h3>1</h3><p>إنشاء حساب</p></div>
            <div class="card"><h3>2</h3><p>إضافة السيرة الذاتية</p></div>
            <div class="card"><h3>3</h3><p>البحث عن وظيفة</p></div>
            <div class="card"><h3>4</h3><p>إرسال طلب التوظيف</p></div>
        </div>
    </section>

    <section class="reviews">
        <h2>آراء المستخدمين</h2>
        <div class="cards">
            <div class="card">
                <p>⭐⭐⭐⭐⭐</p>
                <p>حصلت على وظيفة خلال أسبوع واحد بفضل موقع SEAWORK.</p>
                <h4 style="color:#4db8ff; margin-top:8px;">أحمد</h4>
            </div>
            <div class="card">
                <p>⭐⭐⭐⭐⭐</p>
                <p>موقع رائع وسهل الاستخدام وأنصح به الجميع.</p>
                <h4 style="color:#4db8ff; margin-top:8px;">محمد</h4>
            </div>
        </div>
    </section>

    <section class="register">
        <h2>ابدأ مستقبلك المهني الآن</h2>
        <p>أنشئ حساباً مجاناً وابدأ البحث عن الوظيفة المناسبة.</p>
        <button onclick="window.location.href='login.php';">إنشاء حساب</button>
    </section>

</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>

<?php $conn->close(); ?>
