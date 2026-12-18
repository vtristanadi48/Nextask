import Alpine from 'alpinejs';
import tokenChat from './token-chat';
import grupChat from './grup-chat';

window.Alpine = Alpine;
Alpine.data('tokenChat', tokenChat);
Alpine.data('grupChat', grupChat);
Alpine.data('pinnedTaskCarousel', (totalSlides) => ({
    activeSlide: 0,
    totalSlides,
    isHovered: false,
    isFocused: false,
    autoplayTimer: null,

    init() {
        this.startAutoplay();
    },

    destroy() {
        this.stopAutoplay();
    },

    stopAutoplay() {
        if (this.autoplayTimer !== null) {
            window.clearInterval(this.autoplayTimer);
            this.autoplayTimer = null;
        }
    },

    startAutoplay() {
        this.stopAutoplay();

        if (
            this.totalSlides <= 1
            || this.isHovered
            || this.isFocused
            || document.hidden
            || window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            return;
        }

        this.autoplayTimer = window.setInterval(() => {
            if (!document.hidden) {
                this.next(false);
            }
        }, 5000);
    },

    prev(resetAutoplay = true) {
        this.activeSlide = (this.activeSlide - 1 + this.totalSlides) % this.totalSlides;

        if (resetAutoplay) {
            this.startAutoplay();
        }
    },

    next(resetAutoplay = true) {
        this.activeSlide = (this.activeSlide + 1) % this.totalSlides;

        if (resetAutoplay) {
            this.startAutoplay();
        }
    },

    goTo(index) {
        if (index >= 0 && index < this.totalSlides) {
            this.activeSlide = index;
            this.startAutoplay();
        }
    },
}));

document.addEventListener('DOMContentLoaded', () => {
    if (!window.__alpineStarted) {
        window.__alpineStarted = true;
        Alpine.start();
    }
});

const themePreferenceKey = 'nextask-theme';
const themeToggle = document.querySelector('[data-theme-toggle]');
let isDarkMode = document.documentElement.classList.contains('dark');

try {
    isDarkMode = window.localStorage.getItem(themePreferenceKey) === 'dark';
} catch (error) {
    console.error('Preferensi tema tidak dapat dibaca.', error);
}

const applyTheme = (isDark) => {
    document.documentElement.classList.toggle('dark', isDark);
    themeToggle?.setAttribute('aria-checked', String(isDark));
    document.querySelector('meta[name="theme-color"]')
        ?.setAttribute('content', isDark ? '#0b1220' : '#f5f8fc');
};

applyTheme(isDarkMode);

if (themeToggle instanceof HTMLButtonElement) {
    themeToggle.addEventListener('click', () => {
        isDarkMode = themeToggle.getAttribute('aria-checked') !== 'true';
        applyTheme(isDarkMode);

        try {
            window.localStorage.setItem(themePreferenceKey, isDarkMode ? 'dark' : 'light');
        } catch (error) {
            console.error('Preferensi tema tidak dapat disimpan.', error);
        }
    });
}

document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    if (!(toggle instanceof HTMLButtonElement)) {
        return;
    }

    toggle.addEventListener('click', () => {
        const passwordInput = toggle.closest('.login-password-wrap')?.querySelector('input');

        if (!(passwordInput instanceof HTMLInputElement)) {
            return;
        }

        const isPasswordVisible = passwordInput.type === 'text';

        passwordInput.type = isPasswordVisible ? 'password' : 'text';
        toggle.setAttribute('aria-pressed', String(!isPasswordVisible));
        toggle.setAttribute(
            'aria-label',
            isPasswordVisible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi',
        );
    });
});

