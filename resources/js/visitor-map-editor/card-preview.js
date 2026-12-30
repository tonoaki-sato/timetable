/**
 * 来場者マップエディタ 印刷実寸カードプレビュー寸法算出・パステル配色ヘルパー
 */
const PAPER_DIMENSIONS_PT = {
    A3: { width: 1190.55, height: 841.89, label: 'A3横' },
    B4: { width: 1031.81, height: 728.5, label: 'B4横' },
    A4: { width: 841.89, height: 595.28, label: 'A4横' },
};

const PT_TO_PX = 96 / 72;
const PT_TO_MM = 25.4 / 72;

export function computeActualCardPreviewMetrics(mapMeta, spots, section) {
    const paperKey = mapMeta?.paper_size || 'A3';
    const paper = PAPER_DIMENSIONS_PT[paperKey] || PAPER_DIMENSIONS_PT.A3;
    const marginPt = 22.68;
    const contentW = paper.width - marginPt * 2;
    const contentH = paper.height - marginPt * 2;
    const footerH = 20.0;
    const template = mapMeta?.layout_template || 'two_side_split';

    let cols = 5;
    let gap = 6.0;
    let cardHPt = 34.0;

    const visibleSpots = (spots || []).filter((s) => {
        if (!s.show_in_card_list) return false;
        if (template === 'two_side_split') {
            return (s.map_section || 'north') === section;
        }
        return true;
    });
    const spotCount = Math.max(1, visibleSpots.length);

    if (template === 'surround_6col') {
        cols = 6;
        gap = 6.0;
        cardHPt = 34.0;
    } else if (template === 'bottom_grid_4col') {
        cols = 4;
        gap = 7.0;
        const headerH = 44.0;
        const mapTop = headerH + 6.0;
        const mapH = Math.min(contentH * 0.4, contentW * (330.0 / 960.0));
        const cardsTop = mapTop + mapH + 8.0;
        const cardsAvailH = Math.max(80.0, contentH - cardsTop - footerH - 4.0);
        const rows = Math.max(1, Math.ceil(spotCount / cols));
        const rawRowH = (cardsAvailH - gap * Math.max(0, rows - 1)) / rows;
        cardHPt = Math.max(20.0, Math.min(44.0, rawRowH));
    } else {
        cols = 5;
        gap = 6.0;
        const topBandH = Math.min(contentH * 0.44, 326.0);
        const leftPanelW = contentW * 0.24;
        const mapW = contentW - leftPanelW - 10.0;
        const mapH = Math.min(topBandH, mapW * (330.0 / 960.0));
        const headerH = Math.max(mapH, 160.0);
        const cardsTop = headerH + 10.0;
        const cardsAvailH = Math.max(80.0, contentH - cardsTop - footerH - 4.0);
        const rows = Math.max(1, Math.ceil(spotCount / cols));
        const rawRowH = (cardsAvailH - gap * Math.max(0, rows - 1)) / rows;
        cardHPt = Math.max(20.0, Math.min(44.0, rawRowH));
    }

    const cardWPt = (contentW - gap * Math.max(0, cols - 1)) / cols;
    const titlePt = Math.max(6.6, Math.min(8.6, cardHPt * 0.24));
    const descPt = Math.max(5.8, Math.min(7.2, cardHPt * 0.19));
    const iconHPt = Math.max(6.8, Math.min(10.6, Math.min(titlePt * 1.25, (cardHPt - 5.6) / 2.0)));
    const iconWPt = Math.round(iconHPt * 1.65 * 100) / 100;
    const iconGapPt = Math.max(1.6, Math.min(2.4, cardHPt * 0.065));

    const widthMm = Math.round(cardWPt * PT_TO_MM);
    const heightMm = Math.round(cardHPt * PT_TO_MM);

    return {
        widthPx: Math.round(cardWPt * PT_TO_PX),
        heightPx: Math.round(cardHPt * PT_TO_PX),
        titlePx: Number((titlePt * PT_TO_PX).toFixed(1)),
        descPx: Number((descPt * PT_TO_PX).toFixed(1)),
        iconHPx: Number((iconHPt * PT_TO_PX).toFixed(1)),
        iconWPx: Number((iconWPt * PT_TO_PX).toFixed(1)),
        iconGapPx: Number((iconGapPt * PT_TO_PX).toFixed(1)),
        iconFontAsciiPx: Number((iconHPt * 0.56 * PT_TO_PX).toFixed(1)),
        iconFontJpPx: Number((iconHPt * 0.5 * PT_TO_PX).toFixed(1)),
        specLabel: `${paper.label} ${cols}列・実寸約 ${widthMm}×${heightMm}mm`,
    };
}

export function applyPastelCardStyle(cardEl, colorHex, isCancelled) {
    if (!cardEl) {
        return;
    }
    const hex = isCancelled ? '#94A3B8' : colorHex || '#D9532F';
    cardEl.style.borderColor = hex;
    cardEl.style.borderLeftWidth = '4px';
    cardEl.style.backgroundColor = isCancelled ? '#F1F5F9' : `${hex}18`;
}
