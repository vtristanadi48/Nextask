<?php

namespace Database\Seeders;

use App\Models\TahunAkademik;
use Illuminate\Database\Seeder;

class AcademicSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $tahunAkademik = TahunAkademik::query()->firstOrCreate(
            ['nama_tahun' => '2026/2027'],
            ['is_active' => true],
        );

        $tahunAkademik->semesters()->firstOrCreate(
            ['nama' => 'Ganjil'],
            [
                'tanggal_mulai' => '2026-07-13',
                'tanggal_selesai' => '2026-12-18',
                'is_active' => true,
            ],
        );

        $tahunAkademik->semesters()->firstOrCreate(
            ['nama' => 'Genap'],
            [
                'tanggal_mulai' => '2027-01-04',
                'tanggal_selesai' => '2027-06-18',
                'is_active' => false,
            ],
        );
    }
}
