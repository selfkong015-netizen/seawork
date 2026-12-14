<?php
/**
 * ACCOUNTING MANAGEMENT SYSTEM - CORE MODULE
 * وحدة الحسابات والمحاسبة المالية المتطورة - منصة SeaWork
 * تعتمد على نظام القيد المزدوج Double-Entry Accounting
 */

if (!defined('SEAWORK_CORE')) {
    define('SEAWORK_CORE', true);
}

class AccountingModule {

    /**
     * جلب ملخص لوحة المعلومات المالية
     */
    public static function getDashboardSummary($conn, $selected_month = null) {
        if (!$selected_month) {
            $selected_month = date('Y-m');
        }

        $summary = [
            'total_revenue' => 0.00,
            'total_expense' => 0.00,
            'net_profit'    => 0.00,
            'total_entries' => 0,
            'month_entries' => 0,
            'current_month' => $selected_month,
            'assets_total'  => 0.00,
            'liabilities_total' => 0.00,
            'monthly_trend' => []
        ];

        // 1. حساب إجمالي الإيرادات (Accounts of type 'revenue')
        $rev_sql = "SELECT COALESCE(SUM(d.credit_amount - d.debit_amount), 0) AS rev_total
                    FROM acc_journal_entry_details d
                    JOIN acc_accounts a ON d.account_id = a.account_id
                    JOIN acc_journal_entries e ON d.entry_id = e.entry_id
                    WHERE a.account_type = 'revenue' AND e.status = 'posted'";
        $r = $conn->query($rev_sql);
        if ($r && $row = $r->fetch_assoc()) {
            $summary['total_revenue'] = (float)$row['rev_total'];
        }

        // 2. حساب إجمالي المصروفات (Accounts of type 'expense')
        $exp_sql = "SELECT COALESCE(SUM(d.debit_amount - d.credit_amount), 0) AS exp_total
                    FROM acc_journal_entry_details d
                    JOIN acc_accounts a ON d.account_id = a.account_id
                    JOIN acc_journal_entries e ON d.entry_id = e.entry_id
                    WHERE a.account_type = 'expense' AND e.status = 'posted'";
        $r = $conn->query($exp_sql);
        if ($r && $row = $r->fetch_assoc()) {
            $summary['total_expense'] = (float)$row['exp_total'];
        }

        // صافي الرصيد / الأرباح
        $summary['net_profit'] = $summary['total_revenue'] - $summary['total_expense'];

        // 3. عدد القيود الإجمالي
        $r = $conn->query("SELECT COUNT(*) AS c FROM acc_journal_entries");
        if ($r && $row = $r->fetch_assoc()) {
            $summary['total_entries'] = (int)$row['c'];
        }

        // 4. عدد قيود الشهر الحالي
        $m_sql = "SELECT COUNT(*) AS c FROM acc_journal_entries WHERE DATE_FORMAT(entry_date, '%Y-%m') = '$selected_month'";
        $r = $conn->query($m_sql);
        if ($r && $row = $r->fetch_assoc()) {
            $summary['month_entries'] = (int)$row['c'];
        }

        // 5. الأصول والالتزامات
        $r = $conn->query("SELECT COALESCE(SUM(d.debit_amount - d.credit_amount), 0) AS total FROM acc_journal_entry_details d JOIN acc_accounts a ON d.account_id = a.account_id JOIN acc_journal_entries e ON d.entry_id = e.entry_id WHERE a.account_type = 'asset' AND e.status = 'posted'");
        if ($r && $row = $r->fetch_assoc()) {
            $summary['assets_total'] = (float)$row['total'];
        }

        $r = $conn->query("SELECT COALESCE(SUM(d.credit_amount - d.debit_amount), 0) AS total FROM acc_journal_entry_details d JOIN acc_accounts a ON d.account_id = a.account_id JOIN acc_journal_entries e ON d.entry_id = e.entry_id WHERE a.account_type = 'liability' AND e.status = 'posted'");
        if ($r && $row = $r->fetch_assoc()) {
            $summary['liabilities_total'] = (float)$row['total'];
        }

        // 6. اتجاه الأشهر الستة الأخيرة للرسم البياني
        for ($i = 5; $i >= 0; $i--) {
            $m_key = date('Y-m', strtotime("-$i months"));
            $m_label = date('M Y', strtotime("-$i months"));
            
            $m_rev = 0.0;
            $m_exp = 0.0;

            $q = $conn->query("SELECT COALESCE(SUM(d.credit_amount - d.debit_amount), 0) AS total FROM acc_journal_entry_details d JOIN acc_accounts a ON d.account_id = a.account_id JOIN acc_journal_entries e ON d.entry_id = e.entry_id WHERE a.account_type = 'revenue' AND e.status = 'posted' AND DATE_FORMAT(e.entry_date, '%Y-%m') = '$m_key'");
            if ($q && $rw = $q->fetch_assoc()) $m_rev = (float)$rw['total'];

            $q = $conn->query("SELECT COALESCE(SUM(d.debit_amount - d.credit_amount), 0) AS total FROM acc_journal_entry_details d JOIN acc_accounts a ON d.account_id = a.account_id JOIN acc_journal_entries e ON d.entry_id = e.entry_id WHERE a.account_type = 'expense' AND e.status = 'posted' AND DATE_FORMAT(e.entry_date, '%Y-%m') = '$m_key'");
            if ($q && $rw = $q->fetch_assoc()) $m_exp = (float)$rw['total'];

            $summary['monthly_trend'][] = [
                'month'   => $m_key,
                'label'   => $m_label,
                'revenue' => $m_rev,
                'expense' => $m_exp,
                'profit'  => $m_rev - $m_exp
            ];
        }

        return $summary;
    }

