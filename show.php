<?php
session_start();

include 'config/config.php';

$message = "";
$messageType = "";

/*
|--------------------------------------------------------------------------
| الكلمات المسيئة
|--------------------------------------------------------------------------
| يمكنك إضافة كلمات أخرى داخل هذه القائمة.
*/
$badWords = [
    "غبي",
    "أحمق",
    "تافه",
    "حمار",
    "كلب",
    "سخيف",
    "قحبة",
    "فتال",
    
    

];


/*
|--------------------------------------------------------------------------
| فحص النص
|--------------------------------------------------------------------------
*/
function containsBadWords($text, $badWords)
{
    $text = mb_strtolower($text, 'UTF-8');

    foreach ($badWords as $word) {

        if (mb_stripos($text, $word, 0, 'UTF-8') !== false) {
            return true;
        }
    }

    return false;
}


/*
|--------------------------------------------------------------------------
| إضافة منشور
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST["title"] ?? "");
    $content = trim($_POST["content"] ?? "");

    // اسم المستخدم
    $author = $_SESSION["username"] ?? "زائر";


    // التحقق من الحقول
    if ($title === "" || $content === "") {

        $message = "يرجى كتابة عنوان ومحتوى المنشور.";
        $messageType = "error";

    }

    // فحص الكلمات المسيئة
    elseif (
        containsBadWords($title, $badWords) ||
        containsBadWords($content, $badWords)
    ) {

        $message = "⚠️ لا يسمح باستخدام الكلمات المسيئة في المنتدى.";
        $messageType = "error";

    }

    else {

        // الحماية من SQL Injection
        $stmt = $conn->prepare(
            "INSERT INTO iposts (title, content, author)
             VALUES (?, ?, ?)"
        );

        $stmt->bind_param(
            "sss",
            $title,
            $content,
            $author
        );

        if ($stmt->execute()) {

            $message = "تم نشر المنشور بنجاح.";
            $messageType = "success";

        } else {

            $message = "حدث خطأ أثناء نشر المنشور.";
            $messageType = "error";
        }

        $stmt->close();
    }
}


/*
|--------------------------------------------------------------------------
| دوال مساعدة لاستخراج رابط يوتيوب والمسارات
|--------------------------------------------------------------------------
*/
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

/*
|--------------------------------------------------------------------------
| جلب المنشورات والمقالات من قاعدة البيانات
|--------------------------------------------------------------------------
*/
$result = $conn->query(
    "SELECT * FROM iposts ORDER BY post_id DESC"
);

?>

<!DOCTYPE html>

<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>منتدى الوظائف والمقالات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
   

    <link rel="stylesheet"
          href="/jops/frontend/css/job.css">
          
         

    <?php include 'includes/header.php'; ?>

</head>


<body>

<main>


<!-- =========================
     عنوان المنتدى
========================= -->

<section class="forum-header">

    <h1>منتدى الوظائف والمقالات</h1>

    <p>
        شارك الوظائف، استكشف المقالات والفيديوهات التعليمية،
        وتبادل الخبرات مع أعضاء مجتمع SEAWORK.
    </p>

</section>


<!-- =========================
     رسالة النظام
========================= -->

<?php if ($message !== ""): ?>

    <div class="forum-message <?= $messageType ?>">

        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>

    </div>

<?php endif; ?>


<!-- =========================
     إنشاء منشور
========================= -->

<section class="new-post">

    <h2>إنشاء منشور جديد</h2>

    <form method="POST">

        <input
            type="text"
            name="title"
            placeholder="عنوان المنشور"
            maxlength="100"
            required
        >

        <textarea
            name="content"
            placeholder="اكتب الوظيفة أو رأيك أو استفسارك..."
            required
        ></textarea>

        <button type="submit">
            نشر
        </button>

    </form>

</section>


<!-- =========================
     أحدث الوظائف
========================= -->

