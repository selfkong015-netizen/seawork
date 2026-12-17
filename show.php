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
    $youtube_url = trim($_POST["youtube_url"] ?? "");

    // اسم المستخدم
    $author = $_SESSION["username"] ?? "زائر";
    $image_path = "";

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

        // رفع الصورة إذا تم إرفاقها مع التحقق من الحجم والمحتوى الحقيقي.
        if (isset($_FILES['post_image']) && (int)($_FILES['post_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['post_image'];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $message = "تعذر استلام الصورة المرفقة.";
                $messageType = "error";
            } elseif ((int)($file['size'] ?? 0) <= 0 || (int)$file['size'] > 5 * 1024 * 1024) {
                $message = "حجم الصورة غير صالح أو يتجاوز الحد المسموح (5 ميغابايت).";
                $messageType = "error";
            } else {
                $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                $image_info = @getimagesize($file['tmp_name']);
                $allowed_mimes = [
                    'image/jpeg' => ['jpg', 'jpeg'],
                    'image/png' => ['png'],
                    'image/gif' => ['gif'],
                    'image/webp' => ['webp']
                ];

                if (!isset($allowed_mimes[$mime]) || !in_array($ext, $allowed_mimes[$mime], true) || !$image_info || ($image_info['mime'] ?? '') !== $mime) {
                    $message = "محتوى الصورة المرفقة غير صالح أو غير مدعوم.";
                    $messageType = "error";
                } else {
                    $upload_dir = __DIR__ . '/uploads';
                    if (!is_dir($upload_dir) && !@mkdir($upload_dir, 0755, true) && !is_dir($upload_dir)) {
                        $message = "تعذر إنشاء مجلد رفع الصور.";
                        $messageType = "error";
                    } else {
                        $new_name = bin2hex(random_bytes(16)) . '.' . $ext;
                        $target = $upload_dir . '/' . $new_name;
                        if (move_uploaded_file($file['tmp_name'], $target)) {
                            $image_path = 'uploads/' . $new_name;
                        } else {
                            $message = "تعذر حفظ الصورة المرفقة.";
                            $messageType = "error";
                        }
                    }
                }
            }
        }

        if ($messageType !== "error") {
            // الحماية من SQL Injection
            $stmt = $conn->prepare(
                "INSERT INTO iposts (title, content, author, image, youtube_url)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssss",
                $title,
                $content,
                $author,
                $image_path,
                $youtube_url
            );

            if ($stmt->execute()) {

                $message = "تم نشر المنشور بنجاح.";
                $messageType = "success";

            } else {

                $message = "حدث خطأ أثناء نشر المنشور: " . $stmt->error;
                $messageType = "error";
            }

            $stmt->close();
        }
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

    <title>منتدى وظائف وفرص عمل | SEAWORK (سيورك)</title>
    <meta name="description" content="منتدى وظائف وفرص عمل ومقالات مهنية في SEAWORK (سيورك). شارك فرصة حقيقية، وناقش مسارك المهني، وتبادل الخبرات مع المجتمع.">
    <meta name="keywords" content="منتدى وظائف, وظائف, فرص عمل, SEAWORK, سيورك, التوظيف, مقالات مهنية">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="https://seawork-team.freehosting.dev/show.php">
    <meta property="og:title" content="منتدى وظائف وفرص عمل | SEAWORK (سيورك)">
    <meta property="og:description" content="منتدى مهني لمشاركة الوظائف والمقالات وتبادل الخبرات في SEAWORK (سيورك).">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://seawork-team.freehosting.dev/show.php">
    <meta property="og:site_name" content="SEAWORK">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="منتدى وظائف وفرص عمل | SEAWORK (سيورك)">
    <meta name="twitter:description" content="شارك الوظائف والمقالات المهنية وتبادل الخبرات في منتدى SEAWORK (سيورك).">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/frontend/css/job.css?v=2.1">

    <style>
        /* =========================================================
           تنسيقات المنتدى بالنمط الاحترافي الشائع (Forum Thread Strips)
           ========================================================= */
        .forum-wrapper {
            max-width: 1120px;
            margin: 25px auto 45px;
            padding: 0 16px;
        }
        .forum-top-bar {
            background: linear-gradient(135deg, #162442, #101a30);
            border: 1px solid rgba(77, 184, 255, 0.25);
            border-radius: 14px;
            padding: 20px 24px;
            margin-bottom: 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.35);
        }
        .forum-title-group h1 {
            color: #00c6ff;
            font-size: 24px;
            margin: 0 0 6px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .forum-title-group p {
            color: #94a3b8;
            font-size: 14px;
            margin: 0;
            line-height: 1.6;
        }
        .forum-actions-group {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .btn-new-topic {
            background: linear-gradient(90deg, #00c6ff, #0072ff);
            color: #fff !important;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: bold;
            font-size: 14px;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            text-decoration: none;
        }
        .btn-new-topic:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 198, 255, 0.4);
        }
        .btn-forum-secondary {
            background: rgba(255,255,255,0.08);
            color: #cbd5e1 !important;
            border: 1px solid rgba(255,255,255,0.15);
            padding: 9px 15px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }
        .btn-forum-secondary:hover {
            background: rgba(255,255,255,0.16);
            color: #fff !important;
        }
        .forum-search-box {
            margin-bottom: 18px;
            position: relative;
        }
        .forum-search-box input {
            width: 100%;
            box-sizing: border-box;
            padding: 13px 44px 13px 18px;
            background: #111c33;
            border: 1px solid rgba(77,184,255,0.22);
            border-radius: 10px;
            color: #fff;
            font-size: 15px;
            font-family: inherit;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .forum-search-box input:focus {
            border-color: #00c6ff;
            box-shadow: 0 0 12px rgba(0,198,255,0.25);
        }
        .forum-search-box .search-icon {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #00c6ff;
            font-size: 17px;
            pointer-events: none;
        }
        .forum-threads-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .forum-thread-strip {
            background: #111c33;
            border: 1px solid rgba(77, 184, 255, 0.2);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.25s ease;
            box-shadow: 0 4px 16px rgba(0,0,0,0.22);
        }
        .forum-thread-strip:hover {
            border-color: rgba(0, 198, 255, 0.45);
            box-shadow: 0 6px 20px rgba(0, 198, 255, 0.15);
        }
        .forum-thread-strip.is-open {
            border-color: #00c6ff;
            box-shadow: 0 8px 25px rgba(0, 198, 255, 0.25);
        }
        .strip-header {
            padding: 16px 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            gap: 16px;
            user-select: none;
            background: rgba(17, 28, 51, 0.95);
            transition: background 0.2s;
        }
        button.strip-header {
            width: 100%;
            border: 0;
            color: inherit;
            font: inherit;
            text-align: right;
        }
        .strip-header:focus-visible {
            outline: 3px solid #38bdf8;
            outline-offset: 2px;
        }
        .strip-header:hover {
            background: rgba(26, 44, 76, 0.95);
        }
        .is-open .strip-header {
            background: rgba(24, 42, 74, 0.98);
        }
        .strip-right {
            display: flex;
            align-items: center;
            gap: 14px;
            flex: 1;
            min-width: 0;
        }
        .strip-type-badge {
            width: 44px;
            height: 44px;
            min-width: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.25);
        }
        .badge-video { background: linear-gradient(135deg, #ef4444, #b91c1c); color: #fff; }
        .badge-image { background: linear-gradient(135deg, #10b981, #047857); color: #fff; }
        .badge-article { background: linear-gradient(135deg, #0ea5e9, #0369a1); color: #fff; }

        .strip-main-info {
            flex: 1;
            min-width: 0;
        }
        .strip-title {
            color: #f8fafc;
            font-size: 16.5px;
            font-weight: 700;
            margin: 0 0 5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: color 0.2s;
        }
        .forum-thread-strip:hover .strip-title {
            color: #38bdf8;
        }
        .strip-meta {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            color: #94a3b8;
            font-size: 12.5px;
        }
        .strip-meta-author {
            color: #38bdf8;
            font-weight: 600;
        }
        .strip-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }
        .strip-expand-pill {
            background: rgba(0, 198, 255, 0.1);
            color: #00c6ff;
            border: 1px solid rgba(0, 198, 255, 0.3);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all 0.25s ease;
        }
        .strip-header:hover .strip-expand-pill {
            background: rgba(0, 198, 255, 0.25);
            color: #fff;
            border-color: #00c6ff;
        }
        .strip-arrow-icon {
            display: inline-block;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-size: 11px;
        }
        .is-open .strip-arrow-icon {
            transform: rotate(180deg);
        }

        .strip-content-body {
            display: none;
            padding: 24px;
            border-top: 1px solid rgba(77, 184, 255, 0.15);
            background: #0c1527;
            animation: threadSlideDown 0.3s ease-out;
        }
        @keyframes threadSlideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .post-author-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(17, 28, 51, 0.6);
            padding: 12px 18px;
            border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.06);
            margin-bottom: 18px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .author-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .author-avatar-badge {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #00c6ff, #0072ff);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        }
        .author-name-text {
            color: #f1f5f9;
            font-weight: 700;
            font-size: 14.5px;
        }
        .author-role-tag {
            font-size: 11.5px;
            color: #38bdf8;
            background: rgba(56, 189, 248, 0.12);
            padding: 2px 8px;
            border-radius: 4px;
            margin-right: 6px;
        }
        .post-id-tag {
            color: #64748b;
            font-size: 12.5px;
            font-family: monospace;
        }
        .post-text-body {
            color: #cbd5e1;
            font-size: 15.5px;
            line-height: 1.9;
            white-space: pre-line;
            margin-bottom: 20px;
            text-align: right;
            word-break: break-word;
        }
        .post-media-wrap {
            margin: 20px 0;
            text-align: center;
        }
        .post-media-wrap img {
            max-width: 100%;
            max-height: 480px;
            border-radius: 10px;
            border: 1px solid rgba(77, 184, 255, 0.3);
            box-shadow: 0 6px 20px rgba(0,0,0,0.4);
            object-fit: contain;
        }
        .post-video-container {
            max-width: 750px;
            margin: 18px auto;
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            border-radius: 12px;
            background: #000;
            box-shadow: 0 8px 25px rgba(0,0,0,0.5);
        }
        .post-video-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
        }
        .strip-footer-tools {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid rgba(255,255,255,0.08);
            padding-top: 16px;
            margin-top: 18px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .btn-strip-tool {
            background: rgba(255,255,255,0.06);
            color: #94a3b8;
            border: 1px solid rgba(255,255,255,0.1);
            padding: 7px 15px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            font-family: inherit;
        }
        .btn-strip-tool:hover {
            background: rgba(0, 198, 255, 0.15);
            color: #00c6ff;
            border-color: rgba(0, 198, 255, 0.35);
        }
        .collapse-tool-btn {
            color: #f87171 !important;
            border-color: rgba(248, 113, 113, 0.25) !important;
            background: rgba(248, 113, 113, 0.08) !important;
        }
        .collapse-tool-btn:hover {
            background: rgba(248, 113, 113, 0.2) !important;
            color: #fca5a5 !important;
            border-color: rgba(248, 113, 113, 0.45) !important;
        }
        .new-post-collapsible {
            display: none;
            background: #111c33;
            border: 1px solid rgba(77, 184, 255, 0.3);
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.35);
            animation: threadSlideDown 0.3s ease-out;
        }
        .new-post-collapsible.active {
            display: block;
        }
    </style>
          
         

</head>


<body>

<?php include 'includes/header.php'; ?>

<main>

<div class="forum-wrapper">

    <!-- شريط رأس المنتدى الاحترافي -->
    <div class="forum-top-bar">
        <div class="forum-title-group">
            <h1>💬 منتدى وظائف وفرص العمل والمقالات المهنية</h1>
            <p>منتدى SEAWORK (سيورك) لمشاركة الوظائف وفرص العمل، واستكشاف المقالات والفيديوهات المهنية وتبادل الخبرات مع المجتمع.</p>
        </div>
        <div class="forum-actions-group">
            <button type="button" class="btn-new-topic" onclick="toggleNewPostBox()">
                <span>➕</span> <span>موضوع جديد</span>
            </button>
            <button type="button" class="btn-forum-secondary" onclick="expandAllForumTopics()">
                <span>⤢</span> <span>توسيع الكل</span>
            </button>
            <button type="button" class="btn-forum-secondary" onclick="collapseAllForumTopics()">
                <span>⤡</span> <span>طي الكل</span>
            </button>
        </div>
    </div>

    <!-- رسائل النظام والتنبيهات -->
    <?php if ($message !== ""): ?>
        <div class="forum-message <?= $messageType === 'success' ? 'success' : 'error' ?>" style="margin-bottom:20px;">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- نموذج إنشاء منشور جديد (لوحة منسدلة أنيقة) -->
    <div class="new-post-collapsible" id="newPostBox">
        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid rgba(77,184,255,0.25); padding-bottom:12px; margin-bottom:18px;">
            <h3 style="color:#00c6ff; margin:0; font-size:18px; font-weight:bold;">✍️ إضافة موضوع جديد للمنتدى</h3>
            <button type="button" onclick="toggleNewPostBox()" style="background:none; border:none; color:#94a3b8; font-size:22px; cursor:pointer;" title="إغلاق">&times;</button>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <div style="margin-bottom:14px;">
                <label style="display:block; margin-bottom:6px; color:#cbd5e1; font-weight:600; font-size:14px;">عنوان الموضوع:</label>
                <input
                    type="text"
                    name="title"
                    placeholder="اكتب عنواناً معبراً وموجزاً لموضوعك..."
                    maxlength="120"
                    required
                    style="width:100%; box-sizing:border-box; padding:12px 14px; border-radius:8px; background:#0f172a; color:#fff; border:1px solid rgba(255,255,255,0.15); outline:none;"
                >
            </div>

            <div style="margin-bottom:14px;">
                <label style="display:block; margin-bottom:6px; color:#cbd5e1; font-weight:600; font-size:14px;">محتوى الموضوع أو الاستفسار:</label>
                <textarea
                    name="content"
                    placeholder="اكتب التفاصيل الكاملة للموضوع أو النصائح أو الفرصة الوظيفية..."
                    rows="5"
                    required
                    style="width:100%; box-sizing:border-box; padding:12px 14px; border-radius:8px; background:#0f172a; color:#fff; border:1px solid rgba(255,255,255,0.15); outline:none; resize:vertical;"
                ></textarea>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:15px; margin-bottom:18px;">
                <div>
                    <label style="display:block; margin-bottom:6px; color:#38bdf8; font-size:13.5px; font-weight:bold;">🖼️ صورة مرفقة (اختياري):</label>
                    <input type="file" name="post_image" accept="image/*" style="width:100%; box-sizing:border-box; padding:9px; border-radius:8px; background:#0f172a; color:#cbd5e1; border:1px solid rgba(255,255,255,0.15);">
                </div>
                <div>
                    <label style="display:block; margin-bottom:6px; color:#38bdf8; font-size:13.5px; font-weight:bold;">🎥 رابط يوتيوب (اختياري):</label>
                    <input type="url" name="youtube_url" placeholder="https://www.youtube.com/watch?v=..." style="width:100%; box-sizing:border-box; padding:10px; border-radius:8px; background:#0f172a; color:#fff; border:1px solid rgba(255,255,255,0.15); outline:none;">
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn-forum-secondary" onclick="toggleNewPostBox()">إلغاء</button>
                <button type="submit" class="btn-new-topic">🚀 نشر الموضوع الآن</button>
            </div>
        </form>
    </div>

    <!-- شريط البحث الفوري في الموضوعات -->
    <div class="forum-search-box">
        <span class="search-icon">🔍</span>
        <input type="text" id="forumSearchInput" placeholder="ابحث في عناوين ومحتويات موضوعات المنتدى والكتّاب..." onkeyup="filterForumTopics()">
    </div>

    <!-- قائمة موضوعات المنتدى بالنمط الشريطي الأفقي المتمدد -->
    <div class="forum-threads-list" id="forumThreadsList">

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($post = $result->fetch_assoc()): ?>
                <?php
                $pid = (int)$post['post_id'];
                $post_img = !empty($post['image']) ? attachment_url($post['image']) : '';
                $embed_video = !empty($post['youtube_url']) ? get_youtube_embed_url($post['youtube_url']) : '';
                $author_name = !empty($post['author']) ? $post['author'] : 'عضو مجتمع';
                $initial = mb_substr($author_name, 0, 1, 'UTF-8');

                $badge_class = 'badge-article';
                $badge_icon = '📝';
                $type_tag = 'مقال ونقاش';

                if (!empty($embed_video)) {
                    $badge_class = 'badge-video';
                    $badge_icon = '🎥';
                    $type_tag = 'فيديو تعليمي';
                } elseif (!empty($post_img)) {
                    $badge_class = 'badge-image';
                    $badge_icon = '🖼️';
                    $type_tag = 'مرفق صورة';
                }
                ?>

                <div class="forum-thread-strip" id="topic-<?= $pid ?>" data-title="<?= htmlspecialchars(mb_strtolower($post['title']), ENT_QUOTES, 'UTF-8') ?>" data-author="<?= htmlspecialchars(mb_strtolower($author_name), ENT_QUOTES, 'UTF-8') ?>" data-content="<?= htmlspecialchars(mb_strtolower($post['content']), ENT_QUOTES, 'UTF-8') ?>">
                    
                    <!-- شريط الموضوع الرئيسي القابل للنقر والتمدد -->
                    <button type="button" class="strip-header" aria-expanded="false" aria-controls="topic-body-<?= $pid ?>" onclick="toggleForumTopic(<?= $pid ?>)">
                        <div class="strip-right">
                            <div class="strip-type-badge <?= $badge_class ?>" title="<?= $type_tag ?>">
                                <?= $badge_icon ?>
                            </div>
                            <div class="strip-main-info">
                                <h2 class="strip-title">
                                    <?= htmlspecialchars($post["title"], ENT_QUOTES, 'UTF-8') ?>
                                </h2>
                                <div class="strip-meta">
                                    <span class="strip-meta-author">👤 <?= htmlspecialchars($author_name, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if (!empty($post['created_at'])): ?>
                                        <span>🕒 <?= htmlspecialchars(substr($post['created_at'], 0, 16), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                    <span style="color:#64748b;"><?= htmlspecialchars(mb_strimwidth($post['content'], 0, 85, '...'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="strip-left">
                            <span class="strip-expand-pill">
                                <span>قراءة وتفاصيل</span>
                                <span class="strip-arrow-icon">▼</span>
                            </span>
                        </div>
                    </button>

                    <!-- محتوى الموضوع المتمدد -->
                    <div id="topic-body-<?= $pid ?>" class="strip-content-body">
                        <!-- شريط الكاتب والمعلومات -->
                        <div class="post-author-box">
                            <div class="author-profile">
                                <div class="author-avatar-badge"><?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?></div>
                                <div>
                                    <span class="author-name-text"><?= htmlspecialchars($author_name, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="author-role-tag">مشارك معتمد</span>
                                </div>
                            </div>
                            <div class="post-id-tag">#الموضوع <?= $pid ?></div>
                        </div>

                        <!-- نص الموضوع الكامل -->
                        <div class="post-text-body">
                            <?= nl2br(htmlspecialchars($post["content"], ENT_QUOTES, 'UTF-8')) ?>
                        </div>

                        <!-- صورة مرفقة إن وجدت -->
                        <?php if ($post_img): ?>
                            <div class="post-media-wrap">
                                <img src="<?= htmlspecialchars($post_img, ENT_QUOTES, 'UTF-8') ?>" alt="صورة المقال" loading="lazy">
                            </div>
                        <?php endif; ?>

                        <!-- فيديو يوتيوب إن وجد -->
                        <?php if ($embed_video): ?>
                            <div class="post-video-container">
                                <iframe src="<?= htmlspecialchars($embed_video, ENT_QUOTES, 'UTF-8') ?>" allowfullscreen loading="lazy"></iframe>
                            </div>
                        <?php endif; ?>

                        <!-- أدوات المشاركة والطي -->
                        <div class="strip-footer-tools">
                            <div style="display:flex; gap:10px; align-items:center;">
                                <button type="button" class="btn-strip-tool collapse-tool-btn" onclick="toggleForumTopic(<?= $pid ?>)">
                                    ▲ طي المشاركة
                                </button>
                                <button type="button" class="btn-strip-tool" onclick="copyForumLink(<?= $pid ?>, this)">
                                    🔗 نسخ الرابط
                                </button>
                            </div>
                            <span style="color:#64748b; font-size:12.5px;">منصة وتجمع SEAWORK المهني</span>
                        </div>
                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div style="text-align:center; padding:40px 20px; background:#111c33; border-radius:12px; border:1px dashed rgba(77,184,255,0.3); color:#94a3b8;">
                <div style="font-size:36px; margin-bottom:10px;">📋</div>
                <h3 style="color:#00c6ff; font-size:18px; margin-bottom:6px;">لا توجد موضوعات في المنتدى حالياً</h3>
                <p style="font-size:14px; margin-bottom:16px;">كن أول من يشارك موضوعاً أو يطرح استفساراً في المنتدى!</p>
                <button type="button" class="btn-new-topic" onclick="toggleNewPostBox()">➕ أضف موضوعاً الآن</button>
            </div>

        <?php endif; ?>

    </div>

    <!-- قوانين المنتدى في أسفل الصفحة -->
    <section class="rules" style="margin-top:35px; background:rgba(24,38,65,0.85); border-radius:12px; padding:22px 26px; border:1px solid rgba(77,184,255,0.2);">
        <h3 style="color:#00c6ff; font-size:18px; margin-top:0; margin-bottom:12px; font-weight:bold;">📌 إرشادات وقوانين المشاركة في المنتدى</h3>
        <ul style="color:#cbd5e1; font-size:14px; line-height:1.9; margin:0; padding-right:20px;">
            <li>احرص على مشاركة الوظائف الحقيقية والفرص الموثوقة لخدمة زملائك في المجتمع.</li>
            <li>الالتزام بآداب الحوار والاحترام المتبادل بين كافة الأعضاء والشركات.</li>
            <li>يُمنع منعاً باتاً نشر الإعلانات المزعجة أو الروابط الاحتيالية أو الكلمات المسيئة.</li>
            <li>احرص على استخدام عناوين واضحة للموضوعات تعكس محتواها بدقة ليسهل البحث عنها.</li>
        </ul>
    </section>

</div>

<?php include 'includes/footer.php'; ?>

</main>

<script>
// دالة فتح وإغلاق شريط الموضوع في المنتدى
function toggleForumTopic(id) {
    const strip = document.getElementById('topic-' + id);
    if (!strip) return;
    const body = strip.querySelector('.strip-content-body');
    const trigger = strip.querySelector('.strip-header');
    const isOpen = strip.classList.contains('is-open');

    if (isOpen) {
        body.style.display = 'none';
        strip.classList.remove('is-open');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
    } else {
        body.style.display = 'block';
        strip.classList.add('is-open');
        if (trigger) trigger.setAttribute('aria-expanded', 'true');
    }
}

// توسيع كافة الموضوعات
function expandAllForumTopics() {
    document.querySelectorAll('.forum-thread-strip').forEach(strip => {
        const body = strip.querySelector('.strip-content-body');
        if (body) {
            body.style.display = 'block';
            strip.classList.add('is-open');
            const trigger = strip.querySelector('.strip-header');
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
        }
    });
}

// طي كافة الموضوعات
function collapseAllForumTopics() {
    document.querySelectorAll('.forum-thread-strip').forEach(strip => {
        const body = strip.querySelector('.strip-content-body');
        if (body) {
            body.style.display = 'none';
            strip.classList.remove('is-open');
            const trigger = strip.querySelector('.strip-header');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        }
    });
}

// إظهار وإخفاء نموذج إنشاء موضوع جديد
function toggleNewPostBox() {
    const box = document.getElementById('newPostBox');
    if (!box) return;
    box.classList.toggle('active');
    if (box.classList.contains('active')) {
        box.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const titleInput = box.querySelector('input[name="title"]');
        if (titleInput) titleInput.focus();
    }
}

// البحث الفوري والتصفية في موضوعات المنتدى
function filterForumTopics() {
    const query = (document.getElementById('forumSearchInput').value || '').trim().toLowerCase();
    const strips = document.querySelectorAll('.forum-thread-strip');

    strips.forEach(strip => {
        const title = strip.getAttribute('data-title') || '';
        const author = strip.getAttribute('data-author') || '';
        const content = strip.getAttribute('data-content') || '';

        if (query === '' || title.includes(query) || author.includes(query) || content.includes(query)) {
            strip.style.display = 'block';
        } else {
            strip.style.display = 'none';
        }
    });
}

// نسخ رابط الموضوع
function copyForumLink(id, btn) {
    const url = window.location.origin + window.location.pathname + '#topic-' + id;
    navigator.clipboard.writeText(url).then(() => {
        const originalText = btn.innerHTML;
        btn.innerHTML = '✅ تم النسخ!';
        btn.style.color = '#10b981';
        setTimeout(() => {
            btn.innerHTML = originalText;
            btn.style.color = '';
        }, 2000);
    }).catch(() => {
        alert('رابط الموضوع: ' + url);
    });
}

// فتح الموضوع تلقائياً إذا كان في الـ Hash
window.addEventListener('load', () => {
    if (window.location.hash) {
        const targetId = window.location.hash.replace('#topic-', '');
        if (targetId && !isNaN(targetId)) {
            toggleForumTopic(targetId);
            const targetEl = document.getElementById('topic-' + targetId);
            if (targetEl) {
                targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    }
});
</script>


<script src="/frontend/js/job.js?v=3.0"></script>

</body>

</html>

<?php

$conn->close();

?>
