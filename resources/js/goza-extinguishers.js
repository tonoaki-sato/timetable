/**
 * 消火器算定・配置チェック画面 JavaScript (CSP完全準拠)
 */
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('extinguisherNotesModal');
    const form = document.getElementById('extinguisherNotesForm');
    if (!modal || !form) return;

    const codeBadge = document.getElementById('extModalCodeBadge');
    const notesInput = document.getElementById('extModalNotesInput');
    const closeBtn = document.getElementById('extModalCloseBtn');
    const cancelBtn = document.getElementById('extModalCancelBtn');

    const closeModal = () => {
        modal.classList.add('hidden');
    };

    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    document.querySelectorAll('[data-action="open-extinguisher-notes-modal"]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const { code, notes, updateUrl } = btn.dataset;
            form.action = updateUrl || '';
            if (codeBadge) codeBadge.textContent = code ? `(${code})` : '';
            if (notesInput) notesInput.value = notes || '';
            modal.classList.remove('hidden');
            notesInput?.focus();
        });
    });
});
