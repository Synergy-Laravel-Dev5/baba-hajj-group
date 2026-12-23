@extends('layout.master')
@section('title', 'Transport Allocation')

@section('content')
<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column justify-content-between gap-2">
                <div>
                    <h4 class="fs-18 fw-bold m-0 d-flex align-items-center gap-2">
                        <i class="mdi mdi-bus-multiple text-primary"></i> Transport Allocation
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-12 text-uppercase">{{ $packageType }}</span>
                    </h4>
                    <small class="text-muted">Allocate routes, transport types, and vehicle details booking-wise in one place.</small>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('transport.allocation.index', ['package_type' => 'hajj']) }}"
                        class="btn btn-sm {{ $packageType === 'hajj' ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary' }}">
                        <i class="mdi mdi-kaaba me-1"></i>Hajj
                    </a>
                    <a href="{{ route('transport.allocation.index', ['package_type' => 'umrah']) }}"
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

            {{-- Summary Cards --}}
            <div class="row g-3 mb-3">
                <div class="col-md-3 col-6">
                    <div class="card border shadow-sm mb-0">
                        <div class="card-body py-2 px-3">
                            <div class="text-muted small fw-semibold">Total Bookings</div>
                            <h4 class="fw-bold mb-0">{{ $totalBookings }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border shadow-sm mb-0">
                        <div class="card-body py-2 px-3">
                            <div class="text-success small fw-semibold">Allocated</div>
                            <h4 class="fw-bold text-success mb-0">{{ $allocatedCount }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border shadow-sm mb-0">
                        <div class="card-body py-2 px-3">
                            <div class="text-warning small fw-semibold">Pending</div>
                            <h4 class="fw-bold text-warning mb-0">{{ $pendingCount }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border shadow-sm mb-0">
                        <div class="card-body py-2 px-3">
                            <div class="text-primary small fw-semibold">Total Segments</div>
                            <h4 class="fw-bold text-primary mb-0">{{ $totalSegments }}</h4>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Filters --}}
            <div class="card border shadow-sm mb-3">
                <div class="card-body py-2 px-3">
                    <form method="GET" action="{{ route('transport.allocation.index') }}" class="row g-2 align-items-end">
                        <input type="hidden" name="package_type" value="{{ $packageType }}">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold mb-1">Search</label>
                            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm"
                                placeholder="Prefix (AZ 01), Invoice, Client or Pilgrim name...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All Bookings</option>
                                <option value="allocated" {{ $statusFilter === 'allocated' ? 'selected' : '' }}>Allocated Only</option>
                                <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending Only</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm px-3"><i class="mdi mdi-magnify me-1"></i>Filter</button>
                            <a href="{{ route('transport.allocation.index', ['package_type' => $packageType]) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Bookings List --}}
            <div class="d-flex flex-column gap-3">
                @forelse($bookings as $booking)
                    <div class="card border shadow-sm mb-0">
                        <div class="card-header bg-light py-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-dark fs-12 px-2 py-1">{{ $booking->booking_prefix }}</span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $booking->voucher_number ?: ('INV-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT)) }}</span>
                                <strong class="text-dark">{{ $booking->client?->name ?? 'N/A' }}</strong>
                                <span class="badge bg-info-subtle text-info border border-info-subtle">{{ max($booking->persons->count(), (int)$booking->no_of_pax) }} Pax</span>
                                @if($booking->package)
                                    <small class="text-muted">· {{ $booking->package->package_title ?? $booking->package->name }}</small>
                                @endif
                            </div>
                            <span class="badge {{ $booking->transports->isNotEmpty() ? 'bg-success' : 'bg-warning text-dark' }}">
                                {{ $booking->transports->isNotEmpty() ? ($booking->transports->count() . ' Allocated') : 'Pending' }}
                            </span>
                        </div>
                        <div class="card-body p-3">
                            @if($booking->transports->isNotEmpty())
                                <div class="table-responsive mb-3">
                                    <table class="table table-bordered table-sm align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width: 35px;" class="text-center">#</th>
                                                <th>Route</th>
                                                <th style="width: 150px;">Type / Vehicle</th>
                                                <th>Notes / Driver / Time</th>
                                                <th style="width: 130px;" class="text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($booking->transports as $ti => $tr)
                                                <tr>
                                                    <form action="{{ route('transport.allocation.update', $tr->id) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <td class="text-center">{{ $ti + 1 }}</td>
                                                        <td>
                                                            <select name="route" class="form-select form-select-sm route-select" required>
                                                                <option value="">-- Select Route --</option>
                                                                @php $trRouteMatched = false; @endphp
                                                                @if(isset($routes) && $routes->count())
                                                                    <optgroup label="Routes (Route CRUD)">
                                                                        @foreach($routes as $r)
                                                                            @php
                                                                                $rVal = trim($r->formatted_route ?: ($r->start_place . ' TO ' . $r->end_place));
                                                                                $isSel = strcasecmp((string)$tr->route, $rVal) === 0;
                                                                                if ($isSel) $trRouteMatched = true;
                                                                            @endphp
                                                                            <option value="{{ $rVal }}" {{ $isSel ? 'selected' : '' }}>{{ $rVal }}</option>
                                                                        @endforeach
                                                                    </optgroup>
                                                                @endif
                                                                @if(isset($travelRoutes) && $travelRoutes->count())
                                                                    <optgroup label="Travel Routes (CRUD)">
                                                                        @foreach($travelRoutes as $tvr)
                                                                            @php
                                                                                $isSel = strcasecmp((string)$tr->route, $tvr->name) === 0;
                                                                                if ($isSel) $trRouteMatched = true;
                                                                            @endphp
                                                                            <option value="{{ $tvr->name }}" {{ $isSel ? 'selected' : '' }}>{{ $tvr->name }}</option>
                                                                        @endforeach
                                                                    </optgroup>
                                                                @endif
                                                                @if(!empty($tr->route) && !$trRouteMatched)
                                                                    <option value="{{ $tr->route }}" selected>{{ $tr->route }}</option>
                                                                @endif
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <select name="transport_type" class="form-select form-select-sm">
                                                                <option value="">-- Select Transport / Vehicle --</option>
                                                                @php $trVehMatched = false; @endphp
                                                                @if(isset($vehicles) && $vehicles->count())
                                                                    @foreach($vehicles as $veh)
                                                                        @php
                                                                            $vehLabel = trim(($veh->vehicle_type ?: 'Vehicle') . ($veh->brand_name ? ' - ' . $veh->brand_name : '') . ($veh->plate_number ? ' (' . $veh->plate_number . ')' : ''));
                                                                            $vehVal = $veh->vehicle_type ?: $vehLabel;
                                                                            $isSel = strcasecmp((string)$tr->transport_type, $vehVal) === 0 || strcasecmp((string)$tr->transport_type, $vehLabel) === 0;
                                                                            if ($isSel) $trVehMatched = true;
                                                                        @endphp
                                                                        <option value="{{ $vehVal }}" {{ $isSel ? 'selected' : '' }}>{{ $vehLabel }}</option>
                                                                    @endforeach
                                                                @else
                                                                    @foreach(['bus' => 'Bus', 'coaster' => 'Coaster', 'hiace' => 'Hiace', 'car' => 'Private Car', 'gmc' => 'GMC / Yukon', 'train' => 'Haramain Train', 'vip' => 'VIP Shuttle'] as $val => $lbl)
                                                                        @php
                                                                            $isSel = strcasecmp((string)$tr->transport_type, $val) === 0 || strcasecmp((string)$tr->transport_type, $lbl) === 0;
                                                                            if ($isSel) $trVehMatched = true;
                                                                        @endphp
                                                                        <option value="{{ $val }}" {{ $isSel ? 'selected' : '' }}>{{ $lbl }}</option>
                                                                    @endforeach
                                                                @endif
                                                                @if(!empty($tr->transport_type) && !$trVehMatched)
                                                                    <option value="{{ $tr->transport_type }}" selected>{{ $tr->transport_type }}</option>
                                                                @endif
                                                            </select>
                                                        </td>
                                                        <td><input type="text" name="notes" value="{{ $tr->notes }}" class="form-control form-control-sm" placeholder="Vehicle #, driver, pickup time..."></td>
                                                        <td class="text-center">
                                                            <div class="d-flex justify-content-center gap-1">
                                                                <button type="submit" class="btn btn-xs btn-success py-1 px-2" title="Save"><i class="mdi mdi-content-save"></i></button>
                                                                <button type="button" class="btn btn-xs btn-outline-danger py-1 px-2" title="Delete"
                                                                    onclick="if(confirm('Remove this transport allocation?')) document.getElementById('del-tr-{{ $tr->id }}').submit();">
                                                                    <i class="mdi mdi-delete"></i>
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </form>
                                                    <form id="del-tr-{{ $tr->id }}" action="{{ route('transport.allocation.destroy', $tr->id) }}" method="POST" class="d-none">
                                                        @csrf
                                                        @method('DELETE')
                                                    </form>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            {{-- Add New Transport Allocation Form --}}
                            <form action="{{ route('transport.allocation.store', $booking->id) }}" method="POST" class="row g-2 align-items-end">
                                @csrf
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">Add Route (from Route CRUD)</label>
                                    <select name="route" class="form-select form-select-sm route-select" required>
                                        <option value="">-- Select Route --</option>
                                        @if(isset($routes) && $routes->count())
                                            <optgroup label="Routes (Route CRUD)">
                                                @foreach($routes as $r)
                                                    @php $rVal = trim($r->formatted_route ?: ($r->start_place . ' TO ' . $r->end_place)); @endphp
                                                    <option value="{{ $rVal }}">{{ $rVal }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                        @if(isset($travelRoutes) && $travelRoutes->count())
                                            <optgroup label="Travel Routes (CRUD)">
                                                @foreach($travelRoutes as $tvr)
                                                    <option value="{{ $tvr->name }}">{{ $tvr->name }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                        @if((!isset($routes) || !$routes->count()) && (!isset($travelRoutes) || !$travelRoutes->count()))
                                            <option value="" disabled>-- No routes found in Route CRUD --</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Transport Type / Vehicle (from CRUD)</label>
                                    <select name="transport_type" class="form-select form-select-sm">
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
                                    <label class="form-label small fw-semibold mb-1">Vehicle / Driver / Notes</label>
                                    <input type="text" name="notes" class="form-control form-control-sm"
                                        placeholder="Optional vehicle #, time, driver">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                                        <i class="mdi mdi-plus me-1"></i>Allocate
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="card border shadow-sm">
                        <div class="card-body text-center py-5 text-muted">
                            <i class="mdi mdi-bus-alert fs-36 d-block mb-2"></i>
                            No bookings found for the selected filters.
                        </div>
                    </div>
                @endforelse
            </div>

            <datalist id="routeSuggestions">
                <option value="JED Airport → Makkah Hotel">
                <option value="Makkah Hotel → Madinah Hotel">
                <option value="Madinah Hotel → MED Airport">
                <option value="Madinah Hotel → Makkah Hotel">
                <option value="Makkah Hotel → JED Airport">
                <option value="Makkah Ziyarat">
                <option value="Madinah Ziyarat">
                <option value="Makkah → Mina → Arafat → Muzdalifah">
                @foreach($travelRoutes as $tr)
                    <option value="{{ $tr->name }}">
                @endforeach
                @foreach($routes as $r)
                    <option value="{{ trim($r->start_place . ' → ' . $r->end_place) }}">
                @endforeach
            </datalist>

        </div>
    </div>
</div>
@endsection
