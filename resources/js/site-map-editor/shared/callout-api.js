/**
 * 白地図エディタ3種（ブース設備・コーン・搬入動線）共通 吹き出し CRUD ヘルパー
 */

/**
 * @param {{
 *   getStoreUrl: () => string,
 *   getBaseUrl: () => string,
 *   request: (url: string, method: string, body?: unknown) => Promise<any>,
 *   getCallouts: () => Array<Record<string, any>>,
 *   setCallouts: (items: Array<Record<string, any>>) => void,
 *   snapshot: (callout: Record<string, any>) => Record<string, any>,
 *   clearLeaderTargets: (callout: Record<string, any>) => void,
 *   onCreated?: (callout: Record<string, any>, data: Record<string, any>, recordHistory: boolean) => void,
 *   onBeforeUpdate?: (callout: Record<string, any>) => void,
 *   onUpdated?: (callout: Record<string, any>, data: Record<string, any>, before: Record<string, any>, patch: Record<string, any>, recordHistory: boolean) => void,
 *   onUpdateError?: (callout: Record<string, any>, before: Record<string, any>, err: Error) => void,
 *   onCreateError?: (err: Error) => void,
 *   onDeleted?: (id: number, snapshot: Record<string, any>, data: Record<string, any>, recordHistory: boolean, refresh: boolean) => void,
 *   onDeleteError?: (err: Error) => void,
 * }} adapter
 */
export function createCalloutApi(adapter) {
    async function createCallout(payload, recordHistory = true) {
        const storeUrl = adapter.getStoreUrl();
        if (!storeUrl) return null;

        try {
            const data = await adapter.request(storeUrl, 'POST', payload);
            if (data?.callout) {
                adapter.getCallouts().push(data.callout);
                adapter.onCreated?.(data.callout, data, recordHistory);
                return data.callout;
            }
        } catch (err) {
            adapter.onCreateError?.(err);
        }
        return null;
    }

    async function updateCallout(callout, patch, recordHistory = true, beforeOverride = null) {
        const before = beforeOverride || adapter.snapshot(callout);
        Object.assign(callout, patch);
        if (patch.show_leader === false) {
            adapter.clearLeaderTargets(callout);
        }
        adapter.onBeforeUpdate?.(callout);

        try {
            const data = await adapter.request(`${adapter.getBaseUrl()}/${callout.id}`, 'PUT', patch);
            if (data?.callout) {
                Object.assign(callout, data.callout);
            }
            adapter.onUpdated?.(callout, data || {}, before, patch, recordHistory);
            return callout;
        } catch (err) {
            Object.assign(callout, before);
            adapter.onUpdateError?.(callout, before, err);
            return null;
        }
    }

    async function deleteCallout(id, recordHistory = true, refresh = true) {
        const target = adapter.getCallouts().find((c) => c.id === id);
        if (!target) return;
        const snapshot = adapter.snapshot(target);

        try {
            const data = await adapter.request(`${adapter.getBaseUrl()}/${id}`, 'DELETE');
            adapter.setCallouts(adapter.getCallouts().filter((c) => c.id !== id));
            adapter.onDeleted?.(id, snapshot, data || {}, recordHistory, refresh);
        } catch (err) {
            adapter.onDeleteError?.(err);
        }
    }

    return {
        createCallout,
        updateCallout,
        deleteCallout,
    };
}
