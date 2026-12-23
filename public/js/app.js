const toggle = document.querySelector('.navtoggle');
const navigation = document.querySelector('#primary-navigation');

if (toggle && navigation) {
    const closeNavigation = () => {
        document.body.classList.remove('nav-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', toggle.dataset.openLabel);
        toggle.querySelector('span').textContent = '☰';
    };

    toggle.addEventListener('click', () => {
        const isOpen = toggle.getAttribute('aria-expanded') === 'true';

        document.body.classList.toggle('nav-open', !isOpen);
        toggle.setAttribute('aria-expanded', String(!isOpen));
        toggle.setAttribute('aria-label', isOpen ? toggle.dataset.openLabel : toggle.dataset.closeLabel);
        toggle.querySelector('span').textContent = isOpen ? '☰' : '×';
    });

    navigation.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('a')) {
            closeNavigation();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            closeNavigation();
            toggle.focus();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 760) {
            closeNavigation();
        }
    });
}

const accessibilityControls = document.querySelectorAll('[data-text-size]');
const contrastToggle = document.querySelector('[data-contrast-toggle]');
const root = document.documentElement;
const textScales = ['small', 'normal', 'large', 'largest'];
const localeForm = document.querySelector('[data-locale-form]');
const localeSelect = localeForm?.querySelector('[data-locale-select]');

localeSelect?.addEventListener('change', () => {
    if (typeof localeForm.requestSubmit === 'function') {
        localeForm.requestSubmit();
    } else {
        localeForm.submit();
    }
});

const readPreference = (key, fallback = null) => {
    try {
        return localStorage.getItem(key) ?? fallback;
    } catch {
        return fallback;
    }
};
const savePreference = (key, value) => {
    try {
        localStorage.setItem(key, value);
    } catch {
        return;
    }
};
let textScaleIndex = Number(readPreference('site-text-scale-index', '1'));

if (!Number.isInteger(textScaleIndex) || textScaleIndex < 0 || textScaleIndex >= textScales.length) {
    textScaleIndex = 0;
}

const applyTextScale = () => {
    root.dataset.textSize = textScales[textScaleIndex];
};

applyTextScale();

accessibilityControls.forEach((control) => {
    control.addEventListener('click', () => {
        const direction = control.dataset.textSize === 'increase' ? 1 : -1;
        textScaleIndex = Math.max(0, Math.min(textScales.length - 1, textScaleIndex + direction));
        savePreference('site-text-scale-index', String(textScaleIndex));
        applyTextScale();
    });
});

if (contrastToggle) {
    const applyContrast = (enabled) => {
        root.dataset.contrast = enabled ? 'high' : 'normal';
        contrastToggle.setAttribute('aria-pressed', String(enabled));
    };

    applyContrast(readPreference('site-high-contrast') === 'true');
    contrastToggle.addEventListener('click', () => {
        const enabled = root.dataset.contrast !== 'high';
        savePreference('site-high-contrast', String(enabled));
        applyContrast(enabled);
    });
}

const slider = document.querySelector('[data-slider]');

