import { copyTextToClipboard } from './utils/clipboard.js';
import { initStaffDeleteModal } from './staff/delete-modal.js';
import { initStaffDetailModal } from './staff/detail-modal.js';
import { initStaffFilters } from './staff/filters.js';
import { initStaffFormModal } from './staff/form-modal.js';
import { initStaffQrModal } from './staff/qr-modal.js';

/**
 * 現場スタッフ・ボランティア管理画面エントリポイント (CSP準拠・Vite ES Module)
 */
document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('staff-management-app');
    if (!app) {
        return;
    }

    const storeUrl = app.dataset.storeUrl || '';

    initInviteCopyButton();
    initStaffFilters(app);

    const detailModal = initStaffDetailModal();
    initStaffFormModal(storeUrl);
    initStaffQrModal();
    initStaffDeleteModal();

    handleInitialDetailQuery(detailModal);
});

function initInviteCopyButton() {
    const copyInviteBtn = document.getElementById('copyInviteBtn');
    if (!copyInviteBtn) {
        return;
    }

    copyInviteBtn.addEventListener('click', async () => {
        const joinUrl = copyInviteBtn.dataset.joinUrl || `${window.location.origin}/join`;
        const message = [
            '【まつりスタッフ登録のお願い】',
            'スタッフ・ボランティアの皆様、お疲れ様です！',
            '以下のリンクより、スタッフ登録をお願いいたします（お名前の入力のみ・約15秒）。',
            '登録後、ご自身の当日タイムテーブル・担当シフトを確認できます。',
            '',
            '👉 スタッフ登録はこちら：',
            joinUrl,
            '',
            'ご協力よろしくお願いいたします！',
        ].join('\n');

        await copyTextToClipboard(message, {
            successMessage: '募集案内文をクリップボードにコピーしました。',
            fallbackPrompt: '以下の案内文をコピーして共有してください:',
        });
    });
}

function handleInitialDetailQuery(detailModal) {
    const url = new URL(window.location.href);
    const detailId = url.searchParams.get('detail');
    if (!detailId) {
        return;
    }

    detailModal.openDetailById(detailId);
    url.searchParams.delete('detail');
    window.history.replaceState({}, '', url.toString());
}
