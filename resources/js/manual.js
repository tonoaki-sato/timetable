import { initManualCopyBlocks } from './manual/copy-blocks.js';
import { initManualLightbox } from './manual/lightbox.js';
import { initManualSearch } from './manual/search.js';
import { initManualTocNavigation } from './manual/toc-navigation.js';

/**
 * システム操作マニュアル画面 エントリポイント (厳格CSP準拠・ES Module)
 */
function initManual() {
    initManualLightbox();
    initManualCopyBlocks();
    initManualSearch();
    initManualTocNavigation();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initManual);
} else {
    initManual();
}
