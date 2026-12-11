<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
$user = require_login();
$canCollect = in_array($user['role'], ['admin', 'entity_rep'], true);
render_layout_start('متابعة سداد الأقساط والتحصيل', 'repayments', $user);
?>

<div class="kpi-grid">
    <div class="kpi-card kpi-navy">
        <div class="kpi-label"><span>إجمالي الأقساط المستحقة</span><span>💳</span></div>
        <div class="kpi-value" id="repTotalDue">0.00 ج.م</div>
    </div>
    <div class="kpi-card kpi-green">
        <div class="kpi-label"><span>إجمالي المبالغ المسددة فعليًا</span><span>✅</span></div>
        <div class="kpi-value" id="repTotalPaid">0.00 ج.م</div>
    </div>
    <div class="kpi-card kpi-amber">
        <div class="kpi-label"><span>الرصيد المتبقي للسداد</span><span>⏳</span></div>
        <div class="kpi-value" id="repTotalRemaining">0.00 ج.م</div>
    </div>
    <div class="kpi-card kpi-red">
        <div class="kpi-label"><span>أقساط متأخرة</span><span>⚠️</span></div>
        <div class="kpi-value" id="repOverdueCount">0</div>
    </div>
</div>

<?php if ($canCollect): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">توليد جدول السداد لعقد تمويل معتمد</h2>
    </div>
    <div class="card-body">
        <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="flex:1;min-width:260px;">
                <label class="form-label">اختر طلب التمويل المعتمد</label>
                <select id="genRequestId" class="form-control"></select>
            </div>
            <button type="button" class="btn btn-primary" onclick="generateSchedule()">توليد / استكمال جدول الأقساط</button>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">سجل الأقساط وحالات السداد</h2>
    </div>
    <div class="card-body">
        <div class="table-toolbar">
            <div class="toolbar-filters">
                <input type="text" id="repSearch" class="form-control" style="max-width:250px;" placeholder="بحث برقم الطلب أو المشروع...">
                <select id="repRequestFilter" class="form-control" style="max-width:240px;">
                    <option value="">كل العقود المعتمدة</option>
                </select>
                <select id="repStatusFilter" class="form-control" style="max-width:180px;">
                    <option value="">كل الحالات</option>
                    <?php foreach (get_repayment_statuses() as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="repaymentsTable">
                <thead>
                    <tr>
                        <th data-sort="request_code">رقم الطلب</th>
                        <th data-sort="project_name">المشروع</th>
                        <th data-sort="installment_number">رقم القسط</th>
                        <th data-sort="due_date">تاريخ الاستحقاق</th>
                        <th data-sort="due_amount">القيمة المستحقة</th>
                        <th data-sort="paid_amount">المبلغ المسدد</th>
                        <th data-sort="paid_date">تاريخ السداد</th>
                        <th>وسيلة السداد / المرجع</th>
                        <th data-sort="status">الحالة</th>
                        <?php if ($canCollect): ?><th>تسجيل السداد</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody id="repaymentsBody">
                    <tr><td colspan="10" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="repaymentsPagination" class="pagination-bar"></div>
    </div>
</div>

<?php if ($canCollect): ?>
<div id="paymentModal" class="modal-backdrop">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="paymentModalTitle">تسجيل سداد قسط</h3>
            <button type="button" class="modal-close" data-close-modal="paymentModal">✕</button>
        </div>
        <form id="paymentForm">
            <div class="modal-body">
                <input type="hidden" id="payId">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">المبلغ المسدد (ج.م) *</label>
                        <input type="number" step="0.01" min="0" id="payAmount" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">تاريخ السداد</label>
                        <input type="date" id="payDate" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">وسيلة السداد</label>
                        <select id="payMethod" class="form-control">
                            <option value="تحويل بنكي">تحويل بنكي</option>
                            <option value="إيداع نقدي">إيداع نقدي</option>
                            <option value="شيك">شيك</option>
                            <option value="خصم مباشر">خصم مباشر</option>
                            <option value="دفع إلكتروني">دفع إلكتروني</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">رقم المرجع / الإيصال</label>
                        <input type="text" id="payRef" class="form-control">
                    </div>
                    <div class="form-group full">
                        <label class="form-label">حالة القسط *</label>
                        <select id="payStatus" class="form-control" required>
                            <?php foreach (get_repayment_statuses() as $k => $lbl): ?>
                                <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">ملاحظات</label>
                        <textarea id="payNotes" class="form-control"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="paymentModal">إلغاء</button>
                <button type="submit" class="btn btn-primary">حفظ بيانات السداد</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
const canCollect = <?= json_encode($canCollect) ?>;
let allRepayments = [];
let approvedRequests = [];
let sortState = { key: 'due_date', dir: 'asc' };
let currentPage = 1;

async function loadRepayments() {
    try {
        const res = await App.api('api/repayments.php');
        allRepayments = res.repayments || [];
        approvedRequests = res.approved_requests || [];

        const filterSel = document.getElementById('repRequestFilter');
        filterSel.innerHTML = '<option value="">كل العقود المعتمدة</option>' +
            approvedRequests.map(r => `<option value="${r.id}">${App.escapeHtml(r.request_code)} — ${App.escapeHtml(r.project_name)}</option>`).join('');

        const genSel = document.getElementById('genRequestId');
        if (genSel) {
            genSel.innerHTML = approvedRequests.length
                ? approvedRequests.map(r => `<option value="${r.id}">${App.escapeHtml(r.request_code)} — ${App.escapeHtml(r.project_name)} (${App.formatMoney(r.approved_amount)} / ${r.approved_months} شهرًا)</option>`).join('')
                : '<option value="">لا توجد طلبات معتمدة بعد</option>';
        }
        renderRepayments();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function renderRepayments() {
    const q = document.getElementById('repSearch').value.trim().toLowerCase();
    const reqId = document.getElementById('repRequestFilter').value;
    const status = document.getElementById('repStatusFilter').value;

    let rows = allRepayments.filter(r => {
        const matchQ = !q || [r.request_code, r.project_name, r.owner_name, r.reference_no].some(v => String(v || '').toLowerCase().includes(q));
        const matchR = !reqId || String(r.funding_request_id) === reqId;
        const matchS = !status || r.status === status;
        return matchQ && matchR && matchS;
    });

    const totalDue = rows.reduce((s, x) => s + Number(x.due_amount || 0), 0);
    const totalPaid = rows.reduce((s, x) => s + Number(x.paid_amount || 0), 0);
    const overdue = rows.filter(x => x.status === 'overdue').length;

    document.getElementById('repTotalDue').textContent = App.formatMoney(totalDue);
    document.getElementById('repTotalPaid').textContent = App.formatMoney(totalPaid);
    document.getElementById('repTotalRemaining').textContent = App.formatMoney(Math.max(0, totalDue - totalPaid));
    document.getElementById('repOverdueCount').textContent = overdue;

    rows = App.sortArray(rows, sortState.key, sortState.dir);
    const pageInfo = App.paginate(rows, currentPage, 12);
    currentPage = pageInfo.page;
    App.renderPagination('repaymentsPagination', pageInfo, (p) => { currentPage = p; renderRepayments(); });

    const tbody = document.getElementById('repaymentsBody');
    if (!pageInfo.items.length) {
        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;color:var(--text-muted)">لا توجد أقساط مسجلة مطابقة.</td></tr>';
        return;
    }

    tbody.innerHTML = pageInfo.items.map(r => `
        <tr>
            <td><strong>${App.escapeHtml(r.request_code)}</strong></td>
            <td>${App.escapeHtml(r.project_name)}</td>
            <td>قسط #${r.installment_number}</td>
            <td>${App.escapeHtml(r.due_date)}</td>
            <td><strong>${App.formatMoney(r.due_amount)}</strong></td>
            <td class="${Number(r.paid_amount) > 0 ? 'text-profit' : ''}"><strong>${App.formatMoney(r.paid_amount)}</strong></td>
            <td>${App.escapeHtml(r.paid_date || '—')}</td>
            <td><small>${App.escapeHtml(r.payment_method || '—')} ${r.reference_no ? '<br>' + App.escapeHtml(r.reference_no) : ''}</small></td>
            <td>${App.statusBadge(r.status)}</td>
            ${canCollect ? `<td><button type="button" class="btn btn-sm btn-primary" onclick="openPaymentModal(${r.id})">تسجيل سداد</button></td>` : ''}
        </tr>
    `).join('');
}

async function generateSchedule() {
    const reqId = document.getElementById('genRequestId')?.value;
    if (!reqId) {
        App.toast('لا يوجد طلب تمويل معتمد محدد.', 'error');
        return;
    }
    try {
        const res = await App.api('api/repayments.php', {
            method: 'POST',
            body: { action: 'generate', funding_request_id: reqId }
        });
        App.toast(res.message);
        loadRepayments();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function openPaymentModal(id) {
    const r = allRepayments.find(x => Number(x.id) === Number(id));
    if (!r) return;
    document.getElementById('payId').value = r.id;
    document.getElementById('paymentModalTitle').textContent = `تسجيل سداد القسط #${r.installment_number} (${r.request_code})`;
    document.getElementById('payAmount').value = Number(r.paid_amount) > 0 ? r.paid_amount : r.due_amount;
    document.getElementById('payDate').value = r.paid_date || new Date().toISOString().slice(0, 10);
    if (r.payment_method) document.getElementById('payMethod').value = r.payment_method;
    document.getElementById('payRef').value = r.reference_no || '';
    document.getElementById('payStatus').value = r.status === 'pending' ? 'paid' : r.status;
    document.getElementById('payNotes').value = r.notes || '';
    App.openModal('paymentModal');
}

document.addEventListener('DOMContentLoaded', () => {
    ['repSearch', 'repRequestFilter', 'repStatusFilter'].forEach(id => {
        document.getElementById(id).addEventListener('input', renderRepayments);
        document.getElementById(id).addEventListener('change', renderRepayments);
    });

    document.getElementById('paymentForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await App.api('api/repayments.php', {
                method: 'PUT',
                body: {
                    id: document.getElementById('payId').value,
                    paid_amount: document.getElementById('payAmount').value,
                    paid_date: document.getElementById('payDate').value,
                    payment_method: document.getElementById('payMethod').value,
                    reference_no: document.getElementById('payRef').value,
                    status: document.getElementById('payStatus').value,
                    notes: document.getElementById('payNotes').value,
                }
            });
            App.toast(res.message);
            App.closeModal('paymentModal');
            loadRepayments();
        } catch (err) {
            App.toast(err.message, 'error');
        }
    });

    App.bindTableSort('repaymentsTable', (key, dir) => { sortState = { key, dir }; renderRepayments(); });
    loadRepayments();
});
</script>

<?php render_layout_end(); ?>
