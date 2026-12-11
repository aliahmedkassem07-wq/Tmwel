<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
$user = require_role(['admin', 'analyst']);
render_layout_start('إدارة أصحاب المشروعات', 'owners', $user);
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">قائمة أصحاب المشروعات ورواد الأعمال</h2>
        <?php if ($user['role'] === 'admin'): ?>
            <a href="users.php" class="btn btn-sm btn-primary">إدارة الحسابات من شاشة المستخدمين</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="table-toolbar">
            <div class="toolbar-filters">
                <input type="text" id="ownerSearch" class="form-control" style="max-width:300px;" placeholder="بحث بالاسم أو البريد أو الهاتف أو المدينة...">
                <select id="ownerStatusFilter" class="form-control" style="max-width:180px;">
                    <option value="">كل الحالات</option>
                    <option value="active">نشط</option>
                    <option value="inactive">معطل</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="ownersTable">
                <thead>
                    <tr>
                        <th data-sort="full_name">الاسم الكامل</th>
                        <th data-sort="email">البريد الإلكتروني</th>
                        <th data-sort="phone">رقم الهاتف</th>
                        <th data-sort="city">المدينة</th>
                        <th data-sort="projects_count">عدد المشروعات</th>
                        <th data-sort="total_capital">إجمالي رؤوس الأموال</th>
                        <th data-sort="requests_count">طلبات التمويل</th>
                        <th data-sort="status">الحالة</th>
                        <th>المشروعات</th>
                    </tr>
                </thead>
                <tbody id="ownersBody">
                    <tr><td colspan="9" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="ownersPagination" class="pagination-bar"></div>
    </div>
</div>

<script>
let allOwners = [];
let sortState = { key: 'id', dir: 'desc' };
let currentPage = 1;

async function loadOwners() {
    try {
        const res = await App.api('api/users.php?mode=owners');
        allOwners = res.owners || [];
        renderOwners();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function renderOwners() {
    const q = document.getElementById('ownerSearch').value.trim().toLowerCase();
    const status = document.getElementById('ownerStatusFilter').value;

    let rows = allOwners.filter(o => {
        const matchQ = !q || [o.full_name, o.email, o.phone, o.city].some(v => String(v || '').toLowerCase().includes(q));
        const matchS = !status || o.status === status;
        return matchQ && matchS;
    });

    rows = App.sortArray(rows, sortState.key, sortState.dir);
    const pageInfo = App.paginate(rows, currentPage, 8);
    currentPage = pageInfo.page;
    App.renderPagination('ownersPagination', pageInfo, (p) => { currentPage = p; renderOwners(); });

    const tbody = document.getElementById('ownersBody');
    if (!pageInfo.items.length) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;color:var(--text-muted)">لا توجد بيانات مطابقة.</td></tr>';
        return;
    }

    tbody.innerHTML = pageInfo.items.map(o => `
        <tr>
            <td><strong>${App.escapeHtml(o.full_name)}</strong><br><small style="color:var(--text-muted)">${App.escapeHtml(o.job_title || '')}</small></td>
            <td>${App.escapeHtml(o.email)}</td>
            <td>${App.escapeHtml(o.phone)}</td>
            <td>${App.escapeHtml(o.city || '—')}</td>
            <td><strong>${o.projects_count}</strong></td>
            <td>${App.formatMoney(o.total_capital)}</td>
            <td>${o.requests_count}</td>
            <td>${App.statusBadge(o.status)}</td>
            <td><a href="projects.php?owner_id=${o.id}" class="btn btn-sm btn-outline">عرض المشروعات</a></td>
        </tr>
    `).join('');
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('ownerSearch').addEventListener('input', renderOwners);
    document.getElementById('ownerStatusFilter').addEventListener('change', renderOwners);
    App.bindTableSort('ownersTable', (key, dir) => { sortState = { key, dir }; renderOwners(); });
    loadOwners();
});
</script>

<?php render_layout_end(); ?>
