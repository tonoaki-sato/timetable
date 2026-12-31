import { showToast } from '../utils/ui.js';

let equipmentFilterMode = 'all';

function refreshReorderButtonStates(tbody) {
    if (!tbody) return;
    const isFilteredEquipment = tbody.id === 'rental-equipment-tbody' && equipmentFilterMode === 'ordered';
    const rows = Array.from(tbody.querySelectorAll('tr[data-line-id]'));

    rows.forEach((row, idx) => {
        const upBtn = row.querySelector('.btn-move-line-up');
        const downBtn = row.querySelector('.btn-move-line-down');
        if (upBtn) {
            upBtn.disabled = isFilteredEquipment || idx === 0;
        }
        if (downBtn) {
            downBtn.disabled = isFilteredEquipment || idx === rows.length - 1;
        }
    });
}

function getRowQuantity(row) {
    const qtyInput = row.querySelector('.input-line-qty');
    if (qtyInput) {
        return Math.max(0, parseInt(qtyInput.value || '0', 10) || 0);
    }

    const detailBtn = row.querySelector('.btn-view-rental-line');
    if (detailBtn) {
        try {
            const payload = JSON.parse(detailBtn.dataset.line || '{}');
            return Math.max(0, Number(payload.quantity || 0));
        } catch {
            return 0;
        }
    }

    return 0;
}

export function initEquipmentFilter() {
    const buttons = Array.from(document.querySelectorAll('.btn-rental-filter'));
    const tbody = document.getElementById('rental-equipment-tbody');
    if (!buttons.length || !tbody) return;

    const applyFilter = (mode) => {
        equipmentFilterMode = mode;

        buttons.forEach((btn) => {
            const active = btn.dataset.filter === mode;
            btn.classList.toggle('bg-indigo-600', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('text-slate-600', !active);
            btn.classList.toggle('hover:bg-slate-100', !active);
        });

        tbody.querySelectorAll('.rental-equipment-row').forEach((row) => {
            const qty = getRowQuantity(row);
            const hide = mode === 'ordered' && qty <= 0;
            row.classList.toggle('hidden', hide);
        });

        refreshReorderButtonStates(tbody);
    };

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            applyFilter(btn.dataset.filter || 'all');
        });
    });

    tbody.querySelectorAll('.input-line-qty').forEach((input) => {
        input.addEventListener('input', () => {
            if (equipmentFilterMode === 'ordered') {
                applyFilter('ordered');
            }
        });
    });
}

export function initLineReordering() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const tbodies = [
        document.getElementById('rental-equipment-tbody'),
        document.getElementById('rental-expense-tbody'),
    ].filter(Boolean);

    tbodies.forEach((tbody) => {
        const reorderUrl = tbody.dataset.reorderUrl;
        const editionId = parseInt(tbody.dataset.editionId || '0', 10);
        const group = tbody.dataset.reorderGroup || '';
        if (!reorderUrl || !editionId || !group) return;

        let isSaving = false;

        tbody.addEventListener('click', async (event) => {
            const upBtn = event.target.closest('.btn-move-line-up');
            const downBtn = event.target.closest('.btn-move-line-down');
            const btn = upBtn || downBtn;
            if (!btn || btn.disabled || isSaving) return;

            if (tbody.id === 'rental-equipment-tbody' && equipmentFilterMode === 'ordered') {
                showToast('並び替えは「全品目」表示で行ってください。', 'warning');
                return;
            }

            const row = btn.closest('tr[data-line-id]');
            if (!row) return;

            const previousOrder = Array.from(tbody.querySelectorAll('tr[data-line-id]'));

            if (upBtn) {
                const prevRow = row.previousElementSibling;
                if (!prevRow || !prevRow.hasAttribute('data-line-id')) return;
                tbody.insertBefore(row, prevRow);
            } else if (downBtn) {
                const nextRow = row.nextElementSibling;
                if (!nextRow || !nextRow.hasAttribute('data-line-id')) return;
                tbody.insertBefore(nextRow, row);
            }

            refreshReorderButtonStates(tbody);

            const lineIds = Array.from(tbody.querySelectorAll('tr[data-line-id]'))
                .map((tr) => parseInt(tr.dataset.lineId || '0', 10))
                .filter((id) => id > 0);

            isSaving = true;
            try {
                const response = await fetch(reorderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        festival_edition_id: editionId,
                        group,
                        line_ids: lineIds,
                    }),
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok || !data.success) {
                    throw new Error(data.message || '表示順の保存に失敗しました。');
                }

                showToast(data.message || '明細の表示順を更新しました。', 'success');
            } catch (err) {
                previousOrder.forEach((tr) => tbody.appendChild(tr));
                refreshReorderButtonStates(tbody);
                showToast(err instanceof Error ? err.message : '表示順の保存に失敗しました。', 'error');
            } finally {
                isSaving = false;
            }
        });
    });
}
