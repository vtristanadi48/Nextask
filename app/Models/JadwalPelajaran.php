<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kelas_id',
    'semester_id',
    'hari',
    'sesi_ke',
    'jenis',
    'nama_kegiatan',
    'jam_mulai',
    'jam_selesai',
    'mata_pelajaran_id',
    'guru_profile_id',
])]
class JadwalPelajaran extends Model
{
    public const ACTIVITIES = [
        'istirahat' => [
            'kode' => 'JEDA',
            'nama' => 'Istirahat',
            'keterangan' => 'Waktu rehat dan makan',
            'warna' => 3,
        ],
        'upacara' => [
            'kode' => 'UPACARA',
            'nama' => 'Upacara',
            'keterangan' => 'Kegiatan sekolah',
            'warna' => 4,
        ],
        'literasi' => [
            'kode' => 'LITERASI',
            'nama' => 'Literasi',
            'keterangan' => 'Membaca atau pembiasaan pagi',
            'warna' => 5,
        ],
        'ibadah' => [
            'kode' => 'IBADAH',
            'nama' => 'Ibadah / Keagamaan',
            'keterangan' => 'Kegiatan ibadah',
            'warna' => 2,
        ],
        'kegiatan_sekolah' => [
            'kode' => 'KEGIATAN',
            'nama' => 'Kegiatan Sekolah',
            'keterangan' => 'Agenda atau acara sekolah',
            'warna' => 1,
        ],
        'ekstrakurikuler' => [
            'kode' => 'EKSKUL',
            'nama' => 'Ekstrakurikuler',
            'keterangan' => 'Kegiatan pengembangan minat',
            'warna' => 0,
        ],
    ];

    protected $table = 'jadwal_pelajarans';

    protected function casts(): array
    {
        return [
            'sesi_ke' => 'integer',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class);
    }

    public function guruProfile(): BelongsTo
    {
        return $this->belongsTo(GuruProfile::class);
    }
}
