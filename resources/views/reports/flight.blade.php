@extends('layout.master')
@section('title', 'Booking Flight Report & Schedule')

@section('content')
<style>
    /* Official Manifest Table Styling matching Rooming, Maktab & Check-In Reports */
    .manifest-table {
        border-collapse: collapse;
        width: 100%;
        background-color: #ffffff;
        font-family: Arial, sans-serif;
    }
    .manifest-table th {
        background-color: #f8fafc;
        color: #000;
        font-weight: 800;
        font-size: 13.5px;
        text-align: center;
        vertical-align: middle;
        padding: 9px 6px;
        border: 2px solid #000000 !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .manifest-table td {
        padding: 8px 6px;
        vertical-align: middle;
        font-size: 13.5px;
        border: 1.5px solid #000000 !important;
    }
    .booking-divider-row td {
        border-top: 3px solid #000000 !important;
    }
    .haji-photo {
        width: 48px;
        height: 52px;
        object-fit: cover;
        border-radius: 4px;
        border: 1px solid #999;
        display: block;
        margin: 0 auto;
    }
    .haji-photo-placeholder {
        width: 48px;
        height: 52px;
        background-color: #f1f5f9;
        border: 1px dashed #cbd5e1;
        border-radius: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto;
        color: #64748b;
        font-weight: bold;
        font-size: 14px;
    }
    .gender-male {
        color: #1e3a8a;
        font-weight: 700;
    }
    .gender-female {
        color: #9d174d;
        font-weight: 700;
    }
    .animate-pulse {
        animation: pulse-animation 2s infinite;
    }
    @keyframes pulse-animation {
        0% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.05); opacity: 0.85; }
        100% { transform: scale(1); opacity: 1; }
    }
    @media print {
        .no-print, .left-side-menu, .navbar-custom, .footer {
            display: none !important;
        }
        .content-page {
            margin: 0 !important;
            padding: 0 !important;
        }
        body {
            background-color: #fff !important;
            font-size: 11px;
        }
        .manifest-table th, .manifest-table td {
            border: 1.5px solid #000 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .col-hidden {
            display: none !important;
        }
        @page {
            size: A4 landscape;
            margin: 8mm 6mm;
        }
    }

    /* Column Visibility & Hidden Styles */
    .col-hidden {
        display: none !important;
    }

    .column-filter-menu {
        min-width: 220px;
        max-height: 420px;
        overflow-y: auto;
        padding: 8px 10px;
        border-radius: 8px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        border: 1px solid #e2e8f0;
    }

    .column-filter-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 5px 6px;
        border-radius: 4px;
        font-size: 13px;
        font-weight: 500;
        color: #334155;
        cursor: pointer;
        user-select: none;
        transition: background 0.15s ease;
    }

    .column-filter-item:hover {
        background-color: #f1f5f9;
    }

    /* Custom Multi-Select Dropdown Styles */
    .custom-multiselect-wrapper {
        position: relative;
    }
    .multiselect-trigger-box {
        background-color: #fff !important;
        border: 1px solid #ced4da !important;
        border-radius: 6px !important;
        min-height: 38px !important;
        padding: 4px 8px !important;
        cursor: pointer !important;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        user-select: none;
    }
    .multiselect-trigger-box:focus,
    .multiselect-trigger-box.active {
        border-color: #86b7fe !important;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25) !important;
        outline: 0;
    }
    .multiselect-dropdown-menu {
        border-radius: 8px !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15) !important;
        border: 1px solid #cbd5e1 !important;
        background: #ffffff !important;
        z-index: 1060 !important;
    }
    .multiselect-option-row {
        cursor: pointer;
        padding: 6px 10px;
        transition: background-color 0.12s ease;
        border-radius: 4px;
        margin: 1px 0;
    }
    .multiselect-option-row:hover {
        background-color: #f1f5f9;
    }
    .multiselect-option-row.checked-row {
        background-color: #e0f2fe !important;
        color: #0369a1 !important;
        font-weight: 600;
    }
    .multiselect-tag-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background-color: #e0e7ff;
        border: 1px solid #c7d2fe;
        color: #3730a3;
        border-radius: 4px;
        padding: 2px 6px;
        font-size: 11px;
        font-weight: 600;
        line-height: 1.2;
    }
    .multiselect-tag-pill .remove-tag {
        cursor: pointer;
        font-weight: bold;
        color: #dc2626;
        margin-left: 2px;
    }
    .multiselect-tag-pill .remove-tag:hover {
        color: #991b1b;
    }
</style>

