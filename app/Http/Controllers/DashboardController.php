<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    /**
     * Tampilkan halaman Dashboard Admin
     */
    public function index(Request $request): View
    {
        $payload = $this->buildDashboardPayload($request);

        return view('admin.dashboard', [
            'events' => $payload['events'],
            'activeEvent' => $payload['activeEvent'],
            'report' => $payload['report'],
            'recentAttendances' => $payload['recentAttendances'],
            'totalPetugas' => $payload['totalPetugas'],
        ]);
    }

    /**
     * Endpoint JSON untuk polling real-time Dashboard Admin (FR-13)
     */
    public function data(Request $request): JsonResponse
    {
        $payload = $this->buildDashboardPayload($request);
        $report = $payload['report'];

        $recentList = $payload['recentAttendances']->map(function (Attendance $att) {
            $name = $att->guest->name ?? 'Tamu';
            $initials = collect(explode(' ', $name))
                ->filter()
                ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
                ->take(2)
                ->join('');

            $category = $att->guest->custom_data['kategori_tamu']
                ?? $att->guest->custom_data['kategori']
                ?? $att->guest->custom_data['angkatan']
                ?? ucfirst($att->guest->source ?? 'Tamu');

            return [
                'id' => $att->id,
                'name' => $name,
                'initials' => $initials ?: 'TM',
                'checked_in_at' => $att->checked_in_at->format('d/m/Y H:i:s'),
                'scanner_name' => $att->scanner->name ?? '-',
                'category' => $category,
            ];
        })->values();

        return response()->json([
            'event_id' => $payload['activeEvent']?->id,
            'total_events' => $payload['events']->count(),
            'total_petugas' => $payload['totalPetugas'],
            'total_guests' => $report['total_guests'],
            'checked_in_count' => $report['checked_in_count'],
            'pending_count' => $report['pending_count'],
            'attendance_rate' => $report['attendance_rate'],
            'categories' => $report['categories'],
            'hourly_slots' => $report['hourly_slots'],
            'peak_slot' => $report['peak_slot'],
            'peak_count' => $report['peak_count'],
            'recent_attendances' => $recentList,
            'updated_at' => now()->format('H:i:s'),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Susun data bersama untuk tampilan awal maupun respons JSON polling
     */
    private function buildDashboardPayload(Request $request): array
    {
        $events = Event::withCount(['guests', 'attendances'])->orderByDesc('event_date')->get();
        $selectedEventId = $request->query('event_id') ?? $request->session()->get('active_event_id');

        $activeEvent = $selectedEventId
            ? $events->firstWhere('id', (int) $selectedEventId)
            : $events->first();

        if ($activeEvent) {
            $request->session()->put('active_event_id', $activeEvent->id);
            $request->session()->put('active_event_name', $activeEvent->name);
        }

        $report = $activeEvent
            ? $this->reportService->summary($activeEvent)
            : [
                'total_guests' => 0,
                'checked_in_count' => 0,
                'pending_count' => 0,
                'attendance_rate' => 0,
                'categories' => [],
                'hourly_slots' => [
                    '07:30' => 0,
                    '08:00' => 0,
                    '08:30' => 0,
                    '09:00' => 0,
                    '09:30' => 0,
                    '10:00' => 0,
                    '10:30' => 0,
                    '11:00+' => 0,
                ],
                'peak_slot' => '09:00',
                'peak_count' => 0,
                'guests' => collect(),
            ];

        $recentAttendances = Attendance::with(['guest.event', 'scanner:id,name'])
            ->when($activeEvent, function ($query) use ($activeEvent) {
                $query->whereHas('guest', fn ($q) => $q->where('event_id', $activeEvent->id));
            })
            ->latest('checked_in_at')
            ->limit(8)
            ->get();

        $totalPetugas = User::where('role', 'petugas')->where('is_active', true)->count();

        return [
            'events' => $events,
            'activeEvent' => $activeEvent,
            'report' => $report,
            'recentAttendances' => $recentAttendances,
            'totalPetugas' => $totalPetugas,
        ];
    }
}
