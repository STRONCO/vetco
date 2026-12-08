import { initInvoiceAbonoForm, initPosApp, initStrictNumericInputs } from './pos';

document.addEventListener('DOMContentLoaded', () => {
    initStrictNumericInputs();
    initPosApp();
    initInvoiceAbonoForm();
    // 1. Sidebar colapsable inteligente (recuerda estado en localStorage)
    const toggleSidebarBtn = document.getElementById('btn-toggle-sidebar');
    toggleSidebarBtn?.addEventListener('click', () => {
        const current = document.documentElement.getAttribute('data-sidebar') || 'expanded';
        const next = current === 'collapsed' ? 'expanded' : 'collapsed';
        document.documentElement.setAttribute('data-sidebar', next);
        try {
            localStorage.setItem('vetco_sidebar_state', next);
        } catch (_) {}
    });

    // 1b. Persistencia de scroll del sidebar entre recargas (evita volver al inicio)
    const sidebarNav = document.getElementById('vetco-sidebar-nav');
    if (sidebarNav) {
        const SCROLL_KEY = 'vetco_sidebar_scroll';
        const saveSidebarScroll = () => {
            try {
                sessionStorage.setItem(SCROLL_KEY, String(Math.round(sidebarNav.scrollTop)));
            } catch (_) {}
        };

        try {
            const savedScroll = sessionStorage.getItem(SCROLL_KEY);
            if (savedScroll !== null) {
                sidebarNav.scrollTop = parseInt(savedScroll, 10) || 0;
            } else {
                const activeLink = sidebarNav.querySelector('.vetco-nav-link.is-active');
                activeLink?.scrollIntoView({ block: 'nearest' });
            }
        } catch (_) {}

        let scrollTick = null;
        sidebarNav.addEventListener('scroll', () => {
            if (scrollTick !== null) return;
            scrollTick = window.requestAnimationFrame(() => {
                saveSidebarScroll();
                scrollTick = null;
            });
        }, { passive: true });

        sidebarNav.querySelectorAll('a[href]').forEach((link) => {
            link.addEventListener('click', saveSidebarScroll);
        });

        window.addEventListener('pagehide', saveSidebarScroll);
    }

    // 1c. Botón global de "Regresar" inteligente (usa historial si viene de otra vista de VETCO, o fallback seguro)
    document.querySelectorAll('[data-vetco-back]').forEach((backLink) => {
        backLink.addEventListener('click', (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
                return;
            }

            if (window.history.length > 1 && document.referrer) {
                try {
                    const ref = new URL(document.referrer);
                    const sameOrigin = ref.origin === window.location.origin;
                    const differentPage = (ref.pathname + ref.search) !== (window.location.pathname + window.location.search);
                    if (sameOrigin && differentPage) {
                        e.preventDefault();
                        window.history.back();
                    }
                } catch (_) {}
            }
        });
    });

    // 2. Drawer táctil en móvil y tablet vertical
    const drawer = document.getElementById('mobile-sidebar-drawer');
    const backdrop = document.getElementById('mobile-sidebar-backdrop');
    const openBtn = document.getElementById('btn-open-mobile-menu');
    const closeBtns = document.querySelectorAll('[data-close-mobile-menu]');

    const setDrawerOpen = (open) => {
        if (!drawer || !backdrop) return;
        drawer.classList.toggle('-translate-x-full', !open);
        backdrop.classList.toggle('hidden', !open);
        document.body.classList.toggle('overflow-hidden', open);
    };

    openBtn?.addEventListener('click', () => setDrawerOpen(true));
    closeBtns.forEach((b) => b.addEventListener('click', () => setDrawerOpen(false)));
    backdrop?.addEventListener('click', () => setDrawerOpen(false));

    // 3. Popovers limpios (Campana de Notificaciones y Menú de Usuario)
    const popoverRoots = document.querySelectorAll('[data-popover-root]');
    const closeAllPopovers = () => {
        popoverRoots.forEach((root) => {
            root.querySelector('[data-popover-panel]')?.classList.add('hidden');
            root.querySelector('[data-popover-trigger]')?.setAttribute('aria-expanded', 'false');
        });
    };

    popoverRoots.forEach((root) => {
        const trigger = root.querySelector('[data-popover-trigger]');
        const panel = root.querySelector('[data-popover-panel]');
        trigger?.addEventListener('click', (e) => {
            e.stopPropagation();
            const isHidden = panel?.classList.contains('hidden');
            closeAllPopovers();
            if (isHidden && panel) {
                panel.classList.remove('hidden');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-popover-root]')) {
            closeAllPopovers();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllPopovers();
            setDrawerOpen(false);
        }
    });

    // 4. Selector de Modo (Claro/Oscuro) + Color de Acento (paleta libre + presets)
    const isValidHex = (val) => /^#[0-9a-f]{6}$/i.test(String(val || '').trim());

    const computeAccentInk = (hex) => {
        const clean = hex.replace('#', '');
        const r = parseInt(clean.slice(0, 2), 16);
        const g = parseInt(clean.slice(2, 4), 16);
        const b = parseInt(clean.slice(4, 6), 16);
        const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
        return luminance > 0.68 ? '#0f172a' : '#ffffff';
    };

    const applyAccent = (hex) => {
        if (!isValidHex(hex)) return;
        const normalized = hex.toLowerCase();
        document.documentElement.style.setProperty('--user-accent', normalized);
        document.documentElement.style.setProperty('--brand-primary-ink', computeAccentInk(normalized));
        document.documentElement.setAttribute('data-accent', normalized);

        document.querySelectorAll('[data-accent-preset]').forEach((el) => {
            const active = (el.getAttribute('data-accent-preset') || '').toLowerCase() === normalized;
            el.setAttribute('aria-pressed', active ? 'true' : 'false');
            el.style.outline = active ? '2px solid var(--text-primary)' : 'none';
            el.style.outlineOffset = active ? '2px' : '0';
        });
        document.querySelectorAll('[data-accent-picker]').forEach((input) => {
            if (input.value.toLowerCase() !== normalized) {
                input.value = normalized;
            }
        });
        document.querySelectorAll('[data-accent-hex]').forEach((label) => {
            label.textContent = normalized.toUpperCase();
        });
    };

    const syncThemeButtons = (activeTheme) => {
        document.querySelectorAll('[data-theme-switch]').forEach((el) => {
            const active = el.getAttribute('data-theme-switch') === activeTheme;
            el.setAttribute('aria-pressed', active ? 'true' : 'false');
            el.style.backgroundColor = active ? 'var(--surface-card)' : 'transparent';
            el.style.color = active ? 'var(--text-primary)' : 'var(--text-muted)';
            el.style.boxShadow = active ? '0 1px 3px rgba(0,0,0,0.22)' : 'none';
        });
    };

    let persistAppearanceTimer = null;
    const persistAppearance = (endpoint, payload, debounceMs = 0) => {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (!endpoint || !csrf) return;

        const send = async () => {
            try {
                await fetch(endpoint, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify(payload),
                });
            } catch (_) {}
        };

        clearTimeout(persistAppearanceTimer);
        if (debounceMs > 0) {
            persistAppearanceTimer = setTimeout(send, debounceMs);
        } else {
            send();
        }
    };

    const initialTheme = document.documentElement.getAttribute('data-theme') || 'dark';
    const initialAccent = document.documentElement.getAttribute('data-accent') || '#3b82f6';
    syncThemeButtons(initialTheme);
    applyAccent(initialAccent);

    document.querySelectorAll('[data-theme-switch]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const theme = btn.getAttribute('data-theme-switch');
            const endpoint = btn.getAttribute('data-theme-endpoint');
            if (!theme) return;

            document.documentElement.setAttribute('data-theme', theme);
            syncThemeButtons(theme);
            try {
                localStorage.setItem('vetco_ui_theme', theme);
            } catch (_) {}

            persistAppearance(endpoint, { theme }, 0);
        });
    });

    document.querySelectorAll('[data-accent-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const accent = btn.getAttribute('data-accent-preset');
            const endpoint = btn.getAttribute('data-accent-endpoint');
            if (!isValidHex(accent)) return;

            applyAccent(accent);
            try {
                localStorage.setItem('vetco_ui_accent', accent.toLowerCase());
            } catch (_) {}

            persistAppearance(endpoint, { accent: accent.toLowerCase() }, 0);
        });
    });

    document.querySelectorAll('[data-accent-picker]').forEach((input) => {
        const handlePick = (debounceMs) => {
            const accent = input.value;
            const endpoint = input.getAttribute('data-accent-endpoint');
            if (!isValidHex(accent)) return;

            applyAccent(accent);
            try {
                localStorage.setItem('vetco_ui_accent', accent.toLowerCase());
            } catch (_) {}

            if (endpoint) {
                persistAppearance(endpoint, { accent: accent.toLowerCase() }, debounceMs);
            }
        };

        input.addEventListener('input', () => handlePick(280));
        input.addEventListener('change', () => handlePick(0));
    });

    // 5. Toasts auto-ocultables
    document.querySelectorAll('[data-toast-item]').forEach((toast) => {
        setTimeout(() => {
            toast.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => toast.remove(), 250);
        }, 4600);
    });

    // 6. Modal de confirmación moderno para formularios con data-confirm="..." y llamadas JS (window.vetcoConfirm)
    const confirmDialog = document.getElementById('vetco-confirm-dialog');
    const confirmMsg = document.getElementById('vetco-confirm-message');
    const confirmOk = document.getElementById('vetco-confirm-ok');
    const confirmCancel = document.getElementById('vetco-confirm-cancel');
    let pendingForm = null;
    let pendingResolve = null;

    const settleConfirm = (accepted) => {
        const resolve = pendingResolve;
        const form = pendingForm;
        pendingResolve = null;
        pendingForm = null;
        confirmDialog?.close();
        if (resolve) {
            resolve(accepted);
        }
        if (accepted && form) {
            form.dataset.confirmed = '1';
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }
    };

    confirmCancel?.addEventListener('click', () => settleConfirm(false));
    confirmDialog?.addEventListener('cancel', (e) => {
        e.preventDefault();
        settleConfirm(false);
    });
    confirmOk?.addEventListener('click', () => settleConfirm(true));

    window.vetcoConfirm = (message) => {
        if (!confirmDialog) {
            return Promise.resolve(window.confirm(message));
        }
        return new Promise((resolve) => {
            pendingForm = null;
            pendingResolve = resolve;
            if (confirmMsg) confirmMsg.textContent = message;
            confirmDialog.showModal();
        });
    };

    // 7. Protección anti doble-submit + validación de searchable-select + spinner automático en botones
    const restoreSpinners = () => {
        document.querySelectorAll('button[data-vetco-spinning="1"]').forEach((btn) => {
            btn.disabled = false;
            btn.removeAttribute('data-vetco-spinning');
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
            }
        });
    };
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) restoreSpinners();
    });

    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;

            const requiredSelects = form.querySelectorAll('[data-searchable-select][data-required="1"]');
            for (const wrapper of requiredSelects) {
                const hidden = wrapper.querySelector('[data-ss-value]');
                const visibleInput = wrapper.querySelector('[data-ss-input]');
                if (hidden && !hidden.value.trim()) {
                    e.preventDefault();
                    if (visibleInput) {
                        visibleInput.setCustomValidity('Selecciona una opción válida de la lista.');
                        visibleInput.reportValidity();
                        visibleInput.focus();
                    }
                    return;
                }
            }

            const confirmText = form.getAttribute('data-confirm');
            if (confirmText && form.dataset.confirmed !== '1' && confirmDialog) {
                e.preventDefault();
                pendingForm = form;
                if (confirmMsg) confirmMsg.textContent = confirmText;
                confirmDialog.showModal();
                return;
            }

            const method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method === 'GET') return;

            // Si el formulario está dentro de un <dialog id="..."> o modal con id, recordar su ID, action y _method para reabrirlo si falla validación
            const parentModal = form.closest('dialog[id], [id$="-modal"]');
            if (parentModal && parentModal.id && !form.hasAttribute('data-no-reopen')) {
                const upsertHidden = (fieldName, fieldVal) => {
                    let h = form.querySelector(`input[type="hidden"][name="${fieldName}"]`);
                    if (!h) {
                        h = document.createElement('input');
                        h.type = 'hidden';
                        h.name = fieldName;
                        form.appendChild(h);
                    }
                    h.value = fieldVal;
                };
                upsertHidden('_vetco_modal', parentModal.id);
                if (form.action) upsertHidden('_vetco_modal_action', form.action);
                const methodInput = form.querySelector('input[name="_method"]');
                if (methodInput && methodInput.value) {
                    upsertHidden('_vetco_modal_method', methodInput.value);
                }
            }

            const candidate = (e.submitter && e.submitter.tagName === 'BUTTON' && !e.submitter.hasAttribute('data-no-spinner'))
                ? e.submitter
                : form.querySelector('button[type="submit"]:not([data-no-spinner])');

            if (candidate && !candidate.disabled) {
                candidate.dataset.originalHtml = candidate.innerHTML;
                candidate.setAttribute('data-vetco-spinning', '1');
                candidate.disabled = true;
                const label = candidate.getAttribute('data-loading-text') || 'Procesando...';
                candidate.innerHTML = `<span class="vetco-spinner" aria-hidden="true"></span><span>${label}</span>`;
            }
        });
    });

    // 7b. Reapertura automática de modal (<dialog> o overlay) y restauración de datos capturados si hubo error de validación
    const reopenModalId = document.body?.getAttribute('data-reopen-modal') || '';
    let restoreScope = null;
    if (reopenModalId) {
        const targetModal = document.getElementById(reopenModalId);
        if (targetModal) {
            restoreScope = targetModal;
            if (typeof targetModal.showModal === 'function' && !targetModal.open) {
                try {
                    targetModal.showModal();
                } catch (_) {
                    targetModal.setAttribute('open', 'open');
                }
            } else {
                targetModal.classList.remove('hidden');
            }
        }
    }

    const oldInputEl = document.getElementById('vetco-old-input');
    if (oldInputEl) {
        try {
            const oldData = JSON.parse(oldInputEl.textContent || '{}');
            const root = restoreScope || document;

            // Si se reabrió un modal de edición, restaurar su action y _method originales de forma segura (mismo origen)
            if (restoreScope) {
                const modalForm = restoreScope.querySelector('form');
                const savedAction = typeof oldData._vetco_modal_action === 'string' ? oldData._vetco_modal_action : '';
                if (modalForm && savedAction && (savedAction.startsWith('/') || savedAction.startsWith(window.location.origin))) {
                    modalForm.action = savedAction;
                }
                const savedMethod = typeof oldData._vetco_modal_method === 'string' ? oldData._vetco_modal_method.toUpperCase() : '';
                if (modalForm && ['PUT', 'PATCH', 'DELETE', 'POST'].includes(savedMethod)) {
                    const methodEl = modalForm.querySelector('input[name="_method"]');
                    if (methodEl) methodEl.value = savedMethod;
                }
            }

            const applyFieldValue = (name, value) => {
                if (value === null || value === undefined || name.startsWith('_vetco_modal')) return;
                const safeName = (window.CSS && typeof window.CSS.escape === 'function')
                    ? window.CSS.escape(name)
                    : name.replace(/["\\]/g, '\\$&');

                if (Array.isArray(value)) {
                    const arrName = `${name}[]`;
                    const safeArr = (window.CSS && typeof window.CSS.escape === 'function')
                        ? window.CSS.escape(arrName)
                        : arrName.replace(/["\\]/g, '\\$&');
                    const boxes = root.querySelectorAll(`input[type="checkbox"][name="${safeArr}"]`);
                    const strSet = new Set(value.map((v) => String(v)));
                    boxes.forEach((cb) => {
                        cb.checked = strSet.has(String(cb.value));
                    });
                    return;
                }

                const fields = root.querySelectorAll(`[name="${safeName}"]`);
                fields.forEach((el) => {
                    if (el.tagName === 'INPUT') {
                        const type = (el.type || '').toLowerCase();
                        if (type === 'file' || type === 'password' || type === 'submit' || type === 'button') return;
                        if (type === 'checkbox') {
                            el.checked = value === true || value === 1 || value === '1' || value === 'on' || value === 'true';
                            return;
                        }
                        if (type === 'radio') {
                            el.checked = String(el.value) === String(value);
                            return;
                        }
                        if (type === 'hidden') {
                            // Solo restaurar hidden de searchable-select para no alterar _token/_method
                            if (el.hasAttribute('data-ss-value')) {
                                el.value = String(value);
                            }
                            return;
                        }
                        if (!el.value) {
                            el.value = String(value);
                        }
                    } else if (el.tagName === 'TEXTAREA') {
                        if (!el.value) {
                            el.value = String(value);
                        }
                    } else if (el.tagName === 'SELECT') {
                        const match = Array.from(el.options).find((opt) => String(opt.value) === String(value));
                        if (match) {
                            el.value = String(value);
                        }
                    }
                });
            };

            Object.entries(oldData).forEach(([key, val]) => {
                if (val !== null && typeof val === 'object' && !Array.isArray(val)) return;
                applyFieldValue(key, val);
            });
        } catch (_) {
            // Ignorar si el JSON de old() no es válido
        }
    }

    // 8. Select con búsqueda reutilizable — soporta modo local y modo remoto AJAX ([data-searchable-select])
    document.querySelectorAll('[data-searchable-select]').forEach((wrapper) => {
        const input = wrapper.querySelector('[data-ss-input]');
        const hidden = wrapper.querySelector('[data-ss-value]');
        const list = wrapper.querySelector('[data-ss-list]');
        const itemsContainer = wrapper.querySelector('[data-ss-items]');
        const statusEl = wrapper.querySelector('[data-ss-status]');
        const clearBtn = wrapper.querySelector('[data-ss-clear]');
        const toggleBtn = wrapper.querySelector('[data-ss-toggle]');

        if (!input || !hidden || !list || !itemsContainer) return;

        const remoteUrl = wrapper.dataset.remoteUrl || '';
        const emptyText = wrapper.dataset.emptyText || 'Sin coincidencias para tu búsqueda.';
        const staticOptions = remoteUrl ? [] : Array.from(itemsContainer.querySelectorAll('[data-ss-option]'));
        const cache = new Map();
        let activeIndex = -1;
        let debounceTimer = null;
        let abortController = null;
        let lastSelectedLabel = hidden.value ? input.value : '';

        const syncClearVisibility = () => {
            clearBtn?.classList.toggle('hidden', !input.value.trim() && !hidden.value.trim());
        };

        const setStatus = (text) => {
            if (!statusEl) return;
            if (!text) {
                statusEl.textContent = '';
                statusEl.classList.add('hidden');
            } else {
                statusEl.textContent = text;
                statusEl.classList.remove('hidden');
            }
        };

        const getVisibleButtons = () =>
            Array.from(itemsContainer.querySelectorAll('[data-ss-option]:not(.hidden)'));

        const highlightOption = (index) => {
            const buttons = getVisibleButtons();
            buttons.forEach((btn, i) => {
                const isActive = i === index;
                btn.style.backgroundColor = isActive ? 'var(--brand-primary-soft)' : '';
                btn.style.color = isActive ? 'var(--brand-primary-light)' : '';
                btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });
            activeIndex = index;
            if (index >= 0 && buttons[index]) {
                buttons[index].scrollIntoView({ block: 'nearest' });
            }
        };

        const closeList = () => {
            list.classList.add('hidden');
            input.setAttribute('aria-expanded', 'false');
            activeIndex = -1;
        };

        const openList = () => {
            list.classList.remove('hidden');
            input.setAttribute('aria-expanded', 'true');
        };

        const selectItem = (value, label, meta = {}) => {
            hidden.value = value !== undefined && value !== null ? String(value) : '';
            input.value = label || '';
            lastSelectedLabel = label || '';
            input.setCustomValidity('');
            syncClearVisibility();
            closeList();

            hidden.dispatchEvent(new CustomEvent('searchable-select:change', {
                bubbles: true,
                detail: { value: hidden.value, label: lastSelectedLabel, meta },
            }));
        };

        const renderRemoteItems = (items, totalMatching) => {
            itemsContainer.innerHTML = '';
            activeIndex = -1;

            if (!items || items.length === 0) {
                setStatus(emptyText);
                return;
            }

            items.forEach((item) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('role', 'option');
                btn.setAttribute('data-ss-option', '');
                btn.dataset.value = String(item.value ?? '');
                btn.dataset.label = String(item.label ?? '');
                btn.className = 'w-full text-left px-3 py-2 rounded-lg text-xs transition hover:bg-blue-500/15';

                if (String(item.value ?? '') === hidden.value && hidden.value !== '') {
                    btn.style.backgroundColor = 'var(--brand-primary-soft)';
                }

                const titleSpan = document.createElement('span');
                titleSpan.className = 'block font-semibold truncate';
                titleSpan.textContent = String(item.label ?? '');
                btn.appendChild(titleSpan);

                if (item.sublabel) {
                    const subSpan = document.createElement('span');
                    subSpan.className = 'block text-[11px] truncate';
                    subSpan.style.color = 'var(--text-muted)';
                    subSpan.textContent = String(item.sublabel);
                    btn.appendChild(subSpan);
                }

                btn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    selectItem(item.value, item.label, item.meta || {});
                });

                itemsContainer.appendChild(btn);
            });

            if (typeof totalMatching === 'number' && totalMatching > items.length) {
                setStatus(`Mostrando ${items.length} de ${totalMatching.toLocaleString('es-MX')} resultados — escribe para filtrar más`);
            } else {
                setStatus('');
            }
        };

        const fetchRemote = async (query) => {
            const key = query.toLowerCase();
            if (cache.has(key)) {
                const cached = cache.get(key);
                renderRemoteItems(cached.items, cached.total_matching);
                return;
            }

            if (abortController) {
                abortController.abort();
            }
            abortController = new AbortController();

            itemsContainer.innerHTML = '';
            setStatus('Buscando...');

            try {
                const sep = remoteUrl.includes('?') ? '&' : '?';
                const url = `${remoteUrl}${sep}q=${encodeURIComponent(query)}&limit=25`;
                const res = await fetch(url, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: abortController.signal,
                });

                if (!res.ok) {
                    setStatus('No se pudieron cargar las opciones.');
                    return;
                }

                const payload = await res.json();
                const items = Array.isArray(payload.items) ? payload.items : [];
                const totalMatching = typeof payload.total_matching === 'number' ? payload.total_matching : items.length;
                cache.set(key, { items, total_matching: totalMatching });
                renderRemoteItems(items, totalMatching);
            } catch (err) {
                if (err?.name !== 'AbortError') {
                    setStatus('Error de conexión al buscar.');
                }
            }
        };

        const filterStatic = () => {
            const q = (input.value || '').trim().toLowerCase();
            let visible = 0;
            staticOptions.forEach((opt) => {
                const haystack = `${opt.dataset.label || ''} ${opt.dataset.sublabel || ''}`.toLowerCase();
                const match = haystack.includes(q);
                opt.classList.toggle('hidden', !match);
                if (match) visible++;
            });
            activeIndex = -1;
            setStatus(visible === 0 ? emptyText : '');
        };

        staticOptions.forEach((opt) => {
            opt.addEventListener('mousedown', (e) => {
                e.preventDefault();
                let meta = {};
                if (opt.dataset.meta) {
                    try { meta = JSON.parse(opt.dataset.meta); } catch (_) {}
                }
                selectItem(opt.dataset.value || '', opt.dataset.label || '', meta);
            });
        });

        const triggerSearch = (immediate = false) => {
            openList();
            if (!remoteUrl) {
                filterStatic();
                return;
            }

            const q = input.value.trim();
            const effectiveQuery = (hidden.value && q === lastSelectedLabel) ? '' : q;

            clearTimeout(debounceTimer);
            if (immediate) {
                fetchRemote(effectiveQuery);
            } else {
                debounceTimer = setTimeout(() => fetchRemote(effectiveQuery), 220);
            }
        };

        input.addEventListener('focus', () => {
            triggerSearch(true);
        });

        input.addEventListener('input', () => {
            input.setCustomValidity('');
            if (hidden.value !== '') {
                hidden.value = '';
                hidden.dispatchEvent(new CustomEvent('searchable-select:change', {
                    bubbles: true,
                    detail: { value: '', label: '', meta: {} },
                }));
            }
            syncClearVisibility();
            triggerSearch(false);
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (list.classList.contains('hidden')) {
                    triggerSearch(true);
                    return;
                }
                const buttons = getVisibleButtons();
                if (buttons.length > 0) {
                    highlightOption((activeIndex + 1) % buttons.length);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                const buttons = getVisibleButtons();
                if (buttons.length > 0) {
                    highlightOption(activeIndex <= 0 ? buttons.length - 1 : activeIndex - 1);
                }
            } else if (e.key === 'Enter' && !list.classList.contains('hidden')) {
                const buttons = getVisibleButtons();
                const target = activeIndex >= 0 ? buttons[activeIndex] : buttons[0];
                if (target) {
                    e.preventDefault();
                    target.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
                }
            } else if (e.key === 'Escape' && !list.classList.contains('hidden')) {
                e.preventDefault();
                e.stopPropagation();
                closeList();
            }
        });

        clearBtn?.addEventListener('click', () => {
            selectItem('', '', {});
            input.focus();
            triggerSearch(true);
        });

        toggleBtn?.addEventListener('click', () => {
            if (list.classList.contains('hidden')) {
                input.focus();
            } else {
                closeList();
            }
        });

        document.addEventListener('click', (e) => {
            if (!wrapper.contains(e.target)) {
                closeList();
            }
        });

        syncClearVisibility();
    });

    // 10. Botón global de mostrar/ocultar contraseña (ojo / ojo tachado) en todos los input[type="password"]
    const eyeIconSvg = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeOffIconSvg = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.5 0-10-7-10-7a21.77 21.77 0 0 1 5.06-5.94"/><path d="M9.9 4.24A10.94 10.94 0 0 1 12 5c6.5 0 10 7 10 7a21.8 21.8 0 0 1-3.17 4.35"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

    document.querySelectorAll('input[type="password"]:not([data-no-password-toggle])').forEach((input) => {
        if (input.dataset.passwordToggleBound === '1') return;
        input.dataset.passwordToggleBound = '1';

        const wrapper = document.createElement('div');
        wrapper.className = 'relative w-full';
        input.parentNode?.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        input.style.paddingRight = '2.5rem';

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'absolute right-2 top-1/2 -translate-y-1/2 h-7 w-7 rounded-lg inline-flex items-center justify-center transition hover:bg-blue-500/15 cursor-pointer';
        btn.style.color = 'var(--text-muted)';
        btn.setAttribute('aria-label', 'Mostrar contraseña');
        btn.setAttribute('aria-pressed', 'false');
        btn.setAttribute('title', 'Mostrar contraseña');
        btn.innerHTML = eyeIconSvg;

        btn.addEventListener('click', () => {
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            btn.innerHTML = showing ? eyeIconSvg : eyeOffIconSvg;
            const label = showing ? 'Mostrar contraseña' : 'Ocultar contraseña';
            btn.setAttribute('aria-label', label);
            btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
            btn.setAttribute('title', label);
            input.focus();
        });

        wrapper.appendChild(btn);
    });

    // 11. PWA: registro de Service Worker y botón "Instalar VETCO como App" en Ajustes
    if ('serviceWorker' in navigator && window.isSecureContext) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
        });
    }

    const pwaCard = document.querySelector('[data-pwa-card]');
    if (pwaCard) {
        const installBtn = pwaCard.querySelector('[data-pwa-install-btn]');
        const btnLabel = pwaCard.querySelector('[data-pwa-btn-label]');
        const badge = pwaCard.querySelector('[data-pwa-status-badge]');
        const installedMsg = pwaCard.querySelector('[data-pwa-installed-msg]');
        const guideBox = pwaCard.querySelector('[data-pwa-guide]');
        const guideText = pwaCard.querySelector('[data-pwa-guide-text]');

        const ua = navigator.userAgent || '';
        const isIos = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const isSafari = /^((?!chrome|android).)*safari/i.test(ua);
        const isStandalone = () =>
            window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

        const setBadge = (text, bg, fg) => {
            if (!badge) return;
            badge.textContent = text;
            badge.style.background = bg;
            badge.style.color = fg;
        };

        const showGuide = (message) => {
            if (!guideBox || !guideText) return;
            guideText.textContent = message;
            guideBox.classList.remove('hidden');
        };

        const renderPwaState = () => {
            if (isStandalone()) {
                setBadge('Modo App activo', 'var(--status-ok-bg)', 'var(--status-ok)');
                installBtn?.classList.add('hidden');
                guideBox?.classList.add('hidden');
                installedMsg?.classList.remove('hidden');
                return;
            }

            if (window.__vetcoInstallPrompt) {
                setBadge('Lista para instalar', 'var(--brand-primary-soft)', 'var(--brand-primary-light)');
                if (btnLabel) btnLabel.textContent = 'Instalar VETCO como App';
                installBtn?.classList.remove('hidden');
                guideBox?.classList.add('hidden');
                return;
            }

            if (!window.isSecureContext) {
                setBadge('Requiere HTTPS', 'var(--status-warn-bg)', 'var(--status-warn)');
                if (btnLabel) btnLabel.textContent = 'Cómo instalar la App';
                return;
            }

            if (isIos) {
                setBadge('Compatible iOS', 'var(--status-info-bg)', 'var(--status-info)');
                if (btnLabel) btnLabel.textContent = 'Cómo agregar a Inicio';
                return;
            }

            setBadge('Acceso rápido', 'var(--surface-elevated)', 'var(--text-secondary)');
            if (btnLabel) btnLabel.textContent = 'Instalar VETCO como App';
        };

        installBtn?.addEventListener('click', async () => {
            const promptEvent = window.__vetcoInstallPrompt;
            if (promptEvent) {
                promptEvent.prompt();
                try {
                    const choice = await promptEvent.userChoice;
                    if (choice?.outcome === 'accepted') {
                        window.__vetcoInstallPrompt = null;
                        setBadge('Instalando...', 'var(--status-ok-bg)', 'var(--status-ok)');
                    }
                } catch (_) {}
                return;
            }

            if (!window.isSecureContext) {
                showGuide('Para instalar como aplicación desde otro equipo o red local, el sitio debe abrirse con HTTPS (en esta misma PC funciona en http://localhost).');
                return;
            }

            if (isIos) {
                showGuide('En Safari (iPhone/iPad): toca el botón Compartir (cuadrado con flecha hacia arriba) y selecciona "Agregar a pantalla de inicio".');
                return;
            }

            if (isSafari) {
                showGuide('En Safari de macOS: abre el menú "Archivo" en la barra superior y elige "Agregar al Dock".');
                return;
            }

            showGuide('Si ya la tienes instalada, ábrela desde tu Escritorio o Menú Inicio. Si no, haz clic en el ícono de instalar (⊕) al final de la barra de direcciones o ve al menú del navegador → "Guardar y compartir" → "Instalar página como app".');
        });

        window.addEventListener('vetco:pwa-install-ready', renderPwaState);
        window.addEventListener('appinstalled', () => {
            window.__vetcoInstallPrompt = null;
            setBadge('App instalada ✓', 'var(--status-ok-bg)', 'var(--status-ok)');
            installBtn?.classList.add('hidden');
            guideBox?.classList.add('hidden');
            installedMsg?.classList.remove('hidden');
        });

        renderPwaState();
    }

    // 12. Auto-filtro global en formularios GET (selects, fechas, checkboxes y búsqueda con debounce)
    const AUTO_FOCUS_KEY = 'vetco_autofocus_search';
    try {
        const savedFocusRaw = sessionStorage.getItem(AUTO_FOCUS_KEY);
        if (savedFocusRaw) {
            sessionStorage.removeItem(AUTO_FOCUS_KEY);
            const savedFocus = JSON.parse(savedFocusRaw);
            if (savedFocus?.path === window.location.pathname && savedFocus?.name) {
                const targetInput = document.querySelector(
                    `form[method="GET" i] input[name="${CSS.escape(savedFocus.name)}"]`
                );
                if (targetInput && !targetInput.closest('dialog')) {
                    targetInput.focus();
                    const len = targetInput.value.length;
                    if (typeof targetInput.setSelectionRange === 'function') {
                        targetInput.setSelectionRange(len, len);
                    }
                }
            }
        }
    } catch (_) {}

    document.querySelectorAll('form').forEach((form) => {
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method !== 'GET' || form.hasAttribute('data-no-auto-submit') || form.closest('dialog')) {
            return;
        }

        let searchTimer = null;
        const submitFilterForm = (focusFieldName = null) => {
            if (form.dataset.autoSubmitting === '1') return;
            form.dataset.autoSubmitting = '1';
            if (focusFieldName) {
                try {
                    sessionStorage.setItem(
                        AUTO_FOCUS_KEY,
                        JSON.stringify({ path: window.location.pathname, name: focusFieldName })
                    );
                } catch (_) {}
            }
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        };

        form.querySelectorAll('select, input[type="date"], input[type="checkbox"]').forEach((control) => {
            if (control.hasAttribute('data-no-auto-submit')) return;
            control.addEventListener('change', () => {
                clearTimeout(searchTimer);
                submitFilterForm();
            });
        });

        form.querySelectorAll('input[type="search"], input[name="q"]').forEach((searchInput) => {
            if (searchInput.hasAttribute('data-no-auto-submit')) return;
            const initialValue = searchInput.value;

            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    if (searchInput.value !== initialValue) {
                        submitFilterForm(searchInput.name || null);
                    }
                }, 450);
            });

            searchInput.addEventListener('search', () => {
                clearTimeout(searchTimer);
                if (searchInput.value === '' && initialValue !== '') {
                    submitFilterForm(searchInput.name || null);
                }
            });
        });
    });

    // 13. Vista previa instantánea de imágenes al seleccionar archivo ([data-image-preview-root])
    document.querySelectorAll('[data-image-preview-root]').forEach((root) => {
        const fileInput = root.querySelector('[data-image-preview-input]');
        const img = root.querySelector('[data-image-preview-img]');
        const placeholder = root.querySelector('[data-image-preview-placeholder]');
        const meta = root.querySelector('[data-image-preview-meta]');
        const removeCheckbox = root.querySelector('[data-image-preview-remove]');
        let objectUrl = null;

        if (!fileInput || !img) return;

        const originalSrc = img.dataset.originalSrc || '';
        const originalMeta = meta ? meta.textContent : '';

        const revokeCurrent = () => {
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            }
        };

        const syncDisplay = () => {
            const file = fileInput.files && fileInput.files[0];
            if (file) {
                revokeCurrent();
                objectUrl = URL.createObjectURL(file);
                img.src = objectUrl;
                img.classList.remove('hidden', 'opacity-30');
                placeholder?.classList.add('hidden');
                if (removeCheckbox) removeCheckbox.checked = false;
                if (meta) {
                    const kb = file.size / 1024;
                    const sizeLabel = kb >= 1024 ? `${(kb / 1024).toFixed(2)} MB` : `${Math.round(kb)} KB`;
                    meta.textContent = `${file.name} (${sizeLabel}) → se optimizará a WebP`;
                }
                return;
            }

            revokeCurrent();
            if (originalSrc) {
                img.src = originalSrc;
                img.classList.remove('hidden');
                img.classList.toggle('opacity-30', Boolean(removeCheckbox?.checked));
                placeholder?.classList.add('hidden');
            } else {
                img.src = '';
                img.classList.add('hidden');
                placeholder?.classList.remove('hidden');
            }
            if (meta) {
                meta.textContent = removeCheckbox?.checked
                    ? 'La foto actual se eliminará físicamente al guardar.'
                    : originalMeta;
            }
        };

        fileInput.addEventListener('change', syncDisplay);
        removeCheckbox?.addEventListener('change', syncDisplay);
    });

    // 14. Selector de tamaño de letra en vivo con persistencia en servidor ([data-font-size-switch])
    const syncFontSizeButtons = (activeSize) => {
        document.querySelectorAll('[data-font-size-switch]').forEach((el) => {
            const active = el.getAttribute('data-font-size-switch') === activeSize;
            el.setAttribute('aria-pressed', active ? 'true' : 'false');
            el.style.backgroundColor = active ? 'var(--surface-card)' : 'transparent';
            el.style.color = active ? 'var(--brand-primary-light)' : 'var(--text-muted)';
            el.style.boxShadow = active ? '0 1px 3px rgba(0,0,0,0.22)' : 'none';
        });
    };

    syncFontSizeButtons(document.documentElement.getAttribute('data-font-size') || 'md');

    document.querySelectorAll('[data-font-size-switch]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const size = btn.getAttribute('data-font-size-switch');
            const endpoint = btn.getAttribute('data-font-size-endpoint');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            if (!size) return;
            document.documentElement.setAttribute('data-font-size', size);
            syncFontSizeButtons(size);
            try {
                localStorage.setItem('vetco_ui_font_size', size);
            } catch (_) {}

            // Sincronizar también el radio en Ajustes si está presente
            const settingsRadio = document.querySelector(`input[name="ui_font_size"][value="${size}"]`);
            if (settingsRadio) {
                settingsRadio.checked = true;
            }

            if (endpoint && csrf) {
                try {
                    await fetch(endpoint, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({ font_size: size }),
                    });
                } catch (_) {}
            }
        });
    });

    // 10. Helper global fetch con timeout controlado (evita peticiones colgadas con Wi-Fi lento)
    window.vetcoFetch = async (url, options = {}, timeoutMs = 20000) => {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), timeoutMs);
        try {
            return await fetch(url, { ...options, signal: controller.signal });
        } finally {
            clearTimeout(timer);
        }
    };

    // 11. Indicador inteligente de latencia (barra superior + píldora veterinaria solo si tarda > 700ms)
    const progressBar = document.getElementById('vetco-top-progress');
    const latencyPill = document.getElementById('vetco-latency-pill');
    const latencyText = document.getElementById('vetco-latency-text');
    let latencyPillTimer = null;
    let progressTickTimer = null;

    const pickVetMessage = (urlOrAction, isWrite = false) => {
        const path = String(urlOrAction || '').toLowerCase();
        if (isWrite) {
            if (path.includes('/historias') || path.includes('/clinical')) return 'Guardando expediente clínico...';
            if (path.includes('/pos') || path.includes('/caja') || path.includes('/facturacion')) return 'Registrando operación en caja...';
            if (path.includes('/compras') || path.includes('/inventario')) return 'Actualizando inventario y lotes...';
            if (path.includes('/hospitalizacion')) return 'Guardando monitoreo hospitalario...';
            if (path.includes('/estetica')) return 'Actualizando orden de estética...';
            return 'Guardando cambios en la clínica...';
        }
        if (path.includes('/historias') || path.includes('/clinical')) return 'Consultando expediente clínico...';
        if (path.includes('/pacientes')) return 'Cargando ficha de pacientes...';
        if (path.includes('/propietarios')) return 'Cargando directorio de propietarios...';
        if (path.includes('/agenda') || path.includes('/citas')) return 'Sincronizando agenda clínica...';
        if (path.includes('/inventario') || path.includes('/compras') || path.includes('/kardex')) return 'Verificando inventario y lotes...';
        if (path.includes('/pos') || path.includes('/caja') || path.includes('/ventas')) return 'Cargando punto de venta y caja...';
        if (path.includes('/hospitalizacion')) return 'Consultando tablero de hospitalización...';
        if (path.includes('/estetica')) return 'Cargando órdenes de estética...';
        if (path.includes('/portal')) return 'Consultando información de tus mascotas...';
        return 'Conectando con la clínica...';
    };

    const stopLatencyIndicator = () => {
        clearTimeout(latencyPillTimer);
        clearTimeout(progressTickTimer);
        if (progressBar) {
            progressBar.classList.remove('is-active');
            progressBar.style.width = '0%';
        }
        if (latencyPill) {
            latencyPill.classList.remove('is-visible');
            latencyPill.setAttribute('aria-hidden', 'true');
            latencyPill.hidden = true;
        }
    };

    const startLatencyIndicator = (message) => {
        stopLatencyIndicator();
        if (progressBar) {
            progressBar.style.width = '24%';
            progressBar.classList.add('is-active');
            progressTickTimer = setTimeout(() => {
                if (progressBar.classList.contains('is-active')) {
                    progressBar.style.width = '78%';
                }
            }, 350);
        }
        latencyPillTimer = setTimeout(() => {
            if (latencyText && message) latencyText.textContent = message;
            if (latencyPill) {
                latencyPill.hidden = false;
                latencyPill.setAttribute('aria-hidden', 'false');
                requestAnimationFrame(() => latencyPill.classList.add('is-visible'));
            }
        }, 700);
    };

    window.vetcoLatency = { start: startLatencyIndicator, stop: stopLatencyIndicator };
    window.addEventListener('pageshow', stopLatencyIndicator);

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const link = e.target?.closest?.('a[href]');
        if (!link) return;
        const href = link.getAttribute('href') || '';
        if (
            !href ||
            href.startsWith('#') ||
            href.startsWith('javascript:') ||
            href.startsWith('mailto:') ||
            href.startsWith('tel:') ||
            link.hasAttribute('download') ||
            link.getAttribute('target') === '_blank' ||
            link.hasAttribute('data-no-progress')
        ) {
            return;
        }
        try {
            const targetUrl = new URL(link.href, window.location.origin);
            if (targetUrl.origin !== window.location.origin) return;
            if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search && targetUrl.hash) return;
            startLatencyIndicator(pickVetMessage(targetUrl.pathname, false));
        } catch (_) {}
    });

    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const form = e.target;
        if (!form || form.tagName !== 'FORM' || form.hasAttribute('data-no-progress')) return;
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        startLatencyIndicator(pickVetMessage(form.action || window.location.pathname, method !== 'GET'));
    });

    // 12. Autoguardado local ligero en localStorage ([data-vetco-autosave="clave"]) — 0 peticiones al servidor
    const AUTOSAVE_MAX_AGE_MS = 7 * 24 * 60 * 60 * 1000;

    document.querySelectorAll('form[data-vetco-autosave]').forEach((form) => {
        const key = form.getAttribute('data-vetco-autosave');
        if (!key) return;
        const storageKey = `vetco_autosave_${key}`;
        const statusBadge = form.querySelector('[data-autosave-status]');
        let saveTimer = null;

        const collectFormData = () => {
            const payload = {};
            const elements = form.querySelectorAll('input[name], select[name], textarea[name]');
            elements.forEach((el) => {
                const name = el.name;
                if (!name || name === '_token' || name === '_method' || name.startsWith('_vetco_modal')) return;
                const type = (el.type || '').toLowerCase();
                if (type === 'file' || type === 'password' || type === 'submit' || type === 'button') return;

                if (type === 'checkbox') {
                    if (name.endsWith('[]')) {
                        if (!Array.isArray(payload[name])) payload[name] = [];
                        if (el.checked) payload[name].push(el.value);
                    } else {
                        payload[name] = el.checked ? (el.value || '1') : '';
                    }
                    return;
                }
                if (type === 'radio') {
                    if (el.checked) payload[name] = el.value;
                    return;
                }
                payload[name] = el.value;
            });
            return payload;
        };

        const applyDraftData = (data) => {
            form.dispatchEvent(new CustomEvent('vetco:autosave-restore', { detail: { data } }));

            Object.entries(data).forEach(([name, value]) => {
                const safeName = (window.CSS && typeof window.CSS.escape === 'function')
                    ? window.CSS.escape(name)
                    : name.replace(/["\\]/g, '\\$&');
                const nodes = form.querySelectorAll(`[name="${safeName}"]`);
                if (nodes.length === 0) return;

                if (Array.isArray(value)) {
                    const set = new Set(value.map(String));
                    nodes.forEach((cb) => {
                        if (cb.type === 'checkbox') cb.checked = set.has(String(cb.value));
                    });
                    return;
                }

                nodes.forEach((el) => {
                    const type = (el.type || '').toLowerCase();
                    if (type === 'checkbox') {
                        el.checked = value !== '' && value !== false && value !== '0';
                    } else if (type === 'radio') {
                        el.checked = String(el.value) === String(value);
                    } else if (type !== 'file' && type !== 'password') {
                        el.value = String(value ?? '');
                        if (el.hasAttribute('data-weight-hidden')) {
                            el.dispatchEvent(new CustomEvent('weight-input:set-kg', { detail: { kg: el.value } }));
                        }
                    }
                });
            });
        };

        const saveNow = () => {
            try {
                const data = collectFormData();
                localStorage.setItem(storageKey, JSON.stringify({ savedAt: Date.now(), data }));
                if (statusBadge) {
                    const now = new Date();
                    const hh = String(now.getHours()).padStart(2, '0');
                    const mm = String(now.getMinutes()).padStart(2, '0');
                    statusBadge.textContent = `Respaldo local · ${hh}:${mm}`;
                    statusBadge.classList.remove('hidden');
                }
            } catch (_) {}
        };

        const scheduleSave = () => {
            clearTimeout(saveTimer);
            saveTimer = setTimeout(saveNow, 900);
        };

        form.addEventListener('input', scheduleSave);
        form.addEventListener('change', scheduleSave);

        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            clearTimeout(saveTimer);
            try {
                localStorage.removeItem(storageKey);
            } catch (_) {}
        });

        // Si no estamos recuperando un error del servidor, ofrecer restaurar respaldo local si existe
        if (!document.getElementById('vetco-old-input')) {
            try {
                const raw = localStorage.getItem(storageKey);
                if (raw) {
                    const parsed = JSON.parse(raw);
                    const ageMs = Date.now() - Number(parsed?.savedAt || 0);
                    if (parsed?.data && ageMs >= 0 && ageMs <= AUTOSAVE_MAX_AGE_MS) {
                        const mins = Math.max(1, Math.round(ageMs / 60000));
                        const ageLabel = mins < 60
                            ? `hace ${mins} min`
                            : `hace ${Math.round(mins / 60)} h`;

                        const banner = document.createElement('div');
                        banner.className = 'vetco-card p-3 flex flex-wrap items-center justify-between gap-2 text-xs';
                        banner.style.borderColor = 'var(--brand-primary)';
                        banner.style.background = 'var(--brand-primary-soft)';
                        banner.innerHTML = `
                            <div class="flex items-center gap-2 font-medium" style="color: var(--text-primary);">
                                <span class="h-2 w-2 rounded-full shrink-0" style="background: var(--brand-primary);"></span>
                                <span>Se encontró un respaldo local sin guardar (${ageLabel}). ¿Deseas recuperarlo?</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button type="button" data-as-restore class="vetco-btn vetco-btn-primary text-xs py-1 px-3 min-h-[30px]">Restaurar borrador</button>
                                <button type="button" data-as-discard class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[30px]">Descartar</button>
                            </div>
                        `;
                        form.prepend(banner);

                        banner.querySelector('[data-as-restore]')?.addEventListener('click', () => {
                            applyDraftData(parsed.data);
                            banner.remove();
                            if (statusBadge) {
                                statusBadge.textContent = 'Borrador restaurado';
                                statusBadge.classList.remove('hidden');
                            }
                        });
                        banner.querySelector('[data-as-discard]')?.addEventListener('click', () => {
                            try { localStorage.removeItem(storageKey); } catch (_) {}
                            banner.remove();
                        });
                    } else {
                        localStorage.removeItem(storageKey);
                    }
                }
            } catch (_) {}
        }
    });

    // 15. Inputs de peso precisos con selector kg / g (3 decimales en kg, enteros 1–999 en g)
    const formatKgTrim = (kg) => {
        if (!Number.isFinite(kg) || kg <= 0) return '';
        return kg.toFixed(3).replace(/\.?0+$/, '');
    };

    const initWeightInput = (root) => {
        if (!root || root.dataset.weightBound === '1') return;
        root.dataset.weightBound = '1';

        const hidden = root.querySelector('[data-weight-hidden]');
        const display = root.querySelector('[data-weight-display]');
        const hint = root.querySelector('[data-weight-hint]');
        const unitBtns = root.querySelectorAll('[data-weight-unit]');
        let unit = root.dataset.unit === 'g' ? 'g' : 'kg';

        const syncUnitButtons = () => {
            root.dataset.unit = unit;
            unitBtns.forEach((btn) => {
                const active = btn.dataset.weightUnit === unit;
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                btn.style.backgroundColor = active ? 'var(--brand-primary)' : 'transparent';
                btn.style.color = active ? 'var(--brand-primary-ink)' : 'var(--text-muted)';
            });
            display.inputMode = unit === 'g' ? 'numeric' : 'decimal';
            display.placeholder = unit === 'g'
                ? (root.dataset.placeholderG || 'Ej. 50 (1–999)')
                : (root.dataset.placeholderKg || 'Ej. 12.500');
        };

        const syncFromDisplay = () => {
            let raw = String(display.value || '').replace(/,/g, '.');

            if (unit === 'g') {
                raw = raw.replace(/[^0-9]/g, '').slice(0, 3);
                if (display.value !== raw) display.value = raw;
                const grams = parseInt(raw, 10);
                if (!Number.isNaN(grams) && grams > 0) {
                    const kg = Math.round(grams) / 1000;
                    hidden.value = formatKgTrim(kg);
                    if (hint) {
                        hint.style.color = 'var(--text-muted)';
                        hint.textContent = `= ${kg.toFixed(3)} kg`;
                    }
                } else {
                    hidden.value = '';
                    if (hint) {
                        hint.style.color = 'var(--text-muted)';
                        hint.textContent = 'Ingresa de 1 a 999 gramos';
                    }
                }
            } else {
                raw = raw.replace(/[^0-9.]/g, '');
                const dotIdx = raw.indexOf('.');
                if (dotIdx !== -1) {
                    raw = raw.slice(0, dotIdx) + '.' + raw.slice(dotIdx + 1).replace(/\./g, '').slice(0, 3);
                }
                if (display.value !== raw) display.value = raw;
                const kg = parseFloat(raw);
                if (!Number.isNaN(kg) && kg > 0) {
                    const roundedKg = Math.round(kg * 1000) / 1000;
                    hidden.value = formatKgTrim(roundedKg);
                    if (hint) {
                        hint.style.color = 'var(--text-muted)';
                        if (roundedKg < 1) {
                            hint.textContent = `= ${Math.round(roundedKg * 1000)} g`;
                        } else {
                            const wholeKg = Math.floor(roundedKg);
                            const remGrams = Math.round((roundedKg - wholeKg) * 1000);
                            hint.textContent = remGrams > 0 ? `= ${wholeKg} kg ${remGrams} g` : '';
                        }
                    }
                } else {
                    hidden.value = '';
                    if (hint) {
                        hint.style.color = 'var(--text-muted)';
                        hint.textContent = '';
                    }
                }
            }
        };

        const setFromKg = (kgRaw) => {
            const kg = parseFloat(kgRaw);
            if (Number.isNaN(kg) || kg <= 0) {
                hidden.value = '';
                display.value = '';
                syncUnitButtons();
                syncFromDisplay();
                return;
            }
            const roundedKg = Math.round(kg * 1000) / 1000;
            if (roundedKg < 1) {
                unit = 'g';
                display.value = String(Math.round(roundedKg * 1000));
            } else {
                unit = 'kg';
                display.value = formatKgTrim(roundedKg);
            }
            syncUnitButtons();
            syncFromDisplay();
        };

        hidden.addEventListener('weight-input:set-kg', (e) => {
            setFromKg(e.detail?.kg);
        });

        unitBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const nextUnit = btn.dataset.weightUnit === 'g' ? 'g' : 'kg';
                if (nextUnit === unit) return;

                const currentKg = parseFloat(hidden.value);
                if (nextUnit === 'g') {
                    if (!Number.isNaN(currentKg) && currentKg >= 1) {
                        if (hint) {
                            hint.style.color = 'var(--status-warn)';
                            hint.textContent = 'Para 1 kg o más usa la unidad kg.';
                        }
                        return;
                    }
                    unit = 'g';
                    display.value = (!Number.isNaN(currentKg) && currentKg > 0)
                        ? String(Math.round(currentKg * 1000))
                        : '';
                } else {
                    unit = 'kg';
                    display.value = (!Number.isNaN(currentKg) && currentKg > 0)
                        ? formatKgTrim(currentKg)
                        : '';
                }

                syncUnitButtons();
                syncFromDisplay();
                display.focus();
            });
        });

        display.addEventListener('input', syncFromDisplay);

        syncUnitButtons();
        syncFromDisplay();
    };

    document.querySelectorAll('[data-weight-input]').forEach(initWeightInput);
});
