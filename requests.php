<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
$user = require_login();
$canCreate = in_array($user['role'], ['admin', 'project_owner'], true);
render_layout_start('إدارة طلبات التمويل', 'requests', $user);
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">سجل طلبات التمويل ومتابعة حالاتها</h2>
        <?php if ($canCreate): ?>
            <button type="button" class="btn btn-primary" onclick="openRequestModal()">+ تقديم طلب تمويل</button>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="table-toolbar">
            <div class="toolbar-filters">
                <input type="text" id="reqSearch" class="form-control" style="max-width:260px;" placeholder="بحث برقم الطلب أو المشروع أو الجهة...">
                <select id="reqStatusFilter" class="form-control" style="max-width:190px;">
                    <option value="">كل الحالات</option>
                    <?php foreach (get_request_statuses() as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="requestsTable">
                <thead>
                    <tr>
                        <th data-sort="request_code">رقم الطلب</th>
                        <th data-sort="project_name">المشروع</th>
                        <th data-sort="owner_name">صاحب المشروع</th>
                        <th data-sort="entity_name">جهة التمويل</th>
                        <th data-sort="requested_amount">مبلغ التمويل</th>
                        <th data-sort="repayment_months">مدة السداد</th>
                        <th data-sort="request_date">تاريخ التقديم</th>
                        <th data-sort="analyst_name">المحلل المسند</th>
                        <th data-sort="status">الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody id="requestsBody">
                    <tr><td colspan="10" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="requestsPagination" class="pagination-bar"></div>
    </div>
</div>

<!-- نافذة تقديم / تعديل طلب تمويل -->
<div id="requestModal" class="modal-backdrop">
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3 id="requestModalTitle">تقديم طلب تمويل جديد</h3>
            <button type="button" class="modal-close" data-close-modal="requestModal">✕</button>
        </div>
        <form id="requestForm">
            <div class="modal-body">
                <input type="hidden" id="reqId">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">المشروع المرتبط *</label>
                        <select id="reqProjectId" class="form-control" required></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">جهة التمويل المطلوبة *</label>
                        <select id="reqEntityId" class="form-control" required></select>
                        <small id="entityLimitsHint" style="color:var(--text-muted);"></small>
                    </div>
                    <div class="form-group">
                        <label class="form-label">مبلغ التمويل المطلوب (ج.م) *</label>
                        <input type="number" step="0.01" min="1" id="reqAmount" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">مدة السداد (بالأشهر) *</label>
                        <input type="number" min="1" id="reqMonths" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">تاريخ تقديم الطلب *</label>
                        <input type="date" id="reqDate" class="form-control" required>
                    </div>
                    <?php if ($user['role'] === 'admin'): ?>
                        <div class="form-group">
                            <label class="form-label">إسناد إلى محلل التمويل</label>
                            <select id="reqAnalystId" class="form-control"></select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">حالة الطلب</label>
                            <select id="reqStatus" class="form-control">
                                <?php foreach (get_request_statuses() as $k => $lbl): ?>
                                    <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="form-group full">
                        <label class="form-label">الغرض من التمويل *</label>
                        <textarea id="reqPurpose" class="form-control" required></textarea>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">ملاحظات إضافية</label>
                        <textarea id="reqNotes" class="form-control"></textarea>
                    </div>
                    <div class="form-group full">
                        <label style="display:flex;gap:8px;align-items:flex-start;font-size:13px;font-weight:700;color:var(--navy-900);cursor:pointer;">
                            <input type="checkbox" id="reqLegalConfirm" required style="margin-top:4px;">
                            <span>أقر بصحة البيانات المالية والقانونية المقدمة وأوافق على الشروط والتفويض بدراسة الطلب ائتمانيًا (<a href="kyc.php" style="color:var(--blue-600);text-decoration:underline;">استكمال الملف القانوني والبنكي</a>).</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="requestModal">إلغاء</button>
                <button type="submit" class="btn btn-primary">حفظ طلب التمويل</button>
            </div>
        </form>
    </div>
</div>

<!-- نافذة استعراض تفاصيل الطلب والتحليل والقرار -->
<div id="requestDetailModal" class="modal-backdrop">
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3>تفاصيل طلب التمويل</h3>
            <button type="button" class="modal-close" data-close-modal="requestDetailModal">✕</button>
        </div>
        <div class="modal-body" id="requestDetailBody"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" data-close-modal="requestDetailModal">إغلاق</button>
        </div>
    </div>
</div>

<script>
const userRole = window.APP_USER.role;
let allRequests = [];
let availableProjects = [];
let availableEntities = [];
let availableAnalysts = [];
let sortState = { key: 'id', dir: 'desc' };
let currentPage = 1;

async function loadRequests() {
    try {
        const res = await App.api('api/funding_requests.php');
        allRequests = res.requests || [];
        availableProjects = res.projects || [];
        availableEntities = res.entities || [];
        availableAnalysts = res.analysts || [];

        const projSel = document.getElementById('reqProjectId');
        if (projSel) {
            projSel.innerHTML = availableProjects.length
                ? availableProjects.map(p => `<option value="${p.id}">${App.escapeHtml(p.name)}</option>`).join('')
                : '<option value="">لا توجد مشروعات مضافة بعد</option>';
        }
        const entSel = document.getElementById('reqEntityId');
        if (entSel) {
            entSel.innerHTML = availableEntities.map(e => `<option value="${e.id}">${App.escapeHtml(e.name)}</option>`).join('');
            updateEntityLimitsHint();
        }
        const anaSel = document.getElementById('reqAnalystId');
        if (anaSel) {
            anaSel.innerHTML = '<option value="">— غير مسند —</option>' + availableAnalysts.map(a => `<option value="${a.id}">${App.escapeHtml(a.full_name)}</option>`).join('');
        }
        renderRequests();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function updateEntityLimitsHint() {
    const entId = Number(document.getElementById('reqEntityId')?.value || 0);
    const e = availableEntities.find(x => Number(x.id) === entId);
    const hint = document.getElementById('entityLimitsHint');
    if (hint && e) {
        hint.textContent = `النطاق المسموح: ${App.formatMoney(e.min_amount)} إلى ${App.formatMoney(e.max_amount)} | أقصى مدة: ${e.max_term_months} شهرًا | العائد الاسترشادي: ${e.annual_rate_percent}%`;
    }
}

function renderRequests() {
    const q = document.getElementById('reqSearch').value.trim().toLowerCase();
    const st = document.getElementById('reqStatusFilter').value;

    let rows = allRequests.filter(r => {
        const matchQ = !q || [r.request_code, r.project_name, r.owner_name, r.entity_name, r.purpose].some(v => String(v || '').toLowerCase().includes(q));
        const matchS = !st || r.status === st;
        return matchQ && matchS;
    });

    rows = App.sortArray(rows, sortState.key, sortState.dir);
    const pageInfo = App.paginate(rows, currentPage, 8);
    currentPage = pageInfo.page;
    App.renderPagination('requestsPagination', pageInfo, (p) => { currentPage = p; renderRequests(); });

    const tbody = document.getElementById('requestsBody');
    if (!pageInfo.items.length) {
        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;color:var(--text-muted)">لا توجد طلبات تمويل مطابقة.</td></tr>';
        return;
    }

    tbody.innerHTML = pageInfo.items.map(r => {
        let actions = `<button type="button" class="btn btn-sm btn-outline" onclick="viewRequestDetail(${r.id})">التفاصيل</button>`;
        if (userRole === 'admin') {
            actions += `<button type="button" class="btn btn-sm btn-primary" onclick="openRequestModal(${r.id})">إدارة</button>`;
            actions += `<button type="button" class="btn btn-sm btn-danger-outline" onclick="deleteRequest(${r.id})">حذف</button>`;
        } else if (userRole === 'project_owner' && r.status === 'pending') {
            actions += `<button type="button" class="btn btn-sm btn-primary" onclick="openRequestModal(${r.id})">تعديل</button>`;
            actions += `<button type="button" class="btn btn-sm btn-danger-outline" onclick="cancelRequest(${r.id})">إلغاء</button>`;
        } else if (userRole === 'analyst' && ['pending', 'under_study'].includes(r.status)) {
            if (!r.assigned_analyst_id) {
                actions += `<button type="button" class="btn btn-sm btn-navy" onclick="claimRequest(${r.id})">استلام للدراسة</button>`;
            }
            actions += `<a href="analysis.php?request_id=${r.id}" class="btn btn-sm btn-primary">تحليل مالي</a>`;
        } else if (userRole === 'entity_rep' && !['cancelled'].includes(r.status)) {
            actions += `<a href="decisions.php?request_id=${r.id}" class="btn btn-sm btn-navy">القرار</a>`;
        }

        return `
            <tr>
                <td><strong>${App.escapeHtml(r.request_code)}</strong></td>
                <td>${App.escapeHtml(r.project_name)}</td>
                <td>${App.escapeHtml(r.owner_name)}</td>
                <td>${App.escapeHtml(r.entity_name)}</td>
                <td><strong>${App.formatMoney(r.requested_amount)}</strong></td>
                <td>${r.repayment_months} شهرًا</td>
                <td>${App.escapeHtml(r.request_date)}</td>
                <td>${App.escapeHtml(r.analyst_name || 'غير مسند')}</td>
                <td>${App.statusBadge(r.status)}</td>
                <td><div class="actions-cell">${actions}</div></td>
            </tr>
        `;
    }).join('');
}

function openRequestModal(id = null) {
    if (!id && !availableProjects.length) {
        App.toast('يرجى إضافة مشروع أولًا قبل تقديم طلب تمويل.', 'error');
        return;
    }
    document.getElementById('requestForm').reset();
    document.getElementById('reqId').value = id || '';
    document.getElementById('reqProjectId').disabled = false;
    document.getElementById('reqEntityId').disabled = false;

    if (id) {
        const r = allRequests.find(x => Number(x.id) === Number(id));
        if (!r) return;
        document.getElementById('requestModalTitle').textContent = `تعديل الطلب ${r.request_code}`;
        document.getElementById('reqProjectId').value = r.project_id;
        document.getElementById('reqEntityId').value = r.financing_entity_id;
        document.getElementById('reqProjectId').disabled = true;
        document.getElementById('reqEntityId').disabled = true;
        document.getElementById('reqAmount').value = r.requested_amount;
        document.getElementById('reqMonths').value = r.repayment_months;
        document.getElementById('reqDate').value = r.request_date;
        document.getElementById('reqPurpose').value = r.purpose;
        document.getElementById('reqNotes').value = r.notes || '';
        if (document.getElementById('reqAnalystId')) document.getElementById('reqAnalystId').value = r.assigned_analyst_id || '';
        if (document.getElementById('reqStatus')) document.getElementById('reqStatus').value = r.status;
    } else {
        document.getElementById('requestModalTitle').textContent = 'تقديم طلب تمويل جديد';
        document.getElementById('reqDate').value = new Date().toISOString().slice(0, 10);
    }
    updateEntityLimitsHint();
    App.openModal('requestModal');
}

async function viewRequestDetail(id) {
    try {
        const res = await App.api(`api/funding_requests.php?id=${id}`);
        const r = res.request;
        const a = res.analysis;
        const d = res.decision;
        const kyc = res.kyc;
        const kyb = res.kyb;

        let html = `
            <div class="metrics-preview-grid">
                <div class="metric-tile"><small>رقم الطلب</small><strong>${App.escapeHtml(r.request_code)}</strong></div>
                <div class="metric-tile"><small>مبلغ التمويل</small><strong>${App.formatMoney(r.requested_amount)}</strong></div>
                <div class="metric-tile"><small>المدة</small><strong>${r.repayment_months} شهرًا</strong></div>
                <div class="metric-tile"><small>الحالة الحالية</small><div>${App.statusBadge(r.status)}</div></div>
                <div class="metric-tile"><small>تحقق العميل والبنك (KYC)</small><div>${kyc ? App.statusBadge(kyc.verification_status) : '<span class="badge badge-danger">غير مستكمل</span>'}</div></div>
                <div class="metric-tile"><small>المستندات القانونية (KYB)</small><div>${kyb ? App.statusBadge(kyb.verification_status) : '<span class="badge badge-danger">غير مستكمل</span>'}</div></div>
            </div>
            <p><strong>المشروع:</strong> ${App.escapeHtml(r.project_name)} | <strong>صاحب المشروع:</strong> ${App.escapeHtml(r.owner_name)}</p>
            <p><strong>جهة التمويل:</strong> ${App.escapeHtml(r.entity_name)} | <strong>المحلل المسند:</strong> ${App.escapeHtml(r.analyst_name || 'غير مسند')}</p>
            ${kyc ? `<p><small>البنك: ${App.escapeHtml(kyc.bank_name)} | IBAN: <span dir="ltr">${App.escapeHtml(kyc.iban_masked)}</span></small></p>` : ''}
            ${kyb ? `
                <p><small>الشكل القانوني: ${App.escapeHtml(kyb.legal_form)} | سجل تجاري: ${App.escapeHtml(kyb.commercial_register_no)} | بطاقة ضريبية: ${App.escapeHtml(kyb.tax_card_no)} | الضمان: ${App.escapeHtml(kyb.guarantee_type || '—')}</small></p>
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin:8px 0;">
                    ${kyb.cr_document_file ? `<a href="api/kyc.php?download=cr_doc&id=${kyb.id}" target="_blank" class="btn btn-sm btn-outline">✅ السجل التجاري</a>` : '<span class="badge badge-danger">❌ السجل التجاري</span>'}
                    ${kyb.tax_document_file ? `<a href="api/kyc.php?download=tax_doc&id=${kyb.id}" target="_blank" class="btn btn-sm btn-outline">✅ السجل الضريبي</a>` : '<span class="badge badge-danger">❌ السجل الضريبي</span>'}
                    ${kyb.monthly_income_proof_file ? `<a href="api/kyc.php?download=income_proof&id=${kyb.id}" target="_blank" class="btn btn-sm btn-outline">✅ إثبات الدخل الشهري</a>` : '<span class="badge badge-danger">❌ إثبات الدخل الشهري</span>'}
                    ${kyb.capital_proof_file ? `<a href="api/kyc.php?download=capital_proof&id=${kyb.id}" target="_blank" class="btn btn-sm btn-outline">✅ إثبات رأس المال</a>` : '<span class="badge badge-danger">❌ إثبات رأس المال</span>'}
                    ${kyb.tax_return_file ? `<a href="api/kyc.php?download=tax_return&id=${kyb.id}" target="_blank" class="btn btn-sm btn-outline">✅ الإقرار الضريبي</a>` : ''}
                    ${kyb.guarantee_document_file ? `<a href="api/kyc.php?download=guarantee_doc&id=${kyb.id}" target="_blank" class="btn btn-sm btn-outline">✅ مستند الضمان</a>` : ''}
                </div>
            ` : ''}
            <p style="margin-top:8px;"><strong>الغرض من التمويل:</strong><br>${App.escapeHtml(r.purpose)}</p>
        `;

        if (a) {
            html += `
                <hr style="margin:14px 0;border:none;border-top:1px solid var(--border);">
                <h4 style="color:var(--navy-900);margin-bottom:8px;">ملخص التحليل المالي (مؤشرات استرشادية)</h4>
                <div class="metrics-preview-grid">
                    <div class="metric-tile"><small>صافي الربح</small><strong>${App.formatMoney(a.net_profit)}</strong></div>
                    <div class="metric-tile"><small>هامش الربح</small><strong>${a.profit_margin}%</strong></div>
                    <div class="metric-tile"><small>القسط الشهري المتوقع</small><strong>${App.formatMoney(a.expected_monthly_installment)}</strong></div>
                    <div class="metric-tile"><small>نسبة الالتزامات</small><strong>${a.debt_to_income_ratio}%</strong></div>
                    <div class="metric-tile"><small>القدرة على السداد</small><div>${App.capacityBadge(a.repayment_capacity_level)} (${a.repayment_capacity_score}/100)</div></div>
                    <div class="metric-tile"><small>التوصية</small><div>${App.statusBadge(a.recommendation)}</div></div>
                </div>
                <p><strong>توصية وملاحظات المحلل (${App.escapeHtml(a.analyst_name)}):</strong> ${App.escapeHtml(a.analyst_notes)}</p>
            `;
        } else {
            html += `<div class="alert alert-info" style="margin-top:12px;">لا يوجد تحليل مالي متاح للعرض لهذا الطلب حاليًا.</div>`;
        }

        if (d) {
            html += `
                <hr style="margin:14px 0;border:none;border-top:1px solid var(--border);">
                <h4 style="color:var(--navy-900);margin-bottom:8px;">قرار جهة التمويل الرسمي</h4>
                <p><strong>القرار:</strong> ${App.statusBadge(d.decision)} | <strong>المبلغ المعتمد:</strong> ${App.formatMoney(d.approved_amount)} | <strong>المدة:</strong> ${d.approved_months} شهرًا</p>
                <p><strong>حيثيات القرار:</strong> ${App.escapeHtml(d.decision_notes)}</p>
                ${d.conditions_text ? `<p><strong>الشروط:</strong> ${App.escapeHtml(d.conditions_text)}</p>` : ''}
            `;
        }

        document.getElementById('requestDetailBody').innerHTML = html + `
            <hr style="margin:14px 0;border:none;border-top:1px solid var(--border);">
            <h4 style="color:var(--navy-900);margin-bottom:8px;">المستندات والمرفقات الداعمة للطلب</h4>
            <div id="reqAttachmentsList" style="margin-bottom:12px;">جاري تحميل المرفقات...</div>
            ${['admin', 'project_owner', 'analyst'].includes(userRole) ? `
                <form id="attachmentUploadForm" class="form-grid" style="background:var(--bg-subtle);padding:12px;border-radius:10px;border:1px solid var(--border);">
                    <div class="form-group">
                        <label class="form-label">عنوان المستند *</label>
                        <input type="text" id="attTitle" class="form-control" placeholder="مثل: السجل التجاري / دراسة الجدوى" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">الملف (PDF أو صورة، حتى 5MB) *</label>
                        <input type="file" id="attFile" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp" required>
                    </div>
                    <div class="form-group full" style="align-items:flex-end;">
                        <button type="submit" class="btn btn-sm btn-primary">رفع وإرفاق المستند</button>
                    </div>
                </form>
            ` : ''}
            <hr style="margin:16px 0;border:none;border-top:1px solid var(--border);">
            <h4 style="color:var(--navy-900);margin-bottom:8px;">المراسلات والاستفسارات على الطلب</h4>
            <div id="reqCommentsList" style="max-height:220px;overflow-y:auto;margin-bottom:10px;display:flex;flex-direction:column;gap:8px;">جاري تحميل المراسلات...</div>
            <form id="commentForm" style="display:flex;flex-direction:column;gap:8px;background:var(--bg-subtle);padding:12px;border-radius:10px;border:1px solid var(--border);">
                <textarea id="commentMessage" class="form-control" style="min-height:68px;" placeholder="اكتب استفسارًا أو ردًا حول الطلب..." required></textarea>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    ${userRole !== 'project_owner' ? `
                        <label style="display:flex;gap:6px;align-items:center;font-size:12.5px;color:var(--text-secondary);cursor:pointer;">
                            <input type="checkbox" id="commentInternal">
                            <span>ملاحظة داخلية (تظهر للمحلل وجهة التمويل فقط ولا تظهر لصاحب المشروع)</span>
                        </label>
                    ` : '<span></span>'}
                    <button type="submit" class="btn btn-sm btn-navy">إرسال الرسالة</button>
                </div>
            </form>
        `;
        App.openModal('requestDetailModal');
        await Promise.all([loadRequestAttachments(id), loadRequestComments(id)]);

        const commentForm = document.getElementById('commentForm');
        if (commentForm) {
            commentForm.addEventListener('submit', async (ev) => {
                ev.preventDefault();
                try {
                    const resC = await App.api('api/comments.php', {
                        method: 'POST',
                        body: {
                            funding_request_id: id,
                            message: document.getElementById('commentMessage').value,
                            is_internal: document.getElementById('commentInternal')?.checked || false,
                        }
                    });
                    App.toast(resC.message);
                    document.getElementById('commentMessage').value = '';
                    if (document.getElementById('commentInternal')) document.getElementById('commentInternal').checked = false;
                    await loadRequestComments(id);
                } catch (err) {
                    App.toast(err.message, 'error');
                }
            });
        }

        const uploadForm = document.getElementById('attachmentUploadForm');
        if (uploadForm) {
            uploadForm.addEventListener('submit', async (ev) => {
                ev.preventDefault();
                const fileInput = document.getElementById('attFile');
                const file = fileInput.files[0];
                if (!file) return;
                if (file.size > 5 * 1024 * 1024) {
                    App.toast('الحد الأقصى لحجم الملف 5 ميجابايت.', 'error');
                    return;
                }
                const reader = new FileReader();
                reader.onload = async () => {
                    try {
                        const resUp = await App.api('api/attachments.php', {
                            method: 'POST',
                            body: {
                                funding_request_id: id,
                                title: document.getElementById('attTitle').value,
                                file_name: file.name,
                                content_base64: reader.result,
                            }
                        });
                        App.toast(resUp.message);
                        uploadForm.reset();
                        await loadRequestAttachments(id);
                    } catch (err) {
                        App.toast(err.message, 'error');
                    }
                };
                reader.readAsDataURL(file);
            });
        }
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

async function loadRequestAttachments(requestId) {
    const box = document.getElementById('reqAttachmentsList');
    if (!box) return;
    try {
        const res = await App.api(`api/attachments.php?request_id=${requestId}`);
        const list = res.attachments || [];
        if (!list.length) {
            box.innerHTML = '<p style="color:var(--text-muted);font-size:13px;">لا توجد مستندات مرفقة لهذا الطلب حتى الآن.</p>';
            return;
        }
        box.innerHTML = list.map(a => `
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border:1px solid var(--border);border-radius:8px;margin-bottom:6px;gap:8px;flex-wrap:wrap;">
                <div>
                    <strong>${App.escapeHtml(a.title)}</strong>
                    <small style="display:block;color:var(--text-muted);">${App.escapeHtml(a.original_name)} — ${(Number(a.file_size || 0) / 1024).toFixed(1)} KB — بواسطة ${App.escapeHtml(a.uploaded_by_name)}</small>
                </div>
                <div style="display:flex;gap:6px;">
                    <a href="api/attachments.php?download=${a.id}" class="btn btn-sm btn-outline" target="_blank">تنزيل</a>
                    ${(userRole === 'admin' || Number(a.uploaded_by) === Number(window.APP_USER.id)) ? `<button type="button" class="btn btn-sm btn-danger-outline" onclick="deleteAttachment(${a.id}, ${requestId})">حذف</button>` : ''}
                </div>
            </div>
        `).join('');
    } catch (err) {
        box.innerHTML = `<p style="color:var(--red-600);font-size:13px;">${App.escapeHtml(err.message)}</p>`;
    }
}

async function deleteAttachment(attId, requestId) {
    if (!confirm('هل تريد حذف هذا المرفق؟')) return;
    try {
        const res = await App.api('api/attachments.php', { method: 'DELETE', body: { id: attId } });
        App.toast(res.message);
        await loadRequestAttachments(requestId);
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

async function loadRequestComments(requestId) {
    const box = document.getElementById('reqCommentsList');
    if (!box) return;
    const roleMap = { admin: 'مدير النظام', project_owner: 'صاحب المشروع', analyst: 'محلل التمويل', entity_rep: 'ممثل جهة التمويل' };
    try {
        const res = await App.api(`api/comments.php?request_id=${requestId}`);
        const list = res.comments || [];
        if (!list.length) {
            box.innerHTML = '<p style="color:var(--text-muted);font-size:13px;">لا توجد مراسلات على هذا الطلب حتى الآن.</p>';
            return;
        }
        box.innerHTML = list.map(c => `
            <div style="padding:10px 12px;border-radius:10px;border:1px solid ${Number(c.is_internal) === 1 ? '#fde68a' : 'var(--border)'};background:${Number(c.is_internal) === 1 ? '#fffbeb' : 'var(--white)'};">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;font-size:12px;">
                    <strong>${App.escapeHtml(c.author_name)} <span class="badge badge-neutral">${App.escapeHtml(roleMap[c.author_role] || c.author_role)}</span> ${Number(c.is_internal) === 1 ? '<span class="badge badge-warning">داخلية</span>' : ''}</strong>
                    <small style="color:var(--text-muted);">${App.escapeHtml(c.created_at)}</small>
                </div>
                <p style="font-size:13.5px;margin:0;">${App.escapeHtml(c.message)}</p>
            </div>
        `).join('');
        box.scrollTop = box.scrollHeight;
    } catch (err) {
        box.innerHTML = `<p style="color:var(--red-600);font-size:13px;">${App.escapeHtml(err.message)}</p>`;
    }
}

async function claimRequest(id) {
    try {
        const res = await App.api('api/funding_requests.php', { method: 'PUT', body: { id, status: 'under_study' } });
        App.toast(res.message);
        loadRequests();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

async function cancelRequest(id) {
    if (!confirm('هل تريد إلغاء طلب التمويل؟')) return;
    try {
        const res = await App.api('api/funding_requests.php', { method: 'PUT', body: { id, action: 'cancel' } });
        App.toast(res.message);
        loadRequests();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

async function deleteRequest(id) {
    if (!confirm('هل أنت متأكد من حذف طلب التمويل نهائيًا؟')) return;
    try {
        const res = await App.api('api/funding_requests.php', { method: 'DELETE', body: { id } });
        App.toast(res.message);
        loadRequests();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('reqSearch').addEventListener('input', renderRequests);
    document.getElementById('reqStatusFilter').addEventListener('change', renderRequests);
    document.getElementById('reqEntityId')?.addEventListener('change', updateEntityLimitsHint);

    document.getElementById('requestForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('reqId').value;
        const payload = {
            id: id ? Number(id) : undefined,
            project_id: document.getElementById('reqProjectId').value,
            financing_entity_id: document.getElementById('reqEntityId').value,
            requested_amount: document.getElementById('reqAmount').value,
            repayment_months: document.getElementById('reqMonths').value,
            request_date: document.getElementById('reqDate').value,
            assigned_analyst_id: document.getElementById('reqAnalystId')?.value || null,
            status: document.getElementById('reqStatus')?.value,
            purpose: document.getElementById('reqPurpose').value,
            notes: document.getElementById('reqNotes').value,
        };
        try {
            const res = await App.api('api/funding_requests.php', { method: id ? 'PUT' : 'POST', body: payload });
            App.toast(res.message);
            App.closeModal('requestModal');
            loadRequests();
        } catch (err) {
            App.toast(err.message, 'error');
        }
    });

    App.bindTableSort('requestsTable', (key, dir) => { sortState = { key, dir }; renderRequests(); });
    loadRequests();
});
</script>

<?php render_layout_end(); ?>
