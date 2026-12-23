import { renderPreviewCallouts } from './site-map-editor/shared/callout-renderer.js';
import { CAD_FONT_FAMILY, fitToScreen, loadSvgMap, updateTransform, zoomAround } from './shared/svg-map-viewport.js';
import { requestJson } from './utils/api.js';

const SVG_NS = 'http://www.w3.org/2000/svg';

function createSvgEl(tag, attrs = {}) {
    const el = document.createElementNS(SVG_NS, tag);
    Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, String(v)));
    return el;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

document.addEventListener('DOMContentLoaded', () => {
    initFilterForm();
    initCreateModal();
    initEditModal();
    initViewerModal();
});

function initFilterForm() {
    const form = document.getElementById('site-map-filter-form');
    if (!form) return;

    document.getElementById('filter-festival-edition')?.addEventListener('change', () => form.submit());
    document.getElementById('filter-map-type')?.addEventListener('change', () => form.submit());
}

function initCreateModal() {
    const modal = document.getElementById('modal-site-map-create');
    if (!modal) return;

    const openBtn = document.getElementById('btn-open-create-site-map');
    const close = () => {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };
    const open = () => {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    openBtn?.addEventListener('click', open);
    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => el.addEventListener('click', close));

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            close();
        }
    });

    if (modal.dataset.reopenOnError === '1') {
        open();
    }
}

function initEditModal() {
    const modal = document.getElementById('modal-site-map-edit');
    const form = document.getElementById('form-site-map-edit');
    if (!modal || !form) return;

    const idInput = document.getElementById('edit_site_map_id');
    const titleInput = document.getElementById('edit_site_map_title');
    const editionEl = document.getElementById('edit-site-map-edition');
    const baseMapEl = document.getElementById('edit-site-map-base-map');
    const typeEl = document.getElementById('edit-site-map-type');

    const close = () => {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    const populateFromButton = (btn, preserveInputTitle = false) => {
        form.action = btn.dataset.updateUrl || '#';
        if (idInput) idInput.value = btn.dataset.siteMapId || '';
        if (titleInput && !preserveInputTitle) {
            titleInput.value = btn.dataset.siteMapTitle || '';
        }
        if (editionEl) editionEl.textContent = btn.dataset.editionLabel || '—';
        if (baseMapEl) baseMapEl.textContent = btn.dataset.baseMapName || '—';
        if (typeEl) typeEl.textContent = btn.dataset.mapTypeLabel || '—';
    };

    const open = () => {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        titleInput?.focus();
        titleInput?.select();
    };

    document.querySelectorAll('.btn-edit-site-map').forEach((btn) => {
        btn.addEventListener('click', () => {
            populateFromButton(btn, false);
            open();
        });
    });

    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => el.addEventListener('click', close));

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            close();
        }
    });

    if (modal.dataset.reopenOnError === '1') {
        const oldId = modal.dataset.oldSiteMapId;
        const targetBtn = oldId
            ? document.querySelector(`.btn-edit-site-map[data-site-map-id="${CSS.escape(oldId)}"]`)
            : null;
        if (targetBtn) {
            populateFromButton(targetBtn, true);
        }
        open();
    }
}

