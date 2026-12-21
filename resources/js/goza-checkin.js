/**
 * ござ市 当日受付・集金（事後一括転記）画面スクリプト (Strict CSP準拠・ES Module)
 */
const formatYen = (value) => `¥${Number(value || 0).toLocaleString('ja-JP')}`;

const setText = (el, text) => {
    if (el) {
        el.textContent = text;
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('gozaBulkCheckinForm');
    if (!form) {
        return;
    }

    const searchInput = document.getElementById('gozaCheckinSearch');
    const filterButtons = Array.from(document.querySelectorAll('[data-filter-btn]'));
    const resetButton = document.getElementById('gozaCheckinFilterReset');
    const visibleCountEl = document.getElementById('gozaVisibleRowCount');
    const dirtyBadge = document.getElementById('gozaDirtyBadge');
    const bulkFillBtn = document.getElementById('btnBulkFillAttended');
    const addSaleBtn = document.getElementById('btnAddItemSaleRow');
    const salesBody = document.getElementById('gozaItemSalesBody');
    const salesEmpty = document.getElementById('gozaItemSalesEmpty');
    const saleTemplate = document.getElementById('gozaItemSaleRowTemplate');

    const getCheckinRows = () => Array.from(document.querySelectorAll('[data-checkin-row]'));
    const getSaleRows = () => Array.from(document.querySelectorAll('[data-item-sale-row]'));

    let currentFilter = '';
    const activeFilterBtn = filterButtons.find((btn) => btn.classList.contains('bg-indigo-600'));
    if (activeFilterBtn) {
        currentFilter = activeFilterBtn.dataset.filterBtn || '';
    }

    let nextSaleIndex = getSaleRows().length;

    const markDirty = () => {
        if (dirtyBadge) {
            dirtyBadge.classList.remove('hidden');
        }
    };

    const resolveSaleUnitPrice = (row) => {
        const select = row.querySelector('[data-role="sale-item"]');
        if (!select) {
            return 0;
        }
        const selectedVal = String(select.value || '');
        const originalItemId = select.dataset.originalItemId || '';
        const originalUnitPrice = select.dataset.originalUnitPrice;

        if (originalItemId !== '' && selectedVal === originalItemId && originalUnitPrice !== undefined) {
            return Number(originalUnitPrice || 0);
        }

        const opt = select.options[select.selectedIndex];
        return Number(opt?.dataset?.unitPrice || 0);
    };

    const updateSaleEmptyState = () => {
        if (!salesEmpty) {
            return;
        }
        salesEmpty.classList.toggle('hidden', getSaleRows().length > 0);
    };

    const recalcKpis = () => {
        let checkedIn = 0;
        let expected = 0;
        let absent = 0;
        let unpaidAll = 0;
        let collectedTotal = 0;

        getCheckinRows().forEach((row) => {
            const attSelect = row.querySelector('[data-role="attendance"]');
            const att = attSelect ? attSelect.value : row.dataset.attendance || 'expected';
            const paidOther = row.dataset.paidOtherDay === '1';
            const payChk = row.querySelector('[data-role="payment-completed"]');
            const amtInput = row.querySelector('[data-role="collected-amount"]');
            const paidToday = Boolean(payChk && payChk.checked);
            const amt = paidToday && amtInput ? Math.max(0, Number(amtInput.value || 0)) : 0;

            row.dataset.attendance = att;
            row.dataset.paidAnywhere = paidOther || paidToday ? '1' : '0';

            if (att === 'checked_in') {
                checkedIn++;
            } else if (att === 'cancelled' || att === 'no_show') {
                absent++;
            } else {
                expected++;
            }

            if (!paidOther && !paidToday) {
                unpaidAll++;
            }
            collectedTotal += amt;
        });

        let itemSalesTotal = 0;
        getSaleRows().forEach((row) => {
            const qtyInput = row.querySelector('[data-role="sale-qty"]');
            const subtotalEl = row.querySelector('[data-role="sale-subtotal"]');
            const qty = Math.max(0, Number(qtyInput?.value || 0));
            const subtotal = qty * resolveSaleUnitPrice(row);
            setText(subtotalEl, formatYen(subtotal));
            itemSalesTotal += subtotal;
        });

        setText(document.querySelector('[data-kpi="checked_in"]'), String(checkedIn));
        setText(document.querySelector('[data-kpi="expected"]'), String(expected));
        setText(document.querySelector('[data-kpi="absent"]'), String(absent));
        setText(document.querySelector('[data-kpi="unpaid_all"]'), String(unpaidAll));
        setText(document.querySelector('[data-kpi="collected_amount"]'), formatYen(collectedTotal));
        setText(document.querySelector('[data-kpi="item_sales_amount"]'), formatYen(itemSalesTotal));
        setText(document.querySelector('[data-kpi="total_cash_amount"]'), formatYen(collectedTotal + itemSalesTotal));
    };

    const syncUrlParams = () => {
        const url = new URL(window.location.href);
        const term = (searchInput?.value || '').trim();
        if (term) {
            url.searchParams.set('search', term);
        } else {
            url.searchParams.delete('search');
        }
        if (currentFilter) {
            url.searchParams.set('filter', currentFilter);
        } else {
            url.searchParams.delete('filter');
        }
        window.history.replaceState({}, '', url.toString());
    };

    const applyFilters = () => {
        const term = (searchInput?.value || '').trim().toLowerCase();
        let visibleCount = 0;

        getCheckinRows().forEach((row) => {
            const haystack = (row.dataset.search || '').toLowerCase();
            const att = row.dataset.attendance || 'expected';
            const paidAnywhere = row.dataset.paidAnywhere === '1';

            const matchesSearch = !term || haystack.includes(term);
            let matchesFilter = true;

            if (currentFilter === 'expected') {
                matchesFilter = att === 'expected';
            } else if (currentFilter === 'checked_in') {
                matchesFilter = att === 'checked_in';
            } else if (currentFilter === 'unpaid') {
                matchesFilter = !paidAnywhere;
            } else if (currentFilter === 'absent') {
                matchesFilter = att === 'cancelled' || att === 'no_show';
            }

            const show = matchesSearch && matchesFilter;
            row.classList.toggle('hidden', !show);
            if (show) {
                visibleCount++;
            }
        });

        setText(visibleCountEl, String(visibleCount));
        syncUrlParams();
    };

    const updateFilterButtonStyles = () => {
        filterButtons.forEach((btn) => {
            const isActive = (btn.dataset.filterBtn || '') === currentFilter;
            btn.className = isActive
                ? 'px-2.5 py-1 rounded-lg border font-bold transition cursor-pointer bg-indigo-600 text-white border-indigo-600'
                : 'px-2.5 py-1 rounded-lg border font-bold transition cursor-pointer bg-white text-slate-700 border-slate-300 hover:bg-slate-100';
        });
    };

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentFilter = btn.dataset.filterBtn || '';
            updateFilterButtonStyles();
            applyFilters();
        });
    });

    if (resetButton) {
        resetButton.addEventListener('click', () => {
            if (searchInput) {
                searchInput.value = '';
            }
            currentFilter = '';
            updateFilterButtonStyles();
            applyFilters();
        });
    }

    // 集金チェック連動・変更検知
    form.addEventListener('change', (e) => {
        const target = e.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }
        if (target.matches('[data-role="payment-completed"]')) {
            const row = target.closest('[data-checkin-row]');
            const amtInput = row?.querySelector('[data-role="collected-amount"]');
            if (amtInput instanceof HTMLInputElement) {
                amtInput.value = target.checked ? String(row?.dataset.dueAmount || 0) : '0';
            }
        }
        markDirty();
        recalcKpis();
        applyFilters();
    });

    form.addEventListener('input', (e) => {
        const target = e.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }
        markDirty();
        recalcKpis();
    });

    // 未転記を全員「出席・満額集金済」に一括セット
    if (bulkFillBtn) {
        bulkFillBtn.addEventListener('click', () => {
            getCheckinRows().forEach((row) => {
                const attSelect = row.querySelector('[data-role="attendance"]');
                if (!(attSelect instanceof HTMLSelectElement) || attSelect.disabled) {
                    return;
                }
                if (attSelect.value !== 'expected') {
                    return;
                }

                attSelect.value = 'checked_in';
                const paidOther = row.dataset.paidOtherDay === '1';
                if (!paidOther) {
                    const payChk = row.querySelector('[data-role="payment-completed"]');
                    const amtInput = row.querySelector('[data-role="collected-amount"]');
                    if (payChk instanceof HTMLInputElement && !payChk.disabled) {
                        payChk.checked = true;
                    }
                    if (amtInput instanceof HTMLInputElement && !amtInput.disabled) {
                        amtInput.value = String(row.dataset.dueAmount || 0);
                    }
                }
            });

            markDirty();
            recalcKpis();
            applyFilters();
        });
    }

    // 当日追加販売 行追加・削除
    if (addSaleBtn && salesBody && saleTemplate instanceof HTMLTemplateElement) {
        addSaleBtn.addEventListener('click', () => {
            const fragment = saleTemplate.content.cloneNode(true);
            const idx = nextSaleIndex++;
            fragment.querySelectorAll('[data-name-field]').forEach((el) => {
                const field = el.getAttribute('data-name-field');
                if (field) {
                    el.setAttribute('name', `item_sales[${idx}][${field}]`);
                }
            });
            salesBody.appendChild(fragment);
            updateSaleEmptyState();
            markDirty();
            recalcKpis();
        });
    }

    if (salesBody) {
        salesBody.addEventListener('click', (e) => {
            const target = e.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }
            const removeBtn = target.closest('[data-remove-sale-row]');
            if (!removeBtn) {
                return;
            }
            removeBtn.closest('[data-item-sale-row]')?.remove();
            updateSaleEmptyState();
            markDirty();
            recalcKpis();
        });
    }

    // 閲覧専用詳細モーダル
    const detailModal = document.getElementById('gozaReceptionDetailModal');
    const closeDetailModal = () => {
        detailModal?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    const fillList = (id, items, formatter, emptyLabel) => {
        const ul = document.getElementById(id);
        if (!ul) {
            return;
        }
        ul.textContent = '';
        if (!Array.isArray(items) || items.length === 0) {
            const li = document.createElement('li');
            li.className = 'text-slate-400';
            li.textContent = emptyLabel;
            ul.appendChild(li);
            return;
        }
        items.forEach((item) => {
            const li = document.createElement('li');
            li.textContent = formatter(item);
            ul.appendChild(li);
        });
    };

    document.querySelectorAll('[data-open-reception-detail]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!detailModal) {
                return;
            }
            let d = {};
            try {
                d = JSON.parse(btn.dataset.detail || '{}');
            } catch {
                return;
            }

            const codes = Array.isArray(d.booth_codes) && d.booth_codes.length > 0 ? d.booth_codes.join(', ') : '未配置';
            setText(document.getElementById('gozaDetailTitle'), d.vendor_name || '(名称未設定)');
            setText(document.getElementById('gozaDetailSub'), `[${codes}] ${d.application_code || ''}${d.vendor_kana ? ` / ${d.vendor_kana}` : ''}`);
            setText(document.getElementById('detailBoothFee'), formatYen(d.booth_fee_subtotal));
            setText(document.getElementById('detailRentalFee'), formatYen(d.rental_fee_subtotal));
            const adj = Number(d.fee_adjustment || 0);
            setText(document.getElementById('detailAdjustment'), `${adj > 0 ? '+' : ''}${formatYen(adj)}`);
            setText(document.getElementById('detailAdjustmentReason'), d.adjustment_reason ? `理由: ${d.adjustment_reason}` : '');
            setText(document.getElementById('detailTotalFee'), formatYen(d.total_fee));
            setText(
                document.getElementById('detailDueToday'),
                d.paid_other_day ? `¥0 (${d.paid_other_day_label || '他日程'}済)` : formatYen(d.due_amount_today)
            );
            setText(document.getElementById('detailMemberType'), d.member_type_label || '—');
            setText(document.getElementById('detailItemsSummary'), d.items_summary || '—');
            setText(document.getElementById('detailContactPerson'), d.contact_person || '—');
            setText(document.getElementById('detailContact'), d.contact || '—');

            fillList(
                'detailLinesList',
                d.lines,
                (l) => `・${l.category_label} ${l.booth_units}区画 (${formatYen(l.subtotal_fee)})`,
                '区分明細なし'
            );
            fillList(
                'detailEquipmentsList',
                d.equipments,
                (eq) => {
                    const pack = Number(eq.unit_pack_size || 1) > 1 ? ` [実${eq.physical_qty}個]` : '';
                    const bundle = Number(eq.bundled_qty || 0) > 0 ? ` [付属無料${eq.bundled_qty}${eq.unit_label}]` : '';
                    return `・${eq.name} ×${eq.requested_qty}${eq.unit_label}${pack}${bundle} (${formatYen(eq.subtotal_fee)})`;
                },
                '貸出備品なし'
            );
            fillList(
                'detailOtherDaysList',
                d.other_days,
                (od) => `・${od.timetable_name}: ${od.attendance_label} ／ ${od.payment_completed ? `集金済 ${formatYen(od.collected_amount)}` : '未集金'}`,
                '他日程の記録なし'
            );
            fillList(
                'detailTodaySalesList',
                d.today_sales,
                (s) => `・${s.item_name} ×${s.quantity}${s.unit_label} (${formatYen(s.subtotal_amount)})${s.notes ? ` — ${s.notes}` : ''}`,
                '本日の追加販売なし'
            );

            const watchEl = document.getElementById('detailWatchlistFlag');
            if (watchEl) {
                watchEl.classList.toggle('hidden', !d.is_watchlisted);
            }
            setText(document.getElementById('detailVendorNotes'), d.vendor_notes ? `出店者メモ: ${d.vendor_notes}` : '');
            setText(document.getElementById('detailConsultationMemo'), d.consultation_memo ? `相談メモ: ${d.consultation_memo}` : '');

            detailModal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        });
    });

    document.querySelectorAll('[data-close-detail-modal]').forEach((el) => {
        el.addEventListener('click', closeDetailModal);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeDetailModal();
        }
    });

    updateSaleEmptyState();
    recalcKpis();
    applyFilters();
});
