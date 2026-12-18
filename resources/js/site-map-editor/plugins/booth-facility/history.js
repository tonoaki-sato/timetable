/**
 * Undo / Redo ヒストリー管理
 */
export function createHistory(ctx, deps) {
    function pushHistory(action) {
        ctx.state.undoStack.push(action);
        if (ctx.state.undoStack.length > 30) ctx.state.undoStack.shift();
        ctx.state.redoStack = [];
        deps.inspector.updateInspector();
    }

    async function applyHistoryAction(action, isUndo) {
        if (action.type === 'update') {
            const items = isUndo ? action.before : action.after;
            const singleItem = Array.isArray(items) && items.length === 1 ? items[0] : null;
            if (
                singleItem &&
                ('code' in singleItem ||
                    'label_override' in singleItem ||
                    'shape' in singleItem ||
                    'font_size' in singleItem ||
                    'color_override' in singleItem)
            ) {
                const target = ctx.state.placements.find((p) => p.id === singleItem.id);
                if (target) {
                    const { id: _id, ...patch } = singleItem;
                    await deps.api.applySingleUpdate(target, patch, false);
                }
            } else {
                await deps.api.apiBulkUpdate(items);
            }
        } else if (action.type === 'delete') {
            if (isUndo) {
                const created = await deps.api.apiCreatePlacement(action.snapshot);
                if (created) action.restoredId = created.id;
            } else {
                const targetId = action.restoredId || action.snapshot.id;
                await deps.api.apiDeletePlacement(targetId, false);
            }
        } else if (action.type === 'create') {
            if (isUndo) {
                await deps.api.apiDeletePlacement(action.created.id, false);
            } else {
                const reCreated = await deps.api.apiCreatePlacement(action.created);
                if (reCreated) action.created = reCreated;
            }
        } else if (action.type === 'create_callout') {
            if (isUndo) {
                await deps.api.apiDeleteCallout(action.created.id, false);
            } else {
                const reCreated = await deps.api.apiCreateCallout(action.created, false);
                if (reCreated) action.created = reCreated;
            }
        } else if (action.type === 'delete_callout') {
            if (isUndo) {
                const created = await deps.api.apiCreateCallout(action.snapshot, false);
                if (created) action.restoredId = created.id;
            } else {
                const targetId = action.restoredId || action.snapshot.id;
                await deps.api.apiDeleteCallout(targetId, false);
            }
        } else if (action.type === 'update_callout') {
            const c = ctx.state.callouts.find((it) => it.id === action.id);
            if (c) {
                await deps.api.applyCalloutUpdate(c, isUndo ? action.before : action.after, false);
            }
        }
    }

    async function performUndo() {
        const action = ctx.state.undoStack.pop();
        if (!action) return;
        ctx.state.redoStack.push(action);
        await applyHistoryAction(action, true);
        deps.inspector.updateInspector();
    }

    async function performRedo() {
        const action = ctx.state.redoStack.pop();
        if (!action) return;
        ctx.state.undoStack.push(action);
        await applyHistoryAction(action, false);
        deps.inspector.updateInspector();
    }

    return {
        pushHistory,
        performUndo,
        performRedo,
        applyHistoryAction,
    };
}
