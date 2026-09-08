<?php

session_start();
include 'config/config.php';

/* =========================================================
   أدوات عامة
   ========================================================= */
function manager_h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function attachment_url($value): string {
    $value = trim((string)$value);
    if ($value === '') return '';

    /* الملفات التي حفظها نظام SEAWORK داخل uploads */
    if (strpos($value, 'http://') === 0 || strpos($value, 'https://') === 0) {
        return $value;
    }

    $value = str_replace('\\', '/', $value);
    $value = ltrim($value, '/');

    if (strpos($value, 'uploads/') === 0) {
        return $value;
    }

    /* CV قديم مخزن كاسم ملف فقط في iusers */
    return 'uploads/' . $value;
}

function get_youtube_embed_url($url): string {
    $url = trim((string)$url);
    if ($url === '') return '';
    if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=|shorts\/))([\w-]{11})/', $url, $matches)) {
        return 'https://www.youtube.com/embed/' . $matches[1];
    }
    return '';
}

/* =========================================================
   تحديث بنية جدول iposts لدعم الصور وفيديوهات يوتيوب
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

    $post_cols = [];
    $col_res = $conn->query("SHOW COLUMNS FROM iposts");
    if ($col_res) {
        while($c = $col_res->fetch_assoc()) {
            $post_cols[] = $c['Field'];
        }
    }
    if (!in_array('image', $post_cols, true)) {
        $conn->query("ALTER TABLE iposts ADD COLUMN image VARCHAR(255) DEFAULT NULL");
    }
    if (!in_array('youtube_url', $post_cols, true)) {
        $conn->query("ALTER TABLE iposts ADD COLUMN youtube_url VARCHAR(255) DEFAULT NULL");
    }
    if (!in_array('created_at', $post_cols, true)) {
        $conn->query("ALTER TABLE iposts ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
    }
}

$error = '';
$message = '';

/* =========================================================
   فحص جدول المدير iadmins بصورة مرنة
   ========================================================= */
$admin_columns = [];
$columns_stmt = $conn->prepare(
    "SELECT COLUMN_NAME
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'iadmins'"
);

if ($columns_stmt) {
    $columns_stmt->execute();
    $columns_stmt->bind_result($column_name);
    while ($columns_stmt->fetch()) {
        $admin_columns[] = $column_name;
    }
    $columns_stmt->close();
}

$admin_email_col = in_array('email', $admin_columns, true) ? 'email' : null;
$admin_username_col = in_array('username', $admin_columns, true) ? 'username' : null;
$admin_password_col = in_array('password', $admin_columns, true) ? 'password' : null;

/* =========================================================
   تسجيل دخول المدير
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'manager_login') {

    $login_value = trim($_POST['manager_login'] ?? '');
    $login_password = $_POST['manager_password'] ?? '';

    if ($admin_password_col === null || ($admin_email_col === null && $admin_username_col === null)) {
        $error = 'جدول iadmins لا يحتوي على أعمدة دخول متوافقة (email أو username مع password).';
    } elseif ($login_value === '' || $login_password === '') {
        $error = 'أدخل بيانات دخول المدير.';
    } else {

        $login_col = $admin_email_col ?? $admin_username_col;

        $admin_stmt = $conn->prepare(
            "SELECT `$admin_password_col`
             FROM iadmins
             WHERE `$login_col` = ?
             LIMIT 1"
        );

        if (!$admin_stmt) {
            $error = 'تعذر تجهيز دخول المدير: ' . $conn->error;
        } else {
            $admin_stmt->bind_param('s', $login_value);
            $admin_stmt->execute();
            $admin_stmt->store_result();

            if ($admin_stmt->num_rows !== 1) {
                $error = 'بيانات المدير غير صحيحة.';
            } else {
                $stored_admin_password = '';
                $admin_stmt->bind_result($stored_admin_password);
                $admin_stmt->fetch();

                $valid = password_verify($login_password, $stored_admin_password);

                /* دعم كلمة المرور القديمة النصية */
                if (!$valid && hash_equals((string)$stored_admin_password, (string)$login_password)) {
                    $valid = true;
                    $new_admin_hash = password_hash($login_password, PASSWORD_DEFAULT);
                    $upgrade = $conn->prepare(
                        "UPDATE iadmins SET `$admin_password_col` = ? WHERE `$login_col` = ? LIMIT 1"
                    );
                    if ($upgrade) {
                        $upgrade->bind_param('ss', $new_admin_hash, $login_value);
                        $upgrade->execute();
                        $upgrade->close();
                    }
                }

                if ($valid) {
                    session_regenerate_id(true);
                    $_SESSION['manager_logged_in'] = true;
                    $_SESSION['manager_login'] = $login_value;
                    header('Location: /jops/manager.php');
                    exit;
                } else {
                    $error = 'كلمة مرور المدير غير صحيحة.';
                }
            }

            $admin_stmt->close();
        }
    }
}

/* =========================================================
   تسجيل خروج المدير
   ========================================================= */
if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    unset($_SESSION['manager_logged_in'], $_SESSION['manager_login']);
    header('Location: /jops/main.php');
    exit;
}

/* =========================================================
   قبول / رفض / تعديل / حذف الطلبات والحسابات والشركات
   ========================================================= */
