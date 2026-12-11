<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
$user = require_login();
$canWrite = in_array($user['role'], ['admin', 'project_owner'], true);
render_layout_start('إدارة المشروعات الصغيرة', 'projects', $user);
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">سجل المشروعات وبياناتها المالية</h2>
        <?php if ($canWrite): ?>
            <button type="button" class="btn btn-primary" onclick="openProjectModal()">+ إضافة مشروع جديد</button>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="table-toolbar">
            <div class="toolbar-filters">
                <input type="text" id="projSearch" class="form-control" style="max-width:260px;" placeholder="بحث باسم المشروع أو الموقع...">
                <select id="projSectorFilter" class="form-control" style="max-width:200px;">
                    <option value="">كل القطاعات</option>
                    <?php foreach (get_sector_options() as $sec): ?>
                        <option value="<?= e($sec) ?>"><?= e($sec) ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="projStatusFilter" class="form-control" style="max-width:170px;">
                    <option value="">كل الحالات</option>
                    <?php foreach (get_project_statuses() as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="projectsTable">
                <thead>
                    <tr>
                        <th data-sort="name">اسم المشروع</th>
                        <th data-sort="owner_name">صاحب المشروع</th>
                        <th data-sort="sector">القطاع</th>
                        <th data-sort="capital">رأس المال</th>
                        <th data-sort="revenues">الإيرادات الشهرية</th>
                        <th data-sort="costs">التكاليف الشهرية</th>
                        <th data-sort="net_profit">صافي الربح</th>
                        <th data-sort="employees_count">العاملين</th>
                        <th data-sort="status">الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody id="projectsBody">
                    <tr><td colspan="10" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="projectsPagination" class="pagination-bar"></div>
    </div>
</div>

<!-- نافذة إضافة / تعديل مشروع -->
<div id="projectModal" class="modal-backdrop">
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3 id="projectModalTitle">إضافة مشروع جديد</h3>
            <button type="button" class="modal-close" data-close-modal="projectModal">✕</button>
        </div>
        <form id="projectForm">
            <div class="modal-body">
                <input type="hidden" id="projId">
                <div class="form-grid">
                    <?php if ($user['role'] === 'admin'): ?>
                        <div class="form-group full">
                            <label class="form-label">صاحب المشروع *</label>
                            <select id="projOwnerId" class="form-control" required></select>
                        </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label class="form-label">اسم المشروع *</label>
                        <input type="text" id="projName" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">القطاع *</label>
                        <select id="projSector" class="form-control" required>
                            <?php foreach (get_sector_options() as $sec): ?>
                                <option value="<?= e($sec) ?>"><?= e($sec) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">الموقع *</label>
                        <input type="text" id="projLocation" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">تاريخ الإنشاء *</label>
                        <input type="date" id="projEstablished" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">رأس المال (ج.م) *</label>
                        <input type="number" step="0.01" min="0" id="projCapital" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">الإيرادات الشهرية التقديرية (ج.م) *</label>
                        <div style="display:flex;gap:6px;">
                            <input type="number" step="0.01" min="0" id="projRevenues" class="form-control" required>
                            <button type="button" id="syncRevBtn" class="btn btn-sm btn-outline" style="white-space:nowrap;display:none;" onclick="syncProjectLoggedRevenues()">مزامنة الإيرادات</button>
                        </div>
                        <small id="loggedRevHint" style="color:var(--text-muted);"></small>
                    </div>
                    <div class="form-group">
                        <label class="form-label">التكاليف الشهرية الأساسية (ج.م) *</label>
                        <div style="display:flex;gap:6px;">
                            <input type="number" step="0.01" min="0" id="projCosts" class="form-control" required>
                            <button type="button" id="syncCostsBtn" class="btn btn-sm btn-outline" style="white-space:nowrap;display:none;" onclick="syncProjectLoggedExpenses()">مزامنة المصروفات</button>
                        </div>
                        <small id="loggedExpHint" style="color:var(--text-muted);"></small>
                    </div>
                    <div class="form-group">
                        <label class="form-label">صافي الربح التقديري (محسوب تلقائيًا)</label>
                        <input type="text" id="projNetProfitPreview" class="form-control" readonly style="background:var(--bg-subtle);font-weight:800;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">عدد العاملين *</label>
                        <input type="number" min="1" id="projEmployees" class="form-control" value="1" required>
                    </div>
                    <?php if ($user['role'] === 'admin'): ?>
                        <div class="form-group">
                            <label class="form-label">حالة المشروع</label>
                            <select id="projStatus" class="form-control">
                                <?php foreach (get_project_statuses() as $k => $lbl): ?>
                                    <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="form-group full">
                        <label class="form-label">وصف النشاط *</label>
                        <textarea id="projDescription" class="form-control" required></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="projectModal">إلغاء</button>
                <button type="submit" class="btn btn-primary">حفظ البيانات</button>
            </div>
        </form>
    </div>
</div>

<!-- نافذة عرض تفاصيل المشروع -->
<div id="projectViewModal" class="modal-backdrop">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3>تفاصيل المشروع</h3>
            <button type="button" class="modal-close" data-close-modal="projectViewModal">✕</button>
        </div>
        <div class="modal-body" id="projectViewBody"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" data-close-modal="projectViewModal">إغلاق</button>
        </div>
    </div>
</div>

<script>
const canWriteProjects = <?= json_encode($canWrite) ?>;
const isAdminUser = <?= json_encode($user['role'] === 'admin') ?>;
let allProjects = [];
let ownersList = [];
let sortState = { key: 'id', dir: 'desc' };
let currentPage = 1;
let currentLoggedExpenses = 0;
let currentLoggedRevenues = 0;

async function loadProjects() {
    try {
        const params = new URLSearchParams(window.location.search);
        const ownerId = params.get('owner_id');
        const url = ownerId ? `api/projects.php?owner_id=${encodeURIComponent(ownerId)}` : 'api/projects.php';
        const res = await App.api(url);
        allProjects = res.projects || [];
        ownersList = res.owners || [];

        const ownerSel = document.getElementById('projOwnerId');
        if (ownerSel && ownersList.length) {
            ownerSel.innerHTML = ownersList.map(o => `<option value="${o.id}">${App.escapeHtml(o.full_name)} (${App.escapeHtml(o.email)})</option>`).join('');
        }
        renderProjects();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function renderProjects() {
    const q = document.getElementById('projSearch').value.trim().toLowerCase();
    const sec = document.getElementById('projSectorFilter').value;
    const status = document.getElementById('projStatusFilter').value;

    let rows = allProjects.filter(p => {
        const matchQ = !q || [p.name, p.location, p.owner_name, p.description].some(v => String(v || '').toLowerCase().includes(q));
        const matchSec = !sec || p.sector === sec;
        const matchSt = !status || p.status === status;
        return matchQ && matchSec && matchSt;
    });

    rows = App.sortArray(rows, sortState.key, sortState.dir);
    const pageInfo = App.paginate(rows, currentPage, 8);
    currentPage = pageInfo.page;
    App.renderPagination('projectsPagination', pageInfo, (p) => { currentPage = p; renderProjects(); });

    const tbody = document.getElementById('projectsBody');
    if (!pageInfo.items.length) {
        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;color:var(--text-muted)">لا توجد مشروعات مطابقة.</td></tr>';
        return;
    }

    tbody.innerHTML = pageInfo.items.map(p => {
        const profitClass = Number(p.net_profit) >= 0 ? 'text-profit' : 'text-loss';
        return `
            <tr>
                <td><strong>${App.escapeHtml(p.name)}</strong><br><small style="color:var(--text-muted)">${App.escapeHtml(p.location)}</small></td>
                <td>${App.escapeHtml(p.owner_name)}</td>
                <td>${App.escapeHtml(p.sector)}</td>
                <td>${App.formatMoney(p.capital)}</td>
                <td>${App.formatMoney(p.revenues)}</td>
                <td>${App.formatMoney(p.costs)}</td>
                <td class="${profitClass}"><strong>${App.formatMoney(p.net_profit)}</strong></td>
                <td>${p.employees_count}</td>
                <td>${App.statusBadge(p.status)}</td>
                <td>
                    <div class="actions-cell">
                        <button type="button" class="btn btn-sm btn-outline" onclick="viewProject(${p.id})">عرض</button>
                        ${canWriteProjects ? `
                            <button type="button" class="btn btn-sm btn-primary" onclick="openProjectModal(${p.id})">تعديل</button>
                            <button type="button" class="btn btn-sm btn-danger-outline" onclick="deleteProject(${p.id})">حذف</button>
                        ` : ''}
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function updateProfitPreview() {
    const rev = Number(document.getElementById('projRevenues').value || 0);
    const cost = Number(document.getElementById('projCosts').value || 0);
    document.getElementById('projNetProfitPreview').value = App.formatMoney(rev - cost);
}

function syncProjectLoggedExpenses() {
    document.getElementById('projCosts').value = currentLoggedExpenses;
    updateProfitPreview();
    App.toast('تم جلب إجمالي المصروفات المسجلة إلى حقل التكاليف.');
}

function syncProjectLoggedRevenues() {
    document.getElementById('projRevenues').value = currentLoggedRevenues;
    updateProfitPreview();
    App.toast('تم جلب إجمالي الإيرادات المسجلة إلى حقل الإيرادات.');
}

function openProjectModal(id = null) {
    document.getElementById('projectForm').reset();
    document.getElementById('projId').value = id || '';
    const syncBtn = document.getElementById('syncCostsBtn');
    const expHint = document.getElementById('loggedExpHint');
    const syncRevBtn = document.getElementById('syncRevBtn');
    const revHint = document.getElementById('loggedRevHint');
    if (id) {
        const p = allProjects.find(x => Number(x.id) === Number(id));
        if (!p) return;
        currentLoggedExpenses = Number(p.logged_expenses_total || 0);
        currentLoggedRevenues = Number(p.logged_revenues_total || 0);
        syncBtn.style.display = 'inline-flex';
        expHint.textContent = `إجمالي المصروفات التفصيلية المسجلة: ${App.formatMoney(currentLoggedExpenses)}`;
        syncRevBtn.style.display = 'inline-flex';
        revHint.textContent = `إجمالي الإيرادات التفصيلية المسجلة: ${App.formatMoney(currentLoggedRevenues)}`;
        document.getElementById('projectModalTitle').textContent = 'تعديل بيانات المشروع';
        if (document.getElementById('projOwnerId')) document.getElementById('projOwnerId').value = p.user_id;
        document.getElementById('projName').value = p.name;
        document.getElementById('projSector').value = p.sector;
        document.getElementById('projLocation').value = p.location;
        document.getElementById('projEstablished').value = p.established_date;
        document.getElementById('projCapital').value = p.capital;
        document.getElementById('projRevenues').value = p.revenues;
        document.getElementById('projCosts').value = p.costs;
        document.getElementById('projEmployees').value = p.employees_count;
        document.getElementById('projDescription').value = p.description;
        if (document.getElementById('projStatus')) document.getElementById('projStatus').value = p.status;
    } else {
        currentLoggedExpenses = 0;
        currentLoggedRevenues = 0;
        syncBtn.style.display = 'none';
        expHint.textContent = '';
        syncRevBtn.style.display = 'none';
        revHint.textContent = '';
        document.getElementById('projectModalTitle').textContent = 'إضافة مشروع جديد';
        document.getElementById('projEstablished').value = new Date().toISOString().slice(0, 10);
    }
    updateProfitPreview();
    App.openModal('projectModal');
}

function viewProject(id) {
    const p = allProjects.find(x => Number(x.id) === Number(id));
    if (!p) return;
    document.getElementById('projectViewBody').innerHTML = `
        <div class="metrics-preview-grid">
            <div class="metric-tile"><small>رأس المال</small><strong>${App.formatMoney(p.capital)}</strong></div>
            <div class="metric-tile"><small>الإيرادات الشهرية</small><strong>${App.formatMoney(p.revenues)}</strong></div>
            <div class="metric-tile"><small>التكاليف الشهرية</small><strong>${App.formatMoney(p.costs)}</strong></div>
            <div class="metric-tile"><small>صافي الربح</small><strong class="${Number(p.net_profit) >= 0 ? 'text-profit' : 'text-loss'}">${App.formatMoney(p.net_profit)}</strong></div>
            <div class="metric-tile"><small>إجمالي المصروفات المسجلة</small><strong>${App.formatMoney(p.logged_expenses_total)}</strong></div>
            <div class="metric-tile"><small>عدد طلبات التمويل</small><strong>${p.requests_count}</strong></div>
        </div>
        <p style="margin-top:10px;"><strong>اسم المشروع:</strong> ${App.escapeHtml(p.name)}</p>
        <p><strong>صاحب المشروع:</strong> ${App.escapeHtml(p.owner_name)} (${App.escapeHtml(p.owner_phone)})</p>
        <p><strong>القطاع والموقع:</strong> ${App.escapeHtml(p.sector)} — ${App.escapeHtml(p.location)}</p>
        <p><strong>تاريخ الإنشاء:</strong> ${App.escapeHtml(p.established_date)} | <strong>عدد العاملين:</strong> ${p.employees_count}</p>
        <p style="margin-top:8px;"><strong>وصف النشاط:</strong><br>${App.escapeHtml(p.description)}</p>
    `;
    App.openModal('projectViewModal');
}

async function deleteProject(id) {
    if (!confirm('هل أنت متأكد من حذف هذا المشروع وكافة المصروفات والطلبات المرتبطة به؟')) return;
    try {
        const res = await App.api('api/projects.php', { method: 'DELETE', body: { id } });
        App.toast(res.message);
        loadProjects();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    ['projSearch', 'projSectorFilter', 'projStatusFilter'].forEach(id => {
        document.getElementById(id).addEventListener('input', renderProjects);
        document.getElementById(id).addEventListener('change', renderProjects);
    });
    document.getElementById('projRevenues').addEventListener('input', updateProfitPreview);
    document.getElementById('projCosts').addEventListener('input', updateProfitPreview);

    document.getElementById('projectForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('projId').value;
        const payload = {
            id: id ? Number(id) : undefined,
            user_id: document.getElementById('projOwnerId')?.value,
            name: document.getElementById('projName').value,
            sector: document.getElementById('projSector').value,
            location: document.getElementById('projLocation').value,
            established_date: document.getElementById('projEstablished').value,
            capital: document.getElementById('projCapital').value,
            revenues: document.getElementById('projRevenues').value,
            costs: document.getElementById('projCosts').value,
            employees_count: document.getElementById('projEmployees').value,
            status: document.getElementById('projStatus')?.value,
            description: document.getElementById('projDescription').value,
        };
        try {
            const res = await App.api('api/projects.php', { method: id ? 'PUT' : 'POST', body: payload });
            App.toast(res.message);
            App.closeModal('projectModal');
            loadProjects();
        } catch (err) {
            App.toast(err.message, 'error');
        }
    });

    App.bindTableSort('projectsTable', (key, dir) => { sortState = { key, dir }; renderProjects(); });
    loadProjects();
});
</script>

<?php render_layout_end(); ?>
