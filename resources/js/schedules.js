import { initScheduleFormModal } from './schedules/form-modal.js';
import { initScheduleDetailModal } from './schedules/detail-modal.js';
import { initScheduleShareModal } from './schedules/share-modal.js';

/**
 * スケジュール管理（モーダル操作・区分トグルフィルター・PDFクエリ同期）スクリプト (CSP完全準拠・Vanilla JS)
 */
document.addEventListener('DOMContentLoaded', () => {
    const shareModal = initScheduleShareModal();
    const formModal = initScheduleFormModal();
    const detailModal = initScheduleDetailModal({
        onOpenShare: (payload) => shareModal.openShare(payload),
    });

    initCategoryFilters();
    initSchedulePdfButton();
    handleInitialQueryModal(detailModal, formModal);
});

/**
 * クエリパラメータ（?detail={id} / ?create={category}）による初期モーダル起動
 */
function handleInitialQueryModal(detailModal, formModal) {
    const url = new URL(window.location.href);
    const detailId = url.searchParams.get('detail');
    const createCategory = url.searchParams.get('create');

    if (detailId) {
        const targetRow = document.querySelector(`tr[data-schedule-id="${CSS.escape(detailId)}"]`);
        if (targetRow && targetRow.dataset.schedule) {
            try {
                detailModal.openDetail(JSON.parse(targetRow.dataset.schedule));
            } catch (err) {
                console.error('Failed to open initial detail modal', err);
            }
        }
        url.searchParams.delete('detail');
        window.history.replaceState({}, '', url.toString());
        return;
    }

    if (createCategory) {
        formModal.openCreate({ category: createCategory });
        url.searchParams.delete('create');
        window.history.replaceState({}, '', url.toString());
    }
}

/**
 * 区分チップによる一覧表示切り替え（トグル方式）
 */
function initCategoryFilters() {
    const filterContainer = document.getElementById('category-filter-chips');
    if (!filterContainer) {
        return;
    }

    // チップクリック時のトグル
    filterContainer.addEventListener('click', (e) => {
        const chip = e.target.closest('.category-chip');
        if (!chip) return;
        const categoryId = chip.getAttribute('data-category-id');
        if (categoryId) {
            toggleCategoryRows(categoryId);
        }
    });

    // 全選択・全解除ボタン
    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-action="select-all-categories"]')) {
            setAllCategoriesVisibility(true);
            return;
        }
        if (e.target.closest('[data-action="deselect-all-categories"]')) {
            setAllCategoriesVisibility(false);
        }
    });

    updateCategoryFilterState();
}

function setCategoryChipState(chip, visible) {
    const check = chip.querySelector('span:first-child');
    const categoryId = chip.getAttribute('data-category-id');
    if (!categoryId) return;

    const rows = document.querySelectorAll(`.schedule-category-${categoryId}`);

    if (visible) {
        rows.forEach((row) => row.classList.remove('hidden'));
        chip.classList.remove('opacity-40', 'bg-slate-100');
        chip.classList.add('bg-white', 'border-indigo-400');
        if (check) check.textContent = '✔';
    } else {
        rows.forEach((row) => row.classList.add('hidden'));
        chip.classList.add('opacity-40', 'bg-slate-100');
        chip.classList.remove('bg-white', 'border-indigo-400');
        if (check) check.textContent = '✕';
    }
}

function setAllCategoriesVisibility(visible) {
    document.querySelectorAll('.category-chip').forEach((chip) => {
        setCategoryChipState(chip, visible);
    });

    updateCategoryFilterState();
}

function toggleCategoryRows(categoryId) {
    const chip = document.getElementById(`chip-category-${categoryId}`);
    if (!chip) return;

    const isCurrentlyVisible = !chip.classList.contains('opacity-40');
    setCategoryChipState(chip, !isCurrentlyVisible);
    updateCategoryFilterState();
}

function updateCategoryFilterState() {
    const chips = Array.from(document.querySelectorAll('.category-chip'));
    const visibleChips = chips.filter((chip) => !chip.classList.contains('opacity-40'));
    const total = chips.length;
    const visible = visibleChips.length;

    const emptyState = document.getElementById('schedule-filter-empty-state');
    if (emptyState) {
        const rows = document.querySelectorAll('.schedule-row');
        const hasRows = rows.length > 0;
        emptyState.classList.toggle('hidden', !(hasRows && visible === 0));
    }

    // URLクエリパラメータとの同期 (history.replaceState)
    const url = new URL(window.location.href);
    if (total === 0 || visible === total || visible === 0) {
        url.searchParams.delete('category');
    } else {
        const selectedIds = visibleChips
            .map((chip) => chip.getAttribute('data-category-id'))
            .filter(Boolean)
            .join(',');
        url.searchParams.set('category', selectedIds);
    }
    window.history.replaceState({}, '', url.toString());

    // 検索フォーム内 hidden input との同期
    const formCategoryInput = document.getElementById('search-form-category');
    if (formCategoryInput) {
        if (visible === total || visible === 0) {
            formCategoryInput.value = '';
        } else {
            formCategoryInput.value = visibleChips
                .map((chip) => chip.getAttribute('data-category-id'))
                .filter(Boolean)
                .join(',');
        }
    }

    // PDFダウンロードボタンとの同期
    const pdfButton = document.getElementById('btn-download-schedule-pdf');
    if (pdfButton) {
        const pdfUrl = new URL(pdfButton.href, window.location.origin);
        if (total === 0 || visible === total || visible === 0) {
            pdfUrl.searchParams.delete('category');
        } else {
            const selectedIds = visibleChips
                .map((chip) => chip.getAttribute('data-category-id'))
                .filter(Boolean)
                .join(',');
            pdfUrl.searchParams.set('category', selectedIds);
        }
        pdfButton.href = pdfUrl.pathname + (pdfUrl.search ? pdfUrl.search : '');
    }
}

/**
 * PDFダウンロードボタンのクエリ同期ハンドラ初期化
 */
function initSchedulePdfButton() {
    const pdfButton = document.getElementById('btn-download-schedule-pdf');
    if (!pdfButton) return;

    pdfButton.addEventListener('click', () => {
        const currentParams = new URLSearchParams(window.location.search);
        const pdfUrl = new URL(pdfButton.getAttribute('href'), window.location.origin);
        currentParams.forEach((value, key) => {
            pdfUrl.searchParams.set(key, value);
        });
        pdfButton.href = pdfUrl.pathname + (pdfUrl.search ? pdfUrl.search : '');
    });
}