    /**
     * جلب دليل الحسابات مع الأرصدة الحية
     */
    public static function getChartOfAccounts($conn, $active_only = false) {
        $where = $active_only ? "WHERE a.is_active = 1" : "";
        $sql = "SELECT a.*, 
                    COALESCE(SUM(CASE 
                        WHEN a.account_type IN ('asset', 'expense') THEN (d.debit_amount - d.credit_amount)
                        ELSE (d.credit_amount - d.debit_amount)
                    END), 0) AS calculated_balance
                FROM acc_accounts a
                LEFT JOIN acc_journal_entry_details d ON a.account_id = d.account_id
                LEFT JOIN acc_journal_entries e ON d.entry_id = e.entry_id AND e.status = 'posted'
                $where
                GROUP BY a.account_id
                ORDER BY a.account_code ASC";
        
        $result = $conn->query($sql);
        $accounts = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $accounts[] = $row;
            }
            $result->free();
        }
        return $accounts;
    }

    /**
     * إضافة حساب جديد في شجرة الحسابات
     */
    public static function addAccount($conn, $code, $name, $type, $parent_id = null, $description = '') {
        $code = trim($code);
        $name = trim($name);
        $valid_types = ['asset', 'liability', 'equity', 'revenue', 'expense'];
        
        if (empty($code) || empty($name) || !in_array($type, $valid_types, true)) {
            return ['success' => false, 'error' => 'بيانات الحساب غير مكتملة أو نوع الحساب غير صحيح.'];
        }

        // التحقق من تكرار كود الحساب
        $chk = $conn->prepare("SELECT account_id FROM acc_accounts WHERE account_code = ? LIMIT 1");
        $chk->bind_param('s', $code);
        $chk->execute();
        $chk->store_result();
        if ($chk->num_rows > 0) {
            $chk->close();
            return ['success' => false, 'error' => 'رمز الحساب المحاسبي (Account Code) مسجل مسبقاً لمستخدم أو حساب آخر.'];
        }
        $chk->close();

        $parent_id_val = (!empty($parent_id) && (int)$parent_id > 0) ? (int)$parent_id : null;

        $stmt = $conn->prepare("INSERT INTO acc_accounts (account_code, account_name, account_type, parent_id, description, is_active) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->bind_param('sssis', $code, $name, $type, $parent_id_val, $description);
        if ($stmt->execute()) {
            $new_id = $conn->insert_id;
            $stmt->close();
            self::logAudit($conn, $_SESSION['admin_id'] ?? null, 'add_account', "تمت إضافة حساب جديد: $code - $name");
            return ['success' => true, 'account_id' => $new_id];
        } else {
            $err = $stmt->error;
            $stmt->close();
            return ['success' => false, 'error' => 'تعذر حفظ الحساب: ' . $err];
        }
    }

    /**
     * تحديث بيانات حساب
     */
    public static function updateAccount($conn, $account_id, $name, $type, $is_active, $description = '') {
        $account_id = (int)$account_id;
        $name = trim($name);
        $is_active = $is_active ? 1 : 0;
        $valid_types = ['asset', 'liability', 'equity', 'revenue', 'expense'];

        if ($account_id <= 0 || empty($name) || !in_array($type, $valid_types, true)) {
            return ['success' => false, 'error' => 'بيانات الحساب غير صالحة.'];
        }

        $stmt = $conn->prepare("UPDATE acc_accounts SET account_name = ?, account_type = ?, is_active = ?, description = ? WHERE account_id = ? LIMIT 1");
        $stmt->bind_param('ssisi', $name, $type, $is_active, $description, $account_id);
        if ($stmt->execute()) {
            $stmt->close();
            self::logAudit($conn, $_SESSION['admin_id'] ?? null, 'update_account', "تم تعديل الحساب ID: $account_id");
            return ['success' => true];
        } else {
            $err = $stmt->error;
            $stmt->close();
            return ['success' => false, 'error' => 'تعذر تعديل الحساب: ' . $err];
        }
    }

    /**
     * إنشاء قيد يومية جديد مع تطبيق قاعدة القيد المزدوج الإلزامية (Double-Entry Balanced)
     * $lines مصفوفة تحتوي على:
     * [ ['account_id' => X, 'debit' => 100, 'credit' => 0, 'desc' => '...'], ... ]
     */
    public static function createJournalEntry($conn, $entry_date, $description, array $lines, $ref_type = null, $ref_id = null, $admin_id = null, $attachment_file = null) {
        $description = trim($description);
        $entry_date = !empty($entry_date) ? $entry_date : date('Y-m-d');

        if (empty($description)) {
            return ['success' => false, 'error' => 'يرجى كتابة وصف واضح لعملية القيد اليومي.'];
        }

        if (count($lines) < 2) {
            return ['success' => false, 'error' => 'يجب أن يحتوي القيد المحاسبي على طرفين على الأقل (مدين ودائن).'];
        }

        // حساب مجموع المدين ومجموع الدائن
        $total_debit = 0.00;
        $total_credit = 0.00;
        $clean_lines = [];

        foreach ($lines as $line) {
            $acc_id = (int)($line['account_id'] ?? 0);
            $debit = round((float)($line['debit'] ?? 0), 2);
            $credit = round((float)($line['credit'] ?? 0), 2);
            $line_desc = trim((string)($line['desc'] ?? ''));

            if ($acc_id <= 0) continue;
            if ($debit == 0 && $credit == 0) continue;

            $total_debit += $debit;
            $total_credit += $credit;

            $clean_lines[] = [
                'account_id' => $acc_id,
                'debit'      => $debit,
                'credit'     => $credit,
                'desc'       => $line_desc
            ];
        }

        // القاعدة الإلزامية: توازن القيد
        if (abs($total_debit - $total_credit) > 0.01) {
            return [
                'success' => false,
                'error' => "القيد غير متوازن! إجمالي المدين (" . number_format($total_debit, 2) . ") لا يساوي إجمالي الدائن (" . number_format($total_credit, 2) . "). يمنع النظام ترحيل أي قيد غير متوازن."
            ];
        }

        if ($total_debit <= 0) {
            return ['success' => false, 'error' => 'مبلغ القيد المحاسبي يجب أن يكون أكبر من الصفر.'];
        }

        // توليد رقم قيد تلقائي فريد JV-YYYYMM-XXXX
        $prefix = 'JV-' . date('Ym', strtotime($entry_date)) . '-';
        $r = $conn->query("SELECT entry_number FROM acc_journal_entries WHERE entry_number LIKE '$prefix%' ORDER BY entry_id DESC LIMIT 1");
        $next_num = 1;
        if ($r && $row = $r->fetch_assoc()) {
            $parts = explode('-', $row['entry_number']);
            $next_num = (int)end($parts) + 1;
        }
        $entry_number = $prefix . str_pad($next_num, 4, '0', STR_PAD_LEFT);

        // بدء المعاملة Transaction
        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare("INSERT INTO acc_journal_entries (entry_number, entry_date, description, total_debit, total_credit, status, reference_type, reference_id, created_by) VALUES (?, ?, ?, ?, ?, 'posted', ?, ?, ?)");
            $stmt->bind_param('sssddssi', $entry_number, $entry_date, $description, $total_debit, $total_credit, $ref_type, $ref_id, $admin_id);
            if (!$stmt->execute()) {
                throw new Exception('فشل في حفظ رأس القيد: ' . $stmt->error);
            }
            $entry_id = $conn->insert_id;
            $stmt->close();

            // إدراج بنود وتفاصيل القيد
            $detail_stmt = $conn->prepare("INSERT INTO acc_journal_entry_details (entry_id, account_id, debit_amount, credit_amount, line_description) VALUES (?, ?, ?, ?, ?)");
            foreach ($clean_lines as $cl) {
                $detail_stmt->bind_param('iidds', $entry_id, $cl['account_id'], $cl['debit'], $cl['credit'], $cl['desc']);
                if (!$detail_stmt->execute()) {
                    throw new Exception('فشل في حفظ تفاصيل طرف القيد: ' . $detail_stmt->error);
                }
            }
            $detail_stmt->close();

            // حفظ المرفق (الفاتورة أو المستند) إن وجد
            if ($attachment_file && isset($attachment_file['tmp_name']) && $attachment_file['error'] === UPLOAD_ERR_OK) {
                $upload_dir = __DIR__ . '/../uploads/accounting/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                
                $orig_name = basename($attachment_file['name']);
                $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
                $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'docx', 'xlsx'];
                if (in_array($ext, $allowed, true)) {
                    $saved_name = 'att_' . $entry_id . '_' . time() . '.' . $ext;
                    $dest = $upload_dir . $saved_name;
                    if (move_uploaded_file($attachment_file['tmp_name'], $dest)) {
                        $rel_path = 'uploads/accounting/' . $saved_name;
                        $att_stmt = $conn->prepare("INSERT INTO acc_attachments (entry_id, file_path, file_name) VALUES (?, ?, ?)");
                        $att_stmt->bind_param('iss', $entry_id, $rel_path, $orig_name);
                        $att_stmt->execute();
                        $att_stmt->close();
                    }
                }
            }

            $conn->commit();
            self::logAudit($conn, $admin_id, 'create_journal_entry', "تم اعتماد وترحيل القيد رقم $entry_number بمبلغ $total_debit");

            return [
                'success'      => true,
                'entry_id'     => $entry_id,
                'entry_number' => $entry_number,
                'total_amount' => $total_debit
            ];

        } catch (Exception $e) {
            $conn->rollback();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * جلب سجل القيود اليومية مع دعم التصفية والبحث
     */
    public static function getJournalEntries($conn, array $filters = []) {
        $where = ["1=1"];

        if (!empty($filters['from_date'])) {
            $safe_from = $conn->real_escape_string($filters['from_date']);
            $where[] = "e.entry_date >= '$safe_from'";
        }
        if (!empty($filters['to_date'])) {
            $safe_to = $conn->real_escape_string($filters['to_date']);
            $where[] = "e.entry_date <= '$safe_to'";
        }
        if (!empty($filters['status'])) {
            $safe_status = $conn->real_escape_string($filters['status']);
            $where[] = "e.status = '$safe_status'";
        }
        if (!empty($filters['search'])) {
            $safe_s = $conn->real_escape_string($filters['search']);
            $where[] = "(e.entry_number LIKE '%$safe_s%' OR e.description LIKE '%$safe_s%')";
        }

        $where_str = implode(" AND ", $where);
        $sql = "SELECT e.*, a.username AS admin_creator,
                    (SELECT COUNT(*) FROM acc_attachments att WHERE att.entry_id = e.entry_id) AS attachments_count
                FROM acc_journal_entries e
                LEFT JOIN iadmins a ON e.created_by = a.admin_id
                WHERE $where_str
                ORDER BY e.entry_date DESC, e.entry_id DESC";

        $res = $conn->query($sql);
        $entries = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                // جلب بنود كل قيد
                $eid = (int)$row['entry_id'];
                $dtl_res = $conn->query("SELECT d.*, acc.account_code, acc.account_name, acc.account_type 
                                         FROM acc_journal_entry_details d 
                                         JOIN acc_accounts acc ON d.account_id = acc.account_id 
                                         WHERE d.entry_id = $eid ORDER BY d.detail_id ASC");
                $lines = [];
                if ($dtl_res) {
                    while ($lr = $dtl_res->fetch_assoc()) {
                        $lines[] = $lr;
                    }
                    $dtl_res->free();
                }
                $row['lines'] = $lines;
                $entries[] = $row;
            }
            $res->free();
        }
        return $entries;
    }

    /**
     * تقرير الحسابات الشهرية المعتمد على البيانات الفعلية
     */
    public static function getMonthlyFinancialReport($conn, $year, $month) {
        $ym = sprintf('%04d-%02d', (int)$year, (int)$month);

        $report = [
            'period'           => $ym,
            'total_revenue'    => 0.00,
            'total_expense'    => 0.00,
            'salary_expenses'  => 0.00,
            'bonus_expenses'   => 0.00,
            'other_expenses'   => 0.00,
            'net_profit'       => 0.00,
            'revenue_breakdown'=> [],
            'expense_breakdown'=> []
        ];

        // الإيرادات للشهر
        $r_sql = "SELECT a.account_code, a.account_name, SUM(d.credit_amount - d.debit_amount) AS amount
                  FROM acc_journal_entry_details d
                  JOIN acc_accounts a ON d.account_id = a.account_id
                  JOIN acc_journal_entries e ON d.entry_id = e.entry_id
                  WHERE a.account_type = 'revenue' AND e.status = 'posted' AND DATE_FORMAT(e.entry_date, '%Y-%m') = '$ym'
                  GROUP BY a.account_id";
        $res = $conn->query($r_sql);
        if ($res) {
            while ($rw = $res->fetch_assoc()) {
                $amt = (float)$rw['amount'];
                $report['total_revenue'] += $amt;
                $report['revenue_breakdown'][] = $rw;
            }
        }

        // المصروفات للشهر
        $e_sql = "SELECT a.account_code, a.account_name, SUM(d.debit_amount - d.credit_amount) AS amount
                  FROM acc_journal_entry_details d
                  JOIN acc_accounts a ON d.account_id = a.account_id
                  JOIN acc_journal_entries e ON d.entry_id = e.entry_id
                  WHERE a.account_type = 'expense' AND e.status = 'posted' AND DATE_FORMAT(e.entry_date, '%Y-%m') = '$ym'
                  GROUP BY a.account_id";
        $res = $conn->query($e_sql);
        if ($res) {
            while ($rw = $res->fetch_assoc()) {
                $amt = (float)$rw['amount'];
                $report['total_expense'] += $amt;
                if ($rw['account_code'] === '5010') {
                    $report['salary_expenses'] += $amt;
                } elseif ($rw['account_code'] === '5020') {
                    $report['bonus_expenses'] += $amt;
                } else {
                    $report['other_expenses'] += $amt;
                }
                $report['expense_breakdown'][] = $rw;
            }
        }

        $report['net_profit'] = $report['total_revenue'] - $report['total_expense'];
        return $report;
    }

    /**
     * تسجيل حركة في سجل التدقيق الأمني
     */
    public static function logAudit($conn, $admin_id, $action, $details = '') {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $admin_id_val = ((int)$admin_id > 0) ? (int)$admin_id : null;
        $stmt = $conn->prepare("INSERT INTO audit_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param('isss', $admin_id_val, $action, $details, $ip);
            $stmt->execute();
            $stmt->close();
        }
    }
}
