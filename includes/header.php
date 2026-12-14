<?php
if (!function_exists('app_url')) {
    require_once __DIR__ . '/../config/config.php';
}
?><header class="site-header">
  <a class="brand" href="<?= e(app_url('main.php')) ?>">SEAWORK</a>
  <nav aria-label="التنقل الرئيسي">
    <a href="<?= e(app_url('main.php')) ?>">الرئيسية</a>
    <a href="<?= e(app_url('info.jobs.php')) ?>">الوظائف</a>
    <a href="<?= e(app_url('show.php')) ?>">المجتمع</a>
    <?php if (!empty($_SESSION['logged_in'])): ?>
      <a href="<?= e(app_url('sales1.php')) ?>">إضافة وظيفة</a>
      <a href="<?= e(app_url('pass.php')) ?>">تغيير كلمة المرور</a>
    <?php else: ?>
      <a href="<?= e(app_url('login.php?mode=login')) ?>">تسجيل الدخول</a>
    <?php endif; ?>
  </nav>
</header>
