/**
 * タスク一覧テーブルの検索・2階層班絞り込み・班種別チップ・並び替えを初期化する
 *
 * @returns {{ getActiveFilterLaneId: () => string }}
 */
export function initTaskListFilters() {
    const workspace = document.getElementById('timetable-tasks-workspace');
    const tbody = document.getElementById('timetable-tasks-tbody');
    const searchInput = document.getElementById('task-filter-search');
    const laneSelect = document.getElementById('task-filter-lane');
    const sortToggle = document.getElementById('task-sort-toggle');
    const sortLabel = document.getElementById('task-sort-toggle-label');
    const resetBtn = document.getElementById('task-filter-reset');
    const visibleCountEl = document.getElementById('task-filter-visible-count');
    const emptyFilterRow = document.getElementById('tasks-empty-filter-row');
    const emptyDbRow = document.getElementById('tasks-empty-db-row');
    const typeChips = Array.from(document.querySelectorAll('.js-lane-type-chip'));

    if (!workspace || !tbody) {
        return {
            getActiveFilterLaneId: () => '',
        };
    }

    const rows = Array.from(tbody.querySelectorAll('.js-task-row'));
    let activeLaneType = 'all';
    let sortMode = 'time'; // 'time' | 'lane'

    const initialLaneId = workspace.dataset.initialLaneId || '';
    if (initialLaneId && laneSelect) {
        const parentOpt = laneSelect.querySelector(`option[value="parent:${initialLaneId}"]`);
        const exactOpt = laneSelect.querySelector(`option[value="${initialLaneId}"]`);
        if (parentOpt) {
            laneSelect.value = `parent:${initialLaneId}`;
        } else if (exactOpt) {
            laneSelect.value = initialLaneId;
        }
    }

    const updateChipStyles = () => {
        typeChips.forEach((chip) => {
            const isActive = chip.dataset.laneTypeChip === activeLaneType;
            chip.classList.toggle('bg-slate-800', isActive);
            chip.classList.toggle('text-white', isActive);
            chip.classList.toggle('bg-slate-100', !isActive);
            chip.classList.toggle('text-slate-600', !isActive);
        });
    };

    const applySort = () => {
        const sorted = [...rows].sort((a, b) => {
            if (sortMode === 'lane') {
                const orderDiff = (Number(a.dataset.laneOrder) || 999) - (Number(b.dataset.laneOrder) || 999);
                if (orderDiff !== 0) {
                    return orderDiff;
                }
            }
            const timeA = a.dataset.startTime || '00:00';
            const timeB = b.dataset.startTime || '00:00';
            if (timeA !== timeB) {
                return timeA.localeCompare(timeB);
            }
            return (Number(a.dataset.taskId) || 0) - (Number(b.dataset.taskId) || 0);
        });

        sorted.forEach((row) => tbody.appendChild(row));
        if (emptyFilterRow) {
            tbody.appendChild(emptyFilterRow);
        }
    };

    const applyFilter = () => {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        const laneVal = laneSelect?.value || '';

        let visibleCount = 0;

        rows.forEach((row) => {
            let matches = true;

            if (keyword !== '') {
                const haystack = (row.dataset.searchText || '').toLowerCase();
                if (!haystack.includes(keyword)) {
                    matches = false;
                }
            }

            if (matches && laneVal !== '') {
                const rowLaneId = row.dataset.laneId || '';
                const rowParentId = row.dataset.parentLaneId || '';
                if (laneVal.startsWith('parent:')) {
                    const targetParentId = laneVal.slice('parent:'.length);
                    if (rowLaneId !== targetParentId && rowParentId !== targetParentId) {
                        matches = false;
                    }
                } else if (rowLaneId !== laneVal) {
                    matches = false;
                }
            }

            if (matches && activeLaneType !== 'all') {
                if ((row.dataset.laneType || 'full_day') !== activeLaneType) {
                    matches = false;
                }
            }

            row.classList.toggle('hidden', !matches);
            if (matches) {
                visibleCount += 1;
            }
        });

        if (visibleCountEl) {
            visibleCountEl.textContent = String(visibleCount);
        }

        if (emptyFilterRow && !emptyDbRow) {
            emptyFilterRow.classList.toggle('hidden', visibleCount > 0 || rows.length === 0);
        }

        if (resetBtn) {
            const hasFilter = keyword !== '' || laneVal !== '' || activeLaneType !== 'all';
            resetBtn.classList.toggle('hidden', !hasFilter);
        }
    };

    searchInput?.addEventListener('input', applyFilter);
    laneSelect?.addEventListener('change', applyFilter);

    typeChips.forEach((chip) => {
        chip.addEventListener('click', () => {
            activeLaneType = chip.dataset.laneTypeChip || 'all';
            updateChipStyles();
            applyFilter();
        });
    });

    sortToggle?.addEventListener('click', () => {
        sortMode = sortMode === 'time' ? 'lane' : 'time';
        sortToggle.dataset.sortMode = sortMode;
        if (sortLabel) {
            sortLabel.textContent = sortMode === 'time' ? '⏱️ 時間順' : '🏷️ 班順';
        }
        applySort();
        applyFilter();
    });

    resetBtn?.addEventListener('click', () => {
        if (searchInput) {
            searchInput.value = '';
        }
        if (laneSelect) {
            laneSelect.value = '';
        }
        activeLaneType = 'all';
        updateChipStyles();
        applyFilter();
    });

    updateChipStyles();
    applyFilter();

    return {
        getActiveFilterLaneId: () => {
            const val = laneSelect?.value || '';
            if (val.startsWith('parent:')) {
                return val.slice('parent:'.length);
            }
            return val;
        },
    };
}
