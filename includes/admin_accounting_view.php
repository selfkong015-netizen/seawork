<?php
/**
 * ACCOUNTING MANAGEMENT SYSTEM - ADMIN VIEW COMPONENT
 * واجهة قسم نظام الحسابات والمحاسبة في لوحة تحكم المدير
 */

if (!defined('SEAWORK_CORE')) {
    define('SEAWORK_CORE', true);
}
require_once __DIR__ . '/../modules/accounting_module.php';

$acc_dashboard = AccountingModule::getDashboardSummary($conn);
$chart_accounts = AccountingModule::getChartOfAccounts($conn);
$journal_entries = AccountingModule::getJournalEntries($conn);
?>

<div class="enterprise-module-wrap">
    
    <!-- رأس القسم والروابط السريعة -->
    <div class="enterprise-module-header">
        <div>
            <h2 class="enterprise-title">💼 ACCOUNTING MANAGEMENT SYSTEM</h2>
            <p class="enterprise-subtitle">المركز المالي المتكامل • نظام القيد المزدوج • دليل الحسابات • التقارير الشهرية</p>
        </div>
        <div class="enterprise-action-group">
            <button type="button" class="btn-enterprise btn-enterprise-primary" onclick="openNewJournalModal()">
                <span>➕</span> <span>قيد يومي جديد</span>
            </button>
            <button type="button" class="btn-enterprise btn-enterprise-info" onclick="openNewAccountModal()">
                <span>📂</span> <span>إضافة حساب بدليل الحسابات</span>
            </button>
            <a href="/export_center.php" class="btn-enterprise btn-enterprise-excel" target="_blank">
                <span>📊</span> <span>EXPORT CENTER مركز التصدير</span>
            </a>
        </div>
    </div>

    <!-- 1. لوحة المعلومات المالية (Financial Dashboard) -->
    <div class="enterprise-stats-grid">
        <div class="enterprise-stat-card stat-success">
            <div class="stat-icon-wrap">💰</div>
            <div class="stat-content">
                <span class="stat-label">إجمالي الإيرادات</span>
                <h3 class="stat-value"><?= number_format($acc_dashboard['total_revenue'], 2) ?> <small>ريال</small></h3>
                <span class="stat-badge">+ النشطة والمرحلة</span>
            </div>
        </div>

        <div class="enterprise-stat-card stat-danger">
            <div class="stat-icon-wrap">💸</div>
            <div class="stat-content">
                <span class="stat-label">إجمالي المصروفات والنفقات</span>
                <h3 class="stat-value"><?= number_format($acc_dashboard['total_expense'], 2) ?> <small>ريال</small></h3>
                <span class="stat-badge">- تشمل الرواتب والتشغيل</span>
            </div>
        </div>

        <div class="enterprise-stat-card <?= ($acc_dashboard['net_profit'] >= 0) ? 'stat-primary' : 'stat-warning' ?>">
            <div class="stat-icon-wrap">⚖️</div>
            <div class="stat-content">
                <span class="stat-label">صافي الرصيد / الأرباح</span>
                <h3 class="stat-value"><?= number_format($acc_dashboard['net_profit'], 2) ?> <small>ريال</small></h3>
                <span class="stat-badge"><?= ($acc_dashboard['net_profit'] >= 0) ? '🟢 فائض مالي إيجابي' : '🔴 عجز مؤقت' ?></span>
            </div>
        </div>

        <div class="enterprise-stat-card stat-cyan">
            <div class="stat-icon-wrap">📑</div>
            <div class="stat-content">
                <span class="stat-label">عدد القيود اليومية</span>
                <h3 class="stat-value"><?= number_format($acc_dashboard['total_entries']) ?> <small>قيد</small></h3>
                <span class="stat-badge">الشهر الحالي: <?= $acc_dashboard['month_entries'] ?></span>
            </div>
        </div>
    </div>

    <!-- الرسوم البيانية المالية ومقارنة الإيرادات بالمصروفات -->
    <div class="enterprise-card" style="margin-top: 20px;">
        <h3 class="enterprise-card-title">📈 مقارنة الإيرادات والمصروفات لآخر 6 أشهر</h3>
        <div class="enterprise-chart-container">
            <?php foreach ($acc_dashboard['monthly_trend'] as $mt): 
                $max_val = max(1, max($acc_dashboard['total_revenue'], $acc_dashboard['total_expense'], 1000));
                $rev_h = min(100, round(($mt['revenue'] / $max_val) * 100));
                $exp_h = min(100, round(($mt['expense'] / $max_val) * 100));
            ?>
                <div class="chart-bar-group">
                    <div class="chart-bars-wrap">
                        <div class="chart-bar bar-rev" style="height: <?= max(8, $rev_h) ?>%;" title="إيرادات: <?= number_format($mt['revenue'], 2) ?>">
                            <span class="bar-tooltip"><?= number_format($mt['revenue']) ?></span>
                        </div>
                        <div class="chart-bar bar-exp" style="height: <?= max(8, $exp_h) ?>%;" title="مصروفات: <?= number_format($mt['expense'], 2) ?>">
                            <span class="bar-tooltip"><?= number_format($mt['expense']) ?></span>
                        </div>
                    </div>
                    <span class="chart-label"><?= $mt['label'] ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <div style="display: flex; justify-content: center; gap: 25px; margin-top: 15px; font-size: 13px;">
            <span style="display: flex; align-items: center; gap: 6px;"><span style="width: 12px; height: 12px; background: #10b981; border-radius: 3px;"></span> الإيرادات</span>
            <span style="display: flex; align-items: center; gap: 6px;"><span style="width: 12px; height: 12px; background: #ef4444; border-radius: 3px;"></span> المصروفات والنفقات</span>
        </div>
    </div>

    <!-- نظام التبويب الداخلي لوحدة المحاسبة -->
    <div class="enterprise-subtabs" style="margin-top: 25px;">
        <button type="button" class="subtab-btn active" onclick="switchAccTab('acc_entries_view', this)">📖 سجل القيود اليومية (General Ledger)</button>
        <button type="button" class="subtab-btn" onclick="switchAccTab('acc_coa_view', this)">🌳 دليل الحسابات (Chart of Accounts)</button>
        <button type="button" class="subtab-btn" onclick="switchAccTab('acc_monthly_view', this)">📅 الحسابات الشهرية المعتمدة</button>
    </div>

    <!-- 2. نظام القيود اليومية -->
    <div id="acc_entries_view" class="acc-subview active">
        <div class="enterprise-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                <h3 class="enterprise-card-title" style="margin: 0;">📖 قيود اليومية المعتمدة (Double-Entry Ledger)</h3>
                <span style="font-size: 13px; color: #94a3b8;">إجمالي القيود المسجلة: <b><?= count($journal_entries) ?></b></span>
            </div>

            <div class="enterprise-table-responsive">
                <table class="enterprise-table">
                    <thead>
                        <tr>
                            <th>رقم القيد</th>
                            <th>التاريخ</th>
                            <th>البيان والوصف</th>
                            <th>الأطراف والبنود</th>
                            <th>إجمالي المدين</th>
                            <th>إجمالي الدائن</th>
                            <th>الحالة</th>
                            <th>المرفق</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($journal_entries)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 30px; color: #94a3b8;">
                                    📭 لا توجد قيود محاسبية مسجلة حتى الآن. انقر على "قيد يومي جديد" لإنشاء أول قيد محاسبي.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($journal_entries as $entry): ?>
                                <tr>
                                    <td><strong style="color: #00c6ff;"><?= htmlspecialchars($entry['entry_number'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= htmlspecialchars($entry['entry_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <div style="font-weight: 600;"><?= htmlspecialchars($entry['description'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <?php if (!empty($entry['reference_type'])): ?>
                                            <span style="font-size: 11px; background: rgba(0, 198, 255, 0.15); color: #38bdf8; padding: 2px 6px; border-radius: 4px;">
                                                مرجع: <?= htmlspecialchars($entry['reference_type'], ENT_QUOTES, 'UTF-8') ?> #<?= (int)$entry['reference_id'] ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="font-size: 12px; line-height: 1.5;">
                                            <?php foreach ($entry['lines'] as $line): ?>
                                                <div>
                                                    <span style="color: <?= ($line['debit_amount'] > 0) ? '#38bdf8' : '#f59e0b' ?>;">
                                                        <?= ($line['debit_amount'] > 0) ? 'من حـ/' : 'إلى حـ/' ?>
                                                    </span>
                                                    <?= htmlspecialchars($line['account_name'], ENT_QUOTES, 'UTF-8') ?>
                                                    (<?= number_format(max($line['debit_amount'], $line['credit_amount']), 2) ?>)
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                    <td><strong style="color: #38bdf8;"><?= number_format($entry['total_debit'], 2) ?></strong></td>
                                    <td><strong style="color: #10b981;"><?= number_format($entry['total_credit'], 2) ?></strong></td>
                                    <td>
                                        <span class="badge-status status-posted">مرحل ومعتمد</span>
                                    </td>
                                    <td>
                                        <?php if ((int)$entry['attachments_count'] > 0): ?>
                                            <span style="color: #00c6ff; font-size: 16px;" title="يحتوي على فواتير ومستندات مرفقة">📎</span>
                                        <?php else: ?>
                                            <span style="color: #64748b;">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. دليل الحسابات (Chart of Accounts) -->
    <div id="acc_coa_view" class="acc-subview">
        <div class="enterprise-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                <h3 class="enterprise-card-title" style="margin: 0;">🌳 شجرة ودليل الحسابات (Chart of Accounts)</h3>
                <button type="button" class="btn-enterprise btn-enterprise-primary" onclick="openNewAccountModal()">+ إضافة حساب جديد</button>
            </div>

            <div class="enterprise-table-responsive">
                <table class="enterprise-table">
                    <thead>
                        <tr>
                            <th>كود الحساب</th>
                            <th>اسم الحساب</th>
                            <th>التصنيف المالي</th>
                            <th>الرصيد المحسوب</th>
                            <th>الحالة</th>
                            <th>ملاحظات وبيان</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($chart_accounts as $acc): 
                            $type_arabic = [
                                'asset'     => 'أصول (Assets)',
                                'liability' => 'التزامات (Liabilities)',
                                'equity'    => 'حقوق ملكية (Equity)',
                                'revenue'   => 'إيرادات (Revenues)',
                                'expense'   => 'مصروفات (Expenses)'
                            ][$acc['account_type']] ?? $acc['account_type'];
                        ?>
                            <tr>
                                <td><code style="color: #00c6ff; font-weight: bold; font-size: 14px;"><?= htmlspecialchars($acc['account_code'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                <td><strong><?= htmlspecialchars($acc['account_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td>
                                    <span class="badge-acc-type type-<?= $acc['account_type'] ?>">
                                        <?= $type_arabic ?>
                                    </span>
                                </td>
                                <td>
                                    <strong style="color: <?= ($acc['calculated_balance'] >= 0) ? '#38bdf8' : '#ef4444' ?>;">
                                        <?= number_format($acc['calculated_balance'], 2) ?> ريال
                                    </strong>
                                </td>
                                <td>
                                    <?= ($acc['is_active'] == 1) ? '<span class="badge-status status-active">نشط</span>' : '<span class="badge-status status-inactive">معطل</span>' ?>
                                </td>
                                <td style="color: #94a3b8; font-size: 12px;"><?= htmlspecialchars($acc['description'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 4. الحسابات الشهرية المعتمدة -->
    <div id="acc_monthly_view" class="acc-subview">
        <div class="enterprise-card">
            <h3 class="enterprise-card-title">📅 الحسابات والتقارير الشهرية الناتجة عن القيود الفعلية</h3>
            <p style="color: #94a3b8; font-size: 14px; margin-bottom: 20px;">
                البيانات مستخرجة آلياً من القيود اليومية المرحلة بدون تكرار إدخالات.
            </p>

            <div class="enterprise-table-responsive">
                <table class="enterprise-table">
                    <thead>
                        <tr>
                            <th>الشهر</th>
                            <th>إجمالي الإيرادات</th>
                            <th>إجمالي المصروفات</th>
                            <th>صافي الربح / الخسارة</th>
                            <th>الحالة المحاسبية</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($acc_dashboard['monthly_trend'] as $mt): ?>
                            <tr>
                                <td><strong><?= $mt['label'] ?></strong></td>
                                <td><span style="color: #10b981; font-weight: bold;"><?= number_format($mt['revenue'], 2) ?> ريال</span></td>
                                <td><span style="color: #ef4444; font-weight: bold;"><?= number_format($mt['expense'], 2) ?> ريال</span></td>
                                <td>
                                    <strong style="color: <?= ($mt['profit'] >= 0) ? '#38bdf8' : '#f59e0b' ?>;">
                                        <?= number_format($mt['profit'], 2) ?> ريال
                                    </strong>
                                </td>
                                <td><span class="badge-status status-posted">معتمد</span></td>
                                <td>
                                    <a href="/export_center.php?report_type=comprehensive&date_filter=month&filter_month=<?= date('m', strtotime($mt['month'])) ?>&filter_year=<?= date('Y', strtotime($mt['month'])) ?>" class="btn-enterprise btn-enterprise-info" style="padding: 4px 10px; font-size: 12px;" target="_blank">
                                        📄 تصدير الشهر
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- نافذة إضافة قيد يومي جديد (Double-Entry Modal) -->
<div id="modalNewJournalEntry" class="enterprise-modal-overlay" style="display: none;">
    <div class="enterprise-modal-card">
        <div class="modal-header">
            <h3>➕ إنشاء قيد محاسبي مزدوج جديد</h3>
            <button type="button" class="close-modal-btn" onclick="closeNewJournalModal()">&times;</button>
        </div>
        <form method="POST" action="manger.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create_journal_entry">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div>
                    <label>تاريخ القيد *</label>
                    <input type="date" name="entry_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div>
                    <label>مرفق الفاتورة / السند (اختياري)</label>
                    <input type="file" name="entry_attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.docx,.xlsx">
                </div>
            </div>

            <div style="margin-bottom: 15px;">
                <label>وصف وبيان العملية المحاسبية *</label>
                <input type="text" name="description" class="form-control" placeholder="مثال: سداد مصروفات استضافة الخادم لشهر نوفمبر" required>
            </div>

            <!-- جدول بنود القيد المزدوج -->
            <label style="font-weight: bold; margin-bottom: 8px; display: block;">أطراف وبنود القيد (المدين والدائن) *</label>
            <table class="enterprise-table" id="journalLinesTable">
                <thead>
                    <tr>
                        <th style="width: 40%;">الحساب المالي</th>
                        <th style="width: 25%;">مدين (Debit)</th>
                        <th style="width: 25%;">دائن (Credit)</th>
                        <th style="width: 10%;">حذف</th>
                    </tr>
                </thead>
                <tbody id="journalLinesBody">
                    <!-- سطر 1 (الطرف المدين افتراضياً) -->
                    <tr>
                        <td>
                            <select name="lines[0][account_id]" class="form-control" required>
                                <option value="">-- اختر الحساب --</option>
                                <?php foreach ($chart_accounts as $a): ?>
                                    <option value="<?= $a['account_id'] ?>"><?= $a['account_code'] ?> - <?= htmlspecialchars($a['account_name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="number" step="0.01" name="lines[0][debit]" class="form-control line-debit" value="0.00" oninput="calculateJournalBalance()"></td>
                        <td><input type="number" step="0.01" name="lines[0][credit]" class="form-control line-credit" value="0.00" oninput="calculateJournalBalance()"></td>
                        <td></td>
                    </tr>
                    <!-- سطر 2 (الطرف الدائن افتراضياً) -->
                    <tr>
                        <td>
                            <select name="lines[1][account_id]" class="form-control" required>
                                <option value="">-- اختر الحساب --</option>
                                <?php foreach ($chart_accounts as $a): ?>
                                    <option value="<?= $a['account_id'] ?>"><?= $a['account_code'] ?> - <?= htmlspecialchars($a['account_name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="number" step="0.01" name="lines[1][debit]" class="form-control line-debit" value="0.00" oninput="calculateJournalBalance()"></td>
                        <td><input type="number" step="0.01" name="lines[1][credit]" class="form-control line-credit" value="0.00" oninput="calculateJournalBalance()"></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>

            <div style="margin: 10px 0;">
                <button type="button" class="btn-enterprise btn-enterprise-info" style="padding: 5px 12px; font-size: 13px;" onclick="addJournalLineRow()">+ إضافة طرف إضافي للقيد</button>
            </div>

            <!-- شريط ميزان توازن القيد -->
            <div id="journalBalanceBar" style="padding: 12px 16px; border-radius: 8px; margin: 15px 0; background: #091022; border: 1px solid #1e293b; display: flex; justify-content: space-between; align-items: center; font-weight: bold;">
                <div>إجمالي المدين: <span id="sumDebit" style="color: #38bdf8;">0.00</span> ريال</div>
                <div>إجمالي الدائن: <span id="sumCredit" style="color: #10b981;">0.00</span> ريال</div>
                <div id="balanceStatusText" style="color: #ef4444;">القيد غير متوازن! الفرق: 0.00</div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button type="button" class="btn-enterprise" onclick="closeNewJournalModal()">إلغاء</button>
                <button type="submit" id="btnSubmitJournal" class="btn-enterprise btn-enterprise-primary" disabled>اعتماد وترحيل القيد المحاسبي</button>
            </div>
        </form>
    </div>
</div>

<!-- نافذة إضافة حساب جديد في دليل الحسابات -->
<div id="modalNewAccount" class="enterprise-modal-overlay" style="display: none;">
    <div class="enterprise-modal-card" style="max-width: 550px;">
        <div class="modal-header">
            <h3>📂 إضافة حساب جديد في دليل الحسابات</h3>
            <button type="button" class="close-modal-btn" onclick="closeNewAccountModal()">&times;</button>
        </div>
        <form method="POST" action="manger.php">
            <input type="hidden" name="action" value="add_chart_account">
            
            <div style="margin-bottom: 12px;">
                <label>رمز / كود الحساب الفريد *</label>
                <input type="text" name="account_code" class="form-control" placeholder="مثال: 5050" required>
            </div>

            <div style="margin-bottom: 12px;">
                <label>اسم الحساب المحاسبي *</label>
                <input type="text" name="account_name" class="form-control" placeholder="مثال: مصروفات الدعاية والتسويق" required>
            </div>

            <div style="margin-bottom: 12px;">
                <label>نوع وتصنيف الحساب *</label>
                <select name="account_type" class="form-control" required>
                    <option value="asset">أصول (Asset)</option>
                    <option value="liability">التزامات (Liability)</option>
                    <option value="equity">حقوق ملكية (Equity)</option>
                    <option value="revenue">إيرادات (Revenue)</option>
                    <option value="expense" selected>مصروفات (Expense)</option>
                </select>
            </div>

            <div style="margin-bottom: 12px;">
                <label>الحساب الرئيسي (اختياري للحسابات الفرعية)</label>
                <select name="parent_id" class="form-control">
                    <option value="">-- بدون حساب رئيسي (مستوى رئيسي) --</option>
                    <?php foreach ($chart_accounts as $a): ?>
                        <option value="<?= $a['account_id'] ?>"><?= $a['account_code'] ?> - <?= htmlspecialchars($a['account_name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="margin-bottom: 18px;">
                <label>بيان وتفاصيل الحساب</label>
                <textarea name="description" class="form-control" rows="2" placeholder="ملاحظات توضيحية حول استخدام هذا الحساب"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn-enterprise" onclick="closeNewAccountModal()">إلغاء</button>
                <button type="submit" class="btn-enterprise btn-enterprise-primary">حفظ وإضافة الحساب</button>
            </div>
        </form>
    </div>
</div>

<script>
function switchAccTab(tabId, btn) {
    document.querySelectorAll('.acc-subview').forEach(function(el){ el.classList.remove('active'); });
    document.querySelectorAll('.enterprise-subtabs .subtab-btn').forEach(function(el){ el.classList.remove('active'); });
    var target = document.getElementById(tabId);
    if (target) target.classList.add('active');
    if (btn) btn.classList.add('active');
}

function openNewJournalModal() { document.getElementById('modalNewJournalEntry').style.display = 'flex'; calculateJournalBalance(); }
function closeNewJournalModal() { document.getElementById('modalNewJournalEntry').style.display = 'none'; }
function openNewAccountModal() { document.getElementById('modalNewAccount').style.display = 'flex'; }
function closeNewAccountModal() { document.getElementById('modalNewAccount').style.display = 'none'; }

var journalLineIndex = 2;
function addJournalLineRow() {
    var tbody = document.getElementById('journalLinesBody');
    var tr = document.createElement('tr');
    tr.innerHTML = `
        <td>
            <select name="lines[${journalLineIndex}][account_id]" class="form-control" required>
                <option value="">-- اختر الحساب --</option>
                <?php foreach ($chart_accounts as $a): ?>
                    <option value="<?= $a['account_id'] ?>"><?= $a['account_code'] ?> - <?= addslashes(htmlspecialchars($a['account_name'], ENT_QUOTES, 'UTF-8')) ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td><input type="number" step="0.01" name="lines[${journalLineIndex}][debit]" class="form-control line-debit" value="0.00" oninput="calculateJournalBalance()"></td>
        <td><input type="number" step="0.01" name="lines[${journalLineIndex}][credit]" class="form-control line-credit" value="0.00" oninput="calculateJournalBalance()"></td>
        <td><button type="button" class="btn-enterprise btn-enterprise-danger" style="padding: 4px 8px;" onclick="this.closest('tr').remove(); calculateJournalBalance();">✕</button></td>
    `;
    tbody.appendChild(tr);
    journalLineIndex++;
    calculateJournalBalance();
}

function calculateJournalBalance() {
    var debits = document.querySelectorAll('.line-debit');
    var credits = document.querySelectorAll('.line-credit');
    var totalDebit = 0.0;
    var totalCredit = 0.0;

    debits.forEach(function(input){ totalDebit += parseFloat(input.value) || 0; });
    credits.forEach(function(input){ totalCredit += parseFloat(input.value) || 0; });

    document.getElementById('sumDebit').innerText = totalDebit.toFixed(2);
    document.getElementById('sumCredit').innerText = totalCredit.toFixed(2);

    var diff = Math.abs(totalDebit - totalCredit);
    var statusText = document.getElementById('balanceStatusText');
    var submitBtn = document.getElementById('btnSubmitJournal');

    if (diff < 0.01 && totalDebit > 0) {
        statusText.style.color = '#10b981';
        statusText.innerHTML = '✔ القيد متوازن ومستوفٍ لشروط الترحيل';
        submitBtn.disabled = false;
        submitBtn.style.opacity = '1';
        submitBtn.style.cursor = 'pointer';
    } else {
        statusText.style.color = '#ef4444';
        statusText.innerHTML = '⚠ القيد غير متوازن! الفرق: ' + diff.toFixed(2) + ' ريال';
        submitBtn.disabled = true;
        submitBtn.style.opacity = '0.5';
        submitBtn.style.cursor = 'not-allowed';
    }
}
</script>