if (slider) {
    const slides = Array.from(slider.querySelectorAll('[data-slide]'));
    const dots = Array.from(slider.querySelectorAll('[data-slide-to]'));
    const previous = slider.querySelector('[data-slide-prev]');
    const next = slider.querySelector('[data-slide-next]');
    const pauseToggle = slider.querySelector('[data-slide-toggle]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let activeIndex = slides.findIndex((slide) => slide.classList.contains('is-active'));
    let timer;
    let paused = false;

    const showSlide = (index) => {
        activeIndex = (index + slides.length) % slides.length;

        slides.forEach((slide, slideIndex) => {
            const isActive = slideIndex === activeIndex;

            slide.classList.toggle('is-active', isActive);
            slide.setAttribute('aria-hidden', String(!isActive));
            slide.inert = !isActive;
        });

        dots.forEach((dot, dotIndex) => {
            const isActive = dotIndex === activeIndex;

            dot.classList.toggle('is-active', isActive);
            dot.setAttribute('aria-current', String(isActive));
        });
    };

    const stopTimer = () => {
        window.clearInterval(timer);
        timer = undefined;
    };

    const startTimer = () => {
        stopTimer();

        if (!paused && !reducedMotion.matches && slides.length > 1 && !slider.matches(':hover') && !slider.contains(document.activeElement) && !document.hidden) {
            timer = window.setInterval(() => showSlide(activeIndex + 1), 6500);
        }
    };

    const showManually = (index) => {
        showSlide(index);
        startTimer();
    };

    previous?.addEventListener('click', () => showManually(activeIndex - 1));
    next?.addEventListener('click', () => showManually(activeIndex + 1));

    dots.forEach((dot) => {
        dot.addEventListener('click', () => {
            showManually(Number(dot.dataset.slideTo));
        });
    });

    pauseToggle?.addEventListener('click', () => {
        paused = !paused;
        pauseToggle.textContent = paused ? pauseToggle.dataset.playLabel : pauseToggle.dataset.pauseLabel;
        pauseToggle.setAttribute('aria-label', paused ? pauseToggle.dataset.playAriaLabel : pauseToggle.dataset.pauseAriaLabel);
        startTimer();
    });

    slider.addEventListener('mouseenter', stopTimer);
    slider.addEventListener('mouseleave', startTimer);
    slider.addEventListener('focusin', stopTimer);
    slider.addEventListener('focusout', (event) => {
        if (!slider.contains(event.relatedTarget)) {
            startTimer();
        }
    });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopTimer();
        } else {
            startTimer();
        }
    });
    reducedMotion.addEventListener('change', (event) => {
        if (event.matches) {
            stopTimer();
        } else {
            startTimer();
        }
    });

    if (activeIndex === -1 && slides.length > 0) {
        showSlide(0);
    } else {
        showSlide(activeIndex);
    }

    startTimer();
}

const backToTop = document.querySelector('[data-back-to-top]');

if (backToTop) {
    let updateScheduled = false;

    const updateVisibility = () => {
        backToTop.hidden = window.scrollY < 360;
        backToTop.classList.toggle('is-visible', !backToTop.hidden);
        updateScheduled = false;
    };

    window.addEventListener('scroll', () => {
        if (!updateScheduled) {
            updateScheduled = true;
            window.requestAnimationFrame(updateVisibility);
        }
    }, { passive: true });

    backToTop.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
    });

    updateVisibility();
}

