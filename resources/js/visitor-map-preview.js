/**
 * 来場者マップ 仕上がりプレビュー画面スクリプト（厳格CSP準拠・ES Module）
 * ブラウザ印刷機能は持たず、PDF出力レイアウトと同一座標データで紙面を確認する。
 */
const SVG_NS = 'http://www.w3.org/2000/svg';

function svgEl(tag, attrs = {}, text = null) {
    const node = document.createElementNS(SVG_NS, tag);
    Object.entries(attrs).forEach(([k, v]) => {
        if (v !== null && v !== undefined) {
            node.setAttribute(k, String(v));
        }
    });
    if (text !== null) {
        node.textContent = String(text);
    }
    return node;
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('visitor-map-preview-root');
    if (!root) return;

    let payload = {};
    try {
        payload = JSON.parse(root.dataset.preview || '{}');
    } catch {
        return;
    }

    const editor = payload.editor || {};
    const layout = payload.layout || {};
    const pages = layout.pages || [];
    if (pages.length === 0) return;

    let activePageIndex = 0;
    let zoom = 1.0;

    const tabsEl = document.getElementById('preview-page-tabs');
    const sheetFrame = document.getElementById('preview-sheet-frame');
    const zoomLabel = document.getElementById('preview-zoom-label');
    const mascotImg = document.getElementById('preview-mascot-img');
    const titleEl = document.getElementById('preview-side-title');
    const subtitleEl = document.getElementById('preview-side-subtitle');
    const legendBox = document.getElementById('preview-legend-box');
    const facilitySummaryEl = document.getElementById('preview-facility-summary');
    const mapSvg = document.getElementById('preview-map-svg');
    const cardsGrid = document.getElementById('preview-cards-grid');
    const footerLeft = document.getElementById('preview-footer-left');
    const footerRight = document.getElementById('preview-footer-right');

    const applySheetWidth = () => {
        if (sheetFrame) {
            const baseWidthPx = Math.round((layout.page_width_pt || 1190) * 0.92 * zoom);
            sheetFrame.style.width = `${baseWidthPx}px`;
            sheetFrame.style.minWidth = `${Math.min(720, baseWidthPx)}px`;
        }
        if (zoomLabel) {
            zoomLabel.textContent = `${Math.round(zoom * 100)}%`;
        }
    };

    const renderPage = () => {
        const page = pages[activePageIndex] || pages[0];
        const mapMeta = editor.map || {};
        const section = page.section || 'north';
        const isTwoSide = layout.layout_template === 'two_side_split';

        if (tabsEl) {
            tabsEl.innerHTML = '';
            pages.forEach((p, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                const active = idx === activePageIndex;
                btn.className = active
                    ? 'px-3 py-1 rounded-lg font-bold bg-indigo-600 text-white cursor-pointer'
                    : 'px-3 py-1 rounded-lg font-bold border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 cursor-pointer';
                btn.textContent = `P${p.page_number}: ${p.section_label}`;
                btn.addEventListener('click', () => {
                    activePageIndex = idx;
                    renderPage();
                });
                tabsEl.appendChild(btn);
            });
        }

        if (mascotImg) {
            mascotImg.src = section === 'south' ? (mapMeta.south_emblem_url || '') : (mapMeta.north_emblem_url || '');
        }
        if (titleEl) titleEl.textContent = page.side_title || mapMeta.title || '';
        if (subtitleEl) subtitleEl.textContent = page.side_subtitle || '';

        if (legendBox) {
            legendBox.innerHTML = '';
            if (mapMeta.show_legend) {
                const heading = document.createElement('div');
                heading.className = 'font-bold text-[#5C2217]';
                heading.textContent = '■ 出店カテゴリ';
                legendBox.appendChild(heading);

                const grid = document.createElement('div');
                grid.className = 'grid grid-cols-1 gap-1';
                (editor.categories || []).filter((c) => c.is_visible_in_legend).forEach((cat) => {
                    const chip = document.createElement('div');
                    chip.className = 'px-1.5 py-0.5 rounded border font-semibold flex items-center gap-1.5';
                    chip.style.borderColor = cat.color_hex;
                    chip.style.backgroundColor = `${cat.color_hex}15`;
                    chip.style.color = '#3E2723';

                    const dot = document.createElement('span');
                    dot.className = 'w-2.5 h-2.5 rounded-full shrink-0';
                    dot.style.backgroundColor = cat.color_hex;
                    const txt = document.createElement('span');
                    txt.textContent = cat.name;
                    chip.appendChild(dot);
                    chip.appendChild(txt);
                    grid.appendChild(chip);
                });
                legendBox.appendChild(grid);
            }
        }

        if (facilitySummaryEl) {
            const facs = (editor.facilities || []).filter((f) => (!isTwoSide || f.map_section === section) && f.show_in_legend);
            facilitySummaryEl.textContent = facs.length > 0
                ? facs.map((f) => `${f.short_badge}: ${f.label}`).join(' ／ ')
                : '案内施設は右図をご参照ください。';
        }

        if (mapSvg) {
            const vb = mapMeta.viewbox || { minX: 0, minY: 0, width: 960, height: 330 };
            mapSvg.setAttribute('viewBox', `${vb.minX} ${vb.minY} ${vb.width} ${vb.height}`);
            mapSvg.innerHTML = '';

            const baseUrl = section === 'south' ? mapMeta.south_base_map_url : mapMeta.north_base_map_url;
            if (baseUrl) {
                mapSvg.appendChild(svgEl('image', {
                    href: baseUrl,
                    x: vb.minX,
                    y: vb.minY,
                    width: vb.width,
                    height: vb.height,
                    preserveAspectRatio: 'none',
                }));
            }

            const pageFacilities = (editor.facilities || []).filter((f) => !isTwoSide || f.map_section === section);
            pageFacilities.forEach((fac) => {
                const g = svgEl('g', { transform: `translate(${fac.pos_x}, ${fac.pos_y})` });
                const badge = fac.short_badge || '施設';
                const w = badge.length >= 2 ? 32 : 24;
                g.appendChild(svgEl('rect', {
                    x: -w / 2,
                    y: -12,
                    width: w,
                    height: 24,
                    rx: 5,
                    fill: fac.color_hex || '#0F766E',
                    stroke: '#FFFFFF',
                    'stroke-width': 1.8,
                }));
                g.appendChild(svgEl('text', {
                    x: 0,
                    y: 4.5,
                    'text-anchor': 'middle',
                    'font-size': 12,
                    'font-weight': '800',
                    fill: '#FFFFFF',
                }, badge));
                mapSvg.appendChild(g);
            });

            const radius = 13.5;
            const pageSpots = (editor.spots || []).filter((s) => (!isTwoSide || s.map_section === section) && s.show_on_map);
            pageSpots.forEach((spot) => {
                if (spot.pin_x === null || spot.pin_y === null) return;
                const color = spot.is_cancelled ? '#94A3B8' : (spot.category_color || '#D9532F');

                if (spot.show_leader_line && spot.label_x !== null && spot.label_y !== null) {
                    mapSvg.appendChild(svgEl('line', {
                        x1: spot.pin_x,
                        y1: spot.pin_y,
                        x2: spot.label_x,
                        y2: spot.label_y,
                        stroke: color,
                        'stroke-width': 1.5,
                    }));
                }

                mapSvg.appendChild(svgEl('circle', {
                    cx: spot.pin_x,
                    cy: spot.pin_y,
                    r: radius,
                    fill: color,
                    stroke: '#FFFFFF',
                    'stroke-width': 2.2,
                }));
                mapSvg.appendChild(svgEl('text', {
                    x: spot.pin_x,
                    y: Number(spot.pin_y) + 4.8,
                    'text-anchor': 'middle',
                    'font-size': spot.pin_number >= 10 ? 13 : 14,
                    'font-weight': '800',
                    fill: '#FFFFFF',
                }, String(spot.pin_number)));
            });
        }

        if (cardsGrid) {
            cardsGrid.innerHTML = '';
            (page.cards || []).forEach((card) => {
                const el = document.createElement('div');
                el.className = 'rounded-lg border px-2 py-1.5';
                const hex = card.is_cancelled ? '#94A3B8' : (card.color_hex || '#D9532F');
                el.style.borderColor = hex;
                el.style.borderLeftWidth = '4px';
                el.style.backgroundColor = card.is_cancelled ? '#F1F5F9' : `${hex}16`;

                const headerRow = document.createElement('div');
                headerRow.className = 'flex items-center justify-between gap-1 min-w-0';

                const t = document.createElement('div');
                t.className = 'font-extrabold text-xs truncate min-w-0';
                t.style.color = card.is_cancelled ? '#475569' : '#3E2723';
                t.textContent = `${card.pin_number}. ${card.name}`;
                headerRow.appendChild(t);

                if (!card.is_cancelled && Array.isArray(card.amenity_badges) && card.amenity_badges.length > 0) {
                    const badgesWrap = document.createElement('div');
                    badgesWrap.className = 'flex items-center gap-1 shrink-0';
                    card.amenity_badges.forEach((badge) => {
                        const badgeEl = document.createElement('span');
                        badgeEl.className = 'inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-extrabold text-white leading-none whitespace-nowrap shrink-0';
                        badgeEl.style.backgroundColor = badge.color_hex || '#0F766E';
                        badgeEl.textContent = badge.label || '';
                        badgesWrap.appendChild(badgeEl);
                    });
                    headerRow.appendChild(badgesWrap);
                }

                const d = document.createElement('div');
                d.className = 'text-[11px] truncate mt-0.5';
                d.style.color = card.is_cancelled ? '#B91C1C' : '#475569';
                d.textContent = card.description || '';

                el.appendChild(headerRow);
                el.appendChild(d);
                cardsGrid.appendChild(el);
            });
        }

        if (footerLeft) footerLeft.textContent = mapMeta.subtitle || '';
        if (footerRight) {
            footerRight.textContent = [mapMeta.credit_text, mapMeta.footer_note].filter(Boolean).join(' ／ ');
        }

        applySheetWidth();
    };

    document.getElementById('preview-zoom-in')?.addEventListener('click', () => {
        zoom = Math.min(1.6, Math.round((zoom + 0.1) * 100) / 100);
        applySheetWidth();
    });
    document.getElementById('preview-zoom-out')?.addEventListener('click', () => {
        zoom = Math.max(0.6, Math.round((zoom - 0.1) * 100) / 100);
        applySheetWidth();
    });

    renderPage();
});
