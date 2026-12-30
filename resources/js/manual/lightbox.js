/**
 * システム操作マニュアル 画像拡大ライトボックス制御
 */
export function openImageModal(src, caption) {
    const modal = document.getElementById('imageModal');
    const img = document.getElementById('modalImage');
    const cap = document.getElementById('modalCaption');

    if (img && src) {
        img.src = src;
        img.alt = caption || '画像プレビュー';
    }

    if (cap) {
        cap.textContent = '';
        const iconSpan = document.createElement('span');
        iconSpan.textContent = '🖼️ ';
        const textSpan = document.createElement('span');
        textSpan.textContent = caption || '画像プレビュー';
        cap.appendChild(iconSpan);
        cap.appendChild(textSpan);
    }

    if (modal) {
        modal.classList.remove('hidden');
    }
}

export function closeImageModal() {
    const modal = document.getElementById('imageModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

export function initManualLightbox() {
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeImageModal();
        }
    });

    document.addEventListener('click', (e) => {
        const target = e.target;
        if (!(target instanceof Element)) {
            return;
        }

        const imgTrigger = target.closest('[data-modal-image]');
        if (imgTrigger) {
            const src = imgTrigger.getAttribute('src');
            const caption = imgTrigger.getAttribute('data-caption') || imgTrigger.getAttribute('alt') || '画像プレビュー';
            openImageModal(src, caption);
            return;
        }

        if (target.closest('[data-action="close-modal"]')) {
            closeImageModal();
            return;
        }

        const modal = document.getElementById('imageModal');
        if (modal && target === modal) {
            closeImageModal();
        }
    });
}
