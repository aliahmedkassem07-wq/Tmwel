<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
$user = require_role(['admin', 'project_owner', 'analyst']);
$canWrite = in_array($user['role'], ['admin', 'project_owner'], true);
render_layout_start('إدارة الإيرادات', 'revenues', $user);
?>

<div class="kpi-grid">
    <div class="kpi-card kpi-navy">
        <div class="kpi-label"><span>عدد بنود الإيرادات</span><span>💵</span></div>
        <div class="kpi-value" id="revCount">0</div>
    </div>
    <div class="kpi-card kpi-green">
        <div class="kpi-label"><span>إجمالي الإيرادات المعروضة</span><span>📈</span></div>
        <div class="kpi-value" id="revTotal">0.00 ج.م</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">سجل إيرادات المشروعات</h2>
        <?php if ($canWrite): ?>
            <button type="button" class="btn btn-primary" onclick="openRevenueModal()">+ تسجيل إيراد جديد</button>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="table-toolbar">
            <div class="toolbar-filters">
                <input type="text" id="revSearch" class="form-control" style="max-width:250px;" placeholder="بحث بالمصدر أو الوصف أو المشروع...">
                <select id="revProjectFilter" class="form-control" style="max-width:220px;">
                    <option value="">كل المشروعات</option>
                </select>
                <select id="revSourceFilter" class="form-control" style="max-width:200px;">
                    <option value="">كل مصادر الإيرادات</option>
                    <?php foreach (get_revenue_sources() as $s): ?>
                        <option value="<?= e($s) ?>"><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="revenuesTable">
                <thead>
                    <tr>
                        <th data-sort="project_name">المشروع المرتبط</th>
                        <th data-sort="revenue_source">مصدر الإيراد</th>
                        <th data-sort="amount">القيمة</th>
                        <th data-sort="revenue_date">التاريخ</th>
                        <th>الوصف</th>
                        <th data-sort="recorded_by_name">سُجل بواسطة</th>
                        <?php if ($canWrite): ?><th>الإجراءات</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody id="revenuesBody">
                    <tr><td colspan="7" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="revenuesPagination" class="pagination-bar"></div>
    </div>
</div>

