<?php
/**
 * HUMAN RESOURCE MANAGEMENT SYSTEM - CORE MODULE
 * وحدة الموارد البشرية وإدارة الموظفين والرواتب - منصة SeaWork
 * تتضمن محرك احتساب الرواتب والربط المحاسبي التلقائي
 */

require_once __DIR__ . '/accounting_module.php';

class HRModule {

    /**
     * جلب ملخص وإحصائيات الموارد البشرية
     */
    public static function getHRSummary($conn, $today = null) {
        if (!$today) $today = date('Y-m-d');
        $current_month = date('Y-m', strtotime($today));

        $summary = [
            'total_employees'   => 0,
            'active_employees'  => 0,
            'present_today'     => 0,
            'absent_today'      => 0,
            'late_today'        => 0,
            'on_leave_today'    => 0,
            'total_payroll_last'=> 0.00,
            'today_date'        => $today
        ];

        // عدد الموظفين الإجمالي والنشطين
        $r = $conn->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) AS active_cnt FROM hr_employees");
        if ($r && $row = $r->fetch_assoc()) {
            $summary['total_employees'] = (int)$row['total'];
            $summary['active_employees'] = (int)$row['active_cnt'];
        }

        // حضور اليوم
        $att_sql = "SELECT status, COUNT(*) AS cnt FROM hr_attendance WHERE attendance_date = '$today' GROUP BY status";
        $r = $conn->query($att_sql);
        if ($r) {
            while ($row = $r->fetch_assoc()) {
                if ($row['status'] === 'present') $summary['present_today'] = (int)$row['cnt'];
                elseif ($row['status'] === 'absent') $summary['absent_today'] = (int)$row['cnt'];
                elseif ($row['status'] === 'late') $summary['late_today'] = (int)$row['cnt'];
                elseif (in_array($row['status'], ['paid_leave', 'unpaid_leave'])) $summary['on_leave_today'] += (int)$row['cnt'];
            }
        }

        // آخر مسير رواتب
        $r = $conn->query("SELECT total_net FROM hr_payroll ORDER BY month_year DESC LIMIT 1");
        if ($r && $row = $r->fetch_assoc()) {
            $summary['total_payroll_last'] = (float)$row['total_net'];
        }

