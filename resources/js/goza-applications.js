import { initBulkReview } from './goza-applications/bulk-review.js';

/**
 * ござ市 申込台帳・手動登録・補完編集・審査スクリプト (CSP準拠・外部ESモジュール)
 */
document.addEventListener('DOMContentLoaded', () => {
    initBulkReview();
    const detailModal = document.getElementById('modal-goza-app-detail');
    const formModal = document.getElementById('modal-goza-app-form');
    const reviewModal = document.getElementById('modal-goza-app-review');
    const mutationForm = document.getElementById('form-goza-app-mutation');
    const reviewForm = document.getElementById('form-goza-app-review');

    const closeAllModals = () => {
        [detailModal, formModal, reviewModal].forEach((m) => m?.classList.add('hidden'));
        document.body.classList.remove('overflow-hidden');
    };

    const openModal = (modal) => {
        if (!modal) return;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    document.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', closeAllModals);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });

    // 1. 閲覧詳細モーダル
    document.querySelectorAll('.btn-view-goza-app').forEach((btn) => {
        btn.addEventListener('click', () => {
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.application || '{}');
            } catch {
                return;
            }

            const setText = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.textContent = val || '—';
            };

            setText('detail-goza-code-vendor', `${payload.application_code || ''} ／ ${payload.vendor_name || ''}`);
            setText('detail-goza-fee', `${Number(payload.total_fee || 0).toLocaleString()} 円`);
            setText('detail-goza-contact', `${payload.vendor_contact || '—'}（${payload.vendor_contact_method_label || ''} / ${payload.vendor_email || '—'}）`);
            setText('detail-goza-safety', `${payload.food_hygiene_label || ''} ／ ${payload.fire_usage_label || ''}`);
            setText('detail-goza-items', [payload.items_summary, payload.item_details].filter(Boolean).join('\n'));
            setText('detail-goza-memo', payload.consultation_memo || '');

            const breakdownEl = document.getElementById('detail-goza-breakdown');
            if (breakdownEl) {
                breakdownEl.replaceChildren();
                (payload.lines || []).forEach((line) => {
                    const p = document.createElement('p');
                    p.textContent = `区画: ${line.booth_category_label} × ${line.booth_units}区画 = ${Number(line.subtotal_fee).toLocaleString()}円`;
                    breakdownEl.appendChild(p);
                });
                (payload.equipments || []).forEach((eq) => {
                    const p = document.createElement('p');
                    const bundled = Number(eq.bundled_qty || 0);
                    const bundledNote = bundled > 0 ? `（うちセット込${bundled}${eq.unit_label} 0円）` : '';
                    p.textContent = `貸出品: ${eq.name} × ${eq.requested_qty}${eq.unit_label}${bundledNote} = ${Number(eq.subtotal_fee).toLocaleString()}円`;
                    breakdownEl.appendChild(p);
                });
            }

            const historyEl = document.getElementById('detail-goza-vendor-history');
            if (historyEl) {
                historyEl.replaceChildren();
                const evals = payload.vendor_evaluations || [];
                const rels = payload.vendor_relations || [];
                if (evals.length === 0 && rels.length === 0) {
                    const p = document.createElement('p');
                    p.className = 'text-slate-400';
                    p.textContent = '過去評価・相性関係はありません（または閲覧制限）。';
                    historyEl.appendChild(p);
                } else {
                    evals.forEach((ev) => {
                        const p = document.createElement('p');
                        p.textContent = `[評価] ${ev.edition_name}: ${ev.grade_label} ${ev.notes || ''}`;
                        historyEl.appendChild(p);
                    });
                    rels.forEach((rel) => {
                        const p = document.createElement('p');
                        p.textContent = `[関係] ${rel.relation_label}: ${rel.related_vendor_name} ${rel.reason || ''}`;
                        historyEl.appendChild(p);
                    });
                }
            }

            openModal(detailModal);
        });
    });

    // 2. 区分明細行の動的生成・削除
    const linesContainer = document.getElementById('app-lines-container');
    const btnAddLine = document.getElementById('btn-add-app-line');
    let categoriesMap = {};
    if (linesContainer?.dataset.categories) {
        try {
            categoriesMap = JSON.parse(linesContainer.dataset.categories);
        } catch {
            categoriesMap = {};
        }
    }

    const renderLineRows = (lines) => {
        if (!linesContainer) return;
        linesContainer.replaceChildren();
        const rows = Array.isArray(lines) && lines.length > 0
            ? lines
            : [{ booth_category: 'general', booth_units: 1.0 }];

        rows.forEach((rowData, idx) => {
            const row = document.createElement('div');
            row.className = 'app-line-row grid grid-cols-12 gap-2 items-center';

            const catCol = document.createElement('div');
            catCol.className = 'col-span-7';
            const select = document.createElement('select');
            select.name = `lines[${idx}][booth_category]`;
            select.className = 'w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs';
            Object.entries(categoriesMap).forEach(([val, label]) => {
                const opt = document.createElement('option');
                opt.value = val;
                opt.textContent = label;
                if (val === rowData.booth_category) opt.selected = true;
                select.appendChild(opt);
            });
            catCol.appendChild(select);

            const unitCol = document.createElement('div');
            unitCol.className = 'col-span-3';
            const unitInput = document.createElement('input');
            unitInput.type = 'number';
            unitInput.name = `lines[${idx}][booth_units]`;
            unitInput.value = String(rowData.booth_units ?? 1.0);
            unitInput.step = '0.5';
            unitInput.min = '0.5';
            unitInput.max = '20';
            unitInput.required = true;
            unitInput.className = 'w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-mono';
            unitCol.appendChild(unitInput);

            const actionCol = document.createElement('div');
            actionCol.className = 'col-span-2 text-right';
            if (idx > 0) {
                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'px-2 py-1 bg-red-50 text-red-600 border border-red-200 rounded text-[10px] font-bold cursor-pointer';
                removeBtn.textContent = '削除';
                removeBtn.addEventListener('click', () => {
                    row.remove();
                    reindexLineRows();
                });
                actionCol.appendChild(removeBtn);
            } else {
                const span = document.createElement('span');
                span.className = 'text-slate-400 text-[11px]';
                span.textContent = '区画';
                actionCol.appendChild(span);
            }

            row.appendChild(catCol);
            row.appendChild(unitCol);
            row.appendChild(actionCol);
            linesContainer.appendChild(row);
        });
    };

    const reindexLineRows = () => {
        if (!linesContainer) return;
        linesContainer.querySelectorAll('.app-line-row').forEach((row, idx) => {
            const sel = row.querySelector('select');
            const inp = row.querySelector('input[type="number"]');
            if (sel) sel.name = `lines[${idx}][booth_category]`;
            if (inp) inp.name = `lines[${idx}][booth_units]`;
        });
    };

    if (btnAddLine && linesContainer) {
        btnAddLine.addEventListener('click', () => {
            const currentCount = linesContainer.querySelectorAll('.app-line-row').length;
            const currentRows = Array.from(linesContainer.querySelectorAll('.app-line-row')).map((r) => ({
                booth_category: r.querySelector('select')?.value || 'general',
                booth_units: r.querySelector('input')?.value || 1.0,
            }));
            currentRows.push({ booth_category: 'general', booth_units: 1.0 });
            if (currentCount < 10) {
                renderLineRows(currentRows);
            }
        });
    }

    // 既存出店者選択時の新規入力欄トグル
    const vendorSelect = document.getElementById('app_vendor_id');
    const newVendorBox = document.getElementById('new-vendor-fields');
    const toggleVendorBox = () => {
        if (!vendorSelect || !newVendorBox) return;
        newVendorBox.classList.toggle('hidden', vendorSelect.value !== '');
    };
    vendorSelect?.addEventListener('change', toggleVendorBox);

    // 2-b. 基本セット付属貸出品（現地調理ブースのタープテント → 三方幕）自動連動
    const equipInputs = Array.from(document.querySelectorAll('.app-equip-qty'));
    const bundledChildIds = new Set(
        equipInputs
            .map((inp) => inp.dataset.bundledRentalItemId || '')
            .filter((id) => id !== ''),
    );

    const hasOnsiteCookingLine = () => {
        if (!linesContainer) return false;
        return Array.from(linesContainer.querySelectorAll('.app-line-row select')).some(
            (sel) => sel.value === 'food_onsite_cooking',
        );
    };

    const syncBundledEquipments = ({ forceIfZero = false } = {}) => {
        if (!hasOnsiteCookingLine()) return;
        equipInputs.forEach((parentInp) => {
            const childId = parentInp.dataset.bundledRentalItemId || '';
            if (!childId) return;
            const childInp = equipInputs.find((i) => i.dataset.rentalItemId === childId);
            if (!childInp || childInp.dataset.manualOverride === '1') return;

            const parentQty = Math.max(0, Number(parentInp.value || 0));
            if (forceIfZero) {
                if (Number(childInp.value || 0) === 0 && parentQty > 0) {
                    childInp.value = String(parentQty);
                }
                return;
            }
            childInp.value = String(parentQty);
        });
    };

    equipInputs.forEach((inp) => {
        if (inp.dataset.bundledRentalItemId) {
            const onParentChange = () => syncBundledEquipments();
            inp.addEventListener('input', onParentChange);
            inp.addEventListener('change', onParentChange);
        }
        if (bundledChildIds.has(inp.dataset.rentalItemId || '')) {
            const markOverride = () => {
                inp.dataset.manualOverride = '1';
            };
            inp.addEventListener('input', markOverride);
            inp.addEventListener('change', markOverride);
        }
    });

    linesContainer?.addEventListener('change', () => {
        syncBundledEquipments({ forceIfZero: true });
    });

    // 3. 新規手動登録モーダル
    const btnCreate = document.getElementById('btn-open-create-goza-app');
    if (btnCreate && mutationForm) {
        btnCreate.addEventListener('click', () => {
            mutationForm.action = btnCreate.dataset.storeUrl || '';
            const methodInput = document.getElementById('goza-app-form-method');
            if (methodInput) methodInput.value = 'POST';
            const titleEl = document.getElementById('goza-app-form-title');
            if (titleEl) titleEl.textContent = '📝 ござ市 申込 手動登録（紙/FAX/メール）';
            const submitEl = document.getElementById('goza-app-form-submit-btn');
            if (submitEl) submitEl.textContent = '申込を登録する';

            if (vendorSelect) vendorSelect.value = '';
            toggleVendorBox();
            renderLineRows([{ booth_category: 'general', booth_units: 1.0 }]);
            document.querySelectorAll('.app-equip-qty').forEach((inp) => {
                inp.value = '0';
                delete inp.dataset.manualOverride;
            });

            openModal(formModal);
        });
    }

    // 4. 補完編集モーダル
    document.querySelectorAll('.btn-edit-goza-app').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!mutationForm) return;
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.application || '{}');
            } catch {
                return;
            }

            mutationForm.action = payload.update_url || '';
            const methodInput = document.getElementById('goza-app-form-method');
            if (methodInput) methodInput.value = 'PUT';
            const titleEl = document.getElementById('goza-app-form-title');
            if (titleEl) titleEl.textContent = `✏️ 申込の補完編集: ${payload.application_code || ''}`;
            const submitEl = document.getElementById('goza-app-form-submit-btn');
            if (submitEl) submitEl.textContent = '変更内容を保存・再計算';

            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val ?? '';
            };
            const setChk = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.checked = Boolean(val);
            };

            setVal('app_festival_edition_id', payload.festival_edition_id);
            setVal('app_member_type', payload.member_type || 'general');
            setVal('app_vendor_id', payload.vendor_id || '');
            toggleVendorBox();
            setVal('app_food_hygiene_type', payload.food_hygiene_type || 'none');
            setVal('app_fire_usage_type', payload.fire_usage_type || 'none');
            setVal('app_items_summary', payload.items_summary || '');
            setVal('app_heating_equipment_details', payload.heating_equipment_details || '');
            setVal('app_food_manager_name', payload.food_manager_name || '');
            setVal('app_food_manager_phone', payload.food_manager_phone || '');
            setVal('app_fee_adjustment', payload.fee_adjustment ?? 0);
            setVal('app_adjustment_reason', payload.adjustment_reason || '');
            setVal('app_consultation_memo', payload.consultation_memo || '');

            setChk('app_has_in_store_handwash', payload.has_in_store_handwash);
            setChk('app_is_own_storefront', payload.is_own_storefront);
            setChk('app_brings_own_screen', payload.brings_own_screen);
            setChk('app_agreed_rules', payload.agreed_rules);
            setChk('app_is_confirmed', payload.is_confirmed);

            renderLineRows(payload.lines || []);

            const qtyByItemId = {};
            (payload.equipments || []).forEach((eq) => {
                qtyByItemId[String(eq.goza_rental_item_id)] = String(eq.requested_qty || 0);
            });
            document.querySelectorAll('.app-equip-qty').forEach((inp) => {
                inp.value = qtyByItemId[inp.dataset.rentalItemId] || '0';
                delete inp.dataset.manualOverride;
            });
            if (hasOnsiteCookingLine()) {
                equipInputs.forEach((parentInp) => {
                    const childId = parentInp.dataset.bundledRentalItemId || '';
                    if (!childId) return;
                    const childInp = equipInputs.find((i) => i.dataset.rentalItemId === childId);
                    if (!childInp) return;
                    if (Number(childInp.value || 0) !== Number(parentInp.value || 0)) {
                        childInp.dataset.manualOverride = '1';
                    }
                });
            }

            openModal(formModal);
        });
    });

    // 5. 審査・通知モーダル
    document.querySelectorAll('.btn-review-goza-app').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!reviewForm) return;
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.application || '{}');
            } catch {
                return;
            }

            reviewForm.action = payload.review_url || '';
            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val ?? '';
            };

            setVal('review_priority_rank', payload.priority_rank || '');
            setVal('review_status', payload.status || 'received');
            setVal('review_notification_status', payload.notification_status || 'pending');
            setVal('review_consultation_memo', payload.consultation_memo || '');
            const chk = document.getElementById('review_is_confirmed');
            if (chk) chk.checked = Boolean(payload.is_confirmed);

            const warnEl = document.getElementById('review-vendor-warning');
            if (warnEl) {
                const alerts = [];
                if (payload.vendor_is_watchlisted) alerts.push('★ 出店者に「要注意・出禁フラグ」が立っています');
                if (payload.latest_eval_symbol === '★') alerts.push('前回評価が ★（要注意）です');
                if (payload.vendor_contact_method === 'phone_only') alerts.push('📞 連絡手段が「電話のみ」の事業者です');

                if (alerts.length > 0) {
                    warnEl.textContent = alerts.join(' ／ ');
                    warnEl.classList.remove('hidden');
                } else {
                    warnEl.classList.add('hidden');
                }
            }

            openModal(reviewModal);
        });
    });
});
