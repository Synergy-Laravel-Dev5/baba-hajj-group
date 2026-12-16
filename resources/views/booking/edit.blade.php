@extends('layout.master')
@section('title', 'Edit ' . ($packageType === 'umrah' ? 'Umrah' : 'Hajj') . ' Booking #' . $booking->id)

@section('content')
    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column justify-content-between">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-bold m-0 d-flex align-items-center gap-2">
                            @if($packageType === 'umrah')
                                <i class="mdi mdi-mosque text-success"></i> Edit Umrah Booking File #{{ $booking->id }}
                            @else
                                <i class="mdi mdi-kaaba text-warning"></i> Edit Hajj Booking File #{{ $booking->id }}
                            @endif
                            <span class="badge {{ $packageType === 'umrah' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' }} fs-12 px-2 py-1 text-uppercase">
                                {{ $packageType }} Mode
                            </span>
                        </h4>
                        <small class="text-muted">Edit pilgrim details, flights, hotels, and costing in one continuous single-page file.</small>
                    </div>
                    <div class="d-flex align-items-center gap-2 mt-2 mt-sm-0">
                        <a href="{{ route('booking.show', $booking->id) }}" class="btn btn-outline-info btn-sm">
                            <i class="mdi mdi-eye me-1"></i> View Booking
                        </a>
                        <a href="{{ route('booking.index', ['package' => $packageType]) }}" class="btn btn-outline-secondary btn-sm">
                            <i class="mdi mdi-arrow-left me-1"></i> Back to {{ ucfirst($packageType) }} Bookings
                        </a>
                        <button type="submit" form="bookingForm" class="btn btn-success btn-sm px-3 fw-bold">
                            <i class="mdi mdi-content-save me-1"></i> Update Booking
                        </button>
                    </div>
                </div>

            @if (isset($errors) && $errors->any())
                <div class="alert alert-danger alert-dismissible fade show">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="mdi mdi-alert-circle me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

                {{-- Summary Bar --}}
                <div class="booking-summary-bar mb-3 px-3 py-2 d-flex flex-wrap gap-3 align-items-center rounded"
                    style="background:#f0f4ff; border:1px solid #d0d9f0; font-size:13px;">
                    <span>Persons: <strong id="bar_pax">{{ $booking->no_of_pax }}</strong></span>
                    <span>|</span>
                    <span>Adult Costing: <strong id="bar_adult">{{ number_format($booking->package_cost * $booking->no_of_pax, 2) }}</strong></span>
                    <span>|</span>
                    <span>Visa: <strong id="bar_visa">{{ number_format($booking->visa_charges, 2) }}</strong></span>
                    <span>|</span>
                    <span>Flight: <strong id="bar_flight">{{ number_format($booking->flight_charges, 2) }}</strong></span>
                    <span>|</span>
                    <span class="text-danger">Flight Less: <strong id="bar_flight_less">{{ number_format($booking->flight_charges_less ?? 0, 2) }}</strong></span>
                    <span>|</span>
                    <span>Qurbani: <strong id="bar_qurbani">{{ number_format($booking->qurbani_charges ?? 0, 2) }}</strong></span>
                    <span>|</span>
                    <span class="text-danger">Discount: <strong id="bar_discount">{{ number_format($booking->discount ?? 0, 2) }}</strong></span>
                    <span>|</span>
                    <span class="text-primary fw-semibold">Total: <strong id="bar_total">{{ number_format($booking->total_amount, 2) }}</strong></span>
                    <span>|</span>
                    <span class="text-danger fw-semibold">Balance: <strong id="bar_balance">{{ number_format($booking->balance, 2) }}</strong></span>
                </div>

                <form action="{{ route('booking.update', $booking->id) }}" method="POST" id="bookingForm" enctype="multipart/form-data" novalidate>
                    @csrf
                    @method('PUT')

                    {{-- QUICK JUMP NAV BAR --}}
                    <div class="booking-quick-nav sticky-top bg-white border rounded shadow-sm p-2 mb-3 d-flex flex-wrap gap-2 align-items-center">
                        <span class="fs-12 fw-bold text-muted text-uppercase me-1"><i class="mdi mdi-format-list-bulleted me-1"></i>Sections:</span>
                        <a href="#tab-details" class="btn btn-sm btn-outline-primary py-1 px-2 fs-12"><i class="mdi mdi-account me-1"></i>1. Details</a>
                        <a href="#tab-package" class="btn btn-sm btn-outline-primary py-1 px-2 fs-12"><i class="mdi mdi-cube-outline me-1"></i>2. Package</a>
                        @if($packageType === 'hajj')
                            <a href="#tab-camp-qurbani" class="btn btn-sm btn-outline-primary py-1 px-2 fs-12"><i class="mdi mdi-tent me-1"></i>3. Camp & Qurbani</a>
                        @endif
                        <a href="#tab-persons" class="btn btn-sm btn-outline-primary py-1 px-2 fs-12"><i class="mdi mdi-account-group me-1"></i>4. Persons</a>
                        <a href="#tab-flight" class="btn btn-sm btn-outline-primary py-1 px-2 fs-12"><i class="mdi mdi-airplane me-1"></i>5. Flight</a>
                        <a href="#tab-hotel" class="btn btn-sm btn-outline-primary py-1 px-2 fs-12"><i class="mdi mdi-hotel me-1"></i>6. Hotel</a>
                        <a href="#tab-transport" class="btn btn-sm btn-outline-primary py-1 px-2 fs-12"><i class="mdi mdi-bus me-1"></i>7. Transport</a>
                        <a href="#tab-visa" class="btn btn-sm btn-outline-primary py-1 px-2 fs-12"><i class="mdi mdi-passport me-1"></i>8. Visa</a>
                        <a href="#tab-costing" class="btn btn-sm btn-outline-primary py-1 px-2 fs-12"><i class="mdi mdi-cash me-1"></i>9. Costing</a>
                        <button type="submit" form="bookingForm" class="btn btn-sm btn-success ms-auto py-1 px-3 fs-12 fw-bold">
                            <i class="mdi mdi-content-save me-1"></i>Update Booking
                        </button>
                    </div>

                    <div class="booking-sections-wrapper d-flex flex-column gap-4" id="bookingSectionsWrapper">

                        {{-- SECTION 1: Booking Details --}}
                        <div class="card mb-0 border shadow-sm booking-section-card" id="tab-details">
                            <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                                <h5 class="card-title m-0 fs-15 fw-bold text-dark">
                                    <i class="mdi mdi-account text-primary me-2"></i>1. Booking Details
                                </h5>
                                <a href="#top" class="text-muted fs-12 text-decoration-none"><i class="mdi mdi-arrow-up"></i> Top</a>
                            </div>
                            <div class="card-body p-3 p-md-4">
                            <div class="row g-3">

                                <input type="hidden" name="booking_for" id="for_client" value="client">

                                {{-- CLIENT BLOCK --}}
                                <div class="col-md-4" id="clientBlock">
                                    <label class="form-label fw-bold">Client <span class="text-danger">*</span></label>
                                    <select name="client_id" id="clientSelect" class="form-select select2" data-placeholder="-- Search & Select Client --" required>
                                        <option value="">-- Search & Select Client --</option>
                                        @foreach ($clients as $c)
                                            <option value="{{ $c->id }}"
                                                data-passport="{{ $c->passport_number }}"
                                                data-cnic="{{ $c->cnic }}" data-phone="{{ $c->phone }}"
                                                data-company-id="{{ $c->company_id }}"
                                                {{ $booking->client_id == $c->id ? 'selected' : '' }}>
                                                {{ $c->name }}{{ $c->company_name ? ' (' . $c->company_name . ')' : '' }}{{ $c->phone ? ' - ' . $c->phone : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- COMPANY / REFERRAL BLOCK --}}
                                <div class="col-md-4" id="companyBlock">
                                    <label class="form-label fw-bold">Referral</label>
                                    <select name="company_id" id="companySelect" class="form-select select2" data-placeholder="-- Search & Select Referral --">
                                        <option value="">-- Search & Select Referral --</option>
                                        @foreach ($companies as $co)
                                            <option value="{{ $co->id }}"
                                                {{ $booking->company_id == $co->id ? 'selected' : '' }}>
                                                {{ $co->company_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    {{-- <small class="text-muted" style="font-size:11px;">Auto-selected from Client's Referral (can be changed manually)</small> --}}
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">No of Pax <span class="text-danger">*</span></label>
                                    <input type="number" name="no_of_pax" id="no_of_pax" class="form-control"
                                        value="{{ old('no_of_pax', $booking->no_of_pax) }}" min="1" required>
                                    {{-- <small class="text-muted">Auto-calculated from Room Sharing Pax</small> --}}
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">Care Of <span class="text-danger">*</span></label>
                                    <input type="text" name="care_of" id="care_of" class="form-control"
                                        value="{{ old('care_of', $booking->care_of) }}" placeholder="Guardian / Agent" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">CNIC Number</label>
                                    <input type="text" name="cnic" id="fill_cnic" class="form-control"
                                        value="{{ old('cnic', $booking->cnic) }}" placeholder="Auto-filled from client">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Phone Number</label>
                                    <input type="text" name="phone" id="fill_phone" class="form-control"
                                        value="{{ old('phone', $booking->phone) }}" placeholder="Auto-filled from client">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Payment Contact</label>
                                    <input type="text" name="Payment-Contact" class="form-control"
                                        value="{{ old('emergency_phone', $booking->emergency_phone) }}" placeholder="+92 300 0000000">
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label">Remarks / Special Notes</label>
                                    <textarea name="remarks" class="form-control" rows="1" placeholder="Special requests, instructions, booking remarks...">{{ old('remarks', $booking->remarks) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- SECTION 2: Package Selection & Details --}}
                    <div class="card mb-0 border shadow-sm booking-section-card" id="tab-package">
                        <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                            <h5 class="card-title m-0 fs-15 fw-bold text-dark">
                                <i class="mdi mdi-cube-outline text-primary me-2"></i>2. Package Selection & Details
                            </h5>
                            <a href="#top" class="text-muted fs-12 text-decoration-none"><i class="mdi mdi-arrow-up"></i> Top</a>
                        </div>
                        <div class="card-body p-3 p-md-4">
                            <div class="row g-3">
                                {{-- HIDDEN PACKAGE TYPE (Inherited from booking / active context) --}}
                                <input type="hidden" name="package_type" id="package_type" value="{{ $packageType }}">

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        <i class="mdi mdi-cube-send me-1 text-primary"></i>Select {{ ucfirst($packageType) }} Package
                                    </label>
                                    <select name="package_id" id="packageSelect" class="form-select border-primary" data-placeholder="-- Select {{ ucfirst($packageType) }} Package --">
                                        <option value="">-- Select {{ ucfirst($packageType) }} Package --</option>
                                        @foreach ($packages as $pkg)
                                            @php
                                                $pCode = $pkg->code ?? $pkg->package_number ?? '';
                                                $pTitle = $pkg->package_title ?? $pkg->name ?? (ucfirst($packageType) . ' Package');
                                                $pYear = $pkg->year ?? $pkg->gregorian_year;
                                                $pStay = $pkg->stay_type ?? $pkg->category ?? (ucfirst($packageType) . ' Package');
                                            @endphp
                                            <option value="{{ $pkg->id }}"
                                                data-type="{{ $packageType }}"
                                                {{ old('package_id', $booking->package_id) == $pkg->id ? 'selected' : '' }}>
                                                {{ $pCode ? '[' . $pCode . '] ' : '' }}{{ $pTitle }} {{ $pYear ? "($pYear)" : '' }} - {{ $pStay }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted" id="pkg_filter_hint">Showing {{ $packages->count() }} {{ strtoupper($packageType) }} package(s). Selecting will auto-populate pricing, stay schedule and dates.</small>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold">Package Year <span class="text-danger">*</span></label>
                                    <select name="package_year" id="package_year" class="form-select" required>
                                        @php $currentYear = date('Y'); @endphp
                                        @for ($year = $currentYear - 2; $year <= $currentYear + 5; $year++)
                                            <option value="{{ $year }}"
                                                {{ old('package_year', $booking->package_year ?? $currentYear) == $year ? 'selected' : '' }}>
                                                {{ $year }}
                                            </option>
                                        @endfor
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold">Booking Status</label>
                                    <select name="status" class="form-select" data-placeholder="Booking Status">
                                        <option value="pending" {{ old('status', $booking->status) == 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="confirmed" {{ old('status', $booking->status) == 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                        <option value="cancelled" {{ old('status', $booking->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold text-primary"><i class="mdi mdi-barcode me-1"></i>Package Code</label>
                                    <input type="text" id="package_code_display" class="form-control bg-light fw-bold text-dark"
                                        value="{{ $bookingHbNumber ?? ($booking->package ? ($booking->package->next_booking_code ?? $booking->package->code ?? '') : 'AZ 01') }}"
                                        placeholder="e.g. AZ 01" readonly>
                                    <input type="hidden" name="booking_code" id="booking_code_input" value="{{ $bookingHbNumber ?? '' }}">
                                </div>

                                <div class="col-md-9">
                                    <label class="form-label fw-semibold">Package Name / Title</label>
                                    <input type="text" name="package_name" id="package_name" class="form-control"
                                        value="{{ old('package_name', $booking->package_name) }}"
                                        placeholder="e.g. Hajj Long Stay 29-30 Days">
                                </div>

                                {{-- Selected Package Preview Card --}}
                                <div class="col-md-12 {{ $booking->package_id ? '' : 'd-none' }}" id="packageInfoCard">
                                    <div class="card border border-primary-subtle bg-light mb-0">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                                <h6 class="m-0 text-primary fw-bold">
                                                    <i class="mdi mdi-information-outline me-1"></i>Package Details & Rate Matrix
                                                </h6>
                                                <div class="d-flex gap-2 align-items-center">
                                                    <span class="badge bg-dark px-2 py-1" id="preview_pkg_code">CODE: {{ $booking->package ? ($booking->package->code ?? $booking->package->package_number ?? '—') : '—' }}</span>
                                                    <span class="badge bg-primary px-2 py-1" id="preview_pkg_stay">LONG STAY</span>
                                                </div>
                                            </div>
                                            <div class="row g-2" style="font-size:12.5px;">
                                                <div class="col-md-3">
                                                    <span class="text-muted">Package Code:</span>
                                                    <strong class="d-block text-primary fw-bold" id="preview_pkg_code_text">{{ $booking->package ? ($booking->package->code ?? $booking->package->package_number ?? '—') : '—' }}</strong>
                                                </div>
                                                <div class="col-md-3">
                                                    <span class="text-muted">Camp / Category:</span>
                                                    <strong class="d-block text-dark" id="preview_pkg_camp">—</strong>
                                                </div>
                                                <div class="col-md-3">
                                                    <span class="text-muted">Duration:</span>
                                                    <strong class="d-block text-dark" id="preview_pkg_duration">—</strong>
                                                </div>
                                                <div class="col-md-3">
                                                    <span class="text-muted">Sectors:</span>
                                                    <strong class="d-block text-dark" id="preview_pkg_sectors">—</strong>
                                                </div>
                                                <div class="col-md-3 mt-2">
                                                    <span class="text-muted">Qurbani Policy:</span>
                                                    <strong class="d-block text-success" id="preview_pkg_qurbani">—</strong>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                    @if($packageType === 'hajj')
                    {{-- SECTION 3: Camp & Qurbani --}}
                    <div class="card mb-0 border shadow-sm booking-section-card" id="tab-camp-qurbani">
                        <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                            <h5 class="card-title m-0 fs-15 fw-bold text-dark">
                                <i class="mdi mdi-tent text-primary me-2"></i>3. Camp & Qurbani
                            </h5>
                            <a href="#top" class="text-muted fs-12 text-decoration-none"><i class="mdi mdi-arrow-up"></i> Top</a>
                        </div>
                        <div class="card-body p-3 p-md-4">
                            @php
                                $rb = $booking->room_breakdown ?? [];
                            @endphp
                            <div class="row g-3">

                                {{-- Camp / Maktab Select Top --}}
                                <div class="col-md-12">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center bg-light p-3 border rounded">
                                        <div class="flex-grow-1 me-3">
                                            <label class="form-label fw-bold mb-1"><i class="mdi mdi-tent me-1 text-primary"></i>Camp / Maktab Category</label>
                                            <select name="camp" id="campSelect" class="form-select">
                                                <option value="">-- Select Camp / Maktab --</option>
                                                <option value="Maktab A (Zone 1/2)" {{ old('camp', $booking->camp) == 'Maktab A (Zone 1/2)' ? 'selected' : '' }}>Maktab A (Zone 1 or 2 - VIP Close to Jamarat)</option>
                                                <option value="Maktab C (Zone 5)" {{ old('camp', $booking->camp) == 'Maktab C (Zone 5)' ? 'selected' : '' }}>Maktab C (Zone 5 - Standard)</option>
                                                <option value="Maktab A & C (Combo)" {{ old('camp', $booking->camp) == 'Maktab A & C (Combo)' ? 'selected' : '' }}>Maktab A & C (Combo)</option>
                                                <option value="VIP Mina Camp" {{ old('camp', $booking->camp) == 'VIP Mina Camp' ? 'selected' : '' }}>VIP Mina Camp</option>
                                                <option value="Standard Camp" {{ old('camp', $booking->camp) == 'Standard Camp' ? 'selected' : '' }}>Standard Camp</option>
                                            </select>
                                        </div>
                                        <div class="text-muted small mt-2 mt-md-0">
                                            <i class="mdi mdi-information-outline text-info"></i> You can select <strong>Quad, Triple & Double</strong> sharing together in a single booking!
                                        </div>
                                    </div>
                                </div>

                                {{-- Authentic Golden Pricing Cards (Brochure Style) --}}
                                <div class="col-12">
                                    <div class="row g-3">

                                        {{-- Maktab C Card --}}
                                        <div class="col-12" id="maktabCCard">
                                            <div class="pkg-pricing-card h-100">
                                                <div class="pkg-pricing-header d-flex">
                                                    <div class="pkg-maktab-badge d-flex flex-column align-items-center justify-content-center">
                                                        <span class="maktab-letter">C</span>
                                                        <span class="maktab-text">MAKTAB</span>
                                                        <span class="maktab-zone" id="lbl_maktab_c_zone">ZONE 5</span>
                                                    </div>
                                                    <div class="pkg-pricing-cols d-flex flex-grow-1">
                                                        {{-- Sharing --}}
                                                        <div class="pkg-col flex-1 text-center p-2 border-end">
                                                            <div class="pkg-col-title">SHARING</div>
                                                            <div class="pkg-col-pkr" id="disp_c_sharing_pkr">0.00</div>
                                                            <div class="pkg-col-usd" id="disp_c_sharing_usd">$ 0.00</div>
                                                            <div class="pax-stepper mt-2">
                                                                <label class="small text-muted d-block" style="font-size:11px;">Pax in Sharing</label>
                                                                <div class="input-group input-group-sm">
                                                                    <button class="btn btn-outline-secondary btn-step-minus" type="button" data-target="c_sharing_pax">-</button>
                                                                    <input type="number" name="room_breakdown[c_sharing_pax]" id="c_sharing_pax" class="form-control text-center room-pax-input" value="{{ $rb['c_sharing_pax'] ?? ($rb['sharing_pax'] ?? 0) }}" min="0">
                                                                    <button class="btn btn-outline-secondary btn-step-plus" type="button" data-target="c_sharing_pax">+</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        {{-- Quad --}}
                                                        <div class="pkg-col flex-1 text-center p-2 border-end">
                                                            <div class="pkg-col-title">QUAD</div>
                                                            <div class="pkg-col-pkr" id="disp_c_quad_pkr">0.00</div>
                                                            <div class="pkg-col-usd" id="disp_c_quad_usd">$ 0.00</div>
                                                            <div class="pax-stepper mt-2">
                                                                <label class="small text-muted d-block" style="font-size:11px;">Pax in Quad</label>
                                                                <div class="input-group input-group-sm">
                                                                    <button class="btn btn-outline-secondary btn-step-minus" type="button" data-target="c_quad_pax">-</button>
                                                                    <input type="number" name="room_breakdown[c_quad_pax]" id="c_quad_pax" class="form-control text-center room-pax-input" value="{{ $rb['c_quad_pax'] ?? 0 }}" min="0">
                                                                    <button class="btn btn-outline-secondary btn-step-plus" type="button" data-target="c_quad_pax">+</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        {{-- Triple --}}
                                                        <div class="pkg-col flex-1 text-center p-2 border-end">
                                                            <div class="pkg-col-title">TRIPLE</div>
                                                            <div class="pkg-col-pkr" id="disp_c_triple_pkr">0.00</div>
                                                            <div class="pkg-col-usd" id="disp_c_triple_usd">$ 0.00</div>
                                                            <div class="pax-stepper mt-2">
                                                                <label class="small text-muted d-block" style="font-size:11px;">Pax in Triple</label>
                                                                <div class="input-group input-group-sm">
                                                                    <button class="btn btn-outline-secondary btn-step-minus" type="button" data-target="c_triple_pax">-</button>
                                                                    <input type="number" name="room_breakdown[c_triple_pax]" id="c_triple_pax" class="form-control text-center room-pax-input" value="{{ $rb['c_triple_pax'] ?? 0 }}" min="0">
                                                                    <button class="btn btn-outline-secondary btn-step-plus" type="button" data-target="c_triple_pax">+</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        {{-- Double --}}
                                                        <div class="pkg-col flex-1 text-center p-2">
                                                            <div class="pkg-col-title">DOUBLE</div>
                                                            <div class="pkg-col-pkr" id="disp_c_double_pkr">0.00</div>
                                                            <div class="pkg-col-usd" id="disp_c_double_usd">$ 0.00</div>
                                                            <div class="pax-stepper mt-2">
                                                                <label class="small text-muted d-block" style="font-size:11px;">Pax in Double</label>
                                                                <div class="input-group input-group-sm">
                                                                    <button class="btn btn-outline-secondary btn-step-minus" type="button" data-target="c_double_pax">-</button>
                                                                    <input type="number" name="room_breakdown[c_double_pax]" id="c_double_pax" class="form-control text-center room-pax-input" value="{{ $rb['c_double_pax'] ?? 0 }}" min="0">
                                                                    <button class="btn btn-outline-secondary btn-step-plus" type="button" data-target="c_double_pax">+</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Azizia Separate Room Addon Card --}}
                                        <div class="col-12" id="aziziaAddonCard">
                                            <div class="pkg-azizia-card p-3 rounded">
                                                <div class="d-flex flex-wrap align-items-center justify-content-between px-3 py-2 mb-2 rounded" style="background:#f1bf66;">
                                                    <strong class="text-dark fs-14" style="letter-spacing:1px;"><i class="mdi mdi-home-city me-1"></i>AZIZIA SEPARATE ROOM (OPTIONAL ADD-ON)</strong>
                                                    <small class="text-dark fw-bold">Separate Room Supplement</small>
                                                </div>
                                                <div class="row g-2 text-center">
                                                    <div class="col-md-4">
                                                        <div class="p-2 border rounded bg-white">
                                                            <span class="badge bg-warning text-dark px-2 py-1 mb-1">QUAD / SHARING</span>
                                                            <div class="fw-bold fs-16 text-dark" id="disp_az_quad_pkr">0.00 PKR</div>
                                                            <small class="text-muted d-block">Per Person <span id="disp_az_quad_usd">$ 0.00</span></small>
                                                            <div class="input-group input-group-sm mt-2">
                                                                <span class="input-group-text">Pax</span>
                                                                <input type="number" name="room_breakdown[az_quad_pax]" id="az_quad_pax" class="form-control text-center room-pax-input" value="{{ $rb['az_quad_pax'] ?? 0 }}" min="0">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="p-2 border rounded bg-white">
                                                            <span class="badge bg-warning text-dark px-2 py-1 mb-1">TRIPLE</span>
                                                            <div class="fw-bold fs-16 text-dark" id="disp_az_triple_pkr">0.00 PKR</div>
                                                            <small class="text-muted d-block">Per Person <span id="disp_az_triple_usd">$ 0.00</span></small>
                                                            <div class="input-group input-group-sm mt-2">
                                                                <span class="input-group-text">Pax</span>
                                                                <input type="number" name="room_breakdown[az_triple_pax]" id="az_triple_pax" class="form-control text-center room-pax-input" value="{{ $rb['az_triple_pax'] ?? 0 }}" min="0">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="p-2 border rounded bg-white">
                                                            <span class="badge bg-warning text-dark px-2 py-1 mb-1">DOUBLE</span>
                                                            <div class="fw-bold fs-16 text-dark" id="disp_az_double_pkr">0.00 PKR</div>
                                                            <small class="text-muted d-block">Per Person <span id="disp_az_double_usd">$ 0.00</span></small>
                                                            <div class="input-group input-group-sm mt-2">
                                                                <span class="input-group-text">Pax</span>
                                                                <input type="number" name="room_breakdown[az_double_pax]" id="az_double_pax" class="form-control text-center room-pax-input" value="{{ $rb['az_double_pax'] ?? 0 }}" min="0">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Live Calculation Summary Box --}}
                                        <div class="col-12">
                                            <div class="alert alert-warning border-warning p-3 d-flex flex-wrap justify-content-between align-items-center mb-0" style="background:#fff9e6;">
                                                <div>
                                                    <div class="fw-bold text-dark fs-14">
                                                        <i class="mdi mdi-calculator me-1 text-primary"></i>Live Multi-Room Costing Breakdown:
                                                    </div>
                                                    <div id="room_calculation_breakdown_text" class="text-muted mt-1" style="font-size:13px;">
                                                        Enter passenger quantities in Quad, Triple, and/or Double cards above.
                                                    </div>
                                                </div>
                                                <div class="text-end">
                                                    <div class="text-muted small">Total Package Amount:</div>
                                                    <div class="fw-bold fs-18 text-primary" id="room_total_cost_display">PKR 0.00</div>
                                                    <div class="text-muted" style="font-size:11.5px;">Assigned Pax: <strong id="room_total_pax_display">{{ $booking->no_of_pax }}</strong></div>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>

                                {{-- Qurbani Section --}}
                                <div class="col-12">
                                    <div class="card border shadow-none mb-0">
                                        <div class="card-header bg-light py-2">
                                            <h6 class="m-0 fw-bold text-success">
                                                <i class="mdi mdi-sheep me-1"></i>Qurbani Option & Charges
                                            </h6>
                                        </div>
                                        <div class="card-body p-3">
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <label class="form-label fw-bold">Qurbani Option</label>
                                                    <select name="qurbani_option" id="qurbani_option" class="form-select">
                                                        <option value="not_included" {{ old('qurbani_option', $booking->qurbani_option) == 'not_included' ? 'selected' : '' }}>Not Included (Nusuk Masar Direct)</option>
                                                        <option value="included" {{ old('qurbani_option', $booking->qurbani_option) == 'included' ? 'selected' : '' }}>Included in Package</option>
                                                        <option value="separate_request" {{ old('qurbani_option', $booking->qurbani_option) == 'separate_request' ? 'selected' : '' }}>Separate Add-on</option>
                                                    </select>
                                                </div>

                                                <div class="col-md-4">
                                                    <label class="form-label fw-bold">Qurbani Qty (Heads)</label>
                                                    <input type="number" name="qurbani_qty" id="qurbani_qty" class="form-control"
                                                        value="{{ old('qurbani_qty', $booking->qurbani_qty ?? 0) }}" min="0">
                                                </div>

                                                <div class="col-md-4">
                                                    <label class="form-label fw-bold">Qurbani Total Charges (PKR)</label>
                                                    <input type="number" name="qurbani_charges" id="qurbani_charges" class="form-control calc"
                                                        value="{{ old('qurbani_charges', $booking->qurbani_charges ?? 0) }}" min="0" step="0.01" placeholder="0.00">
                                                    <small class="text-muted">This amount will be automatically included in the Costing tab.</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>

                        </div>
                    </div>
                    @else
                        <input type="hidden" name="camp" value="{{ $booking->camp ?? '' }}">
                        <input type="hidden" name="qurbani_option" value="{{ $booking->qurbani_option ?? 'not_included' }}">
                        <input type="hidden" name="qurbani_qty" value="{{ $booking->qurbani_qty ?? 0 }}">
                        <input type="hidden" name="qurbani_charges" value="{{ $booking->qurbani_charges ?? 0 }}">
                    @endif

                    {{-- SECTION 4: Persons --}}
                    <div class="card mb-0 border shadow-sm booking-section-card" id="tab-persons">
                        <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                            <h5 class="card-title m-0 fs-15 fw-bold text-dark">
                                <i class="mdi mdi-account-group text-primary me-2"></i>4. Persons (Pilgrims)
                            </h5>
                            <a href="#top" class="text-muted fs-12 text-decoration-none"><i class="mdi mdi-arrow-up"></i> Top</a>
                        </div>
                        <div class="card-body p-3 p-md-4">
                            <p class="text-muted small mb-3">
                                <i class="mdi mdi-information me-1"></i>
                                Rows are based on No. of Pax. Main passenger can be linked to a client.
                            </p>
                            <div id="personsBookingForNote"
                                class="alert alert-info py-2 px-3 {{ $booking->booking_for == 'company' ? '' : 'd-none' }}"
                                style="font-size:13px;">
                                <i class="mdi mdi-information me-1"></i>
                                Booking is for Company — client dropdown is hidden for main passenger.
                            </div>
                            <div id="personsList">
                                @foreach ($booking->persons as $i => $person)
                                    <div class="person-card" id="person_card_{{ $i }}">
                                        <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                                            <strong class="text-primary" style="font-size:13px;">
                                                <i class="mdi mdi-account me-1"></i><span class="person-title-text">{{ $i === 0 ? ($booking->booking_for === 'company' ? 'Main Passenger' : 'Main Passenger (Client)') : 'Passenger ' . ($i + 1) }}</span>
                                            </strong>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge bg-light text-muted border person-badge">Person #{{ $i + 1 }}</span>
                                                <button type="button" class="btn btn-outline-danger btn-xs py-0 px-2 btn-remove-person" onclick="removePersonCard(this)" title="Remove this person from booking">
                                                    <i class="mdi mdi-delete-outline me-1"></i>Remove
                                                </button>
                                            </div>
                                        </div>
                                        <input type="hidden" name="persons[{{ $i }}][room_number]" value="{{ $person->room_number ?? '' }}">
                                        <input type="hidden" name="persons[{{ $i }}][room_type]" value="{{ $person->room_type ?? '' }}">
                                        <input type="hidden" name="persons[{{ $i }}][hotel_name]" value="{{ $person->hotel_name ?? '' }}">
                                        <input type="hidden" name="persons[{{ $i }}][location]" value="{{ $person->location ?? '' }}">
                                        <input type="hidden" name="persons[{{ $i }}][room_gender]" value="{{ $person->room_gender ?? '' }}">
                                        <div class="row g-2">
                                            @if ($i === 0 && $booking->booking_for !== 'company')
                                                <div class="col-md-12 mb-2">
                                                    <label class="form-label" style="font-size:12px;">Select Client to auto-fill</label>
                                                    <select class="form-select form-select-sm person-client-select"
                                                        data-idx="0" onchange="fillPersonFromClient(this, 0)">
                                                        <option value="">-- Manual Entry --</option>
                                                        @foreach ($clients as $c)
                                                            <option value="{{ $c->id }}"
                                                                data-passport="{{ $c->passport_number }}"
                                                                data-cnic="{{ $c->cnic }}"
                                                                data-phone="{{ $c->phone }}"
                                                                data-surname="{{ $c->surname ?? '' }}"
                                                                data-given-name="{{ $c->given_name ?? $c->name ?? '' }}"
                                                                data-dob="{{ $c->dob ?? '' }}"
                                                                data-passport-exp="{{ $c->passport_expiry_date ?? '' }}"
                                                                {{ $booking->client_id == $c->id ? 'selected' : '' }}>
                                                                {{ $c->name }}{{ $c->company_name ? ' (' . $c->company_name . ')' : '' }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @endif
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Surname / Family Name</label>
                                                <input type="text" name="persons[{{ $i }}][surname]" id="person_surname_{{ $i }}"
                                                    class="form-control form-control-sm" placeholder="e.g. Khan"
                                                    value="{{ $person->surname ?? '' }}" oninput="updatePersonFullName({{ $i }})">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Given Name</label>
                                                <input type="text" name="persons[{{ $i }}][given_name]" id="person_given_name_{{ $i }}"
                                                    class="form-control form-control-sm" placeholder="e.g. Muhammad"
                                                    value="{{ $person->given_name ?? '' }}" oninput="updatePersonFullName({{ $i }})">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Full Name</label>
                                                <input type="text" name="persons[{{ $i }}][full_name]" id="person_name_{{ $i }}"
                                                    class="form-control form-control-sm" placeholder="Muhammad Khan"
                                                    value="{{ $person->full_name }}" oninput="onPersonManualName({{ $i }})">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Husband / Father Name</label>
                                                <input type="text" name="persons[{{ $i }}][father_name]" id="person_father_name_{{ $i }}"
                                                    class="form-control form-control-sm" placeholder="Husband or Father Name"
                                                    value="{{ $person->father_name ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Date of Birth</label>
                                                <input type="date" name="persons[{{ $i }}][dob]" id="person_dob_{{ $i }}"
                                                    class="form-control form-control-sm"
                                                    value="{{ $person->dob ? \Carbon\Carbon::parse($person->dob)->format('Y-m-d') : '' }}" onchange="syncVisas()">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Passport #</label>
                                                <input type="text" name="persons[{{ $i }}][passport_number]" id="person_passport_{{ $i }}"
                                                    class="form-control form-control-sm" placeholder="Passport #"
                                                    value="{{ $person->passport_number }}" oninput="onPersonPassportInput({{ $i }})">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Date of Issue</label>
                                                <input type="date" name="persons[{{ $i }}][date_of_issue]" id="person_passport_doi_{{ $i }}"
                                                    class="form-control form-control-sm"
                                                    value="{{ $person->date_of_issue ? \Carbon\Carbon::parse($person->date_of_issue)->format('Y-m-d') : ($person->passport_issue_date ? \Carbon\Carbon::parse($person->passport_issue_date)->format('Y-m-d') : '') }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Passport Expiry Date</label>
                                                <input type="date" name="persons[{{ $i }}][passport_expiry_date]" id="person_passport_exp_{{ $i }}"
                                                    class="form-control form-control-sm"
                                                    value="{{ $person->passport_expiry_date ? \Carbon\Carbon::parse($person->passport_expiry_date)->format('Y-m-d') : '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">CNIC</label>
                                                <input type="text" name="persons[{{ $i }}][cnic]" id="person_cnic_{{ $i }}"
                                                    class="form-control form-control-sm" placeholder="XXXXX-XXXXXXX-X"
                                                    value="{{ $person->cnic ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Gender</label>
                                                <select name="persons[{{ $i }}][gender]" id="person_gender_{{ $i }}" class="form-select form-select-sm">
                                                    <option value="Male" {{ strtolower($person->gender ?? 'male') === 'male' ? 'selected' : '' }}>Male</option>
                                                    <option value="Female" {{ strtolower($person->gender ?? '') === 'female' ? 'selected' : '' }}>Female</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Hajj ID</label>
                                                <input type="text" name="persons[{{ $i }}][hajj_id]" id="person_hajj_id_{{ $i }}"
                                                    class="form-control form-control-sm" placeholder="e.g. BG001"
                                                    value="{{ $person->hajj_id ?? '' }}">
                                            </div>
                                            <input type="hidden" name="persons[{{ $i }}][hb_number]" id="person_hb_number_{{ $i }}"
                                                class="person-hb-input" value="{{ $bookingHbNumber ?? ($person->hb_number ?? '') }}">
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Phone</label>
                                                <input type="text" name="persons[{{ $i }}][phone]" id="person_phone_{{ $i }}"
                                                    class="form-control form-control-sm" placeholder="+92 300 0000000"
                                                    value="{{ $person->phone ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;"><i class="mdi mdi-camera text-primary me-1"></i>Pilgrim Photo</label>
                                                <div class="d-flex align-items-center gap-2">
                                                    <input type="file" name="persons[{{ $i }}][photo]" id="person_photo_{{ $i }}"
                                                        class="form-control form-control-sm" accept="image/*" onchange="previewPersonPhoto(this, {{ $i }})">
                                                    @if(!empty($person->photo))
                                                        <input type="hidden" name="persons[{{ $i }}][existing_photo]" value="{{ $person->photo }}">
                                                    @endif
                                                    <div id="person_photo_preview_{{ $i }}" class="flex-shrink-0" style="width:34px; height:34px; border-radius:4px; border:1px solid #ced4da; display:flex; align-items:center; justify-content:center; overflow:hidden; background:#f8f9fa;">
                                                        @if(!empty($person->photo))
                                                            <img src="{{ asset($person->photo) }}" style="width:100%; height:100%; object-fit:cover;">
                                                        @else
                                                            <i class="mdi mdi-account text-muted fs-16"></i>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;"><i class="mdi mdi-ticket-confirmation-outline text-info me-1"></i>Ticket Option</label>
                                                <select name="persons[{{ $i }}][ticket_status]" id="person_ticket_status_{{ $i }}" class="form-select form-select-sm">
                                                    <option value="on_ticket" {{ ($person->ticket_status ?? 'on_ticket') === 'on_ticket' ? 'selected' : '' }}>On Ticket (With Ticket)</option>
                                                    <option value="without_ticket" {{ ($person->ticket_status ?? '') === 'without_ticket' ? 'selected' : '' }}>Without Ticket</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;"><i class="mdi mdi-file-document-outline text-info me-1"></i>Passport Upload</label>
                                                <div class="d-flex align-items-center gap-1">
                                                    <input type="file" name="persons[{{ $i }}][passport_image]" id="person_passport_image_{{ $i }}" class="form-control form-control-sm" accept="image/*,.pdf">
                                                    @if(!empty($person->passport_image))
                                                        <input type="hidden" name="persons[{{ $i }}][existing_passport_image]" value="{{ $person->passport_image }}">
                                                        <a href="{{ asset($person->passport_image) }}" target="_blank" class="btn btn-sm btn-outline-info flex-shrink-0 py-1 px-2" title="View Uploaded Passport">
                                                            <i class="mdi mdi-file-eye"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;"><i class="mdi mdi-hospital-box-outline text-warning me-1"></i>Medical Report</label>
                                                <div class="d-flex align-items-center gap-1">
                                                    <input type="file" name="persons[{{ $i }}][medical_document]" id="person_medical_document_{{ $i }}" class="form-control form-control-sm" accept="image/*,.pdf">
                                                    @if(!empty($person->medical_document))
                                                        <input type="hidden" name="persons[{{ $i }}][existing_medical_document]" value="{{ $person->medical_document }}">
                                                        <a href="{{ asset($person->medical_document) }}" target="_blank" class="btn btn-sm btn-outline-warning text-dark flex-shrink-0 py-1 px-2" title="View Medical Report">
                                                            <i class="mdi mdi-file-eye"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;"><i class="mdi mdi-card-account-details-outline text-purple me-1"></i>ID (CNIC) Upload</label>
                                                <div class="d-flex align-items-center gap-1">
                                                    <input type="file" name="persons[{{ $i }}][id_document]" id="person_id_document_{{ $i }}" class="form-control form-control-sm" accept="image/*,.pdf">
                                                    @if(!empty($person->id_document))
                                                        <input type="hidden" name="persons[{{ $i }}][existing_id_document]" value="{{ $person->id_document }}">
                                                        <a href="{{ asset($person->id_document) }}" target="_blank" class="btn btn-sm btn-outline-secondary flex-shrink-0 py-1 px-2" style="color:#8b5cf6;" title="View ID Document">
                                                            <i class="mdi mdi-file-eye"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;"><i class="mdi mdi-lock-outline text-danger me-1"></i>Portal / Nusuk Password</label>
                                                <input type="text" name="persons[{{ $i }}][portal_password]" id="person_portal_password_{{ $i }}" class="form-control form-control-sm font-monospace" placeholder="Password..." value="{{ old("persons.{$i}.portal_password", $person->portal_password) }}">
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-2 mb-3">
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btnAddPerson">
                                    <i class="mdi mdi-account-plus me-1"></i>+ Add Passenger
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- SECTION 5: Flight --}}
                    <div class="card mb-0 border shadow-sm booking-section-card" id="tab-flight">
                        <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                            <h5 class="card-title m-0 fs-15 fw-bold text-dark">
                                <i class="mdi mdi-airplane text-primary me-2"></i>5. Flight Itinerary
                            </h5>
                            <a href="#top" class="text-muted fs-12 text-decoration-none"><i class="mdi mdi-arrow-up"></i> Top</a>
                        </div>
                        <div class="card-body p-3 p-md-4">

                            {{-- DEPARTURE --}}
                            <div class="row g-3 mb-4">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                        <h6 class="text-primary mb-0 fw-bold">
                                            <i class="mdi mdi-airplane-takeoff me-1"></i> Departure Flight Information
                                        </h6>
                                        <span class="badge bg-light text-muted border">Departure Sector</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Date of Departure</label>
                                    <input type="date" name="departure_date" id="departure_date" class="form-control"
                                        value="{{ old('departure_date', $booking->departure_date) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Departure Flight #</label>
                                    <input type="text" name="departure_flight" id="departure_flight" class="form-control"
                                        value="{{ old('departure_flight', $booking->departure_flight) }}"
                                        placeholder="e.g. SV-701 or PK-741">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Time of Departure</label>
                                    <input type="time" name="departure_time" id="departure_time" class="form-control"
                                        value="{{ old('departure_time', $booking->departure_time) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Departure Airline</label>
                                    <select name="departure_airline" id="departure_airline" class="form-select">
                                        <option value="">-- Select Airline --</option>
                                        @if(isset($airlines) && $airlines->count())
                                            @foreach($airlines as $al)
                                                <option value="{{ $al->name }}"
                                                    {{ old('departure_airline', $booking->departure_airline) == $al->name ? 'selected' : '' }}>
                                                    {{ $al->name }} ({{ $al->code ?? $al->iata_code ?? 'AIR' }})
                                                </option>
                                            @endforeach
                                        @else
                                            @foreach (['Saudi Arabian Airlines (Saudia)', 'Pakistan International Airlines (PIA)', 'Flynas', 'Air Arabia', 'Emirates', 'Qatar Airways', 'FlyDubai', 'Other'] as $air)
                                                <option value="{{ $air }}"
                                                    {{ old('departure_airline', $booking->departure_airline) == $air ? 'selected' : '' }}>
                                                    {{ $air }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Departure PNR / Ticket #</label>
                                    <input type="text" name="departure_pnr" id="departure_pnr" class="form-control"
                                        value="{{ old('departure_pnr', $booking->departure_pnr) }}" placeholder="e.g. ABC123">
                                </div>
                            </div>

                            {{-- ARRIVAL --}}
                            <div class="row g-3 mb-4">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                        <h6 class="text-primary mb-0 fw-bold">
                                            <i class="mdi mdi-airplane-landing me-1"></i> Return / Arrival Flight Information
                                        </h6>
                                        <span class="badge bg-light text-muted border">Arrival Sector</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Date of Return / Arrival</label>
                                    <input type="date" name="arrival_date" id="arrival_date" class="form-control"
                                        value="{{ old('arrival_date', $booking->arrival_date) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Arrival Flight #</label>
                                    <input type="text" name="arrival_flight" id="arrival_flight" class="form-control"
                                        value="{{ old('arrival_flight', $booking->arrival_flight) }}"
                                        placeholder="e.g. SV-702 or PK-742">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Time of Arrival</label>
                                    <input type="time" name="arrival_time" id="arrival_time" class="form-control"
                                        value="{{ old('arrival_time', $booking->arrival_time) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Arrival Airline</label>
                                    <select name="arrival_airline" id="arrival_airline" class="form-select">
                                        <option value="">-- Select Airline --</option>
                                        @if(isset($airlines) && $airlines->count())
                                            @foreach($airlines as $al)
                                                <option value="{{ $al->name }}"
                                                    {{ old('arrival_airline', $booking->arrival_airline) == $al->name ? 'selected' : '' }}>
                                                    {{ $al->name }} ({{ $al->code ?? $al->iata_code ?? 'AIR' }})
                                                </option>
                                            @endforeach
                                        @else
                                            @foreach (['Saudi Arabian Airlines (Saudia)', 'Pakistan International Airlines (PIA)', 'Flynas', 'Air Arabia', 'Emirates', 'Qatar Airways', 'FlyDubai', 'Other'] as $air)
                                                <option value="{{ $air }}"
                                                    {{ old('arrival_airline', $booking->arrival_airline) == $air ? 'selected' : '' }}>
                                                    {{ $air }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Arrival PNR / Ticket #</label>
                                    <input type="text" name="arrival_pnr" id="arrival_pnr" class="form-control"
                                        value="{{ old('arrival_pnr', $booking->arrival_pnr) }}" placeholder="e.g. XYZ456">
                                </div>
                            </div>

                            {{-- CONNECTING / ADDITIONAL FLIGHT SECTORS --}}
                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                                    <h6 class="text-primary mb-0 fw-bold">
                                        <i class="mdi mdi-airplane-plus me-1"></i> Connecting / Additional Flight Sectors
                                        <small class="text-muted fw-normal ms-2">(Optional — e.g. transit, layover, domestic legs)</small>
                                    </h6>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="addFlightSectorBtn"
                                        onclick="addFlightSector()">
                                        <i class="mdi mdi-plus me-1"></i> Add Connecting Flight
                                    </button>
                                </div>
                                <div id="flightSectorsList"></div>
                            </div>

                            {{-- PASSENGER TICKETS --}}
                            <h6 class="text-muted border-bottom pb-2 mb-3">
                                <i class="mdi mdi-ticket-account me-1"></i> Passenger Tickets (Per Pax)
                                <small class="text-info ms-2">(Auto-generated from No. of Pax)</small>
                            </h6>
                            <div id="flightPersonsList"></div>
                        </div>
                    </div>

                    {{-- SECTION 6: Hotel --}}
                    <div class="card mb-0 border shadow-sm booking-section-card" id="tab-hotel">
                        <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                            <h5 class="card-title m-0 fs-15 fw-bold text-dark">
                                <i class="mdi mdi-hotel text-primary me-2"></i>6. Hotel Allocations & Room Sharing
                            </h5>
                            <a href="#top" class="text-muted fs-12 text-decoration-none"><i class="mdi mdi-arrow-up"></i> Top</a>
                        </div>
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h5 class="fs-16 fw-bold text-dark m-0">🏨 Hotel & Accommodation Schedule</h5>
                                    <small class="text-muted">Auto-loaded from selected package stay segments (Makkah, Azizia, Mina/Arafat, Madinah)</small>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="addHotel">
                                    <i class="mdi mdi-plus"></i> Add Additional Hotel
                                </button>
                            </div>

                            <div id="hotelsList">
                                @forelse ($booking->hotels as $hotel)
                                    <div class="hotel-block border rounded p-3 mb-3 bg-light-subtle">
                                        <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                                            <h6 class="text-primary mb-0 fw-bold">
                                                <i class="mdi mdi-hotel me-1"></i>
                                                {{ $hotel->location === 'makkah' ? 'Makkah Hotel' : ($hotel->location === 'madinah' ? 'Madinah Hotel' : ($hotel->location === 'azizia' ? 'Azizia Hotel' : ($hotel->location === 'mina' ? 'Hajj Mina / Arafat Stay' : 'Hotel / Stay'))) }}
                                            </h6>
                                            <button type="button" class="btn btn-outline-danger btn-sm remove-hotel py-0 px-2" style="font-size:12px;">× Remove</button>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Location / Place</label>
                                                <select name="hotels[{{ $loop->index }}][location]" class="form-select form-select-sm hotel-loc-select">
                                                    <option value="makkah" {{ $hotel->location === 'makkah' ? 'selected' : '' }}>Makkah</option>
                                                    <option value="azizia" {{ $hotel->location === 'azizia' ? 'selected' : '' }}>Azizia</option>
                                                    <option value="mina" {{ $hotel->location === 'mina' ? 'selected' : '' }}>Hajj Days (Mina / Arafat)</option>
                                                    <option value="madinah" {{ $hotel->location === 'madinah' ? 'selected' : '' }}>Madinah</option>
                                                    <option value="other" {{ $hotel->location === 'other' ? 'selected' : '' }}>Other</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Hotel / Building Name</label>
                                                <select class="form-select form-select-sm hotel-crud-select mb-1">
                                                    <option value="">-- Select from Hotel CRUD --</option>
                                                    @foreach ($hotels as $h)
                                                        @php
                                                            $hPlace = strtolower($h->place ?? '');
                                                            $match = false;
                                                            if ($hotel->location === 'makkah' && (str_contains($hPlace, 'makkah') || str_contains($hPlace, 'mecca'))) $match = true;
                                                            elseif ($hotel->location === 'madinah' && (str_contains($hPlace, 'madinah') || str_contains($hPlace, 'medina'))) $match = true;
                                                            elseif ($hotel->location === 'azizia' && str_contains($hPlace, 'azizia')) $match = true;
                                                            elseif ($hotel->location === 'mina' && (str_contains($hPlace, 'mina') || str_contains($hPlace, 'arafat') || str_contains($hPlace, 'hajj'))) $match = true;
                                                            elseif ($hotel->location === 'other' || empty($hotel->location)) $match = true;
                                                        @endphp
                                                        <option value="{{ $h->name }}" data-place="{{ $hPlace }}" {{ strtolower($hotel->hotel_name ?? '') === strtolower($h->name) ? 'selected' : '' }} {!! $match ? '' : 'style="display:none;"' !!}>
                                                            {{ $h->name }} ({{ $h->place ?? 'Hotel' }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="hotels[{{ $loop->index }}][hotel_name]"
                                                    class="form-control form-control-sm hotel-name-input" value="{{ $hotel->hotel_name }}" placeholder="Hotel name">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Nights</label>
                                                <input type="number" name="hotels[{{ $loop->index }}][no_of_nights]"
                                                    class="form-control form-control-sm" value="{{ $hotel->no_of_nights ?: 1 }}" min="1">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Allotment Basis</label>
                                                <select name="hotels[{{ $loop->index }}][allotment_basis]" class="form-select form-select-sm">
                                                    <option value="room" {{ ($hotel->allotment_basis ?? 'room') === 'room' ? 'selected' : '' }}>Room Basis</option>
                                                    <option value="bed" {{ ($hotel->allotment_basis ?? '') === 'bed' ? 'selected' : '' }}>Bed Basis</option>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Room / Bed Type</label>
                                                <select name="hotels[{{ $loop->index }}][room_type]" class="form-select form-select-sm">
                                                    @if(isset($roomTypes) && $roomTypes->count())
                                                        @foreach($roomTypes as $rt)
                                                            @php
                                                                $rtCode = $rt->code ?? strtolower($rt->name);
                                                                $isMatch = (strtolower($hotel->room_type ?? '') === strtolower($rt->name) || strtolower($hotel->room_type ?? '') === strtolower($rtCode));
                                                            @endphp
                                                            <option value="{{ $rtCode }}" {{ $isMatch ? 'selected' : '' }}>
                                                                {{ $rt->name }}
                                                            </option>
                                                        @endforeach
                                                    @else
                                                        @foreach (['quad' => 'Quad', 'triple' => 'Triple', 'double' => 'Double', 'single' => 'Single', 'bed' => 'Bed', 'suite' => 'Suite'] as $rt => $rtl)
                                                            <option value="{{ $rt }}" {{ $hotel->room_type == $rt ? 'selected' : '' }}>
                                                                {{ $rtl }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Meal Plan</label>
                                                <select name="hotels[{{ $loop->index }}][meal_plan]" class="form-select form-select-sm">
                                                    <option value="">-- Select Meal Plan --</option>
                                                    @if(isset($mealPlans) && $mealPlans->count())
                                                        @foreach($mealPlans as $mp)
                                                            <option value="{{ $mp->name }}" {{ ($hotel->meal_plan ?? '') === $mp->name ? 'selected' : '' }}>
                                                                {{ $mp->name }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                    @if(!empty($hotel->meal_plan) && !($mealPlans ?? collect())->contains('name', $hotel->meal_plan))
                                                        <option value="{{ $hotel->meal_plan }}" selected>{{ $hotel->meal_plan }}</option>
                                                    @endif
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Room Number</label>
                                                <input type="text" name="hotels[{{ $loop->index }}][room_number]"
                                                    class="form-control form-control-sm hotel-room-number-input" value="{{ $hotel->room_number ?? '' }}" placeholder="e.g. 101, 204">
                                                <div class="room-capacity-feedback mt-1 small"></div>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Room Gender</label>
                                                <select name="hotels[{{ $loop->index }}][gender]" class="form-select form-select-sm">
                                                    <option value="Any" {{ ($hotel->gender ?? 'Any') === 'Any' ? 'selected' : '' }}>Any / Mixed</option>
                                                    <option value="Male" {{ ($hotel->gender ?? '') === 'Male' ? 'selected' : '' }}>Male Room (Men)</option>
                                                    <option value="Female" {{ ($hotel->gender ?? '') === 'Female' ? 'selected' : '' }}>Female Room (Women)</option>
                                                    <option value="Family" {{ ($hotel->gender ?? '') === 'Family' ? 'selected' : '' }}>Family / Couple</option>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold" style="font-size:12px;">No. of Rooms / Beds</label>
                                                <input type="number" name="hotels[{{ $loop->index }}][no_of_rooms]"
                                                    class="form-control form-control-sm" value="{{ $hotel->no_of_rooms ?: 1 }}" min="1">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Check In (Gregorian & Hijri)</label>
                                                <input type="text" name="hotels[{{ $loop->index }}][hijri_check_in]"
                                                    class="form-control form-control-sm mb-1 text-primary fw-semibold" placeholder="Hijri e.g. 22-ZILQAIDA"
                                                    value="{{ $hotel->hijri_check_in ?? '' }}">
                                                <input type="date" name="hotels[{{ $loop->index }}][check_in]"
                                                    class="form-control form-control-sm" value="{{ $hotel->check_in ? date('Y-m-d', strtotime($hotel->check_in)) : '' }}">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Check Out (Gregorian & Hijri)</label>
                                                <input type="text" name="hotels[{{ $loop->index }}][hijri_check_out]"
                                                    class="form-control form-control-sm mb-1 text-primary fw-semibold" placeholder="Hijri e.g. 01-ZILHAJJ"
                                                    value="{{ $hotel->hijri_check_out ?? '' }}">
                                                <input type="date" name="hotels[{{ $loop->index }}][check_out]"
                                                    class="form-control form-control-sm" value="{{ $hotel->check_out ? date('Y-m-d', strtotime($hotel->check_out)) : '' }}">
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    @if ($booking->package && $booking->package->accommodations && $booking->package->accommodations->isNotEmpty())
                                        @foreach ($booking->package->accommodations as $pkgIdx => $pkgAcc)
                                            @php
                                                $accCheckIn = $pkgAcc->check_in ? date('Y-m-d', strtotime($pkgAcc->check_in)) : '';
                                                $accCheckOut = $pkgAcc->check_out ? date('Y-m-d', strtotime($pkgAcc->check_out)) : '';
                                                $accNights = 1;
                                                if ($accCheckIn && $accCheckOut) {
                                                    $accNights = max(1, (int) round((strtotime($accCheckOut) - strtotime($accCheckIn)) / 86400));
                                                }
                                                $accHotel = $pkgAcc->package_a_hotel ?: ($pkgAcc->hotel ?: '');
                                                $accPlace = strtolower($pkgAcc->place ?? '');
                                                $accLoc = 'other';
                                                if (str_contains($accPlace, 'makkah') || str_contains($accPlace, 'mecca') || str_contains(strtolower($accHotel), 'makkah')) $accLoc = 'makkah';
                                                elseif (str_contains($accPlace, 'madinah') || str_contains($accPlace, 'medina') || str_contains(strtolower($accHotel), 'madinah')) $accLoc = 'madinah';
                                                elseif (str_contains($accPlace, 'azizia') || str_contains(strtolower($accHotel), 'azizia')) $accLoc = 'azizia';
                                                elseif (str_contains($accPlace, 'mina') || str_contains($accPlace, 'arafat')) $accLoc = 'mina';
                                                $accMeal = $pkgAcc->package_a_food_package ?: ($pkgAcc->food_package ?: '');
                                                $accHijriIn = $pkgAcc->note ?: '';
                                                $accHijriOut = $pkgAcc->sharing ?: '';
                                            @endphp
                                            <div class="hotel-block border rounded p-3 mb-3 bg-light-subtle">
                                                <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                                                    <h6 class="text-primary mb-0 fw-bold">
                                                        <i class="mdi mdi-hotel me-1"></i>
                                                        {{ $accLoc === 'makkah' ? 'Makkah Hotel' : ($accLoc === 'madinah' ? 'Madinah Hotel' : ($accLoc === 'azizia' ? 'Azizia Hotel' : ($accLoc === 'mina' ? 'Hajj Mina / Arafat Stay' : 'Hotel / Stay'))) }}
                                                    </h6>
                                                    <button type="button" class="btn btn-outline-danger btn-sm remove-hotel py-0 px-2" style="font-size:12px;">× Remove</button>
                                                </div>
                                                <div class="row g-3">
                                                    <div class="col-md-2">
                                                        <label class="form-label fw-semibold" style="font-size:12px;">Location / Place</label>
                                                        <select name="hotels[{{ $pkgIdx }}][location]" class="form-select form-select-sm hotel-loc-select">
                                                            <option value="makkah" {{ $accLoc === 'makkah' ? 'selected' : '' }}>Makkah</option>
                                                            <option value="azizia" {{ $accLoc === 'azizia' ? 'selected' : '' }}>Azizia</option>
                                                            <option value="mina" {{ $accLoc === 'mina' ? 'selected' : '' }}>Hajj Days (Mina / Arafat)</option>
                                                            <option value="madinah" {{ $accLoc === 'madinah' ? 'selected' : '' }}>Madinah</option>
                                                            <option value="other" {{ $accLoc === 'other' ? 'selected' : '' }}>Other</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label fw-semibold" style="font-size:12px;">Hotel / Building Name</label>
                                                        <select class="form-select form-select-sm hotel-crud-select mb-1">
                                                            <option value="">-- Select from Hotel CRUD --</option>
                                                            @foreach ($hotels as $h)
                                                                @php
                                                                    $hPlace = strtolower($h->place ?? '');
                                                                    $match = false;
                                                                    if ($accLoc === 'makkah' && (str_contains($hPlace, 'makkah') || str_contains($hPlace, 'mecca'))) $match = true;
                                                                    elseif ($accLoc === 'madinah' && (str_contains($hPlace, 'madinah') || str_contains($hPlace, 'medina'))) $match = true;
                                                                    elseif ($accLoc === 'azizia' && str_contains($hPlace, 'azizia')) $match = true;
                                                                    elseif ($accLoc === 'mina' && (str_contains($hPlace, 'mina') || str_contains($hPlace, 'arafat') || str_contains($hPlace, 'hajj'))) $match = true;
                                                                    elseif ($accLoc === 'other' || empty($accLoc)) $match = true;
                                                                    $isHotelSel = (strtolower($accHotel) === strtolower($h->name) || str_contains(strtolower($h->name), strtolower($accHotel)) || str_contains(strtolower($accHotel), strtolower($h->name)));
                                                                @endphp
                                                                <option value="{{ $h->name }}" data-place="{{ $hPlace }}" {{ $isHotelSel ? 'selected' : '' }} {!! $match ? '' : 'style="display:none;"' !!}>
                                                                    {{ $h->name }} ({{ $h->place ?? 'Hotel' }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        <input type="text" name="hotels[{{ $pkgIdx }}][hotel_name]"
                                                            class="form-control form-control-sm hotel-name-input" value="{{ $accHotel }}" placeholder="Hotel name">
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label fw-semibold" style="font-size:12px;">Nights</label>
                                                        <input type="number" name="hotels[{{ $pkgIdx }}][no_of_nights]"
                                                            class="form-control form-control-sm" value="{{ $accNights }}" min="1">
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label fw-semibold" style="font-size:12px;">Allotment Basis</label>
                                                        <select name="hotels[{{ $pkgIdx }}][allotment_basis]" class="form-select form-select-sm">
                                                            <option value="room" selected>Room Basis</option>
                                                            <option value="bed">Bed Basis</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label fw-semibold" style="font-size:12px;">Room / Bed Type</label>
                                                        <select name="hotels[{{ $pkgIdx }}][room_type]" class="form-select form-select-sm">
                                                            @if(isset($roomTypes) && $roomTypes->count())
                                                                @foreach($roomTypes as $rt)
                                                                    <option value="{{ $rt->code ?? strtolower($rt->name) }}" {{ strtolower($rt->name) == 'quad' ? 'selected' : '' }}>
                                                                        {{ $rt->name }}
                                                                    </option>
                                                                @endforeach
                                                            @else
                                                                <option value="quad">Quad</option>
                                                                <option value="triple">Triple</option>
                                                                <option value="double">Double</option>
                                                                <option value="single">Single</option>
                                                            @endif
                                                        </select>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label fw-semibold" style="font-size:12px;">Meal Plan</label>
                                                        <select name="hotels[{{ $pkgIdx }}][meal_plan]" class="form-select form-select-sm">
                                                            <option value="">-- Select Meal Plan --</option>
                                                            @if(isset($mealPlans) && $mealPlans->count())
                                                                @foreach($mealPlans as $mp)
                                                                    <option value="{{ $mp->name }}" {{ strtolower($accMeal) === strtolower($mp->name) ? 'selected' : '' }}>{{ $mp->name }}</option>
                                                                @endforeach
                                                            @endif
                                                            @if($accMeal && !(isset($mealPlans) && $mealPlans->contains('name', $accMeal)))
                                                                <option value="{{ $accMeal }}" selected>{{ $accMeal }}</option>
                                                            @endif
                                                        </select>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label fw-semibold" style="font-size:12px;">Room Number</label>
                                                        <input type="text" name="hotels[{{ $pkgIdx }}][room_number]" class="form-control form-control-sm hotel-room-number-input" placeholder="e.g. 101, 204">
                                                        <div class="room-capacity-feedback mt-1 small"></div>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label fw-semibold" style="font-size:12px;">Room Gender</label>
                                                        <select name="hotels[{{ $pkgIdx }}][gender]" class="form-select form-select-sm">
                                                            <option value="Any">Any / Mixed</option>
                                                            <option value="Male">Male Room (Men)</option>
                                                            <option value="Female">Female Room (Women)</option>
                                                            <option value="Family">Family / Couple</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label fw-semibold" style="font-size:12px;">No. of Rooms / Beds</label>
                                                        <input type="number" name="hotels[{{ $pkgIdx }}][no_of_rooms]" class="form-control form-control-sm" value="1" min="1">
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label fw-semibold" style="font-size:12px;">Check In (Gregorian & Hijri)</label>
                                                        <input type="text" name="hotels[{{ $pkgIdx }}][hijri_check_in]" class="form-control form-control-sm mb-1 text-primary fw-semibold" placeholder="Hijri e.g. 22-ZILQAIDA" value="{{ $accHijriIn }}">
                                                        <input type="date" name="hotels[{{ $pkgIdx }}][check_in]" class="form-control form-control-sm" value="{{ $accCheckIn }}">
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label fw-semibold" style="font-size:12px;">Check Out (Gregorian & Hijri)</label>
                                                        <input type="text" name="hotels[{{ $pkgIdx }}][hijri_check_out]" class="form-control form-control-sm mb-1 text-primary fw-semibold" placeholder="Hijri e.g. 01-ZILHAJJ" value="{{ $accHijriOut }}">
                                                        <input type="date" name="hotels[{{ $pkgIdx }}][check_out]" class="form-control form-control-sm" value="{{ $accCheckOut }}">
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <div class="hotel-block border rounded p-3 mb-3 bg-light-subtle">
                                            <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                                                <h6 class="text-primary mb-0 fw-bold"><i class="mdi mdi-hotel me-1"></i>Hotel Stay</h6>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-md-2">
                                                    <label class="form-label fw-semibold" style="font-size:12px;">Location / Place</label>
                                                    <select name="hotels[0][location]" class="form-select form-select-sm hotel-loc-select">
                                                        <option value="makkah">Makkah</option>
                                                        <option value="azizia">Azizia</option>
                                                        <option value="mina">Hajj Days (Mina / Arafat)</option>
                                                        <option value="madinah">Madinah</option>
                                                        <option value="other">Other</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-semibold" style="font-size:12px;">Hotel / Building Name</label>
                                                    <select class="form-select form-select-sm hotel-crud-select mb-1">
                                                        <option value="">-- Select from Hotel CRUD --</option>
                                                        @foreach ($hotels as $h)
                                                            <option value="{{ $h->name }}" data-place="{{ strtolower($h->place ?? '') }}">
                                                                {{ $h->name }} ({{ $h->place ?? 'Hotel' }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <input type="text" name="hotels[0][hotel_name]" class="form-control form-control-sm hotel-name-input" placeholder="Hotel name">
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label fw-semibold" style="font-size:12px;">Nights</label>
                                                    <input type="number" name="hotels[0][no_of_nights]" class="form-control form-control-sm" value="1" min="1">
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label fw-semibold" style="font-size:12px;">Allotment Basis</label>
                                                    <select name="hotels[0][allotment_basis]" class="form-select form-select-sm">
                                                        <option value="room" selected>Room Basis</option>
                                                        <option value="bed">Bed Basis</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label fw-semibold" style="font-size:12px;">Room / Bed Type</label>
                                                    <select name="hotels[0][room_type]" class="form-select form-select-sm">
                                                        @if(isset($roomTypes) && $roomTypes->count())
                                                            @foreach($roomTypes as $rt)
                                                                <option value="{{ $rt->code ?? strtolower($rt->name) }}" {{ strtolower($rt->name) == 'quad' ? 'selected' : '' }}>
                                                                    {{ $rt->name }}
                                                                </option>
                                                            @endforeach
                                                        @else
                                                            <option value="quad">Quad</option>
                                                            <option value="triple">Triple</option>
                                                            <option value="double">Double</option>
                                                            <option value="single">Single</option>
                                                        @endif
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label fw-semibold" style="font-size:12px;">Meal Plan</label>
                                                    <select name="hotels[0][meal_plan]" class="form-select form-select-sm">
                                                        <option value="">-- Select Meal Plan --</option>
                                                        @if(isset($mealPlans) && $mealPlans->count())
                                                            @foreach($mealPlans as $mp)
                                                                <option value="{{ $mp->name }}">{{ $mp->name }}</option>
                                                            @endforeach
                                                        @endif
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label fw-semibold" style="font-size:12px;">Room Number</label>
                                                    <input type="text" name="hotels[0][room_number]" class="form-control form-control-sm hotel-room-number-input" placeholder="e.g. 101, 204">
                                                    <div class="room-capacity-feedback mt-1 small"></div>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label fw-semibold" style="font-size:12px;">Room Gender</label>
                                                    <select name="hotels[0][gender]" class="form-select form-select-sm">
                                                        <option value="Any">Any / Mixed</option>
                                                        <option value="Male">Male Room (Men)</option>
                                                        <option value="Female">Female Room (Women)</option>
                                                        <option value="Family">Family / Couple</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label fw-semibold" style="font-size:12px;">No. of Rooms / Beds</label>
                                                    <input type="number" name="hotels[0][no_of_rooms]" class="form-control form-control-sm" value="1" min="1">
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label fw-semibold" style="font-size:12px;">Check In (Gregorian & Hijri)</label>
                                                    <input type="text" name="hotels[0][hijri_check_in]" class="form-control form-control-sm mb-1 text-primary fw-semibold" placeholder="Hijri e.g. 22-ZILQAIDA">
                                                    <input type="date" name="hotels[0][check_in]" class="form-control form-control-sm">
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label fw-semibold" style="font-size:12px;">Check Out (Gregorian & Hijri)</label>
                                                    <input type="text" name="hotels[0][hijri_check_out]" class="form-control form-control-sm mb-1 text-primary fw-semibold" placeholder="Hijri e.g. 01-ZILHAJJ">
                                                    <input type="date" name="hotels[0][check_out]" class="form-control form-control-sm">
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                @endforelse
                            </div>

                        </div>
                    </div>

                    {{-- SECTION 7: Transport --}}
                    <div class="card mb-0 border shadow-sm booking-section-card" id="tab-transport">
                        <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                            <h5 class="card-title m-0 fs-15 fw-bold text-dark">
                                <i class="mdi mdi-bus text-primary me-2"></i>7. Transportation & Route Schedule
                            </h5>
                            <a href="#top" class="text-muted fs-12 text-decoration-none"><i class="mdi mdi-arrow-up"></i> Top</a>
                        </div>
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h5 class="fs-16 fw-bold text-dark m-0">🚌 Transportation & Route Schedule</h5>
                                    <small class="text-muted">Auto-loaded from selected package transportation sectors</small>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="addRoute">
                                    <i class="mdi mdi-plus"></i> Add Route Segment
                                </button>
                            </div>

                            <div id="routesList">
                                @forelse($booking->transports as $i => $t)
                                    <div class="route-block border rounded p-3 mb-2 bg-light-subtle">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="text-primary fw-semibold small">
                                                <i class="mdi mdi-bus me-1"></i>Route Segment #{{ $loop->iteration }}
                                            </span>
                                            @if ($loop->index > 0)
                                                <button type="button" class="btn btn-outline-danger btn-sm remove-route py-0 px-2" style="font-size:12px;">×</button>
                                            @endif
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-5">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Route (Travel Sector)</label>
                                                <select name="transports[{{ $i }}][route]" class="form-select form-select-sm route-select" data-placeholder="-- Select Route or Type Custom --">
                                                    <option value="">-- Select Route --</option>
                                                    @php $currentRouteMatched = false; @endphp
                                                    @if(isset($routes) && $routes->count())
                                                        <optgroup label="Routes (Route CRUD)">
                                                            @foreach($routes as $r)
                                                                @php
                                                                    $rVal = $r->formatted_route ?: ($r->start_place . ' TO ' . $r->end_place);
                                                                    $isSel = strcasecmp($t->route, $rVal) === 0;
                                                                    if ($isSel) $currentRouteMatched = true;
                                                                @endphp
                                                                <option value="{{ $rVal }}" {{ $isSel ? 'selected' : '' }}>
                                                                    {{ $rVal }}
                                                                </option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endif
                                                    @if(isset($travelRoutes) && $travelRoutes->count())
                                                        <optgroup label="Travel Routes (Itineraries)">
                                                            @foreach($travelRoutes as $tr)
                                                                @php
                                                                    $isSel = strcasecmp($t->route, $tr->name) === 0;
                                                                    if ($isSel) $currentRouteMatched = true;
                                                                @endphp
                                                                <option value="{{ $tr->name }}" {{ $isSel ? 'selected' : '' }}>
                                                                    {{ $tr->name }}
                                                                </option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endif
                                                    @if(!empty($t->route) && !$currentRouteMatched)
                                                        <option value="{{ $t->route }}" selected>{{ $t->route }}</option>
                                                    @endif
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Transport Type (Vehicle)</label>
                                                <select name="transports[{{ $i }}][transport_type]" class="form-select form-select-sm">
                                                    <option value="">-- Select Vehicle / Transport --</option>
                                                    @php $currentVehMatched = false; @endphp
                                                    @if(isset($vehicles) && $vehicles->count())
                                                        @foreach($vehicles as $veh)
                                                            @php
                                                                $vehLabel = trim(($veh->vehicle_type ?: 'Vehicle') . ($veh->brand_name ? ' - ' . $veh->brand_name : '') . ($veh->plate_number ? ' (' . $veh->plate_number . ')' : ''));
                                                                $vehVal = $veh->vehicle_type ?: $vehLabel;
                                                                $isSel = strcasecmp($t->transport_type, $vehVal) === 0 || strcasecmp($t->transport_type, $vehLabel) === 0;
                                                                if ($isSel) $currentVehMatched = true;
                                                            @endphp
                                                            <option value="{{ $vehVal }}" {{ $isSel ? 'selected' : '' }}>
                                                                {{ $vehLabel }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                    @if(!empty($t->transport_type) && !$currentVehMatched)
                                                        <option value="{{ $t->transport_type }}" selected>{{ $t->transport_type }}</option>
                                                    @endif
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Notes</label>
                                                <input type="text" name="transports[{{ $i }}][notes]"
                                                    class="form-control form-control-sm" value="{{ $t->notes }}">
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="route-block border rounded p-3 mb-2 bg-light-subtle">
                                        <div class="row g-3">
                                            <div class="col-md-5">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Route (Travel Sector)</label>
                                                <select name="transports[0][route]" class="form-select form-select-sm route-select" data-placeholder="-- Select Route or Type Custom --">
                                                    <option value="">-- Select Route --</option>
                                                    @if(isset($routes) && $routes->count())
                                                        <optgroup label="Routes (Route Management)">
                                                            @foreach($routes as $r)
                                                                @php $rVal = $r->formatted_route ?: ($r->start_place . ' TO ' . $r->end_place); @endphp
                                                                <option value="{{ $rVal }}">{{ $rVal }}</option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endif
                                                    @if(isset($travelRoutes) && $travelRoutes->count())
                                                        <optgroup label="Travel Routes (Itineraries)">
                                                            @foreach($travelRoutes as $tr)
                                                                <option value="{{ $tr->name }}">{{ $tr->name }}</option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endif
                                                    @if((!isset($routes) || !$routes->count()) && (!isset($travelRoutes) || !$travelRoutes->count()))
                                                        <option value="" disabled>-- No routes found in Route CRUD --</option>
                                                    @endif
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Transport Type (Vehicle)</label>
                                                <select name="transports[0][transport_type]" class="form-select form-select-sm">
                                                    <option value="">-- Select Vehicle / Transport --</option>
                                                    @if(isset($vehicles) && $vehicles->count())
                                                        @foreach($vehicles as $veh)
                                                            @php
                                                                $vehLabel = trim(($veh->vehicle_type ?: 'Vehicle') . ($veh->brand_name ? ' - ' . $veh->brand_name : '') . ($veh->plate_number ? ' (' . $veh->plate_number . ')' : ''));
                                                                $vehVal = $veh->vehicle_type ?: $vehLabel;
                                                            @endphp
                                                            <option value="{{ $vehVal }}">{{ $vehLabel }}</option>
                                                        @endforeach
                                                    @else
                                                        <option value="" disabled>-- No vehicles found in Vehicle CRUD --</option>
                                                    @endif
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-semibold" style="font-size:12px;">Notes</label>
                                                <input type="text" name="transports[0][notes]" class="form-control form-control-sm"
                                                    placeholder="e.g. Air Conditioned Private Buses">
                                            </div>
                                        </div>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- SECTION 8: Visa --}}
                    <div class="card mb-0 border shadow-sm booking-section-card" id="tab-visa">
                        <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                            <h5 class="card-title m-0 fs-15 fw-bold text-dark">
                                <i class="mdi mdi-passport text-primary me-2"></i>8. Visa Information
                            </h5>
                            <a href="#top" class="text-muted fs-12 text-decoration-none"><i class="mdi mdi-arrow-up"></i> Top</a>
                        </div>
                        <div class="card-body p-3 p-md-4">
                            <p class="text-muted small mb-3">
                                <i class="mdi mdi-information me-1"></i>
                                Edit visa details for each passenger below.
                            </p>
                            <div id="visasList">
                                @foreach ($booking->visas as $i => $visa)
                                    <div class="visa-card" id="visa_card_{{ $i }}">
                                        <strong class="text-warning" style="font-size:13px;">
                                            <i class="mdi mdi-passport me-1"></i> Visa {{ $i + 1 }}
                                        </strong>
                                        <div class="row g-2 mt-1">
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Passport Number</label>
                                                <input type="text" name="visas[{{ $i }}][passport_number]"
                                                    class="form-control form-control-sm"
                                                    value="{{ $visa->passport_number }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Full Name</label>
                                                <input type="text" name="visas[{{ $i }}][given_name]"
                                                    class="form-control form-control-sm"
                                                    value="{{ $visa->given_name }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Date of Birth</label>
                                                <input type="date" name="visas[{{ $i }}][date_of_birth]"
                                                    class="form-control form-control-sm"
                                                    value="{{ $visa->date_of_birth }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Company</label>
                                                <input type="text" name="visas[{{ $i }}][company]"
                                                    class="form-control form-control-sm" value="{{ $visa->company }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Send To</label>
                                                <select name="visas[{{ $i }}][send_to]"
                                                    class="form-select form-select-sm">
                                                    <option value="">-- Select --</option>
                                                    @foreach (['shirka' => 'Shirka', 'consulate' => 'Consulate', 'both' => 'Both'] as $val => $lbl)
                                                        <option value="{{ $val }}"
                                                            {{ $visa->send_to == $val ? 'selected' : '' }}>
                                                            {{ $lbl }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Status</label>
                                                <select name="visas[{{ $i }}][status]"
                                                    class="form-select form-select-sm">
                                                    @foreach (['pending' => 'Pending', 'submitted' => 'Submitted', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $val => $lbl)
                                                        <option value="{{ $val }}"
                                                            {{ $visa->status == $val ? 'selected' : '' }}>
                                                            {{ $lbl }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- SECTION 9: Costing --}}
                    <div class="card mb-0 border shadow-sm booking-section-card" id="tab-costing">
                        <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                            <h5 class="card-title m-0 fs-15 fw-bold text-dark">
                                <i class="mdi mdi-cash text-primary me-2"></i>9. Costing & Payment Summary
                            </h5>
                            <a href="#top" class="text-muted fs-12 text-decoration-none"><i class="mdi mdi-arrow-up"></i> Top</a>
                        </div>
                        <div class="card-body p-3 p-md-4">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label fw-bold text-primary">Package Cost (per person avg)</label>
                                    <input type="number" name="package_cost" id="package_cost"
                                        class="form-control calc fw-semibold"
                                        value="{{ old('package_cost', $booking->package_cost ?: '') }}"
                                        placeholder="0.00" step="0.01">
                                    <small class="text-muted">Auto-calculated from Room Sharing Breakdown.</small>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Visa Charges</label>
                                    <input type="number" name="visa_charges" id="visa_charges"
                                        class="form-control calc"
                                        value="{{ old('visa_charges', $booking->visa_charges ?: '') }}"
                                        placeholder="Enter visa charges" step="0.01">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Flight Charges</label>
                                    <input type="number" name="flight_charges" id="flight_charges"
                                        class="form-control calc"
                                        value="{{ old('flight_charges', $booking->flight_charges ?: '') }}"
                                        placeholder="Enter flight charges" step="0.01">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label fw-bold text-danger"><i class="mdi mdi-airplane-minus me-1"></i>Flight Charges Less</label>
                                    <input type="number" name="flight_charges_less" id="flight_charges_less"
                                        class="form-control calc border-danger text-danger fw-bold"
                                        value="{{ old('flight_charges_less', $booking->flight_charges_less ?: '') }}"
                                        placeholder="0.00" step="0.01">
                                    <small class="text-danger">Minus from Total Costing</small>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Other Charges</label>
                                    <input type="number" name="other_charges" id="other_charges"
                                        class="form-control calc"
                                        value="{{ old('other_charges', $booking->other_charges ?: '') }}"
                                        placeholder="Enter other charges" step="0.01">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label fw-bold text-info"><i class="mdi mdi-handshake me-1"></i>Commission</label>
                                    <input type="number" name="commission" id="commission"
                                        class="form-control calc fw-bold text-info"
                                        value="{{ old('commission', $booking->commission ?: '') }}"
                                        placeholder="0.00" step="0.01">
                                    <small class="text-muted">Referral Commission</small>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold text-danger"><i class="mdi mdi-tag-minus me-1"></i>Discount (Minus)</label>
                                    <input type="number" name="discount" id="discount"
                                        class="form-control calc border-danger text-danger fw-bold"
                                        value="{{ old('discount', $booking->discount ?: '') }}"
                                        placeholder="0.00" step="0.01">
                                    <small class="text-danger">Subtracted from Total Amount</small>
                                </div>

                                <div class="col-12">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm bg-light">
                                            <thead class="table-primary">
                                                <tr>
                                                    <th>Persons</th>
                                                    <th>Pkg × Pax</th>
                                                    <th>Visa</th>
                                                    <th>Flight</th>
                                                    <th class="text-danger">Flight Less (-)</th>
                                                    <th>Qurbani</th>
                                                    <th>Other</th>
                                                    <th class="text-info">Commission</th>
                                                    <th class="text-danger">Discount (-)</th>
                                                    <th class="text-success">Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td><strong id="sum_pax">{{ $booking->no_of_pax }}</strong></td>
                                                    <td id="sum_pkg">{{ number_format(($booking->package_cost ?? 0) * ($booking->no_of_pax ?? 0), 2) }}</td>
                                                    <td id="sum_visa">{{ number_format($booking->visa_charges ?? 0, 2) }}</td>
                                                    <td id="sum_flight">{{ number_format($booking->flight_charges ?? 0, 2) }}</td>
                                                    <td class="text-danger fw-bold" id="sum_flight_less">{{ ($booking->flight_charges_less ?? 0) > 0 ? ('-' . number_format($booking->flight_charges_less, 2)) : '0.00' }}</td>
                                                    <td id="sum_qurbani">{{ number_format($booking->qurbani_charges ?? 0, 2) }}</td>
                                                    <td id="sum_other">{{ number_format($booking->other_charges ?? 0, 2) }}</td>
                                                    <td class="text-info fw-bold" id="sum_commission">{{ number_format($booking->commission ?? 0, 2) }}</td>
                                                    <td class="text-danger fw-bold" id="sum_discount">{{ ($booking->discount ?? 0) > 0 ? ('-' . number_format($booking->discount, 2)) : '0.00' }}</td>
                                                    <td class="text-success fw-bold" id="sum_total">{{ number_format($booking->total_amount ?? 0, 2) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-bold">Total Amount</label>
                                    <input type="number" name="total_amount" id="total_amount"
                                        class="form-control bg-light fw-bold fs-5 text-primary"
                                        value="{{ old('total_amount', $booking->total_amount ?: '') }}"
                                        placeholder="Auto calculated" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Total Received / Advance</label>
                                    <input type="number" name="total_received" id="total_received"
                                        class="form-control calc"
                                        value="{{ old('total_received', $booking->total_received ?: '') }}"
                                        placeholder="Enter amount received" step="0.01">
                                </div>

                                @php
                                    $bookingBalance = $booking->balance ?? 0;
                                    $bookingAbsBalance = abs($bookingBalance);
                                    $bookingBalanceSign = $bookingBalance < 0 ? '+' : '';
                                    $bookingBalanceText =
                                        $bookingBalance != 0
                                            ? $bookingBalanceSign . number_format($bookingAbsBalance, 0)
                                            : '';
                                @endphp

                                <div class="col-md-4">
                                    <label class="form-label fw-bold">
                                        Balance Remaining
                                        @if ($bookingBalance > 0)
                                            <span class="badge bg-danger ms-1" style="font-size:10px;">Due</span>
                                        @elseif ($bookingBalance < 0)
                                            <span class="badge bg-success ms-1" style="font-size:10px;">Advance</span>
                                        @elseif ($booking->balance !== null)
                                            <span class="badge bg-success ms-1" style="font-size:10px;">Clear</span>
                                        @endif
                                    </label>

                                    <input type="text"
                                        class="form-control bg-light fw-bold fs-5 {{ $bookingBalance > 0 ? 'text-danger' : 'text-success' }}"
                                        value="{{ $bookingBalanceText }}" placeholder="Auto calculated" readonly>

                                    <input type="hidden" name="balance" id="balance"
                                        value="{{ old('balance', $booking->balance ?: '') }}">
                                </div>
                            </div>

                                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                                    <a href="{{ route('booking.index') }}" class="btn btn-secondary px-4">
                                        <i class="mdi mdi-arrow-left me-1"></i> Cancel
                                    </a>
                                    <button type="submit" class="btn btn-success px-5 py-2 fs-15 fw-bold">
                                        <i class="mdi mdi-content-save me-1"></i> Update Booking
                                    </button>
                                </div>
                            </div>
                        </div>

                    </div>{{-- end booking-sections-wrapper --}}
                </form>
            </div>
        </div>
    </div>

    <style>
        body {
            background-color: #f8fafc;
        }
        .booking-top-navbar {
            position: sticky;
            top: 0;
            z-index: 105;
        }
        .booking-standalone-content {
            max-width: 1440px;
            margin: 0 auto;
            padding-bottom: 60px;
        }
        /* Sticky Summary Bar & Quick Navigation */
        .booking-summary-bar {
            position: sticky;
            top: 56px;
            z-index: 102;
            background: #f0f4ff;
            border: 1px solid #d0d9f0;
            box-shadow: 0 2px 6px rgba(0,0,0,0.06);
        }
        .booking-quick-nav {
            position: sticky;
            top: 104px;
            z-index: 101;
            background: #ffffff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .booking-section-card {
            scroll-margin-top: 165px;
            border-radius: 10px;
            overflow: hidden;
        }

        /* Focused Card and Enclosing Block Highlight */
        .person-card:focus-within,
        .hotel-block:focus-within,
        .visa-card:focus-within {
            border-color: #93c5fd !important;
            box-shadow: 0 0 0 1px #93c5fd, 0 4px 12px rgba(13, 110, 253, 0.08) !important;
        }

        /* Brochure Style Gold Cards */
        .pkg-pricing-card {
            border: 2px solid #e0c885;
            border-radius: 12px;
            overflow: hidden;
            background: #fffdf8;
            box-shadow: 0 2px 8px rgba(201,168,76,0.12);
        }
        .pkg-maktab-badge {
            background: #f1bf66;
            padding: 12px 14px;
            min-width: 90px;
            color: #1c1508;
            text-align: center;
        }
        .maktab-letter {
            font-size: 32px;
            font-weight: 800;
            line-height: 1;
            font-family: 'Outfit', sans-serif;
        }
        .maktab-text {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .maktab-zone {
            font-size: 9.5px;
            font-weight: 800;
            white-space: nowrap;
        }
        .pkg-col { flex: 1; min-width: 100px; }
        .pkg-col-title {
            font-size: 11px;
            font-weight: 700;
            color: #1c1508;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }
        .pkg-col-pkr {
            font-size: 15px;
            font-weight: 800;
            color: #1c1508;
            font-family: 'Outfit', sans-serif;
        }
        .pkg-col-usd {
            font-size: 11px;
            font-weight: 600;
            color: #826017;
        }
        .pkg-azizia-card {
            border: 2px solid #f1bf66;
            background: #fffdf5;
        }
        .pax-stepper .input-group-sm input { font-weight: 700; }

        .person-card {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 10px;
        }
        .visa-card {
            background: #fff8f0;
            border: 1px solid #fde8c8;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 10px;
        }
    </style>

    <script>
        const clientsData = @json($clients);
        const packagesData = @json($allPackages ?? $packages);
        const hotelsData = @json($hotels);
        const roomTypesData = @json($roomTypes ?? []);
        const existingVisas = @json($booking->visas);
        const transactionsPaid = {{ $transactionsPaid ?? 0 }};
        let pkgQurbaniPerHeadRate = {{ ($booking->package && $booking->package->qurbani_charges > 0) ? (float)$booking->package->qurbani_charges : (($booking->qurbani_qty > 0 && $booking->qurbani_charges > 0) ? (float)($booking->qurbani_charges / $booking->qurbani_qty) : 0) }};

        // ═══════════════════════════════════════
        // HB NUMBER SYNCHRONIZATION (Requirement #1)
        // ═══════════════════════════════════════
        let currentHbNumber = '{{ $bookingHbNumber ?? "" }}';

        function syncAllHbNumbers(val) {
            currentHbNumber = (val || '').trim();
            document.querySelectorAll('.person-hb-input').forEach(input => {
                if (input.value !== currentHbNumber) {
                    input.value = currentHbNumber;
                }
            });
        }

        // ═══════════════════════════════════════
        // SEARCHABLE DROPDOWNS (SELECT2) INITIALIZER (Requirement #2)
        // ═══════════════════════════════════════
        function initSearchableSelects(container) {
            const $root = container ? $(container) : $('#bookingForm');
            $root.find('select').each(function() {
                const $el = $(this);
                if ($el.hasClass('select2-hidden-accessible')) {
                    return;
                }
                const optCount = $el.find('option').length;
                const isShort = optCount <= 5;
                const isTag = $el.hasClass('route-select') || $el.data('tags') === true;
                $el.select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    dropdownAutoWidth: false,
                    minimumResultsForSearch: isShort && !isTag ? Infinity : 0,
                    tags: isTag,
                    placeholder: $el.data('placeholder') || ($el.find('option[value=""]').first().text() || '-- Select --'),
                    allowClear: ($el.attr('id') === 'clientSelect' || $el.attr('id') === 'companySelect' || isTag)
                });
            });
        }

        // ═══════════════════════════════════════
        // BOOKING FOR TOGGLE
        // ═══════════════════════════════════════
        const forClient = document.getElementById('for_client');
        const forCompany = document.getElementById('for_company');
        const clientBlock = document.getElementById('clientBlock');
        const companyBlock = document.getElementById('companyBlock');
        const clientSelectEl = document.getElementById('clientSelect');
        const companySelectEl = document.getElementById('companySelect');
        const personsNote = document.getElementById('personsBookingForNote');

        function isCompanyMode() {
            return false;
        }

        function buildClientOptions(selectedVal = '') {
            let opts = `<option value="">-- Manual Entry --</option>`;
            clientsData.forEach(c => {
                const name = c.name + (c.company_name ? ` (${c.company_name})` : '');
                opts += `<option value="${c.id}"
                    data-passport="${c.passport_number || ''}"
                    data-cnic="${c.cnic || ''}"
                    data-phone="${c.phone || ''}"
                    data-surname="${c.surname || ''}"
                    data-given-name="${c.given_name || c.name || ''}"
                    data-dob="${c.dob || ''}"
                    data-passport-exp="${c.passport_expiry_date || ''}"
                    ${selectedVal == c.id ? 'selected' : ''}>${name}</option>`;
            });
            return opts;
        }

        // ═══════════════════════════════════════
        // SINGLE PAGE SECTION SCROLL NAVIGATION
        // ═══════════════════════════════════════
        function scrollToSection(id) {
            const el = document.getElementById(id);
            if (el) {
                const offset = 175;
                const top = el.getBoundingClientRect().top + window.pageYOffset - offset;
                window.scrollTo({ top: top, behavior: 'smooth' });
            }
        }

        document.querySelectorAll('.booking-quick-nav a').forEach(link => {
            link.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                if (href && href.startsWith('#')) {
                    e.preventDefault();
                    scrollToSection(href.substring(1));
                }
            });
        });

        // ═══════════════════════════════════════
        // CLIENT SELECT → AUTO FILL & AUTO REFERRAL
        // ═══════════════════════════════════════
        function handleClientChange() {
            const opt = clientSelectEl.options[clientSelectEl.selectedIndex];
            if (opt) {
                if (document.getElementById('fill_passport')) document.getElementById('fill_passport').value = opt.dataset.passport || '';
                if (document.getElementById('fill_cnic')) document.getElementById('fill_cnic').value = opt.dataset.cnic || '';
                if (document.getElementById('fill_phone')) document.getElementById('fill_phone').value = opt.dataset.phone || '';

                // Auto-select Client's Referral
                const companyId = opt.dataset.companyId;
                if (companyId && companySelectEl) {
                    companySelectEl.value = companyId;
                    $(companySelectEl).val(companyId).trigger('change.select2');
                }
            } else {
                if (document.getElementById('fill_passport')) document.getElementById('fill_passport').value = '';
                if (document.getElementById('fill_cnic')) document.getElementById('fill_cnic').value = '';
                if (document.getElementById('fill_phone')) document.getElementById('fill_phone').value = '';
            }
        }
        clientSelectEl.addEventListener('change', handleClientChange);
        $(clientSelectEl).on('select2:select select2:clear change', handleClientChange);

        // ═══════════════════════════════════════
        // PACKAGE SELECTION & BROCHURE RATE CARDS
        // ═══════════════════════════════════════
        const packageSelect = document.getElementById('packageSelect');
        const packageNameInput = document.getElementById('package_name');
        const packageYearInput = document.getElementById('package_year');
        const campSelect = document.getElementById('campSelect');
        const packageInfoCard = document.getElementById('packageInfoCard');
        const qurbaniOption = document.getElementById('qurbani_option');
        const qurbaniQty = document.getElementById('qurbani_qty');
        const qurbaniCharges = document.getElementById('qurbani_charges');
        const packageCostInput = document.getElementById('package_cost');

        let currentPkgRates = {
            c_sharing: 0, c_quad: 0, c_triple: 0, c_double: 0,
            a_quad: 0, a_triple: 0, a_double: 0,
            az_quad: 0, az_triple: 0, az_double: 0
        };

        function formatPkr(num) {
            return Number(num || 0).toLocaleString('en-US');
        }

        function updateMaktabCardsVisibility() {
            const maktabCCard = document.getElementById('maktabCCard');
            if (maktabCCard) {
                maktabCCard.classList.remove('d-none', 'col-lg-6');
                maktabCCard.classList.add('col-12');
            }
        }

        function updateBrochureRates(pkg) {
            if (!pkg) {
                currentPkgRates = {
                    c_sharing: 0, c_quad: 0, c_triple: 0, c_double: 0,
                    a_quad: 0, a_triple: 0, a_double: 0,
                    az_quad: 0, az_triple: 0, az_double: 0
                };

                document.getElementById('lbl_maktab_c_zone').textContent = 'ZONE —';
                const elCS = document.getElementById('disp_c_sharing_pkr');
                if (elCS) elCS.textContent = '0.00';
                const elCSusd = document.getElementById('disp_c_sharing_usd');
                if (elCSusd) elCSusd.textContent = '$ 0.00';

                document.getElementById('disp_c_quad_pkr').textContent = '0.00';
                document.getElementById('disp_c_triple_pkr').textContent = '0.00';
                document.getElementById('disp_c_double_pkr').textContent = '0.00';
                document.getElementById('disp_c_quad_usd').textContent = '$ 0.00';
                document.getElementById('disp_c_triple_usd').textContent = '$ 0.00';
                document.getElementById('disp_c_double_usd').textContent = '$ 0.00';

                document.getElementById('disp_a_quad_pkr').textContent = '0.00';
                document.getElementById('disp_a_triple_pkr').textContent = '0.00';
                document.getElementById('disp_a_double_pkr').textContent = '0.00';
                document.getElementById('disp_a_quad_usd').textContent = '$ 0.00';
                document.getElementById('disp_a_triple_usd').textContent = '$ 0.00';
                document.getElementById('disp_a_double_usd').textContent = '$ 0.00';

                document.getElementById('disp_az_quad_pkr').textContent = '0.00 PKR';
                document.getElementById('disp_az_triple_pkr').textContent = '0.00 PKR';
                document.getElementById('disp_az_double_pkr').textContent = '0.00 PKR';
                document.getElementById('disp_az_quad_usd').textContent = '$ 0.00';
                document.getElementById('disp_az_triple_usd').textContent = '$ 0.00';
                document.getElementById('disp_az_double_usd').textContent = '$ 0.00';

                updateMaktabCardsVisibility();
                calculateMultiRoomCost();
                return;
            }

            // Maktab C rates
            let cSharing = Number(pkg.price_sharing || 0);
            let cQuad = Number(pkg.maktab_c_quad_pkr || 0);
            if (cQuad === 0 && Number(pkg.adult_pkr || 0) > 0) cQuad = Number(pkg.adult_pkr);
            let cTriple = Number(pkg.maktab_c_triple_pkr || 0);
            let cDouble = Number(pkg.maktab_c_double_pkr || 0);

            let cSharingUsd = Number(pkg.price_sharing_usd || 0);
            let cQuadUsd = Number(pkg.maktab_c_quad_usd || 0);
            if (cQuadUsd === 0 && Number(pkg.adult_usd || 0) > 0) cQuadUsd = Number(pkg.adult_usd);
            let cTripleUsd = Number(pkg.maktab_c_triple_usd || 0);
            let cDoubleUsd = Number(pkg.maktab_c_double_usd || 0);

            // Maktab A rates
            let aQuad = Number(pkg.maktab_a_quad_pkr || 0);
            let aTriple = Number(pkg.maktab_a_triple_pkr || 0);
            let aDouble = Number(pkg.maktab_a_double_pkr || 0);
            let aQuadUsd = Number(pkg.maktab_a_quad_usd || 0);
            let aTripleUsd = Number(pkg.maktab_a_triple_usd || 0);
            let aDoubleUsd = Number(pkg.maktab_a_double_usd || 0);

            // Azizia Separate Room rates
            let azQuad = Number(pkg.azizia_quad_pkr || 0);
            let azTriple = Number(pkg.azizia_triple_pkr || 0);
            let azDouble = Number(pkg.azizia_double_pkr || 0);
            let azQuadUsd = Number(pkg.azizia_quad_usd || 0);
            let azTripleUsd = Number(pkg.azizia_triple_usd || 0);
            let azDoubleUsd = Number(pkg.azizia_double_usd || 0);

            currentPkgRates = {
                c_sharing: cSharing,
                c_quad: cQuad,
                c_triple: cTriple,
                c_double: cDouble,
                a_quad: aQuad,
                a_triple: aTriple,
                a_double: aDouble,
                az_quad: azQuad,
                az_triple: azTriple,
                az_double: azDouble
            };

            // Update Maktab C Zone label
            const zoneLabel = pkg.camp_zone || pkg.zone || 'ZONE 5';
            document.getElementById('lbl_maktab_c_zone').textContent = zoneLabel.startsWith('ZONE') ? zoneLabel : ('ZONE ' + zoneLabel);

            // Update Maktab C displays
            const elCS = document.getElementById('disp_c_sharing_pkr');
            if (elCS) elCS.textContent = cSharing > 0 ? (formatPkr(cSharing) + '.') : '0.00';
            const elCSusd = document.getElementById('disp_c_sharing_usd');
            if (elCSusd) elCSusd.textContent = cSharingUsd > 0 ? ('$ ' + formatPkr(cSharingUsd) + '.') : '$ 0.00';

            document.getElementById('disp_c_quad_pkr').textContent = cQuad > 0 ? (formatPkr(cQuad) + '.') : '0.00';
            document.getElementById('disp_c_triple_pkr').textContent = cTriple > 0 ? (formatPkr(cTriple) + '.') : '0.00';
            document.getElementById('disp_c_double_pkr').textContent = cDouble > 0 ? (formatPkr(cDouble) + '.') : '0.00';
            document.getElementById('disp_c_quad_usd').textContent = cQuadUsd > 0 ? ('$ ' + formatPkr(cQuadUsd) + '.') : '$ 0.00';
            document.getElementById('disp_c_triple_usd').textContent = cTripleUsd > 0 ? ('$ ' + formatPkr(cTripleUsd) + '.') : '$ 0.00';
            document.getElementById('disp_c_double_usd').textContent = cDoubleUsd > 0 ? ('$ ' + formatPkr(cDoubleUsd) + '.') : '$ 0.00';

            // Update Maktab A displays
            document.getElementById('disp_a_quad_pkr').textContent = aQuad > 0 ? (formatPkr(aQuad) + '.') : '0.00';
            document.getElementById('disp_a_triple_pkr').textContent = aTriple > 0 ? (formatPkr(aTriple) + '.') : '0.00';
            document.getElementById('disp_a_double_pkr').textContent = aDouble > 0 ? (formatPkr(aDouble) + '.') : '0.00';
            document.getElementById('disp_a_quad_usd').textContent = aQuadUsd > 0 ? ('$ ' + formatPkr(aQuadUsd) + '.') : '$ 0.00';
            document.getElementById('disp_a_triple_usd').textContent = aTripleUsd > 0 ? ('$ ' + formatPkr(aTripleUsd) + '.') : '$ 0.00';
            document.getElementById('disp_a_double_usd').textContent = aDoubleUsd > 0 ? ('$ ' + formatPkr(aDoubleUsd) + '.') : '$ 0.00';

            // Update Azizia displays
            document.getElementById('disp_az_quad_pkr').textContent = azQuad > 0 ? (formatPkr(azQuad) + '. PKR') : '0.00 PKR';
            document.getElementById('disp_az_triple_pkr').textContent = azTriple > 0 ? (formatPkr(azTriple) + '. PKR') : '0.00 PKR';
            document.getElementById('disp_az_double_pkr').textContent = azDouble > 0 ? (formatPkr(azDouble) + '. PKR') : '0.00 PKR';
            document.getElementById('disp_az_quad_usd').textContent = azQuadUsd > 0 ? ('Per Person $ ' + formatPkr(azQuadUsd)) : '$ 0.00';
            document.getElementById('disp_az_triple_usd').textContent = azTripleUsd > 0 ? ('Per Person $ ' + formatPkr(azTripleUsd)) : '$ 0.00';
            document.getElementById('disp_az_double_usd').textContent = azDoubleUsd > 0 ? ('Per Person $ ' + formatPkr(azDoubleUsd)) : '$ 0.00';

            updateMaktabCardsVisibility();
            calculateMultiRoomCost();
        }

        function calculateMultiRoomCost() {
            const cs = parseInt(document.getElementById('c_sharing_pax')?.value) || 0;
            const cq = parseInt(document.getElementById('c_quad_pax')?.value) || 0;
            const ct = parseInt(document.getElementById('c_triple_pax')?.value) || 0;
            const cd = parseInt(document.getElementById('c_double_pax')?.value) || 0;

            const aq = parseInt(document.getElementById('a_quad_pax')?.value) || 0;
            const at = parseInt(document.getElementById('a_triple_pax')?.value) || 0;
            const ad = parseInt(document.getElementById('a_double_pax')?.value) || 0;

            const azq = parseInt(document.getElementById('az_quad_pax')?.value) || 0;
            const azt = parseInt(document.getElementById('az_triple_pax')?.value) || 0;
            const azd = parseInt(document.getElementById('az_double_pax')?.value) || 0;

            const totalMainPax = cs + cq + ct + cd + aq + at + ad;

            const totalCost = (cs * (currentPkgRates.c_sharing || 0))
                + (cq * currentPkgRates.c_quad)
                + (ct * currentPkgRates.c_triple)
                + (cd * currentPkgRates.c_double)
                + (aq * currentPkgRates.a_quad)
                + (at * currentPkgRates.a_triple)
                + (ad * currentPkgRates.a_double)
                + (azq * currentPkgRates.az_quad)
                + (azt * currentPkgRates.az_triple)
                + (azd * currentPkgRates.az_double);

            let parts = [];
            if (cs > 0) parts.push(`Maktab C Sharing (${cs} × PKR ${formatPkr(currentPkgRates.c_sharing)})`);
            if (cq > 0) parts.push(`Maktab C Quad (${cq} × PKR ${formatPkr(currentPkgRates.c_quad)})`);
            if (ct > 0) parts.push(`Maktab C Triple (${ct} × PKR ${formatPkr(currentPkgRates.c_triple)})`);
            if (cd > 0) parts.push(`Maktab C Double (${cd} × PKR ${formatPkr(currentPkgRates.c_double)})`);
            if (aq > 0) parts.push(`Maktab A Quad (${aq} × PKR ${formatPkr(currentPkgRates.a_quad)})`);
            if (at > 0) parts.push(`Maktab A Triple (${at} × PKR ${formatPkr(currentPkgRates.a_triple)})`);
            if (ad > 0) parts.push(`Maktab A Double (${ad} × PKR ${formatPkr(currentPkgRates.a_double)})`);
            if (azq > 0 || azt > 0 || azd > 0) {
                const azTotal = (azq * currentPkgRates.az_quad) + (azt * currentPkgRates.az_triple) + (azd * currentPkgRates.az_double);
                parts.push(`Azizia Room Addon (PKR ${formatPkr(azTotal)})`);
            }

            const breakdownText = parts.length > 0 ? parts.join(' + ') : 'No room sharing pax selected.';
            document.getElementById('room_calculation_breakdown_text').textContent = breakdownText;
            document.getElementById('room_total_cost_display').textContent = 'PKR ' + formatPkr(totalCost);
            document.getElementById('room_total_pax_display').textContent = totalMainPax + ' Pax';

            if (totalMainPax > 0) {
                document.getElementById('no_of_pax').value = totalMainPax;
                if (totalCost > 0) {
                    const avgPerPax = totalCost / totalMainPax;
                    packageCostInput.value = avgPerPax.toFixed(2);
                }

                if (campSelect) {
                    campSelect.value = 'Maktab C (Zone 5)';
                    $(campSelect).val('Maktab C (Zone 5)').trigger('change.select2');
                }
                syncCampCategoryPreview();
                updateMaktabCardsVisibility();

                if (qurbaniOption.value !== 'not_included' && pkgQurbaniPerHeadRate > 0) {
                    qurbaniQty.value = totalMainPax;
                    qurbaniCharges.value = (pkgQurbaniPerHeadRate * totalMainPax).toFixed(2);
                }

                rebuildPersonsList(totalMainPax);
                syncFlightPersons();
                syncVisas();
            } else {
                syncCampCategoryPreview();
                updateMaktabCardsVisibility();
            }

            calcTotal();
        }

        function syncCampCategoryPreview() {
            const previewCampEl = document.getElementById('preview_pkg_camp');
            if (!previewCampEl) return;

            const selectedCampVal = (campSelect ? campSelect.value : '').trim();

            const cs = parseInt(document.getElementById('c_sharing_pax')?.value) || 0;
            const cq = parseInt(document.getElementById('c_quad_pax')?.value) || 0;
            const ct = parseInt(document.getElementById('c_triple_pax')?.value) || 0;
            const cd = parseInt(document.getElementById('c_double_pax')?.value) || 0;
            const aq = parseInt(document.getElementById('a_quad_pax')?.value) || 0;
            const at = parseInt(document.getElementById('a_triple_pax')?.value) || 0;
            const ad = parseInt(document.getElementById('a_double_pax')?.value) || 0;

            const hasC = (cs + cq + ct + cd) > 0;
            const hasA = (aq + at + ad) > 0;

            if (selectedCampVal) {
                if (selectedCampVal.toLowerCase().includes('combo') || (hasC && hasA)) {
                    previewCampEl.textContent = 'Maktab A & C (Combo)';
                } else if (selectedCampVal.toLowerCase().includes('maktab a') || selectedCampVal.toLowerCase().includes('zone 1') || (hasA && !hasC)) {
                    previewCampEl.textContent = 'Maktab A (Zone 1/2)';
                } else if (selectedCampVal.toLowerCase().includes('maktab c') || selectedCampVal.toLowerCase().includes('zone 5') || (hasC && !hasA)) {
                    previewCampEl.textContent = 'Maktab C (Zone 5)';
                } else {
                    previewCampEl.textContent = selectedCampVal;
                }
            } else if (hasC && hasA) {
                previewCampEl.textContent = 'Maktab A & C (Combo)';
            } else if (hasA) {
                previewCampEl.textContent = 'Maktab A (Zone 1/2)';
            } else if (hasC) {
                previewCampEl.textContent = 'Maktab C (Zone 5)';
            } else {
                const pkgId = parseInt(packageSelect?.value);
                const pkg = (typeof packagesData !== 'undefined') ? packagesData.find(p => p.id === pkgId) : null;
                if (pkg && (pkg.maktab || pkg.camp_category)) {
                    previewCampEl.textContent = pkg.maktab || ('Maktab ' + pkg.camp_category);
                } else {
                    previewCampEl.textContent = '—';
                }
            }
        }

        if (campSelect) {
            campSelect.addEventListener('change', function() {
                syncCampCategoryPreview();
                updateMaktabCardsVisibility();
            });
            $(campSelect).on('change', function() {
                syncCampCategoryPreview();
                updateMaktabCardsVisibility();
            });
        }

        // Stepper buttons
        document.addEventListener('click', function(e) {
            const plusBtn = e.target.closest('.btn-step-plus');
            const minusBtn = e.target.closest('.btn-step-minus');
            if (plusBtn) {
                const targetId = plusBtn.dataset.target;
                const input = document.getElementById(targetId);
                if (input) {
                    input.value = (parseInt(input.value) || 0) + 1;
                    calculateMultiRoomCost();
                }
            } else if (minusBtn) {
                const targetId = minusBtn.dataset.target;
                const input = document.getElementById(targetId);
                if (input && (parseInt(input.value) || 0) > 0) {
                    input.value = parseInt(input.value) - 1;
                    calculateMultiRoomCost();
                }
            }
        });

        document.querySelectorAll('.room-pax-input').forEach(input => {
            input.addEventListener('input', calculateMultiRoomCost);
        });

        // Qurbani Option & Qty Interactions
        qurbaniOption.addEventListener('change', function() {
            const pax = parseInt(document.getElementById('no_of_pax').value) || 1;
            if (this.value === 'not_included') {
                qurbaniQty.value = 0;
                qurbaniCharges.value = (0).toFixed(2);
            } else {
                if (parseInt(qurbaniQty.value) === 0) {
                    qurbaniQty.value = pax;
                }
                const qty = parseInt(qurbaniQty.value) || pax;
                if (pkgQurbaniPerHeadRate > 0) {
                    qurbaniCharges.value = (pkgQurbaniPerHeadRate * qty).toFixed(2);
                }
            }
            calcTotal();
        });

        qurbaniQty.addEventListener('input', function() {
            const qty = parseInt(this.value) || 0;
            if (pkgQurbaniPerHeadRate > 0) {
                qurbaniCharges.value = (pkgQurbaniPerHeadRate * qty).toFixed(2);
            }
            calcTotal();
        });

        qurbaniCharges.addEventListener('input', function() {
            const totalChg = parseFloat(this.value) || 0;
            const qty = parseInt(qurbaniQty.value) || 1;
            if (qty > 0) {
                pkgQurbaniPerHeadRate = totalChg / qty;
            }
            calcTotal();
        });

        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        function selectOrAddAirline(selectEl, airlineName) {
            if (!selectEl || !airlineName) return;
            const nameClean = airlineName.trim().toLowerCase();
            let found = false;
            for (let opt of selectEl.options) {
                const optVal = (opt.value || '').toLowerCase();
                const optText = (opt.text || '').toLowerCase();
                if (optVal === nameClean || optText.includes(nameClean) || nameClean.includes(optVal)) {
                    opt.selected = true;
                    found = true;
                    break;
                }
            }
            if (!found && airlineName.trim()) {
                const newOpt = new Option(airlineName.trim(), airlineName.trim(), true, true);
                selectEl.add(newOpt);
            }
            $(selectEl).trigger('change.select2');
        }

        // ═══════════════════════════════════════
        // HIJRI DATE CONVERSION HELPER
        // ═══════════════════════════════════════
        function gregorianToHijri(dateStr) {
            if (!dateStr) return '';
            try {
                const parts = dateStr.split('-');
                if (parts.length !== 3) return '';
                const y = parseInt(parts[0], 10);
                const m = parseInt(parts[1], 10) - 1;
                const d = parseInt(parts[2], 10);
                const dt = new Date(Date.UTC(y, m, d, 12, 0, 0));
                if (isNaN(dt.getTime())) return '';

                if (typeof Intl !== 'undefined' && Intl.DateTimeFormat) {
                    const fmt = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura', {
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    });
                    const formattedParts = fmt.formatToParts(dt);
                    let dayVal = '', monthVal = '', yearVal = '';
                    for (const p of formattedParts) {
                        if (p.type === 'day') dayVal = p.value;
                        if (p.type === 'month') monthVal = p.value;
                        if (p.type === 'year') yearVal = p.value;
                    }

                    const mNorm = monthVal.replace(/[ʻ'’]/g, '').trim();
                    const map = {
                        'Muharram': 'Muharram',
                        'Safar': 'Safar',
                        'Rabi I': 'Rabi-ul-Awwal',
                        'Rabi II': 'Rabi-us-Sani',
                        'Jumada I': 'Jamadi-ul-Awwal',
                        'Jumada II': 'Jamadi-us-Sani',
                        'Rajab': 'Rajab',
                        'Shaban': 'Shaban',
                        'Ramadan': 'Ramadan',
                        'Shawwal': 'Shawwal',
                        'Dhul-Qidah': 'Zil Qadh',
                        'Dhul-Hijjah': 'Zil Hajj'
                    };
                    const monthClean = map[mNorm] || mNorm;
                    return `${dayVal} ${monthClean} ${yearVal}`.trim();
                }
                return '';
            } catch (e) {
                return '';
            }
        }

        function isHotelMatch(hName, selectedHotel) {
            if (!hName || !selectedHotel) return false;
            const cleanH = hName.replace(/\(.*?\)/g, '').trim().toLowerCase();
            const cleanSel = selectedHotel.replace(/\(.*?\)/g, '').trim().toLowerCase();
            return cleanH === cleanSel || cleanH.includes(cleanSel) || cleanSel.includes(cleanH);
        }

        // ═══════════════════════════════════════
        // DYNAMIC HOTEL CRUD SELECTION & FILTER
        // ═══════════════════════════════════════
        function buildHotelOptions(placeFilter = '', selectedHotel = '') {
            let opts = `<option value="">-- Select from Hotel CRUD --</option>`;
            const filter = (placeFilter || '').toLowerCase().trim();
            let hasMatch = false;
            hotelsData.forEach(h => {
                const hPlace = (h.place || '').toLowerCase();
                let match = true;
                if (filter) {
                    if (filter === 'makkah') match = hPlace.includes('makkah') || hPlace.includes('mecca');
                    else if (filter === 'madinah') match = hPlace.includes('madinah') || hPlace.includes('medina');
                    else if (filter === 'azizia') match = hPlace.includes('azizia');
                    else if (filter === 'mina') match = hPlace.includes('mina') || hPlace.includes('arafat') || hPlace.includes('hajj');
                }
                const isSelected = (!hasMatch && isHotelMatch(h.name, selectedHotel));
                if (isSelected) hasMatch = true;
                opts += `<option value="${escapeHtml(h.name)}" data-place="${escapeHtml(hPlace)}" ${isSelected ? 'selected' : ''} ${match ? '' : 'style="display:none;"'}>
                    ${escapeHtml(h.name)} (${escapeHtml(h.place || 'Hotel')})
                </option>`;
            });
            if (selectedHotel && !hasMatch) {
                opts += `<option value="${escapeHtml(selectedHotel)}" selected>${escapeHtml(selectedHotel)}</option>`;
            }
            return opts;
        }

        function buildRoomTypeOptions(selectedVal = 'quad') {
            let opts = '';
            const cleanSel = (selectedVal || 'quad').toLowerCase().trim();
            if (roomTypesData && roomTypesData.length > 0) {
                roomTypesData.forEach(rt => {
                    const val = rt.code || rt.name.toLowerCase();
                    const isSel = (val === cleanSel || rt.name.toLowerCase() === cleanSel) ? 'selected' : '';
                    opts += `<option value="${escapeHtml(val)}" ${isSel}>${escapeHtml(rt.name)}</option>`;
                });
            } else {
                const defaults = ['Quad', 'Triple', 'Double', 'Single', 'Suite', 'Sharing'];
                defaults.forEach(d => {
                    const val = d.toLowerCase();
                    const isSel = val === cleanSel ? 'selected' : '';
                    opts += `<option value="${val}" ${isSel}>${d}</option>`;
                });
            }
            return opts;
        }

        const mealPlanListOptions = [
            @if(isset($mealPlans) && $mealPlans->count())
                @foreach($mealPlans as $mp)
                    { val: @json($mp->name), label: @json($mp->name) },
                @endforeach
            @endif
        ];

        function getMealPlanOptionsHtml(selectedVal) {
            let options = '<option value="">-- Select Meal Plan --</option>';
            const selectedClean = (selectedVal || '').toLowerCase().trim();
            let hasMatch = false;
            mealPlanListOptions.forEach(opt => {
                const isSel = (opt.val.toLowerCase().trim() === selectedClean);
                if (isSel) hasMatch = true;
                options += `<option value="${escapeHtml(opt.val)}" ${isSel ? 'selected' : ''}>${escapeHtml(opt.label)}</option>`;
            });
            if (selectedVal && selectedVal.trim() && !hasMatch) {
                options += `<option value="${escapeHtml(selectedVal)}" selected>${escapeHtml(selectedVal)}</option>`;
            }
            return options;
        }

        const vehicleListOptions = [
            @if(isset($vehicles) && $vehicles->count())
                @foreach($vehicles as $veh)
                    @php
                        $vehLabel = trim(($veh->vehicle_type ?: 'Vehicle') . ($veh->brand_name ? ' - ' . $veh->brand_name : '') . ($veh->plate_number ? ' (' . $veh->plate_number . ')' : ''));
                        $vehVal = $veh->vehicle_type ?: $vehLabel;
                    @endphp
                    { val: @json($vehVal), label: @json($vehLabel) },
                @endforeach
            @endif
        ];

        function getVehicleOptionsHtml(selectedVal) {
            let options = '<option value="">-- Select Vehicle / Transport --</option>';
            const selectedClean = (selectedVal || '').toLowerCase().trim();
            let hasMatch = false;
            vehicleListOptions.forEach(opt => {
                const isSel = (opt.val.toLowerCase().trim() === selectedClean || opt.label.toLowerCase().trim() === selectedClean);
                if (isSel) hasMatch = true;
                options += `<option value="${escapeHtml(opt.val)}" ${isSel ? 'selected' : ''}>${escapeHtml(opt.label)}</option>`;
            });
            if (selectedVal && selectedVal.trim() && !hasMatch) {
                options += `<option value="${escapeHtml(selectedVal)}" selected>${escapeHtml(selectedVal)}</option>`;
            }
            return options;
        }

        const routeListOptions = [
            @if(isset($routes) && $routes->count())
                @foreach($routes as $r)
                    @php $rVal = $r->formatted_route ?: ($r->start_place . ' TO ' . $r->end_place); @endphp
                    { val: @json($rVal), label: @json($rVal), group: 'Routes (Route CRUD)' },
                @endforeach
            @endif
            @if(isset($travelRoutes) && $travelRoutes->count())
                @foreach($travelRoutes as $tr)
                    { val: @json($tr->name), label: @json($tr->name), group: 'Travel Routes' },
                @endforeach
            @endif
        ];

        function getRouteOptionsHtml(selectedVal) {
            let options = '<option value="">-- Select Route --</option>';
            const selectedClean = (selectedVal || '').toLowerCase().trim();
            let hasMatch = false;

            const groups = {};
            routeListOptions.forEach(opt => {
                const grp = opt.group || 'Routes';
                if (!groups[grp]) groups[grp] = [];
                const isSel = (opt.val.toLowerCase().trim() === selectedClean);
                if (isSel) hasMatch = true;
                groups[grp].push({ ...opt, isSel });
            });

            if (selectedVal && selectedVal.trim() && !hasMatch) {
                options += `<option value="${escapeHtml(selectedVal)}" selected>${escapeHtml(selectedVal)}</option>`;
            }

            for (const [groupName, items] of Object.entries(groups)) {
                options += `<optgroup label="${escapeHtml(groupName)}">`;
                items.forEach(item => {
                    options += `<option value="${escapeHtml(item.val)}" ${item.isSel ? 'selected' : ''}>${escapeHtml(item.label)}</option>`;
                });
                options += `</optgroup>`;
            }
            return options;
        }

        // Global hotel change listener
        document.getElementById('hotelsList').addEventListener('change', function(e) {
            if (e.target.classList.contains('hotel-loc-select')) {
                const block = e.target.closest('.hotel-block');
                const crudSel = block.querySelector('.hotel-crud-select');
                if (crudSel) {
                    const loc = e.target.value;
                    const curVal = crudSel.value;
                    if ($(crudSel).hasClass('select2-hidden-accessible')) {
                        $(crudSel).select2('destroy');
                    }
                    crudSel.innerHTML = buildHotelOptions(loc, curVal);
                    initSearchableSelects($(crudSel).parent());
                }
            } else if (e.target.classList.contains('hotel-crud-select')) {
                const block = e.target.closest('.hotel-block');
                const nameInput = block.querySelector('.hotel-name-input');
                if (nameInput && e.target.value) {
                    nameInput.value = e.target.value;
                }
            }
        });

        function populateHotelsFromPackage(pkg) {
            const list = document.getElementById('hotelsList');
            if (!list) return;

            if (pkg && pkg.accommodations && pkg.accommodations.length > 0) {
                list.innerHTML = '';
                pkg.accommodations.forEach((acc, idx) => {
                    const place = acc.place || '';
                    const hotelName = acc.package_a_hotel || acc.hotel || acc.package_b_hotel || '';

                    // Determine location enum
                    let loc = 'other';
                    const placeLower = (place + ' ' + hotelName).toLowerCase();
                    if (placeLower.includes('makkah') || placeLower.includes('mecca')) {
                        loc = 'makkah';
                    } else if (placeLower.includes('madinah') || placeLower.includes('medina')) {
                        loc = 'madinah';
                    } else if (placeLower.includes('azizia')) {
                        loc = 'azizia';
                    } else if (placeLower.includes('mina') || placeLower.includes('arafat')) {
                        loc = 'mina';
                    }

                    const checkIn = acc.check_in ? acc.check_in.substring(0, 10) : '';
                    const checkOut = acc.check_out ? acc.check_out.substring(0, 10) : '';
                    const hijriIn = acc.note || (checkIn ? gregorianToHijri(checkIn) : '');
                    const hijriOut = acc.sharing || (checkOut ? gregorianToHijri(checkOut) : '');
                    const mealPlan = acc.package_a_food_package || acc.food_package || acc.meal_plan || '';

                    let nights = 1;
                    if (checkIn && checkOut) {
                        const diffTime = Math.abs(new Date(checkOut) - new Date(checkIn));
                        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                        if (diffDays > 0) nights = diffDays;
                    } else if (acc.nights) {
                        nights = acc.nights;
                    } else if (acc.days) {
                        nights = acc.days;
                    }

                    const segmentTitle = place || (loc === 'makkah' ? 'Makkah Hotel' : (loc === 'madinah' ? 'Madinah Hotel' : (loc === 'azizia' ? 'Azizia Hotel' : 'Hotel / Stay')));
                    const extraNotes = [hijriIn, hijriOut, mealPlan, acc.sharing_type].filter(Boolean).join(' · ');

                    const html = `
                    <div class="hotel-block border rounded p-3 mb-3 bg-light-subtle">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                            <div>
                                <h6 class="text-primary mb-0 d-inline-block fw-bold">
                                    <i class="mdi mdi-hotel me-1"></i>${escapeHtml(segmentTitle)}
                                </h6>
                                ${extraNotes ? `<span class="badge bg-warning-subtle text-dark ms-2 border" style="font-size:11px;">${escapeHtml(extraNotes)}</span>` : ''}
                            </div>
                            <button type="button" class="btn btn-outline-danger btn-sm remove-hotel py-0 px-2" style="font-size:12px;">× Remove</button>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:12px;">Location / Place</label>
                                <select name="hotels[${idx}][location]" class="form-select form-select-sm hotel-loc-select">
                                    <option value="makkah" ${loc === 'makkah' ? 'selected' : ''}>Makkah</option>
                                    <option value="azizia" ${loc === 'azizia' ? 'selected' : ''}>Azizia</option>
                                    <option value="mina" ${loc === 'mina' ? 'selected' : ''}>Hajj Days (Mina / Arafat)</option>
                                    <option value="madinah" ${loc === 'madinah' ? 'selected' : ''}>Madinah</option>
                                    <option value="other" ${loc === 'other' ? 'selected' : ''}>Other</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold" style="font-size:12px;">Hotel / Building Name</label>
                                <select class="form-select form-select-sm hotel-crud-select mb-1">
                                    ${buildHotelOptions(loc, hotelName)}
                                </select>
                                <input type="text" name="hotels[${idx}][hotel_name]" class="form-control form-control-sm hotel-name-input"
                                       value="${escapeHtml(hotelName)}" placeholder="Hotel name">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:12px;">Nights</label>
                                <input type="number" name="hotels[${idx}][no_of_nights]" class="form-control form-control-sm"
                                       value="${nights}" min="1">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:12px;">Allotment Basis</label>
                                <select name="hotels[${idx}][allotment_basis]" class="form-select form-select-sm">
                                    <option value="room" selected>Room Basis</option>
                                    <option value="bed">Bed Basis</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:12px;">Room / Bed Type</label>
                                <select name="hotels[${idx}][room_type]" class="form-select form-select-sm">
                                    ${buildRoomTypeOptions('quad')}
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:12px;">Meal Plan</label>
                                <select name="hotels[${idx}][meal_plan]" class="form-select form-select-sm">
                                    ${getMealPlanOptionsHtml(mealPlan)}
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:12px;">Room Number</label>
                                <input type="text" name="hotels[${idx}][room_number]" class="form-control form-control-sm hotel-room-number-input"
                                       placeholder="e.g. 101, 204">
                                <div class="room-capacity-feedback mt-1 small"></div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:12px;">Room Gender</label>
                                <select name="hotels[${idx}][gender]" class="form-select form-select-sm">
                                    <option value="Any">Any / Mixed</option>
                                    <option value="Male">Male Room (Men)</option>
                                    <option value="Female">Female Room (Women)</option>
                                    <option value="Family">Family / Couple</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:12px;">No. of Rooms / Beds</label>
                                <input type="number" name="hotels[${idx}][no_of_rooms]" class="form-control form-control-sm"
                                       value="1" min="1">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:12px;">Check In (Gregorian & Hijri)</label>
                                <input type="text" name="hotels[${idx}][hijri_check_in]" class="form-control form-control-sm mb-1 text-primary fw-semibold hijri-input" placeholder="Hijri e.g. 22-ZILQAIDA" value="${escapeHtml(hijriIn)}">
                                <input type="date" name="hotels[${idx}][check_in]" class="form-control form-control-sm"
                                       value="${checkIn}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:12px;">Check Out (Gregorian & Hijri)</label>
                                <input type="text" name="hotels[${idx}][hijri_check_out]" class="form-control form-control-sm mb-1 text-primary fw-semibold hijri-input" placeholder="Hijri e.g. 01-ZILHAJJ" value="${escapeHtml(hijriOut)}">
                                <input type="date" name="hotels[${idx}][check_out]" class="form-control form-control-sm"
                                       value="${checkOut}">
                            </div>
                        </div>
                    </div>`;
                    list.insertAdjacentHTML('beforeend', html);
                });
                hotelIdx = pkg.accommodations.length;
                initSearchableSelects('#hotelsList');
            }
        }

        function populateFlightsFromPackage(pkg) {
            if (!pkg) return;

            const depDate = document.getElementById('departure_date');
            const depFlight = document.getElementById('departure_flight');
            const depTime = document.getElementById('departure_time');
            const depAirline = document.getElementById('departure_airline');
            const depPnr = document.getElementById('departure_pnr');

            const arrDate = document.getElementById('arrival_date');
            const arrFlight = document.getElementById('arrival_flight');
            const arrTime = document.getElementById('arrival_time');
            const arrAirline = document.getElementById('arrival_airline');
            const arrPnr = document.getElementById('arrival_pnr');

            const flights = pkg.transport_flights || pkg.transportFlights || [];

            if (flights.length > 0) {
                const f1 = flights[0];
                if (f1) {
                    if (f1.departure_date && depDate) depDate.value = f1.departure_date.substring(0, 10);
                    if (f1.flight_no && depFlight) depFlight.value = f1.flight_no;
                    if (f1.departure_time && depTime) depTime.value = f1.departure_time.substring(0, 5);
                    if (f1.airline && depAirline) selectOrAddAirline(depAirline, f1.airline);
                    if (f1.pnr_no && depPnr) depPnr.value = f1.pnr_no;
                }

                const f2 = flights.length > 1 ? flights[flights.length - 1] : f1;
                if (f2) {
                    if (f2.arrival_date && arrDate) arrDate.value = f2.arrival_date.substring(0, 10);
                    else if (f2.departure_date && arrDate && flights.length > 1) arrDate.value = f2.departure_date.substring(0, 10);
                    if (f2.flight_no && arrFlight) arrFlight.value = f2.flight_no;
                    if (f2.arrival_time && arrTime) arrTime.value = f2.arrival_time.substring(0, 5);
                    else if (f2.departure_time && arrTime && flights.length > 1) arrTime.value = f2.departure_time.substring(0, 5);
                    if (f2.airline && arrAirline) selectOrAddAirline(arrAirline, f2.airline);
                    if (f2.pnr_no && arrPnr) arrPnr.value = f2.pnr_no;
                }
            } else {
                if (pkg.accommodations && pkg.accommodations.length > 0) {
                    const firstAcc = pkg.accommodations[0];
                    const lastAcc = pkg.accommodations[pkg.accommodations.length - 1];

                    if (firstAcc && firstAcc.check_in && depDate && !depDate.value) {
                        depDate.value = firstAcc.check_in.substring(0, 10);
                    }
                    if (lastAcc && lastAcc.check_out && arrDate && !arrDate.value) {
                        arrDate.value = lastAcc.check_out.substring(0, 10);
                    }
                }

                // Fallback for valid_from and valid_until (common in Umrah packages)
                if (depDate && !depDate.value && pkg.valid_from) {
                    depDate.value = pkg.valid_from.substring(0, 10);
                }
                if (arrDate && !arrDate.value && pkg.valid_until) {
                    arrDate.value = pkg.valid_until.substring(0, 10);
                }
            }
        }

        function populateTransportsFromPackage(pkg) {
            const list = document.getElementById('routesList');
            if (!list) return;

            const transports = pkg.transports || [];
            if (transports.length > 0) {
                list.innerHTML = '';
                transports.forEach((t, idx) => {
                    const route = t.route || '';
                    let tType = 'bus';
                    const rawType = ((t.type || '') + ' ' + (t.vehicle || '')).toLowerCase();
                    if (rawType.includes('train')) tType = 'train';
                    else if (rawType.includes('car') || rawType.includes('private')) tType = 'private_car';
                    else if (rawType.includes('taxi')) tType = 'taxi';
                    else if (rawType.includes('van')) tType = 'shared_van';

                    const notes = [t.vehicle, t.type].filter(Boolean).join(' - ');

                    const html = `
                    <div class="route-block border rounded p-3 mb-2 bg-light-subtle">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-primary fw-semibold small">
                                <i class="mdi mdi-bus me-1"></i>Route Segment #${idx + 1}
                            </span>
                            ${idx > 0 ? '<button type="button" class="btn btn-outline-danger btn-sm remove-route py-0 px-2" style="font-size:12px;">×</button>' : ''}
                        </div>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label" style="font-size:12px;">Route (Travel Sector)</label>
                                <select name="transports[${idx}][route]" class="form-select form-select-sm route-select" data-placeholder="-- Select Route or Type Custom --">
                                    ${getRouteOptionsHtml(route)}
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" style="font-size:12px;">Transport Type (Vehicle)</label>
                                <select name="transports[${idx}][transport_type]" class="form-select form-select-sm">
                                    ${getVehicleOptionsHtml(tType)}
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Notes</label>
                                <input type="text" name="transports[${idx}][notes]" class="form-control form-control-sm"
                                       value="${escapeHtml(notes)}" placeholder="Optional">
                            </div>
                        </div>
                    </div>`;
                    list.insertAdjacentHTML('beforeend', html);
                });
                routeIdx = transports.length;
                initSearchableSelects('#routesList');
            } else {
                list.innerHTML = '';
                routeIdx = 0;
            }
        }

        packageSelect.addEventListener('change', function() {
            const pkgId = parseInt(this.value);
            const pkg = packagesData.find(p => p.id === pkgId);

            if (pkg) {
                let pkgCode = pkg.next_booking_code || pkg.code || pkg.package_number || 'AZ 01';
                const codeDisplay = document.getElementById('package_code_display');
                if (codeDisplay) codeDisplay.value = pkgCode;

                const bookingCodeInput = document.getElementById('booking_code_input');
                if (bookingCodeInput) bookingCodeInput.value = pkgCode;

                // Sync all person hidden HB / booking code inputs
                document.querySelectorAll('.person-hb-input').forEach(inp => {
                    inp.value = pkgCode;
                });
                if (typeof syncAllHbNumbers === 'function') {
                    syncAllHbNumbers(pkgCode);
                }

                const previewCodeBadge = document.getElementById('preview_pkg_code');
                if (previewCodeBadge) previewCodeBadge.textContent = pkgCode ? 'CODE: ' + pkgCode : 'CODE: —';

                const previewCodeText = document.getElementById('preview_pkg_code_text');
                if (previewCodeText) previewCodeText.textContent = pkgCode || '—';

                // Real-time sequential booking code query
                fetch(`{{ route('booking.next-package-code') }}?package_id=${pkgId}&exclude_booking_id={{ $booking->id }}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data && data.code) {
                            pkgCode = data.code;
                            if (codeDisplay) codeDisplay.value = pkgCode;
                            if (bookingCodeInput) bookingCodeInput.value = pkgCode;
                            document.querySelectorAll('.person-hb-input').forEach(inp => {
                                inp.value = pkgCode;
                            });
                            if (typeof syncAllHbNumbers === 'function') {
                                syncAllHbNumbers(pkgCode);
                            }
                            if (previewCodeBadge) previewCodeBadge.textContent = 'CODE: ' + pkgCode;
                            if (previewCodeText) previewCodeText.textContent = pkgCode;
                        }
                    })
                    .catch(() => {});

                // Auto populate package default cost if currently empty or 0
                const currentCost = parseFloat(packageCostInput.value) || 0;
                const defaultPrice = Number(pkg.adult_pkr || pkg.maktab_c_quad_pkr || pkg.price_sharing || pkg.price_quad || 0);
                if (currentCost === 0 && defaultPrice > 0) {
                    packageCostInput.value = defaultPrice.toFixed(2);
                }
                calcTotal();

                packageInfoCard.classList.remove('d-none');
                packageNameInput.value = pkg.package_title || pkg.name || '';
                packageYearInput.value = pkg.year || pkg.gregorian_year || (new Date()).getFullYear();

                document.getElementById('preview_pkg_stay').textContent = pkg.stay_type || 'PACKAGE';
                syncCampCategoryPreview();
                document.getElementById('preview_pkg_duration').textContent = pkg.stay_duration || (pkg.days ? pkg.days + ' Days' : '—');
                document.getElementById('preview_pkg_sectors').textContent = (pkg.departure_sector || 'KHI') + ' ➔ ' + (pkg.arrival_sector || 'JED/MED');
                document.getElementById('preview_pkg_qurbani').textContent = pkg.qurbani_status || 'Not Included (Nusuk Masar)';

                // Auto select camp
                if (campSelect) {
                    let chosenCamp = 'Maktab C (Zone 5)';
                    const maktabName = (pkg.maktab || '').toUpperCase();
                    if (maktabName.includes('VIP')) {
                        chosenCamp = 'VIP Mina Camp';
                    } else if (maktabName.includes('STANDARD')) {
                        chosenCamp = 'Standard Camp';
                    }
                    campSelect.value = chosenCamp;
                    $(campSelect).val(chosenCamp).trigger('change.select2').trigger('change');
                    syncCampCategoryPreview();
                    updateMaktabCardsVisibility();
                }

                if (qurbaniOption) {
                    let chosenQurbani = 'not_included';
                    const qs = (pkg.qurbani_status || '').toLowerCase();
                    if (qs.includes('included') && !qs.includes('not')) {
                        chosenQurbani = 'included';
                    } else if (qs.includes('separate') || qs.includes('add-on')) {
                        chosenQurbani = 'separate_request';
                    }
                    qurbaniOption.value = chosenQurbani;
                    $(qurbaniOption).val(chosenQurbani).trigger('change');
                }

                if (pkg.qurbani_charges && Number(pkg.qurbani_charges) > 0) {
                    pkgQurbaniPerHeadRate = Number(pkg.qurbani_charges);
                    const pax = parseInt(document.getElementById('no_of_pax').value) || 1;
                    qurbaniQty.value = pax;
                    qurbaniCharges.value = (pkgQurbaniPerHeadRate * pax).toFixed(2);
                } else {
                    pkgQurbaniPerHeadRate = 0;
                }

                updateBrochureRates(pkg);

                // 🌟 AUTO SELECT HOTELS, FLIGHTS & TRANSPORTS FROM PACKAGE 🌟
                populateHotelsFromPackage(pkg);
                populateFlightsFromPackage(pkg);
                populateTransportsFromPackage(pkg);
            } else {
                const codeDisplay = document.getElementById('package_code_display');
                if (codeDisplay) codeDisplay.value = '';

                const previewCodeBadge = document.getElementById('preview_pkg_code');
                if (previewCodeBadge) previewCodeBadge.textContent = 'CODE: —';

                const previewCodeText = document.getElementById('preview_pkg_code_text');
                if (previewCodeText) previewCodeText.textContent = '—';

                packageInfoCard.classList.add('d-none');
                updateBrochureRates(null);
            }

            calcTotal();
        });

        // ═══════════════════════════════════════
        // PACKAGE TYPE FILTERING (HAJJ vs UMRAH)
        // ═══════════════════════════════════════
        function filterPackagesByType(type) {
            type = (type || 'hajj').toLowerCase();
            const select = document.getElementById('packageSelect');
            if (!select) return;

            const currentVal = parseInt(select.value) || 0;
            let currentValValid = false;

            Array.from(select.options).forEach(opt => {
                if (!opt.value) return; // placeholder option
                const optType = (opt.dataset.type || 'hajj').toLowerCase();
                if (optType === type) {
                    opt.hidden = false;
                    opt.disabled = false;
                    if (parseInt(opt.value) === currentVal) {
                        currentValValid = true;
                    }
                } else {
                    opt.hidden = true;
                    opt.disabled = true;
                }
            });

            // Update hint text
            const hint = document.getElementById('pkg_filter_hint');
            if (hint) {
                const count = Array.from(select.options).filter(o => o.value && (o.dataset.type || 'hajj').toLowerCase() === type).length;
                hint.textContent = `Showing ${count} ${type.toUpperCase()} package(s).`;
            }

            // If previously selected package belongs to the other type, clear it!
            if (!currentValValid && currentVal) {
                select.value = '';
                $(select).val('').trigger('change');
            } else {
                $(select).trigger('change.select2');
            }

            // Toggle Hajj-only sections: Camp & Qurbani
            const campSection = document.getElementById('tab-camp-qurbani');
            const campNavLink = document.querySelector('a[href="#tab-camp-qurbani"]');
            if (type === 'umrah') {
                if (campSection) campSection.style.display = 'none';
                if (campNavLink) campNavLink.style.display = 'none';
                const campSelect = document.getElementById('campSelect');
                if (campSelect) { campSelect.value = ''; $(campSelect).trigger('change.select2'); }
                const qurbaniOption = document.getElementById('qurbani_option');
                if (qurbaniOption) { qurbaniOption.value = 'not_included'; $(qurbaniOption).trigger('change.select2'); }
            } else {
                if (campSection) campSection.style.display = '';
                if (campNavLink) campNavLink.style.display = '';
            }
        }

        // Initialize package type on load
        const initialPkgType = '{{ $packageType ?? ($booking->package_type ?? "hajj") }}';
        filterPackagesByType(initialPkgType);

        // ═══════════════════════════════════════
        // BUILD PERSON ROWS (WITH FULL DETAILS)
        // ═══════════════════════════════════════
        function buildPersonRow(idx, isFirst = false) {
            const companyMode = isCompanyMode();
            const label = isFirst ?
                (companyMode ? 'Main Passenger' : 'Main Passenger (Client)') :
                `Passenger ${idx + 1}`;

            const clientDropdown = (isFirst && !companyMode) ? `
                <div class="col-md-12 mb-2">
                    <label class="form-label" style="font-size:12px;">Select Client to auto-fill (Optional)</label>
                    <select class="form-select form-select-sm person-client-select" data-idx="${idx}" onchange="fillPersonFromClient(this, ${idx})">
                        ${buildClientOptions('')}
                    </select>
                </div>` : '';

            return `
            <div class="person-card" id="person_card_${idx}">
                <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                    <strong class="text-primary" style="font-size:13px;">
                        <i class="mdi mdi-account me-1"></i><span class="person-title-text">${label}</span>
                    </strong>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-muted border person-badge">Person #${idx + 1}</span>
                        <button type="button" class="btn btn-outline-danger btn-xs py-0 px-2 btn-remove-person" onclick="removePersonCard(this)" title="Remove this person from booking">
                            <i class="mdi mdi-delete-outline me-1"></i>Remove
                        </button>
                    </div>
                </div>
                <input type="hidden" name="persons[${idx}][room_number]" value="">
                <input type="hidden" name="persons[${idx}][room_type]" value="">
                <input type="hidden" name="persons[${idx}][hotel_name]" value="">
                <input type="hidden" name="persons[${idx}][location]" value="">
                <input type="hidden" name="persons[${idx}][room_gender]" value="">
                <div class="row g-2">
                    ${clientDropdown}
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Surname / Family Name</label>
                        <input type="text" name="persons[${idx}][surname]" id="person_surname_${idx}"
                               class="form-control form-control-sm" placeholder="e.g. Khan" oninput="updatePersonFullName(${idx})">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Given Name</label>
                        <input type="text" name="persons[${idx}][given_name]" id="person_given_name_${idx}"
                               class="form-control form-control-sm" placeholder="e.g. Muhammad" oninput="updatePersonFullName(${idx})">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Full Name</label>
                        <input type="text" name="persons[${idx}][full_name]" id="person_name_${idx}"
                               class="form-control form-control-sm" placeholder="Muhammad Khan" oninput="onPersonManualName(${idx})">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Husband / Father Name</label>
                        <input type="text" name="persons[${idx}][father_name]" id="person_father_name_${idx}"
                               class="form-control form-control-sm" placeholder="Husband or Father Name">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Date of Birth</label>
                        <input type="date" name="persons[${idx}][dob]" id="person_dob_${idx}"
                               class="form-control form-control-sm" onchange="syncVisas()">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Passport #</label>
                        <input type="text" name="persons[${idx}][passport_number]" id="person_passport_${idx}"
                               class="form-control form-control-sm" placeholder="Passport #" oninput="onPersonPassportInput(${idx})">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Date of Issue</label>
                        <input type="date" name="persons[${idx}][date_of_issue]" id="person_passport_doi_${idx}"
                               class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Passport Expiry Date</label>
                        <input type="date" name="persons[${idx}][passport_expiry_date]" id="person_passport_exp_${idx}"
                               class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">CNIC</label>
                        <input type="text" name="persons[${idx}][cnic]" id="person_cnic_${idx}"
                               class="form-control form-control-sm" placeholder="XXXXX-XXXXXXX-X">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Gender</label>
                        <select name="persons[${idx}][gender]" id="person_gender_${idx}" class="form-select form-select-sm">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Hajj ID</label>
                        <input type="text" name="persons[${idx}][hajj_id]" id="person_hajj_id_${idx}"
                               class="form-control form-control-sm" placeholder="e.g. BG001"
                               value="${(function() {
                                   if (!currentNextHajjId) return '';
                                   const num = parseInt(currentNextHajjId.replace(/\D/g, '')) || 1;
                                   return 'BG' + String(num + idx).padStart(3, '0');
                               })()}">
                    </div>
                    <input type="hidden" name="persons[${idx}][hb_number]" id="person_hb_number_${idx}"
                           class="person-hb-input" value="${document.getElementById('booking_code_input')?.value || currentHbNumber || ''}">
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Phone</label>
                        <input type="text" name="persons[${idx}][phone]" id="person_phone_${idx}"
                               class="form-control form-control-sm" placeholder="+92 300 0000000">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;"><i class="mdi mdi-camera text-primary me-1"></i>Pilgrim Photo</label>
                        <div class="d-flex align-items-center gap-2">
                            <input type="file" name="persons[${idx}][photo]" id="person_photo_${idx}"
                                   class="form-control form-control-sm" accept="image/*" onchange="previewPersonPhoto(this, ${idx})">
                            <div id="person_photo_preview_${idx}" class="flex-shrink-0" style="width:34px; height:34px; border-radius:4px; border:1px dashed #ced4da; display:flex; align-items:center; justify-content:center; overflow:hidden; background:#f8f9fa;">
                                <i class="mdi mdi-account text-muted fs-16"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;"><i class="mdi mdi-ticket-confirmation-outline text-info me-1"></i>Ticket Option</label>
                        <select name="persons[${idx}][ticket_status]" id="person_ticket_status_${idx}" class="form-select form-select-sm">
                            <option value="on_ticket" selected>On Ticket (With Ticket)</option>
                            <option value="without_ticket">Without Ticket</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;"><i class="mdi mdi-file-document-outline text-info me-1"></i>Passport Upload (Scan/PDF)</label>
                        <input type="file" name="persons[${idx}][passport_image]" id="person_passport_image_${idx}" class="form-control form-control-sm" accept="image/*,.pdf">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;"><i class="mdi mdi-hospital-box-outline text-warning me-1"></i>Medical Report (Scan/PDF)</label>
                        <input type="file" name="persons[${idx}][medical_document]" id="person_medical_document_${idx}" class="form-control form-control-sm" accept="image/*,.pdf">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;"><i class="mdi mdi-card-account-details-outline text-purple me-1"></i>ID (CNIC) Scan/PDF</label>
                        <input type="file" name="persons[${idx}][id_document]" id="person_id_document_${idx}" class="form-control form-control-sm" accept="image/*,.pdf">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;"><i class="mdi mdi-lock-outline text-danger me-1"></i>Portal / Nusuk Password</label>
                        <input type="text" name="persons[${idx}][portal_password]" id="person_portal_password_${idx}" class="form-control form-control-sm font-monospace" placeholder="e.g. Nusuk@123">
                    </div>
                </div>
            </div>`;
        }

        function previewPersonPhoto(input, idx) {
            const previewBox = document.getElementById(`person_photo_preview_${idx}`);
            if (input.files && input.files[0] && previewBox) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewBox.innerHTML = `<img src="${e.target.result}" style="width:100%; height:100%; object-fit:cover;">`;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function updatePersonFullName(idx) {
            const sName = (document.getElementById(`person_surname_${idx}`)?.value || '').trim();
            const gName = (document.getElementById(`person_given_name_${idx}`)?.value || '').trim();
            const fullEl = document.getElementById(`person_name_${idx}`);
            if (fullEl) {
                fullEl.value = [gName, sName].filter(Boolean).join(' ');
            }
            syncFlightPersons();
            syncVisas();
        }

        function onPersonManualName(idx) {
            syncFlightPersons();
            syncVisas();
        }

        function onPersonPassportInput(idx) {
            syncFlightPersons();
            syncVisas();
        }

        function fillPersonFromClient(sel, idx) {
            const opt = sel.options[sel.selectedIndex];
            document.getElementById(`person_passport_${idx}`).value = opt.dataset.passport || '';
            document.getElementById(`person_cnic_${idx}`).value = opt.dataset.cnic || '';
            document.getElementById(`person_phone_${idx}`).value = opt.dataset.phone || '';
            if (opt.dataset.dob) document.getElementById(`person_dob_${idx}`).value = opt.dataset.dob;
            if (opt.dataset.passportExp) document.getElementById(`person_passport_exp_${idx}`).value = opt.dataset.passportExp;
            if (opt.dataset.surname) document.getElementById(`person_surname_${idx}`).value = opt.dataset.surname;
            if (opt.dataset.givenName) document.getElementById(`person_given_name_${idx}`).value = opt.dataset.givenName;

            const id = parseInt(sel.value);
            const c = clientsData.find(x => x.id === id);
            if (c) {
                document.getElementById(`person_name_${idx}`).value = c.name;
            }
            syncFlightPersons();
            syncVisas();
        }

        function rebuildPersonsList(newPax) {
            const container = document.getElementById('personsList');
            const currentCards = container.querySelectorAll('.person-card');
            const currentCount = currentCards.length;

            if (newPax < currentCount) {
                for (let i = currentCount - 1; i >= newPax; i--) {
                    const card = document.getElementById('person_card_' + i);
                    if (card) card.remove();
                }
                return;
            }

            for (let i = currentCount; i < newPax; i++) {
                container.insertAdjacentHTML('beforeend', buildPersonRow(i, i === 0));
            }
            initSearchableSelects('#personsList');
        }

        // ═══════════════════════════════════════
        // REMOVE & ADD PERSON FUNCTIONS
        // ═══════════════════════════════════════
        function removePersonCard(btn) {
            const card = btn.closest('.person-card');
            if (!card) return;

            const container = document.getElementById('personsList');
            const allCards = container.querySelectorAll('.person-card');

            if (allCards.length <= 1) {
                alert('A booking must have at least 1 passenger. You cannot remove the only passenger.');
                return;
            }

            const nameInput = card.querySelector('input[name*="[full_name]"]');
            const pName = (nameInput && nameInput.value.trim()) ? nameInput.value.trim() : 'this passenger';

            if (!confirm(`Are you sure you want to remove "${pName}" from this booking?`)) {
                return;
            }

            card.remove();

            // Re-index remaining person cards
            reindexPersonCards();

            // Update No of Pax input and bar pax
            const remainingCards = container.querySelectorAll('.person-card');
            const newPax = remainingCards.length;
            
            const paxInput = document.getElementById('no_of_pax');
            if (paxInput) {
                paxInput.value = newPax;
                paxInput.dispatchEvent(new Event('input'));
            }
            const barPax = document.getElementById('bar_pax');
            if (barPax) {
                barPax.innerText = newPax;
            }

            // Sync other tabs
            if (typeof syncFlightPersons === 'function') syncFlightPersons();
            if (typeof syncVisas === 'function') syncVisas();
            if (typeof calcTotal === 'function') calcTotal();
        }

        function reindexPersonCards() {
            const container = document.getElementById('personsList');
            const cards = container.querySelectorAll('.person-card');
            const companyMode = isCompanyMode();

            cards.forEach((card, idx) => {
                card.id = 'person_card_' + idx;

                // Update title
                const isFirst = (idx === 0);
                const titleEl = card.querySelector('.person-title-text');
                if (titleEl) {
                    titleEl.innerText = isFirst 
                        ? (companyMode ? 'Main Passenger' : 'Main Passenger (Client)')
                        : `Passenger ${idx + 1}`;
                }

                // Update badge
                const badgeEl = card.querySelector('.person-badge');
                if (badgeEl) {
                    badgeEl.innerText = `Person #${idx + 1}`;
                }

                // Update input names and IDs for all elements inside this card
                card.querySelectorAll('input, select, textarea').forEach(input => {
                    if (input.name) {
                        input.name = input.name.replace(/persons\[\d+\]/, `persons[${idx}]`);
                    }
                    if (input.id) {
                        input.id = input.id.replace(/_\d+$/, `_${idx}`);
                    }
                    if (input.hasAttribute('data-idx')) {
                        input.setAttribute('data-idx', idx);
                    }
                    if (input.hasAttribute('oninput')) {
                        const oninput = input.getAttribute('oninput');
                        input.setAttribute('oninput', oninput.replace(/\(\d+\)/, `(${idx})`));
                    }
                    if (input.hasAttribute('onchange')) {
                        const onchange = input.getAttribute('onchange');
                        input.setAttribute('onchange', onchange.replace(/,\s*\d+\)/, `, ${idx})`));
                    }
                });
            });
        }

        document.getElementById('btnAddPerson')?.addEventListener('click', function() {
            const container = document.getElementById('personsList');
            const currentCount = container.querySelectorAll('.person-card').length;
            const newIdx = currentCount;
            container.insertAdjacentHTML('beforeend', buildPersonRow(newIdx, newIdx === 0));
            initSearchableSelects('#personsList');
            
            const paxInput = document.getElementById('no_of_pax');
            if (paxInput) {
                paxInput.value = newIdx + 1;
                paxInput.dispatchEvent(new Event('input'));
            }
            const barPax = document.getElementById('bar_pax');
            if (barPax) {
                barPax.innerText = newIdx + 1;
            }

            if (typeof syncFlightPersons === 'function') syncFlightPersons();
            if (typeof syncVisas === 'function') syncVisas();
            if (typeof calcTotal === 'function') calcTotal();
        });

        // ═══════════════════════════════════════
        // CONNECTING / ADDITIONAL FLIGHT SECTORS
        // ═══════════════════════════════════════
        let flightSectorIdx = 0;
        const savedFlightSectors = @json($booking->flight_sectors ?? []);
        const savedFlightPersons = @json($booking->flight_persons ?? []);

        function getAirlineOptionsHtml(selectedVal = '') {
            const depSelect = document.getElementById('departure_airline');
            if (!depSelect) return '<option value="">-- Select Airline --</option>';
            let html = '';
            Array.from(depSelect.options).forEach(opt => {
                const sel = (opt.value && opt.value === selectedVal) ? 'selected' : '';
                html += `<option value="${escapeHtml(opt.value)}" ${sel}>${escapeHtml(opt.textContent)}</option>`;
            });
            return html;
        }

        window.addFlightSector = function(data = {}) {
            const container = document.getElementById('flightSectorsList');
            if (!container) return;
            const idx = flightSectorIdx++;
            const label = data.label || 'Connecting Flight';
            const route = data.route || '';
            const date = data.date || '';
            const flightNo = data.flight_no || '';
            const time = data.time || '';
            const airline = data.airline || '';
            const pnr = data.pnr || '';

            container.insertAdjacentHTML('beforeend', `
            <div class="border rounded p-3 mb-3 bg-light-subtle flight-sector-card" id="flight_sector_${idx}">
                <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                    <strong class="text-primary" style="font-size:13px;">
                        <i class="mdi mdi-airplane-clock me-1"></i> Sector #${idx + 1}
                    </strong>
                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeFlightSector(${idx})">
                        <i class="mdi mdi-close"></i> Remove
                    </button>
                </div>
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:12px;">Sector Type</label>
                        <select name="flight_sectors[${idx}][label]" class="form-select form-select-sm">
                            <option value="Connecting Flight" ${label === 'Connecting Flight' ? 'selected' : ''}>Connecting Flight</option>
                            <option value="Transit / Layover" ${label === 'Transit / Layover' ? 'selected' : ''}>Transit / Layover</option>
                            <option value="Domestic Sector" ${label === 'Domestic Sector' ? 'selected' : ''}>Domestic Sector</option>
                            <option value="Return Connecting" ${label === 'Return Connecting' ? 'selected' : ''}>Return Connecting</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:12px;">Route (From → To)</label>
                        <input type="text" name="flight_sectors[${idx}][route]" class="form-control form-control-sm"
                               value="${escapeHtml(route)}" placeholder="e.g. ISB → DXB → JED">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:12px;">Date</label>
                        <input type="date" name="flight_sectors[${idx}][date]" class="form-control form-control-sm" value="${escapeHtml(date)}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:12px;">Flight #</label>
                        <input type="text" name="flight_sectors[${idx}][flight_no]" class="form-control form-control-sm"
                               value="${escapeHtml(flightNo)}" placeholder="e.g. EK-615">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:12px;">Time</label>
                        <input type="time" name="flight_sectors[${idx}][time]" class="form-control form-control-sm" value="${escapeHtml(time)}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:12px;">Airline</label>
                        <select name="flight_sectors[${idx}][airline]" class="form-select form-select-sm">
                            ${getAirlineOptionsHtml(airline)}
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:12px;">PNR / Ticket #</label>
                        <input type="text" name="flight_sectors[${idx}][pnr]" class="form-control form-control-sm"
                               value="${escapeHtml(pnr)}" placeholder="e.g. PNR123">
                    </div>
                </div>
            </div>`);
        };

        window.removeFlightSector = function(idx) {
            const el = document.getElementById(`flight_sector_${idx}`);
            if (el) el.remove();
        };

        if (Array.isArray(savedFlightSectors) && savedFlightSectors.length) {
            savedFlightSectors.forEach(sec => addFlightSector(sec));
        }

        // ═══════════════════════════════════════
        // FLIGHT PERSONS (PER PAX)
        // ═══════════════════════════════════════
        function syncFlightPersons() {
            const pax = parseInt(document.getElementById('no_of_pax').value) || 1;
            const list = document.getElementById('flightPersonsList');
            if (!list) return;

            const prev = {};
            list.querySelectorAll('input, select').forEach(inp => {
                if (inp.name) {
                    prev[inp.name] = inp.type === 'checkbox' ? inp.checked : inp.value;
                }
            });

            list.innerHTML = '';
            for (let i = 0; i < pax; i++) {
                const saved = savedFlightPersons[i] || {};
                const personName = prev[`flight_persons[${i}][name]`] ?? saved.name ?? (document.getElementById(`person_name_${i}`)?.value || `Passenger ${i + 1}`);
                const personPass = prev[`flight_persons[${i}][passport]`] ?? saved.passport ?? (document.getElementById(`person_passport_${i}`)?.value || '');
                const depTicket = prev[`flight_persons[${i}][ticket]`] ?? saved.ticket ?? '';
                const retTicket = prev[`flight_persons[${i}][return_ticket]`] ?? saved.return_ticket ?? '';
                const paxPnr = prev[`flight_persons[${i}][pnr]`] ?? saved.pnr ?? '';
                const hasCustom = prev[`flight_persons[${i}][has_custom_flight]`] !== undefined
                    ? !!prev[`flight_persons[${i}][has_custom_flight]`]
                    : !!saved.has_custom_flight;

                list.insertAdjacentHTML('beforeend', `
                <div class="border rounded p-3 mb-2 bg-light-subtle">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <strong class="text-primary" style="font-size:13px;">
                            <i class="mdi mdi-account-outline me-1"></i> Pax ${i + 1}: ${escapeHtml(personName)}
                        </strong>
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   id="pax_custom_flight_chk_${i}"
                                   name="flight_persons[${i}][has_custom_flight]" value="1"
                                   ${hasCustom ? 'checked' : ''}
                                   onchange="togglePaxCustomFlight(${i}, this.checked)">
                            <label class="form-check-label text-muted" style="font-size:12px;" for="pax_custom_flight_chk_${i}">
                                Different / Custom Flight
                            </label>
                        </div>
                    </div>
                    <div class="row g-2 mt-1">
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:12px;">Passenger Name</label>
                            <input type="text" name="flight_persons[${i}][name]" class="form-control form-control-sm"
                                   value="${escapeHtml(personName)}" placeholder="Name on ticket">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" style="font-size:12px;">Passport #</label>
                            <input type="text" name="flight_persons[${i}][passport]" class="form-control form-control-sm"
                                   value="${escapeHtml(personPass)}" placeholder="Passport #">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" style="font-size:12px;">Departure Ticket / Seat</label>
                            <input type="text" name="flight_persons[${i}][ticket]" class="form-control form-control-sm"
                                   value="${escapeHtml(depTicket)}" placeholder="e.g. 24A / TKT">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:12px;">Return / Connecting Ticket</label>
                            <input type="text" name="flight_persons[${i}][return_ticket]" class="form-control form-control-sm"
                                   value="${escapeHtml(retTicket)}" placeholder="e.g. 18C / TKT">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" style="font-size:12px;">PNR / Ref #</label>
                            <input type="text" name="flight_persons[${i}][pnr]" class="form-control form-control-sm"
                                   value="${escapeHtml(paxPnr)}" placeholder="e.g. ABC123">
                        </div>
                    </div>

                    {{-- CUSTOM FLIGHT FOR THIS PAX --}}
                    <div id="pax_custom_flight_box_${i}" class="mt-3 pt-2 border-top ${hasCustom ? '' : 'd-none'}">
                        <div class="row g-2 mb-2">
                            <div class="col-12"><small class="fw-bold text-primary">Custom Departure (Pax ${i + 1})</small></div>
                            <div class="col-md-2">
                                <label class="form-label" style="font-size:11px;">Dep Date</label>
                                <input type="date" name="flight_persons[${i}][departure_date]" class="form-control form-control-sm" value="${escapeHtml(prev[`flight_persons[${i}][departure_date]`] ?? saved.departure_date ?? '')}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" style="font-size:11px;">Dep Flight #</label>
                                <input type="text" name="flight_persons[${i}][departure_flight]" class="form-control form-control-sm" value="${escapeHtml(prev[`flight_persons[${i}][departure_flight]`] ?? saved.departure_flight ?? '')}" placeholder="e.g. SV-701">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" style="font-size:11px;">Dep Time</label>
                                <input type="time" name="flight_persons[${i}][departure_time]" class="form-control form-control-sm" value="${escapeHtml(prev[`flight_persons[${i}][departure_time]`] ?? saved.departure_time ?? '')}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:11px;">Dep Airline</label>
                                <select name="flight_persons[${i}][departure_airline]" class="form-select form-select-sm">${getAirlineOptionsHtml(prev[`flight_persons[${i}][departure_airline]`] ?? saved.departure_airline ?? '')}</select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:11px;">Dep PNR</label>
                                <input type="text" name="flight_persons[${i}][departure_pnr]" class="form-control form-control-sm" value="${escapeHtml(prev[`flight_persons[${i}][departure_pnr]`] ?? saved.departure_pnr ?? '')}" placeholder="PNR">
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-12"><small class="fw-bold text-primary">Custom Return / Arrival (Pax ${i + 1})</small></div>
                            <div class="col-md-2">
                                <label class="form-label" style="font-size:11px;">Arr Date</label>
                                <input type="date" name="flight_persons[${i}][arrival_date]" class="form-control form-control-sm" value="${escapeHtml(prev[`flight_persons[${i}][arrival_date]`] ?? saved.arrival_date ?? '')}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" style="font-size:11px;">Arr Flight #</label>
                                <input type="text" name="flight_persons[${i}][arrival_flight]" class="form-control form-control-sm" value="${escapeHtml(prev[`flight_persons[${i}][arrival_flight]`] ?? saved.arrival_flight ?? '')}" placeholder="e.g. SV-702">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" style="font-size:11px;">Arr Time</label>
                                <input type="time" name="flight_persons[${i}][arrival_time]" class="form-control form-control-sm" value="${escapeHtml(prev[`flight_persons[${i}][arrival_time]`] ?? saved.arrival_time ?? '')}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:11px;">Arr Airline</label>
                                <select name="flight_persons[${i}][arrival_airline]" class="form-select form-select-sm">${getAirlineOptionsHtml(prev[`flight_persons[${i}][arrival_airline]`] ?? saved.arrival_airline ?? '')}</select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:11px;">Arr PNR</label>
                                <input type="text" name="flight_persons[${i}][arrival_pnr]" class="form-control form-control-sm" value="${escapeHtml(prev[`flight_persons[${i}][arrival_pnr]`] ?? saved.arrival_pnr ?? '')}" placeholder="PNR">
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2 mb-1">
                            <small class="fw-bold text-secondary">Connecting Flights (Pax ${i + 1})</small>
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px;" onclick="addPaxConnectingSector(${i})">
                                <i class="mdi mdi-plus"></i> Add Connecting
                            </button>
                        </div>
                        <div id="pax_connecting_list_${i}"></div>
                    </div>
                </div>`);

                if (Array.isArray(saved.sectors)) {
                    saved.sectors.forEach(sec => addPaxConnectingSector(i, sec));
                } else if (saved.sectors && typeof saved.sectors === 'object') {
                    Object.values(saved.sectors).forEach(sec => addPaxConnectingSector(i, sec));
                }
            }
        }

        window.togglePaxCustomFlight = function(paxIdx, isChecked) {
            const box = document.getElementById(`pax_custom_flight_box_${paxIdx}`);
            if (box) box.classList.toggle('d-none', !isChecked);
        };

        let paxSectorCounter = 0;
        window.addPaxConnectingSector = function(paxIdx, data = {}) {
            const container = document.getElementById(`pax_connecting_list_${paxIdx}`);
            if (!container) return;
            const sIdx = paxSectorCounter++;
            container.insertAdjacentHTML('beforeend', `
            <div class="border rounded p-2 mb-2 bg-white" id="pax_${paxIdx}_sec_${sIdx}">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <small class="fw-semibold text-primary">Connecting Sector</small>
                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" style="font-size:10px;" onclick="document.getElementById('pax_${paxIdx}_sec_${sIdx}')?.remove()">
                        <i class="mdi mdi-close"></i>
                    </button>
                </div>
                <div class="row g-2">
                    <div class="col-md-3">
                        <input type="text" name="flight_persons[${paxIdx}][sectors][${sIdx}][route]" class="form-control form-control-sm" value="${escapeHtml(data.route || '')}" placeholder="Route (e.g. ISB → DXB)">
                    </div>
                    <div class="col-md-2">
                        <input type="date" name="flight_persons[${paxIdx}][sectors][${sIdx}][date]" class="form-control form-control-sm" value="${escapeHtml(data.date || '')}">
                    </div>
                    <div class="col-md-2">
                        <input type="text" name="flight_persons[${paxIdx}][sectors][${sIdx}][flight_no]" class="form-control form-control-sm" value="${escapeHtml(data.flight_no || '')}" placeholder="Flight #">
                    </div>
                    <div class="col-md-2">
                        <input type="time" name="flight_persons[${paxIdx}][sectors][${sIdx}][time]" class="form-control form-control-sm" value="${escapeHtml(data.time || '')}">
                    </div>
                    <div class="col-md-3">
                        <select name="flight_persons[${paxIdx}][sectors][${sIdx}][airline]" class="form-select form-select-sm">${getAirlineOptionsHtml(data.airline || '')}</select>
                    </div>
                </div>
            </div>`);
        };
        syncFlightPersons();

        // ═══════════════════════════════════════
        // VISA
        // ═══════════════════════════════════════
        function syncVisas() {
            const pax = parseInt(document.getElementById('no_of_pax').value) || 1;
            const list = document.getElementById('visasList');
            if (!list) return;
            list.innerHTML = '';
            for (let i = 0; i < pax; i++) {
                const personName = document.getElementById(`person_name_${i}`)?.value || '';
                const personPass = document.getElementById(`person_passport_${i}`)?.value || '';
                const personDob = document.getElementById(`person_dob_${i}`)?.value || '';
                const v = existingVisas[i] || {};
                list.insertAdjacentHTML('beforeend', `
                <div class="visa-card" id="visa_card_${i}">
                    <strong class="text-warning" style="font-size:13px;">
                        <i class="mdi mdi-passport me-1"></i> Visa ${i + 1}: ${escapeHtml(personName || 'Passenger ' + (i + 1))}
                    </strong>
                    <div class="row g-2 mt-1">
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:12px;">Passport Number</label>
                            <input type="text" name="visas[${i}][passport_number]"
                                   class="form-control form-control-sm" value="${escapeHtml(personPass || v.passport_number || '')}" placeholder="Passport #">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:12px;">Full Name</label>
                            <input type="text" name="visas[${i}][given_name]"
                                   class="form-control form-control-sm" value="${escapeHtml(personName || v.given_name || '')}" placeholder="Full Name">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:12px;">Date of Birth</label>
                            <input type="date" name="visas[${i}][date_of_birth]" class="form-control form-control-sm" value="${escapeHtml(personDob || (v.date_of_birth ? v.date_of_birth.substring(0, 10) : ''))}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:12px;">Company</label>
                            <input type="text" name="visas[${i}][company]" class="form-control form-control-sm" value="${escapeHtml(v.company || '')}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:12px;">Send To</label>
                            <select name="visas[${i}][send_to]" class="form-select form-select-sm">
                                <option value="">-- Select --</option>
                                <option value="shirka"    ${v.send_to === 'shirka'    ? 'selected' : ''}>Shirka</option>
                                <option value="consulate" ${v.send_to === 'consulate' ? 'selected' : ''}>Consulate</option>
                                <option value="both"      ${v.send_to === 'both'      ? 'selected' : ''}>Both</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:12px;">Status</label>
                            <select name="visas[${i}][status]" class="form-select form-select-sm">
                                <option value="pending"   ${(v.status || 'pending') === 'pending'   ? 'selected' : ''}>Pending</option>
                                <option value="submitted" ${v.status === 'submitted' ? 'selected' : ''}>Submitted</option>
                                <option value="approved"  ${v.status === 'approved'  ? 'selected' : ''}>Approved</option>
                                <option value="rejected"  ${v.status === 'rejected'  ? 'selected' : ''}>Rejected</option>
                            </select>
                        </div>
                    </div>
                </div>`);
            }
            initSearchableSelects('#visasList');
        }

        // ═══════════════════════════════════════
        // NO OF PAX CHANGE
        // ═══════════════════════════════════════
        document.getElementById('no_of_pax').addEventListener('input', function() {
            const val = parseInt(this.value) || 1;
            if (qurbaniOption.value !== 'not_included' && pkgQurbaniPerHeadRate > 0) {
                qurbaniQty.value = val;
                qurbaniCharges.value = (pkgQurbaniPerHeadRate * val).toFixed(2);
            }
            rebuildPersonsList(val);
            syncFlightPersons();
            syncVisas();
            calcTotal();
        });

        // ═══════════════════════════════════════
        // DYNAMIC HOTELS
        // ═══════════════════════════════════════
        let hotelIdx = {{ $booking->hotels->count() ?: 2 }};

        document.getElementById('addHotel').addEventListener('click', function() {
            document.getElementById('hotelsList').insertAdjacentHTML('beforeend', `
                <div class="hotel-block border rounded p-3 mb-3 bg-light-subtle">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                        <h6 class="text-primary mb-0 fw-bold"><i class="mdi mdi-hotel me-1"></i>Additional Hotel</h6>
                        <button type="button" class="btn btn-outline-danger btn-sm remove-hotel py-0 px-2" style="font-size:12px;">× Remove</button>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" style="font-size:12px;">Location / Place</label>
                            <select name="hotels[${hotelIdx}][location]" class="form-select form-select-sm hotel-loc-select">
                                <option value="makkah">Makkah</option>
                                <option value="azizia">Azizia</option>
                                <option value="mina">Hajj Days (Mina / Arafat)</option>
                                <option value="madinah">Madinah</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" style="font-size:12px;">Hotel / Building Name</label>
                            <select class="form-select form-select-sm hotel-crud-select mb-1">
                                ${buildHotelOptions('makkah')}
                            </select>
                            <input type="text" name="hotels[${hotelIdx}][hotel_name]" class="form-control form-control-sm hotel-name-input" placeholder="Hotel name">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" style="font-size:12px;">Nights</label>
                            <input type="number" name="hotels[${hotelIdx}][no_of_nights]" class="form-control form-control-sm" value="1" min="1">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" style="font-size:12px;">Allotment Basis</label>
                            <select name="hotels[${hotelIdx}][allotment_basis]" class="form-select form-select-sm">
                                <option value="room" selected>Room Basis</option>
                                <option value="bed">Bed Basis</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" style="font-size:12px;">Room / Bed Type</label>
                            <select name="hotels[${hotelIdx}][room_type]" class="form-select form-select-sm">
                                ${buildRoomTypeOptions('quad')}
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" style="font-size:12px;">Meal Plan</label>
                            <select name="hotels[${hotelIdx}][meal_plan]" class="form-select form-select-sm">
                                ${getMealPlanOptionsHtml('')}
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" style="font-size:12px;">Room Number</label>
                            <input type="text" name="hotels[${hotelIdx}][room_number]" class="form-control form-control-sm hotel-room-number-input" placeholder="e.g. 101, 204">
                            <div class="room-capacity-feedback mt-1 small"></div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" style="font-size:12px;">Room Gender</label>
                            <select name="hotels[${hotelIdx}][gender]" class="form-select form-select-sm">
                                <option value="Any">Any / Mixed</option>
                                <option value="Male">Male Room (Men)</option>
                                <option value="Female">Female Room (Women)</option>
                                <option value="Family">Family / Couple</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" style="font-size:12px;">No. of Rooms / Beds</label>
                            <input type="number" name="hotels[${hotelIdx}][no_of_rooms]" class="form-control form-control-sm" value="1" min="1">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" style="font-size:12px;">Check In (Gregorian & Hijri)</label>
                            <input type="text" name="hotels[${hotelIdx}][hijri_check_in]" class="form-control form-control-sm mb-1 text-primary fw-semibold" placeholder="Hijri e.g. 22-ZILQAIDA">
                            <input type="date" name="hotels[${hotelIdx}][check_in]" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" style="font-size:12px;">Check Out (Gregorian & Hijri)</label>
                            <input type="text" name="hotels[${hotelIdx}][hijri_check_out]" class="form-control form-control-sm mb-1 text-primary fw-semibold" placeholder="Hijri e.g. 01-ZILHAJJ">
                            <input type="date" name="hotels[${hotelIdx}][check_out]" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>`);
            hotelIdx++;
            initSearchableSelects('#hotelsList');
        });

        document.getElementById('hotelsList').addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-hotel')) e.target.closest('.hotel-block').remove();
        });

        // ═══════════════════════════════════════
        // DYNAMIC ROUTES
        // ═══════════════════════════════════════
        let routeIdx = {{ $booking->transports->count() ?: 1 }};

        document.getElementById('addRoute').addEventListener('click', function() {
            document.getElementById('routesList').insertAdjacentHTML('beforeend', `
                <div class="route-block border rounded p-3 mb-2 bg-light-subtle">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-primary fw-semibold small">
                            <i class="mdi mdi-bus me-1"></i>Route Segment #${routeIdx + 1}
                        </span>
                        <button type="button" class="btn btn-outline-danger btn-sm remove-route py-0 px-2" style="font-size:12px;">×</button>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label" style="font-size:12px;">Route (Travel Sector)</label>
                            <select name="transports[${routeIdx}][route]" class="form-select form-select-sm route-select" data-placeholder="-- Select Route or Type Custom --">
                                ${getRouteOptionsHtml('')}
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" style="font-size:12px;">Transport Type (Vehicle)</label>
                            <select name="transports[${routeIdx}][transport_type]" class="form-select form-select-sm">
                                ${getVehicleOptionsHtml('')}
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size:12px;">Notes</label>
                            <input type="text" name="transports[${routeIdx}][notes]" class="form-control form-control-sm" placeholder="Notes">
                        </div>
                    </div>
                </div>`);
            routeIdx++;
            initSearchableSelects('#routesList');
        });

        document.getElementById('routesList').addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-route')) e.target.closest('.route-block').remove();
        });

        // ═══════════════════════════════════════
        // FINANCIAL CALCULATIONS
        // ═══════════════════════════════════════
        function calcTotal() {
            const pax = parseInt(document.getElementById('no_of_pax').value) || 1;
            const pkg = parseFloat(document.getElementById('package_cost').value) || 0;
            const visa = parseFloat(document.getElementById('visa_charges').value) || 0;
            const flight = parseFloat(document.getElementById('flight_charges').value) || 0;
            const flightLess = parseFloat(document.getElementById('flight_charges_less')?.value) || 0;
            const qurbani = parseFloat(document.getElementById('qurbani_charges')?.value) || 0;
            const commission = parseFloat(document.getElementById('commission')?.value) || 0;
            const other = parseFloat(document.getElementById('other_charges').value) || 0;
            const discount = parseFloat(document.getElementById('discount')?.value) || 0;
            const received = parseFloat(document.getElementById('total_received').value) || 0;

            const pkgTotal = pkg * pax;
            const subtotal = pkgTotal + visa + flight + qurbani + other;
            const total = Math.max(0, subtotal - discount - flightLess);
            const balance = total - received - transactionsPaid;

            document.getElementById('total_amount').value = total.toFixed(2);
            document.getElementById('balance').value = balance.toFixed(2);

            if (document.getElementById('bar_pax')) document.getElementById('bar_pax').textContent = pax;
            if (document.getElementById('bar_adult')) document.getElementById('bar_adult').textContent = pkgTotal.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('bar_visa')) document.getElementById('bar_visa').textContent = visa.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('bar_flight')) document.getElementById('bar_flight').textContent = flight.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('bar_flight_less')) document.getElementById('bar_flight_less').textContent = flightLess > 0 ? ('-' + flightLess.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})) : '0.00';
            if (document.getElementById('bar_qurbani')) document.getElementById('bar_qurbani').textContent = qurbani.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('bar_discount')) document.getElementById('bar_discount').textContent = discount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('bar_total')) document.getElementById('bar_total').textContent = total.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('bar_balance')) document.getElementById('bar_balance').textContent = balance.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});

            if (document.getElementById('sum_pax')) document.getElementById('sum_pax').textContent = pax;
            if (document.getElementById('sum_pkg')) document.getElementById('sum_pkg').textContent = pkgTotal.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('sum_commission')) document.getElementById('sum_commission').textContent = commission.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('sum_visa')) document.getElementById('sum_visa').textContent = visa.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('sum_flight')) document.getElementById('sum_flight').textContent = flight.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('sum_flight_less')) document.getElementById('sum_flight_less').textContent = flightLess > 0 ? ('-' + flightLess.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})) : '0.00';
            if (document.getElementById('sum_qurbani')) document.getElementById('sum_qurbani').textContent = qurbani.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('sum_other')) document.getElementById('sum_other').textContent = other.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('sum_discount')) document.getElementById('sum_discount').textContent = discount > 0 ? ('-' + discount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})) : '0.00';
            if (document.getElementById('sum_total')) document.getElementById('sum_total').textContent = total.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }

        document.querySelectorAll('.calc').forEach(el => el.addEventListener('input', calcTotal));

        document.addEventListener('DOMContentLoaded', function() {
            if (packageSelect.value) {
                const initialPkg = packagesData.find(p => p.id === parseInt(packageSelect.value));
                if (initialPkg) {
                    const codeDisplay = document.getElementById('package_code_display');
                    const bookingCodeInput = document.getElementById('booking_code_input');
                    const savedCode = (codeDisplay && codeDisplay.value) ? codeDisplay.value.trim() : (bookingCodeInput?.value || '');
                    const pkgCode = savedCode || initialPkg.code || initialPkg.package_number || '';
                    if (codeDisplay && !codeDisplay.value) codeDisplay.value = pkgCode;

                    const previewCodeBadge = document.getElementById('preview_pkg_code');
                    if (previewCodeBadge) previewCodeBadge.textContent = pkgCode ? 'CODE: ' + pkgCode : 'CODE: —';

                    const previewCodeText = document.getElementById('preview_pkg_code_text');
                    if (previewCodeText) previewCodeText.textContent = pkgCode || '—';

                    packageInfoCard.classList.remove('d-none');
                    document.getElementById('preview_pkg_stay').textContent = initialPkg.stay_type || 'PACKAGE';
                    syncCampCategoryPreview();
                    document.getElementById('preview_pkg_duration').textContent = initialPkg.stay_duration || (initialPkg.days ? initialPkg.days + ' Days' : '—');
                    document.getElementById('preview_pkg_sectors').textContent = (initialPkg.departure_sector || 'KHI') + ' ➔ ' + (initialPkg.arrival_sector || 'JED/MED');
                    document.getElementById('preview_pkg_qurbani').textContent = initialPkg.qurbani_status || 'Not Included (Nusuk Masar)';
                    updateBrochureRates(initialPkg);

                    // If booking has no hotels filled, auto populate from package
                    const hotelNameInputs = document.querySelectorAll('#hotelsList input.hotel-name-input');
                    const hasExistingHotels = Array.from(hotelNameInputs).some(inp => inp.value.trim() !== '');
                    if (!hasExistingHotels && initialPkg.accommodations && initialPkg.accommodations.length > 0) {
                        populateHotelsFromPackage(initialPkg);
                    }
                }
            }
            syncFlightPersons();
            syncVisas();
            calcTotal();

            // Run initial capacity check for already loaded hotel blocks
            document.querySelectorAll('.hotel-block').forEach(block => {
                checkHotelRoomCapacity(block);
            });
        });

        // ═══════════════════════════════════════
        // LIVE HOTEL ROOM CAPACITY CHECK
        // ═══════════════════════════════════════
        let capacityCheckTimeout = null;

        function checkHotelRoomCapacity(hotelBlock) {
            if (!hotelBlock) return;
            const hotelNameInput = hotelBlock.querySelector('.hotel-name-input');
            const roomNumberInput = hotelBlock.querySelector('.hotel-room-number-input');
            const roomTypeSelect = hotelBlock.querySelector('select[name*="[room_type]"]');
            const checkInInput = hotelBlock.querySelector('input[name*="[check_in]"]');
            const checkOutInput = hotelBlock.querySelector('input[name*="[check_out]"]');
            const feedbackDiv = hotelBlock.querySelector('.room-capacity-feedback');

            const locationSelect = hotelBlock.querySelector('select[name*="[location]"]');
            const location = locationSelect ? locationSelect.value : '';
            const hotelSelect = hotelBlock.querySelector('.hotel-crud-select');
            let hotelName = hotelNameInput ? hotelNameInput.value.trim() : '';
            if (!hotelName && hotelSelect && hotelSelect.value) {
                hotelName = hotelSelect.options[hotelSelect.selectedIndex]?.text?.split('(')[0]?.trim() || hotelSelect.value;
            }
            const roomNumber = roomNumberInput.value.trim();
            const roomType = roomTypeSelect ? roomTypeSelect.value : '';
            const checkIn = checkInInput ? checkInInput.value : '';
            const checkOut = checkOutInput ? checkOutInput.value : '';
            const bookingId = '{{ $booking->id ?? '' }}';

            if (!roomNumber || (!hotelName && !location)) {
                feedbackDiv.innerHTML = '';
                roomNumberInput.style.borderColor = '';
                roomNumberInput.style.borderWidth = '';
                roomNumberInput.style.backgroundColor = '';
                roomNumberInput.removeAttribute('data-is-full');
                return;
            }

            feedbackDiv.innerHTML = '<span class="text-muted small"><i class="mdi mdi-loading mdi-spin me-1"></i>Checking room status...</span>';

            const params = new URLSearchParams({
                hotel_name: hotelName,
                room_number: roomNumber,
                location: location,
                room_type: roomType,
                check_in: checkIn,
                check_out: checkOut,
                booking_id: bookingId
            });

            fetch(`{{ route('api.hotel-room.check-capacity') }}?${params.toString()}`)
                .then(res => res.json())
                .then(data => {
                    if (!data.success) {
                        feedbackDiv.innerHTML = '';
                        roomNumberInput.style.borderColor = '';
                        roomNumberInput.style.backgroundColor = '';
                        roomNumberInput.removeAttribute('data-is-full');
                        return;
                    }

                    if (data.is_full || data.is_overbooked) {
                        roomNumberInput.style.borderColor = '#dc3545';
                        roomNumberInput.style.borderWidth = '2px';
                        roomNumberInput.style.backgroundColor = '#fff5f5';
                        roomNumberInput.setAttribute('data-is-full', 'true');

                        feedbackDiv.innerHTML = `
                        <div class="alert alert-danger p-2 mt-2 mb-1 border-danger shadow-sm" style="font-size:12px; line-height:1.4;">
                            <div class="fw-bold text-danger d-flex align-items-center mb-1">
                                <i class="mdi mdi-alert-octagon fs-16 me-1"></i> ROOM IS FULL!
                            </div>
                            <div class="text-dark mb-2">${data.message}</div>
                            <div class="pt-1 border-top border-danger-subtle d-flex flex-wrap justify-content-between align-items-center gap-1">
                                <span class="text-muted small">To assign more pilgrims to this room:</span>
                                <a href="{{ route('report.rooming-list') }}" target="_blank" class="btn btn-xs btn-danger text-white py-0 px-2 fw-bold" style="font-size:11px;">
                                    <i class="mdi mdi-bed-empty me-1"></i> Increase Bed Capacity
                                </a>
                            </div>
                        </div>`;
                    } else if (data.occupied > 0) {
                        roomNumberInput.style.borderColor = '#ffc107';
                        roomNumberInput.style.borderWidth = '2px';
                        roomNumberInput.style.backgroundColor = '#fffdf0';
                        roomNumberInput.removeAttribute('data-is-full');

                        feedbackDiv.innerHTML = `
                        <div class="alert alert-warning p-2 mt-2 mb-1 border-warning" style="font-size:12px; line-height:1.4;">
                            <div class="fw-bold text-dark d-flex align-items-center mb-1">
                                <i class="mdi mdi-information me-1 text-warning"></i> Room Sharing Status:
                            </div>
                            <div class="text-dark">${data.message}</div>
                        </div>`;
                    } else {
                        roomNumberInput.style.borderColor = '#198754';
                        roomNumberInput.style.borderWidth = '1.5px';
                        roomNumberInput.style.backgroundColor = '#f0fff4';
                        roomNumberInput.removeAttribute('data-is-full');

                        feedbackDiv.innerHTML = `
                        <div class="text-success small mt-1 fw-bold">
                            <i class="mdi mdi-check-circle me-1"></i> ${data.message}
                        </div>`;
                    }
                })
                .catch(() => {
                    feedbackDiv.innerHTML = '';
                    roomNumberInput.removeAttribute('data-is-full');
                });
        }

        // ═══════════════════════════════════════
        // AUTOMATIC HOTEL NIGHTS & DATES RECALCULATION
        // ═══════════════════════════════════════
        function recalculateHotelNights(hotelBlock, source) {
            if (!hotelBlock) return;
            const checkInInput = hotelBlock.querySelector('input[name*="[check_in]"]');
            const checkOutInput = hotelBlock.querySelector('input[name*="[check_out]"]');
            const nightsInput = hotelBlock.querySelector('input[name*="[no_of_nights]"]');
            if (!checkInInput || !checkOutInput || !nightsInput) return;

            const inVal = checkInInput.value;
            const outVal = checkOutInput.value;

            if (source === 'check_in' || source === 'check_out') {
                if (inVal && outVal) {
                    const dIn = new Date(inVal + 'T00:00:00');
                    const dOut = new Date(outVal + 'T00:00:00');
                    if (!isNaN(dIn.getTime()) && !isNaN(dOut.getTime())) {
                        const diffTime = dOut.getTime() - dIn.getTime();
                        const diffDays = Math.round(diffTime / (1000 * 60 * 60 * 24));
                        if (diffDays > 0) {
                            nightsInput.value = diffDays;
                        } else if (source === 'check_in') {
                            // If check_in is on or after check_out, advance check_out
                            const n = Math.max(1, parseInt(nightsInput.value) || 1);
                            const nextOut = new Date(dIn);
                            nextOut.setDate(nextOut.getDate() + n);
                            const yyyy = nextOut.getFullYear();
                            const mm = String(nextOut.getMonth() + 1).padStart(2, '0');
                            const dd = String(nextOut.getDate()).padStart(2, '0');
                            checkOutInput.value = `${yyyy}-${mm}-${dd}`;
                            nightsInput.value = n;
                        } else {
                            nightsInput.value = 1;
                        }
                    }
                } else if (inVal && !outVal) {
                    const n = Math.max(1, parseInt(nightsInput.value) || 1);
                    const dIn = new Date(inVal + 'T00:00:00');
                    if (!isNaN(dIn.getTime())) {
                        dIn.setDate(dIn.getDate() + n);
                        const yyyy = dIn.getFullYear();
                        const mm = String(dIn.getMonth() + 1).padStart(2, '0');
                        const dd = String(dIn.getDate()).padStart(2, '0');
                        checkOutInput.value = `${yyyy}-${mm}-${dd}`;
                    }
                }
            } else if (source === 'nights') {
                const n = parseInt(nightsInput.value);
                if (n && n > 0 && inVal) {
                    const dIn = new Date(inVal + 'T00:00:00');
                    if (!isNaN(dIn.getTime())) {
                        dIn.setDate(dIn.getDate() + n);
                        const yyyy = dIn.getFullYear();
                        const mm = String(dIn.getMonth() + 1).padStart(2, '0');
                        const dd = String(dIn.getDate()).padStart(2, '0');
                        checkOutInput.value = `${yyyy}-${mm}-${dd}`;
                    }
                }
            }
        }

        const hotelsContainer = document.getElementById('hotelsList');
        if (hotelsContainer) {
            hotelsContainer.addEventListener('input', function(e) {
                const block = e.target.closest('.hotel-block');
                if (!block) return;

                if (e.target.name?.includes('[check_in]')) {
                    recalculateHotelNights(block, 'check_in');
                } else if (e.target.name?.includes('[check_out]')) {
                    recalculateHotelNights(block, 'check_out');
                } else if (e.target.name?.includes('[no_of_nights]')) {
                    recalculateHotelNights(block, 'nights');
                }

                if (e.target.classList.contains('hotel-room-number-input') || 
                    e.target.classList.contains('hotel-name-input') || 
                    e.target.name?.includes('[check_in]') || 
                    e.target.name?.includes('[check_out]')) {
                    clearTimeout(capacityCheckTimeout);
                    capacityCheckTimeout = setTimeout(() => checkHotelRoomCapacity(block), 400);
                }
            });

            hotelsContainer.addEventListener('change', function(e) {
                const block = e.target.closest('.hotel-block');
                if (!block) return;

                if (e.target.name?.includes('[check_in]')) {
                    recalculateHotelNights(block, 'check_in');
                } else if (e.target.name?.includes('[check_out]')) {
                    recalculateHotelNights(block, 'check_out');
                } else if (e.target.name?.includes('[no_of_nights]')) {
                    recalculateHotelNights(block, 'nights');
                }

                if (e.target.classList.contains('hotel-crud-select') || 
                    e.target.name?.includes('[room_type]') ||
                    e.target.name?.includes('[check_in]') ||
                    e.target.name?.includes('[check_out]')) {
                    clearTimeout(capacityCheckTimeout);
                    capacityCheckTimeout = setTimeout(() => checkHotelRoomCapacity(block), 200);
                }
            });
        }

        // Initialize and check initial rooms and nights on page load
        document.querySelectorAll('#hotelsList .hotel-block').forEach(b => {
            recalculateHotelNights(b, 'check_in');
            checkHotelRoomCapacity(b);
        });

        // Form Submit Check for Full Rooms - STRICT HARD BLOCK
        const mainBookingForm = document.querySelector('form[action*="booking"]');
        if (mainBookingForm) {
            mainBookingForm.addEventListener('submit', function(e) {
                // 1. Validate Client / Company
                const forClientRadio = document.getElementById('for_client');
                const forCompanyRadio = document.getElementById('for_company');
                const clientSelectEl = document.getElementById('clientSelect');
                const companySelectEl = document.getElementById('companySelect');

                if (forClientRadio && forClientRadio.checked) {
                    if (!clientSelectEl || !clientSelectEl.value) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        scrollToSection('tab-details');
                        alert('⚠️ Please select a Client before updating the booking.');
                        if ($(clientSelectEl).data('select2')) {
                            $(clientSelectEl).select2('open');
                        } else {
                            clientSelectEl.focus();
                        }
                        return false;
                    }
                } else if (forCompanyRadio && forCompanyRadio.checked) {
                    if (!companySelectEl || !companySelectEl.value) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        scrollToSection('tab-details');
                        alert('⚠️ Please select a Company before updating the booking.');
                        if ($(companySelectEl).data('select2')) {
                            $(companySelectEl).select2('open');
                        } else {
                            companySelectEl.focus();
                        }
                        return false;
                    }
                }

                // 2. Validate Pax
                const paxInput = document.getElementById('no_of_pax');
                if (paxInput && (parseInt(paxInput.value) || 0) < 1) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    scrollToSection('tab-details');
                    alert('⚠️ No of Pax must be at least 1.');
                    paxInput.focus();
                    return false;
                }

                // 2b. Validate Care Of (Required)
                const careOfInput = document.getElementById('care_of');
                if (careOfInput && !careOfInput.value.trim()) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    scrollToSection('tab-details');
                    alert('⚠️ Please enter Care Of (Guardian / Agent) before updating the booking.');
                    careOfInput.focus();
                    return false;
                }

                // 3. Form Submit Check for Full Rooms - STRICT HARD BLOCK
                const fullRoomInputs = document.querySelectorAll('.hotel-room-number-input[data-is-full="true"]');
                if (fullRoomInputs.length > 0) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    let roomList = [];
                    fullRoomInputs.forEach(inp => {
                        const val = inp.value.trim();
                        if (val) roomList.push(val);
                    });
                    
                    alert(`⛔ BOOKING BLOCKED: Room ${roomList.join(', ')} is FULL!\n\nYou cannot save this booking because the selected room has reached maximum bed capacity.\n\nPlease choose a different room or increase the bed capacity in the Rooming List report before proceeding.`);
                    
                    scrollToSection('tab-hotel');
                    fullRoomInputs[0].focus();
                    return false;
                }

                // Visual feedback on valid submit
                const submitBtn = mainBookingForm.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin me-1"></i> Updating Booking...';
                }
            });
        }

        // Tab switch handler: ensure Select2 adjusts properly inside the activated tab
        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
            const target = $(e.target).attr('href');
            if (target) {
                initSearchableSelects(target);
                $(target).find('.select2.select2-container').css('width', '100%');
            }
        });

        // Live auto-calculation of Hijri dates and nights on Gregorian date change
        $(document).on('input change', 'input[type="date"][name*="[check_in]"]', function() {
            const block = $(this).closest('.hotel-block, .row');
            const hijriIn = block.find('input[name*="[hijri_check_in]"]');
            if (hijriIn.length && this.value) {
                hijriIn.val(gregorianToHijri(this.value));
            }
            const checkOutVal = block.find('input[type="date"][name*="[check_out]"]').val();
            if (this.value && checkOutVal) {
                const diffTime = Math.abs(new Date(checkOutVal) - new Date(this.value));
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                if (diffDays > 0) {
                    block.find('input[name*="[no_of_nights]"]').val(diffDays);
                }
            }
        });

        $(document).on('input change', 'input[type="date"][name*="[check_out]"]', function() {
            const block = $(this).closest('.hotel-block, .row');
            const hijriOut = block.find('input[name*="[hijri_check_out]"]');
            if (hijriOut.length && this.value) {
                hijriOut.val(gregorianToHijri(this.value));
            }
            const checkInVal = block.find('input[type="date"][name*="[check_in]"]').val();
            if (checkInVal && this.value) {
                const diffTime = Math.abs(new Date(this.value) - new Date(checkInVal));
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                if (diffDays > 0) {
                    block.find('input[name*="[no_of_nights]"]').val(diffDays);
                }
            }
        });

        // Initialize searchable Select2 dropdowns on entire form
        $(document).ready(function() {
            initSearchableSelects('#bookingForm');
        });

        // Auto-focus search input when Select2 dropdown opens
        $(document).on('select2:open', function() {
            setTimeout(function() {
                const searchInput = document.querySelector('.select2-container--open .select2-search__field');
                if (searchInput) {
                    searchInput.focus();
                }
            }, 10);
        });

        // Ensure Select2 selection dispatches native change event
        $(document).on('select2:select select2:unselect select2:clear', 'select', function() {
            this.dispatchEvent(new Event('change', { bubbles: true }));
        });
    </script>
            </div>
        </div>
    </div>
@endsection
