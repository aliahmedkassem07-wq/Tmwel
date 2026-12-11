<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
$user = require_role(['admin', 'project_owner', 'analyst']);
$canWrite = in_array($user['role'], ['admin', 'project_owner'], true);
render_layout_start('إدارة المصروفات', 'expenses', $user);
?>

<div class="kpi-grid">
    <div class="kpi-card kpi-navy">
        <div class="kpi-label"><span>عدد بنود المصروفات</span><span>🧾</span></div>
        <div class="kpi-value" id="expCount">0</div>
    </div>
    <div class="kpi-card kpi-red">
        <div class="kpi-label"><span>إجمالي المصروفات المعروضة</span><span>💸</span></div>
        <div class="kpi-value" id="expTotal">0.00 ج.م</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">سجل مصروفات المشروعات</h2>
        <?php if ($canWrite): ?>
            <button type="button" class="btn btn-primary" onclick="openExpenseModal()">+ تسجيل مصروف جديد</button>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="table-toolbar">
            <div class="toolbar-filters">
                <input type="text" id="expSearch" class="form-control" style="max-width:250px;" placeholder="بحث بالنوع أو الوصف أو المشروع...">
                <select id="expProjectFilter" class="form-control" style="max-width:220px;">
                    <option value="">كل المشروعات</option>
                </select>
                <select id="expTypeFilter" class="form-control" style="max-width:200px;">
                    <option value="">كل أنواع المصروفات</option>
                    <?php foreach (get_expense_types() as $t): ?>
                        <option value="<?= e($t) ?>"><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="expensesTable">
                <thead>
                    <tr>
                        <th data-sort="project_name">المشروع المرتبط</th>
                        <th data-sort="expense_type">نوع المصروف</th>
                        <th data-sort="amount">القيمة</th>
                        <th data-sort="expense_date">التاريخ</th>
                        <th>الوصف</th>
                        <th data-sort="recorded_by_name">سُجل بواسطة</th>
                        <?php if ($canWrite): ?><th>الإجراءات</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody id="expensesBody">
                    <tr><td colspan="7" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="expensesPagination" class="pagination-bar"></div>
    </div>
</div>

