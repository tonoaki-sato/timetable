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
 *   onReorder?: (orderedItems: HTMLElement[]) => void | Promise<void>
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
        onReorder = null,
    } = options;

    const dragClasses = dragClass.split(/\s+/).filter(Boolean);
    let draggedItem = null;
    let didMove = false;

    if (setDraggable) {
        container.querySelectorAll(itemSelector).forEach((el) => {
            el.setAttribute('draggable', 'true');
        });
    }

    container.addEventListener('dragstart', (e) => {
        const item = e.target.closest(itemSelector);
        if (!item || !container.contains(item)) {
            return;
        }

        draggedItem = item;
        didMove = false;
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

        const targetItem = e.target.closest(itemSelector);
        if (!targetItem || targetItem === draggedItem || !container.contains(targetItem)) {
            return;
        }

        const rect = targetItem.getBoundingClientRect();
        const insertAfter = e.clientY > rect.top + rect.height / 2;
        container.insertBefore(draggedItem, insertAfter ? targetItem.nextSibling : targetItem);
        didMove = true;
    });

    const finalize = async (shouldNotify) => {
        if (!draggedItem) {
            return;
        }
        const active = draggedItem;
        const moved = didMove;
        draggedItem = null;
        didMove = false;
        active.classList.remove(...dragClasses);

        if (shouldNotify && moved && typeof onReorder === 'function') {
            const orderedItems = Array.from(container.querySelectorAll(itemSelector));
            await onReorder(orderedItems);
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
