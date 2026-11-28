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
});
