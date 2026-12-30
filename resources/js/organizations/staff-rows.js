import { createEl } from '../utils/dom.js';
import { initSortableRows } from '../utils/sortable-rows.js';

/**
 * 組織管理 担当スタッフ行の動的追加・削除・DnD並び替え
 */
export function createStaffRowManager(staffListContainer) {
    if (!staffListContainer) {
        return {
            clearRows: () => {},
            addStaffRow: () => {},
        };
    }

    initSortableRows(staffListContainer, {
        itemSelector: '.staff-row-item',
        dragClass: 'opacity-40 bg-indigo-50',
    });

    const clearRows = () => {
        staffListContainer.replaceChildren();
    };

    const addStaffRow = (selectedStaffId = '') => {
        const template = document.getElementById('staff-options-template');
        if (!(template instanceof HTMLTemplateElement)) return;

        const handle = createEl('span', {
            className: 'staff-drag-handle text-slate-300 hover:text-slate-600 cursor-grab active:cursor-grabbing text-base px-1',
            title: 'ドラッグして並び替え',
            textContent: '⠿',
        });

        const select = createEl('select', {
            name: 'staff_ids[]',
            className:
                'flex-1 py-1.5 px-2.5 text-xs rounded-lg border border-slate-200 bg-white focus:outline-hidden focus:ring-1 focus:ring-indigo-500',
        });
        select.appendChild(template.content.cloneNode(true));
        if (selectedStaffId) {
            select.value = String(selectedStaffId);
        }

        const removeBtn = createEl('button', {
            type: 'button',
            className: 'btn-remove-staff p-1 text-slate-400 hover:text-red-500 rounded-md transition cursor-pointer',
            title: '削除',
            textContent: '✕',
        });

        const row = createEl(
            'div',
            {
                className:
                    'staff-row-item flex items-center space-x-2 p-1.5 bg-white rounded-xl border border-slate-200 shadow-2xs group cursor-default',
                draggable: 'true',
            },
            [handle, select, removeBtn],
        );

        removeBtn.addEventListener('click', () => {
            row.remove();
        });

        staffListContainer.appendChild(row);
    };

    return { clearRows, addStaffRow };
}
