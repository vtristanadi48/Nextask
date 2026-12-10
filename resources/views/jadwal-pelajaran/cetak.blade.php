<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Jadwal_Kelas_{{ \Illuminate\Support\Str::slug($kelas?->nama_kelas ?? 'Belum-diatur') }}</title>
        <style>
            @page {
                size: A4 landscape;
                margin: 8mm;
            }

            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                color: #111827;
                font-family: Arial, sans-serif;
                font-size: 8pt;
            }

            .print-toolbar {
                display: flex;
                justify-content: flex-end;
                margin-bottom: 12px;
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
                display: grid;
                grid-template-columns: 1fr 2fr 1fr;
                align-items: end;
                gap: 8px;
                margin-bottom: 8px;
            }

            .school-name {
                font-size: 9pt;
                font-weight: 700;
            }

            .heading-main {
                text-align: center;
            }

            .heading h1 {
                font-size: 17pt;
                margin: 0 0 4px;
            }

            .school-subtitle {
                font-size: 9pt;
            }

            .heading-side {
                text-align: right;
            }

            .metadata {
                border-bottom: 1px solid #111827;
                display: flex;
                flex-wrap: wrap;
                gap: 4px 16px;
                margin-bottom: 8px;
                padding-bottom: 6px;
                font-size: 7pt;
            }

            .page-layout {
                border-collapse: separate;
                border-spacing: 0;
                table-layout: fixed;
                width: 100%;
            }

            .page-layout > tbody > tr > td {
                border: 0;
                padding: 0;
                vertical-align: top;
            }

            .page-layout > tbody > tr > td:first-child {
                padding-right: 3mm;
            }

            .schedule-grid,
            .subject-summary {
                border-collapse: collapse;
                table-layout: fixed;
                width: 100%;
            }

            .schedule-grid th,
            .schedule-grid td,
            .subject-summary th,
            .subject-summary td {
                border: 1px solid #222;
                overflow-wrap: anywhere;
                padding: 2px;
                vertical-align: middle;
                word-break: break-word;
            }

            .schedule-grid th {
                font-weight: 700;
                text-align: center;
            }

            .day-heading {
                font-size: 7pt;
                text-align: left !important;
            }

            .session-heading {
                height: 15mm;
            }

            .session-label {
                display: block;
                font-size: 7pt;
                line-height: 1.15;
            }

            .time-range {
                color: #374151;
                display: block;
                font-size: 6pt;
                font-weight: 400;
                line-height: 1.2;
                margin-top: 2px;
            }

            .duration {
                color: #6b7280;
                display: block;
                font-size: 5.5pt;
                font-weight: 400;
                margin-top: 1px;
            }

            .day-cell {
                font-size: 7pt;
                height: 29mm;
                text-align: center;
            }

            .dismissal {
                display: block;
                font-size: 6pt;
                font-weight: 400;
                margin-top: 3px;
                white-space: normal;
            }

            .subject-cell {
                text-align: center;
            }

            .subject-name {
                display: block;
                font-size: 8pt;
                font-weight: 700;
                line-height: 1.2;
            }

            .teacher {
                display: block;
                font-size: 6.5pt;
                font-weight: 400;
                margin-top: 5px;
                text-align: right;
            }

            .activity-cell {
                font-size: 7pt;
                font-weight: 700;
                text-align: center;
            }

            .activity-detail {
                display: block;
                font-size: 6pt;
                font-weight: 400;
                margin-top: 3px;
            }

            .break-cell {
                background: #f3f4f6;
                font-size: 7pt;
                font-weight: 700;
                text-align: center;
                vertical-align: middle !important;
            }

            .break-label {
                display: inline-block;
                writing-mode: vertical-rl;
                transform: rotate(180deg);
            }

            .outside-cell {
                background: #f3f4f6;
                color: #6b7280;
                font-size: 6pt;
                text-align: center;
            }

            .summary-heading {
                font-size: 8pt;
                text-align: left;
            }

            .subject-summary {
                font-size: 7pt;
            }

            .subject-summary th {
                text-align: left;
            }

            .subject-summary .count {
                text-align: center;
                width: 15%;
            }

            .empty-summary {
                color: #6b7280;
                text-align: center;
            }

            .weekly-total th,
            .weekly-total td {
                font-weight: 700;
            }

            .footer {
                display: flex;
                justify-content: space-between;
                margin-top: 5px;
                font-size: 6pt;
            }

            @media print {
                .print-toolbar {
                    display: none;
                }

                .page-layout,
                .schedule-grid,
                .subject-summary {
                    break-inside: avoid;
                }

                thead {
                    display: table-header-group;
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
                <div class="school-name">{{ config('app.name') }}</div>
                <div class="heading-main">
                    <h1>Jadwal: {{ $kelas->nama_kelas }}</h1>
                    <div class="school-subtitle">{{ config('app.name') }}</div>
                </div>
                <div class="heading-side">
                    {{ $kelas->waliKelas?->user?->name ? 'Wali kelas: '.$kelas->waliKelas->user->name : '' }}
                </div>
            </header>

            <div class="metadata">
                <span><strong>Jurusan:</strong> {{ $kelas->jurusan?->nama_jurusan ?? 'Belum diatur' }}</span>
                <span><strong>Tahun akademik:</strong> {{ $activeSemester?->tahunAkademik?->nama_tahun ?? 'Belum aktif' }}</span>
                <span><strong>Semester:</strong> {{ $activeSemester?->nama ?? 'Belum aktif' }}</span>
            </div>

            <table class="page-layout">
                <colgroup>
                    <col style="width: 76%">
                    <col style="width: 24%">
                </colgroup>
                <tbody>
                    <tr>
                        <td>
                            <table class="schedule-grid">
                                <colgroup>
                                    <col style="width: 8%">
                                    @foreach ($timeRanges as $range)
                                        <col style="width: {{ 92 / max(count($timeRanges), 1) }}%">
                                    @endforeach
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="day-heading">Hari</th>
                                        @php
                                            $lessonNumber = 0;
                                        @endphp
                                        @foreach ($timeRanges as $sesi => $range)
                                            @php
                                                $isBreakColumn = isset($printLayout['breakColumns'][$sesi]);
                                                if (! $isBreakColumn) {
                                                    $lessonNumber++;
                                                }
                                            @endphp
                                            <th class="session-heading">
                                                <span class="session-label">{{ $isBreakColumn ? $printLayout['breakColumns'][$sesi]['label'] : 'Jam ke-'.$lessonNumber }}</span>
                                                <span class="time-range">{{ $range['mulai'] }} - {{ $range['selesai'] }}</span>
                                                <span class="duration">({{ $range['durasi'] }} mnt)</span>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($printLayout['rows'] as $row)
                                        <tr>
                                            <th class="day-cell">
                                                {{ $row['hari'] }}
                                                <span class="dismissal">Pulang {{ $row['pulang'] }}</span>
                                            </th>
                                            @foreach ($row['cells'] as $cell)
                                                @if ($cell['type'] === 'break')
                                                    <td class="break-cell" rowspan="{{ $cell['rowspan'] }}"><span class="break-label">{{ $cell['label'] }}</span></td>
                                                @elseif ($cell['type'] === 'mapel')
                                                    <td class="subject-cell" colspan="{{ $cell['span'] }}">
                                                        <span class="subject-name">{{ $cell['jadwal']->mataPelajaran?->nama_mapel ?? 'Mapel tidak tersedia' }}</span>
                                                        <span class="teacher">{{ $cell['jadwal']->guruProfile?->user?->name ?? 'Guru belum tersedia' }}</span>
                                                    </td>
                                                @elseif ($cell['type'] === 'activity')
                                                    @php
                                                        $activity = \App\Models\JadwalPelajaran::ACTIVITIES[$cell['jadwal']->jenis] ?? null;
                                                    @endphp
                                                    <td class="activity-cell">
                                                        {{ $cell['jadwal']->nama_kegiatan ?? $activity['nama'] ?? 'Kegiatan sekolah' }}
                                                        @if ($activity)
                                                            <span class="activity-detail">{{ $activity['keterangan'] }}</span>
                                                        @endif
                                                    </td>
                                                @elseif ($cell['type'] === 'outside')
                                                    <td class="outside-cell" colspan="{{ $cell['span'] }}">Di luar jadwal</td>
                                                @else
                                                    <td></td>
                                                @endif
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                        <td>
                            <table class="subject-summary">
                                <colgroup>
                                    <col style="width: 85%">
                                    <col style="width: 15%">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="summary-heading">Mata Pelajaran</th>
                                        <th class="count">Jml</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($printLayout['subjectSummary'] as $subject)
                                        <tr>
                                            <td>{{ $subject['nama'] }}</td>
                                            <td class="count">{{ $subject['jumlah'] }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td class="empty-summary" colspan="2">Belum ada mapel terjadwal.</td>
                                        </tr>
                                    @endforelse
                                    <tr class="weekly-total">
                                        <th>Jam pelajaran/pekan</th>
                                        <td class="count">{{ $printLayout['totalWeeklySessions'] }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>

            <footer class="footer">
                <span>{{ $activeSemester?->tahunAkademik?->nama_tahun ?? '' }} · {{ $activeSemester?->nama ?? '' }}</span>
                <span>Jadwal Pelajaran</span>
            </footer>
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
