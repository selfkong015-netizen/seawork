<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/config.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الاختبارات العملية والمهارية | منصة SEAWORK</title>
    <meta name="description" content="اختبر مهاراتك في البرمجة والتقنية والإدارة عبر اختبارات SEAWORK المهنية، وتابع نتائجك وشاراتك بعد تسجيل الدخول.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="https://seawork-team.freehosting.dev/tests.php">
    <meta property="og:title" content="الاختبارات العملية والمهارية | SEAWORK">
    <meta property="og:description" content="اختبارات مهنية في البرمجة والتقنية والإدارة على منصة SEAWORK.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://seawork-team.freehosting.dev/tests.php">
    <link rel="stylesheet" href="/frontend/css/job.css?v=2.1">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap">
</head>
<body class="seawork-tests-page">

<?php include 'includes/header.php'; ?>

<main class="tests-main-wrapper">
    <!-- هيدر قسم الاختبارات -->
    <section class="tests-hero">
        <div class="tests-hero-badge">🧪 تقييم المهارات الميداني • طابع SeaWork</div>
        <h1>مركز <span class="gradient-text">الاختبارات العملية والمهارية</span></h1>
        <p>
            اختبر قدراتك الفعلية في مجالات <strong>البرمجة، التقنية، والإدارة</strong>. بعد إكمال كل اختبار ستظهر نسبة إتقانك بشكل مرئي مبهر، وتُضاف النتيجة والوسام تلقائياً إلى <strong>خريطة إنجازاتك التفاعلية</strong> في ملفك الشخصي!
        </p>

        <div class="tests-category-tabs">
            <button type="button" class="cat-tab active" onclick="filterTests('all', this)">🌐 جميع المجالات</button>
            <button type="button" class="cat-tab" onclick="filterTests('programming', this)">💻 البرمجة والتطوير</button>
            <button type="button" class="cat-tab" onclick="filterTests('tech', this)">🖥️ التقنية والشبكات</button>
            <button type="button" class="cat-tab" onclick="filterTests('admin', this)">📊 المجالات الإدارية</button>
        </div>
    </section>

    <!-- شبكة كروت الاختبارات العملية -->
    <section class="tests-grid-container">
        <div class="test-cards-grid" id="testsCardsGrid">

            <!-- 1. اختبار تطوير الويب الشامل -->
            <div class="test-card" data-category="programming">
                <div class="test-card-header">
                    <span class="test-icon">💻</span>
                    <span class="test-badge">مجال برمجي</span>
                </div>
                <h3>اختبار تطوير الويب الشامل (Full-Stack)</h3>
                <p>تقييم مهارات HTML5, CSS3, JavaScript ES6, PHP, ومعمارية RESTful APIs وتصميم قواعد البيانات.</p>
                <div class="test-meta">
                    <span>⏱️ 4 أسئلة</span>
                    <span>⭐ 100 نقطة</span>
                </div>
                <button type="button" onclick="startPracticalTest('web_dev')" class="start-test-btn">
                    <span>ابدأ الاختبار العملي</span> 🚀
                </button>
            </div>

            <!-- 2. اختبار الأمن السيبراني -->
            <div class="test-card" data-category="programming">
                <div class="test-card-header">
                    <span class="test-icon">🛡️</span>
                    <span class="test-badge">مجال برمجي وتقني</span>
                </div>
                <h3>اختبار الأمن السيبراني وحماية البيانات</h3>
                <p>اختبار المهارات العملي في اكتشاف الثغرات (OWASP), التشفير، الجدران النارية، وتأمين السيرفرات.</p>
                <div class="test-meta">
                    <span>⏱️ 3 أسئلة</span>
                    <span>⭐ 100 نقطة</span>
                </div>
                <button type="button" onclick="startPracticalTest('cyber_sec')" class="start-test-btn">
                    <span>ابدأ الاختبار العملي</span> 🚀
                </button>
            </div>

            <!-- 3. اختبار بايثون والذكاء الاصطناعي -->
            <div class="test-card" data-category="programming">
                <div class="test-card-header">
                    <span class="test-icon">🐍</span>
                    <span class="test-badge">مجال برمجي</span>
                </div>
                <h3>اختبار البرمجة بلغة بايثون والذكاء الاصطناعي</h3>
                <p>تقييم التعامل مع خوارزميات الذكاء الاصطناعي، مكتبات البيانات Pandas/NumPy والـ Machine Learning.</p>
                <div class="test-meta">
                    <span>⏱️ 2 أسئلة</span>
                    <span>⭐ 100 نقطة</span>
                </div>
                <button type="button" onclick="startPracticalTest('python_ai')" class="start-test-btn">
                    <span>ابدأ الاختبار العملي</span> 🚀
                </button>
            </div>

            <!-- 4. اختبار شبكات الحاسوب والحوسبة السحابية -->
            <div class="test-card" data-category="tech">
                <div class="test-card-header">
                    <span class="test-icon">🌐</span>
                    <span class="test-badge">مجال تقني</span>
                </div>
                <h3>اختبار إدارة الشبكات والحوسبة السحابية</h3>
                <p>قياس مهارات البروتوكولات TCP/IP, السيرفرات، معمارية Cloud Computing والـ Virtualization.</p>
                <div class="test-meta">
                    <span>⏱️ 2 أسئلة</span>
                    <span>⭐ 100 نقطة</span>
                </div>
                <button type="button" onclick="startPracticalTest('networking')" class="start-test-btn">
                    <span>ابدأ الاختبار العملي</span> 🚀
                </button>
            </div>

            <!-- 5. اختبار إدارة قواعد البيانات -->
            <div class="test-card" data-category="tech">
                <div class="test-card-header">
                    <span class="test-icon">🗄️</span>
                    <span class="test-badge">مجال تقني</span>
                </div>
                <h3>اختبار إدارة قواعد البيانات MySQL/PostgreSQL</h3>
                <p>اختبار استعلامات SQL المتقدمة، الفهرسة Indexing، المعاملات Transactions، وتحسين الأداء.</p>
                <div class="test-meta">
                    <span>⏱️ 2 أسئلة</span>
                    <span>⭐ 100 نقطة</span>
                </div>
                <button type="button" onclick="startPracticalTest('database')" class="start-test-btn">
                    <span>ابدأ الاختبار العملي</span> 🚀
                </button>
            </div>

            <!-- 6. اختبار إدارة المشاريع PMP -->
            <div class="test-card" data-category="admin">
                <div class="test-card-header">
                    <span class="test-icon">📊</span>
                    <span class="test-badge">مجال إداري</span>
                </div>
                <h3>اختبار إدارة المشاريع الاحترافية (PMP & Agile)</h3>
                <p>تقييم مهارات التخطيط الاستراتيجي، إدارة المخاطر، جدولة المهام، ومنهجيات Scrum/Agile الحديثة.</p>
                <div class="test-meta">
                    <span>⏱️ 2 أسئلة</span>
                    <span>⭐ 100 نقطة</span>
                </div>
                <button type="button" onclick="startPracticalTest('project_mgmt')" class="start-test-btn">
                    <span>ابدأ الاختبار العملي</span> 🚀
                </button>
            </div>

            <!-- 7. اختبار الموارد البشرية والتوظيف -->
            <div class="test-card" data-category="admin">
                <div class="test-card-header">
                    <span class="test-icon">👥</span>
                    <span class="test-badge">مجال إداري</span>
                </div>
                <h3>اختبار إدارة الموارد البشرية (HR & Talent Acquisition)</h3>
                <p>قياس مهارات استقطاب الكفاءات، تحليل المقابلات، تقييم الأداء، وقوانين العمل الإدارية.</p>
                <div class="test-meta">
                    <span>⏱️ 2 أسئلة</span>
                    <span>⭐ 100 نقطة</span>
                </div>
                <button type="button" onclick="startPracticalTest('hr_mgmt')" class="start-test-btn">
                    <span>ابدأ الاختبار العملي</span> 🚀
                </button>
            </div>

            <!-- 8. اختبار التسويق الرقمي -->
            <div class="test-card" data-category="admin">
                <div class="test-card-header">
                    <span class="test-icon">📈</span>
                    <span class="test-badge">مجال إداري وتجاري</span>
                </div>
                <h3>اختبار التسويق الرقمي وتحليل الحملات</h3>
                <p>تقييم استراتيجيات SEO, التسويق عبر وسائل التواصل، تحليل البيانات وتحسين معدلات التحويل (CRO).</p>
                <div class="test-meta">
                    <span>⏱️ 2 أسئلة</span>
                    <span>⭐ 100 نقطة</span>
                </div>
                <button type="button" onclick="startPracticalTest('digital_mkt')" class="start-test-btn">
                    <span>ابدأ الاختبار العملي</span> 🚀
                </button>
            </div>

        </div>
    </section>
