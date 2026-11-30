(() => {
    const DOWNLOAD_PATH_REGEX = /\/(export|attachment|report|prescription)(\?|$)/i;
    let safetyResetTimer = null;

    const getTopProgress = () => document.getElementById('mc-top-progress');
    const getOverlay = () => document.getElementById('mc-loading-overlay');
    const getOverlayTitle = () => document.getElementById('mc-loading-title');
    const getOverlaySubtitle = () => document.getElementById('mc-loading-subtitle');

    const clearTimers = () => {
        if (safetyResetTimer) {
            clearTimeout(safetyResetTimer);
            safetyResetTimer = null;
        }
    };

    const showProgress = () => {
        const progress = getTopProgress();
        if (progress) {
            progress.classList.add('is-active');
            progress.setAttribute('aria-hidden', 'false');
        }

        if (safetyResetTimer) {
            clearTimeout(safetyResetTimer);
        }
        safetyResetTimer = setTimeout(() => {
            resetAll();
        }, 30000);
    };

    const showOverlay = (title = 'Processing request...', subtitle = 'Please wait while Medicare Clinic completes this action.') => {
        showProgress();
        const overlay = getOverlay();
        const titleEl = getOverlayTitle();
        const subtitleEl = getOverlaySubtitle();

        if (titleEl) {
            titleEl.textContent = title;
        }
        if (subtitleEl) {
            subtitleEl.textContent = subtitle;
        }
        if (overlay) {
            overlay.classList.add('is-visible');
            overlay.setAttribute('aria-hidden', 'false');
        }
    };

    const hideOverlay = () => {
        clearTimers();
        const progress = getTopProgress();
        const overlay = getOverlay();

        if (progress) {
            progress.classList.remove('is-active');
            progress.setAttribute('aria-hidden', 'true');
        }
        if (overlay) {
            overlay.classList.remove('is-visible');
            overlay.setAttribute('aria-hidden', 'true');
        }
    };

    const resolveEffectiveMethod = (form) => {
        const methodInput = form.querySelector('input[name="_method"]');
        const raw = (methodInput?.value || form.getAttribute('method') || 'GET').toUpperCase();
        return raw;
    };

    const resolveLoadingLabels = (button, form) => {
        const customBtnText = button?.dataset?.loadingText || form?.dataset?.loadingText;
        if (customBtnText) {
            return {
                buttonText: customBtnText,
                overlayTitle: customBtnText,
                overlaySubtitle: 'Please wait while Medicare Clinic updates your records.',
            };
        }

        const method = resolveEffectiveMethod(form);
        const rawText = (button?.textContent || '').replace(/\s+/g, ' ').trim();
        const lower = rawText.toLowerCase();

        if (method === 'DELETE' || /^(delete|remove|void)\b/.test(lower)) {
            return {
                buttonText: 'Deleting...',
                overlayTitle: 'Deleting record...',
                overlaySubtitle: 'Removing record safely and refreshing view.',
            };
        }

        if (/^(update|change password)\b/.test(lower) || (method === 'PUT' && lower.includes('update'))) {
            return {
                buttonText: 'Updating...',
                overlayTitle: 'Updating record...',
                overlaySubtitle: 'Saving your latest changes securely.',
            };
        }

        if (/^save\b/.test(lower)) {
            return {
                buttonText: 'Saving...',
                overlayTitle: 'Saving changes...',
                overlaySubtitle: 'Please wait while your changes are saved.',
            };
        }

        if (/^(create|add|\+\s*add|\+\s*stock|register|provision)\b/.test(lower)) {
            const isAdd = /^(\+\s*)?add\b|^\+\s*stock\b/.test(lower);
            return {
                buttonText: isAdd ? 'Adding...' : 'Creating...',
                overlayTitle: isAdd ? 'Adding record...' : 'Creating record...',
                overlaySubtitle: 'Saving new record to Medicare Clinic.',
            };
        }

        if (/^(sign in|login)\b/.test(lower)) {
            return {
                buttonText: 'Signing in...',
                overlayTitle: 'Signing you in...',
                overlaySubtitle: 'Verifying your Medicare Clinic credentials.',
            };
        }

        if (/^logout\b/.test(lower)) {
            return {
                buttonText: 'Logging out...',
                overlayTitle: 'Signing out...',
                overlaySubtitle: 'Closing your clinic session securely.',
            };
        }

        if (method === 'GET' || /^(filter|search|apply)\b/.test(lower)) {
            return {
                buttonText: 'Loading...',
                overlayTitle: 'Loading results...',
                overlaySubtitle: 'Fetching updated clinic records.',
            };
        }

        return {
            buttonText: 'Processing...',
            overlayTitle: 'Processing request...',
            overlaySubtitle: 'Please wait while Medicare Clinic completes this action.',
        };
    };

    const getFormSubmitButtons = (form) => {
        const buttons = new Set();
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
            if (btn.form === form) {
                buttons.add(btn);
            }
        });
        if (form.id) {
            document.querySelectorAll(`button[form="${CSS.escape(form.id)}"][type="submit"], input[form="${CSS.escape(form.id)}"][type="submit"]`).forEach((btn) => {
                if (btn.form === form) {
                    buttons.add(btn);
                }
            });
        }
        return Array.from(buttons);
    };

    const setButtonLoading = (button, loadingText) => {
        if (!button) {
            return;
        }
        if (button.tagName === 'INPUT') {
            if (button.dataset.mcOriginalValue === undefined) {
                button.dataset.mcOriginalValue = button.value;
            }
            button.value = loadingText;
        } else {
            if (button.dataset.mcOriginalHtml === undefined) {
                button.dataset.mcOriginalHtml = button.innerHTML;
            }
            const hasVisibleText = button.textContent.replace(/\s+/g, '').length > 0;
            if (hasVisibleText) {
                button.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>${loadingText}</span>`;
            } else {
                button.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
            }
        }
        button.classList.add('mc-btn-loading');
        button.setAttribute('aria-busy', 'true');
    };

    const resetForm = (form) => {
        if (!form) {
            return;
        }
        delete form.dataset.mcSubmitting;

        form.querySelectorAll('input[data-mc-temp-submitter="1"]').forEach((el) => el.remove());

        getFormSubmitButtons(form).forEach((btn) => {
            if (btn.dataset.mcDisabledByLoader === '1') {
                btn.disabled = false;
                delete btn.dataset.mcDisabledByLoader;
            }
            if (btn.dataset.mcOriginalHtml !== undefined) {
                btn.innerHTML = btn.dataset.mcOriginalHtml;
                delete btn.dataset.mcOriginalHtml;
            }
            if (btn.dataset.mcOriginalValue !== undefined) {
                btn.value = btn.dataset.mcOriginalValue;
                delete btn.dataset.mcOriginalValue;
            }
            btn.classList.remove('mc-btn-loading');
            btn.removeAttribute('aria-busy');
        });
    };

    const resetAll = () => {
        hideOverlay();
        document.querySelectorAll('form[data-mc-submitting="1"]').forEach((form) => {
            resetForm(form);
        });
    };

    // Wrap programmatic form.submit() (e.g. onchange="this.form.submit()" and Razorpay verification)
    const nativeFormSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () {
        if (this.dataset.noLoader === undefined && (!this.target || this.target === '_self')) {
            const method = resolveEffectiveMethod(this);
            if (method === 'GET') {
                showProgress();
            } else {
                showOverlay('Processing request...', 'Please wait while Medicare Clinic completes this action.');
            }
        }
        return nativeFormSubmit.call(this);
    };

    window.MedicareLoader = {
        show: showOverlay,
        showProgress,
        hide: hideOverlay,
        setButtonLoading,
        resetForm,
        resetAll,
    };

    document.addEventListener('DOMContentLoaded', () => {
        // Register PWA Service Worker for Phone & Tablet App Installability
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }

        // Auto-hide dismissible flash alerts after 6 seconds
        document.querySelectorAll('.alert-auto-dismiss').forEach((alert) => {
            setTimeout(() => {
                if (window.bootstrap && window.bootstrap.Alert) {
                    const instance = window.bootstrap.Alert.getOrCreateInstance(alert);
                    instance.close();
                }
            }, 6000);
        });

        // Global Form Submission Loader & Duplicate Submit Prevention (bubble phase respects confirm() & custom validation)
        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) {
                return;
            }
            if (event.defaultPrevented) {
                return;
            }
            if (form.dataset.noLoader !== undefined) {
                return;
            }
            if (form.target && form.target !== '_self') {
                return;
            }
            if (form.dataset.mcSubmitting === '1') {
                event.preventDefault();
                return;
            }

            form.dataset.mcSubmitting = '1';

            const buttons = getFormSubmitButtons(form);
            const submitter = (event.submitter && event.submitter.form === form)
                ? event.submitter
                : buttons[0] || null;

            // Preserve named submit button values (e.g. open_immediately=1, status=completed) before disabling
            if (submitter && submitter.name) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = submitter.name;
                hidden.value = submitter.value;
                hidden.dataset.mcTempSubmitter = '1';
                form.appendChild(hidden);
            }

            const labels = resolveLoadingLabels(submitter, form);
            if (submitter) {
                setButtonLoading(submitter, labels.buttonText);
            }

            // Defer disabling until after browser builds form payload
            setTimeout(() => {
                buttons.forEach((btn) => {
                    if (!btn.disabled) {
                        btn.disabled = true;
                        btn.dataset.mcDisabledByLoader = '1';
                    }
                });
            }, 0);

            const method = resolveEffectiveMethod(form);
            if (method === 'GET') {
                showProgress();
            } else {
                showOverlay(labels.overlayTitle, labels.overlaySubtitle);
            }
        });

        // Restore form state if HTML5 constraint validation blocks submission
        document.addEventListener('invalid', (event) => {
            const target = event.target;
            if (target && target.form) {
                resetForm(target.form);
                hideOverlay();
            }
        }, true);

        // Global Navigation Progress Indicator for internal links
        document.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
                return;
            }

            const link = event.target.closest('a[href]');
            if (!link) {
                return;
            }
            if (
                link.hasAttribute('download')
                || link.dataset.noLoader !== undefined
                || link.hasAttribute('data-bs-toggle')
                || (link.target && link.target !== '_self')
            ) {
                return;
            }

            const href = link.getAttribute('href') || '';
            if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
                return;
            }

            let parsed;
            try {
                parsed = new URL(link.href, window.location.origin);
            } catch {
                return;
            }

            if (parsed.origin !== window.location.origin) {
                return;
            }
            if (parsed.pathname === window.location.pathname && parsed.search === window.location.search && parsed.hash) {
                return;
            }
            if (DOWNLOAD_PATH_REGEX.test(parsed.pathname)) {
                return;
            }

            showProgress();
        });

        // Reset loading states on back/forward cache restore or page exit
        window.addEventListener('pageshow', () => {
            resetAll();
        });
        window.addEventListener('pagehide', () => {
            hideOverlay();
        });

        // Dynamic Appointment Slots Loader & Specialization Filtering
        const bookingForm = document.getElementById('appointment_booking_form');
        const serviceSelect = document.getElementById('booking_service_id');
        const doctorSelect = document.getElementById('booking_doctor_id');
        const dateInput = document.getElementById('booking_date');
        const slotsContainer = document.getElementById('slots_container');
        const timeInput = document.getElementById('booking_time');
        const specializationSelect = document.getElementById('booking_specialization');

        if (doctorSelect && dateInput && slotsContainer && timeInput) {
            const allDoctorOptions = Array.from(doctorSelect.options).slice(1);

            const filterDoctorsBySpecialization = () => {
                if (!specializationSelect) {
                    return;
                }
                const chosenSpec = specializationSelect.value;
                const currentDoctor = doctorSelect.value;
                let currentStillVisible = false;

                allDoctorOptions.forEach((opt) => {
                    const matches = !chosenSpec || opt.dataset.specialization === chosenSpec;
                    opt.hidden = !matches;
                    opt.disabled = !matches;
                    if (matches && opt.value === currentDoctor) {
                        currentStillVisible = true;
                    }
                });

                if (currentDoctor && !currentStillVisible) {
                    doctorSelect.value = '';
                    timeInput.value = '';
                }
            };

            const loadSlots = async () => {
                const doctorId = doctorSelect.value;
                const date = dateInput.value;

                if (!doctorId || !date) {
                    slotsContainer.innerHTML = '<div class="text-muted small py-2">Select a doctor and preferred date to view available time slots.</div>';
                    return;
                }

                slotsContainer.innerHTML = '<div class="text-primary small py-2"><span class="spinner-border spinner-border-sm me-2"></span>Checking live availability...</div>';

                try {
                    const url = `${slotsContainer.dataset.url}?doctor_id=${encodeURIComponent(doctorId)}&date=${encodeURIComponent(date)}`;
                    const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();

                    if (specializationSelect && payload.specialization) {
                        specializationSelect.value = payload.specialization;
                        filterDoctorsBySpecialization();
                    }

                    if (!payload.slots || payload.slots.length === 0) {
                        timeInput.value = '';
                        slotsContainer.innerHTML = '<div class="alert alert-warning mb-0 py-2 small">No consultation slots scheduled for this doctor on the chosen date. Please select another day.</div>';
                        return;
                    }

                    const grid = document.createElement('div');
                    grid.className = 'row g-2';

                    payload.slots.forEach((slot) => {
                        const col = document.createElement('div');
                        col.className = 'col-6 col-sm-4 col-md-3';

                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'mc-slot-btn w-100';
                        btn.textContent = slot.label;
                        btn.disabled = !slot.available;

                        if (timeInput.value === slot.value && slot.available) {
                            btn.classList.add('active');
                        }

                        btn.addEventListener('click', () => {
                            grid.querySelectorAll('.mc-slot-btn').forEach((b) => b.classList.remove('active'));
                            btn.classList.add('active');
                            timeInput.value = slot.value;
                            const existingAlert = slotsContainer.querySelector('.slot-required-alert');
                            if (existingAlert) {
                                existingAlert.remove();
                            }
                        });

                        col.appendChild(btn);
                        grid.appendChild(col);
                    });

                    slotsContainer.innerHTML = '';
                    slotsContainer.appendChild(grid);
                } catch (error) {
                    slotsContainer.innerHTML = '<div class="alert alert-danger mb-0 py-2 small">Unable to load time slots right now. Please try again.</div>';
                }
            };

            if (serviceSelect && specializationSelect) {
                serviceSelect.addEventListener('change', () => {
                    const chosenOption = serviceSelect.options[serviceSelect.selectedIndex];
                    const dept = chosenOption?.dataset?.department || '';
                    if (dept) {
                        const hasMatchingSpec = Array.from(specializationSelect.options).some((opt) => opt.value === dept);
                        if (hasMatchingSpec) {
                            specializationSelect.value = dept;
                            filterDoctorsBySpecialization();
                            loadSlots();
                        }
                    }
                });
            }

            if (specializationSelect) {
                specializationSelect.addEventListener('change', () => {
                    filterDoctorsBySpecialization();
                    loadSlots();
                });
                filterDoctorsBySpecialization();
            }

            doctorSelect.addEventListener('change', () => {
                timeInput.value = '';
                loadSlots();
            });
            dateInput.addEventListener('change', () => {
                timeInput.value = '';
                loadSlots();
            });

            if (bookingForm) {
                bookingForm.addEventListener('submit', (event) => {
                    if (!timeInput.value) {
                        event.preventDefault();
                        let alertBox = slotsContainer.querySelector('.slot-required-alert');
                        if (!alertBox) {
                            alertBox = document.createElement('div');
                            alertBox.className = 'alert alert-danger py-2 small mt-2 mb-0 slot-required-alert';
                            alertBox.textContent = 'Please select an available time slot before confirming your appointment.';
                            slotsContainer.appendChild(alertBox);
                        }
                        slotsContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
            }

            if (doctorSelect.value && dateInput.value) {
                loadSlots();
            }
        }

        // Saved Address Auto-fill on Checkout
        document.querySelectorAll('input[name="saved_address_choice"]').forEach((radio) => {
            radio.addEventListener('change', () => {
                if (!radio.checked) {
                    return;
                }
                const addressIdInput = document.getElementById('checkout_address_id');
                if (addressIdInput) {
                    addressIdInput.value = radio.dataset.id || '';
                }
                const fields = ['name', 'phone', 'address', 'city', 'state', 'postal_code'];
                fields.forEach((field) => {
                    const input = document.getElementById(`shipping_${field}`);
                    if (input && radio.dataset[field] !== undefined) {
                        input.value = radio.dataset[field];
                    }
                });
            });
        });

        // Accessible Password Show / Hide Toggle (works across all forms without submitting)
        document.addEventListener('click', (event) => {
            const toggleBtn = event.target.closest('[data-mc-password-toggle]');
            if (!toggleBtn) {
                return;
            }
            event.preventDefault();

            const targetId = toggleBtn.dataset.targetId;
            const input = (targetId && document.getElementById(targetId))
                || toggleBtn.closest('.mc-password-field')?.querySelector('input');

            if (!input) {
                return;
            }

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';

            const icon = toggleBtn.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye', !isHidden);
                icon.classList.toggle('bi-eye-slash', isHidden);
            }

            toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            toggleBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
            toggleBtn.setAttribute('title', isHidden ? 'Hide password' : 'Show password');
        });

        // Light / Dark / System Theme Switcher with Clinic-Scoped Local & Server Persistence
        const themeStorageKey = document.querySelector('meta[name="mc-theme-storage-key"]')?.content || 'mc_theme_mode_default';
        const themeEndpoint = document.querySelector('meta[name="mc-theme-endpoint"]')?.content || '';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

        const updateThemeSwitchersUI = (mode) => {
            const iconClass = mode === 'dark'
                ? 'bi-moon-stars-fill'
                : (mode === 'system' ? 'bi-circle-half' : 'bi-sun-fill');
            const labelText = mode === 'dark' ? 'Dark' : (mode === 'system' ? 'System' : 'Light');

            document.querySelectorAll('[data-mc-theme-switcher]').forEach((wrap) => {
                const iconEl = wrap.querySelector('[data-mc-theme-icon]');
                const labelEl = wrap.querySelector('[data-mc-theme-label]');
                if (iconEl) {
                    iconEl.className = `bi ${iconClass}`;
                }
                if (labelEl) {
                    labelEl.textContent = labelText;
                }
                wrap.querySelectorAll('[data-mc-check]').forEach((chk) => {
                    chk.classList.toggle('d-none', chk.dataset.mcCheck !== mode);
                });
            });
        };

        const applyThemeMode = (mode, persist = false) => {
            const normalized = ['light', 'dark', 'system'].includes(mode) ? mode : 'light';
            const resolved = normalized === 'system'
                ? (mediaQuery && mediaQuery.matches ? 'dark' : 'light')
                : normalized;

            document.documentElement.setAttribute('data-theme', resolved);
            document.documentElement.setAttribute('data-bs-theme', resolved);
            document.documentElement.setAttribute('data-theme-mode', normalized);
            updateThemeSwitchersUI(normalized);

            if (persist) {
                try {
                    window.localStorage.setItem(themeStorageKey, normalized);
                } catch (e) {}

                if (themeEndpoint) {
                    fetch(themeEndpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ mode: normalized }),
                        credentials: 'same-origin',
                    }).catch(() => {});
                }
            }
        };

        updateThemeSwitchersUI(document.documentElement.getAttribute('data-theme-mode') || 'light');

        document.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-mc-set-theme]');
            if (!btn) {
                return;
            }
            event.preventDefault();
            applyThemeMode(btn.dataset.mcSetTheme || 'light', true);
        });

        if (mediaQuery && typeof mediaQuery.addEventListener === 'function') {
            mediaQuery.addEventListener('change', () => {
                if ((document.documentElement.getAttribute('data-theme-mode') || 'light') === 'system') {
                    applyThemeMode('system', false);
                }
            });
        }
    });
})();