function initViewerModal() {
    const modal = document.getElementById('modal-site-map-viewer');
    if (!modal) return;

    const canvasContainer = document.getElementById('viewer-canvas-container');
    const viewport = document.getElementById('viewer-viewport');
    const svgContainer = document.getElementById('viewer-svg-container');
    const loadingEl = document.getElementById('viewer-loading');
    const zoomText = document.getElementById('viewer-zoom-text');

    const titleEl = document.getElementById('viewer-modal-title');
    const typeBadgeEl = document.getElementById('viewer-type-badge');
    const editionBadgeEl = document.getElementById('viewer-edition-badge');
    const editorLinkEl = document.getElementById('viewer-editor-link');
    const pdfLinkEl = document.getElementById('viewer-pdf-download-link');
    const legendBodyEl = document.getElementById('viewer-legend-body');

    const viewerCtx = {
        dom: {
            canvasContainer,
            viewport,
            svgContainer,
            loadingEl,
            zoomText,
        },
        config: {
            svgUrl: '',
        },
        state: {
            scale: 1.0,
            x: 0,
            y: 0,
            svgWidth: 842,
            svgHeight: 1191,
        },
    };

    let isPanning = false;
    let panStartX = 0;
    let panStartY = 0;

    const closeModal = () => {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (svgContainer) svgContainer.innerHTML = '';
    };

    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => el.addEventListener('click', closeModal));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    document.getElementById('btn-viewer-zoom-out')?.addEventListener('click', () => {
        const r = canvasContainer.getBoundingClientRect();
        zoomAround(viewerCtx, 0.8, r.left + r.width / 2, r.top + r.height / 2);
    });
    document.getElementById('btn-viewer-zoom-in')?.addEventListener('click', () => {
        const r = canvasContainer.getBoundingClientRect();
        zoomAround(viewerCtx, 1.25, r.left + r.width / 2, r.top + r.height / 2);
    });
    document.getElementById('btn-viewer-zoom-100')?.addEventListener('click', () => {
        const r = canvasContainer.getBoundingClientRect();
        viewerCtx.state.scale = 1.0;
        viewerCtx.state.x = (r.width - viewerCtx.state.svgWidth) / 2;
        viewerCtx.state.y = (r.height - viewerCtx.state.svgHeight) / 2;
        updateTransform(viewerCtx);
    });
    document.getElementById('btn-viewer-zoom-fit')?.addEventListener('click', () => fitToScreen(viewerCtx));

    canvasContainer?.addEventListener(
        'wheel',
        (e) => {
            e.preventDefault();
            zoomAround(viewerCtx, e.deltaY < 0 ? 1.15 : 0.85, e.clientX, e.clientY);
        },
        { passive: false },
    );

    canvasContainer?.addEventListener('mousedown', (e) => {
        if (e.button !== 0) return;
        isPanning = true;
        panStartX = e.clientX - viewerCtx.state.x;
        panStartY = e.clientY - viewerCtx.state.y;
    });

    window.addEventListener('mousemove', (e) => {
        if (!isPanning) return;
        viewerCtx.state.x = e.clientX - panStartX;
        viewerCtx.state.y = e.clientY - panStartY;
        updateTransform(viewerCtx, false);
    });

    window.addEventListener('mouseup', () => {
        isPanning = false;
    });

    document.querySelectorAll('.btn-view-site-map').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const previewUrl = btn.dataset.previewUrl;
            if (!previewUrl) return;

            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            if (loadingEl) {
                loadingEl.style.display = 'flex';
                loadingEl.style.opacity = '1';
            }
            if (legendBodyEl) {
                legendBodyEl.innerHTML = '<div class="text-slate-400">図面データを読み込み中...</div>';
            }

            try {
                const payload = await requestJson(previewUrl, { method: 'GET' });
                const sm = payload.site_map || {};
                const base = payload.base_map || {};
                const data = payload.data || {};

                if (titleEl) titleEl.textContent = sm.title || '—';
                if (typeBadgeEl) {
                    typeBadgeEl.textContent = `${sm.map_type_icon || '🗺️'} ${sm.map_type_label || ''}`.trim();
                    typeBadgeEl.className = `px-2 py-0.5 rounded-full text-[11px] font-bold border ${sm.map_type_badge_classes || 'bg-indigo-50 text-indigo-700 border-indigo-200'}`;
                }
                if (editionBadgeEl) editionBadgeEl.textContent = sm.festival_edition_label || '—';
                if (editorLinkEl) editorLinkEl.href = sm.editor_url || '#';
                if (pdfLinkEl) pdfLinkEl.href = sm.pdf_url || '#';

                viewerCtx.config.svgUrl = base.svg_url || '';
                const vb = String(base.viewbox || '0 0 842 1191').split(/\s+/).map(Number);
                if (vb.length === 4 && vb[2] > 0 && vb[3] > 0) {
                    viewerCtx.state.svgWidth = vb[2];
                    viewerCtx.state.svgHeight = vb[3];
                }

                await loadSvgMap(viewerCtx, () => {
                    renderViewerOverlay(svgContainer.querySelector('svg'), sm.map_type, data, Number(base.scale_ratio) || 7.0866);
                    renderViewerLegend(legendBodyEl, sm.map_type, data);
                });
            } catch (err) {
                console.error(err);
                if (legendBodyEl) {
                    legendBodyEl.innerHTML = `<div class="text-red-600 font-bold">読み込みに失敗しました: ${escapeHtml(err.message || '')}</div>`;
                }
            }
        });
    });
}

