<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
$user = require_role(['admin']);
render_layout_start('إدارة المستخدمين والصلاحيات', 'users', $user);
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">حسابات المستخدمين والأدوار</h2>
        <button type="button" class="btn btn-primary" onclick="openUserModal()">+ إضافة مستخدم جديد</button>
    </div>
    <div class="card-body">
        <div class="table-toolbar">
            <div class="toolbar-filters">
                <input type="text" id="usrSearch" class="form-control" style="max-width:260px;" placeholder="بحث بالاسم أو البريد أو الهاتف...">
                <select id="usrRoleFilter" class="form-control" style="max-width:190px;">
                    <option value="">كل الأدوار</option>
                    <?php foreach (get_role_labels() as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="usersTable">
                <thead>
                    <tr>
                        <th data-sort="full_name">الاسم الكامل</th>
                        <th data-sort="email">البريد الإلكتروني</th>
                        <th data-sort="phone">الهاتف</th>
                        <th data-sort="role">الدور الوظيفي</th>
                        <th>جهة التمويل المرتبطة</th>
                        <th data-sort="projects_count">المشروعات</th>
                        <th data-sort="status">الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody id="usersBody">
                    <tr><td colspan="8" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="usersPagination" class="pagination-bar"></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">سجل التدقيق والنشاطات (آخر 100 عملية)</h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>التوقيت</th>
                        <th>المستخدم</th>
                        <th>الإجراء</th>
                        <th>القسم</th>
                        <th>التفاصيل</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody id="logsBody">
                    <tr><td colspan="6" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card" id="contactMessagesCard">
    <div class="card-header">
        <h2 class="card-title">رسائل التواصل الواردة من الزوار</h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>المرسل</th>
                        <th>التواصل</th>
                        <th>الموضوع</th>
                        <th>الرسالة</th>
                        <th>الحالة</th>
                        <th>التاريخ</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody id="contactMsgsBody">
                    <tr><td colspan="7" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- نافذة إضافة / تعديل مستخدم -->
<div id="userModal" class="modal-backdrop">
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3 id="userModalTitle">إضافة مستخدم جديد</h3>
            <button type="button" class="modal-close" data-close-modal="userModal">✕</button>
        </div>
        <form id="userForm">
            <div class="modal-body">
                <input type="hidden" id="usrId">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">الاسم الكامل *</label>
                        <input type="text" id="usrName" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">البريد الإلكتروني *</label>
                        <input type="email" id="usrEmail" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">رقم الهاتف *</label>
                        <input type="text" id="usrPhone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">الدور والصلاحية *</label>
                        <select id="usrRole" class="form-control" required>
                            <?php foreach (get_role_labels() as $k => $lbl): ?>
                                <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" id="entityGroup" style="display:none;">
                        <label class="form-label">جهة التمويل التابعة لها *</label>
                        <select id="usrEntityId" class="form-control"></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">كلمة المرور <small id="pwdHint" style="color:var(--text-muted);">(مطلوبة للإضافة)</small></label>
                        <input type="password" id="usrPassword" class="form-control" minlength="6">
                    </div>
                    <div class="form-group">
                        <label class="form-label">المسمى الوظيفي</label>
                        <input type="text" id="usrJob" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">المدينة</label>
                        <input type="text" id="usrCity" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">الحالة</label>
                        <select id="usrStatus" class="form-control">
                            <option value="active">نشط</option>
                            <option value="inactive">معطل</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="userModal">إلغاء</button>
                <button type="submit" class="btn btn-primary">حفظ الحساب</button>
            </div>
        </form>
    </div>
</div>

<script>
const roleLabels = <?= json_encode(get_role_labels(), JSON_UNESCAPED_UNICODE) ?>;
let allUsers = [];
let entitiesList = [];
let sortState = { key: 'id', dir: 'desc' };
let currentPage = 1;

async function loadUsersAndLogs() {
    try {
        const [uRes, lRes, cRes] = await Promise.all([
            App.api('api/users.php'),
            App.api('api/activity_logs.php'),
            App.api('api/contact.php'),
        ]);
        allUsers = uRes.users || [];
        entitiesList = uRes.entities || [];

        document.getElementById('usrEntityId').innerHTML =
            '<option value="">— اختر جهة التمويل —</option>' +
            entitiesList.map(e => `<option value="${e.id}">${App.escapeHtml(e.name)}</option>`).join('');

        renderUsers();
        renderLogs(lRes.logs || []);
        renderContactMessages(cRes.messages || []);
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function renderContactMessages(msgs) {
    const tbody = document.getElementById('contactMsgsBody');
    if (!msgs.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:var(--text-muted)">لا توجد رسائل تواصل واردة.</td></tr>';
        return;
    }
    tbody.innerHTML = msgs.map(m => `
        <tr>
            <td><strong>${App.escapeHtml(m.name)}</strong></td>
            <td><small>${App.escapeHtml(m.email)}<br>${App.escapeHtml(m.phone || '')}</small></td>
            <td>${App.escapeHtml(m.subject)}</td>
            <td style="max-width:260px;"><small>${App.escapeHtml(m.message)}</small></td>
            <td>${Number(m.is_read) === 1 ? '<span class="badge badge-neutral">مقروءة</span>' : '<span class="badge badge-info">جديدة</span>'}</td>
            <td><small>${App.escapeHtml(m.created_at)}</small></td>
            <td>
                <div class="actions-cell">
                    ${Number(m.is_read) === 0 ? `<button type="button" class="btn btn-sm btn-outline" onclick="markContactRead(${m.id})">تمت القراءة</button>` : ''}
                    <button type="button" class="btn btn-sm btn-danger-outline" onclick="deleteContactMsg(${m.id})">حذف</button>
                </div>
            </td>
        </tr>
    `).join('');
}

async function markContactRead(id) {
    try {
        await App.api('api/contact.php', { method: 'PUT', body: { id } });
        loadUsersAndLogs();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

async function deleteContactMsg(id) {
    if (!confirm('هل تريد حذف هذه الرسالة؟')) return;
    try {
        const res = await App.api('api/contact.php', { method: 'DELETE', body: { id } });
        App.toast(res.message);
        loadUsersAndLogs();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function renderUsers() {
    const q = document.getElementById('usrSearch').value.trim().toLowerCase();
    const role = document.getElementById('usrRoleFilter').value;

    let rows = allUsers.filter(u => {
        const matchQ = !q || [u.full_name, u.email, u.phone, u.city].some(v => String(v || '').toLowerCase().includes(q));
        const matchR = !role || u.role === role;
        return matchQ && matchR;
    });

    rows = App.sortArray(rows, sortState.key, sortState.dir);
    const pageInfo = App.paginate(rows, currentPage, 8);
    currentPage = pageInfo.page;
    App.renderPagination('usersPagination', pageInfo, (p) => { currentPage = p; renderUsers(); });

    const tbody = document.getElementById('usersBody');
    if (!pageInfo.items.length) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:var(--text-muted)">لا توجد حسابات مطابقة.</td></tr>';
        return;
    }

    tbody.innerHTML = pageInfo.items.map(u => `
        <tr>
            <td><strong>${App.escapeHtml(u.full_name)}</strong><br><small style="color:var(--text-muted)">${App.escapeHtml(u.job_title || '')}</small></td>
            <td>${App.escapeHtml(u.email)}</td>
            <td>${App.escapeHtml(u.phone)}</td>
            <td><span class="badge badge-info">${App.escapeHtml(roleLabels[u.role] || u.role)}</span></td>
            <td>${App.escapeHtml(u.financing_entity_name || '—')}</td>
            <td>${u.projects_count}</td>
            <td>${App.statusBadge(u.status)}</td>
            <td>
                <div class="actions-cell">
                    <button type="button" class="btn btn-sm btn-primary" onclick="openUserModal(${u.id})">تعديل</button>
                    ${Number(u.id) !== Number(window.APP_USER.id) ? `<button type="button" class="btn btn-sm btn-danger-outline" onclick="deleteUser(${u.id})">حذف</button>` : ''}
                </div>
            </td>
        </tr>
    `).join('');
}

function renderLogs(logs) {
    const tbody = document.getElementById('logsBody');
    if (!logs.length) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">لا توجد سجلات نشاط.</td></tr>';
        return;
    }
    tbody.innerHTML = logs.map(l => `
        <tr>
            <td><small>${App.escapeHtml(l.created_at)}</small></td>
            <td>${App.escapeHtml(l.user_name)}</td>
            <td><span class="badge badge-neutral">${App.escapeHtml(l.action)}</span></td>
            <td>${App.escapeHtml(l.entity_type)}</td>
            <td>${App.escapeHtml(l.details || '—')}</td>
            <td><small>${App.escapeHtml(l.ip_address || '')}</small></td>
        </tr>
    `).join('');
}

function toggleEntityField() {
    const isRep = document.getElementById('usrRole').value === 'entity_rep';
    document.getElementById('entityGroup').style.display = isRep ? 'flex' : 'none';
}

function openUserModal(id = null) {
    document.getElementById('userForm').reset();
    document.getElementById('usrId').value = id || '';
    if (id) {
        const u = allUsers.find(x => Number(x.id) === Number(id));
        if (!u) return;
        document.getElementById('userModalTitle').textContent = 'تعديل بيانات المستخدم وصلاحياته';
        document.getElementById('usrName').value = u.full_name;
        document.getElementById('usrEmail').value = u.email;
        document.getElementById('usrPhone').value = u.phone;
        document.getElementById('usrRole').value = u.role;
        document.getElementById('usrEntityId').value = u.financing_entity_id || '';
        document.getElementById('usrJob').value = u.job_title || '';
        document.getElementById('usrCity').value = u.city || '';
        document.getElementById('usrStatus').value = u.status;
        document.getElementById('usrPassword').required = false;
        document.getElementById('pwdHint').textContent = '(اتركه فارغًا للإبقاء على الحالية)';
    } else {
        document.getElementById('userModalTitle').textContent = 'إضافة مستخدم جديد';
        document.getElementById('usrPassword').required = true;
        document.getElementById('pwdHint').textContent = '(6 أحرف على الأقل)';
    }
    toggleEntityField();
    App.openModal('userModal');
}

async function deleteUser(id) {
    if (!confirm('هل أنت متأكد من حذف هذا الحساب؟')) return;
    try {
        const res = await App.api('api/users.php', { method: 'DELETE', body: { id } });
        App.toast(res.message);
        loadUsersAndLogs();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('usrSearch').addEventListener('input', renderUsers);
    document.getElementById('usrRoleFilter').addEventListener('change', renderUsers);
    document.getElementById('usrRole').addEventListener('change', toggleEntityField);

    document.getElementById('userForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('usrId').value;
        const payload = {
            id: id ? Number(id) : undefined,
            full_name: document.getElementById('usrName').value,
            email: document.getElementById('usrEmail').value,
            phone: document.getElementById('usrPhone').value,
            role: document.getElementById('usrRole').value,
            financing_entity_id: document.getElementById('usrEntityId').value || null,
            password: document.getElementById('usrPassword').value,
            job_title: document.getElementById('usrJob').value,
            city: document.getElementById('usrCity').value,
            status: document.getElementById('usrStatus').value,
        };
        try {
            const res = await App.api('api/users.php', { method: id ? 'PUT' : 'POST', body: payload });
            App.toast(res.message);
            App.closeModal('userModal');
            loadUsersAndLogs();
        } catch (err) {
            App.toast(err.message, 'error');
        }
    });

    App.bindTableSort('usersTable', (key, dir) => { sortState = { key, dir }; renderUsers(); });
    loadUsersAndLogs();
});
</script>

<?php render_layout_end(); ?>
