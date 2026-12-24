<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingPerson;
use App\Models\PersonDocument;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HajjReadinessController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->authorize('booking_view');

        $packageType = strtolower($request->get('package_type', session('dashboard_package', 'hajj')));
        $filter = $request->get('filter', 'all'); // all, ready, passport, cnic, photo, medical, visa, flight, room, bus, payment
        $search = trim((string) $request->get('search', ''));

        $persons = BookingPerson::with(['booking.client', 'booking.package', 'booking.hotels'])
            ->whereHas('booking', function ($q) use ($packageType) {
                $q->whereNull('deleted_at');
                if ($packageType === 'umrah') {
                    $q->whereRaw('LOWER(package_type) = ?', ['umrah']);
                } else {
                    $q->whereRaw('LOWER(COALESCE(package_type, "hajj")) = ?', ['hajj']);
                }
            })
            ->get()
            ->sortBy(function ($p) {
                $hb = trim((string) ($p->hb_number ?? ''));
                if ($hb !== '' && preg_match('/^([A-Za-z]+)\s*0*(\d+)$/', $hb, $m)) {
                    return sprintf('0_%s_%06d_%06d_%06d', strtoupper($m[1]), (int) $m[2], (int) $p->booking_id, (int) $p->id);
                }
                return sprintf('1_%s_%06d_%06d', strtoupper($hb), (int) $p->booking_id, (int) $p->id);
            })
            ->values();

        $personIds = $persons->pluck('id');
        $docsByPerson = PersonDocument::whereIn('person_id', $personIds)->get()->keyBy('person_id');
        $busByPerson = DB::table('haji_group_persons')->whereIn('booking_person_id', $personIds)->get()->keyBy('booking_person_id');
        $roomAllocByPerson = DB::table('booking_person_room_allocations')
            ->whereIn('booking_person_id', $personIds)
            ->whereNotNull('room_number')
            ->where('room_number', '!=', '')
            ->get()
            ->groupBy('booking_person_id');

        $rows = $persons->map(function ($p) use ($docsByPerson, $busByPerson, $roomAllocByPerson) {
            $b = $p->booking;
            $doc = $docsByPerson->get($p->id);
            $bus = $busByPerson->get($p->id);
            $roomAllocs = $roomAllocByPerson->get($p->id);

            $checks = [
                'passport' => !empty($p->passport_number) && !empty($p->passport_image),
                'cnic'     => !empty($p->cnic),
                'photo'    => !empty($p->photo),
                'medical'  => !empty($p->medical_document) || !empty($doc?->medical),
                'visa'     => !empty($doc?->visa),
                'flight'   => !empty($p->departure_flight) || !empty($p->departure_pnr) || !empty($b?->departure_flight) || !empty($b?->departure_pnr),
                'room'     => !empty($p->room_number) || ($roomAllocs && $roomAllocs->isNotEmpty()),
                'bus'      => $bus !== null && (!empty($bus->haji_group_id) || !empty($bus->seat_number)),
                'payment'  => $b && ((float) ($b->balance ?? 0) <= 0),
            ];

            $done = count(array_filter($checks));
            $total = count($checks);
            $pct = $total > 0 ? (int) round(($done / $total) * 100) : 0;

            return [
                'person'   => $p,
                'booking'  => $b,
                'doc'      => $doc,
                'bus'      => $bus,
                'checks'   => $checks,
                'done'     => $done,
                'total'    => $total,
                'percent'  => $pct,
                'is_ready' => $done === $total,
            ];
        });

        // Summary KPI counts across full list before filter pills
        $summary = [
            'total'    => $rows->count(),
            'ready'    => $rows->where('is_ready', true)->count(),
            'passport' => $rows->filter(fn ($r) => !$r['checks']['passport'])->count(),
            'cnic'     => $rows->filter(fn ($r) => !$r['checks']['cnic'])->count(),
            'photo'    => $rows->filter(fn ($r) => !$r['checks']['photo'])->count(),
            'medical'  => $rows->filter(fn ($r) => !$r['checks']['medical'])->count(),
            'visa'     => $rows->filter(fn ($r) => !$r['checks']['visa'])->count(),
            'flight'   => $rows->filter(fn ($r) => !$r['checks']['flight'])->count(),
            'room'     => $rows->filter(fn ($r) => !$r['checks']['room'])->count(),
            'bus'      => $rows->filter(fn ($r) => !$r['checks']['bus'])->count(),
            'payment'  => $rows->filter(fn ($r) => !$r['checks']['payment'])->count(),
            'avg_pct'  => $rows->count() > 0 ? (int) round($rows->avg('percent')) : 0,
        ];

        // Apply search
        if ($search !== '') {
            $term = mb_strtolower($search);
            $rows = $rows->filter(function ($r) use ($term) {
                $p = $r['person'];
                $b = $r['booking'];
                return str_contains(mb_strtolower((string) $p->hb_number), $term)
                    || str_contains(mb_strtolower((string) $p->full_name), $term)
                    || str_contains(mb_strtolower((string) $p->passport_number), $term)
                    || str_contains(mb_strtolower((string) $p->cnic), $term)
                    || str_contains(mb_strtolower((string) ($b?->voucher_number ?? '')), $term)
                    || str_contains(mb_strtolower((string) ($b?->client?->name ?? '')), $term);
            })->values();
        }

        // Apply filter pill
        if ($filter === 'ready') {
            $rows = $rows->where('is_ready', true)->values();
        } elseif (in_array($filter, ['passport', 'cnic', 'photo', 'medical', 'visa', 'flight', 'room', 'bus', 'payment'], true)) {
            $rows = $rows->filter(fn ($r) => !$r['checks'][$filter])->values();
        }

        return view('reports.readiness', compact('rows', 'summary', 'packageType', 'filter', 'search'));
    }
}