document.querySelectorAll('[data-location-fields]').forEach((fields) => {
    const countrySelect = fields.querySelector('[data-country-select]');
    const stateSelect = fields.querySelector('[data-state-select]');
    const districtSelect = fields.querySelector('[data-district-select]');
    const stateSelectLabel = fields.querySelector('[data-state-select-label]');
    const stateManualLabel = fields.querySelector('[data-state-manual-label]');
    const districtSelectLabel = fields.querySelector('[data-district-select-label]');
    const districtManualLabel = fields.querySelector('[data-district-manual-label]');
    const stateManual = fields.querySelector('[data-state-manual]');
    const districtManual = fields.querySelector('[data-district-manual]');
    const status = fields.querySelector('[data-location-status]');
    if (districtSelect && districtSelect.disabled && districtSelect.options[0]) {
        districtSelect.options[0].textContent = 'Select a state first / पहले राज्य चुनें';
    }
    const selected = {
        country: fields.dataset.selectedCountry,
        state: fields.dataset.selectedState,
        district: fields.dataset.selectedDistrict,
    };
    let stateRequest = 0;
    let districtRequest = 0;

    const setStatus = (message) => {
        status.textContent = message;
    };

    const options = (select, items, placeholder, selectedValue = '') => {
        select.replaceChildren(new Option(placeholder, ''));
        items.forEach((item) => {
            const option = new Option(item.name, String(item.id));
            option.selected = String(item.id) === String(selectedValue);
            select.add(option);
        });
        select.disabled = false;
        select.required = true;
    };

    const fetchItems = async (url) => {
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!response.ok) {
            throw new Error('Location data could not be loaded.');
        }
        const items = await response.json();
        if (!Array.isArray(items)) {
            throw new Error('Location data could not be loaded.');
        }
        return items;
    };

    const showManualState = () => {
        stateSelectLabel.hidden = true;
        stateSelect.disabled = true;
        stateSelect.required = false;
        stateManualLabel.hidden = false;
        stateManual.disabled = false;
        stateManual.required = true;
        districtSelectLabel.hidden = true;
        districtSelectLabel.classList.add('district-manual-mode');
        districtSelect.disabled = true;
        districtSelect.required = false;
        districtManualLabel.hidden = false;
        districtManual.disabled = false;
        districtManual.required = true;
    };

    const showManualDistrict = () => {
        districtSelectLabel.hidden = true;
        districtSelectLabel.classList.add('district-manual-mode');
        districtSelect.disabled = true;
        districtSelect.required = false;
        districtManualLabel.hidden = false;
        districtManual.disabled = false;
        districtManual.required = true;
    };

    const loadDistricts = async (stateId, selectedDistrict = '') => {
        const requestId = ++districtRequest;
        districtSelect.disabled = true;
        districtSelectLabel.hidden = true;
        districtManualLabel.hidden = true;
        districtManual.disabled = true;
        districtManual.required = false;

        try {
            const url = fields.dataset.districtsUrlTemplate.replace('__STATE__', encodeURIComponent(stateId));
            const items = await fetchItems(url);
            if (requestId !== districtRequest) return;
            if (items.length === 0) {
                showManualDistrict();
                setStatus('No district list is available for this region. Enter your district or local area.');
                return;
            }

            options(districtSelect, items, 'Select a district', selectedDistrict);
            districtSelectLabel.hidden = false;
            districtSelectLabel.classList.remove('district-manual-mode');
            setStatus('Select your district.');
            fields.dispatchEvent(new CustomEvent('location:changed', { detail: { stateId: stateSelect.value || '', districtId: districtSelect.value || '' } }));
        } catch {
            if (requestId !== districtRequest) return;
            districtSelect.disabled = true;
            setStatus('District options could not be loaded. Please refresh and try again.');
        }
    };

    const loadStates = async (countryId, selectedState = '', selectedDistrict = '') => {
        const requestId = ++stateRequest;
        ++districtRequest;
        stateSelect.disabled = true;
        stateSelectLabel.hidden = true;
        stateManualLabel.hidden = true;
        stateManual.disabled = true;
        districtSelectLabel.hidden = true;
        districtSelect.disabled = true;
        districtManualLabel.hidden = true;
        districtManual.disabled = true;
        stateManual.required = false;
        districtManual.required = false;

        try {
            const url = fields.dataset.statesUrlTemplate.replace('__COUNTRY__', encodeURIComponent(countryId));
            const items = await fetchItems(url);
            if (requestId !== stateRequest) return;
            if (items.length === 0) {
                showManualState();
                setStatus('No state list is available for this country. Enter your state and district.');
                return;
            }

            options(stateSelect, items, 'Select a state / region', selectedState);
            stateSelectLabel.hidden = false;
            if (selectedState && stateSelect.value !== selectedState) {
                setStatus('The saved state is no longer available. Select a state / region.');
                return;
            }
            if (stateSelect.value) {
                await loadDistricts(stateSelect.value, selectedDistrict);
            } else {
                setStatus('Select your state or region.');
            }
        } catch {
            if (requestId !== stateRequest) return;
            stateSelect.disabled = true;
            setStatus('State options could not be loaded. Please refresh and try again.');
        }
    };

    countrySelect.addEventListener('change', () => {
        selected.state = '';
        selected.district = '';
        stateManual.value = '';
        districtManual.value = '';
        loadStates(countrySelect.value);
    });

    stateSelect.addEventListener('change', () => {
        selected.district = '';
        districtManual.value = '';
        if (stateSelect.value) {
            loadDistricts(stateSelect.value);
        } else {
            districtSelectLabel.hidden = true;
            districtSelect.disabled = true;
            districtManualLabel.hidden = true;
            districtManual.disabled = true;
            setStatus('Select your state or region.');
        }
        fields.dispatchEvent(new CustomEvent('location:changed', { detail: { stateId: stateSelect.value || '', districtId: districtSelect.value || '' } }));
    });

    const initialize = async () => {
        try {
            const countries = await fetchItems(fields.dataset.countriesUrl);
            options(countrySelect, countries, 'Select a country', selected.country);
            if (selected.country && countrySelect.value !== selected.country) {
                countrySelect.disabled = true;
                setStatus('The saved country is unavailable. Please contact support.');
                return;
            }
            if (countrySelect.value) {
                await loadStates(countrySelect.value, selected.state, selected.district);
            } else {
                setStatus('Select your country.');
            }
        } catch {
            countrySelect.disabled = true;
            setStatus('Country options could not be loaded. Please refresh and try again.');
        }
    };

    initialize();
});

