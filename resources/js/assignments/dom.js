export function openModal(modalId) {
    const el = document.getElementById(modalId);
    if (!el) {
        return;
    }
    el.classList.remove('hidden');
}

export function closeModal(modalId) {
    const el = document.getElementById(modalId);
    if (!el) {
        return;
    }
    el.classList.add('hidden');
}

export function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

export function initModalCloseHandlers() {
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }
        [
            'modal-section-add',
            'modal-section-edit',
            'modal-section-copy',
            'modal-section-delete',
            'modal-walk-in',
            'modal-staff-qr',
        ].forEach(closeModal);
    });
}
