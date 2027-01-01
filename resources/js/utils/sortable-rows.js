/**
 * 共通 HTML5 ドラッグ＆ドロップ行並び替えユーティリティ
 * Strict CSP準拠（インラインstyle/on*不使用）
 */

/**
 * コンテナ内の対象行を HTML5 Drag & Drop で並び替え可能にする
 *
 * @param {HTMLElement|null} container
 * @param {{
 *   itemSelector: string,
 *   dragClass?: string,
 *   idDataKey?: string,
 *   setDraggable?: boolean,
 *   canDrag?: (item: HTMLElement, event: DragEvent) => boolean,
 *   onBlockedDrag?: (item: HTMLElement, event: DragEvent) => void,
 *   onReorder?: (
 *     orderedItems: HTMLElement[],
 *     context: { previousItems: HTMLElement[], revert: () => void }
 *   ) => void | Promise<void>
 * }} options
 */
export function initSortableRows(container, options) {
    if (!container || !options?.itemSelector) {
        return;
    }

    const {
        itemSelector,
        dragClass = 'opacity-40 bg-indigo-50/70',
        idDataKey = null,
        setDraggable = false,
        canDrag = null,
        onBlockedDrag = null,
        onReorder = null,
    } = options;

    const dragClasses = dragClass.split(/\s+/).filter(Boolean);
    let draggedItem = null;
    let previousItems = [];
    let lastMouseDownTarget = null;

    if (setDraggable) {
        container.querySelectorAll(itemSelector).forEach((el) => {
            el.setAttribute('draggable', 'true');
        });
    }

    container.addEventListener('mousedown', (e) => {
        lastMouseDownTarget = e.target instanceof Element ? e.target : null;

        const clearLastTarget = () => {
            lastMouseDownTarget = null;
        };
        document.addEventListener('mouseup', clearLastTarget, { once: true });

        if (!lastMouseDownTarget?.closest('input, textarea, select')) {
            return;
        }

        const item = lastMouseDownTarget.closest(itemSelector);
        if (!item || !container.contains(item) || item.getAttribute('draggable') !== 'true') {
            return;
        }

        item.setAttribute('draggable', 'false');
        item.dataset.sortableTempDisabled = '1';

        const restoreDraggable = () => {
            if (item.dataset.sortableTempDisabled === '1') {
                item.setAttribute('draggable', 'true');
                delete item.dataset.sortableTempDisabled;
            }
        };
        document.addEventListener('mouseup', restoreDraggable, { once: true });
    });

    container.addEventListener('dragstart', (e) => {
        const targetEl = e.target instanceof Element ? e.target : null;
        const item = targetEl?.closest(itemSelector);
        if (!item || !container.contains(item)) {
            return;
        }

        if (
            lastMouseDownTarget?.closest('input, textarea, select, button, a') ||
            targetEl?.closest('input, textarea, select, button, a')
        ) {
            e.preventDefault();
            return;
        }

        if (typeof canDrag === 'function' && !canDrag(item, e)) {
            e.preventDefault();
            if (typeof onBlockedDrag === 'function') {
                onBlockedDrag(item, e);
            }
            return;
        }

        previousItems = Array.from(container.querySelectorAll(itemSelector));
        draggedItem = item;
        item.classList.add(...dragClasses);

        if (e.dataTransfer) {
            e.dataTransfer.effectAllowed = 'move';
            if (idDataKey && item.dataset[idDataKey]) {
                e.dataTransfer.setData('text/plain', item.dataset[idDataKey]);
            }
        }
    });

    container.addEventListener('dragover', (e) => {
        if (!draggedItem) {
            return;
        }
        e.preventDefault();
        if (e.dataTransfer) {
            e.dataTransfer.dropEffect = 'move';
        }

        const targetEl = e.target instanceof Element ? e.target : null;
        const targetItem = targetEl?.closest(itemSelector);
        if (!targetItem || targetItem === draggedItem || !container.contains(targetItem)) {
            return;
        }

        const rect = targetItem.getBoundingClientRect();
        const insertAfter = e.clientY > rect.top + rect.height / 2;
        container.insertBefore(draggedItem, insertAfter ? targetItem.nextSibling : targetItem);
    });

    const finalize = async (shouldNotify) => {
        if (!draggedItem) {
            return;
        }
        const active = draggedItem;
        const prev = previousItems;
        draggedItem = null;
        previousItems = [];
        lastMouseDownTarget = null;
        active.classList.remove(...dragClasses);

        const orderedItems = Array.from(container.querySelectorAll(itemSelector));
        const hasOrderChanged = prev.length === orderedItems.length && prev.some((el, idx) => el !== orderedItems[idx]);

        const revert = () => {
            prev.forEach((el) => {
                if (container.contains(el)) {
                    container.appendChild(el);
                }
            });
        };

        if (shouldNotify && hasOrderChanged && typeof onReorder === 'function') {
            await onReorder(orderedItems, { previousItems: prev, revert });
        }
    };

    container.addEventListener('drop', (e) => {
        if (!draggedItem) {
            return;
        }
        e.preventDefault();
        void finalize(true);
    });

    container.addEventListener('dragend', () => {
        void finalize(true);
    });
}