const profilePhotoInput = document.querySelector('[data-profile-photo-input]');
const profilePhotoPreview = document.querySelector('[data-profile-photo-preview]');
const profilePhotoInitials = document.querySelector('[data-profile-photo-initials]');
const profilePhotoClientError = document.querySelector('[data-profile-photo-client-error]');
const profilePhotoEditor = document.querySelector('[data-profile-photo-editor]');
const profilePhotoViewport = document.querySelector('[data-profile-photo-viewport]');
const profilePhotoSource = document.querySelector('[data-profile-photo-source]');
const profilePhotoZoom = document.querySelector('[data-profile-photo-zoom]');
const profilePhotoZoomOut = document.querySelector('[data-profile-photo-zoom-out]');
const profilePhotoZoomIn = document.querySelector('[data-profile-photo-zoom-in]');
const profilePhotoClose = document.querySelector('[data-profile-photo-close]');
const profilePhotoConfirm = document.querySelector('[data-profile-photo-confirm]');
const profilePhotoCropError = document.querySelector('[data-profile-photo-crop-error]');

if (
    profilePhotoInput instanceof HTMLInputElement
    && profilePhotoPreview instanceof HTMLImageElement
    && profilePhotoInitials instanceof HTMLElement
    && profilePhotoClientError instanceof HTMLElement
    && profilePhotoEditor instanceof HTMLDialogElement
    && profilePhotoViewport instanceof HTMLElement
    && profilePhotoSource instanceof HTMLImageElement
    && profilePhotoZoom instanceof HTMLInputElement
    && profilePhotoZoomOut instanceof HTMLButtonElement
    && profilePhotoZoomIn instanceof HTMLButtonElement
    && profilePhotoClose instanceof HTMLButtonElement
    && profilePhotoConfirm instanceof HTMLButtonElement
    && profilePhotoCropError instanceof HTMLElement
) {
    let cropSourceUrl;
    let cropPreviewUrl;
    let confirmedPhotoFile;
    let cropConfirmed = false;
    let baseImageWidth = 0;
    let baseImageHeight = 0;
    let panX = 0;
    let panY = 0;
    let dragState;

    const showClientError = (message) => {
        profilePhotoClientError.textContent = message;
        profilePhotoClientError.hidden = false;
    };

    const clearCropError = () => {
        profilePhotoCropError.textContent = '';
        profilePhotoCropError.hidden = true;
    };

    const restoreConfirmedPhoto = () => {
        const transfer = new DataTransfer();

        if (confirmedPhotoFile) {
            transfer.items.add(confirmedPhotoFile);
        }

        profilePhotoInput.files = transfer.files;
    };

    const renderCropImage = () => {
        const viewportSize = profilePhotoViewport.clientWidth;
        const zoom = Number(profilePhotoZoom.value);
        const renderedWidth = baseImageWidth * zoom;
        const renderedHeight = baseImageHeight * zoom;
        const maxPanX = Math.max(0, (renderedWidth - viewportSize) / 2);
        const maxPanY = Math.max(0, (renderedHeight - viewportSize) / 2);

        panX = Math.max(-maxPanX, Math.min(maxPanX, panX));
        panY = Math.max(-maxPanY, Math.min(maxPanY, panY));
        profilePhotoSource.style.width = `${renderedWidth}px`;
        profilePhotoSource.style.height = `${renderedHeight}px`;
        profilePhotoSource.style.left = `${(viewportSize - renderedWidth) / 2 + panX}px`;
        profilePhotoSource.style.top = `${(viewportSize - renderedHeight) / 2 + panY}px`;
    };

    const initializeCropEditor = () => {
        const viewportSize = profilePhotoViewport.clientWidth;

        if (viewportSize === 0 || profilePhotoSource.naturalWidth === 0 || profilePhotoSource.naturalHeight === 0) {
            return false;
        }

        const fitScale = Math.max(
            viewportSize / profilePhotoSource.naturalWidth,
            viewportSize / profilePhotoSource.naturalHeight,
        );

        baseImageWidth = profilePhotoSource.naturalWidth * fitScale;
        baseImageHeight = profilePhotoSource.naturalHeight * fitScale;
        panX = 0;
        panY = 0;
        profilePhotoZoom.value = '1';
        renderCropImage();

        return true;
    };

    profilePhotoInput.addEventListener('change', () => {
        const file = profilePhotoInput.files?.[0];
        const supportedTypes = ['image/jpeg', 'image/png', 'image/webp'];

        profilePhotoClientError.hidden = true;

        if (!file) {
            return;
        }

        if (!supportedTypes.includes(file.type)) {
            restoreConfirmedPhoto();
            showClientError('Pilih foto berformat JPG, PNG, atau WebP.');

            return;
        }

        if (cropSourceUrl) {
            URL.revokeObjectURL(cropSourceUrl);
        }

        clearCropError();
        cropSourceUrl = URL.createObjectURL(file);
        profilePhotoSource.onload = () => {
            profilePhotoEditor.showModal();

            window.requestAnimationFrame(() => {
                if (!profilePhotoEditor.open) {
                    return;
                }

                if (!initializeCropEditor()) {
                    profilePhotoEditor.close();
                    showClientError('Foto tidak dapat diproses. Silakan pilih gambar lain.');
                }
            });
        };
        profilePhotoSource.onerror = () => {
            restoreConfirmedPhoto();
            showClientError('Foto tidak dapat dibuka. Silakan pilih gambar lain.');
        };
        profilePhotoSource.src = cropSourceUrl;
    });

    profilePhotoZoom.addEventListener('input', renderCropImage);

    profilePhotoZoomOut.addEventListener('click', () => {
        profilePhotoZoom.value = String(Math.max(1, Number(profilePhotoZoom.value) - 0.1));
        renderCropImage();
    });

    profilePhotoZoomIn.addEventListener('click', () => {
        profilePhotoZoom.value = String(Math.min(3, Number(profilePhotoZoom.value) + 0.1));
        renderCropImage();
    });

    profilePhotoViewport.addEventListener('pointerdown', (event) => {
        if (event.pointerType === 'mouse' && event.button !== 0) {
            return;
        }

        dragState = {
            pointerId: event.pointerId,
            startX: event.clientX,
            startY: event.clientY,
            panX,
            panY,
        };
        profilePhotoViewport.setPointerCapture(event.pointerId);
    });

    profilePhotoViewport.addEventListener('pointermove', (event) => {
        if (!dragState || dragState.pointerId !== event.pointerId) {
            return;
        }

        panX = dragState.panX + event.clientX - dragState.startX;
        panY = dragState.panY + event.clientY - dragState.startY;
        renderCropImage();
    });

    const stopDragging = (event) => {
        if (!dragState || dragState.pointerId !== event.pointerId) {
            return;
        }

        dragState = undefined;

        if (profilePhotoViewport.hasPointerCapture(event.pointerId)) {
            profilePhotoViewport.releasePointerCapture(event.pointerId);
        }
    };

    profilePhotoViewport.addEventListener('pointerup', stopDragging);
    profilePhotoViewport.addEventListener('pointercancel', stopDragging);

    profilePhotoClose.addEventListener('click', () => {
        profilePhotoEditor.close();
    });

    profilePhotoEditor.addEventListener('click', (event) => {
        if (event.target === profilePhotoEditor) {
            profilePhotoEditor.close();
        }
    });

    profilePhotoEditor.addEventListener('close', () => {
        if (!cropConfirmed) {
            restoreConfirmedPhoto();
        }

        cropConfirmed = false;

        if (cropSourceUrl) {
            URL.revokeObjectURL(cropSourceUrl);
            cropSourceUrl = undefined;
        }
    });

    profilePhotoConfirm.addEventListener('click', () => {
        clearCropError();

        const viewportSize = profilePhotoViewport.clientWidth;
        const zoom = Number(profilePhotoZoom.value);
        const renderedWidth = baseImageWidth * zoom;
        const renderedHeight = baseImageHeight * zoom;
        const imageLeft = (viewportSize - renderedWidth) / 2 + panX;
        const imageTop = (viewportSize - renderedHeight) / 2 + panY;
        const sourceX = (-imageLeft / renderedWidth) * profilePhotoSource.naturalWidth;
        const sourceY = (-imageTop / renderedHeight) * profilePhotoSource.naturalHeight;
        const sourceWidth = (viewportSize / renderedWidth) * profilePhotoSource.naturalWidth;
        const sourceHeight = (viewportSize / renderedHeight) * profilePhotoSource.naturalHeight;
        const outputSize = 512;
        const canvas = document.createElement('canvas');

        canvas.width = outputSize;
        canvas.height = outputSize;

        const context = canvas.getContext('2d');

        if (!context) {
            profilePhotoCropError.textContent = 'Foto tidak dapat diproses di browser ini.';
            profilePhotoCropError.hidden = false;

            return;
        }

        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';
        context.drawImage(
            profilePhotoSource,
            sourceX,
            sourceY,
            sourceWidth,
            sourceHeight,
            0,
            0,
            outputSize,
            outputSize,
        );
        profilePhotoConfirm.disabled = true;

        canvas.toBlob((blob) => {
            profilePhotoConfirm.disabled = false;

            if (!blob) {
                profilePhotoCropError.textContent = 'Foto gagal dipotong. Silakan coba lagi.';
                profilePhotoCropError.hidden = false;

                return;
            }

            confirmedPhotoFile = new File([blob], 'profile-photo.png', {
                type: 'image/png',
                lastModified: Date.now(),
            });
            restoreConfirmedPhoto();

            if (cropPreviewUrl) {
                URL.revokeObjectURL(cropPreviewUrl);
            }

            cropPreviewUrl = URL.createObjectURL(confirmedPhotoFile);
            profilePhotoPreview.src = cropPreviewUrl;
            profilePhotoPreview.hidden = false;
            profilePhotoInitials.hidden = true;
            cropConfirmed = true;
            profilePhotoEditor.close();
            profilePhotoInput.form?.requestSubmit();
        }, 'image/png');
    });
}

