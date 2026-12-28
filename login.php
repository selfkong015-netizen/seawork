<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/modules/password_compat.php';

/* =========================================================
   المتغيرات
   ========================================================= */

$error_msg = "";
$google_notice = (string)($_SESSION['google_oauth_notice'] ?? '');
unset($_SESSION['google_oauth_notice']);
$google_client_id = (string)($hosting_config['GOOGLE_CLIENT_ID'] ?? getenv('GOOGLE_CLIENT_ID') ?: '');
$google_client_secret = (string)($hosting_config['GOOGLE_CLIENT_SECRET'] ?? getenv('GOOGLE_CLIENT_SECRET') ?: '');
$google_app_url = (string)($hosting_config['APP_URL'] ?? getenv('APP_URL') ?: '');
$google_oauth_ready = $google_client_id !== '' && $google_client_secret !== '' && str_starts_with($google_app_url, 'https://');

$mode = $_GET["mode"] ?? "register";

if ($mode !== "login" && $mode !== "register") {
    $mode = "register";
}

$login_email_value = "";

/* =========================================================
   معالجة POST
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    /* =====================================================
       تسجيل الدخول - لدي حساب بالفعل
       ===================================================== */

    if ($action === "login") {

        $mode = "login";

        $login_identifier = trim($_POST["login_email"] ?? "");
        $password = $_POST["login_password"] ?? "";
        $login_email_value = $login_identifier;

        if ($login_identifier === "" || $password === "") {

            $error_msg = "الرجاء إدخال البريد الإلكتروني أو اسم المستخدم وكلمة المرور.";

        } else {

            // 1. أولاً: التحقق من حسابات المدير والوسطاء في جدول iadmins
            $adm_stmt = $conn->prepare(
                "SELECT admin_id, username, email, password, is_main
                 FROM iadmins
                 WHERE username = ? OR (email = ? AND email != '')
                 LIMIT 1"
            );

            $admin_authenticated = false;

            if ($adm_stmt) {
                $adm_stmt->bind_param("ss", $login_identifier, $login_identifier);
                if ($adm_stmt->execute()) {
                    // Use store_result/bind_result for compatibility with hosts without mysqlnd/get_result.
                    $adm_stmt->store_result();
                    if ($adm_stmt->num_rows === 1) {
                        $admin_id = 0;
                        $admin_username = "";
                        $admin_email = "";
                        $admin_password = "";
                        $admin_is_main = 0;
                        $adm_stmt->bind_result($admin_id, $admin_username, $admin_email, $admin_password, $admin_is_main);
                        $adm_stmt->fetch();
                        $admin_data = [
                            "admin_id" => $admin_id,
                            "username" => $admin_username,
                            "email" => $admin_email,
                            "password" => $admin_password,
                            "is_main" => $admin_is_main,
                        ];
                        $admin_pass = $admin_data["password"] ?? "";

                        $is_pass_valid = seawork_verify_and_upgrade_password(
                            $conn,
                            'iadmins',
                            (int)$admin_data["admin_id"],
                            (string)$admin_pass,
                            (string)$password
                        );

                        if ($is_pass_valid) {
                            $admin_authenticated = true;
                            session_regenerate_id(true);

                            $_SESSION["manager_logged_in"] = true;
                            $_SESSION["manager_login"] = $admin_data["username"];
                            $_SESSION["admin_id"] = (int)$admin_data["admin_id"];
                            $_SESSION["admin_username"] = $admin_data["username"];
                            $_SESSION["is_main_admin"] = (int)($admin_data["is_main"] ?? 0);
                            $_SESSION["email"] = $admin_data["email"];

                            // دخول حصري ومباشر إلى لوحة التحكم للمدير والوسطاء
                            header("Location: /manger.php");
                            exit;
                        } else {
                            $error_msg = "بيانات الدخول غير صحيحة.";
                        }
                    }
                }
                $adm_stmt->close();
            }

            // 2. ثانياً: إذا لم يكن حساب مدير/وسيط ولم يكن هناك خطأ كلمة مرور مؤكد، نتحقق من جدول المستخدمين iuesrs
            if (!$admin_authenticated && $error_msg === "") {
                $stmt = $conn->prepare(
                    "SELECT user_id, username, email, password
                     FROM iuesrs
                     WHERE email = ? OR username = ?
                     LIMIT 1"
                );

                if (!$stmt) {
                    error_log('SEAWORK user login prepare failed: ' . $conn->error);
                    $error_msg = "تعذر إكمال تسجيل الدخول حالياً. حاول مرة أخرى لاحقاً.";
                } else {
                    $stmt->bind_param("ss", $login_identifier, $login_identifier);

                    if (!$stmt->execute()) {
                        $error_msg = "تعذر تنفيذ عملية تسجيل الدخول.";
                    } else {
                        $stmt->store_result();

                        if ($stmt->num_rows === 0) {
                            $error_msg = "بيانات الدخول غير صحيحة.";
                        } else {
                            $user_id = 0;
                            $username = "";
                            $user_email = "";
                            $stored_password = "";

                            $stmt->bind_result($user_id, $username, $user_email, $stored_password);
                            $stmt->fetch();

                            $password_correct = seawork_verify_and_upgrade_password(
                                $conn,
                                'iuesrs',
                                (int)$user_id,
                                (string)$stored_password,
                                (string)$password
                            );

                            if ($password_correct) {
                                session_regenerate_id(true);

                                $_SESSION["user_id"] = $user_id;
                                $_SESSION["username"] = $username;
                                $_SESSION["email"] = $user_email;
                                $_SESSION["logged_in"] = true;

                                header("Location: /main.php");
                                exit;
                            } else {
                                $error_msg = "بيانات الدخول غير صحيحة.";
                            }
                        }
                    }
                    $stmt->close();
                }
            }
        }
    }

    /* =====================================================
       إنشاء حساب جديد - داخل نفس login.php
       ===================================================== */

    elseif ($action === "register") {

        $mode = "register";

        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $gender = $_POST["gender"] ?? "";
        $age = trim($_POST["age"] ?? "");

        if (
            $name === "" ||
            $email === "" ||
            $password === "" ||
            $gender === "" ||
            $age === ""
        ) {

            $error_msg =
                "الرجاء تعبئة جميع الحقول المطلوبة.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {

            $error_msg = "البريد الإلكتروني غير صحيح أو يتجاوز الحد المسموح (254 حرفًا).";

        } elseif (!ctype_digit($age)) {

            $error_msg =
                "العمر يجب أن يكون رقمًا صحيحًا.";

        } elseif (strlen($password) < 6) {

            $error_msg =
                "كلمة المرور يجب أن تكون 6 أحرف أو أكثر.";

        } else {

            $check = $conn->prepare(
                "SELECT user_id FROM iuesrs WHERE email = ? LIMIT 1"
            );

            if (!$check) {

                error_log('SEAWORK registration email check prepare failed: ' . $conn->error);
                $error_msg = "تعذر إكمال إنشاء الحساب حالياً. حاول مرة أخرى لاحقاً.";

            } else {

                $check->bind_param("s", $email);
                $check->execute();
                $check->store_result();

                if ($check->num_rows > 0) {

                    $error_msg =
                        "هذا البريد الإلكتروني مسجل مسبقًا. اضغط «لدي حساب بالفعل» لتسجيل الدخول.";

                    $mode = "login";
                    $login_email_value = $email;

                } else {

                    $cv_name = "";

                    if (
                        isset($_FILES["cv"]) &&
                        $_FILES["cv"]["error"] !== UPLOAD_ERR_NO_FILE
                    ) {

                        if (!validate_cv_upload($_FILES["cv"])) {
                            $error_msg = "السيرة الذاتية يجب أن تكون PDF أو DOC أو DOCX صالحًا وألا يتجاوز حجمها 5 ميغابايت.";
                        } else {
                            $extension = strtolower(pathinfo($_FILES["cv"]["name"], PATHINFO_EXTENSION));
                            $upload_dir = "uploads/";
                            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                            $cv_name = time() . "_" . bin2hex(random_bytes(5)) . "." . $extension;
                            $cv_path = $upload_dir . $cv_name;
                            if (!move_uploaded_file($_FILES["cv"]["tmp_name"], $cv_path)) {
                                $cv_name = "";
                                $error_msg = "تعذر حفظ السيرة الذاتية المرفقة.";
                            }
                        }
                    }
                    if ($error_msg === "") {
                    $hashed_password = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $conn->prepare(
                        "INSERT INTO iuesrs
                        (username, email, password, gender, age, cv)
                        VALUES (?, ?, ?, ?, ?, ?)"
                    );

                    if (!$stmt) {

                        error_log('SEAWORK registration prepare failed: ' . $conn->error);
                        $error_msg = "تعذر إكمال إنشاء الحساب حالياً. حاول مرة أخرى لاحقاً.";

                    } else {

                        $age_value = (int)$age;

                        /* age في قاعدة بياناتك varchar، لذلك نرسل القيمة كنص */
                        $age_text = (string)$age_value;

                        $stmt->bind_param(
                            "ssssss",
                            $name,
                            $email,
                            $hashed_password,
                            $gender,
                            $age_text,
                            $cv_name
                        );

                        if ($stmt->execute()) {

                            $new_user_id = $conn->insert_id;

                            session_regenerate_id(true);

                            $_SESSION["user_id"] = $new_user_id;
                            $_SESSION["username"] = $name;
                            $_SESSION["email"] = $email;
                            $_SESSION["logged_in"] = true;

                            header("Location: main.php");
                            exit;

                        } else {

                            error_log('SEAWORK registration execute failed: ' . $stmt->error);
                            $error_msg = "تعذر إكمال إنشاء الحساب حالياً. حاول مرة أخرى لاحقاً.";
                        }

                        $stmt->close();
                    }
                    }
                }

                $check->close();
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الحساب | SEAWORK</title>
    <meta name="robots" content="noindex, follow">

    <link rel="stylesheet" href="/frontend/css/job.css?v=2.1">

    <style>
        .account-page { min-height: calc(100vh - 150px); display:flex; justify-content:center; align-items:center; padding:40px 20px; }
        .account-box { width:100%; max-width:480px; background:rgba(17,28,51,.96); border:1px solid rgba(77,184,255,.2); border-top:4px solid #4db8ff; border-radius:15px; padding:30px; box-shadow:0 15px 40px rgba(0,0,0,.35); }
        .account-title { text-align:center; margin-bottom:25px; }
        .account-title h1 { color:#4db8ff; font-size:30px; margin:0 0 5px; }
        .account-title p { color:#b0c4de; font-size:14px; margin:0; }
        .account-tabs { display:flex; gap:10px; margin-bottom:25px; }
        .account-tabs a { flex:1; text-align:center; text-decoration:none; padding:12px; border-radius:8px; color:#ddd; background:#22314f; transition:.3s; }
        .account-tabs a:hover { background:#294267; color:white; }
        .account-tabs a.active { background:linear-gradient(90deg,#00c6ff,#0072ff); color:white; font-weight:bold; }
        .account-form { display:flex; flex-direction:column; gap:15px; }
        .form-group { width:100%; }
        .form-group label { display:block; color:#00c6ff; margin-bottom:7px; font-size:14px; font-weight:bold; }
        .account-form input[type=text], .account-form input[type=email], .account-form input[type=password], .account-form input[type=number], .account-form input[type=file] { width:100%; box-sizing:border-box; padding:12px; background:#22314f; color:white; border:1px solid rgba(255,255,255,.15); border-radius:8px; outline:none; font-family:inherit; }
        .account-form input:focus { border-color:#4db8ff; box-shadow:0 0 8px rgba(77,184,255,.25); }
        .gender-box { display:flex; gap:30px; padding:12px; background:#22314f; border-radius:8px; }
        .gender-box label { color:white; margin:0; cursor:pointer; }
        .gender-box input { margin-left:5px; }
        .account-submit { width:100%; padding:13px; border:none; border-radius:8px; background:linear-gradient(90deg,#00c6ff,#0072ff); color:white; font-family:inherit; font-size:17px; font-weight:bold; cursor:pointer; transition:.3s; }
        .account-submit:hover { transform:translateY(-2px); box-shadow:0 6px 18px rgba(0,198,255,.25); }
        .account-error { background:rgba(220,53,69,.15); border:1px solid #dc3545; border-right:4px solid #dc3545; color:#ffb3b3; padding:12px; border-radius:8px; margin-bottom:18px; text-align:center; line-height:1.7; }
        .account-info { text-align:center; color:#9fb3c8; font-size:13px; margin-top:5px; }
        @media (max-width:600px) { .account-page{padding:25px 12px;} .account-box{padding:22px 18px;} .account-tabs{flex-direction:column;} }
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="account-page">
    <div class="account-box">

        <div class="account-title">
            <h1>SEAWORK</h1>
            <p>حسابك في منصة التوظيف</p>
        </div>

        <div class="account-tabs">
            <a href="login.php?mode=register" class="<?= $mode === 'register' ? 'active' : '' ?>">إنشاء حساب</a>
            <a href="login.php?mode=login" class="<?= $mode === 'login' ? 'active' : '' ?>">لدي حساب بالفعل</a>
        </div>

        <?php if ($error_msg !== ""): ?>
            <div class="account-error">
                <?= htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <?php if ($google_notice !== ''): ?>
            <div class="account-info" role="status" style="margin:0 0 16px;padding:12px;border:1px solid rgba(77,184,255,.35);border-radius:8px;color:#dbeafe">
                <?= htmlspecialchars($google_notice, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($google_oauth_ready): ?>
            <?php if (!empty($_SESSION['logged_in']) && !empty($_SESSION['user_id'])): ?>
                <a class="account-submit" style="display:block;box-sizing:border-box;text-align:center;text-decoration:none;margin-bottom:14px" href="/google_oauth.php?action=link">ربط حساب Google بحساب SEAWORK الحالي</a>
                <div class="account-info">ستتم المصادقة لدى Google؛ لا نطلب كلمة مرور Google ولا نخزنها.</div>
            <?php else: ?>
                <a class="account-submit" style="display:block;box-sizing:border-box;text-align:center;text-decoration:none;background:#fff;color:#263238;margin-bottom:14px" href="/google_oauth.php?action=login">المتابعة باستخدام Google</a>
                <div class="account-info">إذا كان لديك حساب SEAWORK بالبريد نفسه، سجّل الدخول إليه أولاً ثم اربطه من هذه الصفحة.</div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($mode === 'login'): ?>

            <form method="POST" action="login.php?mode=login" class="account-form">
                <input type="hidden" name="action" value="login">

                <div class="form-group">
                    <label for="login_email">البريد الإلكتروني أو اسم المستخدم</label>
                    <input type="text" id="login_email" name="login_email" placeholder="example@email.com أو اسم المستخدم" value="<?= htmlspecialchars($login_email_value, ENT_QUOTES, 'UTF-8') ?>" autocomplete="username" required>
                </div>

                <div class="form-group">
                    <label for="login_password">كلمة المرور</label>
                    <input type="password" id="login_password" name="login_password" placeholder="أدخل كلمة المرور" autocomplete="current-password" required>
                </div>

                <button type="submit" class="account-submit">تسجيل الدخول</button>

                <div class="account-info">أدخل البريد الإلكتروني وكلمة المرور اللذين استخدمتهما عند إنشاء الحساب.</div>
            </form>

        <?php else: ?>

            <form method="POST" action="login.php?mode=register" enctype="multipart/form-data" class="account-form">
                <input type="hidden" name="action" value="register">

                <div class="form-group">
                    <label for="name">الاسم</label>
                    <input type="text" id="name" name="name" placeholder="أدخل اسمك" required>
                </div>

                <div class="form-group">
                    <label for="email">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" maxlength="254" placeholder="example@gmail.com" required>
                </div>

                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <input type="password" id="password" name="password" placeholder="أدخل كلمة المرور" autocomplete="new-password" required>
                </div>

                <div class="form-group">
                    <label>الجنس</label>
                    <div class="gender-box">
                        <label><input type="radio" name="gender" value="male" required> ذكر</label>
                        <label><input type="radio" name="gender" value="female"> أنثى</label>
                    </div>
                </div>

                <div class="form-group">
                    <label for="age">العمر</label>
                    <input type="number" id="age" name="age" min="1" max="120" placeholder="أدخل عمرك" required>
                </div>

                <div class="form-group">
                    <label for="cv">السيرة الذاتية</label>
                    <input type="file" id="cv" name="cv" accept=".pdf,.doc,.docx">
                </div>

                <button type="submit" class="account-submit">إنشاء الحساب</button>

                <div class="account-info">لديك حساب بالفعل؟ اضغط على «لدي حساب بالفعل».</div>
            </form>

        <?php endif; ?>

    </div>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>

<?php
$conn->close();
?>
