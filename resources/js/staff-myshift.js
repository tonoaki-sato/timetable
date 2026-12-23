import { createMyShiftState, initCopyUrlButton } from './staff-myshift/state.js';
import {
    applyLeaderSectionTab,
    applyLeaderReqTab,
    applyMainTab,
    applyTimelineFilters,
} from './staff-myshift/filters.js';
import { createRealtimeSync } from './staff-myshift/realtime-sync.js';
import { initMyShiftActions } from './staff-myshift/actions.js';

/**
 * 現場マイタイムテーブル用スクリプト (ES Module / Vite)
 * CSP準拠（外部バンドル・イベント委譲）
 */
document.addEventListener('DOMContentLoaded', () => {
    initCopyUrlButton();

    const timelineRoot = document.getElementById('myshiftTimelineRoot');
    if (!timelineRoot) {
        return;
    }

    const state = createMyShiftState();

    const sync = createRealtimeSync(state, {
        onSynced: () => {
            applyMainTab(state, state.activeMainTab);
            applyTimelineFilters(state);
            applyLeaderSectionTab(state, state.activeLeaderSectionId);
            state.activeLeaderReqTabs.forEach((reqType, sectionId) => {
                applyLeaderReqTab(state, sectionId, reqType);
            });
        },
    });

    initMyShiftActions(state, sync);
    sync.startAutoSync();
});
