import { initGlobalEventHandlers } from './core/global-handlers.js';
import { initSectionRequests } from './core/section-requests.js';
import { initNavigation } from './core/navigation.js';
import { initProgressBars } from './core/progress-bars.js';
import { initQuickSearch } from './core/quick-search.js';
import { initSidebar } from './core/sidebar.js';

// まつり総合管理システム 全画面共通エントリポイント
document.addEventListener('DOMContentLoaded', () => {
    initGlobalEventHandlers();
    initSectionRequests();
    initSidebar();
    initNavigation();
    initQuickSearch();
    initProgressBars();
});
