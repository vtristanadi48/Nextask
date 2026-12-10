<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Jadwal_Kelas_{{ \Illuminate\Support\Str::slug($kelas?->nama_kelas ?? 'Belum-diatur') }}</title>
        <style>
            @page {
                size: A4 landscape;
                margin: 12mm;
            }

            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                color: #172033;
                font-family: Arial, sans-serif;
                font-size: 10px;
            }

            .print-toolbar {
                display: flex;
                justify-content: flex-end;
                margin-bottom: 16px;
            }

            .print-button {
                border: 0;
                border-radius: 8px;
                background: #174fbc;
                color: #fff;
                cursor: pointer;
                font-size: 12px;
                font-weight: 700;
                padding: 10px 16px;
            }

            .heading {
                border-bottom: 2px solid #174fbc;
                margin-bottom: 14px;
                padding-bottom: 12px;
            }

            .heading h1 {
                color: #174fbc;
                font-size: 22px;
                margin: 0 0 8px;
            }

            .metadata {
                display: flex;
                flex-wrap: wrap;
                gap: 8px 24px;
                color: #475569;
                font-size: 11px;
            }

            table {
                border-collapse: collapse;
                table-layout: fixed;
                width: 100%;
            }

            th,
            td {
                border: 1px solid #cbd5e1;
                padding: 6px;
                vertical-align: top;
            }

            thead th {
                background: #eaf2ff;
                color: #174fbc;
                text-align: center;
            }

            tbody th {
                background: #f1f5f9;
                text-align: left;
                width: 90px;
            }

            .time {
                display: block;
                color: #64748b;
                font-size: 9px;
                font-weight: 400;
                margin-top: 4px;
                white-space: nowrap;
            }

            .subject {
                color: #174fbc;
                font-size: 10px;
                font-weight: 700;
            }

            .teacher {
                color: #475569;
                display: block;
                font-size: 9px;
                margin-top: 4px;
            }

            .activity {
                background: #fff7ed;
                border-radius: 4px;
                color: #9a3412;
                display: block;
                font-weight: 700;
                padding: 5px;
            }

            .activity-detail {
                color: #7c2d12;
                display: block;
                font-size: 9px;
                font-weight: 400;
                margin-top: 4px;
            }

            .empty {
                color: #94a3b8;
                text-align: center;
            }

            @media print {
                .print-toolbar {
                    display: none;
                }

                thead {
                    display: table-header-group;
                }

                tr {
                    break-inside: avoid;
                }
            }
        </style>
    </head>
    <body>
        <div class="print-toolbar">
            <button class="print-button" type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
        </div>

        @if ($kelas)
            <header class="heading">
                <h1>Jadwal Pelajaran {{ $kelas->nama_kelas }}</h1>
                <div class="metadata">
                    <span><strong>Jurusan:</strong> {{ $kelas->jurusan?->nama_jurusan ?? 'Belum diatur' }}</span>
                    <span><strong>Wali kelas:</strong> {{ $kelas->waliKelas?->user?->name ?? 'Belum diatur' }}</span>
                    <span><strong>Tahun akademik:</strong> {{ $activeSemester?->tahunAkademik?->nama_tahun ?? 'Belum aktif' }}</span>
                    <span><strong>Semester:</strong> {{ $activeSemester?->nama ?? 'Belum aktif' }}</span>
                </div>
            </header>

            <table>
                <thead>
                    <tr>
                        <th>Hari</th>
                        @foreach ($timeRanges as $sesi => $range)
                            <th>
                                Jam ke-{{ $sesi }}
                                <span class="time">{{ $range['mulai'] }} - {{ $range['selesai'] }} · {{ $range['durasi'] }} menit</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($settings->hari_aktif as $hari)
                        <tr>
                            <th>{{ $hari }}</th>
                            @foreach ($timeRanges as $sesi => $range)
                                @php
                                    $jadwal = $scheduleGrid->get($hari.':'.$sesi);
                                @endphp
                                <td>
                                    @if ($jadwal)
                                        @if ($jadwal->jenis === 'mapel')
                                            <span class="subject">{{ $jadwal->mataPelajaran?->kode_mapel ?? '—' }} · {{ $jadwal->mataPelajaran?->nama_mapel ?? 'Mapel tidak tersedia' }}</span>
                                            <span class="teacher">{{ $jadwal->guruProfile?->user?->name ?? 'Guru belum tersedia' }}</span>
                                        @else
                                            @php
                                                $activity = \App\Models\JadwalPelajaran::ACTIVITIES[$jadwal->jenis] ?? null;
                                            @endphp
                                            <span class="activity">
                                                {{ $activity['kode'] ?? 'KEGIATAN' }} · {{ $jadwal->nama_kegiatan ?? $activity['nama'] ?? 'Kegiatan sekolah' }}
                                                <span class="activity-detail">{{ $activity['keterangan'] ?? 'Kegiatan sekolah' }}</span>
                                            </span>
                                        @endif
                                    @else
                                        <span class="empty">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p>Kelas belum ditetapkan.</p>
        @endif

        @if ($autoPrint)
            <script>
                window.addEventListener('load', () => window.print());
            </script>
        @endif
    </body>
</html>
