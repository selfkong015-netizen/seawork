<?php

session_start();
include 'config/config.php';

/* =========================================================
   دوال مساعدة للصور وفيديوهات يوتيوب
   ========================================================= */
if (!function_exists('get_youtube_embed_url')) {
    function get_youtube_embed_url($url): string {
        $url = trim((string)$url);
        if ($url === '') return '';
        if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=|shorts\/))([\w-]{11})/', $url, $matches)) {
            return 'https://www.youtube.com/embed/' . $matches[1];
        }
        return '';
    }
}

if (!function_exists('attachment_url')) {
    function attachment_url($value): string {
        $value = trim((string)$value);
        if ($value === '') return '';
        if (strpos($value, 'http://') === 0 || strpos($value, 'https://') === 0) return $value;
        $value = str_replace('\\', '/', $value);
        $value = ltrim($value, '/');
        if (strpos($value, 'uploads/') === 0) return $value;
        return 'uploads/' . $value;
    }
}

/* =========================================================
   تأكيد وجود جدول iposts للمقالات
   ========================================================= */
if (isset($conn) && $conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS iposts (
        post_id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        content TEXT NOT NULL,
        author VARCHAR(100) DEFAULT 'مدير النظام',
        image VARCHAR(255) DEFAULT NULL,
        youtube_url VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $conn->query("CREATE TABLE IF NOT EXISTS iannouncements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) DEFAULT '',
        content TEXT NOT NULL,
        badge_text VARCHAR(100) DEFAULT '',
        bg_color VARCHAR(50) DEFAULT '#ffffff',
        text_color VARCHAR(50) DEFAULT '#1e293b',
        button_text VARCHAR(100) DEFAULT '',
        button_url VARCHAR(255) DEFAULT '',
        is_active TINYINT(1) DEFAULT 1,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}

/* =========================================================
   جلب لافتة الإعلانات والتنبيهات النشطة
   ========================================================= */
$announcement = null;
if (isset($conn) && $conn) {
    $ann_res = $conn->query("SELECT * FROM iannouncements WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
    if ($ann_res && $ann_res->num_rows > 0) {
        $announcement = $ann_res->fetch_assoc();
    }
}

/* =========================================================
   سجل طلبات التوظيف للمستخدم
   ========================================================= */
$application_history = [];

if (isset($_SESSION['user_id'])) {

    $user_id = (int)$_SESSION['user_id'];

    $stmt = $conn->prepare(
        "SELECT a.status, a.manager_notes, j.job_title, a.app_id
         FROM iapplications AS a
         INNER JOIN ijobs AS j ON j.job_id = a.job_id
         WHERE a.user_id = ?
         ORDER BY a.app_id DESC"
    );

    if ($stmt) {
        $stmt->bind_param('i', $user_id);

        if ($stmt->execute()) {
            $stmt->store_result();
            $status = $notes = $job_title = '';
            $application_id = 0;
            $stmt->bind_result($status, $notes, $job_title, $application_id);
            while ($stmt->fetch()) {
                $application_history[] = [
                    'status' => (string)$status,
                    'notes' => (string)$notes,
                    'job_title' => (string)$job_title,
                    'app_id' => (int)$application_id,
                ];
            }
        }

        $stmt->close();
    }
}

/* =========================================================
   جلب أحدث الوظائف من قاعدة البيانات (صفحة الوظائف)
   ========================================================= */
$latest_jobs = [];
$jobs_res = $conn->query(
    "SELECT j.job_id, j.job_title, j.company_name, j.salary, j.location
     FROM ijobs AS j
     ORDER BY j.job_id DESC
     LIMIT 6"
);
if ($jobs_res) {
    while ($row = $jobs_res->fetch_assoc()) {
        $latest_jobs[] = $row;
    }
    $jobs_res->free();
}

/* =========================================================
   جلب أحدث المقالات والفيديوهات المحددة للإظهار بالرئيسية
   ========================================================= */
$latest_posts = [];
$posts_res = $conn->query("SELECT * FROM iposts WHERE (is_visible = 1 OR is_visible IS NULL) ORDER BY post_id DESC");
if ($posts_res) {
    while ($row = $posts_res->fetch_assoc()) {
        $latest_posts[] = $row;
    }
    $posts_res->free();
}

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEAWORK - منصة التوظيف والأعمال الأولى</title>

    <!-- وسوم الـ SEO للظهور في محركات البحث -->
    <meta name="description" content="منصة SEAWORK هي البوابة الأولى للتوظيف وربط الكفاءات والباحثين عن العمل بأفضل الشركات والمؤسسات التجارية. استكشف الوظائف المتاحة واستلم العروض فوراً.">
    <meta name="keywords" content="وظائف, توظيف, شركات, عمل عن بعد, سير ذاتية, فرص عمل, SEAWORK, منتدى الأعمال">
    <meta name="author" content="SEAWORK Team">
    <meta name="robots" content="index, follow">

    <!-- وسوم مشاركة وسائل التواصل الاجتماعي (Open Graph / Twitter) -->
    <meta property="og:title" content="SEAWORK - منصة التوظيف وسوق الأعمال الأولى">
    <meta property="og:description" content="البوابة الأولى للتوظيف وربط الكفاءات بأفضل الشركات والمؤسسات التجارية. استكشف الوظائف واستلم العروض فوراً.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://seawork.net/main.php">
    <meta property="og:site_name" content="SEAWORK">
    <meta property="og:locale" content="ar_AR">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="SEAWORK - منصة التوظيف وسوق الأعمال الأولى">
    <meta name="twitter:description" content="البوابة الأولى للتوظيف وربط الكفاءات بأفضل الشركات.">

    <!-- بيانات Schema.org JSON-LD المهيكلة لظهور الموقع في أوائل محركات البحث Google -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@graph": [
        {
          "@type": "WebSite",
          "@id": "https://seawork.net/#website",
          "url": "https://seawork.net/main.php",
          "name": "SEAWORK",
          "description": "منصة SEAWORK هي البوابة الرقمية الأولى للتوظيف وربط الكفاءات والباحثين عن العمل بأفضل الشركات والمؤسسات التجارية في المنطقة.",
          "inLanguage": "ar",
          "potentialAction": {
            "@type": "SearchAction",
            "target": "https://seawork.net/info.jobs.php?search={search_term_string}",
            "query-input": "required name=search_term_string"
          }
        },
        {
          "@type": "Organization",
          "@id": "https://seawork.net/#organization",
          "name": "SEAWORK",
          "url": "https://seawork.net/main.php",
          "contactPoint": {
            "@type": "ContactPoint",
            "telephone": "+967-774316070",
            "contactType": "customer service",
            "areaServed": ["YE", "SA", "AE", "EG", "Worldwide"],
            "availableLanguage": ["Arabic", "English"]
          }
        }
      ]
    }
    </script>

    <!-- وسوم تطبيق الهاتف الذكي PWA -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#00c6ff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SEAWORK">
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then(reg => console.log('Service Worker Registered'))
                    .catch(err => console.log('Service Worker error', err));
            });
        }
    </script>

    <link rel="stylesheet" type="text/css" href="/frontend/css/job.css?v=2.1">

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
        @keyframes stripSlideDown { from{opacity:0;transform:translateY(-8px)} to{opacity:1;transform:translateY(0)} }
        .post-strip-item:hover .post-strip-header { background: rgba(26, 44, 76, 0.95) !important; }
        @media (max-width:600px) { .application-result{width:94%;padding:18px} .application-result h2{font-size:21px} .application-result p{font-size:15px} }
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<?php if ($application_history): ?>
    <section class="application-history" aria-labelledby="applicationHistoryTitle">
        <h2 id="applicationHistoryTitle">سجل طلباتك</h2>
        <?php foreach ($application_history as $application):
            $status_class = in_array($application['status'], ['accepted', 'rejected', 'pending'], true) ? $application['status'] : 'pending';
            $status_label = ['accepted' => 'مقبول', 'rejected' => 'غير مقبول', 'pending' => 'قيد المراجعة'][$status_class];
        ?>
            <article class="application-result <?= htmlspecialchars($status_class, ENT_QUOTES, 'UTF-8') ?>">
                <h3><?= htmlspecialchars($application['job_title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p>رقم الطلب <?= (int)$application['app_id'] ?> · الحالة: <strong><?= $status_label ?></strong></p>
                <?php if ($application['status'] === 'accepted' && $application['notes'] !== ''): ?>
                    <div class="manager-notes-card"><strong>ملاحظات جهة العمل</strong><p><?= nl2br(htmlspecialchars($application['notes'], ENT_QUOTES, 'UTF-8')) ?></p></div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php if ($announcement && !empty($announcement['content'])): ?>
    <!-- لافتة إعلانات ونشرات خفيفة بيضاء ناصعة (محاكاة حقيقية) -->
    <div id="siteAnnouncementBanner" style="width: 90%; max-width: 1100px; margin: 20px auto 10px; background: <?= htmlspecialchars($announcement['bg_color'] ?? '#ffffff', ENT_QUOTES, 'UTF-8') ?>; color: <?= htmlspecialchars($announcement['text_color'] ?? '#1e293b', ENT_QUOTES, 'UTF-8') ?>; border-radius: 12px; padding: 18px 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.12); border-right: 5px solid #00c6ff; display: flex; justify-content: space-between; align-items: center; gap: 15px; flex-wrap: wrap; transition: all 0.3s ease; position: relative;">
        <div style="flex: 1; min-width: 260px;">
            <?php if (!empty($announcement['badge_text'])): ?>
                <span style="display: inline-block; background: #e0f2fe; color: #0284c7; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: bold; margin-bottom: 8px;">
                    <?= htmlspecialchars($announcement['badge_text'], ENT_QUOTES, 'UTF-8') ?>
                </span>
            <?php endif; ?>
            <?php if (!empty($announcement['title'])): ?>
                <h3 style="margin: 4px 0 6px; font-size: 18px; color: <?= htmlspecialchars($announcement['text_color'] ?? '#1e293b', ENT_QUOTES, 'UTF-8') ?>; font-weight: bold;">
                    <?= htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8') ?>
                </h3>
            <?php endif; ?>
            <div style="font-size: 15px; line-height: 1.6; color: inherit;">
                <?= nl2br(htmlspecialchars($announcement['content'], ENT_QUOTES, 'UTF-8')) ?>
            </div>
        </div>
        <?php if (!empty($announcement['button_text']) && !empty($announcement['button_url'])): ?>
            <div>
                <a href="<?= htmlspecialchars($announcement['button_url'], ENT_QUOTES, 'UTF-8') ?>" style="display: inline-block; background: linear-gradient(90deg, #00c6ff, #0072ff); color: #fff; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: bold; font-size: 14px; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'">
                    <?= htmlspecialchars($announcement['button_text'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        <?php endif; ?>
        <button type="button" onclick="document.getElementById('siteAnnouncementBanner').style.display='none'" style="position: absolute; left: 10px; top: 10px; background: transparent; border: 0; font-size: 18px; color: #94a3b8; cursor: pointer; line-height: 1;" title="إغلاق">✕</button>
    </div>
<?php endif; ?>

<main>

    <!-- =========================
         قسم الهيرو الرئيسي المتقدم
         ========================= -->
    <section class="hero">
        <div class="hero-heading-grid">
            <div class="hero-copy">
                <div class="hero-badge">🚀 المنصة الأولى الموثوقة للتوظيف والأعمال</div>
                <h1>ابحث عن <span class="gradient-text">وظيفتك المثالية</span> بكل سهولة</h1>
                <p>انضم إلى أكبر منصة توظيف تفاعلية واستكشف آلاف الفرص الوظيفية المتاحة في كبرى الشركات.</p>
            </div>
            <div class="experience-hero-visual" aria-hidden="true">
                <img src="/frontend/images/professional-motion.svg" alt="" width="640" height="520" decoding="async">
            </div>
        </div>

        <!-- ماكنة مساعد التوظيف بالذكاء الاصطناعي (بلورال الذكي) -->
        <div class="plural-ai-widget">
            <div class="plural-ai-header">
                <div class="plural-ai-avatar">
                    <span class="bot-icon">🤖</span>
                    <span class="online-dot"></span>
                </div>
                <div class="plural-ai-title">
                    <h3>بلورال الذكي <span class="ai-badge">AI Assistant</span></h3>
                    <p>مساعد التوظيف الذكي لمنصة SEAWORK • متصل ومستعد لرشدك</p>
                </div>
            </div>

            <div class="plural-ai-chat-body" id="pluralChatBox">
                <div class="plural-msg ai">
                    <div class="msg-icon">🤖</div>
                    <div class="msg-text">
                        أهلاً بك! أنا <strong>بلورال الذكي</strong>، مستشارك الذكي للتوظيف والارتقاء بمهاراتك. يمكنك سؤالي عن أي شيء يتعلق الوظائف، كتابة السيرة الذاتية، المقابلات الشخصية، أو إجراء الاختبارات العملية!
                    </div>
                </div>
            </div>

            <div class="plural-quick-chips">
                <button type="button" onclick="askPlural('كيف استعد لمقابلة العمل بطريقة احترافية؟')">💡 استعداد المقابلة</button>
                <button type="button" onclick="askPlural('ما هي المهارات والأعمال الأكثر طلباً في سوق العمل حالياً؟')">🔥 المهارات الأكثر طلباً</button>
                <button type="button" onclick="askPlural('كيف اقوم بإجراء الاختبارات العملية واضافة نتائجها لملفي الشخصي؟')">🧪 الاختبارات العملية</button>
                <button type="button" onclick="askPlural('كيف اصنع سيرة ذاتية ممتازة تزيد فرصة قبولي؟')">📄 كتابة السيرة الذاتية</button>
            </div>

            <form onsubmit="handlePluralSubmit(event)" class="plural-input-wrap">
                <input type="text" id="pluralInput" placeholder="اسأل بلورال الذكي أي سؤال عن التوظيف والمهارات..." required autocomplete="off">
                <button type="submit" class="plural-send-btn">
                    <span>إرسال</span> <span>🚀</span>
                </button>
            </form>
        </div>

        <div class="hero-popular-searches">
            <span>🔥 الأكثر بحثاً:</span>
            <a href="info.jobs.php?search=تطوير+الويب">تطوير الويب</a>
            <a href="info.jobs.php?search=تصميم">تصميم</a>
            <a href="info.jobs.php?search=محاسبة">محاسبة</a>
            <a href="info.jobs.php?search=ذكاء+اصطناعي">ذكاء اصطناعي</a>
        </div>
    </section>

    <!-- =========================
         قسم الإحصائيات والأرقام
         ========================= -->
    <section class="statistics">
        <div class="box">
            <div class="stat-icon">💼</div>
            <h2>5000+</h2>
            <p>وظيفة متاحة</p>
        </div>
        <div class="box">
            <div class="stat-icon">🏢</div>
            <h2>250+</h2>
            <p>شركة موثوقة</p>
        </div>
        <div class="box">
            <div class="stat-icon">👥</div>
            <h2>12000+</h2>
            <p>مستخدم نشط</p>
        </div>
        <div class="box">
            <div class="stat-icon">🚀</div>
            <h2>300+</h2>
            <p>وظيفة جديدة أسبوعياً</p>
        </div>
    </section>

    <!-- =========================
         قسم التخصصات الأكثر طلباً
         ========================= -->
    <section class="categories-container">
        <div class="section-title-wrap">
            <h2 style="font-size:28px; color:#00c6ff; font-weight:800; text-align:center; margin-bottom:6px;">🎯 التخصصات الأكثر طلباً</h2>
            <p class="section-subtitle" style="text-align:center;">اختر المجالات الأكثر نمواً واكتشف الوظائف المتاحة بها</p>
        </div>
        <div class="cards">
            <a href="info.jobs.php?search=تطوير+الويب" class="category-card">
                <div class="cat-icon">💻</div>
                <div class="cat-name">تطوير الويب</div>
                <div class="cat-count">120+ وظيفة</div>
            </a>
            <a href="info.jobs.php?search=تطوير+التطبيقات" class="category-card">
                <div class="cat-icon">📱</div>
                <div class="cat-name">تطوير التطبيقات</div>
                <div class="cat-count">95+ وظيفة</div>
            </a>
            <a href="info.jobs.php?search=الأمن+السيبراني" class="category-card">
                <div class="cat-icon">🖥</div>
                <div class="cat-name">الأمن السيبراني</div>
                <div class="cat-count">45+ وظيفة</div>
            </a>
            <a href="info.jobs.php?search=الذكاء+الاصطناعي" class="category-card">
                <div class="cat-icon">🤖</div>
                <div class="cat-name">الذكاء الاصطناعي</div>
                <div class="cat-count">60+ وظيفة</div>
            </a>
            <a href="info.jobs.php?search=التصميم" class="category-card">
                <div class="cat-icon">🎨</div>
                <div class="cat-name">التصميم الجرافيكي</div>
                <div class="cat-count">80+ وظيفة</div>
            </a>
            <a href="info.jobs.php?search=المحاسبة" class="category-card">
                <div class="cat-icon">📊</div>
                <div class="cat-name">المحاسبة والمالية</div>
                <div class="cat-count">110+ وظيفة</div>
            </a>
            <a href="info.jobs.php?search=الهندسة" class="category-card">
                <div class="cat-icon">⚙</div>
                <div class="cat-name">الهندسة والتقنية</div>
                <div class="cat-count">75+ وظيفة</div>
            </a>
            <a href="info.jobs.php?search=الطب" class="category-card">
                <div class="cat-icon">🏥</div>
                <div class="cat-name">الرعاية الصحية</div>
                <div class="cat-count">30+ وظيفة</div>
            </a>
        </div>
    </section>

    <!-- =========================
         قسم أحدث الوظائف (صفوف أفقية شبكية متجاوبة)
         ========================= -->
    <section class="jobs">
        <div class="section-title-wrap">
            <h2>🔥 أحدث الوظائف الشاغرة</h2>
            <p class="section-subtitle">استكشف أحدث الفرص المتاحة في مختلف المجالات وقدم طلبك مباشرة</p>
        </div>

        <!-- أزرار التصفية السريعة -->
        <div class="quick-filters">
            <button class="filter-btn active" onclick="filterJobs('all', this)">الكل</button>
            <button class="filter-btn" onclick="filterJobs('tech', this)">💻 تكنولوجيا وتطوير</button>
            <button class="filter-btn" onclick="filterJobs('design', this)">🎨 تصميم وإبداع</button>
            <button class="filter-btn" onclick="filterJobs('management', this)">📊 إدارة ومحاسبة</button>
        </div>

        <?php if (!empty($latest_jobs)): ?>
            <!-- حاوية شبكية مرتبة في صفوف أفقية متناسقة -->
            <div class="jobs-grid" id="jobsGridContainer">
                <?php foreach ($latest_jobs as $job): ?>
                    <?php 
                        $title_lower = mb_strtolower($job['job_title']);
                        $cat_tag = 'other';
                        if (str_contains($title_lower, 'ويب') || str_contains($title_lower, 'مبرمج') || str_contains($title_lower, 'تطبيق') || str_contains($title_lower, 'ذكاء') || str_contains($title_lower, 'أمن') || str_contains($title_lower, 'تطوير') || str_contains($title_lower, 'برمجة')) {
                            $cat_tag = 'tech';
                        } elseif (str_contains($title_lower, 'تصميم') || str_contains($title_lower, 'جرافيك') || str_contains($title_lower, 'فيديو') || str_contains($title_lower, 'واجهات')) {
                            $cat_tag = 'design';
                        } elseif (str_contains($title_lower, 'محاسب') || str_contains($title_lower, 'إدار') || str_contains($title_lower, 'تسويق') || str_contains($title_lower, 'مبيعات') || str_contains($title_lower, 'مالي')) {
                            $cat_tag = 'management';
                        }
                    ?>
                    <div class="job-card-modern" data-category="<?= $cat_tag ?>">
                        <div>
                            <span class="job-badge-new">⚡ جديد</span>
                            <div class="job-icon-header">💼</div>
                            <h3 class="job-title"><?= htmlspecialchars($job['job_title'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <div class="job-company">🏢 <?= htmlspecialchars($job['company_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            
                            <div class="job-details-tags">
                                <?php if (!empty($job['salary'])): ?>
                                    <span class="job-tag salary">💵 <?= htmlspecialchars($job['salary'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                                <?php if (!empty($job['location'])): ?>
                                    <span class="job-tag location">📍 <?= htmlspecialchars($job['location'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <a href="info.jobs.php?search=<?= urlencode($job['job_title']) ?>" class="btn-job-apply">
                            عرض التفاصيل والتقديم ➔
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            <p id="jobFilterEmpty" style="display:none; text-align:center; color:#94a3b8; margin:20px auto;">لا توجد وظائف ضمن هذا التصنيف حالياً.</p>

            <div style="text-align:center; margin-top: 35px;">
                <a href="info.jobs.php" class="btn-view-all-jobs">تصفح جميع الوظائف المتاحة 🚀</a>
            </div>
        <?php else: ?>
            <p style="text-align:center; color:#94a3b8; font-size:16px; margin:25px auto; width:100%;">لا توجد وظائف مسجلة حالياً.</p>
        <?php endif; ?>
    </section>

    <!-- =========================
         المقالات والفيديوهات المنشورة (أشرطة أفقية قابلة للتمدد)
         ========================= -->
    <?php if (!empty($latest_posts)): ?>
    <section class="latest-articles" style="padding:35px 20px; background:rgba(24, 38, 65, 0.95); margin:35px auto; border-radius:16px; border:1px solid rgba(77, 184, 255, 0.25); max-width:1150px; width:92%; box-shadow: 0 10px 30px rgba(0,0,0,0.4);">
        <div style="text-align:center; margin-bottom:25px; border-bottom:2px dashed rgba(77,184,255,0.3); padding-bottom:14px;">
            <h2 style="color:#00c6ff; font-size:26px; margin:0 0 6px;">
                📝 أحدث المقالات والفيديوهات المنشورة
            </h2>
            <p style="color:#94a3b8; font-size:14px; margin:0;">اضغط على أي شريط لعرض كامل المحتوى والتفاصيل</p>
        </div>

        <div class="posts-strip-container" style="display:flex; flex-direction:column; gap:12px;">
            <?php foreach ($latest_posts as $idx => $post): ?>
                <?php
                $pid = (int)($post['post_id'] ?? $idx);
                $p_img = !empty($post['image']) ? attachment_url($post['image']) : '';
                $p_video = !empty($post['youtube_url']) ? get_youtube_embed_url($post['youtube_url']) : '';
                $has_media = !empty($p_video) ? '🎥 فيديو' : (!empty($p_img) ? '🖼️ صورة' : '📰 مقال');
                ?>
                <div class="post-strip-item" id="post-strip-<?= $pid ?>" style="background:#111c33; border:1px solid rgba(77, 184, 255, 0.2); border-radius:12px; overflow:hidden; transition:border-color 0.3s ease; box-shadow:0 4px 15px rgba(0,0,0,0.25);">
                    <!-- رأس الشريط القابل للنقر -->
                    <div class="post-strip-header" onclick="togglePostStrip(<?= $pid ?>)" style="padding:16px 20px; display:flex; justify-content:space-between; align-items:center; cursor:pointer; gap:15px; user-select:none; background:rgba(17, 28, 51, 0.9); transition:background 0.2s;">
                        <div style="display:flex; align-items:center; gap:14px; flex:1; min-width:0;">
                            <span style="display:inline-flex; align-items:center; justify-content:center; background:rgba(0,198,255,0.12); color:#00c6ff; border:1px solid rgba(0,198,255,0.3); padding:4px 10px; border-radius:8px; font-size:13px; font-weight:bold; white-space:nowrap;">
                                <?= $has_media ?>
                            </span>
                            <div style="flex:1; min-width:0;">
                                <h3 style="color:#ffffff; font-size:16px; margin:0 0 4px; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                    <?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>
                                </h3>
                                <div style="color:#94a3b8; font-size:12.5px; display:flex; gap:14px; flex-wrap:wrap;">
                                    <span>✍️ <?= htmlspecialchars($post['author'] ?? 'مدير النظام', ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if (!empty($post['created_at'])): ?>
                                        <span>📅 <?= htmlspecialchars(substr($post['created_at'], 0, 10), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div style="display:flex; align-items:center; gap:10px; flex-shrink:0;">
                            <span class="strip-expand-badge" style="color:#00c6ff; font-size:13px; font-weight:bold; background:rgba(0,198,255,0.08); padding:5px 12px; border-radius:20px; border:1px solid rgba(0,198,255,0.25); display:inline-flex; align-items:center; gap:6px;">
                                <span>قراءة وتفاصيل</span>
                                <span class="strip-arrow" style="display:inline-block; transition:transform 0.3s ease; font-size:12px;">▼</span>
                            </span>
                        </div>
                    </div>

                    <!-- محتوى الشريط المتمدد -->
                    <div class="post-strip-body" style="display:none; padding:22px 24px; border-top:1px solid rgba(77, 184, 255, 0.15); background:#0c1629; animation:stripSlideDown 0.3s ease-out;">
                        <div style="color:#e2e8f0; font-size:15px; line-height:1.9; white-space:pre-line; margin-bottom:18px;">
                            <?= htmlspecialchars($post['content'], ENT_QUOTES, 'UTF-8') ?>
                        </div>

                        <?php if ($p_video): ?>
                            <div style="max-width:700px; margin:16px auto; position:relative; padding-bottom:56.25%; height:0; overflow:hidden; border-radius:10px; background:#000; box-shadow:0 6px 20px rgba(0,0,0,0.5);">
                                <iframe src="<?= htmlspecialchars($p_video, ENT_QUOTES, 'UTF-8') ?>" frameborder="0" allowfullscreen style="position:absolute; top:0; left:0; width:100%; height:100%;"></iframe>
                            </div>
                        <?php endif; ?>

                        <?php if ($p_img): ?>
                            <div style="max-width:700px; margin:16px auto; text-align:center;">
                                <img src="<?= htmlspecialchars($p_img, ENT_QUOTES, 'UTF-8') ?>" alt="صورة المقال" style="max-width:100%; max-height:400px; object-fit:contain; border-radius:10px; border:1px solid rgba(77,184,255,0.3); box-shadow:0 6px 20px rgba(0,0,0,0.4);">
                            </div>
                        <?php endif; ?>

                        <div style="margin-top:20px; display:flex; justify-content:space-between; align-items:center; border-top:1px solid rgba(255,255,255,0.08); padding-top:14px; flex-wrap:wrap; gap:10px;">
                            <span style="color:#64748b; font-size:13px;">منشور في منصة SEAWORK</span>
                            <a href="show.php" style="color:#00c6ff; text-decoration:none; font-weight:bold; font-size:13px; background:rgba(0,198,255,0.12); padding:7px 16px; border-radius:8px; border:1px solid rgba(0,198,255,0.3); transition:all 0.2s;" onmouseover="this.style.background='rgba(0,198,255,0.25)'" onmouseout="this.style.background='rgba(0,198,255,0.12)'">
                                تصفح جميع المنشورات والمقالات ➔
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- =========================
         مميزات المنصة
         ========================= -->
    <section class="features">
        <h2>💡 لماذا تختار SEAWORK؟</h2>
        <div class="cards">
            <div class="card">
                <h3 style="margin-bottom:10px;">✔ وظائف محدثة يومياً</h3>
                <p style="color:#cbd5e1;">إضافة شواغر جديدة من مختلف الشركات والقطاعات بانتظام.</p>
            </div>
            <div class="card">
                <h3 style="margin-bottom:10px;">✔ شركات موثوقة وموثقة</h3>
                <p style="color:#cbd5e1;">نتعاون مع أفضل الشركات والبيوت التجارية المعتمدة.</p>
            </div>
            <div class="card">
                <h3 style="margin-bottom:10px;">✔ تقديم سريع وسهل</h3>
                <p style="color:#cbd5e1;">اعثر على الوظيفة المناسبة وقدم عليها بضغطة زر واحدة.</p>
            </div>
        </div>
    </section>

    <!-- =========================
         كيف تبدأ؟
         ========================= -->
    <section class="steps">
        <h2>📌 كيف تبدأ رحلتك معنا؟</h2>
        <div class="cards">
            <div class="card">
                <div style="font-size:24px; font-weight:bold; color:#00c6ff; margin-bottom:5px;">1</div>
                <h4 style="color:#fff; margin-bottom:5px;">أنشئ حسابك</h4>
                <p style="color:#cbd5e1; font-size:13px;">سجل مجاناً ببياناتك الأساسية</p>
            </div>
            <div class="card">
                <div style="font-size:24px; font-weight:bold; color:#00c6ff; margin-bottom:5px;">2</div>
                <h4 style="color:#fff; margin-bottom:5px;">أضف سيرتك الذاتية</h4>
                <p style="color:#cbd5e1; font-size:13px;">عزز ملفك الشخصي بالخبرات</p>
            </div>
            <div class="card">
                <div style="font-size:24px; font-weight:bold; color:#00c6ff; margin-bottom:5px;">3</div>
                <h4 style="color:#fff; margin-bottom:5px;">ابحث عن وظيفة</h4>
                <p style="color:#cbd5e1; font-size:13px;">استكشف آلاف الوظائف المناسبة</p>
            </div>
            <div class="card">
                <div style="font-size:24px; font-weight:bold; color:#00c6ff; margin-bottom:5px;">4</div>
                <h4 style="color:#fff; margin-bottom:5px;">قدم واستلم الرد</h4>
                <p style="color:#cbd5e1; font-size:13px;">تابع حالة قبول طلبك مباشرة</p>
            </div>
        </div>
    </section>

    <!-- =========================
         شركاء النجاح والشركات المعتمدة
         ========================= -->
    <section class="partners-section">
        <h2 style="font-size:24px; color:#00c6ff; font-weight:700; margin-bottom:8px;">🤝 شركات وبيوت تجارية تثق بنا</h2>
        <p style="color:#94a3b8; font-size:14px;">نتعاون مع أفضل المؤسسات والشركات لتوفير أفضل الفرص الوظيفية</p>
        <div class="partners-grid">
            <div class="partner-badge">🏢 شركة تقنية المتقدمة</div>
            <div class="partner-badge">💼 مجموعة الأفق التجارية</div>
            <div class="partner-badge">🖥 مؤسسة الحلول البرمجية</div>
            <div class="partner-badge">🏥 مجموعة الرعاية الصحية</div>
            <div class="partner-badge">🌐 بنك الأمل والاستثمار</div>
        </div>
    </section>

    <!-- =========================
         آراء المستخدمين والعملاء
         ========================= -->
    <section class="reviews">
        <h2>💬 آراء المستخدمين والشركات</h2>
        <div class="cards">
            <div class="card review-card">
                <div class="review-stars">⭐⭐⭐⭐⭐</div>
                <p style="color:#cbd5e1; font-size:14px; line-height:1.6;">"حصلت على وظيفة مطور ويب خلال أسبوع واحد بفضل منصة SEAWORK. تجربة رائعة وتواصل سريع!"</p>
                <div class="user-info">
                    <div class="user-avatar">👨‍💻</div>
                    <div>
                        <h4 style="color:#4db8ff; font-size:15px; margin:0;">أحمد علي</h4>
                        <span style="font-size:12px; color:#94a3b8;">مطور برمجيات</span>
                    </div>
                </div>
            </div>
            <div class="card review-card">
                <div class="review-stars">⭐⭐⭐⭐⭐</div>
                <p style="color:#cbd5e1; font-size:14px; line-height:1.6;">"موقع ممتاز جداً وساعدنا كشركة في توظيف أفضل الكفاءات الإدارية بسهولة ومرونة كاملة."</p>
                <div class="user-info">
                    <div class="user-avatar">👩‍💼</div>
                    <div>
                        <h4 style="color:#4db8ff; font-size:15px; margin:0;">سارة المحمدي</h4>
                        <span style="font-size:12px; color:#94a3b8;">مديرة موارد بشرية</span>
                    </div>
                </div>
            </div>
            <div class="card review-card">
                <div class="review-stars">⭐⭐⭐⭐⭐</div>
                <p style="color:#cbd5e1; font-size:14px; line-height:1.6;">"واجهة واضحة وسريعة في البحث، التقديم عليها مباشر وبدون تعقيدات. أنصح الجميع بها."</p>
                <div class="user-info">
                    <div class="user-avatar">👨‍💼</div>
                    <div>
                        <h4 style="color:#4db8ff; font-size:15px; margin:0;">محمد خالد</h4>
                        <span style="font-size:12px; color:#94a3b8;">محاسب مالي</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================
         قسم الأسئلة الشائعة (FAQ Accordion)
         ========================= -->
    <section class="faq-section">
        <div class="section-title-wrap">
            <h2 style="font-size:28px; color:#00c6ff; font-weight:800; text-align:center; margin-bottom:6px;">❓ الأسئلة الشائعة</h2>
            <p class="section-subtitle" style="text-align:center;">إجابات عن أكثر الاستفسارات شيوعاً حول منصة SEAWORK</p>
        </div>

        <div class="faq-container">
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>كيف يمكنني التقديم على الوظائف المعروضة؟</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    يمكنك استكشاف الوظائف المناسبة من قسم "أحدث الوظائف" أو صفحة "معلومات الأعمال"، ثم الضغط على زر "عرض التفاصيل والتقديم" وتعبئة نموذج التقديم السريع بسيرتك الذاتية.
                </div>
            </div>

            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>هل التقديم وإنشاء الحساب مجاني بالكامل؟</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    نعم، المنصة مجانية 100% لجميع الباحثين عن عمل بدون أي رسوم مخفية.
                </div>
            </div>

            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>كيف يمكن لأصحاب الشركات والمؤسسات إضافة شواغر جديدة؟</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    يمكن لأصحاب الشركات الانتقال إلى قسم "التسجيل كعميل تجاري" أو التواصل مع إدارة المنصة لإدراج الوظائف وتلقي طلبات المتقدمين مباشرة.
                </div>
            </div>

            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    <span>كيف يمكنني متابعة حالة طلب التوظيف الخاص بي؟</span>
                    <span class="faq-icon">▼</span>
                </button>
                <div class="faq-answer">
                    عند تسجيل الدخول، تظهر لك نتيجة ومراجعة آخر طلب توظيف تقدمت به أعلى الصفحة الرئيسية مباشرة سواء بالقبول، الرفض، أو قيد المراجعة.
                </div>
            </div>
        </div>
    </section>

    <!-- =========================
         دعوة للانضمام
         ========================= -->
    <section class="register">
        <h2 style="font-size:30px; margin-bottom:10px;">🚀 ابدأ مستقبلك المهني اليوم</h2>
        <p style="color:#cbd5e1; font-size:16px; margin-bottom:20px;">أنشئ حسابك مجاناً واستكشف أحدث الوظائف أو أعلن عن وظائفك فوراً.</p>
        <button onclick="window.location.href='login.php';" style="padding:14px 35px; font-size:17px; font-weight:bold; border-radius:30px; background:linear-gradient(90deg, #0077ff, #00c6ff); border:none; color:white; cursor:pointer; box-shadow:0 6px 20px rgba(0,198,255,0.4);">
            انضم إلينا الآن ✨
        </button>
    </section>

    <!-- =========================
         قسم النشرة البريدية (Newsletter)
         ========================= -->
    <section class="newsletter-section">
        <div class="newsletter-card">
            <h2>📩 لا تفوت أي فرصة وظيفية جديدة!</h2>
            <p>اشترك في النشرة البريدية ليصلك جديد الشواغر الوظيفية والتنبيهات الهامة فور نشرها مباشرة على بريدك الإلكتروني.</p>
            <form onsubmit="handleNewsletterSubmit(event)" class="newsletter-form">
                <input type="email" id="newsletterEmail" placeholder="أدخل بريدك الإلكتروني هنا..." required>
                <button type="submit">اشترك الآن ✨</button>
            </form>
            <p id="newsletterStatus" role="status" aria-live="polite" style="display:none; margin-top:12px; color:#fbbf24;"></p>
        </div>
    </section>

</main>

<!-- زر العودة إلى الأعلى عائم -->
<button class="back-to-top-btn" id="backToTopBtn" onclick="scrollToTop()" title="العودة للأعلى">⬆</button>

<!-- نص تفاعلي برمجي للفلترة السريعة والأسئلة الشائعة والزر العائم -->
<script>
function filterJobs(category, btnElement) {
    const cards = document.querySelectorAll('.job-card-modern');
    const filterBtns = document.querySelectorAll('.filter-btn');
    
    filterBtns.forEach(btn => btn.classList.remove('active'));
    if(btnElement) btnElement.classList.add('active');

    let visibleCount = 0;
    cards.forEach(card => {
        if (category === 'all' || card.getAttribute('data-category') === category) {
            card.style.display = 'flex';
            card.style.animation = 'fadeInDown 0.4s ease';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });
    const emptyState = document.getElementById('jobFilterEmpty');
    if (emptyState) emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
}

// دالة تفاعل الأسئلة الشائعة Accordion
function toggleFaq(btnElement) {
    const item = btnElement.parentElement;
    const isActive = item.classList.contains('active');
    
    document.querySelectorAll('.faq-item').forEach(el => el.classList.remove('active'));
    
    if(!isActive) {
        item.classList.add('active');
    }
}

// لا توجد خدمة اشتراك مفعّلة بعد؛ لا نزعم حفظ البريد أو نمسحه محلياً.
function handleNewsletterSubmit(e) {
    e.preventDefault();
    const status = document.getElementById('newsletterStatus');
    if (status) {
        status.textContent = 'خدمة النشرة البريدية غير مفعّلة حالياً؛ لم يتم إرسال أو حفظ بريدك الإلكتروني.';
        status.style.display = 'block';
    }
}

// التمرير السلس إلى أعلى الصفحة
const backToTopBtn = document.getElementById('backToTopBtn');
window.addEventListener('scroll', () => {
    if (window.scrollY > 300) {
        backToTopBtn.classList.add('visible');
    } else {
        backToTopBtn.classList.remove('visible');
    }
});

function scrollToTop() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// دالة تمدد وطي أشرطة المنشورات الأفقية
function togglePostStrip(id) {
    const item = document.getElementById('post-strip-' + id);
    if (!item) return;
    const body = item.querySelector('.post-strip-body');
    const arrow = item.querySelector('.strip-arrow');
    const header = item.querySelector('.post-strip-header');

    const isOpen = body.style.display === 'block';

    if (isOpen) {
        body.style.display = 'none';
        if (arrow) arrow.style.transform = 'rotate(0deg)';
        item.style.borderColor = 'rgba(77, 184, 255, 0.2)';
        if (header) header.style.background = 'rgba(17, 28, 51, 0.9)';
    } else {
        body.style.display = 'block';
        if (arrow) arrow.style.transform = 'rotate(180deg)';
        item.style.borderColor = 'rgba(0, 198, 255, 0.5)';
        if (header) header.style.background = 'rgba(24, 40, 70, 0.95)';
    }
}
</script>

<?php include 'includes/footer.php'; ?>

</body>
</html>

<?php $conn->close(); ?>
