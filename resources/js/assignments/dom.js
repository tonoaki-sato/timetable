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

export function showToast(message, isError = false) {
    const toast = document.getElementById('assignments-toast');
    if (!toast) {
        return;
    }
    toast.textContent = message;
    toast.classList.remove('hidden', 'border-emerald-200', 'bg-emerald-50', 'text-emerald-800', 'border-rose-200', 'bg-rose-50', 'text-rose-800');
    if (isError) {
        toast.classList.add('border-rose-200', 'bg-rose-50', 'text-rose-800');
    } else {
        toast.classList.add('border-emerald-200', 'bg-emerald-50', 'text-emerald-800');
    }
    window.clearTimeout(Number(toast.dataset.timerId || '0'));
    const timerId = window.setTimeout(() => {
        toast.classList.add('hidden');
    }, 3500);
    toast.dataset.timerId = String(timerId);
}

export function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

export function initModalCloseHandlers() {
    document.querySelectorAll('[data-close-target]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-close-target');
            if (!target) {
                return;
            }
            const id = target.startsWith('#') ? target.slice(1) : target;
            closeModal(id);
        });
    });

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
