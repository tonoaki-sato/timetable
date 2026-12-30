import { prefetchSvgText } from './shared/svg-map-viewport.js';

const PLUGIN_LOADERS = {
    booth_facility: () =>
        import('./site-map-editor/plugins/booth-facility/index.js').then((m) => m.initBoothFacilityPlugin),
    cone: () => import('./site-map-editor/plugins/cone/index.js').then((m) => m.initConePlugin),
    logistics_route: () =>
        import('./site-map-editor/plugins/logistics-route/index.js').then((m) => m.initLogisticsRoutePlugin),
};

/**
 * 統合白地図エディタ エントリポイント
 * data-map-type ("booth_facility" | "cone" | "logistics_route") に応じて種別プラグインを動的読込し、
 * 白地図 SVG と並列フェッチして初回描画を高速化する
 */
document.addEventListener('DOMContentLoaded', async () => {
    const appEl = document.getElementById('site-map-editor-app');
    if (!appEl) return;

    const mapType = appEl.dataset.mapType;
    const loader = PLUGIN_LOADERS[mapType];
    if (!loader) {
        console.error(`Unknown site map type: ${mapType}`);
        return;
    }

    const prefetchedSvgPromise = prefetchSvgText(appEl.dataset.svgUrl);

    try {
        const initPlugin = await loader();
        initPlugin(appEl, { prefetchedSvgPromise });
    } catch (err) {
        console.error(`Failed to load site map editor plugin (${mapType}):`, err);
    }
});
