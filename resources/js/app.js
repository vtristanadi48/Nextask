import Alpine from 'alpinejs';

window.Alpine = Alpine;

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
