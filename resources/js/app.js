/**
 * Interaksi dasar: menu mobile, tampil/sembunyi kata sandi,
 * tutup notifikasi, animasi muncul saat scroll, dan status loading form.
 */

function initToggles() {
    document.querySelectorAll('[data-toggle-target]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = document.querySelector(button.dataset.toggleTarget);

            if (!target) {
                return;
            }

            const hidden = target.classList.toggle('hidden');
            button.setAttribute('aria-expanded', String(!hidden));
        });
    });
}

function initPasswordToggle() {
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword);

            if (!input) {
                return;
            }

            const show = input.type === 'password';

            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Sembunyi' : 'Lihat';
            button.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });
}

function initDismiss() {
    document.querySelectorAll('[data-dismiss]').forEach((button) => {
        button.addEventListener('click', () => {
            const alert = button.closest('.alert');

            if (alert) {
                alert.remove();
            }
        });
    });
}

function initReveal() {
    const items = document.querySelectorAll('.reveal');

    if (items.length === 0) {
        return;
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduceMotion || !('IntersectionObserver' in window)) {
        items.forEach((item) => item.classList.add('is-visible'));

        return;
    }

    const observer = new IntersectionObserver(
        (entries, obs) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.12 },
    );

    items.forEach((item) => observer.observe(item));
}

function resetLoadingForms() {
    document.querySelectorAll('form[data-loading] [type="submit"]').forEach((button) => {
        if (button.dataset.originalText) {
            button.textContent = button.dataset.originalText;
            delete button.dataset.originalText;
        }

        button.disabled = false;
    });
}

function initLoadingForms() {
    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[type="submit"]');

            if (!button || button.disabled) {
                return;
            }

            button.dataset.originalText = button.textContent;
            button.textContent = button.dataset.loadingText || 'Memproses...';

            // Ditunda agar pengiriman form tidak ikut terhenti.
            setTimeout(() => {
                button.disabled = true;
            }, 0);
        });
    });

    // Tombol kembali pada peramban memulihkan halaman dari cache.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            resetLoadingForms();
        }
    });
}

function formatRupiah(amount) {
    const value = Number.isFinite(Number(amount)) ? Number(amount) : 0;

    return `Rp ${new Intl.NumberFormat('id-ID').format(value)}`;
}