if (
    isset($_SESSION['manager_logged_in']) &&
    $_SESSION['manager_logged_in'] === true &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    $action = $_POST['action'] ?? '';

    // 1. قرار قبول / رفض الطلب
    if ($action === 'decision') {
        $application_id = (int)($_POST['application_id'] ?? 0);
        $decision = $_POST['decision'] ?? '';

        if ($application_id <= 0 || !in_array($decision, ['accepted', 'rejected'], true)) {
            $error = 'بيانات القرار غير صحيحة.';
        } else {
            $update = $conn->prepare("UPDATE iapplications SET status = ? WHERE app_id = ?");
            if ($update) {
                $update->bind_param('si', $decision, $application_id);
                if ($update->execute()) {
                    $message = $decision === 'accepted' ? 'تم قبول الطلب بنجاح.' : 'تم رفض الطلب وتسجيل القرار بنجاح.';
                } else {
                    $error = 'تعذر حفظ القرار: ' . $update->error;
                }
                $update->close();
            }
        }
    }

    // 2. حذف طلب تقديم / مقابلة
    if ($action === 'delete_application') {
        $application_id = (int)($_POST['application_id'] ?? 0);
        if ($application_id > 0) {
            $stmt = $conn->prepare("DELETE FROM iapplications WHERE app_id = ?");
            if ($stmt) {
                $stmt->bind_param('i', $application_id);
                if ($stmt->execute()) {
                    $message = 'تم حذف طلب التقديم / المقابلة بنجاح.';
                } else {
                    $error = 'تعذر الحذف: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
    }

    // 3. تعديل طلب تقديم / مقابلة
    if ($action === 'edit_application') {
        $application_id = (int)($_POST['application_id'] ?? 0);
        $applicant_name = trim($_POST['applicant_name'] ?? '');
        $applicant_email = trim($_POST['applicant_email'] ?? '');
        $applicant_experience = trim($_POST['applicant_experience'] ?? '');
        $status = $_POST['status'] ?? 'pending';

        if ($application_id > 0 && in_array($status, ['pending', 'accepted', 'rejected'], true)) {
            $stmt = $conn->prepare("UPDATE iapplications SET applicant_name = ?, applicant_email = ?, applicant_experience = ?, status = ? WHERE app_id = ?");
            if ($stmt) {
                $stmt->bind_param('ssssi', $applicant_name, $applicant_email, $applicant_experience, $status, $application_id);
                if ($stmt->execute()) {
                    $message = 'تم تحديث البيانات والحفظ بنجاح.';
                } else {
                    $error = 'تعذر حفظ البيانات: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
    }

    // 4. حذف مستخدم
    if ($action === 'delete_user') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        if ($user_id > 0) {
            $stmt = $conn->prepare("DELETE FROM iuesrs WHERE user_id = ?");
            if ($stmt) {
                $stmt->bind_param('i', $user_id);
                if ($stmt->execute()) {
                    $message = 'تم حذف المستخدم بنجاح.';
                } else {
                    $error = 'تعذر حذف المستخدم: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
    }

    // 5. تعديل وحفظ بيانات مستخدم
    if ($action === 'edit_user') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $age = (int)($_POST['age'] ?? 0);

        if ($user_id > 0 && $username !== '' && $email !== '') {
            $stmt = $conn->prepare("UPDATE iuesrs SET username = ?, email = ?, gender = ?, age = ? WHERE user_id = ?");
            if ($stmt) {
                $stmt->bind_param('sssii', $username, $email, $gender, $age, $user_id);
                if ($stmt->execute()) {
                    $message = 'تم حفظ التغييرات على بيانات المستخدم بنجاح.';
                } else {
                    $error = 'تعذر التعديل: ' . $stmt->error;
                }
                $stmt->close();
            }
        } else {
            $error = 'يرجى ملء الحقول المطلوبة للمستخدم.';
        }
    }

    // 6. حذف شركة
    if ($action === 'delete_company') {
        $employer_id = (int)($_POST['employer_id'] ?? 0);
        if ($employer_id > 0) {
            $stmt = $conn->prepare("DELETE FROM iemployers WHERE employer_id = ?");
            if ($stmt) {
                $stmt->bind_param('i', $employer_id);
                if ($stmt->execute()) {
                    $message = 'تم حذف حساب الشركة بنجاح.';
                } else {
                    $error = 'تعذر حذف الشركة: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
    }

    // 7. تعديل وحفظ بيانات شركة
    if ($action === 'edit_company') {
        $employer_id = (int)($_POST['employer_id'] ?? 0);
        $company_name = trim($_POST['company_name'] ?? '');
        $industry = trim($_POST['industry'] ?? '');
        $company_email = trim($_POST['company_email'] ?? '');
        $company_phone = trim($_POST['company_phone'] ?? '');
        $job_title = trim($_POST['job_title'] ?? '');
        $salary_range = trim($_POST['salary_range'] ?? '');

        if ($employer_id > 0 && $company_name !== '') {
            $stmt = $conn->prepare("UPDATE iemployers SET company_name = ?, industry = ?, company_email = ?, company_phone = ?, job_title = ?, salary_range = ? WHERE employer_id = ?");
            if ($stmt) {
                $stmt->bind_param('ssssssi', $company_name, $industry, $company_email, $company_phone, $job_title, $salary_range, $employer_id);
                if ($stmt->execute()) {
                    $message = 'تم حفظ بيانات الشركة المحدثة بنجاح.';
                } else {
                    $error = 'تعذر الحفظ: ' . $stmt->error;
                }
                $stmt->close();
            }
        } else {
            $error = 'يرجى إدخال اسم الشركة.';
        }
    }

    // 8. إضافة مقال جديد مع صورة ورابط يوتيوب
    if ($action === 'add_post') {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $youtube_url = trim($_POST['youtube_url'] ?? '');
        $author = $_SESSION['manager_login'] ?? 'مدير النظام';
        $image_path = '';

        if (isset($_FILES['post_image']) && $_FILES['post_image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['post_image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($ext, $allowed, true)) {
                $new_name = time() . '_' . substr(md5(uniqid()), 0, 10) . '.' . $ext;
                if (!is_dir('uploads')) {
                    mkdir('uploads', 0777, true);
                }
                $target = 'uploads/' . $new_name;
                if (move_uploaded_file($_FILES['post_image']['tmp_name'], $target)) {
                    $image_path = $target;
                }
            } else {
                $error = 'صيغة الصورة غير مدعومة. الصيغ المتاحة: jpg, jpeg, png, gif, webp.';
            }
        }

        if ($title === '' || $content === '') {
            $error = 'يرجى إدخال عنوان ومحتوى المقال.';
        } elseif ($error === '') {
            $stmt = $conn->prepare("INSERT INTO iposts (title, content, author, image, youtube_url) VALUES (?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param('sssss', $title, $content, $author, $image_path, $youtube_url);
                if ($stmt->execute()) {
                    $message = 'تم إدراج المقال/الفيديو بنجاح.';
                } else {
                    $error = 'تعذر إضافة المقال: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
    }

    // 9. تعديل مقال
    if ($action === 'edit_post') {
        $post_id = (int)($_POST['post_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $youtube_url = trim($_POST['youtube_url'] ?? '');

        if ($post_id > 0 && $title !== '' && $content !== '') {
            $new_image = "";
            if (isset($_FILES['edit_post_image']) && $_FILES['edit_post_image']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['edit_post_image']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (in_array($ext, $allowed, true)) {
                    $new_name = time() . '_' . substr(md5(uniqid()), 0, 10) . '.' . $ext;
                    if (!is_dir('uploads')) {
                        mkdir('uploads', 0777, true);
                    }
                    $target = 'uploads/' . $new_name;
                    if (move_uploaded_file($_FILES['edit_post_image']['tmp_name'], $target)) {
                        $new_image = $target;
                    }
                }
            }

            if ($new_image !== '') {
                $stmt = $conn->prepare("UPDATE iposts SET title = ?, content = ?, youtube_url = ?, image = ? WHERE post_id = ?");
                if ($stmt) {
                    $stmt->bind_param('ssssi', $title, $content, $youtube_url, $new_image, $post_id);
                    if ($stmt->execute()) {
                        $message = 'تم حفظ التعديلات على المقال بنجاح.';
                    } else {
                        $error = 'تعذر تعديل المقال: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            } else {
                $stmt = $conn->prepare("UPDATE iposts SET title = ?, content = ?, youtube_url = ? WHERE post_id = ?");
                if ($stmt) {
                    $stmt->bind_param('sssi', $title, $content, $youtube_url, $post_id);
                    if ($stmt->execute()) {
                        $message = 'تم حفظ التعديلات على المقال بنجاح.';
                    } else {
                        $error = 'تعذر تعديل المقال: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        } else {
            $error = 'بيانات التعديل غير مكتملة.';
        }
    }

    // 10. حذف مقال
    if ($action === 'delete_post') {
        $post_id = (int)($_POST['post_id'] ?? 0);
        if ($post_id > 0) {
            $stmt = $conn->prepare("DELETE FROM iposts WHERE post_id = ?");
            if ($stmt) {
                $stmt->bind_param('i', $post_id);
                if ($stmt->execute()) {
                    $message = 'تم حذف المقال بنجاح.';
                } else {
                    $error = 'تعذر حذف المقال: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}

$is_manager = isset($_SESSION['manager_logged_in']) && $_SESSION['manager_logged_in'] === true;

/* =========================================================
   جلب بيانات لوحة المدير
   ========================================================= */
$applications = [];
$users = [];
$companies = [];
$posts = [];
$search_query = trim((string)($_GET['search'] ?? $_GET['q'] ?? ''));

if ($is_manager) {

    /* طلبات التقديم */
    $apps_sql = "SELECT
                    a.app_id,
                    a.applicant_name,
                    a.applicant_email,
                    a.applicant_experience,
                    a.applicant_message,
                    a.cv AS application_cv,
                    a.status,
                    a.user_id,
                    a.job_id,
                    j.job_title,
                    j.company_name AS job_company,
                    j.salary,
                    j.location,
                    j.employer_id,
                    u.username AS real_username,
                    u.email AS real_email,
                    u.gender,
                    u.age,
                    u.cv AS user_cv,
                    e.company_name,
                    e.industry,
                    e.company_email,
                    e.company_phone,
                    e.job_title AS employer_job_title,
                    e.job_requiremnt,
                    e.salary_range,
                    e.official_document
                 FROM iapplications AS a
                 LEFT JOIN iuesrs AS u ON u.user_id = a.user_id
                 LEFT JOIN ijobs AS j ON j.job_id = a.job_id
                 LEFT JOIN iemployers AS e ON e.employer_id = j.employer_id
                 ORDER BY a.app_id DESC";

    $apps_result = $conn->query($apps_sql);
    if ($apps_result) {
        while ($row = $apps_result->fetch_assoc()) {
            $applications[] = $row;
        }
        $apps_result->free();
    }

    /* المستخدمون */
    $users_result = $conn->query(
        "SELECT user_id, username, email, gender, age, cv
         FROM iuesrs
         ORDER BY user_id DESC"
    );
    if ($users_result) {
        while ($row = $users_result->fetch_assoc()) {
            $users[] = $row;
        }
        $users_result->free();
    }

    /* الشركات */
    $companies_result = $conn->query(
        "SELECT employer_id, company_name, industry, company_email,
                company_phone, job_title, job_requiremnt, salary_range,official_document
         FROM iemployers
         ORDER BY employer_id DESC"
    );
    if ($companies_result) {
        while ($row = $companies_result->fetch_assoc()) {
            $companies[] = $row;
        }
        $companies_result->free();
    }

    /* المقالات والفيديوهات */
    $posts_result = $conn->query("SELECT * FROM iposts ORDER BY post_id DESC");
    if ($posts_result) {
        while ($row = $posts_result->fetch_assoc()) {
            $posts[] = $row;
        }
        $posts_result->free();
    }
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدير النظام | SEAWORK</title>
    <link rel="stylesheet" href="/jops/frontend/css/job.css">
    <style>
        .manager-wrap{width:94%;max-width:1250px;margin:30px auto;padding:25px;background:rgba(17,28,51,.96);border-radius:15px;border-top:4px solid #4db8ff;box-shadow:0 15px 40px rgba(0,0,0,.35)}
        .manager-title{text-align:center;color:#4db8ff;margin-bottom:25px}
        .manager-login{max-width:450px;margin:50px auto;padding:25px;background:#22314f;border-radius:12px}
        .manager-login label,.manager-form label{display:block;color:#00c6ff;font-weight:bold;margin:10px 0 7px}
        .manager-login input,.manager-form input{width:100%;padding:12px;border-radius:8px;border:1px solid rgba(255,255,255,.15);background:#182641;color:#fff;box-sizing:border-box}
        .manager-btn{border:0;border-radius:8px;padding:11px 16px;font-family:inherit;font-weight:bold;cursor:pointer}
        .manager-primary{background:linear-gradient(90deg,#00c6ff,#0072ff);color:#fff}
        .manager-danger{background:#c0392b;color:#fff}
        .manager-accept{background:#16b978;color:#fff}
        .manager-reject{background:#c96b12;color:#fff}
        .manager-tabs{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px}
        .manager-tabs button{border:0;border-radius:8px;padding:11px 15px;background:#22314f;color:#fff;cursor:pointer;font-family:inherit;font-weight:bold}
        .manager-section{display:none}
        .manager-section.active{display:block}
        .manager-table-wrap{overflow:auto}
        .manager-table{width:100%;border-collapse:collapse;min-width:950px}
        .manager-table th,.manager-table td{border:1px solid rgba(255,255,255,.1);padding:10px;text-align:center;vertical-align:top;color:#fff}
        .manager-table th{background:#182641;color:#00c6ff}
        .manager-table tr:nth-child(even){background:rgba(34,49,79,.35)}
        .manager-link{color:#55d9ff;text-decoration:none;font-weight:bold;cursor:pointer;background:none;border:0;font-family:inherit}
        .status-pending{color:#ffd166;font-weight:bold}.status-accepted{color:#39e58d;font-weight:bold}.status-rejected{color:#ff8b8b;font-weight:bold}
        .actions{display:flex;gap:7px;justify-content:center;flex-wrap:wrap}
        .notice{padding:13px;border-radius:8px;margin-bottom:18px;text-align:center;font-weight:bold}
        .notice.error{background:rgba(220,53,69,.15);border:1px solid #dc3545;color:#ffb3b3}
        .notice.success{background:rgba(46,204,113,.15);border:1px solid #2ecc71;color:#8df0b3}
        .detail-modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.72);z-index:9999;padding:30px;overflow:auto}
        .detail-card{max-width:700px;margin:60px auto;background:#172640;color:#fff;border-radius:14px;padding:25px;border:1px solid #4db8ff;box-shadow:0 20px 60px rgba(0,0,0,.5)}
        .detail-card h3{color:#4db8ff}.detail-row{padding:8px 0;border-bottom:1px solid rgba(255,255,255,.08)}.detail-label{color:#00c6ff;font-weight:bold}
        .close-modal{float:left;background:#7b2d3a;color:#fff;border:0;border-radius:8px;padding:8px 12px;cursor:pointer}
        .attachment{display:inline-block;margin-top:6px;color:#7ce7ff;text-decoration:none}
        .small-muted{color:#b0c4de;font-size:13px}
        .manager-header-line{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:15px}
        .manager-search-box{display:flex;gap:10px;align-items:center;background:#182641;padding:15px;border-radius:12px;margin-bottom:20px;border:1px solid rgba(77,184,255,.3);flex-wrap:wrap}
        .manager-search-box input{flex:1;min-width:260px;padding:12px 16px;border-radius:8px;border:1px solid #4db8ff;background:#0f1a2e;color:#fff;font-size:15px;font-family:inherit;outline:none}
        .manager-search-box input:focus{border-color:#00c6ff;box-shadow:0 0 10px rgba(0,198,255,.4)}
        .no-results-row td{text-align:center!important;color:#ff8b8b!important;padding:18px!important;font-weight:bold}
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<?php if (!$is_manager): ?>
    <main class="manager-wrap">
        <h1 class="manager-title">🔐 دخول مدير النظام</h1>

        <?php if ($error !== ''): ?>
            <div class="notice error"><?= manager_h($error) ?></div>
        <?php endif; ?>

        <div class="manager-login">
            <?php if ($admin_password_col === null || ($admin_email_col === null && $admin_username_col === null)): ?>
                <div class="notice error">
                    تعذر تحديد حقول دخول المدير في جدول iadmins. يجب أن يحتوي على username أو email مع password.
                </div>
            <?php else: ?>
                <form method="POST" class="manager-form">
                    <input type="hidden" name="action" value="manager_login">

                    <label for="manager_login">اسم المستخدم أو البريد الإلكتروني</label>
                    <input type="text" id="manager_login" name="manager_login" required>

                    <label for="manager_password">كلمة المرور</label>
                    <input type="password" id="manager_password" name="manager_password" required>

                    <button class="manager-btn manager-primary" type="submit" style="width:100%;margin-top:15px;">دخول المدير</button>
                </form>
            <?php endif; ?>
        </div>
    </main>
<?php else: ?>

    <main class="manager-wrap">

        <div class="manager-header-line">
            <h1 class="manager-title" style="margin:0;">🛡️ لوحة مدير النظام</h1>
            <a class="manager-btn manager-danger" href="/jops/main.php" style="text-decoration:none;">تسجيل خروج المدير</a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="notice error"><?= manager_h($error) ?></div>
        <?php endif; ?>

        <?php if ($message !== ''): ?>
            <div class="notice success"><?= manager_h($message) ?></div>
        <?php endif; ?>

        <!-- شريط البحث المتقدم للمدير -->
        <div class="manager-search-box">
            <input type="text" id="managerSearchInput" value="<?= manager_h($search_query) ?>" placeholder="🔍 ابحث عن مستخدم، شركة، مقابلة/طلب تقديم، مسمى وظيفي، بريد، أو حالة..." oninput="filterManagerTables()">
            <button type="button" class="manager-btn manager-primary" onclick="filterManagerTables()">بحث</button>
            <button type="button" class="manager-btn" style="background:#4a5568; color:#fff;" onclick="clearManagerSearch()">مسح</button>
            <span id="searchResultCount" style="margin-right:auto; font-weight:bold; color:#4db8ff;"></span>
        </div>

        <div class="manager-tabs">
            <button type="button" onclick="showManagerSection('applications')">طلبات التوظيف والمقابلات</button>
            <button type="button" onclick="showManagerSection('users')">المستخدمون</button>
            <button type="button" onclick="showManagerSection('companies')">الشركات</button>
            <button type="button" onclick="showManagerSection('posts')">📝 المقالات والفيديوهات</button>
        </div>

        <section id="applications" class="manager-section active">
            <h2>📩 طلبات التقديم</h2>
            <div class="manager-table-wrap">
                <table class="manager-table">
                    <thead>
                        <tr>
                            <th>رقم الطلب</th>
                            <th>المستخدم</th>
                            <th>البريد</th>
                            <th>الوظيفة</th>
                            <th>الشركة</th>
                            <th>الخبرة</th>
                            <th>الرسالة</th>
                            <th>المرفق</th>
                            <th>الحالة</th>
                            <th>القرار</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($applications) === 0): ?>
                        <tr><td colspan="10">لا توجد طلبات تقديم حاليًا.</td></tr>
                    <?php else: ?>
                        <?php foreach ($applications as $a): ?>
                            <?php
                            $userKey = 'user_' . (int)$a['user_id'];
                            $companyKey = 'company_' . (int)$a['employer_id'];
                            $userAttachment = attachment_url($a['user_cv']);
                            $applicationAttachment = attachment_url($a['application_cv']);
                            $companyAttachment = attachment_url($a['official_document']);
                            $statusClass = 'status-pending';
                            if ($a['status'] === 'accepted') $statusClass = 'status-accepted';
                            if ($a['status'] === 'rejected') $statusClass = 'status-rejected';
                            ?>
                            <tr>
                                <td><?= (int)$a['app_id'] ?></td>
                                <td>
                                    <button class="manager-link" type="button" onclick="openModal('<?= manager_h($userKey) ?>')">
                                        <?= manager_h($a['real_username'] !== '' ? $a['real_username'] : $a['applicant_name']) ?>
                                    </button>
                                </td>
                                <td><?= manager_h($a['real_email'] !== '' ? $a['real_email'] : $a['applicant_email']) ?></td>
                                <td><?= manager_h($a['job_title']) ?></td>
                                <td>
                                    <button class="manager-link" type="button" onclick="openModal('<?= manager_h($companyKey) ?>')">
                                        <?= manager_h($a['company_name'] !== '' ? $a['company_name'] : $a['job_company']) ?>
                                    </button>
                                </td>
                                <td><?= manager_h($a['applicant_experience']) ?></td>
                                <td><?= manager_h($a['applicant_message']) ?></td>
                                <td>
                                    <?php if ($applicationAttachment): ?>
                                        <a class="attachment" href="<?= manager_h($applicationAttachment) ?>" target="_blank" rel="noopener">فتح مرفق الطلب</a>
                                    <?php elseif ($userAttachment): ?>
                                        <a class="attachment" href="<?= manager_h($userAttachment) ?>" target="_blank" rel="noopener">فتح CV الحساب</a>
                                    <?php else: ?>
                                        لا يوجد
                                    <?php endif; ?>
                                </td>
                                <td class="<?= $statusClass ?>">
                                    <?= $a['status'] === 'pending' ? 'قيد المراجعة' : ($a['status'] === 'accepted' ? 'مقبول' : 'مرفوض') ?>
                                </td>
                                <td>
                                    <div class="actions">
                                        <?php if ($a['status'] !== 'accepted'): ?>
                                            <form method="POST" onsubmit="return confirm('هل تريد قبول هذا الطلب؟');" style="display:inline;">
                                                <input type="hidden" name="action" value="decision">
                                                <input type="hidden" name="application_id" value="<?= (int)$a['app_id'] ?>">
                                                <input type="hidden" name="decision" value="accepted">
                                                <button class="manager-btn manager-accept" type="submit">قبول</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($a['status'] !== 'rejected'): ?>
                                            <form method="POST" onsubmit="return confirm('هل تريد رفض هذا الطلب؟');" style="display:inline;">
                                                <input type="hidden" name="action" value="decision">
                                                <input type="hidden" name="application_id" value="<?= (int)$a['app_id'] ?>">
                                                <input type="hidden" name="decision" value="rejected">
                                                <button class="manager-btn manager-reject" type="submit">رفض</button>
                                            </form>
                                        <?php endif; ?>

                                        <button type="button" class="manager-btn" style="background:#2b6cb0; color:#fff;" onclick="openEditAppModal(<?= (int)$a['app_id'] ?>, '<?= manager_h(addslashes($a['real_username'] !== '' ? $a['real_username'] : $a['applicant_name'])) ?>', '<?= manager_h(addslashes($a['real_email'] !== '' ? $a['real_email'] : $a['applicant_email'])) ?>', '<?= manager_h(addslashes($a['applicant_experience'])) ?>', '<?= manager_h($a['status']) ?>')">✏️ تعديل</button>

                                        <form method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا الطلب/المقابلة نهائيًا؟');" style="display:inline;">
                                            <input type="hidden" name="action" value="delete_application">
                                            <input type="hidden" name="application_id" value="<?= (int)$a['app_id'] ?>">
                                            <button class="manager-btn manager-danger" type="submit">🗑️ حذف</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            <!-- بيانات المستخدم المخفية للنافذة -->
                            <div style="display:none" id="<?= manager_h($userKey) ?>">
                                <h3>بيانات المستخدم</h3>
                                <div class="detail-row"><span class="detail-label">الاسم:</span> <?= manager_h($a['real_username'] !== '' ? $a['real_username'] : $a['applicant_name']) ?></div>
                                <div class="detail-row"><span class="detail-label">البريد:</span> <?= manager_h($a['real_email'] !== '' ? $a['real_email'] : $a['applicant_email']) ?></div>
                                <div class="detail-row"><span class="detail-label">الجنس:</span> <?= manager_h($a['gender']) ?></div>
                                <div class="detail-row"><span class="detail-label">العمر:</span> <?= manager_h($a['age']) ?></div>
                                <div class="detail-row"><span class="detail-label">الخبرة:</span> <?= manager_h($a['applicant_experience']) ?></div>
                                <div class="detail-row"><span class="detail-label">رسالة المتقدم:</span> <?= manager_h($a['applicant_message']) ?></div>
                                <?php if ($userAttachment): ?><div class="detail-row"><a class="attachment" href="<?= manager_h($userAttachment) ?>" target="_blank" rel="noopener">📄 فتح السيرة الذاتية للحساب</a></div><?php endif; ?>
                                <?php if ($applicationAttachment && $applicationAttachment !== $userAttachment): ?><div class="detail-row"><a class="attachment" href="<?= manager_h($applicationAttachment) ?>" target="_blank" rel="noopener">📎 فتح مرفق هذا الطلب</a></div><?php endif; ?>
                            </div>

                            <!-- بيانات الشركة المخفية للنافذة -->
                            <div style="display:none" id="<?= manager_h($companyKey) ?>">
                                <h3>بيانات الشركة</h3>
                                <div class="detail-row"><span class="detail-label">اسم الشركة:</span> <?= manager_h($a['company_name'] !== '' ? $a['company_name'] : $a['job_company']) ?></div>
                                <div class="detail-row"><span class="detail-label">النشاط:</span> <?= manager_h($a['industry']) ?></div>
                                <div class="detail-row"><span class="detail-label">البريد:</span> <?= manager_h($a['company_email']) ?></div>
                                <div class="detail-row"><span class="detail-label">الهاتف:</span> <?= manager_h($a['company_phone']) ?></div>
                                <div class="detail-row"><span class="detail-label">المسمى الوظيفي:</span> <?= manager_h($a['employer_job_title']) ?></div>
                                <div class="detail-row"><span class="detail-label">المتطلبات:</span> <?= manager_h($a['job_requirement']) ?></div>
                                <div class="detail-row"><span class="detail-label">نطاق الراتب:</span> <?= manager_h($a['salary_range']) ?></div>
                                <div class="detail-row"><span class="detail-label">الموقع:</span> <?= manager_h($a['location']) ?></div>
                                <?php if ($companyAttachment): ?><div class="detail-row"><a class="attachment" href="<?= manager_h($companyAttachment) ?>" target="_blank" rel="noopener">📄 فتح وثيقة الشركة</a></div><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="users" class="manager-section">
            <h2>👤 المستخدمون</h2>
            <div class="manager-table-wrap">
                <table class="manager-table">
                    <thead>
                        <tr><th>ID</th><th>الاسم</th><th>البريد</th><th>الجنس</th><th>العمر</th><th>المرفق</th><th>الإجراءات</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$users): ?>
                        <tr><td colspan="7">لا يوجد مستخدمون.</td></tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <?php $url = attachment_url($u['cv']); ?>
                            <tr>
                                <td><?= (int)$u['user_id'] ?></td>
                                <td><button class="manager-link" type="button" onclick="openModal('full_user_<?= (int)$u['user_id'] ?>')"><?= manager_h($u['username']) ?></button></td>
                                <td><?= manager_h($u['email']) ?></td>
                                <td><?= manager_h($u['gender']) ?></td>
                                <td><?= manager_h($u['age']) ?></td>
                                <td><?php if ($url): ?><a class="attachment" href="<?= manager_h($url) ?>" target="_blank" rel="noopener">فتح CV</a><?php else: ?>لا يوجد<?php endif; ?></td>
                                <td>
                                    <div class="actions">
                                        <button type="button" class="manager-btn" style="background:#2b6cb0; color:#fff;" onclick="openEditUserModal(<?= (int)$u['user_id'] ?>, '<?= manager_h(addslashes($u['username'])) ?>', '<?= manager_h(addslashes($u['email'])) ?>', '<?= manager_h(addslashes($u['gender'])) ?>', <?= (int)$u['age'] ?>)">✏️ تعديل</button>
                                        <form method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم نهائيًا؟');" style="display:inline;">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                            <button class="manager-btn manager-danger" type="submit">🗑️ حذف</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <div style="display:none" id="full_user_<?= (int)$u['user_id'] ?>">
                                <h3>بيانات المستخدم</h3>
                                <div class="detail-row"><span class="detail-label">الاسم:</span> <?= manager_h($u['username']) ?></div>
                                <div class="detail-row"><span class="detail-label">البريد:</span> <?= manager_h($u['email']) ?></div>
                                <div class="detail-row"><span class="detail-label">الجنس:</span> <?= manager_h($u['gender']) ?></div>
                                <div class="detail-row"><span class="detail-label">العمر:</span> <?= manager_h($u['age']) ?></div>
                                <?php if ($url): ?><div class="detail-row"><a class="attachment" href="<?= manager_h($url) ?>" target="_blank" rel="noopener">📄 فتح السيرة الذاتية</a></div><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="companies" class="manager-section">
            <h2>🏢 الشركات</h2>
            <div class="manager-table-wrap">
                <table class="manager-table">
                    <thead>
                        <tr><th>ID</th><th>الشركة</th><th>النشاط</th><th>البريد</th><th>الهاتف</th><th>الوظيفة</th><th>الوثيقة</th><th>الإجراءات</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$companies): ?>
                        <tr><td colspan="8">لا توجد شركات.</td></tr>
                    <?php else: ?>
                        <?php foreach ($companies as $c): ?>
                            <?php $docUrl = attachment_url($c['official_document']); ?>
                            <tr>
                                <td><?= (int)$c['employer_id'] ?></td>
                                <td><button class="manager-link" type="button" onclick="openModal('full_company_<?= (int)$c['employer_id'] ?>')"><?= manager_h($c['company_name']) ?></button></td>
                                <td><?= manager_h($c['industry']) ?></td>
                                <td><?= manager_h($c['company_email']) ?></td>
                                <td><?= manager_h($c['company_phone']) ?></td>
                                <td><?= manager_h($c['job_title']) ?></td>
                                <td><?php if ($docUrl): ?><a class="attachment" href="<?= manager_h($docUrl) ?>" target="_blank" rel="noopener">فتح الوثيقة</a><?php else: ?>لا يوجد<?php endif; ?></td>
                                <td>
                                    <div class="actions">
                                        <button type="button" class="manager-btn" style="background:#2b6cb0; color:#fff;" onclick="openEditCompanyModal(<?= (int)$c['employer_id'] ?>, '<?= manager_h(addslashes($c['company_name'])) ?>', '<?= manager_h(addslashes($c['industry'])) ?>', '<?= manager_h(addslashes($c['company_email'])) ?>', '<?= manager_h(addslashes($c['company_phone'])) ?>', '<?= manager_h(addslashes($c['job_title'])) ?>', '<?= manager_h(addslashes($c['salary_range'])) ?>')">✏️ تعديل</button>
                                        <form method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذه الشركة نهائيًا؟');" style="display:inline;">
                                            <input type="hidden" name="action" value="delete_company">
                                            <input type="hidden" name="employer_id" value="<?= (int)$c['employer_id'] ?>">
                                            <button class="manager-btn manager-danger" type="submit">🗑️ حذف</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <div style="display:none" id="full_company_<?= (int)$c['employer_id'] ?>">
                                <h3>بيانات الشركة</h3>
                                <div class="detail-row"><span class="detail-label">اسم الشركة:</span> <?= manager_h($c['company_name']) ?></div>
                                <div class="detail-row"><span class="detail-label">النشاط:</span> <?= manager_h($c['industry']) ?></div>
                                <div class="detail-row"><span class="detail-label">البريد:</span> <?= manager_h($c['company_email']) ?></div>
                                <div class="detail-row"><span class="detail-label">الهاتف:</span> <?= manager_h($c['company_phone']) ?></div>
                                <div class="detail-row"><span class="detail-label">الوظيفة:</span> <?= manager_h($c['job_title']) ?></div>
                                <div class="detail-row"><span class="detail-label">المتطلبات:</span> <?= manager_h($c['job_requirement']) ?></div>
                                <div class="detail-row"><span class="detail-label">الراتب:</span> <?= manager_h($c['salary_range']) ?></div>
                                <?php if ($docUrl): ?><div class="detail-row"><a class="attachment" href="<?= manager_h($docUrl) ?>" target="_blank" rel="noopener">📄 فتح وثيقة الشركة</a></div><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="posts" class="manager-section">
            <h2>📝 إضافة وإدارة المقالات والفيديوهات</h2>

            <!-- نموذج إضافة مقال جديد -->
            <div style="background:#182641; padding:22px; border-radius:12px; margin-bottom:25px; border:1px solid rgba(77,184,255,.3);">
                <h3 style="color:#00c6ff; margin-top:0;">إدراج مقال / صورة / فيديو يوتيوب جديد</h3>
                <form method="POST" enctype="multipart/form-data" class="manager-form">
                    <input type="hidden" name="action" value="add_post">

                    <label for="post_title">عنوان المقال / المنشور *</label>
                    <input type="text" id="post_title" name="title" placeholder="أدخل عنوان المقال أو المنشور" required>

                    <label for="post_content">نص المقال / المحتوى *</label>
                    <textarea id="post_content" name="content" rows="4" style="width:100%; padding:12px; border-radius:8px; border:1px solid rgba(255,255,255,.15); background:#0f1a2e; color:#fff; font-family:inherit; margin-bottom:10px;" placeholder="اكتب تفاصيل المقال هنا..." required></textarea>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                        <div>
                            <label for="post_image">إدراج صورة (اختياري)</label>
                            <input type="file" id="post_image" name="post_image" accept="image/*" style="padding:8px;">
                        </div>
                        <div>
                            <label for="youtube_url">رابط فيديو يوتيوب (اختياري)</label>
                            <input type="url" id="youtube_url" name="youtube_url" placeholder="https://www.youtube.com/watch?v=... أو https://youtu.be/...">
                        </div>
                    </div>

                    <button class="manager-btn manager-primary" type="submit" style="margin-top:15px; width:100%; font-size:16px;">🚀 نشر المقال والفيديو</button>
                </form>
            </div>

            <!-- جدول المقالات المنشورة -->
            <h3>المقالات والمنشورات الحالية</h3>
            <div class="manager-table-wrap">
                <table class="manager-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>العنوان</th>
                            <th>الناشر</th>
                            <th>الصورة المرفقة</th>
                            <th>فيديو اليوتيوب</th>
                            <th>تاريخ النشر</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$posts): ?>
                        <tr><td colspan="7">لا توجد مقالات منشورة حالياً.</td></tr>
                    <?php else: ?>
                        <?php foreach ($posts as $p): ?>
                            <?php
                            $p_img = attachment_url($p['image'] ?? '');
                            $p_embed = get_youtube_embed_url($p['youtube_url'] ?? '');
                            ?>
                            <tr>
                                <td><?= (int)$p['post_id'] ?></td>
                                <td><strong><?= manager_h($p['title']) ?></strong></td>
                                <td><?= manager_h($p['author'] ?? 'مدير النظام') ?></td>
                                <td>
                                    <?php if ($p_img): ?>
                                        <a href="<?= manager_h($p_img) ?>" target="_blank" rel="noopener">
                                            <img src="<?= manager_h($p_img) ?>" alt="صورة المقال" style="width:60px; height:45px; object-fit:cover; border-radius:6px; border:1px solid #4db8ff;">
                                        </a>
                                    <?php else: ?>
                                        <span style="color:#888;">بدون صورة</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($p_embed): ?>
                                        <a href="<?= manager_h($p['youtube_url']) ?>" target="_blank" rel="noopener" style="color:#ff4d4d; font-weight:bold; text-decoration:none;">▶️ عرض الفيديو</a>
                                    <?php else: ?>
                                        <span style="color:#888;">بدون فيديو</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= manager_h($p['created_at'] ?? '-') ?></td>
                                <td>
                                    <div class="actions">
                                        <button type="button" class="manager-btn" style="background:#2b6cb0; color:#fff;" onclick="openEditPostModal(<?= (int)$p['post_id'] ?>, '<?= manager_h(addslashes($p['title'])) ?>', '<?= manager_h(addslashes($p['content'])) ?>', '<?= manager_h(addslashes($p['youtube_url'] ?? '')) ?>')">✏️ تعديل</button>
                                        <form method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا المقال نهائياً؟');" style="display:inline;">
                                            <input type="hidden" name="action" value="delete_post">
                                            <input type="hidden" name="post_id" value="<?= (int)$p['post_id'] ?>">
                                            <button class="manager-btn manager-danger" type="submit">🗑️ حذف</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>

    <!-- نافذة تعديل المستخدم -->
    <div id="editUserModal" class="detail-modal" onclick="closeOnBackdropEdit(event, 'editUserModal')">
        <div class="detail-card">
            <button type="button" class="close-modal" onclick="closeEditModal('editUserModal')">إغلاق</button>
            <h3 style="margin-top:0;">✏️ تعديل بيانات المستخدم</h3>
            <form method="POST" class="manager-form">
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" name="user_id" id="edit_user_id">

                <label for="edit_user_username">الاسم</label>
                <input type="text" id="edit_user_username" name="username" required>

                <label for="edit_user_email">البريد الإلكتروني</label>
                <input type="email" id="edit_user_email" name="email" required>

                <label for="edit_user_gender">الجنس</label>
                <input type="text" id="edit_user_gender" name="gender">

                <label for="edit_user_age">العمر</label>
                <input type="number" id="edit_user_age" name="age" min="1">

                <button class="manager-btn manager-accept" type="submit" style="width:100%; margin-top:15px; background:#16b978;">💾 حفظ التغييرات</button>
            </form>
        </div>
    </div>

    <!-- نافذة تعديل الشركة -->
    <div id="editCompanyModal" class="detail-modal" onclick="closeOnBackdropEdit(event, 'editCompanyModal')">
        <div class="detail-card">
            <button type="button" class="close-modal" onclick="closeEditModal('editCompanyModal')">إغلاق</button>
            <h3 style="margin-top:0;">✏️ تعديل بيانات الشركة</h3>
            <form method="POST" class="manager-form">
                <input type="hidden" name="action" value="edit_company">
                <input type="hidden" name="employer_id" id="edit_employer_id">

                <label for="edit_company_name">اسم الشركة</label>
                <input type="text" id="edit_company_name" name="company_name" required>

                <label for="edit_company_industry">النشاط</label>
                <input type="text" id="edit_company_industry" name="industry">

                <label for="edit_company_email">البريد الإلكتروني</label>
                <input type="email" id="edit_company_email" name="company_email">

                <label for="edit_company_phone">الهاتف</label>
                <input type="text" id="edit_company_phone" name="company_phone">

                <label for="edit_job_title">المسمى الوظيفي</label>
                <input type="text" id="edit_job_title" name="job_title">

                <label for="edit_salary_range">نطاق الراتب</label>
                <input type="text" id="edit_salary_range" name="salary_range">

                <button class="manager-btn manager-accept" type="submit" style="width:100%; margin-top:15px; background:#16b978;">💾 حفظ التغييرات</button>
            </form>
        </div>
    </div>

    <!-- نافذة تعديل طلب التقديم / المقابلة -->
    <div id="editAppModal" class="detail-modal" onclick="closeOnBackdropEdit(event, 'editAppModal')">
        <div class="detail-card">
            <button type="button" class="close-modal" onclick="closeEditModal('editAppModal')">إغلاق</button>
            <h3 style="margin-top:0;">✏️ تعديل طلب التقديم / المقابلة</h3>
            <form method="POST" class="manager-form">
                <input type="hidden" name="action" value="edit_application">
                <input type="hidden" name="application_id" id="edit_app_id">

                <label for="edit_app_name">اسم المتقدم</label>
                <input type="text" id="edit_app_name" name="applicant_name" required>

                <label for="edit_app_email">البريد الإلكتروني</label>
                <input type="email" id="edit_app_email" name="applicant_email" required>

                <label for="edit_app_exp">خبرة المتقدم</label>
                <input type="text" id="edit_app_exp" name="applicant_experience">

                <label for="edit_app_status">الحالة</label>
                <select id="edit_app_status" name="status" style="width:100%; padding:12px; border-radius:8px; background:#182641; color:#fff; border:1px solid rgba(255,255,255,.15);">
                    <option value="pending">قيد المراجعة</option>
                    <option value="accepted">مقبول</option>
                    <option value="rejected">مرفوض</option>
                </select>

                <button class="manager-btn manager-accept" type="submit" style="width:100%; margin-top:15px; background:#16b978;">💾 حفظ التغييرات</button>
            </form>
        </div>
    </div>

    <!-- نافذة تعديل المقال -->
    <div id="editPostModal" class="detail-modal" onclick="closeOnBackdropEdit(event, 'editPostModal')">
        <div class="detail-card">
            <button type="button" class="close-modal" onclick="closeEditModal('editPostModal')">إغلاق</button>
            <h3 style="margin-top:0;">✏️ تعديل المقال / الفيديو</h3>
            <form method="POST" enctype="multipart/form-data" class="manager-form">
                <input type="hidden" name="action" value="edit_post">
                <input type="hidden" name="post_id" id="edit_post_id">

                <label for="edit_post_title">عنوان المقال</label>
                <input type="text" id="edit_post_title" name="title" required>

                <label for="edit_post_content">محتوى المقال</label>
                <textarea id="edit_post_content" name="content" rows="4" style="width:100%; padding:12px; border-radius:8px; border:1px solid rgba(255,255,255,.15); background:#182641; color:#fff; font-family:inherit;" required></textarea>

                <label for="edit_post_image">تغيير الصورة (اختياري)</label>
                <input type="file" id="edit_post_image" name="edit_post_image" accept="image/*">

                <label for="edit_youtube_url">رابط فيديو يوتيوب (اختياري)</label>
                <input type="url" id="edit_youtube_url" name="youtube_url" placeholder="https://www.youtube.com/watch?v=...">

                <button class="manager-btn manager-accept" type="submit" style="width:100%; margin-top:15px; background:#16b978;">💾 حفظ التغييرات</button>
            </form>
        </div>
    </div>

<?php endif; ?>

<script>
function showManagerSection(id) {
    document.querySelectorAll('.manager-section').forEach(function (section) {
        section.classList.remove('active');
    });
    var target = document.getElementById(id);
    if (target) target.classList.add('active');
    filterManagerTables();
}

function filterManagerTables() {
    var input = document.getElementById('managerSearchInput');
    if (!input) return;
    var query = input.value.trim().toLowerCase();
    var sections = ['applications', 'users', 'companies', 'posts'];
    var totalMatches = 0;

    sections.forEach(function(sectionId) {
        var section = document.getElementById(sectionId);
        if (!section) return;
        var tbody = section.querySelector('table tbody');
        if (!tbody) return;

        var oldNoResult = tbody.querySelector('.no-results-row');
        if (oldNoResult) oldNoResult.remove();

        var rows = tbody.querySelectorAll('tr:not(.no-results-row)');
        var sectionMatches = 0;

        rows.forEach(function(row) {
            if (row.cells.length === 1 && row.cells[0].hasAttribute('colspan') && !row.classList.contains('no-results-row')) {
                return;
            }

            var text = row.innerText.toLowerCase();
            if (query === '' || text.indexOf(query) !== -1) {
                row.style.display = '';
                sectionMatches++;
                totalMatches++;
            } else {
                row.style.display = 'none';
            }
        });

        if (sectionMatches === 0 && rows.length > 0 && query !== '') {
            var colCount = section.querySelectorAll('table th').length || 6;
            var noResTr = document.createElement('tr');
            noResTr.className = 'no-results-row';
            noResTr.innerHTML = '<td colspan="' + colCount + '">🚫 لا توجد نتائج مطابقة لـ "' + escapeHtml(query) + '" في هذا القسم.</td>';
            tbody.appendChild(noResTr);
        }
    });

    var countBadge = document.getElementById('searchResultCount');
    if (countBadge) {
        if (query !== '') {
            countBadge.textContent = 'إجمالي النتائج المطابقة: ' + totalMatches;
        } else {
            countBadge.textContent = '';
        }
    }
}

function clearManagerSearch() {
    var input = document.getElementById('managerSearchInput');
    if (input) {
        input.value = '';
        filterManagerTables();
        input.focus();
    }
}

function escapeHtml(text) {
    var div = document.createElement('div');
    div.innerText = text;
    return div.innerHTML;
}

function openModal(id) {
    var source = document.getElementById(id);
    var modal = document.getElementById('detailModal');
    var content = document.getElementById('detailContent');
    if (!source || !modal || !content) return;
    content.innerHTML = source.innerHTML;
    modal.style.display = 'block';
}

function closeModal() {
    var modal = document.getElementById('detailModal');
    if (modal) modal.style.display = 'none';
}

function openEditUserModal(id, username, email, gender, age) {
    document.getElementById('edit_user_id').value = id;
    document.getElementById('edit_user_username').value = username;
    document.getElementById('edit_user_email').value = email;
    document.getElementById('edit_user_gender').value = gender;
    document.getElementById('edit_user_age').value = age;
    document.getElementById('editUserModal').style.display = 'block';
}

function openEditCompanyModal(id, name, industry, email, phone, title, salary) {
    document.getElementById('edit_employer_id').value = id;
    document.getElementById('edit_company_name').value = name;
    document.getElementById('edit_company_industry').value = industry;
    document.getElementById('edit_company_email').value = email;
    document.getElementById('edit_company_phone').value = phone;
    document.getElementById('edit_job_title').value = title;
    document.getElementById('edit_salary_range').value = salary;
    document.getElementById('editCompanyModal').style.display = 'block';
}

function openEditAppModal(id, name, email, exp, status) {
    document.getElementById('edit_app_id').value = id;
    document.getElementById('edit_app_name').value = name;
    document.getElementById('edit_app_email').value = email;
    document.getElementById('edit_app_exp').value = exp;
    document.getElementById('edit_app_status').value = status;
    document.getElementById('editAppModal').style.display = 'block';
}

function openEditPostModal(id, title, content, youtubeUrl) {
    document.getElementById('edit_post_id').value = id;
    document.getElementById('edit_post_title').value = title;
    document.getElementById('edit_post_content').value = content;
    document.getElementById('edit_youtube_url').value = youtubeUrl;
    document.getElementById('editPostModal').style.display = 'block';
}

function closeEditModal(modalId) {
    var modal = document.getElementById(modalId);
    if (modal) modal.style.display = 'none';
}

function closeOnBackdrop(event) {
    if (event.target && event.target.id === 'detailModal') {
        closeModal();
    }
}

function closeOnBackdropEdit(event, modalId) {
    if (event.target && event.target.id === modalId) {
        closeEditModal(modalId);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    filterManagerTables();
});
</script>

<?php include 'includes/footer.php'; ?>

</body>
</html>

<?php $conn->close(); ?>
