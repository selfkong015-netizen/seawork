<?php
/* =========================================================
   تطوير وتجهيز الفوتر النهائي المتكامل لمنصة SEAWORK
   ========================================================= */
?>
<link rel="stylesheet" href="/frontend/css/seawork-footer.css?v=1.0">
<footer class="site-footer">
    <div class="footer-top-container">
        <div class="footer-col about-col">
            <div class="footer-logo">
                <a href="/main.php" class="footer-logo-link" title="SEAWORK - الرئيسية">
                    <img src="/frontend/images/seawork-logo.png" alt="SeaWork" class="seawork-footer-logo">
                </a>
                <h2 class="footer-brand-sr">SEAWORK</h2>
                <span class="footer-brand-subtitle">منتدى الأعمال</span>
            </div>
            <p class="footer-desc">
                منصة SEAWORK هي البوابة الرقمية الأولى لربط الكفاءات والباحثين عن العمل بأفضل الشركات والمؤسسات التجارية في المنطقة.
            </p>
            <div class="social-links">
                <a href="#" aria-label="Twitter" title="تويتر">🌐</a>
                <a href="#" aria-label="LinkedIn" title="لينكد إن">💼</a>
                <a href="#" aria-label="Facebook" title="فيسبوك">📘</a>
                <a href="https://wa.me/967774316070" target="_blank" aria-label="WhatsApp" title="واتساب">💬</a>
            </div>
        </div>

        <div class="footer-col links-col">
            <h3>روابط سريعة</h3>
            <ul>
                <li><a href="/main.php">الرئيسية</a></li>
                <li><a href="/info.jobs.php">تصفح الوظائف</a></li>
                <li><a href="/show.php">منتدى الأعمال</a></li>
                <li><a href="/sales1.php">حساب الشركات</a></li>
                <li><a href="/tests.php"> EXSAM</a></li>
                <li><a href="/info.set.php">عن المنصة</a></li>
                <li><a href="/login.php">تسجيل الدخول</a></li>
            </ul>
        </div>

        <div class="footer-col categories-col">
            <h3>أهم التخصصات</h3>
            <ul>
                <li><a href="/info.jobs.php?search=تطوير+الويب">تطوير الويب والبرمجة</a></li>
                <li><a href="/info.jobs.php?search=تطوير+التطبيقات">تطوير تطبيقات الجوال</a></li>
                <li><a href="/info.jobs.php?search=التصميم">التصميم الجرافيكي</a></li>
                <li><a href="/info.jobs.php?search=المحاسبة">المحاسبة والمالية</a></li>
                <li><a href="/info.jobs.php?search=الأمن+السيبراني">الأمن السيبراني</a></li>
            </ul>
        </div>

        <div class="footer-col contact-col">
            <h3>تواصل معنا</h3>
            <ul class="contact-info-list">
                <li><span class="c-icon">📧</span> <a href="mailto:selfkong015@gmail.com">selfkong015@gmail.com</a></li>
                <li><span class="c-icon">📞</span> <a href="tel:774316070">774316070</a></li>
                <li><span class="c-icon">📍</span> صنعاء، اليمن</li>
                <li><span class="c-icon">⏰</span> خدمة 24/7 على مدار الأسبوع</li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom-bar">
        <div class="footer-bottom-container">
            <p>© <?= date('Y') ?> <strong>SEAWORK</strong>. جميع الحقوق محفوظة.</p>
            <div class="legal-links">
                <a href="#">سياسة الخصوصية</a> • 
                <a href="#">شروط الاستخدام</a> • 
                <a href="#">مركز المساعدة</a>
            </div>
        </div>
    </div>
</footer>

<?php
// إدراج شريط التنقل السفلي المطور للهواتف الذكية (مخفي تلقائياً على سطح المكتب)
include_once __DIR__ . '/mobile_nav.php';
?>
