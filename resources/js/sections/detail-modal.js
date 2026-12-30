import { createEl, parseJsonDataset } from '../utils/dom.js';
import { openModal } from '../utils/modal.js';

/**
 * 担当班マスター 閲覧専用詳細モーダル
 */
export function initSectionDetailModal(editionSectionsUrlTemplate) {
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

        const section = parseJsonDataset(btn, 'section');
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
            childrenListEl.replaceChildren(
                ...children.map((c) =>
                    createEl(
                        'span',
                        {
                            className:
                                'inline-flex items-center space-x-1 px-2 py-0.5 rounded-lg bg-white border border-indigo-200 text-[11px] font-bold text-slate-700',
                        },
                        [
                            createEl('span', { textContent: c.icon || '📋' }),
                            createEl('span', { textContent: c.name || '' }),
                            createEl('span', {
                                className: 'text-[10px] text-slate-400',
                                textContent: `(${c.section_type_short_label || ''})`,
                            }),
                        ],
                    ),
                ),
            );
        }

        if (descriptionEl) descriptionEl.textContent = section.description || '登録されていません。';

        if (taskGroupsListEl) {
            const groups = Array.isArray(section.task_groups) ? section.task_groups : [];
            if (groups.length === 0) {
                taskGroupsListEl.replaceChildren(
                    createEl('span', {
                        className: 'text-slate-400',
                        textContent: '割り当てられているタスクグループはありません。',
                    }),
                );
            } else {
                taskGroupsListEl.replaceChildren(
                    ...groups.map((g) =>
                        createEl(
                            'span',
                            {
                                className:
                                    'inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-bold',
                            },
                            [
                                createEl('span', { textContent: g.icon || '📂' }),
                                createEl('span', { textContent: g.name || '' }),
                                createEl('span', {
                                    className: 'font-mono text-[10px] opacity-75',
                                    textContent: `(${String(g.tasks_count ?? 0)}件)`,
                                }),
                            ],
                        ),
                    ),
                );
            }
        }

        if (editionsListEl) {
            const editions = Array.isArray(section.editions) ? section.editions : [];
            if (editions.length === 0) {
                editionsListEl.replaceChildren(
                    createEl('div', {
                        className: 'p-3 bg-slate-50 rounded-xl border border-slate-200 text-slate-400 text-center',
                        textContent: 'どの開催回次にもまだ編成されていません。',
                    }),
                );
            } else {
                editionsListEl.replaceChildren(
                    ...editions.map((ed) => {
                        const href = editionSectionsUrlTemplate.replace('__EDITION_ID__', String(ed.id));
                        return createEl(
                            'a',
                            {
                                href,
                                className:
                                    'flex items-center justify-between p-2.5 rounded-xl border border-slate-200 bg-white hover:bg-indigo-50/50 hover:border-indigo-300 transition',
                            },
                            [
                                createEl('span', { className: 'font-bold text-slate-800', textContent: ed.name || '' }),
                                createEl('span', { className: 'flex items-center space-x-2' }, [
                                    createEl('span', {
                                        className: 'text-[11px] text-slate-500 font-mono',
                                        textContent: `${String(ed.year ?? '')}年`,
                                    }),
                                    createEl('span', {
                                        className: 'text-indigo-600 font-bold text-[11px]',
                                        textContent: '体制画面 →',
                                    }),
                                ]),
                            ],
                        );
                    }),
                );
            }
        }

        openModal(modal);
    });
}
