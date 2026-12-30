import { requestJsonResult } from '../utils/api.js';
import { createEl } from '../utils/dom.js';
import { closeModal, openModal } from '../utils/modal.js';
import { showToast } from '../utils/ui.js';

/**
 * 組織管理 詳細モーダル（閲覧専用）
 */
export function initOrganizationDetailModal(baseUrl) {
    const modal = document.getElementById('organization-detail-modal');
    if (!modal || !baseUrl) return;

    document.addEventListener('click', async (e) => {
        const trigger = e.target.closest('[data-open-detail-modal]');
        if (!trigger) return;

        const unitId = trigger.dataset.openDetailModal;
        if (!unitId) return;

        try {
            const result = await requestJsonResult(`${baseUrl}/${unitId}`, { method: 'GET' });
            if (!result.ok) return;

            const data = result.data;
            const unit = data.unit;

            document.getElementById('detail-modal-name').textContent = unit.name || '-';
            document.getElementById('detail-modal-parent').textContent = data.parent_name || 'なし（最上位）';
            document.getElementById('detail-modal-short-description').textContent = unit.short_description || '-';
            document.getElementById('detail-modal-description').textContent = unit.description || '（詳細説明はありません）';

            const staffContainer = document.getElementById('detail-modal-staff-container');
            if (staffContainer) {
                if (data.staff && data.staff.length > 0) {
                    staffContainer.replaceChildren(
                        ...data.staff.map((staff) =>
                            createEl('span', {
                                className:
                                    'px-2.5 py-1 bg-white text-slate-800 border border-slate-200 rounded-lg text-xs font-medium shadow-xs',
                                textContent: staff.display_name || staff.name || '',
                            }),
                        ),
                    );
                } else {
                    staffContainer.replaceChildren(
                        createEl('span', {
                            className: 'text-slate-400 italic text-xs',
                            textContent: '担当スタッフは設定されていません',
                        }),
                    );
                }
            }

            openModal(modal);
        } catch (err) {
            console.error('詳細データの取得に失敗しました:', err);
            showToast('詳細データの取得に失敗しました', 'error');
        }
    });

    modal.querySelectorAll('[data-close-detail-modal]').forEach((el) => {
        el.addEventListener('click', () => closeModal(modal));
    });

    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal(modal);
        }
    });
}
