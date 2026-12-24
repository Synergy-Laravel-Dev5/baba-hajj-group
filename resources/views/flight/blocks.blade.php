@extends('layout.master')
@section('title', 'Flight Seat Blocks (PNR Inventory)')

@section('content')
<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column justify-content-between gap-2">
                <div>
                    <h4 class="fs-18 fw-bold m-0 d-flex align-items-center gap-2">
                        <i class="mdi mdi-airplane-cog text-primary"></i> Flight Seat Block Inventory (PNR Stock)
                    </h4>
                    <small class="text-muted">Purchased airline seat blocks manage karein — Assigned aur Remaining seats live `Flight Report` PNRs se auto-calculate hoti hain.</small>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('report.flight') }}" class="btn btn-outline-primary btn-sm">
                        <i class="mdi mdi-airplane me-1"></i> Open Flight Report
                    </a>
                    <button type="button" class="btn btn-primary btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addBlockModal">
                        <i class="mdi mdi-plus me-1"></i> Add Seat Block
                    </button>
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

            {{-- Summary KPIs --}}
            <div class="row g-3 mb-3">
                <div class="col-md-3 col-6"><div class="card border shadow-sm mb-0"><div class="card-body py-2 px-3">
                    <div class="small text-muted fw-semibold">Total Blocks / PNRs</div>
                    <h4 class="fw-bold mb-0">{{ $totals['blocks'] }}</h4>
                </div></div></div>
                <div class="col-md-3 col-6"><div class="card border shadow-sm mb-0"><div class="card-body py-2 px-3">
                    <div class="small text-primary fw-semibold">Purchased Seats</div>
                    <h4 class="fw-bold text-primary mb-0">{{ $totals['total'] }}</h4>
                </div></div></div>
                <div class="col-md-3 col-6"><div class="card border shadow-sm mb-0"><div class="card-body py-2 px-3">
                    <div class="small text-success fw-semibold">Assigned Seats</div>
                    <h4 class="fw-bold text-success mb-0">{{ $totals['assigned'] }}</h4>
                </div></div></div>
                <div class="col-md-3 col-6"><div class="card border shadow-sm mb-0"><div class="card-body py-2 px-3">
                    <div class="small text-warning fw-semibold">Remaining Seats</div>
                    <h4 class="fw-bold text-warning mb-0">{{ $totals['remaining'] }}</h4>
                </div></div></div>
            </div>

            {{-- Search --}}
            <div class="card border shadow-sm mb-3">
                <div class="card-body py-2 px-3">
                    <form method="GET" action="{{ route('flight-blocks.index') }}" class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm"
                                placeholder="Search PNR, Airline, Flight # or Supplier...">
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm px-3"><i class="mdi mdi-magnify me-1"></i>Search</button>
                            <a href="{{ route('flight-blocks.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Inventory Table --}}
            <div class="card border shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 110px;" class="text-center">PNR</th>
                                    <th>Airline & Outbound</th>
                                    <th>Return Flight</th>
                                    <th style="width: 200px;">Seat Utilization</th>
                                    <th style="width: 130px;">Cost / Supplier</th>
                                    <th style="width: 90px;" class="text-center">Status</th>
                                    <th style="width: 150px;" class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($blocks as $blk)
                                    @php
                                        $barCls = $blk->overbooked > 0 ? 'bg-danger' : ($blk->utilization_pct >= 90 ? 'bg-warning' : 'bg-success');
                                    @endphp
                                    <tr>
                                        <td class="text-center">
                                            <span class="badge bg-dark fs-12 px-2 py-1 font-monospace">{{ $blk->pnr }}</span>
                                            @if(!empty($blk->return_pnr) && strcasecmp($blk->return_pnr, $blk->pnr) !== 0)
                                                <div class="mt-1"><span class="badge bg-success-subtle text-success border border-success-subtle fs-10 font-monospace">Ret: {{ $blk->return_pnr }}</span></div>
                                            @endif
                                        </td>
                                        <td class="small">
                                            <div class="fw-bold text-primary">{{ $blk->airline ?: '—' }} {{ $blk->flight_number ? "({$blk->flight_number})" : '' }}</div>
                                            <div>{{ $blk->from_sector ?: '—' }} {{ $blk->dep_time ? "({$blk->dep_time})" : '' }} → {{ $blk->to_sector ?: '—' }} {{ $blk->arr_time ? "({$blk->arr_time})" : '' }}</div>
                                            <div class="text-muted">{{ $blk->flight_date ? $blk->flight_date->format('d M Y') : '' }}</div>
                                        </td>
                                        <td class="small">
                                            @if($blk->return_flight_number || $blk->return_date)
                                                <div class="fw-bold text-success">{{ $blk->return_flight_number ?: '—' }}</div>
                                                <div>{{ $blk->return_from_sector ?: '—' }} {{ $blk->return_dep_time ? "({$blk->return_dep_time})" : '' }} → {{ $blk->return_to_sector ?: '—' }} {{ $blk->return_arr_time ? "({$blk->return_arr_time})" : '' }}</div>
                                                <div class="text-muted">{{ $blk->return_date ? $blk->return_date->format('d M Y') : '' }}</div>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span><strong>{{ $blk->assigned_seats }}</strong> / {{ $blk->total_seats }} Used</span>
                                                <span class="fw-bold {{ $blk->overbooked > 0 ? 'text-danger' : 'text-success' }}">
                                                    {{ $blk->overbooked > 0 ? ('+' . $blk->overbooked . ' Over!') : ($blk->remaining_seats . ' Left') }}
                                                </span>
                                            </div>
                                            <div class="progress" style="height: 7px;">
                                                <div class="progress-bar {{ $barCls }}" style="width: {{ $blk->utilization_pct }}%;"></div>
                                            </div>
                                        </td>
                                        <td class="small">
                                            <div class="fw-semibold">{{ $blk->cost_per_seat ? ('PKR ' . number_format($blk->cost_per_seat, 0)) : '—' }}</div>
                                            <div class="text-muted">{{ $blk->supplier ?: '—' }}</div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-{{ $blk->status === 'active' ? 'success' : ($blk->status === 'closed' ? 'secondary' : 'danger') }} text-capitalize">{{ $blk->status }}</span>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center gap-1">
                                                <a href="{{ route('report.flight', ['search' => $blk->pnr]) }}" class="btn btn-xs btn-outline-info py-1 px-2" title="View Assigned Pilgrims">
                                                    <i class="mdi mdi-eye"></i>
                                                </a>
                                                <button type="button" class="btn btn-xs btn-outline-primary py-1 px-2"
                                                    data-bs-toggle="modal" data-bs-target="#editBlockModal{{ $blk->id }}" title="Edit">
                                                    <i class="mdi mdi-pencil"></i>
                                                </button>
                                                <form action="{{ route('flight-blocks.destroy', $blk->id) }}" method="POST" class="d-inline"
                                                    onsubmit="return confirm('Delete seat block {{ $blk->pnr }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-xs btn-outline-danger py-1 px-2" title="Delete">
                                                        <i class="mdi mdi-delete"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>

                                    {{-- Edit Modal --}}
                                    <div class="modal fade" id="editBlockModal{{ $blk->id }}" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <form action="{{ route('flight-blocks.update', $blk->id) }}" method="POST" class="modal-content">
                                                @csrf @method('PUT')
                                                <div class="modal-header py-2">
                                                    <h6 class="modal-title fw-bold">Edit Seat Block: {{ $blk->pnr }}</h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row g-2">
                                                        <div class="col-md-4"><label class="form-label small fw-bold">PNR *</label><input type="text" name="pnr" value="{{ $blk->pnr }}" class="form-control form-control-sm text-uppercase" required></div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-bold">Airline</label>
                                                            <select name="airline" class="form-select form-select-sm">
                                                                <option value="">-- Select Airline --</option>
                                                                @php $editAirMatched = false; @endphp
                                                                @foreach($airlines as $al)
                                                                    @php
                                                                        $isSel = strcasecmp((string)$blk->airline, (string)$al) === 0;
                                                                        if ($isSel) $editAirMatched = true;
                                                                    @endphp
                                                                    <option value="{{ $al }}" {{ $isSel ? 'selected' : '' }}>{{ $al }}</option>
                                                                @endforeach
                                                                @if(!empty($blk->airline) && !$editAirMatched)
                                                                    <option value="{{ $blk->airline }}" selected>{{ $blk->airline }}</option>
                                                                @endif
                                                            </select>
                                                        </div>
                                                        <div class="col-md-4"><label class="form-label small fw-bold">Total Seats *</label><input type="number" name="total_seats" value="{{ $blk->total_seats }}" min="1" class="form-control form-control-sm" required></div>
                                                        <div class="col-md-4"><label class="form-label small">Dep Flight #</label><input type="text" name="flight_number" value="{{ $blk->flight_number }}" class="form-control form-control-sm text-uppercase"></div>
                                                        <div class="col-md-4"><label class="form-label small">Dep Date</label><input type="date" name="flight_date" value="{{ $blk->flight_date?->format('Y-m-d') }}" class="form-control form-control-sm"></div>
                                                        <div class="col-md-4"><label class="form-label small">Status</label>
                                                            <select name="status" class="form-select form-select-sm">
                                                                @foreach(['active','closed','cancelled'] as $st)
                                                                    <option value="{{ $st }}" {{ $blk->status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-md-3"><label class="form-label small">From</label><input type="text" name="from_sector" value="{{ $blk->from_sector }}" class="form-control form-control-sm text-uppercase"></div>
                                                        <div class="col-md-3"><label class="form-label small">Dep Time</label><input type="text" name="dep_time" value="{{ $blk->dep_time }}" class="form-control form-control-sm"></div>
                                                        <div class="col-md-3"><label class="form-label small">To</label><input type="text" name="to_sector" value="{{ $blk->to_sector }}" class="form-control form-control-sm text-uppercase"></div>
                                                        <div class="col-md-3"><label class="form-label small">Arr Time</label><input type="text" name="arr_time" value="{{ $blk->arr_time }}" class="form-control form-control-sm"></div>
                                                        <div class="col-md-3"><label class="form-label small">Return PNR (if different)</label><input type="text" name="return_pnr" value="{{ $blk->return_pnr }}" class="form-control form-control-sm text-uppercase" placeholder="Optional"></div>
                                                        <div class="col-md-3"><label class="form-label small">Return Flight #</label><input type="text" name="return_flight_number" value="{{ $blk->return_flight_number }}" class="form-control form-control-sm text-uppercase"></div>
                                                        <div class="col-md-3"><label class="form-label small">Return Date</label><input type="date" name="return_date" value="{{ $blk->return_date?->format('Y-m-d') }}" class="form-control form-control-sm"></div>
                                                        <div class="col-md-3"><label class="form-label small">Cost / Seat (PKR)</label><input type="number" step="0.01" name="cost_per_seat" value="{{ $blk->cost_per_seat }}" class="form-control form-control-sm"></div>
                                                        <div class="col-md-3"><label class="form-label small">Ret From</label><input type="text" name="return_from_sector" value="{{ $blk->return_from_sector }}" class="form-control form-control-sm text-uppercase"></div>
                                                        <div class="col-md-3"><label class="form-label small">Ret Dep Time</label><input type="text" name="return_dep_time" value="{{ $blk->return_dep_time }}" class="form-control form-control-sm"></div>
                                                        <div class="col-md-3"><label class="form-label small">Ret To</label><input type="text" name="return_to_sector" value="{{ $blk->return_to_sector }}" class="form-control form-control-sm text-uppercase"></div>
                                                        <div class="col-md-3"><label class="form-label small">Ret Arr Time</label><input type="text" name="return_arr_time" value="{{ $blk->return_arr_time }}" class="form-control form-control-sm"></div>
                                                        <div class="col-md-6"><label class="form-label small">Supplier</label><input type="text" name="supplier" value="{{ $blk->supplier }}" class="form-control form-control-sm"></div>
                                                        <div class="col-md-6"><label class="form-label small">Notes</label><input type="text" name="notes" value="{{ $blk->notes }}" class="form-control form-control-sm"></div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer py-2">
                                                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-sm btn-primary fw-bold">Save Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="mdi mdi-airplane-cog fs-36 d-block mb-1"></i>
                                            Abhi koi seat block add nahi hai. Upar <strong>Add Seat Block</strong> se apna pehla PNR group block add karein!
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

{{-- Add Block Modal --}}
<div class="modal fade" id="addBlockModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('flight-blocks.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header py-2 bg-primary text-white">
                <h6 class="modal-title fw-bold"><i class="mdi mdi-plus-circle me-1"></i>Add New Flight Seat Block (PNR)</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-4"><label class="form-label small fw-bold">PNR *</label><input type="text" name="pnr" class="form-control form-control-sm text-uppercase" placeholder="e.g. 4UMQ2X" required></div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Airline</label>
                        <select name="airline" class="form-select form-select-sm">
                            <option value="">-- Select Airline --</option>
                            @foreach($airlines as $al)
                                <option value="{{ $al }}">{{ $al }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Total Seats *</label><input type="number" name="total_seats" min="1" value="20" class="form-control form-control-sm" required></div>
                    <div class="col-md-6"><label class="form-label small">Departure Flight #</label><input type="text" name="flight_number" class="form-control form-control-sm text-uppercase" placeholder="e.g. 9P-600"></div>
                    <div class="col-md-6"><label class="form-label small">Departure Date</label><input type="date" name="flight_date" class="form-control form-control-sm"></div>
                    <div class="col-md-3"><label class="form-label small">From</label><input type="text" name="from_sector" class="form-control form-control-sm text-uppercase" placeholder="KHI"></div>
                    <div class="col-md-3"><label class="form-label small">Dep Time</label><input type="text" name="dep_time" class="form-control form-control-sm" placeholder="02:30 AM"></div>
                    <div class="col-md-3"><label class="form-label small">To</label><input type="text" name="to_sector" class="form-control form-control-sm text-uppercase" placeholder="JED"></div>
                    <div class="col-md-3"><label class="form-label small">Arr Time</label><input type="text" name="arr_time" class="form-control form-control-sm" placeholder="06:15 AM"></div>
                    <div class="col-md-3"><label class="form-label small">Return PNR (if different)</label><input type="text" name="return_pnr" class="form-control form-control-sm text-uppercase" placeholder="Optional"></div>
                    <div class="col-md-3"><label class="form-label small">Return Flight #</label><input type="text" name="return_flight_number" class="form-control form-control-sm text-uppercase" placeholder="e.g. 9P-601"></div>
                    <div class="col-md-3"><label class="form-label small">Return Date</label><input type="date" name="return_date" class="form-control form-control-sm"></div>
                    <div class="col-md-3"><label class="form-label small">Cost / Seat (PKR)</label><input type="number" step="0.01" name="cost_per_seat" class="form-control form-control-sm" placeholder="0"></div>
                    <div class="col-md-3"><label class="form-label small">Ret From</label><input type="text" name="return_from_sector" class="form-control form-control-sm text-uppercase" placeholder="JED"></div>
                    <div class="col-md-3"><label class="form-label small">Ret Dep Time</label><input type="text" name="return_dep_time" class="form-control form-control-sm" placeholder="11:15 PM"></div>
                    <div class="col-md-3"><label class="form-label small">Ret To</label><input type="text" name="return_to_sector" class="form-control form-control-sm text-uppercase" placeholder="KHI"></div>
                    <div class="col-md-3"><label class="form-label small">Ret Arr Time</label><input type="text" name="return_arr_time" class="form-control form-control-sm" placeholder="05:30 AM"></div>
                    <div class="col-md-6"><label class="form-label small">Supplier / Agent</label><input type="text" name="supplier" class="form-control form-control-sm" placeholder="Airline / Consolidator name"></div>
                    <div class="col-md-6"><label class="form-label small">Notes</label><input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional notes / deadline"></div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary fw-bold">Create Seat Block</button>
            </div>
        </form>
    </div>
</div>

<datalist id="blockAirlines">
    @foreach($airlines as $al)<option value="{{ $al }}">@endforeach
</datalist>
@endsection