function initReservationForm() {
    const form = document.getElementById('reservation-form');

    if (!form) {
        return;
    }

    const slotsUrl = form.dataset.slotsUrl;
    const dateInput = document.getElementById('reservation-date');
    const slotsContainer = document.getElementById('slots-container');
    const slotsLoading = document.getElementById('slots-loading');
    const slotsEmpty = document.getElementById('slots-empty');

    const ondemandSection = document.getElementById('ondemand-section');
    const addressInput = document.getElementById('ondemand-address');
    const districtInputs = Array.from(form.querySelectorAll('[name="district"]'));

    const transferPanel = document.getElementById('payment-panel-transfer');
    const qrisPanel = document.getElementById('payment-panel-qris');
    const transferAmount = document.getElementById('transfer-amount');
    const qrisAmount = document.getElementById('qris-amount');

    const summaryService = document.getElementById('summary-service');
    const summaryPackage = document.getElementById('summary-package');
    const summaryPackagePrice = document.getElementById('summary-package-price');
    const summaryTransportFee = document.getElementById('summary-transport-fee');
    const summaryTotal = document.getElementById('summary-total');
    const summaryFacilitiesWrap = document.getElementById('summary-facilities-wrap');
    const summaryFacilitiesList = document.getElementById('summary-facilities');

    let activeFetchController = null;

    function getSelectedPackage() {
        return form.querySelector('input[name="package_id"]:checked');
    }

    function getTransportFee(isOnDemand) {
        if (!isOnDemand) {
            return 0;
        }

        const checkedDistrict = form.querySelector('input[name="district"]:checked');

        if (checkedDistrict) {
            return Number(checkedDistrict.dataset.fee || 0);
        }

        const districtSelect = form.querySelector('select[name="district"]');

        if (districtSelect && districtSelect.selectedOptions.length > 0) {
            return Number(districtSelect.selectedOptions[0].dataset.fee || 0);
        }

        return 0;
    }

    function syncOndemandVisibility() {
        const selectedPackage = getSelectedPackage();
        const isOnDemand = selectedPackage?.dataset.serviceType === 'on_demand';

        if (ondemandSection) {
            ondemandSection.classList.toggle('hidden', !isOnDemand);
        }

        if (addressInput) {
            addressInput.required = isOnDemand;
        }

        districtInputs.forEach((input) => {
            input.required = isOnDemand;
        });

        return isOnDemand;
    }

    function syncPaymentRequirement() {
        const selectedPayment = form.querySelector('input[name="payment_method"]:checked');
        const isQris = selectedPayment?.value === 'qris';

        if (transferPanel) {
            transferPanel.classList.toggle('hidden', isQris);
        }

        if (qrisPanel) {
            qrisPanel.classList.toggle('hidden', !isQris);
        }
    }

    function updateSummary() {
        const selectedPackage = getSelectedPackage();
        const isOnDemand = syncOndemandVisibility();

        const serviceName = selectedPackage?.dataset.serviceName || 'Belum dipilih';
        const packageName = selectedPackage?.dataset.name || 'Belum dipilih';
        const packagePrice = Number(selectedPackage?.dataset.price || 0);
        const transportFee = getTransportFee(isOnDemand);
        const total = packagePrice + transportFee;
        const formattedTotal = formatRupiah(total);

        if (summaryService) {
            summaryService.textContent = serviceName;
        }

        if (summaryPackage) {
            summaryPackage.textContent = packageName;
        }

        if (summaryPackagePrice) {
            summaryPackagePrice.textContent = formatRupiah(packagePrice);
        }

        if (summaryTransportFee) {
            summaryTransportFee.textContent = formatRupiah(transportFee);
        }

        if (summaryTotal) {
            summaryTotal.textContent = formattedTotal;
        }

        if (transferAmount) {
            transferAmount.textContent = formattedTotal;
        }

        if (qrisAmount) {
            qrisAmount.textContent = formattedTotal;
        }

        if (summaryFacilitiesWrap && summaryFacilitiesList) {
            const rawFacilities = selectedPackage?.dataset.facilities || '';
            const items = rawFacilities
                .split('|')
                .map((item) => item.trim())
                .filter((item) => item.length > 0);

            summaryFacilitiesList.replaceChildren();

            if (items.length === 0) {
                summaryFacilitiesWrap.classList.add('hidden');
            } else {
                const fragment = document.createDocumentFragment();
                items.forEach((name) => {
                    const li = document.createElement('li');
                    li.className = 'flex items-start gap-2';

                    const dot = document.createElement('span');
                    dot.className = 'mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-sage-deep';
                    dot.setAttribute('aria-hidden', 'true');

                    const label = document.createElement('span');
                    label.textContent = name;

                    li.append(dot, label);
                    fragment.appendChild(li);
                });
                summaryFacilitiesList.appendChild(fragment);
                summaryFacilitiesWrap.classList.remove('hidden');
            }
        }

        const selectedCard = document.getElementById('selected-package-card');
        if (selectedCard && selectedPackage) {
            const cardService = document.getElementById('selected-package-service');
            const cardName = document.getElementById('selected-package-name');
            const cardPrice = document.getElementById('selected-package-price');
            const cardDuration = document.getElementById('selected-package-duration');
            const cardMaxPeople = document.getElementById('selected-package-max-people');
            const cardDescription = document.getElementById('selected-package-description');

            if (cardService) {
                cardService.textContent = serviceName;
                cardService.classList.toggle('badge-info', isOnDemand);
                cardService.classList.toggle('badge-success', !isOnDemand);
            }
            if (cardName) {
                cardName.textContent = packageName;
            }
            if (cardPrice) {
                cardPrice.textContent = formatRupiah(packagePrice);
            }
            if (cardDuration) {
                cardDuration.textContent = `${selectedPackage.dataset.duration || '0'} menit`;
            }
            if (cardMaxPeople) {
                cardMaxPeople.textContent = `Maks. ${selectedPackage.dataset.maxPeople || '0'} orang`;
            }
            if (cardDescription) {
                const desc = (selectedPackage.dataset.description || '').trim();
                cardDescription.textContent = desc;
                cardDescription.classList.toggle('hidden', desc.length === 0);
            }
        }
    }

    function showSlotsEmpty(message) {
        if (!slotsEmpty) {
            return;
        }

        slotsEmpty.textContent = message;
        slotsEmpty.classList.remove('hidden');
    }

    function hideSlotsEmpty() {
        if (!slotsEmpty) {
            return;
        }

        slotsEmpty.classList.add('hidden');
    }

    function formatSlotTimeRange(slot) {
        return (
            slot.time_range ||
            (slot.start_time && slot.end_time
                ? `${String(slot.start_time).slice(0, 5)} - ${String(slot.end_time).slice(0, 5)}`
                : '')
        );
    }

    function createSlotOption(slot) {
        const timeRange = formatSlotTimeRange(slot);

        if (slot.selectable === false) {
            const chip = document.createElement('div');
            chip.setAttribute('aria-disabled', 'true');
            chip.className =
                'flex cursor-not-allowed items-center justify-between gap-2 rounded-xl border-2 border-cream-deep bg-cream px-4 py-3 text-sm font-semibold text-ink-soft opacity-55';

            const timeText = document.createElement('span');
            timeText.className = 'line-through';
            timeText.textContent = timeRange;

            const statusBadge = document.createElement('span');
            statusBadge.className = 'rounded-full bg-cream-deep px-2 py-0.5 text-[11px] font-bold text-ink-soft';
            statusBadge.textContent = slot.is_booked
                ? 'Penuh'
                : slot.is_available === false
                    ? 'Tutup'
                    : slot.is_past
                        ? 'Lewat'
                        : 'Tidak tersedia';

            chip.append(timeText, statusBadge);

            return chip;
        }

        const label = document.createElement('label');
        label.setAttribute('for', `schedule-${slot.id}`);
        label.className =
            'flex cursor-pointer items-center gap-2.5 rounded-xl border-2 border-cream-deep bg-white px-4 py-3 text-sm font-semibold text-ink transition hover:border-sage-deep has-[:checked]:border-accent has-[:checked]:bg-accent-soft/20';

        const input = document.createElement('input');
        input.type = 'radio';
        input.id = `schedule-${slot.id}`;
        input.name = 'schedule_id';
        input.value = String(slot.id);
        input.className = 'size-4 shrink-0 accent-accent';
        input.required = true;

        const text = document.createElement('span');
        text.textContent = timeRange;

        label.append(input, text);

        return label;
    }

    const initialPackage = getSelectedPackage();
    let lastLoadedKey = initialPackage && dateInput?.value
        ? `${initialPackage.dataset.serviceId}|${dateInput.value}`
        : '';

    async function refreshSlots(force = false) {
        if (!slotsContainer || !slotsUrl) {
            return;
        }

        const selectedPackage = getSelectedPackage();
        const serviceId = selectedPackage?.dataset.serviceId || '';
        const date = dateInput?.value || '';

        if (!serviceId || !date) {
            lastLoadedKey = '';
            slotsContainer.replaceChildren();
            slotsLoading?.classList.add('hidden');
            showSlotsEmpty('Pilih paket layanan dan tanggal terlebih dahulu untuk melihat jam sesi yang tersedia.');

            return;
        }

        const key = `${serviceId}|${date}`;

        if (!force && key === lastLoadedKey) {
            return;
        }

        lastLoadedKey = key;

        if (activeFetchController) {
            activeFetchController.abort();
        }

        activeFetchController = new AbortController();

        slotsContainer.replaceChildren();
        hideSlotsEmpty();
        slotsLoading?.classList.remove('hidden');

        try {
            const url = new URL(slotsUrl, window.location.origin);
            url.searchParams.set('service_id', serviceId);
            url.searchParams.set('date', date);
            url.searchParams.set('include_unavailable', '1');

            const response = await fetch(url.toString(), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: activeFetchController.signal,
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const payload = await response.json();
            const slots = Array.isArray(payload?.all_slots)
                ? payload.all_slots
                : Array.isArray(payload?.slots)
                    ? payload.slots
                    : Array.isArray(payload)
                        ? payload
                        : [];

            slotsLoading?.classList.add('hidden');

            if (slots.length === 0) {
                showSlotsEmpty('Belum ada slot jam yang tersedia untuk layanan dan tanggal ini. Silakan pilih tanggal lain.');

                return;
            }

            const fragment = document.createDocumentFragment();
            slots.forEach((slot) => {
                fragment.appendChild(createSlotOption(slot));
            });

            slotsContainer.replaceChildren(fragment);
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            lastLoadedKey = '';
            slotsLoading?.classList.add('hidden');
            showSlotsEmpty('Gagal memuat daftar jam sesi. Silakan periksa koneksi Anda lalu pilih ulang tanggal.');
        }
    }

    const serviceFilterButtons = Array.from(form.querySelectorAll('[data-service-filter]'));
    const serviceGroups = Array.from(form.querySelectorAll('[data-service-group]'));

    if (serviceFilterButtons.length > 0 && serviceGroups.length > 0) {
        serviceFilterButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const selectedFilter = button.dataset.serviceFilter || 'all';

                serviceFilterButtons.forEach((btn) => {
                    const isActive = btn === button;
                    btn.classList.toggle('btn-dark', isActive);
                    btn.classList.toggle('btn-secondary', !isActive);
                    btn.setAttribute('aria-pressed', String(isActive));
                });

                serviceGroups.forEach((group) => {
                    const groupType = group.dataset.serviceGroup || '';
                    const shouldShow = selectedFilter === 'all' || groupType === selectedFilter;
                    group.classList.toggle('hidden', !shouldShow);
                });
            });
        });
    }

    form.querySelectorAll('input[name="package_id"]').forEach((input) => {
        input.addEventListener('change', () => {
            updateSummary();
            refreshSlots();
        });
    });

    districtInputs.forEach((input) => {
        input.addEventListener('change', updateSummary);
    });

    form.querySelectorAll('input[name="payment_method"]').forEach((input) => {
        input.addEventListener('change', syncPaymentRequirement);
    });

    if (dateInput) {
        dateInput.addEventListener('change', () => {
            refreshSlots(true);
        });
    }

    updateSummary();
    syncPaymentRequirement();
}

