<?php

namespace Tests\Feature;

use App\Models\Semester;
use Tests\TestCase;

class SemesterTest extends TestCase
{
    public function test_progress_and_days_remaining_are_zero_before_the_period_starts(): void
    {
        $this->travelTo('2026-07-01 12:00:00');
        $semester = new Semester([
            'tanggal_mulai' => '2026-07-10',
            'tanggal_selesai' => '2026-07-20',
        ]);

        $this->assertSame(10, $semester->total_hari);
        $this->assertSame(0, $semester->hari_berjalan);
        $this->assertSame(19, $semester->sisa_hari);
        $this->assertSame(0, $semester->persentase_progress);
        $this->assertSame('Akan Datang (Mulai dalam 9 hari)', $semester->status_waktu);
    }

    public function test_progress_and_remaining_days_are_calculated_while_a_period_is_running(): void
    {
        $this->travelTo('2026-07-15 12:00:00');
        $semester = new Semester([
            'tanggal_mulai' => '2026-07-10',
            'tanggal_selesai' => '2026-07-20',
        ]);

        $this->assertSame(5, $semester->hari_berjalan);
        $this->assertSame(5, $semester->sisa_hari);
        $this->assertSame(50, $semester->persentase_progress);
        $this->assertSame('Sedang Berjalan', $semester->status_waktu);
    }

    public function test_a_completed_period_has_full_progress_and_no_remaining_days(): void
    {
        $this->travelTo('2026-07-21 12:00:00');
        $semester = new Semester([
            'tanggal_mulai' => '2026-07-10',
            'tanggal_selesai' => '2026-07-20',
        ]);

        $this->assertSame(10, $semester->hari_berjalan);
        $this->assertSame(0, $semester->sisa_hari);
        $this->assertSame(100, $semester->persentase_progress);
        $this->assertSame('Periode Berakhir', $semester->status_waktu);
    }

    public function test_same_day_period_has_a_minimum_duration_of_one_day(): void
    {
        $this->travelTo('2026-07-10 12:00:00');
        $semester = new Semester([
            'tanggal_mulai' => '2026-07-10',
            'tanggal_selesai' => '2026-07-10',
        ]);

        $this->assertSame(1, $semester->total_hari);
        $this->assertSame(0, $semester->persentase_progress);
        $this->assertSame('Sedang Berjalan', $semester->status_waktu);
    }

    public function test_period_status_uses_local_date_when_utc_date_is_still_the_previous_day(): void
    {
        $this->travelTo('2026-07-09 18:00:00');
        $semester = new Semester([
            'tanggal_mulai' => '2026-07-10',
            'tanggal_selesai' => '2026-07-20',
        ]);

        $this->assertSame('Sedang Berjalan', $semester->status_waktu);
        $this->assertSame(0, $semester->hari_berjalan);
        $this->assertSame(10, $semester->sisa_hari);
    }
}
