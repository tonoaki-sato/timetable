import { initCheckin } from './assignments/checkin.js';
import { initDispatch } from './assignments/dispatch.js';
import { initPlanning } from './assignments/planning.js';
import { initTabs } from './assignments/tabs.js';

document.addEventListener('DOMContentLoaded', () => {
    const workspace = document.getElementById('assignments-workspace');
    if (!workspace) {
        return;
    }

    const { switchTab } = initTabs(workspace);
    initPlanning();
    initCheckin(workspace);
    initDispatch(switchTab);
});