</main>

<!-- النافذة التفاعلية لإجراء الاختبار العملي -->
<div id="testExecutionModal" class="seawork-modal-overlay" style="display: none;">
    <div class="seawork-modal-card test-modal-card">
        <button type="button" class="seawork-close-btn" onclick="closeTestExecutionModal()">&times;</button>
        
        <div class="quiz-header">
            <div class="quiz-title-wrap">
                <span id="quizCategoryBadge" class="quiz-badge">اختبار عملي</span>
                <h3 id="quizTitle">عنوان الاختبار</h3>
            </div>
            <div class="quiz-progress-wrap">
                <span id="quizCounterText">سؤال 1 من 8</span>
                <div class="quiz-progress-bar">
                    <div id="quizProgressBarFill" class="progress-fill" style="width: 12.5%;"></div>
                </div>
            </div>
        </div>

        <div class="quiz-body" id="quizBody">
            <div class="quiz-question-box">
                <h4 id="quizQuestionText">نص السؤال العملي يظهر هنا...</h4>
            </div>
            <div class="quiz-options-list" id="quizOptionsList">
                <!-- الخيارات تتولد ديناميكياً بواسطة JavaScript -->
            </div>
        </div>

        <div class="quiz-footer">
            <button type="button" id="quizNextBtn" class="quiz-action-btn" onclick="submitCurrentAnswer()">
                <span>السؤال التالي</span> <span>⬅️</span>
            </button>
        </div>
    </div>
