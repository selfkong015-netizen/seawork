<?php
/**
 * HUMAN RESOURCE MANAGEMENT SYSTEM - ADMIN VIEW COMPONENT
 * واجهة قسم نظام الموارد البشرية وإدارة الموظفين والرواتب في لوحة تحكم المدير
 */

if (!defined('SEAWORK_CORE')) {
    define('SEAWORK_CORE', true);
}
require_once __DIR__ . '/../modules/hr_module.php';

$selected_att_date = $_GET['att_date'] ?? date('Y-m-d');
$selected_pr_month = $_GET['pr_month'] ?? date('Y-m');

$hr_summary = HRModule::getHRSummary($conn, $selected_att_date);
$employees_list = HRModule::getEmployees($conn);
$attendance_sheet = HRModule::getDailyAttendanceSheet($conn, $selected_att_date);

// جلب آخر مسير رواتب للشهر المختار أو الحالي
$current_payroll = null;
$payroll_details = [];
$safe_prm = $conn->real_escape_string($selected_pr_month);
$pr_res = $conn->query("SELECT * FROM hr_payroll WHERE month_year = '$safe_prm' LIMIT 1");
if ($pr_res && $pr_row = $pr_res->fetch_assoc()) {
    $current_payroll = $pr_row;
    $payroll_details = HRModule::getPayrollDetails($conn, $current_payroll['payroll_id']);
}
?>