function renderViewerOverlay(svg, mapType, data, scaleRatio) {
    if (!svg) return;
    let overlay = svg.querySelector('#viewer-overlay-layer');
    if (overlay) overlay.remove();
    overlay = createSvgEl('g', { id: 'viewer-overlay-layer', 'pointer-events': 'none' });
    svg.appendChild(overlay);

    if (mapType === 'booth_facility') {
        const placements = Array.isArray(data.placements) ? data.placements : [];
        const colors = {
            red: { fill: '#fef2f2', stroke: '#dc2626' },
            green: { fill: '#f0fdf4', stroke: '#16a34a' },
            black: { fill: '#f8fafc', stroke: '#0f172a' },
            cyan: { fill: '#ecfeff', stroke: '#06b6d4' },
            orange: { fill: '#fff7ed', stroke: '#f97316' },
            blue: { fill: '#eff6ff', stroke: '#2563eb' },
        };
        const resolvePreviewColor = (colorTheme) => {
            if (colorTheme && colors[colorTheme]) {
                return colors[colorTheme];
            }
            if (typeof colorTheme === 'string' && /^#[0-9a-fA-F]{6}$/.test(colorTheme)) {
                return { fill: '#ffffff', stroke: colorTheme.toLowerCase() };
            }
            return colors.black;
        };
        placements.forEach((p) => {
            const x = parseFloat(p.pos_x) || 0;
            const y = parseFloat(p.pos_y) || 0;
            const w = parseFloat(p.width) || 12;
            const h = parseFloat(p.height) || 12;
            const rot = parseInt(p.rotation, 10) || 0;
            const theme = resolvePreviewColor(p.color_theme);
            const g = createSvgEl('g');
            if (rot !== 0) {
                g.setAttribute('transform', `rotate(${rot} ${x + w / 2} ${y + h / 2})`);
            }
            if (p.has_hygiene_circle && p.show_hygiene_circle !== false) {
                const r = 20 * scaleRatio;
                g.appendChild(
                    createSvgEl('circle', {
                        cx: x + w / 2,
                        cy: y + h / 2,
                        r,
                        fill: 'rgba(14, 165, 233, 0.08)',
                        stroke: '#0284c7',
                        'stroke-width': '0.6',
                        'stroke-dasharray': '2 2',
                    }),
                );
            }
            g.appendChild(
                createSvgEl('rect', {
                    x,
                    y,
                    width: w,
                    height: h,
                    rx: '1',
                    fill: theme.fill,
                    stroke: theme.stroke,
                    'stroke-width': '0.8',
                }),
            );
            if (p.display_text) {
                const txt = createSvgEl('text', {
                    x: x + w / 2,
                    y: y + h / 2 + 1.5,
                    'text-anchor': 'middle',
                    'font-family': CAD_FONT_FAMILY,
                    'font-size': p.font_size || 4.5,
                    'font-weight': '700',
                    fill: '#0f172a',
                    stroke: '#ffffff',
                    'stroke-width': '1.2',
                    'paint-order': 'stroke fill',
                });
                txt.textContent = p.display_text;
                g.appendChild(txt);
            }
            overlay.appendChild(g);
        });
        const callouts = Array.isArray(data.callouts) ? data.callouts : [];
        if (callouts.length > 0) {
            renderPreviewCallouts(overlay, callouts);
        }
        return;
    }

    if (mapType === 'cone') {
        const cones = Array.isArray(data.cones) ? data.cones : [];
        const bars = Array.isArray(data.bars) ? data.bars : [];
        const barricades = Array.isArray(data.barricades) ? data.barricades : [];
        const callouts = Array.isArray(data.callouts) ? data.callouts : [];
        const conesById = new Map(cones.map((c) => [c.id, c]));
        const colorHex = {
            red: '#dc2626',
            yellow: '#eab308',
            blue: '#2563eb',
            green: '#16a34a',
            orange: '#f97316',
        };

        bars.forEach((b) => {
            const s = conesById.get(b.start_cone_id);
            const e = conesById.get(b.end_cone_id);
            if (!s || !e) return;
            overlay.appendChild(
                createSvgEl('line', {
                    x1: s.pos_x,
                    y1: s.pos_y,
                    x2: e.pos_x,
                    y2: e.pos_y,
                    stroke: b.bar_style === 'red_white' ? '#dc2626' : b.bar_style === 'blue_white' ? '#2563eb' : b.bar_style === 'green_white' ? '#16a34a' : '#eab308',
                    'stroke-width': '2.4',
                    'stroke-linecap': 'round',
                }),
            );
        });

        barricades.forEach((b) => {
            const x = parseFloat(b.pos_x) || 0;
            const y = parseFloat(b.pos_y) || 0;
            const w = Math.max(8, 1.2 * scaleRatio);
            const h = Math.max(3.5, 0.5 * scaleRatio);
            const rot = parseInt(b.rotation, 10) || 0;
            const g = createSvgEl('g');
            if (rot !== 0) g.setAttribute('transform', `rotate(${rot} ${x} ${y})`);
            g.appendChild(
                createSvgEl('rect', {
                    x: x - w / 2,
                    y: y - h / 2,
                    width: w,
                    height: h,
                    rx: '0.8',
                    fill: b.barricade_type === 'resin_pipe' ? '#dcfce7' : '#ffedd5',
                    stroke: b.barricade_type === 'resin_pipe' ? '#16a34a' : '#ea580c',
                    'stroke-width': '1',
                }),
            );
            overlay.appendChild(g);
        });

        cones.forEach((c) => {
            const r = Math.max(2.6, 0.2 * scaleRatio);
            const x = parseFloat(c.pos_x) || 0;
            const y = parseFloat(c.pos_y) || 0;
            overlay.appendChild(
                createSvgEl('circle', {
                    cx: x,
                    cy: y,
                    r,
                    fill: colorHex[c.color] || '#dc2626',
                    stroke: '#ffffff',
                    'stroke-width': '0.9',
                }),
            );
        });

        renderPreviewCallouts(overlay, callouts);
        return;
    }

    if (mapType === 'logistics_route') {
        const points = Array.isArray(data.points) ? data.points : [];
        const routes = Array.isArray(data.routes) ? data.routes : [];
        const callouts = Array.isArray(data.callouts) ? data.callouts : [];

        points.forEach((pt) => {
            const x = parseFloat(pt.pos_x) || 0;
            const y = parseFloat(pt.pos_y) || 0;
            const col = pt.color_hex || '#d97706';
            overlay.appendChild(createSvgEl('circle', { cx: x, cy: y, r: '4.5', fill: col, stroke: '#ffffff', 'stroke-width': '1.2' }));
            if (pt.label) {
                const t = createSvgEl('text', {
                    x,
                    y: y - 7,
                    'text-anchor': 'middle',
                    'font-family': CAD_FONT_FAMILY,
                    'font-size': '6',
                    'font-weight': '700',
                    fill: '#0f172a',
                    stroke: '#ffffff',
                    'stroke-width': '2',
                    'paint-order': 'stroke fill',
                });
                t.textContent = pt.label;
                overlay.appendChild(t);
            }
        });

        routes.forEach((route) => {
            const wps = Array.isArray(route.waypoints) ? route.waypoints : [];
            if (wps.length < 2) return;
            const col = route.color_hex || '#2563eb';
            const sw = Math.max(1.5, parseFloat(route.stroke_width) || 2.5);
            const ptsStr = wps.map((w) => `${w.x},${w.y}`).join(' ');

            overlay.appendChild(
                createSvgEl('polyline', {
                    points: ptsStr,
                    fill: 'none',
                    stroke: '#ffffff',
                    'stroke-width': String(sw + 1.8),
                    'stroke-linejoin': 'round',
                    'stroke-linecap': 'round',
                }),
            );
            const lineAttrs = {
                points: ptsStr,
                fill: 'none',
                stroke: col,
                'stroke-width': String(sw),
                'stroke-linejoin': 'round',
                'stroke-linecap': 'round',
            };
            if (route.stroke_style === 'dashed') lineAttrs['stroke-dasharray'] = '6 4';
            if (route.stroke_style === 'dotted') lineAttrs['stroke-dasharray'] = '1.8 3.2';
            overlay.appendChild(createSvgEl('polyline', lineAttrs));

            // 終端矢印ヘッド
            const prev = wps[wps.length - 2];
            const end = wps[wps.length - 1];
            const dx = end.x - prev.x;
            const dy = end.y - prev.y;
            const len = Math.hypot(dx, dy);
            if (len > 0.5) {
                const ux = dx / len;
                const uy = dy / len;
                const size = Math.max(6, sw * 2.4);
                const wing = size * 0.55;
                const bx = end.x - ux * size;
                const by = end.y - uy * size;
                overlay.appendChild(
                    createSvgEl('polygon', {
                        points: `${end.x},${end.y} ${bx - uy * wing},${by + ux * wing} ${bx + uy * wing},${by - ux * wing}`,
                        fill: col,
                        stroke: '#ffffff',
                        'stroke-width': '0.9',
                    }),
                );
            }

            const mid = wps[Math.floor(wps.length / 2)];
            const hasManual = route.label_pos_x !== null && route.label_pos_x !== undefined && route.label_pos_y !== null && route.label_pos_y !== undefined;
            const badgeX = hasManual ? parseFloat(route.label_pos_x) : parseFloat(mid.x) || 0;
            const badgeY = hasManual ? parseFloat(route.label_pos_y) : parseFloat(mid.y) || 0;

            if (hasManual) {
                overlay.appendChild(
                    createSvgEl('line', {
                        x1: mid.x,
                        y1: mid.y,
                        x2: badgeX,
                        y2: badgeY,
                        stroke: col,
                        'stroke-width': '0.7',
                        'stroke-dasharray': '2 2',
                        opacity: '0.65',
                    }),
                );
            }

            overlay.appendChild(createSvgEl('circle', { cx: badgeX, cy: badgeY, r: '6', fill: col, stroke: '#ffffff', 'stroke-width': '1.2' }));
            const num = createSvgEl('text', {
                x: badgeX,
                y: badgeY + 2.2,
                'text-anchor': 'middle',
                'font-family': CAD_FONT_FAMILY,
                'font-size': '6.5',
                'font-weight': '700',
                fill: '#ffffff',
            });
            num.textContent = String(route.step_number || '');
            overlay.appendChild(num);

            const timeStr = [route.start_time, route.end_time].filter(Boolean).join('-');
            const opTag = route.operator_label ? ` [${route.operator_label}]` : '';
            const label = `${route.day_phase_short_label || ''} ${timeStr} ${route.title || ''}${opTag}`.replace(/\s+/g, ' ').trim();
            if (label) {
                const lt = createSvgEl('text', {
                    x: badgeX,
                    y: badgeY - 8.5,
                    'text-anchor': 'middle',
                    'font-family': CAD_FONT_FAMILY,
                    'font-size': '5.2',
                    'font-weight': '700',
                    fill: '#0f172a',
                    stroke: '#ffffff',
                    'stroke-width': '2',
                    'stroke-linejoin': 'round',
                    'paint-order': 'stroke fill',
                });
                lt.textContent = label;
                overlay.appendChild(lt);
            }
            if (Array.isArray(route.equipments) && route.equipments.length > 0) {
                const eqStr = route.equipments.slice(0, 2).map((eq) => `${eq.equipment_name}×${eq.quantity}`).join(' / ');
                const suffix = route.equipments.length > 2 ? ` 他${route.equipments.length - 2}件` : '';
                const et = createSvgEl('text', {
                    x: badgeX,
                    y: badgeY + 12.5,
                    'text-anchor': 'middle',
                    'font-family': CAD_FONT_FAMILY,
                    'font-size': '4.6',
                    'font-weight': '700',
                    fill: '#312e81',
                    stroke: '#ffffff',
                    'stroke-width': '2',
                    'stroke-linejoin': 'round',
                    'paint-order': 'stroke fill',
                });
                et.textContent = `📦 ${eqStr}${suffix}`;
                overlay.appendChild(et);
            }
        });

        renderPreviewCallouts(overlay, callouts);
    }
}

