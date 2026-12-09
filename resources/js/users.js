import { initUserFilters } from './users/filters.js';
import { initUserModals } from './users/modals.js';

/**
 * ユーザー管理画面エントリポイント (CSP準拠・Vite ES Module)
 */
document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('user-management-app');
    if (!app) {
        return;
    }

    initUserFilters(app);
    const modals = initUserModals(app);

    const url = new URL(window.location.href);
    const detailId = url.searchParams.get('detail');
    if (detailId) {
        modals.openDetailById(detailId);
        url.searchParams.delete('detail');
        window.history.replaceState({}, '', url.toString());
    }
});
