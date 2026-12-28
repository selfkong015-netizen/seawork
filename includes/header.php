<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/config.php';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 6 أشكال أفاتار متطورة جداً vector 3D بطابع SeaWork الفاخر
$avatar_preset_1 = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><defs><linearGradient id='bg1' x1='0%' y1='0%' x2='100%' y2='100%'><stop offset='0%' stop-color='%230f2027'/><stop offset='100%' stop-color='%232c5364'/></linearGradient><linearGradient id='g1' x1='0%' y1='0%' x2='100%' y2='100%'><stop offset='0%' stop-color='%2300c6ff'/><stop offset='100%' stop-color='%230072ff'/></linearGradient></defs><circle cx='50' cy='50' r='48' fill='url(%23bg1)' stroke='url(%23g1)' stroke-width='4'/><circle cx='50' cy='38' r='18' fill='url(%23g1)'/><path d='M20,84 C20,64 33,52 50,52 C67,52 80,84 80,84 Z' fill='url(%23g1)'/><polygon points='50,12 54,20 62,20 56,25 58,33 50,28 42,33 44,25 38,20 46,20' fill='%23f1c40f'/></svg>";
$avatar_preset_2 = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><defs><linearGradient id='bg2' x1='0%' y1='0%' x2='100%' y2='100%'><stop offset='0%' stop-color='%2311998e'/><stop offset='100%' stop-color='%2338ef7d'/></linearGradient></defs><circle cx='50' cy='50' r='48' fill='%230f2027' stroke='%2338ef7d' stroke-width='4'/><circle cx='50' cy='38' r='18' fill='url(%23bg2)'/><path d='M20,84 C20,64 33,52 50,52 C67,52 80,84 80,84 Z' fill='url(%23bg2)'/><circle cx='50' cy='38' r='14' fill='%23ffffff' opacity='0.3'/></svg>";
$avatar_preset_3 = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><defs><linearGradient id='bg3' x1='0%' y1='0%' x2='100%' y2='100%'><stop offset='0%' stop-color='%238e2de2'/><stop offset='100%' stop-color='%234a00e0'/></linearGradient></defs><circle cx='50' cy='50' r='48' fill='%230f2027' stroke='%238e2de2' stroke-width='4'/><circle cx='50' cy='38' r='18' fill='url(%23bg3)'/><path d='M20,84 C20,64 33,52 50,52 C67,52 80,84 80,84 Z' fill='url(%23bg3)'/><text x='50' y='43' font-size='14' font-weight='bold' fill='%23ffffff' text-anchor='middle'>&lt;/&gt;</text></svg>";
$avatar_preset_4 = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><defs><linearGradient id='bg4' x1='0%' y1='0%' x2='100%' y2='100%'><stop offset='0%' stop-color='%23ff9966'/><stop offset='100%' stop-color='%23ff5e62'/></linearGradient></defs><circle cx='50' cy='50' r='48' fill='%230f2027' stroke='%23ff9966' stroke-width='4'/><circle cx='50' cy='38' r='18' fill='url(%23bg4)'/><path d='M20,84 C20,64 33,52 50,52 C67,52 80,84 80,84 Z' fill='url(%23bg4)'/></svg>";
$avatar_preset_5 = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><defs><linearGradient id='bg5' x1='0%' y1='0%' x2='100%' y2='100%'><stop offset='0%' stop-color='%231f1c2c'/><stop offset='100%' stop-color='%23928dab'/></linearGradient></defs><circle cx='50' cy='50' r='48' fill='url(%23bg5)' stroke='%2300c6ff' stroke-width='4'/><circle cx='50' cy='38' r='18' fill='%2300c6ff'/><path d='M20,84 C20,64 33,52 50,52 C67,52 80,84 80,84 Z' fill='%2300c6ff'/></svg>";
$avatar_preset_6 = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><defs><linearGradient id='bg6' x1='0%' y1='0%' x2='100%' y2='100%'><stop offset='0%' stop-color='%23f857a6'/><stop offset='100%' stop-color='%23ff5858'/></linearGradient></defs><circle cx='50' cy='50' r='48' fill='%230f2027' stroke='%23f857a6' stroke-width='4'/><circle cx='50' cy='38' r='18' fill='url(%23bg6)'/><path d='M20,84 C20,64 33,52 50,52 C67,52 80,84 80,84 Z' fill='url(%23bg6)'/></svg>";

