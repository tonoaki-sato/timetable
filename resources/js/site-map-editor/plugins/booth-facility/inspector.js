import { resolvePlacementColor } from './constants.js';
import { showToast } from './context.js';

/**
 * 選択管理・右インスペクタ・左マスターパレット同期・ツールチップ・インラインラベル上書き編集
 */
export function createInspector(ctx, deps) {
    function getMetaForPlacement(placement) {
        if (!placement?.booth_facility_master_id) return null;
        return ctx.mastersMeta?.[String(placement.booth_facility_master_id)] || null;
    }

    function refreshChangedNodes(prevSet, nextSet) {
        const allChanged = new Set([...prevSet, ...nextSet]);
        allChanged.forEach((id) => {
            const p = ctx.state.placements.find((item) => item.id === id);
            if (p) deps.renderer.renderPlacementNode(p);
        });
    }

    function setSingleSelection(id) {
        ctx.state.inspLabelBefore = null;
        const prev = new Set(ctx.state.selectedIds);
        ctx.state.selectedIds.clear();
        if (id !== null) ctx.state.selectedIds.add(id);
        refreshChangedNodes(prev, ctx.state.selectedIds);
        updateInspector();
    }

    function toggleSelection(id) {
        ctx.state.inspLabelBefore = null;
        const prev = new Set(ctx.state.selectedIds);
        if (ctx.state.selectedIds.has(id)) ctx.state.selectedIds.delete(id);
        else ctx.state.selectedIds.add(id);
        refreshChangedNodes(prev, ctx.state.selectedIds);
        updateInspector();
    }

    function clearSelection() {
        ctx.state.inspLabelBefore = null;
        if (ctx.state.selectedIds.size === 0) return;
        const prev = new Set(ctx.state.selectedIds);
        ctx.state.selectedIds.clear();
        refreshChangedNodes(prev, ctx.state.selectedIds);
        updateInspector();
    }

    function renderMasterCard(placement, meta) {
        const {
            inspMasterCategory,
            inspMasterName,
            inspMasterParticipationDay,
            inspMasterArea,
            inspMasterEditLink,
        } = ctx.dom;

        if (inspMasterCategory) {
            inspMasterCategory.textContent = meta ? `${meta.category_icon || ''} ${meta.category_label || ''}`.trim() : '—';
        }
        if (inspMasterName) inspMasterName.textContent = meta?.display_name || placement.display_text || '—';
        if (inspMasterParticipationDay) {
            const pIcon = meta?.participation_day_icon || '';
            const pLabel = meta?.participation_day_label || placement.booth_facility_master?.participation_day_label || '両日';
            inspMasterParticipationDay.textContent = `参加日程: ${pIcon} ${pLabel}`.trim();
        }
        if (inspMasterArea) inspMasterArea.textContent = meta?.area_name || 'エリア未設定';
        if (inspMasterEditLink) {
            inspMasterEditLink.href = meta?.edit_url || ctx.config.mastersIndexUrl || '#';
        }
    }

    function updateInspector() {
        const {
            btnPlaceNextAdjacent,
            btnDeleteSelected,
            btnAlignLeft,
            btnAlignTop,
            btnPackVert,
            btnPackHoriz,
            btnUndo,
            btnRedo,
            btnRotateSelected,
            inspBadge,
            inspEmpty,
            inspSingle,
            inspMulti,
            inspPlacementCode,
            inspLabelOverride,
            inspLabelLockedNotice,
            inspFontSize,
            inspShape,
            inspPictogramNotice,
            inspColorStatus,
            inspColorControls,
            inspColorSwatches,
            inspColorPicker,
            btnInspColorReset,
            inspColorPictogramNotice,
            inspPosX,
            inspPosY,
            inspWidth,
            inspHeight,
            inspRotation,
            inspRotationLocked,
            inspHygieneSection,
            inspShowHygieneCircle,
            inspArcStart,
            inspArcEnd,
        } = ctx.dom;

        const { state, shapesMeta } = ctx;
        const selCount = state.selectedIds.size;

        if (btnPlaceNextAdjacent) btnPlaceNextAdjacent.disabled = selCount !== 1;
        if (btnDeleteSelected) btnDeleteSelected.disabled = selCount === 0;
        if (btnAlignLeft) btnAlignLeft.disabled = selCount < 2;
        if (btnAlignTop) btnAlignTop.disabled = selCount < 2;
        if (btnPackVert) btnPackVert.disabled = selCount < 2;
        if (btnPackHoriz) btnPackHoriz.disabled = selCount < 2;
        if (btnUndo) btnUndo.disabled = state.undoStack.length === 0;
        if (btnRedo) btnRedo.disabled = state.redoStack.length === 0;

        if (selCount === 0) {
            if (inspBadge) inspBadge.classList.add('hidden');
            inspEmpty?.classList.remove('hidden');
            inspSingle?.classList.add('hidden');
            inspMulti?.classList.add('hidden');
            if (btnRotateSelected) btnRotateSelected.disabled = true;
            return;
        }

        if (selCount > 1) {
            if (inspBadge) {
                inspBadge.textContent = `${selCount}件選択`;
                inspBadge.classList.remove('hidden');
            }
            inspEmpty?.classList.add('hidden');
            inspSingle?.classList.add('hidden');
            inspMulti?.classList.remove('hidden');
            if (btnRotateSelected) btnRotateSelected.disabled = true;
            return;
        }

        const sid = [...state.selectedIds][0];
        const p = state.placements.find((item) => item.id === sid);
        if (!p) return;

        const meta = getMetaForPlacement(p);
        const shapeMeta = shapesMeta?.[p.shape] || {};

        if (inspBadge) {
            inspBadge.textContent = p.code || p.display_text || '1件選択';
            inspBadge.classList.remove('hidden');
        }
        inspEmpty?.classList.add('hidden');
        inspSingle?.classList.remove('hidden');
        inspMulti?.classList.add('hidden');

        renderMasterCard(p, meta);

        if (inspPlacementCode) {
            inspPlacementCode.value = p.code || '';
        }

        if (inspLabelOverride) {
            const locked = Boolean(p.is_display_text_locked);
            inspLabelOverride.value = locked ? '' : (p.label_override || '');
            inspLabelOverride.disabled = locked;
            inspLabelOverride.classList.toggle('opacity-60', locked);
            inspLabelOverride.classList.toggle('cursor-not-allowed', locked);
            inspLabelLockedNotice?.classList.toggle('hidden', !locked);
        }

        if (inspFontSize) inspFontSize.value = p.font_size ?? '';

        const isPictogram = Boolean(shapeMeta.is_pictogram || meta?.is_pictogram);
        if (inspShape) {
            inspShape.classList.toggle('hidden', isPictogram);
            inspPictogramNotice?.classList.toggle('hidden', !isPictogram);
            if (!isPictogram) {
                inspShape.value = p.shape;
            }
        }

        if (inspColorStatus) {
            const hasOverride = !isPictogram && Boolean(p.color_override);
            inspColorStatus.textContent = isPictogram ? '固定' : hasOverride ? '手動変更' : '自動';
            inspColorStatus.className = hasOverride
                ? 'text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200'
                : 'text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200';
        }
        inspColorControls?.classList.toggle('hidden', isPictogram);
        inspColorPictogramNotice?.classList.toggle('hidden', !isPictogram);
        if (!isPictogram) {
            const activeColor = p.color_override || p.color_theme;
            inspColorSwatches?.forEach((btn) => {
                const isMatch = btn.dataset.colorValue === activeColor;
                btn.classList.toggle('ring-2', isMatch);
                btn.classList.toggle('ring-indigo-600', isMatch);
                btn.classList.toggle('ring-offset-1', isMatch);
            });
            if (inspColorPicker) {
                inspColorPicker.value = resolvePlacementColor(p.color_theme).stroke;
            }
            if (btnInspColorReset) {
                btnInspColorReset.disabled = !p.color_override;
            }
        }

        if (inspPosX) inspPosX.value = parseFloat(p.pos_x).toFixed(2);
        if (inspPosY) inspPosY.value = parseFloat(p.pos_y).toFixed(2);

        const isResizable = Boolean(shapeMeta.is_resizable);
        if (inspWidth) {
            inspWidth.value = parseFloat(p.width).toFixed(2);
            inspWidth.disabled = !isResizable;
        }
        if (inspHeight) {
            inspHeight.value = parseFloat(p.height).toFixed(2);
            inspHeight.disabled = !isResizable;
        }

        const canRotate = Boolean(shapeMeta.is_rotatable) && !p.is_rotation_locked;
        if (btnRotateSelected) btnRotateSelected.disabled = !canRotate;
        if (inspRotation) {
            inspRotation.disabled = !canRotate;
            inspRotation.value = String((Math.round((parseInt(p.rotation, 10) || 0) / 45) * 45) % 360);
        }
        if (inspRotationLocked) {
            inspRotationLocked.checked = Boolean(p.is_rotation_locked);
            inspRotationLocked.disabled = !shapeMeta.is_rotatable;
        }

        if (inspHygieneSection) {
            if (p.has_hygiene_circle) {
                inspHygieneSection.classList.remove('hidden');
                if (inspShowHygieneCircle) inspShowHygieneCircle.checked = p.show_hygiene_circle !== false;
                if (inspArcStart) inspArcStart.value = p.arc_start_angle ?? 0;
                if (inspArcEnd) inspArcEnd.value = p.arc_end_angle ?? 360;
            } else {
                inspHygieneSection.classList.add('hidden');
            }
        }
    }

    function syncSidebarMasters() {
        const { paletteParticipationFilter, paletteSearch, paletteCountBadge } = ctx.dom;
        const placementByMasterId = new Map(
            ctx.state.placements.map((p) => [String(p.booth_facility_master_id), p])
        );
        const selectedParticipation = (paletteParticipationFilter?.value || '').trim();
        const kw = (paletteSearch?.value || '').trim().toLowerCase();
        const filterMode = ctx.state.paletteFilter || 'all';
        const pendingId = ctx.state.pendingMasterId ? String(ctx.state.pendingMasterId) : null;

        const allItems = document.querySelectorAll('.master-palette-item');
        let placedTotal = 0;

        allItems.forEach((el) => {
            const id = el.dataset.masterId;
            const placement = placementByMasterId.get(id) || null;
            const placed = placement !== null;
            const isPending = !placed && pendingId === id;
            if (placed) placedTotal++;

            el.draggable = !placed;
            el.classList.toggle('opacity-70', placed);
            el.classList.toggle('ring-2', isPending);
            el.classList.toggle('ring-indigo-500', isPending);
            el.classList.toggle('bg-indigo-50', isPending);
            el.classList.toggle('border-indigo-400', isPending);
            el.classList.toggle('cursor-grab', !placed);
            el.classList.toggle('cursor-pointer', placed);

            const codeBadge = el.querySelector('.palette-code-badge');
            if (codeBadge) {
                const codeText = (placement?.code || '').trim();
                codeBadge.textContent = codeText;
                codeBadge.classList.toggle('hidden', codeText === '');
            }

            const badge = el.querySelector('.palette-placement-badge');
            if (badge) {
                if (isPending) {
                    badge.textContent = '配置中...';
                    badge.className = 'palette-placement-badge shrink-0 px-1.5 py-0.5 rounded text-[9px] font-bold bg-indigo-600 text-white';
                } else if (placed) {
                    badge.textContent = '配置済';
                    badge.className = 'palette-placement-badge shrink-0 px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200';
                } else {
                    badge.textContent = '未配置';
                    badge.className = 'palette-placement-badge shrink-0 px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-100 text-slate-500 border border-slate-200';
                }
            }

            const pDay = el.dataset.participationDays || 'both';
            const participationMatch =
                !selectedParticipation ||
                (selectedParticipation === 'day1_active' && (pDay === 'both' || pDay === 'day1')) ||
                (selectedParticipation === 'day2_active' && (pDay === 'both' || pDay === 'day2')) ||
                pDay === selectedParticipation;
            const searchHaystack = `${el.dataset.search || ''} ${(placement?.code || '').toLowerCase()}`;
            const textMatch = !kw || searchHaystack.includes(kw);
            const statusMatch =
                filterMode === 'all' ||
                (filterMode === 'placed' && placed) ||
                (filterMode === 'unplaced' && !placed);

            el.classList.toggle('hidden', !(participationMatch && textMatch && statusMatch));
        });

        document.querySelectorAll('.master-area-group').forEach((groupEl) => {
            const visibleChildren = groupEl.querySelectorAll('.master-palette-item:not(.hidden)');
            groupEl.classList.toggle('hidden', visibleChildren.length === 0);
        });

        if (paletteCountBadge) {
            paletteCountBadge.textContent = `${placedTotal}/${allItems.length} 配置済`;
        }
    }

    function moveHoverTooltip(e) {
        const { hoverTooltip, canvasContainer } = ctx.dom;
        if (!hoverTooltip || hoverTooltip.classList.contains('hidden')) return;
        const rect = canvasContainer.getBoundingClientRect();
        hoverTooltip.style.left = `${e.clientX - rect.left + 12}px`;
        hoverTooltip.style.top = `${e.clientY - rect.top + 12}px`;
    }

    function showHoverTooltip(e, p) {
        const { hoverTooltip } = ctx.dom;
        if (!hoverTooltip || ctx.state.isMoving || ctx.state.isResizing) return;
        const meta = getMetaForPlacement(p);
        const shapeName = ctx.shapesMeta?.[p.shape]?.name || p.shape;
        const loc = meta?.location_description ? ` | 📍${meta.location_description}` : '';

        hoverTooltip.textContent = meta
            ? `${p.code ? `${p.code}: ` : ''}${meta.display_name} (${meta.category_label})${loc} [${shapeName}]`
            : `${p.display_text || '—'} [${shapeName}]`;

        hoverTooltip.classList.remove('hidden');
        moveHoverTooltip(e);
    }

    function hideHoverTooltip() {
        ctx.dom.hoverTooltip?.classList.add('hidden');
    }

    function openInlineTextEditor(placement) {
        if (placement.is_display_text_locked) {
            showToast(ctx, '通りブースコード（A01/B01等）および設備ピクトグラムの図面表記は図面コード固定です');
            return;
        }

        const { inlineEditor, svgContainer, canvasContainer } = ctx.dom;
        if (!inlineEditor) return;
        const svg = svgContainer.querySelector('svg');
        if (!svg) return;

        const pt = svg.createSVGPoint();
        pt.x = parseFloat(placement.pos_x) + parseFloat(placement.width) / 2;
        pt.y = parseFloat(placement.pos_y) + parseFloat(placement.height) / 2;
        const screenPt = pt.matrixTransform(svg.getScreenCTM());
        const rect = canvasContainer.getBoundingClientRect();

        inlineEditor.value = placement.label_override || '';
        inlineEditor.style.width = '120px';
        inlineEditor.style.left = `${screenPt.x - rect.left - 60}px`;
        inlineEditor.style.top = `${screenPt.y - rect.top - 22}px`;
        inlineEditor.classList.remove('hidden');
        inlineEditor.focus();
        inlineEditor.select();

        const commit = async () => {
            inlineEditor.classList.add('hidden');
            inlineEditor.onblur = null;
            inlineEditor.onkeydown = null;
            const nextVal = inlineEditor.value.trim();
            if (nextVal !== (placement.label_override || '')) {
                await deps.api.applySingleUpdate(placement, { label_override: nextVal || null }, true);
            }
        };

        inlineEditor.onblur = commit;
        inlineEditor.onkeydown = (ev) => {
            if (ev.key === 'Enter' && !ev.shiftKey) {
                ev.preventDefault();
                commit();
            } else if (ev.key === 'Escape') {
                inlineEditor.classList.add('hidden');
                inlineEditor.onblur = null;
            }
        };
    }

    function bindInspectorEvents() {
        const {
            inspPlacementCode,
            inspLabelOverride,
            inspFontSize,
            inspShape,
            inspColorSwatches,
            inspColorPicker,
            btnInspColorReset,
            bulkColorSwatches,
            bulkColorPicker,
            btnBulkColorReset,
            inspPosX,
            inspPosY,
            inspWidth,
            inspHeight,
            inspRotation,
            inspRotationLocked,
            inspShowHygieneCircle,
            inspArcStart,
            inspArcEnd,
            btnInspRemove,
            btnMultiDelete,
        } = ctx.dom;

        const getSingleSelected = () =>
            ctx.state.selectedIds.size === 1
                ? ctx.state.placements.find((p) => p.id === [...ctx.state.selectedIds][0])
                : null;

        if (inspPlacementCode) {
            const commitCode = () => {
                const p = getSingleSelected();
                if (!p) return;
                const nextCode = inspPlacementCode.value.trim().toUpperCase() || null;
                inspPlacementCode.value = nextCode || '';
                if ((p.code || null) === nextCode) return;
                deps.api.applySingleUpdate(p, { code: nextCode }, true);
            };
            inspPlacementCode.addEventListener('change', commitCode);
            inspPlacementCode.addEventListener('keydown', (ev) => {
                if (ev.key === 'Enter') {
                    ev.preventDefault();
                    commitCode();
                }
            });
        }

        if (inspLabelOverride) {
            inspLabelOverride.addEventListener('input', () => {
                const p = getSingleSelected();
                if (!p || p.is_display_text_locked) return;

                if (ctx.state.inspLabelBefore === null) {
                    ctx.state.inspLabelBefore = p.label_override;
                }
                const origLabel = ctx.state.inspLabelBefore;
                const nextVal = inspLabelOverride.value.trim() || null;

                clearTimeout(ctx.state.inspTimer);
                ctx.state.inspTimer = setTimeout(() => {
                    const beforeOverride = [{ id: p.id, label_override: origLabel }];
                    ctx.state.inspLabelBefore = null;
                    deps.api.applySingleUpdate(p, { label_override: nextVal }, true, beforeOverride);
                }, 350);
            });
        }

        if (inspFontSize) {
            inspFontSize.addEventListener('change', () => {
                const p = getSingleSelected();
                if (p) {
                    deps.api.applySingleUpdate(p, { font_size: inspFontSize.value ? parseFloat(inspFontSize.value) : null }, true);
                }
            });
        }

        if (inspShape) {
            inspShape.addEventListener('change', () => {
                const p = getSingleSelected();
                if (!p || !inspShape.value) return;
                const nextMeta = ctx.shapesMeta?.[inspShape.value];
                const patch = { shape: inspShape.value };
                if (nextMeta && !nextMeta.is_resizable) {
                    patch.width = nextMeta.default_width;
                    patch.height = nextMeta.default_height;
                }
                deps.api.applySingleUpdate(p, patch, true);
            });
        }

        const applyBulkColorOverride = async (nextColor) => {
            const targets = ctx.state.placements.filter((p) => {
                if (!ctx.state.selectedIds.has(p.id)) return false;
                const sm = ctx.shapesMeta?.[p.shape];
                const meta = getMetaForPlacement(p);
                return !sm?.is_pictogram && !meta?.is_pictogram;
            });
            if (targets.length === 0) {
                showToast(ctx, '色変更できるオブジェクトが選択されていません');
                return;
            }
            const before = targets.map((p) => ({ id: p.id, color_override: p.color_override ?? null }));
            const items = targets.map((p) => ({ id: p.id, color_override: nextColor }));
            await deps.api.apiBulkUpdate(items, true, before);
            showToast(ctx, nextColor ? '選択オブジェクトの色を変更しました' : '選択オブジェクトの色を自動に戻しました');
        };

        inspColorSwatches?.forEach((btn) => {
            btn.addEventListener('click', () => {
                const p = getSingleSelected();
                if (!p) return;
                const nextColor = btn.dataset.colorValue || null;
                deps.api.applySingleUpdate(p, { color_override: nextColor }, true);
            });
        });

        inspColorPicker?.addEventListener('change', () => {
            const p = getSingleSelected();
            if (!p || !inspColorPicker.value) return;
            deps.api.applySingleUpdate(p, { color_override: inspColorPicker.value.toLowerCase() }, true);
        });

        btnInspColorReset?.addEventListener('click', () => {
            const p = getSingleSelected();
            if (!p || !p.color_override) return;
            deps.api.applySingleUpdate(p, { color_override: null }, true);
        });

        bulkColorSwatches?.forEach((btn) => {
            btn.addEventListener('click', () => {
                applyBulkColorOverride(btn.dataset.colorValue || null);
            });
        });

        bulkColorPicker?.addEventListener('change', () => {
            if (!bulkColorPicker.value) return;
            applyBulkColorOverride(bulkColorPicker.value.toLowerCase());
        });

        btnBulkColorReset?.addEventListener('click', () => {
            applyBulkColorOverride(null);
        });

        [
            [inspPosX, 'pos_x', null],
            [inspPosY, 'pos_y', null],
            [inspWidth, 'width', 1],
            [inspHeight, 'height', 1],
        ].forEach(([el, field, minVal]) => {
            if (!el) return;
            el.addEventListener('change', () => {
                const p = getSingleSelected();
                if (!p) return;
                let num = parseFloat(el.value);
                if (Number.isNaN(num)) return;
                if (minVal !== null) num = Math.max(minVal, num);
                deps.api.applySingleUpdate(p, { [field]: Math.round(num * 100) / 100 }, true);
            });
        });

        if (inspRotation) {
            inspRotation.addEventListener('change', () => {
                const p = getSingleSelected();
                if (p) deps.api.applySingleUpdate(p, { rotation: parseInt(inspRotation.value, 10) || 0 }, true);
            });
        }

        if (inspRotationLocked) {
            inspRotationLocked.addEventListener('change', () => {
                const p = getSingleSelected();
                if (p) deps.api.applySingleUpdate(p, { is_rotation_locked: inspRotationLocked.checked }, true);
            });
        }

        if (inspShowHygieneCircle) {
            inspShowHygieneCircle.addEventListener('change', () => {
                const p = getSingleSelected();
                if (p) deps.api.applySingleUpdate(p, { show_hygiene_circle: inspShowHygieneCircle.checked }, true);
            });
        }

        [
            [inspArcStart, 'arc_start_angle'],
            [inspArcEnd, 'arc_end_angle'],
        ].forEach(([el, field]) => {
            if (!el) return;
            el.addEventListener('change', () => {
                const p = getSingleSelected();
                if (!p) return;
                deps.api.applySingleUpdate(p, { [field]: parseInt(el.value, 10) || 0 }, true);
            });
        });

        btnInspRemove?.addEventListener('click', () => {
            const p = getSingleSelected();
            if (p) deps.api.apiDeletePlacement(p.id, true, true);
        });

        btnMultiDelete?.addEventListener('click', () => {
            deps.api.deleteSelectedPlacements();
        });
    }

    return {
        setSingleSelection,
        toggleSelection,
        clearSelection,
        refreshChangedNodes,
        updateInspector,
        syncSidebarMasters,
        showHoverTooltip,
        moveHoverTooltip,
        hideHoverTooltip,
        openInlineTextEditor,
        bindInspectorEvents,
    };
}
