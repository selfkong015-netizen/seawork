<?php
/**
 * شريط التنقل السفلي للهواتف الذكية (OpenSooq-inspired Mobile Navigation)
 * منصة SeaWork - يظهر فقط على الهواتف ومخفي كلياً على سطح المكتب
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF'] ?? '');

// تحديد حالة تسجيل الدخول للرابط الديناميكي الخامس
$account_url = '/login.php';
$account_label = 'تسجيل الدخول';
$account_icon = '🔑';
$account_active = ($current_page === 'login.php');

if (!empty($_SESSION['manager_logged_in']) || !empty($_SESSION['admin_id'])) {
    $account_url = '/manger.php';
    $account_label = 'مكتبي';
    $account_icon = '🏢';
    $account_active = ($current_page === 'manger.php');
} elseif (!empty($_SESSION['user_id'])) {
    $account_url = '/update_profile.php';
    $account_label = 'حسابي';
    $account_icon = '👤';
    $account_active = in_array($current_page, ['update_profile.php', 'profile.php']);
}
?>

<!-- استدعاء ملف التنسيق الخاص بشريط الجوال المطور -->
<link rel="stylesheet" href="/frontend/css/mobile-navigation.css">

<!-- الحاوية الرئيسية للشريط السفلي للهواتف -->
<nav class="seawork-mobile-bottom-nav" aria-label="شريط التنقل السريع للهاتف">
    
    <!-- 1. المعرض والوظائف -->
    <a href="/info.jobs.php" class="seawork-mob-nav-item <?= ($current_page === 'info.jobs.php') ? 'active' : '' ?>" <?= ($current_page === 'info.jobs.php') ? 'aria-current="page"' : '' ?> title="المعرض والوظائف">
        <span class="nav-icon">📋</span>
        <span class="nav-label">الوظائف</span>
    </a>

    <!-- 2. الاختبارات العملية -->
    <a href="/tests.php" class="seawork-mob-nav-item <?= ($current_page === 'tests.php') ? 'active' : '' ?>" <?= ($current_page === 'tests.php') ? 'aria-current="page"' : '' ?> title="الاختبارات العملية">
        <span class="nav-icon">🧪</span>
        <span class="nav-label">الاختبارات</span>
    </a>

    <!-- 3. زر الإضافة الأوسط البارز -->
    <a href="/show.php#newPostBox" class="seawork-mob-center-slot" aria-label="أضف إعلانًا أو منشورًا" title="إضافة منشور أو وظيفة" <?= ($current_page === 'show.php') ? 'aria-current="location"' : '' ?>>
        <div class="seawork-mob-center-btn">
            <span>+</span>
        </div>
        <span class="center-label">أضف إعلان</span>
    </a>

    <!-- 4. الصفحة الرئيسية -->
    <a href="/main.php" class="seawork-mob-nav-item <?= ($current_page === 'main.php' || $current_page === 'index.php') ? 'active' : '' ?>" <?= ($current_page === 'main.php' || $current_page === 'index.php') ? 'aria-current="page"' : '' ?> title="الصفحة الرئيسية">
        <span class="nav-icon" aria-hidden="true">🏠</span>
        <span class="nav-label">الرئيسية</span>
    </a>

    <!-- 5. الحساب / تسجيل الدخول الديناميكي -->
    <a href="<?= htmlspecialchars($account_url, ENT_QUOTES, 'UTF-8') ?>" class="seawork-mob-nav-item <?= $account_active ? 'active' : '' ?>" <?= $account_active ? 'aria-current="page"' : '' ?> title="<?= htmlspecialchars($account_label, ENT_QUOTES, 'UTF-8') ?>">
        <span class="nav-icon"><?= $account_icon ?></span>
        <span class="nav-label"><?= htmlspecialchars($account_label, ENT_QUOTES, 'UTF-8') ?></span>
    </a>

</nav>