<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            {{-- Page Header & Actions --}}
            <div class="py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
                <div>
                    <h4 class="fs-20 fw-bold m-0 text-dark">
                        <i class="mdi mdi-airplane text-primary me-2"></i>Booking Flight Report & Schedule
                    </h4>
                    <p class="text-muted mb-0 small">Flight departure and return schedules, airline manifests, PNRs, ticket charges, and passenger travel logs.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-primary btn-sm fw-semibold shadow-sm" onclick="openFlightAdditionModal()">
                        <i class="mdi mdi-airplane-plus me-1"></i> Flight Addition
                    </button>
                    <a href="{{ route('report.flight.export-excel', request()->query()) }}" 
                       class="btn btn-success btn-sm btn-export-excel" id="btnExportExcel"
                       title="Download official booking flight report as Excel spreadsheet">
                        <i class="mdi mdi-file-excel me-1"></i> Download Excel
                    </a>
                    <a href="{{ route('report.flight.export-pdf', request()->query()) }}" 
                       class="btn btn-danger btn-sm btn-export-pdf" id="btnExportPdf"
                       title="Download official booking flight report as PDF document">
                        <i class="mdi mdi-file-pdf-box me-1"></i> Download PDF
                    </a>
                    <button onclick="window.print()" class="btn btn-dark btn-sm">
                        <i class="mdi mdi-printer me-1"></i> Print Schedule
                    </button>
                    <a href="{{ route('report.flight') }}" class="btn btn-outline-secondary btn-sm" title="Reset Filters">
                        <i class="mdi mdi-refresh"></i>
                    </a>
                </div>
            </div>

            {{-- Summary Ribbon / KPI Cards --}}
            <div class="row g-2 mb-3 no-print">
                {{-- Flight Groups / Bookings --}}
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="p-2 border rounded bg-white d-flex align-items-center justify-content-between shadow-sm">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Flight Groups:</span>
                            <strong class="fs-18 text-primary">{{ number_format($totalBookings) }}</strong>
                        </div>
                        <span class="badge bg-primary text-white" style="font-size: 11px;">
                            Bookings
                        </span>
                    </div>
                </div>

                {{-- Passengers --}}
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="p-2 border rounded bg-white d-flex align-items-center justify-content-between shadow-sm">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Passengers:</span>
                            <strong class="fs-18 text-dark">{{ number_format($totalPassengers) }}</strong>
                        </div>
                        <div class="rounded-circle p-2 bg-dark bg-opacity-10 text-dark">
                            <i class="mdi mdi-account-group fs-20"></i>
                        </div>
                    </div>
                </div>

                {{-- Departures Scheduled --}}
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="p-2 border rounded bg-white d-flex align-items-center justify-content-between shadow-sm">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Departures:</span>
                            <strong class="fs-18 text-danger">{{ number_format($departuresScheduled) }}</strong>
                        </div>
                        <span class="badge bg-danger text-white" style="font-size: 11px;">
                            Outbound
                        </span>
                    </div>
                </div>

                {{-- Returns Scheduled --}}
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="p-2 border rounded bg-white d-flex align-items-center justify-content-between shadow-sm">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Return Flights:</span>
                            <strong class="fs-18 text-warning">{{ number_format($returnsScheduled) }}</strong>
                        </div>
                        <div class="rounded-circle p-2 bg-warning bg-opacity-10 text-warning">
                            <i class="mdi mdi-airplane-landing fs-20"></i>
                        </div>
                    </div>
                </div>

                {{-- PNRs Issued --}}
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="p-2 border rounded bg-white d-flex align-items-center justify-content-between shadow-sm">
                        <div>
                            <span class="text-muted small fw-semibold d-block">PNRs Issued:</span>
                            <strong class="fs-18 text-success">{{ number_format($pnrsIssued) }}</strong>
                        </div>
                        <div class="rounded-circle p-2 bg-success bg-opacity-10 text-success">
                            <i class="mdi mdi-ticket-confirmation fs-20"></i>
                        </div>
                    </div>
                </div>

                {{-- Flight Charges --}}
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="p-2 border rounded bg-white d-flex align-items-center justify-content-between shadow-sm">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Flight Charges:</span>
                            <strong class="fs-15 text-dark">PKR {{ number_format($totalFlightCharges) }}</strong>
                        </div>
                        <span class="text-success small fw-bold"><i class="mdi mdi-check-decagram"></i> Active</span>
                    </div>
                </div>
            </div>

            {{-- Filter Card --}}
            <div class="card shadow-sm border-0 mb-3 no-print">
                <div class="card-header bg-white py-2 px-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="m-0 fw-bold text-dark fs-14">
                            <i class="mdi mdi-filter-variant me-1 text-primary"></i> Filter Flight Criteria
                        </h6>
                        @if (!empty($search) || (!empty($airline) && $airline !== 'all') || (!empty($flightType) && $flightType !== 'all') || !empty($fromDate) || !empty($toDate) || (!empty($packageId) && $packageId !== 'all'))
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Filtered</span>
                        @endif
                    </div>
                </div>
                <div class="card-body p-3">
                    <form method="GET" action="{{ route('report.flight') }}" id="flightFilterForm">
                        <div class="row g-2 align-items-end">
                            {{-- Search Input --}}
                            <div class="col-xl-4 col-md-6">
                                <label class="form-label small fw-semibold text-muted mb-1">Search Flight / Passenger / PNR / Voucher</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light"><i class="mdi mdi-magnify text-muted"></i></span>
                                    <input type="text" name="search" class="form-control form-control-sm"
                                           placeholder="Search Flight #, PNR, Pilgrim, Voucher, Airline..."
                                           value="{{ $search }}">
                                </div>
                            </div>

                            {{-- Airline Filter --}}
                            <div class="col-xl-2 col-md-3 col-6">
                                <label class="form-label small fw-semibold text-muted mb-1">Airline</label>
                                <select name="airline" class="form-select form-select-sm">
                                    <option value="all" {{ ($airline == 'all' || empty($airline)) ? 'selected' : '' }}>All Airlines</option>
                                    @foreach ($allAirlines as $alName)
                                        <option value="{{ $alName }}" {{ $airline == $alName ? 'selected' : '' }}>{{ $alName }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Flight Status Filter --}}
                            <div class="col-xl-2 col-md-3 col-6">
                                <label class="form-label small fw-semibold text-muted mb-1">Flight Status</label>
                                <select name="flight_type" class="form-select form-select-sm">
                                    <option value="all" {{ ($flightType == 'all' || empty($flightType)) ? 'selected' : '' }}>All Flights</option>
                                    <option value="with_flight" {{ $flightType == 'with_flight' ? 'selected' : '' }}>✈️ Has Flight Assigned</option>
                                    <option value="pending" {{ $flightType == 'pending' ? 'selected' : '' }}>⏳ Flight Details Pending</option>
                                    <option value="upcoming_departure" {{ $flightType == 'upcoming_departure' ? 'selected' : '' }}>🛫 Upcoming Departures</option>
                                    <option value="upcoming_arrival" {{ $flightType == 'upcoming_arrival' ? 'selected' : '' }}>🛬 Upcoming Returns</option>
                                </select>
                            </div>

                            {{-- Ticket Option Filter --}}
                            <div class="col-xl-2 col-md-3 col-6">
                                <label class="form-label small fw-semibold text-muted mb-1">Ticket Option</label>
                                <select name="ticket_status" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="all" {{ ($ticketStatus == 'all' || empty($ticketStatus)) ? 'selected' : '' }}>All Tickets</option>
                                    <option value="on_ticket" {{ ($ticketStatus ?? '') == 'on_ticket' ? 'selected' : '' }}>🎫 On Ticket (With Ticket)</option>
                                    <option value="without_ticket" {{ ($ticketStatus ?? '') == 'without_ticket' ? 'selected' : '' }}>🚫 Without Ticket</option>
                                </select>
                            </div>

                            {{-- From Date --}}
                            <div class="col-xl-2 col-md-3 col-6">
                                <label class="form-label small fw-semibold text-muted mb-1">Date From</label>
                                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}">
                            </div>

                            {{-- To Date --}}
                            <div class="col-xl-2 col-md-3 col-6">
                                <label class="form-label small fw-semibold text-muted mb-1">Date To</label>
                                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}">
                            </div>

                            {{-- Package Filter (Multi-Select) --}}
                            <div class="col-xl-4 col-md-6">
                                <div class="custom-multiselect-wrapper position-relative" id="packageMultiSelectWrapper">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label small fw-semibold text-muted mb-0">Package (Multi-Select)</label>
                                        <span class="badge bg-primary-subtle text-primary multiselect-count" id="packageCountBadge" style="font-size: 10px;">
                                            {{ count((array)($packageFilter ?? [])) > 0 ? count((array)$packageFilter) . ' selected' : 'All Packages' }}
                                        </span>
                                    </div>
                                    
                                    <!-- Trigger Box -->
                                    <div class="multiselect-trigger-box form-control form-control-sm d-flex justify-content-between align-items-center cursor-pointer" 
                                         id="packageTriggerBtn" tabindex="0">
                                        <div class="multiselect-tags-container d-flex flex-wrap gap-1 align-items-center flex-grow-1" id="packageTagsContainer" style="max-height: 58px; overflow-y: auto;">
                                            @php $pSelectedCount = count((array)($packageFilter ?? [])); @endphp
                                            @if($pSelectedCount === 0)
                                                <span class="text-muted small placeholder-text">-- All Packages --</span>
                                            @elseif($pSelectedCount <= 2)
                                                @foreach($packages as $pkg)
                                                    @if(in_array((string)$pkg->id, (array)($packageFilter ?? [])) || in_array($pkg->id, (array)($packageFilter ?? [])))
                                                        @php
                                                            $pkgCode = $pkg->code ?? $pkg->package_number ?? '';
                                                            $pkgTitle = $pkg->package_title ?: ($pkg->name ?: 'Package #' . $pkg->id);
                                                            $shortTitle = $pkgCode ? $pkgTitle . ' (' . $pkgCode . ')' : $pkgTitle;
                                                        @endphp
                                                        <span class="multiselect-tag-pill">
                                                            <span class="text-truncate" style="max-width: 120px;">{{ $shortTitle }}</span>
                                                            <span class="remove-tag" data-target="package" data-val="{{ $pkg->id }}">&times;</span>
                                                        </span>
                                                    @endif
                                                @endforeach
                                            @else
                                                <span class="badge bg-primary text-white px-2 py-1" style="font-size: 11px;">
                                                    <i class="mdi mdi-package-variant-closed me-1"></i>{{ $pSelectedCount }} Packages Selected
                                                </span>
                                            @endif
                                        </div>
                                        <div class="d-flex align-items-center gap-1 ms-1 text-muted">
                                            @if($pSelectedCount > 0)
                                                <span class="multiselect-quick-clear cursor-pointer text-secondary px-1 fw-bold" data-target="package" title="Clear all" style="font-size: 14px;">&times;</span>
                                            @endif
                                            <i class="mdi mdi-chevron-down fs-14"></i>
                                        </div>
                                    </div>

                                    <!-- Dropdown Menu -->
                                    <div class="multiselect-dropdown-menu card shadow border position-absolute w-100 mt-1 d-none" 
                                         id="packageDropdownMenu">
                                        <div class="p-2 border-bottom bg-light">
                                            <div class="input-group input-group-sm mb-1">
                                                <span class="input-group-text bg-white border-end-0 py-0"><i class="mdi mdi-magnify text-muted"></i></span>
                                                <input type="text" class="form-control form-control-sm border-start-0 multiselect-search py-1" data-target="package" placeholder="Search package name or code...">
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center pt-1">
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-outline-primary py-0 px-2 btn-multiselect-all" data-target="package" style="font-size: 11px;">Select All</button>
                                                    <button type="button" class="btn btn-outline-secondary py-0 px-2 btn-multiselect-none" data-target="package" style="font-size: 11px;">Clear</button>
                                                </div>
                                                <small class="text-muted multiselect-status-label" id="packageStatusLabel" style="font-size: 11px;">{{ $pSelectedCount }} selected</small>
                                            </div>
                                        </div>
                                        <div class="overflow-auto p-1 multiselect-options-container" id="packageOptionsContainer" style="max-height: 220px;">
                                            @foreach($packages as $pkg)
                                                @php
                                                    $pkgCode = $pkg->code ?? $pkg->package_number ?? '';
                                                    $pkgTitle = $pkg->package_title ?: ($pkg->name ?: 'Package #' . $pkg->id);
                                                    $isPChecked = in_array((string)$pkg->id, (array)($packageFilter ?? [])) || in_array($pkg->id, (array)($packageFilter ?? []));
                                                @endphp
                                                <label class="dropdown-item d-flex align-items-center gap-2 py-1.5 px-2 rounded multiselect-option-row {{ $isPChecked ? 'checked-row' : '' }}" style="font-size: 12px;">
                                                    <input type="checkbox" name="package_id[]" value="{{ $pkg->id }}" class="form-check-input mt-0 multiselect-checkbox package-cb" {{ $isPChecked ? 'checked' : '' }}>
                                                    <span class="option-text text-truncate">
                                                        @if($pkgCode)
                                                            <span class="badge bg-dark text-white me-1 px-1 py-0" style="font-size: 10px;">{{ $pkgCode }}</span>
                                                        @endif
                                                        {{ $pkgTitle }}
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Action Buttons --}}
                            <div class="col-xl-4 col-md-6 d-flex gap-2 ms-auto">
                                <button type="submit" class="btn btn-sm fw-semibold flex-grow-1 text-white shadow-sm" style="background-color: #071527; border-color: #071527;">
                                    <i class="mdi mdi-filter me-1"></i> Apply Filter
                                </button>
                                <a href="{{ route('report.flight') }}" class="btn btn-outline-secondary btn-sm px-3">
                                    Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- OFFICIAL MANIFEST TABLE CARD --}}
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-bottom py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-bold text-dark fs-14">
                            <i class="mdi mdi-table-eye text-primary me-1"></i>Manifest Columns
                        </span>
                        <span class="badge bg-light text-muted border">Customizable View</span>
                        <span class="badge bg-primary text-white">{{ $bookings->count() }} Flight Bookings Listed</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        {{-- Columns Filter Dropdown --}}
                        <div class="dropdown">
                            <button class="btn btn-sm text-white fw-bold dropdown-toggle d-flex align-items-center gap-1 shadow-sm" 
                                    type="button" 
                                    id="columnsDropdownBtn" 
                                    data-bs-toggle="dropdown" 
                                    aria-expanded="false" 
                                    style="background: #475569; border-color: #334155;">
                                <i class="mdi mdi-view-column-outline fs-15"></i> Columns
                            </button>
                            <div class="dropdown-menu dropdown-menu-end shadow column-filter-menu" aria-labelledby="columnsDropdownBtn" onclick="event.stopPropagation();">
                                <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                                    <span class="fw-bold text-dark small">Columns</span>
                                    <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 fw-semibold" id="btnResetColumns" style="font-size: 11px;">
                                        <i class="mdi mdi-backup-restore me-1"></i>Reset
                                    </button>
                                </div>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="sr" checked>
                                    <span>S.No (SR)</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="picture" checked>
                                    <span>Picture</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="hajj-id" checked>
                                    <span>Hajj ID</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="hb" checked>
                                    <span>HB #</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="pilgrim" checked>
                                    <span>Passenger Full Name</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="given-name">
                                    <span>Given Name</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="surname">
                                    <span>Surname</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="father-name">
                                    <span>Husband / Father Name</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="gender" checked>
                                    <span>Gender</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="passport" checked>
                                    <span>Passport No</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="passport-doi">
                                    <span>Date of Issue (DOI)</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="passport-exp">
                                    <span>Passport Expiry Date</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="voucher" checked>
                                    <span>Voucher & Booking #</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="dep-flight" checked>
                                    <span>Departure Flight</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="dep-pnr">
                                    <span>Departure PNR</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="ret-flight" checked>
                                    <span>Return Flight</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="ret-pnr">
                                    <span>Return PNR</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="duration" checked>
                                    <span>Duration</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="package" checked>
                                    <span>Package</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="maktab">
                                    <span>Maktab / Camp</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="client">
                                    <span>Client / Group</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="charges" checked>
                                    <span>Flight Charges</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="status" checked>
                                    <span>Flight Status</span>
                                </label>
                                <label class="column-filter-item">
                                    <input type="checkbox" class="col-toggle-checkbox form-check-input mt-0" data-col="action" checked>
                                    <span>Action</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Printable Header (Visible only in Print) --}}
                <div class="print-only mb-3 p-3" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-2">
                        <div class="d-flex align-items-center gap-3">
                            <img src="{{ asset('assets/images/logo.png') }}" alt="Logo" style="height: 60px; object-fit: contain;">
                            <div>
                                <h3 class="m-0 fw-bold" style="color:#000; letter-spacing:0.5px;">BABA HAJJ GROUP</h3>
                                <p class="m-0 small text-muted">OFFICIAL BOOKING FLIGHT REPORT & AIRLINE SCHEDULE</p>
                            </div>
                        </div>
                        <div class="text-end" style="font-size: 11px;">
                            <div><strong>Printed On:</strong> {{ now()->format('d M Y, h:i A') }}</div>
                            <div><strong>Total Flight Groups:</strong> {{ $totalBookings }} ({{ $totalPassengers }} Passengers)</div>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="manifest-table" id="flightManifestTable">
                            <thead>
                                <tr>
                                    <th style="width: 40px;" class="col-sr">SR</th>
                                    <th style="width: 60px;" class="col-picture">PICTURE</th>
                                    <th style="width: 95px;" class="col-hajj-id">HAJJ ID</th>
                                    <th style="width: 85px;" class="col-hb">HB #</th>
                                    <th style="min-width: 170px;" class="col-pilgrim">PASSENGER FULL NAME</th>
                                    <th style="min-width: 120px;" class="col-given-name col-hidden">GIVEN NAME</th>
                                    <th style="min-width: 120px;" class="col-surname col-hidden">SURNAME</th>
                                    <th style="min-width: 150px;" class="col-father-name col-hidden">HUSBAND / FATHER NAME</th>
                                    <th style="width: 75px;" class="col-gender">GENDER</th>
                                    <th style="width: 110px;" class="col-passport">PASSPORT NO</th>
                                    <th style="width: 95px;" class="col-passport-doi col-hidden">DOI</th>
                                    <th style="width: 95px;" class="col-passport-exp col-hidden">EXPIRY</th>
                                    <th style="min-width: 120px;" class="col-voucher">VOUCHER & BOOKING #</th>
                                    <th style="min-width: 170px;" class="col-dep-flight">DEPARTURE FLIGHT</th>
                                    <th style="width: 100px;" class="col-dep-pnr col-hidden">DEP PNR</th>
                                    <th style="min-width: 170px;" class="col-ret-flight">RETURN FLIGHT</th>
                                    <th style="width: 100px;" class="col-ret-pnr col-hidden">RET PNR</th>
                                    <th style="width: 90px;" class="col-duration">DURATION</th>
                                    <th style="min-width: 130px;" class="col-package">PACKAGE</th>
                                    <th style="width: 105px;" class="col-maktab col-hidden">MAKTAB</th>
                                    <th style="min-width: 120px;" class="col-client col-hidden">CLIENT / GROUP</th>
                                    <th style="width: 110px;" class="col-charges">CHARGES</th>
                                    <th style="width: 115px;" class="col-status">STATUS</th>
                                    <th style="width: 85px;" class="col-action no-print">ACTION</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $globalSr = 1; @endphp
                                @forelse ($bookings as $b)
                                    @php
                                        $persons = $b->persons;
                                        $totalPax = $persons->count();
                                        $rowspan = max(1, $totalPax);

                                        $depDate = $b->departure_date ? \Carbon\Carbon::parse($b->departure_date) : null;
                                        $arrDate = $b->arrival_date ? \Carbon\Carbon::parse($b->arrival_date) : null;
                                        $durationDays = ($depDate && $arrDate) ? $depDate->diffInDays($arrDate) : null;

                                        // Status
                                        $statusText = 'Pending Flight';
                                        $statusBadge = 'bg-secondary';
                                        if ($depDate) {
                                            if ($depDate->isToday()) {
                                                $statusText = 'Departing Today';
                                                $statusBadge = 'bg-danger text-white animate-pulse';
                                            } elseif ($depDate->isTomorrow()) {
                                                $statusText = 'Tomorrow';
                                                $statusBadge = 'bg-warning text-dark';
                                            } elseif ($arrDate && $arrDate->isPast()) {
                                                $statusText = 'Returned';
                                                $statusBadge = 'bg-light text-muted border';
                                            } elseif ($depDate->isPast() && ($arrDate ? $arrDate->isFuture() || $arrDate->isToday() : true)) {
                                                $statusText = 'Travelling';
                                                $statusBadge = 'bg-success text-white';
                                            } elseif ($depDate->isFuture()) {
                                                $statusText = 'Upcoming (' . $depDate->diffForHumans() . ')';
                                                $statusBadge = 'bg-info text-white';
                                            }
                                        }

                                        $depSector = trim(($b->departure_from ?? '') . ($b->departure_to ? ' → ' . $b->departure_to : ''));
                                        $retSector = trim(($b->arrival_from ?? '') . ($b->arrival_to ? ' → ' . $b->arrival_to : ''));
                                        $pkgTitle = $b->package?->package_title ?? ($b->package?->name ?? '—');
                                        $campVal = $b->camp ?: ($b->package?->camp_category ? 'Maktab ' . $b->package->camp_category : null);
                                    @endphp

                                    @if ($totalPax === 0)
                                        {{-- Row without specific booking_persons --}}
                                        <tr class="booking-divider-row">
                                            <td class="text-center fw-bold text-muted col-sr">{{ $globalSr++ }}</td>
                                            <td class="text-center col-picture">—</td>
                                            <td class="text-center col-hajj-id">—</td>
                                            <td class="text-center col-hb">—</td>
                                            <td style="padding-left: 10px;" class="col-pilgrim">
                                                <strong class="text-dark fs-14">{{ $b->client?->name ?? ($b->company?->company_name ?? 'Direct Passenger') }}</strong>
                                            </td>
                                            <td class="text-center text-muted col-given-name col-hidden">{{ $b->given_name ?? '—' }}</td>
                                            <td class="text-center text-muted col-surname col-hidden">{{ $b->sur_name ?? '—' }}</td>
                                            <td class="text-center text-muted col-father-name col-hidden">—</td>
                                            <td class="text-center col-gender">—</td>
                                            <td class="text-center fw-bold col-passport">{{ $b->passport_number ?: '—' }}</td>
                                            <td class="text-center text-muted col-passport-doi col-hidden">—</td>
                                            <td class="text-center text-muted col-passport-exp col-hidden">—</td>

                                            {{-- Voucher & Booking # --}}
                                            <td class="text-center col-voucher">
                                                <a href="{{ route('booking.voucher', $b->id) }}" target="_blank" class="badge bg-primary text-white text-decoration-none px-2 py-1 fs-12">
                                                    {{ $b->voucher_number ?: ('UB' . str_pad($b->id, 6, '0', STR_PAD_LEFT)) }}
                                                </a>
                                                <div class="small text-muted mt-0.5">Booking #{{ $b->booking_number ?? $b->id }}</div>
                                            </td>

                                            {{-- Departure Flight --}}
                                            <td style="padding-left: 8px;" class="col-dep-flight">
                                                @if ($depDate || !empty($b->departure_flight) || !empty($b->departure_airline))
                                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                                        @if(!empty($b->departure_airline))
                                                            <span class="badge bg-dark text-white px-2 py-0.5" style="font-size: 11px;">
                                                                {{ $b->departure_airline }}
                                                            </span>
                                                        @endif
                                                        @if(!empty($b->departure_flight))
                                                            <span class="badge bg-primary text-white px-2 py-0.5 fw-bold" style="font-size: 11px;">
                                                                <i class="mdi mdi-airplane-takeoff me-1"></i>{{ $b->departure_flight }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    @if(!empty($depSector))
                                                        <div class="small fw-bold text-dark mt-1">
                                                            <i class="mdi mdi-map-marker-distance text-muted me-1"></i>{{ $depSector }}
                                                        </div>
                                                    @endif
                                                    <div class="small text-muted mt-0.5">
                                                        <i class="mdi mdi-calendar text-primary me-1"></i>{{ $depDate ? $depDate->format('d M Y') : '—' }}
                                                        @if(!empty($b->departure_time))
                                                            <span class="ms-1">({{ $b->departure_time }})</span>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span class="badge bg-light text-muted border">Departure Pending</span>
                                                @endif
                                            </td>

                                            {{-- Departure PNR --}}
                                            <td class="text-center col-dep-pnr col-hidden">
                                                @if(!empty($b->departure_pnr))
                                                    <span class="badge bg-dark text-white px-2 py-1 fw-bold fs-12">{{ $b->departure_pnr }}</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>

                                            {{-- Return Flight --}}
                                            <td style="padding-left: 8px;" class="col-ret-flight">
                                                @if ($arrDate || !empty($b->arrival_flight) || !empty($b->arrival_airline))
                                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                                        @if(!empty($b->arrival_airline))
                                                            <span class="badge bg-secondary text-white px-2 py-0.5" style="font-size: 11px;">
                                                                {{ $b->arrival_airline }}
                                                            </span>
                                                        @endif
                                                        @if(!empty($b->arrival_flight))
                                                            <span class="badge bg-success text-white px-2 py-0.5 fw-bold" style="font-size: 11px;">
                                                                <i class="mdi mdi-airplane-landing me-1"></i>{{ $b->arrival_flight }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    @if(!empty($retSector))
                                                        <div class="small fw-bold text-dark mt-1">
                                                            <i class="mdi mdi-map-marker-distance text-muted me-1"></i>{{ $retSector }}
                                                        </div>
                                                    @endif
                                                    <div class="small text-muted mt-0.5">
                                                        <i class="mdi mdi-calendar text-success me-1"></i>{{ $arrDate ? $arrDate->format('d M Y') : '—' }}
                                                        @if(!empty($b->arrival_time))
                                                            <span class="ms-1">({{ $b->arrival_time }})</span>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span class="badge bg-light text-muted border">Return Pending</span>
                                                @endif
                                            </td>

                                            {{-- Return PNR --}}
                                            <td class="text-center col-ret-pnr col-hidden">
                                                @if(!empty($b->arrival_pnr))
                                                    <span class="badge bg-dark text-white px-2 py-1 fw-bold fs-12">{{ $b->arrival_pnr }}</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>

                                            {{-- Duration --}}
                                            <td class="text-center col-duration">
                                                @if ($durationDays !== null)
                                                    <span class="badge bg-light text-dark border px-2 py-1 fw-bold fs-12">{{ $durationDays }} Days</span>
                                                    <div class="small text-muted mt-0.5">{{ $durationDays - 1 }} Nights</div>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>

                                            {{-- Package --}}
                                            <td style="padding-left: 8px;" class="col-package">
                                                <span class="fw-semibold text-dark fs-13 d-block">{{ $pkgTitle }}</span>
                                            </td>

                                            {{-- Maktab --}}
                                            <td class="text-center col-maktab col-hidden">
                                                @if($campVal)
                                                    <span class="badge bg-warning text-dark px-2 py-1 fw-bold" style="font-size: 11px;">
                                                        <i class="mdi mdi-tent me-0.5"></i>{{ $campVal }}
                                                    </span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>

                                            {{-- Client / Group --}}
                                            <td style="padding-left: 8px;" class="col-client col-hidden">
                                                <span class="fw-semibold text-dark">{{ $b->client?->name ?? ($b->company?->company_name ?? 'Direct Passenger') }}</span>
                                            </td>

                                            {{-- Flight Charges --}}
                                            <td class="text-center col-charges">
                                                @if ($b->flight_charges > 0)
                                                    <strong class="text-dark fs-13">PKR {{ number_format($b->flight_charges) }}</strong>
                                                @else
                                                    <span class="badge bg-light text-muted border">Included</span>
                                                @endif
                                            </td>

                                            {{-- Status --}}
                                            <td class="text-center col-status">
                                                <span class="badge {{ $statusBadge }} px-2 py-1" style="font-size: 11px;">
                                                    {{ $statusText }}
                                                </span>
                                            </td>

                                            {{-- Action --}}
                                            <td class="text-center col-action no-print">
                                                <div class="d-flex flex-column align-items-center gap-1">
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="{{ route('booking.show', $b->id) }}" class="btn btn-xs btn-outline-primary py-0 px-2 fw-semibold" title="View Booking">
                                                            <i class="mdi mdi-eye"></i>
                                                        </a>
                                                        <a href="{{ route('booking.voucher', $b->id) }}" target="_blank" class="btn btn-xs btn-outline-success py-0 px-2 fw-semibold" title="View Voucher">
                                                            <i class="mdi mdi-ticket-percent-outline"></i>
                                                        </a>
                                                    </div>
                                                    <button type="button" class="btn btn-xs btn-outline-info py-0 px-2 fw-semibold text-nowrap"
                                                        title="Uploads Tickets (Per Pax)"
                                                        onclick='openUploadTicketModal({{ $b->id }}, @json($b->voucher_number ?? ("Booking #" . $b->id)), @json($b->persons->map(fn($p) => trim($p->given_name . " " . $p->sur_name))->values()), {{ (int)($b->no_of_pax ?: 1) }}, @json($b->flight_persons ?? []))'>
                                                        <i class="mdi mdi-upload me-1"></i>Uploads Tickets
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @else
                                        {{-- Booking with Registered Pilgrims --}}
                                        @foreach ($persons as $oIdx => $person)
                                            <tr class="{{ $oIdx === 0 ? 'booking-divider-row' : '' }}">
                                                <td class="text-center fw-bold text-muted col-sr">{{ $globalSr++ }}</td>

                                                {{-- Photo Thumbnail --}}
                                                <td class="text-center p-1 col-picture">
                                                    @php $flightThumbUrl = person_thumb_url($person->photo); @endphp
                                                    @if($flightThumbUrl)
                                                        <a href="{{ asset($person->photo) }}" target="_blank" title="View Full Photo">
                                                            <img src="{{ $flightThumbUrl }}" alt="{{ $person->full_name }}" class="haji-photo" loading="lazy" decoding="async" width="48" height="52">
                                                        </a>
                                                    @else
                                                        <div class="haji-photo-placeholder">
                                                            <i class="mdi {{ strtoupper($person->gender ?? '') === 'FEMALE' ? 'mdi-account-female text-danger' : 'mdi-account text-primary' }} fs-20"></i>
                                                        </div>
                                                    @endif
                                                </td>

                                                {{-- Hajj ID --}}
                                                <td class="text-center fw-bold text-uppercase col-hajj-id" style="font-size: 14px; letter-spacing: 0.5px;">
                                                    {{ !empty($person->hajj_id) ? $person->hajj_id : '—' }}
                                                </td>

                                                {{-- HB Number --}}
                                                <td class="text-center fw-bold col-hb">
                                                    @if(!empty($person->hb_number))
                                                        <span class="badge bg-dark text-white px-2 py-1" style="font-size: 12.5px; font-weight: 700;">{{ $person->hb_number }}</span>
                                                    @else
                                                        —
                                                    @endif
                                                </td>

                                                {{-- Passenger Full Name --}}
                                                <td style="text-align: left; padding-left: 10px;" class="col-pilgrim">
                                                    <div class="d-flex align-items-center flex-wrap gap-1">
                                                        <span class="d-inline-block fw-bold text-dark" style="font-size: 14.5px; letter-spacing: 0.2px;">
                                                            {{ $person->full_name }}
                                                        </span>
                                                        @if(!empty($person->is_family_head))
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-1 py-0 ms-1" style="font-size: 10.5px; font-weight: 700;">
                                                                <i class="mdi mdi-crown text-warning me-0.5"></i>Head
                                                            </span>
                                                        @endif
                                                        @if(($person->ticket_status ?? 'on_ticket') === 'without_ticket')
                                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-1.5 py-0.5" style="font-size: 10px; font-weight: 700;">
                                                                <i class="mdi mdi-close-circle-outline me-0.5"></i>Without Ticket
                                                            </span>
                                                        @else
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-1.5 py-0.5" style="font-size: 10px; font-weight: 700;">
                                                                <i class="mdi mdi-ticket-confirmation-outline me-0.5"></i>On Ticket
                                                            </span>
                                                        @endif
                                                        @php
                                                            $uploadedTicketFile = $b->flight_persons[$oIdx]['ticket_file'] ?? null;
                                                        @endphp
                                                        @if(!empty($person->departure_ticket_file))
                                                            <a href="{{ asset($person->departure_ticket_file) }}" target="_blank"
                                                               class="badge bg-primary-subtle text-primary border border-primary-subtle px-1.5 py-0.5 text-decoration-none ms-1"
                                                               style="font-size: 10px; font-weight: 700;" title="View Departure Ticket">
                                                                <i class="mdi mdi-airplane-takeoff me-0.5"></i>Dep Ticket
                                                            </a>
                                                        @endif
                                                        @if(!empty($person->arrival_ticket_file))
                                                            <a href="{{ asset($person->arrival_ticket_file) }}" target="_blank"
                                                               class="badge bg-info-subtle text-info border border-info-subtle px-1.5 py-0.5 text-decoration-none ms-1"
                                                               style="font-size: 10px; font-weight: 700;" title="View Arrival / Return Ticket">
                                                                <i class="mdi mdi-airplane-landing me-0.5"></i>Arr Ticket
                                                            </a>
                                                        @endif
                                                        @if(!empty($uploadedTicketFile))
                                                            <a href="{{ asset($uploadedTicketFile) }}" target="_blank"
                                                               class="badge bg-primary-subtle text-primary border border-primary-subtle px-1.5 py-0.5 text-decoration-none ms-1"
                                                               style="font-size: 10px; font-weight: 700;" title="View Uploaded Ticket">
                                                                <i class="mdi mdi-eye-outline me-0.5"></i>View Ticket
                                                            </a>
                                                        @endif
                                                    </div>
                                                </td>

                                                {{-- Extra / Toggleable columns --}}
                                                <td style="text-align: left; padding-left: 10px;" class="col-given-name col-hidden fw-semibold text-muted text-uppercase">
                                                    {{ $person->given_name ?? '—' }}
                                                </td>
                                                <td style="text-align: left; padding-left: 10px;" class="col-surname col-hidden fw-semibold text-muted text-uppercase">
                                                    {{ $person->surname ?? '—' }}
                                                </td>
                                                <td style="text-align: left; padding-left: 10px;" class="col-father-name col-hidden fw-semibold text-muted text-uppercase">
                                                    {{ $person->father_name ?? ($person->husband_or_father_name ?? '—') }}
                                                </td>

                                                {{-- Gender --}}
                                                <td class="text-center {{ strtoupper($person->gender ?? '') === 'FEMALE' ? 'gender-female' : 'gender-male' }} text-uppercase col-gender" style="font-size: 13.5px;">
                                                    {{ strtoupper($person->gender ?? '—') }}
                                                </td>

                                                {{-- Passport --}}
                                                <td class="text-center fw-bold text-uppercase col-passport" style="font-size: 14px; letter-spacing: 0.5px;">
                                                    {{ $person->passport_number ?: '—' }}
                                                </td>

                                                {{-- Passport DOI --}}
                                                <td class="text-center col-passport-doi col-hidden">
                                                    {{ !empty($person->date_of_issue) ? \Carbon\Carbon::parse($person->date_of_issue)->format('d/m/Y') : '—' }}
                                                </td>

                                                {{-- Passport Expiry --}}
                                                <td class="text-center col-passport-exp col-hidden">
                                                    {{ !empty($person->passport_expiry_date) ? \Carbon\Carbon::parse($person->passport_expiry_date)->format('d/m/Y') : '—' }}
                                                </td>

                                                {{-- Booking-level Voucher with rowspan --}}
                                                @if ($oIdx === 0)
                                                    <td rowspan="{{ $rowspan }}" class="text-center col-voucher">
                                                        <a href="{{ route('booking.voucher', $b->id) }}" target="_blank" class="badge bg-primary text-white text-decoration-none px-2 py-1 fs-12">
                                                            {{ $b->voucher_number ?: ('UB' . str_pad($b->id, 6, '0', STR_PAD_LEFT)) }}
                                                        </a>
                                                        <div class="small text-muted mt-0.5">Booking #{{ $b->booking_number ?? $b->id }}</div>
                                                        <div class="badge bg-dark text-white px-2 py-0 mt-1" style="font-size: 10px;">{{ $totalPax }} Pax</div>
                                                    </td>
                                                @endif

                                                @php
                                                    $pDepAirline = $person->departure_airline ?: $b->departure_airline;
                                                    $pDepFlight  = $person->departure_flight ?: $b->departure_flight;
                                                    $pDepFrom    = $person->departure_from ?: $b->departure_from;
                                                    $pDepTo      = $person->departure_to ?: $b->departure_to;
                                                    $pDepDate    = $person->departure_date ? \Carbon\Carbon::parse($person->departure_date) : $depDate;
                                                    $pDepTime    = $person->departure_time ?: $b->departure_time;
                                                    $pDepPnr     = $person->departure_pnr ?: $b->departure_pnr;
                                                    $pDepSector  = trim(($pDepFrom ?? '') . ($pDepTo ? ' → ' . $pDepTo : ''));

                                                    $pArrAirline = $person->arrival_airline ?: $b->arrival_airline;
                                                    $pArrFlight  = $person->arrival_flight ?: $b->arrival_flight;
                                                    $pArrFrom    = $person->arrival_from ?: $b->arrival_from;
                                                    $pArrTo      = $person->arrival_to ?: $b->arrival_to;
                                                    $pArrDate    = $person->arrival_date ? \Carbon\Carbon::parse($person->arrival_date) : $arrDate;
                                                    $pArrTime    = $person->arrival_time ?: $b->arrival_time;
                                                    $pArrPnr     = $person->arrival_pnr ?: $b->arrival_pnr;
                                                    $pRetSector  = trim(($pArrFrom ?? '') . ($pArrTo ? ' → ' . $pArrTo : ''));
                                                @endphp

                                                {{-- Departure Flight (Per Haji with Booking fallback) --}}
                                                <td style="padding-left: 8px;" class="col-dep-flight">
                                                    @if ($pDepDate || !empty($pDepFlight) || !empty($pDepAirline))
                                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                                            @if(!empty($pDepAirline))
                                                                <span class="badge bg-dark text-white px-2 py-0.5" style="font-size: 11px;">
                                                                    {{ $pDepAirline }}
                                                                </span>
                                                            @endif
                                                            @if(!empty($pDepFlight))
                                                                <span class="badge bg-primary text-white px-2 py-0.5 fw-bold" style="font-size: 11px;">
                                                                    <i class="mdi mdi-airplane-takeoff me-1"></i>{{ $pDepFlight }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                        @if(!empty($pDepSector))
                                                            <div class="small fw-bold text-dark mt-1">
                                                                <i class="mdi mdi-map-marker-distance text-muted me-1"></i>{{ $pDepSector }}
                                                            </div>
                                                        @endif
                                                        <div class="small text-muted mt-0.5">
                                                            <i class="mdi mdi-calendar text-primary me-1"></i>{{ $pDepDate ? $pDepDate->format('d M Y') : '—' }}
                                                            @php
                                                                $firstDepLeg = (is_array($person->departure_legs) && !empty($person->departure_legs)) ? $person->departure_legs[0] : null;
                                                                $lastDepLeg = (is_array($person->departure_legs) && !empty($person->departure_legs)) ? $person->departure_legs[count($person->departure_legs) - 1] : null;
                                                                $showDepTime = $firstDepLeg['dep_time'] ?? ($firstDepLeg['time'] ?? $pDepTime);
                                                                $showDepArrTime = $lastDepLeg['arr_time'] ?? null;
                                                            @endphp
                                                            @if(!empty($showDepTime) || !empty($showDepArrTime))
                                                                <span class="ms-1">({{ $showDepTime ?: '—' }}{{ !empty($showDepArrTime) ? ' → ' . $showDepArrTime : '' }})</span>
                                                            @endif
                                                        </div>
                                                        @if(!empty($person->departure_legs) && is_array($person->departure_legs))
                                                            @if(count($person->departure_legs) > 1)
                                                                <div class="mt-1 pt-1 border-top">
                                                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle mb-1" style="font-size: 9.5px;">Connecting ({{ count($person->departure_legs) }} Legs)</span>
                                                                    @foreach($person->departure_legs as $lIdx => $leg)
                                                                        @php
                                                                            $lDepT = $leg['dep_time'] ?? ($leg['time'] ?? '');
                                                                            $lArrT = $leg['arr_time'] ?? '';
                                                                        @endphp
                                                                        <div class="text-dark" style="font-size: 10.5px; line-height: 1.35;">
                                                                            <strong>L{{ $lIdx + 1 }}:</strong> {{ $leg['flight'] ?? '' }}
                                                                            ({{ $leg['from'] ?? '' }}{{ $lDepT ? ' ' . $lDepT : '' }} → {{ $leg['to'] ?? '' }}{{ $lArrT ? ' ' . $lArrT : '' }})
                                                                            @if(!empty($leg['layover'])) <span class="text-muted">[{{ $leg['layover'] }}]</span> @endif
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @elseif(!empty($showDepTime) || !empty($showDepArrTime))
                                                                <div class="text-muted mt-0.5" style="font-size: 10px;">
                                                                    {{ $firstDepLeg['from'] ?? '' }}: <strong>{{ $showDepTime ?: '—' }}</strong>
                                                                    @if(!empty($showDepArrTime))
                                                                        · {{ $firstDepLeg['to'] ?? '' }}: <strong>{{ $showDepArrTime }}</strong>
                                                                    @endif
                                                                </div>
                                                            @endif
                                                        @endif
                                                    @else
                                                        <span class="badge bg-light text-muted border">Departure Pending</span>
                                                    @endif
                                                </td>

                                                {{-- Departure PNR --}}
                                                <td class="text-center col-dep-pnr col-hidden">
                                                    @if(!empty($pDepPnr))
                                                        <span class="badge bg-dark text-white px-2 py-1 fw-bold fs-12">{{ $pDepPnr }}</span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>

                                                {{-- Return Flight (Per Haji with Booking fallback) --}}
                                                <td style="padding-left: 8px;" class="col-ret-flight">
                                                    @if ($pArrDate || !empty($pArrFlight) || !empty($pArrAirline))
                                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                                            @if(!empty($pArrAirline))
                                                                <span class="badge bg-secondary text-white px-2 py-0.5" style="font-size: 11px;">
                                                                    {{ $pArrAirline }}
                                                                </span>
                                                            @endif
                                                            @if(!empty($pArrFlight))
                                                                <span class="badge bg-success text-white px-2 py-0.5 fw-bold" style="font-size: 11px;">
                                                                    <i class="mdi mdi-airplane-landing me-1"></i>{{ $pArrFlight }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                        @if(!empty($pRetSector))
                                                            <div class="small fw-bold text-dark mt-1">
                                                                <i class="mdi mdi-map-marker-distance text-muted me-1"></i>{{ $pRetSector }}
                                                            </div>
                                                        @endif
                                                        <div class="small text-muted mt-0.5">
                                                            <i class="mdi mdi-calendar text-success me-1"></i>{{ $pArrDate ? $pArrDate->format('d M Y') : '—' }}
                                                            @php
                                                                $firstArrLeg = (is_array($person->arrival_legs) && !empty($person->arrival_legs)) ? $person->arrival_legs[0] : null;
                                                                $lastArrLeg = (is_array($person->arrival_legs) && !empty($person->arrival_legs)) ? $person->arrival_legs[count($person->arrival_legs) - 1] : null;
                                                                $showRetDepTime = $firstArrLeg['dep_time'] ?? ($firstArrLeg['time'] ?? $pArrTime);
                                                                $showRetArrTime = $lastArrLeg['arr_time'] ?? null;
                                                            @endphp
                                                            @if(!empty($showRetDepTime) || !empty($showRetArrTime))
                                                                <span class="ms-1">({{ $showRetDepTime ?: '—' }}{{ !empty($showRetArrTime) ? ' → ' . $showRetArrTime : '' }})</span>
                                                            @endif
                                                        </div>
                                                        @if(!empty($person->arrival_legs) && is_array($person->arrival_legs))
                                                            @if(count($person->arrival_legs) > 1)
                                                                <div class="mt-1 pt-1 border-top">
                                                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle mb-1" style="font-size: 9.5px;">Connecting ({{ count($person->arrival_legs) }} Legs)</span>
                                                                    @foreach($person->arrival_legs as $lIdx => $leg)
                                                                        @php
                                                                            $lDepT = $leg['dep_time'] ?? ($leg['time'] ?? '');
                                                                            $lArrT = $leg['arr_time'] ?? '';
                                                                        @endphp
                                                                        <div class="text-dark" style="font-size: 10.5px; line-height: 1.35;">
                                                                            <strong>L{{ $lIdx + 1 }}:</strong> {{ $leg['flight'] ?? '' }}
                                                                            ({{ $leg['from'] ?? '' }}{{ $lDepT ? ' ' . $lDepT : '' }} → {{ $leg['to'] ?? '' }}{{ $lArrT ? ' ' . $lArrT : '' }})
                                                                            @if(!empty($leg['layover'])) <span class="text-muted">[{{ $leg['layover'] }}]</span> @endif
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @elseif(!empty($showRetDepTime) || !empty($showRetArrTime))
                                                                <div class="text-muted mt-0.5" style="font-size: 10px;">
                                                                    {{ $firstArrLeg['from'] ?? '' }}: <strong>{{ $showRetDepTime ?: '—' }}</strong>
                                                                    @if(!empty($showRetArrTime))
                                                                        · {{ $firstArrLeg['to'] ?? '' }}: <strong>{{ $showRetArrTime }}</strong>
                                                                    @endif
                                                                </div>
                                                            @endif
                                                        @endif
                                                    @else
                                                        <span class="badge bg-light text-muted border">Return Pending</span>
                                                    @endif
                                                </td>

                                                {{-- Return PNR --}}
                                                <td class="text-center col-ret-pnr col-hidden">
                                                    @if(!empty($pArrPnr))
                                                        <span class="badge bg-dark text-white px-2 py-1 fw-bold fs-12">{{ $pArrPnr }}</span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>

                                                @if ($oIdx === 0)

                                                    {{-- Duration --}}
                                                    <td rowspan="{{ $rowspan }}" class="text-center col-duration">
                                                        @if ($durationDays !== null)
                                                            <span class="badge bg-light text-dark border px-2 py-1 fw-bold fs-12">{{ $durationDays }} Days</span>
                                                            <div class="small text-muted mt-0.5">{{ $durationDays - 1 }} Nights</div>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>

                                                    {{-- Package --}}
                                                    <td rowspan="{{ $rowspan }}" style="padding-left: 8px;" class="col-package">
                                                        <span class="fw-semibold text-dark fs-13 d-block">{{ $pkgTitle }}</span>
                                                    </td>

                                                    {{-- Maktab --}}
                                                    <td rowspan="{{ $rowspan }}" class="text-center col-maktab col-hidden">
                                                        @if($campVal)
                                                            <span class="badge bg-warning text-dark px-2 py-1 fw-bold" style="font-size: 11px;">
                                                                <i class="mdi mdi-tent me-0.5"></i>{{ $campVal }}
                                                            </span>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>

                                                    {{-- Client / Group --}}
                                                    <td rowspan="{{ $rowspan }}" style="padding-left: 8px;" class="col-client col-hidden">
                                                        <span class="fw-semibold text-dark">{{ $b->client?->name ?? ($b->company?->company_name ?? 'Direct Passenger') }}</span>
                                                    </td>

                                                    {{-- Flight Charges --}}
                                                    <td rowspan="{{ $rowspan }}" class="text-center col-charges">
                                                        @if ($b->flight_charges > 0)
                                                            <strong class="text-dark fs-13">PKR {{ number_format($b->flight_charges) }}</strong>
                                                        @else
                                                            <span class="badge bg-light text-muted border">Included</span>
                                                        @endif
                                                    </td>

                                                    {{-- Status --}}
                                                    <td rowspan="{{ $rowspan }}" class="text-center col-status">
                                                        <span class="badge {{ $statusBadge }} px-2 py-1" style="font-size: 11px;">
                                                            {{ $statusText }}
                                                        </span>
                                                    </td>

                                                    {{-- Action --}}
                                                    <td rowspan="{{ $rowspan }}" class="text-center col-action no-print">
                                                        <div class="d-flex flex-column align-items-center gap-1">
                                                            <div class="btn-group btn-group-sm">
                                                                <a href="{{ route('booking.show', $b->id) }}" class="btn btn-xs btn-outline-primary py-0 px-2 fw-semibold" title="View Booking">
                                                                    <i class="mdi mdi-eye"></i>
                                                                </a>
                                                                <a href="{{ route('booking.voucher', $b->id) }}" target="_blank" class="btn btn-xs btn-outline-success py-0 px-2 fw-semibold" title="View Voucher">
                                                                    <i class="mdi mdi-ticket-percent-outline"></i>
                                                                </a>
                                                            </div>
                                                            <button type="button" class="btn btn-xs btn-outline-info py-0 px-2 fw-semibold text-nowrap"
                                                                title="Uploads Tickets (Per Pax)"
                                                                onclick='openUploadTicketModal({{ $b->id }}, @json($b->voucher_number ?? ("Booking #" . $b->id)), @json($b->persons->map(fn($p) => trim($p->given_name . " " . $p->sur_name))->values()), {{ (int)($b->no_of_pax ?: 1) }}, @json($b->flight_persons ?? []))'>
                                                                <i class="mdi mdi-upload me-1"></i>Uploads Tickets
                                                            </button>
                                                        </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="24" class="text-center py-5">
                                            <div class="py-4">
                                                <i class="mdi mdi-airplane-off text-muted" style="font-size: 48px;"></i>
                                                <h5 class="fw-bold text-muted mt-2">No Booking Flight Records Found</h5>
                                                <p class="text-muted small mb-3">No bookings match the selected flight, airline, or date range criteria.</p>
                                                <a href="{{ route('report.flight') }}" class="btn btn-primary btn-sm">
                                                    <i class="mdi mdi-refresh me-1"></i> Clear Filters
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // ═══════════════════════════════════════
        // COLUMN VISIBILITY TOGGLE (WITH LOCALSTORAGE PERSISTENCE)
        // ═══════════════════════════════════════
        const storageKey = 'flight_report_columns_visibility_v1';
        const defaultHiddenCols = ['given-name', 'surname', 'father-name', 'passport-doi', 'passport-exp', 'dep-pnr', 'ret-pnr', 'maktab', 'client'];

        function applyColumnVisibility(colName, isVisible) {
            const cells = document.querySelectorAll('.col-' + colName);
            cells.forEach(el => {
                if (isVisible) el.classList.remove('col-hidden');
                else el.classList.add('col-hidden');
            });
        }

        function loadSavedColumnState() {
            try {
                const saved = localStorage.getItem(storageKey);
                if (saved) return JSON.parse(saved);
            } catch (e) {
                console.error('Failed to parse column settings from localStorage', e);
            }
            return null;
        }

        function getActiveColumnsString() {
            const activeCols = [];
            checkboxes.forEach(cb => {
                if (cb.checked) {
                    activeCols.push(cb.getAttribute('data-col'));
                }
            });
            return activeCols.length > 0 ? activeCols.join(',') : 'none';
        }

        function updateExportLinksWithColumns() {
            const colStr = getActiveColumnsString();

            document.querySelectorAll('a[href*="export-pdf"], .btn-export-pdf, #btnExportPdf').forEach(btn => {
                try {
                    const url = new URL(btn.href, window.location.href);
                    url.searchParams.set('columns', colStr);
                    btn.href = url.href;
                } catch(e) {}
            });

            document.querySelectorAll('a[href*="export-excel"], .btn-export-excel, #btnExportExcel').forEach(btn => {
                try {
                    const url = new URL(btn.href, window.location.href);
                    url.searchParams.set('columns', colStr);
                    btn.href = url.href;
                } catch(e) {}
            });
        }

        document.querySelectorAll('a[href*="export-pdf"], .btn-export-pdf, #btnExportPdf, a[href*="export-excel"], .btn-export-excel, #btnExportExcel').forEach(btn => {
            btn.addEventListener('click', function() {
                try {
                    const colStr = getActiveColumnsString();
                    const url = new URL(this.href, window.location.href);
                    url.searchParams.set('columns', colStr);
                    this.href = url.href;
                } catch(e) {}
            });
        });

        function saveColumnState(state) {
            try {
                localStorage.setItem(storageKey, JSON.stringify(state));
            } catch (e) {
                console.error('Failed to save column settings to localStorage', e);
            }
            updateExportLinksWithColumns();
        }

        const checkboxes = document.querySelectorAll('.col-toggle-checkbox');
        let state = loadSavedColumnState();

        if (!state) {
            state = {};
            checkboxes.forEach(cb => {
                const col = cb.getAttribute('data-col');
                state[col] = !defaultHiddenCols.includes(col);
            });
            saveColumnState(state);
        }

        // Apply state
        checkboxes.forEach(cb => {
            const col = cb.getAttribute('data-col');
            const isChecked = state[col] !== undefined ? state[col] : !defaultHiddenCols.includes(col);
            cb.checked = isChecked;
            applyColumnVisibility(col, isChecked);

            cb.addEventListener('change', function () {
                const colName = this.getAttribute('data-col');
                const checked = this.checked;
                applyColumnVisibility(colName, checked);
                state[colName] = checked;
                saveColumnState(state);
            });
        });
        updateExportLinksWithColumns();

        // Reset Columns button
        document.getElementById('btnResetColumns')?.addEventListener('click', function () {
            localStorage.removeItem(storageKey);
            checkboxes.forEach(cb => {
                const col = cb.getAttribute('data-col');
                const defaultVisible = !defaultHiddenCols.includes(col);
                cb.checked = defaultVisible;
                applyColumnVisibility(col, defaultVisible);
            });
            const freshState = {};
            checkboxes.forEach(cb => {
                freshState[cb.getAttribute('data-col')] = cb.checked;
            });
            saveColumnState(freshState);
        });

        // ═══════════════════════════════════════
        // CUSTOM MULTI-SELECT DROPDOWN HANDLER
        // ═══════════════════════════════════════
        function initCustomMultiSelect(type, itemLabel, emptyPlaceholder) {
            const wrapper = document.getElementById(type + 'MultiSelectWrapper');
            if (!wrapper) return;

            const triggerBtn = document.getElementById(type + 'TriggerBtn');
            const dropdownMenu = document.getElementById(type + 'DropdownMenu');
            const searchInput = wrapper.querySelector('.multiselect-search');
            const optionsContainer = document.getElementById(type + 'OptionsContainer');
            const countBadge = document.getElementById(type + 'CountBadge');
            const statusLabel = document.getElementById(type + 'StatusLabel');
            const tagsContainer = document.getElementById(type + 'TagsContainer');
            const selectAllBtn = wrapper.querySelector('.btn-multiselect-all');
            const selectNoneBtn = wrapper.querySelector('.btn-multiselect-none');
            const quickClearBtn = wrapper.querySelector('.multiselect-quick-clear');

            function toggleDropdown(show) {
                const isCurrentlyShown = !dropdownMenu.classList.contains('d-none');
                const shouldShow = typeof show === 'boolean' ? show : !isCurrentlyShown;
                if (shouldShow) {
                    dropdownMenu.classList.remove('d-none');
                    triggerBtn.classList.add('active');
                    if (searchInput) setTimeout(() => searchInput.focus(), 50);
                } else {
                    dropdownMenu.classList.add('d-none');
                    triggerBtn.classList.remove('active');
                    if (searchInput) searchInput.value = '';
                    filterOptions('');
                }
            }

            triggerBtn.addEventListener('click', function(e) {
                if (e.target.closest('.remove-tag') || e.target.closest('.multiselect-quick-clear')) return;
                toggleDropdown();
            });

            document.addEventListener('click', function(e) {
                if (!wrapper.contains(e.target)) {
                    dropdownMenu.classList.add('d-none');
                    triggerBtn.classList.remove('active');
                }
            });

            function filterOptions(term) {
                const query = term.toLowerCase().trim();
                optionsContainer.querySelectorAll('.multiselect-option-row').forEach(row => {
                    const text = row.querySelector('.option-text').textContent.toLowerCase();
                    if (!query || text.includes(query)) row.classList.remove('d-none');
                    else row.classList.add('d-none');
                });
            }

            if (searchInput) {
                searchInput.addEventListener('input', function() { filterOptions(this.value); });
            }

            function updateState() {
                const allCheckboxes = optionsContainer.querySelectorAll('.multiselect-checkbox');
                const checkedBoxes = Array.from(allCheckboxes).filter(cb => cb.checked);
                const count = checkedBoxes.length;

                allCheckboxes.forEach(cb => {
                    const row = cb.closest('.multiselect-option-row');
                    if (cb.checked) row.classList.add('checked-row');
                    else row.classList.remove('checked-row');
                });

                if (countBadge) countBadge.textContent = count > 0 ? (count + ' selected') : ('All ' + itemLabel);
                if (statusLabel) statusLabel.textContent = count + ' of ' + allCheckboxes.length + ' selected';

                if (tagsContainer) {
                    tagsContainer.innerHTML = '';
                    if (count === 0) {
                        const span = document.createElement('span');
                        span.className = 'text-muted small placeholder-text';
                        span.textContent = emptyPlaceholder;
                        tagsContainer.appendChild(span);
                    } else if (count <= 2) {
                        checkedBoxes.forEach(cb => {
                            const val = cb.value;
                            const text = cb.closest('.multiselect-option-row').querySelector('.option-text').textContent.trim();
                            const pill = document.createElement('span');
                            pill.className = 'multiselect-tag-pill';
                            pill.innerHTML = `<span class="text-truncate" style="max-width: 120px;" title="${text}">${text}</span><span class="remove-tag" data-target="${type}" data-val="${val}">&times;</span>`;
                            tagsContainer.appendChild(pill);
                        });
                    } else {
                        const badge = document.createElement('span');
                        badge.className = 'badge bg-primary text-white px-2 py-1';
                        badge.style.fontSize = '11px';
                        badge.innerHTML = `<i class="mdi mdi-check-all me-1"></i>${count} ${itemLabel} Selected`;
                        tagsContainer.appendChild(badge);
                    }
                }
            }

            optionsContainer.addEventListener('change', function(e) {
                if (e.target.classList.contains('multiselect-checkbox')) updateState();
            });

            if (selectAllBtn) {
                selectAllBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    optionsContainer.querySelectorAll('.multiselect-option-row:not(.d-none) .multiselect-checkbox').forEach(cb => cb.checked = true);
                    updateState();
                });
            }

            if (selectNoneBtn) {
                selectNoneBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    optionsContainer.querySelectorAll('.multiselect-checkbox').forEach(cb => cb.checked = false);
                    updateState();
                });
            }

            if (quickClearBtn) {
                quickClearBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    optionsContainer.querySelectorAll('.multiselect-checkbox').forEach(cb => cb.checked = false);
                    updateState();
                    const form = wrapper.closest('form');
                    if (form) form.submit();
                });
            }

            wrapper.addEventListener('click', function(e) {
                const removeBtn = e.target.closest('.remove-tag');
                if (removeBtn) {
                    e.stopPropagation();
                    const val = removeBtn.getAttribute('data-val');
                    const cb = optionsContainer.querySelector(`.multiselect-checkbox[value="${val}"]`);
                    if (cb) {
                        cb.checked = false;
                        updateState();
                    }
                }
            });
        }
        initCustomMultiSelect('package', 'Packages', '-- All Packages --');
    });

    function openUploadTicketModal(bookingId, voucherLabel, personNames, noOfPax, flightPersons) {
        const form = document.getElementById('uploadTicketsForm');
        form.action = `{{ route('report.flight.upload-tickets', '__ID__') }}`.replace('__ID__', bookingId);
        document.getElementById('uploadTicketBookingLabel').textContent = voucherLabel;

        const container = document.getElementById('uploadTicketPaxList');
        container.innerHTML = '';

        const totalPax = Math.max(noOfPax || 1, Array.isArray(personNames) ? personNames.length : 0);
        for (let i = 0; i < totalPax; i++) {
            const fp = (Array.isArray(flightPersons) && flightPersons[i]) ? flightPersons[i] : {};
            const name = (Array.isArray(personNames) && personNames[i]) ? personNames[i] : (fp.name || `Passenger ${i + 1}`);
            const existingFile = fp.ticket_file ? `{{ asset('') }}${fp.ticket_file}` : '';

            container.insertAdjacentHTML('beforeend', `
                <div class="border rounded p-3 mb-2 bg-light-subtle">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="text-primary" style="font-size:13px;">
                            <i class="mdi mdi-account-outline me-1"></i> Pax ${i + 1}: ${name}
                        </strong>
                        ${existingFile ? `<a href="${existingFile}" target="_blank" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size:11px;"><i class="mdi mdi-file-check-outline me-1"></i>View Uploaded Ticket</a>` : '<span class="badge bg-secondary-subtle text-secondary" style="font-size:10px;">No Ticket Uploaded</span>'}
                    </div>
                    <input type="hidden" name="pax_names[${i}]" value="${name.replace(/"/g, '&quot;')}">
                    <input type="file" name="tickets[${i}]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                </div>
            `);
        }

        const modalEl = document.getElementById('uploadTicketsModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }
</script>

{{-- Upload Tickets Per Pax Modal --}}
<div class="modal fade" id="uploadTicketsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="uploadTicketsForm" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-light py-2">
                    <h5 class="modal-title fs-15 fw-bold">
                        <i class="mdi mdi-ticket-confirmation-outline text-primary me-1"></i>
                        Upload Passenger Tickets — <span id="uploadTicketBookingLabel" class="text-primary"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted fs-12 mb-3">Upload ticket file (PDF, JPG, PNG, WEBP) for each passenger individually:</p>
                    <div id="uploadTicketPaxList"></div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="mdi mdi-upload me-1"></i> Save Tickets
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
{{-- Flight Addition & Bulk Pilgrim Assignment Modal --}}
<div class="modal fade" id="flightAdditionModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 1140px; width: 96%;">
        <div class="modal-content border-0 shadow-lg" style="max-height: 92vh; display: flex; flex-direction: column; overflow: hidden;">
            <form id="flightAdditionForm" enctype="multipart/form-data" style="display: flex; flex-direction: column; max-height: 92vh; overflow: hidden;">
                @csrf
                <div class="modal-header bg-dark text-white py-2 px-3 flex-shrink-0">
                    <h5 class="modal-title fs-15 fw-bold d-flex align-items-center gap-2">
                        <i class="mdi mdi-airplane-plus text-warning fs-20"></i>
                        <span>Flight Addition & Bulk Haji Assignment (Direct & Connecting Flights)</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3" style="overflow-y: auto; flex: 1 1 auto;">
                    <div id="flightAdditionAlertBox" class="d-none mb-3"></div>

                    {{-- 1. Departure & Arrival Itinerary --}}
                    <div class="row g-3 mb-3">
                        <div class="col-lg-6">
                            <div class="card border border-primary-subtle bg-light-subtle h-100 mb-0">
                                <div class="card-header bg-primary text-white py-2 px-3 d-flex align-items-center justify-content-between">
                                    <h6 class="m-0 fs-13 fw-bold"><i class="mdi mdi-airplane-takeoff me-1"></i> 1. Departure Flight & Ticket</h6>
                                    <button type="button" class="btn btn-xs btn-light text-primary fw-bold px-2 py-0" onclick="addFlightLeg('departure')">
                                        <i class="mdi mdi-plus-circle me-1"></i>Connecting Flight
                                    </button>
                                </div>
                                <div class="card-body p-2">
                                    @if(isset($seatBlocks) && $seatBlocks->count())
                                        <div class="mb-2">
                                            <select id="depSeatBlockSelector" class="form-select form-select-sm border-primary-subtle bg-primary-subtle bg-opacity-10 fw-semibold" onchange="applySeatBlock(this, 'departure')">
                                                <option value="">⚡ Select Departure PNR Seat Block (Optional)</option>
                                                @foreach($seatBlocks as $sb)
                                                    <option value="{{ $sb->pnr }}"
                                                        data-pnr="{{ $sb->pnr }}"
                                                        data-airline="{{ $sb->airline }}"
                                                        data-flight="{{ $sb->flight_number }}"
                                                        data-from="{{ $sb->from_sector }}"
                                                        data-to="{{ $sb->to_sector }}"
                                                        data-date="{{ $sb->flight_date?->format('Y-m-d') }}"
                                                        data-dep-time="{{ $sb->dep_time }}"
                                                        data-arr-time="{{ $sb->arr_time }}"
                                                        data-remaining="{{ $sb->remaining_seats }}"
                                                        data-total="{{ $sb->total_seats }}">
                                                        {{ $sb->pnr }} — {{ $sb->airline ?: 'Airline' }} {{ $sb->flight_number ? "({$sb->flight_number})" : '' }} | {{ $sb->from_sector ?: '?' }}→{{ $sb->to_sector ?: '?' }} {{ $sb->flight_date ? '· ' . $sb->flight_date->format('d M') : '' }} | {{ $sb->remaining_seats }}/{{ $sb->total_seats }} left
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-5">
                                            <label class="form-label fs-11 fw-bold mb-0">Departure PNR</label>
                                            <input type="text" name="departure_pnr" class="form-control form-control-sm text-uppercase fw-bold" placeholder="e.g. ABC123">
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label fs-11 fw-bold mb-0 text-primary">
                                                <i class="mdi mdi-file-pdf-box me-1"></i>Departure Ticket File (PDF / Image)
                                            </label>
                                            <div class="input-group input-group-sm">
                                                <input type="file" name="departure_ticket" id="depTicketFileInput" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                                                <button type="button" class="btn btn-outline-primary fw-bold text-nowrap" onclick="scanFlightTicket('departure', this)" title="Auto-fill from Ticket PDF/Image">
                                                    <i class="mdi mdi-auto-fix me-1"></i>Auto-Read
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Departure Legs Container --}}
                                    <div id="departureLegsContainer" class="d-flex flex-column gap-2">
                                        <div class="p-2 bg-white border rounded flight-leg-row" data-leg="0">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="badge bg-primary-subtle text-primary fs-10 fw-bold">Leg 1 (Main Departure)</span>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-md-4">
                                                    <select name="departure_legs[0][airline]" class="form-select form-select-sm flight-airline-select">
                                                        <option value="">-- Select Airline --</option>
                                                        @foreach($allAirlines as $al)
                                                            <option value="{{ $al }}">{{ $al }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <input type="text" name="departure_legs[0][flight]" class="form-control form-control-sm text-uppercase" placeholder="Flight # (e.g. SV 701)">
                                                </div>
                                                <div class="col-md-4">
                                                    <input type="date" name="departure_legs[0][date]" class="form-control form-control-sm" title="Departure Date">
                                                </div>
                                                <div class="col-md-6">
                                                    <input type="text" name="departure_legs[0][from]" class="form-control form-control-sm text-uppercase fw-semibold" placeholder="From (e.g. KHI)">
                                                    <input type="text" name="departure_legs[0][dep_time]" class="form-control form-control-sm mt-1" placeholder="Departure Time (e.g. 02:30 AM)">
                                                </div>
                                                <div class="col-md-6">
                                                    <input type="text" name="departure_legs[0][to]" class="form-control form-control-sm text-uppercase fw-semibold" placeholder="To (e.g. JED / DXB)">
                                                    <input type="text" name="departure_legs[0][arr_time]" class="form-control form-control-sm mt-1" placeholder="Arrival Time (e.g. 06:15 AM)">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="card border border-success-subtle bg-light-subtle h-100 mb-0">
                                <div class="card-header bg-success text-white py-2 px-3 d-flex align-items-center justify-content-between">
                                    <h6 class="m-0 fs-13 fw-bold"><i class="mdi mdi-airplane-landing me-1"></i> 2. Arrival / Return Flight & Ticket</h6>
                                    <button type="button" class="btn btn-xs btn-light text-success fw-bold px-2 py-0" onclick="addFlightLeg('arrival')">
                                        <i class="mdi mdi-plus-circle me-1"></i>Connecting Flight
                                    </button>
                                </div>
                                <div class="card-body p-2">
                                    @if(isset($seatBlocks) && $seatBlocks->count())
                                        <div class="mb-2">
                                            <select id="arrSeatBlockSelector" class="form-select form-select-sm border-success-subtle bg-success-subtle bg-opacity-10 fw-semibold" onchange="applySeatBlock(this, 'arrival')">
                                                <option value="">⚡ Select Return PNR Seat Block (Optional)</option>
                                                @foreach($seatBlocks as $sb)
                                                    @php $rPnr = !empty($sb->return_pnr) ? $sb->return_pnr : $sb->pnr; @endphp
                                                    <option value="{{ $rPnr }}"
                                                        data-pnr="{{ $rPnr }}"
                                                        data-airline="{{ $sb->airline }}"
                                                        data-flight="{{ $sb->return_flight_number ?: $sb->flight_number }}"
                                                        data-from="{{ $sb->return_from_sector ?: $sb->to_sector }}"
                                                        data-to="{{ $sb->return_to_sector ?: $sb->from_sector }}"
                                                        data-date="{{ $sb->return_date?->format('Y-m-d') }}"
                                                        data-dep-time="{{ $sb->return_dep_time }}"
                                                        data-arr-time="{{ $sb->return_arr_time }}"
                                                        data-remaining="{{ $sb->remaining_seats }}"
                                                        data-total="{{ $sb->total_seats }}">
                                                        {{ $rPnr }} — {{ $sb->airline ?: 'Airline' }} {{ $sb->return_flight_number ? "({$sb->return_flight_number})" : '' }} | {{ ($sb->return_from_sector ?: $sb->to_sector ?: '?') }}→{{ ($sb->return_to_sector ?: $sb->from_sector ?: '?') }} {{ $sb->return_date ? '· ' . $sb->return_date->format('d M') : '' }} | {{ $sb->remaining_seats }}/{{ $sb->total_seats }} left
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-5">
                                            <label class="form-label fs-11 fw-bold mb-0">Return PNR</label>
                                            <input type="text" name="arrival_pnr" class="form-control form-control-sm text-uppercase fw-bold" placeholder="e.g. XYZ789">
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label fs-11 fw-bold mb-0 text-success">
                                                <i class="mdi mdi-file-pdf-box me-1"></i>Arrival / Return Ticket File (PDF / Image)
                                            </label>
                                            <div class="input-group input-group-sm">
                                                <input type="file" name="arrival_ticket" id="arrTicketFileInput" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                                                <button type="button" class="btn btn-outline-success fw-bold text-nowrap" onclick="scanFlightTicket('arrival', this)" title="Auto-fill from Ticket PDF/Image">
                                                    <i class="mdi mdi-auto-fix me-1"></i>Auto-Read
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Arrival Legs Container --}}
                                    <div id="arrivalLegsContainer" class="d-flex flex-column gap-2">
                                        <div class="p-2 bg-white border rounded flight-leg-row" data-leg="0">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="badge bg-success-subtle text-success fs-10 fw-bold">Leg 1 (Main Return)</span>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-md-4">
                                                    <select name="arrival_legs[0][airline]" class="form-select form-select-sm flight-airline-select">
                                                        <option value="">-- Select Airline --</option>
                                                        @foreach($allAirlines as $al)
                                                            <option value="{{ $al }}">{{ $al }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <input type="text" name="arrival_legs[0][flight]" class="form-control form-control-sm text-uppercase" placeholder="Flight # (e.g. SV 702)">
                                                </div>
                                                <div class="col-md-4">
                                                    <input type="date" name="arrival_legs[0][date]" class="form-control form-control-sm" title="Return Date">
                                                </div>
                                                <div class="col-md-6">
                                                    <input type="text" name="arrival_legs[0][from]" class="form-control form-control-sm text-uppercase fw-semibold" placeholder="From (e.g. MED / JED)">
                                                    <input type="text" name="arrival_legs[0][dep_time]" class="form-control form-control-sm mt-1" placeholder="Departure Time (e.g. 11:15 PM)">
                                                </div>
                                                <div class="col-md-6">
                                                    <input type="text" name="arrival_legs[0][to]" class="form-control form-control-sm text-uppercase fw-semibold" placeholder="To (e.g. KHI / DXB)">
                                                    <input type="text" name="arrival_legs[0][arr_time]" class="form-control form-control-sm mt-1" placeholder="Arrival Time (e.g. 05:30 AM)">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <datalist id="flightAdditionAirlines">
                        @foreach($allAirlines as $al)
                            <option value="{{ $al }}">
                        @endforeach
                    </datalist>

                    {{-- 2. Select Hajis / Pilgrims by Passport # / Name / HB # --}}
                    <div class="card border shadow-none mb-0">
                        <div class="card-header bg-light py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <h6 class="m-0 fs-13 fw-bold text-dark">
                                    <i class="mdi mdi-account-multiple-check text-primary me-1"></i> 3. Select Hajis / Pilgrims (Search by Passport No, Name, Hajj ID, HB #)
                                </h6>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary px-2 py-1 fs-12" id="selectedHajisCountBadge">0 Hajis Selected</span>
                                <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2" onclick="clearSelectedHajis()">Clear All</button>
                            </div>
                        </div>
                        <div class="card-body p-2">
                            <div class="row g-2 align-items-center mb-2">
                                <div class="col-md-5">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-white"><i class="mdi mdi-passport text-primary"></i></span>
                                        <input type="text" id="hajiSearchInput" class="form-control" placeholder="Type Passport No (e.g. AG7988741), Name, Hajj ID, HB #..." oninput="debouncedSearchHajis()">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <select id="hajiPackageFilter" class="form-select form-select-sm" onchange="fetchHajisForFlight()">
                                        <option value="all">All Packages</option>
                                        @foreach($packages as $pkg)
                                            <option value="{{ $pkg->id }}">{{ $pkg->package_title ?? $pkg->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 d-flex align-items-center justify-content-end gap-3">
                                    <div class="form-check m-0">
                                        <input class="form-check-input" type="checkbox" id="hajiOnlyUnassignedCheck" checked onchange="fetchHajisForFlight()">
                                        <label class="form-check-label fs-12 fw-semibold" for="hajiOnlyUnassignedCheck">
                                            Hide Already Assigned Hajis
                                        </label>
                                    </div>
                                    <button type="button" class="btn btn-xs btn-outline-primary" onclick="fetchHajisForFlight()">
                                        <i class="mdi mdi-magnify me-1"></i>Search
                                    </button>
                                </div>
                            </div>

                            {{-- Selected Pills Preview --}}
                            <div id="selectedHajisPills" class="d-flex flex-wrap gap-1 mb-2 d-none" style="max-height: 70px; overflow-y: auto;"></div>

                            <div class="table-responsive border rounded" style="max-height: 220px; overflow-y: auto;">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead class="table-light sticky-top">
                                        <tr class="fs-11 text-uppercase">
                                            <th class="text-center" style="width: 38px;">
                                                <input type="checkbox" id="selectAllVisibleHajis" class="form-check-input" onchange="toggleAllVisibleHajis(this.checked)" title="Select All Visible">
                                            </th>
                                            <th>Passport No</th>
                                            <th>Pilgrim Full Name</th>
                                            <th>Hajj ID / HB #</th>
                                            <th>Voucher</th>
                                            <th>Package</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="hajiSearchResultsBody" class="fs-12">
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">Loading pilgrims...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3 justify-content-between flex-shrink-0 border-top">
                    <span class="text-muted fs-12"><i class="mdi mdi-information-outline me-1"></i>Direct ya Connecting flight & Tickets ek click me assign honge.</span>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-sm btn-success fw-bold px-3" id="btnSaveFlightAddition">
                            <i class="mdi mdi-check-circle me-1"></i> Save & Assign Flight to Selected Hajis
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    let depLegIndex = 1;
    let arrLegIndex = 1;

    function addFlightLeg(direction) {
        const isDep = direction === 'departure';
        const container = document.getElementById(isDep ? 'departureLegsContainer' : 'arrivalLegsContainer');
        const idx = isDep ? depLegIndex++ : arrLegIndex++;
        const prefix = isDep ? 'departure_legs' : 'arrival_legs';
        const badgeCls = isDep ? 'bg-warning-subtle text-dark' : 'bg-warning-subtle text-dark';
        const legCount = container.querySelectorAll('.flight-leg-row').length + 1;

        const row = document.createElement('div');
        row.className = 'p-2 bg-white border border-warning-subtle rounded flight-leg-row';
        row.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="badge ${badgeCls} fs-10 fw-bold">Connecting Leg #${legCount}</span>
                <button type="button" class="btn btn-xs btn-outline-danger py-0 px-1" onclick="this.closest('.flight-leg-row').remove()" title="Remove Leg">
                    <i class="mdi mdi-close"></i> Remove
                </button>
            </div>
            <div class="row g-2">
                <div class="col-md-3">
                    <select name="${prefix}[${idx}][airline]" class="form-select form-select-sm flight-airline-select">
                        <option value="">-- Airline --</option>
                        @foreach($allAirlines as $al)
                            <option value="{{ $al }}">{{ $al }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="${prefix}[${idx}][flight]" class="form-control form-control-sm text-uppercase" placeholder="Flight # (e.g. EK 803)">
                </div>
                <div class="col-md-3">
                    <input type="date" name="${prefix}[${idx}][date]" class="form-control form-control-sm" title="Date">
                </div>
                <div class="col-md-3">
                    <input type="text" name="${prefix}[${idx}][layover]" class="form-control form-control-sm" placeholder="Layover (e.g. 3h 20m)">
                </div>
                <div class="col-md-6">
                    <input type="text" name="${prefix}[${idx}][from]" class="form-control form-control-sm text-uppercase fw-semibold" placeholder="Via / From (e.g. DXB)">
                    <input type="text" name="${prefix}[${idx}][dep_time]" class="form-control form-control-sm mt-1" placeholder="Departure Time (e.g. 08:00 AM)">
                </div>
                <div class="col-md-6">
                    <input type="text" name="${prefix}[${idx}][to]" class="form-control form-control-sm text-uppercase fw-semibold" placeholder="To (e.g. JED / KHI)">
                    <input type="text" name="${prefix}[${idx}][arr_time]" class="form-control form-control-sm mt-1" placeholder="Arrival Time (e.g. 10:15 AM)">
                </div>
            </div>
        `;
        container.appendChild(row);
    }
    const selectedHajisMap = new Map();
    let hajiSearchTimer = null;

    function setFieldOrSelectValue(el, val) {
        if (!el || val === undefined || val === null) return;
        const strVal = String(val).trim();
        if (el.tagName === 'SELECT') {
            let matched = '';
            Array.from(el.options).forEach(opt => {
                if (opt.value.toLowerCase() === strVal.toLowerCase()) {
                    matched = opt.value;
                }
            });
            if (!matched && strVal !== '') {
                const newOpt = document.createElement('option');
                newOpt.value = strVal;
                newOpt.textContent = strVal;
                el.appendChild(newOpt);
                matched = strVal;
            }
            el.value = matched;
        } else {
            el.value = strVal;
        }
    }

    function applySeatBlock(sel, direction) {
        const opt = sel.options[sel.selectedIndex];
        if (!opt || !opt.value) return;

        const isDep = direction === 'departure';
        const d = opt.dataset;
        const prefix = isDep ? 'departure_legs[0]' : 'arrival_legs[0]';
        const setByName = (name, val) => setFieldOrSelectValue(document.querySelector(`[name="${name}"]`), val || '');

        setByName(isDep ? 'departure_pnr' : 'arrival_pnr', d.pnr);
        setByName(`${prefix}[airline]`, d.airline);
        setByName(`${prefix}[flight]`, d.flight);
        setByName(`${prefix}[from]`, d.from);
        setByName(`${prefix}[to]`, d.to);
        setByName(`${prefix}[date]`, d.date);
        setByName(`${prefix}[dep_time]`, d.depTime);
        setByName(`${prefix}[arr_time]`, d.arrTime);
    }

    function scanFlightTicket(direction, btn) {
        const isDep = direction === 'departure';
        const fileInput = document.getElementById(isDep ? 'depTicketFileInput' : 'arrTicketFileInput');
        if (!fileInput || !fileInput.files || !fileInput.files[0]) {
            alert('Pehle ' + (isDep ? 'Departure' : 'Arrival / Return') + ' ticket PDF ya Image select karein.');
            return;
        }

        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Reading...';

        const fd = new FormData();
        fd.append('ticket_file', fileInput.files[0]);
        fd.append('_token', '{{ csrf_token() }}');

        fetch('{{ route('report.flight.scan-ticket') }}', {
            method: 'POST',
            body: fd,
            headers: { 'Accept': 'application/json' },
        })
        .then(r => r.json().then(j => ({ ok: r.ok, j })))
        .then(({ ok, j }) => {
            if (!ok || !j.success) {
                alert(j.message || 'Ticket read nahi ho saka. Image upload karke try karein.');
                return;
            }
            const data = j.data || {};
            const pnrInput = document.querySelector(`input[name="${isDep ? 'departure_pnr' : 'arrival_pnr'}"]`);
            if (pnrInput && data.pnr) pnrInput.value = data.pnr;

            const legs = Array.isArray(data.legs) ? data.legs : [];
            const prefix = isDep ? 'departure_legs' : 'arrival_legs';
            const container = document.getElementById(isDep ? 'departureLegsContainer' : 'arrivalLegsContainer');

            // Remove old connecting legs before populating new ones
            container.querySelectorAll('.flight-leg-row:not([data-leg="0"])').forEach(el => el.remove());

            legs.forEach((leg, i) => {
                if (i > 0) {
                    addFlightLeg(direction);
                }
                const rows = container.querySelectorAll('.flight-leg-row');
                const row = rows[i];
                if (!row) return;
                const setVal = (key, val) => {
                    const inp = row.querySelector(`[name$="[${key}]"]`);
                    if (inp && val) setFieldOrSelectValue(inp, val);
                };
                setVal('airline', leg.airline || '');
                setVal('flight', (leg.flight || '').toUpperCase());
                setVal('from', (leg.from || '').toUpperCase());
                setVal('to', (leg.to || '').toUpperCase());
                setVal('date', leg.date || '');
                setVal('dep_time', leg.dep_time || leg.time || '');
                setVal('arr_time', leg.arr_time || '');
                setVal('layover', leg.layover || '');
            });

            const alertBox = document.getElementById('flightAdditionAlertBox');
            if (alertBox) {
                alertBox.className = 'alert alert-success py-2 px-3 small mb-2';
                alertBox.innerHTML = `<i class="mdi mdi-check-circle me-1"></i><strong>Ticket Auto-Read Success!</strong> PNR: <strong>${data.pnr || '—'}</strong> · ${legs.length} leg(s) filled. Please verify before saving.`;
                alertBox.classList.remove('d-none');
            }
        })
        .catch(() => {
            alert('Ticket scan failed. Please check internet/API and try again.');
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        });
    }

    function openFlightAdditionModal() {
        document.getElementById('flightAdditionAlertBox').classList.add('d-none');
        fetchHajisForFlight();
        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('flightAdditionModal'));
        modal.show();
    }

    function debouncedSearchHajis() {
        clearTimeout(hajiSearchTimer);
        hajiSearchTimer = setTimeout(fetchHajisForFlight, 280);
    }

    function fetchHajisForFlight() {
        const q = document.getElementById('hajiSearchInput')?.value.trim() || '';
        const pkgId = document.getElementById('hajiPackageFilter')?.value || 'all';
        const onlyUnassigned = document.getElementById('hajiOnlyUnassignedCheck')?.checked ? '1' : '0';
        const tbody = document.getElementById('hajiSearchResultsBody');

        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-3 text-muted"><i class="mdi mdi-loading mdi-spin me-1"></i>Searching Hajis...</td></tr>';

        const url = `{{ route('report.flight.search-pilgrims') }}?q=${encodeURIComponent(q)}&package_id=${encodeURIComponent(pkgId)}&only_unassigned=${onlyUnassigned}`;
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(res => {
                if (!res.success || !res.data || res.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No matching Hajis found.</td></tr>';
                    document.getElementById('selectAllVisibleHajis').checked = false;
                    return;
                }

                let html = '';
                res.data.forEach(p => {
                    const isChecked = selectedHajisMap.has(p.id) ? 'checked' : '';
                    const rowClass = selectedHajisMap.has(p.id) ? 'table-primary' : '';
                    const statusHtml = p.has_flight
                        ? `<span class="badge bg-info-subtle text-info border border-info-subtle">${p.current_flight || 'Assigned'}</span>`
                        : `<span class="badge bg-warning-subtle text-dark border border-warning-subtle">Unassigned</span>`;

                    html += `
                        <tr class="${rowClass}" style="cursor: pointer;" onclick="toggleHajiRowClick(${p.id}, event)">
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input haji-select-cb" data-id="${p.id}"
                                       data-name="${String(p.full_name).replace(/"/g, '&quot;')}"
                                       data-pass="${String(p.passport_number).replace(/"/g, '&quot;')}"
                                       ${isChecked} onclick="event.stopPropagation(); handleHajiCheckboxChange(this)">
                            </td>
                            <td class="font-monospace fw-bold text-primary">${p.passport_number}</td>
                            <td class="fw-semibold text-dark">${p.full_name} <small class="text-muted">(${p.gender})</small></td>
                            <td><span class="badge bg-light text-dark border">${p.hajj_id}</span> <span class="badge bg-dark text-white">${p.hb_number}</span></td>
                            <td>${p.voucher_number}</td>
                            <td><small>${p.package_name}</small></td>
                            <td>${statusHtml}</td>
                        </tr>`;
                });
                tbody.innerHTML = html;
                syncSelectAllCheckboxState();
            })
            .catch(() => {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-3 text-danger">Error loading Hajis list.</td></tr>';
            });
    }

    function toggleHajiRowClick(id, event) {
        if (event && event.target && event.target.tagName === 'INPUT') return;
        const cb = document.querySelector(`.haji-select-cb[data-id="${id}"]`);
        if (cb) {
            cb.checked = !cb.checked;
            handleHajiCheckboxChange(cb);
        }
    }

    function handleHajiCheckboxChange(cb) {
        const id = parseInt(cb.getAttribute('data-id'), 10);
        const name = cb.getAttribute('data-name');
        const pass = cb.getAttribute('data-pass');
        const tr = cb.closest('tr');

        if (cb.checked) {
            selectedHajisMap.set(id, { id, name, pass });
            if (tr) tr.classList.add('table-primary');
        } else {
            selectedHajisMap.delete(id);
            if (tr) tr.classList.remove('table-primary');
        }
        renderSelectedHajisUI();
        syncSelectAllCheckboxState();
    }

    function toggleAllVisibleHajis(checked) {
        document.querySelectorAll('.haji-select-cb').forEach(cb => {
            cb.checked = checked;
            const id = parseInt(cb.getAttribute('data-id'), 10);
            const name = cb.getAttribute('data-name');
            const pass = cb.getAttribute('data-pass');
            const tr = cb.closest('tr');
            if (checked) {
                selectedHajisMap.set(id, { id, name, pass });
                if (tr) tr.classList.add('table-primary');
            } else {
                selectedHajisMap.delete(id);
                if (tr) tr.classList.remove('table-primary');
            }
        });
        renderSelectedHajisUI();
    }

    function syncSelectAllCheckboxState() {
        const allCbs = document.querySelectorAll('.haji-select-cb');
        const checkedCbs = document.querySelectorAll('.haji-select-cb:checked');
        const master = document.getElementById('selectAllVisibleHajis');
        if (master) {
            master.checked = allCbs.length > 0 && allCbs.length === checkedCbs.length;
        }
    }

    function clearSelectedHajis() {
        selectedHajisMap.clear();
        document.querySelectorAll('.haji-select-cb').forEach(cb => {
            cb.checked = false;
            cb.closest('tr')?.classList.remove('table-primary');
        });
        renderSelectedHajisUI();
        syncSelectAllCheckboxState();
    }

    function removeSelectedHaji(id) {
        selectedHajisMap.delete(id);
        const cb = document.querySelector(`.haji-select-cb[data-id="${id}"]`);
        if (cb) {
            cb.checked = false;
            cb.closest('tr')?.classList.remove('table-primary');
        }
        renderSelectedHajisUI();
        syncSelectAllCheckboxState();
    }

    function renderSelectedHajisUI() {
        const count = selectedHajisMap.size;
        document.getElementById('selectedHajisCountBadge').textContent = `${count} Haji${count === 1 ? '' : 's'} Selected`;
        const pillsEl = document.getElementById('selectedHajisPills');
        if (count === 0) {
            pillsEl.classList.add('d-none');
            pillsEl.innerHTML = '';
            return;
        }
        pillsEl.classList.remove('d-none');
        let html = '';
        selectedHajisMap.forEach(item => {
            html += `<span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 d-inline-flex align-items-center gap-1">
                <span>${item.name} (${item.pass})</span>
                <i class="mdi mdi-close-circle text-danger" style="cursor:pointer;" onclick="removeSelectedHaji(${item.id})"></i>
            </span>`;
        });
        pillsEl.innerHTML = html;
    }

    document.getElementById('flightAdditionForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const alertBox = document.getElementById('flightAdditionAlertBox');
        if (selectedHajisMap.size === 0) {
            alertBox.className = 'alert alert-danger py-2 px-3 fs-12 mb-3';
            alertBox.textContent = 'Please select at least 1 Haji to assign this flight.';
            return;
        }

        const btn = document.getElementById('btnSaveFlightAddition');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="mdi mdi-loading mdi-spin me-1"></i> Saving & Uploading...';

        const fd = new FormData(this);
        selectedHajisMap.forEach(item => {
            fd.append('person_ids[]', item.id);
        });

        fetch(`{{ route('report.flight.bulk-assign') }}`, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                alertBox.className = 'alert alert-success py-2 px-3 fs-12 mb-3';
                alertBox.innerHTML = `<i class="mdi mdi-check-circle me-1"></i> ${res.message}`;
                setTimeout(() => window.location.reload(), 800);
            } else {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                alertBox.className = 'alert alert-danger py-2 px-3 fs-12 mb-3';
                alertBox.textContent = res.message || 'Could not assign flight.';
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = origHtml;
            alertBox.className = 'alert alert-danger py-2 px-3 fs-12 mb-3';
            alertBox.textContent = 'Network or validation error occurred while saving.';
        });
    });
</script>
@endsection
