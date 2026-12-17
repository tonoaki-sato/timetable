import { fitToScreen, getSvgCoords, updateTransform, zoomAround } from '../../../shared/svg-map-viewport.js';
import { COLOR_MAP } from './constants.js';
import { showToast } from './context.js';
import { renderHygieneCirclesAndCheck } from './hygiene.js';
import { clearGuideLines, computeSnap, isAlongStreet } from './snap.js';
import { createSvgEl, ensureLayers } from './svg-renderer.js';

/**
 * キャンバス操作・クリック配置・連番隣接配置・D&D・ショートカット・整列
 */
export function createInteractions(ctx, deps) {
    function updateCanvasCursor() {
        const { canvasContainer } = ctx.dom;
        if (!canvasContainer) return;
        const { state } = ctx;
        if (state.isPanning) {
            canvasContainer.style.cursor = 'grabbing';
        } else if (state.toolMode === 'pan' || state.spacePressed) {
            canvasContainer.style.cursor = 'grab';
        } else if (state.pendingMasterId) {
            canvasContainer.style.cursor = 'crosshair';
        } else {
            canvasContainer.style.cursor = 'default';
        }
    }

    function setToolMode(mode) {
        const { btnModeSelect, btnModePan } = ctx.dom;
        ctx.state.toolMode = mode;
        updateCanvasCursor();
        if (btnModeSelect && btnModePan) {
            btnModeSelect.className =
                mode === 'select'
                    ? 'px-2 py-1 rounded-md font-bold bg-indigo-600 text-white transition cursor-pointer'
                    : 'px-2 py-1 rounded-md font-bold text-slate-700 hover:bg-slate-200 transition cursor-pointer';
            btnModePan.className =
                mode === 'pan'
                    ? 'px-2 py-1 rounded-md font-bold bg-indigo-600 text-white transition cursor-pointer'
                    : 'px-2 py-1 rounded-md font-bold text-slate-700 hover:bg-slate-200 transition cursor-pointer';
        }
    }

    function clearGhostPreview() {
        clearGuideLines(ctx);
    }

    function renderGhostPreview(svgX, svgY, altKey = false) {
        const mid = ctx.state.pendingMasterId;
        if (!mid) return;
        const meta = ctx.mastersMeta?.[String(mid)];
        if (!meta) return;

        const w = parseFloat(meta.default_width) || 13.86;
        const h = parseFloat(meta.default_height) || 13.86;
        let x = svgX - w / 2;
        let y = svgY - h / 2;

        if (ctx.state.snapEnabled && !altKey) {
            const snapped = computeSnap(ctx, null, x, y, w, h);
            x = snapped.x;
            y = snapped.y;
        } else {
            clearGuideLines(ctx);
        }

        const layers = ensureLayers(ctx);
        if (!layers) return;
        const theme = COLOR_MAP[meta.default_color_theme] || COLOR_MAP.black;

        layers.overlays.appendChild(
            createSvgEl('rect', {
                x,
                y,
                width: w,
                height: h,
                fill: 'rgba(99, 102, 241, 0.14)',
                stroke: theme.stroke,
                'stroke-width': '0.9',
                'stroke-dasharray': '2.5 1.5',
                'pointer-events': 'none',
            }),
        );
        const label = createSvgEl('text', {
            x: x + w / 2,
            y: y + h / 2 + 2,
            'text-anchor': 'middle',
            'font-size': '5.5px',
            'font-weight': 'bold',
            fill: theme.text,
            'pointer-events': 'none',
        });
        label.textContent = meta.display_name || '';
        layers.overlays.appendChild(label);
    }

    function setPendingMaster(masterId) {
        ctx.state.pendingMasterId = masterId ? Number(masterId) : null;
        if (ctx.state.pendingMasterId) {
            if (ctx.state.toolMode === 'pan') setToolMode('select');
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

    function toggleToolMode() {
        const { state } = ctx;
        if (state.isMarquee) {
            state.isMarquee = false;
            ctx.dom.marqueeBox?.classList.add('hidden');
        }
        if (state.isMoving) {
            state.isMoving = false;
            clearGuideLines(ctx);
        }
        if (state.isResizing) {
            state.isResizing = false;
            state.resizeOrig = null;
        }
        if (state.isPanning) {
            state.isPanning = false;
        }
        setToolMode(state.toolMode === 'select' ? 'pan' : 'select');
    }

    function handleNodeMouseDown(e, placement) {
        const { state } = ctx;
        if (e.button !== 0 || state.toolMode === 'pan' || state.spacePressed || state.pendingMasterId) return;
        e.stopPropagation();

        const pid = placement.id;
        if (e.shiftKey) {
            deps.inspector.toggleSelection(pid);
        } else if (!state.selectedIds.has(pid)) {
            deps.inspector.setSingleSelection(pid);
        }

        state.isMoving = true;
        const sc = getSvgCoords(ctx, e.clientX, e.clientY);
        state.moveStartSvgX = sc.x;
        state.moveStartSvgY = sc.y;
        state.moveOrigPositions.clear();
        state.selectedIds.forEach((sid) => {
            const sp = state.placements.find((p) => p.id === sid);
            if (sp) {
                state.moveOrigPositions.set(sid, {
                    x: parseFloat(sp.pos_x),
                    y: parseFloat(sp.pos_y),
                    rot: sp.rotation,
                    locked: sp.is_rotation_locked,
                });
            }
        });
    }

    function parseCodeParts(code) {
        const m = String(code || '').trim().toUpperCase().match(/^([A-Z-]+?)0*(\d+)(?:-(\d+))?$/);
        if (!m) return null;
        return { prefix: m[1], number: parseInt(m[2], 10), sub: m[3] ? parseInt(m[3], 10) : 0 };
    }

    function findNextUnplacedMasterMeta(currentMeta) {
        if (!currentMeta) return null;
        const usedIds = new Set(ctx.state.placements.map((p) => Number(p.booth_facility_master_id)));
        const unplacedMetas = Object.values(ctx.mastersMeta || {}).filter((m) => !usedIds.has(Number(m.id)));
        if (unplacedMetas.length === 0) return null;

        return unplacedMetas.find((m) => m.area_id === currentMeta.area_id) || unplacedMetas[0] || null;
    }

    function suggestNextPlacementCode(sourceCode) {
        const parsed = parseCodeParts(sourceCode);
        if (!parsed) return null;
        const usedCodes = new Set(
            ctx.state.placements
                .map((p) => String(p.code || '').trim().toUpperCase())
                .filter(Boolean)
        );
        let num = parsed.number + 1;
        while (num <= 999) {
            const candidate = `${parsed.prefix}${String(num).padStart(2, '0')}`;
            if (!usedCodes.has(candidate)) {
                return candidate;
            }
            num += 1;
        }
        return null;
    }

    async function placeNextAdjacent() {
        if (ctx.state.selectedIds.size !== 1) return;
        const src = ctx.state.placements.find((p) => p.id === [...ctx.state.selectedIds][0]);
        if (!src) return;

        const srcMeta = ctx.mastersMeta?.[String(src.booth_facility_master_id)];
        const nextMeta = findNextUnplacedMasterMeta(srcMeta);
        if (!nextMeta) {
            showToast(ctx, '隣接配置できる次の未配置マスターが見つかりません');
            return;
        }

        const srcW = parseFloat(src.width);
        const srcH = parseFloat(src.height);
        const nextW = parseFloat(nextMeta.default_width) || srcW;
        const nextH = parseFloat(nextMeta.default_height) || srcH;
        const isVerticalColumn = isAlongStreet(parseFloat(src.pos_x), parseFloat(src.pos_y), srcW);
        const newX = isVerticalColumn ? parseFloat(src.pos_x) : parseFloat(src.pos_x) + srcW;
        const newY = isVerticalColumn ? parseFloat(src.pos_y) + srcH : parseFloat(src.pos_y);
        const inStreet = isAlongStreet(newX, newY, nextW);
        const nextCode = suggestNextPlacementCode(src.code);

        const created = await deps.api.apiCreatePlacement(
            {
                booth_facility_master_id: nextMeta.id,
                ...(nextCode ? { code: nextCode } : {}),
                pos_x: Math.round(newX * 100) / 100,
                pos_y: Math.round(newY * 100) / 100,
                width: nextW,
                height: nextH,
                rotation: src.rotation,
                is_rotation_locked: inStreet || src.is_rotation_locked,
            },
            true,
        );
        if (created) {
            const label = created.code ? `${created.code}: ${nextMeta.display_name}` : nextMeta.display_name;
            showToast(ctx, `「${label}」を隣接配置しました`);
        }
    }

    async function alignSelected(mode) {
        const nodes = ctx.state.placements.filter((p) => ctx.state.selectedIds.has(p.id));
        if (nodes.length < 2) return;

        const before = nodes.map((p) => ({ id: p.id, pos_x: p.pos_x, pos_y: p.pos_y }));
        const items = [];

        if (mode === 'left') {
            const minX = Math.min(...nodes.map((n) => parseFloat(n.pos_x)));
            nodes.forEach((n) => items.push({ id: n.id, pos_x: minX, pos_y: n.pos_y }));
        } else if (mode === 'top') {
            const minY = Math.min(...nodes.map((n) => parseFloat(n.pos_y)));
            nodes.forEach((n) => items.push({ id: n.id, pos_x: n.pos_x, pos_y: minY }));
        } else if (mode === 'pack_vert') {
            const sorted = [...nodes].sort((a, b) => parseFloat(a.pos_y) - parseFloat(b.pos_y));
            const baseX = parseFloat(sorted[0].pos_x);
            let curY = parseFloat(sorted[0].pos_y);
            sorted.forEach((n) => {
                items.push({ id: n.id, pos_x: baseX, pos_y: Math.round(curY * 100) / 100 });
                curY += parseFloat(n.height);
            });
        } else if (mode === 'pack_horiz') {
            const sorted = [...nodes].sort((a, b) => parseFloat(a.pos_x) - parseFloat(b.pos_x));
            let curX = parseFloat(sorted[0].pos_x);
            const baseY = parseFloat(sorted[0].pos_y);
            sorted.forEach((n) => {
                items.push({ id: n.id, pos_x: Math.round(curX * 100) / 100, pos_y: baseY });
                curX += parseFloat(n.width);
            });
        }

        await deps.api.apiBulkUpdate(items, true, before);
        showToast(ctx, '整列を適用しました');
    }

    function focusOnPlacement(placement) {
        const { canvasContainer } = ctx.dom;
        if (!placement || !canvasContainer) return;
        deps.inspector.setSingleSelection(placement.id);
        const rect = canvasContainer.getBoundingClientRect();
        ctx.state.scale = 3.0;
        ctx.state.x = rect.width / 2 - (parseFloat(placement.pos_x) + parseFloat(placement.width) / 2) * ctx.state.scale;
        ctx.state.y = rect.height / 2 - (parseFloat(placement.pos_y) + parseFloat(placement.height) / 2) * ctx.state.scale;
        updateTransform(ctx);
    }

    function handleInitialUrlIntent() {
        const params = new URLSearchParams(window.location.search);
        const focusMasterId = params.get('focus_master');
        const placeMasterId = params.get('place_master');

        if (focusMasterId) {
            const target = ctx.state.placements.find((p) => Number(p.booth_facility_master_id) === Number(focusMasterId));
            if (target) {
                focusOnPlacement(target);
            }
            return;
        }

        if (placeMasterId) {
            const mid = Number(placeMasterId);
            const existing = ctx.state.placements.find((p) => Number(p.booth_facility_master_id) === mid);
            if (existing) {
                focusOnPlacement(existing);
                return;
            }
            setPendingMaster(mid);
        }
    }

    function bindInteractionEvents() {
        const {
            canvasContainer,
            marqueeBox,
            inspPosX,
            inspPosY,
            inspWidth,
            inspHeight,
            btnModeSelect,
            btnModePan,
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

        canvasContainer.addEventListener('contextmenu', (e) => {
            const tag = e.target?.tagName?.toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
            e.preventDefault();
            toggleToolMode();
        });

        canvasContainer.addEventListener('mousedown', async (e) => {
            if (e.button !== 0) return;
            if (state.toolMode === 'pan' || state.spacePressed) {
                state.isPanning = true;
                state.panStartX = e.clientX - state.x;
                state.panStartY = e.clientY - state.y;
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

            state.isMarquee = true;
            state.marqueeStartClientX = e.clientX;
            state.marqueeStartClientY = e.clientY;
            if (!e.shiftKey) deps.inspector.clearSelection();
        });

        let mouseMoveRafId = null;
        let pendingMouseEvent = null;

        function processMouseMove(ev) {
            if (state.isPanning) {
                state.x = ev.clientX - state.panStartX;
                state.y = ev.clientY - state.panStartY;
                updateTransform(ctx, false);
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
                if (inspPosX) inspPosX.value = target.pos_x.toFixed(2);
                if (inspPosY) inspPosY.value = target.pos_y.toFixed(2);
                if (inspWidth) inspWidth.value = target.width.toFixed(2);
                if (inspHeight) inspHeight.value = target.height.toFixed(2);
                return;
            }

            if (state.isMoving) {
                const sc = getSvgCoords(ctx, ev.clientX, ev.clientY);
                const dx = sc.x - state.moveStartSvgX;
                const dy = sc.y - state.moveStartSvgY;

                if (state.selectedIds.size === 1) {
                    const sid = [...state.selectedIds][0];
                    const target = state.placements.find((p) => p.id === sid);
                    const orig = state.moveOrigPositions.get(sid);
                    if (target && orig) {
                        const snapped = ev.altKey
                            ? { x: orig.x + dx, y: orig.y + dy }
                            : computeSnap(ctx, sid, orig.x + dx, orig.y + dy, parseFloat(target.width), parseFloat(target.height));
                        target.pos_x = Math.round(snapped.x * 100) / 100;
                        target.pos_y = Math.round(snapped.y * 100) / 100;
                        deps.renderer.renderPlacementNode(target);
                        if (target.has_hygiene_circle) renderHygieneCirclesAndCheck(ctx);
                    }
                } else {
                    state.selectedIds.forEach((sid) => {
                        const target = state.placements.find((p) => p.id === sid);
                        const orig = state.moveOrigPositions.get(sid);
                        if (target && orig) {
                            target.pos_x = Math.round((orig.x + dx) * 100) / 100;
                            target.pos_y = Math.round((orig.y + dy) * 100) / 100;
                            deps.renderer.renderPlacementNode(target);
                        }
                    });
                }
            }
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
            if (state.pendingMasterId && !state.isPanning && state.toolMode !== 'pan' && !state.spacePressed) {
                const sc = getSvgCoords(ctx, e.clientX, e.clientY);
                renderGhostPreview(sc.x, sc.y, e.altKey);
            }
        });

        canvasContainer.addEventListener('mouseleave', () => {
            if (state.pendingMasterId) clearGhostPreview();
        });

        window.addEventListener('mousemove', (e) => {
            if (!state.isPanning && !state.isMarquee && !state.isResizing && !state.isMoving) return;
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
                state.isPanning = false;
                updateCanvasCursor();
                return;
            }

            if (state.isMarquee) {
                state.isMarquee = false;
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
                    const prev = new Set(state.selectedIds);
                    state.placements.forEach((p) => {
                        const px = parseFloat(p.pos_x);
                        const py = parseFloat(p.pos_y);
                        const pw = parseFloat(p.width);
                        const ph = parseFloat(p.height);
                        if (px + pw >= rx1 && px <= rx2 && py + ph >= ry1 && py <= ry2) {
                            state.selectedIds.add(p.id);
                        }
                    });
                    deps.inspector.refreshChangedNodes(prev, state.selectedIds);
                    deps.inspector.updateInspector();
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
                const updates = [];
                const before = [];
                state.selectedIds.forEach((sid) => {
                    const target = state.placements.find((p) => p.id === sid);
                    const orig = state.moveOrigPositions.get(sid);
                    if (target && orig && (target.pos_x !== orig.x || target.pos_y !== orig.y)) {
                        before.push({ id: sid, pos_x: orig.x, pos_y: orig.y, rotation: orig.rot, is_rotation_locked: orig.locked });
                        const inStreet = isAlongStreet(target.pos_x, target.pos_y, parseFloat(target.width));
                        const nextLocked = inStreet;
                        const nextRot = inStreet ? 0 : target.rotation;
                        target.is_rotation_locked = nextLocked;
                        target.rotation = nextRot;
                        updates.push({ id: sid, pos_x: target.pos_x, pos_y: target.pos_y, rotation: nextRot, is_rotation_locked: nextLocked });
                    }
                });
                if (updates.length === 1) {
                    const target = state.placements.find((p) => p.id === updates[0].id);
                    if (target) await deps.api.applySingleUpdate(target, updates[0], true, before);
                } else if (updates.length > 1) {
                    await deps.api.apiBulkUpdate(updates, true, before);
                }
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

        window.addEventListener('keydown', (e) => {
            const tag = document.activeElement?.tagName?.toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select') return;

            if (e.code === 'Space' && !state.spacePressed) {
                e.preventDefault();
                state.spacePressed = true;
                updateCanvasCursor();
            } else if (e.key === 'v' || e.key === 'V') {
                setToolMode('select');
            } else if (e.key === 'h' || e.key === 'H') {
                setToolMode('pan');
            } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.shiftKey) {
                e.preventDefault();
                deps.history.performUndo();
            } else if ((e.ctrlKey || e.metaKey) && (e.key.toLowerCase() === 'y' || (e.shiftKey && e.key.toLowerCase() === 'z'))) {
                e.preventDefault();
                deps.history.performRedo();
            } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'd') {
                e.preventDefault();
                placeNextAdjacent();
            } else if (e.key === 'Delete' || e.key === 'Backspace') {
                if (state.selectedIds.size > 0) {
                    e.preventDefault();
                    deps.api.deleteSelectedPlacements();
                }
            } else if (e.key === 'r' || e.key === 'R') {
                if (state.selectedIds.size === 1) {
                    const p = state.placements.find((item) => item.id === [...state.selectedIds][0]);
                    const shapeMeta = p ? shapesMeta?.[p.shape] : null;
                    if (p && !p.is_rotation_locked && shapeMeta?.is_rotatable) {
                        e.preventDefault();
                        deps.api.applySingleUpdate(p, { rotation: (parseInt(p.rotation, 10) + 45) % 360 });
                    }
                }
            } else if (['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(e.key) && state.selectedIds.size > 0) {
                e.preventDefault();
                const step = e.shiftKey ? 3.54 : 0.5;
                const dx = e.key === 'ArrowLeft' ? -step : e.key === 'ArrowRight' ? step : 0;
                const dy = e.key === 'ArrowUp' ? -step : e.key === 'ArrowDown' ? step : 0;
                state.selectedIds.forEach((sid) => {
                    const p = state.placements.find((item) => item.id === sid);
                    if (p) {
                        p.pos_x = Math.round((parseFloat(p.pos_x) + dx) * 100) / 100;
                        p.pos_y = Math.round((parseFloat(p.pos_y) + dy) * 100) / 100;
                        deps.renderer.renderPlacementNode(p);
                    }
                });
                renderHygieneCirclesAndCheck(ctx);
                clearTimeout(state.nudgeTimer);
                state.nudgeTimer = setTimeout(() => {
                    const items = [...state.selectedIds]
                        .map((sid) => {
                            const p = state.placements.find((item) => item.id === sid);
                            return p ? { id: p.id, pos_x: p.pos_x, pos_y: p.pos_y } : null;
                        })
                        .filter(Boolean);
                    deps.api.apiBulkUpdate(items, false);
                }, 350);
            } else if (e.key === 'Escape') {
                if (state.pendingMasterId) {
                    setPendingMaster(null);
                } else {
                    deps.inspector.clearSelection();
                }
            }
        });

        window.addEventListener('keyup', (e) => {
            if (e.code === 'Space') {
                state.spacePressed = false;
                updateCanvasCursor();
            }
        });

        btnModeSelect?.addEventListener('click', () => setToolMode('select'));
        btnModePan?.addEventListener('click', () => setToolMode('pan'));
        btnUndo?.addEventListener('click', deps.history.performUndo);
        btnRedo?.addEventListener('click', deps.history.performRedo);
        btnPlaceNextAdjacent?.addEventListener('click', placeNextAdjacent);
        btnDeleteSelected?.addEventListener('click', deps.api.deleteSelectedPlacements);

        btnRotateSelected?.addEventListener('click', () => {
            if (state.selectedIds.size !== 1) return;
            const p = state.placements.find((item) => item.id === [...state.selectedIds][0]);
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

        btnZoomIn?.addEventListener('click', () => {
            const r = canvasContainer.getBoundingClientRect();
            zoomAround(ctx, 1.25, r.left + r.width / 2, r.top + r.height / 2);
        });
        btnZoomOut?.addEventListener('click', () => {
            const r = canvasContainer.getBoundingClientRect();
            zoomAround(ctx, 0.8, r.left + r.width / 2, r.top + r.height / 2);
        });
        btnZoom100?.addEventListener('click', () => {
            const r = canvasContainer.getBoundingClientRect();
            state.scale = 1.0;
            state.x = (r.width - state.svgWidth) / 2;
            state.y = (r.height - state.svgHeight) / 2;
            updateTransform(ctx);
        });
        btnZoomFit?.addEventListener('click', () => fitToScreen(ctx));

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
    }

    return {
        setToolMode,
        toggleToolMode,
        handleNodeMouseDown,
        placeNextAdjacent,
        alignSelected,
        bindInteractionEvents,
        handleInitialUrlIntent,
    };
}
