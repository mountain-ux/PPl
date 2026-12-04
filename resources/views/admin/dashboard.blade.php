@extends('layouts.app')

@section('title', 'Dashboard Kehadiran — TAMUIN')

@section('content')
<!-- Header Acara Aktif -->
<div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 mb-4">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span> Ringkasan Acara
            </span>
            <span id="liveSyncIndicator" class="text-[11px] text-slate-500">
                Diperbarui otomatis &bull; <span id="lastUpdatedTime">{{ now()->format('H:i:s') }}</span> WITA
            </span>
        </div>

        <form method="GET" action="{{ route('admin.dashboard') }}">
            <select name="event_id" onchange="this.form.submit()"
                    class="max-w-[190px] sm:max-w-xs truncate rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:border-blue-600 outline-none">
                @foreach($events as $ev)
                    <option value="{{ $ev->id }}" {{ ($activeEvent && $activeEvent->id === $ev->id) ? 'selected' : '' }}>
                        {{ $ev->name }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    @if($activeEvent)
        <h1 class="text-lg sm:text-xl font-bold text-slate-900 leading-snug">
            {{ $activeEvent->name }}
        </h1>
        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
            <span>Tanggal: <strong class="font-medium text-slate-700">{{ $activeEvent->event_date->format('d F Y') }}</strong> {{ $activeEvent->event_time ? '(' . $activeEvent->event_time . ')' : '' }}</span>
            <span>Lokasi: <strong class="font-medium text-slate-700">{{ $activeEvent->location }}</strong></span>
        </div>

        <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-2 gap-3">
            <a href="{{ route('admin.reports.export-excel', $activeEvent) }}"
               class="py-2.5 px-3 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold text-center transition">
                Unduh Rekap Excel
            </a>

            <a href="{{ route('kiosk.index', ['event_id' => $activeEvent->id]) }}"
               class="py-2.5 px-3 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold text-center transition">
                Buka Kiosk Check-in
            </a>
        </div>
    @else
        <div class="text-sm text-slate-500 py-4">
            Belum ada data acara. <a href="{{ route('events.create') }}" class="text-blue-700 font-semibold underline">Buat Acara Baru</a>
        </div>
    @endif
</div>

<!-- Grid 2x2 Statistik Utama -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Tamu</div>
        <div id="statTotalGuests" class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1">{{ number_format($report['total_guests']) }}</div>
        <div class="text-[11px] text-slate-500 mt-1">Terdaftar pada sistem</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Sudah Hadir</div>
        <div id="statCheckedIn" class="text-2xl sm:text-3xl font-bold text-emerald-600 mt-1">{{ number_format($report['checked_in_count']) }}</div>
        <div class="text-[11px] text-emerald-700 font-medium mt-1"><span id="statAttendanceRate">{{ $report['attendance_rate'] }}</span>% dari total tamu</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Belum Hadir</div>
        <div id="statPending" class="text-2xl sm:text-3xl font-bold text-amber-600 mt-1">{{ number_format($report['pending_count']) }}</div>
        <div class="text-[11px] text-slate-500 mt-1">Menunggu check-in</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Petugas Aktif</div>
        <div id="statTotalPetugas" class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1">{{ number_format($totalPetugas) }}</div>
        <div class="text-[11px] text-slate-500 mt-1">Total <span id="statTotalEvents">{{ $events->count() }}</span> acara terdaftar</div>
    </div>
</div>

<!-- Grafik Kehadiran Dinamis & Progres Kategori -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-4 mb-4">
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Distribusi Waktu Kehadiran</h2>
                <p class="text-[11px] text-slate-500">Rekapitulasi jumlah tamu check-in per interval waktu</p>
            </div>
            <span id="peakSlotBadge" class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 text-[11px] font-semibold">
                Waktu Puncak: {{ $report['peak_slot'] }} ({{ $report['peak_count'] }} tamu)
            </span>
        </div>

        <div class="relative pt-3 pb-1">
            <svg id="hourlyChartSvg" viewBox="0 0 420 120" class="w-full h-32 overflow-visible">
                <defs>
                    <linearGradient id="chartGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#1d4ed8" stop-opacity="0.22"/>
                        <stop offset="100%" stop-color="#1d4ed8" stop-opacity="0.0"/>
                    </linearGradient>
                </defs>
                <line x1="10" y1="98" x2="410" y2="98" stroke="#e2e8f0" stroke-width="1"/>
                <line x1="10" y1="58" x2="410" y2="58" stroke="#f1f5f9" stroke-width="1" stroke-dasharray="4 4"/>
                <line x1="10" y1="18" x2="410" y2="18" stroke="#f1f5f9" stroke-width="1" stroke-dasharray="4 4"/>
                <path id="hourlyAreaPath" d="" fill="url(#chartGrad)"/>
                <path id="hourlyLinePath" d="" fill="none" stroke="#1d4ed8" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                <g id="hourlyPointsGroup"></g>
            </svg>

            <div id="hourlyLabelsRow" class="grid grid-cols-8 text-center text-[10px] font-medium text-slate-500 mt-1"></div>
        </div>
    </div>

    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-slate-900">Progres per Kategori</h2>
            <span id="categoryCountLabel" class="text-[11px] font-medium text-slate-500">{{ count($report['categories']) }} Kategori</span>
        </div>

        <div id="categoriesContainer" class="space-y-3.5">
            @forelse($report['categories'] as $idx => $cat)
                @php
                    $barColors = ['bg-blue-700', 'bg-emerald-600', 'bg-amber-500', 'bg-slate-600'];
                    $barClass = $barColors[$idx % count($barColors)];
                @endphp
                <div>
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-medium text-slate-700">{{ $cat['label'] }}</span>
                        <span class="font-semibold text-slate-900">
                            {{ $cat['checked_in'] }}/{{ $cat['total'] }}
                            <span class="text-[11px] font-normal text-slate-500 ml-1">({{ $cat['rate'] }}%)</span>
                        </span>
                    </div>
                    <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full {{ $barClass }} rounded-full" style="width: {{ min(100, $cat['rate']) }}%"></div>
                    </div>
                </div>
            @empty
                <div class="text-xs text-slate-400 py-6 text-center">Belum ada data kategori tamu.</div>
            @endforelse
        </div>
    </div>
</div>

<!-- Aktivitas Check-in Terbaru -->
<div class="bg-white rounded-2xl border border-slate-200 p-5">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-sm font-bold text-slate-900">Riwayat Check-in Terbaru</h2>
        @if($activeEvent)
            <a href="{{ route('admin.reports.index', ['event_id' => $activeEvent->id]) }}" class="text-xs font-semibold text-blue-700 hover:underline">
                Lihat Seluruh Laporan
            </a>
        @endif
    </div>

    <div id="recentAttendancesContainer" class="divide-y divide-slate-100">
        @forelse($recentAttendances as $att)
            @php
                $gName = $att->guest->name ?? 'Tamu';
                $initials = collect(explode(' ', $gName))->filter()->map(fn($w) => strtoupper(substr($w, 0, 1)))->take(2)->join('');
                $catLabel = $att->guest->custom_data['kategori_tamu'] ?? $att->guest->custom_data['kategori'] ?? $att->guest->custom_data['angkatan'] ?? ucfirst($att->guest->source ?? 'Tamu');
            @endphp
            <div class="py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0 border border-slate-200">
                        {{ $initials ?: 'TM' }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs sm:text-sm font-semibold text-slate-900 truncate">{{ $gName }}</div>
                        <div class="text-[11px] text-slate-500">
                            {{ $att->checked_in_at->format('d/m/Y H:i:s') }} &bull; Petugas: {{ $att->scanner->name ?? '-' }}
                        </div>
                    </div>
                </div>

                <div class="text-right shrink-0">
                    <span class="inline-block px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-semibold">
                        Hadir
                    </span>
                    <div class="text-[10px] text-slate-500 mt-0.5">{{ Str::limit($catLabel, 20) }}</div>
                </div>
            </div>
        @empty
            <div class="py-8 text-center text-xs text-slate-500">
                Belum ada data kehadiran yang tersinkronisasi untuk acara ini.
            </div>
        @endforelse
    </div>
</div>

<script>
    (function () {
        const POLL_INTERVAL_MS = 8000;
        const ACTIVE_EVENT_ID = @json($activeEvent?->id);
        const DATA_URL = @json(route('admin.dashboard.data'));
        const INITIAL_HOURLY = @json($report['hourly_slots']);
        const INITIAL_PEAK_SLOT = @json($report['peak_slot']);
        const BAR_COLORS = ['bg-blue-700', 'bg-emerald-600', 'bg-amber-500', 'bg-slate-600'];

        let pollTimer = null;

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatNumber(n) {
            return Number(n || 0).toLocaleString('id-ID');
        }

        function renderHourlyChart(hourlySlots, peakSlot) {
            const entries = Object.entries(hourlySlots || {});
            const areaPathEl = document.getElementById('hourlyAreaPath');
            const linePathEl = document.getElementById('hourlyLinePath');
            const pointsGroup = document.getElementById('hourlyPointsGroup');
            const labelsRow = document.getElementById('hourlyLabelsRow');

            if (!entries.length || !areaPathEl || !linePathEl || !pointsGroup || !labelsRow) return;

            const startX = 24;
            const endX = 396;
            const baseY = 98;
            const topY = 20;
            const maxVal = Math.max(1, ...entries.map(([, v]) => Number(v) || 0));
            const stepX = entries.length > 1 ? (endX - startX) / (entries.length - 1) : 0;

            const coords = entries.map(([label, rawVal], idx) => {
                const val = Number(rawVal) || 0;
                const x = Math.round((startX + idx * stepX) * 10) / 10;
                const y = Math.round((baseY - (val / maxVal) * (baseY - topY)) * 10) / 10;
                return { label, val, x, y };
            });

            const lineD = coords.map((pt, i) => `${i === 0 ? 'M' : 'L'} ${pt.x} ${pt.y}`).join(' ');
            const areaD = `${lineD} L ${coords[coords.length - 1].x} ${baseY} L ${coords[0].x} ${baseY} Z`;

            linePathEl.setAttribute('d', lineD);
            areaPathEl.setAttribute('d', areaD);

            pointsGroup.innerHTML = coords.map((pt) => {
                const isPeak = pt.label === peakSlot && pt.val > 0;
                const radius = isPeak ? 4.5 : 3;
                const fill = isPeak ? '#1d4ed8' : '#3b82f6';
                return `
                    <g>
                        <circle cx="${pt.x}" cy="${pt.y}" r="${radius}" fill="${fill}" stroke="#ffffff" stroke-width="1.8">
                            <title>${escapeHtml(pt.label)}: ${pt.val} tamu</title>
                        </circle>
                        ${pt.val > 0 ? `<text x="${pt.x}" y="${pt.y - 8}" text-anchor="middle" fill="#334155" font-size="9" font-weight="600">${pt.val}</text>` : ''}
                    </g>
                `;
            }).join('');

            labelsRow.className = `grid text-center text-[10px] font-medium text-slate-500 mt-1`;
            labelsRow.style.gridTemplateColumns = `repeat(${entries.length}, minmax(0, 1fr))`;
            labelsRow.innerHTML = coords.map((pt) => {
                const highlight = pt.label === peakSlot && pt.val > 0 ? 'text-blue-700 font-semibold' : '';
                return `<span class="${highlight}">${escapeHtml(pt.label)}</span>`;
            }).join('');
        }

        function renderCategories(categories) {
            const container = document.getElementById('categoriesContainer');
            const countLabel = document.getElementById('categoryCountLabel');
            if (!container) return;

            const list = Array.isArray(categories) ? categories : [];
            if (countLabel) countLabel.textContent = `${list.length} Kategori`;

            if (list.length === 0) {
                container.innerHTML = '<div class="text-xs text-slate-400 py-6 text-center">Belum ada data kategori tamu.</div>';
                return;
            }

            container.innerHTML = list.map((cat, idx) => {
                const barClass = BAR_COLORS[idx % BAR_COLORS.length];
                const pct = Math.min(100, Number(cat.rate) || 0);
                return `
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-medium text-slate-700">${escapeHtml(cat.label)}</span>
                            <span class="font-semibold text-slate-900">
                                ${Number(cat.checked_in) || 0}/${Number(cat.total) || 0}
                                <span class="text-[11px] font-normal text-slate-500 ml-1">(${pct}%)</span>
                            </span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full ${barClass} rounded-full" style="width: ${pct}%"></div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function renderRecentAttendances(items) {
            const container = document.getElementById('recentAttendancesContainer');
            if (!container) return;

            const list = Array.isArray(items) ? items : [];
            if (list.length === 0) {
                container.innerHTML = '<div class="py-8 text-center text-xs text-slate-500">Belum ada data kehadiran yang tersinkronisasi untuk acara ini.</div>';
                return;
            }

            container.innerHTML = list.map((att) => `
                <div class="py-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0 border border-slate-200">
                            ${escapeHtml(att.initials)}
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-semibold text-slate-900 truncate">${escapeHtml(att.name)}</div>
                            <div class="text-[11px] text-slate-500">
                                ${escapeHtml(att.checked_in_at)} &bull; Petugas: ${escapeHtml(att.scanner_name)}
                            </div>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="inline-block px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-semibold">
                            Hadir
                        </span>
                        <div class="text-[10px] text-slate-500 mt-0.5">${escapeHtml(String(att.category || '').slice(0, 20))}</div>
                    </div>
                </div>
            `).join('');
        }

        async function fetchDashboardData() {
            if (document.hidden) return;

            try {
                const url = ACTIVE_EVENT_ID ? `${DATA_URL}?event_id=${encodeURIComponent(ACTIVE_EVENT_ID)}` : DATA_URL;
                const response = await fetch(url, {
                    method: 'GET',
                    cache: 'no-store',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' },
                });

                // Hentikan polling rapi jika sesi kedaluwarsa / diarahkan ke halaman login
                const contentType = response.headers.get('content-type') || '';
                if (!response.ok || !contentType.includes('application/json')) {
                    if (response.status === 401 || response.status === 419 || response.redirected) {
                        stopPolling();
                    }
                    return;
                }

                const data = await response.json();

                document.getElementById('statTotalGuests').textContent = formatNumber(data.total_guests);
                document.getElementById('statCheckedIn').textContent = formatNumber(data.checked_in_count);
                document.getElementById('statAttendanceRate').textContent = data.attendance_rate;
                document.getElementById('statPending').textContent = formatNumber(data.pending_count);
                document.getElementById('statTotalPetugas').textContent = formatNumber(data.total_petugas);
                document.getElementById('statTotalEvents').textContent = formatNumber(data.total_events);
                document.getElementById('peakSlotBadge').textContent = `Waktu Puncak: ${data.peak_slot} (${data.peak_count} tamu)`;
                document.getElementById('lastUpdatedTime').textContent = data.updated_at;

                renderHourlyChart(data.hourly_slots, data.peak_slot);
                renderCategories(data.categories);
                renderRecentAttendances(data.recent_attendances);
            } catch (err) {
                // Abaikan gangguan jaringan sementara; polling berikutnya akan mencoba lagi
            }
        }

        function startPolling() {
            if (pollTimer) clearInterval(pollTimer);
            pollTimer = setInterval(fetchDashboardData, POLL_INTERVAL_MS);
        }

        function stopPolling() {
            if (pollTimer) {
                clearInterval(pollTimer);
                pollTimer = null;
            }
        }

        // Render grafik awal dari data server & aktifkan polling otomatis
        renderHourlyChart(INITIAL_HOURLY, INITIAL_PEAK_SLOT);
        startPolling();

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                fetchDashboardData();
                if (!pollTimer) startPolling();
            }
        });
    })();
</script>
@endsection
