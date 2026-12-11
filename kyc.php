<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
$user = require_login();
$canSubmitKyc = in_array($user['role'], ['admin', 'project_owner'], true);
$canReviewKyc = in_array($user['role'], ['admin', 'analyst'], true);
render_layout_start('الملف القانوني والبنكي (KYC / KYB)', 'kyc', $user);
?>

<div class="alert alert-info">
    <strong>الأمان والخصوصية:</strong> تُحفظ بيانات الهوية والبطاقة والحسابات البنكية والسجل التجاري وفق ضوابط الخصوصية؛
    تظهر أرقام الـ IBAN والحسابات البنكية بشكل <strong>مُقنّع جزئيًا</strong> لغير صاحب الحساب، وتُسجل كل عملية تنزيل مستند في سجل التدقيق.
</div>

<?php if ($canSubmitKyc): ?>
<div class="charts-grid">
    <!-- نموذج بيانات الهوية والحساب البنكي (KYC) -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">بيانات الهوية والحساب البنكي والموافقة القانونية (KYC)</h2>
        </div>
        <div class="card-body">
            <form id="kycForm" class="form-grid">
                <div class="form-group">
                    <label class="form-label">تاريخ انتهاء بطاقة الهوية</label>
                    <input type="date" id="kycIdExpiry" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">اسم البنك *</label>
                    <input type="text" id="kycBankName" class="form-control" required placeholder="مثال: البنك الأهلي المصري / بنك مصر">
                </div>
                <div class="form-group full">
                    <label class="form-label">العنوان التفصيلي المطابق للبطاقة *</label>
                    <input type="text" id="kycAddress" class="form-control" required>
                </div>
                <div class="form-group full">
                    <label class="form-label">اسم صاحب الحساب البنكي *</label>
                    <input type="text" id="kycHolder" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">رقم الحساب الدولي (IBAN) *</label>
                    <input type="text" id="kycIban" class="form-control" required placeholder="EG000000000000000000000000000">
                </div>
                <div class="form-group">
                    <label class="form-label">رقم الحساب البنكي</label>
                    <input type="text" id="kycAccNo" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">صورة البطاقة — الوجه (PDF/صورة)</label>
                    <input type="file" id="kycFrontFile" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                </div>
                <div class="form-group">
                    <label class="form-label">صورة البطاقة — الظهر (PDF/صورة)</label>
                    <input type="file" id="kycBackFile" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                </div>
                <div class="form-group full">
                    <label style="display:flex;gap:8px;align-items:flex-start;font-size:13px;font-weight:700;color:var(--navy-900);cursor:pointer;">
                        <input type="checkbox" id="kycConsent" required style="margin-top:4px;">
                        <span>أقر بصحة كافة البيانات الشخصية والبنكية والمستندات المرفوعة، وأوافق على سياسة الخصوصية والشروط والتفويض بمراجعة البيانات لأغراض دراسة التمويل.</span>
                    </label>
                </div>
                <div class="form-group full" style="align-items:flex-end;">
                    <button type="submit" class="btn btn-primary">حفظ بيانات الهوية والحساب البنكي</button>
                </div>
            </form>
        </div>
    </div>

    <!-- نموذج المستندات القانونية للمشروع (KYB) -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">المستندات والبيانات القانونية للمشروع (KYB)</h2>
        </div>
        <div class="card-body">
            <form id="kybForm" class="form-grid">
                <div class="form-group full">
                    <label class="form-label">المشروع المرتبط *</label>
                    <select id="kybProjectId" class="form-control" required></select>
                </div>
                <div class="form-group">
                    <label class="form-label">الشكل القانوني *</label>
                    <select id="kybLegalForm" class="form-control" required>
                        <?php foreach (get_legal_form_options() as $lf): ?>
                            <option value="<?= e($lf) ?>"><?= e($lf) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">حيازة المقر *</label>
                    <select id="kybPremise" class="form-control" required>
                        <option value="leased">إيجار</option>
                        <option value="owned">ملك</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">رقم السجل التجاري *</label>
                    <input type="text" id="kybCrNo" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">تاريخ انتهاء السجل التجاري</label>
                    <input type="date" id="kybCrExpiry" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">رقم البطاقة الضريبية *</label>
                    <input type="text" id="kybTaxNo" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">رقم ترخيص النشاط</label>
                    <input type="text" id="kybLicenseNo" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">نوع ضمان السداد المقدم *</label>
                    <select id="kybGuaranteeType" class="form-control" required>
                        <?php foreach (get_guarantee_types() as $gt): ?>
                            <option value="<?= e($gt) ?>"><?= e($gt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">تفاصيل وقيمة الضمان</label>
                    <input type="text" id="kybGuaranteeDetails" class="form-control" placeholder="مثل: كشف حساب 6 أشهر + رهن آلات بقيمة...">
                </div>
                <div class="form-group">
                    <label class="form-label">صورة السجل التجاري * (PDF/صورة)</label>
                    <input type="file" id="kybCrFile" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                </div>
                <div class="form-group">
                    <label class="form-label">صورة السجل/البطاقة الضريبية * (PDF/صورة)</label>
                    <input type="file" id="kybTaxFile" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                </div>
                <div class="form-group">
                    <label class="form-label">مستند إثبات الدخل الشهري * (كشف حساب / قوائم)</label>
                    <input type="file" id="kybIncomeFile" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                </div>
                <div class="form-group">
                    <label class="form-label">مستند إثبات رأس المال * (إيداع / أصول)</label>
                    <input type="file" id="kybCapitalFile" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                </div>
                <div class="form-group">
                    <label class="form-label">الإقرار الضريبي (PDF/صورة)</label>
                    <input type="file" id="kybTaxReturnFile" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                </div>
                <div class="form-group">
                    <label class="form-label">صورة الترخيص / عقد المقر (PDF/صورة)</label>
                    <input type="file" id="kybLicenseFile" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                </div>
                <div class="form-group full">
                    <label class="form-label">مستند ضمان السداد / الكفالة (PDF/صورة)</label>
                    <input type="file" id="kybGuaranteeFile" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                </div>
                <div class="form-group full" style="align-items:flex-end;">
                    <button type="submit" class="btn btn-navy">حفظ المستندات القانونية للمشروع</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">سجل التحقق الشخصي والبنكي للعملاء (KYC)</h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>العميل</th>
                        <th>الرقم القومي</th>
                        <th>العنوان</th>
                        <th>البنك / IBAN</th>
                        <th>مرفقات البطاقة</th>
                        <th>الموافقة القانونية</th>
                        <th>حالة التحقق</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody id="kycListBody">
                    <tr><td colspan="8" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">سجل المستندات القانونية للمشروعات (KYB)</h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>المشروع</th>
                        <th>صاحب المشروع</th>
                        <th>الشكل القانوني</th>
                        <th>السجل التجاري</th>
                        <th>البطاقة الضريبية</th>
                        <th>المستندات المرفقة</th>
                        <th>حالة التحقق</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody id="kybListBody">
                    <tr><td colspan="8" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($canReviewKyc): ?>
<div id="reviewModal" class="modal-backdrop">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="reviewModalTitle">مراجعة واعتماد المستندات</h3>
            <button type="button" class="modal-close" data-close-modal="reviewModal">✕</button>
        </div>
        <form id="reviewForm">
            <div class="modal-body">
                <input type="hidden" id="revAction">
                <input type="hidden" id="revTargetId">
                <div class="form-grid">
                    <div class="form-group full">
                        <label class="form-label">حالة التحقق القانوني *</label>
                        <select id="revStatus" class="form-control" required>
                            <?php foreach (get_kyc_status_labels() as $k => $lbl): ?>
                                <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">ملاحظات المراجع</label>
                        <textarea id="revNotes" class="form-control" placeholder="سبب الاعتماد أو المستندات الناقصة..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="reviewModal">إلغاء</button>
                <button type="submit" class="btn btn-primary">حفظ نتيجة المراجعة</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
const canSubmitKyc = <?= json_encode($canSubmitKyc) ?>;
const canReviewKyc = <?= json_encode($canReviewKyc) ?>;
let kycRecords = [];
let kybRecords = [];

function readFileAsDataUrl(inputId) {
    return new Promise((resolve, reject) => {
        const el = document.getElementById(inputId);
        if (!el || !el.files || !el.files[0]) return resolve(null);
        const file = el.files[0];
        if (file.size > 5 * 1024 * 1024) {
            return reject(new Error(`حجم الملف ${file.name} يتجاوز 5 ميجابايت.`));
        }
        const reader = new FileReader();
        reader.onload = () => resolve({ name: file.name, base64: reader.result });
        reader.onerror = () => reject(new Error('تعذر قراءة الملف المحدد.'));
        reader.readAsDataURL(file);
    });
}

async function loadKycData() {
    try {
        const res = await App.api('api/kyc.php');
        kycRecords = res.kyc_list || [];
        kybRecords = res.legal_docs || [];
        const projects = res.projects || [];

        const projSel = document.getElementById('kybProjectId');
        if (projSel) {
            projSel.innerHTML = projects.length
                ? projects.map(p => `<option value="${p.id}">${App.escapeHtml(p.name)}</option>`).join('')
                : '<option value="">أضف مشروعًا أولًا</option>';
            fillKybFormFromSelection();
        }

        if (canSubmitKyc) {
            const mine = kycRecords.find(k => Number(k.user_id) === Number(window.APP_USER.id));
            if (mine) {
                document.getElementById('kycIdExpiry').value = mine.national_id_expiry || '';
                document.getElementById('kycAddress').value = mine.full_address || '';
                document.getElementById('kycBankName').value = mine.bank_name || '';
                document.getElementById('kycHolder').value = mine.bank_account_holder || '';
                document.getElementById('kycIban').value = mine.iban || '';
                document.getElementById('kycAccNo').value = mine.account_number || '';
                document.getElementById('kycConsent').checked = Number(mine.legal_consent) === 1;
            }
        }
        renderKycTable();
        renderKybTable();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function fillKybFormFromSelection() {
    const pid = Number(document.getElementById('kybProjectId')?.value || 0);
    const doc = kybRecords.find(d => Number(d.project_id) === pid);
    if (doc) {
        document.getElementById('kybLegalForm').value = doc.legal_form || 'منشأة فردية';
        document.getElementById('kybPremise').value = doc.premise_type || 'leased';
        document.getElementById('kybCrNo').value = doc.commercial_register_no || '';
        document.getElementById('kybCrExpiry').value = doc.commercial_register_expiry || '';
        document.getElementById('kybTaxNo').value = doc.tax_card_no || '';
        document.getElementById('kybLicenseNo').value = doc.license_no || '';
        document.getElementById('kybGuaranteeType').value = doc.guarantee_type || 'كشف حساب بنكي وتدفقات نقدية';
        document.getElementById('kybGuaranteeDetails').value = doc.guarantee_details || '';
    }
}

function renderKycTable() {
    const tbody = document.getElementById('kycListBody');
    if (!kycRecords.length) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:var(--text-muted)">لا توجد ملفات تحقق مسجلة بعد.</td></tr>';
        return;
    }
    tbody.innerHTML = kycRecords.map(k => {
        const docs = [];
        if (k.id_front_file) docs.push(`<a href="api/kyc.php?download=id_front&id=${k.id}" target="_blank" class="btn btn-sm btn-outline">الوجه</a>`);
        if (k.id_back_file) docs.push(`<a href="api/kyc.php?download=id_back&id=${k.id}" target="_blank" class="btn btn-sm btn-outline">الظهر</a>`);
        return `
            <tr>
                <td><strong>${App.escapeHtml(k.full_name)}</strong><br><small>${App.escapeHtml(k.phone)}</small></td>
                <td>${App.escapeHtml(k.national_id_masked || k.national_id || '—')}</td>
                <td style="max-width:190px;"><small>${App.escapeHtml(k.full_address)}</small></td>
                <td><strong>${App.escapeHtml(k.bank_name)}</strong><br><small dir="ltr">${App.escapeHtml(k.iban_masked || k.iban)}</small></td>
                <td><div class="actions-cell">${docs.length ? docs.join('') : '<small style="color:var(--text-muted)">لم تُرفع صور</small>'}</div></td>
                <td>${Number(k.legal_consent) === 1 ? '<span class="badge badge-success">موافق</span>' : '<span class="badge badge-danger">غير موافق</span>'}</td>
                <td>${App.statusBadge(k.verification_status)}${k.reviewer_notes ? `<br><small style="color:var(--text-muted)">${App.escapeHtml(k.reviewer_notes)}</small>` : ''}</td>
                <td>${canReviewKyc ? `<button type="button" class="btn btn-sm btn-primary" onclick="openReviewModal('review_kyc', ${k.id}, '${k.verification_status}')">مراجعة</button>` : '—'}</td>
            </tr>
        `;
    }).join('');
}

function renderKybTable() {
    const tbody = document.getElementById('kybListBody');
    if (!kybRecords.length) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:var(--text-muted)">لا توجد مستندات قانونية مسجلة للمشروعات بعد.</td></tr>';
        return;
    }
    tbody.innerHTML = kybRecords.map(d => {
        const docs = [];
        if (d.cr_document_file) docs.push(`<a href="api/kyc.php?download=cr_doc&id=${d.id}" target="_blank" class="btn btn-sm btn-outline">السجل التجاري</a>`);
        if (d.tax_document_file) docs.push(`<a href="api/kyc.php?download=tax_doc&id=${d.id}" target="_blank" class="btn btn-sm btn-outline">الضريبية</a>`);
        if (d.tax_return_file) docs.push(`<a href="api/kyc.php?download=tax_return&id=${d.id}" target="_blank" class="btn btn-sm btn-outline">الإقرار الضريبي</a>`);
        if (d.monthly_income_proof_file) docs.push(`<a href="api/kyc.php?download=income_proof&id=${d.id}" target="_blank" class="btn btn-sm btn-outline">الدخل الشهري</a>`);
        if (d.capital_proof_file) docs.push(`<a href="api/kyc.php?download=capital_proof&id=${d.id}" target="_blank" class="btn btn-sm btn-outline">رأس المال</a>`);
        if (d.license_document_file) docs.push(`<a href="api/kyc.php?download=license_doc&id=${d.id}" target="_blank" class="btn btn-sm btn-outline">الترخيص</a>`);
        if (d.guarantee_document_file) docs.push(`<a href="api/kyc.php?download=guarantee_doc&id=${d.id}" target="_blank" class="btn btn-sm btn-outline">الضمان</a>`);
        return `
            <tr>
                <td><strong>${App.escapeHtml(d.project_name)}</strong><br><small style="color:var(--text-muted)">${App.escapeHtml(d.guarantee_type || '')}</small></td>
                <td>${App.escapeHtml(d.owner_name)}</td>
                <td>${App.escapeHtml(d.legal_form)}<br><small>${d.premise_type === 'owned' ? 'مقر ملك' : 'مقر إيجار'}</small></td>
                <td><strong>${App.escapeHtml(d.commercial_register_no)}</strong><br><small>${App.escapeHtml(d.commercial_register_expiry || '')}</small></td>
                <td>${App.escapeHtml(d.tax_card_no)}</td>
                <td><div class="actions-cell">${docs.length ? docs.join('') : '<small style="color:var(--text-muted)">لم تُرفع ملفات</small>'}</div></td>
                <td>${App.statusBadge(d.verification_status)}${d.reviewer_notes ? `<br><small style="color:var(--text-muted)">${App.escapeHtml(d.reviewer_notes)}</small>` : ''}</td>
                <td>${canReviewKyc ? `<button type="button" class="btn btn-sm btn-primary" onclick="openReviewModal('review_legal', ${d.id}, '${d.verification_status}')">مراجعة</button>` : '—'}</td>
            </tr>
        `;
    }).join('');
}

function openReviewModal(action, id, currentStatus) {
    document.getElementById('revAction').value = action;
    document.getElementById('revTargetId').value = id;
    document.getElementById('revStatus').value = currentStatus || 'verified';
    document.getElementById('revNotes').value = '';
    document.getElementById('reviewModalTitle').textContent = action === 'review_kyc' ? 'مراجعة ملف العميل والبنك (KYC)' : 'مراجعة المستندات القانونية للمشروع (KYB)';
    App.openModal('reviewModal');
}

document.addEventListener('DOMContentLoaded', () => {
    loadKycData();

    document.getElementById('kybProjectId')?.addEventListener('change', fillKybFormFromSelection);

    document.getElementById('kycForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const front = await readFileAsDataUrl('kycFrontFile');
            const back = await readFileAsDataUrl('kycBackFile');
            const res = await App.api('api/kyc.php', {
                method: 'POST',
                body: {
                    action: 'save_kyc',
                    national_id_expiry: document.getElementById('kycIdExpiry').value,
                    full_address: document.getElementById('kycAddress').value,
                    bank_name: document.getElementById('kycBankName').value,
                    bank_account_holder: document.getElementById('kycHolder').value,
                    iban: document.getElementById('kycIban').value,
                    account_number: document.getElementById('kycAccNo').value,
                    legal_consent: document.getElementById('kycConsent').checked,
                    id_front_name: front?.name,
                    id_front_base64: front?.base64,
                    id_back_name: back?.name,
                    id_back_base64: back?.base64,
                }
            });
            App.toast(res.message);
            loadKycData();
        } catch (err) {
            App.toast(err.message, 'error');
        }
    });

    document.getElementById('kybForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const cr = await readFileAsDataUrl('kybCrFile');
            const tax = await readFileAsDataUrl('kybTaxFile');
            const taxRet = await readFileAsDataUrl('kybTaxReturnFile');
            const income = await readFileAsDataUrl('kybIncomeFile');
            const capital = await readFileAsDataUrl('kybCapitalFile');
            const lic = await readFileAsDataUrl('kybLicenseFile');
            const guar = await readFileAsDataUrl('kybGuaranteeFile');
            const res = await App.api('api/kyc.php', {
                method: 'POST',
                body: {
                    action: 'save_legal',
                    project_id: document.getElementById('kybProjectId').value,
                    legal_form: document.getElementById('kybLegalForm').value,
                    premise_type: document.getElementById('kybPremise').value,
                    commercial_register_no: document.getElementById('kybCrNo').value,
                    commercial_register_expiry: document.getElementById('kybCrExpiry').value,
                    tax_card_no: document.getElementById('kybTaxNo').value,
                    license_no: document.getElementById('kybLicenseNo').value,
                    guarantee_type: document.getElementById('kybGuaranteeType').value,
                    guarantee_details: document.getElementById('kybGuaranteeDetails').value,
                    cr_name: cr?.name, cr_base64: cr?.base64,
                    tax_name: tax?.name, tax_base64: tax?.base64,
                    tax_return_name: taxRet?.name, tax_return_base64: taxRet?.base64,
                    income_name: income?.name, income_base64: income?.base64,
                    capital_name: capital?.name, capital_base64: capital?.base64,
                    license_name: lic?.name, license_base64: lic?.base64,
                    guarantee_name: guar?.name, guarantee_base64: guar?.base64,
                }
            });
            App.toast(res.message);
            loadKycData();
        } catch (err) {
            App.toast(err.message, 'error');
        }
    });

    document.getElementById('reviewForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await App.api('api/kyc.php', {
                method: 'PUT',
                body: {
                    action: document.getElementById('revAction').value,
                    id: document.getElementById('revTargetId').value,
                    verification_status: document.getElementById('revStatus').value,
                    reviewer_notes: document.getElementById('revNotes').value,
                }
            });
            App.toast(res.message);
            App.closeModal('reviewModal');
            loadKycData();
        } catch (err) {
            App.toast(err.message, 'error');
        }
    });
});
</script>

<?php render_layout_end(); ?>