$default_svg_avatar = $avatar_preset_1;

$header_user_name = 'مستخدم زائر';
$header_user_email = 'زائر منصة SeaWork';
$header_avatar_url = $_SESSION['avatar_url'] ?? '';
$header_test_results = $_SESSION['test_results'] ?? [];

if (isset($_SESSION['user_id'])) {
    $h_uid = (int)$_SESSION['user_id'];
    $h_stmt = $conn->prepare("SELECT username, email, avatar_url, test_results FROM iuesrs WHERE user_id = ? LIMIT 1");
    if ($h_stmt) {
        $h_stmt->bind_param('i', $h_uid);
        if ($h_stmt->execute()) {
            $h_stmt->bind_result($u_name, $u_email, $u_avatar, $u_tests_json);
            if ($h_stmt->fetch()) {
                if (!empty($u_name)) $header_user_name = $u_name;
                if (!empty($u_email)) $header_user_email = $u_email;
                if (!empty($u_avatar)) {
                    $header_avatar_url = $u_avatar;
                    $_SESSION['avatar_url'] = $u_avatar;
                }
                if (!empty($u_tests_json)) {
                    $decoded_tests = json_decode($u_tests_json, true);
                    if (is_array($decoded_tests)) {
                        $header_test_results = $decoded_tests;
                        $_SESSION['test_results'] = $decoded_tests;
                    }
                }
            }
        }
        $h_stmt->close();
    }
}

