<div class="dashboard-navbar-dropdown" data-dashboard-dropdown>
    <button
        class="dashboard-navbar-action"
        id="dashboard-notification-toggle"
        type="button"
        data-navbar-dropdown-toggle
        aria-controls="dashboard-notification-panel"
        aria-expanded="false"
        aria-label="Notifikasi sistem"
        title="Notifikasi sistem"
    >
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M18 9a6 6 0 0 0-12 0c0 7-2.5 7-2.5 9h17C20.5 16 18 16 18 9Zm-8.25 12h4.5"/>
            <path d="M12 3V2"/>
        </svg>
        @if ($dashboardUnreadNotificationCount > 0)
            <span class="dashboard-navbar-badge" aria-label="{{ $dashboardUnreadNotificationCount }} notifikasi belum dibaca">
                {{ $dashboardUnreadNotificationCount > 99 ? '99+' : $dashboardUnreadNotificationCount }}
            </span>
        @endif
    </button>

    <section
        class="dashboard-navbar-dropdown-panel"
        id="dashboard-notification-panel"
        data-navbar-dropdown-panel
        aria-labelledby="dashboard-notification-heading"
        hidden
    >
        <div class="dashboard-navbar-dropdown-heading">
            <h2 class="dashboard-navbar-dropdown-title" id="dashboard-notification-heading">Notifikasi sistem</h2>
            @if ($dashboardUnreadNotificationCount > 0)
                <form method="POST" action="{{ route('dashboard.notifications.read') }}">
                    @csrf
                    <button class="dashboard-navbar-read-all" type="submit">Tandai semua dibaca</button>
                </form>
            @endif
        </div>
        @if ($dashboardNotifications === [])
            <p class="dashboard-navbar-empty">Tidak ada notifikasi untuk akun Anda.</p>
        @else
            <div class="dashboard-navbar-items">
                @foreach ($dashboardNotifications as $notification)
                    <a class="dashboard-navbar-item {{ $notification['unread'] ? 'is-unread' : '' }}" href="{{ $notification['url'] }}">
                        <span class="dashboard-navbar-item-copy">
                            <span class="dashboard-navbar-item-title">{{ $notification['title'] }}</span>
                            <span class="dashboard-navbar-item-description">{{ $notification['body'] }}</span>
                        </span>
                        <span class="dashboard-navbar-item-meta">
                            <time>{{ $notification['time'] }}</time>
                            @if ($notification['unread'])
                                <span class="dashboard-navbar-unread-dot" aria-label="Belum dibaca"></span>
                            @endif
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</div>
