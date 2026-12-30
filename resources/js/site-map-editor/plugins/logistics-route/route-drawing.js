import { showEditorToast, updateExportPdfHref, updateModeBanner } from '../../core/shell.js';

/**
 * 搬入・搬出経路図 ツールモード・PDFリンク同期・経路描画確定制御
 */
export function createRouteDrawing(ctx, deps) {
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

    return {
        syncPdfHref,
        updateModeUi,
        setToolMode,
        undoLastDraftVertex,
        finishDrawingRoute,
    };
}
