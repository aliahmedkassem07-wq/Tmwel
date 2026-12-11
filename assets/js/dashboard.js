/**
 * سكربت لوحة التحكم والرسوم البيانية (Chart.js)
 */

let statusChartInstance = null;
let financeChartInstance = null;

async function loadDashboard() {
    try {
        const res = await App.api('api/dashboard.php');
        const k = res.kpis;

        document.getElementById('kpiProjects').textContent = k.total_projects;
        document.getElementById('kpiRequests').textContent = k.total_requests;
        document.getElementById('kpiInReview').textContent = k.in_review_count;
        document.getElementById('kpiApproved').textContent = k.approved_count;
        document.getElementById('kpiRejected').textContent = k.rejected_count;
        document.getElementById('kpiTotalAmount').textContent = App.formatMoney(k.total_requested_amount);

        renderStatusChart(res.charts.status_breakdown || []);
        renderFinanceChart(res.charts.projects_financials || []);
        renderRecentRequests(res.recent_requests || []);
    } catch (err) {
        App.toast(err.message, 'error');
    }
}

function renderStatusChart(items) {
    const ctx = document.getElementById('statusChart');
    if (!ctx || typeof Chart === 'undefined') return;

    const labelMap = {
        pending: 'بانتظار المراجعة',
        under_study: 'قيد الدراسة',
        analyzed: 'تم التحليل',
        approved: 'مقبول',
        conditional: 'موافقة مشروطة',
        rejected: 'مرفوض',
        cancelled: 'ملغى',
    };
    const colorMap = {
        pending: '#64748b',
        under_study: '#d97706',
        analyzed: '#1d6fe8',
        approved: '#059669',
        conditional: '#0ea5e9',
        rejected: '#dc2626',
        cancelled: '#94a3b8',
    };

    const labels = items.map(i => labelMap[i.status] || i.status);
    const values = items.map(i => Number(i.cnt));
    const colors = items.map(i => colorMap[i.status] || '#1d6fe8');

    if (statusChartInstance) statusChartInstance.destroy();
    statusChartInstance = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels.length ? labels : ['لا توجد طلبات'],
            datasets: [{
                data: values.length ? values : [1],
                backgroundColor: values.length ? colors : ['#e2e8f0'],
                borderWidth: 2,
                borderColor: '#ffffff',
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { font: { family: 'Cairo' } } },
            },
        },
    });
}

function renderFinanceChart(items) {
    const ctx = document.getElementById('financeChart');
    if (!ctx || typeof Chart === 'undefined') return;

    const labels = items.map(p => p.name.length > 22 ? p.name.slice(0, 22) + '...' : p.name);
    const revenues = items.map(p => Number(p.revenues));
    const costs = items.map(p => Number(p.costs));
    const profits = items.map(p => Number(p.net_profit));

    if (financeChartInstance) financeChartInstance.destroy();
    financeChartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                { label: 'الإيرادات', data: revenues, backgroundColor: '#1d6fe8', borderRadius: 6 },
                { label: 'التكاليف', data: costs, backgroundColor: '#dc2626', borderRadius: 6 },
                { label: 'صافي الربح', data: profits, backgroundColor: '#059669', borderRadius: 6 },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { font: { family: 'Cairo' } } },
            },
            scales: {
                y: { beginAtZero: true },
            },
        },
    });
}

function renderRecentRequests(rows) {
    const tbody = document.getElementById('recentRequestsBody');
    if (!tbody) return;
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:var(--text-muted)">لا توجد طلبات تمويل مسجلة ضمن نطاق صلاحياتك.</td></tr>';
        return;
    }

    tbody.innerHTML = rows.map(r => `
        <tr>
            <td><strong>${App.escapeHtml(r.request_code)}</strong></td>
            <td>${App.escapeHtml(r.project_name)}</td>
            <td>${App.escapeHtml(r.owner_name)}</td>
            <td>${App.escapeHtml(r.entity_name)}</td>
            <td>${App.formatMoney(r.requested_amount)}</td>
            <td>${App.escapeHtml(r.request_date)}</td>
            <td>${App.statusBadge(r.status)}</td>
        </tr>
    `).join('');
}

document.addEventListener('DOMContentLoaded', loadDashboard);
