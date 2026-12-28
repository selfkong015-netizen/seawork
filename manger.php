<?php

session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
include 'config/config.php';
require_once __DIR__ . '/modules/password_compat.php';
require_once __DIR__ . '/modules/accounting_module.php';
require_once __DIR__ . '/modules/hr_module.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $expected_csrf = (string)($_SESSION['csrf_token'] ?? '');
    $submitted_csrf = (string)($_POST['csrf_token'] ?? '');
    if ($expected_csrf === '' || !hash_equals($expected_csrf, $submitted_csrf)) {
        http_response_code(403);
        exit('تعذر التحقق من الطلب. حدّث الصفحة وحاول مجدداً.');
    }
}

/* =========================================================
   أدوات عامة
   ========================================================= */
function manager_h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (!function_exists('attachment_url')) {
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
}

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

/* =========================================================
   تحديث بنية جدول iposts لدعم الصور وفيديوهات يوتيوب
   ========================================================= */
if (isset($conn) && $conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS iadmins (
        admin_id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        email VARCHAR(255) DEFAULT NULL,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $admin_cols = [];
    $adm_res = $conn->query("SHOW COLUMNS FROM iadmins");
    if ($adm_res) {
        while($c = $adm_res->fetch_assoc()) {
            $admin_cols[] = $c['Field'];
        }
    }
    if (!in_array('email', $admin_cols, true)) {
        $conn->query("ALTER TABLE iadmins ADD COLUMN email VARCHAR(255) DEFAULT NULL");
    }
    if (!in_array('password', $admin_cols, true)) {
        $conn->query("ALTER TABLE iadmins ADD COLUMN password VARCHAR(255) NOT NULL DEFAULT ''");
    }
    if (!in_array('created_at', $admin_cols, true)) {
        $conn->query("ALTER TABLE iadmins ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
    }
    /* عمود is_main: 1 = المدير الرئيسي، 0 = وسيط مستقل */
    if (!in_array('is_main', $admin_cols, true)) {
        $conn->query("ALTER TABLE iadmins ADD COLUMN is_main TINYINT(1) DEFAULT 0");
    }
    /* وثيقة شروط الاستخدام المخصصة للوسيط */
    if (!in_array('terms_text', $admin_cols, true)) {
        $conn->query("ALTER TABLE iadmins ADD COLUMN terms_text TEXT DEFAULT NULL");
    }
    /* بيانات مكتب التوظيف الخاص بالوسيط */
    $office_fields = [
        'office_name' => 'VARCHAR(255) DEFAULT NULL',
        'license_no'  => 'VARCHAR(100) DEFAULT NULL',
        'phone'       => 'VARCHAR(50) DEFAULT NULL',
        'city'        => 'VARCHAR(100) DEFAULT NULL',
        'address'     => 'VARCHAR(255) DEFAULT NULL',
        'bio'         => 'TEXT DEFAULT NULL',
        'bank_name'   => 'VARCHAR(100) DEFAULT NULL',
        'iban'        => 'VARCHAR(100) DEFAULT NULL',
        'office_logo' => 'VARCHAR(255) DEFAULT NULL',
    ];
    foreach ($office_fields as $of_name => $of_def) {
        if (!in_array($of_name, $admin_cols, true)) {
            $conn->query("ALTER TABLE iadmins ADD COLUMN `$of_name` $of_def");
        }
    }

    /* أعمدة الصلاحيات */
    $permission_fields = [
        'perm_applications',
        'perm_users',
        'perm_companies',
        'perm_jobs',
        'perm_posts',
        'perm_export_backup',
        'perm_admins',
        'perm_accounting',
        'perm_hr'
    ];
    foreach ($permission_fields as $pf) {
        if (!in_array($pf, $admin_cols, true)) {
            $conn->query("ALTER TABLE iadmins ADD COLUMN `$pf` TINYINT(1) DEFAULT 1");
        }
    }

    /* ربط الوظائف بالوسيط صاحبها */
    $job_cols = [];
    $jcol_res = $conn->query("SHOW COLUMNS FROM ijobs");
    if ($jcol_res) { while($c = $jcol_res->fetch_assoc()) { $job_cols[] = $c['Field']; } }
    if (!in_array('owner_admin_id', $job_cols, true)) {
        $conn->query("ALTER TABLE ijobs ADD COLUMN owner_admin_id INT DEFAULT NULL");
    }

    /* ربط الطلبات بالوسيط الذي يستقبلها */
    $app_cols_list = [];
    $acol_res = $conn->query("SHOW COLUMNS FROM iapplications");
    if ($acol_res) { while($c = $acol_res->fetch_assoc()) { $app_cols_list[] = $c['Field']; } }
    if (!in_array('owner_admin_id', $app_cols_list, true)) {
        $conn->query("ALTER TABLE iapplications ADD COLUMN owner_admin_id INT DEFAULT NULL");
    }

    /* جدول استحقاقات العمولة */
    $conn->query("CREATE TABLE IF NOT EXISTS icommissions (
        commission_id INT AUTO_INCREMENT PRIMARY KEY,
        admin_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        amount DECIMAL(10,2) DEFAULT 0,
        due_date DATE NOT NULL,
        notes TEXT DEFAULT NULL,
        status ENUM('pending','paid','overdue') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (admin_id) REFERENCES iadmins(admin_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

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
    if (!in_array('is_visible', $post_cols, true)) {
        $conn->query("ALTER TABLE iposts ADD COLUMN is_visible TINYINT(1) DEFAULT 1");
    }

    $conn->query("CREATE TABLE IF NOT EXISTS iannouncements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) DEFAULT '',
        content TEXT NOT NULL,
        badge_text VARCHAR(100) DEFAULT '',
        bg_color VARCHAR(50) DEFAULT '#ffffff',
        text_color VARCHAR(50) DEFAULT '#1e293b',
        button_text VARCHAR(100) DEFAULT '',
        button_url VARCHAR(255) DEFAULT '',
        is_active TINYINT(1) DEFAULT 1,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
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

        if ($admin_email_col !== null && $admin_username_col !== null) {
            $admin_stmt = $conn->prepare(
                "SELECT admin_id, `$admin_password_col` FROM iadmins
                 WHERE `$admin_username_col` = ? OR `$admin_email_col` = ? LIMIT 1"
            );
        } else {
            $login_col = $admin_email_col ?? $admin_username_col;
            $admin_stmt = $conn->prepare(
                "SELECT admin_id, `$admin_password_col` FROM iadmins
                 WHERE `$login_col` = ? LIMIT 1"
            );
        }

        if (!$admin_stmt) {
            $error = 'تعذر تجهيز دخول المدير: ' . $conn->error;
        } else {
            if ($admin_email_col !== null && $admin_username_col !== null) {
                $admin_stmt->bind_param('ss', $login_value, $login_value);
            } else {
                $admin_stmt->bind_param('s', $login_value);
            }
            $admin_stmt->execute();
            $admin_stmt->store_result();

            if ($admin_stmt->num_rows !== 1) {
                $error = 'بيانات المدير غير صحيحة.';
            } else {
                $authenticated_admin_id = 0;
                $stored_admin_password = '';
                $admin_stmt->bind_result($authenticated_admin_id, $stored_admin_password);
                $admin_stmt->fetch();

                $valid = seawork_verify_and_upgrade_password($conn, 'iadmins', (int)$authenticated_admin_id, (string)$stored_admin_password, (string)$login_password);

                if ($valid) {
                    session_regenerate_id(true);
                    $_SESSION['manager_logged_in'] = true;
                    $_SESSION['manager_login'] = $login_value;
                    $_SESSION['admin_id'] = (int)$authenticated_admin_id;
                    header('Location: /manger.php');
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
    header('Location: /main.php');
    exit;
}

/* =========================================================
   تحميل حالة دخول المدير وقراءة الصلاحيات المخصصة
   ========================================================= */
$is_manager = isset($_SESSION['manager_logged_in']) && $_SESSION['manager_logged_in'] === true;

// قصر الوصول للوحة التحكم حصراً على حسابات المدير والوسطاء
if (!$is_manager) {
    header('Location: /login.php?mode=login');
    exit;
}

$my_permissions = [
    'perm_applications' => 0,
    'perm_users' => 0,
    'perm_companies' => 0,
    'perm_jobs' => 0,
    'perm_posts' => 0,
    'perm_export_backup' => 0,
    'perm_admins' => 0,
    'perm_accounting' => 0,
    'perm_hr' => 0
];
$current_admin_id = 0;
$is_main_admin = false;
$current_admin_row = null;

if ($is_manager) {
    $cur_login = $_SESSION['manager_login'] ?? '';
    $p_stmt = $conn->prepare("SELECT admin_id, username, email, password, is_main, perm_applications, perm_users, perm_companies, perm_jobs, perm_posts, perm_export_backup, perm_admins, perm_accounting, perm_hr, terms_text, office_name, license_no, phone, city, address, bio, bank_name, iban, office_logo FROM iadmins WHERE username = ? OR email = ? LIMIT 1");
    if ($p_stmt) {
        $p_stmt->bind_param('ss', $cur_login, $cur_login);
        $p_stmt->execute();
        $p_stmt->store_result();
        if ($p_stmt->num_rows === 1) {
            $p_admin_id = 0; $p_username = ''; $p_email = ''; $p_password = ''; $p_is_main = 0;
            $p_perm_applications = 1; $p_perm_users = 1; $p_perm_companies = 1; $p_perm_jobs = 1;
            $p_perm_posts = 1; $p_perm_export_backup = 1; $p_perm_admins = 1; $p_perm_accounting = 1; $p_perm_hr = 1;
            $p_terms_text = null; $p_office_name = null; $p_license_no = null; $p_phone = null; $p_city = null;
            $p_address = null; $p_bio = null; $p_bank_name = null; $p_iban = null; $p_office_logo = null;
            $p_stmt->bind_result(
                $p_admin_id, $p_username, $p_email, $p_password, $p_is_main,
                $p_perm_applications, $p_perm_users, $p_perm_companies, $p_perm_jobs,
                $p_perm_posts, $p_perm_export_backup, $p_perm_admins, $p_perm_accounting,
                $p_perm_hr, $p_terms_text, $p_office_name, $p_license_no, $p_phone,
                $p_city, $p_address, $p_bio, $p_bank_name, $p_iban, $p_office_logo
            );
            $p_stmt->fetch();
            $p_row = [
                'admin_id'=>$p_admin_id, 'username'=>$p_username, 'email'=>$p_email, 'password'=>$p_password, 'is_main'=>$p_is_main,
                'perm_applications'=>$p_perm_applications, 'perm_users'=>$p_perm_users, 'perm_companies'=>$p_perm_companies, 'perm_jobs'=>$p_perm_jobs,
                'perm_posts'=>$p_perm_posts, 'perm_export_backup'=>$p_perm_export_backup, 'perm_admins'=>$p_perm_admins, 'perm_accounting'=>$p_perm_accounting, 'perm_hr'=>$p_perm_hr,
                'terms_text'=>$p_terms_text, 'office_name'=>$p_office_name, 'license_no'=>$p_license_no, 'phone'=>$p_phone, 'city'=>$p_city, 'address'=>$p_address, 'bio'=>$p_bio, 'bank_name'=>$p_bank_name, 'iban'=>$p_iban, 'office_logo'=>$p_office_logo
            ];
            $current_admin_row = $p_row;
            $current_admin_id = (int)$p_row['admin_id'];
            $is_main_admin = (int)($p_row['is_main'] ?? 0) === 1;
            foreach ($my_permissions as $pk => $pv) {
                if (isset($p_row[$pk])) {
                    $my_permissions[$pk] = (int)$p_row[$pk];
                }
            }
            /* ---- تحديد المدير الرئيسي ----
               الأولوية: is_main=1 في DB، وإن لم يكن فأصغر admin_id يُعدّ رئيسياً */
            if (!$is_main_admin && $current_admin_id > 0) {
                $first_res = $conn->query("SELECT MIN(admin_id) as first_id FROM iadmins");
                $first_row = $first_res ? $first_res->fetch_assoc() : null;
                if ($first_row && (int)$first_row['first_id'] === $current_admin_id) {
                    $is_main_admin = true;
                    /* تثبيت is_main في قاعدة البيانات */
                    $conn->query("UPDATE iadmins SET is_main=1 WHERE admin_id={$current_admin_id} LIMIT 1");
                }
            }
            if ($is_main_admin) {
                foreach ($my_permissions as $pk => $_) {
                    $my_permissions[$pk] = 1;
                }
            }
        } else {
            unset($_SESSION['manager_logged_in'], $_SESSION['manager_login'], $_SESSION['admin_id'], $_SESSION['is_main_admin']);
            session_regenerate_id(true);
            header('Location: /login.php?mode=login');
            exit;
        }
        $p_stmt->close();
    } else {
        unset($_SESSION['manager_logged_in'], $_SESSION['manager_login'], $_SESSION['admin_id'], $_SESSION['is_main_admin']);
        session_regenerate_id(true);
        header('Location: /login.php?mode=login');
        exit;
    }
}

// تحديد التبويب الحالي للحفاظ على ثبات الواجهات عند العمليات
$active_tab = trim($_POST['active_section'] ?? $_GET['section'] ?? $_GET['active_section'] ?? '');
if ($active_tab === '' && isset($_POST['action'])) {
    $act = $_POST['action'];
    if (in_array($act, ['update_office_profile', 'clear_office_profile'], true)) {
        $active_tab = 'my_office';
    } elseif (in_array($act, ['add_broker_job', 'edit_broker_job', 'delete_broker_job'], true)) {
        $active_tab = 'broker_jobs';
    } elseif ($act === 'update_terms') {
        $active_tab = 'my_terms';
    } elseif (in_array($act, ['add_commission', 'edit_commission', 'delete_commission'], true)) {
        $active_tab = 'commissions';
    } elseif (in_array($act, ['add_job', 'edit_job', 'delete_job'], true)) {
        $active_tab = 'jobs';
    } elseif (in_array($act, ['add_post', 'edit_post', 'delete_post', 'toggle_post_visibility'], true)) {
        $active_tab = 'posts';
    } elseif (in_array($act, ['add_admin', 'update_admin_permissions', 'delete_admin'], true)) {
        $active_tab = 'admins';
    } elseif (in_array($act, ['edit_user', 'delete_user'], true)) {
        $active_tab = 'users';
    } elseif (in_array($act, ['edit_company', 'delete_company'], true)) {
        $active_tab = 'companies';
    } elseif (in_array($act, ['create_journal_entry', 'add_chart_account', 'update_chart_account'], true)) {
        $active_tab = 'accounting';
    } elseif (in_array($act, ['add_employee', 'update_employee', 'record_attendance', 'generate_payroll', 'approve_payroll'], true)) {
        $active_tab = 'hr';
    } elseif (in_array($act, ['decision', 'edit_application', 'delete_application'], true)) {
        $active_tab = 'applications';
    }
}

// حماية إضافية: إن كان التبويب المطلوب محجوباً بالصلاحيات يتم التحويل تلقائياً
if (!$is_main_admin) {
    if ($active_tab === 'admins' && empty($my_permissions['perm_admins'])) {
        $active_tab = 'my_office';
    } elseif ($active_tab === 'users' && empty($my_permissions['perm_users'])) {
        $active_tab = 'my_office';
    } elseif ($active_tab === 'companies' && empty($my_permissions['perm_companies'])) {
        $active_tab = 'my_office';
    } elseif ($active_tab === 'posts' && empty($my_permissions['perm_posts'])) {
        $active_tab = 'my_office';
    } elseif ($active_tab === 'export_backup' && empty($my_permissions['perm_export_backup'])) {
        $active_tab = 'my_office';
    } elseif ($active_tab === 'applications' && empty($my_permissions['perm_applications'])) {
        $active_tab = 'my_office';
    } elseif ($active_tab === 'broker_jobs' && empty($my_permissions['perm_jobs'])) {
        $active_tab = 'my_office';
    } elseif ($active_tab === 'accounting' && empty($my_permissions['perm_accounting'])) {
        $active_tab = 'my_office';
    } elseif ($active_tab === 'hr' && empty($my_permissions['perm_hr'])) {
        $active_tab = 'my_office';
    }
}
if ($active_tab === '') {
    $active_tab = $is_main_admin ? 'applications' : 'my_office';
}

// رسائل التنبيهات القادمة من جلسة التصدير أو الاستعادة
if (!empty($_SESSION['manager_msg_success'])) {
    $message = $_SESSION['manager_msg_success'];
    unset($_SESSION['manager_msg_success']);
}
if (!empty($_SESSION['manager_msg_error'])) {
    $error = $_SESSION['manager_msg_error'];
    unset($_SESSION['manager_msg_error']);
}

/* =========================================================
   معالجة عمليات مدير النظام وتحديد الصلاحيات
   ========================================================= */
if ($is_manager && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. قرار قبول / رفض الطلب
    if ($action === 'decision') {
        if (!$my_permissions['perm_applications']) {
            $error = 'عذراً، ليس لديك صلاحية التحكم في طلبات التقديم والمقابلات.';
        } else {
            $application_id = (int)($_POST['application_id'] ?? 0);
            $decision = $_POST['decision'] ?? '';

            if ($application_id <= 0 || !in_array($decision, ['accepted', 'rejected'], true)) {
                $error = 'بيانات القرار غير صحيحة.';
            } else {
                $manager_notes = trim($_POST['manager_notes'] ?? '');
                if ($is_main_admin) {
                    $update = $conn->prepare("UPDATE iapplications SET status = ?, manager_notes = ? WHERE app_id = ?");
                } else {
                    $update = $conn->prepare("UPDATE iapplications AS a INNER JOIN ijobs AS j ON j.job_id = a.job_id SET a.status = ?, a.manager_notes = ? WHERE a.app_id = ? AND j.owner_admin_id = ?");
                }
                if ($update) {
                    if ($is_main_admin) {
                        $update->bind_param('ssi', $decision, $manager_notes, $application_id);
                    } else {
                        $update->bind_param('ssii', $decision, $manager_notes, $application_id, $current_admin_id);
                    }
                    if ($update->execute()) {
                        $message = $decision === 'accepted' ? 'تم قبول الطلب وإضافة ملاحظات المدير بنجاح.' : 'تم رفض الطلب وتسجيل القرار بنجاح.';
                    } else {
                        $error = 'تعذر حفظ القرار: ' . $update->error;
                    }
                    $update->close();
                }
            }
        }
    }

    // 2. حذف طلب تقديم / مقابلة
    if ($action === 'delete_application') {
        if (!$my_permissions['perm_applications']) {
            $error = 'عذراً، ليس لديك صلاحية حذف طلبات التقديم والطلبات.';
        } else {
            $application_id = (int)($_POST['application_id'] ?? 0);
            if ($application_id > 0) {
                if ($is_main_admin) {
                    $stmt = $conn->prepare("DELETE FROM iapplications WHERE app_id = ?");
                } else {
                    $stmt = $conn->prepare("DELETE a FROM iapplications AS a INNER JOIN ijobs AS j ON j.job_id = a.job_id WHERE a.app_id = ? AND j.owner_admin_id = ?");
                }
                if ($stmt) {
                    if ($is_main_admin) {
                        $stmt->bind_param('i', $application_id);
                    } else {
                        $stmt->bind_param('ii', $application_id, $current_admin_id);
                    }
                    if ($stmt->execute()) {
                        $message = 'تم حذف طلب التقديم / المقابلة بنجاح.';
                    } else {
                        $error = 'تعذر الحذف: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
    }

    // 3. تعديل طلب تقديم / مقابلة
    if ($action === 'edit_application') {
        if (!$my_permissions['perm_applications']) {
            $error = 'عذراً، ليس لديك صلاحية تعديل طلبات التقديم.';
        } else {
            $application_id = (int)($_POST['application_id'] ?? 0);
            $applicant_name = trim($_POST['applicant_name'] ?? '');
            $applicant_email = trim($_POST['applicant_email'] ?? '');
            $applicant_experience = trim($_POST['applicant_experience'] ?? '');
            $status = $_POST['status'] ?? 'pending';

            $manager_notes = trim($_POST['manager_notes'] ?? '');
            if ($application_id > 0 && in_array($status, ['pending', 'accepted', 'rejected'], true)) {
                if ($is_main_admin) {
                    $stmt = $conn->prepare("UPDATE iapplications SET applicant_name = ?, applicant_email = ?, applicant_experience = ?, status = ?, manager_notes = ? WHERE app_id = ?");
                } else {
                    $stmt = $conn->prepare("UPDATE iapplications AS a INNER JOIN ijobs AS j ON j.job_id = a.job_id SET a.applicant_name = ?, a.applicant_email = ?, a.applicant_experience = ?, a.status = ?, a.manager_notes = ? WHERE a.app_id = ? AND j.owner_admin_id = ?");
                }
                if ($stmt) {
                    if ($is_main_admin) {
                        $stmt->bind_param('sssssi', $applicant_name, $applicant_email, $applicant_experience, $status, $manager_notes, $application_id);
                    } else {
                        $stmt->bind_param('sssssii', $applicant_name, $applicant_email, $applicant_experience, $status, $manager_notes, $application_id, $current_admin_id);
                    }
                    if ($stmt->execute()) {
                        $message = 'تم تحديث البيانات والحفظ بنجاح.';
                    } else {
                        $error = 'تعذر حفظ البيانات: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
    }

    // 4. حذف مستخدم
    if ($action === 'delete_user') {
        if (!$my_permissions['perm_users']) {
            $error = 'عذراً، ليس لديك صلاحية حذف المستخدمين.';
        } else {
            $user_id = (int)($_POST['user_id'] ?? 0);
            if ($user_id > 0) {
                $del_apps = $conn->prepare("DELETE FROM iapplications WHERE user_id = ?");
                if ($del_apps) {
                    $del_apps->bind_param('i', $user_id);
                    $del_apps->execute();
                    $del_apps->close();
                }

                $stmt = $conn->prepare("DELETE FROM iuesrs WHERE user_id = ?");
                if ($stmt) {
                    $stmt->bind_param('i', $user_id);
                    if ($stmt->execute()) {
                        $message = 'تم حذف المستخدم وجميع طلباته بنجاح.';
                    } else {
                        $error = 'تعذر حذف المستخدم: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
    }

    // 5. تعديل وحفظ بيانات مستخدم
    if ($action === 'edit_user') {
        if (!$my_permissions['perm_users']) {
            $error = 'عذراً، ليس لديك صلاحية تعديل بيانات المستخدمين.';
        } else {
            $user_id = (int)($_POST['user_id'] ?? 0);
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $gender = trim($_POST['gender'] ?? '');
            $age = (int)($_POST['age'] ?? 0);

            if ($user_id > 0 && $username !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254) {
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
    }

    // 6. حذف شركة (وحذف الوظائف والطلبات المرتبطة بها)
    if ($action === 'delete_company') {
        if (!$my_permissions['perm_companies']) {
            $error = 'عذراً، ليس لديك صلاحية حذف الشركات.';
        } else {
            $employer_id = (int)($_POST['employer_id'] ?? 0);
            if ($employer_id > 0) {
                $del_apps = $conn->prepare("DELETE FROM iapplications WHERE job_id IN (SELECT job_id FROM ijobs WHERE employer_id = ?)");
                if ($del_apps) {
                    $del_apps->bind_param('i', $employer_id);
                    $del_apps->execute();
                    $del_apps->close();
                }

                $del_jobs = $conn->prepare("DELETE FROM ijobs WHERE employer_id = ?");
                if ($del_jobs) {
                    $del_jobs->bind_param('i', $employer_id);
                    $del_jobs->execute();
                    $del_jobs->close();
                }

                $stmt = $conn->prepare("DELETE FROM iemployers WHERE employer_id = ?");
                if ($stmt) {
                    $stmt->bind_param('i', $employer_id);
                    if ($stmt->execute()) {
                        $message = 'تم حذف حساب الشركة وجميع وظائفها بنجاح.';
                    } else {
                        $error = 'تعذر حذف الشركة: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
    }

    // 7. تعديل وحفظ بيانات شركة
    if ($action === 'edit_company') {
        if (!$my_permissions['perm_companies']) {
            $error = 'عذراً، ليس لديك صلاحية تعديل بيانات الشركات.';
        } else {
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
    }

    // 7-ب. حذف وظيفة
    if ($action === 'delete_job') {
        if (!$my_permissions['perm_jobs']) {
            $error = 'عذراً، ليس لديك صلاحية حذف الوظائف.';
        } else {
            $job_id = (int)($_POST['job_id'] ?? 0);
            if ($job_id > 0) {
                $emp_id = 0;
                $get_emp = $conn->prepare("SELECT employer_id FROM ijobs WHERE job_id = ? LIMIT 1");
                if ($get_emp) {
                    $get_emp->bind_param('i', $job_id);
                    $get_emp->execute();
                    $get_emp->bind_result($emp_id);
                    $get_emp->fetch();
                    $get_emp->close();
                }

                $del_apps = $conn->prepare("DELETE FROM iapplications WHERE job_id = ?");
                if ($del_apps) {
                    $del_apps->bind_param('i', $job_id);
                    $del_apps->execute();
                    $del_apps->close();
                }

                $stmt = $conn->prepare("DELETE FROM ijobs WHERE job_id = ?");
                if ($stmt) {
                    $stmt->bind_param('i', $job_id);
                    if ($stmt->execute()) {
                        $message = 'تم حذف الوظيفة بنجاح.';
                        if ($emp_id > 0) {
                            $del_apps_emp = $conn->prepare("DELETE FROM iapplications WHERE job_id IN (SELECT job_id FROM ijobs WHERE employer_id = ?)");
                            if ($del_apps_emp) {
                                $del_apps_emp->bind_param('i', $emp_id);
                                $del_apps_emp->execute();
                                $del_apps_emp->close();
                            }
                            $del_jobs_emp = $conn->prepare("DELETE FROM ijobs WHERE employer_id = ?");
                            if ($del_jobs_emp) {
                                $del_jobs_emp->bind_param('i', $emp_id);
                                $del_jobs_emp->execute();
                                $del_jobs_emp->close();
                            }
                            $del_emp = $conn->prepare("DELETE FROM iemployers WHERE employer_id = ?");
                            if ($del_emp) {
                                $del_emp->bind_param('i', $emp_id);
                                $del_emp->execute();
                                $del_emp->close();
                            }
                            $message = 'تم حذف الوظيفة المعروضة والشركة المرتبطة بها بنجاح.';
                        }
                    } else {
                        $error = 'تعذر حذف الوظيفة: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
    }

    // 7-ج. تعديل وظيفة
    if ($action === 'edit_job') {
        if (!$my_permissions['perm_jobs']) {
            $error = 'عذراً، ليس لديك صلاحية تعديل الوظائف.';
        } else {
            $job_id = (int)($_POST['job_id'] ?? 0);
            $job_title = trim($_POST['job_title'] ?? '');
            $company_name = trim($_POST['company_name'] ?? '');
            $salary = trim($_POST['salary'] ?? '');
            $location = trim($_POST['location'] ?? '');

            if ($job_id > 0 && $job_title !== '') {
                $stmt = $conn->prepare("UPDATE ijobs SET job_title = ?, company_name = ?, salary = ?, location = ? WHERE job_id = ?");
                if ($stmt) {
                    $stmt->bind_param('ssssi', $job_title, $company_name, $salary, $location, $job_id);
                    if ($stmt->execute()) {
                        $message = 'تم حفظ التغييرات على الوظيفة بنجاح.';
                    } else {
                        $error = 'تعذر تعديل الوظيفة: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            } else {
                $error = 'يرجى إدخال المسمى الوظيفي.';
            }
        }
    }

    // 8. إضافة مقال جديد
    if ($action === 'add_post') {
        if (!$my_permissions['perm_posts']) {
            $error = 'عذراً، ليس لديك صلاحية نشر المقالات.';
        } else {
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $youtube_url = trim($_POST['youtube_url'] ?? '');
            $is_visible = isset($_POST['is_visible']) ? 1 : 0;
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

            if ($title === '') {
                $error = 'يرجى إدخال عنوان المقال / المنشور.';
            } else {
                if ($content === '') {
                    $content = $title;
                }
                if ($error === '') {
                    $stmt = $conn->prepare("INSERT INTO iposts (title, content, author, image, youtube_url, is_visible) VALUES (?, ?, ?, ?, ?, ?)");
                    if ($stmt) {
                        $stmt->bind_param('sssssi', $title, $content, $author, $image_path, $youtube_url, $is_visible);
                        if ($stmt->execute()) {
                            $message = 'تم إدراج المقال/الفيديو بنجاح.';
                        } else {
                            $error = 'تعذر إضافة المقال: ' . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
            }
        }
    }

    // 9. تعديل مقال
    if ($action === 'edit_post') {
        if (!$my_permissions['perm_posts']) {
            $error = 'عذراً، ليس لديك صلاحية تعديل المقالات.';
        } else {
            $post_id = (int)($_POST['post_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $youtube_url = trim($_POST['youtube_url'] ?? '');
            $is_visible = isset($_POST['is_visible']) ? 1 : 0;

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
                    $stmt = $conn->prepare("UPDATE iposts SET title = ?, content = ?, youtube_url = ?, image = ?, is_visible = ? WHERE post_id = ?");
                    if ($stmt) {
                        $stmt->bind_param('ssssii', $title, $content, $youtube_url, $new_image, $is_visible, $post_id);
                        if ($stmt->execute()) {
                            $message = 'تم حفظ التعديلات على المقال بنجاح.';
                        } else {
                            $error = 'تعذر تعديل المقال: ' . $stmt->error;
                        }
                        $stmt->close();
                    }
                } else {
                    $stmt = $conn->prepare("UPDATE iposts SET title = ?, content = ?, youtube_url = ?, is_visible = ? WHERE post_id = ?");
                    if ($stmt) {
                        $stmt->bind_param('sssii', $title, $content, $youtube_url, $is_visible, $post_id);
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
    }

    // 9-ب. إظهار / إخفاء منشور في الصفحة الرئيسية بنقرة واحدة
    if ($action === 'toggle_post_visibility') {
        if (!$my_permissions['perm_posts']) {
            $error = 'عذراً، ليس لديك صلاحية التحكم في منشورات الصفحة الرئيسية.';
        } else {
            $post_id = (int)($_POST['post_id'] ?? 0);
            $current_visible = (int)($_POST['current_visible'] ?? 1);
            $new_visible = $current_visible === 1 ? 0 : 1;

            if ($post_id > 0) {
                $stmt = $conn->prepare("UPDATE iposts SET is_visible = ? WHERE post_id = ?");
                if ($stmt) {
                    $stmt->bind_param('ii', $new_visible, $post_id);
                    if ($stmt->execute()) {
                        $message = $new_visible === 1 ? 'تم إظهار المنشور في الصفحة الرئيسية بنجاح 👁️.' : 'تم إخفاء المنشور من الصفحة الرئيسية بنجاح 🙈.';
                    } else {
                        $error = 'تعذر تغيير حالة ظهور المنشور: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
    }

    // 10. حذف مقال
    if ($action === 'delete_post') {
        if (!$my_permissions['perm_posts']) {
            $error = 'عذراً، ليس لديك صلاحية حذف المقالات.';
        } else {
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

    // 11. إضافة مدير جديد مع تحديد الصلاحيات الأولوية
    if ($action === 'add_admin') {
        if (!$is_main_admin || !$my_permissions['perm_admins']) {
            $error = 'عذراً، ليس لديك صلاحية إضافة مدراء جدد وتعيين الصلاحيات.';
        } else {
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $new_terms_text = trim($_POST['terms_text'] ?? '');

            $p_applications = isset($_POST['perm_applications']) ? 1 : 0;
            $p_users = isset($_POST['perm_users']) ? 1 : 0;
            $p_companies = isset($_POST['perm_companies']) ? 1 : 0;
            $p_jobs = isset($_POST['perm_jobs']) ? 1 : 0;
            $p_posts = isset($_POST['perm_posts']) ? 1 : 0;
            $p_export_backup = isset($_POST['perm_export_backup']) ? 1 : 0;
            $p_admins = isset($_POST['perm_admins']) ? 1 : 0;
            $p_accounting = isset($_POST['perm_accounting']) ? 1 : 0;
            $p_hr = isset($_POST['perm_hr']) ? 1 : 0;

            if ($username === '' || $password === '') {
                $error = 'يرجى إدخال اسم المستخدم وكلمة المرور للمدير.';
            } else {
                $check_stmt = $conn->prepare("SELECT admin_id FROM iadmins WHERE username = ? OR (email = ? AND email != '') LIMIT 1");
                if ($check_stmt) {
                    $check_stmt->bind_param('ss', $username, $email);
                    $check_stmt->execute();
                    $check_stmt->store_result();
                    if ($check_stmt->num_rows > 0) {
                        $error = 'اسم المستخدم أو البريد الإلكتروني مستخدم بالفعل لمدير آخر.';
                    }
                    $check_stmt->close();
                }

                if ($error === '') {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    /* الوسيط الجديد دائماً is_main=0 */
                    $stmt = $conn->prepare("INSERT INTO iadmins (username, email, password, is_main, terms_text, perm_applications, perm_users, perm_companies, perm_jobs, perm_posts, perm_export_backup, perm_admins, perm_accounting, perm_hr) VALUES (?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt) {
                        $stmt->bind_param('ssssiiiiiiiii', $username, $email, $hashed_password, $new_terms_text, $p_applications, $p_users, $p_companies, $p_jobs, $p_posts, $p_export_backup, $p_admins, $p_accounting, $p_hr);
                        if ($stmt->execute()) {
                            $message = 'تم إضافة الوسيط/المدير الجديد وتعيين صلاحياته بنجاح. سيحصل على لوحة مستقلة بمجرد دخوله.';
                        } else {
                            $error = 'تعذر إضافة المدير: ' . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
            }
        }
    }

    // 11-أ. تحديث ملف وبيانات مكتب التوظيف الخاص بالوسيط
    if ($action === 'update_office_profile') {
        $target_admin_id = (int)($_POST['admin_id'] ?? $current_admin_id);
        if ($is_main_admin || $target_admin_id === $current_admin_id) {
            $office_name = trim($_POST['office_name'] ?? '');
            $license_no  = trim($_POST['license_no'] ?? '');
            $phone       = trim($_POST['phone'] ?? '');
            $office_email= trim($_POST['email'] ?? '');
            $city        = trim($_POST['city'] ?? '');
            $address     = trim($_POST['address'] ?? '');
            $bio         = trim($_POST['bio'] ?? '');
            $bank_name   = trim($_POST['bank_name'] ?? '');
            $iban        = trim($_POST['iban'] ?? '');
            $terms_text  = trim($_POST['terms_text'] ?? '');
            
            $logo_path = $current_admin_row['office_logo'] ?? '';
            if (isset($_FILES['office_logo']) && $_FILES['office_logo']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['office_logo']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
                if (in_array($ext, $allowed, true)) {
                    $dir = 'uploads/offices/';
                    if (!is_dir($dir)) mkdir($dir, 0777, true);
                    $new_name = 'office_' . $target_admin_id . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['office_logo']['tmp_name'], $dir . $new_name)) {
                        $logo_path = $dir . $new_name;
                    }
                }
            }

            $st = $conn->prepare("UPDATE iadmins SET office_name=?, license_no=?, phone=?, email=?, city=?, address=?, bio=?, bank_name=?, iban=?, terms_text=?, office_logo=? WHERE admin_id=? LIMIT 1");
            if ($st) {
                $st->bind_param('sssssssssssi', $office_name, $license_no, $phone, $office_email, $city, $address, $bio, $bank_name, $iban, $terms_text, $logo_path, $target_admin_id);
                if ($st->execute()) {
                    $message = 'تم حفظ وتحديث بيانات مكتب التوظيف الخاص بك بنجاح.';
                    $ref = $conn->query("SELECT * FROM iadmins WHERE admin_id = $current_admin_id LIMIT 1");
                    if ($ref && $rr = $ref->fetch_assoc()) $current_admin_row = $rr;
                } else {
                    $error = 'تعذر تحديث بيانات المكتب: ' . $st->error;
                }
                $st->close();
            }
        } else {
            $error = 'ليس لديك صلاحية تعديل بيانات هذا المكتب.';
        }
    }

    // 11-أ-2. مسح وتصفير بيانات مكتب التوظيف الخاص بالوسيط
    if ($action === 'clear_office_profile') {
        $target_admin_id = (int)($_POST['admin_id'] ?? $current_admin_id);
        if ($is_main_admin || $target_admin_id === $current_admin_id) {
            $st = $conn->prepare("UPDATE iadmins SET office_name=NULL, license_no=NULL, phone=NULL, city=NULL, address=NULL, bio=NULL, bank_name=NULL, iban=NULL, office_logo=NULL WHERE admin_id=? LIMIT 1");
            if ($st) {
                $st->bind_param('i', $target_admin_id);
                if ($st->execute()) {
                    $message = 'تم مسح وإفراغ بيانات مكتب التوظيف بنجاح.';
                    $ref = $conn->query("SELECT * FROM iadmins WHERE admin_id = $current_admin_id LIMIT 1");
                    if ($ref && $rr = $ref->fetch_assoc()) $current_admin_row = $rr;
                } else {
                    $error = 'تعذر إفراغ بيانات المكتب: ' . $st->error;
                }
                $st->close();
            }
        } else {
            $error = 'ليس لديك صلاحية مسح بيانات هذا المكتب.';
        }
    }

    // 11-ب. تعديل وثيقة الشروط للمدير/الوسيط
    if ($action === 'update_terms') {
        $target_admin_terms_id = (int)($_POST['admin_id'] ?? 0);
        $terms_text = trim($_POST['terms_text'] ?? '');
        /* المدير الرئيسي يعدل أي وثيقة، الوسيط يعدل وثيقته فقط */
        if ($is_main_admin || $target_admin_terms_id === $current_admin_id) {
            $st = $conn->prepare("UPDATE iadmins SET terms_text=? WHERE admin_id=? LIMIT 1");
            if ($st) {
                $st->bind_param('si', $terms_text, $target_admin_terms_id);
                $st->execute() ? $message = 'تم حفظ وثيقة الشروط بنجاح.' : $error = 'تعذر الحفظ: ' . $st->error;
                $st->close();
            }
        } else {
            $error = 'ليس لديك صلاحية تعديل هذه الوثيقة.';
        }
    }

    // 11-ج. إضافة وظيفة جديدة من لوحة الوسيط
    if ($action === 'add_broker_job') {
        if (!$my_permissions['perm_jobs']) {
            $error = 'عذراً، ليس لديك صلاحية إضافة ونشر وظائف جديدة.';
        } else {
            $jt = trim($_POST['broker_job_title'] ?? '');
            $jcn = trim($_POST['broker_company_name'] ?? '');
            $jsal = trim($_POST['broker_salary'] ?? '');
            $jloc = trim($_POST['broker_location'] ?? '');
            $jdesc = trim($_POST['broker_job_desc'] ?? '');

            if ($jt === '') {
                $error = 'يرجى إدخال المسمى الوظيفي المطلوب.';
            } else {
                $broker_emp_name = $jcn !== '' ? $jcn : ('وساطة_' . ($current_admin_row['username'] ?? 'الوسيط'));
                $broker_emp_email = 'broker_' . $current_admin_id . '@seawork.local';

                $broker_emp_id = 0;
                $bemp_res = $conn->prepare("SELECT employer_id FROM iemployers WHERE company_name=? AND company_email=? LIMIT 1");
                if ($bemp_res) {
                    $bemp_res->bind_param('ss', $broker_emp_name, $broker_emp_email);
                    $bemp_res->execute();
                    $bemp_res->bind_result($broker_emp_id);
                    $bemp_res->fetch();
                    $bemp_res->close();
                }

                if (!$broker_emp_id) {
                    $ins_emp = $conn->prepare("INSERT INTO iemployers (company_name, company_email, industry, job_title, job_requiremnt, salary_range, company_phone) VALUES (?, ?, 'وساطة توظيف', ?, ?, ?, '00000000')");
                    if ($ins_emp) {
                        $req_text = $jdesc !== '' ? $jdesc : 'شروط الوظيفة القياسية للوسيط';
                        $ins_emp->bind_param('sssss', $broker_emp_name, $broker_emp_email, $jt, $req_text, $jsal);
                        $ins_emp->execute();
                        $broker_emp_id = (int)$conn->insert_id;
                        $ins_emp->close();
                    }
                }

                $ins_job = $conn->prepare("INSERT INTO ijobs (job_title, company_name, salary, location, description, employer_id, owner_admin_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if ($ins_job) {
                    $ins_job->bind_param('sssssii', $jt, $broker_emp_name, $jsal, $jloc, $jdesc, $broker_emp_id, $current_admin_id);
                    if ($ins_job->execute()) {
                        $message = 'تم إضافة الوظيفة وشروطها بنجاح وستظهر الآن في صفحة الوظائف.';
                    } else {
                        $error = 'تعذر إضافة الوظيفة: ' . $ins_job->error;
                    }
                    $ins_job->close();
                } else {
                    $error = 'تعذر تجهيز إدراج الوظيفة: ' . $conn->error;
                }
            }
        }
    }

    // 11-د. حذف وظيفة الوسيط (فقط وظائفه)
    if ($action === 'delete_broker_job') {
        if (!$my_permissions['perm_jobs']) {
            $error = 'عذراً، ليس لديك صلاحية حذف الوظائف.';
        } else {
            $bj_id = (int)($_POST['job_id'] ?? 0);
            if ($bj_id > 0) {
                $owner_check = $conn->prepare("SELECT owner_admin_id FROM ijobs WHERE job_id=? LIMIT 1");
                $owner_id_val = 0;
                if ($owner_check) {
                    $owner_check->bind_param('i', $bj_id);
                    $owner_check->execute();
                    $owner_check->bind_result($owner_id_val);
                    $owner_check->fetch();
                    $owner_check->close();
                }
                if ($is_main_admin || (int)$owner_id_val === $current_admin_id) {
                    $conn->query("DELETE FROM iapplications WHERE job_id={$bj_id}");
                    $dj = $conn->prepare("DELETE FROM ijobs WHERE job_id=? LIMIT 1");
                    if ($dj) {
                        $dj->bind_param('i', $bj_id);
                        if ($dj->execute()) {
                            $message = 'تم حذف الوظيفة والطلبات المرتبطة بها بنجاح.';
                        } else {
                            $error = 'تعذر الحذف: ' . $dj->error;
                        }
                        $dj->close();
                    }
                } else {
                    $error = 'ليس لديك صلاحية حذف هذه الوظيفة.';
                }
            }
        }
    }

    // 11-هـ. تعديل وظيفة الوسيط
    if ($action === 'edit_broker_job') {
        if (!$my_permissions['perm_jobs']) {
            $error = 'عذراً، ليس لديك صلاحية تعديل الوظائف.';
        } else {
            $bj_id = (int)($_POST['job_id'] ?? 0);
            $jt = trim($_POST['job_title'] ?? '');
            $jcn = trim($_POST['company_name'] ?? '');
            $jsal = trim($_POST['salary'] ?? '');
            $jloc = trim($_POST['location'] ?? '');
            $jdesc = trim($_POST['description'] ?? '');

            if ($bj_id > 0 && $jt !== '') {
                $owner_chk2 = $conn->prepare("SELECT owner_admin_id, employer_id FROM ijobs WHERE job_id=? LIMIT 1");
                $oid2 = 0;
                $emp_id_cur = 0;
                if ($owner_chk2) {
                    $owner_chk2->bind_param('i', $bj_id);
                    $owner_chk2->execute();
                    $owner_chk2->bind_result($oid2, $emp_id_cur);
                    $owner_chk2->fetch();
                    $owner_chk2->close();
                }
                if ($is_main_admin || (int)$oid2 === $current_admin_id) {
                    $ej = $conn->prepare("UPDATE ijobs SET job_title=?, company_name=?, salary=?, location=?, description=? WHERE job_id=? LIMIT 1");
                    if ($ej) {
                        $ej->bind_param('sssssi', $jt, $jcn, $jsal, $jloc, $jdesc, $bj_id);
                        if ($ej->execute()) {
                            $message = 'تم تعديل بيانات وشروط الوظيفة بنجاح.';
                            if ($emp_id_cur > 0) {
                                $up_emp = $conn->prepare("UPDATE iemployers SET company_name=?, job_title=?, job_requiremnt=?, salary_range=? WHERE employer_id=?");
                                if ($up_emp) {
                                    $up_emp->bind_param('ssssi', $jcn, $jt, $jdesc, $jsal, $emp_id_cur);
                                    $up_emp->execute();
                                    $up_emp->close();
                                }
                            }
                        } else {
                            $error = 'تعذر تعديل الوظيفة: ' . $ej->error;
                        }
                        $ej->close();
                    }
                } else {
                    $error = 'ليس لديك صلاحية تعديل هذه الوظيفة.';
                }
            } else {
                $error = 'يرجى إدخال المسمى الوظيفي.';
            }
        }
    }

    // 11-و. إضافة استحقاق عمولة
    if ($action === 'add_commission') {
        $cm_admin_id = $is_main_admin ? (int)($_POST['cm_admin_id'] ?? $current_admin_id) : $current_admin_id;
        $cm_title = trim($_POST['cm_title'] ?? '');
        $cm_amount = (float)($_POST['cm_amount'] ?? 0);
        $cm_due = trim($_POST['cm_due_date'] ?? '');
        $cm_notes = trim($_POST['cm_notes'] ?? '');
        if ($cm_title === '' || $cm_due === '') {
            $error = 'يرجى إدخال عنوان الاستحقاق وتاريخ الاستحقاق.';
        } else {
            $ins_cm = $conn->prepare("INSERT INTO icommissions (admin_id, title, amount, due_date, notes) VALUES (?,?,?,?,?)");
            if ($ins_cm) {
                $ins_cm->bind_param('iidss', $cm_admin_id, $cm_title, $cm_amount, $cm_due, $cm_notes);
                $ins_cm->execute() ? $message='تم إضافة استحقاق العمولة بنجاح.' : $error=$ins_cm->error;
                $ins_cm->close();
            }
        }
    }

    // 11-ز. تعديل استحقاق
    if ($action === 'edit_commission') {
        $cm_id = (int)($_POST['commission_id'] ?? 0);
        $cm_title = trim($_POST['cm_title'] ?? '');
        $cm_amount = (float)($_POST['cm_amount'] ?? 0);
        $cm_due = trim($_POST['cm_due_date'] ?? '');
        $cm_notes = trim($_POST['cm_notes'] ?? '');
        $cm_status = trim($_POST['cm_status'] ?? 'pending');
        if (!in_array($cm_status, ['pending','paid','overdue'])) $cm_status = 'pending';
        if ($cm_id > 0 && $cm_title !== '' && $cm_due !== '') {
            /* التحقق من الملكية */
            $own_cm = $conn->prepare("SELECT admin_id FROM icommissions WHERE commission_id=? LIMIT 1");
            $cm_owner = 0;
            if ($own_cm) { $own_cm->bind_param('i',$cm_id); $own_cm->execute(); $own_cm->bind_result($cm_owner); $own_cm->fetch(); $own_cm->close(); }
            if ($is_main_admin || (int)$cm_owner === $current_admin_id) {
                $upd_cm = $conn->prepare("UPDATE icommissions SET title=?, amount=?, due_date=?, notes=?, status=? WHERE commission_id=? LIMIT 1");
                if ($upd_cm) { $upd_cm->bind_param('sidssi',$cm_title,$cm_amount,$cm_due,$cm_notes,$cm_status,$cm_id); $upd_cm->execute() ? $message='تم تعديل الاستحقاق.' : $error=$upd_cm->error; $upd_cm->close(); }
            } else { $error='ليس لديك صلاحية تعديل هذا الاستحقاق.'; }
        }
    }

    // 11-ح. حذف استحقاق
    if ($action === 'delete_commission') {
        $cm_id = (int)($_POST['commission_id'] ?? 0);
        if ($cm_id > 0) {
            $own_cm2 = $conn->prepare("SELECT admin_id FROM icommissions WHERE commission_id=? LIMIT 1");
            $cm_owner2 = 0;
            if ($own_cm2) { $own_cm2->bind_param('i',$cm_id); $own_cm2->execute(); $own_cm2->bind_result($cm_owner2); $own_cm2->fetch(); $own_cm2->close(); }
            if ($is_main_admin || (int)$cm_owner2 === $current_admin_id) {
                $del_cm = $conn->prepare("DELETE FROM icommissions WHERE commission_id=? LIMIT 1");
                if ($del_cm) { $del_cm->bind_param('i',$cm_id); $del_cm->execute() ? $message='تم حذف الاستحقاق.' : $error=$del_cm->error; $del_cm->close(); }
            } else { $error='ليس لديك صلاحية حذف هذا الاستحقاق.'; }
        }
    }

    // 11-ط. تحديث حالة استحقاق إلى مدفوع
    if ($action === 'mark_commission_paid') {
        $cm_id = (int)($_POST['commission_id'] ?? 0);
        if ($cm_id > 0) {
            $own_cm3 = $conn->prepare("SELECT admin_id FROM icommissions WHERE commission_id=? LIMIT 1");
            $cm_owner3 = 0;
            if ($own_cm3) { $own_cm3->bind_param('i',$cm_id); $own_cm3->execute(); $own_cm3->bind_result($cm_owner3); $own_cm3->fetch(); $own_cm3->close(); }
            if ($is_main_admin || (int)$cm_owner3 === $current_admin_id) {
                $conn->query("UPDATE icommissions SET status='paid' WHERE commission_id={$cm_id} LIMIT 1");
                $message = 'تم تحديد الاستحقاق كمدفوع.';
            }
        }
    }

    // 12. تعديل بيانات مدير
    if ($action === 'edit_admin') {
        if (!$is_main_admin || !$my_permissions['perm_admins']) {
            $error = 'عذراً، ليس لديك صلاحية تعديل المدراء.';
        } else {
            $admin_id = (int)($_POST['admin_id'] ?? 0);
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $new_password = $_POST['new_password'] ?? '';

            if ($admin_id > 0 && $admin_id !== $current_admin_id && $username !== '') {
                $check_stmt = $conn->prepare("SELECT admin_id FROM iadmins WHERE (username = ? OR (email = ? AND email != '')) AND admin_id != ? LIMIT 1");
                if ($check_stmt) {
                    $check_stmt->bind_param('ssi', $username, $email, $admin_id);
                    $check_stmt->execute();
                    $check_stmt->store_result();
                    if ($check_stmt->num_rows > 0) {
                        $error = 'اسم المستخدم أو البريد الإلكتروني مسجل لمدير آخر.';
                    }
                    $check_stmt->close();
                }

                if ($error === '') {
                    if (!empty($new_password)) {
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare("UPDATE iadmins SET username = ?, email = ?, password = ? WHERE admin_id = ? AND is_main = 0");
                        if ($stmt) {
                            $stmt->bind_param('sssi', $username, $email, $hashed_password, $admin_id);
                            if ($stmt->execute()) {
                                $message = 'تم تحديث بيانات وكلمة مرور المدير بنجاح.';
                            } else {
                                $error = 'تعذر تعديل بيانات المدير: ' . $stmt->error;
                            }
                            $stmt->close();
                        }
                    } else {
                        $stmt = $conn->prepare("UPDATE iadmins SET username = ?, email = ? WHERE admin_id = ? AND is_main = 0");
                        if ($stmt) {
                            $stmt->bind_param('ssi', $username, $email, $admin_id);
                            if ($stmt->execute()) {
                                $message = 'تم تحديث بيانات المدير بنجاح.';
                            } else {
                                $error = 'تعذر تعديل بيانات المدير: ' . $stmt->error;
                            }
                            $stmt->close();
                        }
                    }
                }
            } else {
                $error = 'تعذر تعديل الحساب: تحقق من المدير المستهدف، ولا يمكن تعديل الحساب الرئيسي أو الحساب الحالي من هذه الأداة.';
            }
        }
    }

    // 13. حذف مدير
    if ($action === 'delete_admin') {
        if (!$is_main_admin || !$my_permissions['perm_admins']) {
            $error = 'عذراً، ليس لديك صلاحية حذف المدراء.';
        } else {
            $admin_id = (int)($_POST['admin_id'] ?? 0);
            if ($admin_id > 0) {
                $count_res = $conn->query("SELECT COUNT(*) AS total FROM iadmins");
                $total_admins = 0;
                if ($count_res) {
                    $row = $count_res->fetch_assoc();
                    $total_admins = (int)$row['total'];
                }

                if ($total_admins <= 1 || $admin_id === $current_admin_id) {
                    $error = 'لا يمكن حذف هذا المدير لأنه لا يوجد سوى مدير واحد في النظام.';
                } else {
                    $stmt = $conn->prepare("DELETE FROM iadmins WHERE admin_id = ? AND is_main = 0");
                    if ($stmt) {
                        $stmt->bind_param('i', $admin_id);
                        if ($stmt->execute()) {
                            $message = 'تم حذف المدير بنجاح.';
                        } else {
                            $error = 'تعذر حذف المدير: ' . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
            }
        }
    }

    // 14. حفظ وتصمين لافتة الإعلانات والتنبيهات
    if ($action === 'save_announcement') {
        if (!$my_permissions['perm_posts']) {
            $error = 'عذراً، ليس لديك صلاحية تعديل اللافتة الإعلانية.';
        } else {
            $ann_title = trim($_POST['announcement_title'] ?? '');
            $ann_badge = trim($_POST['announcement_badge'] ?? '');
            $ann_content = trim($_POST['announcement_content'] ?? '');
            $ann_btn_text = trim($_POST['announcement_button_text'] ?? '');
            $ann_btn_url = trim($_POST['announcement_button_url'] ?? '');
            $ann_bg_color = trim($_POST['announcement_bg_color'] ?? '#ffffff');
            $ann_text_color = trim($_POST['announcement_text_color'] ?? '#1e293b');
            $is_active = isset($_POST['is_active']) ? 1 : 0;

            if ($ann_content === '') {
                $error = 'يرجى إدخال محتوى اللافتة الإعلانية.';
            } else {
                $conn->query("TRUNCATE TABLE iannouncements");
                $stmt = $conn->prepare("INSERT INTO iannouncements (title, badge_text, content, button_text, button_url, bg_color, text_color, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param('sssssssi', $ann_title, $ann_badge, $ann_content, $ann_btn_text, $ann_btn_url, $ann_bg_color, $ann_text_color, $is_active);
                    if ($stmt->execute()) {
                        $message = 'تم حفظ وتنسيق لافتة الإعلانات بنجاح وتحديثها في الصفحة الرئيسية.';
                    } else {
                        $error = 'تعذر حفظ اللافتة الإعلانية: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
    }

    // 15. منح وسحب تعديل صلاحيات مدير
    if ($action === 'update_admin_permissions') {
        if (!$is_main_admin || !$my_permissions['perm_admins']) {
            $error = 'عذراً، ليس لديك صلاحية إعطاء وسحب الصلاحيات للمدراء.';
        } else {
            $target_admin_id = (int)($_POST['admin_id'] ?? 0);
            $p_applications = isset($_POST['perm_applications']) ? 1 : 0;
            $p_users = isset($_POST['perm_users']) ? 1 : 0;
            $p_companies = isset($_POST['perm_companies']) ? 1 : 0;
            $p_jobs = isset($_POST['perm_jobs']) ? 1 : 0;
            $p_posts = isset($_POST['perm_posts']) ? 1 : 0;
            $p_export_backup = isset($_POST['perm_export_backup']) ? 1 : 0;
            $p_admins = isset($_POST['perm_admins']) ? 1 : 0;
            $p_accounting = isset($_POST['perm_accounting']) ? 1 : 0;
            $p_hr = isset($_POST['perm_hr']) ? 1 : 0;

            if ($target_admin_id > 0 && $target_admin_id !== $current_admin_id) {
                $stmt = $conn->prepare("UPDATE iadmins SET perm_applications=?, perm_users=?, perm_companies=?, perm_jobs=?, perm_posts=?, perm_export_backup=?, perm_admins=?, perm_accounting=?, perm_hr=? WHERE admin_id=? AND is_main=0");
                if ($stmt) {
                    $stmt->bind_param('iiiiiiiiii', $p_applications, $p_users, $p_companies, $p_jobs, $p_posts, $p_export_backup, $p_admins, $p_accounting, $p_hr, $target_admin_id);
                    if ($stmt->execute()) {
                        $message = 'تم تحديث وسحب/إعطاء صلاحيات المدير بنجاح!';
                    } else {
                        $error = 'تعذر تحديث الصلاحيات: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            } else {
                $error = 'رقم المدير غير صحيح.';
            }
        }
    }

    // 16. إنشاء قيد محاسبي مزدوج جديد (Double-Entry Journal Entry)
    if ($action === 'create_journal_entry') {
        if (!$is_main_admin && empty($my_permissions['perm_accounting'])) {
            $error = 'عذراً، ليس لديك صلاحية إدارة القيود المحاسبية.';
        } else {
            $entry_date = trim($_POST['entry_date'] ?? date('Y-m-d'));
            $desc = trim($_POST['description'] ?? '');
            $raw_lines = $_POST['lines'] ?? [];
            $attachment = $_FILES['entry_attachment'] ?? null;

            $res = AccountingModule::createJournalEntry($conn, $entry_date, $desc, $raw_lines, null, null, $current_admin_id, $attachment);
            if ($res['success']) {
                $message = 'تم إنشاء واعتماد وترحيل القيد المحاسبي بنجاح برقم: ' . $res['entry_number'];
            } else {
                $error = $res['error'];
            }
        }
    }

    // 17. إضافة حساب جديد في دليل الحسابات (Chart of Accounts)
    if ($action === 'add_chart_account') {
        if (!$is_main_admin && empty($my_permissions['perm_accounting'])) {
            $error = 'عذراً، ليس لديك صلاحية تعديل دليل الحسابات.';
        } else {
            $code = trim($_POST['account_code'] ?? '');
            $name = trim($_POST['account_name'] ?? '');
            $type = trim($_POST['account_type'] ?? 'expense');
            $parent = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
            $acc_desc = trim($_POST['description'] ?? '');

            $res = AccountingModule::addAccount($conn, $code, $name, $type, $parent, $acc_desc);
            if ($res['success']) {
                $message = "تمت إضافة الحساب المحاسبي ($code - $name) إلى دليل الحسابات بنجاح.";
            } else {
                $error = $res['error'];
            }
        }
    }

    // 18. إضافة موظف جديد (HR Employee Management)
    if ($action === 'add_employee') {
        if (!$is_main_admin && empty($my_permissions['perm_hr'])) {
            $error = 'عذراً، ليس لديك صلاحية إدارة شؤون الموظفين.';
        } else {
            $emp_doc = $_FILES['employee_document'] ?? null;
            $res = HRModule::addEmployee($conn, $_POST, $emp_doc);
            if ($res['success']) {
                $message = 'تم تسجيل الموظف الجديد بنجاح برقم وظيفي: ' . $res['employee_number'];
            } else {
                $error = $res['error'];
            }
        }
    }

    // 19. تحديث بيانات موظف
    if ($action === 'update_employee') {
        if (!$is_main_admin && empty($my_permissions['perm_hr'])) {
            $error = 'عذراً، ليس لديك صلاحية تعديل بيانات الموظفين.';
        } else {
            $emp_id = (int)($_POST['employee_id'] ?? 0);
            $res = HRModule::updateEmployee($conn, $emp_id, $_POST);
            if ($res['success']) {
                $message = 'تم حفظ وتحديث بيانات الموظف بنجاح.';
            } else {
                $error = $res['error'];
            }
        }
    }

    // 20. تسجيل الحضور والغياب اليومي (Daily Attendance Tracking)
    if ($action === 'record_attendance') {
        if (!$is_main_admin && empty($my_permissions['perm_hr'])) {
            $error = 'عذراً، ليس لديك صلاحية تسجيل حضور وغياب الموظفين.';
        } else {
            $emp_id = (int)($_POST['employee_id'] ?? 0);
            $att_date = trim($_POST['attendance_date'] ?? date('Y-m-d'));
            $status = trim($_POST['status'] ?? 'present');
            $time_in = !empty($_POST['time_in']) ? trim($_POST['time_in']) : null;
            $time_out = !empty($_POST['time_out']) ? trim($_POST['time_out']) : null;
            $delay = (int)($_POST['delay_minutes'] ?? 0);
            $att_notes = trim($_POST['notes'] ?? '');

            $res = HRModule::recordAttendance($conn, $emp_id, $att_date, $status, $time_in, $time_out, $delay, $att_notes, $current_admin_id);
            if ($res['success']) {
                $message = $res['message'];
            } else {
                $error = $res['error'];
            }
        }
    }

    // 21. تشغيل محرك احتساب مسير الرواتب الشهري (Salary Calculation Engine)
    if ($action === 'generate_payroll') {
        if (!$is_main_admin && empty($my_permissions['perm_hr'])) {
            $error = 'عذراً، ليس لديك صلاحية احتساب مسيرات الرواتب.';
        } else {
            $month_year = trim($_POST['month_year'] ?? date('Y-m'));
            $res = HRModule::generatePayrollBatch($conn, $month_year, $current_admin_id);
            if ($res['success']) {
                $message = "تم تشغيل محرك الرواتب واحتساب مسير شهر ($month_year) لـ ({$res['employees_count']}) موظفاً بنجاح. صافي الرواتب المستحقة: " . number_format($res['total_net'], 2) . " ريال.";
            } else {
                $error = $res['error'];
            }
        }
    }

    // 22. اعتماد مسير الرواتب + الترحيل المحاسبي التلقائي للقيد المزدوج (HR & Accounting Automatic Integration)
    if ($action === 'approve_payroll') {
        if (!$is_main_admin && empty($my_permissions['perm_hr'])) {
            $error = 'عذراً، اعتماد مسير الرواتب وصرفها يتطلب صلاحية المدير المسؤول.';
        } else {
            $pr_id = (int)($_POST['payroll_id'] ?? 0);
            $res = HRModule::approvePayroll($conn, $pr_id, $current_admin_id);
            if ($res['success']) {
                $message = $res['message'];
            } else {
                $error = $res['error'];
            }
        }
    }
}

/* =========================================================
   جلب بيانات لوحة المدير
   ========================================================= */
$applications = [];
$users = [];
$companies = [];
$jobs = [];
$posts = [];
$admins = [];
$commissions = [];
$broker_jobs = [];
$search_query = trim((string)($_GET['search'] ?? $_GET['q'] ?? ''));
$manager_search_active = ($search_query !== '');
$manager_search_like = '%' . $search_query . '%';
$manager_search_is_id = ($search_query !== '' && ctype_digit($search_query));
$manager_search_id = $manager_search_is_id ? (int)$search_query : 0;
/* عند البحث: لا LIMIT (يرجع كل المطابقات أينما كانت في قاعدة البيانات) — بدون بحث: آخر 5 فقط */
$manager_limit_clause = $manager_search_active ? '' : ' LIMIT 5';

if ($is_manager) {

    /* طلبات التقديم - المدير الرئيسي يرى الكل، الوسيط يرى طلباته فقط */
    $manager_search_where_apps = '';
    if ($manager_search_active) {
        $esc_q = $conn->real_escape_string($manager_search_like);
        $manager_search_where_apps = " AND (a.app_id = {$manager_search_id} OR a.applicant_name LIKE '{$esc_q}' OR a.applicant_email LIKE '{$esc_q}' OR a.applicant_experience LIKE '{$esc_q}' OR a.applicant_message LIKE '{$esc_q}' OR a.status LIKE '{$esc_q}' OR j.job_title LIKE '{$esc_q}' OR j.company_name LIKE '{$esc_q}' OR u.username LIKE '{$esc_q}' OR u.email LIKE '{$esc_q}' OR e.company_name LIKE '{$esc_q}')";
    }
    if ($is_main_admin) {
        $apps_sql = "SELECT
                        a.app_id, a.applicant_name, a.applicant_email, a.applicant_experience,
                        a.applicant_message, a.cv AS application_cv, a.status, a.manager_notes,
                        a.user_id, a.job_id, a.created_at, j.job_title, j.company_name AS job_company,
                        j.salary, j.location, j.employer_id,
                        u.username AS real_username, u.email AS real_email, u.gender, u.age, u.cv AS user_cv,
                        e.company_name, e.industry, e.company_email, e.company_phone,
                        e.job_title AS employer_job_title, e.job_requiremnt, e.salary_range, e.official_document
                     FROM iapplications AS a
                     LEFT JOIN iuesrs AS u ON u.user_id = a.user_id
                     LEFT JOIN ijobs AS j ON j.job_id = a.job_id
                     LEFT JOIN iemployers AS e ON e.employer_id = j.employer_id
                     WHERE (1=1)
                     {$manager_search_where_apps}
                     ORDER BY a.app_id DESC{$manager_limit_clause}";
    } else {
        /* الوسيط يرى فقط الطلبات المقدمة على وظائفه */
        $apps_sql = "SELECT
                        a.app_id, a.applicant_name, a.applicant_email, a.applicant_experience,
                        a.applicant_message, a.cv AS application_cv, a.status, a.manager_notes,
                        a.user_id, a.job_id, a.created_at, j.job_title, j.company_name AS job_company,
                        j.salary, j.location, j.employer_id,
                        u.username AS real_username, u.email AS real_email, u.gender, u.age, u.cv AS user_cv,
                        e.company_name, e.industry, e.company_email, e.company_phone,
                        e.job_title AS employer_job_title, e.job_requiremnt, e.salary_range, e.official_document
                     FROM iapplications AS a
                     LEFT JOIN iuesrs AS u ON u.user_id = a.user_id
                     LEFT JOIN ijobs AS j ON j.job_id = a.job_id
                     LEFT JOIN iemployers AS e ON e.employer_id = j.employer_id
                     WHERE j.owner_admin_id = {$current_admin_id}
                     {$manager_search_where_apps}
                     ORDER BY a.app_id DESC{$manager_limit_clause}";
    }

    $apps_result = $conn->query($apps_sql);
    if ($apps_result) {
        while ($row = $apps_result->fetch_assoc()) {
            $applications[] = $row;
        }
        $apps_result->free();
    }

    /* المستخدمون - المدير الرئيسي فقط */
    if ($is_main_admin) {
        if ($manager_search_active) {
            $esc_q = $conn->real_escape_string($manager_search_like);
            $users_sql = "SELECT user_id, username, email, gender, age, cv, created_at FROM iuesrs WHERE (user_id = {$manager_search_id} OR username LIKE '{$esc_q}' OR email LIKE '{$esc_q}' OR gender LIKE '{$esc_q}') ORDER BY user_id DESC";
        } else {
            $users_sql = "SELECT user_id, username, email, gender, age, cv, created_at FROM iuesrs ORDER BY user_id DESC LIMIT 5";
        }
        $users_result = $conn->query($users_sql);
        if ($users_result) {
            while ($row = $users_result->fetch_assoc()) { $users[] = $row; }
            $users_result->free();
        }

        /* الشركات */
        if ($manager_search_active) {
            $esc_q = $conn->real_escape_string($manager_search_like);
            $companies_sql = "SELECT employer_id, company_name, industry, company_email, company_phone, job_title, job_requiremnt, salary_range, official_document, created_at FROM iemployers WHERE (employer_id = {$manager_search_id} OR company_name LIKE '{$esc_q}' OR industry LIKE '{$esc_q}' OR company_email LIKE '{$esc_q}' OR company_phone LIKE '{$esc_q}' OR job_title LIKE '{$esc_q}') ORDER BY employer_id DESC";
        } else {
            $companies_sql = "SELECT employer_id, company_name, industry, company_email, company_phone, job_title, job_requiremnt, salary_range, official_document, created_at FROM iemployers ORDER BY employer_id DESC LIMIT 5";
        }
        $companies_result = $conn->query($companies_sql);
        if ($companies_result) {
            while ($row = $companies_result->fetch_assoc()) { $companies[] = $row; }
            $companies_result->free();
        }

        /* الوظائف (كل الوظائف للمدير الرئيسي) */
        if ($manager_search_active) {
            $esc_q = $conn->real_escape_string($manager_search_like);
            $jobs_sql = "SELECT j.job_id, j.job_title, j.company_name, j.salary, j.location, j.employer_id, j.owner_admin_id, j.created_at, e.company_email FROM ijobs AS j LEFT JOIN iemployers AS e ON e.employer_id = j.employer_id WHERE (j.job_id = {$manager_search_id} OR j.job_title LIKE '{$esc_q}' OR j.company_name LIKE '{$esc_q}' OR j.location LIKE '{$esc_q}' OR j.salary LIKE '{$esc_q}' OR j.description LIKE '{$esc_q}' OR e.company_name LIKE '{$esc_q}') ORDER BY j.job_id DESC";
        } else {
            $jobs_sql = "SELECT j.job_id, j.job_title, j.company_name, j.salary, j.location, j.employer_id, j.owner_admin_id, j.created_at, e.company_email FROM ijobs AS j LEFT JOIN iemployers AS e ON e.employer_id = j.employer_id ORDER BY j.job_id DESC LIMIT 5";
        }
        $jobs_result = $conn->query($jobs_sql);
        if ($jobs_result) {
            while ($row = $jobs_result->fetch_assoc()) { $jobs[] = $row; }
            $jobs_result->free();
        }
    }

    /* وظائف الوسيط الخاصة به */
    $bj_res = $conn->prepare("SELECT job_id, job_title, company_name, salary, location, description FROM ijobs WHERE owner_admin_id=? ORDER BY job_id DESC");
    if ($bj_res) {
        $bj_res->bind_param('i', $current_admin_id);
        $bj_res->execute();
        $bj_res->store_result();
        $bj_job_id = 0; $bj_title = ''; $bj_company = ''; $bj_salary = ''; $bj_location = ''; $bj_description = '';
        $bj_res->bind_result($bj_job_id, $bj_title, $bj_company, $bj_salary, $bj_location, $bj_description);
        while ($bj_res->fetch()) {
            $broker_jobs[] = [
                'job_id' => $bj_job_id, 'job_title' => $bj_title, 'company_name' => $bj_company,
                'salary' => $bj_salary, 'location' => $bj_location, 'description' => $bj_description
            ];
        }
        $bj_res->close();
    }

    /* المقالات والفيديوهات - للمدير الرئيسي فقط */
    if ($is_main_admin) {
        $posts_result = $conn->query("SELECT * FROM iposts ORDER BY post_id DESC");
        if ($posts_result) {
            while ($row = $posts_result->fetch_assoc()) { $posts[] = $row; }
            $posts_result->free();
        }
    }

    /* لافتة الإعلانات */
    $announcements_res = $conn->query("SELECT * FROM iannouncements ORDER BY id DESC LIMIT 1");
    $current_announcement = ($announcements_res && $announcements_res->num_rows > 0) ? $announcements_res->fetch_assoc() : null;

    /* المدراء والصلاحيات - المدير الرئيسي يرى الكل */
    if ($is_main_admin) {
        $admins_result = $conn->query("SELECT * FROM iadmins ORDER BY admin_id DESC");
        if ($admins_result) {
            while ($row = $admins_result->fetch_assoc()) { $admins[] = $row; }
            $admins_result->free();
        }
    }

    /* استحقاقات العمولة: المدير الرئيسي يرى الكل، الوسيط يرى استحقاقاته فقط */
    if ($is_main_admin) {
        $cm_res = $conn->query("SELECT c.*, a.username AS admin_name FROM icommissions c LEFT JOIN iadmins a ON a.admin_id=c.admin_id ORDER BY c.due_date ASC");
    } else {
        $cm_res = $conn->query("SELECT c.*, a.username AS admin_name FROM icommissions c LEFT JOIN iadmins a ON a.admin_id=c.admin_id WHERE c.admin_id=" . (int)$current_admin_id . " ORDER BY c.due_date ASC");
    }
    if ($cm_res) {
        while ($row = $cm_res->fetch_assoc()) {
            /* تحديث تلقائي للحالة إلى overdue إذا انقضى التاريخ */
            if ($row['status'] === 'pending' && $row['due_date'] < date('Y-m-d')) {
                $conn->query("UPDATE icommissions SET status='overdue' WHERE commission_id={$row['commission_id']} LIMIT 1");
                $row['status'] = 'overdue';
            }
            $commissions[] = $row;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدير النظام | SEAWORK</title>
    <link rel="stylesheet" href="/frontend/css/job.css?v=2.1">
    <link rel="stylesheet" href="/frontend/css/enterprise-admin.css?v=1.0">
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
        .manager-tabs button{border:0;border-radius:8px;padding:11px 15px;background:#22314f;color:#fff;cursor:pointer;font-family:inherit;font-weight:bold;transition:0.2s}
        .manager-tabs button.active-tab{background:linear-gradient(90deg,#00c6ff,#0072ff) !important;color:#fff !important;box-shadow:0 4px 15px rgba(0,198,255,0.4);border:1px solid #4db8ff !important;}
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
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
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
            <a class="manager-btn manager-danger" href="/main.php" style="text-decoration:none;">تسجيل خروج المدير</a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="notice error"><?= manager_h($error) ?></div>
        <?php endif; ?>

        <?php if ($message !== ''): ?>
            <div class="notice success"><?= manager_h($message) ?></div>
        <?php endif; ?>

        <!-- شريط البحث المتقدم للمدير -->
        <form method="GET" action="manger.php" class="manager-search-box" onsubmit="return managerSearchSubmit();">
            <input type="hidden" name="section" id="managerSearchSection" value="<?= manager_h($active_tab) ?>">
            <input type="text" id="managerSearchInput" name="search" value="<?= manager_h($search_query) ?>" placeholder="🔍 ابحث في كل قاعدة البيانات: مستخدم، شركة، مقابلة/طلب، وظيفة، بريد، حالة، أو رقم ID..." oninput="managerSearchLive(this.value)">
            <button type="submit" class="manager-btn manager-primary">بحث شامل</button>
            <a href="manger.php?section=<?= manager_h($active_tab) ?>" class="manager-btn" style="background:#4a5568; color:#fff; text-decoration:none; display:inline-flex; align-items:center;">مسح / آخر 5</a>
            <span id="searchResultCount" style="margin-right:auto; font-weight:bold; color:#4db8ff;"><?= $manager_search_active ? '🔎 نتائج البحث الشامل في قاعدة البيانات لـ: ' . manager_h($search_query) : 'يعرض آخر 5 مدخلات فقط — ابحث للوصول لأي سجل أينما كان' ?></span>
        </form>

        <div class="manager-tabs">
            <?php if ($is_main_admin): ?>
                <!-- ===== تبويبات المدير الرئيسي الكاملة ===== -->
                <?php if ($my_permissions['perm_applications']): ?>
                    <button type="button" class="tab-btn-applications <?= ($active_tab === 'applications') ? 'active-tab' : '' ?>" onclick="showManagerSection('applications')">📩 طلبات التوظيف والمقابلات</button>
                <?php endif; ?>
                <?php if ($my_permissions['perm_users']): ?>
                    <button type="button" class="tab-btn-users <?= ($active_tab === 'users') ? 'active-tab' : '' ?>" onclick="showManagerSection('users')">👤 المستخدمون</button>
                <?php endif; ?>
                <?php if ($my_permissions['perm_companies']): ?>
                    <button type="button" class="tab-btn-companies <?= ($active_tab === 'companies') ? 'active-tab' : '' ?>" onclick="showManagerSection('companies')">🏢 الشركات</button>
                <?php endif; ?>
                <?php if ($my_permissions['perm_jobs']): ?>
                    <button type="button" class="tab-btn-jobs <?= ($active_tab === 'jobs') ? 'active-tab' : '' ?>" onclick="showManagerSection('jobs')">💼 الوظائف</button>
                <?php endif; ?>
                <?php if ($my_permissions['perm_posts']): ?>
                    <button type="button" class="tab-btn-posts <?= ($active_tab === 'posts') ? 'active-tab' : '' ?>" onclick="showManagerSection('posts')">📝 المقالات واللافتة الإعلانية</button>
                <?php endif; ?>
                <?php if ($my_permissions['perm_export_backup']): ?>
                    <button type="button" class="tab-btn-export_backup <?= ($active_tab === 'export_backup') ? 'active-tab' : '' ?>" onclick="showManagerSection('export_backup')">📊 التصدير والنسخ الاحتياطي</button>
                <?php endif; ?>
                <?php if ($my_permissions['perm_admins']): ?>
                    <button type="button" class="tab-btn-admins <?= ($active_tab === 'admins') ? 'active-tab' : '' ?>" onclick="showManagerSection('admins')">🛡️ المدراء والصلاحيات</button>
                <?php endif; ?>
                <!-- منظومة الحسابات والمحاسبة للمدير الرئيسي -->
                <button type="button" class="tab-btn-accounting <?= ($active_tab === 'accounting') ? 'active-tab' : '' ?>" onclick="showManagerSection('accounting')" style="background:linear-gradient(90deg, #0ea5e9, #0284c7); color:#fff; border:0; border-radius:8px; padding:11px 16px; font-family:inherit; font-weight:bold; cursor:pointer;">💼 ACCOUNTING المحاسبة</button>
                <!-- منظومة الموارد البشرية HR للمدير الرئيسي -->
                <button type="button" class="tab-btn-hr <?= ($active_tab === 'hr') ? 'active-tab' : '' ?>" onclick="showManagerSection('hr')" style="background:linear-gradient(90deg, #6366f1, #4f46e5); color:#fff; border:0; border-radius:8px; padding:11px 16px; font-family:inherit; font-weight:bold; cursor:pointer;">👥 HR الموارد البشرية</button>
                <!-- مركز التصدير المتقدم المستقل EXPORT CENTER -->
                <a href="/export_center.php" target="_blank" style="background:linear-gradient(90deg, #10b981, #059669); color:#fff; border:0; border-radius:8px; padding:11px 16px; font-family:inherit; font-weight:bold; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">📊 EXPORT CENTER</a>
                <!-- تبويب العمولات للمدير الرئيسي أيضاً -->
                <button type="button" class="tab-btn-commissions <?= ($active_tab === 'commissions') ? 'active-tab' : '' ?>" onclick="showManagerSection('commissions')" style="background:linear-gradient(90deg,#f59e0b,#d97706);color:#fff;position:relative;border:0;border-radius:8px;padding:11px 15px;font-family:inherit;font-weight:bold;cursor:pointer;">
                    💰 استحقاقات العمولة
                    <?php
                    $overdue_count = 0;
                    foreach ($commissions as $cv) { if ($cv['status']==='overdue') $overdue_count++; }
                    if ($overdue_count > 0): ?>
                        <span style="position:absolute;top:-6px;right:-6px;background:#ef4444;color:#fff;border-radius:50%;width:20px;height:20px;font-size:11px;display:flex;align-items:center;justify-content:center;font-weight:bold;"><?= $overdue_count ?></span>
                    <?php endif; ?>
                </button>
            <?php else: ?>
                <!-- ===== تبويبات الوسيط / المدير الفرعي المستقل ===== -->
                <button type="button" class="tab-btn-my_office <?= ($active_tab === 'my_office') ? 'active-tab' : '' ?>" onclick="showManagerSection('my_office')" style="background:linear-gradient(90deg, #0284c7, #0369a1); color:#fff; border:0; border-radius:8px; padding:11px 16px; font-family:inherit; font-weight:bold; cursor:pointer;">🏢 ملف مكتب التوظيف الخاص بي</button>
                <?php if ($my_permissions['perm_applications']): ?>
                    <button type="button" class="tab-btn-applications <?= ($active_tab === 'applications') ? 'active-tab' : '' ?>" onclick="showManagerSection('applications')">📩 طلبات متقدميّ</button>
                <?php endif; ?>
                <?php if ($my_permissions['perm_jobs']): ?>
                    <button type="button" class="tab-btn-broker_jobs <?= ($active_tab === 'broker_jobs') ? 'active-tab' : '' ?>" onclick="showManagerSection('broker_jobs')">💼 وظائفي</button>
                <?php endif; ?>
                <!-- تبويب العمولات للوسيط -->
                <button type="button" class="tab-btn-commissions <?= ($active_tab === 'commissions') ? 'active-tab' : '' ?>" onclick="showManagerSection('commissions')" style="background:linear-gradient(90deg,#f59e0b,#d97706);color:#fff;position:relative;border:0;border-radius:8px;padding:11px 15px;font-family:inherit;font-weight:bold;cursor:pointer;">
                    💰 استحقاقاتي
                    <?php
                    $overdue_count = 0;
                    foreach ($commissions as $cv) { if ($cv['status']==='overdue') $overdue_count++; }
                    if ($overdue_count > 0): ?>
                        <span style="position:absolute;top:-6px;right:-6px;background:#ef4444;color:#fff;border-radius:50%;width:20px;height:20px;font-size:11px;display:flex;align-items:center;justify-content:center;font-weight:bold;"><?= $overdue_count ?></span>
                    <?php endif; ?>
                </button>
                <button type="button" class="tab-btn-my_terms <?= ($active_tab === 'my_terms') ? 'active-tab' : '' ?>" onclick="showManagerSection('my_terms')">📄 وثيقة الشروط</button>
                <?php if (!empty($my_permissions['perm_accounting'])): ?>
                    <button type="button" class="tab-btn-accounting <?= ($active_tab === 'accounting') ? 'active-tab' : '' ?>" onclick="showManagerSection('accounting')" style="background:linear-gradient(90deg, #0ea5e9, #0284c7); color:#fff; border:0; border-radius:8px; padding:11px 16px; font-family:inherit; font-weight:bold; cursor:pointer;">💼 المحاسبة</button>
                <?php endif; ?>
                <?php if (!empty($my_permissions['perm_hr'])): ?>
                    <button type="button" class="tab-btn-hr <?= ($active_tab === 'hr') ? 'active-tab' : '' ?>" onclick="showManagerSection('hr')" style="background:linear-gradient(90deg, #6366f1, #4f46e5); color:#fff; border:0; border-radius:8px; padding:11px 16px; font-family:inherit; font-weight:bold; cursor:pointer;">👥 الموارد البشرية</button>
                <?php endif; ?>
                <?php if ($my_permissions['perm_export_backup']): ?>
                    <button type="button" class="tab-btn-broker_export <?= ($active_tab === 'broker_export') ? 'active-tab' : '' ?>" onclick="showManagerSection('broker_export')" style="background:#0284c7;color:#fff;border:0;border-radius:8px;padding:11px 15px;font-family:inherit;font-weight:bold;cursor:pointer;">📊 تصدير بياناتي</button>
                <?php endif; ?>
                <a href="/export_center.php" target="_blank" style="background:linear-gradient(90deg, #10b981, #059669); color:#fff; border:0; border-radius:8px; padding:11px 16px; font-family:inherit; font-weight:bold; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">📊 EXPORT CENTER</a>
                <?php if ($my_permissions['perm_users']): ?>
                    <button type="button" class="tab-btn-users <?= ($active_tab === 'users') ? 'active-tab' : '' ?>" onclick="showManagerSection('users')">👤 المستخدمون</button>
                <?php endif; ?>
                <?php if ($my_permissions['perm_companies']): ?>
                    <button type="button" class="tab-btn-companies <?= ($active_tab === 'companies') ? 'active-tab' : '' ?>" onclick="showManagerSection('companies')">🏢 الشركات</button>
                <?php endif; ?>
                <?php if ($my_permissions['perm_posts']): ?>
                    <button type="button" class="tab-btn-posts <?= ($active_tab === 'posts') ? 'active-tab' : '' ?>" onclick="showManagerSection('posts')">📝 المقالات واللافتة</button>
                <?php endif; ?>
                <?php if ($my_permissions['perm_admins']): ?>
                    <button type="button" class="tab-btn-admins <?= ($active_tab === 'admins') ? 'active-tab' : '' ?>" onclick="showManagerSection('admins')">🛡️ المدراء والصلاحيات</button>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <section id="applications" class="manager-section <?= ($active_tab === 'applications') ? 'active' : '' ?>">
            <h2>📩 طلبات التقديم والمقابلات <?= $manager_search_active ? '— نتائج البحث' : '— آخر 5' ?></h2>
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
                                            <form method="POST" onsubmit="var note = prompt('أدخل ملاحظات وتعليمات القبول للمتقدم (اختياري):', ''); if(note !== null){ this.querySelector('.mgr-note-input').value = note; return true; } return false;" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="decision">
                                                <input type="hidden" name="application_id" value="<?= (int)$a['app_id'] ?>">
                                                <input type="hidden" name="decision" value="accepted">
                                                <input type="hidden" name="manager_notes" class="mgr-note-input" value="">
                                                <button class="manager-btn manager-accept" type="submit">قبول مع ملاحظة</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($a['status'] !== 'rejected'): ?>
                                            <form method="POST" onsubmit="return confirm('هل تريد رفض هذا الطلب؟');" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="decision">
                                                <input type="hidden" name="application_id" value="<?= (int)$a['app_id'] ?>">
                                                <input type="hidden" name="decision" value="rejected">
                                                <button class="manager-btn manager-reject" type="submit">رفض</button>
                                            </form>
                                        <?php endif; ?>

                                        <button type="button" class="manager-btn" style="background:#2b6cb0; color:#fff;" onclick="openEditAppModal(<?= (int)$a['app_id'] ?>, '<?= manager_h(addslashes($a['real_username'] !== '' ? $a['real_username'] : $a['applicant_name'])) ?>', '<?= manager_h(addslashes($a['real_email'] !== '' ? $a['real_email'] : $a['applicant_email'])) ?>', '<?= manager_h(addslashes($a['applicant_experience'])) ?>', '<?= manager_h($a['status']) ?>', '<?= manager_h(addslashes($a['manager_notes'] ?? '')) ?>')">✏️ تعديل</button>

                                        <form method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا الطلب/المقابلة نهائيًا؟');" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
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

        <section id="users" class="manager-section <?= ($active_tab === 'users') ? 'active' : '' ?>">
            <h2>👤 المستخدمون <?= $manager_search_active ? '— نتائج البحث' : '— آخر 5' ?></h2>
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
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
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

        <section id="companies" class="manager-section <?= ($active_tab === 'companies') ? 'active' : '' ?>">
            <h2>🏢 الشركات <?= $manager_search_active ? '— نتائج البحث' : '— آخر 5' ?></h2>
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
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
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

        <section id="jobs" class="manager-section <?= ($active_tab === 'jobs') ? 'active' : '' ?>">
            <h2>💼 إدارة الوظائف المتاحة <?= $manager_search_active ? '— نتائج البحث' : '— آخر 5' ?></h2>
            <div class="manager-table-wrap">
                <table class="manager-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>المسمى الوظيفي</th>
                            <th>اسم الشركة</th>
                            <th>الراتب</th>
                            <th>الموقع</th>
                            <th>رقم الشركة (ID)</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$jobs): ?>
                        <tr><td colspan="7">لا توجد وظائف مسجلة حالياً.</td></tr>
                    <?php else: ?>
                        <?php foreach ($jobs as $j): ?>
                            <tr>
                                <td><?= (int)$j['job_id'] ?></td>
                                <td><strong><?= manager_h($j['job_title']) ?></strong></td>
                                <td><?= manager_h($j['company_name']) ?></td>
                                <td><?= manager_h($j['salary']) ?></td>
                                <td><?= manager_h($j['location']) ?></td>
                                <td><?= (int)$j['employer_id'] ?></td>
                                <td>
                                    <div class="actions">
                                        <button type="button" class="manager-btn" style="background:#2b6cb0; color:#fff;" onclick="openEditJobModal(<?= (int)$j['job_id'] ?>, '<?= manager_h(addslashes($j['job_title'])) ?>', '<?= manager_h(addslashes($j['company_name'])) ?>', '<?= manager_h(addslashes($j['salary'])) ?>', '<?= manager_h(addslashes($j['location'])) ?>')">✏️ تعديل</button>
                                        <form method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذه الوظيفة والشركة المرتبطة بها نهائياً؟');" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="delete_job">
                                            <input type="hidden" name="job_id" value="<?= (int)$j['job_id'] ?>">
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

        <section id="posts" class="manager-section <?= ($active_tab === 'posts') ? 'active' : '' ?>">
            <h2>📝 إضافة وإدارة المقالات واللافتة الإعلانية</h2>

            <!-- بطاقة تصميم وتنسيق لافتة الإعلانات البيضاء والتنبيهات (الصفحة الرئيسية) -->
            <div style="background:#182641; padding:22px; border-radius:12px; margin-bottom:25px; border:2px solid #00c6ff;">
                <h3 style="color:#00c6ff; margin-top:0;">🎨 تصميم وتنسيق لافتة الإعلانات والتنبيهات (الصفحة الرئيسية)</h3>
                <p style="color:#b0c4de; font-size:14px; margin-bottom:15px;">
                    يمكنك من هنا إدخال نص التنبيه أو الإعلان ونشر لافتة بيضاء أنيقة بالصفحة الرئيسية دون كتابة عبارة "مساحة إعلانية" للظهور كموقع احترافي حقيقي.
                </p>
                <form method="POST" class="manager-form">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="save_announcement">

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                        <div>
                            <label for="announcement_title">عنوان التنبيه / الإعلان (اختياري)</label>
                            <input type="text" id="announcement_title" name="announcement_title" value="<?= manager_h($current_announcement['title'] ?? '') ?>" placeholder="مثال: تنبيه هام لجميع الشركات والباحثين عن عمل">
                        </div>
                        <div>
                            <label for="announcement_badge">نص الترويسة الفرعية (Badge)</label>
                            <input type="text" id="announcement_badge" name="announcement_badge" value="<?= manager_h($current_announcement['badge_text'] ?? '📢 إعلان هام') ?>" placeholder="مثال: 📢 إعلان رسمي أو 🚀 تحديث جديد">
                        </div>
                    </div>

                    <label for="announcement_content">نص الإعلان / التنبيه *</label>
                    <textarea id="announcement_content" name="announcement_content" rows="3" style="width:100%; padding:12px; border-radius:8px; border:1px solid rgba(255,255,255,.15); background:#0f1a2e; color:#fff; font-family:inherit;" required placeholder="اكتب محتوى الإعلان أو التنبيه هنا..."><?= manager_h($current_announcement['content'] ?? '') ?></textarea>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-top:10px;">
                        <div>
                            <label for="announcement_button_text">نص الزر التفاعلي (اختياري)</label>
                            <input type="text" id="announcement_button_text" name="announcement_button_text" value="<?= manager_h($current_announcement['button_text'] ?? '') ?>" placeholder="مثال: اقرأ التفاصيل / قدم الآن">
                        </div>
                        <div>
                            <label for="announcement_button_url">رابط الزر التفاعلي (اختياري)</label>
                            <input type="text" id="announcement_button_url" name="announcement_button_url" value="<?= manager_h($current_announcement['button_url'] ?? '') ?>" placeholder="مثال: /main.php#jobs">
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:15px; margin-top:10px; align-items:center;">
                        <div>
                            <label for="announcement_bg_color">لون خلفية اللافتة</label>
                            <input type="color" id="announcement_bg_color" name="announcement_bg_color" value="<?= manager_h($current_announcement['bg_color'] ?? '#ffffff') ?>" style="height:45px; cursor:pointer;">
                        </div>
                        <div>
                            <label for="announcement_text_color">لون الخط</label>
                            <input type="color" id="announcement_text_color" name="announcement_text_color" value="<?= manager_h($current_announcement['text_color'] ?? '#1e293b') ?>" style="height:45px; cursor:pointer;">
                        </div>
                        <div style="margin-top:22px;">
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; color:#fff;">
                                <input type="checkbox" name="is_active" value="1" <?= (!isset($current_announcement['is_active']) || $current_announcement['is_active'] == 1) ? 'checked' : '' ?> style="width:20px; height:20px;">
                                <span>تفعيل ظهور اللافتة في الصفحة الرئيسية</span>
                            </label>
                        </div>
                    </div>

                    <button class="manager-btn manager-accept" type="submit" style="margin-top:15px; width:100%; font-size:16px; background:#16b978;">✨ حفظ وتفعيل لافتة الإعلانات في الرئيسية</button>
                </form>

                <!-- معاينة حية للافتة البيضاء -->
                <div style="margin-top:20px; padding:15px; background:#0f1a2e; border-radius:8px;">
                    <h4 style="color:#4db8ff; margin-top:0;">👁️ معاينة شكل اللافتة البيضاء في الصفحة الرئيسية:</h4>
                    <div style="background: <?= manager_h($current_announcement['bg_color'] ?? '#ffffff') ?>; color: <?= manager_h($current_announcement['text_color'] ?? '#1e293b') ?>; border-radius: 12px; padding: 16px 20px; border-right: 5px solid #00c6ff; display:flex; justify-content:space-between; align-items:center; gap:15px; flex-wrap:wrap; box-shadow:0 5px 20px rgba(0,0,0,0.2);">
                        <div>
                            <span style="display:inline-block; background:#e0f2fe; color:#0284c7; padding:3px 8px; border-radius:15px; font-size:12px; font-weight:bold; margin-bottom:5px;">
                                <?= manager_h($current_announcement['badge_text'] ?? '📢 إعلان هام') ?>
                            </span>
                            <h4 style="margin:4px 0; font-size:16px; color:inherit; font-weight:bold;">
                                <?= manager_h($current_announcement['title'] ?? 'عنوان التنبيه أو الإعلان المنشور') ?>
                            </h4>
                            <div style="font-size:14px; opacity:0.9;">
                                <?= manager_h($current_announcement['content'] ?? 'هنا سيظهر نص الإعلان والتنبيه المصمم من اللوحة بالكامل...') ?>
                            </div>
                        </div>
                        <?php if (!empty($current_announcement['button_text'])): ?>
                            <span style="background:linear-gradient(90deg,#00c6ff,#0072ff); color:#fff; padding:8px 16px; border-radius:6px; font-weight:bold; font-size:13px;">
                                <?= manager_h($current_announcement['button_text']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- نموذج إضافة مقال جديد -->
            <div style="background:#182641; padding:22px; border-radius:12px; margin-bottom:25px; border:1px solid rgba(77,184,255,.3);">
                <h3 style="color:#00c6ff; margin-top:0;">إدراج مقال / صورة / فيديو يوتيوب جديد</h3>
                <form method="POST" enctype="multipart/form-data" class="manager-form">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="add_post">

                    <label for="post_title">عنوان المقال / المنشور *</label>
                    <input type="text" id="post_title" name="title" placeholder="أدخل عنوان المقال أو المنشور" required>

                    <label for="post_content">نص المقال / المحتوى (اختياري)</label>
                    <textarea id="post_content" name="content" rows="4" style="width:100%; padding:12px; border-radius:8px; border:1px solid rgba(255,255,255,.15); background:#0f1a2e; color:#fff; font-family:inherit; margin-bottom:10px;" placeholder="اكتب تفاصيل المقال هنا..."></textarea>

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

                    <label style="color:#fff; cursor:pointer; margin-top:12px; display:flex; align-items:center; gap:8px;">
                        <input type="checkbox" name="is_visible" value="1" checked style="width:18px; height:18px;">
                        <span>إظهار هذا المنشور في الصفحة الرئيسية للمستعرضين والزوار</span>
                    </label>

                    <button class="manager-btn manager-primary" type="submit" style="margin-top:15px; width:100%; font-size:16px;">🚀 نشر المقال والفيديو</button>
                </form>
            </div>

            <!-- جدول المقالات المنشورة -->
            <h3>المقالات والمنشورات الحالية والتحكم بالظهور بالرئيسية</h3>
            <div class="manager-table-wrap">
                <table class="manager-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>العنوان</th>
                            <th>الناشر</th>
                            <th>الصورة المرفقة</th>
                            <th>فيديو اليوتيوب</th>
                            <th>الظهور بالرئيسية</th>
                            <th>تاريخ النشر</th>
                            <th>الإجراءات والتحكم بالظهور</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$posts): ?>
                        <tr><td colspan="8">لا توجد مقالات منشورة حالياً.</td></tr>
                    <?php else: ?>
                        <?php foreach ($posts as $p): ?>
                            <?php
                            $p_img = attachment_url($p['image'] ?? '');
                            $p_embed = get_youtube_embed_url($p['youtube_url'] ?? '');
                            $p_visible = isset($p['is_visible']) ? (int)$p['is_visible'] : 1;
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
                                <td>
                                    <?php if ($p_visible): ?>
                                        <span style="background:rgba(22,185,120,0.2); color:#16b978; padding:4px 10px; border-radius:6px; font-weight:bold; border:1px solid #16b978;">ظاهر بالرئيسية 👁️</span>
                                    <?php else: ?>
                                        <span style="background:rgba(255,139,139,0.15); color:#ff8b8b; padding:4px 10px; border-radius:6px; font-weight:bold; border:1px solid #ff8b8b;">مخفي من الرئيسية 🙈</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= manager_h($p['created_at'] ?? '-') ?></td>
                                <td>
                                    <div class="actions">
                                        <!-- زر التبديل السريع بين الإظهار والإخفاء بالصفحة الرئيسية -->
                                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="toggle_post_visibility">
                                            <input type="hidden" name="post_id" value="<?= (int)$p['post_id'] ?>">
                                            <input type="hidden" name="current_visible" value="<?= $p_visible ?>">
                                            <button type="submit" class="manager-btn" style="background:<?= $p_visible ? '#4a5568' : '#16b978' ?>; color:#fff;" title="<?= $p_visible ? 'إخفاء من الصفحة الرئيسية' : 'إظهار في الصفحة الرئيسية' ?>">
                                                <?= $p_visible ? '🙈 إخفاء من الرئيسية' : '👁️ إظهار بالرئيسية' ?>
                                            </button>
                                        </form>

                                        <button type="button" class="manager-btn" style="background:#2b6cb0; color:#fff;" onclick="openEditPostModal(<?= (int)$p['post_id'] ?>, '<?= manager_h(addslashes($p['title'])) ?>', '<?= manager_h(addslashes($p['content'])) ?>', '<?= manager_h(addslashes($p['youtube_url'] ?? '')) ?>', <?= $p_visible ?>)">✏️ تعديل</button>

                                        <form method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا المقال نهائياً؟');" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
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

        <!-- قسم التصدير والتقارير والنسخ الاحتياطي -->
        <section id="export_backup" class="manager-section <?= ($active_tab === 'export_backup') ? 'active' : '' ?>">
            <h2>📊 مركز التصدير والتقارير المنسقة والنسخ الاحتياطي</h2>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:25px;">

                <!-- بطاقة تصدير التقارير المنسقة (Excel / Word) حسب التواريخ والأقسام -->
                <div style="background:#182641; padding:20px; border-radius:12px; border:1px solid rgba(77,184,255,.3);">
                    <h3 style="color:#00c6ff; margin-top:0;">📥 تصدير تقارير منسقة (Excel / Word)</h3>
                    <p style="color:#cbd5e1; font-size:14px;">قم باختيار القسم ونطاق التاريخ لاستخراج تقرير منسق بدقة عالية بتنسيق جدول جاهز للطباعة أو الحفظ.</p>

                    <form action="/export.php" method="GET" target="_blank" class="manager-form">
                        <input type="hidden" name="action" value="export_report">

                        <label for="export_type">اختر القسم / نوع التقرير</label>
                        <select id="export_type" name="type" style="width:100%; padding:10px; border-radius:8px; background:#0f1a2e; color:#fff; border:1px solid #4db8ff;">
                            <option value="applications">📩 تقرير طلبات التقديم والمقابلات</option>
                            <option value="users">👤 تقرير بيانات المستخدمين والباحثين عن عمل</option>
                            <option value="companies">🏢 تقرير الشركات وأصحاب العمل</option>
                        </select>

                        <label for="export_format">صيغة الملف المطلوبة</label>
                        <select id="export_format" name="format" style="width:100%; padding:10px; border-radius:8px; background:#0f1a2e; color:#fff; border:1px solid #4db8ff;">
                            <option value="excel">📊 ملف إكسل منسق (Excel .xls)</option>
                            <option value="word">📝 ملف وورد منسق (Word .doc)</option>
                        </select>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:10px;">
                            <div>
                                <label for="from_date">من تاريخ</label>
                                <input type="date" id="from_date" name="from_date">
                            </div>
                            <div>
                                <label for="to_date">إلى تاريخ</label>
                                <input type="date" id="to_date" name="to_date">
                            </div>
                        </div>

                        <button class="manager-btn manager-primary" type="submit" style="width:100%; margin-top:15px;">🚀 تصدير التقرير الآن</button>
                    </form>
                </div>

                <!-- بطاقة تصدير الملف الشامل لعميل/مستخدم محدد -->
                <div style="background:#182641; padding:20px; border-radius:12px; border:1px solid rgba(77,184,255,.3);">
                    <h3 style="color:#00c6ff; margin-top:0;">📄 تصدير البيانات الكاملة والملف الشامل لعميل محدد</h3>
                    <p style="color:#cbd5e1; font-size:14px;">استخراج ملف شامل بجميع بيانات مستخدم معين، السيرة الذاتية، جميع المقابلات والطلبات وسجل التقديم بالكامل.</p>

                    <form action="/export.php" method="GET" target="_blank" class="manager-form">
                        <input type="hidden" name="action" value="export_user_dossier">

                        <label for="dossier_user_search">🔍 ابحث عن المستخدم المراد تصديره (اسم / بريد / رقم ID) *</label>
                        <input type="text" id="dossier_user_search" placeholder="اكتب للبحث الفوري في كل المستخدمين... مثال: الاسم أو البريد أو رقم المستخدم" style="width:100%; padding:10px; border-radius:8px; background:#0f1a2e; color:#fff; border:1px solid #4db8ff; box-sizing:border-box; margin-bottom:8px;" oninput="filterDossierUsers(this.value)" autocomplete="off">
                        <div id="dossier_user_count" style="color:#7dd3fc; font-size:13px; margin-bottom:8px;">يتم البحث في جميع المستخدمين المسجلين — اختر النتيجة ثم اضغط تصدير الملف الشامل.</div>
                        <label for="dossier_user_id">اختر العميل / المستخدم *</label>
                        <select id="dossier_user_id" name="user_id" required style="width:100%; padding:10px; border-radius:8px; background:#0f1a2e; color:#fff; border:1px solid #4db8ff;">
                            <option value="">-- اختر المستخدم من القائمة --</option>
                            <?php foreach ($users as $usr): ?>
                                <option value="<?= (int)$usr['user_id'] ?>">
                                    <?= manager_h($usr['username']) ?> (<?= manager_h($usr['email']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="dossier_format">صيغة الملف</label>
                        <select id="dossier_format" name="format" style="width:100%; padding:10px; border-radius:8px; background:#0f1a2e; color:#fff; border:1px solid #4db8ff;">
                            <option value="word">📝 مستند وورد كامل (Word .doc)</option>
                            <option value="excel">📊 جدول إكسل (Excel .xls)</option>
                        </select>

                        <button class="manager-btn manager-primary" type="submit" style="width:100%; margin-top:25px; background:linear-gradient(90deg,#00c6ff,#0072ff);">📄 تصدير الملف الشامل للعميل</button>
                    </form>
                </div>

            </div>

            <!-- بطاقة النسخ الاحتياطي لقاعدة البيانات والاستعادة -->
            <div style="background:#182641; padding:22px; border-radius:12px; border:2px solid #16b978;">
                <h3 style="color:#16b978; margin-top:0;">💾 النسخ الاحتياطي لقاعدة البيانات واستعادتها (Backup & Restore)</h3>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <!-- إنشاء نسخة احتياطية -->
                    <div style="background:#0f1a2e; padding:18px; border-radius:10px;">
                        <h4 style="color:#00c6ff; margin-top:0;">1. إنشاء نسخة احتياطية فورية (.sql)</h4>
                        <p style="color:#b0c4de; font-size:13px;">توليد وتنزيل ملف `.sql` كامل يشمل كافة الجداول، المدراء، المستخدمين، الشركات، المقابلات، والمنشورات.</p>
                        <a class="manager-btn manager-accept" href="/export.php?action=db_backup" style="display:block; text-align:center; text-decoration:none; padding:12px; margin-top:15px; font-size:15px;">
                            💾 تنزيل نسخة احتياطية لقاعدة البيانات (.sql)
                        </a>
                    </div>

                    <!-- استعادة نسخة احتياطية -->
                    <div style="background:#0f1a2e; padding:18px; border-radius:10px;">
                        <h4 style="color:#ff8b8b; margin-top:0;">2. استعادة بيانات من ملف نسخة احتياطية (.sql)</h4>
                        <p style="color:#b0c4de; font-size:13px;">رفع ملف `.sql` تم تصديره سابقاً لاستعادة هيكل وقاعدة البيانات بالكامل.</p>

                        <form action="/export.php" method="POST" enctype="multipart/form-data" onsubmit="return confirm('⚠️ تحذير: استعادة قاعدة البيانات ستؤدي لاستبدال وتحديث البيانات الحالية بالملف المرفوع. هل تريد الاستمرار؟');">
                            <input type="hidden" name="action" value="db_restore">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                            <input type="file" name="sql_file" accept=".sql" required style="width:100%; padding:8px; background:#182641; color:#fff; border-radius:6px; margin-bottom:10px;">
                            <button class="manager-btn manager-danger" type="submit" style="width:100%; font-size:15px;">♻️ تنفيذ استعادة قاعدة البيانات الآن</button>
                        </form>
                    </div>
                </div>
            </div>

        </section>

        <!-- تبويب وظائفي (للوسيط المستقل والمدير) -->
        <section id="broker_jobs" class="manager-section <?= ($active_tab === 'broker_jobs') ? 'active' : '' ?>">
            <h2>💼 وظائفي <?= !$is_main_admin ? '- لوحة الوسيط المستقل' : '' ?></h2>

            <?php if (!$my_permissions['perm_jobs']): ?>
                <div class="notice error">عذراً، ليس لديك صلاحية لإضافة أو تعديل الوظائف. تواصل مع المدير الرئيسي لمنحك الصلاحية.</div>
            <?php else: ?>
            <!-- نموذج إضافة وظيفة جديدة -->
            <div style="background:#182641; padding:22px; border-radius:12px; margin-bottom:25px; border:2px solid #4db8ff;">
                <h3 style="color:#00c6ff; margin-top:0;">➕ إضافة وظيفة وشروط جديدة</h3>
                <form method="POST" class="manager-form">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="add_broker_job">
                    <input type="hidden" name="active_section" value="broker_jobs">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                        <div>
                            <label>المسمى الوظيفي *</label>
                            <input type="text" name="broker_job_title" placeholder="مثال: مهندس برمجيات" required>
                        </div>
                        <div>
                            <label>اسم الشركة / الجهة</label>
                            <input type="text" name="broker_company_name" placeholder="اسم الشركة">
                        </div>
                        <div>
                            <label>الراتب المتوقع</label>
                            <input type="text" name="broker_salary" placeholder="مثال: 5000 ريال">
                        </div>
                        <div>
                            <label>الموقع / المدينة</label>
                            <input type="text" name="broker_location" placeholder="مثال: الرياض">
                        </div>
                    </div>
                    <label style="margin-top:12px; display:block;">شروط ومتطلبات الوظيفة التفصيلية</label>
                    <textarea name="broker_job_desc" rows="4" style="width:100%; padding:12px; border-radius:8px; border:1px solid rgba(255,255,255,.15); background:#0f1a2e; color:#fff; font-family:inherit;" placeholder="اكتب هنا شروط القبول، الخبرات المطلوبة، والمهام الوظيفية بالتفصيل..."></textarea>
                    <button class="manager-btn manager-primary" type="submit" style="margin-top:15px; width:100%; font-size:16px;">➕ إضافة ونشر الوظيفة والشروط</button>
                </form>
            </div>
            <?php endif; ?>

            <!-- جدول وظائفي -->
            <h3>قائمة وظائفي (<?= count($broker_jobs) ?> وظيفة)</h3>
            <div class="manager-table-wrap">
                <table class="manager-table">
                    <thead>
                        <tr><th>ID</th><th>المسمى الوظيفي</th><th>الشركة</th><th>الراتب</th><th>الموقع</th><th>الشروط والمتطلبات</th><th>الإجراءات</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$broker_jobs): ?>
                        <tr><td colspan="7">لا توجد وظائف مضافة بعد. أضف وظيفتك الأولى من النموذج أعلاه.</td></tr>
                    <?php else: ?>
                        <?php foreach ($broker_jobs as $bj): ?>
                            <tr>
                                <td><?= (int)$bj['job_id'] ?></td>
                                <td><strong><?= manager_h($bj['job_title']) ?></strong></td>
                                <td><?= manager_h($bj['company_name']) ?></td>
                                <td><?= manager_h($bj['salary']) ?></td>
                                <td><?= manager_h($bj['location']) ?></td>
                                <td style="max-width:240px; font-size:13px; text-align:right; color:#cbd5e1;"><?= !empty($bj['description']) ? manager_h(mb_strimwidth($bj['description'], 0, 90, '...')) : '<span style="color:#64748b;">لا توجد شروط خاصة</span>' ?></td>
                                <td>
                                    <div class="actions">
                                        <?php if ($my_permissions['perm_jobs']): ?>
                                        <button type="button" class="manager-btn" style="background:#2b6cb0; color:#fff;" onclick="openEditBrokerJobModal(<?= (int)$bj['job_id'] ?>, '<?= manager_h(addslashes($bj['job_title'])) ?>', '<?= manager_h(addslashes($bj['company_name'])) ?>', '<?= manager_h(addslashes($bj['salary'])) ?>', '<?= manager_h(addslashes($bj['location'])) ?>', '<?= manager_h(addslashes($bj['description'] ?? '')) ?>')">✏️ تعديل</button>
                                        <form method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذه الوظيفة؟');" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="delete_broker_job">
                                            <input type="hidden" name="active_section" value="broker_jobs">
                                            <input type="hidden" name="job_id" value="<?= (int)$bj['job_id'] ?>">
                                            <button class="manager-btn manager-danger" type="submit">🗑️ حذف</button>
                                        </form>
                                        <?php else: ?>
                                            <span style="color:#94a3b8; font-size:12px;">للمعاينة فقط</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- تبويب استحقاقات العمولة -->
        <section id="commissions" class="manager-section <?= ($active_tab === 'commissions') ? 'active' : '' ?>">
            <h2>💰 استحقاقات العمولة</h2>

            <!-- نموذج إضافة استحقاق -->
            <div style="background:#182641; padding:22px; border-radius:12px; margin-bottom:25px; border:2px solid #f59e0b;">
                <h3 style="color:#f59e0b; margin-top:0;">➕ إضافة استحقاق عمولة جديد</h3>
                <form method="POST" class="manager-form">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="add_commission">
                    <input type="hidden" name="active_section" value="commissions">
                    <?php if ($is_main_admin): ?>
                    <div style="margin-bottom:12px;">
                        <label>الوسيط / المدير المستحق</label>
                        <select name="cm_admin_id" style="width:100%; padding:10px; border-radius:8px; background:#0f1a2e; color:#fff; border:1px solid #f59e0b;">
                            <?php foreach ($admins as $adm_cm): ?>
                                <option value="<?= (int)$adm_cm['admin_id'] ?>"><?= manager_h($adm_cm['username']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                        <input type="hidden" name="cm_admin_id" value="<?= $current_admin_id ?>">
                    <?php endif; ?>
                    <div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:15px;">
                        <div>
                            <label>عنوان الاستحقاق *</label>
                            <input type="text" name="cm_title" placeholder="مثال: عمولة توظيف - يناير" required>
                        </div>
                        <div>
                            <label>المبلغ (ريال)</label>
                            <input type="number" name="cm_amount" step="0.01" min="0" placeholder="0.00">
                        </div>
                        <div>
                            <label>تاريخ الاستحقاق *</label>
                            <input type="date" name="cm_due_date" required>
                        </div>
                    </div>
                    <label style="margin-top:12px; display:block;">ملاحظات</label>
                    <textarea name="cm_notes" rows="2" style="width:100%; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,.15); background:#0f1a2e; color:#fff; font-family:inherit;" placeholder="أي ملاحظات إضافية..."></textarea>
                    <button class="manager-btn" type="submit" style="margin-top:15px; width:100%; background:linear-gradient(90deg,#f59e0b,#d97706); color:#fff; font-size:16px;">💾 إضافة الاستحقاق</button>
                </form>
            </div>

            <!-- جدول الاستحقاقات -->
            <h3>قائمة الاستحقاقات (<?= count($commissions) ?> استحقاق)</h3>
            <div class="manager-table-wrap">
                <table class="manager-table">
                    <thead>
                        <tr>
                            <?php if ($is_main_admin): ?><th>الوسيط</th><?php endif; ?>
                            <th>العنوان</th>
                            <th>المبلغ</th>
                            <th>تاريخ الاستحقاق</th>
                            <th>الحالة</th>
                            <th>الملاحظات</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$commissions): ?>
                        <tr><td colspan="<?= $is_main_admin ? 7 : 6 ?>">لا توجد استحقاقات عمولة مسجلة.</td></tr>
                    <?php else: ?>
                        <?php foreach ($commissions as $cm): ?>
                            <?php
                            $cm_overdue = ($cm['status'] === 'overdue');
                            $cm_paid = ($cm['status'] === 'paid');
                            $cm_row_style = $cm_overdue ? 'background:rgba(239,68,68,0.1);' : ($cm_paid ? 'background:rgba(22,185,120,0.08);' : '');
                            ?>
                            <tr style="<?= $cm_row_style ?>">
                                <?php if ($is_main_admin): ?>
                                    <td><strong><?= manager_h($cm['admin_name'] ?? '-') ?></strong></td>
                                <?php endif; ?>
                                <td>
                                    <?php if ($cm_overdue): ?>
                                        <span style="color:#ef4444; font-weight:bold;">⚠️ <?= manager_h($cm['title']) ?></span>
                                    <?php elseif ($cm_paid): ?>
                                        <span style="color:#16b978;">✅ <?= manager_h($cm['title']) ?></span>
                                    <?php else: ?>
                                        <?= manager_h($cm['title']) ?>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= number_format((float)$cm['amount'], 2) ?> ريال</strong></td>
                                <td>
                                    <?php if ($cm_overdue): ?>
                                        <span style="color:#ef4444; font-weight:bold;">🔴 <?= manager_h($cm['due_date']) ?></span>
                                    <?php else: ?>
                                        <?= manager_h($cm['due_date']) ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($cm_overdue): ?>
                                        <span style="background:#ef4444; color:#fff; padding:3px 10px; border-radius:6px; font-size:12px; font-weight:bold;">⚠️ منتهي الصلاحية</span>
                                    <?php elseif ($cm_paid): ?>
                                        <span style="background:#16b978; color:#fff; padding:3px 10px; border-radius:6px; font-size:12px;">✅ مدفوع</span>
                                    <?php else: ?>
                                        <span style="background:#f59e0b; color:#fff; padding:3px 10px; border-radius:6px; font-size:12px;">🕐 قيد الانتظار</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= manager_h($cm['notes'] ?? '-') ?></td>
                                <td>
                                    <div class="actions">
                                        <?php if (!$cm_paid): ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('تأكيد: هل تم سداد هذا الاستحقاق؟');">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="mark_commission_paid">
                                                <input type="hidden" name="active_section" value="commissions">
                                                <input type="hidden" name="commission_id" value="<?= (int)$cm['commission_id'] ?>">
                                                <button class="manager-btn manager-accept" type="submit">✅ مدفوع</button>
                                            </form>
                                        <?php endif; ?>
                                        <button type="button" class="manager-btn" style="background:#2b6cb0; color:#fff;"
                                            onclick="openEditCommissionModal(<?= (int)$cm['commission_id'] ?>, '<?= manager_h(addslashes($cm['title'])) ?>', <?= (float)$cm['amount'] ?>, '<?= manager_h($cm['due_date']) ?>', '<?= manager_h(addslashes($cm['notes'] ?? '')) ?>', '<?= manager_h($cm['status']) ?>')">✏️ تعديل</button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا الاستحقاق؟');">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="delete_commission">
                                            <input type="hidden" name="active_section" value="commissions">
                                            <input type="hidden" name="commission_id" value="<?= (int)$cm['commission_id'] ?>">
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

        <!-- تبويب وثيقة الشروط للوسيط -->
        <?php if (!$is_main_admin): ?>
        <section id="my_terms" class="manager-section <?= ($active_tab === 'my_terms') ? 'active' : '' ?>">
            <h2>📄 وثيقة شروط الاستخدام الخاصة بي</h2>
            <div style="background:#182641; padding:22px; border-radius:12px; border:2px solid #00c6ff; margin-bottom:20px;">
                <p style="color:#b0c4de; margin-bottom:15px;">هذه الوثيقة ستظهر للمتقدمين على وظائفك ويجب عليهم الموافقة عليها قبل إرسال طلبهم.</p>
                <form method="POST" class="manager-form">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="update_terms">
                    <input type="hidden" name="active_section" value="my_terms">
                    <input type="hidden" name="admin_id" value="<?= $current_admin_id ?>">
                    <label>نص وثيقة الشروط والأحكام *</label>
                    <textarea name="terms_text" rows="10" style="width:100%; padding:14px; border-radius:8px; border:1px solid #4db8ff; background:#0f1a2e; color:#fff; font-family:inherit; font-size:14px; line-height:1.7;" placeholder="اكتب هنا شروط وأحكام التقديم الخاصة بك كوسيط توظيف مستقل...
مثال:
1. يُقر المتقدم بأن بياناته ستستخدم لأغراض التوظيف فقط.
2. يتعهد المتقدم بصحة المعلومات المقدمة.
3. تحتفظ الجهة بحق رفض أي طلب دون إبداء الأسباب."><?= manager_h($current_admin_row['terms_text'] ?? '') ?></textarea>
                    <button class="manager-btn manager-primary" type="submit" style="margin-top:15px; width:100%; font-size:16px;">💾 حفظ وثيقة الشروط</button>
                </form>
            </div>
            <!-- معاينة الوثيقة -->
            <?php if (!empty($current_admin_row['terms_text'])): ?>
            <div style="background:#0f1a2e; padding:20px; border-radius:10px; border:1px solid rgba(77,184,255,.2);">
                <h3 style="color:#4db8ff;">👁️ معاينة الوثيقة كما تظهر للمتقدمين:</h3>
                <div style="color:#e2e8f0; line-height:1.8; white-space:pre-wrap;"><?= manager_h($current_admin_row['terms_text']) ?></div>
            </div>
            <?php endif; ?>
        </section>

        <!-- تبويب تصدير تقارير الوسيط الخاص ببياناته فقط -->
        <section id="broker_export" class="manager-section <?= ($active_tab === 'broker_export') ? 'active' : '' ?>">
            <h2>📊 مركز تقارير وتصدير بيانات الوسيط</h2>
            <?php if (!$my_permissions['perm_export_backup']): ?>
                <div class="notice error">عذراً، ليس لديك صلاحية استخراج وتصدير التقارير. يمكنك طلب تفعيلها من المدير الرئيسي.</div>
            <?php else: ?>
                <div style="background:#182641; padding:22px; border-radius:12px; margin-bottom:25px; border:2px solid #0284c7;">
                    <h3 style="color:#38bdf8; margin-top:0;">📥 استخراج تقاريرك الخاصة المنسقة (Excel / Word)</h3>
                    <p style="color:#b0c4de; font-size:14px; margin-bottom:20px;">
                        تقارير خاصة ببياناتك المستقلة كوسيط معتمد فقط (طلبات المتقدمين على وظائفك المعلنة، الوظائف الخاصة بك، واستحقاقاتك وعمولاتك المالية).
                    </p>

                    <form action="/export.php" method="GET" target="_blank" class="manager-form" style="background:#0f1a2e; padding:20px; border-radius:10px; border:1px solid rgba(255,255,255,0.1);">
                        <input type="hidden" name="action" value="export_report">

                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:15px; margin-bottom:15px;">
                            <div>
                                <label>نوع التقرير المطلوب:</label>
                                <select name="type" style="width:100%; padding:11px; border-radius:8px; background:#182641; color:#fff; border:1px solid #0284c7; font-family:inherit;">
                                    <option value="broker_applications">📩 طلبات المتقدمين على وظائفي</option>
                                    <option value="broker_jobs">💼 قائمة وظائفي المعلنة</option>
                                    <option value="broker_commissions">💰 استحقاقاتي وعمولاتي المالية</option>
                                </select>
                            </div>
                            <div>
                                <label>صيغة الملف:</label>
                                <select name="format" style="width:100%; padding:11px; border-radius:8px; background:#182641; color:#fff; border:1px solid #0284c7; font-family:inherit;">
                                    <option value="excel">📊 جدول إكسل (Excel .xls)</option>
                                    <option value="word">📄 مستند وورد (Word .doc)</option>
                                </select>
                            </div>
                            <div>
                                <label>من تاريخ:</label>
                                <input type="date" name="from_date">
                            </div>
                            <div>
                                <label>إلى تاريخ:</label>
                                <input type="date" name="to_date">
                            </div>
                        </div>

                        <button type="submit" class="manager-btn manager-primary" style="width:100%; font-size:16px; padding:12px; background:linear-gradient(90deg, #0284c7, #0369a1);">
                            ⬇️ استخراج التقرير وتنزيله الآن
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <section id="admins" class="manager-section <?= ($active_tab === 'admins') ? 'active' : '' ?>">
            <h2>🛡️ إدارة المدراء والوسطاء والصلاحيات</h2>

            <!-- نموذج إضافة مدير/وسيط جديد -->
            <div style="background:#182641; padding:22px; border-radius:12px; margin-bottom:25px; border:1px solid rgba(77,184,255,.3);">
                <h3 style="color:#00c6ff; margin-top:0;">➕ إضافة وسيط توظيف / مدير مستقل جديد</h3>
                <p style="color:#b0c4de; font-size:14px; margin-bottom:15px;">سيحصل الوسيط على لوحة تحكم مستقلة فارغة تماماً وبياناته منفصلة عن باقي المدراء.</p>
                <form method="POST" class="manager-form">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="add_admin">

                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:15px;">
                        <div>
                            <label for="admin_username">اسم المستخدم *</label>
                            <input type="text" id="admin_username" name="username" placeholder="اسم المستخدم" required>
                        </div>
                        <div>
                            <label for="admin_email">البريد الإلكتروني</label>
                            <input type="email" id="admin_email" name="email" placeholder="broker@example.com">
                        </div>
                        <div>
                            <label for="admin_password">كلمة المرور *</label>
                            <input type="password" id="admin_password" name="password" placeholder="أدخل كلمة المرور" required>
                        </div>
                    </div>

                    <label style="margin-top:12px; display:block;">وثيقة الشروط المبدئية (اختياري)</label>
                    <textarea name="terms_text" rows="3" style="width:100%; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,.15); background:#0f1a2e; color:#fff; font-family:inherit;" placeholder="يمكن للوسيط تعديلها لاحقاً من لوحته..."></textarea>

                    <h4 style="color:#4db8ff; margin:15px 0 8px;">تحديد صلاحيات الوسيط الجديد:</h4>
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:10px; background:#0f1a2e; padding:15px; border-radius:8px;">
                        <label style="color:#fff; cursor:pointer;"><input type="checkbox" name="perm_applications" value="1" checked> 📩 المقابلات والطلبات</label>
                        <label style="color:#fff; cursor:pointer;"><input type="checkbox" name="perm_users" value="1"> 👤 المستخدمون</label>
                        <label style="color:#fff; cursor:pointer;"><input type="checkbox" name="perm_companies" value="1"> 🏢 الشركات</label>
                        <label style="color:#fff; cursor:pointer;"><input type="checkbox" name="perm_jobs" value="1" checked> 💼 الوظائف</label>
                        <label style="color:#fff; cursor:pointer;"><input type="checkbox" name="perm_posts" value="1"> 📝 المقالات واللافتة</label>
                        <label style="color:#fff; cursor:pointer;"><input type="checkbox" name="perm_export_backup" value="1"> 📊 التصدير والنسخ</label>
                        <label style="color:#fff; cursor:pointer;"><input type="checkbox" name="perm_admins" value="1"> 🛡️ إدارة المدراء</label>
                        <label style="color:#fff; cursor:pointer;"><input type="checkbox" name="perm_accounting" value="1" checked> 💼 المحاسبة المالية</label>
                        <label style="color:#fff; cursor:pointer;"><input type="checkbox" name="perm_hr" value="1" checked> 👥 الموارد والرواتب</label>
                    </div>

                    <button class="manager-btn manager-primary" type="submit" style="margin-top:15px; width:100%; font-size:16px;">➕ إضافة الوسيط / المدير الجديد</button>
                </form>
            </div>

            <!-- جدول المدراء الحاليين وصلاحياتهم -->
            <h3>قائمة المدراء والوسطاء المسجلين</h3>
            <div class="manager-table-wrap">
                <table class="manager-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>اسم المستخدم</th>
                            <th>النوع</th>
                            <th>البريد الإلكتروني</th>
                            <th>الصلاحيات المتاحة (نعم/لا)</th>
                            <th>تاريخ الإضافة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$admins): ?>
                        <tr><td colspan="7">لا يوجد مدراء مسجلون.</td></tr>
                    <?php else: ?>
                        <?php foreach ($admins as $adm): ?>
                            <?php
                            $p_app = (int)($adm['perm_applications'] ?? 1);
                            $p_usr = (int)($adm['perm_users'] ?? 1);
                            $p_cmp = (int)($adm['perm_companies'] ?? 1);
                            $p_job = (int)($adm['perm_jobs'] ?? 1);
                            $p_pst = (int)($adm['perm_posts'] ?? 1);
                            $p_exp = (int)($adm['perm_export_backup'] ?? 1);
                            $p_adm = (int)($adm['perm_admins'] ?? 1);
                            $p_acc = (int)($adm['perm_accounting'] ?? 1);
                            $p_hr  = (int)($adm['perm_hr'] ?? 1);
                            $adm_is_main = (int)($adm['is_main'] ?? 0);
                            ?>
                            <tr>
                                <td><?= (int)$adm['admin_id'] ?></td>
                                <td><strong><?= manager_h($adm['username']) ?></strong></td>
                                <td>
                                    <?php if ($adm_is_main): ?>
                                        <span style="background:#0072ff; color:#fff; padding:2px 8px; border-radius:4px; font-size:12px;">🛡️ رئيسي</span>
                                    <?php else: ?>
                                        <span style="background:#7c3aed; color:#fff; padding:2px 8px; border-radius:4px; font-size:12px;">🤝 وسيط</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= manager_h(!empty($adm['email']) ? $adm['email'] : 'غير محدد') ?></td>
                                <td>
                                    <div style="display:flex; gap:4px; flex-wrap:wrap; justify-content:center; max-width:320px; margin:auto;">
                                        <span style="background:<?= $p_app ? '#16b978' : '#4a5568' ?>; color:#fff; padding:2px 6px; border-radius:4px; font-size:11px;">المقابلات: <?= $p_app ? 'نعم' : 'لا' ?></span>
                                        <span style="background:<?= $p_usr ? '#16b978' : '#4a5568' ?>; color:#fff; padding:2px 6px; border-radius:4px; font-size:11px;">المستخدمون: <?= $p_usr ? 'نعم' : 'لا' ?></span>
                                        <span style="background:<?= $p_cmp ? '#16b978' : '#4a5568' ?>; color:#fff; padding:2px 6px; border-radius:4px; font-size:11px;">الشركات: <?= $p_cmp ? 'نعم' : 'لا' ?></span>
                                        <span style="background:<?= $p_job ? '#16b978' : '#4a5568' ?>; color:#fff; padding:2px 6px; border-radius:4px; font-size:11px;">الوظائف: <?= $p_job ? 'نعم' : 'لا' ?></span>
                                        <span style="background:<?= $p_pst ? '#16b978' : '#4a5568' ?>; color:#fff; padding:2px 6px; border-radius:4px; font-size:11px;">المقالات: <?= $p_pst ? 'نعم' : 'لا' ?></span>
                                        <span style="background:<?= $p_exp ? '#16b978' : '#4a5568' ?>; color:#fff; padding:2px 6px; border-radius:4px; font-size:11px;">التصدير: <?= $p_exp ? 'نعم' : 'لا' ?></span>
                                        <span style="background:<?= $p_adm ? '#16b978' : '#4a5568' ?>; color:#fff; padding:2px 6px; border-radius:4px; font-size:11px;">المدراء: <?= $p_adm ? 'نعم' : 'لا' ?></span>
                                        <span style="background:<?= $p_acc ? '#0284c7' : '#4a5568' ?>; color:#fff; padding:2px 6px; border-radius:4px; font-size:11px;">المحاسبة: <?= $p_acc ? 'نعم' : 'لا' ?></span>
                                        <span style="background:<?= $p_hr  ? '#6366f1' : '#4a5568' ?>; color:#fff; padding:2px 6px; border-radius:4px; font-size:11px;">الموارد: <?= $p_hr ? 'نعم' : 'لا' ?></span>
                                    </div>
                                </td>
                                <td><?= manager_h($adm['created_at'] ?? '-') ?></td>
                                <td>
                                    <div class="actions">
                                        <button type="button" class="manager-btn" style="background:#2b6cb0; color:#fff;" onclick="openEditAdminModal(<?= (int)$adm['admin_id'] ?>, '<?= manager_h(addslashes($adm['username'])) ?>', '<?= manager_h(addslashes($adm['email'] ?? '')) ?>')">✏️ تعديل</button>
                                        <?php if ($my_permissions['perm_admins']): ?>
                                            <button type="button" class="manager-btn" style="background:#8b5cf6; color:#fff;" onclick="openPermissionsModal(<?= (int)$adm['admin_id'] ?>, '<?= manager_h(addslashes($adm['username'])) ?>', <?= $p_app ?>, <?= $p_usr ?>, <?= $p_cmp ?>, <?= $p_job ?>, <?= $p_pst ?>, <?= $p_exp ?>, <?= $p_adm ?>, <?= $p_acc ?>, <?= $p_hr ?>)">🔐 الصلاحيات</button>
                                        <?php endif; ?>
                                        <form method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا المدير/الوسيط نهائيًا؟');" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="delete_admin">
                                            <input type="hidden" name="admin_id" value="<?= (int)$adm['admin_id'] ?>">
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

        <!-- ===== الوحدة الأولى: نظام الحسابات والمحاسبة (ACCOUNTING MANAGEMENT SYSTEM) ===== -->
        <?php if ($is_main_admin || !empty($my_permissions['perm_accounting'])): ?>
            <section id="accounting" class="manager-section <?= ($active_tab === 'accounting') ? 'active' : '' ?>">
                <?php include_once __DIR__ . '/includes/admin_accounting_view.php'; ?>
            </section>
        <?php endif; ?>

        <!-- ===== الوحدة الثانية: نظام الموارد البشرية والرواتب (HUMAN RESOURCE MANAGEMENT SYSTEM) ===== -->
        <?php if ($is_main_admin || !empty($my_permissions['perm_hr'])): ?>
            <section id="hr" class="manager-section <?= ($active_tab === 'hr') ? 'active' : '' ?>">
                <?php include_once __DIR__ . '/includes/admin_hr_view.php'; ?>
            </section>
        <?php endif; ?>

    </main>

    <!-- نافذة تعديل المستخدم -->
    <div id="editUserModal" class="detail-modal" onclick="closeOnBackdropEdit(event, 'editUserModal')">
        <div class="detail-card">
            <button type="button" class="close-modal" onclick="closeEditModal('editUserModal')">إغلاق</button>
            <h3 style="margin-top:0;">✏️ تعديل بيانات المستخدم</h3>
            <form method="POST" class="manager-form">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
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
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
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

    <!-- نافذة تعديل الوظيفة -->
    <div id="editJobModal" class="detail-modal" onclick="closeOnBackdropEdit(event, 'editJobModal')">
        <div class="detail-card">
            <button type="button" class="close-modal" onclick="closeEditModal('editJobModal')">إغلاق</button>
            <h3 style="margin-top:0;">✏️ تعديل بيانات الوظيفة</h3>
            <form method="POST" class="manager-form">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="edit_job">
                <input type="hidden" name="job_id" id="edit_job_id">

                <label for="edit_job_title_input">المسمى الوظيفي</label>
                <input type="text" id="edit_job_title_input" name="job_title" required>

                <label for="edit_job_company_name">اسم الشركة</label>
                <input type="text" id="edit_job_company_name" name="company_name" required>

                <label for="edit_job_salary">الراتب</label>
                <input type="text" id="edit_job_salary" name="salary">

                <label for="edit_job_location">الموقع / المدينة</label>
                <input type="text" id="edit_job_location" name="location">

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
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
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

                <label for="edit_app_notes" style="margin-top:12px; display:block;">ملاحظات المدير وتوجيهات القبول للمتقدم</label>
                <textarea id="edit_app_notes" name="manager_notes" rows="3" placeholder="أدخل أي ملاحظات أو توجيهات للمتقدم تظهر مع رسالة التهنئة بالرئيسية..." style="width:100%; padding:10px; border-radius:8px; background:#182641; color:#fff; border:1px solid rgba(255,255,255,.15); font-family:inherit;"></textarea>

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
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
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

                <label style="color:#fff; cursor:pointer; margin-top:12px; display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" name="is_visible" id="edit_post_is_visible" value="1">
                    <span>إظهار هذا المنشور في الصفحة الرئيسية</span>
                </label>

                <button class="manager-btn manager-accept" type="submit" style="width:100%; margin-top:15px; background:#16b978;">💾 حفظ التغييرات</button>
            </form>
        </div>
    </div>

    <!-- نافذة تعديل المدير -->
    <div id="editAdminModal" class="detail-modal" onclick="closeOnBackdropEdit(event, 'editAdminModal')">
        <div class="detail-card">
            <button type="button" class="close-modal" onclick="closeEditModal('editAdminModal')">إغلاق</button>
            <h3 style="margin-top:0;">✏️ تعديل بيانات المدير</h3>
            <form method="POST" class="manager-form">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="edit_admin">
                <input type="hidden" name="admin_id" id="edit_admin_id">

                <label for="edit_admin_username">اسم المستخدم *</label>
                <input type="text" id="edit_admin_username" name="username" required>

                <label for="edit_admin_email_input">البريد الإلكتروني</label>
                <input type="email" id="edit_admin_email_input" name="email">

                <label for="edit_admin_new_password">كلمة المرور الجديدة (اتركه فارغاً للحفاظ على الحالية)</label>
                <input type="password" id="edit_admin_new_password" name="new_password" placeholder="كلمة مرور جديدة...">

                <button class="manager-btn manager-accept" type="submit" style="width:100%; margin-top:15px; background:#16b978;">💾 حفظ التغييرات</button>
            </form>
        </div>
    </div>

    <!-- نافذة تعديل وسحب/منح صلاحيات المدير -->
    <div id="editPermissionsModal" class="detail-modal" onclick="closeOnBackdropEdit(event, 'editPermissionsModal')">
        <div class="detail-card" style="max-width:650px;">
            <button type="button" class="close-modal" onclick="closeEditModal('editPermissionsModal')">إغلاق</button>
            <h3 style="margin-top:0; color:#8b5cf6;">🔐 إدارة وتخصيص صلاحيات المدير: <span id="perm_admin_name" style="color:#00c6ff;"></span></h3>
            <p style="color:#cbd5e1; font-size:14px; margin-bottom:15px;">حدد الصلاحيات والتراخيص المتاحة لهذا المدير (متاح نعم/لا):</p>
            
            <form method="POST" class="manager-form">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="update_admin_permissions">
                <input type="hidden" name="admin_id" id="perm_admin_id">

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; background:#0f1a2e; padding:18px; border-radius:10px; margin-bottom:15px;">
                    <label style="color:#fff; cursor:pointer; font-size:15px;">
                        <input type="checkbox" name="perm_applications" id="perm_applications_chk" value="1"> 📩 المقابلات والطلبات
                    </label>
                    <label style="color:#fff; cursor:pointer; font-size:15px;">
                        <input type="checkbox" name="perm_users" id="perm_users_chk" value="1"> 👤 المستخدمون
                    </label>
                    <label style="color:#fff; cursor:pointer; font-size:15px;">
                        <input type="checkbox" name="perm_companies" id="perm_companies_chk" value="1"> 🏢 الشركات
                    </label>
                    <label style="color:#fff; cursor:pointer; font-size:15px;">
                        <input type="checkbox" name="perm_jobs" id="perm_jobs_chk" value="1"> 💼 الوظائف
                    </label>
                    <label style="color:#fff; cursor:pointer; font-size:15px;">
                        <input type="checkbox" name="perm_posts" id="perm_posts_chk" value="1"> 📝 المقالات واللافتة
                    </label>
                    <label style="color:#fff; cursor:pointer; font-size:15px;">
                        <input type="checkbox" name="perm_export_backup" id="perm_export_backup_chk" value="1"> 📊 التصدير والنسخ
                    </label>
                    <label style="color:#fff; cursor:pointer; font-size:15px;">
                        <input type="checkbox" name="perm_accounting" id="perm_accounting_chk" value="1"> 💼 المحاسبة المالية
                    </label>
                    <label style="color:#fff; cursor:pointer; font-size:15px;">
                        <input type="checkbox" name="perm_hr" id="perm_hr_chk" value="1"> 👥 الموارد البشرية والرواتب
                    </label>
                    <label style="color:#fff; cursor:pointer; font-size:15px; grid-column:span 2;">
                        <input type="checkbox" name="perm_admins" id="perm_admins_chk" value="1"> 🛡️ تعيين وسحب الصلاحيات وإدارة المدراء
                    </label>
                </div>

                <button class="manager-btn manager-accept" type="submit" style="width:100%; margin-top:10px; background:#8b5cf6;">💾 حفظ الصلاحيات الجديدة</button>
            </form>
        </div>
    </div>

    <!-- نافذة تعديل وظيفة الوسيط -->
    <div id="editBrokerJobModal" class="detail-modal" onclick="closeOnBackdropEdit(event, 'editBrokerJobModal')">
        <div class="detail-card">
            <button type="button" class="close-modal" onclick="closeEditModal('editBrokerJobModal')">إغلاق</button>
            <h3 style="margin-top:0;">✏️ تعديل بيانات وشروط الوظيفة</h3>
            <form method="POST" class="manager-form">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="edit_broker_job">
                <input type="hidden" name="active_section" value="broker_jobs">
                <input type="hidden" name="job_id" id="edit_bj_id">
                <label>المسمى الوظيفي *</label>
                <input type="text" id="edit_bj_title" name="job_title" required>
                <label>اسم الشركة أو الجهة</label>
                <input type="text" id="edit_bj_company" name="company_name">
                <label>الراتب المتوقع</label>
                <input type="text" id="edit_bj_salary" name="salary">
                <label>الموقع / المدينة</label>
                <input type="text" id="edit_bj_location" name="location">
                <label>شروط ومتطلبات الوظيفة التفصيلية</label>
                <textarea id="edit_bj_description" name="description" rows="4" style="width:100%; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,.15); background:#0f1a2e; color:#fff; font-family:inherit;" placeholder="اكتب شروط ومتطلبات الوظيفة..."></textarea>
                <button class="manager-btn manager-accept" type="submit" style="width:100%; margin-top:15px; background:#16b978;">💾 حفظ التغييرات والشروط</button>
            </form>
        </div>
    </div>

    <!-- نافذة تعديل الاستحقاق -->
    <div id="editCommissionModal" class="detail-modal" onclick="closeOnBackdropEdit(event, 'editCommissionModal')">
        <div class="detail-card">
            <button type="button" class="close-modal" onclick="closeEditModal('editCommissionModal')">إغلاق</button>
            <h3 style="margin-top:0; color:#f59e0b;">✏️ تعديل استحقاق العمولة</h3>
            <form method="POST" class="manager-form">
                            <input type="hidden" name="csrf_token" value="<?= manager_h($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="edit_commission">
                <input type="hidden" name="commission_id" id="edit_cm_id">
                <label>عنوان الاستحقاق *</label>
                <input type="text" id="edit_cm_title" name="cm_title" required>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                    <div>
                        <label>المبلغ (ريال)</label>
                        <input type="number" id="edit_cm_amount" name="cm_amount" step="0.01" min="0">
                    </div>
                    <div>
                        <label>تاريخ الاستحقاق *</label>
                        <input type="date" id="edit_cm_due" name="cm_due_date" required>
                    </div>
                </div>
                <label style="margin-top:10px; display:block;">الحالة</label>
                <select id="edit_cm_status" name="cm_status" style="width:100%; padding:10px; border-radius:8px; background:#182641; color:#fff; border:1px solid rgba(255,255,255,.15);">
                    <option value="pending">🕐 قيد الانتظار</option>
                    <option value="paid">✅ مدفوع</option>
                    <option value="overdue">⚠️ منتهي الصلاحية</option>
                </select>
                <label style="margin-top:10px; display:block;">الملاحظات</label>
                <textarea id="edit_cm_notes" name="cm_notes" rows="2" style="width:100%; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,.15); background:#182641; color:#fff; font-family:inherit;"></textarea>
                <button class="manager-btn manager-accept" type="submit" style="width:100%; margin-top:15px; background:#f59e0b;">💾 حفظ التغييرات</button>
            </form>
        </div>
    </div>

<?php endif; ?>

<script>
function showManagerSection(id) {
    var target = document.getElementById(id);
    if (!target) return;
    document.querySelectorAll('.manager-section').forEach(function (section) {
        section.classList.remove('active');
    });
    target.classList.add('active');

    document.querySelectorAll('.manager-tabs button').forEach(function(btn) {
        btn.classList.remove('active-tab');
    });
    var curBtn = document.querySelector('.manager-tabs .tab-btn-' + id);
    if (curBtn) curBtn.classList.add('active-tab');

    filterManagerTables();
}

function openPermissionsModal(id, username, app, usr, cmp, job, pst, exp, adm, acc, hr) {
    document.getElementById('perm_admin_id').value = id;
    document.getElementById('perm_admin_name').textContent = username;
    document.getElementById('perm_applications_chk').checked = (app == 1);
    document.getElementById('perm_users_chk').checked = (usr == 1);
    document.getElementById('perm_companies_chk').checked = (cmp == 1);
    document.getElementById('perm_jobs_chk').checked = (job == 1);
    document.getElementById('perm_posts_chk').checked = (pst == 1);
    document.getElementById('perm_export_backup_chk').checked = (exp == 1);
    document.getElementById('perm_admins_chk').checked = (adm == 1);
    if (document.getElementById('perm_accounting_chk')) document.getElementById('perm_accounting_chk').checked = (acc == 1);
    if (document.getElementById('perm_hr_chk')) document.getElementById('perm_hr_chk').checked = (hr == 1);
    document.getElementById('editPermissionsModal').style.display = 'block';
}

function openEditBrokerJobModal(id, title, company, salary, location, description) {
    document.getElementById('edit_bj_id').value = id;
    document.getElementById('edit_bj_title').value = title;
    document.getElementById('edit_bj_company').value = company;
    document.getElementById('edit_bj_salary').value = salary;
    document.getElementById('edit_bj_location').value = location;
    var descEl = document.getElementById('edit_bj_description');
    if (descEl) descEl.value = description || '';
    document.getElementById('editBrokerJobModal').style.display = 'block';
}

function openEditCommissionModal(id, title, amount, due, notes, status) {
    document.getElementById('edit_cm_id').value = id;
    document.getElementById('edit_cm_title').value = title;
    document.getElementById('edit_cm_amount').value = amount;
    document.getElementById('edit_cm_due').value = due;
    document.getElementById('edit_cm_notes').value = notes;
    document.getElementById('edit_cm_status').value = status;
    document.getElementById('editCommissionModal').style.display = 'block';
}

var managerSearchTimer = null;
function managerSearchLive(value) {
    if (managerSearchTimer) clearTimeout(managerSearchTimer);
    managerSearchTimer = setTimeout(function(){
        var sectionEl = document.getElementById('managerSearchSection');
        var section = sectionEl ? sectionEl.value : '';
        var q = encodeURIComponent(value.trim());
        window.location.href = 'manger.php?section=' + encodeURIComponent(section) + '&search=' + q;
    }, 650);
}
function managerSearchSubmit() {
    var sectionEl = document.getElementById('managerSearchSection');
    if (sectionEl) {
        var activeBtn = document.querySelector('.manager-tabs button.active-tab');
        if (activeBtn) {
            var m = activeBtn.className.match(/tab-btn-([a-z_]+)/);
            if (m) sectionEl.value = m[1];
        }
    }
    return true;
}
function filterDossierUsers(query) {
    var q = (query || '').trim().toLowerCase();
    var sel = document.getElementById('dossier_user_id');
    var counter = document.getElementById('dossier_user_count');
    if (!sel) return;
    var visible = 0;
    Array.prototype.forEach.call(sel.options, function(opt){
        if (!opt.value) { opt.hidden = false; return; }
        var match = (q === '' || opt.text.toLowerCase().indexOf(q) !== -1 || opt.value === q);
        opt.hidden = !match;
        if (match) visible++;
    });
    if (counter) counter.textContent = q === '' ? ('إجمالي المستخدمين: ' + visible + ' — اكتب للبحث أو اختر من القائمة.') : ('نتائج البحث: ' + visible + ' مستخدم مطابق لـ "' + query.trim() + '"');
    if (q !== '' && visible === 1) {
        Array.prototype.forEach.call(sel.options, function(opt){ if (!opt.hidden && opt.value) sel.value = opt.value; });
    }
}
function filterManagerTables() {
    var input = document.getElementById('managerSearchInput');
    if (!input) return;
    var query = input.value.trim().toLowerCase();
    var sections = ['applications', 'broker_jobs', 'users', 'companies', 'jobs', 'posts', 'admins', 'commissions'];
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

function openEditJobModal(id, title, company, salary, location) {
    document.getElementById('edit_job_id').value = id;
    document.getElementById('edit_job_title_input').value = title;
    document.getElementById('edit_job_company_name').value = company;
    document.getElementById('edit_job_salary').value = salary;
    document.getElementById('edit_job_location').value = location;
    document.getElementById('editJobModal').style.display = 'block';
}

function openEditAppModal(id, name, email, exp, status, notes) {
    document.getElementById('edit_app_id').value = id;
    document.getElementById('edit_app_name').value = name;
    document.getElementById('edit_app_email').value = email;
    document.getElementById('edit_app_exp').value = exp;
    document.getElementById('edit_app_status').value = status;
    if (document.getElementById('edit_app_notes')) {
        document.getElementById('edit_app_notes').value = notes || '';
    }
    document.getElementById('editAppModal').style.display = 'block';
}

function openEditPostModal(id, title, content, youtubeUrl, isVisible) {
    document.getElementById('edit_post_id').value = id;
    document.getElementById('edit_post_title').value = title;
    document.getElementById('edit_post_content').value = content;
    document.getElementById('edit_youtube_url').value = youtubeUrl;
    var visibleChk = document.getElementById('edit_post_is_visible');
    if (visibleChk) {
        visibleChk.checked = (isVisible == 1);
    }
    document.getElementById('editPostModal').style.display = 'block';
}

function openEditAdminModal(id, username, email) {
    document.getElementById('edit_admin_id').value = id;
    document.getElementById('edit_admin_username').value = username;
    document.getElementById('edit_admin_email_input').value = email;
    document.getElementById('edit_admin_new_password').value = '';
    document.getElementById('editAdminModal').style.display = 'block';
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
    var hash = window.location.hash.replace('#', '');
    if (hash && document.getElementById(hash)) {
        showManagerSection(hash);
    } else {
        var activeSec = document.querySelector('.manager-section.active');
        if (!activeSec) {
            var firstSec = document.querySelector('.manager-section');
            if (firstSec) {
                showManagerSection(firstSec.id);
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>

</body>
</html>

<?php $conn->close(); ?>
