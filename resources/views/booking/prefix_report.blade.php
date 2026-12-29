@extends('layout.master')
@section('title', 'Prefix Gap Check Report')

@section('content')
<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column justify-content-between gap-2">
                <div>
                    <h4 class="fs-18 fw-bold m-0 d-flex align-items-center gap-2">
                        <i class="mdi mdi-format-list-numbered text-primary"></i> Prefix Gap Check Report
                    </h4>
                    <small class="text-muted">Check which booking codes are Active, in Trash, Missing/Skipped, or Duplicated.</small>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('booking.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="mdi mdi-arrow-left me-1"></i> Back to Bookings
                    </a>
                    @can('booking_trash_view')
                        <a href="{{ route('booking.trash') }}" class="btn btn-outline-danger btn-sm">
                            <i class="mdi mdi-delete-outline me-1"></i> Open Trash ({{ $summary['trash'] }})
                        </a>
                    @endcan
                </div>
            </div>

            {{-- Summary KPIs --}}
            <div class="row g-3 mb-3">
                <div class="col-md-3 col-6">
                    <div class="card border shadow-sm mb-0"><div class="card-body py-2 px-3">
                        <div class="small text-success fw-semibold">Active</div>
                        <h4 class="fw-bold text-success mb-0">{{ $summary['active'] }}</h4>
                    </div></div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border shadow-sm mb-0"><div class="card-body py-2 px-3">
                        <div class="small text-warning fw-semibold">In Trash</div>
                        <h4 class="fw-bold text-warning mb-0">{{ $summary['trash'] }}</h4>
                    </div></div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border shadow-sm mb-0"><div class="card-body py-2 px-3">
                        <div class="small text-danger fw-semibold">Missing / Skipped</div>
                        <h4 class="fw-bold text-danger mb-0">{{ $summary['missing'] }}</h4>
                    </div></div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border shadow-sm mb-0"><div class="card-body py-2 px-3">
                        <div class="small text-info fw-semibold">Duplicates</div>
                        <h4 class="fw-bold text-info mb-0">{{ $summary['duplicate'] }}</h4>
                    </div></div>
                </div>
            </div>

            @forelse($report as $alpha => $items)
                <div class="card border shadow-sm mb-3">
                    <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fw-bold text-dark"><i class="mdi mdi-tag-outline text-primary me-1"></i>Series: {{ $alpha }} (1 → {{ count($items) }})</h6>
                        <span class="small text-muted">{{ count($items) }} Numbers Checked</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 170px;" class="text-center">Prefix</th>
                                        <th style="width: 120px;" class="text-center">Status</th>
                                        <th>Booking / Client Details</th>
                                        <th style="width: 140px;" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($items as $row)
                                        <tr class="{{ $row['status'] === 'missing' ? 'table-danger bg-opacity-25' : ($row['status'] === 'trash' ? 'table-warning bg-opacity-25' : ($row['status'] === 'duplicate' ? 'table-info bg-opacity-25' : '')) }}">
                                            <td class="text-center text-nowrap"><span class="badge bg-dark fs-12">{{ $row['code'] }}</span></td>
                                            <td class="text-center">
                                                @if($row['status'] === 'active')
                                                    <span class="badge bg-success">Active</span>
                                                @elseif($row['status'] === 'trash')
                                                    <span class="badge bg-warning text-dark">Trash</span>
                                                @elseif($row['status'] === 'duplicate')
                                                    <span class="badge bg-info">Duplicate ({{ count($row['bookings']) }})</span>
                                                @else
                                                    <span class="badge bg-danger">Missing / Gap</span>
                                                @endif
                                            </td>
                                            <td class="small">
                                                @if(empty($row['bookings']))
                                                    <span class="text-danger fw-semibold">No booking found for {{ $row['code'] }}</span>
                                                @else
                                                    @foreach($row['bookings'] as $b)
                                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                                            <strong>{{ $b->voucher_number ?: ('#' . $b->id) }}</strong>
                                                            <span>{{ $b->client?->name ?? 'N/A' }}</span>
                                                            <span class="text-muted">({{ max($b->persons->count(), (int)$b->no_of_pax) }} Pax)</span>
                                                            @if($b->trashed())
                                                                <span class="badge bg-warning-subtle text-dark border">Deleted {{ $b->deleted_at?->format('d M Y') }}</span>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if($row['status'] === 'active' && !empty($row['bookings']))
                                                    <a href="{{ route('booking.edit', $row['bookings'][0]->id) }}" class="btn btn-xs btn-outline-primary py-0 px-2">Edit</a>
                                                @elseif($row['status'] === 'trash' && !empty($row['bookings']))
                                                    <a href="{{ route('booking.trash') }}" class="btn btn-xs btn-outline-warning py-0 px-2">Trash</a>
                                                @else
                                                    <a href="{{ route('booking.create', ['package_type' => 'hajj']) }}" class="btn btn-xs btn-outline-danger py-0 px-2">Create</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card border shadow-sm"><div class="card-body text-center py-5 text-muted">No bookings found.</div></div>
            @endforelse

        </div>
    </div>
</div>
@endsection
