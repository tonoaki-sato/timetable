/**
 * 現場マイタイムテーブル タブ切替・班別フィルター制御
 */
export function applyMainTab(state, tab) {
    const shiftPanel = document.getElementById('myshiftModePanel');
    const leaderPanel = document.getElementById('leaderModePanel');
    const buttons = document.querySelectorAll('.myshiftMainTabBtn');

    if (!leaderPanel || buttons.length === 0) {
        state.activeMainTab = 'shift';
        return;
    }

    state.activeMainTab = tab === 'leader' ? 'leader' : 'shift';

    if (shiftPanel) {
        shiftPanel.classList.toggle('hidden', state.activeMainTab !== 'shift');
    }
    leaderPanel.classList.toggle('hidden', state.activeMainTab !== 'leader');

    buttons.forEach((btn) => {
        const isSelected = btn.dataset.mainTab === state.activeMainTab;
        btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
        btn.classList.toggle('bg-indigo-600', isSelected && state.activeMainTab === 'shift');
        btn.classList.toggle('bg-amber-500', isSelected && state.activeMainTab === 'leader');
        btn.classList.toggle('text-slate-950', isSelected && state.activeMainTab === 'leader');
        btn.classList.toggle('text-white', isSelected && state.activeMainTab === 'shift');
        btn.classList.toggle('shadow-sm', isSelected);
        btn.classList.toggle('text-slate-300', !isSelected);
        btn.classList.toggle('hover:text-white', !isSelected);
        btn.classList.toggle('hover:bg-slate-800/80', !isSelected);
    });
}

export function applyTimelineFilters(state) {
    const filterButtons = document.querySelectorAll('.myshiftSectionFilterBtn');
    if (filterButtons.length > 0) {
        const hasActiveSection = Array.from(filterButtons).some(
            (btn) => btn.dataset.sectionFilter === state.activeSectionFilter
        );
        if (!hasActiveSection) {
            state.activeSectionFilter = 'all';
        }

        filterButtons.forEach((btn) => {
            const isSelected = btn.dataset.sectionFilter === state.activeSectionFilter;
            btn.classList.toggle('bg-indigo-600', isSelected);
            btn.classList.toggle('text-white', isSelected);
            btn.classList.toggle('border-indigo-400', isSelected);
            btn.classList.toggle('bg-slate-900', !isSelected);
            btn.classList.toggle('text-slate-300', !isSelected);
            btn.classList.toggle('border-slate-700', !isSelected);
        });
    }

    const cards = document.querySelectorAll('#myshiftTimelineContainer [data-task-card]');
    let visibleCount = 0;

    cards.forEach((card) => {
        const cardSectionId = card.dataset.sectionId || 'none';
        const visible = state.activeSectionFilter === 'all' || cardSectionId === state.activeSectionFilter;

        card.classList.toggle('hidden', !visible);
        if (visible) {
            visibleCount += 1;
        }
    });

    document.querySelectorAll('#myshiftTimelineContainer .myshift-date-group').forEach((group) => {
        const hasVisibleCard = group.querySelector('[data-task-card]:not(.hidden)') !== null;
        group.classList.toggle('hidden', !hasVisibleCard);
    });

    const emptyBox = document.getElementById('myshiftFilteredEmpty');
    if (emptyBox) {
        emptyBox.classList.toggle('hidden', !(cards.length > 0 && visibleCount === 0));
    }
}

export function applyLeaderSectionTab(state, sectionId) {
    const tabs = document.querySelectorAll('.leaderSectionTabBtn');
    const panels = document.querySelectorAll('[data-leader-section-panel]');
    if (panels.length === 0) {
        return;
    }

    const validIds = Array.from(panels).map((p) => p.dataset.leaderSectionPanel);
    const resolvedId = sectionId && validIds.includes(sectionId) ? sectionId : validIds[0];
    state.activeLeaderSectionId = resolvedId;

    panels.forEach((panel) => {
        panel.classList.toggle('hidden', panel.dataset.leaderSectionPanel !== resolvedId);
    });

    tabs.forEach((tab) => {
        const isSelected = tab.dataset.leaderSectionTab === resolvedId;
        tab.setAttribute('aria-selected', isSelected ? 'true' : 'false');
        tab.classList.toggle('bg-amber-500', isSelected);
        tab.classList.toggle('text-slate-950', isSelected);
        tab.classList.toggle('border-amber-400', isSelected);
        tab.classList.toggle('shadow-sm', isSelected);
        tab.classList.toggle('bg-slate-900', !isSelected);
        tab.classList.toggle('text-slate-300', !isSelected);
        tab.classList.toggle('border-slate-800', !isSelected);
    });
}

export function applyLeaderReqTab(state, sectionId, reqType) {
    const resolvedType = reqType === 'equipment' ? 'equipment' : 'staffing';
    state.activeLeaderReqTabs.set(sectionId, resolvedType);

    document
        .querySelectorAll(`[data-leader-req-panel][data-section-id="${sectionId}"]`)
        .forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.leaderReqPanel !== resolvedType);
        });

    document
        .querySelectorAll(`.leaderReqTabBtn[data-section-id="${sectionId}"]`)
        .forEach((btn) => {
            const isSelected = btn.dataset.leaderReqTab === resolvedType;
            const isEquip = btn.dataset.leaderReqTab === 'equipment';

            btn.classList.remove(
                'bg-amber-500/20',
                'text-amber-200',
                'border-amber-500/50',
                'bg-sky-500/20',
                'text-sky-200',
                'border-sky-500/50',
                'bg-slate-900/90',
                'text-slate-400',
                'border-slate-800'
            );

            if (isSelected && isEquip) {
                btn.classList.add('bg-sky-500/20', 'text-sky-200', 'border-sky-500/50');
            } else if (isSelected) {
                btn.classList.add('bg-amber-500/20', 'text-amber-200', 'border-amber-500/50');
            } else {
                btn.classList.add('bg-slate-900/90', 'text-slate-400', 'border-slate-800');
            }
        });
}
