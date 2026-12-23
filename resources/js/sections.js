/**
 * 担当班マスター管理画面スクリプト (CSP完全準拠・バニラJS)
 */
document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('sections-master-app');
    if (!app) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const storeUrl = app.dataset.storeUrl || '';
    const reorderUrl = app.dataset.reorderUrl || '';
    const editionSectionsUrlTemplate = app.dataset.editionSectionsUrlTemplate || '/assignments?festival_edition_id=__EDITION_ID__&tab=planning';

    initModalCloseHandlers();
    initSectionTypeFilters();
    initDetailModal(editionSectionsUrlTemplate);
    initFormModal(storeUrl, csrfToken);
    initDeleteModal();
    initSortableRows(reorderUrl, csrfToken);
});

function initSectionTypeFilters() {
    const filterButtons = Array.from(document.querySelectorAll('.section-type-filter-btn'));
    const rows = Array.from(document.querySelectorAll('tr.section-master-row'));
    const visibleCountEl = document.getElementById('sections-visible-count');
    if (filterButtons.length === 0) return;

    const applyFilter = (selectedType) => {
        let visibleCount = 0;
        rows.forEach((row) => {
            const rowType = row.dataset.sectionType || 'full_day';
            const show = selectedType === 'all' || rowType === selectedType;
            row.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });
        if (visibleCountEl) visibleCountEl.textContent = String(visibleCount);

        filterButtons.forEach((btn) => {
            const active = btn.dataset.filterSectionType === selectedType;
            btn.classList.toggle('bg-indigo-600', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('border-indigo-600', active);
            btn.classList.toggle('bg-white', !active);
            btn.classList.toggle('text-slate-700', !active);
            btn.classList.toggle('border-slate-300', !active);
        });
    };

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            applyFilter(btn.dataset.filterSectionType || 'all');
        });
    });
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function openModal(modal) {
    if (!modal) return;
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closeModal(modal) {
    if (!modal) return;
    modal.classList.add('hidden');
    const visibleModals = document.querySelectorAll('[role="dialog"]:not(.hidden)');
    if (visibleModals.length === 0) {
        document.body.classList.remove('overflow-hidden');
    }
}

function parseJsonDataset(value) {
    if (!value) return null;
    try {
        return JSON.parse(value);
    } catch (e) {
        console.error('Failed to parse section payload:', e);
        return null;
    }
}

function initModalCloseHandlers() {
    document.addEventListener('click', (e) => {
        const closeTrigger = e.target.closest('[data-close-target]');
        if (closeTrigger) {
            const targetSelector = closeTrigger.getAttribute('data-close-target');
            const targetModal = targetSelector ? document.querySelector(targetSelector) : null;
            closeModal(targetModal);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        document.querySelectorAll('[role="dialog"]:not(.hidden)').forEach((modal) => {
            closeModal(modal);
        });
    });
}

function initDetailModal(editionSectionsUrlTemplate) {
    const modal = document.getElementById('modal-section-detail');
    if (!modal) return;

    const badgeEl = document.getElementById('detail-section-badge');
    const badgeIconEl = document.getElementById('detail-section-badge-icon');
    const badgeNameEl = document.getElementById('detail-section-badge-name');
    const sectionTypeEl = document.getElementById('detail-section-type');
    const hqBadgeEl = document.getElementById('detail-section-hq-badge');
    const statusEl = document.getElementById('detail-section-status');
    const orderEl = document.getElementById('detail-section-order');
    const colorEl = document.getElementById('detail-section-color');
    const editionsCountEl = document.getElementById('detail-section-editions-count');
    const tasksCountEl = document.getElementById('detail-section-tasks-count');
    const parentWrapEl = document.getElementById('detail-section-parent-wrap');
    const parentEl = document.getElementById('detail-section-parent');
    const childrenWrapEl = document.getElementById('detail-section-children-wrap');
    const childrenListEl = document.getElementById('detail-section-children-list');
    const descriptionEl = document.getElementById('detail-section-description');
    const taskGroupsListEl = document.getElementById('detail-section-task-groups-list');
    const editionsListEl = document.getElementById('detail-section-editions-list');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-view-section');
        if (!btn) return;

        const section = parseJsonDataset(btn.dataset.section);
        if (!section) return;

        if (badgeEl && section.color_classes?.badge) {
            badgeEl.className = `inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold border ${section.color_classes.badge}`;
        }
        if (badgeIconEl) badgeIconEl.textContent = section.icon_label || '📋';
        if (badgeNameEl) badgeNameEl.textContent = section.name || '';
        if (sectionTypeEl) {
            sectionTypeEl.className = `inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border ${section.section_type_badge_classes || 'bg-indigo-50 text-indigo-700 border-indigo-200'}`;
            sectionTypeEl.textContent = `${section.section_type_icon || '🗓️'} ${section.section_type_label || '終日担当'}`;
        }
        if (hqBadgeEl) {
            hqBadgeEl.classList.toggle('hidden', !section.is_headquarters);
        }

        if (statusEl) {
            if (section.is_active) {
                statusEl.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
                statusEl.textContent = '有効';
            } else {
                statusEl.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200';
                statusEl.textContent = '無効';
            }
        }

        if (orderEl) orderEl.textContent = String(section.display_order ?? '-');
        if (colorEl) colorEl.textContent = section.color_label || section.color || '-';
        if (editionsCountEl) editionsCountEl.textContent = String(section.edition_sections_count ?? 0);
        if (tasksCountEl) tasksCountEl.textContent = String(section.tasks_count ?? 0);

        if (parentWrapEl && parentEl) {
            const hasParent = Boolean(section.parent_section_id && section.parent_section_name);
            parentWrapEl.classList.toggle('hidden', !hasParent);
            parentEl.textContent = hasParent ? `${section.parent_section_icon || '🏛️'} ${section.parent_section_name}` : '';
        }

        if (childrenWrapEl && childrenListEl) {
            const children = Array.isArray(section.children) ? section.children : [];
            childrenWrapEl.classList.toggle('hidden', children.length === 0);
            childrenListEl.innerHTML = children.map((c) => `
                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-lg bg-white border border-indigo-200 text-[11px] font-bold text-slate-700">
                    <span>${escapeHtml(c.icon || '📋')}</span>
                    <span>${escapeHtml(c.name)}</span>
                    <span class="text-[10px] text-slate-400">(${escapeHtml(c.section_type_short_label || '')})</span>
                </span>
            `).join('');
        }

        if (descriptionEl) descriptionEl.textContent = section.description || '登録されていません。';

        if (taskGroupsListEl) {
            const groups = Array.isArray(section.task_groups) ? section.task_groups : [];
            if (groups.length === 0) {
                taskGroupsListEl.innerHTML = '<span class="text-slate-400">割り当てられているタスクグループはありません。</span>';
            } else {
                taskGroupsListEl.innerHTML = groups.map((g) => `
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-bold">
                        <span>${escapeHtml(g.icon || '📂')}</span>
                        <span>${escapeHtml(g.name)}</span>
                        <span class="font-mono text-[10px] opacity-75">(${escapeHtml(String(g.tasks_count ?? 0))}件)</span>
                    </span>
                `).join('');
            }
        }

        if (editionsListEl) {
            const editions = Array.isArray(section.editions) ? section.editions : [];
            if (editions.length === 0) {
                editionsListEl.innerHTML = '<div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-slate-400 text-center">どの開催回次にもまだ編成されていません。</div>';
            } else {
                editionsListEl.innerHTML = editions.map((ed) => {
                    const href = editionSectionsUrlTemplate.replace('__EDITION_ID__', String(ed.id));
                    return `
                        <a href="${escapeHtml(href)}"
                            class="flex items-center justify-between p-2.5 rounded-xl border border-slate-200 bg-white hover:bg-indigo-50/50 hover:border-indigo-300 transition">
                            <span class="font-bold text-slate-800">${escapeHtml(ed.name)}</span>
                            <span class="flex items-center space-x-2">
                                <span class="text-[11px] text-slate-500 font-mono">${escapeHtml(String(ed.year))}年</span>
                                <span class="text-indigo-600 font-bold text-[11px]">体制画面 →</span>
                            </span>
                        </a>
                    `;
                }).join('');
            }
        }

        openModal(modal);
    });
}

