/**
 * 班別・作業主体別 搬入出タイムライン画面スクリプト (CSP準拠)
 */
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('logistics-timeline-search');
    const operatorBtns = document.querySelectorAll('#timeline-operator-filters [data-filter-operator]');
    const statusBtns = document.querySelectorAll('#timeline-status-filters [data-filter-status]');
    const rows = Array.from(document.querySelectorAll('.actor-row'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    let activeOperator = 'all';
    let activeStatus = 'all';

    const nextCycleStatus = (current) => {
        if (current === 'planned') {
            return 'in_progress';
        }
        if (current === 'in_progress') {
            return 'completed';
        }
        return 'planned';
    };

    const applyFilters = () => {
        const keyword = (searchInput?.value || '').trim().toLowerCase();

        rows.forEach((row) => {
            const actorLabel = row.dataset.actorLabel || '';
            const actorOp = row.dataset.actorOperator || 'committee';
            const cards = Array.from(row.querySelectorAll('[data-timeline-op-card]'));

            const matchOperator = activeOperator === 'all' || actorOp === activeOperator;

            let anyCardVisible = false;
            cards.forEach((card) => {
                const cardStatus = card.dataset.status || 'planned';
                const cardSearch = card.dataset.searchText || '';
                const matchStatus = activeStatus === 'all' || cardStatus === activeStatus;
                const matchKeyword = !keyword || actorLabel.includes(keyword) || cardSearch.includes(keyword);
                const visible = matchStatus && matchKeyword;
                card.classList.toggle('hidden', !visible);
                if (visible) {
                    anyCardVisible = true;
                }
            });

            const showRow = matchOperator && (cards.length === 0 ? (!keyword && activeStatus === 'all') : anyCardVisible);
            row.classList.toggle('hidden', !showRow);
        });
    };

    operatorBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeOperator = btn.dataset.filterOperator || 'all';
            operatorBtns.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('bg-indigo-600', active);
                b.classList.toggle('text-white', active);
                b.classList.toggle('border-indigo-600', active);
                b.classList.toggle('bg-white', !active);
                b.classList.toggle('text-slate-700', !active);
                b.classList.toggle('border-slate-200', !active);
            });
            applyFilters();
        });
    });

    statusBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeStatus = btn.dataset.filterStatus || 'all';
            statusBtns.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('bg-slate-800', active);
                b.classList.toggle('text-white', active);
                b.classList.toggle('border-slate-800', active);
                b.classList.toggle('bg-white', !active);
                b.classList.toggle('text-slate-700', !active);
                b.classList.toggle('border-slate-200', !active);
            });
            applyFilters();
        });
    });

    searchInput?.addEventListener('input', applyFilters);

    // 1タップ進捗切替
    document.addEventListener('click', async (event) => {
        const btn = event.target.closest('[data-action="timeline-cycle-status"]');
        if (!btn || btn.disabled) {
            return;
        }
        const card = btn.closest('[data-timeline-op-card]');
        if (!card) {
            return;
        }
        const url = card.dataset.statusUrl;
        const current = card.dataset.status || 'planned';
        const nextStatus = nextCycleStatus(current);
        if (!url) {
            return;
        }

        btn.disabled = true;
        try {
            const res = await fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ status: nextStatus }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                card.dataset.status = data.status;
                btn.textContent = `${data.status_icon} ${data.status_label}`;
                btn.className = `px-1.5 py-0.5 rounded text-[10px] font-bold border ${data.status_badge_class} cursor-pointer hover:opacity-80 transition shrink-0`;

                if (data.stats) {
                    const map = {
                        total: data.stats.total,
                        planned: data.stats.planned,
                        in_progress: data.stats.in_progress,
                        completed: data.stats.completed,
                    };
                    Object.entries(map).forEach(([key, val]) => {
                        const countEl = document.querySelector(`[data-status-count="${key}"]`);
                        if (countEl && val !== undefined) {
                            countEl.textContent = String(val);
                        }
                    });
                }
            }
        } finally {
            btn.disabled = false;
        }
    });
});
