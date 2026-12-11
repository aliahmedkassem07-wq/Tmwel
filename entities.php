<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
$user = require_login();
$isAdmin = $user['role'] === 'admin';
render_layout_start('إدارة جهات التمويل', 'entities', $user);
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">جهات التمويل المتاحة وشروطها</h2>
        <?php if ($isAdmin): ?>
            <button type="button" class="btn btn-primary" onclick="openEntityModal()">+ إضافة جهة تمويل</button>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="table-toolbar">
            <div class="toolbar-filters">
                <input type="text" id="entitySearch" class="form-control" style="max-width:300px;" placeholder="بحث باسم الجهة أو أنواع التمويل...">
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="entitiesTable">
                <thead>
                    <tr>
                        <th data-sort="name">اسم الجهة</th>
                        <th data-sort="contact_person">بيانات التواصل</th>
                        <th>أنواع التمويل</th>
                        <th data-sort="min_amount">الحد الأدنى / الأقصى</th>
                        <th data-sort="annual_rate_percent">معدل العائد الاسترشادي</th>
                        <th data-sort="max_term_months">أقصى مدة</th>
                        <th>الشروط</th>
                        <th data-sort="status">الحالة</th>
                        <?php if ($isAdmin): ?><th>الإجراءات</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody id="entitiesBody">
                    <tr><td colspan="9" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($isAdmin): ?>
<div id="entityModal" class="modal-backdrop">
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3 id="entityModalTitle">إضافة جهة تمويل</h3>
            <button type="button" class="modal-close" data-close-modal="entityModal">✕</button>
        </div>
        <form id="entityForm">
            <div class="modal-body">
                <input type="hidden" id="entId">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">اسم جهة التمويل *</label>
                        <input type="text" id="entName" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">تصنيف الجهة *</label>
                        <input type="text" id="entType" class="form-control" value="بنك / مؤسسة تمويل" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">مسؤول التواصل *</label>
                        <input type="text" id="entContact" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">البريد الإلكتروني *</label>
                        <input type="email" id="entEmail" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">رقم الهاتف *</label>
                        <input type="text" id="entPhone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">العنوان</label>
                        <input type="text" id="entAddress" class="form-control">
                    </div>
                    <div class="form-group full">
                        <label class="form-label">أنواع التمويل المتاحة *</label>
                        <input type="text" id="entTypes" class="form-control" placeholder="مثل: تمويل رأسمال عامل، قروض ميسرة..." required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">الحد الأدنى للتمويل (ج.م) *</label>
                        <input type="number" step="0.01" min="0" id="entMin" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">الحد الأقصى للتمويل (ج.م) *</label>
                        <input type="number" step="0.01" min="0" id="entMax" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">معدل العائد السنوي الاسترشادي (%) *</label>
                        <input type="number" step="0.01" min="0" id="entRate" class="form-control" value="12" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">أقصى مدة سداد (شهور) *</label>
                        <input type="number" min="1" id="entTerm" class="form-control" value="48" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">الحالة</label>
                        <select id="entStatus" class="form-control">
                            <option value="active">نشط</option>
                            <option value="inactive">معطل</option>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">شروط التمويل</label>
                        <textarea id="entConditions" class="form-control"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="entityModal">إلغاء</button>
                <button type="submit" class="btn btn-primary">حفظ جهة التمويل</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
const isAdmin = <?= json_encode($isAdmin) ?>;
let allEntities = [];
let sortState = { key: 'id', dir: 'desc' };