        return $summary;
    }

    /**
     * جلب قائمة الموظفين
     */
    public static function getEmployees($conn, $status = null) {
        $where = $status ? "WHERE status = '" . $conn->real_escape_string($status) . "'" : "";
        $res = $conn->query("SELECT * FROM hr_employees $where ORDER BY employee_id DESC");
        $list = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $list[] = $row;
            }
            $res->free();
        }
        return $list;
    }

    /**
     * إضافة موظف جديد
     */
    public static function addEmployee($conn, array $data, $doc_file = null) {
        $full_name = trim($data['full_name'] ?? '');
        $job_title = trim($data['job_title'] ?? '');
        $department = trim($data['department'] ?? 'الإدارة العامة');
        $basic_salary = round((float)($data['basic_salary'] ?? 0), 2);
        $hire_date = !empty($data['hire_date']) ? $data['hire_date'] : date('Y-m-d');
        $phone = trim($data['phone'] ?? '');
        $email = trim($data['email'] ?? '');
        $work_system = in_array($data['work_system'] ?? '', ['full_time', 'part_time', 'shift', 'remote']) ? $data['work_system'] : 'full_time';
        $working_days = (int)($data['working_days_per_month'] ?? 30);
        if ($working_days <= 0) $working_days = 30;
        $status = in_array($data['status'] ?? '', ['active', 'on_leave', 'terminated']) ? $data['status'] : 'active';
        $notes = trim($data['notes'] ?? '');

        if (empty($full_name) || empty($job_title) || $basic_salary <= 0) {
            return ['success' => false, 'error' => 'يرجى إدخال اسم الموظف، المسمى الوظيفي، والراتب الأساسي بشكل صحيح.'];
        }

        // توليد رقم موظف تسلسلي فريد إن لم يكن مدخلاً
        $emp_num = trim($data['employee_number'] ?? '');
        if (empty($emp_num)) {
            $r = $conn->query("SELECT employee_id FROM hr_employees ORDER BY employee_id DESC LIMIT 1");
            $last_id = ($r && $row = $r->fetch_assoc()) ? (int)$row['employee_id'] + 1 : 1;
            $emp_num = 'EMP-' . str_pad($last_id, 4, '0', STR_PAD_LEFT);
        }

        // رفع المستند أو السيرة الذاتية إن وجدت
        $doc_path = null;
        if ($doc_file && isset($doc_file['tmp_name']) && $doc_file['error'] === UPLOAD_ERR_OK) {
            $dir = __DIR__ . '/../uploads/employees/';
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $ext = strtolower(pathinfo($doc_file['name'], PATHINFO_EXTENSION));
            $allowed = ['pdf', 'doc', 'docx', 'jpg', 'png'];
            if (in_array($ext, $allowed, true)) {
                $saved_name = 'emp_' . time() . '_' . rand(100, 999) . '.' . $ext;
                if (move_uploaded_file($doc_file['tmp_name'], $dir . $saved_name)) {
                    $doc_path = 'uploads/employees/' . $saved_name;
                }
            }
        }

        $stmt = $conn->prepare("INSERT INTO hr_employees (employee_number, full_name, phone, email, job_title, department, hire_date, basic_salary, work_system, working_days_per_month, status, notes, document_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssssssdsssss', $emp_num, $full_name, $phone, $email, $job_title, $department, $hire_date, $basic_salary, $work_system, $working_days, $status, $notes, $doc_path);
        
        if ($stmt->execute()) {
            $new_id = $conn->insert_id;
            $stmt->close();
            AccountingModule::logAudit($conn, $_SESSION['admin_id'] ?? null, 'add_employee', "تمت إضافة الموظف: $full_name ($emp_num)");
            return ['success' => true, 'employee_id' => $new_id, 'employee_number' => $emp_num];
        } else {
            $err = $stmt->error;
            $stmt->close();
            return ['success' => false, 'error' => 'تعذر حفظ الموظف: ' . $err];
        }
    }

    /**
     * تحديث بيانات موظف
     */
    public static function updateEmployee($conn, $employee_id, array $data) {
        $employee_id = (int)$employee_id;
        $full_name = trim($data['full_name'] ?? '');
        $job_title = trim($data['job_title'] ?? '');
        $department = trim($data['department'] ?? 'الإدارة العامة');
        $basic_salary = round((float)($data['basic_salary'] ?? 0), 2);
        $phone = trim($data['phone'] ?? '');
        $email = trim($data['email'] ?? '');
        $work_system = in_array($data['work_system'] ?? '', ['full_time', 'part_time', 'shift', 'remote']) ? $data['work_system'] : 'full_time';
        $working_days = (int)($data['working_days_per_month'] ?? 30);
        $status = in_array($data['status'] ?? '', ['active', 'on_leave', 'terminated']) ? $data['status'] : 'active';
        $notes = trim($data['notes'] ?? '');

        if ($employee_id <= 0 || empty($full_name) || $basic_salary <= 0) {
            return ['success' => false, 'error' => 'بيانات الموظف غير مكتملة.'];
        }

        $stmt = $conn->prepare("UPDATE hr_employees SET full_name=?, phone=?, email=?, job_title=?, department=?, basic_salary=?, work_system=?, working_days_per_month=?, status=?, notes=? WHERE employee_id=? LIMIT 1");
        $stmt->bind_param('sssssdssssi', $full_name, $phone, $email, $job_title, $department, $basic_salary, $work_system, $working_days, $status, $notes, $employee_id);
        if ($stmt->execute()) {
            $stmt->close();
            AccountingModule::logAudit($conn, $_SESSION['admin_id'] ?? null, 'update_employee', "تم تحديث بيانات الموظف ID: $employee_id");
            return ['success' => true];
        } else {
            $err = $stmt->error;
            $stmt->close();
            return ['success' => false, 'error' => 'تعذر تحديث الموظف: ' . $err];
        }
    }

    /**
     * تسجيل الحضور والغياب اليومي مع فحص منع التكرار
     * الحالات: 'present', 'absent', 'paid_leave', 'unpaid_leave', 'late', 'half_day'
     */
    public static function recordAttendance($conn, $employee_id, $attendance_date, $status, $time_in = null, $time_out = null, $delay_minutes = 0, $notes = '', $admin_id = null) {
        $employee_id = (int)$employee_id;
        $attendance_date = !empty($attendance_date) ? $attendance_date : date('Y-m-d');
        $valid_statuses = ['present', 'absent', 'paid_leave', 'unpaid_leave', 'late', 'half_day'];

        if ($employee_id <= 0 || !in_array($status, $valid_statuses, true)) {
            return ['success' => false, 'error' => 'بيانات الحضور غير صحيحة أو حالة الحضور غير معتمدة.'];
        }

        // فحص منع التكرار لنفس الموظف في نفس اليوم
        $chk = $conn->prepare("SELECT attendance_id FROM hr_attendance WHERE employee_id = ? AND attendance_date = ? LIMIT 1");
        $chk->bind_param('is', $employee_id, $attendance_date);
        $chk->execute();
        $chk->store_result();
        $exists = ($chk->num_rows > 0);
        $chk->close();

        if ($exists) {
            // تحديث السجل القائم بدلاً من التكرار غير القانوني
            $upd = $conn->prepare("UPDATE hr_attendance SET status = ?, time_in = ?, time_out = ?, delay_minutes = ?, notes = ?, is_approved = 1 WHERE employee_id = ? AND attendance_date = ?");
            $upd->bind_param('sssisis', $status, $time_in, $time_out, $delay_minutes, $notes, $employee_id, $attendance_date);
            if ($upd->execute()) {
                $upd->close();
                return ['success' => true, 'action' => 'updated', 'message' => 'تم تحديث حالة حضور الموظف لهذا اليوم بنجاح.'];
            } else {
                $err = $upd->error;
                $upd->close();
                return ['success' => false, 'error' => 'تعذر تحديث الحضور: ' . $err];
            }
        }

        // إدراج سجل جديد
        $stmt = $conn->prepare("INSERT INTO hr_attendance (employee_id, attendance_date, status, time_in, time_out, delay_minutes, recorded_by_type, is_approved, notes) VALUES (?, ?, ?, ?, ?, ?, 'admin', 1, ?)");
        $stmt->bind_param('issssis', $employee_id, $attendance_date, $status, $time_in, $time_out, $delay_minutes, $notes);
        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'action' => 'inserted', 'message' => 'تم تسجيل حضور الموظف بنجاح.'];
        } else {
            $err = $stmt->error;
            $stmt->close();
            return ['success' => false, 'error' => 'تعذر تسجيل الحضور: ' . $err];
        }
    }

    /**
     * جلب كشف الحضور اليومي لجميع الموظفين
     */
    public static function getDailyAttendanceSheet($conn, $date) {
        $safe_date = $conn->real_escape_string($date);
        $sql = "SELECT e.employee_id, e.employee_number, e.full_name, e.job_title, e.department,
                       a.attendance_id, a.attendance_date, a.status, a.time_in, a.time_out, a.delay_minutes, a.notes, a.is_approved
                FROM hr_employees e
                LEFT JOIN hr_attendance a ON e.employee_id = a.employee_id AND a.attendance_date = '$safe_date'
                WHERE e.status = 'active'
                ORDER BY e.department ASC, e.full_name ASC";
        $res = $conn->query($sql);
        $sheet = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $sheet[] = $row;
            }
            $res->free();
        }
        return $sheet;
    }

    /**
     * محرك احتساب الرواتب Salary Calculation Engine
     * الأجر اليومي = الراتب الأساسي ÷ عدد أيام العمل المعتمدة
     * صافي المستحق = الراتب الأساسي - خصومات (غياب + تأخير + إجازات غير مدفوعة) + مكافآت
     */
    public static function calculateEmployeeSalaryDetails($conn, $employee_id, $month_year) {
        $employee_id = (int)$employee_id;
        $emp_res = $conn->query("SELECT * FROM hr_employees WHERE employee_id = $employee_id LIMIT 1");
        if (!$emp_res || !($emp = $emp_res->fetch_assoc())) {
            return null;
        }

        // جلب سياسة الرواتب
        $pol_res = $conn->query("SELECT * FROM hr_salary_policies LIMIT 1");
        $policy = ($pol_res && $p = $pol_res->fetch_assoc()) ? $p : [
            'absent_deduction_days' => 1.0,
            'late_penalty_hourly_rate' => 1.0,
            'overtime_multiplier' => 1.5
        ];

        $basic_salary = (float)$emp['basic_salary'];
        $working_days_month = (int)$emp['working_days_per_month'];
        if ($working_days_month <= 0) $working_days_month = 30;

        // الأجر اليومي
        $daily_rate = round($basic_salary / $working_days_month, 2);
        // الأجر بالساعة (بافتراض 8 ساعات يوم عمل)
        $hourly_rate = round($daily_rate / 8, 2);

        // إحصائيات حضور الموظف للشهر المحدد
        $safe_my = $conn->real_escape_string($month_year);
        $att_res = $conn->query("SELECT status, COUNT(*) AS cnt, SUM(delay_minutes) AS total_delay 
                                 FROM hr_attendance 
                                 WHERE employee_id = $employee_id AND DATE_FORMAT(attendance_date, '%Y-%m') = '$safe_my' 
                                 GROUP BY status");
        
        $present_days = 0;
        $absent_days = 0;
        $unpaid_leave_days = 0;
        $paid_leave_days = 0;
        $half_days = 0;
        $late_days = 0;
        $total_late_minutes = 0;

        if ($att_res) {
            while ($row = $att_res->fetch_assoc()) {
                $st = $row['status'];
                $c = (int)$row['cnt'];
                if ($st === 'present') $present_days += $c;
                elseif ($st === 'absent') $absent_days += $c;
                elseif ($st === 'unpaid_leave') $unpaid_leave_days += $c;
                elseif ($st === 'paid_leave') $paid_leave_days += $c;
                elseif ($st === 'late') { $late_days += $c; $total_late_minutes += (int)$row['total_delay']; }
                elseif ($st === 'half_day') $half_days += $c;
            }
        }

        // حساب الخصومات
        // 1. خصم الغياب = أيام الغياب * الأجر اليومي * معامل الخصم
        $absent_multiplier = (float)$policy['absent_deduction_days'];
        $absent_deduction = round($absent_days * $daily_rate * $absent_multiplier, 2);

        // 2. خصم الإجازة غير المدفوعة = أيام * الأجر اليومي
        $unpaid_leave_deduction = round($unpaid_leave_days * $daily_rate, 2);

        // 3. خصم نصف الدوام = نصف الأجر اليومي
        $half_day_deduction = round($half_days * ($daily_rate / 2), 2);

        // 4. خصم التأخير = (دقائق التأخير / 60) * أجر الساعة * المعامل
        $late_multiplier = (float)$policy['late_penalty_hourly_rate'];
        $late_hours = $total_late_minutes / 60.0;
        $late_deduction = round($late_hours * $hourly_rate * $late_multiplier, 2);

        $total_deductions = $absent_deduction + $unpaid_leave_deduction + $half_day_deduction + $late_deduction;

        // المكافآت والبدلات الافتراضية
        $bonuses = 0.00;
        $allowances = 0.00;

        // صافي الراتب المستحق
        $net_salary = max(0.00, round($basic_salary - $total_deductions + $bonuses + $allowances, 2));

        return [
            'employee_id'            => $employee_id,
            'employee_number'        => $emp['employee_number'],
            'full_name'              => $emp['full_name'],
            'job_title'              => $emp['job_title'],
            'department'             => $emp['department'],
            'basic_salary'           => $basic_salary,
            'daily_rate'             => $daily_rate,
            'working_days_month'     => $working_days_month,
            'present_days'           => $present_days,
            'absent_days'            => $absent_days,
            'unpaid_leave_days'      => $unpaid_leave_days,
            'paid_leave_days'        => $paid_leave_days,
            'half_days'              => $half_days,
            'late_minutes'           => $total_late_minutes,
            'absent_deduction'       => $absent_deduction,
            'late_deduction'         => $late_deduction,
            'deduction_amount'       => $total_deductions,
            'bonus_amount'           => $bonuses,
            'allowances'             => $allowances,
            'net_salary'             => $net_salary
        ];
    }

    /**
     * توليد / تحديث مسير الرواتب الشهري لجميع الموظفين النشطين
     */
    public static function generatePayrollBatch($conn, $month_year, $admin_id = null) {
        $safe_my = $conn->real_escape_string($month_year);

        // فحص إن كان مسير هذا الشهر معتمد مسبقاً
        $chk = $conn->query("SELECT payroll_id, status FROM hr_payroll WHERE month_year = '$safe_my' LIMIT 1");
        if ($chk && $row = $chk->fetch_assoc()) {
            if ($row['status'] === 'approved' || $row['status'] === 'paid') {
                return [
                    'success' => false,
                    'error' => "مسير رواتب شهر ($month_year) معتمد ومصروف مسبقاً! يمنع النظام صرف أو تكرار مسير معتمد حفاظاً على النزاهة المالية."
                ];
            }
            $payroll_id = (int)$row['payroll_id'];
            // حذف التفاصيل السابقة للتجديد
            $conn->query("DELETE FROM hr_payroll_details WHERE payroll_id = $payroll_id");
        } else {
            // إدراج رأس المسير
            $conn->query("INSERT INTO hr_payroll (month_year, status) VALUES ('$safe_my', 'draft')");
            $payroll_id = $conn->insert_id;
        }

        // جلب جميع الموظفين النشطين
        $active_emps = self::getEmployees($conn, 'active');
        if (empty($active_emps)) {
            return ['success' => false, 'error' => 'لا يوجد موظفون نشطون لاحتساب الرواتب.'];
        }

        $total_gross = 0.00;
        $total_deductions = 0.00;
        $total_bonuses = 0.00;
        $total_net = 0.00;

        $det_stmt = $conn->prepare("INSERT INTO hr_payroll_details (payroll_id, employee_id, basic_salary, daily_rate, working_days_month, present_days, absent_days, late_minutes, deduction_amount, bonus_amount, allowances, net_salary, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");

        foreach ($active_emps as $emp) {
            $calc = self::calculateEmployeeSalaryDetails($conn, $emp['employee_id'], $month_year);
            if (!$calc) continue;

            $total_gross += $calc['basic_salary'];
            $total_deductions += $calc['deduction_amount'];
            $total_bonuses += $calc['bonus_amount'] + $calc['allowances'];
            $total_net += $calc['net_salary'];

            $det_stmt->bind_param('iidddiiidddd', 
                $payroll_id, 
                $calc['employee_id'], 
                $calc['basic_salary'], 
                $calc['daily_rate'], 
                $calc['working_days_month'], 
                $calc['present_days'], 
                $calc['absent_days'], 
                $calc['late_minutes'], 
                $calc['deduction_amount'], 
                $calc['bonus_amount'], 
                $calc['allowances'], 
                $calc['net_salary']
            );
            $det_stmt->execute();
        }
        $det_stmt->close();

        // تحديث إجماليات رأس المسير
        $upd = $conn->prepare("UPDATE hr_payroll SET total_gross = ?, total_deductions = ?, total_bonuses = ?, total_net = ? WHERE payroll_id = ?");
        $upd->bind_param('ddddi', $total_gross, $total_deductions, $total_bonuses, $total_net, $payroll_id);
        $upd->execute();
        $upd->close();

        return [
            'success'          => true,
            'payroll_id'       => $payroll_id,
            'month_year'       => $month_year,
            'total_gross'      => $total_gross,
            'total_deductions' => $total_deductions,
            'total_net'        => $total_net,
            'employees_count'  => count($active_emps)
        ];
    }

    /**
     * اعتماد مسير الرواتب + الربط المحاسبي التلقائي (AUTOMATIC INTEGRATION)
     * عند الاعتماد: ينشئ قيداً مزدوجاً متوازناً في نظام الحسابات فوراً
     */
    public static function approvePayroll($conn, $payroll_id, $admin_id = null) {
        $payroll_id = (int)$payroll_id;
        $pr_res = $conn->query("SELECT * FROM hr_payroll WHERE payroll_id = $payroll_id LIMIT 1");
        if (!$pr_res || !($pr = $pr_res->fetch_assoc())) {
            return ['success' => false, 'error' => 'مسير الرواتب غير موجود.'];
        }

        if ($pr['status'] === 'approved' || $pr['status'] === 'paid') {
            return ['success' => false, 'error' => 'تم اعتماد هذا المسير وصرفه مسبقاً!'];
        }

        $gross = (float)$pr['total_gross'];
        $net = (float)$pr['total_net'];
        $deductions = (float)$pr['total_deductions'];
        $month_year = $pr['month_year'];

        // جلب معرفات الحسابات المحاسبية من دليل الحسابات
        // 5010: مصروفات الرواتب والأجور (Expense)
        // 2010: مستحقات الرواتب والأجور (Liability)
        // 5040: استقطاعات وخصومات العاملين / مصروفات عمومية دائنة
        $acc_salary_expense_id = 0;
        $acc_salary_payable_id = 0;
        $acc_deductions_id     = 0;

        $r = $conn->query("SELECT account_id, account_code FROM acc_accounts WHERE account_code IN ('5010', '2010', '5040')");
        if ($r) {
            while ($row = $r->fetch_assoc()) {
                if ($row['account_code'] === '5010') $acc_salary_expense_id = (int)$row['account_id'];
                if ($row['account_code'] === '2010') $acc_salary_payable_id = (int)$row['account_id'];
                if ($row['account_code'] === '5040') $acc_deductions_id = (int)$row['account_id'];
            }
        }

        if ($acc_salary_expense_id <= 0 || $acc_salary_payable_id <= 0) {
            return ['success' => false, 'error' => 'تعذر إيجاد حسابات الرواتب (5010 و 2010) في دليل الحسابات. يرجى التحقق من دليل الحسابات أولاً.'];
        }

        // بناء أطراف القيد المزدوج المتوازن:
        // مدين: مصروفات الرواتب والأجور بإجمالي الاستحقاق $gross
        // دائن: مستحقات الرواتب بصافي الراتب $net
        // دائن: استقطاعات وخصومات العاملين بـ $deductions
        // التحقق الحسابي: gross == net + deductions (100% متوازن!)
        $lines = [];
        $lines[] = [
            'account_id' => $acc_salary_expense_id,
            'debit'      => $gross,
            'credit'     => 0.00,
            'desc'       => "إجمالي استحقاقات رواتب موظفي المنصة لشهر $month_year"
        ];
        $lines[] = [
            'account_id' => $acc_salary_payable_id,
            'debit'      => 0.00,
            'credit'     => $net,
            'desc'       => "صافي الرواتب المستحقة للصرف لموظفي المنصة لشهر $month_year"
        ];
        if ($deductions > 0 && $acc_deductions_id > 0) {
            $lines[] = [
                'account_id' => $acc_deductions_id,
                'debit'      => 0.00,
                'credit'     => $deductions,
                'desc'       => "إجمالي استقطاعات وخصومات الغياب والتأخير لشهر $month_year"
            ];
        }

        // إنشاء القيد المزدوج في نظام الحسابات
        $journal_res = AccountingModule::createJournalEntry(
            $conn,
            date('Y-m-d'),
            "قيد إثبات استحقاق مسير رواتب موظفي المنصة لشهر ($month_year) المعتمد",
            $lines,
            'payroll',
            $payroll_id,
            $admin_id
        );

        if (!$journal_res['success']) {
            return ['success' => false, 'error' => 'فشل الترحيل المحاسبي التلقائي للرواتب: ' . $journal_res['error']];
        }

        $entry_id = $journal_res['entry_id'];
        $entry_number = $journal_res['entry_number'];

        // تحديث حالة المسير إلى معتمد وربطه برقم القيد المحاسبي
        $today = date('Y-m-d');
        $upd = $conn->prepare("UPDATE hr_payroll SET status = 'approved', approved_by = ?, journal_entry_id = ?, payment_date = ? WHERE payroll_id = ?");
        $upd->bind_param('iisi', $admin_id, $entry_id, $today, $payroll_id);
        $upd->execute();
        $upd->close();

        // تحديث حالة التفاصيل إلى مدفوعة
        $conn->query("UPDATE hr_payroll_details SET payment_status = 'paid' WHERE payroll_id = $payroll_id");

        AccountingModule::logAudit($conn, $admin_id, 'approve_payroll', "تم اعتماد مسير رواتب شهر $month_year وإنشاء القيد المحاسبي $entry_number");

        return [
            'success'      => true,
            'message'      => "تم اعتماد مسير الرواتب لشهر ($month_year) بنجاح، وتوليد القيد المحاسبي المزدوج المتوازن رقم ($entry_number) آلياً.",
            'entry_number' => $entry_number,
            'payroll_id'   => $payroll_id
        ];
    }

    /**
     * جلب كشوف الرواتب لشهر معين
     */
    public static function getPayrollDetails($conn, $payroll_id) {
        $payroll_id = (int)$payroll_id;
        $sql = "SELECT d.*, e.employee_number, e.full_name, e.job_title, e.department, e.phone, e.email
                FROM hr_payroll_details d
                JOIN hr_employees e ON d.employee_id = e.employee_id
                WHERE d.payroll_id = $payroll_id
                ORDER BY e.department ASC, e.full_name ASC";
        $res = $conn->query($sql);
        $details = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $details[] = $row;
            }
            $res->free();
        }
        return $details;
    }
}
