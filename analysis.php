<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
$user = require_login();
$canAnalyze = in_array($user['role'], ['admin', 'analyst'], true);
render_layout_start('التحليل المالي وتقييم المخاطر', 'analysis', $user);
?>

<div class="alert alert-info">
    <strong>منهجية الحساب والافتراضات:</strong>
    صافي الربح = الإيرادات − المصروفات |
    هامش الربح = (صافي الربح ÷ الإيرادات) × 100 |
    القسط الشهري المتوقع يحسب بصيغة الاستهلاك الثابت (PMT) وفق معدل العائد السنوي الاسترشادي لجهة التمويل (أو <?= DEFAULT_ANNUAL_RATE_PERCENT ?>% افتراضيًا).
    <br><small><?= e(ANALYTICAL_DISCLAIMER) ?></small>
</div>

<?php if ($canAnalyze): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">إجراء / تحديث التحليل المالي لطلب تمويل</h2>
        <button type="button" class="btn btn-sm btn-outline" onclick="previewAnalysisMetrics()">تحديث الحساب التقديري</button>
    </div>
    <div class="card-body">
        <form id="analysisForm">
            <div class="form-grid">
                <div class="form-group full">
                    <label class="form-label">اختر طلب التمويل *</label>
                    <select id="faRequestId" class="form-control" required></select>
                    <small id="faRequestMeta" style="color:var(--text-muted);"></small>
                </div>
                <div class="form-group">
                    <label class="form-label">إجمالي الإيرادات الشهرية (ج.م) *</label>
                    <div style="display:flex;gap:6px;">
                        <input type="number" step="0.01" min="0" id="faRevenues" class="form-control" required>
                        <button type="button" class="btn btn-sm btn-outline" style="white-space:nowrap;" onclick="useLoggedRevenues()">جلب الإيرادات المسجلة</button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">إجمالي المصروفات الشهرية (ج.م) *</label>
                    <div style="display:flex;gap:6px;">
                        <input type="number" step="0.01" min="0" id="faExpenses" class="form-control" required>
                        <button type="button" class="btn btn-sm btn-outline" style="white-space:nowrap;" onclick="useLoggedExpenses()">جلب المصروفات المسجلة</button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">الالتزامات الشهرية القائمة (ج.م)</label>
                    <input type="number" step="0.01" min="0" id="faObligations" class="form-control" value="0">
                </div>
                <div class="form-group">
                    <label class="form-label">معدل العائد السنوي الافتراضي (%) *</label>
                    <input type="number" step="0.01" min="0" id="faRate" class="form-control" value="<?= DEFAULT_ANNUAL_RATE_PERCENT ?>" required>
                </div>
            </div>

            <div class="metrics-preview-grid" id="metricsPreviewBox">
                <div class="metric-tile"><small>صافي الربح التقديري</small><strong id="prevNetProfit">0.00 ج.م</strong></div>
                <div class="metric-tile"><small>هامش الربح</small><strong id="prevMargin">0%</strong></div>
                <div class="metric-tile"><small>القسط الشهري المتوقع</small><strong id="prevInstallment">0.00 ج.م</strong></div>
                <div class="metric-tile"><small>نسبة الالتزامات</small><strong id="prevDTI">0%</strong></div>
                <div class="metric-tile"><small>درجة القدرة على السداد</small><strong id="prevScore">0 / 100</strong></div>
            </div>

            <div class="form-grid" style="margin-top:12px;">
                <div class="form-group">
                    <label class="form-label">درجة القدرة على السداد (0 - 100) *</label>
                    <input type="number" min="0" max="100" id="faScore" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">مستوى القدرة على السداد *</label>
                    <select id="faCapacityLevel" class="form-control">
                        <?php foreach (get_capacity_labels() as $k => $lbl): ?>
                            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">تقدير المخاطر *</label>
                    <select id="faRiskLevel" class="form-control">
                        <?php foreach (get_risk_labels() as $k => $lbl): ?>
                            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">توصية المحلل *</label>
                    <select id="faRecommendation" class="form-control">
                        <?php foreach (get_recommendation_labels() as $k => $lbl): ?>
                            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">تاريخ التحليل *</label>
                    <input type="date" id="faDate" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">إتاحة النتيجة لصاحب المشروع</label>
                    <select id="faVisible" class="form-control">
                        <option value="1">نعم — متاح لصاحب المشروع</option>
                        <option value="0">لا — للمحلل وجهة التمويل فقط</option>
                    </select>
                </div>
                <div class="form-group full">
                    <label class="form-label">تقرير وملاحظات المحلل المالي *</label>
                    <textarea id="faNotes" class="form-control" required placeholder="اكتب ملخص الدراسة المالية، نقاط القوة والضعف، والضمانات المقترحة..."></textarea>
                </div>
            </div>

            <div style="margin-top:14px;display:flex;gap:10px;justify-content:flex-end;">
                <button type="submit" class="btn btn-primary">حفظ واعتماد نتيجة التحليل المالي</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">سجل نتائج التحليل المالي</h2>
    </div>
    <div class="card-body">
        <div class="table-toolbar">
            <div class="toolbar-filters">
                <input type="text" id="faSearch" class="form-control" style="max-width:280px;" placeholder="بحث برقم الطلب أو اسم المشروع...">
                <select id="faRiskFilter" class="form-control" style="max-width:180px;">
                    <option value="">كل مستويات المخاطر</option>
                    <?php foreach (get_risk_labels() as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="analysesTable">
                <thead>
                    <tr>
                        <th data-sort="request_code">رقم الطلب</th>
                        <th data-sort="project_name">المشروع</th>
                        <th data-sort="total_revenues">الإيرادات</th>
                        <th data-sort="total_expenses">المصروفات</th>
                        <th data-sort="net_profit">صافي الربح</th>
                        <th data-sort="profit_margin">هامش الربح</th>
                        <th data-sort="expected_monthly_installment">القسط المتوقع</th>
                        <th data-sort="debt_to_income_ratio">نسبة الالتزامات</th>
                        <th data-sort="repayment_capacity_score">القدرة على السداد</th>
                        <th data-sort="risk_level">المخاطر</th>
                        <th data-sort="recommendation">التوصية</th>
                        <th>التفاصيل</th>
                    </tr>
                </thead>
                <tbody id="analysesBody">
                    <tr><td colspan="12" style="text-align:center;">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="analysesPagination" class="pagination-bar"></div>
    </div>
</div>

<div id="analysisDetailModal" class="modal-backdrop">
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3>تقرير التحليل المالي</h3>
            <button type="button" class="modal-close" data-close-modal="analysisDetailModal">✕</button>
        </div>
        <div class="modal-body" id="analysisDetailBody"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" data-close-modal="analysisDetailModal">إغلاق</button>
        </div>
    </div>
</div>

<script>
const canAnalyze = <?= json_encode($canAnalyze) ?>;
let allAnalyses = [];
let eligibleRequests = [];
let sortState = { key: 'id', dir: 'desc' };
let currentPage = 1;

function useLoggedExpenses() {
    const reqId = Number(document.getElementById('faRequestId')?.value || 0);
    const req = eligibleRequests.find(r => Number(r.id) === reqId);
    if (!req) return;
    document.getElementById('faExpenses').value = Number(req.logged_expenses_total || 0);
    previewAnalysisMetrics();
    App.toast('تم جلب مجموع المصروفات المسجلة للمشروع.');
}

function useLoggedRevenues() {
    const reqId = Number(document.getElementById('faRequestId')?.value || 0);
    const req = eligibleRequests.find(r => Number(r.id) === reqId);
    if (!req) return;
    document.getElementById('faRevenues').value = Number(req.logged_revenues_total || 0);
    previewAnalysisMetrics();
    App.toast('تم جلب مجموع الإيرادات المسجلة للمشروع.');
}

async function loadAnalyses() {
    try {
        const res = await App.api('api/financial_analyses.php');
        allAnalyses = res.analyses || [];
        eligibleRequests = res.requests || [];

        if (canAnalyze) {
            const sel = document.getElementById('faRequestId');
            sel.innerHTML = eligibleRequests.length
                ? eligibleRequests.map(r => `<option value="${r.id}">${App.escapeHtml(r.request_code)} — ${App.escapeHtml(r.project_name)} (${App.formatMoney(r.requested_amount)} / ${r.repayment_months} شهرًا) ${r.has_analysis > 0 ? '[تم تحليله]' : '[بانتظار التحليل]'}</option>`).join('')
                : '<option value="">لا توجد طلبات متاحة للتحليل حاليًا</option>';

            const urlReq = new URLSearchParams(window.location.search).get('request_id');
            if (urlReq && eligibleRequests.some(r => String(r.id) === urlReq)) {
                sel.value = urlReq;
            }
            onRequestSelectionChange();
        }
        renderAnalyses();
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function onRequestSelectionChange() {
    if (!canAnalyze) return;
    const reqId = Number(document.getElementById('faRequestId').value || 0);
    const req = eligibleRequests.find(r => Number(r.id) === reqId);
    if (!req) return;

    const existing = allAnalyses.find(a => Number(a.funding_request_id) === reqId);
    document.getElementById('faRequestMeta').textContent =
        `جهة التمويل: ${req.entity_name} | المبلغ المطلوب: ${App.formatMoney(req.requested_amount)} | المدة: ${req.repayment_months} شهرًا | إجمالي المصروفات المسجلة بالمشروع: ${App.formatMoney(req.logged_expenses_total)}`;

    if (existing) {
        document.getElementById('faRevenues').value = existing.total_revenues;
        document.getElementById('faExpenses').value = existing.total_expenses;
        document.getElementById('faObligations').value = existing.existing_obligations;
        document.getElementById('faRate').value = existing.assumed_annual_rate;
        document.getElementById('faScore').value = existing.repayment_capacity_score;
        document.getElementById('faCapacityLevel').value = existing.repayment_capacity_level;
        document.getElementById('faRiskLevel').value = existing.risk_level;
        document.getElementById('faRecommendation').value = existing.recommendation;
        document.getElementById('faVisible').value = existing.visible_to_owner;
        document.getElementById('faDate').value = existing.analysis_date;
        document.getElementById('faNotes').value = existing.analyst_notes;
    } else {
        document.getElementById('faRevenues').value = req.project_revenues;
        document.getElementById('faExpenses').value = req.project_costs;
        document.getElementById('faObligations').value = 0;
        document.getElementById('faRate').value = req.entity_rate;
        document.getElementById('faNotes').value = '';
    }
    previewAnalysisMetrics();
}

async function previewAnalysisMetrics() {
    if (!canAnalyze) return;
    const reqId = Number(document.getElementById('faRequestId').value || 0);
    const req = eligibleRequests.find(r => Number(r.id) === reqId);
    if (!req) return;

    try {
        const res = await App.api('api/financial_analyses.php', {
            method: 'POST',
            body: {
                action: 'preview',
                total_revenues: document.getElementById('faRevenues').value,
                total_expenses: document.getElementById('faExpenses').value,
                existing_obligations: document.getElementById('faObligations').value,
                assumed_annual_rate: document.getElementById('faRate').value,
                requested_amount: req.requested_amount,
                repayment_months: req.repayment_months,
            }
        });
        const m = res.metrics;
        document.getElementById('prevNetProfit').textContent = App.formatMoney(m.net_profit);
        document.getElementById('prevNetProfit').className = m.net_profit >= 0 ? 'text-profit' : 'text-loss';
        document.getElementById('prevMargin').textContent = `${m.profit_margin}%`;
        document.getElementById('prevInstallment').textContent = App.formatMoney(m.expected_monthly_installment);
        document.getElementById('prevDTI').textContent = `${m.debt_to_income_ratio}%`;
        document.getElementById('prevScore').textContent = `${m.repayment_capacity_score} / 100`;

        if (!allAnalyses.some(a => Number(a.funding_request_id) === reqId)) {
            document.getElementById('faScore').value = m.repayment_capacity_score;
            document.getElementById('faCapacityLevel').value = m.repayment_capacity_level;
            document.getElementById('faRiskLevel').value = m.risk_level;
            document.getElementById('faRecommendation').value = m.suggested_recommendation;
        }
    } catch (err) {
        // تجاهل أخطاء المعاينة المؤقتة أثناء الكتابة
    }
}

function renderAnalyses() {
    const q = document.getElementById('faSearch').value.trim().toLowerCase();
    const risk = document.getElementById('faRiskFilter').value;

    let rows = allAnalyses.filter(a => {
        const matchQ = !q || [a.request_code, a.project_name, a.analyst_name, a.entity_name].some(v => String(v || '').toLowerCase().includes(q));
        const matchR = !risk || a.risk_level === risk;
        return matchQ && matchR;
    });

    rows = App.sortArray(rows, sortState.key, sortState.dir);
    const pageInfo = App.paginate(rows, currentPage, 8);
    currentPage = pageInfo.page;
    App.renderPagination('analysesPagination', pageInfo, (p) => { currentPage = p; renderAnalyses(); });

    const tbody = document.getElementById('analysesBody');
    if (!pageInfo.items.length) {
        tbody.innerHTML = '<tr><td colspan="12" style="text-align:center;color:var(--text-muted)">لا توجد نتائج تحليل مالي متاحة للعرض.</td></tr>';
        return;
    }

    tbody.innerHTML = pageInfo.items.map(a => `
        <tr>
            <td><strong>${App.escapeHtml(a.request_code)}</strong></td>
            <td>${App.escapeHtml(a.project_name)}</td>
            <td>${App.formatMoney(a.total_revenues)}</td>
            <td>${App.formatMoney(a.total_expenses)}</td>
            <td class="${Number(a.net_profit) >= 0 ? 'text-profit' : 'text-loss'}"><strong>${App.formatMoney(a.net_profit)}</strong></td>
            <td>${a.profit_margin}%</td>
            <td><strong>${App.formatMoney(a.expected_monthly_installment)}</strong></td>
            <td>${a.debt_to_income_ratio}%</td>
            <td>${App.capacityBadge(a.repayment_capacity_level)} <small>(${a.repayment_capacity_score})</small></td>
            <td>${App.statusBadge(a.risk_level)}</td>
            <td>${App.statusBadge(a.recommendation)}</td>
            <td>
                <div class="actions-cell">
                    <button type="button" class="btn btn-sm btn-outline" onclick="viewAnalysis(${a.id})">عرض</button>
                    ${canAnalyze ? `<button type="button" class="btn btn-sm btn-primary" onclick="loadAnalysisIntoForm(${a.funding_request_id})">تعديل</button>` : ''}
                </div>
            </td>
        </tr>
    `).join('');
}

function loadAnalysisIntoForm(requestId) {
    const sel = document.getElementById('faRequestId');
    if (!sel) return;
    sel.value = String(requestId);
    onRequestSelectionChange();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function viewAnalysis(id) {
    const a = allAnalyses.find(x => Number(x.id) === Number(id));
    if (!a) return;
    const schedule = App.buildAmortizationSchedule(a.requested_amount, a.assumed_annual_rate, a.repayment_months);
    const schedHtml = schedule.length ? `
        <hr style="margin:14px 0;border:none;border-top:1px solid var(--border);">
        <h4 style="color:var(--navy-900);margin-bottom:8px;">جدول الأقساط الشهري التقديري (${a.repayment_months} شهرًا)</h4>
        <div class="table-responsive" style="max-height:240px;overflow-y:auto;border:1px solid var(--border);border-radius:10px;">
            <table class="data-table">
                <thead><tr><th>الشهر</th><th>القسط الشهري</th><th>سداد الأصل</th><th>العائد التقديري</th><th>الرصيد المتبقي</th></tr></thead>
                <tbody>
                    ${schedule.map(s => `<tr><td>${s.month}</td><td><strong>${App.formatMoney(s.installment)}</strong></td><td>${App.formatMoney(s.principal)}</td><td>${App.formatMoney(s.interest)}</td><td>${App.formatMoney(s.balance)}</td></tr>`).join('')}
                </tbody>
            </table>
        </div>
    ` : '';

    document.getElementById('analysisDetailBody').innerHTML = `
        <div class="alert alert-warning" style="font-size:12.5px;"><?= e(ANALYTICAL_DISCLAIMER) ?></div>
        <div class="metrics-preview-grid">
            <div class="metric-tile"><small>الإيرادات</small><strong>${App.formatMoney(a.total_revenues)}</strong></div>
            <div class="metric-tile"><small>المصروفات</small><strong>${App.formatMoney(a.total_expenses)}</strong></div>
            <div class="metric-tile"><small>صافي الربح</small><strong>${App.formatMoney(a.net_profit)}</strong></div>
            <div class="metric-tile"><small>هامش الربح</small><strong>${a.profit_margin}%</strong></div>
            <div class="metric-tile"><small>القسط المتوقع (عائد ${a.assumed_annual_rate}%)</small><strong>${App.formatMoney(a.expected_monthly_installment)}</strong></div>
            <div class="metric-tile"><small>نسبة الالتزامات</small><strong>${a.debt_to_income_ratio}%</strong></div>
        </div>
        <p><strong>المحلل المالي:</strong> ${App.escapeHtml(a.analyst_name)} | <strong>تاريخ التحليل:</strong> ${App.escapeHtml(a.analysis_date)}</p>
        <p><strong>التقييم:</strong> ${App.capacityBadge(a.repayment_capacity_level)} (${a.repayment_capacity_score}/100) | ${App.statusBadge(a.risk_level)} | ${App.statusBadge(a.recommendation)}</p>
        <p style="margin-top:10px;"><strong>توصيات وملاحظات المحلل:</strong><br>${App.escapeHtml(a.analyst_notes)}</p>
        ${schedHtml}
    `;
    App.openModal('analysisDetailModal');
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('faSearch').addEventListener('input', renderAnalyses);
    document.getElementById('faRiskFilter').addEventListener('change', renderAnalyses);

    if (canAnalyze) {
        document.getElementById('faRequestId').addEventListener('change', onRequestSelectionChange);
        ['faRevenues', 'faExpenses', 'faObligations', 'faRate'].forEach(id => {
            document.getElementById(id).addEventListener('input', previewAnalysisMetrics);
        });
        document.getElementById('analysisForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const res = await App.api('api/financial_analyses.php', {
                    method: 'POST',
                    body: {
                        funding_request_id: document.getElementById('faRequestId').value,
                        total_revenues: document.getElementById('faRevenues').value,
                        total_expenses: document.getElementById('faExpenses').value,
                        existing_obligations: document.getElementById('faObligations').value,
                        assumed_annual_rate: document.getElementById('faRate').value,
                        repayment_capacity_score: document.getElementById('faScore').value,
                        repayment_capacity_level: document.getElementById('faCapacityLevel').value,
                        risk_level: document.getElementById('faRiskLevel').value,
                        recommendation: document.getElementById('faRecommendation').value,
                        visible_to_owner: document.getElementById('faVisible').value === '1',
                        analysis_date: document.getElementById('faDate').value,
                        analyst_notes: document.getElementById('faNotes').value,
                    }
                });
                App.toast(res.message);
                loadAnalyses();
            } catch (err) {
                App.toast(err.message, 'error');
            }
        });
    }

    App.bindTableSort('analysesTable', (key, dir) => { sortState = { key, dir }; renderAnalyses(); });
    loadAnalyses();
});
</script>

<?php render_layout_end(); ?>
