<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingPerson;
use App\Models\PersonDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class PilgrimDocumentController extends Controller
{
    /**
     * Display a listing of bookings and their pilgrims' documents.
     */
    public function index(Request $request)
    {
        $bookingId = $request->get('booking_id');
        $search = trim($request->get('search', ''));
        $docFilter = $request->get('doc_filter', 'all');
        $packageType = $request->get('package_type', session('dashboard_package', 'all'));
        $year = $request->get('year', active_hajj_year());

        // 1. Fetch bookings list for selector
        $bookingsQuery = Booking::with(['client', 'package', 'persons'])
            ->orderBy('id', 'desc');

        if ($packageType !== 'all' && in_array($packageType, ['hajj', 'umrah'])) {
            $bookingsQuery->where('package_type', $packageType);
        }

        if ($year !== 'all') {
            $bookingsQuery->where('package_year', $year);
        }

        $allBookings = $bookingsQuery->get(['id', 'client_id', 'package_id', 'package_name', 'package_type', 'package_year', 'created_at', 'no_of_pax']);

        // 2. Load selected booking if booking_id provided
        $selectedBooking = null;
        if (!empty($bookingId)) {
            $selectedBooking = Booking::with(['client', 'package', 'company', 'persons'])->find($bookingId);
        }

        // 3. Query persons
        $personsQuery = BookingPerson::with(['booking.client', 'booking.package']);

        if (!empty($bookingId)) {
            $personsQuery->where('booking_id', $bookingId);
        } else {
            if ($packageType !== 'all' && in_array($packageType, ['hajj', 'umrah'])) {
                $personsQuery->whereHas('booking', function ($q) use ($packageType) {
                    $q->where('package_type', $packageType);
                });
            }
            if ($year !== 'all') {
                $personsQuery->whereHas('booking', function ($q) use ($year) {
                    $q->where('package_year', $year);
                });
            }
        }

        if (!empty($search)) {
            $personsQuery->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('passport_number', 'like', "%{$search}%")
                    ->orWhere('cnic', 'like', "%{$search}%")
                    ->orWhere('hajj_id', 'like', "%{$search}%")
                    ->orWhere('hb_number', 'like', "%{$search}%")
                    ->orWhereHas('booking', function ($bq) use ($search) {
                        $bq->where('package_name', 'like', "%{$search}%")
                            ->orWhereHas('client', function ($cq) use ($search) {
                                $cq->where('name', 'like', "%{$search}%")
                                    ->orWhere('phone', 'like', "%{$search}%");
                            });
                    });
            });
        }

        // Filter by document status
        if ($docFilter === 'missing_passport') {
            $personsQuery->where(function ($q) {
                $q->whereNull('passport_image')->orWhere('passport_image', '');
            });
        } elseif ($docFilter === 'missing_picture') {
            $personsQuery->where(function ($q) {
                $q->whereNull('photo')->orWhere('photo', '');
            });
        } elseif ($docFilter === 'missing_medical') {
            $personsQuery->where(function ($q) {
                $q->whereNull('medical_document')->orWhere('medical_document', '');
            });
        } elseif ($docFilter === 'missing_id') {
            $personsQuery->where(function ($q) {
                $q->whereNull('id_document')->orWhere('id_document', '');
            });
        } elseif ($docFilter === 'missing_password') {
            $personsQuery->where(function ($q) {
                $q->whereNull('portal_password')->orWhere('portal_password', '');
            });
        } elseif ($docFilter === 'invalid_passport_expiry') {
            $hajjCutoff = now()->addMonths(6)->toDateString();
            $personsQuery->whereNotNull('passport_image')->where('passport_image', '!=', '')
                ->where(function ($q) use ($hajjCutoff) {
                    $q->whereNull('passport_expiry_date')
                        ->orWhere('passport_expiry_date', '')
                        ->orWhere('passport_expiry_date', '<', $hajjCutoff);
                });
        } elseif ($docFilter === 'valid_passport_expiry') {
            $hajjCutoff = now()->addMonths(6)->toDateString();
            $personsQuery->whereNotNull('passport_image')->where('passport_image', '!=', '')
                ->whereNotNull('passport_expiry_date')->where('passport_expiry_date', '!=', '')
                ->where('passport_expiry_date', '>=', $hajjCutoff);
        } elseif ($docFilter === 'complete') {
            $personsQuery->whereNotNull('passport_image')->where('passport_image', '!=', '')
                ->whereNotNull('photo')->where('photo', '!=', '')
                ->whereNotNull('medical_document')->where('medical_document', '!=', '')
                ->whereNotNull('id_document')->where('id_document', '!=', '')
                ->whereNotNull('portal_password')->where('portal_password', '!=', '');
        }

        $persons = $personsQuery->orderBy('id', 'desc')->paginate(25)->withQueryString();

        // 4. Calculate Stats for the active scope
        $statsScope = BookingPerson::query();
        if (!empty($bookingId)) {
            $statsScope->where('booking_id', $bookingId);
        } elseif ($packageType !== 'all' && in_array($packageType, ['hajj', 'umrah'])) {
            $statsScope->whereHas('booking', function ($q) use ($packageType) {
                $q->where('package_type', $packageType);
            });
        }

        $totalPilgrims = (clone $statsScope)->count();
        $totalPassports = (clone $statsScope)->whereNotNull('passport_image')->where('passport_image', '!=', '')->count();
        $totalPictures = (clone $statsScope)->whereNotNull('photo')->where('photo', '!=', '')->count();
        $totalMedical = (clone $statsScope)->whereNotNull('medical_document')->where('medical_document', '!=', '')->count();
        $totalIds = (clone $statsScope)->whereNotNull('id_document')->where('id_document', '!=', '')->count();
        $totalPasswords = (clone $statsScope)->whereNotNull('portal_password')->where('portal_password', '!=', '')->count();

        $stats = [
            'total' => $totalPilgrims,
            'passport' => $totalPassports,
            'picture' => $totalPictures,
            'medical' => $totalMedical,
            'id' => $totalIds,
            'password' => $totalPasswords,
        ];

        return view('documents.index', compact('allBookings', 'selectedBooking', 'persons', 'stats', 'bookingId', 'search', 'docFilter', 'packageType'));
    }

    /**
     * AJAX endpoint to fetch booking information and all its pilgrims with document status.
     */
    public function fetchBooking($id)
    {
        $booking = Booking::with(['client', 'package', 'company', 'persons'])->find($id);
        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        $persons = $booking->persons->map(function ($p) {
            return [
                'id' => $p->id,
                'full_name' => $p->full_name,
                'given_name' => $p->given_name,
                'surname' => $p->surname,
                'father_name' => $p->father_name,
                'gender' => $p->gender,
                'dob' => $p->dob,
                'hajj_id' => $p->hajj_id,
                'hb_number' => $p->hb_number,
                'passport_number' => $p->passport_number,
                'date_of_issue' => $p->date_of_issue ?? $p->passport_issue_date,
                'passport_expiry_date' => $p->passport_expiry_date,
                'cnic' => $p->cnic,
                'phone' => $p->phone,
                'passport' => $p->passport_image ? asset($p->passport_image) : null,
                'picture' => $p->photo ? asset($p->photo) : null,
                'medical' => $p->medical_document ? asset($p->medical_document) : null,
                'id_document' => $p->id_document ? asset($p->id_document) : null,
                'email' => $p->portal_email ?? '',
                'password' => $p->portal_password ?? '',
            ];
        });

        return response()->json([
            'success' => true,
            'booking' => [
                'id' => $booking->id,
                'prefix' => $booking->persons->pluck('hb_number')->filter()->first() ?: ($booking->package?->code ?? 'AZ 01'),
                'client_name' => $booking->client?->name ?? 'N/A',
                'client_phone' => $booking->client?->phone ?? 'N/A',
                'client_cnic' => $booking->client?->cnic ?? 'N/A',
                'package_name' => $booking->package->package_title ?? ($booking->package->name ?? ($booking->package_name ?? 'N/A')),
                'camp' => $booking->camp ?? ($booking->package->maktab ?? 'N/A'),
                'no_of_pax' => $booking->persons->count() ?: ($booking->no_of_pax ?? 1),
                'season' => strtoupper($booking->package_type ?? 'HAJJ') . ' ' . ($booking->package_year ?? date('Y')),
                'referral' => ($booking->company ?? $booking->client?->referral)->company_name ?? 'Direct',
            ],
            'persons' => $persons,
        ]);
    }

    /**
     * Upload an individual document (Passport, Picture, Medical, or ID) for a pilgrim.
     */
    public function upload(Request $request, $personId)
    {
        $person = BookingPerson::findOrFail($personId);
        $type = $request->input('type'); // 'passport', 'picture', 'medical', 'id_document'

        $validTypes = ['passport', 'picture', 'medical', 'id_document'];
        if (!in_array($type, $validTypes)) {
            return response()->json(['success' => false, 'message' => 'Invalid document type'], 422);
        }

        $request->validate([
            'file' => 'required|file|mimes:jpeg,png,jpg,webp,pdf,doc,docx|max:10240', // 10MB
        ]);

        $file = $request->file('file');
        $uploadDir = public_path('uploads/booking_persons');
        if (!File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true, true);
        }

        $prefix = match ($type) {
            'passport' => 'pass_',
            'picture' => 'photo_',
            'medical' => 'med_',
            'id_document' => 'id_',
        };

        $filename = $prefix . time() . '_' . $person->id . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move($uploadDir, $filename);
        $relativePath = 'uploads/booking_persons/' . $filename;

        // Update BookingPerson
        switch ($type) {
            case 'passport':
                if (!empty($person->passport_image) && file_exists(public_path($person->passport_image))) {
                    @unlink(public_path($person->passport_image));
                }
                $person->passport_image = $relativePath;
                break;
            case 'picture':
                $this->resizeImageToMaxDimensions(public_path($relativePath), 480, 640);
                if (!empty($person->photo) && file_exists(public_path($person->photo))) {
                    @unlink(public_path($person->photo));
                }
                $person->photo = $relativePath;
                break;
            case 'medical':
                if (!empty($person->medical_document) && file_exists(public_path($person->medical_document))) {
                    @unlink(public_path($person->medical_document));
                }
                $person->medical_document = $relativePath;
                break;
            case 'id_document':
                if (!empty($person->id_document) && file_exists(public_path($person->id_document))) {
                    @unlink(public_path($person->id_document));
                }
                $person->id_document = $relativePath;
                break;
        }
        $person->save();

        // Also sync PersonDocument model
        $doc = PersonDocument::firstOrNew(['person_id' => $person->id]);
        $doc->booking_id = $person->booking_id;
        if ($type === 'passport') $doc->passport = $relativePath;
        if ($type === 'medical') $doc->medical = $relativePath;
        if ($type === 'id_document') {
            $doc->id_document = $relativePath;
            $doc->nic_front = $relativePath;
        }
        $doc->save();

        return response()->json([
            'success' => true,
            'message' => ucfirst(str_replace('_', ' ', $type)) . ' uploaded successfully!',
            'type' => $type,
            'file_url' => asset($relativePath),
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'person_id' => $person->id,
        ]);
    }

    /**
     * Upload & Verify Passport, auto-filling pilgrim details (Passport #, Name, Gender, DOB, Expiry Date).
     */
    public function uploadPassport(Request $request, $personId)
    {
        $person = BookingPerson::findOrFail($personId);

        $request->validate([
            'file' => 'nullable|file|mimes:jpeg,png,jpg,webp,pdf|max:10240',
        ]);

        $scannedName = trim($request->input('scanned_name', ''));
        $givenName = trim($request->input('given_name', ''));
        $surname = trim($request->input('surname', ''));
        $fatherName = trim($request->input('father_name', ''));
        $passportNo = trim($request->input('passport_number', ''));
        $gender = trim($request->input('gender', ''));
        $dob = trim($request->input('dob', ''));
        $issueDate = trim($request->input('date_of_issue', ''));
        $expiryDate = trim($request->input('passport_expiry_date', ''));
        $forceOverride = $request->boolean('force_override', false);

        $file = $request->file('file');

        // Name Verification Check (only if new file is uploaded)
        $personName = strtoupper(trim($person->full_name));
        $nameMatch = false;

        if ($file && !empty($scannedName)) {
            $scannedUpper = strtoupper($scannedName);
            // Check if any major name token matches
            $personTokens = array_filter(explode(' ', preg_replace('/[^A-Z]/', ' ', $personName)));
            $scannedTokens = array_filter(explode(' ', preg_replace('/[^A-Z]/', ' ', $scannedUpper)));

            $common = array_intersect($personTokens, $scannedTokens);
            if (!empty($common) || str_contains($scannedUpper, $personName) || str_contains($personName, $scannedUpper)) {
                $nameMatch = true;
            }

            if (!$nameMatch && !$forceOverride) {
                return response()->json([
                    'success' => false,
                    'mismatch' => true,
                    'message' => "Invalid Passport! This is not the passport of this pilgrim. Uploaded passport belongs to '{$scannedName}', but target pilgrim is '{$person->full_name}'.",
                    'scanned_name' => $scannedName,
                    'target_name' => $person->full_name,
                ], 422);
            }
        }

        $relativePath = $person->passport_image;
        $filename = basename($person->passport_image ?? '');

        // Upload and save file if provided
        if ($file) {
            $uploadDir = public_path('uploads/booking_persons');
            if (!File::isDirectory($uploadDir)) {
                File::makeDirectory($uploadDir, 0755, true, true);
            }

            if (!empty($person->passport_image) && file_exists(public_path($person->passport_image))) {
                @unlink(public_path($person->passport_image));
            }

            $filename = 'pass_' . time() . '_' . $person->id . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $relativePath = 'uploads/booking_persons/' . $filename;
            $person->passport_image = $relativePath;
        }

        // Auto-fill person details
        if ($request->has('given_name')) {
            $person->given_name = $givenName;
        }
        if ($request->has('surname')) {
            $person->surname = $surname;
        }
        if ($request->has('father_name')) {
            $person->father_name = $fatherName;
        }
        if (!empty($scannedName)) {
            $person->full_name = $scannedName;
        } elseif (!empty($givenName) || !empty($surname)) {
            $person->full_name = trim(($givenName ?: '') . ' ' . ($surname ?: ''));
        }
        if ($request->has('passport_number')) {
            $person->passport_number = $passportNo;
        }
        if (!empty($gender) && in_array(ucfirst(strtolower($gender)), ['Male', 'Female'])) {
            $person->gender = ucfirst(strtolower($gender));
        }
        if ($request->has('dob')) {
            $person->dob = $dob;
        }
        if ($request->has('date_of_issue')) {
            $person->date_of_issue = $issueDate;
            $person->passport_issue_date = $issueDate;
        }
        if ($request->has('passport_expiry_date')) {
            $person->passport_expiry_date = $expiryDate;
        }
        if ($request->filled('cnic')) {
            $person->cnic = trim($request->input('cnic'));
        }
        $person->save();

        // Sync PersonDocument
        if (!empty($relativePath)) {
            $doc = PersonDocument::firstOrNew(['person_id' => $person->id]);
            $doc->booking_id = $person->booking_id;
            $doc->passport = $relativePath;
            $doc->save();
        }

        return response()->json([
            'success' => true,
            'message' => "Passport details saved and updated successfully!",
            'file_url' => !empty($relativePath) ? asset($relativePath) : null,
            'filename' => $filename,
            'person' => [
                'id' => $person->id,
                'full_name' => $person->full_name,
                'given_name' => $person->given_name,
                'surname' => $person->surname,
                'father_name' => $person->father_name,
                'passport_number' => $person->passport_number,
                'gender' => $person->gender,
                'dob' => $person->dob,
                'date_of_issue' => $person->date_of_issue,
                'passport_expiry_date' => $person->passport_expiry_date,
                'cnic' => $person->cnic,
            ]
        ]);
    }

    /**
     * Update portal/Nusuk credentials (email & password) for a pilgrim.
     */
    public function updatePassword(Request $request, $personId)
    {
        $person = BookingPerson::findOrFail($personId);
        $password = $request->input('password', '');
        $email = $request->input('email', $request->input('portal_email', ''));

        if ($request->has('email') || $request->has('portal_email')) {
            $person->portal_email = $email;
        }
        if ($request->has('password')) {
            $person->portal_password = $password;
        }
        $person->save();

        // Sync PersonDocument
        $doc = PersonDocument::firstOrNew(['person_id' => $person->id]);
        $doc->booking_id = $person->booking_id;
        if ($request->has('password')) {
            $doc->password = $password;
        }
        if ($request->has('email') || $request->has('portal_email')) {
            $doc->email = $email;
        }
        $doc->save();

        return response()->json([
            'success' => true,
            'message' => 'Credentials (Email & Password) saved successfully!',
            'email' => $person->portal_email,
            'password' => $person->portal_password,
            'person_id' => $person->id,
        ]);
    }

    /**
     * Update all 5 columns (Passport, Picture, Medical, ID, and Credentials) in one go.
     */
    public function updateAll(Request $request, $personId)
    {
        $person = BookingPerson::findOrFail($personId);
        $uploadDir = public_path('uploads/booking_persons');
        if (!File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true, true);
        }

        // 1. Passport
        if ($request->hasFile('passport')) {
            $file = $request->file('passport');
            $filename = 'pass_' . time() . '_' . $person->id . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $person->passport_image = 'uploads/booking_persons/' . $filename;
        }

        // Auto-fill person details if scanned from client (MRZ / OCR) or provided
        if ($request->filled('given_name')) $person->given_name = trim($request->input('given_name'));
        if ($request->filled('surname')) $person->surname = trim($request->input('surname'));
        if ($request->filled('father_name')) $person->father_name = trim($request->input('father_name'));
        if ($request->filled('scanned_name')) {
            $person->full_name = trim($request->input('scanned_name'));
        } elseif ($request->filled('given_name') || $request->filled('surname')) {
            $person->full_name = trim(($request->input('given_name') ?: '') . ' ' . ($request->input('surname') ?: ''));
        }
        if ($request->filled('passport_number')) $person->passport_number = trim($request->input('passport_number'));
        if ($request->filled('gender') && in_array(ucfirst(strtolower($request->input('gender'))), ['Male', 'Female'])) {
            $person->gender = ucfirst(strtolower($request->input('gender')));
        }
        if ($request->filled('dob')) $person->dob = trim($request->input('dob'));
        if ($request->filled('date_of_issue')) {
            $person->date_of_issue = trim($request->input('date_of_issue'));
            $person->passport_issue_date = trim($request->input('date_of_issue'));
        }
        if ($request->filled('passport_expiry_date')) $person->passport_expiry_date = trim($request->input('passport_expiry_date'));
        if ($request->filled('cnic')) $person->cnic = trim($request->input('cnic'));

        // 2. Picture
        if ($request->hasFile('picture')) {
            $file = $request->file('picture');
            $filename = 'photo_' . time() . '_' . $person->id . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $this->resizeImageToMaxDimensions($uploadDir . DIRECTORY_SEPARATOR . $filename, 480, 640);
            $person->photo = 'uploads/booking_persons/' . $filename;
        }

        // 3. Medical
        if ($request->hasFile('medical')) {
            $file = $request->file('medical');
            $filename = 'med_' . time() . '_' . $person->id . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $person->medical_document = 'uploads/booking_persons/' . $filename;
        }

        // 4. ID
        if ($request->hasFile('id_document')) {
            $file = $request->file('id_document');
            $filename = 'id_' . time() . '_' . $person->id . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $person->id_document = 'uploads/booking_persons/' . $filename;
        }

        // 5. Credentials (Email & Password)
        if ($request->has('email') || $request->has('portal_email')) {
            $person->portal_email = $request->input('email', $request->input('portal_email'));
        }
        if ($request->has('password')) {
            $person->portal_password = $request->input('password');
        }

        $person->save();

        // Sync PersonDocument
        $doc = PersonDocument::firstOrNew(['person_id' => $person->id]);
        $doc->booking_id = $person->booking_id;
        if (!empty($person->passport_image)) $doc->passport = $person->passport_image;
        if (!empty($person->medical_document)) $doc->medical = $person->medical_document;
        if (!empty($person->id_document)) {
            $doc->id_document = $person->id_document;
            $doc->nic_front = $person->id_document;
        }
        if (isset($person->portal_password)) $doc->password = $person->portal_password;
        if (isset($person->portal_email)) $doc->email = $person->portal_email;
        $doc->save();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'All documents & credentials updated successfully!',
                'person' => [
                    'id' => $person->id,
                    'passport' => $person->passport_image ? asset($person->passport_image) : null,
                    'picture' => $person->photo ? asset($person->photo) : null,
                    'medical' => $person->medical_document ? asset($person->medical_document) : null,
                    'id_document' => $person->id_document ? asset($person->id_document) : null,
                    'email' => $person->portal_email ?? '',
                    'password' => $person->portal_password ?? '',
                ]
            ]);
        }

        return redirect()->back()->with('success', 'Pilgrim documents and credentials updated successfully!');
    }

    /**
     * Delete an individual document.
     */
    public function deleteDocument(Request $request, $personId, $type)
    {
        $person = BookingPerson::findOrFail($personId);

        $path = null;
        switch ($type) {
            case 'passport':
                $path = $person->passport_image;
                $person->passport_image = null;
                break;
            case 'picture':
                $path = $person->photo;
                $person->photo = null;
                break;
            case 'medical':
                $path = $person->medical_document;
                $person->medical_document = null;
                break;
            case 'id_document':
                $path = $person->id_document;
                $person->id_document = null;
                break;
        }

        if ($path && file_exists(public_path($path))) {
            @unlink(public_path($path));
        }

        $person->save();

        // Sync PersonDocument
        $doc = PersonDocument::where('person_id', $person->id)->first();
        if ($doc) {
            if ($type === 'passport') $doc->passport = null;
            if ($type === 'medical') $doc->medical = null;
            if ($type === 'id_document') {
                $doc->id_document = null;
                $doc->nic_front = null;
            }
            $doc->save();
        }

        return response()->json([
            'success' => true,
            'message' => ucfirst(str_replace('_', ' ', $type)) . ' deleted successfully!',
            'type' => $type,
            'person_id' => $person->id,
        ]);
    }

    /**
     * Download all documents of a booking as a single ZIP archive.
     */
    public function downloadZip($id)
    {
        $booking = Booking::with('persons')->findOrFail($id);

        if (!class_exists('ZipArchive')) {
            return redirect()->back()->with('error', 'ZipArchive extension is not available on this server.');
        }

        $zip = new ZipArchive();
        $zipFilename = 'Booking_' . $booking->id . '_Documents_' . date('Ymd_His') . '.zip';
        $zipPath = public_path('uploads/' . $zipFilename);

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            foreach ($booking->persons as $idx => $p) {
                $folder = 'Pilgrim_' . ($idx + 1) . '_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $p->full_name);

                $docs = [
                    'Passport' => $p->passport_image,
                    'Picture' => $p->photo,
                    'Medical' => $p->medical_document,
                    'ID' => $p->id_document,
                ];

                foreach ($docs as $name => $relPath) {
                    if (!empty($relPath) && file_exists(public_path($relPath))) {
                        $ext = pathinfo($relPath, PATHINFO_EXTENSION);
                        $zip->addFile(public_path($relPath), $folder . '/' . $name . '.' . $ext);
                    }
                }

                // Add Credentials text file if email or password exists
                if (!empty($p->portal_password) || !empty($p->portal_email)) {
                    $credContent = "Pilgrim Name: {$p->full_name}\n";
                    $credContent .= "Hajj ID: {$p->hajj_id}\n";
                    $credContent .= "Passport Number: {$p->passport_number}\n";
                    $credContent .= "CNIC: {$p->cnic}\n";
                    if (!empty($p->portal_email)) {
                        $credContent .= "Portal / Nusuk Email: {$p->portal_email}\n";
                    }
                    if (!empty($p->portal_password)) {
                        $credContent .= "Portal / Nusuk Password: {$p->portal_password}\n";
                    }
                    $zip->addFromString($folder . '/credentials.txt', $credContent);
                }
            }
            $zip->close();

            return response()->download($zipPath)->deleteFileAfterSend(true);
        }

        return redirect()->back()->with('error', 'Could not create ZIP archive.');
    }

    /**
     * Scan a passport image using Groq Vision API + server-side MRZ cross-verification.
     */
    public function scanPassport(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpeg,png,jpg,webp|max:10240',
        ]);

        $apiKey = config('services.groq.key') ?: env('groq_api_key');
        $geminiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');
        if (empty($apiKey) && empty($geminiKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Vision API key is not configured (GROQ_API_KEY / GEMINI_API_KEY).',
            ], 500);
        }

        $file = $request->file('file');
        $model = config('services.groq.vision_model', 'qwen/qwen3.8-27b');

        // Cache identical passport images by SHA-256 hash to avoid burning duplicate API tokens
        $fileHash = @hash_file('sha256', $file->getRealPath());
        $cacheKey = $fileHash ? ('groq_passport_scan_v2_' . $fileHash) : null;
        if ($cacheKey && Cache::has($cacheKey)) {
            return response()->json([
                'success' => true,
                'source'  => 'cache',
                'cached'  => true,
                'data'    => Cache::get($cacheKey),
            ]);
        }

        // Prepare optimized base64 image (resize up to 1600px max for sharp MRZ & accurate Pakistani CNIC/issue date)
        $base64DataUri = $this->encodeImageForVision($file->getRealPath(), $file->getMimeType(), 1600, 1600);

        $prompt = <<<'PROMPT'
