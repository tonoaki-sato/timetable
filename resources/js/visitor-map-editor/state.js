/**
 * 来場者マップエディタ 状態管理＆Undoスタック
 */
export function createEditorState(initialData, routes, canEdit) {
    return {
        data: initialData,
        routes,
        canEdit,
        activeSection: 'north',
        selectedSpotId: null,
        selectedFacilityId: null,
        swapMode: false,
        swapFirstSpotId: null,
        snapEnabled: true,
        zoom: 1.0,
        undoStack: [],
        listeners: [],

        subscribe(fn) {
            this.listeners.push(fn);
        },

        notify(reason = 'update') {
            this.listeners.forEach((fn) => fn(this, reason));
        },

        setData(newData, reason = 'data') {
            this.data = newData;
            this.notify(reason);
        },

        pushUndo(entry) {
            this.undoStack.push(entry);
            if (this.undoStack.length > 25) {
                this.undoStack.shift();
            }
            this.notify('undo-stack');
        },

        popUndo() {
            const entry = this.undoStack.pop();
            this.notify('undo-stack');
            return entry;
        },

        getSelectedSpot() {
            return (this.data.spots || []).find((s) => s.id === this.selectedSpotId) || null;
        },

        getSelectedFacility() {
            return (this.data.facilities || []).find((f) => f.id === this.selectedFacilityId) || null;
        },
    };
}
