<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingTransport;
use App\Models\Route as TransportRoute;
use App\Models\TravelRoute;
use App\Models\Vehicle;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class TransportAllocationController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->authorize('booking_view');

        $packageType = strtolower($request->get('package_type', session('dashboard_package', 'hajj')));
        $search = trim((string) $request->get('search', ''));
        $statusFilter = $request->get('status', 'all'); // all | allocated | pending

        $query = Booking::with(['client', 'company', 'package', 'persons', 'transports'])
            ->where(function ($q) use ($packageType) {
                if ($packageType === 'umrah') {
                    $q->whereRaw('LOWER(package_type) = ?', ['umrah']);
                } else {
                    $q->whereRaw('LOWER(COALESCE(package_type, "hajj")) = ?', ['hajj']);
                }
            });

        $bookings = $query->get()->sortBy(function ($b) {
            $pfx = trim((string) $b->booking_prefix);
            if (preg_match('/^([A-Za-z\s_-]+?)\s*(\d+)$/', $pfx, $m)) {
                return sprintf('%s_%010d_%010d', strtoupper(trim($m[1])), (int) $m[2], (int) $b->id);
            }
            return sprintf('ZZZ_%s_%010d', strtoupper($pfx), (int) $b->id);
        })->values();

        if ($search !== '') {
            $term = mb_strtolower($search);
            $bookings = $bookings->filter(function ($b) use ($term) {
                return str_contains(mb_strtolower($b->booking_prefix), $term)
                    || str_contains(mb_strtolower((string) $b->voucher_number), $term)
                    || str_contains(mb_strtolower((string) ($b->client?->name ?? '')), $term)
                    || $b->persons->contains(fn ($p) => str_contains(mb_strtolower((string) $p->full_name), $term));
            })->values();
        }

        if ($statusFilter === 'allocated') {
            $bookings = $bookings->filter(fn ($b) => $b->transports->isNotEmpty())->values();
        } elseif ($statusFilter === 'pending') {
            $bookings = $bookings->filter(fn ($b) => $b->transports->isEmpty())->values();
        }

        $totalBookings = $bookings->count();
        $allocatedCount = $bookings->filter(fn ($b) => $b->transports->isNotEmpty())->count();
        $pendingCount = $totalBookings - $allocatedCount;
        $totalSegments = $bookings->sum(fn ($b) => $b->transports->count());

        $routes = TransportRoute::where('status', 'active')->orderBy('start_place')->get();
        if ($routes->isEmpty()) {
            $routes = TransportRoute::orderBy('start_place')->get();
        }
        $travelRoutes = TravelRoute::where('status', 'active')->orderBy('name')->get();
        if ($travelRoutes->isEmpty()) {
            $travelRoutes = TravelRoute::orderBy('name')->get();
        }
        $vehicles = Vehicle::where('status', 'active')->orderBy('vehicle_type')->orderBy('brand_name')->get();
        if ($vehicles->isEmpty()) {
            $vehicles = Vehicle::orderBy('vehicle_type')->orderBy('brand_name')->get();
        }

        return view('transport.allocation', compact(
            'bookings',
            'packageType',
            'search',
            'statusFilter',
            'totalBookings',
            'allocatedCount',
            'pendingCount',
            'totalSegments',
            'routes',
            'travelRoutes',
            'vehicles'
        ));
    }

    public function store(Request $request, $bookingId)
    {
        $this->authorize('booking_edit');

        $booking = Booking::findOrFail($bookingId);

        $validated = $request->validate([
            'route'          => 'required|string|max:255',
            'transport_type' => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:1000',
        ]);

        BookingTransport::create([
            'booking_id'     => $booking->id,
            'route'          => trim($validated['route']),
            'transport_type' => !empty($validated['transport_type']) ? trim($validated['transport_type']) : 'bus',
            'notes'          => isset($validated['notes']) ? trim($validated['notes']) : null,
        ]);

        logUserActivity('Transport Allocated', "Booking: {$booking->booking_prefix} | Route: {$validated['route']}", $booking->id, 'Booking');

        return back()->with('success', "Transport allocated for {$booking->booking_prefix} successfully!");
    }

    public function update(Request $request, $id)
    {
        $this->authorize('booking_edit');

        $transport = BookingTransport::findOrFail($id);

        $validated = $request->validate([
            'route'          => 'required|string|max:255',
            'transport_type' => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:1000',
        ]);

        $transport->update([
            'route'          => trim($validated['route']),
            'transport_type' => !empty($validated['transport_type']) ? trim($validated['transport_type']) : 'bus',
            'notes'          => isset($validated['notes']) ? trim($validated['notes']) : null,
        ]);

        return back()->with('success', 'Transport allocation updated!');
    }

    public function destroy($id)
    {
        $this->authorize('booking_edit');

        $transport = BookingTransport::findOrFail($id);
        $transport->delete();

        return back()->with('success', 'Transport allocation removed!');
    }
}