You are an expert passport OCR and MRZ (Machine Readable Zone) reader.
Carefully read BOTH the Visual Inspection Zone (VIZ) and the 2-line MRZ at the bottom of this passport image.

CRITICAL RULES:
1. In the MRZ (bottom 2 lines), `<` characters are filler/separator symbols — NEVER read `<<<` as letters like S, L, K, or C.
2. MRZ Line 1 format: `P<COUNTRY_CODE<SURNAME<<GIVEN_NAMES<<<<...`
   - Everything between `P<XXX` and `<<` is the `surname`.
   - Everything after `<<` (before trailing `<<<`) is `given_name` (replace single `<` with space).
3. MRZ Line 2 format: `PASSPORT_NO(9 chars) + CHECK_DIGIT + NATIONALITY(3) + DOB(YYMMDD) + CHECK + SEX(M or F) + EXPIRY(YYMMDD) + CHECK + PERSONAL_NO/CNIC`
   - Read the exact `passport_number` (e.g. `AG7988741`, do not drop the leading letter).
   - `gender`: `"Female"` if Sex is `F`, `"Male"` if Sex is `M`.
   - For Pakistani passports, the 13-digit personal/CNIC number (e.g. `42101-8420874-4`) appears in VIZ and MRZ Line 2.
4. `father_name`: Read from "Father's / Husband's Name" on the passport bio page.
5. `date_of_issue`: Read from "Date of Issue" on the passport bio page (format `YYYY-MM-DD`).
6. `full_name`: Must be `given_name + " " + surname` in uppercase (e.g. `"SHIMAILA TOUFIQ"`), NEVER include `<<<` or `SSSSSS`.
7. Format all dates (`dob`, `date_of_issue`, `passport_expiry_date`) as `YYYY-MM-DD`.

