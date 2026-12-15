<div class="dashboard-navbar-dropdown" data-dashboard-dropdown>
    <button
        class="dashboard-navbar-action"
        id="dashboard-message-toggle"
        type="button"
        data-navbar-dropdown-toggle
        aria-controls="dashboard-message-panel"
        aria-expanded="false"
        aria-label="Pesan masuk"
        title="Pesan masuk"
    >
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <rect x="3.25" y="5.25" width="17.5" height="13.5" rx="2.25"/>
            <path d="m4.5 7 7.5 5.5L19.5 7"/>
        </svg>
        @if ($dashboardUnreadMessageCount > 0)
            <span class="dashboard-navbar-badge" aria-label="{{ $dashboardUnreadMessageCount }} pesan belum dibaca">
                {{ $dashboardUnreadMessageCount > 99 ? '99+' : $dashboardUnreadMessageCount }}
            </span>
        @endif
    </button>

    <section
        class="dashboard-navbar-dropdown-panel"
        id="dashboard-message-panel"
        data-navbar-dropdown-panel
        aria-labelledby="dashboard-message-heading"
        hidden
    >
        <div class="dashboard-navbar-dropdown-heading">
            <h2 class="dashboard-navbar-dropdown-title" id="dashboard-message-heading">Pesan masuk</h2>
            <a class="dashboard-navbar-dropdown-link" href="{{ route('chat.index') }}">Buka chat</a>
        </div>
        @if ($dashboardMessages === [])
            <p class="dashboard-navbar-empty">Belum ada percakapan.</p>
        @else
            <div class="dashboard-navbar-items">
                @foreach ($dashboardMessages as $message)
                    @php
                        $roleLabel = match ($message['role']) {
                            'admin' => 'Admin',
                            'guru' => 'Guru',
                            'siswa' => 'Siswa',
                            default => null,
                        };
                    @endphp
                    <a class="dashboard-navbar-item {{ $message['unread_count'] > 0 ? 'is-unread' : '' }}" href="{{ $message['url'] }}">
                        <span class="dashboard-navbar-item-copy">
                            <span class="dashboard-navbar-item-title">
                                {{ $message['title'] }}
                                @if ($roleLabel)
                                    <span class="dashboard-inbox-role is-{{ $message['role'] }}">{{ $roleLabel }}</span>
                                @endif
                            </span>
                            <span class="dashboard-navbar-item-description">{{ $message['summary'] }}</span>
                        </span>
                        <span class="dashboard-navbar-item-meta">
                            @if ($message['time'])
                                <time>{{ $message['time'] }}</time>
                            @endif
                            @if ($message['unread_count'] > 0)
                                <span class="dashboard-navbar-unread-count">{{ $message['unread_count'] }}</span>
                            @endif
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</div>
