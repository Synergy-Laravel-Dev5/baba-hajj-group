@extends('layout.master')
@section('title', 'Visa Documents')

@section('content')
<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column justify-content-between gap-2">
                <div>
                    <h4 class="fs-18 fw-bold m-0 d-flex align-items-center gap-2">
                        <i class="mdi mdi-passport text-primary"></i> Visa Documents
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-12 text-uppercase">{{ $packageType }}</span>
                    </h4>
                    <small class="text-muted">Har booking ke tamaam hajji ek saath line-wise — Full Name, Passport #, DOB aur Visa upload.</small>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('visa-documents.index', ['package_type' => 'hajj']) }}"
                        class="btn btn-sm {{ $packageType === 'hajj' ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary' }}">
                        <i class="mdi mdi-kaaba me-1"></i>Hajj
                    </a>
                    <a href="{{ route('visa-documents.index', ['package_type' => 'umrah']) }}"
                        class="btn btn-sm {{ $packageType === 'umrah' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">
                        <i class="mdi mdi-mosque me-1"></i>Umrah
                    </a>
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show py-2">
                    <i class="mdi mdi-check-circle me-1"></i>{{ session('success') }}
                    <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(isset($errors) && $errors->any())
                <div class="alert alert-danger alert-dismissible fade show py-2">
                    <ul class="mb-0 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
                </div>
            @endif

            {{-- Summary Stats --}}
            <div class="row g-3 mb-3">
                <div class="col-md-3 col-6">
                    <div class="card border shadow-sm mb-0">
                        <div class="card-body py-2 px-3">
                            <div class="text-muted small fw-semibold">Bookings</div>
                            <h4 class="fw-bold mb-0">{{ $totalBookings }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border shadow-sm mb-0">
                        <div class="card-body py-2 px-3">
                            <div class="text-primary small fw-semibold">Total Pilgrims</div>
                            <h4 class="fw-bold text-primary mb-0">{{ $totalPilgrims }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border shadow-sm mb-0">
                        <div class="card-body py-2 px-3">
                            <div class="text-success small fw-semibold">Visa Uploaded</div>
                            <h4 class="fw-bold text-success mb-0" id="statUploaded">{{ $uploadedCount }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border shadow-sm mb-0">
                        <div class="card-body py-2 px-3">
                            <div class="text-danger small fw-semibold">Visa Pending</div>
                            <h4 class="fw-bold text-danger mb-0" id="statPending">{{ $pendingCount }}</h4>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Filters --}}
            <div class="card border shadow-sm mb-3">
                <div class="card-body py-2 px-3">
                    <form method="GET" action="{{ route('visa-documents.index') }}" class="row g-2 align-items-end">
                        <input type="hidden" name="package_type" value="{{ $packageType }}">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold mb-1">Search</label>
                            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm"
                                placeholder="Prefix (AZ 01), Invoice, Name, Passport # or CNIC...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Visa Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All Pilgrims</option>
                                <option value="uploaded" {{ $statusFilter === 'uploaded' ? 'selected' : '' }}>Uploaded Only</option>
                                <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending Only</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm px-3"><i class="mdi mdi-magnify me-1"></i>Filter</button>
                            <a href="{{ route('visa-documents.index', ['package_type' => $packageType]) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Booking-wise Grouped Table (Line-wise) --}}
            <div class="card border shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 45px;" class="text-center">#</th>
                                    <th style="width: 95px;" class="text-center">Prefix</th>
                                    <th>Full Name</th>
                                    <th style="width: 150px;">Passport Number</th>
                                    <th style="width: 130px;">Date of Birth</th>
                                    <th style="width: 115px;" class="text-center">Visa Status</th>
                                    <th style="width: 310px;">Upload Visa Document</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $serial = 1; @endphp
                                @forelse($bookings as $booking)
                                    @php
                                        $bPersons = $booking->filtered_persons;
                                        $bUploaded = $bPersons->filter(fn($p) => !empty($docsByPerson->get($p->id)?->visa))->count();
                                    @endphp
                                    {{-- Booking Group Header Row --}}
                                    <tr class="table-primary bg-opacity-25">
                                        <td colspan="7" class="py-2 px-3">
                                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <span class="badge bg-dark fs-12 px-2 py-1">{{ $booking->booking_prefix }}</span>
                                                    <span class="badge bg-white text-dark border">{{ $booking->voucher_number ?: ('INV-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT)) }}</span>
                                                    <strong class="text-dark">{{ $booking->client?->name ?? 'N/A' }}</strong>
                                                    @if($booking->company)
                                                        <small class="text-muted">· Ref: {{ $booking->company->company_name }}</small>
                                                    @endif
                                                </div>
                                                <span class="badge {{ $bUploaded === $bPersons->count() ? 'bg-success' : 'bg-secondary' }}">
                                                    Visa: {{ $bUploaded }} / {{ $bPersons->count() }}
                                                </span>
                                            </div>
                                        </td>
                                    </tr>

                                    {{-- All Persons of this Booking together line-wise --}}
                                    @foreach($bPersons as $p)
                                        @php
                                            $doc = $docsByPerson->get($p->id);
                                            $visaPath = $doc?->visa;
                                            $hasVisa = !empty($visaPath);
                                            $dobFormatted = $p->dob ? \Carbon\Carbon::parse($p->dob)->format('d M Y') : '—';
                                        @endphp
                                        <tr id="visa-row-{{ $p->id }}">
                                            <td class="text-center text-muted small">{{ $serial++ }}</td>
                                            <td class="text-center">
                                                <span class="badge bg-light text-dark border">{{ $booking->booking_prefix }}</span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $p->full_name }}</div>
                                                @if($p->hajj_id)
                                                    <small class="text-muted">Hajj ID: {{ $p->hajj_id }}</small>
                                                @endif
                                            </td>
                                            <td class="font-monospace">{{ $p->passport_number ?: '—' }}</td>
                                            <td>{{ $dobFormatted }}</td>
                                            <td class="text-center" id="visa-status-{{ $p->id }}">
                                                @if($hasVisa)
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Uploaded</span>
                                                @else
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Pending</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column gap-1">
                                                    <div class="d-flex align-items-center gap-1" id="visa-actions-{{ $p->id }}">
                                                        @if($hasVisa)
                                                            <a href="{{ asset($visaPath) }}" target="_blank" class="btn btn-xs btn-outline-success py-0 px-2">
                                                                <i class="mdi mdi-eye me-1"></i>View Visa
                                                            </a>
                                                            <form action="{{ route('visa-documents.destroy', $p->id) }}" method="POST" class="d-inline"
                                                                onsubmit="return confirm('Delete visa for {{ addslashes($p->full_name) }}?');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-xs btn-outline-danger py-0 px-2" title="Delete Visa">
                                                                    <i class="mdi mdi-delete"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                    <form action="{{ route('visa-documents.upload', $p->id) }}" method="POST" enctype="multipart/form-data"
                                                        class="d-flex align-items-center gap-1 visa-upload-form" data-person-id="{{ $p->id }}">
                                                        @csrf
                                                        <input type="file" name="visa_file" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                                            class="form-control form-control-sm" required>
                                                        <button type="submit" class="btn btn-sm btn-primary px-2 text-nowrap">
                                                            <i class="mdi mdi-upload"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="mdi mdi-passport-alert fs-36 d-block mb-2"></i>
                                            No pilgrims found for the selected filters.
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
@endsection
