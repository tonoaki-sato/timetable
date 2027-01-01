/**
 * レンタル料内訳表 固定枠以外の内訳列を全体の最大幅に統一（Strict CSP 準拠・CSSOM 使用）
 */

/**
 * 全内訳列（数量・金額ペア）の自然幅を計測し、最大幅へ一律設定する
 *
 * @param {HTMLTableElement} table
 */
function applyUniformColumnWidths(table) {
    const qtyHeaders = Array.from(table.querySelectorAll('th[data-col-part="qty"]'));
    const amtHeaders = Array.from(table.querySelectorAll('th[data-col-part="amt"]'));
    const topHeaders = Array.from(table.querySelectorAll('th[data-col-header="top"]'));
    const bottomHeaders = Array.from(table.querySelectorAll('th[data-col-header="bottom"]'));

    if (qtyHeaders.length === 0 || amtHeaders.length === 0) {
        return;
    }

    const allDynamicHeaders = [...qtyHeaders, ...amtHeaders, ...topHeaders, ...bottomHeaders];
    const hiddenCells = Array.from(table.querySelectorAll('[data-col-cell="1"].hidden'));

    for (const cell of hiddenCells) {
        cell.classList.remove('hidden');
    }

    for (const th of allDynamicHeaders) {
        th.style.width = '';
        th.style.minWidth = '';
    }

    const qtyByKey = new Map();
    const amtByKey = new Map();
    const qtyWidths = [];
    const amtWidths = [];
    const topWidths = [];
    const bottomWidths = [];

    for (const th of qtyHeaders) {
        const w = th.getBoundingClientRect().width;
        qtyWidths.push(w);
        const key = th.dataset.colKey || '';
        if (key !== '') {
            qtyByKey.set(key, w);
        }
    }

    for (const th of amtHeaders) {
        const w = th.getBoundingClientRect().width;
        amtWidths.push(w);
        const key = th.dataset.colKey || '';
        if (key !== '') {
            amtByKey.set(key, w);
        }
    }

    for (const th of topHeaders) {
        topWidths.push(th.getBoundingClientRect().width);
    }

    for (const th of bottomHeaders) {
        bottomWidths.push(th.getBoundingClientRect().width);
    }

    const pairWidths = [];
    for (const [key, qtyW] of qtyByKey.entries()) {
        pairWidths.push(qtyW + (amtByKey.get(key) ?? 0));
    }

    const maxQtyWidth = Math.ceil(Math.max(...qtyWidths, 0));
    const maxAmtWidth = Math.ceil(Math.max(...amtWidths, 0));
    const maxPairWidth = Math.ceil(Math.max(...pairWidths, ...topWidths, ...bottomWidths, 0));

    let targetQtyWidth = maxQtyWidth;
    let targetAmtWidth = maxAmtWidth;

    if (maxQtyWidth + maxAmtWidth < maxPairWidth) {
        targetQtyWidth = Math.max(maxQtyWidth, Math.round(maxPairWidth * 0.35));
        targetAmtWidth = maxPairWidth - targetQtyWidth;
    }

    const targetPairWidth = targetQtyWidth + targetAmtWidth;

    for (const th of qtyHeaders) {
        th.style.width = `${targetQtyWidth}px`;
        th.style.minWidth = `${targetQtyWidth}px`;
    }

    for (const th of amtHeaders) {
        th.style.width = `${targetAmtWidth}px`;
        th.style.minWidth = `${targetAmtWidth}px`;
    }

    for (const th of topHeaders) {
        th.style.width = `${targetPairWidth}px`;
        th.style.minWidth = `${targetPairWidth}px`;
    }

    for (const th of bottomHeaders) {
        th.style.width = `${targetPairWidth}px`;
        th.style.minWidth = `${targetPairWidth}px`;
    }

    for (const cell of hiddenCells) {
        cell.classList.add('hidden');
    }
}

/**
 * 内訳表の列幅統一処理を初期化
 */
export function initBreakdownColumnWidths() {
    const table = document.getElementById('breakdown-matrix-table');
    if (!(table instanceof HTMLTableElement)) {
        return;
    }

    applyUniformColumnWidths(table);

    if (document.fonts && typeof document.fonts.ready?.then === 'function') {
        document.fonts.ready.then(() => {
            applyUniformColumnWidths(table);
        });
    }
}
