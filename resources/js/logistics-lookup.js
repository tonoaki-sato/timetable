/**
 * 拠点・機材から逆引き画面スクリプト (CSP準拠)
 */
document.addEventListener('DOMContentLoaded', () => {
    const modeButtons = document.querySelectorAll('[data-lookup-mode]');
    const locationsPanel = document.getElementById('lookup-locations-panel');
    const equipmentsPanel = document.getElementById('lookup-equipments-panel');
    const searchInput = document.getElementById('logistics-lookup-search');

    let currentMode = 'locations';

    const applySearch = () => {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        const activePanel = currentMode === 'locations' ? locationsPanel : equipmentsPanel;
        if (!activePanel) {
            return;
        }
        activePanel.querySelectorAll('[data-lookup-card]').forEach((card) => {
            const text = card.dataset.lookupSearch || '';
            card.classList.toggle('hidden', keyword !== '' && !text.includes(keyword));
        });
    };

    modeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentMode = btn.dataset.lookupMode || 'locations';
            modeButtons.forEach((b) => {
                const isActive = b === btn;
                b.classList.toggle('bg-indigo-600', isActive);
                b.classList.toggle('text-white', isActive);
                b.classList.toggle('shadow-2xs', isActive);
                b.classList.toggle('bg-white', !isActive);
                b.classList.toggle('text-slate-700', !isActive);
            });

            locationsPanel?.classList.toggle('hidden', currentMode !== 'locations');
            equipmentsPanel?.classList.toggle('hidden', currentMode !== 'equipments');
            applySearch();
        });
    });

    searchInput?.addEventListener('input', applySearch);
});
