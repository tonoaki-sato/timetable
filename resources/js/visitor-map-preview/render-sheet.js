/**
 * 来場者マップ 仕上がりプレビュー 紙面クローム・パネル・カード・フッター描画
 * VisitorMapLegendRenderer / VisitorMapCardRenderer の数式に 1:1 準拠する。
 */
import { applyRect, mixWithWhite, ptPx, snapDpr } from './scale.js';

function isAsciiOnlyText(text) {
    return /^[\x20-\x7E]+$/.test(String(text || ''));
}

function createAmenityCapsule(iconText, label, colorHex, iconWPt, iconHPt, scale, withHalo = false) {
    const capsule = document.createElement('span');
    capsule.className = 'inline-flex items-center justify-center font-extrabold text-white leading-none whitespace-nowrap shrink-0 box-border';
    capsule.style.width = ptPx(iconWPt, scale);
    capsule.style.height = ptPx(iconHPt, scale);
    capsule.style.borderRadius = ptPx(iconHPt / 2.0, scale);
    capsule.style.backgroundColor = colorHex || '#0F766E';
    const fontPt = isAsciiOnlyText(iconText) ? (iconHPt * 0.56) : (iconHPt * 0.50);
    capsule.style.fontSize = ptPx(fontPt, scale);
    if (withHalo) {
        capsule.style.boxShadow = `0 0 0 ${Math.max(0.5, snapDpr(0.6 * scale))}px #FFFFFF`;
    }
    if (label) {
        capsule.title = label;
        capsule.setAttribute('aria-label', label);
    }
    capsule.textContent = iconText;
    return capsule;
}

function createAmenityLegendRowEl(amenityLegend, iconHPt, fontSizePt, iconLabelGapPt, itemGapPt, scale) {
    const iconWPt = iconHPt * 1.65;
    const row = document.createElement('div');
    row.className = 'flex items-center flex-wrap overflow-hidden';
    row.style.columnGap = ptPx(itemGapPt, scale);
    row.style.rowGap = ptPx(2.0, scale);

    amenityLegend.forEach((item) => {
        const iconText = String(item.icon_text || '').trim();
        if (!iconText) {
            return;
        }
        const pair = document.createElement('div');
        pair.className = 'inline-flex items-center whitespace-nowrap shrink-0';
        pair.style.gap = ptPx(iconLabelGapPt, scale);

        pair.appendChild(createAmenityCapsule(iconText, item.label || '', item.color_hex || '#0F766E', iconWPt, iconHPt, scale, false));

        const lbl = document.createElement('span');
        lbl.style.fontSize = ptPx(fontSizePt, scale);
        lbl.style.lineHeight = '1.15';
        lbl.style.color = '#4A3525';
        lbl.textContent = item.label || '';
        pair.appendChild(lbl);

        row.appendChild(pair);
    });

    return row;
}

export function renderSheetChrome({ sheetFrame, outerBorder, innerBorder }, mapMeta, layout, scale) {
    const pageW = Number(layout.page_width_pt || 1190.55);
    const pageH = Number(layout.page_height_pt || 841.89);
    const marginPt = Number(layout.margin_pt || 22.68);
    const themeBg = mapMeta.theme_bg_color || '#F9F2E2';
    const isShukuba = (mapMeta.theme_style || 'shukuba_edo') === 'shukuba_edo';

    if (sheetFrame) {
        sheetFrame.style.width = ptPx(pageW, scale);
        sheetFrame.style.height = ptPx(pageH, scale);
        sheetFrame.style.backgroundColor = themeBg;
    }

    if (outerBorder) {
        if (isShukuba) {
            const outerInset = Math.max(6.0, marginPt - 9.0);
            outerBorder.style.display = 'block';
            outerBorder.style.left = ptPx(outerInset, scale);
            outerBorder.style.top = ptPx(outerInset, scale);
            outerBorder.style.width = ptPx(pageW - outerInset * 2.0, scale);
            outerBorder.style.height = ptPx(pageH - outerInset * 2.0, scale);
            outerBorder.style.borderRadius = ptPx(8.0, scale);
            outerBorder.style.border = `${Math.max(1, snapDpr(1.6 * scale))}px solid #8B2620`;
            outerBorder.style.backgroundColor = themeBg;
        } else {
            outerBorder.style.display = 'none';
        }
    }

    if (innerBorder) {
        if (isShukuba) {
            const innerInset = Math.max(9.5, marginPt - 4.5);
            innerBorder.style.display = 'block';
            innerBorder.style.left = ptPx(innerInset, scale);
            innerBorder.style.top = ptPx(innerInset, scale);
            innerBorder.style.width = ptPx(pageW - innerInset * 2.0, scale);
            innerBorder.style.height = ptPx(pageH - innerInset * 2.0, scale);
            innerBorder.style.borderRadius = ptPx(5.5, scale);
            innerBorder.style.border = `${Math.max(0.75, snapDpr(0.85 * scale))}px solid #C59B48`;
            innerBorder.style.backgroundColor = '#FBF7EC';
        } else {
            innerBorder.style.display = 'none';
        }
    }
}

