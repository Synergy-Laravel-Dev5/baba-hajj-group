<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Client;
use App\Models\Company;
use App\Models\Package;
use App\Models\Transaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class BookingController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->authorize('booking_view');
        $package = 'hajj';

        $activeYear = (int) active_hajj_year();
        $selectedYear = $request->has('year') ? ($request->year === 'all' ? 'all' : (int)$request->year) : (int)session('dashboard_year', $activeYear);
        $year = $selectedYear;

        // Save selected package context to session
        session(['dashboard_package' => 'hajj']);

        $query = Booking::with(['client', 'company', 'package', 'persons'])
            ->where(function ($q) {
                $q->whereRaw('LOWER(COALESCE(package_type, "hajj")) = ?', ['hajj']);
            });

        if ($selectedYear !== 'all') {
            $query->where('package_year', $selectedYear);
        }

        if ($request->filled('prefix')) {
            $pfx = trim($request->prefix);
            $query->whereHas('persons', function ($pq) use ($pfx) {
                $pq->where('hb_number', 'like', '%' . $pfx . '%');
            });
        }

        if ($request->filled('package_id')) {
            $query->where('package_id', $request->package_id);
        }

        $bookings = $query->orderBy('id', 'asc')->get()->sortBy(function ($b) {
            $pfx = trim((string) $b->booking_prefix);
            if (preg_match('/^([A-Za-z\s_-]+?)\s*(\d+)$/', $pfx, $m)) {
                return sprintf('%s_%010d_%010d', strtoupper(trim($m[1])), (int) $m[2], (int) $b->id);
            }
            return sprintf('ZZZ_%s_%010d', strtoupper($pfx), (int) $b->id);
        })->values();

        $hajjCount = $bookings->count();
        $trashCount = Booking::onlyTrashed()->count();

        $totalPax = $bookings->sum(function ($b) {
            return max($b->persons->count(), (int)($b->no_of_pax ?: 0));
        });

        $allSeasons = \App\Models\HajjSeason::orderByDesc('year')->get();

        $allPackages = \App\Models\Package::where(function ($q) {
            $q->where('package_type', 'hajj')
              ->orWhereNull('package_type')
              ->orWhere('package_type', '');
        })
        ->orWhereIn('id', Booking::whereNotNull('package_id')->pluck('package_id'))
        ->orderBy('id', 'desc')
        ->get();

        // Map each package to its booked prefixes
        $packagePrefixesMap = [];
        foreach ($allPackages as $pkg) {
            $pfxList = \App\Models\BookingPerson::whereHas('booking', function ($bq) use ($pkg) {
                $bq->where('package_id', $pkg->id);
            })
            ->whereNotNull('hb_number')
            ->where('hb_number', '!=', '')
            ->pluck('hb_number')
            ->map(function ($val) {
                return \App\Models\BookingPerson::formatHbNumber($val);
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

            // Include prefixes from active bookings
            $pkgBookings = $bookings->where('package_id', $pkg->id);
            foreach ($pkgBookings as $pb) {
                $pfx = $pb->booking_prefix;
                if (!empty($pfx) && !in_array($pfx, $pfxList)) {
                    $pfxList[] = $pfx;
                }
            }
            sort($pfxList);

            $packagePrefixesMap[$pkg->id] = $pfxList;
        }

        $allPrefixes = \App\Models\BookingPerson::whereNotNull('hb_number')
            ->where('hb_number', '!=', '')
            ->whereHas('booking')
            ->pluck('hb_number')
            ->map(function ($val) {
                return \App\Models\BookingPerson::formatHbNumber($val);
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        foreach ($bookings as $b) {
            $pfx = $b->booking_prefix;
            if (!empty($pfx) && !in_array($pfx, $allPrefixes)) {
                $allPrefixes[] = $pfx;
            }
        }
        sort($allPrefixes);

        $selectedPackageId = $request->get('package_id');
        $selectedPrefix    = $request->get('prefix');

        return view('booking.index', compact(
            'bookings', 'trashCount', 'package', 'year', 'totalPax',
            'hajjCount', 'allPrefixes', 'allPackages', 'packagePrefixesMap',
            'selectedPackageId', 'selectedPrefix', 'allSeasons'
        ));
    }

    public function getNextPackageCode(Request $request)
    {
        $packageId = $request->get('package_id');
        $excludeBookingId = $request->get('exclude_booking_id');
        $code = Booking::generateNextPackageBookingCode(
            $packageId ? (int) $packageId : null,
            $excludeBookingId ? (int) $excludeBookingId : null
        );
        return response()->json(['code' => $code]);
    }

    public function create(Request $request)
    {
        $this->authorize('booking_create');
        $packageType = strtolower($request->get('package_type', session('dashboard_package', 'hajj')));
        if (!in_array($packageType, ['hajj', 'umrah'])) {
            $packageType = 'hajj';
        }

        $clients   = Client::where('status', 'active')->get();
        $companies = Company::all();
        $years     = [date('Y'), date('Y') + 1, date('Y') + 2];
        $airlines  = \App\Models\Airline::all();
        $hotels    = \App\Models\Hotel::all();
        $roomTypes = \App\Models\RoomType::where('status', 'active')->orderBy('capacity')->get();

        $packages = Package::with(['accommodations', 'transportFlights', 'transports', 'transportTrains'])
            ->where(function ($q) use ($packageType) {
                if ($packageType === 'hajj') {
                    $q->where('package_type', 'hajj')
                      ->orWhereNull('package_type')
                      ->orWhere('package_type', '');
                } else {
                    $q->where('package_type', 'umrah');
                }
            })
            ->latest()
            ->get();

        foreach ($packages as $pkg) {
            $pkg->next_booking_code = \App\Models\Booking::generateNextPackageBookingCode($pkg->id);
        }

        $nextHbNumber = \App\Models\BookingPerson::generateNextHbNumber();
        $nextHajjId   = \App\Models\BookingPerson::generateNextHajjId();
        $vehicles  = \App\Models\Vehicle::where('status', 'active')->orderBy('vehicle_type')->orderBy('brand_name')->get();
        if ($vehicles->isEmpty()) {
            $vehicles = \App\Models\Vehicle::all();
        }
        $routes = \App\Models\Route::where('status', 'active')->orderBy('start_place')->get();
        if ($routes->isEmpty()) {
            $routes = \App\Models\Route::all();
        }
        $travelRoutes = \App\Models\TravelRoute::where('status', 'active')->orderBy('name')->get();
        if ($travelRoutes->isEmpty()) {
            $travelRoutes = \App\Models\TravelRoute::all();
        }
        $mealPlans = \App\Models\MealPlan::where('status', 'active')->orderBy('name')->get();
        if ($mealPlans->isEmpty()) {
            $mealPlans = \App\Models\MealPlan::all();
        }

        return view('booking.create', compact('clients', 'companies', 'years', 'airlines', 'hotels', 'roomTypes', 'packages', 'packageType', 'nextHbNumber', 'nextHajjId', 'vehicles', 'routes', 'travelRoutes', 'mealPlans'));
    }

    public function store(Request $request)
    {
        $this->authorize('booking_create');

        // Sanitize package_type to lowercase before validation
        if ($request->has('package_type')) {
            $request->merge(['package_type' => strtolower(trim((string)$request->package_type)) ?: 'hajj']);
        }

        $request->validate([
            'booking_for'     => 'required|in:client,company',
            'client_id'       => 'required_if:booking_for,client|nullable|exists:clients,id',
            'company_id'      => 'required_if:booking_for,company|nullable|exists:companies,id',
            'care_of'         => 'required|string|max:255',
            'cnic'            => 'required|string|max:50',
            'no_of_pax'       => 'required|integer|min:1',
            'package_id'      => 'nullable|exists:packages,id',
            'package_type'    => 'nullable|in:umrah,hajj,other',
            'camp'            => 'nullable|string|max:150',
            'qurbani_option'  => 'nullable|string|max:100',
            'qurbani_qty'     => 'nullable|integer|min:0',
            'qurbani_charges' => 'nullable|numeric|min:0',
        ]);

        // Calculate actual booking pax count
        $paxCount = 0;
        if ($request->has('persons') && is_array($request->persons)) {
            foreach ($request->persons as $p) {
                $name = !empty($p['full_name']) ? trim($p['full_name']) : trim(($p['given_name'] ?? '') . ' ' . ($p['surname'] ?? ''));
                if (!empty($name) || !empty($p['passport_number'])) {
                    $paxCount++;
                }
            }
        }
        if ($paxCount === 0) {
            $paxCount = max(1, (int) ($request->no_of_pax ?: 1));
        }

        // Validate Room Capacities - Block if room is full
        if ($request->has('hotels') && is_array($request->hotels)) {
            foreach ($request->hotels as $hotel) {
                $hotelName = trim($hotel['hotel_name'] ?? '');
                $roomNumber = trim($hotel['room_number'] ?? '');
                $roomType = $hotel['room_type'] ?? null;
                $checkIn = !empty($hotel['check_in']) ? $hotel['check_in'] : null;
                $checkOut = !empty($hotel['check_out']) ? $hotel['check_out'] : null;
                $location = $hotel['location'] ?? null;

                if (!empty($hotelName) && !empty($roomNumber)) {
                    $occ = \App\Models\HotelRoomCapacity::getRoomOccupancy($hotelName, $roomNumber, $roomType, $checkIn, $checkOut, null, $location);

                    if (($occ['occupied_beds'] + $paxCount) > $occ['capacity']) {
                        $available = max(0, $occ['capacity'] - $occ['occupied_beds']);
                        $errorMsg = "Cannot create booking: Room {$roomNumber} at {$hotelName} is FULL! (Capacity: {$occ['capacity']} beds, Already Booked: {$occ['occupied_beds']} beds, Available: {$available} beds, Booking Pax: {$paxCount}). Please select a different room or increase bed capacity in the Rooming List report.";
                        return back()->withInput()->with('error', $errorMsg);
                    }
                }
            }
        }

        $clientId  = $request->client_id ?: null;
        $companyId = $request->company_id ?: null;

        $packageCost    = (float) ($request->package_cost ?? 0);
        $noOfPax        = max(1, (int) ($request->no_of_pax ?: 1));
        $visaCharges    = (float) ($request->visa_charges ?? 0);
        $flightCharges      = (float) ($request->flight_charges ?? 0);
        $flightChargesLess  = (float) ($request->flight_charges_less ?? 0);
        $otherCharges       = (float) ($request->other_charges ?? 0);
        $qurbaniCharges     = (float) ($request->qurbani_charges ?? 0);
        $discount           = (float) ($request->discount ?? 0);
        $commission         = (float) ($request->commission ?? 0);
        $totalReceived      = (float) ($request->total_received ?? 0);

        $total = ($packageCost * $noOfPax)
            + $visaCharges
            + $flightCharges
            + $otherCharges
            + $qurbaniCharges
            - $discount
            - $flightChargesLess;
        $balance = $total - $totalReceived;

        $bookingData = array_merge(
            $request->except(['persons', 'hotels', 'transports', 'visas', 'flight_persons', '_token']),
            [
                'package_id'          => $request->package_id ?: null,
                'package_year'        => (int) active_hajj_year(),
                'booking_for'         => 'client',
                'client_id'           => $clientId,
                'company_id'          => $companyId,
                'package_type'        => $request->package_type ?? 'hajj',
                'camp'                => $request->camp ?: null,
                'room_breakdown'      => $request->room_breakdown ?: null,
                'qurbani_option'      => $request->qurbani_option ?? 'not_included',
                'qurbani_qty'         => (int) ($request->qurbani_qty ?? 0),
                'qurbani_charges'     => $qurbaniCharges,
                'package_cost'        => $packageCost,
                'no_of_pax'           => $noOfPax,
                'visa_charges'        => $visaCharges,
                'flight_charges'      => $flightCharges,
                'flight_charges_less' => $flightChargesLess,
                'other_charges'   => $otherCharges,
                'discount'        => $discount,
                'commission'      => $commission,
                'total_received'  => $totalReceived,
                'total_amount'    => $total,
                'balance'         => $balance,
                'remarks'         => $request->remarks ?: null,
                'costing_notes'   => $request->costing_notes ?: null,
                'flight_sectors'  => array_values($request->input('flight_sectors', [])),
                'flight_persons'  => array_values($request->input('flight_persons', [])),
                'departure_date'  => !empty($request->departure_date) ? $request->departure_date : null,
                'arrival_date'    => !empty($request->arrival_date) ? $request->arrival_date : null,
                'departure_time'  => !empty($request->departure_time) ? $request->departure_time : null,
                'arrival_time'    => !empty($request->arrival_time) ? $request->arrival_time : null,
                'departure_flight'  => $request->departure_flight ?: null,
                'departure_airline' => $request->departure_airline ?: null,
                'departure_pnr'     => $request->departure_pnr ?: null,
                'arrival_flight'    => $request->arrival_flight ?: null,
                'arrival_airline'   => $request->arrival_airline ?: null,
                'arrival_pnr'       => $request->arrival_pnr ?: null,
                'visa_dob'        => !empty($request->visa_dob) ? $request->visa_dob : null,
            ]
        );

        $plainAppPassword = '123456@';
        $bookingData['app_password'] = \Illuminate\Support\Facades\Hash::make($plainAppPassword);
        $bookingData['app_password_plain'] = $plainAppPassword;

        // Auto-generate sequential invoice number if not already set
        if (empty($bookingData['voucher_number'])) {
            $bookingData['voucher_number'] = Booking::generateNextInvoiceNo();
        }

        DB::beginTransaction();
        try {
            $booking = Booking::create($bookingData);

            if ($request->has('persons') && is_array($request->persons)) {
                $uploadDir = public_path('uploads/booking_persons');
                if (!file_exists($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }

                // Determine unified booking code (e.g. AZ 01, AZ 02) for all persons in this booking
                $bookingHbNumber = $request->booking_code;
                if (empty($bookingHbNumber) && !empty($booking->package_id)) {
                    $bookingHbNumber = \App\Models\Booking::generateNextPackageBookingCode($booking->package_id);
                }
                if (empty($bookingHbNumber)) {
                    foreach ($request->persons as $p) {
                        if (!empty($p['hb_number'])) {
                            $bookingHbNumber = trim($p['hb_number']);
                            break;
                        }
                    }
                }
                if (empty($bookingHbNumber)) {
                    $bookingHbNumber = 'AZ 01';
                }

                foreach ($request->persons as $index => $person) {
                    $name = !empty($person['full_name']) ? trim($person['full_name']) : trim(($person['given_name'] ?? '') . ' ' . ($person['surname'] ?? ''));
                    if (!empty($name) || !empty($person['passport_number'])) {
                        $personData = $person;
                        $personData['full_name'] = $name ?: 'Passenger';
                        $personData['given_name'] = !empty($person['given_name']) ? trim($person['given_name']) : null;
                        $personData['surname'] = !empty($person['surname']) ? trim($person['surname']) : null;
                        $personData['hb_number'] = $bookingHbNumber;
                        if (!empty($person['hajj_id'])) {
                            $personData['hajj_id'] = \App\Models\BookingPerson::formatHajjId($person['hajj_id']);
                        } else {
                            $personData['hajj_id'] = \App\Models\BookingPerson::generateNextHajjId();
                        }
                        $issueDate = !empty($person['date_of_issue']) ? $person['date_of_issue'] : (!empty($person['passport_issue_date']) ? $person['passport_issue_date'] : null);
                        $personData['date_of_issue'] = $issueDate;
                        $personData['passport_issue_date'] = $issueDate;
                        $personData['dob'] = !empty($person['dob']) ? $person['dob'] : null;
                        $personData['passport_expiry_date'] = !empty($person['passport_expiry_date']) ? $person['passport_expiry_date'] : null;

                        $personData['ticket_status'] = !empty($person['ticket_status']) ? $person['ticket_status'] : 'on_ticket';

                        if ($request->hasFile("persons.{$index}.photo")) {
                            try {
                                $file = $request->file("persons.{$index}.photo");
                                $filename = time() . '_' . $index . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move($uploadDir, $filename);
                                $personData['photo'] = 'uploads/booking_persons/' . $filename;
                            } catch (\Throwable $fe) {
                                Log::warning('Person photo upload skipped: ' . $fe->getMessage());
                            }
                        }

                        if ($request->hasFile("persons.{$index}.passport_image")) {
                            try {
                                $pFile = $request->file("persons.{$index}.passport_image");
                                $pFilename = 'pass_' . time() . '_' . $index . '_' . uniqid() . '.' . $pFile->getClientOriginalExtension();
                                $pFile->move($uploadDir, $pFilename);
                                $personData['passport_image'] = 'uploads/booking_persons/' . $pFilename;
                            } catch (\Throwable $pe) {
                                Log::warning('Person passport upload skipped: ' . $pe->getMessage());
                            }
                        }

                        if ($request->hasFile("persons.{$index}.medical_document")) {
                            try {
                                $mFile = $request->file("persons.{$index}.medical_document");
                                $mFilename = 'med_' . time() . '_' . $index . '_' . uniqid() . '.' . $mFile->getClientOriginalExtension();
                                $mFile->move($uploadDir, $mFilename);
                                $personData['medical_document'] = 'uploads/booking_persons/' . $mFilename;
                            } catch (\Throwable $me) {
                                Log::warning('Person medical doc upload skipped: ' . $me->getMessage());
                            }
                        }

                        if ($request->hasFile("persons.{$index}.id_document")) {
                            try {
                                $idFile = $request->file("persons.{$index}.id_document");
                                $idFilename = 'id_' . time() . '_' . $index . '_' . uniqid() . '.' . $idFile->getClientOriginalExtension();
                                $idFile->move($uploadDir, $idFilename);
                                $personData['id_document'] = 'uploads/booking_persons/' . $idFilename;
                            } catch (\Throwable $ie) {
                                Log::warning('Person id doc upload skipped: ' . $ie->getMessage());
                            }
                        }

                        if (!empty($person['portal_password'])) {
                            $personData['portal_password'] = $person['portal_password'];
                        }

                        unset($personData['existing_photo'], $personData['existing_passport_image'], $personData['existing_medical_document'], $personData['existing_id_document'], $personData['father_name']);
                        $createdPerson = $booking->persons()->create($personData);

                        \App\Models\PersonDocument::updateOrCreate(
                            ['person_id' => $createdPerson->id],
                            [
                                'booking_id'  => $booking->id,
                                'passport'    => $createdPerson->passport_image,
                                'medical'     => $createdPerson->medical_document,
                                'id_document' => $createdPerson->id_document,
                                'nic_front'   => $createdPerson->id_document,
                                'password'    => $createdPerson->portal_password,
                            ]
                        );
                    }
                }
            }

            // Ensure booking always has person records matching no_of_pax with assigned prefix
            if ($booking->persons()->count() === 0) {
                $bookingHbNumber = $request->booking_code;
                if (empty($bookingHbNumber) && !empty($booking->package_id)) {
                    $bookingHbNumber = \App\Models\Booking::generateNextPackageBookingCode($booking->package_id, $booking->id);
                }
                if (empty($bookingHbNumber)) {
                    $bookingHbNumber = $booking->booking_prefix ?: 'AZ 01';
                }

                $paxCount = max(1, (int) ($booking->no_of_pax ?: 1));
                $clientName = $booking->client?->name ?? ($booking->company?->company_name ?? 'Passenger 1');

                for ($i = 0; $i < $paxCount; $i++) {
                    $pName = ($i === 0) ? $clientName : ('Passenger ' . ($i + 1));
                    $pPhone = ($i === 0) ? ($booking->phone ?? $booking->client?->phone) : null;
                    $pCnic = ($i === 0) ? ($booking->cnic ?? $booking->client?->cnic) : null;

                    $createdP = $booking->persons()->create([
                        'full_name'     => $pName,
                        'phone'         => $pPhone,
                        'cnic'          => $pCnic,
                        'hb_number'     => $bookingHbNumber,
                        'hajj_id'       => \App\Models\BookingPerson::generateNextHajjId(),
                        'ticket_status' => 'on_ticket',
                    ]);

                    \App\Models\PersonDocument::updateOrCreate(
                        ['person_id' => $createdP->id],
                        [
                            'booking_id' => $booking->id,
                        ]
                    );
                }
            }

            if ($request->has('hotels') && is_array($request->hotels)) {
                foreach ($request->hotels as $hotel) {
                    if (!empty($hotel['hotel_name'])) {
                        $hotelData = $hotel;
                        $hotelData['no_of_rooms'] = (!empty($hotel['no_of_rooms']) && is_numeric($hotel['no_of_rooms'])) ? (int)$hotel['no_of_rooms'] : 1;
                        $hotelData['no_of_nights'] = (!empty($hotel['no_of_nights']) && is_numeric($hotel['no_of_nights'])) ? (int)$hotel['no_of_nights'] : 1;
                        $hotelData['check_in'] = !empty($hotel['check_in']) ? $hotel['check_in'] : null;
                        $hotelData['check_out'] = !empty($hotel['check_out']) ? $hotel['check_out'] : null;
                        $hotelData['room_type'] = !empty($hotel['room_type']) ? $hotel['room_type'] : 'quad';
                        $hotelData['room_number'] = !empty($hotel['room_number']) ? trim($hotel['room_number']) : null;
                        $hotelData['gender'] = !empty($hotel['gender']) ? trim($hotel['gender']) : 'Any';
                        $hotelData['location'] = !empty($hotel['location']) ? $hotel['location'] : 'makkah';
                        $hotelData['allotment_basis'] = !empty($hotel['allotment_basis']) ? $hotel['allotment_basis'] : 'room';
                        $hotelData['meal_plan'] = !empty($hotel['meal_plan']) ? $hotel['meal_plan'] : 'Half Board';
                        $hotelData['hijri_check_in'] = !empty($hotel['hijri_check_in']) ? trim($hotel['hijri_check_in']) : null;
                        $hotelData['hijri_check_out'] = !empty($hotel['hijri_check_out']) ? trim($hotel['hijri_check_out']) : null;
                        if ($hotelData['allotment_basis'] === 'bed') {
                            $hotelData['no_of_beds'] = (!empty($hotel['no_of_beds']) && is_numeric($hotel['no_of_beds'])) ? (int)$hotel['no_of_beds'] : (int)$hotelData['no_of_rooms'];
                        } else {
                            $hotelData['no_of_beds'] = (!empty($hotel['no_of_beds']) && is_numeric($hotel['no_of_beds'])) ? (int)$hotel['no_of_beds'] : 0;
                        }
                        unset($hotelData['hotel_voucher']);
                        $booking->hotels()->create($hotelData);
                    }
                }
            }

            if ($request->has('transports') && is_array($request->transports)) {
                foreach ($request->transports as $transport) {
                    if (!empty($transport['route'])) {
                        $tData = $transport;
                        $tData['transport_type'] = !empty($transport['transport_type']) ? $transport['transport_type'] : 'bus';
                        $tData['notes'] = $transport['notes'] ?? null;
                        $booking->transports()->create($tData);
                    }
                }
            }

            if ($request->has('visas') && is_array($request->visas)) {
                foreach ($request->visas as $visa) {
                    if (!empty($visa['passport_number']) || !empty($visa['given_name'])) {
                        $vData = $visa;
                        $vData['status'] = !empty($visa['status']) ? $visa['status'] : 'pending';
                        $vData['date_of_birth'] = !empty($visa['date_of_birth']) ? $visa['date_of_birth'] : null;
                        $booking->visas()->create($vData);
                    }
                }
            }

            logUserActivity(
                'Booking Created',
                'Type: ' . $request->booking_for . ' | Package: ' . $booking->package_type . ' | Total: ' . $booking->total_amount,
                $booking->id,
                'Booking'
            );

            DB::commit();

            return redirect()->route('booking.index', ['package' => $booking->package_type])
                ->with('success', ucfirst($booking->package_type) . ' Booking created successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Booking store error: ' . $e->getMessage(), [
                'exception' => $e,
                'trace'     => $e->getTraceAsString(),
            ]);
            return back()->withInput()->with('error', 'Booking save failed: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $this->authorize('booking_view');
        $booking = Booking::with(['client', 'company', 'package', 'persons', 'hotels', 'transports', 'visas'])->findOrFail($id);
        return view('booking.show', compact('booking'));
    }

    public function edit($id, Request $request)
    {
        $this->authorize('booking_edit');
        $booking     = Booking::with(['package', 'persons', 'hotels', 'transports', 'visas', 'auditLogs.user'])->findOrFail($id);
        $packageType = strtolower($request->get('package_type', $booking->package_type ?: session('dashboard_package', 'hajj')));
        if (!in_array($packageType, ['hajj', 'umrah'])) {
            $packageType = 'hajj';
        }

        $clients   = Client::where('status', 'active')->get();
        $companies = Company::all();
        $years     = [date('Y'), date('Y') + 1, date('Y') + 2];
        $airlines  = \App\Models\Airline::all();
        $hotels    = \App\Models\Hotel::all();
        $roomTypes = \App\Models\RoomType::where('status', 'active')->orderBy('capacity')->get();

        $packages = Package::with(['accommodations', 'transportFlights', 'transports', 'transportTrains'])
            ->where(function ($q) use ($packageType, $booking) {
                if ($packageType === 'hajj') {
                    $q->where(function ($sq) {
                        $sq->where('package_type', 'hajj')
                           ->orWhereNull('package_type')
                           ->orWhere('package_type', '');
                    });
                } else {
                    $q->where('package_type', 'umrah');
                }
                if ($booking->package_id) {
                    $q->orWhere('id', $booking->package_id);
                }
            })
            ->latest()
            ->get();

        foreach ($packages as $pkg) {
            $pkg->next_booking_code = \App\Models\Booking::generateNextPackageBookingCode($pkg->id, $booking->id);
        }

        $transactionsPaid = Transaction::where('client_id', $booking->client_id)
            ->where('status', 'confirmed')
            ->sum('amount');

        $bookingHbNumber = $booking->persons->pluck('hb_number')->filter()->first();
        if (empty($bookingHbNumber) && $booking->package_id) {
            $bookingHbNumber = \App\Models\Booking::generateNextPackageBookingCode($booking->package_id, $booking->id);
        }
        if (empty($bookingHbNumber)) {
            $bookingHbNumber = 'AZ 01';
        }
        $vehicles  = \App\Models\Vehicle::where('status', 'active')->orderBy('vehicle_type')->orderBy('brand_name')->get();
        if ($vehicles->isEmpty()) {
            $vehicles = \App\Models\Vehicle::all();
        }
        $routes = \App\Models\Route::where('status', 'active')->orderBy('start_place')->get();
        if ($routes->isEmpty()) {
            $routes = \App\Models\Route::all();
        }
        $travelRoutes = \App\Models\TravelRoute::where('status', 'active')->orderBy('name')->get();
        if ($travelRoutes->isEmpty()) {
            $travelRoutes = \App\Models\TravelRoute::all();
        }
        $mealPlans = \App\Models\MealPlan::where('status', 'active')->orderBy('name')->get();
        if ($mealPlans->isEmpty()) {
            $mealPlans = \App\Models\MealPlan::all();
        }
        $nextHajjId = \App\Models\BookingPerson::generateNextHajjId();
        $visaDocsByPerson = \App\Models\PersonDocument::where('booking_id', $booking->id)->get()->keyBy('person_id');

        return view('booking.edit', compact('booking', 'clients', 'companies', 'years', 'transactionsPaid', 'airlines', 'hotels', 'roomTypes', 'packages', 'packageType', 'bookingHbNumber', 'nextHajjId', 'vehicles', 'routes', 'travelRoutes', 'mealPlans', 'visaDocsByPerson'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('booking_edit');
        $booking = Booking::findOrFail($id);

        // Sanitize package_type to lowercase before validation
        if ($request->has('package_type')) {
            $request->merge(['package_type' => strtolower(trim((string)$request->package_type)) ?: 'hajj']);
        }

        $request->validate([
            'booking_for'     => 'required|in:client,company',
            'client_id'       => 'required_if:booking_for,client|nullable|exists:clients,id',
            'company_id'      => 'required_if:booking_for,company|nullable|exists:companies,id',
            'care_of'         => 'required|string|max:255',
            'cnic'            => 'required|string|max:50',
            'no_of_pax'       => 'required|integer|min:1',
            'package_id'      => 'nullable|exists:packages,id',
            'package_type'    => 'nullable|in:umrah,hajj,other',
            'camp'            => 'nullable|string|max:150',
            'qurbani_option'  => 'nullable|string|max:100',
            'qurbani_qty'     => 'nullable|integer|min:0',
            'qurbani_charges' => 'nullable|numeric|min:0',
        ]);

        // Calculate actual booking pax count
        $paxCount = 0;
        if ($request->has('persons') && is_array($request->persons)) {
            foreach ($request->persons as $p) {
                $name = !empty($p['full_name']) ? trim($p['full_name']) : trim(($p['given_name'] ?? '') . ' ' . ($p['surname'] ?? ''));
                if (!empty($name) || !empty($p['passport_number'])) {
                    $paxCount++;
                }
            }
        }
        if ($paxCount === 0) {
            $paxCount = max(1, (int) ($request->no_of_pax ?: 1));
        }

        // Validate Room Capacities - Block if room is full
        if ($request->has('hotels') && is_array($request->hotels)) {
            foreach ($request->hotels as $h) {
                $hotelName = trim($h['hotel_name'] ?? '');
                $roomNumber = trim($h['room_number'] ?? '');
                $roomType = $h['room_type'] ?? null;
                $checkIn = !empty($h['check_in']) ? $h['check_in'] : null;
                $checkOut = !empty($h['check_out']) ? $h['check_out'] : null;
                $location = $h['location'] ?? null;

                if (!empty($hotelName) && !empty($roomNumber)) {
                    $occ = \App\Models\HotelRoomCapacity::getRoomOccupancy($hotelName, $roomNumber, $roomType, $checkIn, $checkOut, $booking->id, $location);

                    if (($occ['occupied_beds'] + $paxCount) > $occ['capacity']) {
                        $available = max(0, $occ['capacity'] - $occ['occupied_beds']);
                        $errorMsg = "Cannot update booking: Room {$roomNumber} at {$hotelName} is FULL! (Capacity: {$occ['capacity']} beds, Already Booked: {$occ['occupied_beds']} beds, Available: {$available} beds, Booking Pax: {$paxCount}). Please select a different room or increase bed capacity in the Rooming List report.";
                        return back()->withInput()->with('error', $errorMsg);
                    }
                }
            }
        }

        $clientId  = $request->client_id ?: null;
        $companyId = $request->company_id ?: null;

        $packageCost    = (float) ($request->package_cost ?? 0);
        $noOfPax        = max(1, (int) ($request->no_of_pax ?: 1));
        $visaCharges        = (float) ($request->visa_charges ?? 0);
        $flightCharges      = (float) ($request->flight_charges ?? 0);
        $flightChargesLess  = (float) ($request->flight_charges_less ?? 0);
        $otherCharges       = (float) ($request->other_charges ?? 0);
        $qurbaniCharges     = (float) ($request->qurbani_charges ?? 0);
        $discount           = (float) ($request->discount ?? 0);
        $commission         = (float) ($request->commission ?? 0);
        $totalReceived      = (float) ($request->total_received ?? 0);

        $total = ($packageCost * $noOfPax)
            + $visaCharges
            + $flightCharges
            + $otherCharges
            + $qurbaniCharges
            - $discount
            - $flightChargesLess;
        $balance = $total - $totalReceived;


        $bookingData = array_merge(
            $request->except([
                'persons',
                'hotels',
                'transports',
                'visas',
                'flight_persons',
                '_token',
                '_method',
                'app_password',
                'app_password_plain'
            ]),
            [
                'package_id'          => $request->package_id ?: null,
                'package_year'        => $booking->package_year ?: (int) active_hajj_year(),
                'booking_for'         => 'client',
                'client_id'           => $clientId,
                'company_id'          => $companyId,
                'package_type'        => $request->package_type ?? ($booking->package_type ?? 'hajj'),
                'camp'                => $request->camp ?: null,
                'room_breakdown'      => $request->room_breakdown ?: null,
                'qurbani_option'      => $request->qurbani_option ?? 'not_included',
                'qurbani_qty'         => (int) ($request->qurbani_qty ?? 0),
                'qurbani_charges'     => $qurbaniCharges,
                'package_cost'        => $packageCost,
                'no_of_pax'           => $noOfPax,
                'visa_charges'        => $visaCharges,
                'flight_charges'      => $flightCharges,
                'flight_charges_less' => $flightChargesLess,
                'other_charges'   => $otherCharges,
                'discount'        => $discount,
                'commission'      => $commission,
                'total_received'  => $totalReceived,
                'total_amount'    => $total,
                'balance'         => $balance,
                'remarks'         => $request->remarks ?: null,
                'costing_notes'   => $request->costing_notes ?: null,
                'flight_sectors'  => $request->has('flight_sectors') ? array_values($request->input('flight_sectors', [])) : ($booking->flight_sectors ?? []),
                'flight_persons'  => $request->has('flight_persons') ? array_values($request->input('flight_persons', [])) : ($booking->flight_persons ?? []),
                'departure_date'  => $request->has('departure_date') ? (!empty($request->departure_date) ? $request->departure_date : null) : $booking->departure_date,
                'arrival_date'    => $request->has('arrival_date') ? (!empty($request->arrival_date) ? $request->arrival_date : null) : $booking->arrival_date,
                'departure_time'  => $request->has('departure_time') ? (!empty($request->departure_time) ? $request->departure_time : null) : $booking->departure_time,
                'arrival_time'    => $request->has('arrival_time') ? (!empty($request->arrival_time) ? $request->arrival_time : null) : $booking->arrival_time,
                'departure_flight'  => $request->has('departure_flight') ? ($request->departure_flight ?: null) : $booking->departure_flight,
                'departure_airline' => $request->has('departure_airline') ? ($request->departure_airline ?: null) : $booking->departure_airline,
                'departure_pnr'     => $request->has('departure_pnr') ? ($request->departure_pnr ?: null) : $booking->departure_pnr,
                'arrival_flight'    => $request->has('arrival_flight') ? ($request->arrival_flight ?: null) : $booking->arrival_flight,
                'arrival_airline'   => $request->has('arrival_airline') ? ($request->arrival_airline ?: null) : $booking->arrival_airline,
                'arrival_pnr'       => $request->has('arrival_pnr') ? ($request->arrival_pnr ?: null) : $booking->arrival_pnr,
                'visa_dob'        => !empty($request->visa_dob) ? $request->visa_dob : null,
            ]
        );

        // Check if existing database record is missing an app password
        $currentPassword = $booking->getRawOriginal('app_password');
        if (empty($currentPassword) || trim((string)$currentPassword) === '') {
            $plainAppPassword = '123456@';
            $bookingData['app_password']       = Hash::make($plainAppPassword);
            $bookingData['app_password_plain'] = $plainAppPassword;
        }

        // Ensure booking has an invoice / voucher number
        if (empty($booking->voucher_number) && empty($bookingData['voucher_number'])) {
            $bookingData['voucher_number'] = 'INV-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT);
        }

        DB::beginTransaction();
        try {
            $existingBookingHb = $booking->persons()->whereNotNull('hb_number')->where('hb_number', '!=', '')->value('hb_number');

            // Capture snapshot for Audit Log diff
            $trackedFields = [
                'client_id', 'company_id', 'package_id', 'camp', 'care_of', 'cnic', 'phone',
                'no_of_pax', 'package_cost', 'visa_charges', 'flight_charges', 'flight_charges_less',
                'other_charges', 'qurbani_charges', 'discount', 'commission',
                'total_amount', 'total_received', 'balance', 'costing_notes', 'remarks', 'status',
            ];
            $oldSnapshot = [];
            foreach ($trackedFields as $tf) {
                $oldSnapshot[$tf] = $booking->getOriginal($tf);
            }

            // Snapshot existing persons (for in-place update — NEVER delete/recreate so IDs stay intact!)
            $existingPersons = $booking->persons()->get()->values();
            $existingById = $existingPersons->keyBy('id');
            $existingDocsByPersonId = \App\Models\PersonDocument::where('booking_id', $booking->id)->get()->keyBy('person_id');
            $flightFields = [
                'departure_airline', 'departure_flight', 'departure_from', 'departure_to',
                'departure_date', 'departure_time', 'departure_pnr', 'departure_ticket_file', 'departure_legs',
                'arrival_airline', 'arrival_flight', 'arrival_from', 'arrival_to',
                'arrival_date', 'arrival_time', 'arrival_pnr', 'arrival_ticket_file', 'arrival_legs',
            ];

            // Compute fallback room_type from room_breakdown if person's room_type is blank
            $rb = is_array($request->room_breakdown) ? $request->room_breakdown : [];
            $rbSlots = [
                ['type' => 'sharing', 'count' => (int)($rb['c_sharing_pax'] ?? $rb['sharing_pax'] ?? 0)],
                ['type' => 'quad',    'count' => (int)($rb['c_quad_pax'] ?? 0) + (int)($rb['a_quad_pax'] ?? 0)],
                ['type' => 'triple',  'count' => (int)($rb['c_triple_pax'] ?? 0) + (int)($rb['a_triple_pax'] ?? 0)],
                ['type' => 'double',  'count' => (int)($rb['c_double_pax'] ?? 0) + (int)($rb['a_double_pax'] ?? 0)],
            ];
            $pickRoomType = function (int $idx) use ($rbSlots): ?string {
                $cursor = 0;
                foreach ($rbSlots as $slot) {
                    if ($idx < $cursor + $slot['count']) {
                        return $slot['type'];
                    }
                    $cursor += $slot['count'];
                }
                foreach ($rbSlots as $slot) {
                    if ($slot['count'] > 0) return $slot['type'];
                }
                return null;
            };

            $booking->update($bookingData);

            // Compute audit diff for booking fields
            $auditChanges = [];
            foreach ($trackedFields as $tf) {
                $oldVal = $oldSnapshot[$tf] ?? null;
                $newVal = $booking->{$tf} ?? null;
                $oldNorm = is_numeric($oldVal) ? (string)(float)$oldVal : trim((string)($oldVal ?? ''));
                $newNorm = is_numeric($newVal) ? (string)(float)$newVal : trim((string)($newVal ?? ''));
                if ($oldNorm !== $newNorm) {
                    $auditChanges[$tf] = ['old' => $oldVal, 'new' => $newVal];
                }
            }
            $keptPersonIds = [];
            $addedPersonNames = [];
            $removedPersonNames = [];

            if ($request->has('persons') && is_array($request->persons)) {
                $uploadDir = public_path('uploads/booking_persons');
                if (!file_exists($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }

                // Always preserve the existing booking prefix on edit, EXCEPT when upgrading a no-package generic HBxxxx booking to a package
                $packageAssignedNow = empty($oldSnapshot['package_id']) && !empty($booking->package_id);
                $isGenericHb = !empty($existingBookingHb) && preg_match('/^HB[-_\s]?\d+$/i', trim($existingBookingHb));
                if ($packageAssignedNow && $isGenericHb) {
                    $bookingHbNumber = \App\Models\Booking::generateNextPackageBookingCode($booking->package_id, $booking->id);
                } else {
                    $bookingHbNumber = !empty($existingBookingHb) ? $existingBookingHb : $request->booking_code;
                }
                if (empty($bookingHbNumber) && !empty($request->persons)) {
                    foreach ($request->persons as $p) {
                        if (!empty($p['hb_number'])) {
                            $bookingHbNumber = trim($p['hb_number']);
                            break;
                        }
                    }
                }
                if (empty($bookingHbNumber) && !empty($booking->package_id)) {
                    $bookingHbNumber = \App\Models\Booking::generateNextPackageBookingCode($booking->package_id, $booking->id);
                }
                if (empty($bookingHbNumber)) {
                    $bookingHbNumber = 'AZ 01';
                }

                foreach ($request->persons as $index => $p) {
                    $name = !empty($p['full_name']) ? trim($p['full_name']) : trim(($p['given_name'] ?? '') . ' ' . ($p['surname'] ?? ''));
                    if (!empty($name) || !empty($p['passport_number'])) {
                        $pData = $p;
                        $pData['full_name'] = $name ?: 'Passenger';
                        $pData['given_name'] = !empty($p['given_name']) ? trim($p['given_name']) : null;
                        $pData['surname'] = !empty($p['surname']) ? trim($p['surname']) : null;
                        $pData['hb_number'] = $bookingHbNumber;
                        if (!empty($p['hajj_id'])) {
                            $pData['hajj_id'] = \App\Models\BookingPerson::formatHajjId($p['hajj_id']);
                        } else {
                            $pData['hajj_id'] = \App\Models\BookingPerson::generateNextHajjId();
                        }
                        $issueDate = !empty($p['date_of_issue']) ? $p['date_of_issue'] : (!empty($p['passport_issue_date']) ? $p['passport_issue_date'] : null);
                        $pData['date_of_issue'] = $issueDate;
                        $pData['passport_issue_date'] = $issueDate;
                        $pData['dob'] = !empty($p['dob']) ? $p['dob'] : null;
                        $pData['passport_expiry_date'] = !empty($p['passport_expiry_date']) ? $p['passport_expiry_date'] : null;

                        $pData['ticket_status'] = !empty($p['ticket_status']) ? $p['ticket_status'] : 'on_ticket';

                        // Match existing person in-place (id -> passport -> name -> index) so person_id NEVER changes!
                        $matchedPrev = null;
                        $submittedId = !empty($p['id']) ? (int)$p['id'] : 0;
                        if ($submittedId && $existingById->has($submittedId) && !in_array($submittedId, $keptPersonIds, true)) {
                            $matchedPrev = $existingById->get($submittedId);
                        }
                        $pPassportUpper = strtoupper(trim((string)($p['passport_number'] ?? '')));
                        $pNameUpper = strtoupper(trim((string)($pData['full_name'] ?? '')));
                        if (!$matchedPrev && $pPassportUpper !== '') {
                            $matchedPrev = $existingPersons->first(fn($ep) => !in_array($ep->id, $keptPersonIds, true) && strtoupper(trim((string)$ep->passport_number)) === $pPassportUpper);
                        }
                        if (!$matchedPrev && $pNameUpper !== '') {
                            $matchedPrev = $existingPersons->first(fn($ep) => !in_array($ep->id, $keptPersonIds, true) && strtoupper(trim((string)$ep->full_name)) === $pNameUpper);
                        }
                        if (!$matchedPrev && isset($existingPersons[$index]) && !in_array($existingPersons[$index]->id, $keptPersonIds, true)) {
                            $matchedPrev = $existingPersons[$index];
                        }
                        if ($matchedPrev) {
                            foreach ($flightFields as $ff) {
                                if (!array_key_exists($ff, $pData) || $pData[$ff] === null || $pData[$ff] === '') {
                                    $pData[$ff] = $matchedPrev->{$ff};
                                }
                            }
                        }

                        // Sync room_type from breakdown if blank
                        if (empty($pData['room_type'])) {
                            $fallbackRt = $pickRoomType((int)$index);
                            if ($fallbackRt) {
                                $pData['room_type'] = $fallbackRt;
                            }
                        }

                        if ($request->hasFile("persons.{$index}.photo")) {
                            try {
                                $file = $request->file("persons.{$index}.photo");
                                $filename = time() . '_' . $index . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                                $file->move($uploadDir, $filename);
                                $pData['photo'] = 'uploads/booking_persons/' . $filename;
                            } catch (\Throwable $fe) {
                                Log::warning('Person photo upload skipped on update: ' . $fe->getMessage());
                            }
                        } elseif (!empty($p['existing_photo'])) {
                            $pData['photo'] = $p['existing_photo'];
                        }

                        if ($request->hasFile("persons.{$index}.passport_image")) {
                            try {
                                $pFile = $request->file("persons.{$index}.passport_image");
                                $pFilename = 'pass_' . time() . '_' . $index . '_' . uniqid() . '.' . $pFile->getClientOriginalExtension();
                                $pFile->move($uploadDir, $pFilename);
                                $pData['passport_image'] = 'uploads/booking_persons/' . $pFilename;
                            } catch (\Throwable $pe) {
                                Log::warning('Person passport upload skipped on update: ' . $pe->getMessage());
                            }
                        } elseif (!empty($p['existing_passport_image'])) {
                            $pData['passport_image'] = $p['existing_passport_image'];
                        }

                        if ($request->hasFile("persons.{$index}.medical_document")) {
                            try {
                                $mFile = $request->file("persons.{$index}.medical_document");
                                $mFilename = 'med_' . time() . '_' . $index . '_' . uniqid() . '.' . $mFile->getClientOriginalExtension();
                                $mFile->move($uploadDir, $mFilename);
                                $pData['medical_document'] = 'uploads/booking_persons/' . $mFilename;
                            } catch (\Throwable $me) {
                                Log::warning('Person medical doc upload skipped on update: ' . $me->getMessage());
                            }
                        } elseif (!empty($p['existing_medical_document'])) {
                            $pData['medical_document'] = $p['existing_medical_document'];
                        }

                        if ($request->hasFile("persons.{$index}.id_document")) {
                            try {
                                $idFile = $request->file("persons.{$index}.id_document");
                                $idFilename = 'id_' . time() . '_' . $index . '_' . uniqid() . '.' . $idFile->getClientOriginalExtension();
                                $idFile->move($uploadDir, $idFilename);
                                $pData['id_document'] = 'uploads/booking_persons/' . $idFilename;
                            } catch (\Throwable $ie) {
                                Log::warning('Person id doc upload skipped on update: ' . $ie->getMessage());
                            }
                        } elseif (!empty($p['existing_id_document'])) {
                            $pData['id_document'] = $p['existing_id_document'];
                        }

                        if (!empty($p['portal_password'])) {
                            $pData['portal_password'] = $p['portal_password'];
                        } elseif (!empty($p['existing_portal_password'])) {
                            $pData['portal_password'] = $p['existing_portal_password'];
                        }

                        unset($pData['id'], $pData['existing_photo'], $pData['existing_passport_image'], $pData['existing_medical_document'], $pData['existing_id_document'], $pData['existing_portal_password']);
                        if ($matchedPrev) {
                            // In-place update preserves person_id for documents, visas, flights, rooming & bus seats!
                            $matchedPrev->update($pData);
                            $createdPerson = $matchedPrev;
                            $keptPersonIds[] = $matchedPrev->id;
                        } else {
                            $createdPerson = $booking->persons()->create($pData);
                            $keptPersonIds[] = $createdPerson->id;
                            $addedPersonNames[] = $createdPerson->full_name;
                        }

                        $prevDoc = isset($matchedPrev) && $matchedPrev ? $existingDocsByPersonId->get($matchedPrev->id) : null;
                        \App\Models\PersonDocument::updateOrCreate(
                            ['person_id' => $createdPerson->id],
                            [
                                'booking_id'  => $booking->id,
                                'passport'    => $createdPerson->passport_image,
                                'medical'     => $createdPerson->medical_document,
                                'id_document' => $createdPerson->id_document,
                                'nic_front'   => $prevDoc?->nic_front ?: $createdPerson->id_document,
                                'nic_back'    => $prevDoc?->nic_back,
                                'visa'        => $prevDoc?->visa,
                                'ticket'      => $prevDoc?->ticket,
                                'password'    => $createdPerson->portal_password,
                                'email'       => $prevDoc?->email,
                            ]
                        );
                    }
                }

                // Remove only persons explicitly dropped by the user on edit
                foreach ($existingPersons as $ep) {
                    if (!in_array($ep->id, $keptPersonIds, true)) {
                        $removedPersonNames[] = $ep->full_name;
                        $ep->delete();
                    }
                }
            }

            $booking->hotels()->delete();
            if ($request->has('hotels') && is_array($request->hotels)) {
                foreach ($request->hotels as $h) {
                    if (!empty($h['hotel_name'])) {
                        $hData = $h;
                        $hData['no_of_rooms'] = (!empty($h['no_of_rooms']) && is_numeric($h['no_of_rooms'])) ? (int)$h['no_of_rooms'] : 1;
                        $hData['no_of_nights'] = (!empty($h['no_of_nights']) && is_numeric($h['no_of_nights'])) ? (int)$h['no_of_nights'] : 1;
                        $hData['check_in'] = !empty($h['check_in']) ? $h['check_in'] : null;
                        $hData['check_out'] = !empty($h['check_out']) ? $h['check_out'] : null;
                        $hData['room_type'] = !empty($h['room_type']) ? $h['room_type'] : 'quad';
                        $hData['room_number'] = !empty($h['room_number']) ? trim($h['room_number']) : null;
                        $hData['gender'] = !empty($h['gender']) ? trim($h['gender']) : 'Any';
                        $hData['location'] = !empty($h['location']) ? $h['location'] : 'makkah';
                        $hData['allotment_basis'] = !empty($h['allotment_basis']) ? $h['allotment_basis'] : 'room';
                        $hData['meal_plan'] = !empty($h['meal_plan']) ? $h['meal_plan'] : 'Half Board';
                        $hData['hijri_check_in'] = !empty($h['hijri_check_in']) ? trim($h['hijri_check_in']) : null;
                        $hData['hijri_check_out'] = !empty($h['hijri_check_out']) ? trim($h['hijri_check_out']) : null;
                        if ($hData['allotment_basis'] === 'bed') {
                            $hData['no_of_beds'] = (!empty($h['no_of_beds']) && is_numeric($h['no_of_beds'])) ? (int)$h['no_of_beds'] : (int)$hData['no_of_rooms'];
                        } else {
                            $hData['no_of_beds'] = (!empty($h['no_of_beds']) && is_numeric($h['no_of_beds'])) ? (int)$h['no_of_beds'] : 0;
                        }
                        unset($hData['hotel_voucher']);
                        $booking->hotels()->create($hData);
                    }
                }
            }

            if ($request->has('transports') && is_array($request->transports)) {
                $booking->transports()->delete();
                foreach ($request->transports as $t) {
                    if (!empty($t['route'])) {
                        $tData = $t;
                        $tData['transport_type'] = !empty($t['transport_type']) ? $t['transport_type'] : 'bus';
                        $tData['notes'] = $t['notes'] ?? null;
                        $booking->transports()->create($tData);
                    }
                }
            }

            if ($request->has('visas') && is_array($request->visas)) {
                $booking->visas()->delete();
                foreach ($request->visas as $v) {
                    if (!empty($v['passport_number']) || !empty($v['given_name'])) {
                        $vData = $v;
                        $vData['status'] = !empty($v['status']) ? $v['status'] : 'pending';
                        $vData['date_of_birth'] = !empty($v['date_of_birth']) ? $v['date_of_birth'] : null;
                        $booking->visas()->create($vData);
                    }
                }
            }

            logUserActivity('Booking Updated', 'Package: ' . $booking->package_type . ' | Total: ' . $booking->total_amount, $booking->id, 'Booking');

            if (!empty($addedPersonNames)) {
                $auditChanges['persons_added'] = ['old' => null, 'new' => implode(', ', $addedPersonNames)];
            }
            if (!empty($removedPersonNames)) {
                $auditChanges['persons_removed'] = ['old' => implode(', ', $removedPersonNames), 'new' => null];
            }
            \App\Models\BookingAuditLog::record(
                $booking->id,
                'updated',
                !empty($auditChanges) ? (count($auditChanges) . ' field(s) updated') : 'Booking saved (no field diff)',
                $auditChanges
            );

            DB::commit();

            return redirect()->route('booking.index', ['package' => $booking->package_type])
                ->with('success', ucfirst($booking->package_type) . ' Booking updated successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Booking update error: ' . $e->getMessage(), [
                'exception' => $e,
                'trace'     => $e->getTraceAsString(),
            ]);
            return back()->withInput()->with('error', 'Booking update failed: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $this->authorize('booking_trash');
        $booking = Booking::with(['client', 'company'])->findOrFail($id);

        logUserActivity(
            'Booking Deleted',
            'Client: ' . ($booking->client->name ?? $booking->company->name ?? 'N/A') . ' | Package: ' . $booking->package_type,
            $booking->id,
            'Booking'
        );

        $booking->delete();

        \App\Models\BookingAuditLog::record($booking->id, 'trashed', 'Booking moved to Trash');

        return redirect()->route('booking.index')->with('success', 'Moved to trash.');
    }

    public function prefixReport(Request $request)
    {
        $this->authorize('booking_view');

        $allBookings = Booking::withTrashed()
            ->with(['client', 'company', 'persons', 'package'])
            ->get();

        $groups = [];
        foreach ($allBookings as $b) {
            $pfx = trim((string) $b->booking_prefix);
            if (preg_match('/^([A-Za-z][A-Za-z\s_-]*?)\s*[-_\s]*(\d+)$/', $pfx, $m)) {
                $alpha = strtoupper(trim(preg_replace('/\s+/', ' ', preg_replace('/[-_]+$/', '', $m[1]))));
                $num = (int) $m[2];
                $groups[$alpha][$num][] = $b;
            }
        }
        ksort($groups);

        $report = [];
        $summary = ['active' => 0, 'trash' => 0, 'missing' => 0, 'duplicate' => 0];

        foreach ($groups as $alpha => $numMap) {
            $maxNum = max(array_keys($numMap));
            $items = [];
            for ($n = 1; $n <= $maxNum; $n++) {
                $code = $alpha . ' ' . str_pad($n, 2, '0', STR_PAD_LEFT);
                $matches = $numMap[$n] ?? [];
                if (empty($matches)) {
                    $status = 'missing';
                    $summary['missing']++;
                } elseif (count($matches) > 1) {
                    $status = 'duplicate';
                    $summary['duplicate']++;
                } else {
                    $status = $matches[0]->trashed() ? 'trash' : 'active';
                    $summary[$status]++;
                }
                $items[] = [
                    'code'     => $code,
                    'num'      => $n,
                    'status'   => $status,
                    'bookings' => $matches,
                ];
            }
            $report[$alpha] = $items;
        }

        return view('booking.prefix_report', compact('report', 'summary'));
    }

    public function trash()
    {
        $this->authorize('booking_trash_view');
        $bookings = Booking::onlyTrashed()->with(['client', 'company', 'persons', 'package'])->latest()->get();
        return view('booking.trash', compact('bookings'));
    }

    public function restore($id)
    {
        $this->authorize('booking_restore');
        $booking = Booking::onlyTrashed()->with(['client', 'company'])->findOrFail($id);
        $booking->restore();

        \App\Models\BookingAuditLog::record($booking->id, 'restored', 'Booking restored from Trash');

        logUserActivity(
            'Booking Restored',
            'Client: ' . ($booking->client->name ?? $booking->company->name ?? 'N/A') . ' | Package: ' . $booking->package_type,
            $booking->id,
            'Booking'
        );

        return redirect()->route('booking.index')->with('success', 'Booking restored.');
    }

    public function agreement(Booking $booking)
    {
        $booking->load(['client', 'company', 'persons', 'hotels', 'transports', 'visas']);
        return view('booking.agreement', compact('booking'));
    }

    public function saveAgreementSignature(Request $request)
    {
        $booking = Booking::findOrFail($request->booking_id);

        $signature = str_replace('data:image/png;base64,', '', $request->signature);
        $signature = str_replace(' ', '+', $signature);

        $fileName = 'signatures/' . uniqid() . '.png';

        Storage::disk('public')->put($fileName, base64_decode($signature));

        $booking->update(['agreement_signature' => $fileName]);

        return response()->json(['success' => true, 'path' => $fileName]);
    }

    public function voucher(Booking $booking)
    {
        $this->authorize('booking_show');
        $booking->load([
            'client',
            'company.addresses',
            'company.contactNumbers',
            'company.emails',
            'company.licenses',
            'package.accommodations',
            'package.transports',
            'package.transportFlights',
            'persons',
            'hotels',
            'transports',
            'visas'
        ]);
        return view('booking.voucher', compact('booking'));
    }

    public function invoice(Booking $booking)
    {
        $this->authorize('booking_show');
        $booking->load([
            'client.referral',
            'company.addresses',
            'company.contactNumbers',
            'company.emails',
            'company.licenses',
            'package.accommodations',
            'package.transports',
            'package.transportFlights',
            'persons',
            'hotels',
            'transports',
            'visas',
            'transactions' => function ($q) {
                $q->where('status', 'confirmed')->orderBy('payment_date', 'asc');
            }
        ]);
        return view('booking.invoice', compact('booking'));
    }

    /**
     * Download Official Booking Invoice as PDF
     */
    public function invoicePdf(Booking $booking)
    {
        $this->authorize('booking_show');
        $booking->load([
            'client.referral',
            'company',
            'package.accommodations',
            'package.transports',
            'package.transportFlights',
            'persons',
            'hotels',
            'transports',
            'visas',
            'transactions' => function ($q) {
                $q->where('status', 'confirmed')->orderBy('payment_date', 'asc');
            }
        ]);

        $pdf = Pdf::loadView('booking.invoice_pdf', compact('booking'));
        $pdf->setPaper('A4', 'portrait');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);

        $clientName = preg_replace('/[^A-Za-z0-9]/', '_', $booking->client?->name ?: 'Client');
        $prefix = $booking->persons->pluck('hb_number')->filter()->first() ?: 'AZ01';
        $cleanPrefix = preg_replace('/[^A-Za-z0-9]/', '_', $prefix);
        $fileName = 'Invoice_' . $clientName . '_' . $cleanPrefix . '.pdf';

        return $pdf->download($fileName);
    }

    /**
     * Delete a single person from booking (e.g. from booking details)
     */
    public function deletePerson($bookingId, $personId)
    {
        $booking = Booking::findOrFail($bookingId);
        $person = \App\Models\BookingPerson::where('booking_id', $booking->id)->where('id', $personId)->firstOrFail();

        if ($booking->persons()->count() <= 1) {
            return back()->with('error', 'Cannot remove passenger: A booking must have at least one passenger.');
        }

        $personName = $person->full_name;
        $person->delete();

        // Update pax count
        $newPax = max(1, $booking->persons()->count());
        $booking->no_of_pax = $newPax;

        // Recalculate total if package cost is set
        if (!empty($booking->package_cost) && $booking->package_cost > 0) {
            $total = ($booking->package_cost * $newPax)
                + ($booking->visa_charges ?? 0)
                + ($booking->flight_charges ?? 0)
                + ($booking->other_charges ?? 0)
                + ($booking->qurbani_charges ?? 0)
                - ($booking->discount ?? 0)
                - ($booking->flight_charges_less ?? 0);
            $booking->total_amount = $total;
            $booking->balance = $total - ($booking->total_received ?? 0);
        }
        $booking->save();

        return back()->with('success', "Passenger {$personName} removed from booking successfully.");
    }
}
