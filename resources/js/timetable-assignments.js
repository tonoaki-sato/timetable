document.addEventListener('DOMContentLoaded', () => {
    const workspace = document.getElementById('assignments-workspace');
    if (!workspace) {
        return;
    }

    const tabs = Array.from(document.querySelectorAll('.js-workspace-tab'));
    const panels = {
        task_groups: document.getElementById('tab-panel-task_groups'),
        sections: document.getElementById('tab-panel-sections'),
        availability: document.getElementById('tab-panel-availability'),
        dispatch: document.getElementById('tab-panel-dispatch'),
    };
    const dateTabInput = document.getElementById('assignments-date-tab-input');

    const switchTab = (tabName) => {
        const target = Object.prototype.hasOwnProperty.call(panels, tabName) ? tabName : 'sections';
        tabs.forEach((btn) => {
            const isActive = btn.dataset.tabTarget === target;
            btn.classList.toggle('border-indigo-600', isActive);
            btn.classList.toggle('text-indigo-700', isActive);
            btn.classList.toggle('border-transparent', !isActive);
            btn.classList.toggle('text-slate-500', !isActive);
            btn.classList.toggle('hover:text-slate-800', !isActive);
        });

        Object.entries(panels).forEach(([key, panel]) => {
            if (panel) {
                panel.classList.toggle('hidden', key !== target);
            }
        });

        if (dateTabInput) {
            dateTabInput.value = target;
        }
    };

    tabs.forEach((btn) => {
        btn.addEventListener('click', () => {
            switchTab(btn.dataset.tabTarget || 'sections');
        });
    });

    switchTab(workspace.dataset.initialTab || 'sections');

    // 対象日切替の自動送信
    document.querySelectorAll('.js-auto-submit-select').forEach((select) => {
        select.addEventListener('change', () => {
            select.form?.submit();
        });
    });

    // 空き時間タイムラインのバー・目盛り位置を CSSOM 経由で設定（Strict CSP 遵守）
    document.querySelectorAll('.js-timeline-marker').forEach((marker) => {
        const leftPct = Number(marker.dataset.leftPct ?? '0');
        marker.style.left = `${leftPct}%`;
    });

    document.querySelectorAll('.js-timeline-bar').forEach((bar) => {
        const startPct = Number(bar.dataset.startPct ?? '0');
        const widthPct = Number(bar.dataset.widthPct ?? '0');
        bar.style.left = `${startPct}%`;
        bar.style.width = `${widthPct}%`;
    });

    // 未配置スタッフ検索
    const unassignedSearch = document.getElementById('unassigned-staff-search');
    const unassignedItems = Array.from(document.querySelectorAll('.js-unassigned-staff-item'));
    unassignedSearch?.addEventListener('input', () => {
        const keyword = unassignedSearch.value.trim().toLowerCase();
        unassignedItems.forEach((item) => {
            const haystack = item.dataset.searchText || '';
            item.classList.toggle('hidden', keyword !== '' && !haystack.includes(keyword));
        });
    });

    // 解除確認ダイアログ
    document.querySelectorAll('.js-confirm-submit').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const message = form.dataset.confirmMessage || 'この操作を実行しますか？';
            if (!window.confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // 増員要請からの応援先プリフィル
    document.querySelectorAll('.js-prefill-dispatch').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.targetSectionId || '';
            const requestId = btn.dataset.requestId || '';

            switchTab('dispatch');

            document.querySelectorAll('.js-dispatch-target-section').forEach((sel) => {
                if (targetId && Array.from(sel.options).some((o) => o.value === targetId)) {
                    sel.value = targetId;
                }
            });
            document.querySelectorAll('.js-dispatch-section-request-id').forEach((input) => {
                input.value = requestId;
            });

            const firstSelect = document.querySelector('.js-dispatch-target-section');
            firstSelect?.focus();
        });
    });
});
