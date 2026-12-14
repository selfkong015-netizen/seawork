<?php
session_start();

include 'config/config.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {

        $error = "يرجى إدخال اسم المستخدم وكلمة المرور.";

    } else {

        /*
         * البحث عن المدير في جدول iadmins
         *
         * الأعمدة:
         * admin_id
         * username
         * password
         */

        $sql = "SELECT admin_id, username, password
                FROM iadmins
                WHERE username = ?
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {

            $error = "حدث خطأ في الاتصال بقاعدة البيانات.";

        } else {

            $stmt->bind_param("s", $username);

            if ($stmt->execute()) {

                $result = $stmt->get_result();

                if ($result->num_rows === 1) {

                    $admin = $result->fetch_assoc();

                    /*
                     * يدعم:
                     * 1- كلمات المرور المشفرة باستخدام password_hash()
                     * 2- كلمات المرور الموجودة حاليًا كنص عادي
                     */

                    $passwordCorrect = false;

                    if (password_verify($password, $admin["password"])) {

                        $passwordCorrect = true;

                    } elseif (hash_equals(
                        (string)$admin["password"],
                        (string)$password
                    )) {

                        $passwordCorrect = true;
                    }

                    if ($passwordCorrect) {

                        /*
                         * تسجيل دخول المدير
                         */

                        session_regenerate_id(true);

                        $_SESSION["admin_id"] = $admin["admin_id"];
                        $_SESSION["admin_username"] = $admin["username"];
                        $_SESSION["manager_logged_in"] = true;
                        $_SESSION["manager_login"] = $admin["username"];

                        /*
                         * الانتقال إلى لوحة المدير
                         */

                        header("Location: manger.php");
                        exit;

                    } else {

                        $error = "اسم المستخدم أو كلمة المرور غير صحيحة.";
                    }

                } else {

                    $error = "اسم المستخدم أو كلمة المرور غير صحيحة.";
                }

            } else {

                $error = "حدث خطأ أثناء تنفيذ عملية تسجيل الدخول.";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>تسجيل الدخول | النظام الشامل</title>


    <link
        rel="stylesheet"
        href="/frontend/css/job.css"
    >


</head>

<body class="admin-login-page">

<?php include 'includes/header.php'; ?>

<main class="admin-login-main">
    <section class="admin-login-card" aria-labelledby="login-title">

        <div class="admin-login-icon" aria-hidden="true">🔐</div>

        <div class="admin-login-heading">
            <span>SEAWORK</span>
            <h1 id="login-title">تسجيل دخول المدير</h1>
            <p>الدخول الآمن إلى لوحة تحكم النظام</p>
        </div>

        <?php if ($error !== ""): ?>
            <div class="admin-login-error" role="alert">
                <span aria-hidden="true">⚠️</span>
                <span><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="admin-login-form">
            <div class="admin-login-field">
                <label for="username">اسم المستخدم</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="أدخل اسم المستخدم"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="admin-login-field">
                <label for="password">كلمة المرور</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="أدخل كلمة المرور"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="admin-login-btn">
                <span>دخول إلى لوحة التحكم</span>
                <span aria-hidden="true">←</span>
            </button>
        </form>

        <div class="admin-login-note">
            <span aria-hidden="true">🛡️</span>
            <span>هذه الصفحة مخصصة لمدير النظام فقط</span>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
