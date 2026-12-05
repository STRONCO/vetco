/**
 * VETCO POS — Módulo interactivo del Punto de Venta
 * - Búsqueda remota (AJAX con debounce) de productos/servicios y propietarios
 * - Carga dinámica de pacientes según el propietario seleccionado
 * - Inputs numéricos estrictos (bloqueo total de texto/letras/signos en todos los navegadores)
 * - Carrito con stepper de cantidades, descuentos por producto (% o $),
 *   y modificación de precio unitario con motivo obligatorio auditado
 * - Pagos dinámicos (1, 2 o más formas) con modo Contado por defecto y opción de Abonos
 */

export function sanitizeDecimalString(raw, maxDecimals = 2) {
    let cleaned = String(raw ?? '').replace(/,/g, '.').replace(/[^0-9.]/g, '');
    const dotIndex = cleaned.indexOf('.');
    if (dotIndex !== -1) {
        const intPart = cleaned.slice(0, dotIndex);
        const decPart = cleaned.slice(dotIndex + 1).replace(/\./g, '').slice(0, maxDecimals);
        cleaned = `${intPart}.${decPart}`;
    }
    return cleaned;
}

export function attachStrictNumericFilter(el, maxDecimals = 2) {
    if (!el || el.dataset.strictNumericBound === '1') return;
    el.dataset.strictNumericBound = '1';

    el.addEventListener('keydown', (e) => {
        const allowedKeys = [
            'Backspace', 'Delete', 'Tab', 'Escape', 'Enter',
            'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End',
        ];
        if (allowedKeys.includes(e.key) || e.ctrlKey || e.metaKey) return;
        if (/^[0-9]$/.test(e.key)) return;
        if ((e.key === '.' || e.key === ',') && maxDecimals > 0) {
            if (!el.value.includes('.')) return;
        }
        e.preventDefault();
    });

    el.addEventListener('input', () => {
        const sanitized = sanitizeDecimalString(el.value, maxDecimals);
        if (el.value !== sanitized) {
            el.value = sanitized;
        }
    });

    el.addEventListener('paste', (e) => {
        const text = (e.clipboardData || window.clipboardData)?.getData('text') ?? '';
        const sanitized = sanitizeDecimalString(text, maxDecimals);
        e.preventDefault();
        const start = el.selectionStart ?? el.value.length;
        const end = el.selectionEnd ?? el.value.length;
        const nextVal = sanitizeDecimalString(
            el.value.slice(0, start) + sanitized + el.value.slice(end),
            maxDecimals
        );
        el.value = nextVal;
        el.dispatchEvent(new Event('input', { bubbles: true }));
    });
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function money(val) {
    const n = Number(val) || 0;
    return '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function round2(val) {
    return Math.round((Number(val) + Number.EPSILON) * 100) / 100;
}

function round3(val) {
    return Math.round((Number(val) + Number.EPSILON) * 1000) / 1000;
}

export function initStrictNumericInputs() {
    document.querySelectorAll('[data-strict-numeric]').forEach((el) => {
        const decimals = parseInt(el.dataset.decimals || '2', 10);
        attachStrictNumericFilter(el, Number.isNaN(decimals) ? 2 : decimals);
    });
}

export function initInvoiceAbonoForm() {
    const form = document.getElementById('invoice-abono-form');
    if (!form) return;

    const methodEl = form.querySelector('#abono-method');
    const amountEl = form.querySelector('#abono-amount');
    const tenderedWrap = form.querySelector('#abono-tendered-wrap');
    const tenderedEl = form.querySelector('#abono-tendered');
    const refWrap = form.querySelector('#abono-ref-wrap');
    const feedbackEl = form.querySelector('#abono-feedback');
    const submitBtn = form.querySelector('#abono-submit-btn');
    const hasSession = form.dataset.hasSession === '1';
    const maxBalance = parseFloat(form.dataset.balance || '0');

    const sync = () => {
        const method = methodEl.value;
        const isCash = method === 'cash';
        tenderedWrap?.classList.toggle('hidden', !isCash);
        refWrap?.classList.toggle('hidden', isCash);

        const amount = parseFloat(amountEl.value) || 0;
        const tenderedRaw = tenderedEl?.value.trim() ?? '';
        const tendered = tenderedRaw !== '' ? (parseFloat(tenderedRaw) || 0) : amount;

        let error = '';
        let okMsg = '';

        if (isCash && !hasSession) {
            error = 'Debes abrir un turno de caja para recibir abonos en efectivo.';
        } else if (amount <= 0) {
            error = 'Ingresa un monto mayor a $0.00.';
        } else if (amount - maxBalance > 0.009) {
            error = `El abono no puede superar el saldo pendiente (${money(maxBalance)}).`;
        } else if (isCash && tenderedRaw !== '' && tendered + 0.001 < amount) {
            error = `Faltan ${money(amount - tendered)} por recibir en efectivo.`;
        } else if (isCash && tendered > amount) {
            okMsg = `Cambio a entregar: ${money(tendered - amount)}`;
        }

        if (feedbackEl) {
            if (error) {
                feedbackEl.textContent = error;
                feedbackEl.style.color = 'var(--status-danger)';
                feedbackEl.classList.remove('hidden');
            } else if (okMsg) {
                feedbackEl.textContent = okMsg;
                feedbackEl.style.color = 'var(--status-ok)';
                feedbackEl.classList.remove('hidden');
            } else {
                feedbackEl.classList.add('hidden');
            }
        }

        if (submitBtn) {
            submitBtn.disabled = Boolean(error);
        }
    };

    methodEl?.addEventListener('change', sync);
    amountEl?.addEventListener('input', sync);
    tenderedEl?.addEventListener('input', sync);
    sync();
}

export function initPosApp() {
    const root = document.getElementById('pos-app');
    if (!root) return;

    const configScript = document.getElementById('pos-bootstrap-data');
    if (!configScript) return;

    let boot = {};
    try {
        boot = JSON.parse(configScript.textContent || '{}');
    } catch (_) {
        return;
    }

    const endpoints = boot.endpoints || {};
    const paymentMethods = boot.paymentMethods || {};
    const hasActiveSession = Boolean(boot.hasActiveSession);
    const defaultMethod = hasActiveSession ? 'cash' : 'debit_card';

    // Estado central del POS
    const state = {
        products: Array.isArray(boot.initialProducts) ? boot.initialProducts : [],
        totalProductsCount: Number(boot.totalProductsCount || 0),
        totalMatching: Number(boot.totalProductsCount || 0),
        searchQuery: '',
        typeFilter: '',
        loadingProducts: false,
        cart: [],
        payments: [],
        allowPartial: Boolean(boot.oldState?.allow_partial),
        ownerId: boot.oldState?.owner_id || null,
        ownerLabel: boot.selectedOwner
            ? `${boot.selectedOwner.full_name}${boot.selectedOwner.phone ? ' · ' + boot.selectedOwner.phone : ''}`
            : '',
        patients: Array.isArray(boot.selectedOwnerPatients) ? boot.selectedOwnerPatients : [],
        patientId: boot.oldState?.patient_id || null,
        amountManuallyEdited: false,
    };

    // Hidratar carrito previo si venimos de un error de validación
    if (Array.isArray(boot.oldState?.items) && boot.oldState.items.length > 0) {
        state.cart = boot.oldState.items.map((item) => ({
            id: item.id,
            name: item.name,
            sku: item.sku || '',
            unit_of_measure: item.unit_of_measure || 'pieza',
            catalog_price: round2(item.catalog_price ?? item.price ?? 0),
            price: round2(item.price ?? 0),
            price_override_reason: item.price_override_reason || '',
            editingPrice: Math.abs((item.price ?? 0) - (item.catalog_price ?? item.price ?? 0)) > 0.009,
            tax_rate: round2(item.tax_rate ?? 0),
            track_inventory: Boolean(item.track_inventory),
            stock: round3(item.stock ?? 0),
            qty: Math.max(0.001, Number(item.qty || 1)),
            qtyText: String(item.qty || 1),
            discount_type: item.discount_type === 'percent' ? 'percent' : 'amount',
            discount_value: Math.max(0, Number(item.discount_value || 0)),
            discountText: Number(item.discount_value || 0) > 0 ? String(item.discount_value) : '',
            showDiscount: Number(item.discount_value || 0) > 0,
        }));
    }

    // Hidratar pagos previos o iniciar con 1 fila por defecto
    if (Array.isArray(boot.oldState?.payments) && boot.oldState.payments.length > 0) {
        state.payments = boot.oldState.payments.map((p) => ({
            method: p.payment_method || defaultMethod,
            amountText: p.amount !== null && p.amount !== undefined && p.amount !== '' ? String(p.amount) : '',
            tenderedText: p.tendered_amount !== null && p.tendered_amount !== undefined ? String(p.tendered_amount) : '',
            reference: p.reference_number || '',
        }));
        state.amountManuallyEdited = true;
    } else {
        state.payments = [
            { method: defaultMethod, amountText: '', tenderedText: '', reference: '' },
        ];
    }

    // Referencias DOM
    const elSearch = document.getElementById('pos-search');
    const elSearchClear = document.getElementById('pos-search-clear');
    const elTypePills = document.getElementById('pos-type-pills');
    const elCatalogMeta = document.getElementById('pos-catalog-meta');
    const elCatalog = document.getElementById('pos-catalog');
    const elCatalogEmpty = document.getElementById('pos-catalog-empty');
    const elCatalogResetBtn = document.getElementById('pos-catalog-reset');

    const elAppointmentId = document.getElementById('pos-appointment-id');
    const elDocType = document.getElementById('pos-document-type');
    const elCfdiRow = document.getElementById('pos-cfdi-fields');
    const elCartBadge = document.getElementById('pos-cart-count-badge');
    const elCartClearBtn = document.getElementById('pos-cart-clear-btn');
    const elCartItems = document.getElementById('pos-cart-items');
    const elCartEmpty = document.getElementById('pos-cart-empty');

    // Tickets en espera
    const elParkBtn = document.getElementById('pos-park-btn');
    const elParkedToggle = document.getElementById('pos-parked-toggle');
    const elParkedCount = document.getElementById('pos-parked-count');
    const elParkedPopover = document.getElementById('pos-parked-popover');
    const elParkedList = document.getElementById('pos-parked-list');

    // Concepto libre y Notas
    const elCustomToggle = document.getElementById('pos-custom-toggle');
    const elCustomPanel = document.getElementById('pos-custom-panel');
    const elCustomClose = document.getElementById('pos-custom-close');
    const elCustomDesc = document.getElementById('pos-custom-desc');
    const elCustomPrice = document.getElementById('pos-custom-price');
    const elCustomTax = document.getElementById('pos-custom-tax');
    const elCustomAddBtn = document.getElementById('pos-custom-add-btn');
    const elNotesToggle = document.getElementById('pos-notes-toggle');
    const elNotesWrap = document.getElementById('pos-notes-wrap');
    const elNotes = document.getElementById('pos-notes');

    // Modal alta rápida de cliente
    const elQuickOwnerOpen = document.getElementById('pos-quick-owner-open');
    const elQuickOwnerModal = document.getElementById('pos-quick-owner-modal');
    const elQuickOwnerClose = document.getElementById('pos-quick-owner-close');
    const elQuickOwnerCancel = document.getElementById('pos-quick-owner-cancel');
    const elQuickOwnerForm = document.getElementById('pos-quick-owner-form');
    const elQuickOwnerError = document.getElementById('pos-quick-owner-error');
    const elQuickOwnerSubmit = document.getElementById('pos-quick-owner-submit');
    const elQoName = document.getElementById('pos-qo-name');
    const elQoPhone = document.getElementById('pos-qo-phone');
    const elQoEmail = document.getElementById('pos-qo-email');

    const elSubtotal = document.getElementById('pos-subtotal');
    const elDiscountRow = document.getElementById('pos-discount-row');
    const elDiscountTotal = document.getElementById('pos-discount-total');
    const elTax = document.getElementById('pos-tax');
    const elTotal = document.getElementById('pos-total');

    const elAllowPartial = document.getElementById('pos-allow-partial');
    const elPartialBanner = document.getElementById('pos-partial-banner');
    const elPaymentsList = document.getElementById('pos-payments-list');
    const elAddPaymentBtn = document.getElementById('pos-add-payment-btn');
    const elPaymentSummary = document.getElementById('pos-payment-summary');
    const elSubmitBtn = document.getElementById('pos-submit-btn');
    const elAutoPrint = document.getElementById('pos-auto-print');
    const elForm = document.getElementById('pos-form');

    // Propietario / Paciente async
    const elOwnerId = document.getElementById('pos-owner-id');
    const elOwnerSearch = document.getElementById('pos-owner-search');
    const elOwnerClear = document.getElementById('pos-owner-clear');
    const elOwnerList = document.getElementById('pos-owner-list');
    const elPatientSelect = document.getElementById('pos-patient-id');

    // Comprobante emitido inline
    const elInlineSuccess = document.getElementById('pos-inline-success');
    const elEmittedSection = document.getElementById('pos-emitted-section');
    const elEmittedNumber = document.getElementById('pos-emitted-number');
    const elEmittedStatus = document.getElementById('pos-emitted-status');
    const elEmittedMeta = document.getElementById('pos-emitted-meta');
    const elEmittedPrintBtn = document.getElementById('pos-emitted-print-btn');
    const elEmittedWhatsappBtn = document.getElementById('pos-emitted-whatsapp-btn');
    const elEmittedShowBtn = document.getElementById('pos-emitted-show-btn');
    const elEmittedHideBtn = document.getElementById('pos-emitted-hide-btn');
    const elEmittedItems = document.getElementById('pos-emitted-items');
    const elEmittedTotals = document.getElementById('pos-emitted-totals');
    const elEmittedPayments = document.getElementById('pos-emitted-payments');

    const PARKED_STORAGE_KEY = `vetco_pos_parked_${boot.clinicId || 0}_${boot.branchId || 0}`;
    const DRAFT_STORAGE_KEY = `vetco_pos_draft_${boot.clinicId || 0}_${boot.branchId || 0}`;
    const AUTO_PRINT_KEY = 'vetco_pos_auto_print';

    let productAbortCtrl = null;
    let ownerAbortCtrl = null;
    let searchTimer = null;
    let ownerTimer = null;

    // ------------------------------------------------------------------
    // Cálculos financieros puros (espejo exacto de PosCheckoutService)
    // ------------------------------------------------------------------
    function calcItem(item) {
        const qty = Math.max(0, Number(item.qty) || 0);
        const unitPrice = Math.max(0, round2(item.price));
        const taxRate = Number(item.tax_rate) || 0;
        const gross = round2(qty * unitPrice);

        let discount = 0;
        const dVal = Math.max(0, Number(item.discount_value) || 0);
        if (item.discount_type === 'percent') {
            const pct = Math.min(100, dVal);
            discount = round2(gross * (pct / 100));
        } else {
            discount = Math.min(gross, round2(dVal));
        }

        const net = Math.max(0, round2(gross - discount));
        const taxAmount = round2(net * (taxRate / 100));
        const lineTotal = round2(net + taxAmount);
        const unitDiscount = qty > 0 ? round2(discount / qty) : 0;
        const unitNet = Math.max(0, round2(unitPrice - unitDiscount));
        const unitTax = round2(unitNet * (taxRate / 100));
        const unitWithTax = round2(unitNet + unitTax);
        const priceModified = Math.abs(unitPrice - round2(item.catalog_price)) > 0.009;

        return {
            qty,
            unitPrice,
            taxRate,
            gross,
            discount,
            net,
            taxAmount,
            lineTotal,
            unitDiscount,
            unitNet,
            unitTax,
            unitWithTax,
            priceModified,
        };
    }

    function calcTotals() {
        let subtotal = 0;
        let discountTotal = 0;
        let taxTotal = 0;
        let unitsCount = 0;

        state.cart.forEach((item) => {
            const c = calcItem(item);
            subtotal = round2(subtotal + c.gross);
            discountTotal = round2(discountTotal + c.discount);
            taxTotal = round2(taxTotal + c.taxAmount);
            unitsCount = round3(unitsCount + c.qty);
        });

        const total = round2(Math.max(0, (subtotal - discountTotal) + taxTotal));
        return { subtotal, discountTotal, taxTotal, total, unitsCount };
    }

    function qtyInCart(productId) {
        const found = state.cart.find((c) => c.id === productId);
        return found ? found.qty : 0;
    }

    // ------------------------------------------------------------------
    // Catálogo de productos (Render + AJAX search + Barcode scanner)
    // ------------------------------------------------------------------
    function renderCatalog() {
        const count = state.products.length;
        elCatalogEmpty?.classList.toggle('hidden', count > 0);
        elCatalog.innerHTML = '';

        if (state.loadingProducts) {
            elCatalogMeta.textContent = 'Buscando en catálogo...';
        } else if (state.searchQuery || state.typeFilter) {
            elCatalogMeta.textContent = `Mostrando ${count} de ${state.totalMatching} coincidencia(s)`;
        } else {
            elCatalogMeta.textContent = `Principales (${count}) · Busca entre ${state.totalProductsCount} activos`;
        }

        state.products.forEach((prod) => {
            const outOfStock = prod.track_inventory && prod.stock <= 0;
            const inCartQty = qtyInCart(prod.id);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.disabled = outOfStock;
            btn.className = [
                'pos-item-card text-left rounded-xl p-3.5 border transition flex flex-col justify-between gap-2',
                outOfStock
                    ? 'opacity-55 cursor-not-allowed'
                    : 'cursor-pointer hover:border-blue-400 active:scale-[0.99]',
            ].join(' ');
            btn.style.background = 'var(--surface-subtle)';
            btn.style.borderColor = inCartQty > 0 ? 'var(--brand-primary)' : 'var(--border-subtle)';

            const stockColor = outOfStock
                ? 'var(--status-danger)'
                : (prod.track_inventory && prod.stock <= 3 ? 'var(--status-warn)' : 'var(--text-secondary)');

            const stockText = prod.track_inventory
                ? (outOfStock ? 'Sin stock' : `Stock: ${prod.stock} ${prod.unit_of_measure}`)
                : 'Servicio';

            const taxRate = Number(prod.tax_rate) || 0;
            const priceWithTax = round2((Number(prod.price) || 0) * (1 + taxRate / 100));

            btn.innerHTML = `
                <div class="space-y-1">
                    <div class="flex items-start justify-between gap-2">
                        <div class="font-semibold text-sm leading-snug line-clamp-2">${escapeHtml(prod.name)}</div>
                        ${inCartQty > 0
                            ? `<span class="shrink-0 vetco-badge text-[10px] py-0 px-1.5" style="background: var(--brand-primary-soft); color: var(--brand-primary-light);">×${inCartQty}</span>`
                            : ''
                        }
                    </div>
                    <div class="text-[11px] font-mono truncate" style="color: var(--text-muted);">
                        ${escapeHtml(prod.sku)}${prod.presentation ? ' · ' + escapeHtml(prod.presentation) : ''}
                    </div>
                </div>
                <div class="flex items-end justify-between pt-1.5 border-t" style="border-color: var(--border-subtle);">
                    <span class="text-[11px] font-medium" style="color: ${stockColor};">${escapeHtml(stockText)}</span>
                    <div class="text-right leading-tight">
                        <div class="font-extrabold text-sm tabular-nums" style="color: var(--brand-primary-light);">${money(priceWithTax)}</div>
                        <div class="text-[10px] tabular-nums" style="color: var(--text-muted);">${taxRate > 0 ? `Base ${money(prod.price)} + IVA ${taxRate}%` : 'IVA 0%'}</div>
                    </div>
                </div>
            `;

            if (!outOfStock) {
                btn.addEventListener('click', () => addProductToCart(prod));
            }
            elCatalog.appendChild(btn);
        });
    }

    async function fetchProducts({ exact = false } = {}) {
        if (!endpoints.products) return null;

        if (productAbortCtrl) productAbortCtrl.abort();
        productAbortCtrl = new AbortController();

        state.loadingProducts = true;
        renderCatalog();

        const params = new URLSearchParams();
        if (state.searchQuery) params.set('q', state.searchQuery);
        if (state.typeFilter) params.set('type', state.typeFilter);
        if (exact) params.set('exact', '1');

        try {
            const res = await fetch(`${endpoints.products}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                signal: productAbortCtrl.signal,
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            state.products = Array.isArray(data.items) ? data.items : [];
            state.totalMatching = Number(data.total_matching ?? state.products.length);
            state.loadingProducts = false;
            renderCatalog();
            return data;
        } catch (err) {
            if (err.name === 'AbortError') return null;
            state.loadingProducts = false;
            renderCatalog();
            return null;
        }
    }

    elSearch?.addEventListener('input', () => {
        state.searchQuery = elSearch.value.trim();
        elSearchClear?.classList.toggle('hidden', state.searchQuery === '');
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => fetchProducts(), 220);
    });

    elSearchClear?.addEventListener('click', () => {
        elSearch.value = '';
        state.searchQuery = '';
        elSearchClear.classList.add('hidden');
        elSearch.focus();
        fetchProducts();
    });

    function syncTypePillsUi() {
        elTypePills?.querySelectorAll('[data-type-pill]').forEach((pill) => {
            const active = (pill.dataset.typePill || '') === state.typeFilter;
            pill.style.background = active ? 'var(--brand-primary)' : 'var(--surface-subtle)';
            pill.style.borderColor = active ? 'var(--brand-primary)' : 'var(--border-subtle)';
            pill.style.color = active ? '#fff' : 'var(--text-secondary)';
        });
    }

    elTypePills?.querySelectorAll('[data-type-pill]').forEach((pill) => {
        pill.addEventListener('click', () => {
            state.typeFilter = pill.dataset.typePill || '';
            syncTypePillsUi();
            fetchProducts();
        });
    });

    elCatalogResetBtn?.addEventListener('click', () => {
        elSearch.value = '';
        state.searchQuery = '';
        state.typeFilter = '';
        elSearchClear?.classList.add('hidden');
        syncTypePillsUi();
        fetchProducts();
    });

    elSearch?.addEventListener('keydown', async (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const q = elSearch.value.trim();
        if (!q) return;
        clearTimeout(searchTimer);
        state.searchQuery = q;
        const data = await fetchProducts({ exact: true });
        if (!data) return;

        const target = data.exact_match || (data.items?.length === 1 ? data.items[0] : null);
        if (target && !(target.track_inventory && target.stock <= 0)) {
            addProductToCart(target);
            elSearch.value = '';
            state.searchQuery = '';
            elSearchClear?.classList.add('hidden');
            fetchProducts();
        }
    });

    // ------------------------------------------------------------------
    // Propietario async + Pacientes dependientes
    // ------------------------------------------------------------------
    function renderOwnerOptions(owners) {
        if (!elOwnerList) return;
        elOwnerList.innerHTML = '';

        const generalBtn = document.createElement('button');
        generalBtn.type = 'button';
        generalBtn.className = 'w-full text-left px-3 py-2 rounded-lg text-xs font-semibold transition hover:bg-blue-500/15';
        generalBtn.textContent = 'Público en General (sin propietario)';
        generalBtn.addEventListener('click', () => selectOwner(null));
        elOwnerList.appendChild(generalBtn);

        if (!owners || owners.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'px-3 py-2 text-[11px]';
            empty.style.color = 'var(--text-muted)';
            empty.textContent = 'Sin propietarios coincidentes.';
            elOwnerList.appendChild(empty);
            return;
        }

        owners.forEach((ow) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'w-full text-left px-3 py-2 rounded-lg text-xs transition hover:bg-blue-500/15 flex flex-col';
            btn.innerHTML = `
                <span class="font-semibold">${escapeHtml(ow.full_name)}</span>
                <span class="text-[11px]" style="color: var(--text-muted);">${escapeHtml([ow.phone, ow.tax_id].filter(Boolean).join(' · ') || 'Sin teléfono/RFC')}</span>
            `;
            btn.addEventListener('click', () => selectOwner(ow));
            elOwnerList.appendChild(btn);
        });
    }

    function renderPatientsSelect() {
        if (!elPatientSelect) return;
        elPatientSelect.innerHTML = '';

        if (!state.ownerId) {
            elPatientSelect.disabled = true;
            elPatientSelect.innerHTML = '<option value="">Selecciona un propietario primero</option>';
            return;
        }

        elPatientSelect.disabled = false;
        const noneOpt = document.createElement('option');
        noneOpt.value = '';
        noneOpt.textContent = state.patients.length > 0 ? 'Ninguno / General' : 'Este propietario no tiene pacientes';
        elPatientSelect.appendChild(noneOpt);

        state.patients.forEach((pt) => {
            const opt = document.createElement('option');
            opt.value = String(pt.id);
            opt.textContent = `${pt.name} (${pt.species}${pt.breed ? ' · ' + pt.breed : ''})`;
            if (state.patientId && Number(state.patientId) === Number(pt.id)) {
                opt.selected = true;
            }
            elPatientSelect.appendChild(opt);
        });
    }

    async function selectOwner(owner) {
        elOwnerList?.classList.add('hidden');
        if (!owner) {
            state.ownerId = null;
            state.ownerLabel = '';
            state.patients = [];
            state.patientId = null;
            elOwnerId.value = '';
            elOwnerSearch.value = '';
            elOwnerClear?.classList.add('hidden');
            renderPatientsSelect();
            syncPaymentValidation();
            saveDraft();
            return;
        }

        state.ownerId = owner.id;
        state.ownerLabel = `${owner.full_name}${owner.phone ? ' · ' + owner.phone : ''}`;
        state.patientId = null;
        elOwnerId.value = String(owner.id);
        elOwnerSearch.value = state.ownerLabel;
        elOwnerClear?.classList.remove('hidden');
        syncPaymentValidation();
        saveDraft();

        if (endpoints.ownerPatientsBase) {
            try {
                elPatientSelect.disabled = true;
                elPatientSelect.innerHTML = '<option value="">Cargando pacientes...</option>';
                const url = endpoints.ownerPatientsBase.replace('__OWNER__', String(owner.id));
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                const data = await res.json();
                state.patients = Array.isArray(data.items) ? data.items : [];
            } catch (_) {
                state.patients = [];
            }
            renderPatientsSelect();
        }
    }

    async function fetchOwners(query = '') {
        if (!endpoints.owners) return;
        if (ownerAbortCtrl) ownerAbortCtrl.abort();
        ownerAbortCtrl = new AbortController();

        try {
            const params = new URLSearchParams();
            if (query) params.set('q', query);
            const res = await fetch(`${endpoints.owners}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                signal: ownerAbortCtrl.signal,
            });
            const data = await res.json();
            renderOwnerOptions(data.items || []);
        } catch (err) {
            if (err.name !== 'AbortError') {
                renderOwnerOptions(boot.initialOwners || []);
            }
        }
    }

    elOwnerSearch?.addEventListener('focus', () => {
        elOwnerList?.classList.remove('hidden');
        if (!elOwnerSearch.value.trim()) {
            renderOwnerOptions(boot.initialOwners || []);
        } else {
            fetchOwners(elOwnerSearch.value.trim());
        }
    });

    elOwnerSearch?.addEventListener('input', () => {
        const q = elOwnerSearch.value.trim();
        elOwnerList?.classList.remove('hidden');
        if (q === '') {
            selectOwner(null);
            renderOwnerOptions(boot.initialOwners || []);
            return;
        }
        clearTimeout(ownerTimer);
        ownerTimer = setTimeout(() => fetchOwners(q), 220);
    });

    elOwnerClear?.addEventListener('click', () => {
        selectOwner(null);
        elOwnerSearch?.focus();
    });

    elPatientSelect?.addEventListener('change', () => {
        state.patientId = elPatientSelect.value ? Number(elPatientSelect.value) : null;
        saveDraft();
    });

    document.addEventListener('click', (e) => {
        if (elOwnerList && !e.target.closest('#pos-owner-picker')) {
            elOwnerList.classList.add('hidden');
        }
    });

    // ------------------------------------------------------------------
    // Carrito: agregar, stepper, descuentos, cambio de precio con motivo
    // ------------------------------------------------------------------
    function addProductToCart(prod) {
        const existing = state.cart.find((item) => item.id === prod.id);
        if (existing) {
            const nextQty = round3(existing.qty + 1);
            if (existing.track_inventory && nextQty > existing.stock + 0.0001) {
                showInlineFlash(`Stock máximo alcanzado para ${existing.name} (${existing.stock} ${existing.unit_of_measure}).`);
                return;
            }
            existing.qty = nextQty;
            existing.qtyText = String(nextQty);
        } else {
            const initialQty = prod.track_inventory && prod.stock < 1 ? prod.stock : 1;
            state.cart.push({
                id: prod.id,
                name: prod.name,
                sku: prod.sku || '',
                unit_of_measure: prod.unit_of_measure || 'pieza',
                catalog_price: round2(prod.price),
                price: round2(prod.price),
                price_override_reason: '',
                editingPrice: false,
                tax_rate: round2(prod.tax_rate),
                track_inventory: Boolean(prod.track_inventory),
                stock: round3(prod.stock),
                qty: initialQty,
                qtyText: String(initialQty),
                discount_type: 'percent',
                discount_value: 0,
                discountText: '',
                showDiscount: false,
            });
        }
        syncDefaultPaymentWithTotal();
        renderAll();
    }

    function showInlineFlash(message) {
        const el = document.getElementById('pos-inline-alert');
        if (!el) return;
        el.textContent = message;
        el.classList.remove('hidden');
        clearTimeout(el._hideTimer);
        el._hideTimer = setTimeout(() => el.classList.add('hidden'), 3600);
    }

    function syncDefaultPaymentWithTotal() {
        if (state.cart.length === 0) {
            state.amountManuallyEdited = false;
            state.payments = [{ method: defaultMethod, amountText: '', tenderedText: '', reference: '' }];
        }
        // No autocompletar el importe aplicado al agregar productos:
        // el cajero debe capturar el monto o pulsar "Completar" explícitamente para evitar cobros accidentales.
    }

    function renderCart() {
        const { subtotal, discountTotal, taxTotal, total, unitsCount } = calcTotals();

        elCartBadge.textContent = state.cart.length === 0
            ? '0 artículos'
            : `${unitsCount} ${unitsCount === 1 ? 'unidad' : 'unidades'}`;
        elCartClearBtn?.classList.toggle('hidden', state.cart.length === 0);
        elParkBtn?.classList.toggle('hidden', state.cart.length === 0);
        elCartEmpty.classList.toggle('hidden', state.cart.length > 0);

        elSubtotal.textContent = money(subtotal);
        elDiscountRow.classList.toggle('hidden', discountTotal <= 0);
        elDiscountTotal.textContent = '-' + money(discountTotal);
        elTax.textContent = money(taxTotal);
        elTotal.textContent = money(total);

        elCartItems.innerHTML = '';

        state.cart.forEach((item, idx) => {
            const c = calcItem(item);
            const missingReason = c.priceModified && item.price_override_reason.trim().length < 5;

            const card = document.createElement('div');
            card.className = 'rounded-xl p-3 border text-xs space-y-2.5';
            card.style.background = 'var(--surface-subtle)';
            card.style.borderColor = missingReason
                ? 'var(--status-danger)'
                : (c.priceModified ? 'var(--status-warn)' : 'var(--border-subtle)');

            card.innerHTML = `
                <input type="hidden" name="items[${idx}][product_id]" value="${item.id ?? ''}">
                <input type="hidden" name="items[${idx}][description]" value="${escapeHtml(item.name)}">
                <input type="hidden" name="items[${idx}][quantity]" value="${item.qty}">
                <input type="hidden" name="items[${idx}][unit_price]" value="${item.price}">
                <input type="hidden" name="items[${idx}][price_override_reason]" value="${escapeHtml(item.price_override_reason)}">
                <input type="hidden" name="items[${idx}][discount_type]" value="${item.discount_type}">
                <input type="hidden" name="items[${idx}][discount_value]" value="${item.discount_value}">
                <input type="hidden" name="items[${idx}][tax_rate]" value="${item.tax_rate}">

                <!-- Fila 1: Nombre y quitar -->
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold text-xs leading-snug truncate">${escapeHtml(item.name)}</div>
                        <div data-role="unit-breakdown" class="flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-0.5 text-[11px] tabular-nums" style="color: var(--text-muted);">
                            <span class="font-semibold" style="color: var(--text-secondary);">Unit. c/IVA: ${money(c.unitWithTax)}</span>
                            <span>· Base: ${money(c.unitPrice)}</span>
                            ${c.unitDiscount > 0 ? `<span class="font-semibold" style="color: var(--status-ok);">· Desc. unit.: −${money(c.unitDiscount)}</span>` : ''}
                            <span>· IVA unit. (${c.taxRate}%): ${money(c.unitTax)}</span>
                            ${item.track_inventory ? `<span>· Disp: ${item.stock}</span>` : ''}
                            ${c.priceModified ? `<span class="font-semibold" style="color: var(--status-warn);">Precio modificado (cat. ${money(item.catalog_price)})</span>` : ''}
                        </div>
                    </div>
                    <button type="button" data-action="remove" class="shrink-0 h-6 w-6 rounded-lg inline-flex items-center justify-center transition hover:bg-red-500/15 cursor-pointer" style="color: var(--status-danger);" title="Quitar del carrito" aria-label="Quitar">✕</button>
                </div>

                <!-- Fila 2: Stepper cantidad + acciones rápidas + importe de línea con IVA -->
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="inline-flex items-center rounded-lg border overflow-hidden" style="border-color: var(--border-input); background: var(--surface-input);">
                        <button type="button" data-action="dec" class="h-8 w-8 inline-flex items-center justify-center font-bold text-sm transition hover:bg-blue-500/15 cursor-pointer" aria-label="Restar 1">−</button>
                        <input
                            type="text"
                            inputmode="decimal"
                            data-role="qty-input"
                            value="${escapeHtml(item.qtyText)}"
                            class="w-14 h-8 text-center text-xs font-bold tabular-nums bg-transparent focus:outline-none"
                            style="color: var(--text-primary);"
                            aria-label="Cantidad"
                        >
                        <button type="button" data-action="inc" class="h-8 w-8 inline-flex items-center justify-center font-bold text-sm transition hover:bg-blue-500/15 cursor-pointer" aria-label="Sumar 1">+</button>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button type="button" data-action="toggle-discount" class="px-2 py-1 rounded-lg border text-[11px] font-semibold transition cursor-pointer" style="border-color: ${c.discount > 0 ? 'var(--status-ok)' : 'var(--border-subtle)'}; color: ${c.discount > 0 ? 'var(--status-ok)' : 'var(--text-secondary)'}; background: ${c.discount > 0 ? 'var(--status-ok-bg)' : 'transparent'};">
                            ${c.discount > 0 ? `−${money(c.discount)}` : '% / $ Desc.'}
                        </button>
                        <button type="button" data-action="toggle-price" class="px-2 py-1 rounded-lg border text-[11px] font-semibold transition cursor-pointer" style="border-color: ${c.priceModified ? 'var(--status-warn)' : 'var(--border-subtle)'}; color: ${c.priceModified ? 'var(--status-warn)' : 'var(--text-secondary)'}; background: ${c.priceModified ? 'var(--status-warn-bg)' : 'transparent'};">
                            Precio
                        </button>
                    </div>

                    <div class="text-right ml-auto leading-tight">
                        ${c.discount > 0 ? `<div data-role="line-original" class="text-[10px] line-through tabular-nums" style="color: var(--text-muted);">${money(round2(c.gross * (1 + c.taxRate / 100)))}</div>` : ''}
                        <div data-role="line-total" class="font-extrabold text-sm tabular-nums">${money(c.lineTotal)}</div>
                        <div data-role="line-tax" class="text-[10.5px] tabular-nums" style="color: var(--text-muted);">IVA línea: ${money(c.taxAmount)}</div>
                    </div>
                </div>

                <!-- Panel Descuento por producto (% o $) -->
                <div class="${item.showDiscount ? '' : 'hidden'} pt-2 border-t flex flex-wrap items-center gap-2" style="border-color: var(--border-subtle);">
                    <span class="text-[11px] font-semibold" style="color: var(--text-muted);">Descuento:</span>
                    <div class="inline-flex rounded-lg border overflow-hidden" style="border-color: var(--border-input);">
                        <button type="button" data-action="disc-type" data-type="percent" class="px-2.5 py-1 text-[11px] font-bold cursor-pointer" style="background: ${item.discount_type === 'percent' ? 'var(--brand-primary)' : 'var(--surface-input)'}; color: ${item.discount_type === 'percent' ? '#fff' : 'var(--text-secondary)'};">%</button>
                        <button type="button" data-action="disc-type" data-type="amount" class="px-2.5 py-1 text-[11px] font-bold cursor-pointer" style="background: ${item.discount_type === 'amount' ? 'var(--brand-primary)' : 'var(--surface-input)'}; color: ${item.discount_type === 'amount' ? '#fff' : 'var(--text-secondary)'};">$</button>
                    </div>
                    <input
                        type="text"
                        inputmode="decimal"
                        data-role="discount-input"
                        value="${escapeHtml(item.discountText)}"
                        placeholder="${item.discount_type === 'percent' ? '0 - 100%' : '0.00'}"
                        class="vetco-input w-24 min-h-[32px] py-1 px-2 text-xs tabular-nums"
                    >
                    <span class="text-[11px] font-semibold tabular-nums ml-auto" style="color: var(--status-ok);">
                        ${c.discount > 0 ? `Ahorro: −${money(c.discount)}` : 'Sin descuento'}
                    </span>
                </div>

                <!-- Panel Modificación de Precio con motivo obligatorio -->
                <div class="${item.editingPrice || c.priceModified ? '' : 'hidden'} pt-2 border-t space-y-2" style="border-color: var(--border-subtle);">
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="text-[11px] font-semibold" style="color: var(--text-muted);">Precio unitario ($):</label>
                        <input
                            type="text"
                            inputmode="decimal"
                            data-role="price-input"
                            value="${escapeHtml(item.priceText ?? String(item.price))}"
                            class="vetco-input w-28 min-h-[32px] py-1 px-2 text-xs tabular-nums"
                        >
                        ${c.priceModified ? `<button type="button" data-action="restore-price" class="text-[11px] underline cursor-pointer" style="color: var(--brand-primary-light);">Restaurar (${money(item.catalog_price)})</button>` : ''}
                    </div>
                    ${c.priceModified ? `
                        <div>
                            <input
                                type="text"
                                data-role="price-reason"
                                value="${escapeHtml(item.price_override_reason)}"
                                maxlength="255"
                                placeholder="Motivo obligatorio del cambio de precio (mín. 5 caracteres)..."
                                class="vetco-input min-h-[34px] py-1.5 px-2.5 text-xs"
                                style="border-color: ${missingReason ? 'var(--status-danger)' : 'var(--status-warn)'};"
                            >
                            ${missingReason ? `<p class="text-[10.5px] mt-1 font-medium" style="color: var(--status-danger);">Indica por qué se modificó el precio (mínimo 5 caracteres).</p>` : ''}
                        </div>
                    ` : ''}
                </div>
            `;

            // Listeners del renglón
            card.querySelector('[data-action="remove"]').addEventListener('click', () => {
                state.cart.splice(idx, 1);
                syncDefaultPaymentWithTotal();
                renderAll();
            });

            card.querySelector('[data-action="dec"]').addEventListener('click', () => {
                const next = round3(item.qty - 1);
                if (next <= 0) {
                    state.cart.splice(idx, 1);
                } else {
                    item.qty = next;
                    item.qtyText = String(next);
                }
                syncDefaultPaymentWithTotal();
                renderAll();
            });

            card.querySelector('[data-action="inc"]').addEventListener('click', () => {
                const next = round3(item.qty + 1);
                if (item.track_inventory && next > item.stock + 0.0001) {
                    showInlineFlash(`Stock insuficiente para ${item.name} (disponible: ${item.stock}).`);
                    return;
                }
                item.qty = next;
                item.qtyText = String(next);
                syncDefaultPaymentWithTotal();
                renderAll();
            });

            const qtyInput = card.querySelector('[data-role="qty-input"]');
            attachStrictNumericFilter(qtyInput, 3);
            qtyInput.addEventListener('input', () => {
                item.qtyText = qtyInput.value;
                const parsed = parseFloat(qtyInput.value);
                if (!Number.isNaN(parsed) && parsed > 0) {
                    if (item.track_inventory && parsed > item.stock + 0.0001) {
                        item.qty = item.stock;
                        item.qtyText = String(item.stock);
                        qtyInput.value = item.qtyText;
                        showInlineFlash(`Cantidad ajustada al stock disponible (${item.stock}).`);
                    } else {
                        item.qty = round3(parsed);
                    }
                    syncDefaultPaymentWithTotal();
                    updateCartTotalsInPlace(card, item, idx);
                    syncPaymentsInPlace();
                    renderCatalog();
                }
            });
            qtyInput.addEventListener('blur', () => {
                const parsed = parseFloat(item.qtyText);
                if (Number.isNaN(parsed) || parsed <= 0) {
                    item.qty = Math.min(1, item.track_inventory && item.stock > 0 ? item.stock : 1);
                    item.qtyText = String(item.qty);
                } else {
                    item.qty = round3(parsed);
                    item.qtyText = String(item.qty);
                }
                syncDefaultPaymentWithTotal();
                renderAll();
            });

            card.querySelector('[data-action="toggle-discount"]').addEventListener('click', () => {
                item.showDiscount = !item.showDiscount;
                renderCart();
            });

            card.querySelectorAll('[data-action="disc-type"]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    item.discount_type = btn.dataset.type === 'percent' ? 'percent' : 'amount';
                    if (item.discount_type === 'percent' && item.discount_value > 100) {
                        item.discount_value = 100;
                        item.discountText = '100';
                    }
                    syncDefaultPaymentWithTotal();
                    renderAll();
                });
            });

            const discInput = card.querySelector('[data-role="discount-input"]');
            if (discInput) {
                attachStrictNumericFilter(discInput, 2);
                discInput.addEventListener('input', () => {
                    item.discountText = discInput.value;
                    let val = parseFloat(discInput.value) || 0;
                    const gross = round2(item.qty * item.price);
                    if (item.discount_type === 'percent' && val > 100) {
                        val = 100;
                        item.discountText = '100';
                        discInput.value = '100';
                    } else if (item.discount_type === 'amount' && val > gross) {
                        val = gross;
                        item.discountText = gross.toFixed(2);
                        discInput.value = item.discountText;
                    }
                    item.discount_value = round2(val);
                    syncDefaultPaymentWithTotal();
                    updateCartTotalsInPlace(card, item, idx);
                    syncPaymentsInPlace();
                });
            }

            card.querySelector('[data-action="toggle-price"]').addEventListener('click', () => {
                item.editingPrice = !item.editingPrice;
                item.priceText = String(item.price);
                renderCart();
            });

            const priceInput = card.querySelector('[data-role="price-input"]');
            if (priceInput) {
                attachStrictNumericFilter(priceInput, 2);
                priceInput.addEventListener('input', () => {
                    item.priceText = priceInput.value;
                    const wasModified = Math.abs(item.price - item.catalog_price) > 0.009;
                    const parsed = parseFloat(priceInput.value);
                    item.price = Number.isNaN(parsed) ? 0 : round2(parsed);
                    const nowModified = Math.abs(item.price - item.catalog_price) > 0.009;

                    if (item.discount_type === 'amount') {
                        const gross = round2(item.qty * item.price);
                        if (item.discount_value > gross) {
                            item.discount_value = gross;
                            item.discountText = gross > 0 ? gross.toFixed(2) : '';
                        }
                    }

                    syncDefaultPaymentWithTotal();
                    if (wasModified !== nowModified) {
                        renderAll();
                        // Recuperar foco en el input de precio
                        const refocused = elCartItems.children[idx]?.querySelector('[data-role="price-input"]');
                        refocused?.focus();
                        refocused?.setSelectionRange(refocused.value.length, refocused.value.length);
                    } else {
                        updateCartTotalsInPlace(card, item, idx);
                        syncPaymentsInPlace();
                    }
                });
            }

            const restoreBtn = card.querySelector('[data-action="restore-price"]');
            restoreBtn?.addEventListener('click', () => {
                item.price = item.catalog_price;
                item.priceText = String(item.catalog_price);
                item.price_override_reason = '';
                item.editingPrice = false;
                syncDefaultPaymentWithTotal();
                renderAll();
            });

            const reasonInput = card.querySelector('[data-role="price-reason"]');
            reasonInput?.addEventListener('input', () => {
                item.price_override_reason = reasonInput.value;
                const hiddenReason = card.querySelector(`input[name="items[${idx}][price_override_reason]"]`);
                if (hiddenReason) hiddenReason.value = item.price_override_reason;
                const stillMissing = item.price_override_reason.trim().length < 5;
                card.style.borderColor = stillMissing ? 'var(--status-danger)' : 'var(--status-warn)';
                reasonInput.style.borderColor = stillMissing ? 'var(--status-danger)' : 'var(--status-warn)';
                syncPaymentValidation();
            });

            elCartItems.appendChild(card);
        });
    }

    function updateCartTotalsInPlace(card, item, idx) {
        const { subtotal, discountTotal, taxTotal, total, unitsCount } = calcTotals();
        const c = calcItem(item);

        const qHidden = card.querySelector(`input[name="items[${idx}][quantity]"]`);
        if (qHidden) qHidden.value = String(item.qty);
        const pHidden = card.querySelector(`input[name="items[${idx}][unit_price]"]`);
        if (pHidden) pHidden.value = String(item.price);
        const dHidden = card.querySelector(`input[name="items[${idx}][discount_value]"]`);
        if (dHidden) dHidden.value = String(item.discount_value);

        const lineTotalEl = card.querySelector('[data-role="line-total"]');
        if (lineTotalEl) lineTotalEl.textContent = money(c.lineTotal);

        const lineTaxEl = card.querySelector('[data-role="line-tax"]');
        if (lineTaxEl) lineTaxEl.textContent = `IVA línea: ${money(c.taxAmount)}`;

        const unitBreakdownEl = card.querySelector('[data-role="unit-breakdown"]');
        if (unitBreakdownEl) {
            unitBreakdownEl.innerHTML = `
                <span class="font-semibold" style="color: var(--text-secondary);">Unit. c/IVA: ${money(c.unitWithTax)}</span>
                <span>· Base: ${money(c.unitPrice)}</span>
                ${c.unitDiscount > 0 ? `<span class="font-semibold" style="color: var(--status-ok);">· Desc. unit.: −${money(c.unitDiscount)}</span>` : ''}
                <span>· IVA unit. (${c.taxRate}%): ${money(c.unitTax)}</span>
                ${item.track_inventory ? `<span>· Disp: ${item.stock}</span>` : ''}
                ${c.priceModified ? `<span class="font-semibold" style="color: var(--status-warn);">Precio modificado (cat. ${money(item.catalog_price)})</span>` : ''}
            `;
        }

        const discBtn = card.querySelector('[data-action="toggle-discount"]');
        if (discBtn) discBtn.textContent = c.discount > 0 ? `−${money(c.discount)}` : '% / $ Desc.';

        elCartBadge.textContent = `${unitsCount} ${unitsCount === 1 ? 'unidad' : 'unidades'}`;
        elSubtotal.textContent = money(subtotal);
        elDiscountRow.classList.toggle('hidden', discountTotal <= 0);
        elDiscountTotal.textContent = '-' + money(discountTotal);
        elTax.textContent = money(taxTotal);
        elTotal.textContent = money(total);
        saveDraft();
    }

    elCartClearBtn?.addEventListener('click', async () => {
        if (state.cart.length === 0) return;
        const ok = await (window.vetcoConfirm
            ? window.vetcoConfirm('¿Vaciar todos los conceptos del carrito actual?')
            : Promise.resolve(window.confirm('¿Vaciar todos los conceptos del carrito actual?')));
        if (!ok) return;
        state.cart = [];
        syncDefaultPaymentWithTotal();
        renderAll();
    });

    function isSimpleSingleCash(pay) {
        return pay.method === 'cash' && state.payments.length === 1 && !state.allowPartial;
    }

    function syncSimpleCashAmount(pay) {
        if (!isSimpleSingleCash(pay)) return;
        const { total } = calcTotals();
        const tenderedRaw = pay.tenderedText.trim();
        const tendered = tenderedRaw !== '' ? round2(parseFloat(tenderedRaw) || 0) : 0;
        if (tendered > 0 && total > 0) {
            pay.amountText = round2(Math.min(tendered, total)).toFixed(2);
        } else {
            pay.amountText = '';
        }
    }

    function syncPaymentsInPlace() {
        const boxes = elPaymentsList?.children;
        if (!boxes || boxes.length !== state.payments.length) {
            renderPayments();
            return;
        }
        state.payments.forEach((pay, idx) => {
            syncSimpleCashAmount(pay);
            const box = boxes[idx];
            const hiddenAmt = box?.querySelector('[data-role="pay-amount-hidden"]');
            if (hiddenAmt) hiddenAmt.value = pay.amountText;
            const amtEl = box?.querySelector('[data-role="pay-amount"]');
            if (amtEl && document.activeElement !== amtEl && amtEl.value !== pay.amountText) {
                amtEl.value = pay.amountText;
            }
            if (box) {
                updatePaymentRowCashFeedback(box, pay);
            }
        });
        syncPaymentValidation();
    }

    // ------------------------------------------------------------------
    // Concepto libre (cargo manual) y Notas del ticket
    // ------------------------------------------------------------------
    elCustomToggle?.addEventListener('click', () => {
        elCustomPanel?.classList.toggle('hidden');
        if (!elCustomPanel?.classList.contains('hidden')) {
            elCustomDesc?.focus();
        }
    });

    elCustomClose?.addEventListener('click', () => {
        elCustomPanel?.classList.add('hidden');
    });

    function addCustomItem() {
        const desc = (elCustomDesc?.value || '').trim();
        const price = round2(parseFloat(elCustomPrice?.value || '') || 0);
        const taxRate = round2(parseFloat(elCustomTax?.value || '16') || 0);

        if (desc.length < 2) {
            showInlineFlash('Escribe una descripción para el concepto libre.');
            elCustomDesc?.focus();
            return;
        }
        if (price <= 0) {
            showInlineFlash('Indica un precio mayor a $0.00 para el concepto libre.');
            elCustomPrice?.focus();
            return;
        }

        state.cart.push({
            id: null,
            name: desc,
            sku: 'MANUAL',
            unit_of_measure: 'servicio',
            catalog_price: price,
            price,
            price_override_reason: '',
            editingPrice: false,
            tax_rate: taxRate,
            track_inventory: false,
            stock: 0,
            qty: 1,
            qtyText: '1',
            discount_type: 'percent',
            discount_value: 0,
            discountText: '',
            showDiscount: false,
        });

        if (elCustomDesc) elCustomDesc.value = '';
        if (elCustomPrice) elCustomPrice.value = '';
        elCustomPanel?.classList.add('hidden');

        syncDefaultPaymentWithTotal();
        renderAll();
    }

    elCustomAddBtn?.addEventListener('click', addCustomItem);
    [elCustomDesc, elCustomPrice].forEach((input) => {
        input?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                addCustomItem();
            }
        });
    });

    elNotesToggle?.addEventListener('click', () => {
        elNotesWrap?.classList.toggle('hidden');
        if (!elNotesWrap?.classList.contains('hidden')) {
            elNotes?.focus();
        }
    });

    elNotes?.addEventListener('input', () => {
        saveDraft();
    });

    // ------------------------------------------------------------------
    // Auto-guardado del borrador activo en localStorage (por clínica/sucursal)
    // ------------------------------------------------------------------
    function clearDraft() {
        try {
            localStorage.removeItem(DRAFT_STORAGE_KEY);
        } catch (_) {}
    }

    function loadDraft() {
        try {
            const raw = localStorage.getItem(DRAFT_STORAGE_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            return parsed && typeof parsed === 'object' ? parsed : null;
        } catch (_) {
            return null;
        }
    }

    function saveDraft() {
        const notesVal = (elNotes?.value || '').trim();
        if (state.cart.length === 0 && !state.ownerId && notesVal === '') {
            clearDraft();
            return;
        }
        try {
            localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify({
                savedAt: Date.now(),
                ownerId: state.ownerId,
                ownerLabel: state.ownerLabel,
                patientId: state.patientId,
                patients: state.patients,
                notes: elNotes?.value || '',
                allowPartial: state.allowPartial,
                cart: state.cart,
            }));
        } catch (_) {}
    }

    // ------------------------------------------------------------------
    // Ventas en espera (Pausar / Retomar tickets en localStorage)
    // ------------------------------------------------------------------
    function loadParkedTickets() {
        try {
            const raw = localStorage.getItem(PARKED_STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (_) {
            return [];
        }
    }

    function saveParkedTickets(list) {
        try {
            localStorage.setItem(PARKED_STORAGE_KEY, JSON.stringify(list));
        } catch (_) {}
    }

    function renderParkedTickets() {
        const list = loadParkedTickets();
        if (elParkedCount) elParkedCount.textContent = String(list.length);
        elParkedToggle?.classList.toggle('hidden', list.length === 0);

        if (!elParkedList) return;
        if (list.length === 0) {
            elParkedPopover?.classList.add('hidden');
            elParkedList.innerHTML = '';
            return;
        }

        elParkedList.innerHTML = '';
        list.forEach((ticket, i) => {
            const row = document.createElement('div');
            row.className = 'rounded-lg p-2 border flex items-center justify-between gap-2 text-xs';
            row.style.background = 'var(--surface-subtle)';
            row.style.borderColor = 'var(--border-subtle)';
            row.innerHTML = `
                <div class="min-w-0 flex-1">
                    <div class="font-semibold truncate">${escapeHtml(ticket.ownerLabel || 'Público en General')}</div>
                    <div class="text-[11px] tabular-nums" style="color: var(--text-muted);">
                        ${ticket.itemsCount} art. · ${money(ticket.total)} · ${escapeHtml(ticket.timeLabel || '')}
                    </div>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" data-park-resume="${i}" class="vetco-btn vetco-btn-primary text-[11px] py-1 px-2 min-h-[28px]">Retomar</button>
                    <button type="button" data-park-del="${i}" class="h-7 w-7 rounded-md inline-flex items-center justify-center text-xs hover:bg-red-500/15 cursor-pointer" style="color: var(--status-danger);" title="Eliminar">✕</button>
                </div>
            `;

            row.querySelector('[data-park-resume]')?.addEventListener('click', async () => {
                if (state.cart.length > 0) {
                    const ok = await (window.vetcoConfirm
                        ? window.vetcoConfirm('El carrito actual será reemplazado por el ticket en espera. ¿Continuar?')
                        : Promise.resolve(window.confirm('El carrito actual será reemplazado por el ticket en espera. ¿Continuar?')));
                    if (!ok) return;
                }
                const current = loadParkedTickets();
                const [resumed] = current.splice(i, 1);
                saveParkedTickets(current);
                if (!resumed) return;

                state.cart = Array.isArray(resumed.cart) ? resumed.cart : [];
                state.allowPartial = Boolean(resumed.allowPartial);
                state.ownerId = resumed.ownerId || null;
                state.ownerLabel = resumed.ownerLabel || '';
                state.patients = Array.isArray(resumed.patients) ? resumed.patients : [];
                state.patientId = resumed.patientId || null;
                state.amountManuallyEdited = false;

                if (elOwnerId) elOwnerId.value = state.ownerId ? String(state.ownerId) : '';
                if (elOwnerSearch) elOwnerSearch.value = state.ownerLabel;
                elOwnerClear?.classList.toggle('hidden', !state.ownerId);
                if (elNotes) {
                    elNotes.value = resumed.notes || '';
                    elNotesWrap?.classList.toggle('hidden', !elNotes.value);
                }
                if (elAllowPartial) {
                    elAllowPartial.checked = state.allowPartial;
                    elPartialBanner?.classList.toggle('hidden', !state.allowPartial);
                }

                renderPatientsSelect();
                syncDefaultPaymentWithTotal();
                renderAll();
                renderParkedTickets();
                elParkedPopover?.classList.add('hidden');
                showInlineSuccess('Ticket en espera retomado.');
            });

            row.querySelector('[data-park-del]')?.addEventListener('click', () => {
                const current = loadParkedTickets();
                current.splice(i, 1);
                saveParkedTickets(current);
                renderParkedTickets();
            });

            elParkedList.appendChild(row);
        });
    }

    elParkBtn?.addEventListener('click', () => {
        if (state.cart.length === 0) return;
        const { total } = calcTotals();
        const now = new Date();
        const timeLabel = now.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
        const list = loadParkedTickets();
        list.unshift({
            savedAt: Date.now(),
            timeLabel,
            ownerId: state.ownerId,
            ownerLabel: state.ownerLabel,
            patientId: state.patientId,
            patients: state.patients,
            notes: elNotes?.value || '',
            allowPartial: state.allowPartial,
            cart: state.cart,
            itemsCount: state.cart.length,
            total,
        });
        saveParkedTickets(list.slice(0, 10));
        resetPosAfterCheckout({ keepSuccess: true });
        renderParkedTickets();
        showInlineSuccess('Ticket guardado en espera.');
    });

    elParkedToggle?.addEventListener('click', (e) => {
        e.stopPropagation();
        elParkedPopover?.classList.toggle('hidden');
    });

    document.addEventListener('click', (e) => {
        if (elParkedPopover && !e.target.closest('#pos-parked-wrap')) {
            elParkedPopover.classList.add('hidden');
        }
    });

    // ------------------------------------------------------------------
    // Alta rápida de Propietario desde el POS
    // ------------------------------------------------------------------
    function openQuickOwnerModal() {
        elQuickOwnerError?.classList.add('hidden');
        elQuickOwnerForm?.reset();
        elQuickOwnerModal?.classList.remove('hidden');
        elQoName?.focus();
    }

    function closeQuickOwnerModal() {
        elQuickOwnerModal?.classList.add('hidden');
    }

    elQuickOwnerOpen?.addEventListener('click', openQuickOwnerModal);
    elQuickOwnerClose?.addEventListener('click', closeQuickOwnerModal);
    elQuickOwnerCancel?.addEventListener('click', closeQuickOwnerModal);
    elQuickOwnerModal?.addEventListener('click', (e) => {
        if (e.target === elQuickOwnerModal) closeQuickOwnerModal();
    });

    elQuickOwnerForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!endpoints.storeOwner) return;

        elQuickOwnerError?.classList.add('hidden');
        const originalText = elQuickOwnerSubmit?.textContent || 'Guardar y Seleccionar';
        if (elQuickOwnerSubmit) {
            elQuickOwnerSubmit.disabled = true;
            elQuickOwnerSubmit.textContent = 'Guardando...';
        }

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const doFetch = typeof window.vetcoFetch === 'function' ? window.vetcoFetch : fetch;
            const res = await doFetch(endpoints.storeOwner, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    full_name: (elQoName?.value || '').trim(),
                    phone: (elQoPhone?.value || '').trim(),
                    email: (elQoEmail?.value || '').trim() || null,
                }),
            });

            const isJson = (res.headers.get('content-type') || '').includes('application/json');
            const data = isJson ? await res.json() : null;
            if (!res.ok) {
                const errMsg = res.status === 419
                    ? 'Tu sesión expiró por inactividad. Recarga la página e intenta nuevamente.'
                    : (data?.errors
                        ? Object.values(data.errors).flat()[0]
                        : (data?.message || 'No se pudo registrar el propietario.'));
                if (elQuickOwnerError) {
                    elQuickOwnerError.textContent = errMsg;
                    elQuickOwnerError.classList.remove('hidden');
                }
                return;
            }

            if (data.owner) {
                if (Array.isArray(boot.initialOwners)) {
                    boot.initialOwners.unshift(data.owner);
                }
                await selectOwner(data.owner);
            }
            closeQuickOwnerModal();
            showInlineSuccess(data.message || 'Propietario registrado y seleccionado.');
        } catch (err) {
            if (elQuickOwnerError) {
                elQuickOwnerError.textContent = err?.name === 'AbortError'
                    ? 'La conexión tardó demasiado. Revisa tu internet e intenta de nuevo.'
                    : 'Error de conexión al registrar el cliente.';
                elQuickOwnerError.classList.remove('hidden');
            }
        } finally {
            if (elQuickOwnerSubmit) {
                elQuickOwnerSubmit.disabled = false;
                elQuickOwnerSubmit.textContent = originalText;
            }
        }
    });

    // ------------------------------------------------------------------
    // Atajos de teclado del POS (F2, F4, F8, Escape)
    // ------------------------------------------------------------------
    document.addEventListener('keydown', (e) => {
        if (e.key === 'F2') {
            e.preventDefault();
            elSearch?.focus();
            elSearch?.select();
        } else if (e.key === 'F4') {
            e.preventDefault();
            elOwnerSearch?.focus();
            elOwnerSearch?.select();
        } else if (e.key === 'F8') {
            e.preventDefault();
            const firstPayInput = elPaymentsList?.querySelector('[data-role="pay-amount"], [data-role="pay-tendered"]');
            if (firstPayInput) {
                firstPayInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstPayInput.focus();
                firstPayInput.select();
            }
        } else if (e.key === 'Escape') {
            elOwnerList?.classList.add('hidden');
            elParkedPopover?.classList.add('hidden');
            elCustomPanel?.classList.add('hidden');
            closeQuickOwnerModal();
        }
    });

    // ------------------------------------------------------------------
    // Pagos dinámicos (1, 2 o N métodos) + Contado vs Abono
    // ------------------------------------------------------------------
    function renderPayments() {
        const { total } = calcTotals();
        elPaymentsList.innerHTML = '';

        state.payments.forEach((pay, idx) => {
            const isCash = pay.method === 'cash';
            const simpleCash = isSimpleSingleCash(pay);
            if (simpleCash) {
                syncSimpleCashAmount(pay);
            }

            const amount = parseFloat(pay.amountText) || 0;
            const tenderedRaw = pay.tenderedText.trim();
            const tendered = tenderedRaw !== '' ? (parseFloat(tenderedRaw) || 0) : (simpleCash ? 0 : amount);
            const targetCash = simpleCash ? total : amount;
            const cashShortfall = isCash && targetCash > 0 && tenderedRaw !== '' && tendered + 0.001 < targetCash;
            const cashChange = isCash && targetCash > 0 && tendered > targetCash ? round2(tendered - targetCash) : 0;

            const box = document.createElement('div');
            box.className = 'rounded-xl p-3 border space-y-2.5';
            box.style.background = 'var(--surface-subtle)';
            box.style.borderColor = cashShortfall ? 'var(--status-danger)' : 'var(--border-subtle)';

            const methodOptions = Object.entries(paymentMethods).map(([k, label]) => {
                const disabledCash = k === 'cash' && !hasActiveSession;
                return `<option value="${escapeHtml(k)}" ${pay.method === k ? 'selected' : ''}>${escapeHtml(label)}${disabledCash ? ' (Caja cerrada)' : ''}</option>`;
            }).join('');

            const otherSum = state.payments.reduce((acc, p, i) => i === idx ? acc : round2(acc + (parseFloat(p.amountText) || 0)), 0);
            const remainingForRow = round2(Math.max(0, total - otherSum));

            box.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-muted);">${state.payments.length > 1 ? `Pago #${idx + 1}` : 'Pago'}</span>
                    <div class="flex items-center gap-2">
                        ${!simpleCash && total > 0 && Math.abs(amount - remainingForRow) > 0.009 ? `
                            <button type="button" data-action="fill-remaining" class="text-[11px] font-semibold underline cursor-pointer" style="color: var(--brand-primary-light);">
                                Completar (${money(remainingForRow)})
                            </button>
                        ` : ''}
                        ${state.payments.length > 1 ? `
                            <button type="button" data-action="remove-pay" class="text-xs px-1.5 rounded hover:bg-red-500/15 cursor-pointer" style="color: var(--status-danger);" title="Eliminar forma de pago">✕</button>
                        ` : ''}
                    </div>
                </div>

                ${simpleCash ? `<input type="hidden" name="payments[${idx}][amount]" data-role="pay-amount-hidden" value="${escapeHtml(pay.amountText)}">` : ''}

                <div class="grid grid-cols-1 ${simpleCash ? 'sm:grid-cols-2' : 'sm:grid-cols-3'} gap-2">
                    <div>
                        <label class="block text-[10.5px] font-semibold mb-1" style="color: var(--text-muted);">Método</label>
                        <select name="payments[${idx}][payment_method]" data-role="pay-method" class="vetco-input text-xs min-h-[36px] py-1.5 px-2">
                            ${methodOptions}
                        </select>
                    </div>
                    ${!simpleCash ? `
                        <div>
                            <label class="block text-[10.5px] font-semibold mb-1" style="color: var(--text-muted);">${state.allowPartial ? 'Abono de hoy ($)' : (state.payments.length > 1 ? 'Monto a aplicar ($)' : 'Monto cobrado ($)')}</label>
                            <input
                                type="text"
                                inputmode="decimal"
                                name="payments[${idx}][amount]"
                                data-role="pay-amount"
                                value="${escapeHtml(pay.amountText)}"
                                placeholder="${state.allowPartial ? '0.00 (o parcial)' : '0.00'}"
                                class="vetco-input text-xs min-h-[36px] py-1.5 px-2.5 tabular-nums"
                            >
                        </div>
                    ` : ''}
                    ${isCash ? `
                        <div>
                            <label class="block text-[10.5px] font-semibold mb-1" style="color: var(--text-muted);">Efectivo recibido ($)</label>
                            <input
                                type="text"
                                inputmode="decimal"
                                name="payments[${idx}][tendered_amount]"
                                data-role="pay-tendered"
                                value="${escapeHtml(pay.tenderedText)}"
                                placeholder="${simpleCash ? (total > 0 ? 'Ej. ' + total.toFixed(2) : '0.00') : (amount > 0 ? 'Exacto (' + amount.toFixed(2) + ')' : 'Exacto')}"
                                class="vetco-input text-xs min-h-[36px] py-1.5 px-2.5 tabular-nums"
                                style="border-color: ${cashShortfall ? 'var(--status-danger)' : 'var(--border-input)'};"
                            >
                        </div>
                    ` : `
                        <div>
                            <label class="block text-[10.5px] font-semibold mb-1" style="color: var(--text-muted);">Referencia / Folio</label>
                            <input
                                type="text"
                                name="payments[${idx}][reference_number]"
                                data-role="pay-ref"
                                value="${escapeHtml(pay.reference)}"
                                maxlength="100"
                                placeholder="Opcional (ej. AUTH-123)"
                                class="vetco-input text-xs min-h-[36px] py-1.5 px-2.5"
                            >
                        </div>
                    `}
                </div>

                ${isCash && (simpleCash ? total > 0 : amount > 0) ? `
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div class="flex flex-wrap items-center gap-1">
                            <button type="button" data-bill="exact" class="px-2 py-0.5 rounded-md border text-[10.5px] font-semibold cursor-pointer hover:border-blue-400" style="border-color: var(--border-subtle); color: var(--text-secondary);">Exacto${simpleCash ? ` (${money(total)})` : ''}</button>
                            ${[100, 200, 500, 1000].map((bill) => `
                                <button type="button" data-bill="${bill}" class="px-2 py-0.5 rounded-md border text-[10.5px] font-semibold cursor-pointer hover:border-blue-400 tabular-nums" style="border-color: var(--border-subtle); color: var(--text-secondary);">$${bill}</button>
                            `).join('')}
                        </div>
                        <div class="text-xs font-semibold tabular-nums" data-role="cash-feedback">
                            ${cashShortfall
                                ? `<span style="color: var(--status-danger);">Faltan ${money(targetCash - tendered)} por recibir</span>`
                                : (cashChange > 0
                                    ? `<span style="color: var(--status-ok);">Cambio: ${money(cashChange)}</span>`
                                    : (tenderedRaw !== '' && tendered >= targetCash
                                        ? `<span style="color: var(--status-ok);">Pago exacto</span>`
                                        : `<span style="color: var(--text-muted);">Captura el efectivo recibido</span>`))
                            }
                        </div>
                    </div>
                ` : ''}

                ${isCash && !hasActiveSession ? `
                    <p class="text-[11px] font-semibold" style="color: var(--status-danger);">
                        No hay caja abierta en esta sucursal. Cambia de método o abre tu caja.
                    </p>
                ` : ''}
            `;

            box.querySelector('[data-role="pay-method"]').addEventListener('change', (e) => {
                pay.method = e.target.value;
                if (pay.method !== 'cash') {
                    pay.tenderedText = '';
                }
                renderPayments();
            });

            const amountInput = box.querySelector('[data-role="pay-amount"]');
            if (amountInput) {
                attachStrictNumericFilter(amountInput, 2);
                amountInput.addEventListener('input', () => {
                    state.amountManuallyEdited = true;
                    pay.amountText = amountInput.value;
                    updatePaymentRowCashFeedback(box, pay);
                    syncPaymentValidation();
                });
            }

            const tenderedInput = box.querySelector('[data-role="pay-tendered"]');
            if (tenderedInput) {
                attachStrictNumericFilter(tenderedInput, 2);
                tenderedInput.addEventListener('input', () => {
                    pay.tenderedText = tenderedInput.value;
                    if (simpleCash) {
                        syncSimpleCashAmount(pay);
                        const hiddenAmt = box.querySelector('[data-role="pay-amount-hidden"]');
                        if (hiddenAmt) hiddenAmt.value = pay.amountText;
                    } else if (state.allowPartial && state.payments.length === 1 && !state.amountManuallyEdited && amountInput) {
                        const parsedTendered = parseFloat(tenderedInput.value);
                        if (!Number.isNaN(parsedTendered) && parsedTendered >= 0 && parsedTendered <= total + 0.009) {
                            pay.amountText = tenderedInput.value;
                            amountInput.value = tenderedInput.value;
                        }
                    }
                    updatePaymentRowCashFeedback(box, pay);
                    syncPaymentValidation();
                });
            }

            const refInput = box.querySelector('[data-role="pay-ref"]');
            refInput?.addEventListener('input', () => {
                pay.reference = refInput.value;
            });

            box.querySelector('[data-action="fill-remaining"]')?.addEventListener('click', () => {
                state.amountManuallyEdited = true;
                pay.amountText = remainingForRow.toFixed(2);
                renderPayments();
            });

            box.querySelector('[data-action="remove-pay"]')?.addEventListener('click', () => {
                state.payments.splice(idx, 1);
                renderPayments();
            });

            box.querySelectorAll('[data-bill]').forEach((billBtn) => {
                billBtn.addEventListener('click', () => {
                    const b = billBtn.dataset.bill;
                    if (b === 'exact') {
                        if (simpleCash) {
                            pay.tenderedText = total.toFixed(2);
                            syncSimpleCashAmount(pay);
                        } else {
                            pay.tenderedText = '';
                        }
                    } else {
                        const billVal = Number(b);
                        pay.tenderedText = billVal.toFixed(2);
                        if (simpleCash) {
                            syncSimpleCashAmount(pay);
                        } else if (state.allowPartial && state.payments.length === 1 && !state.amountManuallyEdited && billVal < total) {
                            pay.amountText = billVal.toFixed(2);
                        }
                    }
                    renderPayments();
                });
            });

            elPaymentsList.appendChild(box);
        });

        syncPaymentValidation();
    }

    function updatePaymentRowCashFeedback(box, pay) {
        if (pay.method !== 'cash') return;
        const { total } = calcTotals();
        const simpleCash = isSimpleSingleCash(pay);
        const amount = parseFloat(pay.amountText) || 0;
        const targetCash = simpleCash ? total : amount;
        const tenderedRaw = pay.tenderedText.trim();
        const tendered = tenderedRaw !== '' ? (parseFloat(tenderedRaw) || 0) : (simpleCash ? 0 : amount);
        const cashShortfall = targetCash > 0 && tenderedRaw !== '' && tendered + 0.001 < targetCash;
        const cashChange = targetCash > 0 && tendered > targetCash ? round2(tendered - targetCash) : 0;

        box.style.borderColor = cashShortfall ? 'var(--status-danger)' : 'var(--border-subtle)';
        const tInput = box.querySelector('[data-role="pay-tendered"]');
        if (tInput) {
            tInput.style.borderColor = cashShortfall ? 'var(--status-danger)' : 'var(--border-input)';
            tInput.placeholder = simpleCash
                ? (total > 0 ? `Ej. ${total.toFixed(2)}` : '0.00')
                : (amount > 0 ? `Exacto (${amount.toFixed(2)})` : 'Exacto');
        }
        const fb = box.querySelector('[data-role="cash-feedback"]');
        if (fb) {
            if (cashShortfall) {
                fb.innerHTML = `<span style="color: var(--status-danger);">Faltan ${money(targetCash - tendered)} por recibir</span>`;
            } else if (cashChange > 0) {
                fb.innerHTML = `<span style="color: var(--status-ok);">Cambio: ${money(cashChange)}</span>`;
            } else if (tenderedRaw !== '' && tendered >= targetCash && targetCash > 0) {
                fb.innerHTML = `<span style="color: var(--status-ok);">Pago exacto</span>`;
            } else {
                fb.innerHTML = `<span style="color: var(--text-muted);">Captura el efectivo recibido</span>`;
            }
        }
    }

    function syncPaymentValidation() {
        const { total } = calcTotals();
        let appliedTotal = 0;
        let totalChange = 0;
        let blockReason = '';

        if (state.cart.length === 0) {
            blockReason = 'Agrega al menos un producto o servicio.';
        }

        // Revisar motivos de cambio de precio
        if (!blockReason) {
            for (const item of state.cart) {
                const c = calcItem(item);
                if (c.priceModified && item.price_override_reason.trim().length < 5) {
                    blockReason = `Indica el motivo del cambio de precio en "${item.name}".`;
                    break;
                }
            }
        }

        // Revisar pagos
        for (const pay of state.payments) {
            const amount = round2(parseFloat(pay.amountText) || 0);
            if (amount <= 0) continue;
            appliedTotal = round2(appliedTotal + amount);

            if (pay.method === 'cash') {
                if (!hasActiveSession && !blockReason) {
                    blockReason = 'Abre un turno de caja antes de cobrar en efectivo.';
                }
                const tenderedRaw = pay.tenderedText.trim();
                const tendered = tenderedRaw !== '' ? round2(parseFloat(tenderedRaw) || 0) : amount;
                if (tendered + 0.001 < amount && !blockReason) {
                    blockReason = `Efectivo recibido (${money(tendered)}) es menor al importe (${money(amount)}).`;
                }
                if (tendered > amount) {
                    totalChange = round2(totalChange + (tendered - amount));
                }
            }
        }

        const pendingBalance = round2(Math.max(0, total - appliedTotal));

        if (!blockReason && total > 0.009) {
            if (appliedTotal - total > 0.009) {
                blockReason = `Los importes aplicados (${money(appliedTotal)}) exceden el total (${money(total)}). Usa "Efectivo recibido" para el cambio.`;
            } else if (!state.allowPartial && pendingBalance > 0.009) {
                blockReason = `Venta de contado: faltan ${money(pendingBalance)} por cubrir (o activa la opción de abono).`;
            } else if (state.allowPartial && pendingBalance > 0.009 && !state.ownerId) {
                blockReason = 'Selecciona un propietario/cliente para dejar saldo pendiente.';
            }
        }

        // Mostrar resumen de cobro
        if (state.cart.length === 0) {
            elPaymentSummary.classList.add('hidden');
        } else {
            elPaymentSummary.classList.remove('hidden');
            if (blockReason) {
                elPaymentSummary.style.background = 'var(--status-danger-bg)';
                elPaymentSummary.style.borderColor = 'var(--status-danger)';
                elPaymentSummary.style.color = 'var(--status-danger)';
                elPaymentSummary.innerHTML = `<div class="font-semibold">${escapeHtml(blockReason)}</div>`;
            } else if (pendingBalance > 0.009 && state.allowPartial) {
                elPaymentSummary.style.background = 'var(--status-warn-bg)';
                elPaymentSummary.style.borderColor = 'var(--status-warn)';
                elPaymentSummary.style.color = 'var(--status-warn)';
                elPaymentSummary.innerHTML = `
                    <div class="flex justify-between font-bold">
                        <span>Abono inicial: ${money(appliedTotal)}</span>
                        <span>Saldo pendiente: ${money(pendingBalance)}</span>
                    </div>
                    ${totalChange > 0 ? `<div class="text-[11px] mt-0.5">Cambio a entregar: ${money(totalChange)}</div>` : ''}
                `;
            } else {
                elPaymentSummary.style.background = 'var(--status-ok-bg)';
                elPaymentSummary.style.borderColor = 'var(--status-ok)';
                elPaymentSummary.style.color = 'var(--status-ok)';
                elPaymentSummary.innerHTML = `
                    <div class="flex justify-between font-bold">
                        <span>Cubierto: ${money(appliedTotal)}</span>
                        <span>${totalChange > 0 ? 'Cambio: ' + money(totalChange) : 'Pago completo'}</span>
                    </div>
                `;
            }
        }

        elSubmitBtn.disabled = Boolean(blockReason);
    }

    elAddPaymentBtn?.addEventListener('click', () => {
        const { total } = calcTotals();
        const covered = state.payments.reduce((acc, p) => round2(acc + (parseFloat(p.amountText) || 0)), 0);
        const remaining = round2(Math.max(0, total - covered));
        const usedMethods = new Set(state.payments.map((p) => p.method));
        const nextMethod = !usedMethods.has('debit_card')
            ? 'debit_card'
            : (!usedMethods.has('transfer') ? 'transfer' : 'credit_card');

        state.amountManuallyEdited = true;
        state.payments.push({
            method: nextMethod,
            amountText: remaining > 0 ? remaining.toFixed(2) : '',
            tenderedText: '',
            reference: '',
        });
        renderPayments();
    });

    elAllowPartial?.addEventListener('change', () => {
        state.allowPartial = elAllowPartial.checked;
        elPartialBanner?.classList.toggle('hidden', !state.allowPartial);
        if (!state.allowPartial && state.payments.length === 1) {
            state.amountManuallyEdited = false;
            syncDefaultPaymentWithTotal();
        }
        renderPayments();
    });

    elDocType?.addEventListener('change', () => {
        elCfdiRow?.classList.toggle('hidden', elDocType.value !== 'invoice');
    });

    function renderEmittedInvoice(inv, { scroll = false } = {}) {
        if (!elEmittedSection || !inv) return;

        elEmittedSection.classList.remove('hidden');
        elEmittedNumber.textContent = inv.invoice_number || '';

        const isPaid = inv.status === 'paid';
        const isPartial = inv.status === 'partial';
        elEmittedStatus.textContent = inv.status_label || inv.status;
        elEmittedStatus.style.background = isPaid ? 'var(--status-ok-bg)' : 'var(--status-warn-bg)';
        elEmittedStatus.style.color = isPaid ? 'var(--status-ok)' : 'var(--status-warn)';

        const metaParts = [
            `Emitido: ${inv.issued_at || ''}`,
            `Cliente: ${inv.owner_name || 'Público en General'}`,
        ];
        if (inv.patient_name) metaParts.push(`Paciente: ${inv.patient_name}`);
        elEmittedMeta.textContent = metaParts.join(' · ');

        if (elEmittedPrintBtn) elEmittedPrintBtn.href = inv.print_url || '#';
        if (elEmittedShowBtn) elEmittedShowBtn.href = inv.show_url || '#';

        if (elEmittedWhatsappBtn) {
            const digits = String(inv.owner_phone || '').replace(/\D/g, '');
            if (digits.length >= 7) {
                const fullPhone = digits.length === 10 ? `52${digits}` : digits;
                const waText = `Hola ${inv.owner_name || ''}, compartimos tu comprobante ${inv.invoice_number} por ${money(inv.total)}. Consulta o descarga aquí: ${inv.print_url}`;
                elEmittedWhatsappBtn.href = `https://wa.me/${fullPhone}?text=${encodeURIComponent(waText)}`;
                elEmittedWhatsappBtn.classList.remove('hidden');
            } else {
                elEmittedWhatsappBtn.classList.add('hidden');
            }
        }

        elEmittedItems.innerHTML = (inv.items || []).map((item) => `
            <tr>
                <td class="font-medium">${escapeHtml(item.description)}</td>
                <td class="text-right tabular-nums">${item.quantity}</td>
                <td class="text-right tabular-nums">${money(item.unit_price)}</td>
                <td class="text-right tabular-nums">${item.discount_amount > 0 ? '-' + money(item.discount_amount) : '—'}</td>
                <td class="text-right tabular-nums">${money(item.tax_amount)}</td>
                <td class="text-right font-bold tabular-nums">${money(item.line_total)}</td>
            </tr>
        `).join('');

        elEmittedTotals.innerHTML = `
            <div class="flex justify-between"><span style="color: var(--text-muted);">Subtotal</span><span class="tabular-nums">${money(inv.subtotal)}</span></div>
            ${inv.discount_total > 0 ? `<div class="flex justify-between" style="color: var(--status-ok);"><span>Descuentos</span><span class="tabular-nums">-${money(inv.discount_total)}</span></div>` : ''}
            <div class="flex justify-between"><span style="color: var(--text-muted);">IVA</span><span class="tabular-nums">${money(inv.tax_total)}</span></div>
            <div class="flex justify-between text-sm font-extrabold pt-1.5 border-t" style="border-color: var(--border-subtle);">
                <span>Total</span>
                <span class="tabular-nums" style="color: var(--brand-primary-light);">${money(inv.total)}</span>
            </div>
            <div class="flex justify-between pt-1"><span style="color: var(--text-muted);">Pagado</span><span class="tabular-nums font-semibold" style="color: var(--status-ok);">${money(inv.paid_total)}</span></div>
            ${inv.balance_due > 0.009 || isPartial ? `<div class="flex justify-between font-bold" style="color: var(--status-warn);"><span>Saldo pendiente</span><span class="tabular-nums">${money(inv.balance_due)}</span></div>` : ''}
        `;

        if ((inv.payments || []).length > 0) {
            elEmittedPayments.innerHTML = inv.payments.map((p) => `
                <div class="rounded-lg p-2.5 border flex items-center justify-between gap-2" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                    <div>
                        <div class="font-semibold">${escapeHtml(p.method_label)}</div>
                        ${p.change_amount > 0 ? `<div class="text-[11px]" style="color: var(--text-muted);">Recibido: ${money(p.tendered_amount)} · Cambio: ${money(p.change_amount)}</div>` : ''}
                        ${p.reference_number ? `<div class="text-[11px]" style="color: var(--text-muted);">Ref: ${escapeHtml(p.reference_number)}</div>` : ''}
                    </div>
                    <span class="font-bold tabular-nums">${money(p.amount)}</span>
                </div>
            `).join('');
        } else {
            elEmittedPayments.innerHTML = `<div class="text-[11px]" style="color: var(--text-muted);">Sin pago inicial (saldo pendiente total).</div>`;
        }

        if (scroll) {
            elEmittedSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    elEmittedHideBtn?.addEventListener('click', () => {
        elEmittedSection?.classList.add('hidden');
    });

    function showInlineSuccess(message) {
        if (!elInlineSuccess) return;
        elInlineSuccess.innerHTML = `<span>${escapeHtml(message)}</span><button type="button" class="text-xs opacity-75 hover:opacity-100 cursor-pointer" aria-label="Cerrar">✕</button>`;
        elInlineSuccess.classList.remove('hidden');
        elInlineSuccess.querySelector('button')?.addEventListener('click', () => elInlineSuccess.classList.add('hidden'));
        clearTimeout(elInlineSuccess._hideTimer);
        elInlineSuccess._hideTimer = setTimeout(() => elInlineSuccess.classList.add('hidden'), 6000);
    }

    function resetPosAfterCheckout({ keepSuccess = false } = {}) {
        state.cart = [];
        state.allowPartial = false;
        state.amountManuallyEdited = false;
        state.payments = [{ method: defaultMethod, amountText: '', tenderedText: '', reference: '' }];
        if (elAllowPartial) elAllowPartial.checked = false;
        elPartialBanner?.classList.add('hidden');
        if (elAppointmentId) elAppointmentId.value = '';
        if (elNotes) {
            elNotes.value = '';
            elNotesWrap?.classList.add('hidden');
        }
        if (elDocType) {
            elDocType.value = 'ticket';
            elCfdiRow?.classList.add('hidden');
        }
        selectOwner(null);
        clearDraft();
        renderAll();
        if (!keepSuccess) {
            fetchProducts();
        }
    }

    elForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        syncPaymentValidation();
        if (elSubmitBtn.disabled) {
            return;
        }

        const originalHtml = elSubmitBtn.innerHTML;
        elSubmitBtn.disabled = true;
        elSubmitBtn.innerHTML = '<span class="vetco-spinner" aria-hidden="true"></span><span>Registrando venta...</span>';

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const doFetch = typeof window.vetcoFetch === 'function' ? window.vetcoFetch : fetch;
            const res = await doFetch(elForm.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: new FormData(elForm),
            });

            const isJson = (res.headers.get('content-type') || '').includes('application/json');
            const payload = isJson ? await res.json() : null;
            if (!res.ok) {
                const firstErr = res.status === 419
                    ? 'Tu sesión expiró por inactividad. Recarga la página; tu carrito se conserva en borrador.'
                    : (payload?.errors
                        ? Object.values(payload.errors).flat()[0]
                        : (payload?.message || 'No se pudo registrar la venta (error del servidor).'));
                showInlineFlash(firstErr);
                elSubmitBtn.innerHTML = originalHtml;
                syncPaymentValidation();
                return;
            }

            elSubmitBtn.innerHTML = originalHtml;
            showInlineSuccess(payload.message || 'Comprobante emitido correctamente.');
            resetPosAfterCheckout();
            if (payload.invoice) {
                renderEmittedInvoice(payload.invoice, { scroll: true });
                if (elAutoPrint?.checked && payload.invoice.print_url) {
                    window.open(payload.invoice.print_url, '_blank', 'noopener');
                }
            }
        } catch (err) {
            showInlineFlash(
                err?.name === 'AbortError'
                    ? 'La conexión tardó demasiado (más de 20 s). Revisa tu internet y vuelve a intentar; tu carrito sigue guardado en borrador.'
                    : 'Error de conexión al registrar la venta.'
            );
            elSubmitBtn.innerHTML = originalHtml;
            syncPaymentValidation();
        }
    });

    function renderAll() {
        renderCatalog();
        renderCart();
        renderPayments();
        saveDraft();
    }

    // Restaurar borrador autoguardado si no venimos de una precarga de Cita/Estética/Hospitalización ni de error de validación
    const hasServerPreload = (Array.isArray(boot.oldState?.items) && boot.oldState.items.length > 0)
        || Boolean(boot.oldState?.owner_id)
        || Boolean(boot.oldState?.appointment_id);

    const savedDraft = loadDraft();
    if (savedDraft && Array.isArray(savedDraft.cart) && savedDraft.cart.length > 0) {
        if (hasServerPreload) {
            // Mover el borrador previo a "En espera" para que no se pierda al llegar desde otro módulo
            const draftTotal = savedDraft.cart.reduce((acc, it) => round2(acc + calcItem(it).lineTotal), 0);
            const parked = loadParkedTickets();
            const t = new Date(savedDraft.savedAt || Date.now());
            parked.unshift({
                savedAt: savedDraft.savedAt || Date.now(),
                timeLabel: t.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' }),
                ownerId: savedDraft.ownerId || null,
                ownerLabel: savedDraft.ownerLabel || '',
                patientId: savedDraft.patientId || null,
                patients: Array.isArray(savedDraft.patients) ? savedDraft.patients : [],
                notes: savedDraft.notes || '',
                allowPartial: Boolean(savedDraft.allowPartial),
                cart: savedDraft.cart,
                itemsCount: savedDraft.cart.length,
                total: draftTotal,
            });
            saveParkedTickets(parked.slice(0, 10));
            clearDraft();
        } else {
            state.cart = savedDraft.cart;
            state.allowPartial = Boolean(savedDraft.allowPartial);
            state.ownerId = savedDraft.ownerId || null;
            state.ownerLabel = savedDraft.ownerLabel || '';
            state.patients = Array.isArray(savedDraft.patients) ? savedDraft.patients : [];
            state.patientId = savedDraft.patientId || null;
            if (elNotes && savedDraft.notes) {
                elNotes.value = savedDraft.notes;
                elNotesWrap?.classList.remove('hidden');
            }
        }
    }

    // Inicializar vista
    if (elAllowPartial) {
        elAllowPartial.checked = state.allowPartial;
        elPartialBanner?.classList.toggle('hidden', !state.allowPartial);
    }
    if (elDocType && elCfdiRow) {
        elCfdiRow.classList.toggle('hidden', elDocType.value !== 'invoice');
    }
    if (state.ownerId && elOwnerSearch) {
        elOwnerId.value = String(state.ownerId);
        elOwnerSearch.value = state.ownerLabel;
        elOwnerClear?.classList.remove('hidden');
    }
    // Preferencia de impresión automática
    if (elAutoPrint) {
        try {
            elAutoPrint.checked = localStorage.getItem(AUTO_PRINT_KEY) === '1';
        } catch (_) {}
        elAutoPrint.addEventListener('change', () => {
            try {
                localStorage.setItem(AUTO_PRINT_KEY, elAutoPrint.checked ? '1' : '0');
            } catch (_) {}
        });
    }

    renderParkedTickets();
    renderPatientsSelect();
    if (state.cart.length > 0 && !state.amountManuallyEdited) {
        syncDefaultPaymentWithTotal();
    }
    if (boot.lastInvoice) {
        renderEmittedInvoice(boot.lastInvoice, { scroll: false });
    }
    renderAll();
}