function initShrinkingHeader() {
    const header = document.querySelector('header[data-shrink-header]');

    if (!header) {
        return;
    }

    const update = () => {
        header.classList.toggle('is-scrolled', window.scrollY > 24);
    };

    update();
    window.addEventListener('scroll', update, { passive: true });
}

function initParallax() {
    const items = document.querySelectorAll('[data-parallax]');

    if (items.length === 0 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    let ticking = false;

    const update = () => {
        ticking = false;

        if (window.innerWidth < 768) {
            items.forEach((item) => {
                item.style.transform = 'none';
            });

            return;
        }

        const viewportCenter = window.innerHeight / 2;

        items.forEach((item) => {
            const strength = Number.parseFloat(item.dataset.parallax || '0');
            const rect = item.getBoundingClientRect();
            const itemCenter = rect.top + rect.height / 2;
            const progress = Math.max(-1, Math.min(1, (itemCenter - viewportCenter) / window.innerHeight));
            const offset = progress * strength;

            item.style.transform = `translate3d(0, ${offset.toFixed(2)}px, 0)`;
        });
    };

    const requestTick = () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    };

    update();
    window.addEventListener('scroll', requestTick, { passive: true });
    window.addEventListener('resize', requestTick, { passive: true });
}

function copyTextFallback(text) {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    textarea.style.pointerEvents = 'none';
    document.body.appendChild(textarea);
    textarea.select();

    let copied = false;

    try {
        copied = document.execCommand('copy');
    } catch {
        copied = false;
    }

    textarea.remove();

    return copied;
}

