<?php

session_start();
include 'config/config.php';

/* =========================================================
   التحقق من جلسة المدير وصلاحيات التصدير
   ========================================================= */
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    die("عذراً، يجب تسجيل دخول المدير أولاً الوصول لهذه الصفحة.");
}

$login_user = $_SESSION['manager_login'] ?? '';
$admin_row = null;
$check_admin = $conn->prepare("SELECT * FROM iadmins WHERE username = ? OR email = ? LIMIT 1");
if ($check_admin) {
    $check_admin->bind_param('ss', $login_user, $login_user);
    $check_admin->execute();
    $res = $check_admin->get_result();
    if ($res && $res->num_rows === 1) {
        $admin_row = $res->fetch_assoc();
    }
    $check_admin->close();
}

$has_export_perm = true;
if ($admin_row && isset($admin_row['perm_export_backup'])) {
    $has_export_perm = ((int)$admin_row['perm_export_backup'] === 1);
}

if (!$has_export_perm) {
    die("عذراً، ليس لديك صلاحية استخدام أدوات التصدير والنسخ الاحتياطي.");
}

$current_admin_id = (int)($admin_row['admin_id'] ?? 0);
$is_main_admin = (int)($admin_row['is_main'] ?? 0) === 1;
if (!$is_main_admin && $current_admin_id > 0) {
    $first_res = $conn->query("SELECT MIN(admin_id) as first_id FROM iadmins");
    $first_row = $first_res ? $first_res->fetch_assoc() : null;
    if ($first_row && (int)$first_row['first_id'] === $current_admin_id) {
        $is_main_admin = true;
    }
}

