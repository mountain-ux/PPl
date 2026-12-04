<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kehadiran — {{ $event->name }}</title>
    <style>
        @page {
            margin: 18mm 14mm 18mm 14mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            color: #0f172a;
            font-size: 10.5px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #1e293b;
            margin-bottom: 14px;
        }
        .header-table td {
            border: none;
            padding: 0 0 10px 0;
            vertical-align: top;
        }
        .title {
            font-size: 15px;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 4px 0;
        }
        .event-name {
            font-size: 12px;
            font-weight: bold;
            color: #1e40af;
            margin: 0 0 3px 0;
        }
        .meta {
            font-size: 9.5px;
            color: #475569;
            margin: 0;
        }
        .stats-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 14px -6px;
        }
        .stats-table td {
            width: 25%;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 8px 10px;
            vertical-align: top;
        }
        .stat-label {
            font-size: 8.5px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
        }
        .stat-value {
            font-size: 15px;
            font-weight: bold;
            margin-top: 3px;
            color: #0f172a;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 6px;
        }
        .data-table thead {
            display: table-header-group;
        }
        .data-table tr {
            page-break-inside: avoid;
        }
        .data-table th,
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 7px;
            text-align: left;
            font-size: 9.5px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .data-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.5px;
            color: #334155;
        }
        .mono {
            font-family: DejaVu Sans Mono, Courier, monospace;
            font-weight: bold;
            font-size: 9px;
        }
        .muted {
            color: #64748b;
            font-size: 8.5px;
        }
        .badge-hadir {
            color: #047857;
            font-weight: bold;
        }
        .badge-belum {
            color: #b45309;
            font-weight: bold;
        }
        .footer-note {
            margin-top: 14px;
            font-size: 8.5px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    <!-- Header Laporan (Tabel HTML Kompatibel DomPDF) -->
    <table class="header-table">
        <tr>
            <td style="width: 70%;">
                <div class="title">LAPORAN AKHIR KEHADIRAN TAMU</div>
                <div class="event-name">{{ $event->name }}</div>
                <div class="meta">
                    Tanggal: {{ $event->event_date->format('d F Y') }}{{ $event->event_time ? ' (' . $event->event_time . ')' : '' }}
                    &nbsp;|&nbsp; Lokasi: {{ $event->location }}
                </div>
            </td>
            <td style="width: 30%; text-align: right;">
                <div class="meta">Dicetak: {{ now()->format('d/m/Y H:i') }} WITA</div>
                <div class="meta">Filter Status: {{ strtoupper($statusFilter) }}</div>
                @if(!empty($search))
                    <div class="meta">Pencarian: "{{ $search }}"</div>
                @endif
                <div class="meta">Sistem: TAMUIN</div>
            </td>
        </tr>
    </table>

    <!-- Ringkasan Statistik (Tabel 4 Kolom Kompatibel DomPDF) -->
    <table class="stats-table">
        <tr>
            <td>
                <div class="stat-label">Total Tamu Terdaftar</div>
                <div class="stat-value">{{ $report['total_guests'] }} Orang</div>
            </td>
            <td>
                <div class="stat-label">Sudah Hadir</div>
                <div class="stat-value" style="color: #047857;">{{ $report['checked_in_count'] }} Orang</div>
            </td>
            <td>
                <div class="stat-label">Belum Hadir</div>
                <div class="stat-value" style="color: #b45309;">{{ $report['pending_count'] }} Orang</div>
            </td>
            <td>
                <div class="stat-label">Persentase Kehadiran</div>
                <div class="stat-value" style="color: #1d4ed8;">{{ $report['attendance_rate'] }}%</div>
            </td>
        </tr>
    </table>

    <!-- Tabel Daftar Kehadiran Tamu (Header berulang tiap halaman & aman dari teks panjang) -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 13%;">Kode Tiket</th>
                <th style="width: 17%;">Nama Lengkap</th>
                <th style="width: 18%;">Kontak</th>
                <th style="width: 17%;">Informasi Tambahan</th>
                <th style="width: 9%;">Status</th>
                <th style="width: 10%;">Waktu</th>
                <th style="width: 12%;">Metode &amp; Petugas</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['guests'] as $idx => $g)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="mono">{{ $g->ticket_code }}</td>
                    <td><strong>{{ $g->name }}</strong></td>
                    <td>
                        {{ $g->phone ?: '-' }}
                        @if($g->email)
                            <br><span class="muted">{{ $g->email }}</span>
                        @endif
                    </td>
                    <td>
                        @if(!empty($g->custom_data))
                            @foreach($g->custom_data as $k => $v)
                                @if($v !== null && $v !== '')
                                    <div><strong>{{ ucfirst(str_replace('_', ' ', $k)) }}:</strong> {{ $v }}</div>
                                @endif
                            @endforeach
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if($g->attendance)
                            <span class="badge-hadir">HADIR</span>
                        @else
                            <span class="badge-belum">BELUM</span>
                        @endif
                    </td>
                    <td>{{ $g->attendance ? $g->attendance->checked_in_at->format('d/m/Y H:i') : '-' }}</td>
                    <td>
                        @if($g->attendance)
                            <strong>{{ strtoupper($g->attendance->scan_method) }}</strong>
                            <br><span class="muted">{{ $g->attendance->scanner->name ?? ($g->attendance->device_id ?: 'Gate A') }}</span>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 18px; color: #64748b;">
                        Tidak ada data tamu untuk ditampilkan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        Dokumen ini dihasilkan secara otomatis oleh Sistem Buku Tamu &amp; Presensi TAMUIN.
    </div>
</body>
</html>
