/**
 * 搬入出計画ボードのフェーズ切替・検索・絞り込み・PDF URL同期
 */
export function initLogisticsFilters() {
    const phaseTabs = document.querySelectorAll('[data-phase-tab]');
    const operatorButtons = document.querySelectorAll('[data-operator-filter]');
    const sectionSelect = document.getElementById('logistics-filter-section');
    const searchInput = document.getElementById('logistics-search-input');
    const witnessCheckbox = document.getElementById('logistics-filter-witness');
    const cards = Array.from(document.querySelectorAll('[data-operation-card]'));
    const sections = Array.from(document.querySelectorAll('[data-phase-section]'));
    const countLabel = document.getElementById('logistics-visible-count');
    const emptyState = document.getElementById('logistics-filter-empty-state');
    const pdfButton = document.getElementById('btn-download-logistics-pdf');

    if (cards.length === 0) {
        return;
    }

    let activePhase = 'all';
    let activeOperator = 'all';

    // 初期アクティブ状態を読み取り
    phaseTabs.forEach((btn) => {
        if (btn.classList.contains('bg-indigo-600')) {
            activePhase = btn.dataset.phaseTab || 'all';
        }
    });
    operatorButtons.forEach((btn) => {
        if (btn.classList.contains('bg-indigo-600')) {
            activeOperator = btn.dataset.operatorFilter || 'all';
        }
    });

    const syncPdfUrl = () => {
        if (!pdfButton || !pdfButton.dataset.basePrintUrl) {
            return;
        }
        const url = new URL(pdfButton.dataset.basePrintUrl, window.location.origin);
        if (activePhase && activePhase !== 'all') {
            url.searchParams.set('phase', activePhase);
        }
        if (sectionSelect && sectionSelect.value) {
            url.searchParams.set('section_id', sectionSelect.value);
        }
        if (activeOperator && activeOperator !== 'all') {
            url.searchParams.set('operator_type', activeOperator);
        }
        if (witnessCheckbox && witnessCheckbox.checked) {
            url.searchParams.set('witness_only', '1');
        }
        pdfButton.href = url.pathname + url.search;
    };

    const applyFilters = () => {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        const sectionId = sectionSelect?.value || '';
        const witnessOnly = Boolean(witnessCheckbox?.checked);

        let visibleCount = 0;

        cards.forEach((card) => {
            const matchPhase = activePhase === 'all' || card.dataset.phase === activePhase;
            const matchSection = !sectionId || card.dataset.sectionId === sectionId;
            const matchOperator = activeOperator === 'all' || card.dataset.operatorType === activeOperator;
            const matchWitness = !witnessOnly || card.dataset.witnessRequired === '1';
            const matchKeyword = !keyword || (card.dataset.searchText || '').includes(keyword);

            const isVisible = matchPhase && matchSection && matchOperator && matchWitness && matchKeyword;
            card.classList.toggle('hidden', !isVisible);
            if (isVisible) {
                visibleCount++;
            }
        });

        sections.forEach((section) => {
            const visibleInSection = section.querySelectorAll('[data-operation-card]:not(.hidden)').length;
            section.classList.toggle('hidden', visibleInSection === 0);
        });

        if (countLabel) {
            countLabel.textContent = `表示中: ${visibleCount} / ${cards.length} 便`;
        }
        if (emptyState) {
            emptyState.classList.toggle('hidden', visibleCount > 0);
        }

        syncPdfUrl();
    };

    phaseTabs.forEach((btn) => {
        btn.addEventListener('click', () => {
            activePhase = btn.dataset.phaseTab || 'all';
            phaseTabs.forEach((b) => {
                const isActive = b === btn;
                b.classList.toggle('bg-indigo-600', isActive);
                b.classList.toggle('text-white', isActive);
                b.classList.toggle('border-indigo-600', isActive);
                b.classList.toggle('shadow-2xs', isActive);
                b.classList.toggle('bg-white', !isActive);
                b.classList.toggle('text-slate-700', !isActive);
                b.classList.toggle('border-slate-200', !isActive);
            });
            applyFilters();
        });
    });

    operatorButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeOperator = btn.dataset.operatorFilter || 'all';
            operatorButtons.forEach((b) => {
                const isActive = b === btn;
                b.classList.toggle('bg-indigo-600', isActive);
                b.classList.toggle('text-white', isActive);
                b.classList.toggle('bg-white', !isActive);
                b.classList.toggle('text-slate-600', !isActive);
            });
            applyFilters();
        });
    });

    sectionSelect?.addEventListener('change', applyFilters);
    searchInput?.addEventListener('input', applyFilters);
    witnessCheckbox?.addEventListener('change', applyFilters);

    // 展開・折りたたみトグル
    document.addEventListener('click', (event) => {
        const toggleBtn = event.target.closest('[data-action="toggle-items-expand"]');
        if (!toggleBtn) {
            return;
        }
        const card = toggleBtn.closest('[data-operation-card]');
        if (!card) {
            return;
        }
        const summaryLine = card.querySelector('[data-items-summary-line]');
        const itemsGrid = card.querySelector('[data-items-grid]');
        if (!itemsGrid) {
            return;
        }

        const isExpanded = toggleBtn.dataset.expanded === '1';
        const nextExpanded = !isExpanded;
        toggleBtn.dataset.expanded = nextExpanded ? '1' : '0';
        itemsGrid.classList.toggle('hidden', !nextExpanded);
        if (summaryLine) {
            summaryLine.classList.toggle('hidden', nextExpanded);
        }
        const count = itemsGrid.querySelectorAll('[data-item-id], span[class*="rounded-lg"]').length;
        toggleBtn.textContent = nextExpanded ? '▾ 明細を折りたたむ' : `▸ ${count}品目を展開表示`;
    });

    applyFilters();
}
