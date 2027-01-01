import { requestJsonResult } from '../utils/api.js';
import { initSortableRows } from '../utils/sortable-rows.js';
import { showToast } from '../utils/ui.js';

let equipmentFilterMode = 'all';

function refreshEquipmentDragState(tbody) {
    if (!tbody || tbody.id !== 'rental-equipment-tbody' || tbody.dataset.canReorder !== '1') {
        return;
    }

    const disabled = equipmentFilterMode === 'ordered';
    const rows = Array.from(tbody.querySelectorAll('tr.rental-equipment-row[data-line-id]'));

    rows.forEach((row) => {
        row.setAttribute('draggable', disabled ? 'false' : 'true');
        const handle = row.querySelector('.rental-drag-handle');
        if (!handle) return;

        handle.classList.toggle('cursor-not-allowed', disabled);
        handle.classList.toggle('opacity-30', disabled);
        handle.classList.toggle('cursor-grab', !disabled);
        handle.classList.toggle('active:cursor-grabbing', !disabled);
        handle.classList.toggle('hover:text-indigo-600', !disabled);
        handle.title = disabled ? '「全品目」表示でドラッグ並び替えできます' : 'ドラッグして並び替え';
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

        refreshEquipmentDragState(tbody);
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
    const tbodies = [
        document.getElementById('rental-equipment-tbody'),
        document.getElementById('rental-expense-tbody'),
    ].filter(Boolean);

    tbodies.forEach((tbody) => {
        if (tbody.dataset.canReorder !== '1') return;

        const reorderUrl = tbody.dataset.reorderUrl;
        const editionId = parseInt(tbody.dataset.editionId || '0', 10);
        const group = tbody.dataset.reorderGroup || '';
        if (!reorderUrl || !editionId || !group) return;

        const itemSelector =
            group === 'equipment'
                ? 'tr.rental-equipment-row[data-line-id]'
                : 'tr.rental-expense-row[data-line-id]';

        let isSaving = false;

        initSortableRows(tbody, {
            itemSelector,
            idDataKey: 'lineId',
            canDrag: () => !isSaving && !(tbody.id === 'rental-equipment-tbody' && equipmentFilterMode === 'ordered'),
            onBlockedDrag: () => {
                if (tbody.id === 'rental-equipment-tbody' && equipmentFilterMode === 'ordered') {
                    showToast('並び替えは「全品目」表示で行ってください。', 'warning');
                }
            },
            onReorder: async (rows, { revert }) => {
                const lineIds = rows
                    .map((tr) => parseInt(tr.dataset.lineId || '0', 10))
                    .filter((id) => id > 0);

                if (lineIds.length === 0) return;

                isSaving = true;
                try {
                    const { ok, data, message } = await requestJsonResult(reorderUrl, {
                        method: 'POST',
                        body: {
                            festival_edition_id: editionId,
                            group,
                            line_ids: lineIds,
                        },
                    });

                    if (!ok || !data.success) {
                        revert();
                        showToast(message || '表示順の保存に失敗しました。', 'error');
                        return;
                    }

                    showToast(data.message || '明細の表示順を更新しました。', 'success');
                } catch (err) {
                    revert();
                    showToast(err instanceof Error ? err.message : '表示順の保存に失敗しました。', 'error');
                } finally {
                    isSaving = false;
                }
            },
        });
    });
}
