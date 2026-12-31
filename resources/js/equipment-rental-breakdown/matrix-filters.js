/**
 * レンタル料内訳表 マトリクス表示フィルター制御
 */
export function initMatrixFilters() {
    const table = document.getElementById('breakdown-matrix-table');
    if (!table) {
        return;
    }

    const groupChips = Array.from(document.querySelectorAll('.btn-breakdown-group-chip'));
    const expandButtons = Array.from(document.querySelectorAll('.btn-breakdown-expand-mode'));
    const rowFilterButtons = Array.from(document.querySelectorAll('.btn-breakdown-row-filter'));
    const btnSelectAll = document.getElementById('btn-groups-select-all');
    const btnClearAll = document.getElementById('btn-groups-clear-all');
    const allColCells = Array.from(table.querySelectorAll('[data-col-cell="1"]'));
    const equipmentRows = Array.from(table.querySelectorAll('.breakdown-equipment-row'));

    let expandMode = 'all';
    let rowFilter = 'active';
    const activeGroups = new Set(groupChips.map((chip) => chip.dataset.groupKey));

    const applyColumnVisibility = () => {
        for (const cell of allColCells) {
            const groupKey = cell.dataset.groupKey || '';
            const colKind = cell.dataset.colKind || 'booth';
            const groupActive = activeGroups.has(groupKey);
            const showForExpand = expandMode === 'all' || colKind === 'group_summary' || colKind === 'aggregate';
            cell.classList.toggle('hidden', !(groupActive && showForExpand));
        }
    };

    const syncChipVisual = (chip, isActive) => {
        chip.dataset.active = isActive ? '1' : '0';
        chip.classList.toggle('bg-indigo-600', isActive);
        chip.classList.toggle('text-white', isActive);
        chip.classList.toggle('border-indigo-600', isActive);
        chip.classList.toggle('bg-white', !isActive);
        chip.classList.toggle('text-slate-600', !isActive);
        chip.classList.toggle('border-slate-300', !isActive);
        const mark = chip.querySelector('.chip-mark');
        if (mark) {
            mark.textContent = isActive ? '✔' : '✕';
        }
    };

    const applyRowFilter = () => {
        for (const row of equipmentRows) {
            const hasQty = row.dataset.hasQty === '1';
            row.classList.toggle('hidden', !(rowFilter === 'all' || hasQty));
        }
    };

    for (const chip of groupChips) {
        chip.addEventListener('click', () => {
            const key = chip.dataset.groupKey || '';
            if (activeGroups.has(key)) {
                activeGroups.delete(key);
                syncChipVisual(chip, false);
            } else {
                activeGroups.add(key);
                syncChipVisual(chip, true);
            }
            applyColumnVisibility();
        });
    }

    btnSelectAll?.addEventListener('click', () => {
        for (const chip of groupChips) {
            activeGroups.add(chip.dataset.groupKey || '');
            syncChipVisual(chip, true);
        }
        applyColumnVisibility();
    });

    btnClearAll?.addEventListener('click', () => {
        activeGroups.clear();
        for (const chip of groupChips) {
            syncChipVisual(chip, false);
        }
        applyColumnVisibility();
    });

    for (const btn of expandButtons) {
        btn.addEventListener('click', () => {
            expandMode = btn.dataset.expandMode || 'all';
            for (const other of expandButtons) {
                const selected = other === btn;
                other.classList.toggle('bg-indigo-600', selected);
                other.classList.toggle('text-white', selected);
                other.classList.toggle('text-slate-600', !selected);
                other.classList.toggle('hover:bg-slate-100', !selected);
            }
            applyColumnVisibility();
        });
    }

    for (const btn of rowFilterButtons) {
        btn.addEventListener('click', () => {
            rowFilter = btn.dataset.rowFilter || 'active';
            for (const other of rowFilterButtons) {
                const selected = other === btn;
                other.classList.toggle('bg-indigo-600', selected);
                other.classList.toggle('text-white', selected);
                other.classList.toggle('text-slate-600', !selected);
                other.classList.toggle('hover:bg-slate-100', !selected);
            }
            applyRowFilter();
        });
    }

    applyColumnVisibility();
    applyRowFilter();
}
