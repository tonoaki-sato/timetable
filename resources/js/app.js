import { initGlobalEventHandlers } from './core/global-handlers.js';
import { initNavigation } from './core/navigation.js';
import { initProgressBars } from './core/progress-bars.js';
import { initSidebar } from './core/sidebar.js';

function initLazyQuickSearch() {
    if (!document.getElementById('quickSearchModal')) {
        return;
    }

    let controllerPromise = null;
    const loadController = () => {
        if (!controllerPromise) {
            controllerPromise = import('./core/quick-search.js')
                .then((m) => m.initQuickSearch())
                .catch((err) => {
                    controllerPromise = null;
                    console.error('Failed to load quick search module:', err);
                    return null;
                });
        }
        return controllerPromise;
    };

    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-action="open-quick-search"]')) {
            return;
        }
        void loadController().then((controller) => controller?.openModal());
    });

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            void loadController().then((controller) => controller?.toggleModal());
        }
    });
}

function initLazySectionRequests() {
    if (!document.querySelector('button[data-section-request-action]')) {
        return;
    }

    let modulePromise = null;
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-section-request-action]');
        if (!btn) {
            return;
        }

        if (!modulePromise) {
            modulePromise = import('./core/section-requests.js').catch((err) => {
                modulePromise = null;
                console.error('Failed to load section requests module:', err);
                return null;
            });
        }

        void modulePromise.then((m) => m?.handleSectionRequestClick(btn));
    });
}

// まつり総合管理システム 全画面共通エントリポイント
document.addEventListener('DOMContentLoaded', () => {
    initGlobalEventHandlers();
    if (document.getElementById('app-sidebar')) {
        initSidebar();
    }
    initNavigation();
    if (document.querySelector('.progress-bar-fill[data-percent]')) {
        initProgressBars();
    }
    initLazyQuickSearch();
    initLazySectionRequests();
});
