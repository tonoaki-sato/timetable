/**
 * 左スリムサイドバー（A案）の展開・折りたたみ状態管理
 */
const STORAGE_KEY = 'app.sidebar.collapsed';

export function initSidebar() {
    const sidebar = document.getElementById('app-sidebar');
    if (!sidebar) return;

    const applyCollapsed = (collapsed) => {
        sidebar.classList.toggle('is-collapsed', collapsed);
        sidebar.classList.toggle('w-16', collapsed);
        sidebar.classList.toggle('w-60', !collapsed);

        document.querySelectorAll('[data-action="toggle-sidebar"]').forEach((btn) => {
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        });
    };

    const stored = window.localStorage?.getItem(STORAGE_KEY);
    if (stored === '1') {
        applyCollapsed(true);
    } else if (stored === '0') {
        applyCollapsed(false);
    } else {
        const defaultCollapsed = sidebar.dataset.defaultCollapsed === '1';
        applyCollapsed(defaultCollapsed);
    }

    const toggleSidebar = () => {
        const nextCollapsed = !sidebar.classList.contains('is-collapsed');
        applyCollapsed(nextCollapsed);
        try {
            window.localStorage?.setItem(STORAGE_KEY, nextCollapsed ? '1' : '0');
        } catch {
            // ストレージ制限時は無視
        }
    };

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-action="toggle-sidebar"]')) {
            toggleSidebar();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== '[' || e.ctrlKey || e.metaKey || e.altKey) return;
        const activeTag = document.activeElement?.tagName?.toLowerCase();
        if (activeTag === 'input' || activeTag === 'textarea' || activeTag === 'select' || document.activeElement?.isContentEditable) {
            return;
        }
        e.preventDefault();
        toggleSidebar();
    });
}