document.querySelectorAll('[data-managed-district]').forEach((districtSelect) => {
    const stateId = districtSelect.dataset.stateId;
    const currentDistrict = districtSelect.dataset.currentDistrict || '';
    const roleSelect = districtSelect.form?.querySelector(`[data-district-target="${districtSelect.id}"]`);

    const syncRequired = () => {
        const requiresDistrict = roleSelect?.selectedOptions[0]?.dataset.requiresDistrict === '1';
        districtSelect.required = requiresDistrict;
    };

    roleSelect?.addEventListener('change', syncRequired);
    syncRequired();

    if (!stateId) return;

    const url = districtSelect.dataset.districtsUrlTemplate.replace('__STATE__', encodeURIComponent(stateId));
    fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then((response) => response.ok ? response.json() : Promise.reject(new Error('Districts unavailable')))
        .then((items) => {
            if (!Array.isArray(items) || !items.length) return;
            districtSelect.replaceChildren(new Option('Select district', ''));
            items.forEach((item) => districtSelect.add(new Option(item.name, item.name)));
            const matchingDistrict = items.find((item) => String(item.name).trim().toLowerCase() === currentDistrict.trim().toLowerCase());
            districtSelect.value = matchingDistrict ? matchingDistrict.name : currentDistrict;
            if (currentDistrict && !matchingDistrict) {
                districtSelect.add(new Option(currentDistrict, currentDistrict, true, true));
            }
            syncRequired();
        })
        .catch(() => {
            // Keep the saved district visible if the location service is unavailable.
        });
});

document.querySelectorAll('[data-rich-editor]').forEach((editor) => {
    const toolbar = editor.querySelector('[data-rich-editor-toolbar]');
    const surface = editor.querySelector('[data-rich-editor-surface]');
    const source = editor.querySelector('[data-rich-editor-source]');
    const form = source?.form;

    if (!toolbar || !surface || !source || !form) return;

    surface.innerHTML = source.value;
    surface.hidden = false;
    source.hidden = true;
    source.required = false;
    toolbar.hidden = false;

    toolbar.addEventListener('mousedown', (event) => {
        if (event.target instanceof Element && event.target.closest('button')) {
            event.preventDefault();
        }
    });

    toolbar.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;

        const button = event.target.closest('button[data-rich-command]');
        if (!button) return;

        const command = button.dataset.richCommand;
        if (command === 'createLink') {
            if (!window.getSelection()?.toString()) {
                surface.focus();
                return;
            }

            const href = window.prompt(button.title);
            if (href) {
                document.execCommand(command, false, href);
            }
        } else {
            document.execCommand(command, false, button.dataset.richValue || null);
        }

        surface.focus();
    });

    surface.addEventListener('input', () => {
        surface.removeAttribute('aria-invalid');
    });

    form.addEventListener('submit', (event) => {
        if (!surface.innerText.trim()) {
            event.preventDefault();
            surface.setAttribute('aria-invalid', 'true');
            surface.focus();
            return;
        }

        source.value = surface.innerHTML;
    });
});

