/**
 * システム操作マニュアル 目次ナビゲーション（現在位置ハイライト）
 */
export function initManualTocNavigation() {
    const sections = document.querySelectorAll('.manual-section');
    const navLinks = document.querySelectorAll('.manual-nav-link');

    if (!('IntersectionObserver' in window) || sections.length === 0 || navLinks.length === 0) {
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }
                const id = entry.target.getAttribute('id');
                navLinks.forEach((link) => {
                    const isActive = link.getAttribute('href') === `#${id}`;
                    link.classList.toggle('bg-indigo-50', isActive);
                    link.classList.toggle('text-indigo-600', isActive);
                    link.classList.toggle('font-bold', isActive);
                    link.classList.toggle('text-slate-600', !isActive);
                });
            });
        },
        { rootMargin: '-20% 0px -70% 0px' },
    );

    sections.forEach((section) => {
        observer.observe(section);
    });
}