async function loadEntities() {
    try {
        const res = await App.api('api/financing_entities.php');
        allEntities = res.entities || [];
        renderEntities();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function renderEntities() {
    const q = document.getElementById('entitySearch').value.trim().toLowerCase();
    let rows = allEntities.filter(e => !q || [e.name, e.financing_types, e.contact_person, e.conditions].some(v => String(v || '').toLowerCase().includes(q)));
    rows = App.sortArray(rows, sortState.key, sortState.dir);

    const tbody = document.getElementById('entitiesBody');
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;color:var(--text-muted)">لا توجد جهات تمويل مطابقة.</td></tr>';
        return;
    }

    tbody.innerHTML = rows.map(e => `
        <tr>
            <td><strong>${App.escapeHtml(e.name)}</strong><br><small style="color:var(--text-muted)">${App.escapeHtml(e.entity_type)}</small></td>
            <td>${App.escapeHtml(e.contact_person)}<br><small>${App.escapeHtml(e.phone)} | ${App.escapeHtml(e.email)}</small></td>
            <td>${App.escapeHtml(e.financing_types)}</td>
            <td>${App.formatMoney(e.min_amount)}<br><small>إلى ${App.formatMoney(e.max_amount)}</small></td>
            <td><strong>${e.annual_rate_percent}%</strong></td>
            <td>${e.max_term_months} شهرًا</td>
            <td style="max-width:240px;"><small>${App.escapeHtml(e.conditions || '—')}</small></td>
            <td>${App.statusBadge(e.status)}</td>
            ${isAdmin ? `
                <td>
                    <div class="actions-cell">
                        <button type="button" class="btn btn-sm btn-primary" onclick="openEntityModal(${e.id})">تعديل</button>
                        <button type="button" class="btn btn-sm btn-danger-outline" onclick="deleteEntity(${e.id})">حذف</button>
                    </div>
                </td>
            ` : ''}
        </tr>
    `).join('');
}

function openEntityModal(id = null) {
    if (!isAdmin) return;
    document.getElementById('entityForm').reset();
    document.getElementById('entId').value = id || '';
    if (id) {
        const e = allEntities.find(x => Number(x.id) === Number(id));
        if (!e) return;
        document.getElementById('entityModalTitle').textContent = 'تعديل بيانات جهة التمويل';
        document.getElementById('entName').value = e.name;
        document.getElementById('entType').value = e.entity_type;
        document.getElementById('entContact').value = e.contact_person;
        document.getElementById('entEmail').value = e.email;
        document.getElementById('entPhone').value = e.phone;
        document.getElementById('entAddress').value = e.address || '';
        document.getElementById('entTypes').value = e.financing_types;
        document.getElementById('entMin').value = e.min_amount;
        document.getElementById('entMax').value = e.max_amount;
        document.getElementById('entRate').value = e.annual_rate_percent;
        document.getElementById('entTerm').value = e.max_term_months;
        document.getElementById('entStatus').value = e.status;
        document.getElementById('entConditions').value = e.conditions || '';
    } else {
        document.getElementById('entityModalTitle').textContent = 'إضافة جهة تمويل جديدة';
    }
    App.openModal('entityModal');
}

async function deleteEntity(id) {
    if (!confirm('هل تريد حذف جهة التمويل؟')) return;
    try {
        const res = await App.api('api/financing_entities.php', { method: 'DELETE', body: { id } });
        App.toast(res.message);
        loadEntities();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('entitySearch').addEventListener('input', renderEntities);
    const form = document.getElementById('entityForm');
    if (form) {
        form.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const id = document.getElementById('entId').value;
            const payload = {
                id: id ? Number(id) : undefined,
                name: document.getElementById('entName').value,
                entity_type: document.getElementById('entType').value,
                contact_person: document.getElementById('entContact').value,
                email: document.getElementById('entEmail').value,
                phone: document.getElementById('entPhone').value,
                address: document.getElementById('entAddress').value,
                financing_types: document.getElementById('entTypes').value,
                min_amount: document.getElementById('entMin').value,
                max_amount: document.getElementById('entMax').value,
                annual_rate_percent: document.getElementById('entRate').value,
                max_term_months: document.getElementById('entTerm').value,
                status: document.getElementById('entStatus').value,
                conditions: document.getElementById('entConditions').value,
            };
            try {
                const res = await App.api('api/financing_entities.php', { method: id ? 'PUT' : 'POST', body: payload });
                App.toast(res.message);
                App.closeModal('entityModal');
                loadEntities();
            } catch (err) {
                App.toast(err.message, 'error');
            }
        });
    }
    App.bindTableSort('entitiesTable', (key, dir) => { sortState = { key, dir }; renderEntities(); });
    loadEntities();
});
</script>

<?php render_layout_end(); ?>
