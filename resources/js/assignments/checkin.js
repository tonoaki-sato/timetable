import { showToast } from '../utils/ui.js';
import { getCsrfToken, openModal } from './dom.js';

export function initCheckin(workspace) {
    const editionId = workspace.dataset.editionId || '';
    const targetDate = workspace.dataset.targetDate || '';
    const checkinUrl = workspace.dataset.checkinUrl || '';
    const walkInUrl = workspace.dataset.walkInUrl || '';
    const qrUrlTemplate = workspace.dataset.qrUrlTemplate || '';

    const searchInput = document.getElementById('checkin-filter-search');
    const sectionSelect = document.getElementById('checkin-filter-section');
    const statusChips = Array.from(document.querySelectorAll('.js-checkin-status-chip'));
    const rows = Array.from(document.querySelectorAll('.js-checkin-row'));
    const visibleCountEl = document.getElementById('checkin-visible-count');
    let activeFilter = 'all';

    const recalcSummary = () => {
        let present = 0;
        let unconfirmed = 0;
        let late = 0;
        let absent = 0;
        rows.forEach((row) => {
            if (row.dataset.isAssigned !== '1') {
                return;
            }
            const st = row.dataset.attendanceStatus || 'unconfirmed';
            if (st === 'present') {
                present++;
            } else if (st === 'late') {
                late++;
            } else if (st === 'absent') {
                absent++;
            } else {
                unconfirmed++;
            }
        });
        const pEl = document.getElementById('checkin-stat-present');
        const uEl = document.getElementById('checkin-stat-unconfirmed');
        const lEl = document.getElementById('checkin-stat-late');
        const aEl = document.getElementById('checkin-stat-absent');
        if (pEl) pEl.textContent = `${present}名`;
        if (uEl) uEl.textContent = `${unconfirmed}名`;
        if (lEl) lEl.textContent = `${late}名`;
        if (aEl) aEl.textContent = `${absent}名`;
    };

    const applyFilter = () => {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        const sectionId = sectionSelect?.value || '';
        let visible = 0;

        rows.forEach((row) => {
            const haystack = row.dataset.searchText || '';
            const status = row.dataset.attendanceStatus || 'unconfirmed';
            const isAssigned = row.dataset.isAssigned === '1';
            const sectionIds = (row.dataset.sectionIds || '').split(',').filter(Boolean);

            const matchKeyword = keyword === '' || haystack.includes(keyword);
            const matchSection = sectionId === '' || sectionIds.includes(sectionId);
            const matchStatus = activeFilter === 'all'
                || (activeFilter === 'unassigned' ? !isAssigned : status === activeFilter);

            const show = matchKeyword && matchSection && matchStatus;
            row.classList.toggle('hidden', !show);
            if (show) {
                visible++;
            }
        });

        if (visibleCountEl) {
            visibleCountEl.textContent = String(visible);
        }
    };

    searchInput?.addEventListener('input', applyFilter);
    sectionSelect?.addEventListener('change', applyFilter);
    statusChips.forEach((chip) => {
        chip.addEventListener('click', () => {
            activeFilter = chip.dataset.checkinStatusFilter || 'all';
            statusChips.forEach((c) => {
                const isActive = c === chip;
                c.classList.toggle('bg-indigo-600', isActive);
                c.classList.toggle('text-white', isActive);
                c.classList.toggle('border-indigo-600', isActive);
                c.classList.toggle('bg-white', !isActive);
                c.classList.toggle('text-slate-700', !isActive);
                c.classList.toggle('border-slate-300', !isActive);
            });
            applyFilter();
        });
    });

    const postCheckin = async (staffId, payload) => {
        const res = await fetch(checkinUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                festival_edition_id: Number(editionId),
                target_date: targetDate,
                staff_id: Number(staffId),
                ...payload,
            }),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || '受付情報の更新に失敗しました。');
        }
        return data;
    };

    // 出席ステータス ワンタップ更新
    document.querySelectorAll('.js-checkin-status-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const staffId = btn.dataset.staffId || '';
            const status = btn.dataset.status || 'present';
            const row = btn.closest('.js-checkin-row');
            if (!staffId || !row || !checkinUrl) {
                return;
            }

            try {
                const data = await postCheckin(staffId, { attendance_status: status });
                const newStatus = data.checkin?.attendance_status || status;
                row.dataset.attendanceStatus = newStatus;

                row.querySelectorAll('.js-checkin-status-btn').forEach((b) => {
                    const activeClasses = (b.dataset.activeClass || '').split(' ').filter(Boolean);
                    const idleClasses = (b.dataset.idleClass || '').split(' ').filter(Boolean);
                    b.classList.remove(...activeClasses, ...idleClasses);
                    b.classList.add(...(b.dataset.status === newStatus ? activeClasses : idleClasses));
                });

                const timeEl = row.querySelector('.js-checkin-time');
                if (timeEl) {
                    timeEl.textContent = data.checkin?.checked_in_at_hi || '';
                }

                row.classList.toggle('bg-rose-50/30', newStatus === 'absent');
                row.classList.toggle('opacity-80', newStatus === 'absent');
                recalcSummary();
                applyFilter();
                showToast(data.message || '更新しました。', 'success');
            } catch (err) {
                showToast(err instanceof Error ? err.message : '更新に失敗しました。', 'error');
            }
        });
    });

    // 配布物チェックボックス即時更新
    document.querySelectorAll('.js-checkin-dist-checkbox').forEach((checkbox) => {
        checkbox.addEventListener('change', async () => {
            const staffId = checkbox.dataset.staffId || '';
            const field = checkbox.dataset.field || '';
            if (!staffId || !field || !checkinUrl) {
                return;
            }

            const checked = checkbox.checked;
            const label = checkbox.closest('label');

            try {
                const data = await postCheckin(staffId, { [field]: checked });
                label?.classList.toggle('border-emerald-300', checked);
                label?.classList.toggle('bg-emerald-50', checked);
                label?.classList.toggle('text-emerald-800', checked);
                label?.classList.toggle('border-slate-200', !checked);
                label?.classList.toggle('bg-white', !checked);
                label?.classList.toggle('text-slate-600', !checked);
                showToast(data.message || '配布状況を更新しました。', 'success');
            } catch (err) {
                checkbox.checked = !checked;
                showToast(err instanceof Error ? err.message : '更新に失敗しました。', 'error');
            }
        });
    });

    // QRコード提示モーダル
    let currentQrUrl = '';
    document.querySelectorAll('.js-open-staff-qr-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const staffId = btn.dataset.staffId || '';
            const staffName = btn.dataset.staffName || '';
            if (!staffId || !qrUrlTemplate) {
                return;
            }

            const nameEl = document.getElementById('staff-qr-modal-name');
            const svgWrap = document.getElementById('staff-qr-modal-svg');
            if (nameEl) {
                nameEl.textContent = staffName;
            }
            if (svgWrap) {
                svgWrap.textContent = '読み込み中...';
            }
            currentQrUrl = '';
            openModal('modal-staff-qr');

            try {
                const res = await fetch(qrUrlTemplate.replace('__STAFF_ID__', staffId), {
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error('QRコードの取得に失敗しました。');
                }
                currentQrUrl = data.shift_url || '';
                if (svgWrap && data.qr_data_uri) {
                    const img = document.createElement('img');
                    img.src = data.qr_data_uri;
                    img.alt = `${staffName}さんのマイシフトQRコード`;
                    img.className = 'w-44 h-44';
                    svgWrap.replaceChildren(img);
                }
            } catch {
                if (svgWrap) {
                    svgWrap.textContent = 'QRコードの読み込みに失敗しました。';
                }
            }
        });
    });

    document.getElementById('staff-qr-copy-url-btn')?.addEventListener('click', async () => {
        if (!currentQrUrl) {
            return;
        }
        try {
            await navigator.clipboard.writeText(currentQrUrl);
            showToast('マイシフトURLをコピーしました。', 'success');
        } catch {
            showToast('URLのコピーに失敗しました。', 'error');
        }
    });

    // 当日飛び込み登録＆即時配置モーダル
    const walkInForm = document.getElementById('walk-in-form');
    const walkInError = document.getElementById('walk-in-error');
    const walkInResult = document.getElementById('walk-in-qr-result');
    let lastWalkInUrl = '';

    document.getElementById('btn-open-walk-in-modal')?.addEventListener('click', () => {
        walkInForm?.classList.remove('hidden');
        walkInResult?.classList.add('hidden');
        walkInError?.classList.add('hidden');
        walkInForm?.reset();
        openModal('modal-walk-in');
    });

    walkInForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!walkInUrl) {
            return;
        }

        walkInError?.classList.add('hidden');
        const submitBtn = document.getElementById('walk-in-submit-btn');
        if (submitBtn) {
            submitBtn.setAttribute('disabled', 'disabled');
        }

        try {
            const formData = new FormData(walkInForm);
            const payload = {
                festival_edition_id: Number(formData.get('festival_edition_id')),
                target_date: String(formData.get('target_date') || ''),
                edition_section_id: Number(formData.get('edition_section_id')),
                name: String(formData.get('name') || ''),
                kana: String(formData.get('kana') || ''),
                affiliation: String(formData.get('affiliation') || ''),
                badge_distributed: formData.get('badge_distributed') === '1',
                happi_distributed: formData.get('happi_distributed') === '1',
                materials_distributed: formData.get('materials_distributed') === '1',
                notes: String(formData.get('notes') || ''),
            };

            const res = await fetch(walkInUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || '登録に失敗しました。');
            }

            const staff = data.staff || {};
            lastWalkInUrl = staff.myshift_url || '';
            const rName = document.getElementById('walk-in-result-name');
            const rSection = document.getElementById('walk-in-result-section');
            const rQr = document.getElementById('walk-in-result-qr');
            if (rName) rName.textContent = staff.name || '';
            if (rSection) rSection.textContent = `配置先: ${staff.section_name || ''}`;
            if (rQr && staff.qr_svg) {
                rQr.innerHTML = staff.qr_svg;
            }

            walkInForm.classList.add('hidden');
            walkInResult?.classList.remove('hidden');
        } catch (err) {
            if (walkInError) {
                walkInError.textContent = err instanceof Error ? err.message : '登録に失敗しました。';
                walkInError.classList.remove('hidden');
            }
        } finally {
            if (submitBtn) {
                submitBtn.removeAttribute('disabled');
            }
        }
    });

    document.getElementById('walk-in-copy-url-btn')?.addEventListener('click', async () => {
        if (!lastWalkInUrl) {
            return;
        }
        try {
            await navigator.clipboard.writeText(lastWalkInUrl);
            showToast('マイシフトURLをコピーしました。', 'success');
        } catch {
            showToast('URLのコピーに失敗しました。', 'error');
        }
    });

    document.getElementById('walk-in-done-reload-btn')?.addEventListener('click', () => {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', 'checkin');
        window.location.href = url.toString();
    });
}
