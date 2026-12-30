import { hideTooltip, moveTooltip, showTextTooltip } from '../../core/tooltip.js';
import { bindCalloutInspectorEvents, populateCalloutInspector } from '../../shared/callout-inspector.js';
import { openInlineCalloutBodyEditor } from '../../shared/callout-renderer.js';
import { resolvePlacementColor } from './constants.js';
import { itemKey, showToast } from './context.js';
import { syncSidebarCallouts as syncCallouts, syncSidebarMasters as syncMasters } from './palette-sidebar.js';

/**
 * 選択管理・右インスペクタ・左マスターパレット／吹き出し同期・ツールチップ・インライン編集
 */
export function createInspector(ctx, deps) {
    function getMetaForPlacement(placement) {
        if (!placement?.booth_facility_master_id) return null;
        return ctx.mastersMeta?.[String(placement.booth_facility_master_id)] || null;
    }

    function refreshChangedNodes(prevMap, nextMap) {
        const changedPlacements = new Set();
        const changedCallouts = new Set();
        const collect = (map) => {
            if (!map) return;
            map.forEach((item) => {
                if (item.kind === 'placement') changedPlacements.add(item.id);
                else if (item.kind === 'callout') changedCallouts.add(item.id);
            });
        };
        collect(prevMap);
        collect(nextMap);

        changedPlacements.forEach((id) => {
            const p = ctx.state.placements.find((item) => item.id === id);
            if (p) deps.renderer.renderPlacementNode(p);
        });
        changedCallouts.forEach((id) => {
            const c = ctx.state.callouts.find((item) => item.id === id);
            if (c) deps.renderer.renderCalloutNode(c);
        });
    }

    function setSingleSelection(kind, id) {
        ctx.state.inspLabelBefore = null;
        const prev = new Map(ctx.state.selectedItems);
        ctx.state.selectedItems.clear();
        if (id !== null && id !== undefined) {
            ctx.state.selectedItems.set(itemKey(kind, id), { kind, id });
        }
        refreshChangedNodes(prev, ctx.state.selectedItems);
        updateInspector();
        syncSidebarCallouts();
    }

    function toggleSelection(kind, id) {
        ctx.state.inspLabelBefore = null;
        const prev = new Map(ctx.state.selectedItems);
        const k = itemKey(kind, id);
        if (ctx.state.selectedItems.has(k)) ctx.state.selectedItems.delete(k);
        else ctx.state.selectedItems.set(k, { kind, id });
        refreshChangedNodes(prev, ctx.state.selectedItems);
        updateInspector();
        syncSidebarCallouts();
    }

    function clearSelection() {
        ctx.state.inspLabelBefore = null;
        if (ctx.state.selectedItems.size === 0) return;
        const prev = new Map(ctx.state.selectedItems);
        ctx.state.selectedItems.clear();
        refreshChangedNodes(prev, ctx.state.selectedItems);
        updateInspector();
        syncSidebarCallouts();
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
            inspCallout,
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
        const selCount = state.selectedItems.size;
        const selectedPlacementsCount = [...state.selectedItems.values()].filter((it) => it.kind === 'placement').length;

        if (btnPlaceNextAdjacent) btnPlaceNextAdjacent.disabled = selCount !== 1;
        if (btnDeleteSelected) btnDeleteSelected.disabled = selCount === 0;
        if (btnAlignLeft) btnAlignLeft.disabled = selectedPlacementsCount < 2;
        if (btnAlignTop) btnAlignTop.disabled = selectedPlacementsCount < 2;
        if (btnPackVert) btnPackVert.disabled = selectedPlacementsCount < 2;
        if (btnPackHoriz) btnPackHoriz.disabled = selectedPlacementsCount < 2;
        if (btnUndo) btnUndo.disabled = state.undoStack.length === 0;
        if (btnRedo) btnRedo.disabled = state.redoStack.length === 0;

        if (selCount === 0) {
            if (inspBadge) inspBadge.classList.add('hidden');
            inspEmpty?.classList.remove('hidden');
            inspSingle?.classList.add('hidden');
            inspMulti?.classList.add('hidden');
            inspCallout?.classList.add('hidden');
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
            inspCallout?.classList.add('hidden');
            inspMulti?.classList.remove('hidden');
            if (btnRotateSelected) btnRotateSelected.disabled = true;
            return;
        }

        const singleSel = [...state.selectedItems.values()][0];
        if (singleSel.kind === 'callout') {
            const c = state.callouts.find((item) => item.id === singleSel.id);
            if (!c) return;
            if (inspBadge) {
                inspBadge.textContent = c.title || (c.show_leader === false ? '独立メモ' : '吹き出し');
                inspBadge.classList.remove('hidden');
            }
            inspEmpty?.classList.add('hidden');
            inspSingle?.classList.add('hidden');
            inspMulti?.classList.add('hidden');
            inspCallout?.classList.remove('hidden');
            if (btnRotateSelected) btnRotateSelected.disabled = true;

            let targetLabel = '';
            if (c.target_placement_id) {
                const tp = state.placements.find((p) => p.id === c.target_placement_id);
                targetLabel = tp ? `${tp.code || tp.display_text || '配置'} へ追従中` : '配置へ追従中';
            }
            populateCalloutInspector(c, targetLabel);
            return;
        }

        const p = state.placements.find((item) => item.id === singleSel.id);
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
        inspCallout?.classList.add('hidden');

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

    const syncSidebarMasters = () => syncMasters(ctx);
    const syncSidebarCallouts = () => syncCallouts(ctx, deps);
    const moveHoverTooltip = (e) => moveTooltip(ctx, e);

    function showCalloutHoverTooltip(e, c) {
        if (ctx.state.isMoving || ctx.state.calloutAnchorDragId || ctx.state.calloutResizeId) return;
        const icon = c.show_leader === false ? '📝' : '💬';
        showTextTooltip(ctx, e, `${icon} ${c.title ? `${c.title}: ` : ''}${c.body || ''}`);
    }

    function openInlineCalloutEditor(callout) {
        openInlineCalloutBodyEditor(ctx, callout, (c, nextBody) => {
            return deps.api.applyCalloutUpdate(c, { body: nextBody }, true);
        });
    }

    function showHoverTooltip(e, p) {
        if (ctx.state.isMoving || ctx.state.isResizing) return;
        const meta = getMetaForPlacement(p);
        const shapeName = ctx.shapesMeta?.[p.shape]?.name || p.shape;
        const loc = meta?.location_description ? ` | 📍${meta.location_description}` : '';

        const text = meta
            ? `${p.code ? `${p.code}: ` : ''}${meta.display_name} (${meta.category_label})${loc} [${shapeName}]`
            : `${p.display_text || '—'} [${shapeName}]`;

        showTextTooltip(ctx, e, text);
    }

    const hideHoverTooltip = () => hideTooltip(ctx);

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
            btnBoothAddCallout,
        } = ctx.dom;

        const getSingleSelected = () => {
            if (ctx.state.selectedItems.size !== 1) return null;
            const s = [...ctx.state.selectedItems.values()][0];
            if (s.kind !== 'placement') return null;
            return ctx.state.placements.find((p) => p.id === s.id) || null;
        };

        const getSingleSelectedCallout = () => {
            if (ctx.state.selectedItems.size !== 1) return null;
            const s = [...ctx.state.selectedItems.values()][0];
            if (s.kind !== 'callout') return null;
            return ctx.state.callouts.find((c) => c.id === s.id) || null;
        };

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
                if (!ctx.state.selectedItems.has(itemKey('placement', p.id))) return false;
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

        btnBoothAddCallout?.addEventListener('click', () => {
            const p = getSingleSelected();
            if (!p) return;
            const cx = (parseFloat(p.pos_x) || 0) + (parseFloat(p.width) || 14) / 2;
            const cy = (parseFloat(p.pos_y) || 0) + (parseFloat(p.height) || 14) / 2;
            deps.api.apiCreateCallout(
                {
                    target_placement_id: p.id,
                    show_leader: true,
                    anchor_x: Math.round(cx * 100) / 100,
                    anchor_y: Math.round(cy * 100) / 100,
                    box_x: Math.round((parseFloat(p.pos_x) + parseFloat(p.width) + 14) * 100) / 100,
                    box_y: Math.round((parseFloat(p.pos_y) - 24) * 100) / 100,
                    title: p.code || p.display_text || '注意事項',
                    body: '設営・運用上の注意',
                    color_theme: ctx.state.activeCalloutColor || 'amber',
                },
                true,
            );
        });

        bindCalloutInspectorEvents({
            getSelectedCallout: getSingleSelectedCallout,
            onUpdate: (c, patch) => deps.api.applyCalloutUpdate(c, patch, true),
            onUnlink: (c) => deps.api.applyCalloutUpdate(c, { target_placement_id: null }, true),
            onDelete: (c) => deps.api.apiDeleteCallout(c.id, true, true),
        });

        btnMultiDelete?.addEventListener('click', () => {
            deps.api.deleteSelectedItems();
        });
    }

    return {
        setSingleSelection,
        toggleSelection,
        clearSelection,
        refreshChangedNodes,
        updateInspector,
        syncSidebarMasters,
        syncSidebarCallouts,
        showHoverTooltip,
        showCalloutHoverTooltip,
        moveHoverTooltip,
        hideHoverTooltip,
        openInlineTextEditor,
        openInlineCalloutEditor,
        bindInspectorEvents,
    };
}
