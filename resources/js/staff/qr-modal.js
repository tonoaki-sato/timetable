import { confirmDialog, showToast } from '../utils/ui.js';
import { openModal, parseRowPayload } from './modal-utils.js';

/**
 * スタッフ QRコード・URL表示・名札PDFダウンロード・再発行モーダル
 */
export function initStaffQrModal(csrfToken) {
    const modal = document.getElementById('modal-staff-qr');
    if (!modal) {
        return;
    }

    const staffNameEl = document.getElementById('qr-modal-staff-name');
    const attrBadgeEl = document.getElementById('qr-modal-attribute-badge');
    const statusBadgeEl = document.getElementById('qr-modal-status-badge');
    const reissueBannerEl = document.getElementById('qr-modal-reissue-banner');
    const inactiveNoticeEl = document.getElementById('qr-modal-inactive-notice');
    const errorBoxEl = document.getElementById('qr-modal-error');
    const loadingEl = document.getElementById('qr-modal-loading');
    const contentEl = document.getElementById('qr-modal-content');

    const qrImageEl = document.getElementById('qr-modal-image');
    const shiftUrlInput = document.getElementById('qr-modal-shift-url');
    const copyUrlBtn = document.getElementById('qr-modal-copy-url-btn');
    const copyUrlTextEl = document.getElementById('qr-modal-copy-url-text');
    const openUrlLink = document.getElementById('qr-modal-open-url-link');
    const reissueStatusEl = document.getElementById('qr-modal-reissue-status');
    const downloadCardLink = document.getElementById('qr-modal-download-card-link');
    const reissueBtn = document.getElementById('qr-modal-reissue-btn');

    let currentStaffPayload = null;
    let currentQrData = null;

    const showError = (message) => {
        if (!errorBoxEl) {
            return;
        }
        errorBoxEl.textContent = message;
        errorBoxEl.classList.remove('hidden');
    };

    const clearError = () => {
        if (errorBoxEl) {
            errorBoxEl.textContent = '';
            errorBoxEl.classList.add('hidden');
        }
    };

    const renderQrData = (data, { showReissueBanner = false } = {}) => {
        currentQrData = data;

        if (staffNameEl) staffNameEl.textContent = data.name || '—';
        if (attrBadgeEl) {
            attrBadgeEl.className = `inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold ${data.staff_attribute_badge_classes || 'bg-slate-100 text-slate-600 border border-slate-200'}`;
            attrBadgeEl.textContent = data.staff_attribute_label || '一般';
        }

        const isActive = Boolean(data.is_active);
        if (statusBadgeEl) {
            statusBadgeEl.className = isActive
                ? 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border bg-emerald-50 text-emerald-700 border-emerald-200'
                : 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border bg-slate-100 text-slate-600 border-slate-200';
            statusBadgeEl.textContent = isActive ? '● 稼働可能' : '停止中';
        }

        inactiveNoticeEl?.classList.toggle('hidden', isActive);
        reissueBannerEl?.classList.toggle('hidden', !showReissueBanner);

        if (qrImageEl) {
            qrImageEl.src = data.qr_data_uri || '';
            qrImageEl.alt = `${data.name || 'スタッフ'} マイタイムテーブルQRコード`;
        }
        if (shiftUrlInput) {
            shiftUrlInput.value = data.shift_url || '';
        }
        if (openUrlLink) {
            openUrlLink.href = data.shift_url || '#';
        }
        if (downloadCardLink) {
            downloadCardLink.href = data.print_card_url || '#';
        }
        if (reissueStatusEl) {
            reissueStatusEl.textContent = data.reissue_status_label || '初回発行（未再発行）';
        }

        const canUpdate = Boolean(currentStaffPayload?.can_update);
        if (reissueBtn) {
            reissueBtn.classList.toggle('hidden', !canUpdate);
            reissueBtn.classList.toggle('flex', canUpdate);
        }

        loadingEl?.classList.add('hidden');
        contentEl?.classList.remove('hidden');
    };

    const syncRowPayloadAfterReissue = (staffId, data) => {
        const row = document.querySelector(`tr.staff-row[data-staff-id="${CSS.escape(String(staffId))}"]`);
        if (!row || !row.dataset.staff) {
            return;
        }
        try {
            const payload = JSON.parse(row.dataset.staff);
            payload.is_reissued = Boolean(data.is_reissued);
            payload.reissue_count = Number(data.reissue_count ?? payload.reissue_count);
            payload.token_reissued_at = data.token_reissued_at ?? payload.token_reissued_at;
            payload.reissue_status_label = data.reissue_status_label ?? payload.reissue_status_label;
            row.dataset.staff = JSON.stringify(payload);
            currentStaffPayload = payload;
        } catch (e) {
            console.error('Failed to sync staff row payload:', e);
        }
    };

    const openQrModal = async (triggerBtn) => {
        const qrUrl = triggerBtn.dataset.qrUrl;
        currentStaffPayload = parseRowPayload(triggerBtn);
        currentQrData = null;

        if (!qrUrl) {
            return;
        }

        clearError();
        reissueBannerEl?.classList.add('hidden');
        inactiveNoticeEl?.classList.add('hidden');
        contentEl?.classList.add('hidden');
        loadingEl?.classList.remove('hidden');

        if (staffNameEl) staffNameEl.textContent = currentStaffPayload?.name || '読み込み中...';
        if (copyUrlTextEl) copyUrlTextEl.textContent = 'URLコピー';

        openModal(modal);

        try {
            const response = await fetch(qrUrl, {
                headers: {
                    Accept: 'application/json',
                },
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'QRコード情報の取得に失敗しました。');
            }
            renderQrData(data, { showReissueBanner: false });
        } catch (err) {
            console.error('Failed to load staff QR modal:', err);
            loadingEl?.classList.add('hidden');
            showError(err.message || 'QRコード情報の取得に失敗しました。');
        }
    };

    document.addEventListener('click', (e) => {
        const qrBtn = e.target.closest('.btn-open-staff-qr');
        if (!qrBtn) {
            return;
        }
        openQrModal(qrBtn);
    });

    copyUrlBtn?.addEventListener('click', async () => {
        if (!shiftUrlInput || !shiftUrlInput.value) {
            return;
        }
        try {
            await navigator.clipboard.writeText(shiftUrlInput.value);
            if (copyUrlTextEl) {
                copyUrlTextEl.textContent = 'コピー完了！';
                setTimeout(() => {
                    copyUrlTextEl.textContent = 'URLコピー';
                }, 2000);
            }
            showToast('マイタイムテーブルURLをコピーしました。', 'success');
        } catch {
            shiftUrlInput.select();
        }
    });

    reissueBtn?.addEventListener('click', async () => {
        if (!currentQrData?.regenerate_token_url) {
            return;
        }

        const staffName = currentQrData.name || '';
        const confirmed = await confirmDialog(
            `スタッフ「${staffName}」の名札紛失・セキュリティ再発行を実行しますか？\n\n【注意】落とした名札の古いQRコードとURLは即時に無効化（404）され、新しい名札が発行されます。`,
            {
                title: '名札トークン再発行の確認',
                confirmText: '再発行する',
                variant: 'danger',
            }
        );

        if (!confirmed) {
            return;
        }

        clearError();
        reissueBtn.disabled = true;

        try {
            const response = await fetch(currentQrData.regenerate_token_url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'トークンの再発行に失敗しました。');
            }

            syncRowPayloadAfterReissue(data.staff_id, data);
            renderQrData(data, { showReissueBanner: true });
            showToast('名札トークンを再発行しました。新しい名札PDFをダウンロードしてください。', 'success');
        } catch (err) {
            console.error('Staff token regenerate error:', err);
            showError(err.message || 'トークンの再発行に失敗しました。');
        } finally {
            reissueBtn.disabled = false;
        }
    });
}
