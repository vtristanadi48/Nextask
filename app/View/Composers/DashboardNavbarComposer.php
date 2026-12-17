<?php

namespace App\View\Composers;

use App\Models\BantuanToken;
use App\Models\BantuanTokenPesan;
use App\Models\ChatGrup;
use App\Models\ChatGrupAnggota;
use App\Models\ChatGrupPesan;
use App\Models\PengumpulanTugas;
use App\Models\TugasPelajaran;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View as ViewContract;

class DashboardNavbarComposer
{
    public function compose(ViewContract $view): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            $view->with([
                'dashboardMessages' => [],
                'dashboardUnreadMessageCount' => 0,
                'dashboardNotifications' => [],
                'dashboardUnreadNotificationCount' => 0,
            ]);

            return;
        }

        $messageData = $this->chatData($user);
        $notificationData = $this->notificationsFor($user);

        $view->with([
            'dashboardMessages' => $messageData['items'],
            'dashboardUnreadMessageCount' => $messageData['unreadCount'],
            'dashboardNotifications' => $notificationData['items'],
            'dashboardUnreadNotificationCount' => $notificationData['unreadCount'],
        ]);
    }

    /**
     * @return array{items: list<array{title: string, role: ?string, summary: string, time: ?string, url: string, unread_count: int}>, unreadCount: int}
     */
    private function chatData(User $user): array
    {
        $unreadCounts = ChatGrupPesan::query()
            ->selectRaw('chat_grup_pesans.chat_grup_id, COUNT(*) AS unread_count')
            ->join('chat_grup_anggotas', 'chat_grup_anggotas.chat_grup_id', '=', 'chat_grup_pesans.chat_grup_id')
            ->where('chat_grup_anggotas.user_id', $user->getKey())
            ->where('chat_grup_pesans.user_id', '!=', $user->getKey())
            ->whereRaw('chat_grup_pesans.id > COALESCE(chat_grup_anggotas.last_read_message_id, 0)')
            ->groupBy('chat_grup_pesans.chat_grup_id')
            ->pluck('unread_count', 'chat_grup_pesans.chat_grup_id');

        $grups = ChatGrup::query()
            ->whereHas('anggota', fn (Builder $query): Builder => $query->where('user_id', $user->getKey()))
            ->with(['anggota.user.role', 'pesanTerakhir.pengirim.role'])
            ->get()
            ->sort(function (ChatGrup $first, ChatGrup $second): int {
                $firstTime = $first->pesanTerakhir?->created_at?->getTimestamp() ?? $first->created_at->getTimestamp();
                $secondTime = $second->pesanTerakhir?->created_at?->getTimestamp() ?? $second->created_at->getTimestamp();

                return ($secondTime <=> $firstTime) ?: ($second->getKey() <=> $first->getKey());
            })
            ->take(5)
            ->values();

        $items = $grups->map(function (ChatGrup $grup) use ($user, $unreadCounts): array {
            $otherMember = $grup->anggota->first(
                fn (ChatGrupAnggota $member): bool => (int) $member->user_id !== (int) $user->getKey(),
            );
            $lastMessage = $grup->pesanTerakhir;
            $title = $grup->tipe === 'pribadi'
                ? ($otherMember?->user?->name ?? $grup->nama_grup)
                : $grup->nama_grup;
            $messageText = $lastMessage?->pesan ?: ($lastMessage?->lampiran ? 'Mengirim lampiran' : 'Belum ada pesan');
            $senderName = $lastMessage === null
                ? null
                : ((int) $lastMessage->user_id === (int) $user->getKey()
                    ? 'Anda'
                    : ($lastMessage->pengirim?->name ?? 'Pengguna'));
            $summary = $senderName === null
                ? $messageText
                : $senderName.': '.Str::limit($messageText, 58);

            return [
                'title' => $title,
                'role' => $grup->tipe === 'pribadi' ? $otherMember?->user?->role?->name : null,
                'summary' => $summary,
                'time' => $lastMessage?->created_at?->copy()->setTimezone(config('app.local_timezone'))->format('H:i'),
                'url' => route('chat.index', ['grup' => $grup->getKey()]),
                'unread_count' => (int) $unreadCounts->get($grup->getKey(), 0),
            ];
        })->all();

        return [
            'items' => $items,
            'unreadCount' => (int) $unreadCounts->sum(),
        ];
    }

    /**
     * @return array{items: list<array{title: string, body: string, url: string, time: string, timestamp: int, unread: bool}>, unreadCount: int}
     */
    private function notificationsFor(User $user): array
    {
        $lastReadAt = $user->last_read_notif_at;

        return match ($user->role?->name) {
            'admin' => $this->adminNotifications($lastReadAt),
            'guru' => $this->guruNotifications($user, $lastReadAt),
            'siswa' => $this->studentNotifications($user, $lastReadAt),
            default => ['items' => [], 'unreadCount' => 0],
        };
    }

    /**
     * @return array{items: list<array{title: string, body: string, url: string, time: string, timestamp: int, unread: bool}>, unreadCount: int}
     */
    private function adminNotifications(?CarbonInterface $lastReadAt): array
    {
        $tokens = BantuanToken::query()
            ->where('status', 'menunggu')
            ->whereHas('user.role', fn (Builder $query): Builder => $query->whereIn('name', ['guru', 'siswa']));
        $unreadCount = (clone $tokens)
            ->when($lastReadAt !== null, fn (Builder $query): Builder => $query->where('created_at', '>', $lastReadAt))
            ->count();

        $items = (clone $tokens)
            ->with('user')
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (BantuanToken $token): array => $this->notification(
                'Tiket bantuan baru',
                ($token->user?->name ?? 'Pengguna').': '.$token->subjek,
                route('admin.pusat-bantuan', ['tab' => 'tokens', 'token' => $token->getKey()]),
                $token->created_at,
                $lastReadAt,
            ));

        return $this->notificationResult($items, $unreadCount);
    }

    /**
     * @return array{items: list<array{title: string, body: string, url: string, time: string, timestamp: int, unread: bool}>, unreadCount: int}
     */
    private function guruNotifications(User $user, ?CarbonInterface $lastReadAt): array
    {
        $items = collect();
        $unreadCount = 0;
        $guruProfileId = $user->guruProfile?->getKey();

        if ($guruProfileId !== null) {
            $submissions = PengumpulanTugas::query()
                ->whereNotNull('waktu_kumpul')
                ->whereHas('tugasPelajaran', fn (Builder $query): Builder => $query->where('guru_profile_id', $guruProfileId));
            $unreadCount += (clone $submissions)
                ->when($lastReadAt !== null, fn (Builder $query): Builder => $query->where('waktu_kumpul', '>', $lastReadAt))
                ->count();

            $items = $items->merge((clone $submissions)
                ->with(['siswaProfile.user', 'tugasPelajaran.kelas', 'tugasPelajaran.mataPelajaran'])
                ->orderByDesc('waktu_kumpul')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(function (PengumpulanTugas $submission) use ($lastReadAt): array {
                    $task = $submission->tugasPelajaran;
                    $studentName = $submission->siswaProfile?->user?->name ?? 'Siswa';

                    return $this->notification(
                        'Pengumpulan tugas baru',
                        $studentName.' mengumpulkan '.($task?->judul ?? 'tugas'),
                        $task === null
                            ? route('guru.konten-mengajar', ['tab' => 'tugas'])
                            : route('guru.konten-mengajar.tugas.show', ['tugasPelajaran' => $task]),
                        $submission->waktu_kumpul ?? $submission->created_at,
                        $lastReadAt,
                    );
                }));
        }

        $adminReplies = BantuanTokenPesan::query()
            ->where('is_admin', true)
            ->whereHas('bantuanToken', fn (Builder $query): Builder => $query->where('user_id', $user->getKey()));
        $unreadCount += (clone $adminReplies)
            ->when($lastReadAt !== null, fn (Builder $query): Builder => $query->where('created_at', '>', $lastReadAt))
            ->count();

        $items = $items->merge((clone $adminReplies)
            ->with('bantuanToken')
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (BantuanTokenPesan $message): array => $this->notification(
                'Balasan Admin di Pusat Bantuan',
                $message->bantuanToken?->subjek ?? Str::limit($message->pesan, 64),
                route('guru.pusat-bantuan', ['token' => $message->bantuanToken?->getKey()]),
                $message->created_at,
                $lastReadAt,
            )));

        return $this->notificationResult($items, $unreadCount);
    }

    /**
     * @return array{items: list<array{title: string, body: string, url: string, time: string, timestamp: int, unread: bool}>, unreadCount: int}
     */
    private function studentNotifications(User $user, ?CarbonInterface $lastReadAt): array
    {
        $items = collect();
        $unreadCount = 0;
        $studentProfile = $user->siswaProfile;

        if ($studentProfile?->kelas_id !== null) {
            $tasks = TugasPelajaran::query()
                ->where('kelas_id', $studentProfile->kelas_id)
                ->where('tenggat_waktu', '>=', now())
                ->with('mataPelajaran')
                ->orderBy('tenggat_waktu')
                ->get();

            foreach ($tasks as $task) {
                $isNew = $lastReadAt === null || $task->created_at->gt($lastReadAt);
                $isNearDeadline = $task->tenggat_waktu->lte(now()->addDays(3));

                if (! $isNew && ! $isNearDeadline) {
                    continue;
                }

                $eventAt = $isNew ? $task->created_at : $task->tenggat_waktu->copy()->subDays(3);
                $tab = $task->jenis === 'kelompok' ? 'tugas-kelompok' : 'tugas';

                $items->push($this->notification(
                    $isNew ? 'Tugas baru: '.$task->judul : 'Tenggat tugas mendekat',
                    ($task->mataPelajaran?->nama_mapel ?? 'Mata pelajaran')
                        .' | Tenggat '.$task->deadlineInLocalTimezone()->format('d/m/Y H:i'),
                    route('siswa.pembelajaran', ['tab' => $tab, 'tugas_id' => $task->getKey()])
                        .'#tugas-'.$task->getKey(),
                    $eventAt,
                    $lastReadAt,
                ));
            }

            $revisionSubmissions = PengumpulanTugas::query()
                ->where('status', 'revisi')
                ->where(function (Builder $query) use ($studentProfile): void {
                    $query->where('siswa_profile_id', $studentProfile->getKey())
                        ->orWhereHas('anggota', fn (Builder $memberQuery): Builder => $memberQuery
                            ->where('siswa_profile_id', $studentProfile->getKey()));
                });
            $unreadCount += (clone $revisionSubmissions)
                ->when($lastReadAt !== null, fn (Builder $query): Builder => $query->where('updated_at', '>', $lastReadAt))
                ->count();

            $items = $items->merge((clone $revisionSubmissions)
                ->with(['tugasPelajaran.mataPelajaran'])
                ->latest('updated_at')
                ->limit(5)
                ->get()
                ->map(function (PengumpulanTugas $submission) use ($lastReadAt): array {
                    $task = $submission->tugasPelajaran;
                    $tab = $task?->jenis === 'kelompok' ? 'tugas-kelompok' : 'tugas';

                    return $this->notification(
                        'Revisi tugas diminta',
                        'Revisi '.($task?->judul ?? 'tugas').': '.Str::limit($submission->feedback_guru ?? '', 90),
                        $task === null
                            ? route('siswa.pembelajaran', ['tab' => $tab])
                            : route('siswa.pembelajaran', ['tab' => $tab, 'tugas_id' => $task->getKey()])
                                .'#tugas-'.$task->getKey(),
                        $submission->updated_at,
                        $lastReadAt,
                    );
                }));
        }

        $adminReplies = BantuanTokenPesan::query()
            ->where('is_admin', true)
            ->whereHas('bantuanToken', fn (Builder $query): Builder => $query->where('user_id', $user->getKey()));
        $unreadCount += (clone $adminReplies)
            ->when($lastReadAt !== null, fn (Builder $query): Builder => $query->where('created_at', '>', $lastReadAt))
            ->count();

        $items = $items->merge((clone $adminReplies)
            ->with('bantuanToken')
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (BantuanTokenPesan $message): array => $this->notification(
                'Balasan Admin di Pusat Bantuan',
                $message->bantuanToken?->subjek ?? Str::limit($message->pesan, 64),
                route('siswa.pusat-bantuan', ['token' => $message->bantuanToken?->getKey()]),
                $message->created_at,
                $lastReadAt,
            )));
        $unreadCount += $items
            ->filter(fn (array $item): bool => $item['unread'] && str_starts_with($item['title'], 'Tugas '))
            ->count();

        return $this->notificationResult($items, $unreadCount);
    }

    /**
     * @return array{title: string, body: string, url: string, time: string, timestamp: int, unread: bool}
     */
    private function notification(
        string $title,
        string $body,
        string $url,
        CarbonInterface $createdAt,
        ?CarbonInterface $lastReadAt,
    ): array {
        return [
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'time' => Carbon::instance($createdAt)->setTimezone(config('app.local_timezone'))->format('d/m H:i'),
            'timestamp' => $createdAt->getTimestamp(),
            'unread' => $lastReadAt === null || $createdAt->gt($lastReadAt),
        ];
    }

    /**
     * @param  Collection<int, array{title: string, body: string, url: string, time: string, timestamp: int, unread: bool}>  $items
     * @return array{items: list<array{title: string, body: string, url: string, time: string, timestamp: int, unread: bool}>, unreadCount: int}
     */
    private function notificationResult(Collection $items, int $unreadCount): array
    {
        return [
            'items' => $items
                ->sortByDesc('timestamp')
                ->take(5)
                ->values()
                ->all(),
            'unreadCount' => $unreadCount,
        ];
    }
}
