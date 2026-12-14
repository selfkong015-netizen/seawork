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
    <a href="/info.jobs.php" class="seawork-mob-nav-item <?= ($current_page === 'info.jobs.php') ? 'active' : '' ?>" title="المعرض والوظائف">
        <span class="nav-icon">📋</span>
        <span class="nav-label">الوظائف</span>
    </a>

    <!-- 2. الاختبارات العملية -->
    <a href="/tests.php" class="seawork-mob-nav-item <?= ($current_page === 'tests.php') ? 'active' : '' ?>" title="الاختبارات العملية">
        <span class="nav-icon">🧪</span>
        <span class="nav-label">الاختبارات</span>
    </a>

    <!-- 3. زر الإضافة الأوسط البارز (+ نمط السوق المفتوح) -->
    <a href="/show.php#newPostBox" class="seawork-mob-center-slot" title="إضافة منشور أو وظيفة">
        <div class="seawork-mob-center-btn">
            <span>+</span>
        </div>
        <span class="center-label">أضف إعلان</span>
    </a>

    <!-- 4. الملف الشخصي والخريطة التفاعلية -->
    <button type="button" class="seawork-mob-nav-item" onclick="if(typeof openProfileMapModal === 'function'){ openProfileMapModal(); } else { window.location.href='/update_profile.php'; }" title="الملف الشخصي">
        <span class="nav-icon">👤</span>
        <span class="nav-label">الملف</span>
    </button>

    <!-- 5. الحساب / تسجيل الدخول الديناميكي -->
    <a href="<?= htmlspecialchars($account_url, ENT_QUOTES, 'UTF-8') ?>" class="seawork-mob-nav-item <?= $account_active ? 'active' : '' ?>" title="<?= htmlspecialchars($account_label, ENT_QUOTES, 'UTF-8') ?>">
        <span class="nav-icon"><?= $account_icon ?></span>
        <span class="nav-label"><?= htmlspecialchars($account_label, ENT_QUOTES, 'UTF-8') ?></span>
    </a>

</nav>