Return ONLY a valid JSON object with these exact keys (use empty string `""` if a field is unreadable):
{
  "given_name": "",
  "surname": "",
  "full_name": "",
  "father_name": "",
  "passport_number": "",
  "cnic": "",
  "gender": "",
  "dob": "",
  "date_of_issue": "",
  "passport_expiry_date": "",
  "mrz_line_1": "",
  "mrz_line_2": ""
}
PROMPT;

        $rateLimitedResponse = null;

        try {
            if (!empty($apiKey)) {
                $payload = [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => [
                                ['type' => 'text', 'text' => $prompt],
                                ['type' => 'image_url', 'image_url' => ['url' => $base64DataUri]],
                            ],
                        ],
                    ],
                    'temperature' => 0,
                    'max_tokens' => 700,
                    'response_format' => ['type' => 'json_object'],
                ];

                $response = Http::withToken($apiKey)
                    ->timeout(45)
                    ->post('https://api.groq.com/openai/v1/chat/completions', $payload);

                // Retry ONCE only for short per-minute (ITPM/TPM/RPM) rate limits — never retry daily TPD/RPD limits
                if ($response->status() === 429) {
                    $bodyText = (string) $response->body();
                    $isDailyLimit = (bool) preg_match('/per day|\(TPD\)|\(RPD\)/i', $bodyText);
                    $retryAfter = (float) ($response->header('Retry-After') ?: 0);
                    if ($retryAfter <= 0 && preg_match('/try again in\s+([\d.]+)s/i', $bodyText, $rm)) {
                        $retryAfter = (float) $rm[1];
                    }

                    if (!$isDailyLimit && $retryAfter > 0 && $retryAfter <= 12) {
                        sleep((int) ceil($retryAfter) + 1);
                        $response = Http::withToken($apiKey)
                            ->timeout(45)
                            ->post('https://api.groq.com/openai/v1/chat/completions', $payload);
                    }
                }

                if ($response->successful()) {
                    $content = $response->json('choices.0.message.content', '');
                    $parsed = $this->extractJsonFromModelResponse($content);

                    if (is_array($parsed)) {
                        $refined = $this->refinePassportDataWithMrz($parsed);
                        if ($cacheKey && !empty($refined['passportNumber']) && !empty($refined['fullName'])) {
                            Cache::put($cacheKey, $refined, now()->addDays(30));
                        }
                        return response()->json([
                            'success' => true,
                            'source'  => 'groq_vision',
                            'data'    => $refined,
                        ]);
                    }
                } else {
                    $status = $response->status();
                    $bodyText = (string) $response->body();
                    Log::warning('Groq Vision Passport Scan failed', [
                        'status' => $status,
                        'body' => $bodyText,
                    ]);

                    if ($status === 429) {
                        $isDailyLimit = (bool) preg_match('/per day|\(TPD\)|\(RPD\)/i', $bodyText);
                        $retryHint = '';
                        if (preg_match('/try again in\s+([0-9hms.\s]+)/i', $bodyText, $hm)) {
                            $retryHint = trim($hm[1]);
                        }
                        $rateLimitedResponse = response()->json([
                            'success'      => false,
                            'rate_limited' => true,
                            'limit_type'   => $isDailyLimit ? 'daily' : 'per_minute',
                            'retry_after'  => $retryHint,
                            'message'      => $isDailyLimit
                                ? 'Groq daily vision limit full (200K/day)' . ($retryHint ? " — resets in {$retryHint}" : '') . '. Trying fallback OCR.'
                                : 'Groq per-minute rate limit hit' . ($retryHint ? " — retry in {$retryHint}" : '') . '. Trying fallback OCR.',
                        ], 429);
                    }
                }
            }

            // Optional fallback: Google Gemini Vision API (if GEMINI_API_KEY is configured in .env)
            if (!empty($geminiKey)) {
                $geminiParsed = $this->scanPassportWithGemini($geminiKey, $base64DataUri, $prompt);
                if (is_array($geminiParsed)) {
                    $refined = $this->refinePassportDataWithMrz($geminiParsed);
                    if ($cacheKey && !empty($refined['passportNumber']) && !empty($refined['fullName'])) {
                        Cache::put($cacheKey, $refined, now()->addDays(30));
                    }
                    return response()->json([
                        'success' => true,
                        'source'  => 'gemini_vision',
                        'data'    => $refined,
                    ]);
                }
            }

            if ($rateLimitedResponse) {
                return $rateLimitedResponse;
            }

            return response()->json([
                'success' => false,
                'message' => 'Vision API could not read this passport right now.',
            ], 502);
        } catch (\Throwable $e) {
            Log::error('Groq Vision Passport Scan exception: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Passport scan failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Fallback passport OCR using Google Gemini Vision API (when GEMINI_API_KEY is set).
     */
    private function scanPassportWithGemini(string $apiKey, string $base64DataUri, string $prompt): ?array
    {
        if (!preg_match('/^data:([^;]+);base64,(.+)$/s', $base64DataUri, $m)) {
            return null;
        }
        $mimeType = $m[1];
        $b64Data = $m[2];
        $geminiModel = config('services.gemini.model', 'gemini-2.5-flash');

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$geminiModel}:generateContent?key=" . urlencode($apiKey);
        $response = Http::timeout(45)->post($url, [
            'contents' => [[
                'parts' => [
                    ['text' => $prompt],
                    ['inline_data' => ['mime_type' => $mimeType, 'data' => $b64Data]],
                ],
            ]],
            'generationConfig' => [
                'temperature' => 0,
                'responseMimeType' => 'application/json',
            ],
        ]);

        if (!$response->successful()) {
            Log::warning('Gemini Vision Passport Scan failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            return null;
        }

        $text = (string) $response->json('candidates.0.content.parts.0.text', '');
        return $this->extractJsonFromModelResponse($text);
    }

    private function extractJsonFromModelResponse(string $content): ?array
    {
        $trimmed = trim($content);
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $trimmed, $m)) {
            $trimmed = $m[1];
        } elseif (preg_match('/(\{.*\})/s', $trimmed, $m)) {
            $trimmed = $m[1];
        }

        $decoded = json_decode($trimmed, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function refinePassportDataWithMrz(array $raw): array
    {
        $cleanText = fn($v) => trim(preg_replace('/\s+/', ' ', str_replace('<', ' ', (string)$v)));

        $givenName = strtoupper($cleanText($raw['given_name'] ?? ''));
        $surname   = strtoupper($cleanText($raw['surname'] ?? ''));
        $father    = strtoupper($cleanText($raw['father_name'] ?? ''));
        $passNo    = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string)($raw['passport_number'] ?? '')));
        $cnic      = trim((string)($raw['cnic'] ?? ''));
        $gender    = ucfirst(strtolower(trim((string)($raw['gender'] ?? ''))));
        $dob       = trim((string)($raw['dob'] ?? ''));
        $issueDate = trim((string)($raw['date_of_issue'] ?? ''));
        $expiry    = trim((string)($raw['passport_expiry_date'] ?? ''));
        $mrz1      = strtoupper(preg_replace('/\s+/', '', (string)($raw['mrz_line_1'] ?? '')));
        $mrz2      = strtoupper(preg_replace('/\s+/', '', (string)($raw['mrz_line_2'] ?? '')));

        if ($mrz1 !== '' && preg_match('/^P[<A-Z]{1}[A-Z]{3}(.+)$/', $mrz1, $m1)) {
            $nameSegment = rtrim($m1[1], '<');
            $parts = preg_split('/<{2,}/', $nameSegment);
            if (count($parts) >= 2) {
                $mrzSurname = trim(str_replace('<', ' ', $parts[0]));
                $mrzGiven   = trim(str_replace('<', ' ', $parts[1]));
                if ($mrzSurname !== '') {
                    $surname = strtoupper(preg_replace('/\s+/', ' ', $mrzSurname));
                }
                if ($mrzGiven !== '') {
                    $givenName = strtoupper(preg_replace('/\s+/', ' ', $mrzGiven));
                }
            }
        }

        if ($mrz2 !== '') {
            if (preg_match('/^([A-Z0-9<]{9})\d([A-Z]{3})(\d{6})\d([MF<])(\d{6})/', $mrz2, $m2)) {
                $mrzPass = str_replace('<', '', $m2[1]);
                if (strlen($mrzPass) >= 6) {
                    $passNo = $mrzPass;
                }
                $mrzDob = $this->formatMrzDate($m2[3], true);
                if ($mrzDob !== '') {
                    $dob = $mrzDob;
                }
                if ($m2[4] === 'F') {
                    $gender = 'Female';
                } elseif ($m2[4] === 'M') {
                    $gender = 'Male';
                }
                $mrzExp = $this->formatMrzDate($m2[5], false);
                if ($mrzExp !== '') {
                    $expiry = $mrzExp;
                }
            }

            if ($cnic === '' && preg_match('/(\d{13})/', $mrz2, $cm)) {
                $d = $cm[1];
                $cnic = substr($d, 0, 5) . '-' . substr($d, 5, 7) . '-' . substr($d, 12, 1);
            }
        }

        $digitsCnic = preg_replace('/\D/', '', $cnic);
        if (strlen($digitsCnic) === 13) {
            $cnic = substr($digitsCnic, 0, 5) . '-' . substr($digitsCnic, 5, 7) . '-' . substr($digitsCnic, 12, 1);
        }

        if (!in_array($gender, ['Male', 'Female'])) {
            $gender = stripos($gender, 'f') === 0 ? 'Female' : 'Male';
        }

        $fullName = trim($givenName . ' ' . $surname);
        if ($fullName === '') {
            $fullName = strtoupper($cleanText($raw['full_name'] ?? ''));
        }

        return [
            'givenName'      => $givenName,
            'surname'        => $surname,
            'fullName'       => $fullName,
            'fatherName'     => $father,
            'passportNumber' => $passNo,
            'cnic'           => $cnic,
            'gender'         => $gender,
            'dob'            => $dob,
            'issueDate'      => $issueDate,
            'expiryDate'     => $expiry,
            'mrzLine1'       => $mrz1,
            'mrzLine2'       => $mrz2,
        ];
    }

    private function formatMrzDate(string $yymmdd, bool $isDob): string
    {
        if (strlen($yymmdd) !== 6 || !ctype_digit($yymmdd)) {
            return '';
        }
        $yy = (int)substr($yymmdd, 0, 2);
        $mm = substr($yymmdd, 2, 2);
        $dd = substr($yymmdd, 4, 2);
        $currentTwoDigitYear = (int)date('y');
        $century = $isDob ? ($yy > $currentTwoDigitYear ? '19' : '20') : ($yy < 70 ? '20' : '19');

        return "{$century}{$yymmdd[0]}{$yymmdd[1]}-{$mm}-{$dd}";
    }

    /**
     * Encode an image to base64 data URI, scaling down if larger than maxWidth x maxHeight.
     */
    private function encodeImageForVision(string $filePath, string $mimeType, int $maxWidth = 1600, int $maxHeight = 1600): string
    {
        if (!extension_loaded('gd')) {
            return 'data:' . $mimeType . ';base64,' . base64_encode(file_get_contents($filePath));
        }

        $info = @getimagesize($filePath);
        if (!$info) {
            return 'data:' . $mimeType . ';base64,' . base64_encode(file_get_contents($filePath));
        }

        [$origW, $origH, $imgType] = $info;
        $src = $this->createGdImageFromFile($filePath, $imgType);
        if (!$src) {
            return 'data:' . $mimeType . ';base64,' . base64_encode(file_get_contents($filePath));
        }

        if ($imgType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $src = $this->fixJpegOrientation($src, $filePath);
            $origW = imagesx($src);
            $origH = imagesy($src);
        }

        $scale = min($maxWidth / $origW, $maxHeight / $origH, 1.0);
        $newW = max(1, (int)round($origW * $scale));
        $newH = max(1, (int)round($origH * $scale));

        $dst = imagecreatetruecolor($newW, $newH);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        ob_start();
        imagejpeg($dst, null, 90);
        $jpegBytes = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        return 'data:image/jpeg;base64,' . base64_encode($jpegBytes);
    }

    /**
     * Resize an uploaded image on disk in-place so it fits within maxWidth x maxHeight (e.g. 480x640).
     */
    private function resizeImageToMaxDimensions(string $filePath, int $maxWidth = 480, int $maxHeight = 640): void
    {
        if (!extension_loaded('gd') || !file_exists($filePath)) {
            return;
        }

        $info = @getimagesize($filePath);
        if (!$info) {
            return;
        }

        [$origW, $origH, $imgType] = $info;
        if ($origW <= $maxWidth && $origH <= $maxHeight) {
            return;
        }

        $src = $this->createGdImageFromFile($filePath, $imgType);
        if (!$src) {
            return;
        }

        if ($imgType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $src = $this->fixJpegOrientation($src, $filePath);
            $origW = imagesx($src);
            $origH = imagesy($src);
        }

        $scale = min($maxWidth / $origW, $maxHeight / $origH, 1.0);
        $newW = max(1, (int)round($origW * $scale));
        $newH = max(1, (int)round($origH * $scale));

        $dst = imagecreatetruecolor($newW, $newH);

        if ($imgType === IMAGETYPE_PNG || $imgType === IMAGETYPE_WEBP) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
            imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        match ($imgType) {
            IMAGETYPE_PNG  => imagepng($dst, $filePath, 6),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($dst, $filePath, 88) : imagejpeg($dst, $filePath, 88),
            default        => imagejpeg($dst, $filePath, 88),
        };

        imagedestroy($src);
        imagedestroy($dst);
    }

    private function createGdImageFromFile(string $filePath, int $imgType)
    {
        return match ($imgType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($filePath),
            IMAGETYPE_PNG  => @imagecreatefrompng($filePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($filePath) : null,
            default        => null,
        };
    }

    private function fixJpegOrientation($img, string $filePath)
    {
        $exif = @exif_read_data($filePath);
        if (!empty($exif['Orientation'])) {
            return match ((int)$exif['Orientation']) {
                3 => imagerotate($img, 180, 0),
                6 => imagerotate($img, -90, 0),
                8 => imagerotate($img, 90, 0),
                default => $img,
            };
        }
        return $img;
    }
}
