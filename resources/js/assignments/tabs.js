export function initTabs(workspace) {
    const tabs = Array.from(document.querySelectorAll('.js-workspace-tab'));
    const panels = {
        planning: document.getElementById('tab-panel-planning'),
        checkin: document.getElementById('tab-panel-checkin'),
        dispatch: document.getElementById('tab-panel-dispatch'),
    };
    const dateTabInput = document.getElementById('assignments-date-tab-input');

    const switchTab = (tabName) => {
        const target = Object.prototype.hasOwnProperty.call(panels, tabName) ? tabName : 'planning';
        tabs.forEach((btn) => {
            const isActive = btn.dataset.tabTarget === target;
            btn.classList.toggle('border-indigo-600', isActive);
            btn.classList.toggle('text-indigo-700', isActive);
            btn.classList.toggle('border-transparent', !isActive);
            btn.classList.toggle('text-slate-500', !isActive);
            btn.classList.toggle('hover:text-slate-800', !isActive);
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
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
            switchTab(btn.dataset.tabTarget || 'planning');
        });
    });

    switchTab(workspace.dataset.initialTab || 'planning');

    document.querySelectorAll('.js-auto-submit-select').forEach((select) => {
        select.addEventListener('change', () => {
            select.form?.submit();
        });
    });

    return { switchTab };
}