if (empty($header_avatar_url)) {
    $header_avatar_url = $default_svg_avatar;
}
$header_current_page = basename($_SERVER['PHP_SELF'] ?? '');
?>
<script>
(function () {
    let savedTheme = 'light';
    try { savedTheme = localStorage.getItem('theme') || 'light'; } catch (error) {}
    const isLight = savedTheme !== 'dark';
    document.documentElement.classList.toggle('light-mode', isLight);
    if (document.body) document.body.classList.toggle('light-mode', isLight);
})();
function toggleTheme() {
    const isLight = document.body.classList.toggle('light-mode');
    document.documentElement.classList.toggle('light-mode', isLight);
    try { localStorage.setItem('theme', isLight ? 'light' : 'dark'); } catch (error) {}
}
</script>
<link rel="stylesheet" href="/frontend/css/universal-search.css">
<link rel="stylesheet" href="/frontend/css/seawork-header.css?v=1.0">
<link rel="stylesheet" href="/frontend/css/contrast-overrides.css?v=1.3">
<link rel="stylesheet" href="/frontend/css/experience-refresh.css?v=1.0">
<header class="site-header">
    <div class="overlay" id="overlay" onclick="toggleSidebar()"></div>
    <aside class="sidebar-drawer" id="sidebarDrawer" aria-label="شريط التنقل الجانبي">
        <div class="sidebar-header">
            <h2 class="sidebar-drawer-title">🧭 التصفح والإعدادات</h2>
            <button class="close-btn" onclick="toggleSidebar()" aria-label="إغلاق القائمة">&times;</button>
        </div>

        <!-- بطاقة الملف الشخصي الفاخرة بطابع سيورك في أعلى الهامبرجر -->
        <div class="sidebar-profile-card">
            <div class="profile-avatar-wrap">
                <img id="sidebarProfileAvatar" src="<?= htmlspecialchars($header_avatar_url, ENT_QUOTES, 'UTF-8') ?>" alt="الملف الشخصي" onerror="this.src='<?= $default_svg_avatar ?>'" style="width:70px !important; height:70px !important; max-width:70px !important; max-height:70px !important; border-radius:50%; object-fit:cover; display:block; margin:0 auto;">
                <button class="change-avatar-btn" onclick="openAvatarPicker()" title="اختيار صورة للملف الشخصي">📷</button>
            </div>
            <div class="profile-info-wrap">
                <h3 id="sidebarProfileName"><?= htmlspecialchars($header_user_name, ENT_QUOTES, 'UTF-8') ?></h3>
                <p id="sidebarProfileEmail"><?= htmlspecialchars($header_user_email, ENT_QUOTES, 'UTF-8') ?></p>
                <button type="button" onclick="openProfileMapModal()" class="seawork-map-trigger-btn">
                    <span>🗺️ الخريطة التفاعلية للإنجازات</span>
                </button>
            </div>
        </div>

        <ul class="sidebar-links">
            <li><a href="/main.php"><span class="drawer-icon">🏠</span> <span>الرئيسية</span></a></li>
            <li><a href="/tests.php"><span class="drawer-icon">🧪</span> <span>EXSAM</span></a></li>
            <li><a href="/sales1.php"><span class="drawer-icon">💼</span> <span>التسجيل كعميل تجاري</span></a></li>
            <li><a href="/login.php"><span class="drawer-icon">🔑</span> <span>تسجيل الدخول / حسابي</span></a></li>
            <li><a href="/info.jobs.php"><span class="drawer-icon">📋</span> <span>الوظائف وفرص العمل</span></a></li>
            <li><a href="/show.php"><span class="drawer-icon">💬</span> <span>منتدى الوظائف</span></a></li>
            <li><a href="/info.set.php"><span class="drawer-icon">ℹ️</span> <span>حول الموقع والتفاصيل</span></a></li>
            <?php if (!empty($_SESSION['manager_logged_in'])): ?>
            
            <?php endif; ?>

            <li class="sidebar-divider"></li>

            <li>
                <button onclick="toggleTheme()" class="sidebar-action-btn">
                    <span><span class="drawer-icon">🎨</span> <span>طابع الصفحة (مضيء / مظلم)</span></span>
                    <span class="theme-icon">🌓</span>
                </button>
            </li>

            <li class="sidebar-setting-item">
                <span><span class="drawer-icon">🌐</span> <span>لغة الواجهة:</span></span>
                <div class="lang-btns">
                    <button id="langBtnAr" onclick="changeLanguage('ar')" class="lang-btn active">ع</button>
                    <button id="langBtnEn" onclick="changeLanguage('en')" class="lang-btn">EN</button>
                </div>
            </li>

            <li class="sidebar-setting-item">
                <span><span class="drawer-icon">👁️</span> <span>ظهور الملف الشخصي:</span></span>
                <label class="switch-toggle">
                    <input type="checkbox" id="privacyToggle" checked onchange="togglePrivacy()">
                    <span class="switch-slider" id="privacySlider"></span>
                </label>
            </li>
        </ul>
    </aside>

    <div class="logo-container">
        <button class="hamburger-btn" onclick="toggleSidebar()" aria-label="فتح القائمة الجانبية">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
        </button>
        <a href="/main.php" class="brand-logo-link" title="SEAWORK - الرئيسية">
            <img src="/frontend/images/seawork-logo.png" alt="SeaWork" class="seawork-header-logo">
        </a>
        <div class="brand-title-wrap">
            <h1 class="brand-title">SEAWORK</h1>
            <p class="brand-subtitle"><b>منتدى الأعمال</b></p>
        </div>
    </div>

    <form action="/info.jobs.php" method="GET" class="search-box" role="search">
        <input type="text" name="search" aria-label="ابحث عن وظيفة أو شركة أو تخصص" value="<?= htmlspecialchars($_GET['search'] ?? $_GET['q'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="ابحث عن وظيفة، شركة، أو تخصص..." autocomplete="off">
        <button type="submit" aria-label="بحث">🔍</button>
    </form>

    <nav class="main" aria-label="التنقل الرئيسي">
        <a href="/main.php" class="nav-link<?= ($header_current_page === 'main.php') ? ' is-active' : '' ?>">الرئيسية</a>
        <a href="/info.jobs.php" class="nav-link<?= ($header_current_page === 'info.jobs.php') ? ' is-active' : '' ?>">الوظائف وفرص العمل</a>
        <a href="/show.php" class="nav-link<?= ($header_current_page === 'show.php') ? ' is-active' : '' ?>">منتدى الوظائف</a>
        <a href="/tests.php" class="nav-link nav-link-featured<?= ($header_current_page === 'tests.php') ? ' is-active' : '' ?>">EXSAM</a>
        <a href="/info.set.php" class="nav-link<?= ($header_current_page === 'info.set.php') ? ' is-active' : '' ?>">حول الموقع</a>
        <a href="/login.php" class="nav-link nav-link-auth<?= ($header_current_page === 'login.php') ? ' is-active' : '' ?>">LOGIN</a>
    </nav>

    <script>window.SEAWORK_CSRF_TOKEN = <?= json_encode($_SESSION['csrf_token'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
    <?php if ($header_current_page !== 'show.php'): ?>
    <script src="/frontend/js/job.js?v=3.0"></script>
    <?php endif; ?>
    <script src="/frontend/js/universal-search.js"></script>
</header>

<!-- نافذة اختيار/رفع صورة الملف الشخصي -->
<div id="avatarPickerModal" class="seawork-modal-overlay" style="display: none;">
    <div class="seawork-modal-card">
        <button type="button" class="seawork-close-btn" onclick="closeAvatarPicker()">&times;</button>
        <h3>🖼️ اختيار صورة الملف الشخصي</h3>
        <p>قم برفع صورة خاصة بك أو اختر أحد الرموز التعبيرية عالية الجودة بطابع SeaWork</p>
        
        <form id="avatarUploadForm" onsubmit="uploadCustomAvatar(event)" enctype="multipart/form-data" style="margin-bottom: 20px;">
            <label class="custom-file-upload">
                <input type="file" id="avatarFileInput" name="avatar_file" accept="image/*" onchange="submitAvatarFile(this)">
                <span>📁 رفع صورة من جهازك</span>
            </label>
        </form>

        <div class="avatar-presets-title">أو اختر رمزا تعبيراً احترافياً:</div>
        <div class="avatar-presets-grid">
            <button type="button" onclick="selectPresetAvatar('<?= $avatar_preset_1 ?>')">
                <img src="<?= $avatar_preset_1 ?>" alt="Avatar 1" style="width:45px !important; height:45px !important; border-radius:50%;">
            </button>
            <button type="button" onclick="selectPresetAvatar('<?= $avatar_preset_2 ?>')">
                <img src="<?= $avatar_preset_2 ?>" alt="Avatar 2" style="width:45px !important; height:45px !important; border-radius:50%;">
            </button>
            <button type="button" onclick="selectPresetAvatar('<?= $avatar_preset_3 ?>')">
                <img src="<?= $avatar_preset_3 ?>" alt="Avatar 3" style="width:45px !important; height:45px !important; border-radius:50%;">
            </button>
            <button type="button" onclick="selectPresetAvatar('<?= $avatar_preset_4 ?>')">
                <img src="<?= $avatar_preset_4 ?>" alt="Avatar 4" style="width:45px !important; height:45px !important; border-radius:50%;">
            </button>
            <button type="button" onclick="selectPresetAvatar('<?= $avatar_preset_5 ?>')">
                <img src="<?= $avatar_preset_5 ?>" alt="Avatar 5" style="width:45px !important; height:45px !important; border-radius:50%;">
            </button>
            <button type="button" onclick="selectPresetAvatar('<?= $avatar_preset_6 ?>')">
                <img src="<?= $avatar_preset_6 ?>" alt="Avatar 6" style="width:45px !important; height:45px !important; border-radius:50%;">
            </button>
        </div>
    </div>
</div>

<!-- النافذة التفاعلية للخريطة التفاعلية للإنجازات بطابع سيورك -->
<div id="seaworkProfileMapModal" class="seawork-modal-overlay" style="display: none;">
    <div class="seawork-modal-card map-modal-card">
        <button type="button" class="seawork-close-btn" onclick="closeProfileMapModal()">&times;</button>
        
        <div class="map-modal-header">
            <div class="map-user-hero">
                <div class="map-avatar-container">
                    <img id="mapModalAvatarImg" src="<?= htmlspecialchars($header_avatar_url, ENT_QUOTES, 'UTF-8') ?>" alt="Profile" onerror="this.src='<?= $default_svg_avatar ?>'" style="width:70px !important; height:70px !important; max-width:70px !important; max-height:70px !important; border-radius:50%; object-fit:cover;">
                    <button class="map-edit-avatar-btn" onclick="openAvatarPicker()" title="تعديل الصورة">✏️</button>
                </div>
                <div class="map-user-meta">
                    <h2><?= htmlspecialchars($header_user_name, ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($header_user_email, ENT_QUOTES, 'UTF-8') ?></p>
                    <div class="map-badges-pills">
                        <span class="badge-pill active-badge">🌟 عضو متفاعل SeaWork</span>
                        <span class="badge-pill tech-badge">💻 موثوق المهارات</span>
                    </div>
                </div>
            </div>
            <div class="map-header-title">
                <h3>🗺️ خريطة الإنجازات والمهارات التفاعلية</h3>
                <p>مخطط بصري مرئي يجسد إنجازاتك، اختباراتك العملية، وشارات التميز بطابع SeaWork المبتكر</p>
            </div>
        </div>

        <div class="seawork-map-container">
            <!-- شجرة المهارات والخريطة المرئية التفاعلية -->
            <div class="interactive-map-canvas">
                <div class="map-node start-node">
                    <div class="node-icon">🚀</div>
                    <div class="node-content">
                        <h4>بداية المسير</h4>
                        <p>إنشاء الحساب والتقديم</p>
                    </div>
                </div>
                <div class="map-connector-line vertical"></div>

                <div class="map-node test-node">
                    <div class="node-icon">🧪</div>
                    <div class="node-content">
                        <h4>خريطة الاختبارات العملية</h4>
                        <p id="mapTestCountText">تم إكمال <?= count($header_test_results) ?> اختبارات مهارية</p>
                    </div>
                </div>
                <div class="map-connector-line vertical"></div>

                <div class="map-skills-grid" id="mapSkillsDisplayGrid">
                    <!-- سيتم ملء خريطة نتائج الاختبارات التفاعلية هنا ديناميكياً بواسطة JavaScript -->
                    <?php if (!empty($header_test_results)): ?>
                        <?php foreach ($header_test_results as $t): ?>
                            <div class="skill-achievement-card">
                                <div class="skill-card-badge"><?= htmlspecialchars($t['badge'] ?? 'وسام الإتقان', ENT_QUOTES, 'UTF-8') ?></div>
                                <h4 class="skill-card-title"><?= htmlspecialchars($t['title'] ?? 'اختبار مهاري', ENT_QUOTES, 'UTF-8') ?></h4>
                                <div class="skill-card-category"><?= htmlspecialchars($t['category'] ?? 'عام', ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="skill-card-score-wrap">
                                    <div class="skill-score-percent"><?= (float)($t['percentage'] ?? 0) ?>%</div>
                                    <div class="skill-level-tag"><?= htmlspecialchars($t['level'] ?? 'محترف', ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                                <div class="skill-bar-container">
                                    <div class="skill-bar-fill" style="width: <?= (float)($t['percentage'] ?? 0) ?>%;"></div>
                                </div>
                                <div class="skill-date"><?= htmlspecialchars($t['date'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-map-state">
                            <div class="empty-icon">🎯</div>
                            <h4>لم تقم بإجراء أي اختبار عملي بعد!</h4>
                            <p>توجه إلى صفحة <strong>الاختبارات العملية</strong> واختبر مهاراتك لتظهر نتائجك ونسب إتقانك هنا بشكل مرئي مبهر!</p>
                            <a href="/tests.php" class="goto-tests-btn">🧪 ابدأ أول اختبار عملي الآن</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="map-connector-line vertical"></div>

                <div class="map-node status-node">
                    <div class="node-icon">💼</div>
                    <div class="node-content">
                        <h4>حالة طلبات التوظيف</h4>
                        <p>متابعة التقديمات والقبول</p>
                    </div>
                </div>
            </div>

            <!-- شريط جانبي ملخص الإحصائيات والأوسمة -->
            <div class="map-sidebar-summary">
                <div class="summary-card">
                    <h4>🏆 أوسمة وشارات الشرف</h4>
                    <ul class="badges-list" id="userBadgesList">
                        <li><span class="b-icon">🥇</span> <span>وسام التفاعل النشط</span></li>
                        <li><span class="b-icon">⭐</span> <span>وسام الباحث المتميز</span></li>
                        <?php if (!empty($header_test_results)): ?>
                            <li><span class="b-icon">🎓</span> <span>وسام الإتقان الميداني</span></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="summary-card">
                    <h4>📊 مؤشر الأداء والجاهزية</h4>
                    <div class="readiness-meter">
                        <div class="meter-circle" style="background: conic-gradient(#00c6ff <?= count($header_test_results) > 0 ? '85%' : '35%' ?>, #1e293b 0deg);">
                            <span class="meter-val"><?= count($header_test_results) > 0 ? '85%' : '35%' ?></span>
                        </div>
                        <p class="meter-desc"><?= count($header_test_results) > 0 ? 'جاهزية عالية لسوق العمل' : 'قم بإكمال الاختبارات لرفع جاهزيتك' ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
