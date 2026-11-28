import { confirmDialog, showToast } from '../utils/ui.js';

/**
 * ござ市 申込台帳 複数選択・一括審査バー制御 (Strict CSP準拠)
 */
export function initBulkReview() {
    const bulkBar = document.getElementById('gozaBulkReviewBar');
    const bulkForm = document.getElementById('form-goza-app-bulk-review');
    const selectAll = document.getElementById('bulkReviewSelectAll');
    const countEl = document.getElementById('bulkReviewSelectedCount');
    const idsContainer = document.getElementById('bulkReviewHiddenIds');
    const clearBtn = document.getElementById('btn-clear-bulk-review');
    const rowCheckboxes = Array.from(document.querySelectorAll('.bulk-review-checkbox'));

    if (!bulkBar || !bulkForm || rowCheckboxes.length === 0) return;

    const getSelectedIds = () => rowCheckboxes.filter((cb) => cb.checked).map((cb) => cb.value);

    const syncBarState = () => {
        const selected = getSelectedIds();
        const count = selected.length;

        if (countEl) countEl.textContent = String(count);
        bulkBar.classList.toggle('hidden', count === 0);

        if (selectAll) {
            selectAll.checked = count > 0 && count === rowCheckboxes.length;
            selectAll.indeterminate = count > 0 && count < rowCheckboxes.length;
        }
    };

    selectAll?.addEventListener('change', () => {
        rowCheckboxes.forEach((cb) => {
            cb.checked = selectAll.checked;
        });
        syncBarState();
    });

    rowCheckboxes.forEach((cb) => cb.addEventListener('change', syncBarState));

    clearBtn?.addEventListener('click', () => {
        rowCheckboxes.forEach((cb) => {
            cb.checked = false;
        });
        syncBarState();
    });

    // 入力値を変更した項目は自動的に「適用」チェックを ON にする
    const autoCheckPairs = [
        ['bulk_status_select', 'bulk_apply_status'],
        ['bulk_notification_select', 'bulk_apply_notification_status'],
        ['bulk_confirmed_select', 'bulk_apply_is_confirmed'],
        ['bulk_priority_select', 'bulk_apply_priority_rank'],
    ];
    autoCheckPairs.forEach(([inputId, checkboxId]) => {
        const inputEl = document.getElementById(inputId);
        const applyEl = document.getElementById(checkboxId);
        inputEl?.addEventListener('change', () => {
            if (applyEl) applyEl.checked = true;
        });
    });

    bulkForm.addEventListener('submit', async (e) => {
        if (bulkForm.dataset.confirmedBulkSubmit === '1') {
            delete bulkForm.dataset.confirmedBulkSubmit;
            return;
        }
        e.preventDefault();

        const selectedIds = getSelectedIds();
        if (selectedIds.length === 0) {
            showToast('一括更新する申込を1件以上選択してください。', 'warning');
            return;
        }

        const hasApply = ['bulk_apply_status', 'bulk_apply_notification_status', 'bulk_apply_is_confirmed', 'bulk_apply_priority_rank']
            .some((id) => Boolean(document.getElementById(id)?.checked));
        if (!hasApply) {
            showToast('適用する変更項目に1つ以上チェックを入れてください。', 'warning');
            return;
        }

        const ok = await confirmDialog(
            `選択した ${selectedIds.length} 件の申込に一括更新を適用します。よろしいですか？`,
            { title: '一括審査・通知の実行確認', confirmText: '一括更新する', variant: 'primary', icon: '⚖️' },
        );
        if (!ok) return;

        if (idsContainer) {
            idsContainer.replaceChildren();
            selectedIds.forEach((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'application_ids[]';
                input.value = id;
                idsContainer.appendChild(input);
            });
        }

        bulkForm.dataset.confirmedBulkSubmit = '1';
        bulkForm.submit();
    });

    syncBarState();
}