<section class="latest-jobs">

    <h2>أحدث الوظائف</h2>

    <div class="jobs-grid">
        <div class="job-card">

            <h3>مطور مواقع Front-End</h3>

            <p>الشركة: شركة المستقبل</p>

            <p>المدينة: صنعاء</p>

            <p>الراتب: 1200 دولار</p>

            <button onclick="window.location.href='info.jobs.php';">عرض التفاصيل</button>

        </div>


        <div class="job-card">

            <h3>مصمم جرافيك</h3>

            <p>الشركة: الإبداع</p>

            <p>المدينة: عدن</p>

            <p>الراتب: 900 دولار</p>

            <button onclick="window.location.href='info.jobs.php';">عرض التفاصيل</button>

        </div>


        <div class="job-card">

            <h3>محاسب مالي</h3>

            <p>الشركة: الخليج</p>

            <p>المدينة: تعز</p>

            <p>الراتب: 1000 دولار</p>

            <button onclick="window.location.href='info.jobs.php';">عرض التفاصيل</button>

        </div>
    </div>

</section>


<!-- =========================
     المنشورات والمقالات من قاعدة البيانات
========================= -->

<section class="forum-posts">

    <h2>آخر المنشورات والمقالات</h2>


    <?php if ($result && $result->num_rows > 0): ?>

        <?php while ($post = $result->fetch_assoc()): ?>
            <?php
            $post_img = !empty($post['image']) ? attachment_url($post['image']) : '';
            $embed_video = !empty($post['youtube_url']) ? get_youtube_embed_url($post['youtube_url']) : '';
            ?>
            <div class="post" style="margin-bottom:25px; padding:22px; background:#182641; border-radius:14px; border:1px solid rgba(77,184,255,0.25); box-shadow:0 8px 25px rgba(0,0,0,0.3); text-align:right;">

                <h3 style="color:#00c6ff; margin-top:0; font-size:22px;">
                    <?= htmlspecialchars($post["title"], ENT_QUOTES, 'UTF-8') ?>
                </h3>

                <p style="color:#e2e8f0; line-height:1.8; font-size:16px; white-space:pre-line;">
                    <?= htmlspecialchars($post["content"], ENT_QUOTES, 'UTF-8') ?>
                </p>

                <?php if ($post_img): ?>
                    <div style="margin:15px 0; text-align:center;">
                        <img src="<?= htmlspecialchars($post_img, ENT_QUOTES, 'UTF-8') ?>" alt="صورة المقال" style="max-width:100%; max-height:480px; border-radius:10px; border:1px solid #4db8ff; object-fit:cover;">
                    </div>
                <?php endif; ?>

                <?php if ($embed_video): ?>
                    <div style="position:relative; padding-bottom:56.25%; height:0; overflow:hidden; border-radius:12px; margin:15px 0; background:#000; box-shadow:0 8px 25px rgba(0,0,0,0.5);">
                        <iframe src="<?= htmlspecialchars($embed_video, ENT_QUOTES, 'UTF-8') ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="position:absolute; top:0; left:0; width:100%; height:100%;"></iframe>
                    </div>
                <?php endif; ?>

                <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid rgba(255,255,255,0.1); padding-top:12px; margin-top:15px; color:#94a3b8; font-size:14px;">
                    <span><strong>بواسطة:</strong> <?= htmlspecialchars($post["author"] ?? 'زائر', ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if (!empty($post['created_at'])): ?>
                        <span>🕒 <?= htmlspecialchars($post['created_at'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

            </div>

        <?php endwhile; ?>


    <?php else: ?>

        <p>
            لا توجد منشورات حتى الآن.
        </p>

    <?php endif; ?>

</section>


<!-- =========================
     القوانين
========================= -->

<section class="rules">

    <h2>قوانين المنتدى</h2>

    <ul>

        <li>نشر الوظائف الحقيقية فقط.</li>

        <li>احترام جميع الأعضاء.</li>

        <li>منع الإعلانات المزعجة.</li>

        <li>عدم نشر معلومات مضللة.</li>

        <li>الالتزام بآداب الحوار.</li>

    </ul>

</section>


<!-- =========================
     الانضمام
========================= -->

<section class="hero">

    <h2>انضم إلى مجتمع SEAWORK</h2>

    <p>
        شارك خبراتك، ساعد الآخرين،
        واعثر على فرص عمل جديدة كل يوم.
    </p>

    <button onclick="window.location.href='login.php';" class="">
        إنشاء حساب
    </button>

</section>


<?php include 'includes/footer.php'; ?>

</main>


<script src="/jops/frontend/js/job.js"></script>

</body>

</html>

<?php

$conn->close();

?>