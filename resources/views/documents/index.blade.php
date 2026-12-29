@extends('layout.master')

@section('title', 'Upload Documents & Credentials')
@section('header-title', 'Upload Documents')

@section('content')
<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <!-- PAGE TITLE & BREADCRUMB -->
            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column justify-content-between">
                <div class="flex-grow-1">
                    <h4 class="fs-18 fw-bold m-0 text-dark">
                        <i class="mdi mdi-folder-upload-outline text-primary me-2"></i>Pilgrim Documents & Portal Passwords
                    </h4>
                    <p class="text-muted fs-13 mb-0">Upload and manage Passport, Picture, Medical, ID, and Nusuk/Portal Password for each travelling pilgrim.</p>
                </div>
                <div class="d-flex align-items-center gap-2 mt-2 mt-sm-0">
                    @if($selectedBooking)
                        <a href="{{ route('documents.zip', $selectedBooking->id) }}" class="btn btn-sm btn-outline-success">
                            <i class="mdi mdi-download me-1"></i>Download All (ZIP)
                        </a>
                        <a href="{{ route('booking.show', $selectedBooking->id) }}" class="btn btn-sm btn-outline-primary" target="_blank">
                            <i class="mdi mdi-eye me-1"></i>View Booking
                        </a>
                    @endif
                    <a href="{{ route('booking.create') }}" class="btn btn-sm btn-primary">
                        <i class="mdi mdi-plus me-1"></i>New Booking
                    </a>
                </div>
            </div>

            <!-- SUCCESS / ERROR ALERTS -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="mdi mdi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="mdi mdi-alert-circle me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- 1. FILTER & BOOKING SELECTOR CARD -->
            <div class="card mb-3 border shadow-sm">
                <div class="card-body p-3">
                    <form action="{{ Route::has('documents.index') ? route('documents.index') : url('admin/documents') }}" method="GET" id="filterForm">
                        <div class="row g-2 align-items-center">

                            <!-- Booking Select Dropdown -->
                            <div class="col-lg-4 col-md-6">
                                <label class="form-label fw-bold fs-12 mb-1">
                                    <i class="mdi mdi-book-open-page-variant me-1 text-primary"></i>Select Booking (Fetch Pilgrims)
                                </label>
                                <select name="booking_id" id="bookingSelect" class="form-select form-select-sm select2" onchange="this.form.submit()">
                                    <option value="">-- All Bookings (Show All Pilgrims) --</option>
                                    @foreach($allBookings as $b)
                                        @php
                                            $prefix = $b->persons->pluck('hb_number')->filter()->first() ?: ($b->package?->next_booking_code ?? ($b->package?->code ?? 'AZ ' . str_pad($b->id, 2, '0', STR_PAD_LEFT)));
                                            $cName = $b->client?->name ?? 'Guest';
                                            $pkgTitle = $b->package->package_title ?? ($b->package->name ?? ($b->package_name ?? 'Hajj Package'));
                                            $paxCount = $b->persons->count() ?: ($b->no_of_pax ?? 1);
                                        @endphp
                                        <option value="{{ $b->id }}" {{ (string)$bookingId === (string)$b->id ? 'selected' : '' }}>
                                            [{{ $prefix }}] {{ $cName }} ({{ $paxCount }} Pax) — {{ $pkgTitle }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Search Input -->
                            <div class="col-lg-3 col-md-6">
                                <label class="form-label fw-bold fs-12 mb-1">
                                    <i class="mdi mdi-magnify me-1 text-primary"></i>Search Pilgrim / ID / Passport
                                </label>
                                <input type="text" name="search" class="form-control form-control-sm"
                                       placeholder="Name, Passport #, CNIC, Hajj ID..." value="{{ $search ?? '' }}">
                            </div>

                            <!-- Document Status Filter -->
                            <div class="col-lg-3 col-md-6">
                                <label class="form-label fw-bold fs-12 mb-1">
                                    <i class="mdi mdi-filter-variant me-1 text-primary"></i>Filter by Missing Document
                                </label>
                                <select name="doc_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="all" {{ ($docFilter ?? 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
                                    <option value="missing_passport" {{ ($docFilter ?? '') === 'missing_passport' ? 'selected' : '' }}>Missing Passport</option>
                                    <option value="missing_picture" {{ ($docFilter ?? '') === 'missing_picture' ? 'selected' : '' }}>Missing Picture</option>
                                    <option value="missing_medical" {{ ($docFilter ?? '') === 'missing_medical' ? 'selected' : '' }}>Missing Medical</option>
                                    <option value="missing_id" {{ ($docFilter ?? '') === 'missing_id' ? 'selected' : '' }}>Missing ID</option>
                                    <option value="missing_password" {{ ($docFilter ?? '') === 'missing_password' ? 'selected' : '' }}>Missing Password</option>
                                    <option value="invalid_passport_expiry" {{ ($docFilter ?? '') === 'invalid_passport_expiry' ? 'selected' : '' }}>⚠️ Invalid / Expiring Passport (&lt; 6 Mos for Hajj)</option>
                                    <option value="valid_passport_expiry" {{ ($docFilter ?? '') === 'valid_passport_expiry' ? 'selected' : '' }}>✅ Valid Hajj Passport (&ge; 6 Mos)</option>
                                    <option value="complete" {{ ($docFilter ?? '') === 'complete' ? 'selected' : '' }}>100% Complete Only</option>
                                </select>
                            </div>

                            <!-- Buttons -->
                            <div class="col-lg-2 col-md-6 d-flex gap-1 align-self-end">
                                <button type="submit" class="btn btn-sm btn-primary flex-fill">
                                    <i class="mdi mdi-filter"></i> Apply
                                </button>
                                <a href="{{ Route::has('documents.index') ? route('documents.index') : url('admin/documents') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
                                    <i class="mdi mdi-refresh"></i>
                                </a>
                            </div>

                        </div>
                    </form>
                </div>
            </div>

            <!-- 2. SELECTED BOOKING DETAILS SNAPSHOT (Fetch details) -->
            @if($selectedBooking)
                @php
                    $bPrefix = $selectedBooking->persons->pluck('hb_number')->filter()->first() ?: ($selectedBooking->package?->code ?? 'AZ 01');
                    $bPkgName = $selectedBooking->package->package_title ?? ($selectedBooking->package->name ?? ($selectedBooking->package_name ?? 'Hajj Package'));
                    $bCamp = $selectedBooking->camp ?? ($selectedBooking->package->maktab ?? 'N/A');
                    $bRef = ($selectedBooking->company ?? $selectedBooking->client?->referral)->company_name ?? 'Direct';
                @endphp
                <div class="card mb-3 border-primary shadow-sm" style="border-left: 5px solid #2563eb !important; background: linear-gradient(to right, #eff6ff 0%, #ffffff 100%);">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <span class="badge bg-primary text-white fs-12 px-2 py-1 mb-1">
                                    <i class="mdi mdi-tag me-1"></i>Prefix: {{ $bPrefix }}
                                </span>
                                <span class="badge bg-dark text-warning fs-12 px-2 py-1 mb-1">
                                    {{ strtoupper($selectedBooking->package_type ?? 'HAJJ') }} {{ $selectedBooking->package_year ?? date('Y') }}
                                </span>
                                <h5 class="fs-16 fw-bold text-dark m-0 mt-1">
                                    {{ $selectedBooking->client?->name ?? 'Client' }}
                                    <small class="text-muted fs-12 ms-2"><i class="mdi mdi-phone me-1"></i>{{ $selectedBooking->client?->phone ?? 'N/A' }}</small>
                                    <small class="text-muted fs-12 ms-2"><i class="mdi mdi-card-account-details me-1"></i>CNIC: {{ $selectedBooking->client?->cnic ?? 'N/A' }}</small>
                                </h5>
                            </div>
                            <div class="text-md-end text-start">
                                <div class="fs-13 text-dark">
                                    <strong>Package:</strong> {{ $bPkgName }} · <strong>Camp:</strong> {{ $bCamp }}
                                </div>
                                <div class="fs-12 text-muted mt-1">
                                    <strong>Total Pax:</strong> {{ $selectedBooking->persons->count() ?: ($selectedBooking->no_of_pax ?? 1) }} Persons ·
                                    <strong>Care Of:</strong> {{ $selectedBooking->care_of ?? '—' }} ·
                                    <strong>Referral:</strong> {{ $bRef }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- 3. DOCUMENT STATS PROGRESS CARDS (Matching User's Columns) -->
            <div class="row g-2 mb-3">
                <!-- Total Pilgrims -->
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="card mb-0 border shadow-sm h-100">
                        <div class="card-body p-2 text-center">
                            <span class="text-muted fs-11 fw-bold text-uppercase">Total Pilgrims</span>
                            <h3 class="fs-20 fw-bold text-dark my-1">{{ $stats['total'] }}</h3>
                            <small class="text-muted" style="font-size:10.5px;">Travelling Persons</small>
                        </div>
                    </div>
                </div>
                <!-- 1. PASSPORT -->
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="card mb-0 border shadow-sm h-100" style="border-top: 3px solid #0284c7 !important;">
                        <div class="card-body p-2 text-center">
                            <span class="text-muted fs-11 fw-bold text-uppercase"><i class="mdi mdi-file-document-outline text-info me-1"></i>PASSPORT</span>
                            <h3 class="fs-20 fw-bold text-info my-1">{{ $stats['passport'] }} / {{ $stats['total'] }}</h3>
                            @php $pPct = $stats['total'] > 0 ? round(($stats['passport'] / $stats['total']) * 100) : 0; @endphp
                            <div class="progress" style="height: 4px;">
                                <div class="progress-bar bg-info" style="width: {{ $pPct }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- 2. PICTURE -->
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="card mb-0 border shadow-sm h-100" style="border-top: 3px solid #10b981 !important;">
                        <div class="card-body p-2 text-center">
                            <span class="text-muted fs-11 fw-bold text-uppercase"><i class="mdi mdi-camera text-success me-1"></i>PICTURE</span>
                            <h3 class="fs-20 fw-bold text-success my-1">{{ $stats['picture'] }} / {{ $stats['total'] }}</h3>
                            @php $picPct = $stats['total'] > 0 ? round(($stats['picture'] / $stats['total']) * 100) : 0; @endphp
                            <div class="progress" style="height: 4px;">
                                <div class="progress-bar bg-success" style="width: {{ $picPct }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- 3. MEDICAL -->
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="card mb-0 border shadow-sm h-100" style="border-top: 3px solid #f59e0b !important;">
                        <div class="card-body p-2 text-center">
                            <span class="text-muted fs-11 fw-bold text-uppercase"><i class="mdi mdi-hospital-box-outline text-warning me-1"></i>MEDICAL</span>
                            <h3 class="fs-20 fw-bold text-warning my-1">{{ $stats['medical'] }} / {{ $stats['total'] }}</h3>
                            @php $medPct = $stats['total'] > 0 ? round(($stats['medical'] / $stats['total']) * 100) : 0; @endphp
                            <div class="progress" style="height: 4px;">
                                <div class="progress-bar bg-warning" style="width: {{ $medPct }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- 4. ID -->
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="card mb-0 border shadow-sm h-100" style="border-top: 3px solid #8b5cf6 !important;">
                        <div class="card-body p-2 text-center">
                            <span class="text-muted fs-11 fw-bold text-uppercase"><i class="mdi mdi-card-account-details-outline text-purple me-1"></i>ID (CNIC)</span>
                            <h3 class="fs-20 fw-bold my-1" style="color:#8b5cf6;">{{ $stats['id'] }} / {{ $stats['total'] }}</h3>
                            @php $idPct = $stats['total'] > 0 ? round(($stats['id'] / $stats['total']) * 100) : 0; @endphp
                            <div class="progress" style="height: 4px;">
                                <div class="progress-bar" style="background:#8b5cf6; width: {{ $idPct }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- 5. EMAIL & PASSWORD -->
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="card mb-0 border shadow-sm h-100" style="border-top: 3px solid #ef4444 !important;">
                        <div class="card-body p-2 text-center">
                            <span class="text-muted fs-11 fw-bold text-uppercase"><i class="mdi mdi-account-key-outline text-danger me-1"></i>EMAIL & PASSWORD</span>
                            <h3 class="fs-20 fw-bold text-danger my-1">{{ $stats['password'] }} / {{ $stats['total'] }}</h3>
                            @php $pwPct = $stats['total'] > 0 ? round(($stats['password'] / $stats['total']) * 100) : 0; @endphp
                            <div class="progress" style="height: 4px;">
                                <div class="progress-bar bg-danger" style="width: {{ $pwPct }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. MAIN DOCUMENTS TABLE -->
            <div class="card border shadow-sm">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="card-title m-0 fw-bold fs-15 text-dark">
                            <i class="mdi mdi-table me-1 text-primary"></i>Pilgrim Documents Roster
                        </h5>
                        <span class="badge bg-light text-dark border">{{ $persons->total() }} Records</span>
                    </div>
                    <div class="text-muted small">
                        <i class="mdi mdi-information-outline text-info"></i> Documents overview. To upload, scan, or update documents & credentials, click the <strong class="text-primary">"Manage"</strong> button per pilgrim.
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0" id="docsTable">
                            <thead class="table-dark" style="background: #0f172a; color:#ffffff;">
                                <tr>
                                    <th style="width: 40px;" class="text-center">#</th>
                                    <th style="min-width: 200px;">PILGRIM / PERSON</th>
                                    <th style="min-width: 150px;" class="text-center">
                                        <i class="mdi mdi-file-document-outline me-1 text-info"></i>PASSPORT
                                    </th>
                                    <th style="min-width: 130px;" class="text-center">
                                        <i class="mdi mdi-camera me-1 text-success"></i>PICTURE
                                    </th>
                                    <th style="min-width: 150px;" class="text-center">
                                        <i class="mdi mdi-hospital-box-outline me-1 text-warning"></i>MEDICAL
                                    </th>
                                    <th style="min-width: 150px;" class="text-center">
                                        <i class="mdi mdi-card-account-details-outline me-1 text-purple"></i>ID
                                    </th>
                                    <th style="min-width: 220px;" class="text-center">
                                        <i class="mdi mdi-account-key-outline me-1 text-danger"></i>EMAIL & PASSWORD
                                    </th>
                                    <th style="width: 110px;" class="text-center">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($persons as $idx => $p)
                                    @php
                                        $rowBooking = $p->booking;
                                        $pPrefix = $p->hb_number ?: ($rowBooking->persons->pluck('hb_number')->filter()->first() ?: 'AZ 01');
                                        $hajjId = $p->hajj_id ?: ('BG' . str_pad($p->id, 3, '0', STR_PAD_LEFT));
                                    @endphp
                                    <tr id="person_row_{{ $p->id }}" data-person-id="{{ $p->id }}">
                                        <!-- Index -->
                                        <td class="text-center fw-bold text-muted" style="font-size:12px;">
                                            {{ $persons->firstItem() + $idx }}
                                        </td>

                                        <!-- Pilgrim Details -->
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="position-relative flex-shrink-0">
                                                    @if(!empty($p->photo) && file_exists(public_path($p->photo)))
                                                        <img src="{{ asset($p->photo) }}?v={{ time() }}" alt="{{ $p->full_name }}"
                                                             class="rounded-circle border" style="width: 38px; height: 38px; object-fit: cover;">
                                                    @else
                                                        <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center"
                                                             style="width: 38px; height: 38px; color: #64748b;">
                                                            <i class="mdi mdi-account fs-18"></i>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="flex-grow-1" style="line-height:1.25;">
                                                    <div class="fw-bold text-dark fs-13" id="pilgrim_name_{{ $p->id }}">{{ $p->full_name }}</div>
                                                    @if(!empty($p->given_name) || !empty($p->surname))
                                                        <div class="text-secondary" style="font-size:11px;" id="pilgrim_parts_{{ $p->id }}">
                                                            @if(!empty($p->given_name))
                                                                <span>Given: <strong class="text-dark">{{ $p->given_name }}</strong></span>
                                                            @endif
                                                            @if(!empty($p->surname))
                                                                <span class="ms-1">· Surname: <strong class="text-dark">{{ $p->surname }}</strong></span>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <div class="text-secondary d-none" style="font-size:11px;" id="pilgrim_parts_{{ $p->id }}"></div>
                                                    @endif
                                                    @if(!empty($p->father_name))
                                                        <div class="text-muted" style="font-size:11px;" id="pilgrim_father_{{ $p->id }}">S/O, D/O, W/O: <strong>{{ $p->father_name }}</strong></div>
                                                    @else
                                                        <div class="text-muted d-none" style="font-size:11px;" id="pilgrim_father_{{ $p->id }}"></div>
                                                    @endif
                                                    <div class="d-flex align-items-center gap-1 mt-1 flex-wrap">
                                                        <span class="badge bg-warning text-dark px-1 py-0" style="font-size: 10px;">{{ $hajjId }}</span>
                                                        <span class="badge bg-dark text-warning px-1 py-0" style="font-size: 10px;">{{ $pPrefix }}</span>
                                                        <span class="text-muted" style="font-size:11px;" id="pilgrim_gender_{{ $p->id }}">{{ ucfirst($p->gender ?? 'Male') }}</span>
                                                    </div>
                                                    <div class="text-muted mt-1" style="font-size: 11px;">
                                                        <span id="pilgrim_pass_span_{{ $p->id }}">
                                                            @if(!empty($p->passport_number))
                                                                Pass: <strong>{{ $p->passport_number }}</strong>
                                                            @endif
                                                        </span>
                                                        @php
                                                            $displayCnic = $p->cnic ?: ($p->booking?->client?->cnic ?? null);
                                                        @endphp
                                                        <span id="pilgrim_cnic_span_{{ $p->id }}">
                                                            @if(!empty($displayCnic))
                                                                <span class="ms-1">· CNIC: <strong>{{ $displayCnic }}</strong></span>
                                                            @endif
                                                        </span>
                                                        @php
                                                            $isExp = !empty($p->passport_expiry_date) && \Carbon\Carbon::parse($p->passport_expiry_date)->lt(now()->addMonths(6));
                                                        @endphp
                                                        <span id="pilgrim_expiry_badge_{{ $p->id }}">
                                                            @if(!empty($p->passport_expiry_date))
                                                                <span class="ms-1 badge {{ $isExp ? 'bg-danger' : 'bg-success' }} px-1 py-0" style="font-size:9.5px;" title="{{ $isExp ? 'Hajj requires minimum 6 months passport validity!' : 'Valid for Hajj' }}">
                                                                    Exp: {{ date('d M Y', strtotime($p->passport_expiry_date)) }} {{ $isExp ? '⚠️' : '✓' }}
                                                                </span>
                                                            @endif
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- 1. PASSPORT (File / PDF / Img) -->
                                        <td class="text-center" id="cell_passport_{{ $p->id }}">
                                            @if(!empty($p->passport_image) && file_exists(public_path($p->passport_image)))
                                                @php $passUrl = asset($p->passport_image); @endphp
                                                <div class="d-inline-flex flex-column align-items-center gap-1">
                                                    <button type="button" class="btn btn-sm btn-outline-info py-0 px-2 fs-11"
                                                            onclick="previewPassport('{{ $passUrl }}', {
                                                                personId: {{ $p->id }},
                                                                fullName: '{{ addslashes($p->full_name) }}',
                                                                givenName: '{{ addslashes($p->given_name ?? '') }}',
                                                                surname: '{{ addslashes($p->surname ?? '') }}',
                                                                fatherName: '{{ addslashes($p->father_name ?? '') }}',
                                                                passportNumber: '{{ addslashes($p->passport_number ?? '') }}',
                                                                cnic: '{{ addslashes($displayCnic ?? '') }}',
                                                                gender: '{{ addslashes($p->gender ?? 'Male') }}',
                                                                dob: '{{ addslashes($p->dob ?? '') }}',
                                                                dateOfIssue: '{{ addslashes($p->date_of_issue ?? $p->passport_issue_date ?? '') }}',
                                                                expiryDate: '{{ addslashes($p->passport_expiry_date ?? '') }}'
                                                            })">
                                                        <i class="mdi mdi-eye me-1"></i>View
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-light text-danger py-0 px-1 border"
                                                            title="Delete Passport" onclick="deleteDoc({{ $p->id }}, 'passport')" style="font-size:10px;">
                                                        <i class="mdi mdi-trash-can-outline"></i>
                                                    </button>
                                                </div>
                                            @else
                                                <span class="badge bg-light text-muted border px-2 py-1 fs-11 fw-normal">
                                                    <i class="mdi mdi-minus me-1"></i>Not Uploaded
                                                </span>
                                            @endif
                                        </td>

                                        <!-- 2. PICTURE (Pilgrim Photo) -->
                                        <td class="text-center" id="cell_picture_{{ $p->id }}">
                                            @if(!empty($p->photo) && file_exists(public_path($p->photo)))
                                                @php $picUrl = asset($p->photo); @endphp
                                                <div class="d-inline-flex flex-column align-items-center gap-1">
                                                    <img src="{{ $picUrl }}?v={{ time() }}" alt="Photo"
                                                         class="rounded border shadow-sm" style="width:36px; height:36px; object-fit:cover; cursor:pointer;"
                                                         onclick="previewDocument('{{ $picUrl }}', 'Picture - {{ addslashes($p->full_name) }}')">
                                                    <button type="button" class="btn btn-xs btn-light text-danger py-0 px-1 border"
                                                            title="Delete Photo" onclick="deleteDoc({{ $p->id }}, 'picture')" style="font-size:10px;">
                                                        <i class="mdi mdi-trash-can-outline"></i>
                                                    </button>
                                                </div>
                                            @else
                                                <span class="badge bg-light text-muted border px-2 py-1 fs-11 fw-normal">
                                                    <i class="mdi mdi-minus me-1"></i>Not Uploaded
                                                </span>
                                            @endif
                                        </td>

                                        <!-- 3. MEDICAL (Medical Certificate / Vaccination) -->
                                        <td class="text-center" id="cell_medical_{{ $p->id }}">
                                            @if(!empty($p->medical_document) && file_exists(public_path($p->medical_document)))
                                                @php $medUrl = asset($p->medical_document); @endphp
                                                <div class="d-inline-flex flex-column align-items-center gap-1">
                                                    <button type="button" class="btn btn-sm btn-outline-warning py-0 px-2 fs-11 text-dark"
                                                            onclick="previewDocument('{{ $medUrl }}', 'Medical - {{ addslashes($p->full_name) }}')">
                                                        <i class="mdi mdi-eye me-1"></i>Medical
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-light text-danger py-0 px-1 border"
                                                            title="Delete Medical" onclick="deleteDoc({{ $p->id }}, 'medical')" style="font-size:10px;">
                                                        <i class="mdi mdi-trash-can-outline"></i>
                                                    </button>
                                                </div>
                                            @else
                                                <span class="badge bg-light text-muted border px-2 py-1 fs-11 fw-normal">
                                                    <i class="mdi mdi-minus me-1"></i>Not Uploaded
                                                </span>
                                            @endif
                                        </td>

                                        <!-- 4. ID (CNIC / Smart Card) -->
                                        <td class="text-center" id="cell_id_document_{{ $p->id }}">
                                            @if(!empty($p->id_document) && file_exists(public_path($p->id_document)))
                                                @php $idDocUrl = asset($p->id_document); @endphp
                                                <div class="d-inline-flex flex-column align-items-center gap-1">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 fs-11"
                                                            style="color:#8b5cf6; border-color:#8b5cf6;"
                                                            onclick="previewDocument('{{ $idDocUrl }}', 'ID - {{ addslashes($p->full_name) }}')">
                                                        <i class="mdi mdi-eye me-1"></i>ID Card
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-light text-danger py-0 px-1 border"
                                                            title="Delete ID Document" onclick="deleteDoc({{ $p->id }}, 'id_document')" style="font-size:10px;">
                                                        <i class="mdi mdi-trash-can-outline"></i>
                                                    </button>
                                                </div>
                                            @else
                                                <span class="badge bg-light text-muted border px-2 py-1 fs-11 fw-normal">
                                                    <i class="mdi mdi-minus me-1"></i>Not Uploaded
                                                </span>
                                            @endif
                                        </td>

                                        <!-- 5. EMAIL & PASSWORD (Read-Only Display; Edit in Manage Modal) -->
                                        <td>
                                            <div class="credentials-display p-1 rounded bg-light border" style="min-width: 215px; font-size: 11.5px;">
                                                <!-- Email Display -->
                                                <div class="d-flex align-items-center justify-content-between px-2 py-1 bg-white rounded border mb-1" style="min-height: 28px;">
                                                    <div class="d-flex align-items-center text-truncate me-1" style="max-width: 175px;" title="{{ $p->portal_email ?: 'No Email' }}">
                                                        <i class="mdi mdi-email-outline text-primary me-1" style="font-size: 13px;"></i>
                                                        @if(!empty($p->portal_email))
                                                            <span class="text-dark fw-semibold text-truncate" style="font-size: 11px;">{{ $p->portal_email }}</span>
                                                        @else
                                                            <span class="text-muted fst-italic" style="font-size: 11px;">No Email</span>
                                                        @endif
                                                    </div>
                                                    @if(!empty($p->portal_email))
                                                        <button class="btn btn-link text-secondary p-0 lh-1" type="button"
                                                                onclick="copyCredText('{{ addslashes($p->portal_email) }}', 'Email')"
                                                                title="Copy Email" style="font-size: 13px;">
                                                            <i class="mdi mdi-content-copy"></i>
                                                        </button>
                                                    @endif
                                                </div>

                                                <!-- Password Display -->
                                                <div class="d-flex align-items-center justify-content-between px-2 py-1 bg-white rounded border" style="min-height: 28px;">
                                                    <div class="d-flex align-items-center text-truncate me-1">
                                                        <i class="mdi mdi-lock-outline text-danger me-1" style="font-size: 13px;"></i>
                                                        @if(!empty($p->portal_password))
                                                            <span class="font-monospace text-dark fw-bold" id="pw_display_{{ $p->id }}" data-pw="{{ $p->portal_password }}" data-shown="0" style="font-size: 11px; letter-spacing: 1px;">••••••••</span>
                                                        @else
                                                            <span class="text-muted fst-italic" style="font-size: 11px;">No Password</span>
                                                        @endif
                                                    </div>
                                                    @if(!empty($p->portal_password))
                                                        <div class="d-flex align-items-center gap-2">
                                                            <button class="btn btn-link text-secondary p-0 lh-1" type="button"
                                                                    onclick="toggleDisplayPassword({{ $p->id }})"
                                                                    title="Show / Hide Password" style="font-size: 13px;">
                                                                <i class="mdi mdi-eye-outline" id="pw_eye_icon_{{ $p->id }}"></i>
                                                            </button>
                                                            <button class="btn btn-link text-secondary p-0 lh-1" type="button"
                                                                    onclick="copyCredText('{{ addslashes($p->portal_password) }}', 'Password')"
                                                                    title="Copy Password" style="font-size: 13px;">
                                                                <i class="mdi mdi-content-copy"></i>
                                                            </button>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Actions -->
                                        <td class="text-center">
                                            <div class="d-flex align-items-center justify-content-center gap-1">
                                                <button type="button" class="btn btn-xs btn-primary py-1 px-2 fs-11"
                                                        onclick="openEditAllModal({{ $p->id }}, '{{ addslashes($p->full_name) }}', '{{ addslashes($p->portal_email ?? '') }}', '{{ addslashes($p->portal_password ?? '') }}', '{{ addslashes($p->cnic ?? '') }}', '{{ !empty($p->passport_image) && file_exists(public_path($p->passport_image)) ? asset($p->passport_image) : '' }}', '{{ !empty($p->photo) && file_exists(public_path($p->photo)) ? asset($p->photo) : '' }}', '{{ !empty($p->medical_document) && file_exists(public_path($p->medical_document)) ? asset($p->medical_document) : '' }}', '{{ !empty($p->id_document) && file_exists(public_path($p->id_document)) ? asset($p->id_document) : '' }}')"
                                                        title="Upload all documents & manage credentials">
                                                    <i class="mdi mdi-square-edit-outline me-1"></i>Manage
                                                </button>
                                                <a href="{{ route('pilgrim.badge', $p->id) }}" target="_blank"
                                                   class="btn btn-xs btn-outline-secondary py-1 px-2 fs-11" title="View Haji ID Card">
                                                    <i class="mdi mdi-badge-account-horizontal-outline"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <i class="mdi mdi-folder-open-outline fs-36 d-block mb-2 text-secondary"></i>
                                            <strong>No Pilgrims Found</strong>
                                            <p class="fs-12 mb-0">Please select a different booking or clear search filters.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- PAGINATION -->
                @if($persons->hasPages())
                    <div class="card-footer bg-white py-3 px-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="text-muted fs-12">
                            Showing <strong>{{ $persons->firstItem() }}</strong> to <strong>{{ $persons->lastItem() }}</strong> of <strong>{{ $persons->total() }}</strong> pilgrims
                        </div>
                        <div class="pagination-wrapper">
                            {{ $persons->appends(request()->query())->links('pagination::bootstrap-5') }}
                        </div>
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: DOCUMENT PREVIEW (LIGHTBOX & PDF VIEWER) -->
<!-- ============================================================== -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <h5 class="modal-title fs-14" id="previewModalTitle">Document Preview</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0 bg-light">
                <!-- Person & Passport Details Card -->
                <div id="previewDetailsCard" class="p-3 bg-white border-bottom d-none">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h6 class="mb-0 fw-bold text-primary">
                            <i class="mdi mdi-passport me-1"></i>Passport & Identity Details
                        </h6>
                        <span id="previewPassportValidityBadge"></span>
                    </div>
                    <div class="row g-2 text-start fs-12">
                        <div class="col-md-4 col-sm-6">
                            <span class="text-muted d-block fs-11">Pilgrim Full Name</span>
                            <strong class="text-dark" id="prev_full_name">-</strong>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <span class="text-muted d-block fs-11">Passport Number</span>
                            <strong class="text-primary font-monospace fs-13" id="prev_pass_no">-</strong>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <span class="text-muted d-block fs-11">Father / Husband Name</span>
                            <strong class="text-dark" id="prev_father_name">-</strong>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <span class="text-muted d-block fs-11">CNIC Number</span>
                            <strong class="text-dark font-monospace" id="prev_cnic">-</strong>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <span class="text-muted d-block fs-11">Date of Birth / Gender</span>
                            <strong class="text-dark" id="prev_dob_gender">-</strong>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <span class="text-muted d-block fs-11">Date of Issue / Expiry</span>
                            <strong class="text-dark" id="prev_dates">-</strong>
                        </div>
                    </div>
                </div>

                <!-- Document Viewer -->
                <div class="text-center p-2" style="min-height: 400px; display:flex; align-items:center; justify-content:center;">
                    <div id="previewContainer" style="width:100%; height:100%;">
                        <!-- Dynamically populated -->
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 justify-content-between">
                <span class="text-muted small" id="previewMeta"></span>
                <div class="d-flex gap-2">
                    <a href="#" id="previewDownloadBtn" class="btn btn-sm btn-primary" download target="_blank">
                        <i class="mdi mdi-download me-1"></i>Download Original
                    </a>
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: SMART PASSPORT SCANNER & IDENTITY VERIFICATION -->
<!-- ============================================================== -->
<div class="modal fade" id="passportScannerModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-gradient bg-primary text-white py-2 px-3">
                <h5 class="modal-title fs-15 d-flex align-items-center gap-2">
                    <i class="mdi mdi-passport"></i> Passport Document & Identity Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="resetPassportScanner()"></button>
            </div>
            <div class="modal-body p-3">
                <!-- Target Pilgrim Notice -->
                <div class="d-flex align-items-center justify-content-between p-2 mb-3 rounded bg-light border">
                    <div>
                        <span class="text-muted small text-uppercase fw-bold">Target Pilgrim:</span>
                        <h5 class="mb-0 text-dark fw-bold" id="scannerTargetNameDisplay">—</h5>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-primary px-2 py-1 fs-11" id="scannerTargetIdDisplay">ID: —</span>
                        <div class="small text-muted" id="scannerTargetExistingPass">Pass: —</div>
                    </div>
                </div>

                <div class="row g-3">
                    <!-- Left: Passport Document Display / Upload Zone -->
                    <div class="col-md-6 border-end">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label fw-bold fs-12 mb-0">
                                <i class="mdi mdi-file-document-outline me-1 text-primary"></i>Passport Document
                            </label>
                            <span id="scanDocumentTypeBadge" class="badge bg-light text-secondary border fs-10">Document</span>
                        </div>
                        <div class="border rounded p-2 text-center bg-light position-relative" id="dropZone" style="min-height: 280px; display:flex; flex-direction:column; align-items:center; justify-content:center;">
                            <input type="file" id="scannerFileInput" class="d-none" accept="image/*,.pdf" onchange="handlePassportFileSelected(this)">
                            <div id="dropZonePrompt" class="d-none p-4" style="cursor:pointer;" onclick="document.getElementById('scannerFileInput').click()">
                                <i class="mdi mdi-file-document-outline fs-40 text-primary mb-1"></i>
                                <div class="fw-bold fs-13 text-dark">Click or Drag & Drop Passport</div>
                                <small class="text-muted d-block">Supports JPG, PNG, WEBP, PDF (Max 10MB)</small>
                            </div>
                            <div id="scanPreviewBox" class="w-100 position-relative text-center" style="min-height: 260px; display: flex; align-items: center; justify-content: center;">
                                <img id="scanPreviewImg" src="" style="max-width:100%; max-height:360px; object-fit:contain; border-radius:4px;" class="shadow-sm">
                                <iframe id="scanPreviewPdf" src="" style="width:100%; height:360px; border:none; border-radius:4px;" class="shadow-sm d-none"></iframe>
                                <div id="scanLaserLine" class="d-none position-absolute w-100" style="height:3px; background:#10b981; box-shadow:0 0 10px #10b981; top:0;"></div>
                            </div>
                        </div>

                        <!-- Document Action Buttons (Download, View Full, Replace) -->
                        <div id="scanDocActions" class="d-flex align-items-center justify-content-between mt-2 pt-1 border-top">
                            <div class="d-flex gap-1">
                                <a href="#" id="scanDocDownloadBtn" class="btn btn-xs btn-outline-primary" download target="_blank">
                                    <i class="mdi mdi-download me-1"></i>Download
                                </a>
                                <a href="#" id="scanDocOpenBtn" class="btn btn-xs btn-outline-secondary" target="_blank">
                                    <i class="mdi mdi-open-in-new me-1"></i>Full Size
                                </a>
                            </div>
                            <button type="button" class="btn btn-xs btn-outline-warning" onclick="document.getElementById('scannerFileInput').click()">
                                <i class="mdi mdi-file-replace-outline me-1"></i>Replace File
                            </button>
                        </div>

                        <!-- Scan Status / Progress -->
                        <div id="scanStatusContainer" class="mt-2 d-none">
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span id="scanStatusText"><i class="mdi mdi-loading mdi-spin me-1"></i>Scanning Passport OCR & MRZ...</span>
                                <span id="scanProgressPct">0%</span>
                            </div>
                            <div class="progress" style="height: 5px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="scanProgressBar" style="width: 0%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Verification Result & Details Form -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold fs-12 mb-1">
                            <i class="mdi mdi-shield-check-outline me-1 text-success"></i>Identity Verification & Details
                        </label>

                        <!-- Verification Alert Box -->
                        <div id="verificationResultBox">
                            <div class="alert alert-success py-2 px-3 fs-12 mb-2 d-flex align-items-center justify-content-between">
                                <div><i class="mdi mdi-check-decagram text-success me-1"></i><strong>Passport Document & Details</strong></div>
                            </div>
                        </div>

                        <!-- Extracted / Editable Form Fields -->
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label fs-11 text-muted mb-0 fw-bold">Given Name</label>
                                <input type="text" id="scan_field_given_name" class="form-control form-control-sm text-dark fw-bold" placeholder="e.g. MUHAMMAD HADI" oninput="updateFullNameFromParts()">
                            </div>
                            <div class="col-6">
                                <label class="form-label fs-11 text-muted mb-0 fw-bold">Surname</label>
                                <input type="text" id="scan_field_surname" class="form-control form-control-sm text-dark fw-bold" placeholder="e.g. SIDDIQUI" oninput="updateFullNameFromParts()">
                            </div>
                            <div class="col-6">
                                <label class="form-label fs-11 text-muted mb-0 fw-bold">Father / Husband Name</label>
                                <input type="text" id="scan_field_father_name" class="form-control form-control-sm text-dark" placeholder="Father or Husband Name">
                            </div>
                            <div class="col-6">
                                <label class="form-label fs-11 text-muted mb-0 fw-bold">Full Name</label>
                                <input type="text" id="scan_field_name" class="form-control form-control-sm fw-bold text-dark" placeholder="Full Name" oninput="verifyPassportIdentityManually()">
                            </div>
                            <div class="col-6">
                                <label class="form-label fs-11 text-muted mb-0 fw-bold">Passport Number</label>
                                <input type="text" id="scan_field_passport_no" class="form-control form-control-sm font-monospace text-primary fw-bold" placeholder="e.g. AB1234567">
                            </div>
                            <div class="col-6">
                                <label class="form-label fs-11 text-muted mb-0 fw-bold">CNIC Number</label>
                                <input type="text" id="scan_field_cnic" class="form-control form-control-sm font-monospace text-dark fw-bold" placeholder="e.g. 42101-1234567-1">
                            </div>
                            <div class="col-6">
                                <label class="form-label fs-11 text-muted mb-0 fw-bold">Gender</label>
                                <select id="scan_field_gender" class="form-select form-select-sm">
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fs-11 text-muted mb-0 fw-bold">Date of Birth</label>
                                <input type="date" id="scan_field_dob" class="form-control form-control-sm">
                            </div>
                            <div class="col-6">
                                <label class="form-label fs-11 text-muted mb-0 fw-bold">Date of Issue</label>
                                <input type="date" id="scan_field_issue_date" class="form-control form-control-sm">
                            </div>
                            <div class="col-6">
                                <label class="form-label fs-11 text-muted mb-0 fw-bold">Passport Expiry Date</label>
                                <input type="date" id="scan_field_expiry" class="form-control form-control-sm" onchange="checkHajjValidityFromDate(this.value)">
                            </div>
                            <div class="col-12" id="scan_hajj_validity_container">
                                <!-- Hajj Validity Alert rendered here dynamically -->
                            </div>
                        </div>

                        <!-- Override checkbox (only shown if mismatch detected) -->
                        <div id="overrideBox" class="mt-2 p-2 bg-light border border-danger rounded d-none">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="overrideCheck" onchange="toggleSaveButtonState()">
                                <label class="form-check-label fs-11 text-danger fw-bold" for="overrideCheck">
                                    I confirm this passport belongs to this pilgrim (override name mismatch).
                                </label>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 justify-content-between">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal" onclick="resetPassportScanner()">Close</button>
                <button type="button" class="btn btn-sm btn-success" id="btnConfirmPassportSave" onclick="submitVerifiedPassport()">
                    <i class="mdi mdi-content-save-check me-1"></i>Save & Update Details
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: EDIT ALL DOCUMENTS & CREDENTIALS FOR A PILGRIM -->
<!-- ============================================================== -->
<div class="modal fade" id="editAllModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <form id="editAllForm" method="POST" enctype="multipart/form-data" action="">
                @csrf
                <div class="modal-header bg-primary text-white py-2 px-3">
                    <h5 class="modal-title fs-14">
                        <i class="mdi mdi-folder-upload me-1"></i>Manage Documents: <span id="modalPilgrimName"></span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="row g-3">
                        <!-- Passport -->
                        <div class="col-12">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label fw-bold fs-12 mb-0">
                                    <i class="mdi mdi-file-document-outline text-info me-1"></i>1. Passport Document (PDF or Scan)
                                </label>
                                <div id="manageCurrentPassport"></div>
                            </div>
                            <input type="file" name="passport" id="managePassportInput" class="form-control form-control-sm" accept="image/*,.pdf" onchange="handleManagePassportSelected(this)">
                            <div id="managePassportScanStatus" class="mt-1 d-none fs-11"></div>
                            <!-- Hidden auto-fill inputs from passport scanner -->
                            <input type="hidden" name="scanned_name" id="manage_scanned_name">
                            <input type="hidden" name="given_name" id="manage_given_name">
                            <input type="hidden" name="surname" id="manage_surname">
                            <input type="hidden" name="father_name" id="manage_father_name">
                            <input type="hidden" name="passport_number" id="manage_passport_no">
                            <input type="hidden" name="gender" id="manage_gender">
                            <input type="hidden" name="dob" id="manage_dob">
                            <input type="hidden" name="date_of_issue" id="manage_issue_date">
                            <input type="hidden" name="passport_expiry_date" id="manage_expiry_date">
                        </div>

                        <!-- Picture -->
                        <div class="col-12">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label fw-bold fs-12 mb-0">
                                    <i class="mdi mdi-camera text-success me-1"></i>2. Picture (Pilgrim Photo)
                                </label>
                                <div id="manageCurrentPicture"></div>
                            </div>
                            <input type="file" name="picture" class="form-control form-control-sm" accept="image/*">
                            <small class="text-muted fs-10 d-block mt-1">Passport Picture: Max Dimensions 480 &times; 640 px (automatically resized on upload).</small>
                        </div>

                        <!-- Medical -->
                        <div class="col-12">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label fw-bold fs-12 mb-0">
                                    <i class="mdi mdi-hospital-box-outline text-warning me-1"></i>3. Medical Certificate / Report
                                </label>
                                <div id="manageCurrentMedical"></div>
                            </div>
                            <input type="file" name="medical" class="form-control form-control-sm" accept="image/*,.pdf">
                        </div>

                        <!-- ID -->
                        <div class="col-12">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label fw-bold fs-12 mb-0">
                                    <i class="mdi mdi-card-account-details-outline text-purple me-1"></i>4. ID (CNIC / Smart Card)
                                </label>
                                <div id="manageCurrentId"></div>
                            </div>
                            <input type="file" name="id_document" id="manageIdInput" class="form-control form-control-sm" accept="image/*,.pdf" onchange="handleManageIdSelected(this)">
                            <div id="manageIdScanStatus" class="mt-1 d-none fs-11"></div>
                        </div>

                        <!-- CNIC Number -->
                        <div class="col-12">
                            <label class="form-label fw-bold fs-12 mb-1">
                                <i class="mdi mdi-card-account-details text-primary me-1"></i>5. CNIC Number (Auto-extracted or Manual)
                            </label>
                            <input type="text" name="cnic" id="manage_cnic" class="form-control form-control-sm font-monospace" placeholder="e.g. 42201-5372957-0">
                        </div>

                        <!-- Credentials: Email & Password -->
                        <div class="col-md-6 col-12">
                            <label class="form-label fw-bold fs-12 mb-1">
                                <i class="mdi mdi-email-outline text-primary me-1"></i>6. Portal / Nusuk Email
                            </label>
                            <input type="text" name="email" id="modalEmailInput" class="form-control form-control-sm" placeholder="e.g. pilgrim@gmail.com">
                        </div>
                        <div class="col-md-6 col-12">
                            <label class="form-label fw-bold fs-12 mb-1">
                                <i class="mdi mdi-lock-outline text-danger me-1"></i>7. Portal / Nusuk Password
                            </label>
                            <input type="text" name="password" id="modalPasswordInput" class="form-control form-control-sm font-monospace" placeholder="e.g. Pass@1234">
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success">
                        <i class="mdi mdi-check-circle me-1"></i>Save All Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    const csrfToken = '{{ csrf_token() }}';

    // 1. PREVIEW DOCUMENT
    function previewDocument(url, title) {
        document.getElementById('previewModalTitle').textContent = title || 'Document Preview';
        document.getElementById('previewDownloadBtn').href = url;

        // Hide passport details card for generic document previews
        const detailsCard = document.getElementById('previewDetailsCard');
        if (detailsCard) detailsCard.classList.add('d-none');

        const container = document.getElementById('previewContainer');
        container.innerHTML = '<div class="py-5 text-muted"><i class="mdi mdi-loading mdi-spin fs-24"></i> Loading document...</div>';

        const ext = url.split('.').pop().toLowerCase().split('?')[0];

        if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext)) {
            container.innerHTML = `<img src="${url}" style="max-width:100%; max-height:550px; object-fit:contain; padding:10px;">`;
        } else if (ext === 'pdf') {
            container.innerHTML = `<iframe src="${url}" style="width:100%; height:550px; border:none;"></iframe>`;
        } else {
            container.innerHTML = `
                <div class="p-5 text-center">
                    <i class="mdi mdi-file-document-outline fs-48 text-primary mb-2"></i>
                    <h5>Document Ready</h5>
                    <p class="text-muted">Click below to download or view this file.</p>
                    <a href="${url}" class="btn btn-primary" download target="_blank">Download File</a>
                </div>`;
        }

        const modal = new bootstrap.Modal(document.getElementById('previewModal'));
        modal.show();
    }

    // 1B. PREVIEW PASSPORT WITH FULL DETAILS MODAL
    function previewPassport(url, data) {
        if (typeof data === 'object') {
            openPassportScanner(
                data.personId,
                data.fullName,
                data.passportNumber,
                data.gender,
                data.dob,
                data.expiryDate,
                data.givenName,
                data.surname,
                data.fatherName,
                data.dateOfIssue,
                url,
                data.cnic
            );
            return;
        }
        previewDocument(url, data || 'Passport');
    }

    // 2. OPEN EDIT ALL MODAL (MANAGE ALL DOCUMENTS & CREDENTIALS)
    function openEditAllModal(personId, personName, currentEmail, currentPassword, currentCnic, passportUrl, photoUrl, medicalUrl, idDocUrl) {
        document.getElementById('modalPilgrimName').textContent = personName;
        const emailInput = document.getElementById('modalEmailInput');
        if (emailInput) emailInput.value = currentEmail || '';
        document.getElementById('modalPasswordInput').value = currentPassword || '';
        const cnicInput = document.getElementById('manage_cnic');
        if (cnicInput) cnicInput.value = currentCnic || '';
        document.getElementById('editAllForm').action = `{{ url('admin/documents/person') }}/${personId}/update-all`;

        // Existing Document Status Indicators
        setupExistingDocIndicator('manageCurrentPassport', passportUrl, 'Passport');
        setupExistingDocIndicator('manageCurrentPicture', photoUrl, 'Picture', true);
        setupExistingDocIndicator('manageCurrentMedical', medicalUrl, 'Medical');
        setupExistingDocIndicator('manageCurrentId', idDocUrl, 'ID Card');

        // Reset inputs & status
        const pInput = document.getElementById('managePassportInput');
        if (pInput) pInput.value = '';
        const statusEl = document.getElementById('managePassportScanStatus');
        if (statusEl) {
            statusEl.innerHTML = '';
            statusEl.classList.add('d-none');
        }
        const idInput = document.getElementById('manageIdInput');
        if (idInput) idInput.value = '';
        const idStatusEl = document.getElementById('manageIdScanStatus');
        if (idStatusEl) {
            idStatusEl.innerHTML = '';
            idStatusEl.classList.add('d-none');
        }
        ['manage_scanned_name', 'manage_given_name', 'manage_surname', 'manage_father_name', 'manage_passport_no', 'manage_gender', 'manage_dob', 'manage_issue_date', 'manage_expiry_date'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });

        const modal = new bootstrap.Modal(document.getElementById('editAllModal'));
        modal.show();
    }

    function setupExistingDocIndicator(containerId, url, label, isImage) {
        const el = document.getElementById(containerId);
        if (!el) return;
        if (url) {
            if (isImage) {
                el.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2 fs-11">
                    <i class="mdi mdi-check-circle me-1"></i>Uploaded (<a href="${url}" target="_blank" class="text-success text-decoration-underline">View</a>)
                </span>`;
            } else {
                el.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2 fs-11">
                    <i class="mdi mdi-check-circle me-1"></i>Uploaded (<a href="${url}" target="_blank" class="text-success text-decoration-underline">View</a>)
                </span>`;
            }
        } else {
            el.innerHTML = `<span class="badge bg-light text-muted border py-1 px-2 fs-11">Not uploaded</span>`;
        }
    }

    function handleManagePassportSelected(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        const statusEl = document.getElementById('managePassportScanStatus');
        if (!statusEl) return;
        statusEl.classList.remove('d-none');
        statusEl.innerHTML = `<span class="text-primary"><i class="mdi mdi-loading mdi-spin me-1"></i>Scanning Passport via AI Vision...</span>`;

        const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
        if (isPdf) {
            statusEl.innerHTML = `<span class="badge bg-info-subtle text-info border border-info-subtle"><i class="mdi mdi-file-pdf-box me-1"></i>PDF document selected. Will upload and save.</span>`;
            return;
        }

        const fd = new FormData();
        fd.append('file', file);
        fd.append('_token', csrfToken);

        fetch(`{{ route('documents.scan-passport') }}`, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(resp => {
            if (resp && resp.success && resp.data) {
                const parsed = resp.data;
                if (parsed.fullName) document.getElementById('manage_scanned_name').value = parsed.fullName;
                if (parsed.givenName) document.getElementById('manage_given_name').value = parsed.givenName;
                if (parsed.surname) document.getElementById('manage_surname').value = parsed.surname;
                if (parsed.fatherName) document.getElementById('manage_father_name').value = parsed.fatherName;
                if (parsed.passportNumber) document.getElementById('manage_passport_no').value = parsed.passportNumber;
                if (parsed.gender) document.getElementById('manage_gender').value = parsed.gender;
                if (parsed.dob) document.getElementById('manage_dob').value = parsed.dob;
                if (parsed.issueDate) document.getElementById('manage_issue_date').value = parsed.issueDate;
                if (parsed.expiryDate) document.getElementById('manage_expiry_date').value = parsed.expiryDate;
                if (parsed.cnic) {
                    const cnicEl = document.getElementById('manage_cnic');
                    if (cnicEl) cnicEl.value = parsed.cnic;
                }

                const pilgrimName = document.getElementById('modalPilgrimName').textContent.trim();
                const badgeLabel = resp.cached ? 'AI Cached' : (resp.source === 'gemini_vision' ? 'Gemini AI Verified' : 'AI Verified');
                statusEl.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2">
                    <i class="mdi mdi-check-circle me-1"></i><strong>${badgeLabel}:</strong> ${parsed.fullName || pilgrimName} (Pass: ${parsed.passportNumber || 'N/A'}, Exp: ${parsed.expiryDate || 'N/A'}${parsed.cnic ? ', CNIC: ' + parsed.cnic : ''})
                </span>`;
            } else {
                const reason = (resp && resp.rate_limited)
                    ? (resp.message || 'AI rate limit reached. Switching to offline OCR...')
                    : 'AI scan unavailable. Trying offline OCR...';
                statusEl.innerHTML = `<span class="text-warning fs-11"><i class="mdi mdi-alert-outline me-1"></i>${reason}</span>`;
                runManageOfflinePassportFallback(file, statusEl);
            }
        })
        .catch(() => {
            statusEl.innerHTML = `<span class="text-muted fs-11"><i class="mdi mdi-loading mdi-spin me-1"></i>AI unavailable, trying offline OCR...</span>`;
            runManageOfflinePassportFallback(file, statusEl);
        });
    }

    function runManageOfflinePassportFallback(file, statusEl) {
        if (typeof Tesseract === 'undefined' || !file) {
            statusEl.innerHTML = `<span class="text-muted fs-11"><i class="mdi mdi-file-check me-1"></i>Passport file selected. Click Save to upload.</span>`;
            return;
        }
        const reader = new FileReader();
        reader.onload = function(e) {
            Tesseract.recognize(e.target.result, 'eng')
                .then(({ data: { text } }) => {
                    const parsed = (typeof parseMRZAndPassport === 'function') ? parseMRZAndPassport(text) : {};
                    if (parsed.fullName) document.getElementById('manage_scanned_name').value = parsed.fullName;
                    if (parsed.givenName) document.getElementById('manage_given_name').value = parsed.givenName;
                    if (parsed.surname) document.getElementById('manage_surname').value = parsed.surname;
                    if (parsed.fatherName) document.getElementById('manage_father_name').value = parsed.fatherName;
                    if (parsed.passportNumber) document.getElementById('manage_passport_no').value = parsed.passportNumber;
                    if (parsed.gender) document.getElementById('manage_gender').value = parsed.gender;
                    if (parsed.dob) document.getElementById('manage_dob').value = parsed.dob;
                    if (parsed.issueDate) document.getElementById('manage_issue_date').value = parsed.issueDate;
                    if (parsed.expiryDate) document.getElementById('manage_expiry_date').value = parsed.expiryDate;
                    if (parsed.cnic) {
                        const cnicEl = document.getElementById('manage_cnic');
                        if (cnicEl) cnicEl.value = parsed.cnic;
                    }
                    if (parsed.passportNumber || parsed.fullName) {
                        statusEl.innerHTML = `<span class="badge bg-info-subtle text-info border border-info-subtle py-1 px-2">
                            <i class="mdi mdi-check-circle me-1"></i><strong>Offline OCR:</strong> ${parsed.fullName || 'N/A'} (Pass: ${parsed.passportNumber || 'N/A'}) — please verify
                        </span>`;
                    } else {
                        statusEl.innerHTML = `<span class="text-muted fs-11"><i class="mdi mdi-file-check me-1"></i>Passport selected. AI limit hit & offline OCR couldn't read — fill manually or retry later.</span>`;
                    }
                })
                .catch(() => {
                    statusEl.innerHTML = `<span class="text-muted fs-11"><i class="mdi mdi-file-check me-1"></i>Passport file selected. Click Save to upload.</span>`;
                });
        };
        reader.readAsDataURL(file);
    }

    // 2B. AUTO-SCAN CNIC / ID DOCUMENT IN MANAGE MODAL
    function handleManageIdSelected(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        const statusEl = document.getElementById('manageIdScanStatus');
        if (!statusEl) return;
        statusEl.classList.remove('d-none');
        statusEl.innerHTML = `<span class="text-primary"><i class="mdi mdi-loading mdi-spin me-1"></i>Scanning ID/CNIC document...</span>`;

        const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
        if (isPdf) {
            statusEl.innerHTML = `<span class="badge bg-info-subtle text-info border border-info-subtle"><i class="mdi mdi-file-pdf-box me-1"></i>PDF ID document selected. Will upload and save.</span>`;
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            if (typeof Tesseract === 'undefined') {
                statusEl.innerHTML = `<span class="text-muted"><i class="mdi mdi-check me-1"></i>File selected.</span>`;
                return;
            }

            Tesseract.recognize(e.target.result, 'eng')
                .then(({ data: { text } }) => {
                    // Match 13 digits CNIC pattern: 42201-5372957-0 or 4220153729570
                    const cnicMatch = text.match(/\b(\d{5})[\s\-]?(\d{7})[\s\-]?(\d{1})\b/);
                    if (cnicMatch) {
                        const formattedCnic = `${cnicMatch[1]}-${cnicMatch[2]}-${cnicMatch[3]}`;
                        const cnicEl = document.getElementById('manage_cnic');
                        if (cnicEl) cnicEl.value = formattedCnic;
                        statusEl.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2">
                            <i class="mdi mdi-check-circle me-1"></i><strong>CNIC Detected:</strong> ${formattedCnic}
                        </span>`;
                    } else {
                        statusEl.innerHTML = `<span class="text-muted fs-11"><i class="mdi mdi-information-outline me-1"></i>ID document selected. Click Save to upload.</span>`;
                    }
                })
                .catch(err => {
                    statusEl.innerHTML = `<span class="text-muted fs-11"><i class="mdi mdi-file-check me-1"></i>ID document selected.</span>`;
                });
        };
        reader.readAsDataURL(file);
    }

    // 3. SINGLE DOCUMENT INSTANT AJAX UPLOAD
    function uploadSingleDoc(input, personId, type) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];

        const formData = new FormData();
        formData.append('file', file);
        formData.append('type', type);
        formData.append('_token', csrfToken);

        const targetCell = document.getElementById(`cell_${type}_${personId}`);
        const originalContent = targetCell ? targetCell.innerHTML : '';
        if (targetCell) {
            targetCell.innerHTML = `<span class="badge bg-light text-primary border py-1 px-2"><i class="mdi mdi-loading mdi-spin me-1"></i>Uploading...</span>`;
        }

        fetch(`{{ url('admin/documents/person') }}/${personId}/upload`, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Refresh cell with original format (View + Replace/Delete buttons, NO Scan button)
                if (type === 'picture') {
                    targetCell.innerHTML = `
                        <div class="d-inline-flex flex-column align-items-center gap-1">
                            <img src="${data.file_url}?v=${Date.now()}" alt="Photo"
                                 class="rounded border shadow-sm" style="width:36px; height:36px; object-fit:cover; cursor:pointer;"
                                 onclick="previewDocument('${data.file_url}', 'Picture')">
                            <div class="btn-group btn-group-sm">
                                <label class="btn btn-xs btn-light text-primary py-0 px-1 border" title="Change Photo" style="cursor:pointer; font-size:10px;">
                                    <i class="mdi mdi-camera"></i>
                                    <input type="file" class="d-none" onchange="uploadSingleDoc(this, ${personId}, 'picture')" accept="image/*">
                                </label>
                                <button type="button" class="btn btn-xs btn-light text-danger py-0 px-1 border"
                                        title="Delete Photo" onclick="deleteDoc(${personId}, 'picture')" style="font-size:10px;">
                                    <i class="mdi mdi-trash-can-outline"></i>
                                </button>
                            </div>
                        </div>`;
                } else if (type === 'passport') {
                    targetCell.innerHTML = `
                        <div class="d-inline-flex flex-column align-items-center gap-1">
                            <button type="button" class="btn btn-sm btn-outline-info py-0 px-2 fs-11"
                                    onclick="previewPassport('${data.file_url}', { personId: ${personId} })">
                                <i class="mdi mdi-eye me-1"></i>View
                            </button>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-xs btn-light text-danger py-0 px-1 border"
                                        title="Delete Passport" onclick="deleteDoc(${personId}, 'passport')" style="font-size:10px;">
                                    <i class="mdi mdi-trash-can-outline"></i>
                                </button>
                            </div>
                        </div>`;
                } else {
                    const labelText = type === 'medical' ? 'Medical' : 'ID Card';
                    const colorClass = type === 'medical' ? 'outline-warning text-dark' : 'outline-secondary';
                    targetCell.innerHTML = `
                        <div class="d-inline-flex flex-column align-items-center gap-1">
                            <button type="button" class="btn btn-sm btn-${colorClass} py-0 px-2 fs-11"
                                    onclick="previewDocument('${data.file_url}', '${labelText}')">
                                <i class="mdi mdi-eye me-1"></i>View
                            </button>
                            <button type="button" class="btn btn-sm btn-${colorClass} py-0 px-2 fs-11"
                                    onclick="previewDocument('${data.file_url}', '${labelText}')">
                                <i class="mdi mdi-eye me-1"></i>View
                            </button>
                            <button type="button" class="btn btn-xs btn-light text-danger py-0 px-1 border"
                                    title="Delete" onclick="deleteDoc(${personId}, '${type}')" style="font-size:10px;">
                                <i class="mdi mdi-trash-can-outline"></i>
                            </button>
                        </div>`;
                }
                showToast('Success', data.message || 'File uploaded successfully!', 'success');
            } else {
                if (targetCell) targetCell.innerHTML = originalContent;
                showToast('Upload Failed', data.message || 'Error uploading file.', 'danger');
            }
        })
        .catch(err => {
            console.error(err);
            if (targetCell) targetCell.innerHTML = originalContent;
            showToast('Error', 'Server error while uploading.', 'danger');
        });
    }

    // 4. DELETE DOCUMENT
    function deleteDoc(personId, type) {
        if (!confirm(`Are you sure you want to delete this ${type.replace('_', ' ')}?`)) return;

        fetch(`{{ url('admin/documents/person') }}/${personId}/delete/${type}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const targetCell = document.getElementById(`cell_${type}_${personId}`);
                if (targetCell) {
                    targetCell.innerHTML = `
                        <span class="badge bg-light text-muted border px-2 py-1 fs-11 fw-normal">
                            <i class="mdi mdi-minus me-1"></i>Not Uploaded
                        </span>`;
                }
                showToast('Deleted', data.message, 'info');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Error', 'Failed to delete document', 'danger');
        });
    }

    // 5. PASSWORD DISPLAY & COPY HELPERS (READ-ONLY IN TABLE)
    function copyCredText(text, label) {
        if (!text) {
            showToast('Empty', `No ${label} available to copy`, 'warning');
            return;
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => {
                showToast('Copied!', `${label} copied to clipboard`, 'info');
            }).catch(() => {
                fallbackCopy(text, label);
            });
        } else {
            fallbackCopy(text, label);
        }
    }

    function fallbackCopy(text, label) {
        const el = document.createElement('textarea');
        el.value = text;
        document.body.appendChild(el);
        el.select();
        document.execCommand('copy');
        document.body.removeChild(el);
        showToast('Copied!', `${label} copied to clipboard`, 'info');
    }

    function toggleDisplayPassword(personId) {
        const span = document.getElementById(`pw_display_${personId}`);
        const icon = document.getElementById(`pw_eye_icon_${personId}`);
        if (!span) return;
        const isShown = span.getAttribute('data-shown') === '1';
        const realPw = span.getAttribute('data-pw');
        if (isShown) {
            span.textContent = '••••••••';
            span.setAttribute('data-shown', '0');
            if (icon) {
                icon.classList.remove('mdi-eye-off-outline');
                icon.classList.add('mdi-eye-outline');
            }
        } else {
            span.textContent = realPw;
            span.setAttribute('data-shown', '1');
            if (icon) {
                icon.classList.remove('mdi-eye-outline');
                icon.classList.add('mdi-eye-off-outline');
            }
        }
    }

    // 5b. PASSWORD SHOW / HIDE (LEGACY / MODAL)
    function togglePasswordVisibility(personId) {
        const input = document.getElementById(`pw_input_${personId}`);
        const icon = document.getElementById(`pw_icon_${personId}`);
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            if (icon) {
                icon.classList.remove('mdi-eye-outline');
                icon.classList.add('mdi-eye-off-outline');
            }
        } else {
            input.type = 'password';
            if (icon) {
                icon.classList.remove('mdi-eye-off-outline');
                icon.classList.add('mdi-eye-outline');
            }
        }
    }

    // 6. SAVE CREDENTIALS INLINE (EMAIL & PASSWORD VIA AJAX)
    function saveCredentialsInline(personId) {
        const emailInput = document.getElementById(`email_input_${personId}`);
        const pwInput = document.getElementById(`pw_input_${personId}`);
        const email = emailInput ? emailInput.value : '';
        const password = pwInput ? pwInput.value : '';

        fetch(`{{ url('admin/documents/person') }}/${personId}/password`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ email: email, password: password })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (emailInput) {
                    emailInput.classList.add('is-valid');
                    setTimeout(() => emailInput.classList.remove('is-valid'), 2000);
                }
                if (pwInput) {
                    pwInput.classList.add('is-valid');
                    setTimeout(() => pwInput.classList.remove('is-valid'), 2000);
                }
                showToast('Saved', 'Email & password saved successfully!', 'success');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Error', 'Failed to save credentials.', 'danger');
        });
    }

    function savePasswordInline(personId) {
        saveCredentialsInline(personId);
    }

    // 7. COPY CREDENTIAL (EMAIL OR PASSWORD)
    function copyCred(type, personId) {
        const input = type === 'email' 
            ? document.getElementById(`email_input_${personId}`)
            : document.getElementById(`pw_input_${personId}`);
            
        if (!input || !input.value) {
            showToast('Empty', `No ${type} set for this pilgrim`, 'warning');
            return;
        }
        navigator.clipboard.writeText(input.value).then(() => {
            showToast('Copied!', `${type.charAt(0).toUpperCase() + type.slice(1)} copied to clipboard`, 'info');
        });
    }

    function copyPassword(personId) {
        copyCred('password', personId);
    }

    // TOAST HELPER
    function showToast(title, message, type) {
        // Fallback simple alert or bootstrap toast
        const toastEl = document.createElement('div');
        toastEl.className = `alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3 shadow`;
        toastEl.style.zIndex = '99999';
        toastEl.innerHTML = `<strong>${title}:</strong> ${message} <button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
        document.body.appendChild(toastEl);
        setTimeout(() => toastEl.remove(), 3500);
    }

    // ==============================================================
    // 8. SMART PASSPORT SCANNER & IDENTITY VERIFICATION SYSTEM
    // ==============================================================
    let currentScanPersonId = null;
    let currentScanPersonName = '';
    let currentScanFile = null;
    let isNameMatched = false;
    let scannerModalInstance = null;

    function openPassportScanner(personId, personName, existingPass, existingGender, existingDob, existingExpiry, existingGiven, existingSurname, existingFather, existingIssue, existingDocUrl = '', existingCnic = '') {
        currentScanPersonId = personId;
        currentScanPersonName = personName;
        currentScanFile = null;
        isNameMatched = true;

        resetPassportScanner();

        document.getElementById('scannerTargetNameDisplay').textContent = personName || 'Pilgrim';
        document.getElementById('scannerTargetIdDisplay').textContent = personId ? 'ID: #' + personId : 'ID: —';
        document.getElementById('scannerTargetExistingPass').textContent = 'Current Pass: ' + (existingPass || 'None');

        // Pre-fill existing data in case scan is partial or viewing details
        if (existingGiven) document.getElementById('scan_field_given_name').value = existingGiven;
        if (existingSurname) document.getElementById('scan_field_surname').value = existingSurname;
        if (existingFather) document.getElementById('scan_field_father_name').value = existingFather;
        if (personName) document.getElementById('scan_field_name').value = personName;
        if (existingPass) document.getElementById('scan_field_passport_no').value = existingPass;
        if (existingCnic) document.getElementById('scan_field_cnic').value = existingCnic;
        if (existingGender) document.getElementById('scan_field_gender').value = (existingGender.toLowerCase() === 'female') ? 'Female' : 'Male';
        if (existingDob) document.getElementById('scan_field_dob').value = existingDob;
        if (existingIssue) document.getElementById('scan_field_issue_date').value = existingIssue;
        if (existingExpiry) {
            document.getElementById('scan_field_expiry').value = existingExpiry;
            checkHajjValidityFromDate(existingExpiry);
        }

        // Handle Left-Side Passport Document Display
        if (existingDocUrl) {
            document.getElementById('dropZonePrompt').classList.add('d-none');
            document.getElementById('scanPreviewBox').classList.remove('d-none');
            const docActions = document.getElementById('scanDocActions');
            if (docActions) docActions.classList.remove('d-none');

            const ext = existingDocUrl.split('.').pop().toLowerCase().split('?')[0];
            const isPdf = ext === 'pdf';
            const imgEl = document.getElementById('scanPreviewImg');
            const pdfEl = document.getElementById('scanPreviewPdf');
            const badgeEl = document.getElementById('scanDocumentTypeBadge');

            if (isPdf) {
                imgEl.classList.add('d-none');
                pdfEl.classList.remove('d-none');
                pdfEl.src = existingDocUrl;
                if (badgeEl) badgeEl.textContent = 'PDF Document';
            } else {
                pdfEl.classList.add('d-none');
                imgEl.classList.remove('d-none');
                imgEl.src = existingDocUrl;
                if (badgeEl) badgeEl.textContent = 'Image Document';
            }

            const dlBtn = document.getElementById('scanDocDownloadBtn');
            if (dlBtn) dlBtn.href = existingDocUrl;
            const openBtn = document.getElementById('scanDocOpenBtn');
            if (openBtn) openBtn.href = existingDocUrl;

            document.getElementById('verificationResultBox').innerHTML = `
                <div class="alert alert-success py-2 px-3 fs-12 mb-2 d-flex align-items-center justify-content-between">
                    <div><i class="mdi mdi-check-decagram text-success me-1"></i><strong>Passport Document & Details Verified</strong></div>
                </div>`;

            document.getElementById('btnConfirmPassportSave').disabled = false;
        } else {
            document.getElementById('dropZonePrompt').classList.remove('d-none');
            document.getElementById('scanPreviewBox').classList.add('d-none');
            const docActions = document.getElementById('scanDocActions');
            if (docActions) docActions.classList.add('d-none');
            const badgeEl = document.getElementById('scanDocumentTypeBadge');
            if (badgeEl) badgeEl.textContent = 'No Document';

            document.getElementById('verificationResultBox').innerHTML = `
                <div class="alert alert-secondary py-2 px-3 fs-12 mb-2">
                    <i class="mdi mdi-information-outline me-1"></i> Upload or drag & drop a passport to verify against this pilgrim.
                </div>`;
            document.getElementById('btnConfirmPassportSave').disabled = false;
        }

        scannerModalInstance = new bootstrap.Modal(document.getElementById('passportScannerModal'));
        scannerModalInstance.show();
    }

    function resetPassportScanner() {
        currentScanFile = null;
        isNameMatched = false;
        document.getElementById('scannerFileInput').value = '';
        document.getElementById('dropZonePrompt').classList.remove('d-none');
        document.getElementById('scanPreviewBox').classList.add('d-none');
        const imgEl = document.getElementById('scanPreviewImg');
        if (imgEl) imgEl.src = '';
        const pdfEl = document.getElementById('scanPreviewPdf');
        if (pdfEl) pdfEl.src = '';
        document.getElementById('scanLaserLine').classList.add('d-none');
        document.getElementById('scanStatusContainer').classList.add('d-none');
        document.getElementById('overrideBox').classList.add('d-none');
        document.getElementById('overrideCheck').checked = false;
        const inlineChk = document.getElementById('inlineOverrideCheck');
        if (inlineChk) inlineChk.checked = false;
        document.getElementById('btnConfirmPassportSave').disabled = false;

        document.getElementById('scan_field_given_name').value = '';
        document.getElementById('scan_field_surname').value = '';
        document.getElementById('scan_field_father_name').value = '';
        document.getElementById('scan_field_name').value = '';
        document.getElementById('scan_field_passport_no').value = '';
        document.getElementById('scan_field_cnic').value = '';
        document.getElementById('scan_field_gender').value = 'Male';
        document.getElementById('scan_field_dob').value = '';
        document.getElementById('scan_field_issue_date').value = '';
        document.getElementById('scan_field_expiry').value = '';
        document.getElementById('scan_hajj_validity_container').innerHTML = '';

        document.getElementById('verificationResultBox').innerHTML = `
            <div class="alert alert-secondary py-2 px-3 fs-12 mb-2">
                <i class="mdi mdi-information-outline me-1"></i> Upload a passport to scan and verify against the pilgrim's name.
            </div>`;
    }

    function checkHajjValidityFromDate(dateStr) {
        const container = document.getElementById('scan_hajj_validity_container');
        if (!container) return;
        if (!dateStr) {
            container.innerHTML = '';
            return;
        }

        const expDate = new Date(dateStr);
        const now = new Date();
        const sixMonthsFromNow = new Date();
        sixMonthsFromNow.setMonth(sixMonthsFromNow.getMonth() + 6);

        if (isNaN(expDate.getTime())) {
            container.innerHTML = '';
            return;
        }

        if (expDate < now) {
            container.innerHTML = `
                <div class="alert alert-danger py-1 px-2 fs-11 mb-0 d-flex align-items-center gap-2">
                    <i class="mdi mdi-alert-circle fs-16"></i>
                    <div>
                        <strong>PASSPORT EXPIRED!</strong> Expired on ${dateStr}. Ineligible for travel.
                    </div>
                </div>`;
        } else if (expDate < sixMonthsFromNow) {
            container.innerHTML = `
                <div class="alert alert-warning py-1 px-2 fs-11 mb-0 d-flex align-items-center gap-2">
                    <i class="mdi mdi-alert-triangle fs-16"></i>
                    <div>
                        <strong>HAJJ VALIDITY WARNING (&lt; 6 MONTHS):</strong> Passport expires on ${dateStr}. Saudi Ministry of Hajj requires minimum 6 months validity from travel date!
                    </div>
                </div>`;
        } else {
            container.innerHTML = `
                <div class="alert alert-success py-1 px-2 fs-11 mb-0 d-flex align-items-center gap-2">
                    <i class="mdi mdi-check-circle fs-16"></i>
                    <div>
                        <strong>VALID FOR HAJJ (&ge; 6 MONTHS):</strong> Passport expires on ${dateStr}. Meets Saudi Hajj regulations.
                    </div>
                </div>`;
        }
    }

    function updateFullNameFromParts() {
        const gn = document.getElementById('scan_field_given_name').value.trim();
        const sn = document.getElementById('scan_field_surname').value.trim();
        const fnInput = document.getElementById('scan_field_name');
        if (gn || sn) {
            fnInput.value = (gn + ' ' + sn).trim();
        }
        verifyPassportIdentity();
    }

    function verifyPassportIdentityManually() {
        verifyPassportIdentity();
    }

    function handlePassportFileSelected(input) {
        if (!input.files || !input.files[0]) return;
        currentScanFile = input.files[0];

        document.getElementById('dropZonePrompt').classList.add('d-none');
        document.getElementById('scanPreviewBox').classList.remove('d-none');
        const laser = document.getElementById('scanLaserLine');
        laser.classList.remove('d-none');
        laser.style.animation = 'laserMove 2s infinite ease-in-out';

        const isPdf = currentScanFile.type === 'application/pdf' || currentScanFile.name.toLowerCase().endsWith('.pdf');

        if (!isPdf) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const imageSrc = e.target.result;
                document.getElementById('scanPreviewImg').src = imageSrc;
                startPassportScanning(imageSrc);
            };
            reader.readAsDataURL(currentScanFile);
        } else {
            document.getElementById('scanPreviewImg').src = 'https://cdn-icons-png.flaticon.com/512/337/337946.png';
            simulateOrServerPassportScan(currentScanFile);
        }
    }

    function startPassportScanning(imageSrc) {
        const container = document.getElementById('scanStatusContainer');
        container.classList.remove('d-none');
        document.getElementById('scanProgressBar').style.width = '40%';
        document.getElementById('scanProgressPct').textContent = '40%';
        document.getElementById('scanStatusText').innerHTML = `<i class="mdi mdi-brain me-1"></i>Scanning Passport via AI Vision & MRZ...`;

        if (currentScanFile) {
            const fd = new FormData();
            fd.append('file', currentScanFile);
            fd.append('_token', csrfToken);

            fetch(`{{ route('documents.scan-passport') }}`, {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(resp => {
                if (resp && resp.success && resp.data) {
                    document.getElementById('scanProgressBar').style.width = '100%';
                    document.getElementById('scanProgressPct').textContent = '100%';
                    document.getElementById('scanStatusText').innerHTML = `<i class="mdi mdi-check-circle text-success me-1"></i>AI Vision scan complete!`;
                    setTimeout(() => {
                        document.getElementById('scanLaserLine').classList.add('d-none');
                        document.getElementById('scanStatusContainer').classList.add('d-none');
                        applyParsedPassportDetails(resp.data);
                    }, 250);
                } else {
                    if (resp && resp.rate_limited) {
                        document.getElementById('scanStatusText').innerHTML = `<i class="mdi mdi-alert-outline text-warning me-1"></i>${resp.message || 'AI limit reached — using offline OCR...'}`;
                        setTimeout(() => fallbackClientScan(imageSrc), 400);
                    } else {
                        fallbackClientScan(imageSrc);
                    }
                }
            })
            .catch(() => {
                fallbackClientScan(imageSrc);
            });
            return;
        }

        fallbackClientScan(imageSrc);
    }

    function fallbackClientScan(imageSrc) {
        document.getElementById('scanProgressBar').style.width = '25%';
        document.getElementById('scanProgressPct').textContent = '25%';
        document.getElementById('scanStatusText').innerHTML = `<i class="mdi mdi-barcode-scan me-1"></i>Scanning 2D Barcode (PDF417)...`;

        tryScanBarcode(imageSrc, function(barcodeText) {
            if (barcodeText) {
                const parsed = parseMRZAndPassport(barcodeText);
                if (parsed.fullName || parsed.passportNumber) {
                    document.getElementById('scanProgressBar').style.width = '100%';
                    document.getElementById('scanProgressPct').textContent = '100%';
                    document.getElementById('scanStatusText').innerHTML = `<i class="mdi mdi-check-circle text-success me-1"></i>Barcode decoded successfully!`;
                    setTimeout(() => {
                        document.getElementById('scanLaserLine').classList.add('d-none');
                        document.getElementById('scanStatusContainer').classList.add('d-none');
                        applyParsedPassportDetails(parsed);
                    }, 350);
                    return;
                }
            }
            runPassportOCR(imageSrc);
        });
    }

    function tryScanBarcode(imageSrc, callback) {
        if (typeof ZXing === 'undefined') {
            callback(null);
            return;
        }

        try {
            const hints = new Map();
            const formats = [
                ZXing.BarcodeFormat.PDF_417,
                ZXing.BarcodeFormat.QR_CODE,
                ZXing.BarcodeFormat.DATA_MATRIX,
                ZXing.BarcodeFormat.CODE_128,
                ZXing.BarcodeFormat.CODE_39
            ];
            hints.set(ZXing.DecodeHintType.POSSIBLE_FORMATS, formats);
            hints.set(ZXing.DecodeHintType.TRY_HARDER, true);

            const reader = new ZXing.BrowserMultiFormatReader(hints);
            const img = new Image();
            img.onload = function() {
                reader.decodeFromImageElement(img)
                    .then(res => {
                        if (res && res.text) {
                            callback(res.text);
                        } else {
                            callback(null);
                        }
                    })
                    .catch(err => {
                        callback(null);
                    });
            };
            img.onerror = function() { callback(null); };
            img.src = imageSrc;
        } catch (e) {
            callback(null);
        }
    }

    function updateScanProgress(m) {
        if (m && m.status) {
            const container = document.getElementById('scanStatusContainer');
            container.classList.remove('d-none');
            const pct = Math.round((m.progress || 0) * 100);
            document.getElementById('scanProgressBar').style.width = pct + '%';
            document.getElementById('scanProgressPct').textContent = pct + '%';
            document.getElementById('scanStatusText').innerHTML = `<i class="mdi mdi-loading mdi-spin me-1"></i>${m.status}...`;
        }
    }

    function runPassportOCR(imageSrc) {
        const container = document.getElementById('scanStatusContainer');
        container.classList.remove('d-none');
        document.getElementById('scanStatusText').innerHTML = `<i class="mdi mdi-loading mdi-spin me-1"></i>Scanning Passport MRZ via OCR engine...`;

        if (typeof Tesseract === 'undefined') {
            simulateOrServerPassportScan(currentScanFile);
            return;
        }

        Tesseract.recognize(imageSrc, 'eng', {
            logger: m => updateScanProgress(m)
        })
        .then(({ data: { text } }) => {
            document.getElementById('scanLaserLine').classList.add('d-none');
            document.getElementById('scanStatusContainer').classList.add('d-none');
            const parsed = parseMRZAndPassport(text);
            applyParsedPassportDetails(parsed);
        })
        .catch(err => {
            console.warn('Tesseract client OCR failed, falling back:', err);
            document.getElementById('scanLaserLine').classList.add('d-none');
            document.getElementById('scanStatusContainer').classList.add('d-none');
            simulateOrServerPassportScan(currentScanFile);
        });
    }

    function simulateOrServerPassportScan(file) {
        document.getElementById('scanStatusContainer').classList.remove('d-none');
        document.getElementById('scanStatusText').innerHTML = `<i class="mdi mdi-loading mdi-spin me-1"></i>Reading document metadata & verification...`;
        document.getElementById('scanProgressBar').style.width = '60%';

        setTimeout(() => {
            document.getElementById('scanProgressBar').style.width = '100%';
            document.getElementById('scanLaserLine').classList.add('d-none');
            document.getElementById('scanStatusContainer').classList.add('d-none');

            const cleanFileName = file.name.replace(/[_\-.]/g, ' ').toUpperCase();
            const parsed = parseMRZAndPassport("PASSPORT " + cleanFileName);
            applyParsedPassportDetails(parsed);
        }, 1200);
    }

    function applyParsedPassportDetails(parsed) {
        if (parsed.givenName) document.getElementById('scan_field_given_name').value = parsed.givenName;
        if (parsed.surname) document.getElementById('scan_field_surname').value = parsed.surname;
        if (parsed.fatherName) document.getElementById('scan_field_father_name').value = parsed.fatherName;
        if (parsed.fullName) {
            document.getElementById('scan_field_name').value = parsed.fullName;
        } else if (parsed.givenName || parsed.surname) {
            document.getElementById('scan_field_name').value = ((parsed.givenName || '') + ' ' + (parsed.surname || '')).trim();
        }

        if (parsed.passportNumber) document.getElementById('scan_field_passport_no').value = parsed.passportNumber;
        if (parsed.cnic) document.getElementById('scan_field_cnic').value = parsed.cnic;
        if (parsed.gender) document.getElementById('scan_field_gender').value = parsed.gender;
        if (parsed.dob) document.getElementById('scan_field_dob').value = parsed.dob;
        if (parsed.issueDate) document.getElementById('scan_field_issue_date').value = parsed.issueDate;
        if (parsed.expiryDate) {
            document.getElementById('scan_field_expiry').value = parsed.expiryDate;
            checkHajjValidityFromDate(parsed.expiryDate);
        }

        // Perform Identity Verification against target pilgrim
        verifyPassportIdentity(parsed);
    }

    // CLEAN EXTRACTED NAME HELPER
    function cleanExtractedName(str) {
        if (!str) return '';
        let cleaned = str.split(/\n|\r|(?:Date|DOB|Sex|Gender|National|Country|Place|CNIC|Issue|Expiry)/i)[0];
        cleaned = cleaned.replace(/[^A-Za-z\s]/g, ' ').replace(/\s+/g, ' ').trim();
        return cleaned;
    }

    // CLEAN MRZ NAME SEGMENT (Handles OCR noise like LLLLLLLLL instead of <<<<<<)
    function cleanMrzName(val) {
        if (!val) return '';
        let s = val.replace(/[«‹\(\{\}\)\[\]]/g, '<');
        // Trailing chevrons first
        s = s.replace(/[<]+$/g, '');
        // Strip 3 or more consecutive Ls, Cs, or Ks (OCR chevron noise)
        s = s.replace(/[LCK]{3,}/gi, '');
        // Strip trailing noise or spaces
        s = s.replace(/[<_\-\s]+$/g, '');
        // Convert remaining chevrons to spaces
        s = s.replace(/<+/g, ' ');
        // Remove non-alpha
        s = s.replace(/[^A-Za-z\s]/g, ' ');
        return s.replace(/\s+/g, ' ').trim();
    }

    // MRZ & TEXT PARSER
    function parseMRZAndPassport(text) {
        let result = {
            fullName: '',
            givenName: '',
            surname: '',
            fatherName: '',
            passportNumber: '',
            gender: 'Male',
            dob: '',
            issueDate: '',
            expiryDate: '',
            cnic: ''
        };

        if (!text) return result;

        const rawLines = text.split('\n').map(l => l.trim()).filter(l => l.length > 0);
        const normLines = [];
        for (let l of rawLines) {
            let clean = l.replace(/\s+/g, '').toUpperCase();
            clean = clean.replace(/[«‹\(\{\}\)\[\]]/g, '<');
            if (clean.length >= 25) {
                normLines.push(clean);
            }
        }

        let l1 = '';
        let l2 = '';

        // Search lines from bottom up (MRZ is always at the bottom of the passport page)
        for (let i = normLines.length - 1; i >= 0; i--) {
            const line = normLines[i];

            // Check if Line 2 (contains DOB + Sex + Expiry pattern, or starts with passport number)
            if (!l2 && (/\d{6}\d?[MF]\d{6}/.test(line) || /^[A-Z]{1,2}\d{7}/.test(line))) {
                l2 = line;
                continue;
            }

            // Check if Line 1 (starts with P, has country code, and has chevrons/name separator)
            if (!l1 && /^P[<LCK\s]*[A-Z]{3}/.test(line) && (/<{1,}|<[LCK]|[LCK]<|[LCK]{2,}/.test(line))) {
                l1 = line;
                continue;
            }
        }

        // Fallback forward search if bottom-up didn't find both:
        if (!l1) {
            for (let line of normLines) {
                if (/^P[<LCK\s]*[A-Z]{3}/.test(line) || /<{2,}/.test(line)) {
                    l1 = line;
                    break;
                }
            }
        }
        if (!l2) {
            for (let line of normLines) {
                if (line !== l1 && (/\d{6}\d?[MF]\d{6}/.test(line) || /^[A-Z]{1,2}\d{7}/.test(line))) {
                    l2 = line;
                    break;
                }
            }
        }

        // 1. Parse MRZ Line 1 (Names)
        if (l1) {
            let countryCode = '';
            let namePart = '';

            const mrz1Match = l1.match(/^P[<LCK\s]*([A-Z]{3})[<LCK\s]*(.*)$/);
            if (mrz1Match) {
                countryCode = mrz1Match[1];
                namePart = mrz1Match[2];
            } else {
                namePart = l1.replace(/^P[<LCK\s]*[A-Z]{3}[<LCK\s]*/, '');
            }

            // Strip trailing padding chevrons and OCR noise from end of namePart
            namePart = namePart.replace(/[<LCK\s]+$/, '');

            // First try splitting on 2 or more chevrons / OCR noise
            let parts = namePart.split(/<{2,}|<[LCK]|[LCK]<|[LCK]{2,}/);

            // If only 1 part was returned, split on single chevron if present
            if (parts.length < 2 && namePart.includes('<')) {
                parts = namePart.split(/<+/);
            }

            let surname = cleanMrzName(parts[0] || '');
            let givenName = cleanMrzName(parts[1] || '');

            // Guard: If surname is empty or equals document type "P" or country code
            if (parts.length >= 3 && (/^(P|PA|PAK|[A-Z]{3})$/i.test(surname) || surname.length <= 1)) {
                surname = cleanMrzName(parts[1] || '');
                givenName = cleanMrzName(parts[2] || '');
            }

            result.surname = surname;
            result.givenName = givenName;
            result.fullName = (givenName + ' ' + surname).trim() || surname;
        }

        // 2. Parse MRZ Line 2 (Passport No, DOB, Sex, Expiry)
        if (l2) {
            // Passport number: 1-2 letters + 7 digits
            const passMatch = l2.match(/([A-Z]{1,2}\d{7})/i);
            if (passMatch) {
                result.passportNumber = passMatch[1].toUpperCase();
            } else {
                const rawPass = l2.substring(0, 9).replace(/</g, '').trim();
                if (rawPass.length >= 7) result.passportNumber = rawPass.toUpperCase();
            }

            // DOB & Gender & Expiry
            const dateMatch = l2.match(/(\d{6})\d?([MF])(\d{6})/i);
            if (dateMatch) {
                result.dob = formatYYMMDD(dateMatch[1], true);
                result.gender = (dateMatch[2].toUpperCase() === 'F') ? 'Female' : 'Male';
                result.expiryDate = formatYYMMDD(dateMatch[3], false);
            } else {
                // Fallback fixed offsets
                if (l2.length >= 27) {
                    result.dob = formatYYMMDD(l2.substring(13, 19), true);
                    const sexChar = l2.charAt(20).toUpperCase();
                    result.gender = (sexChar === 'F') ? 'Female' : 'Male';
                    result.expiryDate = formatYYMMDD(l2.substring(21, 27), false);
                }
            }

            // CNIC extraction from line 2 (Pakistani passport has 13 digits: e.g. 4220153729570)
            const cnicMatch = l2.match(/(\d{13})/);
            if (cnicMatch) {
                const rawCnic = cnicMatch[1];
                result.cnic = rawCnic.substring(0, 5) + '-' + rawCnic.substring(5, 12) + '-' + rawCnic.substring(12, 13);
            }
        }

        // 3. Visual Inspection Zone (VIZ) fallbacks
        // Father / Husband Name (Supports English, French / Nom du pere, and Urdu)
        const fatherMatch = text.match(/(?:Father(?:'s)?(?:\s*\/\s*Husband)?\s*Name|Nom\s*du\s*p[eè]re|Nom\s*de\s*l['’][eé]poux|Husband\s*Name|نام\s*والد|نام\s*شوہر)(?:[^\n\r:A-Za-z]*\/[^\n\r:]+)?\s*[:\-]?\s*([A-Za-z\s]{3,40})/i);
        if (fatherMatch && fatherMatch[1]) {
            const fName = cleanExtractedName(fatherMatch[1]);
            if (fName && fName.length > 2 && !/^(Nom|Father|Name|Date|Issue|Expiry)$/i.test(fName)) {
                result.fatherName = fName;
            }
        }

        // Given Name fallback (Supports Given Names / Prenoms)
        if (!result.givenName) {
            const gMatch = text.match(/(?:Given\s*Names?|Pr[eé]noms?|First\s*Name)\s*[:\-]?\s*([A-Za-z\s]+)/i);
            if (gMatch && gMatch[1]) {
                const g = cleanExtractedName(gMatch[1]);
                if (g && g.length > 1) result.givenName = g;
            }
        }

        // Surname fallback (Supports Surname / Nom)
        if (!result.surname) {
            const sMatch = text.match(/(?:Surname|Nom|Last\s*Name)\s*[:\-]?\s*([A-Za-z\s]+)/i);
            if (sMatch && sMatch[1]) {
                const s = cleanExtractedName(sMatch[1]);
                if (s && s.length > 1 && !/^(Nom|Surname|Type|Code)$/i.test(s)) result.surname = s;
            }
        }

        // Full name fallback
        if (!result.fullName && (result.givenName || result.surname)) {
            result.fullName = ((result.givenName || '') + ' ' + (result.surname || '')).trim();
        } else if (!result.fullName) {
            const nameMatch = text.match(/(?:Name|Full\s*Name|نام)\s*[:\-]?\s*([A-Za-z\s]+)/i);
            if (nameMatch && nameMatch[1]) {
                const n = cleanExtractedName(nameMatch[1]);
                if (n && n.length > 2) result.fullName = n;
            }
        }

        // Passport Number fallback (Supports Passport No / No du passeport)
        if (!result.passportNumber) {
            const passMatch = text.match(/(?:Passport\s*No|No\s*du\s*passeport|\b)\s*[:\-]?\s*([A-Z]{1,2}[0-9]{7,9})\b/i);
            if (passMatch) result.passportNumber = passMatch[1].toUpperCase();
        }

        // Gender fallback
        if (!result.gender) {
            const sexMatch = text.match(/\b(?:Sex|Sexe|Gender|جنس)\s*[:\-]?\s*(M|F|Male|Female|مرد|عورت)\b/i);
            if (sexMatch) {
                const s = sexMatch[1].toUpperCase();
                result.gender = (s.startsWith('F') || s.includes('عورت')) ? 'Female' : 'Male';
            }
        }

        // DOB fallback (Supports Date of Birth / Date de naissance)
        if (!result.dob) {
            const dobMatch = text.match(/(?:Date\s*of\s*Birth|Date\s*de\s*naissance|DOB|Birth|تاریخ\s*پیدائش)[^\d]{0,40}(\d{1,2}\s+[A-Za-z]{3}\s+\d{4}|\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{4}|\d{4}[\/\-.]\d{1,2}[\/\-.]\d{1,2})/i);
            if (dobMatch) result.dob = normalizeDateString(dobMatch[1]);
        }

        // Date of Issue fallback (Supports Date of Issue / Date de delivrance)
        if (!result.issueDate) {
            const issueMatch = text.match(/(?:Date\s*of\s*Issue|Date\s*de\s*d[eé]livrance|Issue\s*Date|تاریخ\s*اجرا)[^\d]{0,40}(\d{1,2}\s+[A-Za-z]{3}\s+\d{4}|\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{4}|\d{4}[\/\-.]\d{1,2}[\/\-.]\d{1,2})/i);
            if (issueMatch) result.issueDate = normalizeDateString(issueMatch[1]);
        }

        // Date of Expiry fallback (Supports Date of Expiry / Date d'expiration)
        const expMatch = text.match(/(?:Date\s*of\s*Expiry|Date\s*d['’]expiration|Expiry|Valid\s*Until|تاریخ\s*تنسیخ)[^\d]{0,40}(\d{1,2}\s+[A-Za-z]{3}\s+\d{4}|\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{4}|\d{4}[\/\-.]\d{1,2}[\/\-.]\d{1,2})/i);
        if (expMatch) {
            const vizExp = normalizeDateString(expMatch[1]);
            if (vizExp) result.expiryDate = vizExp;
        }

        // CNIC fallback from VIZ / full text (e.g. 42201-5372957-0 or 4220153729570)
        if (!result.cnic) {
            const cnicMatch = text.match(/\b(\d{5})[\s\-]?(\d{7})[\s\-]?(\d{1})\b/);
            if (cnicMatch) {
                result.cnic = `${cnicMatch[1]}-${cnicMatch[2]}-${cnicMatch[3]}`;
            }
        }

        return result;
    }

    function formatYYMMDD(raw, isDob) {
        if (!raw || raw.length < 6 || !/^\d+$/.test(raw)) return '';
        const yy = parseInt(raw.substring(0, 2), 10);
        const mm = raw.substring(2, 4);
        const dd = raw.substring(4, 6);
        const currentYear = new Date().getFullYear() % 100;
        const century = isDob ? (yy > currentYear ? '19' : '20') : (yy < 70 ? '20' : '19');
        return `${century}${raw.substring(0,2)}-${mm}-${dd}`;
    }

    function normalizeDateString(dStr) {
        if (!dStr) return '';
        dStr = dStr.trim();
        const months = {
            'jan': '01', 'feb': '02', 'mar': '03', 'apr': '04', 'may': '05', 'jun': '06',
            'jul': '07', 'aug': '08', 'sep': '09', 'oct': '10', 'nov': '11', 'dec': '12'
        };
        const textMatch = dStr.match(/^(\d{1,2})[\s\-]([A-Za-z]{3})[\s\-](\d{4})$/);
        if (textMatch) {
            const dd = textMatch[1].padStart(2, '0');
            const mm = months[textMatch[2].toLowerCase()] || '01';
            const yyyy = textMatch[3];
            return `${yyyy}-${mm}-${dd}`;
        }

        const parts = dStr.split(/[\/\-.]/);
        if (parts.length === 3) {
            if (parts[0].length === 4) return `${parts[0]}-${parts[1].padStart(2, '0')}-${parts[2].padStart(2, '0')}`;
            if (parts[2].length === 4) return `${parts[2]}-${parts[1].padStart(2, '0')}-${parts[0].padStart(2, '0')}`;
        }
        return dStr;
    }

    // IDENTITY VERIFICATION LOGIC
    function verifyPassportIdentity(parsed) {
        const targetUpper = currentScanPersonName.toUpperCase().trim();
        const scannedUpper = (document.getElementById('scan_field_name').value || (parsed ? parsed.fullName : '') || '').toUpperCase().trim();

        const resultBox = document.getElementById('verificationResultBox');
        const overrideBox = document.getElementById('overrideBox');
        const btnSave = document.getElementById('btnConfirmPassportSave');

        let matched = false;

        if (!scannedUpper) {
            matched = true;
            resultBox.innerHTML = `
                <div class="alert alert-info py-2 px-3 fs-12 mb-2">
                    <i class="mdi mdi-information-outline me-1"></i>
                    <strong>Passport Uploaded:</strong> Scanned text did not detect a clear name. Please confirm or enter details for pilgrim <u>${currentScanPersonName}</u> manually.
                </div>`;
            if (overrideBox) overrideBox.classList.add('d-none');
            btnSave.disabled = false;
            isNameMatched = true;
            return;
        }

        const targetWords = targetUpper.split(/\s+/).filter(w => w.length > 1);
        const scannedWords = scannedUpper.split(/\s+/).filter(w => w.length > 1);

        for (let tw of targetWords) {
            if (scannedUpper.includes(tw)) {
                matched = true;
                break;
            }
        }
        for (let sw of scannedWords) {
            if (targetUpper.includes(sw)) {
                matched = true;
                break;
            }
        }

        if (matched) {
            isNameMatched = true;
            if (overrideBox) overrideBox.classList.add('d-none');
            btnSave.disabled = false;

            resultBox.innerHTML = `
                <div class="alert alert-success border-success py-2 px-3 fs-12 mb-2 shadow-sm rounded-3">
                    <div class="d-flex align-items-center">
                        <i class="mdi mdi-check-decagram fs-20 text-success me-2"></i>
                        <div>
                            <strong class="text-success fs-13">Identity Verified!</strong><br>
                            Passport identity <u>"${scannedUpper}"</u> matches target pilgrim <strong>"${currentScanPersonName}"</strong>.
                        </div>
                    </div>
                </div>`;
        } else {
            isNameMatched = false;
            if (overrideBox) overrideBox.classList.remove('d-none');
            btnSave.disabled = true;

            resultBox.innerHTML = `
                <div class="alert alert-danger border-danger p-3 fs-12 mb-2 shadow-sm rounded-3">
                    <div class="d-flex align-items-center mb-2">
                        <i class="mdi mdi-alert-octagon fs-24 text-danger me-2"></i>
                        <div>
                            <strong class="fs-13 text-danger d-block">Invalid Passport! This is not the passport of this pilgrim.</strong>
                            <span class="text-muted fs-11">The uploaded document identity does not match the target pilgrim in this booking.</span>
                        </div>
                    </div>
                    <div class="bg-white rounded p-2 border border-danger-subtle mb-2">
                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                            <span class="text-muted fs-11">Target Pilgrim in System:</span>
                            <strong class="text-dark fs-12">${currentScanPersonName}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center py-1">
                            <span class="text-muted fs-11">Uploaded Passport Belongs To:</span>
                            <strong class="text-danger fs-12">${scannedUpper || 'Unknown Person'}</strong>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top border-danger-subtle">
                        <button type="button" class="btn btn-xs btn-outline-danger" onclick="document.getElementById('scannerFileInput').click()">
                            <i class="mdi mdi-file-replace-outline me-1"></i>Select Correct Passport File
                        </button>
                        <div class="form-check m-0">
                            <input class="form-check-input" type="checkbox" id="inlineOverrideCheck" onchange="handleInlineOverride(this.checked)">
                            <label class="form-check-label fs-11 text-danger fw-bold" for="inlineOverrideCheck">
                                Confirm this passport belongs to ${currentScanPersonName} (Override Mismatch)
                            </label>
                        </div>
                    </div>
                </div>`;
        }
    }

    function handleInlineOverride(checked) {
        const bottomCheck = document.getElementById('overrideCheck');
        if (bottomCheck) bottomCheck.checked = checked;
        document.getElementById('btnConfirmPassportSave').disabled = !checked && !isNameMatched;
    }

    function toggleSaveButtonState() {
        const override = document.getElementById('overrideCheck').checked;
        const inlineCheck = document.getElementById('inlineOverrideCheck');
        if (inlineCheck) inlineCheck.checked = override;
        document.getElementById('btnConfirmPassportSave').disabled = !override && !isNameMatched;
    }

    // SUBMIT VERIFIED PASSPORT & AUTO-FILL DETAILS
    function submitVerifiedPassport() {
        if (!currentScanPersonId) return;

        const btn = document.getElementById('btnConfirmPassportSave');
        const origBtnText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<i class="mdi mdi-loading mdi-spin me-1"></i>Saving Details...`;

        const formData = new FormData();
        if (currentScanFile) {
            formData.append('file', currentScanFile);
        }
        formData.append('_token', csrfToken);
        formData.append('scanned_name', document.getElementById('scan_field_name').value);
        formData.append('given_name', document.getElementById('scan_field_given_name').value);
        formData.append('surname', document.getElementById('scan_field_surname').value);
        formData.append('father_name', document.getElementById('scan_field_father_name').value);
        formData.append('passport_number', document.getElementById('scan_field_passport_no').value);
        formData.append('cnic', document.getElementById('scan_field_cnic').value);
        formData.append('gender', document.getElementById('scan_field_gender').value);
        formData.append('dob', document.getElementById('scan_field_dob').value);
        formData.append('date_of_issue', document.getElementById('scan_field_issue_date').value);
        formData.append('passport_expiry_date', document.getElementById('scan_field_expiry').value);
        formData.append('force_override', document.getElementById('overrideCheck').checked ? '1' : '0');

        fetch(`{{ url('admin/documents/person') }}/${currentScanPersonId}/upload-passport`, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = origBtnText;

            if (data.success) {
                // 1. Update Passport cell
                const passCell = document.getElementById(`cell_passport_${currentScanPersonId}`);
                if (passCell) {
                    passCell.innerHTML = `
                        <div class="d-inline-flex flex-column align-items-center gap-1">
                            <button type="button" class="btn btn-sm btn-outline-info py-0 px-2 fs-11"
                                    onclick="previewPassport('${data.file_url}', {
                                        personId: ${data.person.id},
                                        fullName: '${escapeHtml(data.person.full_name)}',
                                        passportNumber: '${data.person.passport_number || ''}',
                                        gender: '${data.person.gender || 'Male'}',
                                        dob: '${data.person.dob || ''}',
                                        dateOfIssue: '${data.person.date_of_issue || ''}',
                                        expiryDate: '${data.person.passport_expiry_date || ''}',
                                        givenName: '${escapeHtml(data.person.given_name || '')}',
                                        surname: '${escapeHtml(data.person.surname || '')}',
                                        fatherName: '${escapeHtml(data.person.father_name || '')}',
                                        cnic: '${data.person.cnic || ''}'
                                    })">
                                <i class="mdi mdi-eye me-1"></i>View
                            </button>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-xs btn-light text-danger py-0 px-1 border"
                                        title="Delete Passport" onclick="deleteDoc(${data.person.id}, 'passport')" style="font-size:10px;">
                                    <i class="mdi mdi-trash-can-outline"></i>
                                </button>
                            </div>
                        </div>`;
                }

                // 2. Update Row Details with Auto-Extracted Given Name, Surname, Father Name, CNIC, etc.
                const nameEl = document.getElementById(`pilgrim_name_${currentScanPersonId}`);
                if (nameEl && data.person.full_name) {
                    nameEl.textContent = data.person.full_name;
                }

                const partsEl = document.getElementById(`pilgrim_parts_${currentScanPersonId}`);
                if (partsEl) {
                    if (data.person.given_name || data.person.surname) {
                        partsEl.innerHTML = `
                            ${data.person.given_name ? `<span>Given: <strong class="text-dark">${escapeHtml(data.person.given_name)}</strong></span>` : ''}
                            ${data.person.surname ? `<span class="ms-1">· Surname: <strong class="text-dark">${escapeHtml(data.person.surname)}</strong></span>` : ''}`;
                        partsEl.classList.remove('d-none');
                    }
                }

                const fatherEl = document.getElementById(`pilgrim_father_${currentScanPersonId}`);
                if (fatherEl) {
                    if (data.person.father_name) {
                        fatherEl.innerHTML = `S/O, D/O, W/O: <strong>${escapeHtml(data.person.father_name)}</strong>`;
                        fatherEl.classList.remove('d-none');
                    } else {
                        fatherEl.classList.add('d-none');
                    }
                }

                const cnicSpan = document.getElementById(`pilgrim_cnic_span_${currentScanPersonId}`);
                if (cnicSpan && data.person.cnic) {
                    cnicSpan.innerHTML = `<span class="ms-1">· CNIC: <strong>${escapeHtml(data.person.cnic)}</strong></span>`;
                }

                const genderEl = document.getElementById(`pilgrim_gender_${currentScanPersonId}`);
                if (genderEl && data.person.gender) {
                    genderEl.textContent = data.person.gender;
                }

                const passSpan = document.getElementById(`pilgrim_pass_span_${currentScanPersonId}`);
                if (passSpan && data.person.passport_number) {
                    passSpan.innerHTML = `Pass: <strong>${escapeHtml(data.person.passport_number)}</strong>`;
                }

                const expBadge = document.getElementById(`pilgrim_expiry_badge_${currentScanPersonId}`);
                if (expBadge && data.person.passport_expiry_date) {
                    const expD = new Date(data.person.passport_expiry_date);
                    const sixM = new Date();
                    sixM.setMonth(sixM.getMonth() + 6);
                    const isExp = expD < sixM;
                    expBadge.innerHTML = `
                        <span class="ms-1 badge ${isExp ? 'bg-danger' : 'bg-success'} px-1 py-0" style="font-size:9.5px;" title="${isExp ? 'Hajj requires minimum 6 months passport validity!' : 'Valid for Hajj'}">
                            Exp: ${data.person.passport_expiry_date} ${isExp ? '⚠️' : '✓'}
                        </span>`;
                }

                showToast('Passport Saved', `Passport details saved successfully for ${data.person.full_name}!`, 'success');

                if (scannerModalInstance) {
                    scannerModalInstance.hide();
                }
            } else {
                showToast('Save Failed', data.message || 'Could not save passport details.', 'danger');
            }
        })
        .catch(err => {
            console.error(err);
            btn.disabled = false;
            btn.innerHTML = origBtnText;
            showToast('Error', 'Server error while saving passport details.', 'danger');
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        return text.replace(/'/g, "\\'").replace(/"/g, '&quot;');
    }
</script>
<script src="{{ asset('assets/libs/zxing/zxing.min.js') }}"></script>
<script>
    if (typeof ZXing === 'undefined') {
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js';
        document.head.appendChild(s);
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
<style>
.pagination-wrapper .pagination {
    margin-bottom: 0;
    gap: 3px;
}
.pagination-wrapper .page-item .page-link {
    border-radius: 6px;
    font-size: 12.5px;
    padding: 0.35rem 0.75rem;
    color: #495057;
    border: 1px solid #dee2e6;
}
.pagination-wrapper .page-item.active .page-link {
    background-color: #0d6efd;
    border-color: #0d6efd;
    color: #fff;
}
@keyframes laserMove {
    0% { top: 0%; opacity: 0.8; }
    50% { top: 95%; opacity: 1; }
    100% { top: 0%; opacity: 0.8; }
}
</style>
@endpush
