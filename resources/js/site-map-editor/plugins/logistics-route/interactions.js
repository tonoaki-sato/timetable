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
import { findSnapPoint, resolveDraftPoint } from './snap.js';

export function createLogisticsInteractions(ctx, deps) {
    function syncPdfHref() {
        const params = {
            show_booths: ctx.state.showBooths ? '1' : '0',
            show_eq_badges: ctx.state.showEqBadges ? '1' : '0',
        };
        if (ctx.state.pdfScope === 'filtered' && ctx.state.activePhaseFilter && ctx.state.activePhaseFilter !== 'all') {
            params.phase = ctx.state.activePhaseFilter;
        }
        updateExportPdfHref(ctx, params);
    }

    function updateModeUi() {
        const mode = ctx.state.toolMode;
        ctx.dom.modeButtons.forEach((btn) => {
            const active = btn.dataset.mode === mode;
            btn.className = active
                ? 'logistics-mode-btn px-2 py-1 rounded-md font-bold bg-indigo-600 text-white transition cursor-pointer'
                : 'logistics-mode-btn px-2 py-1 rounded-md font-bold text-slate-700 hover:bg-slate-200 transition cursor-pointer';
        });

        const isDrawing = mode === 'draw_route';
        ctx.dom.btnUndoVertex?.classList.toggle('hidden', !isDrawing || ctx.state.drawingWaypoints.length === 0);
        ctx.dom.btnFinishRoute?.classList.toggle('hidden', !isDrawing || ctx.state.drawingWaypoints.length < 2);
        ctx.dom.btnCancelRoute?.classList.toggle('hidden', !isDrawing);

        const bannerMsg =
            mode === 'draw_route'
                ? ctx.state.drawingWaypoints.length >= 2
                    ? '〰️ 経路描画: クリックで頂点追加 / Shiftで45°・90° / Backspaceで1点戻す / ダブルクリック or Enterで確定'
                    : '〰️ 経路描画: 始点（拠点へ近づけると自動吸着）をクリックしてください (Escで中止)'
                : mode === 'append_vertex'
                  ? '➕ 頂点追加モード: 追加したい地点をクリックしてください (Escで中止)'
                  : mode === 'place_point'
                    ? `📍 ポイント配置: 「${ctx.state.pendingPointLabel || '拠点'}」を配置する位置をクリックしてください (Escで中止)`
                    : mode === 'place_callout'
                      ? '💬 吹き出し配置: 指し示したい地点をクリックしてください (Escで中止)'
                      : mode === 'place_note'
                        ? '📝 独立メモ配置: メモを配置したい場所をクリックしてください (Escで中止)'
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
            ctx.state.draftFromPointId = null;
            ctx.state.draftToPointId = null;
            deps.renderer.renderDraftOverlay();
        }
        if (mode !== 'place_callout' && mode !== 'place_note') {
            ctx.state.pendingCalloutTemplate = null;
        }
        ctx.state.toolMode = mode;
        updateModeUi();
    }

    function undoLastDraftVertex() {
        if (ctx.state.toolMode !== 'draw_route' || ctx.state.drawingWaypoints.length === 0) return;
        ctx.state.drawingWaypoints.pop();
        if (ctx.state.drawingWaypoints.length === 0) {
            ctx.state.draftFromPointId = null;
        }
        ctx.state.draftToPointId = null;
        deps.renderer.renderDraftOverlay();
        updateModeUi();
    }

    async function finishDrawingRoute() {
        const wps = ctx.state.drawingWaypoints || [];
        if (wps.length < 2) {
            showEditorToast(ctx, '経路確定には2点以上クリックしてください');
            return;
        }
        const fromId = ctx.state.draftFromPointId || null;
        const toId = ctx.state.draftToPointId && ctx.state.draftToPointId !== fromId ? ctx.state.draftToPointId : null;
        const fromPt = fromId ? deps.inspector.findPoint(fromId) : null;
        const toPt = toId ? deps.inspector.findPoint(toId) : null;
        const nextNum = (ctx.state.routes.reduce((m, r) => Math.max(m, Number(r.step_number || 0)), 0) || 0) + 1;
        const autoTitle = fromPt && toPt ? `${fromPt.label}→${toPt.label}` : `搬入・搬出経路 #${nextNum}`;

        ctx.state.drawingWaypoints = [];
        ctx.state.draftFromPointId = null;
        ctx.state.draftToPointId = null;
        setToolMode('select');

        await deps.api.createRoute({
            day_phase: ctx.state.activePhaseFilter && ctx.state.activePhaseFilter !== 'all' ? ctx.state.activePhaseFilter : 'day1_morning',
            direction: 'carry_in',
            title: autoTitle.slice(0, 100),
            from_point_id: fromId,
            to_point_id: toId,
            color_hex: '#2563eb',
            stroke_style: 'solid',
            stroke_width: 2.5,
            waypoints: wps,
        });
    }

    function showTooltip(e, lines) {
        const el = ctx.dom.hoverTooltip;
        if (!el || !lines.length) return;
        const rect = ctx.dom.canvasContainer?.getBoundingClientRect();
        if (!rect) return;
        el.replaceChildren();
        lines.forEach((line, idx) => {
            const div = document.createElement('div');
            div.className = idx === 0 ? 'font-bold text-white' : 'text-slate-200 text-[10px] mt-0.5';
            div.textContent = line;
            el.appendChild(div);
        });
        el.classList.remove('hidden');
        const left = Math.min(rect.width - 230, Math.max(8, e.clientX - rect.left + 12));
        const top = Math.min(rect.height - 90, Math.max(8, e.clientY - rect.top + 12));
        el.style.left = `${left}px`;
        el.style.top = `${top}px`;
    }

    function hideTooltip() {
        ctx.dom.hoverTooltip?.classList.add('hidden');
    }

    function onRouteHover(e, route) {
        if (ctx.state.dragState || ctx.state.isPanning || ctx.state.toolMode !== 'select') {
            hideTooltip();
            return;
        }
        const timeRange = [route.start_time, route.end_time].filter(Boolean).join('-');
        const lines = [`#${route.step_number} ${route.title}`];
        lines.push(`${route.day_phase_short_label || ''} ${timeRange} / ${route.direction_short_label || ''}${route.operator_label ? ` [${route.operator_label}]` : ''}`.trim());
        if (route.from_point_label || route.to_point_label) {
            lines.push(`発着: ${route.from_point_label || '—'} → ${route.to_point_label || '—'}`);
        }
        if (route.equipments?.length) {
            lines.push(`機材: ${route.equipments.slice(0, 3).map((eq) => `${eq.equipment_name}×${eq.quantity}`).join(', ')}${route.equipments.length > 3 ? ` 他${route.equipments.length - 3}件` : ''}`);
        }
        if (route.notes) {
            lines.push(`注意: ${route.notes}`);
        }
        showTooltip(e, lines);
    }

    function onPointHover(e, point) {
        if (ctx.state.dragState || ctx.state.isPanning || ctx.state.toolMode !== 'select') {
            hideTooltip();
            return;
        }
        const lines = [`${point.point_type_icon || '📍'} ${point.label}`];
        lines.push(`種別: ${point.point_type_label || ''}`);
        if (point.notes) {
            lines.push(point.notes);
        }
        showTooltip(e, lines);
    }

    function onRouteMouseDown(e, route) {
        if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
        e.stopPropagation();
        deps.inspector.setSelection('route', route.id);
    }

    function onRouteLabelMouseDown(e, route) {
        if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
        deps.inspector.setSelection('route', route.id);
        const sc = getSvgCoords(ctx, e.clientX, e.clientY);
        const wps = Array.isArray(route.waypoints) ? route.waypoints : [];
        const mid = wps[Math.floor(wps.length / 2)] || { x: sc.x, y: sc.y };
        const baseX = route.label_pos_x !== null && route.label_pos_x !== undefined ? parseFloat(route.label_pos_x) : parseFloat(mid.x);
        const baseY = route.label_pos_y !== null && route.label_pos_y !== undefined ? parseFloat(route.label_pos_y) : parseFloat(mid.y);
        ctx.state.dragState = {
            kind: 'route_label',
            route,
            before: deps.history.routeSnapshot(route),
            offsetX: sc.x - baseX,
            offsetY: sc.y - baseY,
        };
    }

    function onRouteLabelDblClick(_e, route) {
        if (route.label_pos_x === null && route.label_pos_y === null) return;
        deps.api.updateRoute(route, { label_pos_x: null, label_pos_y: null });
        showEditorToast(ctx, 'ラベル位置を経路の中点に戻しました');
    }

    function onVertexMouseDown(e, route, vertexIdx) {
        if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
        ctx.state.dragState = {
            kind: 'vertex',
            route,
            vertexIdx,
            before: deps.history.routeSnapshot(route),
            snappedPointId: null,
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
            before: deps.history.pointSnapshot(point),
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
            before: deps.history.calloutSnapshot(callout),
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
            before: deps.history.calloutSnapshot(callout),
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
            before: deps.history.calloutSnapshot(callout),
            startX: sc.x,
            startY: sc.y,
            origW: Math.max(20, parseFloat(callout.box_width) || 80),
            origH: Math.max(12, parseFloat(callout.box_height) || 28),
        };
    }

    function bindEvents() {
        const { canvasContainer } = ctx.dom;
        const { state } = ctx;

        bindZoomButtons(ctx);
        syncPdfHref();
        deps.history.syncButtons();

        canvasContainer.addEventListener('mousedown', async (e) => {
            if (e.button !== 0 || isInteractiveControlTarget(e.target)) return;

            if (state.spacePressed) {
                startCanvasPan(ctx, e, true);
                updateModeUi();
                return;
            }

            const sc = getSvgCoords(ctx, e.clientX, e.clientY);
            const rawPt = { x: Math.round(sc.x * 100) / 100, y: Math.round(sc.y * 100) / 100 };

            if (state.toolMode === 'draw_route') {
                const prevPt = state.drawingWaypoints.length > 0 ? state.drawingWaypoints[state.drawingWaypoints.length - 1] : null;
                const resolved = resolveDraftPoint(ctx, rawPt, prevPt, e.shiftKey);
                if (state.drawingWaypoints.length === 0 && resolved.snappedPoint) {
                    state.draftFromPointId = resolved.snappedPoint.id;
                }
                state.draftToPointId = resolved.snappedPoint ? resolved.snappedPoint.id : null;
                state.drawingWaypoints.push({ x: resolved.x, y: resolved.y });
                deps.renderer.renderDraftOverlay(null, resolved.snappedPoint);
                updateModeUi();
                return;
            }

            if (state.toolMode === 'append_vertex' && state.selected?.kind === 'route') {
                const r = deps.inspector.findRoute(state.selected.id);
                if (r) {
                    const prevPt = r.waypoints?.[r.waypoints.length - 1] || null;
                    const resolved = resolveDraftPoint(ctx, rawPt, prevPt, e.shiftKey);
                    const nextWaypoints = [...(r.waypoints || []), { x: resolved.x, y: resolved.y }];
                    const patch = { waypoints: nextWaypoints };
                    if (resolved.snappedPoint) patch.to_point_id = resolved.snappedPoint.id;
                    setToolMode('select');
                    await deps.api.updateRoute(r, patch);
                }
                return;
            }

            if (state.toolMode === 'place_point') {
                const payload = {
                    location_id: state.pendingLocationId || null,
                    point_type: state.pendingPointType || 'storage',
                    label: state.pendingPointLabel || '拠点ポイント',
                    color_hex: state.pendingPointColor || '#0f766e',
                    notes: state.pendingPointNotes || null,
                    pos_x: rawPt.x,
                    pos_y: rawPt.y,
                };
                state.pendingLocationId = null;
                state.pendingPointNotes = null;
                setToolMode('select');
                await deps.api.createPoint(payload);
                return;
            }

            if (state.toolMode === 'place_callout' || state.toolMode === 'place_note') {
                const tpl = state.pendingCalloutTemplate;
                const isNote = tpl ? tpl.show_leader === false : state.toolMode === 'place_note';
                const bw = 88;
                const bh = 32;
                const boxX = isNote ? Math.round((rawPt.x - bw / 2) * 100) / 100 : Math.round((rawPt.x + 14) * 100) / 100;
                const boxY = isNote ? Math.round((rawPt.y - bh / 2) * 100) / 100 : Math.round((rawPt.y - 32) * 100) / 100;
                const payload = {
                    show_leader: !isNote,
                    anchor_x: isNote ? boxX : rawPt.x,
                    anchor_y: isNote ? boxY : rawPt.y,
                    box_x: boxX,
                    box_y: boxY,
                    box_width: bw,
                    box_height: bh,
                    title: tpl?.title || (isNote ? 'メモ' : '搬入・搬出注記'),
                    body: tpl?.body || (isNote ? 'メモ本文を入力' : 'ここに注意事項を入力'),
                    color_theme: tpl?.color_theme || (isNote ? 'slate' : 'blue'),
                };
                state.pendingCalloutTemplate = null;
                setToolMode('select');
                const created = await deps.api.createCallout(payload);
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

        let renderRafId = null;
        const scheduleRender = (afterRender = null) => {
            if (renderRafId !== null) return;
            renderRafId = window.requestAnimationFrame(() => {
                renderRafId = null;
                deps.renderer.renderAll();
                if (typeof afterRender === 'function') afterRender();
            });
        };

        window.addEventListener('mousemove', (e) => {
            if (state.isPanning) {
                hideTooltip();
                moveCanvasPan(ctx, e);
                return;
            }

            const sc = getSvgCoords(ctx, e.clientX, e.clientY);
            const rawPt = { x: Math.round(sc.x * 100) / 100, y: Math.round(sc.y * 100) / 100 };

            if (state.toolMode === 'draw_route') {
                const prevPt = state.drawingWaypoints.length > 0 ? state.drawingWaypoints[state.drawingWaypoints.length - 1] : null;
                const resolved = resolveDraftPoint(ctx, rawPt, prevPt, e.shiftKey);
                deps.renderer.renderDraftOverlay(
                    prevPt ? { x: resolved.x, y: resolved.y } : null,
                    resolved.snappedPoint,
                    resolved.angleGuideOrigin,
                );
                return;
            }

            const drag = state.dragState;
            if (!drag) return;
            hideTooltip();

            if (drag.kind === 'vertex') {
                const isEndpoint = drag.vertexIdx === 0 || drag.vertexIdx === drag.route.waypoints.length - 1;
                const snap = isEndpoint ? findSnapPoint(ctx, rawPt.x, rawPt.y) : null;
                const nextPos = snap ? { x: snap.x, y: snap.y } : rawPt;
                drag.route.waypoints[drag.vertexIdx] = nextPos;
                drag.snappedPointId = snap ? snap.point.id : null;
                if (drag.vertexIdx === 0) {
                    state.callouts.forEach((c) => {
                        if (c.target_route_id === drag.route.id && c.show_leader !== false) {
                            c.anchor_x = nextPos.x;
                            c.anchor_y = nextPos.y;
                        }
                    });
                }
                drag.moved = true;
                scheduleRender(snap ? () => deps.renderer.renderDraftOverlay(null, snap.point) : null);
            } else if (drag.kind === 'route_label') {
                drag.route.label_pos_x = Math.round((sc.x - drag.offsetX) * 100) / 100;
                drag.route.label_pos_y = Math.round((sc.y - drag.offsetY) * 100) / 100;
                drag.moved = true;
                scheduleRender();
            } else if (drag.kind === 'point') {
                const nx = Math.round((sc.x - drag.offsetX) * 100) / 100;
                const ny = Math.round((sc.y - drag.offsetY) * 100) / 100;
                drag.point.pos_x = nx;
                drag.point.pos_y = ny;
                state.callouts.forEach((c) => {
                    if (c.target_point_id === drag.point.id && c.show_leader !== false) {
                        c.anchor_x = nx;
                        c.anchor_y = ny;
                    }
                });
                state.routes.forEach((r) => {
                    if (Array.isArray(r.waypoints) && r.waypoints.length >= 2) {
                        if (r.from_point_id === drag.point.id) {
                            r.waypoints[0] = { x: nx, y: ny };
                        }
                        if (r.to_point_id === drag.point.id) {
                            r.waypoints[r.waypoints.length - 1] = { x: nx, y: ny };
                        }
                    }
                });
                drag.moved = true;
                scheduleRender();
            } else if (drag.kind === 'callout_box') {
                drag.callout.box_x = Math.round((sc.x - drag.offsetX) * 100) / 100;
                drag.callout.box_y = Math.round((sc.y - drag.offsetY) * 100) / 100;
                if (drag.callout.show_leader === false) {
                    drag.callout.anchor_x = drag.callout.box_x;
                    drag.callout.anchor_y = drag.callout.box_y;
                }
                drag.moved = true;
                scheduleRender();
            } else if (drag.kind === 'callout_anchor') {
                drag.callout.anchor_x = rawPt.x;
                drag.callout.anchor_y = rawPt.y;
                drag.moved = true;
                scheduleRender();
            } else if (drag.kind === 'callout_resize') {
                drag.callout.box_width = Math.round(Math.max(24, drag.origW + (sc.x - drag.startX)) * 100) / 100;
                drag.callout.box_height = Math.round(Math.max(14, drag.origH + (sc.y - drag.startY)) * 100) / 100;
                drag.moved = true;
                scheduleRender();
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
                const patch = { waypoints: drag.route.waypoints };
                if (drag.vertexIdx === 0) {
                    patch.from_point_id = drag.snappedPointId;
                } else if (drag.vertexIdx === drag.route.waypoints.length - 1) {
                    patch.to_point_id = drag.snappedPointId;
                }
                await deps.api.updateRoute(drag.route, patch, true, drag.before);
            } else if (drag.kind === 'route_label') {
                await deps.api.updateRoute(
                    drag.route,
                    { label_pos_x: drag.route.label_pos_x, label_pos_y: drag.route.label_pos_y },
                    true,
                    drag.before,
                );
            } else if (drag.kind === 'point') {
                await deps.api.updatePoint(
                    drag.point,
                    { pos_x: drag.point.pos_x, pos_y: drag.point.pos_y },
                    true,
                    drag.before,
                );
            } else if (drag.kind === 'callout_box') {
                await deps.api.updateCallout(
                    drag.callout,
                    {
                        box_x: drag.callout.box_x,
                        box_y: drag.callout.box_y,
                        anchor_x: drag.callout.anchor_x,
                        anchor_y: drag.callout.anchor_y,
                    },
                    true,
                    drag.before,
                );
            } else if (drag.kind === 'callout_anchor') {
                await deps.api.updateCallout(
                    drag.callout,
                    {
                        anchor_x: drag.callout.anchor_x,
                        anchor_y: drag.callout.anchor_y,
                        target_route_id: null,
                        target_point_id: null,
                    },
                    true,
                    drag.before,
                );
            } else if (drag.kind === 'callout_resize') {
                await deps.api.updateCallout(
                    drag.callout,
                    {
                        box_width: drag.callout.box_width,
                        box_height: drag.callout.box_height,
                    },
                    true,
                    drag.before,
                );
            }
        });

        window.addEventListener('keydown', (e) => {
            const tag = document.activeElement?.tagName?.toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select') return;

            const mod = e.ctrlKey || e.metaKey;
            if (mod && e.key.toLowerCase() === 'z' && !e.shiftKey) {
                e.preventDefault();
                deps.history.undo();
                return;
            }
            if (mod && (e.key.toLowerCase() === 'y' || (e.key.toLowerCase() === 'z' && e.shiftKey))) {
                e.preventDefault();
                deps.history.redo();
                return;
            }
            if (mod && e.key.toLowerCase() === 'd' && state.selected?.kind === 'route') {
                e.preventDefault();
                const r = deps.inspector.findRoute(state.selected.id);
                if (r) deps.api.duplicateRoute(r, false);
                return;
            }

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
            } else if (e.key === 'Backspace' && state.toolMode === 'draw_route') {
                e.preventDefault();
                undoLastDraftVertex();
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
        ctx.dom.btnUndoVertex?.addEventListener('click', undoLastDraftVertex);
        ctx.dom.btnFinishRoute?.addEventListener('click', finishDrawingRoute);
        ctx.dom.btnCancelRoute?.addEventListener('click', () => setToolMode('select'));
        ctx.dom.btnUndo?.addEventListener('click', () => deps.history.undo());
        ctx.dom.btnRedo?.addEventListener('click', () => deps.history.redo());
        ctx.dom.btnDeleteSelected?.addEventListener('click', deps.api.deleteSelected);
        ctx.dom.btnClearAll?.addEventListener('click', deps.api.clearAll);
        ctx.dom.btnRouteAppendVertex?.addEventListener('click', () => setToolMode('append_vertex'));

        ctx.dom.btnToggleSnap?.addEventListener('click', () => {
            state.snapEnabled = !state.snapEnabled;
            ctx.dom.btnToggleSnap.textContent = state.snapEnabled ? '🧲 スナップ ON' : '🧲 スナップ OFF';
            ctx.dom.btnToggleSnap.className = state.snapEnabled
                ? 'px-2.5 py-1 bg-cyan-600 text-white border border-cyan-600 rounded-lg font-bold shadow-2xs transition cursor-pointer'
                : 'px-2.5 py-1 bg-white text-slate-600 border border-slate-300 rounded-lg font-bold shadow-2xs transition cursor-pointer';
        });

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
            syncPdfHref();
            deps.renderer.renderAll();
        });

        ctx.dom.selectPdfScope?.addEventListener('change', () => {
            state.pdfScope = ctx.dom.selectPdfScope.value || 'all';
            syncPdfHref();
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
                syncPdfHref();
                deps.inspector.syncLeftLists();
                deps.renderer.renderAll();
            });
        });

        // フリー拠点ポイントパレット D&D / クリック
        ctx.dom.pointPaletteItems?.forEach((item) => {
            item.addEventListener('dragstart', (e) => {
                e.dataTransfer.setData(
                    'application/json',
                    JSON.stringify({
                        kind: 'logistics_point',
                        point_type: item.dataset.pointType || 'storage',
                        label: item.dataset.defaultLabel || '拠点',
                        color_hex: item.dataset.colorHex || '#0f766e',
                    }),
                );
                e.dataTransfer.effectAllowed = 'copy';
            });
            item.addEventListener('click', () => {
                state.pendingLocationId = null;
                state.pendingPointNotes = null;
                state.pendingPointType = item.dataset.pointType || 'storage';
                state.pendingPointLabel = item.dataset.defaultLabel || '拠点';
                state.pendingPointColor = item.dataset.colorHex || '#0f766e';
                setToolMode('place_point');
            });
        });

        // 注意点・タイミング クイックテンプレート
        ctx.dom.calloutTemplateBtns?.forEach((btn) => {
            btn.addEventListener('click', () => {
                const showLeader = btn.dataset.showLeader !== '0';
                state.pendingCalloutTemplate = {
                    show_leader: showLeader,
                    color_theme: btn.dataset.colorTheme || 'amber',
                    title: btn.dataset.title || '注記',
                    body: btn.dataset.body || '',
                };
                setToolMode(showLeader ? 'place_callout' : 'place_note');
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
            if (data.kind !== 'logistics_point' && data.kind !== 'logistics_location') return;
            const sc = getSvgCoords(ctx, e.clientX, e.clientY);
            await deps.api.createPoint({
                location_id: data.kind === 'logistics_location' ? data.location_id || null : null,
                point_type: data.point_type || 'storage',
                label: data.label || '拠点ポイント',
                color_hex: data.color_hex || '#0f766e',
                notes: data.notes || null,
                pos_x: Math.round(sc.x * 100) / 100,
                pos_y: Math.round(sc.y * 100) / 100,
            });
        });

        updateModeUi();
    }

    return {
        bindEvents,
        setToolMode,
        onRouteMouseDown,
        onRouteLabelMouseDown,
        onRouteLabelDblClick,
        onRouteHover,
        onVertexMouseDown,
        onVertexDblClick,
        onSegmentInsertVertex,
        onPointMouseDown,
        onPointHover,
        onHoverLeave: hideTooltip,
        onCalloutMouseDown,
        onCalloutAnchorMouseDown,
        onCalloutResizeMouseDown,
    };
}