const dashboardShell = document.querySelector('[data-dashboard-shell]');

if (dashboardShell instanceof HTMLElement) {
    const sidebarToggle = dashboardShell.querySelector('[data-sidebar-toggle]');
    const sidebarClose = dashboardShell.querySelector('[data-sidebar-close]');
    const sidebar = dashboardShell.querySelector('#dashboard-sidebar');
    const mobileSidebar = window.matchMedia('(max-width: 900px)');

    if (
        sidebarToggle instanceof HTMLButtonElement
        && sidebarClose instanceof HTMLButtonElement
        && sidebar instanceof HTMLElement
    ) {
        const setSidebarOpen = (isOpen) => {
            dashboardShell.dataset.sidebarOpen = String(isOpen);
            sidebarToggle.setAttribute('aria-expanded', String(isOpen));
            sidebarToggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
            sidebar.inert = mobileSidebar.matches && !isOpen;
        };

        setSidebarOpen(false);

        sidebarToggle.addEventListener('click', () => {
            setSidebarOpen(dashboardShell.dataset.sidebarOpen !== 'true');
        });

        sidebarClose.addEventListener('click', () => {
            setSidebarOpen(false);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                setSidebarOpen(false);
            }
        });

        mobileSidebar.addEventListener('change', () => setSidebarOpen(false));
    }
}

