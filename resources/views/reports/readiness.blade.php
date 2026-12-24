@extends('layout.master')
@section('title', 'Hajj Readiness Dashboard')

@section('content')
<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column justify-content-between gap-2">
                <div>
                    <h4 class="fs-18 fw-bold m-0 d-flex align-items-center gap-2">
                        <i class="mdi mdi-shield-check text-success"></i> Hajj Readiness Dashboard
                        <span class="badge bg-success-subtle text-success border border-success-subtle fs-12 text-uppercase">{{ $packageType }}</span>
                    </h4>
                    <small class="text-muted">Ek hi screen par har haji ka 9-point readiness score: Passport, CNIC, Photo, Medical, Visa, Flight, Room, Bus & Payment.</small>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <span class="badge bg-primary fs-12 px-3 py-2">Avg Readiness: {{ $summary['avg_pct'] }}%</span>
                    <a href="{{ route('report.readiness', ['package_type' => 'hajj']) }}"
                        class="btn btn-sm {{ $packageType === 'hajj' ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary' }}">Hajj</a>
                    <a href="{{ route('report.readiness', ['package_type' => 'umrah']) }}"
                        class="btn btn-sm {{ $packageType === 'umrah' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">Umrah</a>
                </div>
            </div>

            {{-- One-Click Filter Pills --}}
            <div class="card border shadow-sm mb-3">
                <div class="card-body py-2 px-3">
                    <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                        @php
                            $pills = [
                                ['key' => 'all',      'label' => 'All Pilgrims',      'count' => $summary['total'],    'cls' => 'primary'],
                                ['key' => 'ready',    'label' => 'Ready to Fly ✅',    'count' => $summary['ready'],    'cls' => 'success'],
                                ['key' => 'passport', 'label' => 'Passport Pending',  'count' => $summary['passport'], 'cls' => 'danger'],
                                ['key' => 'cnic',     'label' => 'CNIC Pending',      'count' => $summary['cnic'],     'cls' => 'danger'],
                                ['key' => 'photo',    'label' => 'Photo Pending',     'count' => $summary['photo'],    'cls' => 'warning'],
                                ['key' => 'medical',  'label' => 'Medical Pending',   'count' => $summary['medical'],  'cls' => 'warning'],
                                ['key' => 'visa',     'label' => 'Visa Pending',      'count' => $summary['visa'],     'cls' => 'danger'],
                                ['key' => 'flight',   'label' => 'Ticket Pending',    'count' => $summary['flight'],   'cls' => 'info'],
                                ['key' => 'room',     'label' => 'Room Pending',      'count' => $summary['room'],     'cls' => 'secondary'],
                                ['key' => 'bus',      'label' => 'Bus Pending',       'count' => $summary['bus'],      'cls' => 'secondary'],
                                ['key' => 'payment',  'label' => 'Payment Pending',   'count' => $summary['payment'],  'cls' => 'danger'],
                            ];
                        @endphp
                        @foreach($pills as $pill)
                            <a href="{{ route('report.readiness', ['package_type' => $packageType, 'filter' => $pill['key'], 'search' => $search]) }}"
                               class="btn btn-sm {{ $filter === $pill['key'] ? 'btn-' . $pill['cls'] . ' fw-bold' : 'btn-outline-' . $pill['cls'] }} py-1 px-2 fs-12">
                                {{ $pill['label'] }}
                                <span class="badge {{ $filter === $pill['key'] ? 'bg-white text-dark' : 'bg-' . $pill['cls'] . ' text-white' }} ms-1">{{ $pill['count'] }}</span>
                            </a>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ route('report.readiness') }}" class="row g-2 align-items-center">
                        <input type="hidden" name="package_type" value="{{ $packageType }}">
                        <input type="hidden" name="filter" value="{{ $filter }}">
                        <div class="col-md-5">
                            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm"
                                placeholder="Search by Prefix (AZ 01), Name, Passport, CNIC, Invoice...">
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm px-3"><i class="mdi mdi-magnify me-1"></i>Search</button>
                            <a href="{{ route('report.readiness', ['package_type' => $packageType]) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        </div>
                        <div class="col-md-4 text-md-end small text-muted">
                            Showing <strong>{{ $rows->count() }}</strong> pilgrim(s)
                        </div>
                    </form>
                </div>
            </div>

            {{-- Readiness Matrix Table --}}
            <div class="card border shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr class="text-center">
                                    <th style="width: 40px;">#</th>
                                    <th style="width: 80px;">Prefix</th>
                                    <th class="text-start">Pilgrim Name</th>
                                    <th style="width: 145px;">Readiness %</th>
                                    <th title="Passport Scanned">PP</th>
                                    <th title="CNIC Recorded">CNIC</th>
                                    <th title="Photo Uploaded">Photo</th>
                                    <th title="Medical Document">Med</th>
                                    <th title="Visa Uploaded">Visa</th>
                                    <th title="Flight Assigned">Flight</th>
                                    <th title="Hotel Room Allocated">Room</th>
                                    <th title="Bus Seat Assigned">Bus</th>
                                    <th title="Full Payment Cleared">Paid</th>
                                    <th style="width: 90px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rows as $i => $row)
                                    @php
                                        $p = $row['person'];
                                        $b = $row['booking'];
                                        $pct = $row['percent'];
                                        $barCls = $pct >= 100 ? 'bg-success' : ($pct >= 70 ? 'bg-primary' : ($pct >= 40 ? 'bg-warning' : 'bg-danger'));
                                    @endphp
                                    <tr>
                                        <td class="text-center small text-muted">{{ $i + 1 }}</td>
                                        <td class="text-center"><span class="badge bg-dark">{{ $p->hb_number ?: ($b?->booking_prefix ?? '—') }}</span></td>
                                        <td>
                                            <div class="fw-semibold text-dark small">{{ $p->full_name }}</div>
                                            <div class="text-muted" style="font-size: 11px;">
                                                {{ $p->passport_number ?: 'No Passport #' }} · {{ $b?->voucher_number ?: '' }}
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span class="fw-bold">{{ $pct }}%</span>
                                                <span class="text-muted">{{ $row['done'] }}/{{ $row['total'] }}</span>
                                            </div>
                                            <div class="progress" style="height: 6px;">
                                                <div class="progress-bar {{ $barCls }}" style="width: {{ $pct }}%;"></div>
                                            </div>
                                        </td>
                                        @foreach(['passport','cnic','photo','medical','visa','flight','room','bus','payment'] as $key)
                                            <td class="text-center fs-16">
                                                @if($row['checks'][$key])
                                                    <i class="mdi mdi-check-circle text-success" title="{{ ucfirst($key) }} Complete"></i>
                                                @else
                                                    <i class="mdi mdi-close-circle text-danger opacity-75" title="{{ ucfirst($key) }} Pending"></i>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="text-center">
                                            @if($b)
                                                <a href="{{ route('booking.edit', $b->id) }}" class="btn btn-xs btn-outline-primary py-0 px-2" title="Open Booking">Edit</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="14" class="text-center py-5 text-muted">
                                            <i class="mdi mdi-shield-check-outline fs-36 d-block mb-1"></i>
                                            No pilgrims match this filter.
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
