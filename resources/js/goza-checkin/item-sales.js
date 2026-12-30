/**
 * ござ市 当日追加販売 行追加・削除制御
 */
export function initItemSales({ getSaleRows, markDirty, recalcKpis }) {
    const addSaleBtn = document.getElementById('btnAddItemSaleRow');
    const salesBody = document.getElementById('gozaItemSalesBody');
    const salesEmpty = document.getElementById('gozaItemSalesEmpty');
    const saleTemplate = document.getElementById('gozaItemSaleRowTemplate');

    let nextSaleIndex = getSaleRows().length;

    const updateSaleEmptyState = () => {
        if (!salesEmpty) {
            return;
        }
        salesEmpty.classList.toggle('hidden', getSaleRows().length > 0);
    };

    if (addSaleBtn && salesBody && saleTemplate instanceof HTMLTemplateElement) {
        addSaleBtn.addEventListener('click', () => {
            const fragment = saleTemplate.content.cloneNode(true);
            const idx = nextSaleIndex++;
            fragment.querySelectorAll('[data-name-field]').forEach((el) => {
                const field = el.getAttribute('data-name-field');
                if (field) {
                    el.setAttribute('name', `item_sales[${idx}][${field}]`);
                }
            });
            salesBody.appendChild(fragment);
            updateSaleEmptyState();
            markDirty();
            recalcKpis();
        });
    }

    if (salesBody) {
        salesBody.addEventListener('click', (e) => {
            const target = e.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }
            const removeBtn = target.closest('[data-remove-sale-row]');
            if (!removeBtn) {
                return;
            }
            removeBtn.closest('[data-item-sale-row]')?.remove();
            updateSaleEmptyState();
            markDirty();
            recalcKpis();
        });
    }

    return { updateSaleEmptyState };
}