function initFormModal(storeUrl, csrfToken) {
    const modal = document.getElementById('modal-section-form');
    const form = document.getElementById('section-master-form');
    if (!modal || !form) return;

    const modalTitleEl = document.getElementById('modal-section-form-title');
    const methodInput = document.getElementById('section-form-method');
    const nameInput = document.getElementById('section-form-name');
    const iconInput = document.getElementById('section-form-icon');
    const descInput = document.getElementById('section-form-description');
    const isHqInput = document.getElementById('section-form-is-headquarters');
    const isActiveInput = document.getElementById('section-form-is-active');
    const parentSelectWrap = document.getElementById('section-form-parent-select-wrap');
    const parentSelect = document.getElementById('section-form-parent-id');
    const parentLockedWrap = document.getElementById('section-form-parent-locked-wrap');
    const usageWarning = document.getElementById('section-form-usage-warning');
    const usageCountEl = document.getElementById('section-form-usage-count');
    const typeLockNotice = document.getElementById('section-form-type-lock-notice');
    const errorBox = document.getElementById('section-form-errors');
    const submitBtn = document.getElementById('section-form-submit-btn');

    const previewBadge = document.getElementById('section-preview-badge');
    const previewIcon = document.getElementById('section-preview-icon');
    const previewName = document.getElementById('section-preview-name');
    const colorCards = Array.from(form.querySelectorAll('.section-color-card'));
    const sectionTypeCards = Array.from(form.querySelectorAll('.section-type-card'));
    const sectionTypeRadios = Array.from(form.querySelectorAll('.section-type-radio'));

    const updateSectionTypeCards = () => {
        sectionTypeCards.forEach((card) => {
            const radio = card.querySelector('.section-type-radio');
            const isChecked = radio ? radio.checked : false;
            const isDisabled = radio ? radio.disabled : false;
            card.classList.toggle('border-indigo-600', isChecked);
            card.classList.toggle('bg-indigo-50/50', isChecked);
            card.classList.toggle('ring-2', isChecked);
            card.classList.toggle('ring-indigo-500/20', isChecked);
            card.classList.toggle('border-slate-200', !isChecked);
            card.classList.toggle('bg-white', !isChecked);
            card.classList.toggle('opacity-50', isDisabled);
            card.classList.toggle('cursor-not-allowed', isDisabled);
        });
    };

    const selectSectionType = (sectionTypeValue, lockTimeSlot = false) => {
        const targetVal = sectionTypeValue || 'full_day';
        sectionTypeRadios.forEach((radio) => {
            radio.disabled = lockTimeSlot && radio.value === 'time_slot';
            radio.checked = radio.value === targetVal;
        });
        if (typeLockNotice) {
            typeLockNotice.classList.toggle('hidden', !lockTimeSlot);
        }
        updateSectionTypeCards();
    };

    const updatePreview = () => {
        if (previewName && nameInput) {
            previewName.textContent = nameInput.value.trim() || '新しい担当班';
        }
        if (previewIcon && iconInput) {
            previewIcon.textContent = iconInput.value.trim() || '📋';
        }

        let selectedBadgeClass = 'bg-slate-100 text-slate-800 border-slate-300';
        colorCards.forEach((card) => {
            const radio = card.querySelector('.section-color-radio');
            const isChecked = radio ? radio.checked : false;
            card.classList.toggle('border-indigo-600', isChecked);
            card.classList.toggle('bg-indigo-50/50', isChecked);
            card.classList.toggle('ring-2', isChecked);
            card.classList.toggle('ring-indigo-500/20', isChecked);
            card.classList.toggle('border-slate-200', !isChecked);
            card.classList.toggle('bg-white', !isChecked);
            if (isChecked && card.dataset.badgeClass) {
                selectedBadgeClass = card.dataset.badgeClass;
            }
        });

        if (previewBadge) {
            previewBadge.className = `inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold border transition-all duration-150 ${selectedBadgeClass}`;
        }
    };

    const selectColor = (colorKey) => {
        const target = form.querySelector(`.section-color-radio[value="${colorKey}"]`) || form.querySelector('.section-color-radio[value="slate"]');
        if (target) {
            target.checked = true;
        }
        updatePreview();
    };

    const clearErrors = () => {
        if (!errorBox) return;
        errorBox.innerHTML = '';
        errorBox.classList.add('hidden');
    };

    const openCreateModal = () => {
        clearErrors();
        form.action = storeUrl;
        if (methodInput) methodInput.value = 'POST';
        if (modalTitleEl) {
            modalTitleEl.innerHTML = '<span>🏷️</span><span>新規担当班マスター登録</span>';
        }
        if (nameInput) nameInput.value = '';
        if (iconInput) iconInput.value = '📋';
        if (descInput) descInput.value = '';
        if (isHqInput) isHqInput.checked = false;
        if (isActiveInput) isActiveInput.checked = true;
        if (usageWarning) usageWarning.classList.add('hidden');
        if (parentSelectWrap && parentSelect && parentLockedWrap) {
            parentSelectWrap.classList.remove('hidden');
            parentLockedWrap.classList.add('hidden');
            parentSelect.disabled = false;
            Array.from(parentSelect.options).forEach((opt) => {
                opt.disabled = false;
                opt.hidden = false;
            });
            parentSelect.value = '';
        }
        selectSectionType('full_day', false);
        selectColor('slate');
        openModal(modal);
        nameInput?.focus();
    };

    const openEditModal = (section) => {
        clearErrors();
        form.action = section.update_url || '';
        if (methodInput) methodInput.value = 'PUT';
        if (modalTitleEl) {
            modalTitleEl.innerHTML = `<span>✏️</span><span>担当班マスター編集: ${escapeHtml(section.name)}</span>`;
        }
        if (nameInput) nameInput.value = section.name || '';
        if (iconInput) iconInput.value = section.icon ?? '';
        if (descInput) descInput.value = section.description ?? '';
        if (isHqInput) isHqInput.checked = Boolean(section.is_headquarters);
        if (isActiveInput) isActiveInput.checked = Boolean(section.is_active);

        const hasChildren = Number(section.children_count ?? 0) > 0;
        if (usageWarning && usageCountEl) {
            const count = Number(section.edition_sections_count ?? 0);
            usageCountEl.textContent = String(count);
            usageWarning.classList.toggle('hidden', count <= 0);
        }

        if (parentSelectWrap && parentSelect && parentLockedWrap) {
            parentSelectWrap.classList.toggle('hidden', hasChildren);
            parentLockedWrap.classList.toggle('hidden', !hasChildren);
            parentSelect.disabled = hasChildren;
            if (hasChildren) {
                parentSelect.value = '';
            } else {
                Array.from(parentSelect.options).forEach((opt) => {
                    const isSelf = opt.value !== '' && String(opt.value) === String(section.id);
                    opt.disabled = isSelf;
                    opt.hidden = isSelf;
                });
                parentSelect.value = section.parent_section_id ? String(section.parent_section_id) : '';
            }
        }

        selectSectionType(section.section_type || 'full_day', hasChildren);
        selectColor(section.color || 'slate');
        openModal(modal);
        nameInput?.focus();
    };

    document.getElementById('btn-open-create-section')?.addEventListener('click', openCreateModal);

    document.addEventListener('click', (e) => {
        const editBtn = e.target.closest('.btn-edit-section');
        if (editBtn) {
            const section = parseJsonDataset(editBtn.dataset.section);
            if (section) openEditModal(section);
            return;
        }

        const emojiBtn = e.target.closest('.btn-emoji-preset');
        if (emojiBtn && form.contains(emojiBtn)) {
            if (iconInput) {
                iconInput.value = emojiBtn.dataset.emoji || '📋';
                updatePreview();
            }
        }
    });

    nameInput?.addEventListener('input', updatePreview);
    iconInput?.addEventListener('input', updatePreview);
    form.addEventListener('change', (e) => {
        if (e.target.classList.contains('section-color-radio')) {
            updatePreview();
        }
        if (e.target.classList.contains('section-type-radio')) {
            updateSectionTypeCards();
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearErrors();

        if (submitBtn) submitBtn.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: new FormData(form),
            });

            const data = await response.json().catch(() => ({}));
            if (response.ok && data.success) {
                window.location.reload();
                return;
            }

            const messages = [];
            if (data.errors && typeof data.errors === 'object') {
                Object.values(data.errors).forEach((errs) => {
                    if (Array.isArray(errs)) messages.push(...errs);
                });
            }
            if (messages.length === 0 && data.message) {
                messages.push(data.message);
            }
            if (messages.length === 0) {
                messages.push('保存に失敗しました。入力内容をご確認ください。');
            }

            if (errorBox) {
                errorBox.innerHTML = `<ul class="list-disc list-inside space-y-0.5">${messages.map((m) => `<li>${escapeHtml(m)}</li>`).join('')}</ul>`;
                errorBox.classList.remove('hidden');
            }
        } catch (err) {
            console.error('Section form submit error:', err);
            if (errorBox) {
                errorBox.textContent = '通信エラーが発生しました。再度お試しください。';
                errorBox.classList.remove('hidden');
            }
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
}

function initDeleteModal() {
    const modal = document.getElementById('modal-section-delete');
    const form = document.getElementById('section-delete-form');
    const nameEl = document.getElementById('delete-section-name');
    if (!modal || !form) return;

    document.addEventListener('click', (e) => {
        const deleteBtn = e.target.closest('.btn-delete-section');
        if (!deleteBtn) return;

        const section = parseJsonDataset(deleteBtn.dataset.section);
        if (!section) return;

        form.action = section.destroy_url || '';
        if (nameEl) nameEl.textContent = section.name || '';
        openModal(modal);
    });
}

function initSortableRows(reorderUrl, csrfToken) {
    const tbody = document.getElementById('sections-sortable-body');
    const feedback = document.getElementById('section-reorder-feedback');
    if (!tbody || !reorderUrl) return;

    let draggedRow = null;

    const showFeedback = (message, isError = false) => {
        if (!feedback) return;
        feedback.textContent = message;
        feedback.className = isError
            ? 'px-3 py-2 rounded-xl text-xs font-bold border bg-red-50 border-red-200 text-red-700'
            : 'px-3 py-2 rounded-xl text-xs font-bold border bg-emerald-50 border-emerald-200 text-emerald-700';
        feedback.classList.remove('hidden');
        setTimeout(() => {
            feedback.classList.add('hidden');
        }, 3000);
    };

    const renumberRows = () => {
        tbody.querySelectorAll('tr.section-master-row').forEach((row, idx) => {
            const numEl = row.querySelector('.order-number');
            if (numEl) numEl.textContent = String(idx + 1);
        });
    };

    tbody.addEventListener('dragstart', (e) => {
        const row = e.target.closest('tr.section-master-row');
        if (!row) return;
        draggedRow = row;
        row.classList.add('opacity-50');
        if (e.dataTransfer) {
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', row.dataset.sectionId || '');
        }
    });

    tbody.addEventListener('dragover', (e) => {
        e.preventDefault();
        const targetRow = e.target.closest('tr.section-master-row');
        if (!targetRow || !draggedRow || targetRow === draggedRow) return;

        const rect = targetRow.getBoundingClientRect();
        const after = e.clientY > rect.top + rect.height / 2;
        if (after) {
            targetRow.after(draggedRow);
        } else {
            targetRow.before(draggedRow);
        }
    });

    tbody.addEventListener('dragend', async () => {
        if (!draggedRow) return;
        draggedRow.classList.remove('opacity-50');
        draggedRow = null;

        renumberRows();

        const sectionIds = Array.from(tbody.querySelectorAll('tr.section-master-row'))
            .map((row) => parseInt(row.dataset.sectionId || '0', 10))
            .filter((id) => id > 0);

        if (sectionIds.length === 0) return;

        try {
            const response = await fetch(reorderUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ section_ids: sectionIds }),
            });

            if (response.ok) {
                showFeedback('担当班マスターの表示順を更新しました。');
            } else {
                showFeedback('表示順の保存に失敗しました。', true);
            }
        } catch (err) {
            console.error('Section reorder error:', err);
            showFeedback('通信エラーにより表示順を保存できませんでした。', true);
        }
    });
}
