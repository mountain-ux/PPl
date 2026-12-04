<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kehadiran — {{ $event->name }}</title>
    <style>
        @page {
            margin: 18mm 15mm 18mm 15mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            color: #0f172a;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #1e293b;
            margin-bottom: 16px;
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
            font-size: 10px;
            color: #475569;
            margin: 0;
        }
        .stats-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 16px -6px;
        }
        .stats-table td {
            width: 25%;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 9px 10px;
            vertical-align: top;
        }
        .stat-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
        }
        .stat-value {
            font-size: 16px;
            font-weight: bold;
            margin-top: 4px;
            color: #0f172a;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .data-table th,
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
            font-size: 10px;
            vertical-align: top;
        }
        .data-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9px;
            color: #334155;
        }
        .mono {
            font-family: DejaVu Sans Mono, Courier, monospace;
            font-weight: bold;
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
            margin-top: 16px;
            font-size: 9px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    <!-- Header Laporan (Tabel HTML Kompatibel DomPDF) -->
    <table class="header-table">
        <tr>
            <td style="width: 72%;">
                <div class="title">LAPORAN AKHIR KEHADIRAN TAMU</div>
                <div class="event-name">{{ $event->name }}</div>
                <div class="meta">
                    Tanggal: {{ $event->event_date->format('d F Y') }}{{ $event->event_time ? ' (' . $event->event_time . ')' : '' }}
                    &nbsp;|&nbsp; Lokasi: {{ $event->location }}
                </div>
            </td>
            <td style="width: 28%; text-align: right;">
                <div class="meta">Dicetak: {{ now()->format('d/m/Y H:i') }} WITA</div>
                <div class="meta">Filter Status: {{ strtoupper($statusFilter) }}</div>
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

    <!-- Tabel Daftar Kehadiran Tamu -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 14%;">Kode Tiket</th>
                <th style="width: 18%;">Nama Lengkap</th>
                <th style="width: 18%;">Kontak</th>
                <th style="width: 18%;">Informasi Tambahan</th>
                <th style="width: 10%;">Status</th>
                <th style="width: 10%;">Waktu Check-in</th>
                <th style="width: 8%;">Metode</th>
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
                            <br><span style="color: #64748b;">{{ $g->email }}</span>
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
                            <span class="badge-belum">BELUM HADIR</span>
                        @endif
                    </td>
                    <td>{{ $g->attendance ? $g->attendance->checked_in_at->format('d/m/Y H:i') : '-' }}</td>
                    <td>{{ $g->attendance ? strtoupper($g->attendance->scan_method) : '-' }}</td>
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
