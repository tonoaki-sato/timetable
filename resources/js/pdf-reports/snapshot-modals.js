export function initSnapshotModals() {
    bindDetailModal();
    bindCreateSnapshotModal();
    bindBulkSnapshotModal();
    bindEditSnapshotModal();
    bindEscapeClose();
}

function bindDetailModal() {
    const modal = document.getElementById('modal-report-detail');
    if (!modal) {
        return;
    }

    document.querySelectorAll('.btn-view-report-detail').forEach((btn) => {
        btn.addEventListener('click', () => {
            const raw = btn.dataset.detailPayload;
            if (!raw) {
                return;
            }

            let data;
            try {
                data = JSON.parse(raw);
            } catch {
                return;
            }

            setText('detail-category', `${data.category_icon ?? ''} ${data.category_label ?? ''}`.trim());
            setText('detail-paper', data.paper_label ?? '');
            setText('detail-scope', data.scope_label ?? '');
            setText('detail-title', data.title ?? '');
            setText('detail-subtitle', data.subtitle ?? '');
            setText('detail-purpose', data.purpose ?? '');
            setText('detail-spec', data.spec_summary ?? '');
            setText('detail-count', data.count_label ?? '—');

            const sensitiveBadge = document.getElementById('detail-sensitive-badge');
            sensitiveBadge?.classList.toggle('hidden', !data.supports_sensitive);

            const latestEl = document.getElementById('detail-latest-snapshot');
            if (latestEl) {
                if (data.latest_version) {
                    const sensitiveText = data.latest_sensitive ? '（機微情報含む）' : '';
                    latestEl.textContent = `${data.latest_version}${sensitiveText} — ${data.latest_created_at ?? ''} / ${data.latest_size ?? ''}（計${data.snapshot_count ?? 1}版）`;
                } else {
                    latestEl.textContent = 'まだ確定版スナップショットは保存されていません。';
                }
            }

            modal.classList.remove('hidden');
        });
    });
}

function bindCreateSnapshotModal() {
    const modal = document.getElementById('modal-create-snapshot');
    if (!modal) {
        return;
    }

    const keyInput = document.getElementById('create-snap-report-key');
    const targetInput = document.getElementById('create-snap-target-id');
    const titleEl = document.getElementById('create-snap-report-title');
    const sensitiveWrap = document.getElementById('create-snap-sensitive-wrap');
    const sensitiveCheck = document.getElementById('create-snap-include-sensitive');

    document.querySelectorAll('.btn-open-create-snapshot').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (keyInput) {
                keyInput.value = btn.dataset.reportKey ?? '';
            }
            if (targetInput) {
                targetInput.value = btn.dataset.targetId ?? '';
            }
            if (titleEl) {
                titleEl.textContent = btn.dataset.reportTitle ?? '';
            }
            const supportsSensitive = btn.dataset.supportsSensitive === '1';
            sensitiveWrap?.classList.toggle('hidden', !supportsSensitive);
            if (sensitiveCheck) {
                sensitiveCheck.checked = false;
            }

            modal.classList.remove('hidden');
        });
    });
}

function bindBulkSnapshotModal() {
    const openBtn = document.getElementById('btn-open-bulk-snapshot');
    const modal = document.getElementById('modal-bulk-snapshot');
    if (!openBtn || !modal) {
        return;
    }

    const hiddenContainer = document.getElementById('bulk-snap-hidden-inputs');
    const listContainer = document.getElementById('bulk-snap-selected-list');
    const countLabel = document.getElementById('bulk-snap-modal-count');

    openBtn.addEventListener('click', () => {
        const checked = Array.from(document.querySelectorAll('.bulk-report-checkbox:checked'));
        if (checked.length === 0) {
            return;
        }

        if (hiddenContainer) {
            hiddenContainer.innerHTML = '';
        }
        if (listContainer) {
            listContainer.innerHTML = '';
        }

        checked.forEach((cb, index) => {
            const reportKey = cb.dataset.reportKey ?? '';
            const targetId = cb.dataset.targetId ?? '';
            const title = cb.dataset.reportTitle ?? reportKey;

            if (hiddenContainer) {
                const keyInput = document.createElement('input');
                keyInput.type = 'hidden';
                keyInput.name = `items[${index}][report_key]`;
                keyInput.value = reportKey;
                hiddenContainer.appendChild(keyInput);

                if (targetId !== '') {
                    const targetInput = document.createElement('input');
                    targetInput.type = 'hidden';
                    targetInput.name = `items[${index}][target_id]`;
                    targetInput.value = targetId;
                    hiddenContainer.appendChild(targetInput);
                }
            }

            if (listContainer) {
                const li = document.createElement('li');
                li.textContent = title;
                listContainer.appendChild(li);
            }
        });

        if (countLabel) {
            countLabel.textContent = `${checked.length}件`;
        }

        modal.classList.remove('hidden');
    });
}

function bindEditSnapshotModal() {
    const modal = document.getElementById('modal-edit-snapshot');
    const form = document.getElementById('form-edit-snapshot');
    if (!modal || !form) {
        return;
    }

    const titleEl = document.getElementById('edit-snap-display-title');
    const versionInput = document.getElementById('edit-snap-version-label');
    const notesInput = document.getElementById('edit-snap-notes');
    const lockCheckbox = document.getElementById('edit-snap-is-locked');

    document.querySelectorAll('.btn-open-edit-snapshot').forEach((btn) => {
        btn.addEventListener('click', () => {
            const raw = btn.dataset.editPayload;
            if (!raw) {
                return;
            }

            let data;
            try {
                data = JSON.parse(raw);
            } catch {
                return;
            }

            form.action = data.update_url ?? '';
            if (titleEl) {
                titleEl.textContent = data.display_title ?? '';
            }
            if (versionInput) {
                versionInput.value = data.version_label ?? '';
            }
            if (notesInput) {
                notesInput.value = data.notes ?? '';
            }
            if (lockCheckbox) {
                lockCheckbox.checked = Boolean(data.is_locked);
            }

            modal.classList.remove('hidden');
        });
    });
}

function bindEscapeClose() {
    const modalIds = [
        'modal-report-detail',
        'modal-create-snapshot',
        'modal-bulk-snapshot',
        'modal-edit-snapshot',
    ];

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') {
            return;
        }
        modalIds.forEach((id) => {
            document.getElementById(id)?.classList.add('hidden');
        });
    });
}

function setText(id, value) {
    const el = document.getElementById(id);
    if (el) {
        el.textContent = value;
    }
}