<?php if ($canWrite): ?>
<div id="revenueModal" class="modal-backdrop">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="revenueModalTitle">تسجيل إيراد</h3>
            <button type="button" class="modal-close" data-close-modal="revenueModal">✕</button>
        </div>
        <form id="revenueForm">
            <div class="modal-body">
                <input type="hidden" id="revId">
                <div class="form-grid">
                    <div class="form-group full">
                        <label class="form-label">المشروع المرتبط *</label>
                        <select id="revProjectId" class="form-control" required></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">مصدر الإيراد *</label>
                        <select id="revSource" class="form-control" required>
                            <?php foreach (get_revenue_sources() as $s): ?>
                                <option value="<?= e($s) ?>"><?= e($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">القيمة (ج.م) *</label>
                        <input type="number" step="0.01" min="0.01" id="revAmount" class="form-control" required>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">تاريخ الإيراد *</label>
                        <input type="date" id="revDate" class="form-control" required>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">الوصف والتفاصيل</label>
                        <textarea id="revDesc" class="form-control"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="revenueModal">إلغاء</button>
                <button type="submit" class="btn btn-primary">حفظ الإيراد</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
const canWriteRevenues = <?= json_encode($canWrite) ?>;
let allRevenues = [];
let projectsList = [];
let sortState = { key: 'revenue_date', dir: 'desc' };
let currentPage = 1;

async function loadRevenues() {
    try {
        const res = await App.api('api/revenues.php');
        allRevenues = res.revenues || [];
        projectsList = res.projects || [];

        const filterSel = document.getElementById('revProjectFilter');
        filterSel.innerHTML = '<option value="">كل المشروعات</option>' +
            projectsList.map(p => `<option value="${p.id}">${App.escapeHtml(p.name)}</option>`).join('');

        const formSel = document.getElementById('revProjectId');
        if (formSel) {
            formSel.innerHTML = projectsList.length
                ? projectsList.map(p => `<option value="${p.id}">${App.escapeHtml(p.name)}</option>`).join('')
                : '<option value="">أضف مشروعًا أولًا</option>';
        }
        renderRevenues();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function renderRevenues() {
    const q = document.getElementById('revSearch').value.trim().toLowerCase();
    const pid = document.getElementById('revProjectFilter').value;
    const src = document.getElementById('revSourceFilter').value;

    let rows = allRevenues.filter(r => {
        const matchQ = !q || [r.revenue_source, r.description, r.project_name].some(v => String(v || '').toLowerCase().includes(q));
        const matchP = !pid || String(r.project_id) === pid;
        const matchS = !src || r.revenue_source === src;
        return matchQ && matchP && matchS;
    });

    rows = App.sortArray(rows, sortState.key, sortState.dir);
    document.getElementById('revCount').textContent = rows.length;
    const total = rows.reduce((sum, x) => sum + Number(x.amount || 0), 0);
    document.getElementById('revTotal').textContent = App.formatMoney(total);

    const pageInfo = App.paginate(rows, currentPage, 10);
    currentPage = pageInfo.page;
    App.renderPagination('revenuesPagination', pageInfo, (p) => { currentPage = p; renderRevenues(); });

    const tbody = document.getElementById('revenuesBody');
    if (!pageInfo.items.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:var(--text-muted)">لا توجد إيرادات مطابقة.</td></tr>';
        return;
    }

    tbody.innerHTML = pageInfo.items.map(r => `
        <tr>
            <td><strong>${App.escapeHtml(r.project_name)}</strong></td>
            <td><span class="badge badge-success">${App.escapeHtml(r.revenue_source)}</span></td>
            <td class="text-profit"><strong>${App.formatMoney(r.amount)}</strong></td>
            <td>${App.escapeHtml(r.revenue_date)}</td>
            <td>${App.escapeHtml(r.description || '—')}</td>
            <td>${App.escapeHtml(r.recorded_by_name)}</td>
            ${canWriteRevenues ? `
                <td>
                    <div class="actions-cell">
                        <button type="button" class="btn btn-sm btn-primary" onclick="openRevenueModal(${r.id})">تعديل</button>
                        <button type="button" class="btn btn-sm btn-danger-outline" onclick="deleteRevenue(${r.id})">حذف</button>
                    </div>
                </td>
            ` : ''}
        </tr>
    `).join('');
}

function openRevenueModal(id = null) {
    if (!canWriteRevenues) return;
    if (!id && !projectsList.length) {
        App.toast('يجب إنشاء مشروع أولًا قبل تسجيل الإيرادات.', 'error');
        return;
    }
    document.getElementById('revenueForm').reset();
    document.getElementById('revId').value = id || '';
    if (id) {
        const r = allRevenues.find(x => Number(x.id) === Number(id));
        if (!r) return;
        document.getElementById('revenueModalTitle').textContent = 'تعديل سجل الإيراد';
        document.getElementById('revProjectId').value = r.project_id;
        document.getElementById('revSource').value = r.revenue_source;
        document.getElementById('revAmount').value = r.amount;
        document.getElementById('revDate').value = r.revenue_date;
        document.getElementById('revDesc').value = r.description || '';
    } else {
        document.getElementById('revenueModalTitle').textContent = 'تسجيل إيراد جديد';
        document.getElementById('revDate').value = new Date().toISOString().slice(0, 10);
    }
    App.openModal('revenueModal');
}

async function deleteRevenue(id) {
    if (!confirm('هل تريد حذف هذا الإيراد؟')) return;
    try {
        const res = await App.api('api/revenues.php', { method: 'DELETE', body: { id } });
        App.toast(res.message);
        loadRevenues();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    ['revSearch', 'revProjectFilter', 'revSourceFilter'].forEach(id => {
        document.getElementById(id).addEventListener('input', renderRevenues);
        document.getElementById(id).addEventListener('change', renderRevenues);
    });

    const form = document.getElementById('revenueForm');
    if (form) {
        form.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const id = document.getElementById('revId').value;
            const payload = {
                id: id ? Number(id) : undefined,
                project_id: document.getElementById('revProjectId').value,
                revenue_source: document.getElementById('revSource').value,
                amount: document.getElementById('revAmount').value,
                revenue_date: document.getElementById('revDate').value,
                description: document.getElementById('revDesc').value,
            };
            try {
                const res = await App.api('api/revenues.php', { method: id ? 'PUT' : 'POST', body: payload });
                App.toast(res.message);
                App.closeModal('revenueModal');
                loadRevenues();
            } catch (err) {
                App.toast(err.message, 'error');
            }
        });
    }

    App.bindTableSort('revenuesTable', (key, dir) => { sortState = { key, dir }; renderRevenues(); });
    loadRevenues();
});
</script>

<?php render_layout_end(); ?>