function h($val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

$action = $_REQUEST['action'] ?? '';

/* =========================================================
   1. تصدير التقارير المنسقة (Excel / Word) للأقسام بالتواريخ
   ========================================================= */
if ($action === 'export_report') {

    $type = $_REQUEST['type'] ?? 'applications'; // applications, broker_applications, jobs, broker_jobs, commissions, broker_commissions, users, companies
    $format = strtolower($_REQUEST['format'] ?? 'excel'); // excel, word
    $from_date = trim($_REQUEST['from_date'] ?? '');
    $to_date = trim($_REQUEST['to_date'] ?? '');

    // التحقق من الصلاحيات: الأقسام العامة محجوبة عن الوسطاء
    if (!$is_main_admin && in_array($type, ['users', 'companies'], true)) {
        die("عذراً، تقارير المستخدمين والشركات العامة مقتصرة على المدير الرئيسي.");
    }

    $filename_base = "SEAWORK_Report_" . ucfirst($type) . "_" . date('Y-m-d');
    $extension = ($format === 'word') ? 'doc' : 'xls';

    if ($format === 'word') {
        header('Content-Type: application/msword; charset=utf-8');
    } else {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    }
    header('Content-Disposition: attachment; filename="' . $filename_base . '.' . $extension . '"');
    header('Cache-Control: max-age=0');

    // إرسال UTF-8 BOM للتوافق التام مع Excel باللغة العربية
    echo "\xEF\xBB\xBF";

    $section_title = "تقرير طلبات التقديم والمقابلات";
    if ($type === 'applications' || $type === 'broker_applications') {
        $section_title = $is_main_admin ? "تقرير طلبات التقديم والمقابلات (كافة المنصة)" : "تقرير طلبات التقديم الخاصة بوظائف الوسيط";
    } elseif ($type === 'jobs' || $type === 'broker_jobs') {
        $section_title = $is_main_admin ? "تقرير الوظائف المعلنة (كافة المنصة)" : "تقرير الوظائف الخاصة بالوسيط";
    } elseif ($type === 'commissions' || $type === 'broker_commissions') {
        $section_title = $is_main_admin ? "تقرير استحقاقات وعمولات الوسطاء" : "تقرير استحقاقاتي وعمولاتي المالية";
    } elseif ($type === 'users') {
        $section_title = "تقرير مستخدمي المنصة والباحثين عن عمل";
    } elseif ($type === 'companies') {
        $section_title = "تقرير الشركات وأصحاب العمل المسجلين";
    }
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <title><?= h($section_title) ?></title>
        <style>
            body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; direction: rtl; text-align: right; background: #fff; color: #1e293b; padding: 20px; }
            .header-box { background: #0f172a; color: #ffffff; padding: 20px; border-radius: 8px; margin-bottom: 20px; border-right: 6px solid #00c6ff; }
            .header-box h1 { margin: 0 0 10px; font-size: 22px; color: #38bdf8; }
            .meta-info { font-size: 13px; color: #cbd5e1; }
            table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 14px; }
            th, td { border: 1px solid #cbd5e1; padding: 10px 12px; text-align: right; }
            th { background-color: #1e3a8a; color: #ffffff; font-weight: bold; }
            tr:nth-child(even) { background-color: #f8fafc; }
            .badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 12px; }
            .status-accepted { background: #dcfce7; color: #166534; }
            .status-rejected { background: #fee2e2; color: #991b1b; }
            .status-pending { background: #fef9c3; color: #854d0e; }
        </style>
    </head>
    <body>

    <div class="header-box">
        <h1>🌐 منصة SEAWORK - <?= h($section_title) ?></h1>
        <div class="meta-info">
            <strong>تاريخ الاستخراج:</strong> <?= date('Y-m-d H:i') ?> |
            <strong>النطاق الزمني:</strong> <?= !empty($from_date) ? h($from_date) : 'البداية' ?> إلى <?= !empty($to_date) ? h($to_date) : 'اليوم' ?> |
            <strong>المستخدم المستخرج:</strong> <?= h($login_user) ?> <?= $is_main_admin ? '(المدير الرئيسي)' : '(وسيط معتمد)' ?>
        </div>
    </div>

    <?php if ($type === 'applications' || $type === 'broker_applications'): ?>
        <?php
        $sql = "SELECT a.*, j.job_title, j.company_name AS job_company, u.username AS real_username, u.email AS real_email
                FROM iapplications a
                LEFT JOIN ijobs j ON j.job_id = a.job_id
                LEFT JOIN iuesrs u ON u.user_id = a.user_id WHERE 1=1";

        if (!$is_main_admin) {
            $sql .= " AND (j.owner_admin_id = {$current_admin_id} OR a.owner_admin_id = {$current_admin_id})";
        }

        if (!empty($from_date)) {
            $sql .= " AND DATE(a.created_at) >= '" . $conn->real_escape_string($from_date) . "'";
        }
        if (!empty($to_date)) {
            $sql .= " AND DATE(a.created_at) <= '" . $conn->real_escape_string($to_date) . "'";
        }
        $sql .= " ORDER BY a.app_id DESC";

        $res = $conn->query($sql);
        ?>
        <table>
            <thead>
                <tr>
                    <th>رقم الطلب</th>
                    <th>اسم المتقدم</th>
                    <th>البريد الإلكتروني</th>
                    <th>الوظيفة المتقدم عليها</th>
                    <th>الشركة</th>
                    <th>الخبرة</th>
                    <th>رسالة التقديم</th>
                    <th>ملاحظات المدير/الوسيط</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($res && $res->num_rows > 0): ?>
                <?php while ($r = $res->fetch_assoc()): ?>
                    <?php
                    $status_str = $r['status'] === 'accepted' ? 'مقبول' : ($r['status'] === 'rejected' ? 'مرفوض' : 'قيد المراجعة');
                    $name = !empty($r['real_username']) ? $r['real_username'] : $r['applicant_name'];
                    $email = !empty($r['real_email']) ? $r['real_email'] : $r['applicant_email'];
                    ?>
                    <tr>
                        <td><?= (int)$r['app_id'] ?></td>
                        <td><?= h($name) ?></td>
                        <td><?= h($email) ?></td>
                        <td><?= h($r['job_title']) ?></td>
                        <td><?= h($r['job_company']) ?></td>
                        <td><?= h($r['applicant_experience']) ?></td>
                        <td><?= h($r['applicant_message']) ?></td>
                        <td><?= h($r['manager_notes'] ?? '-') ?></td>
                        <td><?= $status_str ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="9" style="text-align:center;">لا توجد طلبات تقديم مطابقة ضمن هذه الفترة.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>

    <?php elseif ($type === 'jobs' || $type === 'broker_jobs'): ?>
        <?php
        $sql = "SELECT j.*, e.company_email, e.company_phone, e.industry
                FROM ijobs j
                LEFT JOIN iemployers e ON e.employer_id = j.employer_id
                WHERE 1=1";

        if (!$is_main_admin) {
            $sql .= " AND j.owner_admin_id = {$current_admin_id}";
        }
        $sql .= " ORDER BY j.job_id DESC";
        $res = $conn->query($sql);
        ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>المسمى الوظيفي</th>
                    <th>اسم الشركة / الجهة</th>
                    <th>الراتب</th>
                    <th>الموقع</th>
                    <th>الشروط والوصف</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($res && $res->num_rows > 0): ?>
                <?php while ($r = $res->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$r['job_id'] ?></td>
                        <td><?= h($r['job_title']) ?></td>
                        <td><?= h($r['company_name']) ?></td>
                        <td><?= h($r['salary']) ?></td>
                        <td><?= h($r['location']) ?></td>
                        <td><?= h($r['description'] ?? '-') ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center;">لا توجد وظائف مسجلة.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>

    <?php elseif ($type === 'commissions' || $type === 'broker_commissions'): ?>
        <?php
        $sql = "SELECT c.*, a.username as admin_name
                FROM icommissions c
                LEFT JOIN iadmins a ON a.admin_id = c.admin_id
                WHERE 1=1";

        if (!$is_main_admin) {
            $sql .= " AND c.admin_id = {$current_admin_id}";
        }
        if (!empty($from_date)) {
            $sql .= " AND c.due_date >= '" . $conn->real_escape_string($from_date) . "'";
        }
        if (!empty($to_date)) {
            $sql .= " AND c.due_date <= '" . $conn->real_escape_string($to_date) . "'";
        }
        $sql .= " ORDER BY c.due_date ASC";
        $res = $conn->query($sql);
        ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <?php if ($is_main_admin): ?><th>الوسيط</th><?php endif; ?>
                    <th>عنوان الاستحقاق</th>
                    <th>المبلغ (ريال)</th>
                    <th>تاريخ الاستحقاق</th>
                    <th>الحالة</th>
                    <th>الملاحظات</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($res && $res->num_rows > 0): ?>
                <?php while ($r = $res->fetch_assoc()): ?>
                    <?php
                    $c_st = $r['status'] === 'paid' ? 'تم الصرف ✅' : ($r['status'] === 'overdue' ? 'متأخر ⚠️' : 'معلق ⏳');
                    ?>
                    <tr>
                        <td><?= (int)$r['commission_id'] ?></td>
                        <?php if ($is_main_admin): ?><td><?= h($r['admin_name']) ?></td><?php endif; ?>
                        <td><?= h($r['title']) ?></td>
                        <td><?= number_format((float)$r['amount'], 2) ?></td>
                        <td><?= h($r['due_date']) ?></td>
                        <td><?= $c_st ?></td>
                        <td><?= h($r['notes'] ?? '-') ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="<?= $is_main_admin ? 7 : 6 ?>" style="text-align:center;">لا توجد استحقاقات مطابقة.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        if (!empty($to_date)) {
            $sql .= " AND DATE(a.created_at) <= '" . $conn->real_escape_string($to_date) . "'";
        }
        $sql .= " ORDER BY a.app_id DESC";

        $res = $conn->query($sql);
        ?>
        <table>
            <thead>
                <tr>
                    <th>رقم الطلب</th>
                    <th>اسم المتقدم</th>
                    <th>البريد الإلكتروني</th>
                    <th>الوظيفة المتقدم عليها</th>
                    <th>الشركة</th>
                    <th>الخبرة</th>
                    <th>رسالة التقديم</th>
                    <th>الحالة</th>
                    <th>التاريخ</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($res && $res->num_rows > 0): ?>
                <?php while ($r = $res->fetch_assoc()): ?>
                    <?php
                    $status_str = $r['status'] === 'accepted' ? 'مقبول' : ($r['status'] === 'rejected' ? 'مرفوض' : 'قيد المراجعة');
                    $name = !empty($r['real_username']) ? $r['real_username'] : $r['applicant_name'];
                    $email = !empty($r['real_email']) ? $r['real_email'] : $r['applicant_email'];
                    ?>
                    <tr>
                        <td><?= (int)$r['app_id'] ?></td>
                        <td><?= h($name) ?></td>
                        <td><?= h($email) ?></td>
                        <td><?= h($r['job_title']) ?></td>
                        <td><?= h($r['job_company']) ?></td>
                        <td><?= h($r['applicant_experience']) ?></td>
                        <td><?= h($r['applicant_message']) ?></td>
                        <td><?= $status_str ?></td>
                        <td><?= h($r['created_at'] ?? '-') ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="9" style="text-align:center;">لا توجد بيانات مطابقة ضمن هذه الفترة.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>

    <?php elseif ($type === 'users'): ?>
        <?php
        $sql = "SELECT * FROM iuesrs WHERE 1=1";
        if (!empty($from_date)) {
            $sql .= " AND DATE(created_at) >= '" . $conn->real_escape_string($from_date) . "'";
        }
        if (!empty($to_date)) {
            $sql .= " AND DATE(created_at) <= '" . $conn->real_escape_string($to_date) . "'";
        }
        $sql .= " ORDER BY user_id DESC";

        $res = $conn->query($sql);
        ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>اسم المستخدم</th>
                    <th>البريد الإلكتروني</th>
                    <th>الجنس</th>
                    <th>العمر</th>
                    <th>رابط السيرة الذاتية</th>
                    <th>تاريخ التسجيل</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($res && $res->num_rows > 0): ?>
                <?php while ($r = $res->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$r['user_id'] ?></td>
                        <td><?= h($r['username']) ?></td>
                        <td><?= h($r['email']) ?></td>
                        <td><?= h($r['gender']) ?></td>
                        <td><?= (int)$r['age'] ?></td>
                        <td><?= h($r['cv']) ?></td>
                        <td><?= h($r['created_at'] ?? '-') ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" style="text-align:center;">لا يوجد مستخدمون مسجلون ضمن هذه الفترة.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>

    <?php elseif ($type === 'companies'): ?>
        <?php
        $sql = "SELECT * FROM iemployers WHERE 1=1";
        if (!empty($from_date)) {
            $sql .= " AND DATE(created_at) >= '" . $conn->real_escape_string($from_date) . "'";
        }
        if (!empty($to_date)) {
            $sql .= " AND DATE(created_at) <= '" . $conn->real_escape_string($to_date) . "'";
        }
        $sql .= " ORDER BY employer_id DESC";

        $res = $conn->query($sql);
        ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>اسم الشركة</th>
                    <th>مجال النشاط</th>
                    <th>البريد الإلكتروني</th>
                    <th>رقم الهاتف</th>
                    <th>المسمى الوظيفي المعلن</th>
                    <th>نطاق الراتب</th>
                    <th>الوثيقة الرسمية</th>
                    <th>تاريخ التسجيل</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($res && $res->num_rows > 0): ?>
                <?php while ($r = $res->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$r['employer_id'] ?></td>
                        <td><?= h($r['company_name']) ?></td>
                        <td><?= h($r['industry']) ?></td>
                        <td><?= h($r['company_email']) ?></td>
                        <td><?= h($r['company_phone']) ?></td>
                        <td><?= h($r['job_title']) ?></td>
                        <td><?= h($r['salary_range']) ?></td>
                        <td><?= h($r['official_document']) ?></td>
                        <td><?= h($r['created_at'] ?? '-') ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="9" style="text-align:center;">لا توجد شركات مطابقة ضمن هذه الفترة.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>

    </body>
    </html>
    <?php
    exit;
}

/* =========================================================
   2. تصدير كافة بيانات عميل/مستخدم محدد (Full User Dossier)
   ========================================================= */
if ($action === 'export_user_dossier') {
    $user_id = (int)($_REQUEST['user_id'] ?? 0);
    $format = strtolower($_REQUEST['format'] ?? 'word');

    if ($user_id <= 0) {
        die("يرجى اختيار مستخدم صحيح لتصدير كافة بياناته.");
    }

    $u_stmt = $conn->prepare("SELECT * FROM iuesrs WHERE user_id = ? LIMIT 1");
    $u_stmt->bind_param('i', $user_id);
    $u_stmt->execute();
    $user_data = $u_stmt->get_result()->fetch_assoc();
    $u_stmt->close();

    if (!$user_data) {
        die("المستخدم غير موجود.");
    }

    // جلب جميع طلبات التقديم الخاصة بالمستخدم
    $apps = [];
    $a_stmt = $conn->prepare(
        "SELECT a.*, j.job_title, j.company_name AS job_company, j.salary, j.location
         FROM iapplications a
         LEFT JOIN ijobs j ON j.job_id = a.job_id
         WHERE a.user_id = ?
         ORDER BY a.app_id DESC"
    );
    $a_stmt->bind_param('i', $user_id);
    $a_stmt->execute();
    $a_res = $a_stmt->get_result();
    while ($row = $a_res->fetch_assoc()) {
        $apps[] = $row;
    }
    $a_stmt->close();

    $filename = "SEAWORK_User_Dossier_" . $user_id . "_" . date('Y-m-d');
    $ext = ($format === 'excel') ? 'xls' : 'doc';

    if ($format === 'excel') {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    } else {
        header('Content-Type: application/msword; charset=utf-8');
    }
    header('Content-Disposition: attachment; filename="' . $filename . '.' . $ext . '"');
    echo "\xEF\xBB\xBF";
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <title>الملف الشامل للمستخدم - <?= h($user_data['username']) ?></title>
        <style>
            body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; direction: rtl; text-align: right; background: #fff; color: #0f172a; padding: 25px; }
            .card { border: 2px solid #38bdf8; border-radius: 10px; padding: 20px; margin-bottom: 25px; background: #f0f9ff; }
            h1 { color: #0369a1; margin-top: 0; font-size: 24px; border-bottom: 2px solid #0284c7; padding-bottom: 8px; }
            h2 { color: #1e3a8a; margin-top: 25px; font-size: 18px; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th, td { border: 1px solid #cbd5e1; padding: 10px 14px; text-align: right; font-size: 14px; }
            th { background-color: #1e3a8a; color: #ffffff; width: 30%; }
            .data-table th { width: auto; }
            .data-table th { background-color: #0f172a; }
        </style>
    </head>
    <body>

    <div class="card">
        <h1>📄 الملف الشامل والسجل الكامل للعميل / المستخدم</h1>
        <p><strong>اسم المستخدم:</strong> <?= h($user_data['username']) ?></p>
        <p><strong>تاريخ التصدير:</strong> <?= date('Y-m-d H:i:s') ?></p>
    </div>

    <h2>1. البيانات الشخصية والحساب</h2>
    <table>
        <tr><th>رقم المستخدم (ID)</th><td><?= (int)$user_data['user_id'] ?></td></tr>
        <tr><th>اسم المستخدم</th><td><?= h($user_data['username']) ?></td></tr>
        <tr><th>البريد الإلكتروني</th><td><?= h($user_data['email']) ?></td></tr>
        <tr><th>الجنس</th><td><?= h($user_data['gender']) ?></td></tr>
        <tr><th>العمر</th><td><?= (int)$user_data['age'] ?> سنة</td></tr>
        <tr><th>السيرة الذاتية المرفقة بالحساب</th><td><?= h($user_data['cv']) ?></td></tr>
        <tr><th>تاريخ الانضمام والتسجيل</th><td><?= h($user_data['created_at'] ?? '-') ?></td></tr>
    </table>

    <h2>2. سجل المقابلات وطلبات التقديم المرتبطة (إجمالي <?= count($apps) ?> طلب)</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>رقم الطلب</th>
                <th>المسمى الوظيفي</th>
                <th>الشركة</th>
                <th>الخبرة المسجلة</th>
                <th>رسالة التقديم</th>
                <th>مرفق الطلب</th>
                <th>حالة الطلب</th>
                <th>تاريخ التقديم</th>
            </tr>
        </thead>
        <tbody>
        <?php if (count($apps) > 0): ?>
            <?php foreach ($apps as $app): ?>
                <?php
                $st = $app['status'] === 'accepted' ? 'مقبول 🎉' : ($app['status'] === 'rejected' ? 'مرفوض ❌' : 'قيد المراجعة ⏳');
                ?>
                <tr>
                    <td><?= (int)$app['app_id'] ?></td>
                    <td><?= h($app['job_title']) ?></td>
                    <td><?= h($app['job_company']) ?></td>
                    <td><?= h($app['applicant_experience']) ?></td>
                    <td><?= h($app['applicant_message']) ?></td>
                    <td><?= h($app['cv']) ?></td>
                    <td><?= $st ?></td>
                    <td><?= h($app['created_at'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="8" style="text-align:center;">لا توجد طلبات تقديم مسجلة لهذا المستخدم.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    </body>
    </html>
    <?php
    exit;
}

/* =========================================================
   3. النسخ الاحتياطي لقاعدة البيانات (Database Backup .sql)
   ========================================================= */
if ($action === 'db_backup') {
    if (!$is_main_admin) {
        die("عذراً، النسخ الاحتياطي الكامل للنظام مخصص حصرياً للمدير الرئيسي.");
    }

    $tables = ['iadmins', 'iuesrs', 'iemployers', 'ijobs', 'iapplications', 'iposts', 'iannouncements'];
    $sql_dump = "-- SEAWORK DATABASE BACKUP\n";
    $sql_dump .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    $sql_dump .= "-- Database: " . $database . "\n\n";
    $sql_dump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        $check_tbl = $conn->query("SHOW TABLES LIKE '$table'");
        if (!$check_tbl || $check_tbl->num_rows === 0) continue;

        $create_res = $conn->query("SHOW CREATE TABLE `$table`");
        if ($create_res && $row = $create_res->fetch_row()) {
            $sql_dump .= "DROP TABLE IF EXISTS `$table`;\n";
            $sql_dump .= $row[1] . ";\n\n";
        }

        $data_res = $conn->query("SELECT * FROM `$table`");
        if ($data_res && $data_res->num_rows > 0) {
            while ($row = $data_res->fetch_assoc()) {
                $cols = array_keys($row);
                $escaped_vals = array_map(function($v) use ($conn) {
                    if ($v === null) return "NULL";
                    return "'" . $conn->real_escape_string($v) . "'";
                }, array_values($row));

                $sql_dump .= "INSERT INTO `$table` (`" . implode("`, `", $cols) . "`) VALUES (" . implode(", ", $escaped_vals) . ");\n";
            }
            $sql_dump .= "\n";
        }
    }

    $sql_dump .= "SET FOREIGN_KEY_CHECKS=1;\n";

    // حفظ نسخة في مجلد backups
    if (!is_dir(__DIR__ . '/backups')) {
        @mkdir(__DIR__ . '/backups', 0777, true);
    }
    $backup_filename = "seawork_db_backup_" . date('Y-m-d_H-i-s') . ".sql";
    @file_put_contents(__DIR__ . '/backups/' . $backup_filename, $sql_dump);

    // تنزيل الملف للمستعرض
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $backup_filename . '"');
    header('Content-Length: ' . strlen($sql_dump));
    echo $sql_dump;
    exit;
}

/* =========================================================
   4. استعادة قاعدة البيانات (Database Restore from .sql)
   ========================================================= */
if ($action === 'db_restore') {
    if (!$is_main_admin) {
        die("عذراً، استعادة النسخة الاحتياطية للنظام مخصصة حصرياً للمدير الرئيسي.");
    }

    if (!isset($_FILES['sql_file']) || $_FILES['sql_file']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['manager_msg_error'] = "يرجى اختيار ملف SQL صحيح للاستعادة.";
        header('Location: /manger.php#export_backup');
        exit;
    }

    $file_tmp = $_FILES['sql_file']['tmp_name'];
    $file_name = $_FILES['sql_file']['name'];
    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    if ($ext !== 'sql') {
        $_SESSION['manager_msg_error'] = "الملف المرفوع ليس بصيغة SQL المسموحة (.sql).";
        header('Location: /manger.php#export_backup');
        exit;
    }

    $sql_content = file_get_contents($file_tmp);
    if (empty($sql_content)) {
        $_SESSION['manager_msg_error'] = "ملف الـ SQL فارغ.";
        header('Location: /manger.php#export_backup');
        exit;
    }

    $conn->query("SET FOREIGN_KEY_CHECKS=0");

    if ($conn->multi_query($sql_content)) {
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->more_results() && $conn->next_result());

        $conn->query("SET FOREIGN_KEY_CHECKS=1");

        $_SESSION['manager_msg_success'] = "تمت استعادة قاعدة البيانات بنجاح من الملف: " . h($file_name);
    } else {
        $conn->query("SET FOREIGN_KEY_CHECKS=1");
        $_SESSION['manager_msg_error'] = "حدث خطأ أثناء تنفيذ الاستعادة: " . h($conn->error);
    }

    header('Location: /manger.php#export_backup');
    exit;
}

die("إجراء غير معروف.");
