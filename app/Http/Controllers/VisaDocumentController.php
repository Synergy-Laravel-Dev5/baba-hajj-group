<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingPerson;
use App\Models\PersonDocument;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class VisaDocumentController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->authorize('booking_view');

        $packageType = strtolower($request->get('package_type', session('dashboard_package', 'hajj')));
        $search = trim((string) $request->get('search', ''));
        $statusFilter = $request->get('status', 'all'); // all | uploaded | pending

        $bookings = Booking::with([
            'client',
            'company',
            'package',
            'persons' => fn ($q) => $q->orderBy('id', 'asc'),
        ])
        ->where(function ($q) use ($packageType) {
            if ($packageType === 'umrah') {
                $q->whereRaw('LOWER(package_type) = ?', ['umrah']);
            } else {
                $q->whereRaw('LOWER(COALESCE(package_type, "hajj")) = ?', ['hajj']);
            }
        })
        ->get()
        ->sortBy(function ($b) {
            $pfx = trim((string) $b->booking_prefix);
            if (preg_match('/^([A-Za-z\s_-]+?)\s*(\d+)$/', $pfx, $m)) {
                return sprintf('%s_%010d_%010d', strtoupper(trim($m[1])), (int) $m[2], (int) $b->id);
            }
            return sprintf('ZZZ_%s_%010d', strtoupper($pfx), (int) $b->id);
        })
        ->values();

        $allPersonIds = $bookings->flatMap(fn ($b) => $b->persons->pluck('id'))->filter()->values();
        $docsByPerson = PersonDocument::whereIn('person_id', $allPersonIds)->get()->keyBy('person_id');

        // Filter bookings/persons while keeping all persons of a matching booking grouped line-wise
        $filteredBookings = $bookings->map(function ($b) use ($search, $statusFilter, $docsByPerson) {
            $persons = $b->persons;

            if ($statusFilter === 'uploaded') {
                $persons = $persons->filter(fn ($p) => !empty($docsByPerson->get($p->id)?->visa))->values();
            } elseif ($statusFilter === 'pending') {
                $persons = $persons->filter(fn ($p) => empty($docsByPerson->get($p->id)?->visa))->values();
            }

            if ($search !== '') {
                $term = mb_strtolower($search);
                $bookingMatches = str_contains(mb_strtolower($b->booking_prefix), $term)
                    || str_contains(mb_strtolower((string) $b->voucher_number), $term)
                    || str_contains(mb_strtolower((string) ($b->client?->name ?? '')), $term);

                if (!$bookingMatches) {
                    $persons = $persons->filter(function ($p) use ($term) {
                        return str_contains(mb_strtolower((string) $p->full_name), $term)
                            || str_contains(mb_strtolower((string) $p->passport_number), $term)
                            || str_contains(mb_strtolower((string) $p->cnic), $term);
                    })->values();
                }
            }

            $b->setRelation('filtered_persons', $persons);
            return $b;
        })->filter(fn ($b) => $b->filtered_persons->isNotEmpty())->values();

        $totalPilgrims = $filteredBookings->sum(fn ($b) => $b->filtered_persons->count());
        $uploadedCount = $filteredBookings->sum(function ($b) use ($docsByPerson) {
            return $b->filtered_persons->filter(fn ($p) => !empty($docsByPerson->get($p->id)?->visa))->count();
        });
        $pendingCount = $totalPilgrims - $uploadedCount;

        return view('documents.visa', [
            'bookings'       => $filteredBookings,
            'docsByPerson'   => $docsByPerson,
            'packageType'    => $packageType,
            'search'         => $search,
            'statusFilter'   => $statusFilter,
            'totalPilgrims'  => $totalPilgrims,
            'uploadedCount'  => $uploadedCount,
            'pendingCount'   => $pendingCount,
            'totalBookings'  => $filteredBookings->count(),
        ]);
    }

    public function upload(Request $request, $personId)
    {
        $this->authorize('booking_edit');

        $person = BookingPerson::findOrFail($personId);

        $request->validate([
            'visa_file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        $uploadDir = public_path('uploads/visa_documents');
        if (!file_exists($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        $doc = PersonDocument::firstOrNew(['person_id' => $person->id]);
        $doc->booking_id = $person->booking_id;

        if (!empty($doc->visa) && file_exists(public_path($doc->visa))) {
            @unlink(public_path($doc->visa));
        }

        $file = $request->file('visa_file');
        $filename = 'visa_' . $person->booking_id . '_' . $person->id . '_' . time() . '.' . $file->getClientOriginalExtension();
        $file->move($uploadDir, $filename);
        $relativePath = 'uploads/visa_documents/' . $filename;

        $doc->visa = $relativePath;
        $doc->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => "Visa uploaded for {$person->full_name}!",
                'file_url' => asset($relativePath),
                'path'     => $relativePath,
            ]);
        }

        return back()->with('success', "Visa document uploaded for {$person->full_name}!");
    }

    public function destroy(Request $request, $personId)
    {
        $this->authorize('booking_edit');

        $person = BookingPerson::findOrFail($personId);
        $doc = PersonDocument::where('person_id', $person->id)->first();

        if ($doc && !empty($doc->visa)) {
            if (file_exists(public_path($doc->visa))) {
                @unlink(public_path($doc->visa));
            }
            $doc->visa = null;
            $doc->save();
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Visa removed for {$person->full_name}.",
            ]);
        }

        return back()->with('success', "Visa document removed for {$person->full_name}.");
    }
}
