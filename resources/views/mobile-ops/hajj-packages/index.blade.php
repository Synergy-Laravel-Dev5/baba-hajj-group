@extends('layout.mobile-master')

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show mt-2" role="alert">
            <i class="mdi mdi-check-circle-outline me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show mt-2" role="alert">
            <i class="mdi mdi-alert-circle-outline me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="pt-3 pb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h4 class="fs-18 fw-bold text-dark m-0">Hajj Packages</h4>
            <p class="text-muted fs-13 mb-0">Manage mobile app & portal Hajj packages without leaving Mobile Operations Mode.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('mobile-ops.hajj-packages.trash') }}" class="btn btn-outline-danger btn-sm px-3">
                <i class="mdi mdi-trash-can-outline me-1"></i> View Trash
                @if (($trashTotal ?? 0) > 0)
                    <span class="badge bg-danger text-white ms-1">{{ $trashTotal }}</span>
                @endif
            </a>
            <a href="{{ route('mobile-ops.hajj-packages.create') }}" class="btn btn-success btn-sm px-3"
                style="background-color: #1e7456; border-color: #1e7456;">
                <i class="mdi mdi-plus-circle me-1"></i> Add Hajj Package
            </a>
        </div>
    </div>

    <!-- Search & Season Filter Bar -->
    <div class="card border-0 shadow-sm mt-3" style="border-radius: 12px;">
        <div class="card-body p-3">
            <form action="{{ route('mobile-ops.hajj-packages.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="mdi mdi-magnify text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0"
                            placeholder="Search by package title, code, maktab..." value="{{ $search ?? '' }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="year" class="form-select" onchange="this.form.submit()">
                        <option value="all" {{ ($selectedYear ?? '') === 'all' ? 'selected' : '' }}>All Seasons</option>
                        @foreach ($allSeasons ?? [] as $season)
                            <option value="{{ $season->year }}" {{ (string)($selectedYear ?? '') === (string)$season->year ? 'selected' : '' }}>
                                Season {{ $season->year }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm px-3">Filter</button>
                    @if (!empty($search) || ($selectedYear ?? '') === 'all')
                        <a href="{{ route('mobile-ops.hajj-packages.index') }}" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
                    @endif
                </div>
                <div class="col-md-2 text-md-end text-muted fs-13">
                    <strong>{{ $packages->total() }}</strong> Packages
                </div>
            </form>
        </div>
    </div>

    <!-- Hajj Packages Table -->
    <div class="card border-0 shadow-sm mt-3" style="border-radius: 12px;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 50px;">#</th>
                            <th>Season</th>
                            <th>Package Title</th>
                            <th style="width: 120px;">Code</th>
                            <th style="width: 140px;">Maktab</th>
                            <th style="width: 90px;">Days</th>
                            <th style="width: 140px;">Created</th>
                            <th class="text-end pe-3" style="width: 170px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($packages as $package)
                            <tr>
                                <td class="ps-3 text-muted fs-12">{{ $packages->firstItem() + $loop->index }}</td>
                                <td>
                                    @php $pkgYear = $package->gregorian_year ?: ($package->year ?: '—'); @endphp
                                    <span class="badge {{ (string)$pkgYear === (string)($activeYear ?? '') ? 'bg-success' : 'bg-secondary' }} fw-bold">
                                        {{ $pkgYear }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark fs-14">
                                        {{ $package->package_title ? $package->package_title . ($package->name && $package->name !== $package->package_title ? ' - ' . $package->name : '') : $package->name }}
                                    </div>
                                    @if ($package->stay_duration)
                                        <small class="text-muted fs-11">{{ $package->stay_duration }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-dark-subtle text-dark border fw-semibold">{{ $package->code ?: ($package->package_code ?: '—') }}</span>
                                </td>
                                <td class="fs-13 text-dark">{{ $package->maktab ?: '—' }}</td>
                                <td class="fs-13 text-dark">{{ $package->days ? $package->days . ' Days' : '—' }}</td>
                                <td class="fs-12 text-muted">{{ $package->created_at?->format('d M, Y') ?? '—' }}</td>
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('mobile-ops.hajj-packages.edit', $package->id) }}"
                                            class="btn btn-sm btn-outline-success" title="Edit in Mobile Ops">
                                            <i class="mdi mdi-pencil"></i>
                                        </a>
                                        <a href="{{ route('package.show', $package->id) }}" target="_blank"
                                            class="btn btn-sm btn-outline-primary" title="View Brochure / Flyer">
                                            <i class="mdi mdi-printer"></i>
                                        </a>
                                        <form action="{{ route('mobile-ops.hajj-packages.destroy', $package->id) }}"
                                            method="POST" class="d-inline" onsubmit="return confirm('Move this Hajj package to trash?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Move to Trash">
                                                <i class="mdi mdi-delete"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="mdi mdi-star-crescent fs-36 d-block mb-2 text-warning opacity-75"></i>
                                    No Hajj packages found for this filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($packages->hasPages())
            <div class="card-footer bg-white border-top py-2 px-3">
                {{ $packages->links() }}
            </div>
        @endif
    </div>
@endsection