<?php if ($canWrite): ?>
<div id="expenseModal" class="modal-backdrop">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="expenseModalTitle">تسجيل مصروف</h3>
            <button type="button" class="modal-close" data-close-modal="expenseModal">✕</button>
        </div>
        <form id="expenseForm">
            <div class="modal-body">
                <input type="hidden" id="expId">
                <div class="form-grid">
                    <div class="form-group full">
                        <label class="form-label">المشروع المرتبط *</label>
                        <select id="expProjectId" class="form-control" required></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">نوع المصروف *</label>
                        <select id="expType" class="form-control" required>
                            <?php foreach (get_expense_types() as $t): ?>
                                <option value="<?= e($t) ?>"><?= e($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">القيمة (ج.م) *</label>
                        <input type="number" step="0.01" min="0.01" id="expAmount" class="form-control" required>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">تاريخ المصروف *</label>
                        <input type="date" id="expDate" class="form-control" required>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">الوصف والتفاصيل</label>
                        <textarea id="expDesc" class="form-control"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="expenseModal">إلغاء</button>
                <button type="submit" class="btn btn-primary">حفظ المصروف</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
const canWriteExpenses = <?= json_encode($canWrite) ?>;
let allExpenses = [];
let projectsList = [];
let sortState = { key: 'expense_date', dir: 'desc' };
let currentPage = 1;

async function loadExpenses() {
    try {
        const res = await App.api('api/expenses.php');
        allExpenses = res.expenses || [];
        projectsList = res.projects || [];

        const filterSel = document.getElementById('expProjectFilter');
        filterSel.innerHTML = '<option value="">كل المشروعات</option>' +
            projectsList.map(p => `<option value="${p.id}">${App.escapeHtml(p.name)}</option>`).join('');

        const formSel = document.getElementById('expProjectId');
        if (formSel) {
            formSel.innerHTML = projectsList.length
                ? projectsList.map(p => `<option value="${p.id}">${App.escapeHtml(p.name)}</option>`).join('')
                : '<option value="">أضف مشروعًا أولًا</option>';
        }
        renderExpenses();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function renderExpenses() {
    const q = document.getElementById('expSearch').value.trim().toLowerCase();
    const pid = document.getElementById('expProjectFilter').value;
    const type = document.getElementById('expTypeFilter').value;

    let rows = allExpenses.filter(e => {
        const matchQ = !q || [e.expense_type, e.description, e.project_name].some(v => String(v || '').toLowerCase().includes(q));
        const matchP = !pid || String(e.project_id) === pid;
        const matchT = !type || e.expense_type === type;
        return matchQ && matchP && matchT;
    });

    rows = App.sortArray(rows, sortState.key, sortState.dir);
    document.getElementById('expCount').textContent = rows.length;
    const total = rows.reduce((sum, x) => sum + Number(x.amount || 0), 0);
    document.getElementById('expTotal').textContent = App.formatMoney(total);

    const pageInfo = App.paginate(rows, currentPage, 10);
    currentPage = pageInfo.page;
    App.renderPagination('expensesPagination', pageInfo, (p) => { currentPage = p; renderExpenses(); });

    const tbody = document.getElementById('expensesBody');
    if (!pageInfo.items.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:var(--text-muted)">لا توجد مصروفات مطابقة.</td></tr>';
        return;
    }

    tbody.innerHTML = pageInfo.items.map(e => `
        <tr>
            <td><strong>${App.escapeHtml(e.project_name)}</strong></td>
            <td><span class="badge badge-neutral">${App.escapeHtml(e.expense_type)}</span></td>
            <td class="text-loss"><strong>${App.formatMoney(e.amount)}</strong></td>
            <td>${App.escapeHtml(e.expense_date)}</td>
            <td>${App.escapeHtml(e.description || '—')}</td>
            <td>${App.escapeHtml(e.recorded_by_name)}</td>
            ${canWriteExpenses ? `
                <td>
                    <div class="actions-cell">
                        <button type="button" class="btn btn-sm btn-primary" onclick="openExpenseModal(${e.id})">تعديل</button>
                        <button type="button" class="btn btn-sm btn-danger-outline" onclick="deleteExpense(${e.id})">حذف</button>
                    </div>
                </td>
            ` : ''}
        </tr>
    `).join('');
}

function openExpenseModal(id = null) {
    if (!canWriteExpenses) return;
    if (!id && !projectsList.length) {
        App.toast('يجب إنشاء مشروع أولًا قبل تسجيل المصروفات.', 'error');
        return;
    }
    document.getElementById('expenseForm').reset();
    document.getElementById('expId').value = id || '';
    if (id) {
        const e = allExpenses.find(x => Number(x.id) === Number(id));
        if (!e) return;
        document.getElementById('expenseModalTitle').textContent = 'تعديل سجل المصروف';
        document.getElementById('expProjectId').value = e.project_id;
        document.getElementById('expType').value = e.expense_type;
        document.getElementById('expAmount').value = e.amount;
        document.getElementById('expDate').value = e.expense_date;
        document.getElementById('expDesc').value = e.description || '';
    } else {
        document.getElementById('expenseModalTitle').textContent = 'تسجيل مصروف جديد';
        document.getElementById('expDate').value = new Date().toISOString().slice(0, 10);
    }
    App.openModal('expenseModal');
}

async function deleteExpense(id) {
    if (!confirm('هل تريد حذف هذا المصروف؟')) return;
    try {
        const res = await App.api('api/expenses.php', { method: 'DELETE', body: { id } });
        App.toast(res.message);
        loadExpenses();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    ['expSearch', 'expProjectFilter', 'expTypeFilter'].forEach(id => {
        document.getElementById(id).addEventListener('input', renderExpenses);
        document.getElementById(id).addEventListener('change', renderExpenses);
    });

    const form = document.getElementById('expenseForm');
    if (form) {
        form.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const id = document.getElementById('expId').value;
            const payload = {
                id: id ? Number(id) : undefined,
                project_id: document.getElementById('expProjectId').value,
                expense_type: document.getElementById('expType').value,
                amount: document.getElementById('expAmount').value,
                expense_date: document.getElementById('expDate').value,
                description: document.getElementById('expDesc').value,
            };
            try {
                const res = await App.api('api/expenses.php', { method: id ? 'PUT' : 'POST', body: payload });
                App.toast(res.message);
                App.closeModal('expenseModal');
                loadExpenses();
            } catch (err) {
                App.toast(err.message, 'error');
            }
        });
    }

    App.bindTableSort('expensesTable', (key, dir) => { sortState = { key, dir }; renderExpenses(); });
    loadExpenses();
});
</script>

<?php render_layout_end(); ?>
