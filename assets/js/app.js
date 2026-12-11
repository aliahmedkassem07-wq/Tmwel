/**
 * الأدوات المشتركة للواجهة الأمامية:
 * طلبات API المحمية بـ CSRF، الإشعارات، النوافذ المنبثقة، والبحث والفرز في الجداول
 */

const App = {
    getCsrf() {
        return window.CSRF_TOKEN || document.querySelector('meta[name="csrf-token"]')?.content || '';
    },

    async api(url, options = {}) {
        const method = (options.method || 'GET').toUpperCase();
        const headers = {
            'Accept': 'application/json',
            ...(options.headers || {}),
        };

        if (method !== 'GET' && method !== 'HEAD') {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-TOKEN'] = this.getCsrf();
        }

        const res = await fetch(url, {
            method,
            headers,
            body: options.body ? JSON.stringify(options.body) : undefined,
        });

        let data = {};
        try {
            data = await res.json();
        } catch (err) {
            data = { success: false, message: 'استجابة غير متوقعة من الخادم.' };
        }

        if (!res.ok || data.success === false) {
            throw new Error(data.message || `خطأ في الخادم (${res.status})`);
        }
        return data;
    },

    toast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        if (!container) return;
        const el = document.createElement('div');
        el.className = `toast toast-${type}`;
        el.textContent = message;
        container.appendChild(el);
        setTimeout(() => el.remove(), 4200);
    },

    escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    },

    formatMoney(val) {
        const num = Number(val || 0);
        return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ج.م';
    },

    openModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('open');
    },

    closeModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('open');
    },

    statusBadge(status) {
        const map = {
            active: ['نشط', 'badge-success'],
            inactive: ['معطل', 'badge-neutral'],
            under_study: ['قيد الدراسة', 'badge-warning'],
            funded: ['مموّل', 'badge-info'],
            archived: ['مؤرشف', 'badge-neutral'],
            pending: ['بانتظار المراجعة', 'badge-neutral'],
            verified: ['تم التحقق والاعتماد', 'badge-success'],
            incomplete: ['مستندات غير مكتملة', 'badge-warning'],
            analyzed: ['تم التحليل المالي', 'badge-info'],
            approved: ['مقبول', 'badge-success'],
            conditional: ['موافقة مشروطة', 'badge-warning'],
            rejected: ['مرفوض', 'badge-danger'],
            cancelled: ['ملغى', 'badge-neutral'],
            paid: ['تم السداد بالكامل', 'badge-success'],
            partial: ['سداد جزئي', 'badge-warning'],
            overdue: ['متأخر عن السداد', 'badge-danger'],
            low: ['منخفضة', 'badge-success'],
            medium: ['متوسطة', 'badge-warning'],
            high: ['مرتفعة', 'badge-danger'],
            strongly_recommend: ['يوصى بشدة', 'badge-success'],
            recommend_with_conditions: ['يوصى بشروط', 'badge-warning'],
            defer: ['تأجيل', 'badge-neutral'],
            reject: ['لا يوصى بالتمويل', 'badge-danger'],
        };
        const [label, cls] = map[status] || [status, 'badge-neutral'];
        return `<span class="badge ${cls}">${this.escapeHtml(label)}</span>`;
    },

    capacityBadge(level) {
        const map = {
            high: ['قدرة عالية', 'badge-success'],
            medium: ['قدرة متوسطة', 'badge-warning'],
            low: ['قدرة منخفضة', 'badge-danger'],
        };
        const [label, cls] = map[level] || [level, 'badge-neutral'];
        return `<span class="badge ${cls}">${this.escapeHtml(label)}</span>`;
    },

    sortArray(arr, key, dir = 'asc') {
        return [...arr].sort((a, b) => {
            const va = a[key] ?? '';
            const vb = b[key] ?? '';
            const na = Number(va);
            const nb = Number(vb);
            let cmp;
            if (!Number.isNaN(na) && !Number.isNaN(nb) && va !== '' && vb !== '') {
                cmp = na - nb;
            } else {
                cmp = String(va).localeCompare(String(vb), 'ar');
            }
            return dir === 'asc' ? cmp : -cmp;
        });
    },

    bindTableSort(tableId, onSort) {
        const table = document.getElementById(tableId);
        if (!table) return;
        table.querySelectorAll('th[data-sort]').forEach(th => {
            th.classList.add('sortable');
            th.addEventListener('click', () => {
                const key = th.dataset.sort;
                const current = th.dataset.dir === 'asc' ? 'desc' : 'asc';
                table.querySelectorAll('th[data-sort]').forEach(h => delete h.dataset.dir);
                th.dataset.dir = current;
                onSort(key, current);
            });
        });
    },

    paginate(rows, page = 1, pageSize = 8) {
        const total = rows.length;
        const totalPages = Math.max(1, Math.ceil(total / pageSize));
        const safePage = Math.max(1, Math.min(page, totalPages));
        const start = (safePage - 1) * pageSize;
        return {
            items: rows.slice(start, start + pageSize),
            page: safePage,
            totalPages,
            total,
        };
    },

    renderPagination(containerId, pageInfo, onPageChange) {
        const el = document.getElementById(containerId);
        if (!el) return;
        if (pageInfo.total <= 0) {
            el.innerHTML = '';
            return;
        }
        el.innerHTML = `
            <span>إجمالي السجلات: <strong>${pageInfo.total}</strong> | صفحة <strong>${pageInfo.page}</strong> من <strong>${pageInfo.totalPages}</strong></span>
            <div class="pagination-controls">
                <button type="button" class="btn btn-sm btn-outline" ${pageInfo.page <= 1 ? 'disabled' : ''} data-page="${pageInfo.page - 1}">السابق</button>
                <button type="button" class="btn btn-sm btn-outline" ${pageInfo.page >= pageInfo.totalPages ? 'disabled' : ''} data-page="${pageInfo.page + 1}">التالي</button>
            </div>
        `;
        el.querySelectorAll('button[data-page]').forEach(btn => {
            btn.addEventListener('click', () => onPageChange(Number(btn.dataset.page)));
        });
    },

    buildAmortizationSchedule(principal, annualRate, months) {
        const P = Number(principal || 0);
        const n = Math.max(1, Number(months || 1));
        const r = Number(annualRate || 0) > 0 ? Number(annualRate) / 1200 : 0;
        if (P <= 0) return [];
        let pmt = P / n;
        if (r > 0) {
            const f = Math.pow(1 + r, n);
            pmt = f > 1 ? P * ((r * f) / (f - 1)) : P / n;
        }
        let balance = P;
        const rows = [];
        for (let m = 1; m <= n; m++) {
            const interest = Math.round(balance * r * 100) / 100;
            const principalPart = m === n ? Math.round(balance * 100) / 100 : Math.round((pmt - interest) * 100) / 100;
            const installment = Math.round((principalPart + interest) * 100) / 100;
            balance = Math.max(0, Math.round((balance - principalPart) * 100) / 100);
            rows.push({ month: m, installment, principal: principalPart, interest, balance });
        }
        return rows;
    },

    async loadNotifications() {
        const listEl = document.getElementById('notifList');
        const badgeEl = document.getElementById('notifBadge');
        if (!listEl || !badgeEl) return;
        try {
            const res = await this.api('api/notifications.php');
            const items = res.notifications || [];
            const unread = Number(res.unread_count || 0);
            badgeEl.textContent = unread > 9 ? '9+' : String(unread);
            badgeEl.classList.toggle('visible', unread > 0);
            if (!items.length) {
                listEl.innerHTML = '<div style="padding:18px;text-align:center;color:var(--text-muted);font-size:13px;">لا توجد إشعارات حاليًا.</div>';
                return;
            }
            listEl.innerHTML = items.map(n => `
                <a href="${this.escapeHtml(n.link || '#')}" class="notif-item ${Number(n.is_read) === 0 ? 'unread' : ''}" onclick="App.markNotificationRead(${n.id})">
                    <strong>${this.escapeHtml(n.title)}</strong>
                    <p>${this.escapeHtml(n.message)}</p>
                    <small>${this.escapeHtml(n.created_at)}</small>
                </a>
            `).join('');
        } catch (err) {
            // تجاهل عند عدم تسجيل الدخول
        }
    },

    async markNotificationRead(id) {
        try {
            await this.api('api/notifications.php', { method: 'PUT', body: { id } });
            this.loadNotifications();
        } catch (e) {}
    },

    async markAllNotificationsRead() {
        try {
            await this.api('api/notifications.php', { method: 'PUT', body: { mark_all: true } });
            this.loadNotifications();
        } catch (e) {}
    },
};

document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const openBtn = document.getElementById('openSidebarBtn');
    const closeBtn = document.getElementById('closeSidebarBtn');

    const toggleSidebar = (open) => {
        if (!sidebar || !overlay) return;
        sidebar.classList.toggle('open', open);
        overlay.classList.toggle('open', open);
    };

    if (openBtn) openBtn.addEventListener('click', () => toggleSidebar(true));
    if (closeBtn) closeBtn.addEventListener('click', () => toggleSidebar(false));
    if (overlay) overlay.addEventListener('click', () => toggleSidebar(false));

    document.querySelectorAll('[data-close-modal]').forEach(btn => {
        btn.addEventListener('click', () => App.closeModal(btn.dataset.closeModal));
    });

    const bellBtn = document.getElementById('notifBellBtn');
    const notifDropdown = document.getElementById('notifDropdown');
    if (bellBtn && notifDropdown) {
        bellBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notifDropdown.classList.toggle('open');
        });
        document.addEventListener('click', (e) => {
            if (!notifDropdown.contains(e.target) && e.target !== bellBtn) {
                notifDropdown.classList.remove('open');
            }
        });
        App.loadNotifications();
    }
});
