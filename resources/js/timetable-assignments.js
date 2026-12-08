document.addEventListener('DOMContentLoaded', () => {
    const workspace = document.getElementById('assignments-workspace');
    if (!workspace) {
        return;
    }

    const tabs = Array.from(document.querySelectorAll('.js-workspace-tab'));
    const panels = {
        fixed: document.getElementById('tab-panel-fixed'),
        dispatch: document.getElementById('tab-panel-dispatch'),
    };

    const switchTab = (tabName) => {
        const target = tabName === 'dispatch' ? 'dispatch' : 'fixed';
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
    };

    tabs.forEach((btn) => {
        btn.addEventListener('click', () => {
            switchTab(btn.dataset.tabTarget || 'fixed');
        });
    });

    switchTab(workspace.dataset.initialTab || 'fixed');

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

    // 固定メンバー外す確認
    document.querySelectorAll('.js-detach-fixed-staff-form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const staffName = form.dataset.staffName || 'スタッフ';
            const laneName = form.dataset.laneName || '担当班';
            if (!window.confirm(`${staffName}さんを「${laneName}」の固定メンバーから外しますか？`)) {
                e.preventDefault();
            }
        });
    });

    // 要請からの応援プリフィル
    const targetLaneSelect = document.getElementById('dispatch-target-lane');
    const laneRequestIdInput = document.getElementById('dispatch-lane-request-id');
    const prefillNote = document.getElementById('dispatch-prefill-note');

    document.querySelectorAll('.js-prefill-dispatch').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.targetLaneId || '';
            const requestId = btn.dataset.requestId || '';
            const laneName = btn.dataset.laneName || '';

            switchTab('dispatch');

            if (targetLaneSelect && targetId) {
                targetLaneSelect.value = targetId;
            }
            if (laneRequestIdInput) {
                laneRequestIdInput.value = requestId;
            }
            if (prefillNote && laneName) {
                prefillNote.textContent = `増員要請連携中: ${laneName}`;
                prefillNote.classList.remove('hidden');
            }
            targetLaneSelect?.focus();
        });
    });
});