export function renderLeftPanel(panelEl, page, editor, layout, scale) {
    if (!panelEl) {
        return;
    }
    const panelRect = page.left_panel_rect;
    if (!panelRect) {
        return;
    }

    const mapMeta = editor.map || {};
    const section = page.section || 'north';
    const isTwoSide = layout.layout_template === 'two_side_split';
    const isShukuba = (mapMeta.theme_style || 'shukuba_edo') === 'shukuba_edo';
    const marginPt = Number(layout.margin_pt || 22.68);
    const pageW = Number(layout.page_width_pt || 1190.55);
    const pw = Number(panelRect.width || 0);
    const ph = Number(panelRect.height || 0);
    const borderColor = isShukuba ? '#C59B48' : '#CBD5E1';
    const mascotUrl = section === 'south'
        ? (mapMeta.south_emblem_url || '')
        : (mapMeta.north_emblem_url || '');

    applyRect(panelEl, panelRect, marginPt, marginPt, scale);
    panelEl.style.backgroundColor = '#FFFDF8';
    panelEl.style.border = `${Math.max(0.75, snapDpr(0.9 * scale))}px solid ${borderColor}`;
    panelEl.style.borderRadius = ptPx(6.0, scale);
    panelEl.replaceChildren();

    const isWideHeader = pw > pageW * 0.5;
    const amenityLegend = Array.isArray(page.amenity_legend)
        ? page.amenity_legend.filter((item) => item && String(item.icon_text || '').trim() !== '')
        : [];

    if (isWideHeader) {
        panelEl.style.display = 'flex';
        panelEl.style.flexDirection = 'row';
        panelEl.style.alignItems = 'center';
        panelEl.style.justifyContent = 'flex-start';
        panelEl.style.padding = `0 ${ptPx(8.0, scale)}`;
        panelEl.style.gap = ptPx(10.0, scale);

        const mascotSizePt = Math.max(20.0, Math.min(ph - 8.0, 36.0));
        const mascotBox = document.createElement('div');
        mascotBox.className = 'box-border shrink-0 flex items-center justify-center overflow-hidden';
        mascotBox.style.width = ptPx(mascotSizePt, scale);
        mascotBox.style.height = ptPx(mascotSizePt, scale);
        mascotBox.style.borderRadius = ptPx(4.0, scale);
        mascotBox.style.backgroundColor = '#FFF8EB';
        mascotBox.style.border = `${Math.max(0.6, snapDpr(0.7 * scale))}px solid #E5CFA0`;
        mascotBox.style.padding = ptPx(2.0, scale);

        if (mascotUrl) {
            const img = document.createElement('img');
            img.src = mascotUrl;
            img.alt = '宿場キャラクター';
            img.className = 'w-full h-full object-contain block';
            mascotBox.appendChild(img);
        }

        const textWrap = document.createElement('div');
        textWrap.className = 'min-w-0 flex-1 flex flex-col justify-center';
        textWrap.style.gap = ptPx(2.5, scale);

        const titleEl = document.createElement('div');
        titleEl.className = 'truncate font-extrabold';
        titleEl.style.fontSize = ptPx(12.2, scale);
        titleEl.style.lineHeight = '1.15';
        titleEl.style.color = '#5C2217';
        titleEl.textContent = page.side_title || mapMeta.title || '';
        textWrap.appendChild(titleEl);

        if (page.side_subtitle) {
            const subEl = document.createElement('div');
            subEl.className = 'truncate';
            subEl.style.fontSize = ptPx(8.0, scale);
            subEl.style.lineHeight = '1.15';
            subEl.style.color = '#59524D';
            subEl.textContent = page.side_subtitle;
            textWrap.appendChild(subEl);
        }

        panelEl.appendChild(mascotBox);
        panelEl.appendChild(textWrap);

        if (amenityLegend.length > 0) {
            const legBox = document.createElement('div');
            legBox.className = 'box-border shrink-0 flex items-center overflow-hidden';
            legBox.style.height = ptPx(Math.min(ph - 10.0, 22.0), scale);
            legBox.style.borderRadius = ptPx(4.0, scale);
            legBox.style.backgroundColor = '#F9F2E2';
            legBox.style.border = `${Math.max(0.6, snapDpr(0.7 * scale))}px solid #DEC99B`;
            legBox.style.padding = `0 ${ptPx(7.0, scale)}`;
            legBox.appendChild(createAmenityLegendRowEl(amenityLegend, 9.0, 7.0, 2.6, 8.0, scale));
            panelEl.appendChild(legBox);
        }
        return;
    }

    // two_side_split: 左パネル（ヘッダーカード + カテゴリチップ + 下端施設サマリー）
    const uiScale = Math.max(0.74, Math.min(1.0, Math.min(pw / 260.0, ph / 270.0)));
    const padPt = 7.0 * uiScale;
    const cardPadPt = 5.5 * uiScale;
    const mascotBoxPt = 48.0 * uiScale;
    const titleSizePt = 9.0 * uiScale;
    const subSizePt = 7.4 * uiScale;
    const headSizePt = 7.6 * uiScale;
    const facSizePt = 6.8 * uiScale;

    panelEl.style.display = 'flex';
    panelEl.style.flexDirection = 'column';
    panelEl.style.alignItems = 'stretch';
    panelEl.style.justifyContent = 'space-between';
    panelEl.style.padding = ptPx(padPt, scale);
    panelEl.style.gap = ptPx(5.5 * uiScale, scale);

    // 上部グループ（ヘッダーカード + カテゴリ凡例）
    const topGroup = document.createElement('div');
    topGroup.className = 'flex flex-col min-h-0 flex-1 overflow-hidden';
    topGroup.style.gap = ptPx(6.5 * uiScale, scale);

    const headerCard = document.createElement('div');
    headerCard.className = 'box-border flex items-center shrink-0 overflow-hidden';
    headerCard.style.backgroundColor = '#FDF6E8';
    headerCard.style.border = `${Math.max(0.65, snapDpr(0.8 * scale))}px solid ${borderColor}`;
    headerCard.style.borderRadius = ptPx(5.5, scale);
    headerCard.style.padding = ptPx(cardPadPt, scale);
    headerCard.style.gap = ptPx(6.5 * uiScale, scale);

    const mascotBox = document.createElement('div');
    mascotBox.className = 'box-border shrink-0 flex items-center justify-center overflow-hidden';
    mascotBox.style.width = ptPx(mascotBoxPt, scale);
    mascotBox.style.height = ptPx(mascotBoxPt, scale);
    mascotBox.style.borderRadius = ptPx(4.0, scale);
    mascotBox.style.backgroundColor = '#FFF8EB';
    mascotBox.style.border = `${Math.max(0.6, snapDpr(0.7 * scale))}px solid #E5CFA0`;
    mascotBox.style.padding = ptPx(2.0, scale);

    if (mascotUrl) {
        const img = document.createElement('img');
        img.src = mascotUrl;
        img.alt = '宿場キャラクター';
        img.className = 'w-full h-full object-contain block';
        mascotBox.appendChild(img);
    }

    const titleWrap = document.createElement('div');
    titleWrap.className = 'min-w-0 flex-1 flex flex-col justify-center';
    titleWrap.style.gap = ptPx(2.5, scale);

    const titleEl = document.createElement('div');
    titleEl.className = 'font-extrabold overflow-hidden';
    titleEl.style.fontSize = ptPx(titleSizePt, scale);
    titleEl.style.lineHeight = '1.28';
    titleEl.style.color = '#5C2217';
    titleEl.style.display = '-webkit-box';
    titleEl.style.webkitLineClamp = '3';
    titleEl.style.webkitBoxOrient = 'vertical';
    titleEl.textContent = page.side_title || mapMeta.title || '';
    titleWrap.appendChild(titleEl);

    if (page.side_subtitle) {
        const subEl = document.createElement('div');
        subEl.className = 'font-bold truncate';
        subEl.style.fontSize = ptPx(subSizePt, scale);
        subEl.style.lineHeight = '1.2';
        subEl.style.color = '#9A3412';
        subEl.textContent = page.side_subtitle;
        titleWrap.appendChild(subEl);
    }

    headerCard.appendChild(mascotBox);
    headerCard.appendChild(titleWrap);
    topGroup.appendChild(headerCard);

    // 中段 出店カテゴリチップ（最大6件、PDF同一計算で高さ自動フィット）
    if (mapMeta.show_legend) {
        const visibleCats = (editor.categories || []).filter((c) => c.is_visible_in_legend).slice(0, 6);
        const legendWrap = document.createElement('div');
        legendWrap.className = 'flex flex-col min-h-0 flex-1 overflow-hidden';
        legendWrap.style.gap = ptPx(4.5 * uiScale, scale);

        const heading = document.createElement('div');
        heading.className = 'font-bold shrink-0 leading-none';
        heading.style.fontSize = ptPx(headSizePt, scale);
        heading.style.paddingLeft = ptPx(1.0, scale);
        heading.style.color = '#5C2217';
        heading.textContent = '■ 出店カテゴリ';
        legendWrap.appendChild(heading);

        if (visibleCats.length > 0) {
            const chipList = document.createElement('div');
            chipList.className = 'flex flex-col min-h-0 flex-1 overflow-hidden';
            chipList.style.gap = ptPx(3.2 * uiScale, scale);

            const chipFontPt = Math.min(7.4 * uiScale, Math.max(5.8, 7.4 * uiScale));
            const maxChipHPt = 17.5 * uiScale;
            const dotPt = 3.4 * uiScale * 2.0;

            visibleCats.forEach((cat) => {
                const catHex = cat.color_hex || '#D9532F';
                const chip = document.createElement('div');
                chip.className = 'box-border flex items-center min-h-0 flex-1 overflow-hidden';
                chip.style.maxHeight = ptPx(maxChipHPt, scale);
                chip.style.minHeight = ptPx(10.0, scale);
                chip.style.borderRadius = ptPx(3.5, scale);
                chip.style.backgroundColor = mixWithWhite(catHex, 0.1);
                chip.style.border = `${Math.max(0.6, snapDpr(0.75 * scale))}px solid ${catHex}`;
                chip.style.paddingLeft = ptPx(4.2 * uiScale, scale);
                chip.style.paddingRight = ptPx(4.0 * uiScale, scale);
                chip.style.gap = ptPx(3.2 * uiScale, scale);

                const dot = document.createElement('span');
                dot.className = 'rounded-full shrink-0';
                dot.style.width = ptPx(dotPt, scale);
                dot.style.height = ptPx(dotPt, scale);
                dot.style.backgroundColor = catHex;

                const txt = document.createElement('span');
                txt.className = 'font-bold truncate leading-none min-w-0';
                txt.style.fontSize = ptPx(chipFontPt, scale);
                txt.style.color = '#3E2723';
                txt.textContent = cat.name || '';

                chip.appendChild(dot);
                chip.appendChild(txt);
                chipList.appendChild(chip);
            });

            legendWrap.appendChild(chipList);
        }

        topGroup.appendChild(legendWrap);
    }

    panelEl.appendChild(topGroup);

    // 下部 施設サマリーボックス（重複排除・下端固定）
    const seen = new Set();
    const facLabels = [];
    (editor.facilities || [])
        .filter((f) => (!isTwoSide || f.map_section === section) && f.show_in_legend)
        .forEach((f) => {
            const text = `${f.short_badge || ''}: ${f.label || ''}`;
            if (!seen.has(text)) {
                seen.add(text);
                facLabels.push(text);
            }
        });

    const facBox = document.createElement('div');
    facBox.className = 'box-border shrink-0 overflow-hidden flex flex-col';
    facBox.style.backgroundColor = '#F9F2E2';
    facBox.style.border = `${Math.max(0.6, snapDpr(0.7 * scale))}px solid #DEC99B`;
    facBox.style.borderRadius = ptPx(4.5, scale);
    facBox.style.padding = `${ptPx(4.5 * uiScale, scale)} ${ptPx(5.5 * uiScale, scale)}`;
    facBox.style.gap = ptPx(3.0 * uiScale, scale);

    if (amenityLegend.length > 0) {
        const legWrap = document.createElement('div');
        legWrap.style.paddingBottom = ptPx(3.0 * uiScale, scale);
        legWrap.style.borderBottom = `${Math.max(0.5, snapDpr(0.5 * scale))}px solid #DEC99B`;
        legWrap.appendChild(createAmenityLegendRowEl(amenityLegend, 7.2 * uiScale, 6.2 * uiScale, 2.0 * uiScale, 5.5 * uiScale, scale));
        facBox.appendChild(legWrap);
    }

    const facTextEl = document.createElement('div');
    facTextEl.style.fontSize = ptPx(facSizePt, scale);
    facTextEl.style.lineHeight = '1.32';
    facTextEl.style.color = '#4A3525';
    facTextEl.textContent = facLabels.length > 0
        ? facLabels.join(' ／ ')
        : '案内施設は右図をご参照ください。';
    facBox.appendChild(facTextEl);

    panelEl.appendChild(facBox);
}

