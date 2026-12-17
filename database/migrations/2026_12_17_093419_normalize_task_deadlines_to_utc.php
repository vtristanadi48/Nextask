<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->convertDeadlines(config('app.local_timezone'), 'UTC');
    }

    public function down(): void
    {
        $this->convertDeadlines('UTC', config('app.local_timezone'));
    }

    private function convertDeadlines(string $fromTimezone, string $toTimezone): void
    {
        DB::table('tugas_pelajarans')
            ->select(['id', 'tenggat_waktu'])
            ->chunkById(500, function (Collection $tasks) use ($fromTimezone, $toTimezone): void {
                foreach ($tasks as $task) {
                    $deadline = Carbon::parse($task->tenggat_waktu, $fromTimezone)
                        ->setTimezone($toTimezone);

                    DB::table('tugas_pelajarans')
                        ->where('id', $task->id)
                        ->update(['tenggat_waktu' => $deadline->format('Y-m-d H:i:s')]);
                }
            });
    }
};