// Keep account navigation accessible while preserving native details behavior.
document.querySelectorAll('details.account-menu').forEach((menu) => {
    const summary = menu.querySelector('summary');

    menu.addEventListener('toggle', () => {
        menu.classList.toggle('is-open', menu.open);
    });

    summary?.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        menu.removeAttribute('open');
        summary.focus();
    });

    menu.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !menu.open) return;
        menu.removeAttribute('open');
        summary?.focus();
    });

    document.addEventListener('click', (event) => {
        if (menu.open && !menu.contains(event.target)) menu.removeAttribute('open');
    });
});

const feedbackModal = document.querySelector('[data-feedback-modal]');
const feedbackOpen = document.querySelector('[data-feedback-open]');
const feedbackClose = feedbackModal?.querySelectorAll('[data-feedback-close]') || [];
const setFeedbackModal = (open) => {
    if (!feedbackModal) return;
    feedbackModal.hidden = !open;
    document.body.classList.toggle('feedback-modal-open', open);
    if (open) feedbackModal.querySelector('input')?.focus();
};
feedbackOpen?.addEventListener('click', () => setFeedbackModal(true));
feedbackClose.forEach((element) => element.addEventListener('click', () => setFeedbackModal(false)));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && feedbackModal && !feedbackModal.hidden) setFeedbackModal(false);
});

// Validate contact and feedback fields before the form is submitted.
document.querySelectorAll('form').forEach((form) => {
    const fields = [...form.querySelectorAll('input[name="name"], input[name="email"], input[name="phone"], input[name="subject"], textarea[name="message"]')];
    if (!fields.length) return;

    const getError = (field) => {
        const parent = field.closest('label, .heritage-form-row');
        let error = parent?.querySelector('.field-error, .client-field-error');
        if (!error) {
            error = document.createElement('small');
            error.className = 'client-field-error';
            error.hidden = true;
            parent?.append(error);
        }
        return error;
    };

    const setError = (field, message) => {
        const error = getError(field);
        error.textContent = message;
        error.hidden = !message;
        error.style.display = message ? 'block' : 'none';
        field.setAttribute('aria-invalid', message ? 'true' : 'false');
        field.setCustomValidity(message);
        return !message;
    };

    const validateField = (field) => {
        const value = field.value.trim();
        if (!value) return setError(field, field.required ? 'This field is required.' : '');

        if (field.name === 'name' && !/^[A-Za-z]+(?:[ '\-][A-Za-z]+)*$/.test(value)) {
            return setError(field, 'Name must contain alphabetic characters and spaces only.');
        }
        if (field.name === 'name' && value.length > 20) return setError(field, 'Name must be 20 characters or fewer.');
        if (field.name === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return setError(field, 'Enter a valid email address.');
        if (field.name === 'phone' && !/^\d{10}$/.test(value)) return setError(field, 'Phone number must contain exactly 10 digits.');
        if (field.name === 'subject') {
            const containsLink = /(?:https?:\/\/|www\.|<\s*\/?(?:a|script|iframe|img|object|embed)\b)/iu.test(value);
            const validSubject = /^[\p{L}\p{N}\s.,!?"'()\-]+$/u.test(value);
            if (containsLink || !validSubject) return setError(field, 'Links, HTML, and special symbols are not allowed.');
        }
        if (field.name === 'message') {
            const containsLink = /(?:https?:\/\/|www\.|<\s*\/?(?:a|script|iframe|img|object|embed)\b)/iu.test(value);
            const validMessage = /^[\p{L}\p{N}\s.,!?"'()\-]+$/u.test(value);
            if (containsLink || !validMessage) return setError(field, 'Links, HTML, and special symbols are not allowed in the message.');
        }
        return setError(field, '');
    };

    fields.forEach((field) => {
        field.addEventListener('input', () => validateField(field));
        field.addEventListener('blur', () => validateField(field));
    });
    form.addEventListener('submit', (event) => {
        const valid = fields.map(validateField).every(Boolean);
        if (!valid) {
            event.preventDefault();
            fields.find((field) => field.getAttribute('aria-invalid') === 'true')?.focus();
        }
    });
});