</div>

<!-- النافذة المبهرجة التفاعلية لإظهار نسبة الاتقان وتفاصيل النتيجة -->
<div id="testResultModal" class="seawork-modal-overlay" style="display: none;">
    <div class="seawork-modal-card result-modal-card">
        <button type="button" class="seawork-close-btn" onclick="closeTestResultModal()">&times;</button>
        
        <div class="dramatic-result-header">
            <div class="trophy-anim">🏆</div>
            <h2>نتيجة الاختبار ونسبة الإتقان</h2>
            <p id="resultTestTitleName">اسم الاختبار</p>
        </div>

        <div class="result-mastery-display">
            <!-- المؤشر الدائري المبهرج لنسبة الإتقان -->
            <div class="mastery-ring-container">
                <svg class="mastery-svg" viewBox="0 0 120 120">
                    <circle class="bg-circle" cx="60" cy="60" r="50"></circle>
                    <circle id="masteryProgressCircle" class="fg-circle" cx="60" cy="60" r="50" stroke-dasharray="314" stroke-dashoffset="314"></circle>
                </svg>
                <div class="mastery-text-center">
                    <span id="masteryPercentVal" class="percent-num">0%</span>
                    <span class="percent-label">نسبة الإتقان</span>
                </div>
            </div>

            <div class="result-details-meta">
                <div class="meta-box">
                    <span class="m-label">المستوى المحقق:</span>
                    <span id="masteryLevelText" class="m-val highlight">مستوى خبير</span>
                </div>
                <div class="meta-box">
                    <span class="m-label">الشارة المستحقة:</span>
                    <span id="masteryBadgeText" class="m-val badge-highlight">وسام المطور العبقري</span>
                </div>
                <div class="meta-box">
                    <span class="m-label">الدرجة النهائية:</span>
                    <span id="masteryScoreText" class="m-val">8 من 8 أسئلة صائبة</span>
                </div>
            </div>
        </div>

        <div class="sync-status-box" id="resultSyncStatusBox">
            <span>جارٍ التحقق من النتيجة وحفظها في ملفك الشخصي...</span>
        </div>

        <div class="result-modal-actions">
            <button type="button" onclick="closeTestResultModal(); openProfileMapModal();" class="view-map-btn">
                <span>🗺️ عرض خريطة الإنجازات في الملف الشخصي</span>
            </button>
            <button type="button" onclick="closeTestResultModal()" class="close-result-btn">
                <span>إغلاق والتصفح</span>
            </button>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
</body>
</html>