function renderViewerLegend(container, mapType, data) {
    if (!container) return;
    const sum = data.summary || {};

    if (mapType === 'booth_facility') {
        const calloutsRow =
            (sum.callouts_count ?? 0) > 0
                ? `<div class="flex justify-between"><span>💬 吹き出し・メモ</span><span class="font-bold font-mono">${sum.callouts_count}件</span></div>`
                : '';
        container.innerHTML = `
            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <div class="flex justify-between"><span>合計配置数</span><span class="font-bold font-mono">${sum.total_placements ?? 0}件</span></div>
                <div class="flex justify-between"><span>🎪 ブース</span><span class="font-bold font-mono">${sum.booth_count ?? 0}件</span></div>
                <div class="flex justify-between"><span>🛠️ 設備・拠点</span><span class="font-bold font-mono">${sum.facility_count ?? 0}件</span></div>
                <div class="flex justify-between"><span>💧 給水設備</span><span class="font-bold font-mono">${sum.water_supply_count ?? 0}件</span></div>
                ${calloutsRow}
            </div>
        `;
        return;
    }

    if (mapType === 'cone') {
        container.innerHTML = `
            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <div class="flex justify-between"><span>🔺 カラーコーン</span><span class="font-bold font-mono">${sum.cones_count ?? 0}個</span></div>
                <div class="flex justify-between"><span>⚖️ ウェイト</span><span class="font-bold font-mono">${sum.weights_count ?? 0}個</span></div>
                <div class="flex justify-between"><span>➖ コーンバー</span><span class="font-bold font-mono">${sum.bars_count ?? 0}本</span></div>
                <div class="flex justify-between"><span>🟧 A型バリケード</span><span class="font-bold font-mono">${sum.barricades_type_a_count ?? 0}台</span></div>
                <div class="flex justify-between"><span>🟩 樹脂製バリケード</span><span class="font-bold font-mono">${sum.barricades_resin_pipe_count ?? 0}台</span></div>
                <div class="flex justify-between"><span>💬 吹き出し</span><span class="font-bold font-mono">${sum.callouts_count ?? 0}件</span></div>
            </div>
        `;
        return;
    }

    if (mapType === 'logistics_route') {
        const routes = Array.isArray(data.routes) ? data.routes : [];
        const routeItemsHtml = routes
            .map((r) => {
                const eqList = (r.equipments || [])
                    .map((eq) => `${escapeHtml(eq.equipment_name)} ×${eq.quantity}${escapeHtml(eq.equipment_unit || '')}`)
                    .join('、');
                const timeStr = [r.start_time, r.end_time].filter(Boolean).join('-');
                const opTag = r.operator_label ? ` [${escapeHtml(r.operator_label)}]` : '';
                const ftLine = r.from_point_label || r.to_point_label
                    ? `<div class="text-[10px] text-slate-600">📍 ${escapeHtml(r.from_point_label || '（始点）')} → ${escapeHtml(r.to_point_label || '（終点）')}</div>`
                    : '';
                return `
                    <div class="p-2 bg-white border border-slate-200 rounded-lg space-y-1">
                        <div class="flex items-center space-x-1.5 font-bold text-slate-800">
                            <span class="viewer-step-badge inline-flex items-center justify-center w-5 h-5 rounded-full text-white text-[10px] font-mono shrink-0" data-color-hex="${escapeHtml(r.color_hex || '#2563eb')}">${escapeHtml(String(r.step_number || ''))}</span>
                            <span class="truncate">${escapeHtml(r.title || '')}</span>
                        </div>
                        <div class="text-[10px] text-slate-500">${escapeHtml(r.day_phase_short_label || '')} ${escapeHtml(timeStr)} / ${escapeHtml(r.direction_short_label || '')}${opTag}</div>
                        ${ftLine}
                        ${eqList ? `<div class="text-[10px] text-indigo-700 font-bold">📦 ${eqList}</div>` : ''}
                    </div>
                `;
            })
            .join('');

        container.innerHTML = `
            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <div class="flex justify-between"><span>🛣️ 登録経路数</span><span class="font-bold font-mono">${sum.routes_count ?? 0}本</span></div>
                <div class="flex justify-between"><span>📍 拠点ポイント</span><span class="font-bold font-mono">${sum.points_count ?? 0}箇所</span></div>
                <div class="flex justify-between"><span>💬 吹き出し</span><span class="font-bold font-mono">${sum.callouts_count ?? 0}件</span></div>
                <div class="flex justify-between"><span>📦 割当機材明細</span><span class="font-bold font-mono">${sum.assigned_equipment_lines_count ?? 0}件</span></div>
            </div>
            <div class="space-y-1.5">${routeItemsHtml || '<p class="text-slate-400">登録された経路はありません。</p>'}</div>
        `;
        container.querySelectorAll('.viewer-step-badge').forEach((el) => {
            if (el.dataset.colorHex) {
                el.style.backgroundColor = el.dataset.colorHex;
            }
        });
    }
}
