/**
 * システム操作マニュアル画面用 ES Module
 * 厳格CSP準拠（インラインstyle操作禁止・window.*非公開・安全なDOM操作）
 */

function openImageModal(src, caption) {
    const modal = document.getElementById('imageModal');
    const img = document.getElementById('modalImage');
    const cap = document.getElementById('modalCaption');

    if (img && src) {
        img.src = src;
        img.alt = caption || '画像プレビュー';
    }

    if (cap) {
        cap.textContent = '';
        const iconSpan = document.createElement('span');
        iconSpan.textContent = '🖼️ ';
        const textSpan = document.createElement('span');
        textSpan.textContent = caption || '画像プレビュー';
        cap.appendChild(iconSpan);
        cap.appendChild(textSpan);
    }

    if (modal) {
        modal.classList.remove('hidden');
    }
}

function closeImageModal() {
    const modal = document.getElementById('imageModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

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

function toggleAccordions(button) {
    const selector = button.getAttribute('data-target');
    if (!selector) {
        return;
    }

    const container = document.querySelector(selector);
    if (!container) {
        return;
    }

    const items = container.querySelectorAll('details');
    const shouldOpen = button.getAttribute('data-state') !== 'open';

    items.forEach((details) => {
        details.open = shouldOpen;
    });

    syncAccordionToggleButton(button, shouldOpen);
}

function copyCommandBlock(button) {
    const block = button.closest('[data-command-block]');
    const codeEl = block ? block.querySelector('code') : null;
    if (!codeEl) {
        return;
    }

    const text = (codeEl.textContent || '').trim();
    if (!text) {
        return;
    }

    const defaultLabel = button.getAttribute('data-default-label') || '📋 コピー';

    const showCopiedState = () => {
        button.textContent = '✅ コピー済';
        const prevTimer = Number(button.getAttribute('data-copy-timer') || 0);
        if (prevTimer) {
            window.clearTimeout(prevTimer);
        }
        const timerId = window.setTimeout(() => {
            button.textContent = defaultLabel;
            button.removeAttribute('data-copy-timer');
        }, 1800);
        button.setAttribute('data-copy-timer', String(timerId));
    };

    const showErrorState = () => {
        button.textContent = '⚠️ コピー失敗';
        const prevTimer = Number(button.getAttribute('data-copy-timer') || 0);
        if (prevTimer) {
            window.clearTimeout(prevTimer);
        }
        const timerId = window.setTimeout(() => {
            button.textContent = defaultLabel;
            button.removeAttribute('data-copy-timer');
        }, 1800);
        button.setAttribute('data-copy-timer', String(timerId));
    };

    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        navigator.clipboard.writeText(text).then(showCopiedState).catch(showErrorState);
        return;
    }

    try {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.className = 'sr-only';
        document.body.appendChild(textarea);
        textarea.select();
        const copied = document.execCommand('copy');
        document.body.removeChild(textarea);
        if (copied) {
            showCopiedState();
        } else {
            showErrorState();
        }
    } catch {
        showErrorState();
    }
}

function initManual() {
    const searchInput = document.getElementById('manualSearchInput');
    const searchClear = document.getElementById('manualSearchClear');
    const searchCount = document.getElementById('manualSearchCount');
    const searchEmpty = document.getElementById('manualSearchEmpty');
    const sections = document.querySelectorAll('.manual-section');
    const navLinks = document.querySelectorAll('.manual-nav-link');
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
            ? document.querySelector(`[data-action="toggle-accordions"][data-target="#${id}"]`)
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

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeImageModal();
        }
    });

    document.addEventListener('click', (e) => {
        const target = e.target;
        if (!(target instanceof Element)) {
            return;
        }

        if (target.closest('[data-action="print"]')) {
            window.print();
            return;
        }

        const copyBtn = target.closest('[data-action="copy-command"]');
        if (copyBtn) {
            copyCommandBlock(copyBtn);
            return;
        }

        const accordionBtn = target.closest('[data-action="toggle-accordions"]');
        if (accordionBtn) {
            toggleAccordions(accordionBtn);
            return;
        }

        const imgTrigger = target.closest('[data-modal-image]');
        if (imgTrigger) {
            const src = imgTrigger.getAttribute('src');
            const caption = imgTrigger.getAttribute('data-caption') || imgTrigger.getAttribute('alt') || '画像プレビュー';
            openImageModal(src, caption);
            return;
        }

        if (target.closest('[data-action="close-modal"]')) {
            closeImageModal();
            return;
        }

        const modal = document.getElementById('imageModal');
        if (modal && target === modal) {
            closeImageModal();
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

    if ('IntersectionObserver' in window && sections.length > 0 && navLinks.length > 0) {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) {
                        return;
                    }
                    const id = entry.target.getAttribute('id');
                    navLinks.forEach((link) => {
                        const isActive = link.getAttribute('href') === `#${id}`;
                        link.classList.toggle('bg-indigo-50', isActive);
                        link.classList.toggle('text-indigo-600', isActive);
                        link.classList.toggle('font-bold', isActive);
                        link.classList.toggle('text-slate-600', !isActive);
                    });
                });
            },
            { rootMargin: '-20% 0px -70% 0px' },
        );

        sections.forEach((section) => {
            observer.observe(section);
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initManual);
} else {
    initManual();
}