export function renderCardsLayer(cardsLayerEl, page, layout, scale) {
    if (!cardsLayerEl) {
        return;
    }
    cardsLayerEl.replaceChildren();

    const marginPt = Number(layout.margin_pt || 22.68);
    const cards = Array.isArray(page.cards) ? page.cards : [];

    cards.forEach((card) => {
        const cardHPt = Number(card.height || 30);
        const isCancelled = Boolean(card.is_cancelled);
        const baseHex = isCancelled ? '#94A3B8' : (card.color_hex || '#D9532F');

        const titlePt = Math.max(6.6, Math.min(8.6, cardHPt * 0.24));
        const descPt = Math.max(5.8, Math.min(7.2, cardHPt * 0.19));
        const iconHPt = Math.max(6.8, Math.min(10.6, Math.min(titlePt * 1.25, (cardHPt - 5.6) / 2.0)));
        const iconWPt = Math.round(iconHPt * 1.65 * 100) / 100;
        const iconGapPt = Math.max(1.6, Math.min(2.4, cardHPt * 0.065));

        const el = document.createElement('div');
        el.className = 'absolute box-border overflow-hidden flex flex-row items-center';
        applyRect(el, card, marginPt, marginPt, scale);
        el.style.borderRadius = ptPx(4.5, scale);
        el.style.border = `${Math.max(0.75, snapDpr(0.85 * scale))}px solid ${baseHex}`;
        el.style.backgroundColor = isCancelled ? '#F1F5F9' : mixWithWhite(baseHex, 0.1);
        el.style.paddingLeft = ptPx(7.5, scale);
        el.style.paddingRight = ptPx(4.5, scale);
        el.style.gap = ptPx(3.5, scale);

        // PDF drawRoundedCardWithLeftAccent 準拠の角丸クリップ左アクセント帯
        const accentBar = document.createElement('div');
        accentBar.className = 'absolute top-0 bottom-0 left-0 pointer-events-none';
        accentBar.style.width = `${Math.max(2, snapDpr(3.2 * scale))}px`;
        accentBar.style.backgroundColor = baseHex;
        el.appendChild(accentBar);

        const textCol = document.createElement('div');
        textCol.className = 'flex-1 min-w-0 flex flex-col justify-center';
        textCol.style.gap = ptPx(Math.max(1.5, Math.min(4.5, cardHPt * 0.1)), scale);

        const titleEl = document.createElement('div');
        titleEl.className = 'font-extrabold truncate min-w-0';
        titleEl.style.fontSize = ptPx(titlePt, scale);
        titleEl.style.lineHeight = '1.15';
        titleEl.style.color = isCancelled ? '#475569' : '#3E2723';
        titleEl.textContent = `${card.pin_number}. ${card.name || ''}`;
        textCol.appendChild(titleEl);

        const desc = String(card.description || '').trim();
        if (desc !== '') {
            const descEl = document.createElement('div');
            descEl.className = 'truncate';
            descEl.style.fontSize = ptPx(descPt, scale);
            descEl.style.lineHeight = '1.15';
            descEl.style.color = isCancelled ? '#B91C1C' : '#475569';
            descEl.textContent = desc;
            textCol.appendChild(descEl);
        }

        el.appendChild(textCol);

        // 全カード共通の均等右アイコンレーン（協力店のみ縦並びで WC / 授乳 を表示）
        const iconLane = document.createElement('div');
        iconLane.className = 'shrink-0 flex flex-col items-center justify-center pointer-events-auto';
        iconLane.style.width = ptPx(iconWPt, scale);
        iconLane.style.gap = ptPx(iconGapPt, scale);

        if (!isCancelled && Array.isArray(card.amenity_badges) && card.amenity_badges.length > 0) {
            card.amenity_badges.forEach((badge) => {
                const iconText = String(badge.icon_text || '').trim();
                if (!iconText) {
                    return;
                }
                iconLane.appendChild(createAmenityCapsule(
                    iconText,
                    String(badge.label || ''),
                    badge.color_hex || '#0F766E',
                    iconWPt,
                    iconHPt,
                    scale,
                    true,
                ));
            });
        }

        el.appendChild(iconLane);
        cardsLayerEl.appendChild(el);
    });
}