const featureToast = document.querySelector('[data-feature-toast]');
let featureToastTimeout;

document.addEventListener('click', (event) => {
    const clickedElement = event.target instanceof Element ? event.target : null;
    const noticeLink = clickedElement?.closest('[data-feature-notice]');

    if (!(noticeLink instanceof HTMLAnchorElement)) {
        return;
    }

    event.preventDefault();

    if (!(featureToast instanceof HTMLElement)) {
        return;
    }

    featureToast.textContent = noticeLink.dataset.featureNotice || 'Segera hadir';
    featureToast.hidden = false;
    window.clearTimeout(featureToastTimeout);
    featureToastTimeout = window.setTimeout(() => {
        featureToast.hidden = true;
    }, 2800);
});

const dashboardDropdowns = Array.from(document.querySelectorAll('[data-dashboard-dropdown]'))
    .map((dropdown) => ({
        dropdown,
        toggle: dropdown.querySelector('[data-navbar-dropdown-toggle]'),
        panel: dropdown.querySelector('[data-navbar-dropdown-panel]'),
    }))
    .filter(({ toggle, panel }) => (
        toggle instanceof HTMLButtonElement && panel instanceof HTMLElement
    ));

if (dashboardDropdowns.length > 0) {
    const setDropdownOpen = ({ toggle, panel }, isOpen) => {
        toggle.setAttribute('aria-expanded', String(isOpen));
        panel.hidden = !isOpen;
    };

    const closeDashboardDropdowns = (except = null) => {
        dashboardDropdowns.forEach((dropdown) => {
            if (dropdown !== except) {
                setDropdownOpen(dropdown, false);
            }
        });
    };

    dashboardDropdowns.forEach((dropdown) => {
        dropdown.toggle.addEventListener('click', () => {
            const shouldOpen = dropdown.toggle.getAttribute('aria-expanded') !== 'true';

            closeDashboardDropdowns();
            setDropdownOpen(dropdown, shouldOpen);
        });
    });

    document.addEventListener('click', (event) => {
        const clickedElement = event.target instanceof Element ? event.target : null;

        if (!clickedElement?.closest('[data-dashboard-dropdown]')) {
            closeDashboardDropdowns();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        const openDropdown = dashboardDropdowns.find(
            ({ toggle }) => toggle.getAttribute('aria-expanded') === 'true',
        );

        closeDashboardDropdowns();
        openDropdown?.toggle.focus();
    });
}

document.querySelectorAll('[data-disable-on-submit]').forEach((form) => {
    form.addEventListener('submit', () => {
        const submitButton = form.querySelector('button[type="submit"]');

        if (submitButton instanceof HTMLButtonElement) {
            submitButton.disabled = true;
            submitButton.textContent = 'Memverifikasi...';
        }
    });
});

const examForm = document.querySelector('[data-exam-form]');

if (examForm instanceof HTMLFormElement) {
    const timer = document.querySelector('[data-exam-timer]');
    const saveStatus = document.querySelector('[data-exam-save-status]');
    const tabWarning = document.querySelector('[data-exam-tab-warning]');
    const deadline = Number(examForm.dataset.deadline) * 1000;
    let saveTimeout;
    let savePromise;
    let saveAgain = false;
    let autoSubmissionPending = false;
    let submitting = false;
    const questionPanels = Array.from(examForm.querySelectorAll('[data-question-panel]'));
    const questionNumbers = Array.from(examForm.querySelectorAll('[data-question-number]'));
    let activeQuestionIndex = 0;

    const setSaveStatus = (message, isError = false) => {
        if (!(saveStatus instanceof HTMLElement)) {
            return;
        }

        saveStatus.textContent = message;
        saveStatus.classList.toggle('text-rose-700', isError);
        saveStatus.classList.toggle('dark:text-rose-300', isError);
    };

    const updateQuestionStates = () => {
        questionNumbers.forEach((link) => {
            const questionId = link.dataset.questionNumber;
            const answers = examForm.querySelectorAll(`[data-exam-answer="${questionId}"]`);
            const hasAnswer = Array.from(answers).some((answer) => {
                if (answer instanceof HTMLInputElement && answer.type === 'checkbox') {
                    return answer.checked;
                }

                if (answer instanceof HTMLInputElement && answer.type === 'radio') {
                    return answer.checked;
                }

                return answer instanceof HTMLInputElement || answer instanceof HTMLTextAreaElement
                    ? answer.value.trim() !== ''
                    : false;
            });

            const uncertain = examForm.querySelector(`[data-exam-uncertain-value="${questionId}"]`)?.value === '1';
            const isCurrent = link.getAttribute('aria-current') === 'step';
            link.classList.toggle('border-blue-700', hasAnswer && !uncertain);
            link.classList.toggle('bg-blue-700', hasAnswer && !uncertain);
            link.classList.toggle('text-white', (hasAnswer && !uncertain) || uncertain);
            link.classList.toggle('dark:border-blue-500', hasAnswer && !uncertain);
            link.classList.toggle('dark:bg-blue-700', hasAnswer && !uncertain);
            link.classList.toggle('border-amber-500', uncertain);
            link.classList.toggle('bg-amber-500', uncertain);
            link.classList.toggle('dark:border-amber-400', uncertain);
            link.classList.toggle('dark:bg-amber-600', uncertain);
            link.classList.toggle('ring-2', isCurrent);
            link.classList.toggle('ring-blue-300', isCurrent);
            link.classList.toggle('border-slate-200', !hasAnswer && !uncertain);
            link.classList.toggle('bg-white', !hasAnswer && !uncertain);
            link.classList.toggle('text-slate-600', !hasAnswer && !uncertain);
            link.classList.toggle('dark:border-slate-700', !hasAnswer && !uncertain);
            link.classList.toggle('dark:bg-slate-950', !hasAnswer && !uncertain);
            link.classList.toggle('dark:text-slate-300', !hasAnswer && !uncertain);
        });
    };

    const showQuestion = (index) => {
        activeQuestionIndex = Math.max(0, Math.min(index, questionPanels.length - 1));

        questionPanels.forEach((panel, panelIndex) => {
            panel.hidden = panelIndex !== activeQuestionIndex;
        });
        questionNumbers.forEach((button, buttonIndex) => {
            button.setAttribute('aria-current', buttonIndex === activeQuestionIndex ? 'step' : 'false');
        });

        const activePanel = questionPanels[activeQuestionIndex];
        activePanel?.querySelector('[data-question-previous]')?.toggleAttribute('disabled', activeQuestionIndex === 0);
        activePanel?.querySelector('[data-question-next]')?.toggleAttribute('disabled', activeQuestionIndex === questionPanels.length - 1);
        updateQuestionStates();
    };

    const saveAnswers = async () => {
        if (submitting) {
            return;
        }

        if (savePromise) {
            saveAgain = true;
            await savePromise;

            return;
        }

        savePromise = (async () => {
            do {
                saveAgain = false;

                try {
                    const response = await fetch(examForm.dataset.autosaveUrl, {
                        method: 'PATCH',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(examForm),
                    });
                    const result = await response.json();

                    if (!response.ok) {
                        setSaveStatus(result.message || 'Jawaban belum tersimpan. Periksa koneksi lalu coba kembali.', true);
                    } else {
                        setSaveStatus('Jawaban tersimpan.');
                    }
                } catch (error) {
                    setSaveStatus('Jawaban belum tersimpan karena koneksi bermasalah. Coba kembali.', true);
                    console.error('Autosave ujian gagal.', error);
                }
            } while (saveAgain && !submitting);
        })();

        try {
            await savePromise;
        } finally {
            savePromise = undefined;
        }
    };

    const scheduleSave = () => {
        window.clearTimeout(saveTimeout);
        setSaveStatus('Menyimpan jawaban...');
        saveTimeout = window.setTimeout(saveAnswers, 500);
    };

    const submitAutomatically = async () => {
        if (submitting || autoSubmissionPending) {
            return;
        }

        autoSubmissionPending = true;
        window.clearTimeout(saveTimeout);
        setSaveStatus('Mengirim jawaban ujian...');

        await saveAnswers();

        if (submitting) {
            return;
        }

        submitting = true;
        examForm.requestSubmit();
    };

    const updateTimer = () => {
        if (!(timer instanceof HTMLElement)) {
            return;
        }

        const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        const minutes = Math.floor(remaining / 60).toString().padStart(2, '0');
        const seconds = (remaining % 60).toString().padStart(2, '0');

        timer.textContent = `${minutes}:${seconds}`;
        timer.classList.toggle('text-rose-700', remaining <= 60);
        timer.classList.toggle('dark:text-rose-300', remaining <= 60);

        if (remaining === 0) {
            submitAutomatically();
        }
    };

    examForm.addEventListener('input', (event) => {
        if (event.target instanceof HTMLInputElement || event.target instanceof HTMLTextAreaElement) {
            updateQuestionStates();
            scheduleSave();
        }
    });

    examForm.addEventListener('change', (event) => {
        if (event.target instanceof HTMLInputElement || event.target instanceof HTMLTextAreaElement) {
            updateQuestionStates();
            scheduleSave();
        }
    });

    examForm.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        const questionNumber = target?.closest('[data-question-number]');

        if (questionNumber instanceof HTMLButtonElement) {
            showQuestion(questionNumbers.indexOf(questionNumber));

            return;
        }

        const panel = target?.closest('[data-question-panel]');
        if (!panel) {
            return;
        }

        if (target?.closest('[data-question-previous]')) {
            showQuestion(activeQuestionIndex - 1);
        } else if (target?.closest('[data-question-next]')) {
            showQuestion(activeQuestionIndex + 1);
        } else {
            const uncertaintyButton = target?.closest('[data-exam-uncertain]');
            if (!(uncertaintyButton instanceof HTMLButtonElement)) {
                return;
            }

            const questionId = uncertaintyButton.dataset.examUncertain;
            const uncertaintyValue = examForm.querySelector(`[data-exam-uncertain-value="${questionId}"]`);
            if (!(uncertaintyValue instanceof HTMLInputElement)) {
                return;
            }

            const isUncertain = uncertaintyValue.value !== '1';
            uncertaintyValue.value = isUncertain ? '1' : '0';
            uncertaintyButton.setAttribute('aria-pressed', isUncertain ? 'true' : 'false');
            uncertaintyButton.textContent = isUncertain ? 'Ragu-ragu ✓' : 'Tandai ragu-ragu';
            updateQuestionStates();
            scheduleSave();
        }
    });

    examForm.addEventListener('submit', () => {
        submitting = true;
        window.clearTimeout(saveTimeout);
        setSaveStatus('Mengirim jawaban ujian...');
    });

    document.addEventListener('visibilitychange', async () => {
        if (!document.hidden || !examForm.dataset.tabSwitchUrl || submitting) {
            return;
        }

        await saveAnswers();

        const csrfToken = examForm.querySelector('input[name="_token"]');
        if (!(csrfToken instanceof HTMLInputElement)) {
            setSaveStatus('Token keamanan tidak ditemukan. Muat ulang halaman sebelum melanjutkan.', true);

            return;
        }

        try {
            const response = await fetch(examForm.dataset.tabSwitchUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                },
                body: new URLSearchParams({ _token: csrfToken.value }),
            });
            const result = await response.json();

            if (!response.ok) {
                setSaveStatus(result.message || 'Perpindahan tab gagal dicatat.', true);

                return;
            }

            if (tabWarning instanceof HTMLElement) {
                tabWarning.hidden = false;
            }

            if (result.auto_submit) {
                submitting = true;
                setSaveStatus('Ujian dikumpulkan otomatis karena batas perpindahan tab terlampaui.');
                window.location.assign(result.result_url);
            }
        } catch (error) {
            setSaveStatus('Perpindahan tab tidak dapat dicatat karena koneksi bermasalah.', true);
            console.error('Pencatatan perpindahan tab ujian gagal.', error);
        }
    });

    showQuestion(0);
    updateTimer();
    window.setInterval(updateTimer, 1000);

}
