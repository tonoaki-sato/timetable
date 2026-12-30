/**
 * 担当班マスター区分フィルター制御
 */
export function initSectionTypeFilters() {
    const filterButtons = Array.from(document.querySelectorAll('.section-type-filter-btn'));
    const rows = Array.from(document.querySelectorAll('tr.section-master-row'));
    const visibleCountEl = document.getElementById('sections-visible-count');
    if (filterButtons.length === 0) return;

    const applyFilter = (selectedType) => {
        let visibleCount = 0;
        rows.forEach((row) => {
            const rowType = row.dataset.sectionType || 'full_day';
            const show = selectedType === 'all' || rowType === selectedType;
            row.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });
        if (visibleCountEl) visibleCountEl.textContent = String(visibleCount);

        filterButtons.forEach((btn) => {
            const active = btn.dataset.filterSectionType === selectedType;
            btn.classList.toggle('bg-indigo-600', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('border-indigo-600', active);
            btn.classList.toggle('bg-white', !active);
            btn.classList.toggle('text-slate-700', !active);
            btn.classList.toggle('border-slate-300', !active);
        });
    };

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            applyFilter(btn.dataset.filterSectionType || 'all');
        });
    });
}