export function renderFooter(footerEl, footerLeftEl, footerRightEl, page, mapMeta, layout, scale) {
    if (!footerEl) {
        return;
    }
    const footerRect = page.footer_rect;
    if (!footerRect) {
        return;
    }

    const marginPt = Number(layout.margin_pt || 22.68);
    const isShukuba = (mapMeta.theme_style || 'shukuba_edo') === 'shukuba_edo';
    const borderColor = isShukuba ? '#C59B48' : '#CBD5E1';
    const fw = Number(footerRect.width || 0);
    const fontSizePt = Math.max(6.4, Math.min(7.4, fw / 150.0));

    applyRect(footerEl, footerRect, marginPt, marginPt, scale);
    footerEl.style.borderTop = `${Math.max(0.75, snapDpr(0.75 * scale))}px solid ${borderColor}`;
    footerEl.style.paddingLeft = ptPx(2.0, scale);
    footerEl.style.paddingRight = ptPx(2.0, scale);
    footerEl.style.fontSize = ptPx(fontSizePt, scale);
    footerEl.style.lineHeight = '1.15';
    footerEl.style.color = '#5C4B3B';
    footerEl.style.gap = ptPx(12.0, scale);

    if (footerLeftEl) {
        footerLeftEl.textContent = (mapMeta.subtitle || '').trim() || '11:00〜17:00（通行止め 10:00〜18:00）';
    }
    if (footerRightEl) {
        footerRightEl.textContent = [mapMeta.credit_text, mapMeta.footer_note]
            .map((v) => String(v || '').trim())
            .filter(Boolean)
            .join(' ／ ');
    }
}
