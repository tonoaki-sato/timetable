/**
 * レンタル料内訳表 固定枠＋各内訳列をそれぞれの見出し・内容幅へ動的に揃える（Strict CSP 準拠・CSSOM 使用）
 */

/**
 * 固定枠6列および各内訳列（数量・金額ペア）を個別の見出し幅・内容幅に揃える
 *
 * @param {HTMLTableElement} table
 */
function applyDynamicColumnWidths(table) {
    const fixedHeaders = Array.from(table.querySelectorAll('th[data-fixed-col]'));
    const qtyHeaders = Array.from(table.querySelectorAll('th[data-col-part="qty"]'));
    const amtHeaders = Array.from(table.querySelectorAll('th[data-col-part="amt"]'));
    const topHeaders = Array.from(table.querySelectorAll('th[data-col-header="top"]'));
    const bottomHeaders = Array.from(table.querySelectorAll('th[data-col-header="bottom"]'));

    if (fixedHeaders.length === 0 && qtyHeaders.length === 0) {
        return;
    }

    const allTargetHeaders = [...fixedHeaders, ...qtyHeaders, ...amtHeaders, ...topHeaders, ...bottomHeaders];
    const hiddenCells = Array.from(table.querySelectorAll('[data-col-cell="1"].hidden'));
    const hiddenRows = Array.from(table.querySelectorAll('.breakdown-equipment-row.hidden'));

    for (const cell of hiddenCells) {
        cell.classList.remove('hidden');
    }
    for (const row of hiddenRows) {
        row.classList.remove('hidden');
    }

    for (const th of allTargetHeaders) {
        th.style.width = '';
        th.style.minWidth = '';
    }

    // 1. 固定枠6列（品名〜金額）の自然幅を計測して個別適用
    for (const th of fixedHeaders) {
        const naturalWidth = Math.ceil(th.getBoundingClientRect().width);
        if (naturalWidth > 0) {
            th.style.width = `${naturalWidth}px`;
            th.style.minWidth = `${naturalWidth}px`;
        }
    }

    // 2. 各内訳列（数量・金額ペア）を独立して計測し、それぞれの1段目・2段目見出し幅に揃える
    const qtyByKey = new Map();
    const amtByKey = new Map();
    const topByKey = new Map();
    const bottomByKey = new Map();

    for (const th of qtyHeaders) {
        const key = th.dataset.colKey || '';
        if (key !== '') {
            qtyByKey.set(key, th);
        }
    }
    for (const th of amtHeaders) {
        const key = th.dataset.colKey || '';
        if (key !== '') {
            amtByKey.set(key, th);
        }
    }
    for (const th of topHeaders) {
        const key = th.dataset.colKey || '';
        if (key !== '') {
            topByKey.set(key, th);
        }
    }
    for (const th of bottomHeaders) {
        const key = th.dataset.colKey || '';
        if (key !== '') {
            bottomByKey.set(key, th);
        }
    }

    const colKeys = new Set([
        ...qtyByKey.keys(),
        ...amtByKey.keys(),
        ...topByKey.keys(),
        ...bottomByKey.keys(),
    ]);

    for (const key of colKeys) {
        const qtyTh = qtyByKey.get(key);
        const amtTh = amtByKey.get(key);
        const topTh = topByKey.get(key);
        const bottomTh = bottomByKey.get(key);

        const qtyW = qtyTh ? qtyTh.getBoundingClientRect().width : 0;
        const amtW = amtTh ? amtTh.getBoundingClientRect().width : 0;
        const topW = topTh ? topTh.getBoundingClientRect().width : 0;
        const bottomW = bottomTh ? bottomTh.getBoundingClientRect().width : 0;

        const targetPairW = Math.ceil(Math.max(topW, bottomW, qtyW + amtW));
        if (targetPairW <= 0) {
            continue;
        }

        let targetQtyW = Math.ceil(qtyW);
        let targetAmtW = Math.ceil(amtW);

        if (targetQtyW + targetAmtW < targetPairW) {
            targetQtyW = Math.max(targetQtyW, Math.min(Math.round(targetPairW * 0.35), 56));
            targetAmtW = targetPairW - targetQtyW;
        }

        const resolvedPairW = targetQtyW + targetAmtW;

        if (qtyTh) {
            qtyTh.style.width = `${targetQtyW}px`;
            qtyTh.style.minWidth = `${targetQtyW}px`;
        }
        if (amtTh) {
            amtTh.style.width = `${targetAmtW}px`;
            amtTh.style.minWidth = `${targetAmtW}px`;
        }
        if (topTh) {
            topTh.style.width = `${resolvedPairW}px`;
            topTh.style.minWidth = `${resolvedPairW}px`;
        }
        if (bottomTh) {
            bottomTh.style.width = `${resolvedPairW}px`;
            bottomTh.style.minWidth = `${resolvedPairW}px`;
        }
    }

    for (const cell of hiddenCells) {
        cell.classList.add('hidden');
    }
    for (const row of hiddenRows) {
        row.classList.add('hidden');
    }
}

/**
 * 内訳表の動的列幅調整処理を初期化
 */
export function initBreakdownColumnWidths() {
    const table = document.getElementById('breakdown-matrix-table');
    if (!(table instanceof HTMLTableElement)) {
        return;
    }

    applyDynamicColumnWidths(table);

    if (document.fonts && typeof document.fonts.ready?.then === 'function') {
        document.fonts.ready.then(() => {
            applyDynamicColumnWidths(table);
        });
    }
}