<div class="enterprise-module-wrap">
    
    <!-- رأس القسم والروابط السريعة -->
    <div class="enterprise-module-header">
        <div>
            <h2 class="enterprise-title">👥 HUMAN RESOURCE MANAGEMENT SYSTEM</h2>
            <p class="enterprise-subtitle">إدارة الكادر البشري • الحضور والانصراف • محرك احتساب الرواتب • مسيرات الأجور المعتمدة</p>
        </div>
        <div class="enterprise-action-group">
            <button type="button" class="btn-enterprise btn-enterprise-primary" onclick="openNewEmployeeModal()">
                <span>➕</span> <span>إضافة موظف جديد</span>
            </button>
            <button type="button" class="btn-enterprise btn-enterprise-info" onclick="openAttendanceModal()">
                <span>🕒</span> <span>تسجيل حضور يومي</span>
            </button>
            <a href="/export_center.php?report_type=payroll" class="btn-enterprise btn-enterprise-excel" target="_blank">
                <span>📑</span> <span>تصدير كشف الرواتب</span>
            </a>
        </div>
    </div>

    <!-- 1. لوحة إحصائيات الموارد البشرية -->
    <div class="enterprise-stats-grid">
        <div class="enterprise-stat-card stat-primary">
            <div class="stat-icon-wrap">👔</div>
            <div class="stat-content">
                <span class="stat-label">إجمالي الكادر الوظيفي</span>
                <h3 class="stat-value"><?= $hr_summary['total_employees'] ?> <small>موظف</small></h3>
                <span class="stat-badge">النشطون: <?= $hr_summary['active_employees'] ?></span>
            </div>
        </div>

        <div class="enterprise-stat-card stat-success">
            <div class="stat-icon-wrap">✅</div>
            <div class="stat-content">
                <span class="stat-label">حاضرون اليوم</span>
                <h3 class="stat-value"><?= $hr_summary['present_today'] ?> <small>موظف</small></h3>
                <span class="stat-badge"><?= $hr_summary['today_date'] ?></span>
            </div>
        </div>

        <div class="enterprise-stat-card stat-warning">
            <div class="stat-icon-wrap">⏰</div>
            <div class="stat-content">
                <span class="stat-label">المتأخرون والإجازات</span>
                <h3 class="stat-value"><?= $hr_summary['late_today'] + $hr_summary['on_leave_today'] ?> <small>حالة</small></h3>
                <span class="stat-badge">تأخير: <?= $hr_summary['late_today'] ?> | إجازة: <?= $hr_summary['on_leave_today'] ?></span>
            </div>
        </div>

        <div class="enterprise-stat-card stat-danger">
            <div class="stat-icon-wrap">❌</div>
            <div class="stat-content">
                <span class="stat-label">الغياب اليوم</span>
                <h3 class="stat-value"><?= $hr_summary['absent_today'] ?> <small>موظف</small></h3>
                <span class="stat-badge">- تطبق سياسة الخصم</span>
            </div>
        </div>
    </div>

    <!-- التبويبات الداخلية لمنظومة HR -->
    <div class="enterprise-subtabs" style="margin-top: 25px;">
        <button type="button" class="subtab-btn active" onclick="switchHrTab('hr_employees_view', this)">👥 دليل وملفات الموظفين</button>
        <button type="button" class="subtab-btn" onclick="switchHrTab('hr_attendance_view', this)">🕒 كشف الحضور والغياب اليومي</button>
        <button type="button" class="subtab-btn" onclick="switchHrTab('hr_payroll_view', this)">💰 محرك ومسيرات الرواتب الشهرية</button>
    </div>

    <!-- 2. ملفات وسجل الموظفين -->
    <div id="hr_employees_view" class="hr-subview active">
        <div class="enterprise-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                <h3 class="enterprise-card-title" style="margin: 0;">📋 سجل موظفي المنصة</h3>
                <button type="button" class="btn-enterprise btn-enterprise-primary" onclick="openNewEmployeeModal()">+ إضافة موظف جديد</button>
            </div>

            <div class="enterprise-table-responsive">
                <table class="enterprise-table">
                    <thead>
                        <tr>
                            <th>رقم الموظف</th>
                            <th>الاسم الكامل</th>
                            <th>المسمى الوظيفي</th>
                            <th>القسم</th>
                            <th>الراتب الأساسي</th>
                            <th>أيام العمل / الأجر اليومي</th>
                            <th>نظام الدوام</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($employees_list)): ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 30px; color: #94a3b8;">
                                    📭 لا يوجد موظفون مسجلون حالياً. انقر على "+ إضافة موظف جديد" لإضافة أول موظف.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($employees_list as $emp): 
                                $daily = ($emp['working_days_per_month'] > 0) ? round($emp['basic_salary'] / $emp['working_days_per_month'], 2) : 0;
                            ?>
                                <tr>
                                    <td><code style="color: #00c6ff; font-weight: bold;"><?= htmlspecialchars($emp['employee_number'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                    <td>
                                        <strong><?= htmlspecialchars($emp['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <div style="font-size: 11px; color: #94a3b8;">📞 <?= htmlspecialchars($emp['phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td><?= htmlspecialchars($emp['job_title'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($emp['department'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><strong style="color: #38bdf8;"><?= number_format($emp['basic_salary'], 2) ?></strong> ريال</td>
                                    <td>
                                        <span style="font-size: 12px;"><?= $emp['working_days_per_month'] ?> يوم (<?= number_format($daily, 2) ?>/يوم)</span>
                                    </td>
                                    <td>
                                        <span style="font-size: 12px; background: rgba(255,255,255,0.06); padding: 3px 7px; border-radius: 4px;">
                                            <?= ($emp['work_system'] === 'full_time') ? 'دوام كامل' : (($emp['work_system'] === 'part_time') ? 'دوام جزئي' : $emp['work_system']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($emp['status'] === 'active'): ?>
                                            <span class="badge-status status-active">نشط</span>
                                        <?php elseif ($emp['status'] === 'on_leave'): ?>
                                            <span class="badge-status status-pending">في إجازة</span>
                                        <?php else: ?>
                                            <span class="badge-status status-inactive">موقوف</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button type="button" class="btn-enterprise btn-enterprise-info" style="padding: 4px 10px; font-size: 12px;" onclick='openEditEmployeeModal(<?= json_encode($emp, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)'>تعديل</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. كشف الحضور والغياب اليومي -->
    <div id="hr_attendance_view" class="hr-subview">
        <div class="enterprise-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h3 class="enterprise-card-title" style="margin: 0;">🕒 سجل الحضور والغياب اليومي</h3>
                    <p style="margin: 4px 0 0; color: #94a3b8; font-size: 13px;">الحالات الست: حاضر • غائب • إجازة مدفوعة • إجازة غير مدفوعة • تأخر • دوام جزئي</p>
                </div>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <label style="font-size: 13px; font-weight: bold;">تاريخ العرض:</label>
                    <input type="date" id="attDateFilter" class="form-control" style="width: 170px;" value="<?= htmlspecialchars($selected_att_date, ENT_QUOTES, 'UTF-8') ?>" onchange="filterAttendanceByDate(this.value)">
                </div>
            </div>

            <div class="enterprise-table-responsive">
                <table class="enterprise-table">
                    <thead>
                        <tr>
                            <th>رقم الموظف</th>
                            <th>اسم الموظف</th>
                            <th>المسمى الوظيفي</th>
                            <th>حالة الحضور</th>
                            <th>وقت الحضور</th>
                            <th>وقت الانصراف</th>
                            <th>دقائق التأخير</th>
                            <th>ملاحظات</th>
                            <th>تعديل الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($attendance_sheet)): ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 30px; color: #94a3b8;">
                                    لا يوجد موظفون نشطون لإظهار كشف الحضور.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($attendance_sheet as $att): 
                                $status_val = $att['status'] ?? 'absent';
                                $status_labels = [
                                    'present'      => ['label' => 'حاضر', 'class' => 'status-active'],
                                    'absent'       => ['label' => 'غائب', 'class' => 'status-inactive'],
                                    'paid_leave'   => ['label' => 'إجازة مدفوعة', 'class' => 'status-pending'],
                                    'unpaid_leave' => ['label' => 'إجازة غير مدفوعة', 'class' => 'status-inactive'],
                                    'late'         => ['label' => 'متأخر', 'class' => 'status-pending'],
                                    'half_day'     => ['label' => 'دوام جزئي', 'class' => 'status-pending']
                                ];
                                $st_info = $status_labels[$status_val] ?? ['label' => $status_val, 'class' => ''];
                            ?>
                                <tr>
                                    <td><code style="color: #00c6ff;"><?= htmlspecialchars($att['employee_number'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                    <td><strong><?= htmlspecialchars($att['full_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= htmlspecialchars($att['job_title'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="badge-status <?= $st_info['class'] ?>"><?= $st_info['label'] ?></span>
                                    </td>
                                    <td><?= !empty($att['time_in']) ? htmlspecialchars($att['time_in'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                                    <td><?= !empty($att['time_out']) ? htmlspecialchars($att['time_out'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                                    <td>
                                        <?php if ((int)($att['delay_minutes'] ?? 0) > 0): ?>
                                            <span style="color: #f59e0b; font-weight: bold;"><?= (int)$att['delay_minutes'] ?> دقيقة</span>
                                        <?php else: ?>
                                            <span style="color: #64748b;">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color: #94a3b8; font-size: 12px;"><?= htmlspecialchars($att['notes'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <button type="button" class="btn-enterprise btn-enterprise-info" style="padding: 4px 10px; font-size: 12px;" onclick='openQuickAttendanceModal(<?= (int)$att['employee_id'] ?>, "<?= addslashes(htmlspecialchars($att['full_name'], ENT_QUOTES, 'UTF-8')) ?>", "<?= $status_val ?>", "<?= $att['time_in'] ?? '' ?>", "<?= $att['time_out'] ?? '' ?>", <?= (int)($att['delay_minutes'] ?? 0) ?>)'>تعديل الحضور</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 4. محرك احتساب الرواتب وإدارة مسيرات الأجور الشهرية -->
    <div id="hr_payroll_view" class="hr-subview">
        <div class="enterprise-card">
            
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h3 class="enterprise-card-title" style="margin: 0;">💰 مسيرات الرواتب الشهرية والربط المحاسبي</h3>
                    <p style="margin: 4px 0 0; color: #94a3b8; font-size: 13px;">
                        المعادلة: الأجر اليومي = الراتب الأساسي ÷ عدد أيام العمل | الصافي = الراتب الأساسي - الخصومات + المكافآت
                    </p>
                </div>
                
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <form method="GET" action="manger.php" style="display: inline-flex; gap: 6px; align-items: center;">
                        <input type="month" name="pr_month" class="form-control" value="<?= htmlspecialchars($selected_pr_month, ENT_QUOTES, 'UTF-8') ?>" onchange="this.form.submit()">
                    </form>

                    <!-- زر تشغيل محرك الاحتساب -->
                    <form method="POST" action="manger.php" style="display: inline;">
                        <input type="hidden" name="action" value="generate_payroll">
                        <input type="hidden" name="month_year" value="<?= htmlspecialchars($selected_pr_month, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn-enterprise btn-enterprise-primary">⚡ احتساب مسير رواتب الشهر</button>
                    </form>
                </div>
            </div>

            <!-- بطاقة ملخص مسير الشهر الحالي -->
            <?php if ($current_payroll): ?>
                <div style="background: rgba(0, 198, 255, 0.05); border: 1px solid rgba(0, 198, 255, 0.2); border-radius: 12px; padding: 18px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <span style="font-size: 13px; color: #94a3b8;">مسير شهر: <b><?= htmlspecialchars($current_payroll['month_year'], ENT_QUOTES, 'UTF-8') ?></b></span>
                        <div style="display: flex; gap: 20px; margin-top: 8px; flex-wrap: wrap;">
                            <div>إجمالي المستحقات: <b style="color: #38bdf8;"><?= number_format($current_payroll['total_gross'], 2) ?> ريال</b></div>
                            <div>إجمالي الخصومات: <b style="color: #ef4444;"><?= number_format($current_payroll['total_deductions'], 2) ?> ريال</b></div>
                            <div>إجمالي المكافآت: <b style="color: #10b981;"><?= number_format($current_payroll['total_bonuses'], 2) ?> ريال</b></div>
                            <div>صافي الرواتب: <b style="color: #00c6ff; font-size: 16px;"><?= number_format($current_payroll['total_net'], 2) ?> ريال</b></div>
                        </div>
                    </div>

                    <div>
                        <?php if ($current_payroll['status'] === 'approved' || $current_payroll['status'] === 'paid'): ?>
                            <span class="badge-status status-posted" style="font-size: 14px; padding: 8px 16px;">
                                ✔ معتمد ومرحل للقيد المحاسبي #<?= (int)$current_payroll['journal_entry_id'] ?>
                            </span>
                        <?php else: ?>
                            <form method="POST" action="manger.php" onsubmit="return confirm('تأكيد اعتماد مسير الرواتب؟ سيقوم النظام فوراً بإنشاء قيد محاسبي مزدوج ومتوازن في نظام الحسابات.')">
                                <input type="hidden" name="action" value="approve_payroll">
                                <input type="hidden" name="payroll_id" value="<?= (int)$current_payroll['payroll_id'] ?>">
                                <button type="submit" class="btn-enterprise btn-enterprise-excel" style="font-size: 14px; padding: 8px 18px;">
                                    🛡️ اعتماد وصرف الرواتب والترحيل المحاسبي التلقائي
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- جدول كشف الرواتب التفصيلي (Payslips) -->
                <div class="enterprise-table-responsive">
                    <table class="enterprise-table">
                        <thead>
                            <tr>
                                <th>رقم الموظف</th>
                                <th>اسم الموظف</th>
                                <th>الراتب الأساسي</th>
                                <th>أيام الحضور</th>
                                <th>أيام الغياب</th>
                                <th>التأخير</th>
                                <th>الخصومات</th>
                                <th>المكافآت</th>
                                <th>صافي الراتب المستحق</th>
                                <th>حالة الصرف</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payroll_details as $pd): ?>
                                <tr>
                                    <td><code style="color: #00c6ff;"><?= htmlspecialchars($pd['employee_number'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                    <td><strong><?= htmlspecialchars($pd['full_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= number_format($pd['basic_salary'], 2) ?></td>
                                    <td><span style="color: #10b981; font-weight: bold;"><?= $pd['present_days'] ?></span></td>
                                    <td>
                                        <?= ($pd['absent_days'] > 0) ? '<span style="color: #ef4444; font-weight: bold;">' . $pd['absent_days'] . '</span>' : '0' ?>
                                    </td>
                                    <td><?= $pd['late_minutes'] ?> د</td>
                                    <td><span style="color: #ef4444; font-weight: bold;">-<?= number_format($pd['deduction_amount'], 2) ?></span></td>
                                    <td><span style="color: #10b981; font-weight: bold;">+<?= number_format($pd['bonus_amount'], 2) ?></span></td>
                                    <td><strong style="color: #00c6ff; font-size: 15px;"><?= number_format($pd['net_salary'], 2) ?> ريال</strong></td>
                                    <td>
                                        <?= ($pd['payment_status'] === 'paid') ? '<span class="badge-status status-posted">مدفوع</span>' : '<span class="badge-status status-pending">قيد الاعتماد</span>' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #94a3b8;">
                    <p style="font-size: 16px; margin-bottom: 15px;">لم يتم احتساب مسير رواتب لشهر (<?= htmlspecialchars($selected_pr_month, ENT_QUOTES, 'UTF-8') ?>) حتى الآن.</p>
                    <form method="POST" action="manger.php">
                        <input type="hidden" name="action" value="generate_payroll">
                        <input type="hidden" name="month_year" value="<?= htmlspecialchars($selected_pr_month, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn-enterprise btn-enterprise-primary">⚡ تشغيل محرك الاحتساب وتوليد المسير الآن</button>
                    </form>
                </div>
            <?php endif; ?>

        </div>
    </div>

</div>

<!-- نافذة إضافة موظف جديد -->
<div id="modalNewEmployee" class="enterprise-modal-overlay" style="display: none;">
    <div class="enterprise-modal-card" style="max-width: 650px;">
        <div class="modal-header">
            <h3>👥 إضافة موظف جديد</h3>
            <button type="button" class="close-modal-btn" onclick="closeNewEmployeeModal()">&times;</button>
        </div>
        <form method="POST" action="manger.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_employee">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <div>
                    <label>الاسم الكامل للموظف *</label>
                    <input type="text" name="full_name" class="form-control" required placeholder="مثال: أحمد عبد الله">
                </div>
                <div>
                    <label>الرقم الوظيفي (فارغ للتوليد الآلي)</label>
                    <input type="text" name="employee_number" class="form-control" placeholder="EMP-XXXX">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <div>
                    <label>المسمى الوظيفي *</label>
                    <input type="text" name="job_title" class="form-control" required placeholder="مثال: محاسب عام">
                </div>
                <div>
                    <label>القسم / الإدارة *</label>
                    <input type="text" name="department" class="form-control" required value="الإدارة العامة">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <div>
                    <label>الراتب الأساسي الشهري (ريال) *</label>
                    <input type="number" step="0.01" name="basic_salary" class="form-control" required placeholder="مثال: 150000">
                </div>
                <div>
                    <label>أيام العمل المعتمدة بالشهر *</label>
                    <input type="number" name="working_days_per_month" class="form-control" value="30" required>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <div>
                    <label>رقم الهاتف</label>
                    <input type="text" name="phone" class="form-control" placeholder="77XXXXXXX">
                </div>
                <div>
                    <label>البريد الإلكتروني</label>
                    <input type="email" name="email" class="form-control" placeholder="emp@company.com">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <div>
                    <label>تاريخ مباشرة العمل</label>
                    <input type="date" name="hire_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div>
                    <label>نظام الدوام</label>
                    <select name="work_system" class="form-control">
                        <option value="full_time">دوام كامل (Full-Time)</option>
                        <option value="part_time">دوام جزئي (Part-Time)</option>
                        <option value="shift">ورديات (Shift)</option>
                        <option value="remote">عمل عن بعد (Remote)</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom: 15px;">
                <label>مرفق العقد / السيرة الذاتية (اختياري)</label>
                <input type="file" name="employee_document" class="form-control" accept=".pdf,.doc,.docx,.jpg,.png">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn-enterprise" onclick="closeNewEmployeeModal()">إلغاء</button>
                <button type="submit" class="btn-enterprise btn-enterprise-primary">حفظ الموظف</button>
            </div>
        </form>
    </div>
</div>

<!-- نافذة تسجيل وتعديل الحضور والغياب -->
<div id="modalAttendance" class="enterprise-modal-overlay" style="display: none;">
    <div class="enterprise-modal-card" style="max-width: 500px;">
        <div class="modal-header">
            <h3>🕒 تسجيل حضور وغياب موظف</h3>
            <button type="button" class="close-modal-btn" onclick="closeAttendanceModal()">&times;</button>
        </div>
        <form method="POST" action="manger.php">
            <input type="hidden" name="action" value="record_attendance">
            
            <div style="margin-bottom: 12px;">
                <label>الموظف *</label>
                <select name="employee_id" id="attModalEmpSelect" class="form-control" required>
                    <?php foreach ($employees_list as $emp): ?>
                        <option value="<?= $emp['employee_id'] ?>"><?= $emp['employee_number'] ?> - <?= htmlspecialchars($emp['full_name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="margin-bottom: 12px;">
                <label>التاريخ *</label>
                <input type="date" name="attendance_date" class="form-control" value="<?= htmlspecialchars($selected_att_date, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div style="margin-bottom: 12px;">
                <label>حالة الحضور *</label>
                <select name="status" id="attModalStatus" class="form-control" required>
                    <option value="present">حاضر (Present)</option>
                    <option value="absent">غائب (Absent)</option>
                    <option value="late">متأخر (Late)</option>
                    <option value="paid_leave">إجازة مدفوعة (Paid Leave)</option>
                    <option value="unpaid_leave">إجازة غير مدفوعة (Unpaid Leave)</option>
                    <option value="half_day">دوام جزئي / نصف يوم (Half Day)</option>
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label>ساعة الحضور</label>
                    <input type="time" name="time_in" id="attModalTimeIn" class="form-control" value="08:00">
                </div>
                <div>
                    <label>ساعة الانصراف</label>
                    <input type="time" name="time_out" id="attModalTimeOut" class="form-control" value="16:00">
                </div>
            </div>

            <div style="margin-bottom: 12px;">
                <label>دقائق التأخير (إن وجدت)</label>
                <input type="number" name="delay_minutes" id="attModalDelay" class="form-control" value="0">
            </div>

            <div style="margin-bottom: 15px;">
                <label>ملاحظات</label>
                <input type="text" name="notes" id="attModalNotes" class="form-control" placeholder="ملاحظة إدارية...">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn-enterprise" onclick="closeAttendanceModal()">إلغاء</button>
                <button type="submit" class="btn-enterprise btn-enterprise-primary">حفظ وتأكيد السجل</button>
            </div>
        </form>
    </div>
</div>

<script>
function switchHrTab(tabId, btn) {
    document.querySelectorAll('.hr-subview').forEach(function(el){ el.classList.remove('active'); });
    document.querySelectorAll('.enterprise-subtabs .subtab-btn').forEach(function(el){ el.classList.remove('active'); });
    var target = document.getElementById(tabId);
    if (target) target.classList.add('active');
    if (btn) btn.classList.add('active');
}

function openNewEmployeeModal() { document.getElementById('modalNewEmployee').style.display = 'flex'; }
function closeNewEmployeeModal() { document.getElementById('modalNewEmployee').style.display = 'none'; }
function openAttendanceModal() { document.getElementById('modalAttendance').style.display = 'flex'; }
function closeAttendanceModal() { document.getElementById('modalAttendance').style.display = 'none'; }

function filterAttendanceByDate(dateVal) {
    window.location.href = 'manger.php?att_date=' + dateVal + '#hr_management';
}

function openQuickAttendanceModal(empId, empName, status, timeIn, timeOut, delay) {
    document.getElementById('attModalEmpSelect').value = empId;
    document.getElementById('attModalStatus').value = status;
    if (timeIn) document.getElementById('attModalTimeIn').value = timeIn;
    if (timeOut) document.getElementById('attModalTimeOut').value = timeOut;
    document.getElementById('attModalDelay').value = delay || 0;
    openAttendanceModal();
}
</script>
