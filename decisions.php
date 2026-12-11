<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
$user = require_login();
$canDecide = in_array($user['role'], ['admin', 'entity_rep'], true);
render_layout_start('قرارات التمويل الرسمية', 'decisions', $user);
?>

<?php if ($canDecide): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">إصدار / تحديث قرار تمويل لطلب</h2>
    </div>
    <div class="card-body">
        <form id="decisionForm">
            <div class="form-grid">
                <div class="form-group full">
                    <label class="form-label">اختر طلب التمويل *</label>
                    <select id="decRequestId" class="form-control" required></select>
                    <small id="decRequestHint" style="color:var(--text-muted);"></small>
                </div>
                <div class="form-group">
                    <label class="form-label">القرار النهائي *</label>
                    <select id="decType" class="form-control" required>
                        <?php foreach (get_decision_labels() as $k => $lbl): ?>
                            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">المبلغ المعتمد (ج.م)</label>
                    <input type="number" step="0.01" min="0" id="decAmount" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">المدة المعتمدة (شهور)</label>
                    <input type="number" min="0" id="decMonths" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">معدل العائد السنوي (%)</label>
                    <input type="number" step="0.01" min="0" id="decRate" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">تاريخ القرار *</label>
                    <input type="date" id="decDate" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group full">
                    <label class="form-label">حيثيات وملاحظات القرار *</label>
                    <textarea id="decNotes" class="form-control" required></textarea>
                </div>
                <div class="form-group full">
                    <label class="form-label">شروط الصرف / الضمانات (في حال الموافقة المشروطة أو النهائية)</label>
                    <textarea id="decConditions" class="form-control"></textarea>
                </div>
            </div>
            <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                <button type="submit" class="btn btn-primary">اعتماد القرار الرسمي</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">سجل قرارات التمويل الصادرة</h2>
    </div>
    <div class="card-body">
        <div class="table-toolbar">
            <div class="toolbar-filters">
                <input type="text" id="decSearch" class="form-control" style="max-width:260px;" placeholder="بحث برقم الطلب أو المشروع أو الجهة...">
                <select id="decStatusFilter" class="form-control" style="max-width:190px;">
                    <option value="">كل القرارات</option>
                    <?php foreach (get_decision_labels() as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="decisionsTable">
                <thead>
                    <tr>
                        <th data-sort="request_code">رقم الطلب</th>
                        <th data-sort="project_name">المشروع</th>
                        <th data-sort="entity_name">جهة التمويل</th>
                        <th data-sort="decision">القرار</th>
                        <th data-sort="approved_amount">المبلغ المعتمد</th>
                        <th data-sort="approved_months">المدة</th>
                        <th data-sort="annual_rate_percent">العائد %</th>
                        <th data-sort="rep_name">ممثل الجهة</th>
                        <th data-sort="decision_date">تاريخ القرار</th>
                        <th>ملاحظات</th>
                    </tr>
                </thead>
                <tbody id="decisionsBody">
                    <tr><td colspan="10" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="decisionsPagination" class="pagination-bar"></div>
    </div>
</div>

<script>
const canDecide = <?= json_encode($canDecide) ?>;
let allDecisions = [];
let readyRequests = [];
let sortState = { key: 'decision_date', dir: 'desc' };
let currentPage = 1;

async function loadDecisions() {
    try {
        const res = await App.api('api/decisions.php');
        allDecisions = res.decisions || [];
        readyRequests = res.ready_requests || [];

        if (canDecide) {
            const sel = document.getElementById('decRequestId');
            sel.innerHTML = readyRequests.length
                ? readyRequests.map(r => `<option value="${r.id}">${App.escapeHtml(r.request_code)} — ${App.escapeHtml(r.project_name)} (${App.formatMoney(r.requested_amount)})</option>`).join('')
                : '<option value="">لا توجد طلبات متاحة</option>';
            const urlReq = new URLSearchParams(window.location.search).get('request_id');
            if (urlReq && readyRequests.some(r => String(r.id) === urlReq)) {
                sel.value = urlReq;
            }
            onDecisionRequestChange();
        }
        renderDecisions();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function onDecisionRequestChange() {
    if (!canDecide) return;
    const reqId = Number(document.getElementById('decRequestId').value || 0);
    const req = readyRequests.find(r => Number(r.id) === reqId);
    if (!req) return;
    const existing = allDecisions.find(d => Number(d.funding_request_id) === reqId);

    document.getElementById('decRequestHint').textContent = req.recommendation
        ? `توصية المحلل: ${req.recommendation} | درجة السداد: ${req.repayment_capacity_score}/100 | القسط التقديري: ${App.formatMoney(req.expected_monthly_installment)}`
        : 'تنبيه: هذا الطلب لم يصدر له تحليل مالي بعد.';

    if (existing) {
        document.getElementById('decType').value = existing.decision;
        document.getElementById('decAmount').value = existing.approved_amount;
        document.getElementById('decMonths').value = existing.approved_months;
        document.getElementById('decRate').value = existing.annual_rate_percent;
        document.getElementById('decDate').value = existing.decision_date;
        document.getElementById('decNotes').value = existing.decision_notes;
        document.getElementById('decConditions').value = existing.conditions_text || '';
    } else {
        document.getElementById('decAmount').value = req.requested_amount;
        document.getElementById('decMonths').value = req.repayment_months;
        document.getElementById('decRate').value = req.entity_rate;
        document.getElementById('decNotes').value = '';
        document.getElementById('decConditions').value = '';
    }
}

function renderDecisions() {
    const q = document.getElementById('decSearch').value.trim().toLowerCase();
    const st = document.getElementById('decStatusFilter').value;

    let rows = allDecisions.filter(d => {
        const matchQ = !q || [d.request_code, d.project_name, d.entity_name, d.rep_name].some(v => String(v || '').toLowerCase().includes(q));
        const matchS = !st || d.decision === st;
        return matchQ && matchS;
    });

    rows = App.sortArray(rows, sortState.key, sortState.dir);
    const pageInfo = App.paginate(rows, currentPage, 8);
    currentPage = pageInfo.page;
    App.renderPagination('decisionsPagination', pageInfo, (p) => { currentPage = p; renderDecisions(); });

    const tbody = document.getElementById('decisionsBody');
    if (!pageInfo.items.length) {
        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;color:var(--text-muted)">لا توجد قرارات تمويل مسجلة.</td></tr>';
        return;
    }

    tbody.innerHTML = pageInfo.items.map(d => `
        <tr>
            <td><strong>${App.escapeHtml(d.request_code)}</strong></td>
            <td>${App.escapeHtml(d.project_name)}</td>
            <td>${App.escapeHtml(d.entity_name)}</td>
            <td>${App.statusBadge(d.decision)}</td>
            <td><strong>${App.formatMoney(d.approved_amount)}</strong></td>
            <td>${d.approved_months} شهرًا</td>
            <td>${d.annual_rate_percent}%</td>
            <td>${App.escapeHtml(d.rep_name)}</td>
            <td>${App.escapeHtml(d.decision_date)}</td>
            <td style="max-width:220px;"><small>${App.escapeHtml(d.decision_notes)}</small></td>
        </tr>
    `).join('');
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('decSearch').addEventListener('input', renderDecisions);
    document.getElementById('decStatusFilter').addEventListener('change', renderDecisions);

    if (canDecide) {
        document.getElementById('decRequestId').addEventListener('change', onDecisionRequestChange);
        document.getElementById('decType').addEventListener('change', () => {
            if (document.getElementById('decType').value === 'rejected') {
                document.getElementById('decAmount').value = 0;
                document.getElementById('decMonths').value = 0;
            }
        });
        document.getElementById('decisionForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const res = await App.api('api/decisions.php', {
                    method: 'POST',
                    body: {
                        funding_request_id: document.getElementById('decRequestId').value,
                        decision: document.getElementById('decType').value,
                        approved_amount: document.getElementById('decAmount').value,
                        approved_months: document.getElementById('decMonths').value,
                        annual_rate_percent: document.getElementById('decRate').value,
                        decision_date: document.getElementById('decDate').value,
                        decision_notes: document.getElementById('decNotes').value,
                        conditions_text: document.getElementById('decConditions').value,
                    }
                });
                App.toast(res.message);
                loadDecisions();
            } catch (err) {
                App.toast(err.message, 'error');
            }
        });
    }

    App.bindTableSort('decisionsTable', (key, dir) => { sortState = { key, dir }; renderDecisions(); });
    loadDecisions();
});
</script>

<?php render_layout_end(); ?>
