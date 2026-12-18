import {
    bindZoomButtons,
    finishCanvasPan,
    getSvgCoords,
    isInteractiveControlTarget,
    moveCanvasPan,
    showEditorToast,
    startCanvasPan,
    updateExportPdfHref,
    updateModeBanner,
    zoomAround,
} from '../../core/shell.js';

export function createLogisticsInteractions(ctx, deps) {
    function updateModeUi() {
        const mode = ctx.state.toolMode;
        ctx.dom.modeButtons.forEach((btn) => {
            const active = btn.dataset.mode === mode;
            btn.className = active
                ? 'logistics-mode-btn px-2 py-1 rounded-md font-bold bg-indigo-600 text-white transition cursor-pointer'
                : 'logistics-mode-btn px-2 py-1 rounded-md font-bold text-slate-700 hover:bg-slate-200 transition cursor-pointer';
        });

        const isDrawing = mode === 'draw_route';
        ctx.dom.btnFinishRoute?.classList.toggle('hidden', !isDrawing || ctx.state.drawingWaypoints.length < 2);
        ctx.dom.btnCancelRoute?.classList.toggle('hidden', !isDrawing);

        const bannerMsg =
            mode === 'draw_route'
                ? ctx.state.drawingWaypoints.length >= 2
                    ? '〰️ 経路描画モード: クリックで頂点追加 / ダブルクリックまたは「✓ 経路を確定」で確定 (Escで中止)'
                    : '〰️ 経路描画モード: 地図上を連続クリックして経路を描画します (Escで中止)'
                : mode === 'append_vertex'
                  ? '➕ 頂点追加モード: 追加したい地点をクリックしてください (Escで中止)'
                  : mode === 'place_point'
                    ? '📍 ポイント配置モード: 拠点ポイントを配置する位置をクリックしてください (Escで中止)'
                    : mode === 'place_callout'
                      ? '💬 吹き出し配置モード: 指し示したい地点をクリックしてください (Escで中止)'
                      : mode === 'place_note'
                        ? '📝 独立メモ配置モード: メモを配置したい場所をクリックしてください (Escで中止)'
                        : '';
        updateModeBanner(ctx, bannerMsg);

        const { canvasContainer } = ctx.dom;
        if (canvasContainer) {
            if (ctx.state.isPanning) {
                canvasContainer.style.cursor = 'grabbing';
            } else if (ctx.state.spacePressed || mode === 'select') {
                canvasContainer.style.cursor = 'grab';
            } else {
                canvasContainer.style.cursor = 'crosshair';
            }
        }
    }

    function setToolMode(mode) {
        if (mode !== 'draw_route') {
            ctx.state.drawingWaypoints = [];
            deps.renderer.renderDraftOverlay();
        }
        ctx.state.toolMode = mode;
        updateModeUi();
    }

    async function finishDrawingRoute() {
        const wps = ctx.state.drawingWaypoints || [];
        if (wps.length < 2) {
            showEditorToast(ctx, '経路確定には2点以上クリックしてください');
            return;
        }
        const nextNum = (ctx.state.routes.reduce((m, r) => Math.max(m, Number(r.step_number || 0)), 0) || 0) + 1;
        ctx.state.drawingWaypoints = [];
        setToolMode('select');

        await deps.api.createRoute({
            day_phase: ctx.state.activePhaseFilter && ctx.state.activePhaseFilter !== 'all' ? ctx.state.activePhaseFilter : 'pre_day',
            direction: 'inbound',
            title: `搬入・搬出経路 #${nextNum}`,
            color_hex: '#2563eb',
            stroke_style: 'solid',
            stroke_width: 2.5,
            waypoints: wps,
        });
    }

    function syncPdfHref() {
        updateExportPdfHref(ctx, {
            show_booths: ctx.state.showBooths ? '1' : '0',
        });
    }

    function onRouteMouseDown(e, route) {
        if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
        e.stopPropagation();
        deps.inspector.setSelection('route', route.id);
    }

    function onVertexMouseDown(e, route, vertexIdx) {
        if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
        ctx.state.dragState = {
            kind: 'vertex',
            route,
            vertexIdx,
        };
    }

    function onVertexDblClick(_e, route, vertexIdx) {
        if (!Array.isArray(route.waypoints) || route.waypoints.length <= 2) {
            showEditorToast(ctx, '経路には最低2つの頂点が必要です');
            return;
        }
        const nextWaypoints = route.waypoints.filter((_, i) => i !== vertexIdx);
        deps.api.updateRoute(route, { waypoints: nextWaypoints });
    }

    function onSegmentInsertVertex(e, route, segIdx) {
        const sc = getSvgCoords(ctx, e.clientX, e.clientY);
        const nextWaypoints = [...route.waypoints];
        nextWaypoints.splice(segIdx + 1, 0, {
            x: Math.round(sc.x * 100) / 100,
            y: Math.round(sc.y * 100) / 100,
        });
        deps.api.updateRoute(route, { waypoints: nextWaypoints });
    }

    function onPointMouseDown(e, point) {
        if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
        e.stopPropagation();
        deps.inspector.setSelection('point', point.id);
        const sc = getSvgCoords(ctx, e.clientX, e.clientY);
        ctx.state.dragState = {
            kind: 'point',
            point,
            offsetX: sc.x - parseFloat(point.pos_x),
            offsetY: sc.y - parseFloat(point.pos_y),
        };
    }

    function onCalloutMouseDown(e, callout) {
        if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
        e.stopPropagation();
        deps.inspector.setSelection('callout', callout.id);
        const sc = getSvgCoords(ctx, e.clientX, e.clientY);
        ctx.state.dragState = {
            kind: 'callout_box',
            callout,
            offsetX: sc.x - parseFloat(callout.box_x),
            offsetY: sc.y - parseFloat(callout.box_y),
        };
    }

    function onCalloutAnchorMouseDown(e, callout) {
        if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
        e.stopPropagation();
        deps.inspector.setSelection('callout', callout.id);
        ctx.state.dragState = {
            kind: 'callout_anchor',
            callout,
        };
    }

    function onCalloutResizeMouseDown(e, callout) {
        if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
        e.stopPropagation();
        deps.inspector.setSelection('callout', callout.id);
        const sc = getSvgCoords(ctx, e.clientX, e.clientY);
        ctx.state.dragState = {
            kind: 'callout_resize',
            callout,
            startX: sc.x,
            startY: sc.y,
            origW: Math.max(20, parseFloat(callout.box_width) || 80),
            origH: Math.max(12, parseFloat(callout.box_height) || 28),
        };
    }

    function bindEvents() {
        const bannerMsg =
            mode === 'draw_route'
                ? ctx.state.drawingWaypoints.length >= 2
                    ? '〰️ 経路描画モード: クリックで頂点追加 / ダブルクリックまたは「✓ 経路を確定」で確定 (Escで中止)'
                    : '〰️ 経路描画モード: 地図上を連続クリックして経路を描画します (Escで中止)'
                : mode === 'append_vertex'
                  ? '➕ 頂点追加モード: 追加したい地点をクリックしてください (Escで中止)'
                  : mode === 'place_point'
                    ? '📍 ポイント配置モード: 拠点ポイントを配置する位置をクリックしてください (Escで中止)'
                    : mode === 'place_callout'
                      ? '💬 吹き出し配置モード: 指し示したい地点をクリックしてください (Escで中止)'
                      : mode === 'place_note'
                        ? '📝 独立メモ配置モード: メモを配置したい場所をクリックしてください (Escで中止)'
                        : '';
        updateModeBanner(ctx, bannerMsg);

        const { canvasContainer } = ctx.dom;
        const { state } = ctx;

        bindZoomButtons(ctx);
        syncPdfHref();

        canvasContainer.addEventListener('mousedown', async (e) => {
            if (e.button !== 0 || isInteractiveControlTarget(e.target)) return;

            if (state.spacePressed) {
                startCanvasPan(ctx, e, true);
                updateModeUi();
                return;
            }

            const sc = getSvgCoords(ctx, e.clientX, e.clientY);
            const pt = { x: Math.round(sc.x * 100) / 100, y: Math.round(sc.y * 100) / 100 };

            if (state.toolMode === 'draw_route') {
                state.drawingWaypoints.push(pt);
                deps.renderer.renderDraftOverlay();
                updateModeUi();
                return;
            }

            if (state.toolMode === 'append_vertex' && state.selected?.kind === 'route') {
                const r = deps.inspector.findRoute(state.selected.id);
                if (r) {
                    const nextWaypoints = [...(r.waypoints || []), pt];
                    setToolMode('select');
                    await deps.api.updateRoute(r, { waypoints: nextWaypoints });
                }
                return;
            }

            if (state.toolMode === 'place_point') {
                setToolMode('select');
                await deps.api.createPoint({
                    point_type: state.pendingPointType || 'warehouse',
                    label: state.pendingPointLabel || '拠点ポイント',
                    color_hex: state.pendingPointColor || '#d97706',
                    pos_x: pt.x,
                    pos_y: pt.y,
                });
                return;
            }

            if (state.toolMode === 'place_callout' || state.toolMode === 'place_note') {
                const isNote = state.toolMode === 'place_note';
                const bw = 80;
                const bh = 28;
                const boxX = isNote ? Math.round((pt.x - bw / 2) * 100) / 100 : Math.round((pt.x + 14) * 100) / 100;
                const boxY = isNote ? Math.round((pt.y - bh / 2) * 100) / 100 : Math.round((pt.y - 30) * 100) / 100;
                setToolMode('select');
                const created = await deps.api.createCallout({
                    show_leader: !isNote,
                    anchor_x: isNote ? boxX : pt.x,
                    anchor_y: isNote ? boxY : pt.y,
                    box_x: boxX,
                    box_y: boxY,
                    box_width: bw,
                    box_height: bh,
                    title: isNote ? 'メモ' : '搬入・搬出注記',
                    body: isNote ? 'メモ本文を入力' : 'ここに注意事項を入力',
                    color_theme: isNote ? 'slate' : 'blue',
                });
                if (created) deps.inspector.openInlineCalloutEditor(created);
                return;
            }

            startCanvasPan(ctx, e, false);
            updateModeUi();
        });

        canvasContainer.addEventListener('dblclick', async (e) => {
            if (state.toolMode === 'draw_route' && state.drawingWaypoints.length >= 2) {
                e.preventDefault();
                await finishDrawingRoute();
            }
        });

        canvasContainer.addEventListener(
            'wheel',
            (e) => {
                e.preventDefault();
                zoomAround(ctx, e.deltaY < 0 ? 1.15 : 0.85, e.clientX, e.clientY);
            },
            { passive: false },
        );

        window.addEventListener('mousemove', (e) => {
            if (state.isPanning) {
                moveCanvasPan(ctx, e);
                return;
            }

            if (state.toolMode === 'draw_route' && state.drawingWaypoints.length > 0) {
                const sc = getSvgCoords(ctx, e.clientX, e.clientY);
                deps.renderer.renderDraftOverlay({ x: Math.round(sc.x * 100) / 100, y: Math.round(sc.y * 100) / 100 });
                return;
            }

            const drag = state.dragState;
            if (!drag) return;
            const sc = getSvgCoords(ctx, e.clientX, e.clientY);

            if (drag.kind === 'vertex') {
                drag.route.waypoints[drag.vertexIdx] = {
                    x: Math.round(sc.x * 100) / 100,
                    y: Math.round(sc.y * 100) / 100,
                };
                if (drag.vertexIdx === 0) {
                    state.callouts.forEach((c) => {
                        if (c.target_route_id === drag.route.id && c.show_leader !== false) {
                            c.anchor_x = drag.route.waypoints[0].x;
                            c.anchor_y = drag.route.waypoints[0].y;
                        }
                    });
                }
                drag.moved = true;
                deps.renderer.renderAll();
            } else if (drag.kind === 'point') {
                drag.point.pos_x = Math.round((sc.x - drag.offsetX) * 100) / 100;
                drag.point.pos_y = Math.round((sc.y - drag.offsetY) * 100) / 100;
                state.callouts.forEach((c) => {
                    if (c.target_point_id === drag.point.id && c.show_leader !== false) {
                        c.anchor_x = drag.point.pos_x;
                        c.anchor_y = drag.point.pos_y;
                    }
                });
                drag.moved = true;
                deps.renderer.renderAll();
            } else if (drag.kind === 'callout_box') {
                drag.callout.box_x = Math.round((sc.x - drag.offsetX) * 100) / 100;
                drag.callout.box_y = Math.round((sc.y - drag.offsetY) * 100) / 100;
                if (drag.callout.show_leader === false) {
                    drag.callout.anchor_x = drag.callout.box_x;
                    drag.callout.anchor_y = drag.callout.box_y;
                }
                drag.moved = true;
                deps.renderer.renderAll();
            } else if (drag.kind === 'callout_anchor') {
                drag.callout.anchor_x = Math.round(sc.x * 100) / 100;
                drag.callout.anchor_y = Math.round(sc.y * 100) / 100;
                drag.moved = true;
                deps.renderer.renderAll();
            } else if (drag.kind === 'callout_resize') {
                drag.callout.box_width = Math.round(Math.max(24, drag.origW + (sc.x - drag.startX)) * 100) / 100;
                drag.callout.box_height = Math.round(Math.max(14, drag.origH + (sc.y - drag.startY)) * 100) / 100;
                drag.moved = true;
                deps.renderer.renderAll();
            }
        });

        window.addEventListener('mouseup', async () => {
            if (state.isPanning) {
                const { wasDragged, wasSpacePan } = finishCanvasPan(ctx);
                updateModeUi();
                if (!wasDragged && !wasSpacePan) {
                    deps.inspector.setSelection(null, null);
                }
                return;
            }

            const drag = state.dragState;
            state.dragState = null;
            if (!drag || !drag.moved) return;

            if (drag.kind === 'vertex') {
                await deps.api.updateRoute(drag.route, { waypoints: drag.route.waypoints });
            } else if (drag.kind === 'point') {
                await deps.api.updatePoint(drag.point, { pos_x: drag.point.pos_x, pos_y: drag.point.pos_y });
            } else if (drag.kind === 'callout_box') {
                await deps.api.updateCallout(drag.callout, {
                    box_x: drag.callout.box_x,
                    box_y: drag.callout.box_y,
                    anchor_x: drag.callout.anchor_x,
                    anchor_y: drag.callout.anchor_y,
                });
            } else if (drag.kind === 'callout_anchor') {
                await deps.api.updateCallout(drag.callout, {
                    anchor_x: drag.callout.anchor_x,
                    anchor_y: drag.callout.anchor_y,
                    target_route_id: null,
                    target_point_id: null,
                });
            } else if (drag.kind === 'callout_resize') {
                await deps.api.updateCallout(drag.callout, {
                    box_width: drag.callout.box_width,
                    box_height: drag.callout.box_height,
                });
            }
        });

        window.addEventListener('keydown', (e) => {
            const tag = document.activeElement?.tagName?.toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select') return;

            if (e.code === 'Space' && !state.spacePressed) {
                e.preventDefault();
                state.spacePressed = true;
                updateModeUi();
            } else if (e.key === 'v' || e.key === 'V') {
                setToolMode('select');
            } else if (e.key === 'r' || e.key === 'R') {
                setToolMode('draw_route');
            } else if (e.key === 'p' || e.key === 'P') {
                setToolMode('place_point');
            } else if (e.key === 'n' || e.key === 'N') {
                setToolMode('place_callout');
            } else if (e.key === 'm' || e.key === 'M') {
                setToolMode('place_note');
            } else if (e.key === 'Enter' && state.toolMode === 'draw_route') {
                e.preventDefault();
                finishDrawingRoute();
            } else if (e.key === 'Escape') {
                setToolMode('select');
            } else if ((e.key === 'Delete' || e.key === 'Backspace') && state.selected) {
                e.preventDefault();
                deps.api.deleteSelected();
            }
        });

        window.addEventListener('keyup', (e) => {
            if (e.code === 'Space') {
                state.spacePressed = false;
                updateModeUi();
            }
        });

        window.addEventListener('blur', () => {
            if (state.spacePressed) {
                state.spacePressed = false;
                updateModeUi();
            }
        });

        // ツールバー・左ペインボタン
        ctx.dom.modeButtons.forEach((btn) => {
            btn.addEventListener('click', () => setToolMode(btn.dataset.mode));
        });
        ctx.dom.btnAddRoute?.addEventListener('click', () => setToolMode('draw_route'));
        ctx.dom.btnFinishRoute?.addEventListener('click', finishDrawingRoute);
        ctx.dom.btnCancelRoute?.addEventListener('click', () => setToolMode('select'));
        ctx.dom.btnDeleteSelected?.addEventListener('click', deps.api.deleteSelected);
        ctx.dom.btnClearAll?.addEventListener('click', deps.api.clearAll);
        ctx.dom.btnRouteAppendVertex?.addEventListener('click', () => setToolMode('append_vertex'));

        ctx.dom.btnToggleBooths?.addEventListener('click', () => {
            state.showBooths = !state.showBooths;
            ctx.dom.btnToggleBooths.textContent = state.showBooths ? '🎪 ブース参考 ON' : '🎪 ブース参考 OFF';
            ctx.dom.btnToggleBooths.className = state.showBooths
                ? 'px-2.5 py-1 bg-amber-600 text-white border border-amber-600 rounded-lg font-bold shadow-2xs transition cursor-pointer'
                : 'px-2.5 py-1 bg-white text-slate-600 border border-slate-300 rounded-lg font-bold shadow-2xs transition cursor-pointer';
            syncPdfHref();
            deps.renderer.renderAll();
        });

        ctx.dom.btnToggleEqBadges?.addEventListener('click', () => {
            state.showEqBadges = !state.showEqBadges;
            ctx.dom.btnToggleEqBadges.textContent = state.showEqBadges ? '📦 機材バッジ ON' : '📦 機材バッジ OFF';
            ctx.dom.btnToggleEqBadges.className = state.showEqBadges
                ? 'px-2.5 py-1 bg-indigo-600 text-white border border-indigo-600 rounded-lg font-bold shadow-2xs transition cursor-pointer'
                : 'px-2.5 py-1 bg-white text-slate-600 border border-slate-300 rounded-lg font-bold shadow-2xs transition cursor-pointer';
            deps.renderer.renderAll();
        });

        // 左ペインタブ切替
        ctx.dom.leftTabBtns?.forEach((btn) => {
            btn.addEventListener('click', () => {
                const tab = btn.dataset.tab;
                ctx.dom.leftTabBtns.forEach((b) => {
                    const active = b.dataset.tab === tab;
                    b.className = active
                        ? 'logistics-left-tab-btn py-1 rounded-md bg-white text-indigo-700 shadow-2xs cursor-pointer transition'
                        : 'logistics-left-tab-btn py-1 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer transition';
                });
                ctx.dom.tabPanelRoutes?.classList.toggle('hidden', tab !== 'routes');
                ctx.dom.tabPanelRoutes?.classList.toggle('flex', tab === 'routes');
                ctx.dom.tabPanelPoints?.classList.toggle('hidden', tab !== 'points');
                ctx.dom.tabPanelPoints?.classList.toggle('flex', tab === 'points');
                ctx.dom.tabPanelCallouts?.classList.toggle('hidden', tab !== 'callouts');
                ctx.dom.tabPanelCallouts?.classList.toggle('flex', tab === 'callouts');
            });
        });

        // 日程フェーズチップ絞り込み
        ctx.dom.phaseFilterChips?.forEach((chip) => {
            chip.addEventListener('click', () => {
                state.activePhaseFilter = chip.dataset.phaseFilter || 'all';
                ctx.dom.phaseFilterChips.forEach((c) => {
                    const active = (c.dataset.phaseFilter || 'all') === state.activePhaseFilter;
                    c.className = active
                        ? 'logistics-phase-chip px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-600 text-white border border-indigo-600 cursor-pointer transition'
                        : 'logistics-phase-chip px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-slate-600 border border-slate-300 hover:bg-slate-100 cursor-pointer transition';
                });
                deps.inspector.syncLeftLists();
                deps.renderer.renderAll();
            });
        });

        // 拠点ポイントパレット D&D / クリック
        ctx.dom.pointPaletteItems?.forEach((item) => {
            item.addEventListener('dragstart', (e) => {
                e.dataTransfer.setData(
                    'application/json',
                    JSON.stringify({
                        kind: 'logistics_point',
                        point_type: item.dataset.pointType || 'warehouse',
                        label: item.dataset.defaultLabel || '拠点',
                        color_hex: item.dataset.colorHex || '#d97706',
                    }),
                );
                e.dataTransfer.effectAllowed = 'copy';
            });
            item.addEventListener('click', () => {
                state.pendingPointType = item.dataset.pointType || 'warehouse';
                state.pendingPointLabel = item.dataset.defaultLabel || '拠点';
                state.pendingPointColor = item.dataset.colorHex || '#d97706';
                setToolMode('place_point');
            });
        });

        canvasContainer.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'copy';
        });

        canvasContainer.addEventListener('drop', async (e) => {
            e.preventDefault();
            const raw = e.dataTransfer.getData('application/json');
            if (!raw) return;
            let data;
            try {
                data = JSON.parse(raw);
            } catch {
                return;
            }
            if (data.kind !== 'logistics_point') return;
            const sc = getSvgCoords(ctx, e.clientX, e.clientY);
            await deps.api.createPoint({
                point_type: data.point_type || 'warehouse',
                label: data.label || '拠点ポイント',
                color_hex: data.color_hex || '#d97706',
                pos_x: Math.round(sc.x * 100) / 100,
                pos_y: Math.round(sc.y * 100) / 100,
            });
        });

        updateModeUi();
    }

    return {
        bindEvents,
        onRouteMouseDown,
        onVertexMouseDown,
        onVertexDblClick,
        onSegmentInsertVertex,
        onPointMouseDown,
        onCalloutMouseDown,
        onCalloutAnchorMouseDown,
        onCalloutResizeMouseDown,
    };
}
