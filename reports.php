<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
$user = require_login();
render_layout_start('التقارير المالية والإدارية', 'reports', $user);
?>

<div class="card no-print">
    <div class="card-header">
        <h2 class="card-title">إعداد التقرير وتصديره</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-navy" onclick="window.print()">🖨️ طباعة / حفظ PDF</button>
            <button type="button" class="btn btn-success" onclick="exportNativeExcel()">📊 تصدير Excel (.xls)</button>
            <button type="button" class="btn btn-outline" onclick="exportExcelCsv()">📥 تصدير CSV</button>
        </div>
    </div>
    <div class="card-body">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">نوع التقرير</label>
                <select id="repType" class="form-control">
                    <option value="projects">تقارير المشروعات</option>
                    <option value="requests">تقارير طلبات التمويل</option>
                    <option value="analyses">تقارير التحليل المالي</option>
                    <option value="decisions">تقارير القرارات</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">من تاريخ</label>
                <input type="date" id="repFrom" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">إلى تاريخ</label>
                <input type="date" id="repTo" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">تصفية بالقطاع (للمشروعات)</label>
                <select id="repSector" class="form-control">
                    <option value="">كل القطاعات</option>
                    <?php foreach (get_sector_options() as $sec): ?>
                        <option value="<?= e($sec) ?>"><?= e($sec) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">الحالة / القرار</label>
                <select id="repStatus" class="form-control">
                    <option value="">كل الحالات</option>
                    <option value="active">نشط</option>
                    <option value="under_study">قيد الدراسة</option>
                    <option value="funded">مموّل</option>
                    <option value="pending">جديد / بانتظار المراجعة</option>
                    <option value="analyzed">تم التحليل المالي</option>
                    <option value="approved">مقبول / موافقة نهائية</option>
                    <option value="conditional">موافقة مشروطة</option>
                    <option value="rejected">مرفوض</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">جهة التمويل (للطلبات)</label>
                <select id="repEntity" class="form-control">
                    <option value="">كل جهات التمويل</option>
                </select>
            </div>
        </div>
        <div style="margin-top:14px;display:flex;gap:10px;justify-content:flex-end;">
            <button type="button" class="btn btn-outline" onclick="resetFilters()">إعادة ضبط</button>
            <button type="button" class="btn btn-primary" onclick="loadReport()">عرض التقرير</button>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title" id="reportHeading">تقرير المشروعات</h2>
            <small style="color:var(--text-muted);" id="reportMeta">تاريخ الإصدار: <?= date('Y-m-d') ?></small>
        </div>
        <span class="badge badge-info" id="reportCountBadge">0 سجل</span>
    </div>
    <div class="card-body">
        <div class="alert alert-info" style="font-size:12px;">
            <?= e(ANALYTICAL_DISCLAIMER) ?>
        </div>
        <div class="table-responsive">
            <table class="data-table" id="reportTable">
                <thead id="reportHead"></thead>
                <tbody id="reportBody">
                    <tr><td style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function buildReportQuery() {
    const params = new URLSearchParams();
    params.set('type', document.getElementById('repType').value);
    const from = document.getElementById('repFrom').value;
    const to = document.getElementById('repTo').value;
    const sector = document.getElementById('repSector').value;
    const status = document.getElementById('repStatus').value;
    const entityId = document.getElementById('repEntity').value;
    if (from) params.set('date_from', from);
    if (to) params.set('date_to', to);
    if (sector) params.set('sector', sector);
    if (status) params.set('status', status);
    if (entityId) params.set('entity_id', entityId);
    return params.toString();
}

async function loadReport() {
    try {
        const res = await App.api('api/reports.php?' + buildReportQuery());
        document.getElementById('reportHeading').textContent = res.title;
        document.getElementById('reportCountBadge').textContent = `${res.count} سجل`;
        document.getElementById('reportMeta').textContent = `تاريخ الإصدار: ${new Date().toISOString().slice(0, 10)} | المستخدم: ${window.APP_USER.full_name}`;

        const thead = document.getElementById('reportHead');
        const tbody = document.getElementById('reportBody');

        thead.innerHTML = '<tr>' + res.headers.map(h => `<th>${App.escapeHtml(h)}</th>`).join('') + '</tr>';
        if (!res.rows.length) {
            tbody.innerHTML = `<tr><td colspan="${res.headers.length}" style="text-align:center;color:var(--text-muted);">لا توجد سجلات مطابقة لمعايير التقرير.</td></tr>`;
            return;
        }
        tbody.innerHTML = res.rows.map(row =>
            '<tr>' + row.map(cell => `<td>${App.escapeHtml(cell)}</td>`).join('') + '</tr>'
        ).join('');
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function exportExcelCsv() {
    window.location.href = 'api/reports.php?' + buildReportQuery() + '&export=csv';
}

function exportNativeExcel() {
    window.location.href = 'api/reports.php?' + buildReportQuery() + '&export=excel';
}

function resetFilters() {
    document.getElementById('repFrom').value = '';
    document.getElementById('repTo').value = '';
    document.getElementById('repSector').value = '';
    document.getElementById('repStatus').value = '';
    document.getElementById('repEntity').value = '';
    loadReport();
}

async function loadEntitiesFilter() {
    try {
        const res = await App.api('api/financing_entities.php');
        const sel = document.getElementById('repEntity');
        sel.innerHTML = '<option value="">كل جهات التمويل</option>' +
            (res.entities || []).map(e => `<option value="${e.id}">${App.escapeHtml(e.name)}</option>`).join('');
    } catch (e) {}
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('repType').addEventListener('change', loadReport);
    loadEntitiesFilter();
    loadReport();
});
</script>

<?php render_layout_end(); ?>
