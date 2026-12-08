<div class="dashboard-navbar-dropdown" data-dashboard-dropdown>
    <button
        class="dashboard-navbar-action"
        id="dashboard-settings-toggle"
        type="button"
        data-navbar-dropdown-toggle
        aria-controls="dashboard-settings-panel"
        aria-expanded="false"
        aria-label="Pengaturan"
        title="Pengaturan"
    >
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M12 8.75a3.25 3.25 0 1 0 0 6.5 3.25 3.25 0 0 0 0-6.5Z"/>
            <path d="m19.4 15 .1.1a1.8 1.8 0 1 1-2.55 2.55l-.1-.1a1.8 1.8 0 0 0-3.06 1.27v.28a1.8 1.8 0 1 1-3.6 0v-.15a1.8 1.8 0 0 0-3.06-1.27l-.1.1a1.8 1.8 0 1 1-2.55-2.55l.1-.1a1.8 1.8 0 0 0-1.27-3.06h-.28a1.8 1.8 0 1 1 0-3.6h.15a1.8 1.8 0 0 0 1.27-3.06l-.1-.1A1.8 1.8 0 1 1 6.9 2.63l.1.1a1.8 1.8 0 0 0 3.06-1.27v-.28a1.8 1.8 0 1 1 3.6 0v.15a1.8 1.8 0 0 0 3.06 1.27l.1-.1a1.8 1.8 0 1 1 2.55 2.55l-.1.1a1.8 1.8 0 0 0 1.27 3.06h.28a1.8 1.8 0 1 1 0 3.6h-.15A1.8 1.8 0 0 0 19.4 15Z"/>
        </svg>
    </button>

    <section
        class="dashboard-navbar-dropdown-panel dashboard-navbar-settings-panel"
        id="dashboard-settings-panel"
        data-navbar-dropdown-panel
        aria-labelledby="dashboard-settings-heading"
        hidden
    >
        <h2 class="dashboard-navbar-dropdown-title" id="dashboard-settings-heading">Pengaturan</h2>
        <div class="dashboard-navbar-settings-list">
            <button class="dashboard-navbar-settings-item" type="button" disabled>
                <span>Pengaturan Profil</span>
                <small>Belum tersedia</small>
            </button>
            <a class="dashboard-navbar-settings-item" href="{{ route('account.settings') }}">
                <span>Pengaturan Akun</span>
                <small>Profil dan keamanan</small>
            </a>
            <button class="dashboard-navbar-settings-item" type="button" disabled>
                <span>Pengaturan Preferensi</span>
                <small>Belum tersedia</small>
            </button>
            <button
                class="dashboard-navbar-settings-item dashboard-theme-toggle"
                type="button"
                role="switch"
                aria-label="Mode Gelap"
                aria-checked="false"
                data-theme-toggle
            >
                <span>Mode Gelap</span>
                <span class="dashboard-theme-switch" aria-hidden="true">
                    <span class="dashboard-theme-switch-thumb"></span>
                </span>
            </button>
        </div>
    </section>
</div>
