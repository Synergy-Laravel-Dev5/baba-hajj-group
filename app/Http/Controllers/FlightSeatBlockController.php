<?php

namespace App\Http\Controllers;

use App\Models\Airline;
use App\Models\BookingPerson;
use App\Models\FlightSeatBlock;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class FlightSeatBlockController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->authorize('flight_report_view');

        $search = trim((string) $request->get('search', ''));
        $query = FlightSeatBlock::orderByDesc('id');

        if ($search !== '') {
            $term = '%' . $search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('pnr', 'like', $term)
                  ->orWhere('airline', 'like', $term)
                  ->orWhere('flight_number', 'like', $term)
                  ->orWhere('supplier', 'like', $term);
            });
        }

        $blocks = $query->get();

        // Compute live assigned seat count per PNR directly from booking_persons
        $pnrs = $blocks->flatMap(fn ($v) => [strtoupper(trim((string) $v->pnr)), strtoupper(trim((string) $v->return_pnr))])->filter()->unique()->values();
        $assignedMap = [];
        if ($pnrs->isNotEmpty()) {
            $persons = BookingPerson::whereHas('booking', fn ($q) => $q->whereNull('deleted_at'))
                ->where(function ($q) use ($pnrs) {
                    $q->whereIn('departure_pnr', $pnrs->all())
                      ->orWhereIn('arrival_pnr', $pnrs->all());
                })
                ->get(['id', 'departure_pnr', 'arrival_pnr']);

            $blocks = $blocks->map(function ($blk) use ($persons) {
                $pnr = strtoupper(trim((string) $blk->pnr));
                $retPnr = strtoupper(trim((string) $blk->return_pnr));
                $assigned = $persons->filter(function ($p) use ($pnr, $retPnr) {
                    $dp = strtoupper(trim((string) $p->departure_pnr));
                    $ap = strtoupper(trim((string) $p->arrival_pnr));
                    return ($pnr !== '' && ($dp === $pnr || $ap === $pnr))
                        || ($retPnr !== '' && ($dp === $retPnr || $ap === $retPnr));
                })->count();
                $remaining = max(0, (int) $blk->total_seats - $assigned);
                $pct = $blk->total_seats > 0 ? min(100, (int) round(($assigned / $blk->total_seats) * 100)) : 0;
                $blk->assigned_seats = $assigned;
                $blk->remaining_seats = $remaining;
                $blk->overbooked = $assigned > (int) $blk->total_seats ? ($assigned - (int) $blk->total_seats) : 0;
                $blk->utilization_pct = $pct;
                return $blk;
            });
        } else {
            $blocks = $blocks->map(function ($blk) {
                $blk->assigned_seats = 0;
                $blk->remaining_seats = (int) $blk->total_seats;
                $blk->overbooked = 0;
                $blk->utilization_pct = 0;
                return $blk;
            });
        }

        $totals = [
            'blocks'    => $blocks->count(),
            'total'     => $blocks->sum('total_seats'),
            'assigned'  => $blocks->sum('assigned_seats'),
            'remaining' => $blocks->sum('remaining_seats'),
        ];

        $airlines = Airline::orderBy('name')->pluck('name');

        return view('flight.blocks', compact('blocks', 'totals', 'airlines', 'search'));
    }

    public function store(Request $request)
    {
        $this->authorize('flight_report_view');

        $data = $request->validate([
            'pnr'                  => 'required|string|max:40',
            'airline'              => 'nullable|string|max:120',
            'flight_number'        => 'nullable|string|max:60',
            'from_sector'          => 'nullable|string|max:30',
            'to_sector'            => 'nullable|string|max:30',
            'flight_date'          => 'nullable|date',
            'dep_time'             => 'nullable|string|max:30',
            'arr_time'             => 'nullable|string|max:30',
            'return_pnr'           => 'nullable|string|max:40',
            'return_flight_number' => 'nullable|string|max:60',
            'return_from_sector'   => 'nullable|string|max:30',
            'return_to_sector'     => 'nullable|string|max:30',
            'return_date'          => 'nullable|date',
            'return_dep_time'      => 'nullable|string|max:30',
            'return_arr_time'      => 'nullable|string|max:30',
            'total_seats'          => 'required|integer|min:1',
            'cost_per_seat'        => 'nullable|numeric|min:0',
            'supplier'             => 'nullable|string|max:150',
            'status'               => 'nullable|in:active,closed,cancelled',
            'notes'                => 'nullable|string|max:1000',
        ]);

        $data['pnr'] = strtoupper(trim($data['pnr']));
        foreach (['return_pnr', 'flight_number', 'from_sector', 'to_sector', 'return_flight_number', 'return_from_sector', 'return_to_sector'] as $f) {
            if (!empty($data[$f])) $data[$f] = strtoupper(trim($data[$f]));
        }
        $data['status'] = $data['status'] ?? 'active';

        FlightSeatBlock::create($data);

        return back()->with('success', "Seat Block PNR {$data['pnr']} added!");
    }

    public function update(Request $request, $id)
    {
        $this->authorize('flight_report_view');

        $block = FlightSeatBlock::findOrFail($id);

        $data = $request->validate([
            'pnr'                  => 'required|string|max:40',
            'airline'              => 'nullable|string|max:120',
            'flight_number'        => 'nullable|string|max:60',
            'from_sector'          => 'nullable|string|max:30',
            'to_sector'            => 'nullable|string|max:30',
            'flight_date'          => 'nullable|date',
            'dep_time'             => 'nullable|string|max:30',
            'arr_time'             => 'nullable|string|max:30',
            'return_pnr'           => 'nullable|string|max:40',
            'return_flight_number' => 'nullable|string|max:60',
            'return_from_sector'   => 'nullable|string|max:30',
            'return_to_sector'     => 'nullable|string|max:30',
            'return_date'          => 'nullable|date',
            'return_dep_time'      => 'nullable|string|max:30',
            'return_arr_time'      => 'nullable|string|max:30',
            'total_seats'          => 'required|integer|min:1',
            'cost_per_seat'        => 'nullable|numeric|min:0',
            'supplier'             => 'nullable|string|max:150',
            'status'               => 'nullable|in:active,closed,cancelled',
            'notes'                => 'nullable|string|max:1000',
        ]);

        $data['pnr'] = strtoupper(trim($data['pnr']));
        foreach (['return_pnr', 'flight_number', 'from_sector', 'to_sector', 'return_flight_number', 'return_from_sector', 'return_to_sector'] as $f) {
            if (!empty($data[$f])) $data[$f] = strtoupper(trim($data[$f]));
        }

        $block->update($data);

        return back()->with('success', "Seat Block PNR {$data['pnr']} updated!");
    }

    public function destroy($id)
    {
        $this->authorize('flight_report_view');

        $block = FlightSeatBlock::findOrFail($id);
        $pnr = $block->pnr;
        $block->delete();

        return back()->with('success', "Seat Block PNR {$pnr} removed.");
    }
}
