<?php
/**
 * EXPORT CENTER - مركز تصدير التقارير المالية والإدارية المتقدم
 * منصة SeaWork المتكاملة
 * يدعم التصدير بصيغ PDF (Print Ready), Excel-compatible XLS, CSV مع التصفية الشاملة
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/config.php';

// لا يُسمح بالدخول اعتماداً على وجود معرّف جلسة وحده.
if (empty($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    http_response_code(403);
    exit('غير مصرح.');
}

$manager_login = (string)($_SESSION['manager_login'] ?? '');
$admin_stmt = $conn->prepare("SELECT admin_id, is_main, perm_export_backup, perm_accounting, perm_hr FROM iadmins WHERE username = ? OR email = ? LIMIT 1");
if (!$admin_stmt) {
    http_response_code(403);
    exit('تعذر التحقق من صلاحيات المدير.');
}
$admin_stmt->bind_param('ss', $manager_login, $manager_login);
$admin_stmt->execute();
$admin_result = $admin_stmt->get_result();
$admin_row = $admin_result && $admin_result->num_rows === 1 ? $admin_result->fetch_assoc() : null;
$admin_stmt->close();
if (!$admin_row) {
    http_response_code(403);
    exit('تعذر التحقق من صلاحيات المدير.');
}

$admin_id = (int)$admin_row['admin_id'];
$is_main_admin = (int)($admin_row['is_main'] ?? 0) === 1;
if (!$is_main_admin) {
    $first_result = $conn->query("SELECT MIN(admin_id) AS first_id FROM iadmins");
    $first_row = $first_result ? $first_result->fetch_assoc() : null;
    $is_main_admin = $first_row && (int)$first_row['first_id'] === $admin_id;
}

$report_type = $_GET['report_type'] ?? 'comprehensive';
if (!$is_main_admin) {
    $required_permission = $report_type === 'payroll' ? 'perm_hr' : 'perm_accounting';
    if ((int)($admin_row['perm_export_backup'] ?? 0) !== 1 || (int)($admin_row[$required_permission] ?? 0) !== 1) {
        http_response_code(403);
        exit('ليس لديك صلاحية تصدير هذا التقرير.');
    }
}

require_once __DIR__ . '/modules/accounting_module.php';
require_once __DIR__ . '/modules/hr_module.php';
$format      = $_GET['format'] ?? 'html'; // html, csv, excel, pdf
$date_filter = $_GET['date_filter'] ?? 'all'; // today, specific, range, month, year, all
$specific_date = $_GET['specific_date'] ?? date('Y-m-d');
$from_date   = $_GET['from_date'] ?? date('Y-m-01');
$to_date     = $_GET['to_date'] ?? date('Y-m-d');
$filter_month= $_GET['filter_month'] ?? date('m');
$filter_year = $_GET['filter_year'] ?? date('Y');
$account_type= $_GET['account_type'] ?? 'all';
$employee_id = (int)($_GET['employee_id'] ?? 0);

// تطبيق محددات التاريخ بناءً على نوع التصفية
$where_date_entries = "1=1";
$where_date_att     = "1=1";
$where_date_pr      = "1=1";
$period_label       = "كافة الفترات";

if ($date_filter === 'today') {
    $today = date('Y-m-d');
    $where_date_entries = "e.entry_date = '$today'";
    $where_date_att = "attendance_date = '$today'";
    $where_date_pr = "month_year = '" . date('Y-m') . "'";
    $period_label = "اليوم: $today";
} elseif ($date_filter === 'specific') {
    $s_date = $conn->real_escape_string($specific_date);
    $where_date_entries = "e.entry_date = '$s_date'";
    $where_date_att = "attendance_date = '$s_date'";
    $where_date_pr = "month_year = '" . date('Y-m', strtotime($s_date)) . "'";
    $period_label = "بتاريخ: $s_date";
} elseif ($date_filter === 'range') {
    $fd = $conn->real_escape_string($from_date);
    $td = $conn->real_escape_string($to_date);
    $where_date_entries = "e.entry_date BETWEEN '$fd' AND '$td'";
    $where_date_att = "attendance_date BETWEEN '$fd' AND '$td'";
    $where_date_pr = "month_year BETWEEN '" . date('Y-m', strtotime($fd)) . "' AND '" . date('Y-m', strtotime($td)) . "'";
    $period_label = "من $fd إلى $td";
} elseif ($date_filter === 'month') {
    $ym = sprintf('%04d-%02d', (int)$filter_year, (int)$filter_month);
    $where_date_entries = "DATE_FORMAT(e.entry_date, '%Y-%m') = '$ym'";
    $where_date_att = "DATE_FORMAT(attendance_date, '%Y-%m') = '$ym'";
    $where_date_pr = "month_year = '$ym'";
    $period_label = "شهر: $ym";
} elseif ($date_filter === 'year') {
    $y = sprintf('%04d', (int)$filter_year);
    $where_date_entries = "DATE_FORMAT(e.entry_date, '%Y') = '$y'";
    $where_date_att = "DATE_FORMAT(attendance_date, '%Y') = '$y'";
    $where_date_pr = "month_year LIKE '$y-%'";
    $period_label = "سنة: $y";
}

// تجهيز البيانات بحسب نوع التقرير
$report_title = "التقرير المالي والإداري الشامل";
$headers = [];
$rows = [];

switch ($report_type) {
    case 'revenue':
        $report_title = "تقرير الإيرادات المفصل - $period_label";
        $headers = ['رقم القيد', 'التاريخ', 'كود الحساب', 'اسم الحساب الإيرادي', 'البيان', 'المبلغ (دائن)'];
        $sql = "SELECT e.entry_number, e.entry_date, a.account_code, a.account_name, d.line_description, (d.credit_amount - d.debit_amount) AS amt
                FROM acc_journal_entry_details d
                JOIN acc_accounts a ON d.account_id = a.account_id
                JOIN acc_journal_entries e ON d.entry_id = e.entry_id
                WHERE a.account_type = 'revenue' AND e.status = 'posted' AND $where_date_entries
                ORDER BY e.entry_date DESC";
        $r = $conn->query($sql);
        if ($r) {
            while ($rw = $r->fetch_assoc()) {
                $rows[] = [$rw['entry_number'], $rw['entry_date'], $rw['account_code'], $rw['account_name'], $rw['line_description'], number_format($rw['amt'], 2)];
            }
        }
        break;

    case 'expense':
        $report_title = "تقرير المصروفات والنفقات - $period_label";
        $headers = ['رقم القيد', 'التاريخ', 'كود الحساب', 'اسم حساب المصروف', 'البيان', 'المبلغ (مدين)'];
        $sql = "SELECT e.entry_number, e.entry_date, a.account_code, a.account_name, d.line_description, (d.debit_amount - d.credit_amount) AS amt
                FROM acc_journal_entry_details d
                JOIN acc_accounts a ON d.account_id = a.account_id
                JOIN acc_journal_entries e ON d.entry_id = e.entry_id
                WHERE a.account_type = 'expense' AND e.status = 'posted' AND $where_date_entries
                ORDER BY e.entry_date DESC";
        $r = $conn->query($sql);
        if ($r) {
            while ($rw = $r->fetch_assoc()) {
                $rows[] = [$rw['entry_number'], $rw['entry_date'], $rw['account_code'], $rw['account_name'], $rw['line_description'], number_format($rw['amt'], 2)];
            }
        }
        break;

    case 'journal':
        $report_title = "كشف قيود اليومية العامة (General Ledger) - $period_label";
        $headers = ['رقم القيد', 'التاريخ', 'البيان', 'الحساب', 'المدين', 'الدائن'];
        $sql = "SELECT e.entry_number, e.entry_date, e.description AS main_desc, a.account_code, a.account_name, d.debit_amount, d.credit_amount
                FROM acc_journal_entry_details d
                JOIN acc_accounts a ON d.account_id = a.account_id
                JOIN acc_journal_entries e ON d.entry_id = e.entry_id
                WHERE e.status = 'posted' AND $where_date_entries
                ORDER BY e.entry_date DESC, e.entry_id DESC, d.detail_id ASC";
        $r = $conn->query($sql);
        if ($r) {
            while ($rw = $r->fetch_assoc()) {
                $rows[] = [$rw['entry_number'], $rw['entry_date'], $rw['main_desc'], $rw['account_code'] . ' - ' . $rw['account_name'], number_format($rw['debit_amount'], 2), number_format($rw['credit_amount'], 2)];
            }
        }
        break;

    case 'payroll':
        $report_title = "كشف مسيرات الرواتب والموظفين - $period_label";
        $headers = ['رقم الموظف', 'اسم الموظف', 'المسمى الوظيفي', 'القسم', 'الراتب الأساسي', 'الخصومات', 'المكافآت', 'صافي الراتب', 'الشهر'];
        $where_emp = ($employee_id > 0) ? " AND d.employee_id = $employee_id" : "";
        $sql = "SELECT e.employee_number, e.full_name, e.job_title, e.department, d.basic_salary, d.deduction_amount, d.bonus_amount, d.net_salary, p.month_year
                FROM hr_payroll_details d
                JOIN hr_employees e ON d.employee_id = e.employee_id
                JOIN hr_payroll p ON d.payroll_id = p.payroll_id
                WHERE $where_date_pr $where_emp
                ORDER BY p.month_year DESC, e.department ASC";
        $r = $conn->query($sql);
        if ($r) {
            while ($rw = $r->fetch_assoc()) {
                $rows[] = [$rw['employee_number'], $rw['full_name'], $rw['job_title'], $rw['department'], number_format($rw['basic_salary'], 2), number_format($rw['deduction_amount'], 2), number_format($rw['bonus_amount'], 2), number_format($rw['net_salary'], 2), $rw['month_year']];
            }
        }
        break;

    default: // comprehensive
        $report_title = "التقرير المالي والإداري الشامل - $period_label";
        $headers = ['البند / الحساب', 'النوع', 'إجمالي المدين', 'إجمالي الدائن', 'الصافي'];
        $sql = "SELECT a.account_code, a.account_name, a.account_type,
                       COALESCE(SUM(d.debit_amount), 0) AS total_deb,
                       COALESCE(SUM(d.credit_amount), 0) AS total_crd
                FROM acc_accounts a
                LEFT JOIN (
                    SELECT d.account_id, d.debit_amount, d.credit_amount
                    FROM acc_journal_entry_details d
                    INNER JOIN acc_journal_entries e ON d.entry_id = e.entry_id
                    WHERE e.status = 'posted' AND $where_date_entries
                ) AS d ON a.account_id = d.account_id
                GROUP BY a.account_id
                ORDER BY a.account_code ASC";
        $r = $conn->query($sql);
        if ($r) {
            while ($rw = $r->fetch_assoc()) {
                $deb = (float)$rw['total_deb'];
                $crd = (float)$rw['total_crd'];
                $net = in_array($rw['account_type'], ['asset', 'expense']) ? ($deb - $crd) : ($crd - $deb);
                $rows[] = [$rw['account_code'] . ' - ' . $rw['account_name'], $rw['account_type'], number_format($deb, 2), number_format($crd, 2), number_format($net, 2)];
            }
        }
        break;
}

// 1. تصدير CSV مع BOM
if ($format === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="report_' . $report_type . '_' . date('Ymd_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    // إرسال UTF-8 BOM لضمان قراءة ملفات الإكسل للغة العربية بدون أي تشويه
    echo "\xEF\xBB\xBF";
    $output = fopen('php://output', 'w');
    fputcsv($output, [$report_title]);
    fputcsv($output, ['تاريخ الإنشاء: ' . date('Y-m-d H:i')]);
    fputcsv($output, []);
    fputcsv($output, $headers);
    foreach ($rows as $row) {
        $safe_row = array_map(static function ($value) {
            $value = (string)$value;
            $trimmed = ltrim($value, " \t\r\n");
            if (!is_numeric($trimmed) && preg_match('/^[=+@\-\t\r\n]/', $trimmed)) {
                return "'" . $value;
            }
            return $value;
        }, $row);
        fputcsv($output, $safe_row);
    }
    fclose($output);
    exit;
}

// 2. تصدير Excel بصيغة HTML متوافقة مع XLS
if ($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="report_' . $report_type . '_' . date('Ymd_His') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF";
    ?>
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
    <head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Arial; direction: rtl; }
        table { border-collapse: collapse; width: 100%; direction: rtl; }
        th { background: #0072ff; color: #ffffff; border: 1px solid #ccc; padding: 10px; font-weight: bold; }
        td { border: 1px solid #ccc; padding: 8px; text-align: center; }
        .title { font-size: 18px; font-weight: bold; color: #0f172a; margin-bottom: 10px; }
    </style>
    </head>
    <body dir="rtl">
        <div class="title"><?= htmlspecialchars($report_title, ENT_QUOTES, 'UTF-8') ?></div>
        <p>تاريخ الاستخراج: <?= date('Y-m-d H:i') ?></p>
        <table>
            <thead>
                <tr>
                    <?php foreach ($headers as $h): ?>
                        <th><?= htmlspecialchars($h, ENT_QUOTES, 'UTF-8') ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <?php foreach ($r as $c): ?>
                            <td><?= htmlspecialchars((string)$c, ENT_QUOTES, 'UTF-8') ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </body>
    </html>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EXPORT CENTER - مركز تصدير التقارير | SeaWork</title>
    <style>
        :root {
            --bg-dark: #0b1329;
            --card-dark: #13223f;
            --accent: #00c6ff;
            --accent-glow: rgba(0, 198, 255, 0.4);
            --text-light: #f1f5f9;
            --text-muted: #94a3b8;
            --border: rgba(255, 255, 255, 0.12);
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #0b1329;
            color: #f1f5f9;
            margin: 0;
            padding: 20px;
            direction: rtl;
        }
        .export-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 25px;
        }
        .export-title {
            font-size: 26px;
            font-weight: 800;
            color: #00c6ff;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }
        .filter-card {
            background: #13223f;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: flex-end;
        }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 600;
            color: #cbd5e1;
        }
        .form-control {
            width: 100%;
            padding: 10px 14px;
            border-radius: 8px;
            border: 1px solid rgba(0, 198, 255, 0.3);
            background: #091022;
            color: #fff;
            font-family: inherit;
            font-size: 14px;
            box-sizing: border-box;
            outline: none;
        }
        .form-control:focus {
            border-color: #00c6ff;
            box-shadow: 0 0 10px var(--accent-glow);
        }
        .btn-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 8px;
            border: none;
            font-family: inherit;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s ease;
        }
        .btn-primary { background: linear-gradient(135deg, #00c6ff, #0072ff); color: #fff; }
        .btn-success { background: linear-gradient(135deg, #10b981, #059669); color: #fff; }
        .btn-excel { background: linear-gradient(135deg, #107c41, #185a30); color: #fff; }
        .btn-pdf { background: linear-gradient(135deg, #ef4444, #b91c1c); color: #fff; }
        .btn-outline { background: transparent; border: 1px solid #4db8ff; color: #4db8ff; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 4px 15px rgba(0,0,0,0.4); }

        .table-card {
            background: #13223f;
            border: 1px solid var(--border);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .table-responsive {
            overflow-x: auto;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            text-align: right;
            font-size: 14px;
        }
        .data-table th {
            background: #1b2e54;
            color: #00c6ff;
            padding: 14px 18px;
            font-weight: 700;
            border-bottom: 2px solid rgba(0, 198, 255, 0.4);
            white-space: nowrap;
        }
        .data-table td {
            padding: 12px 18px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            color: #e2e8f0;
        }
        .data-table tr:hover {
            background: rgba(0, 198, 255, 0.05);
        }

        /* تنسيقات الطباعة إلى PDF */
        @media print {
            body { background: #fff !important; color: #000 !important; padding: 0 !important; }
            .filter-card, .btn-group, .export-header a { display: none !important; }
            .export-title { color: #000 !important; }
            .table-card { border: none !important; box-shadow: none !important; }
            .data-table th { background: #f1f5f9 !important; color: #000 !important; border-bottom: 2px solid #000 !important; }
            .data-table td { color: #000 !important; border-bottom: 1px solid #ddd !important; }
        }
    </style>
</head>
<body>

    <div class="export-header">
        <div>
            <h1 class="export-title">📊 EXPORT CENTER - مركز التقارير</h1>
            <p style="margin: 5px 0 0; color: var(--text-muted); font-size: 14px;">استخراج وتصدير التقارير المحاسبية والإدارية بصيغ PDF و Excel و CSV</p>
        </div>
        <div class="btn-group">
            <a href="/manger.php" class="btn btn-outline">⬅️ عودة للوحة المدير</a>
            <button onclick="window.print()" class="btn btn-pdf">🖨️ طباعة / حفظ كـ PDF</button>
            <a href="?<?= http_build_query(array_merge($_GET, ['format' => 'excel'])) ?>" class="btn btn-excel">📗 تصدير Excel متوافق (.xls)</a>
            <a href="?<?= http_build_query(array_merge($_GET, ['format' => 'csv'])) ?>" class="btn btn-success">📄 تصدير CSV</a>
        </div>
    </div>

    <!-- بطاقة معايير التصفية والفلترة الشاملة -->
    <div class="filter-card">
        <form method="GET" action="export_center.php">
            <div class="filter-grid">
                
                <div class="form-group">
                    <label>نوع التقرير المطلوب</label>
                    <select name="report_type" class="form-control" onchange="this.form.submit()">
                        <option value="comprehensive" <?= ($report_type === 'comprehensive') ? 'selected' : '' ?>>📊 تقرير مالي شامل (ميزان مراجعة)</option>
                        <option value="revenue" <?= ($report_type === 'revenue') ? 'selected' : '' ?>>💰 تقرير الإيرادات</option>
                        <option value="expense" <?= ($report_type === 'expense') ? 'selected' : '' ?>>💸 تقرير المصروفات والنفقات</option>
                        <option value="journal" <?= ($report_type === 'journal') ? 'selected' : '' ?>>📖 كشف قيود اليومية العامة</option>
                        <option value="payroll" <?= ($report_type === 'payroll') ? 'selected' : '' ?>>👥 تقرير مسيرات الرواتب والموظفين</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>النطاق الزمني والتاريخ</label>
                    <select name="date_filter" id="dateFilterSelect" class="form-control" onchange="toggleDateInputs(this.value)">
                        <option value="all" <?= ($date_filter === 'all') ? 'selected' : '' ?>>كل الفترات (بدون تقييد)</option>
                        <option value="today" <?= ($date_filter === 'today') ? 'selected' : '' ?>>تقرير اليوم فقط</option>
                        <option value="specific" <?= ($date_filter === 'specific') ? 'selected' : '' ?>>تاريخ محدد</option>
                        <option value="range" <?= ($date_filter === 'range') ? 'selected' : '' ?>>فترة زمنية (من - إلى)</option>
                        <option value="month" <?= ($date_filter === 'month') ? 'selected' : '' ?>>تقرير شهري</option>
                        <option value="year" <?= ($date_filter === 'year') ? 'selected' : '' ?>>تقرير سنوي</option>
                    </select>
                </div>

                <div class="form-group" id="specificDateBox" style="display: <?= ($date_filter === 'specific') ? 'block' : 'none' ?>;">
                    <label>التاريخ المحدد</label>
                    <input type="date" name="specific_date" class="form-control" value="<?= htmlspecialchars($specific_date, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group" id="rangeDateBox1" style="display: <?= ($date_filter === 'range') ? 'block' : 'none' ?>;">
                    <label>من تاريخ</label>
                    <input type="date" name="from_date" class="form-control" value="<?= htmlspecialchars($from_date, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group" id="rangeDateBox2" style="display: <?= ($date_filter === 'range') ? 'block' : 'none' ?>;">
                    <label>إلى تاريخ</label>
                    <input type="date" name="to_date" class="form-control" value="<?= htmlspecialchars($to_date, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group" id="monthBox" style="display: <?= ($date_filter === 'month') ? 'block' : 'none' ?>;">
                    <label>الشهر والسنة</label>
                    <div style="display: flex; gap: 6px;">
                        <input type="number" name="filter_month" min="1" max="12" class="form-control" value="<?= htmlspecialchars($filter_month, ENT_QUOTES, 'UTF-8') ?>" placeholder="الشهر">
                        <input type="number" name="filter_year" min="2020" max="2035" class="form-control" value="<?= htmlspecialchars($filter_year, ENT_QUOTES, 'UTF-8') ?>" placeholder="السنة">
                    </div>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">🔍 تطبيق الفلترة وعرض التقرير</button>
                </div>

            </div>
        </form>
    </div>

    <!-- جدول عرض التقرير -->
    <div class="table-card">
        <div style="padding: 16px 20px; background: rgba(0, 198, 255, 0.08); border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 17px; color: #00c6ff;">📑 <?= htmlspecialchars($report_title, ENT_QUOTES, 'UTF-8') ?></h3>
            <span style="font-size: 13px; color: var(--text-muted);">إجمالي السجلات: <b><?= count($rows) ?></b></span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <?php foreach ($headers as $h): ?>
                            <th><?= htmlspecialchars($h, ENT_QUOTES, 'UTF-8') ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="<?= count($headers) ?>" style="text-align: center; padding: 30px; color: #94a3b8;">
                                📭 لا توجد بيانات مسجلة في هذا التقرير تطابق خيارات التصفية المحددة.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <?php foreach ($r as $c): ?>
                                    <td><?= htmlspecialchars((string)$c, ENT_QUOTES, 'UTF-8') ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    function toggleDateInputs(val) {
        document.getElementById('specificDateBox').style.display = (val === 'specific') ? 'block' : 'none';
        document.getElementById('rangeDateBox1').style.display = (val === 'range') ? 'block' : 'none';
        document.getElementById('rangeDateBox2').style.display = (val === 'range') ? 'block' : 'none';
        document.getElementById('monthBox').style.display = (val === 'month' || val === 'year') ? 'block' : 'none';
    }
    </script>

</body>
</html>
