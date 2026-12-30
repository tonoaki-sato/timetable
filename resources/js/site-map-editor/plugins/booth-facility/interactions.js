import { fitToScreen, getSvgCoords, updateTransform } from '../../../shared/svg-map-viewport.js';
import {
    bindSpaceReleaseListeners,
    bindWheelZoom,
    bindZoomButtons,
    handleSpaceKeyDown,
} from '../../core/canvas-controller.js';
import {
    finishCanvasPan,
    isInteractiveControlTarget,
    moveCanvasPan,
    startCanvasPan,
} from '../../core/shell.js';
import { itemKey, showToast, updateModeBanner } from './context.js';
import { clearGhostPreview as clearGhost, renderGhostPreview as renderGhost } from './ghost-preview.js';
import { renderHygieneCirclesAndCheck } from './hygiene.js';
import { createPlacementActions } from './placement-actions.js';
import { clearGuideLines, computeSnap, isAlongStreet } from './snap.js';

/**
 * キャンバス操作・クリック配置・連番隣接配置・吹き出し/メモ操作・D&D・ショートカット・整列
 */
export function createInteractions(ctx, deps) {
    function updateCanvasCursor() {
        const { canvasContainer } = ctx.dom;
        if (!canvasContainer) return;
        const { state } = ctx;
        if (state.isPanning) {
            canvasContainer.style.cursor = 'grabbing';
        } else if (state.isMarquee || state.pendingMasterId || state.toolMode !== 'select') {
            canvasContainer.style.cursor = 'crosshair';
        } else {
            canvasContainer.style.cursor = 'grab';
        }
    }

    function setToolMode(mode) {
        ctx.state.toolMode = mode;
        if (mode !== 'select') {
            ctx.state.pendingMasterId = null;
            clearGhostPreview();
        }
        ctx.dom.modeBtns?.forEach((btn) => {
            const active = btn.dataset.mode === mode;
            btn.className = active
                ? 'booth-mode-btn px-2 py-1 rounded-md font-bold bg-indigo-600 text-white transition cursor-pointer'
                : 'booth-mode-btn px-2 py-1 rounded-md font-bold text-slate-700 hover:bg-slate-200 transition cursor-pointer';
        });
        const bannerText =
            mode === 'place_callout'
                ? '💬 吹き出し配置モード: 図面上の指したい場所をクリックしてください (Escで解除)'
                : mode === 'place_note'
                  ? '📝 独立メモ配置モード: 図面上の配置したい場所をクリックしてください (Escで解除)'
                  : '';
        updateModeBanner(ctx, bannerText);
        updateCanvasCursor();
        deps.inspector.syncSidebarMasters();
    }

    function switchLeftTab(tabName) {
        ctx.state.leftTab = tabName;
        const isMasters = tabName === 'masters';
        ctx.dom.tabPanelMasters?.classList.toggle('hidden', !isMasters);
        ctx.dom.tabPanelMasters?.classList.toggle('flex', isMasters);
        ctx.dom.tabPanelCallouts?.classList.toggle('hidden', isMasters);
        ctx.dom.tabPanelCallouts?.classList.toggle('flex', !isMasters);

        [
            [ctx.dom.tabBtnMasters, isMasters],
            [ctx.dom.tabBtnCallouts, !isMasters],
        ].forEach(([btn, active]) => {
            if (!btn) return;
            btn.className = active
                ? 'booth-left-tab-btn py-1.5 px-2 rounded-lg text-xs font-bold bg-white text-indigo-700 shadow-2xs transition cursor-pointer'
                : 'booth-left-tab-btn py-1.5 px-2 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900 transition cursor-pointer';
        });
    }

    const clearGhostPreview = () => clearGhost(ctx);
    const renderGhostPreview = (svgX, svgY, altKey = false) => renderGhost(ctx, svgX, svgY, altKey);

    function setPendingMaster(masterId) {
        ctx.state.pendingMasterId = masterId ? Number(masterId) : null;
        if (ctx.state.pendingMasterId) {
            setToolMode('select');
            ctx.state.pendingMasterId = Number(masterId);
            const meta = ctx.mastersMeta?.[String(ctx.state.pendingMasterId)];
            if (meta) {
                showToast(ctx, `「${meta.display_name}」の配置先をクリックしてください (Escでキャンセル)`);
            }
        } else {
            clearGhostPreview();
        }
        updateCanvasCursor();
        deps.inspector.syncSidebarMasters();
    }

    function handleNodeMouseDown(e, kind, entity) {
        const { state } = ctx;
        if (e.button !== 0 || state.spacePressed || state.pendingMasterId || state.toolMode !== 'select') return;
        e.stopPropagation();

        const key = itemKey(kind, entity.id);
        if (e.shiftKey) {
            deps.inspector.toggleSelection(kind, entity.id);
        } else if (!state.selectedItems.has(key)) {
            deps.inspector.setSingleSelection(kind, entity.id);
        }

        state.isMoving = true;
        const sc = getSvgCoords(ctx, e.clientX, e.clientY);
        state.moveStartSvgX = sc.x;
        state.moveStartSvgY = sc.y;
        state.moveOrigPositions.clear();
        state.selectedItems.forEach((sel, k) => {
            if (sel.kind === 'placement') {
                const sp = state.placements.find((p) => p.id === sel.id);
                if (sp) {
                    state.moveOrigPositions.set(k, {
                        kind: 'placement',
                        id: sp.id,
                        x: parseFloat(sp.pos_x),
                        y: parseFloat(sp.pos_y),
                        rot: sp.rotation,
                        locked: sp.is_rotation_locked,
                    });
                }
            } else if (sel.kind === 'callout') {
                const scItem = state.callouts.find((c) => c.id === sel.id);
                if (scItem) {
                    state.moveOrigPositions.set(k, {
                        kind: 'callout',
                        id: scItem.id,
                        bx: parseFloat(scItem.box_x),
                        by: parseFloat(scItem.box_y),
                        ax: parseFloat(scItem.anchor_x),
                        ay: parseFloat(scItem.anchor_y),
                        hasTarget: Boolean(scItem.target_placement_id),
                        showLeader: scItem.show_leader !== false,
                    });
                }
            }
        });
    }

    function handleCalloutAnchorMouseDown(e, callout) {
        const { state } = ctx;
        if (e.button !== 0 || state.spacePressed || state.toolMode !== 'select') return;
        e.stopPropagation();
        deps.inspector.setSingleSelection('callout', callout.id);
        state.calloutAnchorDragId = callout.id;
        state.calloutAnchorOrig = {
            ax: parseFloat(callout.anchor_x),
            ay: parseFloat(callout.anchor_y),
            target_placement_id: callout.target_placement_id ?? null,
        };
    }

    function handleCalloutResizeMouseDown(e, callout) {
        const { state } = ctx;
        if (e.button !== 0 || state.spacePressed || state.toolMode !== 'select') return;
        e.stopPropagation();
        deps.inspector.setSingleSelection('callout', callout.id);
        const sc = getSvgCoords(ctx, e.clientX, e.clientY);
        state.calloutResizeId = callout.id;
        state.calloutResizeStartSvgX = sc.x;
        state.calloutResizeStartSvgY = sc.y;
        state.calloutResizeOrig = {
            bw: parseFloat(callout.box_width) || 76,
            bh: parseFloat(callout.box_height) || 28,
        };
    }

    const {
        placeNextAdjacent,
        alignSelected,
        focusOnPlacement,
        focusOnCallout,
        handleInitialUrlIntent,
    } = createPlacementActions(ctx, deps, { setPendingMaster });

    function bindInteractionEvents() {
        const {
            canvasContainer,
            marqueeBox,
            inspPosX,
            inspPosY,
            inspWidth,
            inspHeight,
            btnUndo,
            btnRedo,
            btnPlaceNextAdjacent,
            btnDeleteSelected,
            btnRotateSelected,
            btnAlignLeft,
            btnAlignTop,
            btnPackVert,
            btnPackHoriz,
            btnToggleHygiene,
            btnToggleSnap,
            btnZoomIn,
            btnZoomOut,
            btnZoom100,
            btnZoomFit,
            paletteParticipationFilter,
            paletteSearch,
            paletteStatusTabs,
        } = ctx.dom;
        const { state, shapesMeta } = ctx;

        canvasContainer.addEventListener('mousedown', async (e) => {
            if (e.button !== 0 || isInteractiveControlTarget(e.target)) return;
            if (state.spacePressed) {
                startCanvasPan(ctx, e, true);
                updateCanvasCursor();
                return;
            }

            if (state.pendingMasterId) {
                const mid = state.pendingMasterId;
                const meta = ctx.mastersMeta?.[String(mid)];
                if (meta) {
                    const sc = getSvgCoords(ctx, e.clientX, e.clientY);
                    const w = parseFloat(meta.default_width) || 13.86;
                    const h = parseFloat(meta.default_height) || 13.86;
                    let posX = sc.x - w / 2;
                    let posY = sc.y - h / 2;
                    if (state.snapEnabled && !e.altKey) {
                        const snapped = computeSnap(ctx, null, posX, posY, w, h);
                        posX = snapped.x;
                        posY = snapped.y;
                    }
                    clearGhostPreview();

                    const inStreet = isAlongStreet(posX, posY, w);
                    const created = await deps.api.apiCreatePlacement(
                        {
                            booth_facility_master_id: mid,
                            pos_x: Math.round(posX * 100) / 100,
                            pos_y: Math.round(posY * 100) / 100,
                            rotation: 0,
                            is_rotation_locked: inStreet,
                        },
                        true,
                    );
                    if (created) {
                        setPendingMaster(null);
                    }
                    return;
                }
            }

            if (state.toolMode === 'place_callout' || state.toolMode === 'place_note') {
                const isNote = state.toolMode === 'place_note';
                const sc = getSvgCoords(ctx, e.clientX, e.clientY);
                const bw = 76;
                const bh = 28;
                const boxX = isNote ? Math.round((sc.x - bw / 2) * 100) / 100 : Math.round((sc.x + 14) * 100) / 100;
                const boxY = isNote ? Math.round((sc.y - bh / 2) * 100) / 100 : Math.round((sc.y - 34) * 100) / 100;
                setToolMode('select');
                const created = await deps.api.apiCreateCallout(
                    {
                        show_leader: !isNote,
                        anchor_x: isNote ? boxX : Math.round(sc.x * 100) / 100,
                        anchor_y: isNote ? boxY : Math.round(sc.y * 100) / 100,
                        box_x: boxX,
                        box_y: boxY,
                        box_width: bw,
                        box_height: bh,
                        title: isNote ? 'メモ' : '注意事項',
                        body: isNote ? 'メモ本文を入力' : '設営・運用上の注意',
                        color_theme: isNote ? 'slate' : (state.activeCalloutColor || 'amber'),
                    },
                    true,
                );
                if (created) {
                    deps.inspector.openInlineCalloutEditor(created);
                }
                return;
            }

            if (e.shiftKey) {
                state.isMarquee = true;
                state.marqueeStartClientX = e.clientX;
                state.marqueeStartClientY = e.clientY;
                updateCanvasCursor();
                return;
            }

            startCanvasPan(ctx, e, false);
            updateCanvasCursor();
        });

        let mouseMoveRafId = null;
        let pendingMouseEvent = null;

        function processMouseMove(ev) {
            if (state.isPanning) {
                moveCanvasPan(ctx, ev);
                return;
            }

            if (state.isMarquee && marqueeBox) {
                const rect = canvasContainer.getBoundingClientRect();
                const x1 = Math.min(state.marqueeStartClientX, ev.clientX) - rect.left;
                const y1 = Math.min(state.marqueeStartClientY, ev.clientY) - rect.top;
                const w = Math.abs(ev.clientX - state.marqueeStartClientX);
                const h = Math.abs(ev.clientY - state.marqueeStartClientY);
                if (w > 4 || h > 4) {
                    marqueeBox.style.left = `${x1}px`;
                    marqueeBox.style.top = `${y1}px`;
                    marqueeBox.style.width = `${w}px`;
                    marqueeBox.style.height = `${h}px`;
                    marqueeBox.classList.remove('hidden');
                }
                return;
            }

            if (state.isResizing && state.resizeOrig) {
                const sc = getSvgCoords(ctx, ev.clientX, ev.clientY);
                const dx = sc.x - state.resizeStartSvgX;
                const dy = sc.y - state.resizeStartSvgY;
                const target = state.placements.find((p) => p.id === state.resizeId);
                if (!target) return;

                const theta = (state.resizeOrig.rot * Math.PI) / 180;
                const cos = Math.cos(theta);
                const sin = Math.sin(theta);
                const ldx = dx * cos + dy * sin;
                const ldy = -dx * sin + dy * cos;
                const minS = 7.0;

                const { x: origX, y: origY, w: origW, h: origH } = state.resizeOrig;
                let w = origW;
                let h = origH;
                let localShiftX = 0;
                let localShiftY = 0;

                if (state.resizeHandle.includes('e')) {
                    w = Math.max(minS, origW + ldx);
                    localShiftX = (w - origW) / 2;
                }
                if (state.resizeHandle.includes('s')) {
                    h = Math.max(minS, origH + ldy);
                    localShiftY = (h - origH) / 2;
                }
                if (state.resizeHandle.includes('w')) {
                    w = Math.max(minS, origW - ldx);
                    localShiftX = (origW - w) / 2;
                }
                if (state.resizeHandle.includes('n')) {
                    h = Math.max(minS, origH - ldy);
                    localShiftY = (origH - h) / 2;
                }

                const worldShiftX = localShiftX * cos - localShiftY * sin;
                const worldShiftY = localShiftX * sin + localShiftY * cos;
                const x = origX + origW / 2 + worldShiftX - w / 2;
                const y = origY + origH / 2 + worldShiftY - h / 2;

                target.pos_x = Math.round(x * 100) / 100;
                target.pos_y = Math.round(y * 100) / 100;
                target.width = Math.round(w * 100) / 100;
                target.height = Math.round(h * 100) / 100;
                deps.renderer.renderPlacementNode(target);
                syncBoundCalloutsLive(target);
                if (inspPosX) inspPosX.value = target.pos_x.toFixed(2);
                if (inspPosY) inspPosY.value = target.pos_y.toFixed(2);
                if (inspWidth) inspWidth.value = target.width.toFixed(2);
                if (inspHeight) inspHeight.value = target.height.toFixed(2);
                return;
            }

            if (state.calloutAnchorDragId) {
                const sc = getSvgCoords(ctx, ev.clientX, ev.clientY);
                const c = state.callouts.find((item) => item.id === state.calloutAnchorDragId);
                if (c) {
                    c.anchor_x = Math.round(sc.x * 100) / 100;
                    c.anchor_y = Math.round(sc.y * 100) / 100;
                    deps.renderer.renderCalloutNode(c);
                }
                return;
            }

            if (state.calloutResizeId && state.calloutResizeOrig) {
                const sc = getSvgCoords(ctx, ev.clientX, ev.clientY);
                const c = state.callouts.find((item) => item.id === state.calloutResizeId);
                if (c) {
                    c.box_width = Math.round(Math.max(24, state.calloutResizeOrig.bw + (sc.x - state.calloutResizeStartSvgX)) * 100) / 100;
                    c.box_height = Math.round(Math.max(14, state.calloutResizeOrig.bh + (sc.y - state.calloutResizeStartSvgY)) * 100) / 100;
                    deps.renderer.renderCalloutNode(c);
                }
                return;
            }

            if (state.isMoving) {
                const sc = getSvgCoords(ctx, ev.clientX, ev.clientY);
                const dx = sc.x - state.moveStartSvgX;
                const dy = sc.y - state.moveStartSvgY;

                if (state.selectedItems.size === 1 && state.moveOrigPositions.size === 1) {
                    const orig = [...state.moveOrigPositions.values()][0];
                    if (orig.kind === 'placement') {
                        const target = state.placements.find((p) => p.id === orig.id);
                        if (target) {
                            const snapped = ev.altKey
                                ? { x: orig.x + dx, y: orig.y + dy }
                                : computeSnap(ctx, orig.id, orig.x + dx, orig.y + dy, parseFloat(target.width), parseFloat(target.height));
                            target.pos_x = Math.round(snapped.x * 100) / 100;
                            target.pos_y = Math.round(snapped.y * 100) / 100;
                            deps.renderer.renderPlacementNode(target);
                            syncBoundCalloutsLive(target);
                            if (target.has_hygiene_circle) renderHygieneCirclesAndCheck(ctx);
                        }
                    } else if (orig.kind === 'callout') {
                        const target = state.callouts.find((c) => c.id === orig.id);
                        if (target) {
                            target.box_x = Math.round((orig.bx + dx) * 100) / 100;
                            target.box_y = Math.round((orig.by + dy) * 100) / 100;
                            if (!orig.hasTarget && !orig.showLeader) {
                                target.anchor_x = target.box_x;
                                target.anchor_y = target.box_y;
                            }
                            deps.renderer.renderCalloutNode(target);
                        }
                    }
                } else {
                    state.moveOrigPositions.forEach((orig) => {
                        if (orig.kind === 'placement') {
                            const target = state.placements.find((p) => p.id === orig.id);
                            if (target) {
                                target.pos_x = Math.round((orig.x + dx) * 100) / 100;
                                target.pos_y = Math.round((orig.y + dy) * 100) / 100;
                                deps.renderer.renderPlacementNode(target);
                                syncBoundCalloutsLive(target);
                            }
                        } else if (orig.kind === 'callout') {
                            const target = state.callouts.find((c) => c.id === orig.id);
                            if (target) {
                                target.box_x = Math.round((orig.bx + dx) * 100) / 100;
                                target.box_y = Math.round((orig.by + dy) * 100) / 100;
                                if (!orig.hasTarget && orig.showLeader) {
                                    target.anchor_x = Math.round((orig.ax + dx) * 100) / 100;
                                    target.anchor_y = Math.round((orig.ay + dy) * 100) / 100;
                                } else if (!orig.showLeader) {
                                    target.anchor_x = target.box_x;
                                    target.anchor_y = target.box_y;
                                }
                                deps.renderer.renderCalloutNode(target);
                            }
                        }
                    });
                }
            }
        }

        function syncBoundCalloutsLive(placement) {
            const cx = Math.round(((parseFloat(placement.pos_x) || 0) + (parseFloat(placement.width) || 0) / 2) * 100) / 100;
            const cy = Math.round(((parseFloat(placement.pos_y) || 0) + (parseFloat(placement.height) || 0) / 2) * 100) / 100;
            state.callouts.forEach((c) => {
                if (c.target_placement_id === placement.id && c.show_leader !== false) {
                    c.anchor_x = cx;
                    c.anchor_y = cy;
                    deps.renderer.renderCalloutNode(c);
                }
            });
        }

        function flushPendingMouseMove() {
            if (mouseMoveRafId !== null) {
                cancelAnimationFrame(mouseMoveRafId);
                mouseMoveRafId = null;
            }
            if (pendingMouseEvent !== null) {
                const ev = pendingMouseEvent;
                pendingMouseEvent = null;
                processMouseMove(ev);
            }
        }

        canvasContainer.addEventListener('mousemove', (e) => {
            if (state.pendingMasterId && !state.isPanning && !state.spacePressed) {
                const sc = getSvgCoords(ctx, e.clientX, e.clientY);
                renderGhostPreview(sc.x, sc.y, e.altKey);
            }
        });

        canvasContainer.addEventListener('mouseleave', () => {
            if (state.pendingMasterId) clearGhostPreview();
        });

        window.addEventListener('mousemove', (e) => {
            if (!state.isPanning && !state.isMarquee && !state.isResizing && !state.isMoving && !state.calloutAnchorDragId && !state.calloutResizeId) return;
            pendingMouseEvent = { clientX: e.clientX, clientY: e.clientY, altKey: e.altKey };
            if (mouseMoveRafId === null) {
                mouseMoveRafId = requestAnimationFrame(() => {
                    mouseMoveRafId = null;
                    if (pendingMouseEvent !== null) {
                        const ev = pendingMouseEvent;
                        pendingMouseEvent = null;
                        processMouseMove(ev);
                    }
                });
            }
        });

        window.addEventListener('mouseup', async (e) => {
            flushPendingMouseMove();

            if (state.isPanning) {
                const { wasDragged, wasSpacePan } = finishCanvasPan(ctx);
                updateCanvasCursor();
                if (!wasDragged && !wasSpacePan) {
                    deps.inspector.clearSelection();
                }
                return;
            }

            if (state.isMarquee) {
                state.isMarquee = false;
                updateCanvasCursor();
                marqueeBox?.classList.add('hidden');
                const w = Math.abs(e.clientX - state.marqueeStartClientX);
                const h = Math.abs(e.clientY - state.marqueeStartClientY);
                if (w > 5 || h > 5) {
                    const p1 = getSvgCoords(ctx, state.marqueeStartClientX, state.marqueeStartClientY);
                    const p2 = getSvgCoords(ctx, e.clientX, e.clientY);
                    const rx1 = Math.min(p1.x, p2.x);
                    const rx2 = Math.max(p1.x, p2.x);
                    const ry1 = Math.min(p1.y, p2.y);
                    const ry2 = Math.max(p1.y, p2.y);
                    const prev = new Map(state.selectedItems);
                    state.placements.forEach((p) => {
                        const px = parseFloat(p.pos_x);
                        const py = parseFloat(p.pos_y);
                        const pw = parseFloat(p.width);
                        const ph = parseFloat(p.height);
                        if (px + pw >= rx1 && px <= rx2 && py + ph >= ry1 && py <= ry2) {
                            state.selectedItems.set(itemKey('placement', p.id), { kind: 'placement', id: p.id });
                        }
                    });
                    state.callouts.forEach((c) => {
                        const bx = parseFloat(c.box_x) || 0;
                        const by = parseFloat(c.box_y) || 0;
                        const bw = parseFloat(c.box_width) || 76;
                        const bh = parseFloat(c.box_height) || 28;
                        if (bx + bw >= rx1 && bx <= rx2 && by + bh >= ry1 && by <= ry2) {
                            state.selectedItems.set(itemKey('callout', c.id), { kind: 'callout', id: c.id });
                        }
                    });
                    deps.inspector.refreshChangedNodes(prev, state.selectedItems);
                    deps.inspector.updateInspector();
                    deps.inspector.syncSidebarCallouts();
                }
                return;
            }

            if (state.calloutAnchorDragId) {
                const dragId = state.calloutAnchorDragId;
                const orig = state.calloutAnchorOrig;
                state.calloutAnchorDragId = null;
                state.calloutAnchorOrig = null;
                const c = state.callouts.find((item) => item.id === dragId);
                if (c && orig && (c.anchor_x !== orig.ax || c.anchor_y !== orig.ay)) {
                    await deps.api.applyCalloutUpdate(
                        c,
                        { anchor_x: c.anchor_x, anchor_y: c.anchor_y, target_placement_id: null },
                        true,
                        { anchor_x: orig.ax, anchor_y: orig.ay, target_placement_id: orig.target_placement_id },
                    );
                }
                return;
            }

            if (state.calloutResizeId && state.calloutResizeOrig) {
                const resizeId = state.calloutResizeId;
                const orig = state.calloutResizeOrig;
                state.calloutResizeId = null;
                state.calloutResizeOrig = null;
                const c = state.callouts.find((item) => item.id === resizeId);
                if (c && (c.box_width !== orig.bw || c.box_height !== orig.bh)) {
                    await deps.api.applyCalloutUpdate(
                        c,
                        { box_width: c.box_width, box_height: c.box_height },
                        true,
                        { box_width: orig.bw, box_height: orig.bh },
                    );
                }
                return;
            }

            if (state.isResizing) {
                const target = state.placements.find((p) => p.id === state.resizeId);
                const orig = state.resizeOrig;
                state.isResizing = false;
                state.resizeOrig = null;
                if (target && orig && (target.width !== orig.w || target.height !== orig.h || target.pos_x !== orig.x || target.pos_y !== orig.y)) {
                    const beforeOverride = [
                        { id: target.id, pos_x: orig.x, pos_y: orig.y, width: orig.w, height: orig.h },
                    ];
                    await deps.api.applySingleUpdate(
                        target,
                        { pos_x: target.pos_x, pos_y: target.pos_y, width: target.width, height: target.height },
                        true,
                        beforeOverride,
                    );
                }
                return;
            }

            if (state.isMoving) {
                state.isMoving = false;
                clearGuideLines(ctx);
                const placementUpdates = [];
                const placementBefore = [];
                const calloutPromises = [];

                state.moveOrigPositions.forEach((orig) => {
                    if (orig.kind === 'placement') {
                        const target = state.placements.find((p) => p.id === orig.id);
                        if (target && (target.pos_x !== orig.x || target.pos_y !== orig.y)) {
                            placementBefore.push({ id: orig.id, pos_x: orig.x, pos_y: orig.y, rotation: orig.rot, is_rotation_locked: orig.locked });
                            const inStreet = isAlongStreet(target.pos_x, target.pos_y, parseFloat(target.width));
                            const nextLocked = inStreet;
                            const nextRot = inStreet ? 0 : target.rotation;
                            target.is_rotation_locked = nextLocked;
                            target.rotation = nextRot;
                            placementUpdates.push({ id: orig.id, pos_x: target.pos_x, pos_y: target.pos_y, rotation: nextRot, is_rotation_locked: nextLocked });
                        }
                    } else if (orig.kind === 'callout') {
                        const target = state.callouts.find((c) => c.id === orig.id);
                        if (target && (target.box_x !== orig.bx || target.box_y !== orig.by || target.anchor_x !== orig.ax || target.anchor_y !== orig.ay)) {
                            calloutPromises.push(
                                deps.api.applyCalloutUpdate(
                                    target,
                                    {
                                        box_x: target.box_x,
                                        box_y: target.box_y,
                                        anchor_x: target.anchor_x,
                                        anchor_y: target.anchor_y,
                                    },
                                    true,
                                    {
                                        box_x: orig.bx,
                                        box_y: orig.by,
                                        anchor_x: orig.ax,
                                        anchor_y: orig.ay,
                                    },
                                ),
                            );
                        }
                    }
                });

                if (placementUpdates.length === 1) {
                    const target = state.placements.find((p) => p.id === placementUpdates[0].id);
                    if (target) await deps.api.applySingleUpdate(target, placementUpdates[0], true, placementBefore);
                } else if (placementUpdates.length > 1) {
                    await deps.api.apiBulkUpdate(placementUpdates, true, placementBefore);
                }
                if (calloutPromises.length > 0) {
                    await Promise.all(calloutPromises);
                }
            }
        });

        bindWheelZoom(ctx);

        window.addEventListener('keydown', (e) => {
            const tag = document.activeElement?.tagName?.toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select') return;

            if (handleSpaceKeyDown(ctx, e, updateCanvasCursor)) {
                return;
            } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.shiftKey) {
                e.preventDefault();
                deps.history.performUndo();
            } else if ((e.ctrlKey || e.metaKey) && (e.key.toLowerCase() === 'y' || (e.shiftKey && e.key.toLowerCase() === 'z'))) {
                e.preventDefault();
                deps.history.performRedo();
            } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'd') {
                e.preventDefault();
                placeNextAdjacent();
            } else if (e.key === 'v' || e.key === 'V') {
                setToolMode('select');
            } else if (e.key === 'n' || e.key === 'N') {
                setToolMode('place_callout');
            } else if (e.key === 'm' || e.key === 'M') {
                setToolMode('place_note');
            } else if (e.key === 'Delete' || e.key === 'Backspace') {
                if (state.selectedItems.size > 0) {
                    e.preventDefault();
                    deps.api.deleteSelectedItems();
                }
            } else if (e.key === 'r' || e.key === 'R') {
                if (state.selectedItems.size === 1) {
                    const s = [...state.selectedItems.values()][0];
                    if (s.kind === 'placement') {
                        const p = state.placements.find((item) => item.id === s.id);
                        const shapeMeta = p ? shapesMeta?.[p.shape] : null;
                        if (p && !p.is_rotation_locked && shapeMeta?.is_rotatable) {
                            e.preventDefault();
                            deps.api.applySingleUpdate(p, { rotation: (parseInt(p.rotation, 10) + 45) % 360 });
                        }
                    }
                }
            } else if (['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(e.key) && state.selectedItems.size > 0) {
                e.preventDefault();
                const step = e.shiftKey ? 3.54 : 0.5;
                const dx = e.key === 'ArrowLeft' ? -step : e.key === 'ArrowRight' ? step : 0;
                const dy = e.key === 'ArrowUp' ? -step : e.key === 'ArrowDown' ? step : 0;
                state.selectedItems.forEach((sel) => {
                    if (sel.kind === 'placement') {
                        const p = state.placements.find((item) => item.id === sel.id);
                        if (p) {
                            p.pos_x = Math.round((parseFloat(p.pos_x) + dx) * 100) / 100;
                            p.pos_y = Math.round((parseFloat(p.pos_y) + dy) * 100) / 100;
                            deps.renderer.renderPlacementNode(p);
                            syncBoundCalloutsLive(p);
                        }
                    } else if (sel.kind === 'callout') {
                        const c = state.callouts.find((item) => item.id === sel.id);
                        if (c) {
                            c.box_x = Math.round((parseFloat(c.box_x) + dx) * 100) / 100;
                            c.box_y = Math.round((parseFloat(c.box_y) + dy) * 100) / 100;
                            if (c.show_leader === false) {
                                c.anchor_x = c.box_x;
                                c.anchor_y = c.box_y;
                            }
                            deps.renderer.renderCalloutNode(c);
                        }
                    }
                });
                renderHygieneCirclesAndCheck(ctx);
                clearTimeout(state.nudgeTimer);
                state.nudgeTimer = setTimeout(async () => {
                    const items = [...state.selectedItems.values()]
                        .filter((sel) => sel.kind === 'placement')
                        .map((sel) => {
                            const p = state.placements.find((item) => item.id === sel.id);
                            return p ? { id: p.id, pos_x: p.pos_x, pos_y: p.pos_y } : null;
                        })
                        .filter(Boolean);
                    if (items.length > 0) await deps.api.apiBulkUpdate(items, false);

                    const calloutNudges = [...state.selectedItems.values()]
                        .filter((sel) => sel.kind === 'callout')
                        .map((sel) => state.callouts.find((item) => item.id === sel.id))
                        .filter(Boolean);
                    for (const c of calloutNudges) {
                        await deps.api.applyCalloutUpdate(
                            c,
                            { box_x: c.box_x, box_y: c.box_y, anchor_x: c.anchor_x, anchor_y: c.anchor_y },
                            false,
                        );
                    }
                }, 350);
            } else if (e.key === 'Escape') {
                if (state.pendingMasterId) {
                    setPendingMaster(null);
                } else if (state.toolMode !== 'select') {
                    setToolMode('select');
                } else {
                    deps.inspector.clearSelection();
                }
            }
        });

        bindSpaceReleaseListeners(ctx, updateCanvasCursor);

        btnUndo?.addEventListener('click', deps.history.performUndo);
        btnRedo?.addEventListener('click', deps.history.performRedo);
        btnPlaceNextAdjacent?.addEventListener('click', placeNextAdjacent);
        btnDeleteSelected?.addEventListener('click', deps.api.deleteSelectedItems);

        ctx.dom.modeBtns?.forEach((btn) => {
            btn.addEventListener('click', () => setToolMode(btn.dataset.mode || 'select'));
        });
        ctx.dom.tabBtnMasters?.addEventListener('click', () => switchLeftTab('masters'));
        ctx.dom.tabBtnCallouts?.addEventListener('click', () => switchLeftTab('callouts'));
        ctx.dom.calloutColorBtns?.forEach((btn) => {
            btn.addEventListener('click', () => {
                ctx.state.activeCalloutColor = btn.dataset.calloutColor || 'amber';
                ctx.dom.calloutColorBtns.forEach((b) => {
                    const active = b.dataset.calloutColor === ctx.state.activeCalloutColor;
                    b.classList.toggle('ring-2', active);
                    b.classList.toggle('ring-indigo-600', active);
                });
            });
        });

        btnRotateSelected?.addEventListener('click', () => {
            if (state.selectedItems.size !== 1) return;
            const sel = [...state.selectedItems.values()][0];
            if (sel.kind !== 'placement') return;
            const p = state.placements.find((item) => item.id === sel.id);
            const shapeMeta = p ? shapesMeta?.[p.shape] : null;
            if (p && !p.is_rotation_locked && shapeMeta?.is_rotatable) {
                deps.api.applySingleUpdate(p, { rotation: (parseInt(p.rotation, 10) + 45) % 360 });
            }
        });

        btnAlignLeft?.addEventListener('click', () => alignSelected('left'));
        btnAlignTop?.addEventListener('click', () => alignSelected('top'));
        btnPackVert?.addEventListener('click', () => alignSelected('pack_vert'));
        btnPackHoriz?.addEventListener('click', () => alignSelected('pack_horiz'));

        btnToggleHygiene?.addEventListener('click', () => {
            state.showHygiene = !state.showHygiene;
            btnToggleHygiene.textContent = state.showHygiene ? '💧 20m衛生圏 ON' : '💧 20m衛生圏 OFF';
            btnToggleHygiene.className = state.showHygiene
                ? 'px-2.5 py-1 bg-sky-600 text-white border border-sky-600 rounded-lg font-bold shadow-2xs transition cursor-pointer'
                : 'px-2.5 py-1 bg-white text-slate-600 border border-slate-300 rounded-lg font-bold shadow-2xs transition cursor-pointer';
            renderHygieneCirclesAndCheck(ctx);
        });

        btnToggleSnap?.addEventListener('click', () => {
            state.snapEnabled = !state.snapEnabled;
            btnToggleSnap.textContent = state.snapEnabled ? '🧲 吸着 ON' : '🧲 吸着 OFF';
            btnToggleSnap.className = state.snapEnabled
                ? 'px-2.5 py-1 bg-emerald-600 text-white border border-emerald-600 rounded-lg font-bold shadow-2xs transition cursor-pointer'
                : 'px-2.5 py-1 bg-white text-slate-600 border border-slate-300 rounded-lg font-bold shadow-2xs transition cursor-pointer';
        });

        bindZoomButtons(ctx);

        paletteStatusTabs.forEach((btn) => {
            btn.addEventListener('click', () => {
                state.paletteFilter = btn.dataset.filter || 'all';
                paletteStatusTabs.forEach((b) => {
                    const active = (b.dataset.filter || 'all') === state.paletteFilter;
                    b.className = active
                        ? 'palette-tab-btn py-1 rounded-md bg-white text-indigo-700 shadow-2xs cursor-pointer transition'
                        : 'palette-tab-btn py-1 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer transition';
                });
                deps.inspector.syncSidebarMasters();
            });
        });

        paletteParticipationFilter?.addEventListener('change', deps.inspector.syncSidebarMasters);
        paletteSearch?.addEventListener('input', deps.inspector.syncSidebarMasters);

        document.querySelectorAll('.master-palette-item').forEach((item) => {
            item.addEventListener('dragstart', (e) => {
                const mid = parseInt(item.dataset.masterId, 10);
                if (state.placements.some((p) => Number(p.booth_facility_master_id) === mid)) {
                    e.preventDefault();
                    return;
                }
                e.dataTransfer.setData('application/json', JSON.stringify({ booth_facility_master_id: mid }));
                e.dataTransfer.effectAllowed = 'copy';
            });

            item.addEventListener('click', () => {
                const mid = parseInt(item.dataset.masterId, 10);
                const found = state.placements.find((p) => Number(p.booth_facility_master_id) === mid);
                if (found) {
                    setPendingMaster(null);
                    focusOnPlacement(found);
                    return;
                }
                setPendingMaster(state.pendingMasterId === mid ? null : mid);
            });
        });

        document.querySelectorAll('.booth-callout-palette-item').forEach((item) => {
            item.addEventListener('dragstart', (e) => {
                e.dataTransfer.setData('application/json', JSON.stringify({ callout_kind: item.dataset.calloutKind || 'leader' }));
                e.dataTransfer.effectAllowed = 'copy';
            });
            item.addEventListener('click', () => {
                setToolMode(item.dataset.calloutKind === 'note' ? 'place_note' : 'place_callout');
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

            if (data.callout_kind) {
                const isNote = data.callout_kind === 'note';
                const sc = getSvgCoords(ctx, e.clientX, e.clientY);
                const bw = 76;
                const bh = 28;
                const boxX = isNote ? Math.round((sc.x - bw / 2) * 100) / 100 : Math.round((sc.x + 14) * 100) / 100;
                const boxY = isNote ? Math.round((sc.y - bh / 2) * 100) / 100 : Math.round((sc.y - 34) * 100) / 100;
                const created = await deps.api.apiCreateCallout(
                    {
                        show_leader: !isNote,
                        anchor_x: isNote ? boxX : Math.round(sc.x * 100) / 100,
                        anchor_y: isNote ? boxY : Math.round(sc.y * 100) / 100,
                        box_x: boxX,
                        box_y: boxY,
                        box_width: bw,
                        box_height: bh,
                        title: isNote ? 'メモ' : '注意事項',
                        body: isNote ? 'メモ本文を入力' : '設営・運用上の注意',
                        color_theme: isNote ? 'slate' : (state.activeCalloutColor || 'amber'),
                    },
                    true,
                );
                if (created) deps.inspector.openInlineCalloutEditor(created);
                return;
            }

            const mid = Number(data.booth_facility_master_id);
            if (!mid) return;
            if (state.placements.some((p) => Number(p.booth_facility_master_id) === mid)) {
                showToast(ctx, 'このマスターは既に白地図へ配置済みです');
                return;
            }

            const meta = ctx.mastersMeta?.[String(mid)];
            if (!meta) return;

            const sc = getSvgCoords(ctx, e.clientX, e.clientY);
            const w = parseFloat(meta.default_width) || 13.86;
            const h = parseFloat(meta.default_height) || 13.86;
            let posX = sc.x - w / 2;
            let posY = sc.y - h / 2;
            if (state.snapEnabled && !e.altKey) {
                const snapped = computeSnap(ctx, null, posX, posY, w, h);
                posX = snapped.x;
                posY = snapped.y;
                clearGuideLines(ctx);
            }
            const inStreet = isAlongStreet(posX, posY, w);
            const created = await deps.api.apiCreatePlacement(
                {
                    booth_facility_master_id: mid,
                    pos_x: Math.round(posX * 100) / 100,
                    pos_y: Math.round(posY * 100) / 100,
                    rotation: 0,
                    is_rotation_locked: inStreet,
                },
                true,
            );
            if (created && state.pendingMasterId === mid) {
                setPendingMaster(null);
            }
        });

        updateCanvasCursor();
    }

    return {
        handleNodeMouseDown,
        handleCalloutAnchorMouseDown,
        handleCalloutResizeMouseDown,
        focusOnPlacement,
        focusOnCallout,
        placeNextAdjacent,
        alignSelected,
        bindInteractionEvents,
        handleInitialUrlIntent,
    };
}
