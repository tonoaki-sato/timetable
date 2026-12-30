/**
 * システム操作マニュアル 全文検索・シナリオフィルター・検索連動アコーディオン制御
 */
function syncAccordionToggleButton(button, isOpen) {
    button.setAttribute('data-state', isOpen ? 'open' : 'closed');
    const icon = button.querySelector('[data-icon]');
    const label = button.querySelector('[data-label]');
    if (icon) {
        icon.textContent = isOpen ? '🔼' : '🔽';
    }
    if (label) {
        label.textContent = isOpen ? 'すべて閉じる' : 'すべて開く';
    }
}

export function initManualSearch() {
    const searchInput = document.getElementById('manualSearchInput');
    const searchClear = document.getElementById('manualSearchClear');
    const searchCount = document.getElementById('manualSearchCount');
    const searchEmpty = document.getElementById('manualSearchEmpty');
    const sections = document.querySelectorAll('.manual-section');
    const scenarioFilterBtns = document.querySelectorAll('[data-scenario-filter]');
    const scenarioCards = document.querySelectorAll('.scenario-card');
    const scenarioCountBadge = document.getElementById('scenarioCountBadge');
    const accordionGroups = Array.from(document.querySelectorAll('[data-searchable-accordions]')).map((container) => {
        const states = new Map();
        const items = container.querySelectorAll('details');
        items.forEach((details, index) => {
            states.set(index, details.open);
        });
        const id = container.getAttribute('id');
        const toggleBtn = id
            ? document.querySelector(`[data-target="#${id}"]`)
            : null;
        return { container, items, states, toggleBtn };
    });

    let wasSearching = false;

    function applyManualSearch(rawValue) {
        const query = (rawValue || '').trim().toLowerCase();
        const isSearching = query !== '';
        let matchCount = 0;

        sections.forEach((sec) => {
            if (!isSearching) {
                sec.classList.remove('hidden');
                matchCount++;
                return;
            }

            const text = (sec.textContent || '').toLowerCase();
            if (text.includes(query)) {
                sec.classList.remove('hidden');
                matchCount++;
            } else {
                sec.classList.add('hidden');
            }
        });

        accordionGroups.forEach(({ items, states, toggleBtn }) => {
            if (isSearching) {
                let anyOpen = false;
                items.forEach((details) => {
                    const text = (details.textContent || '').toLowerCase();
                    if (text.includes(query)) {
                        details.open = true;
                        anyOpen = true;
                    }
                });
                if (toggleBtn && anyOpen) {
                    const allOpen = Array.from(items).every((d) => d.open);
                    syncAccordionToggleButton(toggleBtn, allOpen);
                }
            } else if (wasSearching) {
                items.forEach((details, index) => {
                    details.open = Boolean(states.get(index));
                });
                if (toggleBtn) {
                    const allOpen = items.length > 0 && Array.from(items).every((d) => d.open);
                    syncAccordionToggleButton(toggleBtn, allOpen);
                }
            }
        });

        wasSearching = isSearching;

        if (searchClear) {
            searchClear.classList.toggle('hidden', !isSearching);
        }

        if (searchCount) {
            searchCount.textContent = isSearching
                ? `${matchCount} / ${sections.length} 件一致`
                : `全 ${sections.length} セクション`;
        }

        if (searchEmpty) {
            searchEmpty.classList.toggle('hidden', !(isSearching && matchCount === 0));
        }
    }

    function applyScenarioFilter(category) {
        const targetCategory = category || 'all';
        let visibleCount = 0;

        scenarioCards.forEach((card) => {
            const cardCategory = card.getAttribute('data-scenario-category') || '';
            const matched = targetCategory === 'all' || cardCategory === targetCategory;
            card.classList.toggle('hidden', !matched);
            if (matched) {
                visibleCount++;
            }
        });

        scenarioFilterBtns.forEach((btn) => {
            const isActive = (btn.getAttribute('data-scenario-filter') || 'all') === targetCategory;
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            btn.classList.toggle('bg-indigo-600', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('border-indigo-600', isActive);
            btn.classList.toggle('shadow-2xs', isActive);
            btn.classList.toggle('bg-white', !isActive);
            btn.classList.toggle('text-slate-700', !isActive);
            btn.classList.toggle('border-slate-300', !isActive);
            btn.classList.toggle('hover:bg-slate-50', !isActive);
        });

        if (scenarioCountBadge) {
            scenarioCountBadge.textContent = `${visibleCount} シナリオ表示中`;
        }
    }

    document.addEventListener('click', (e) => {
        const target = e.target;
        if (!(target instanceof Element)) {
            return;
        }

        if (target.closest('#manualSearchClear') || target.closest('[data-action="reset-manual-search"]')) {
            if (searchInput) {
                searchInput.value = '';
                applyManualSearch('');
                searchInput.focus();
            }
            return;
        }

        const filterBtn = target.closest('[data-scenario-filter]');
        if (filterBtn) {
            applyScenarioFilter(filterBtn.getAttribute('data-scenario-filter'));
        }
    });

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            applyManualSearch(searchInput.value);
        });
        applyManualSearch(searchInput.value);
    }

    if (scenarioFilterBtns.length > 0 && scenarioCards.length > 0) {
        applyScenarioFilter('all');
    }
}