function initCopyButtons() {
    document.querySelectorAll('[data-copy-text]').forEach((button) => {
        let resetTimer = null;

        button.addEventListener('click', async () => {
            const text = button.dataset.copyText || '';

            if (!text) {
                return;
            }

            let copied = false;

            if (navigator.clipboard?.writeText) {
                try {
                    await navigator.clipboard.writeText(text);
                    copied = true;
                } catch {
                    copied = copyTextFallback(text);
                }
            } else {
                copied = copyTextFallback(text);
            }

            if (!copied) {
                return;
            }

            if (!button.dataset.originalLabel) {
                button.dataset.originalLabel = button.textContent?.trim() || 'Salin';
            }

            button.textContent = 'Tersalin!';

            if (resetTimer) {
                window.clearTimeout(resetTimer);
            }

            resetTimer = window.setTimeout(() => {
                button.textContent = button.dataset.originalLabel || 'Salin';
                resetTimer = null;
            }, 2000);
        });
    });
}

function initHeroVideo() {
    const videos = document.querySelectorAll('[data-hero-video]');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduceMotion) {
        videos.forEach((video) => {
            video.pause();
        });
    }

    document.querySelectorAll('[data-hero-video-toggle]').forEach((button) => {
        const videoId = button.dataset.heroVideoToggle;
        const video = videoId ? document.getElementById(videoId) : null;

        if (!video) {
            return;
        }

        const syncState = () => {
            const isPaused = video.paused;
            button.setAttribute('aria-pressed', String(isPaused));
            button.setAttribute('aria-label', isPaused ? 'Putar video latar' : 'Jeda video latar');
            button.textContent = isPaused ? 'Putar video' : 'Jeda video';
        };

        syncState();
        video.addEventListener('play', syncState);
        video.addEventListener('pause', syncState);

        button.addEventListener('click', () => {
            if (video.paused) {
                video.play().catch(() => {});
            } else {
                video.pause();
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initToggles();
    initPasswordToggle();
    initDismiss();
    initReveal();
    initLoadingForms();
    initReservationForm();
    initCopyButtons();
    initShrinkingHeader();
    initParallax();
    initHeroVideo();
});
