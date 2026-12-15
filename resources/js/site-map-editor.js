import { initBoothFacilityPlugin } from './site-map-editor/plugins/booth-facility/index.js';
import { initConePlugin } from './site-map-editor/plugins/cone/index.js';
import { initLogisticsRoutePlugin } from './site-map-editor/plugins/logistics-route/index.js';

/**
 * 統合白地図エディタ エントリポイント
 * data-map-type ("booth_facility" | "cone" | "logistics_route") に応じて種別プラグインを起動する
 */
document.addEventListener('DOMContentLoaded', () => {
    const appEl = document.getElementById('site-map-editor-app');
    if (!appEl) return;

    const mapType = appEl.dataset.mapType;
    if (mapType === 'booth_facility') {
        initBoothFacilityPlugin(appEl);
    } else if (mapType === 'cone') {
        initConePlugin(appEl);
    } else if (mapType === 'logistics_route') {
        initLogisticsRoutePlugin(appEl);
    } else {
        console.error(`Unknown site map type: ${mapType}`);
    }
});
