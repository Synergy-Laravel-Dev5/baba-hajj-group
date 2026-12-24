@extends('layout.master')

@section('title', 'Bookings')
@section('header-title', 'Bookings')

@section('content')

    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <!-- PAGE TITLE -->
                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">Dashboard</h4>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <div class="card">

                            <!-- HEADER -->
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">

                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <h5 class="mb-0 me-2">Hajj Booking List</h5>

                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle fs-12 px-2 py-1">
                                        <i class="mdi mdi-kaaba me-1"></i>Hajj
                                    </span>

                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-12 px-2 py-1">
                                        <i class="mdi mdi-book-open-outline me-1"></i>Total Bookings: <strong>{{ $bookings->count() }}</strong>
                                    </span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle fs-12 px-2 py-1">
                                        <i class="mdi mdi-account-group me-1"></i>Total Pax: <strong>{{ $totalPax ?? $bookings->sum('no_of_pax') }}</strong>
                                    </span>
                                </div>

                                <div class="d-flex gap-2">

                                    @can('booking_create')
                                        <a href="{{ route('booking.create', ['package_type' => 'hajj']) }}"
                                            class="btn btn-primary btn-sm d-flex gap-1 align-items-center">
                                            <i class="mdi mdi-plus"></i> Add Booking
                                        </a>
                                    @endcan
                                    @can('booking_view')
                                        <a href="{{ route('booking.prefix-report') }}"
                                            class="btn btn-outline-dark btn-sm d-flex gap-1 align-items-center" title="Prefix Gap Check Report">
                                            <i class="mdi mdi-format-list-numbered"></i> Prefix Check
                                        </a>
                                    @endcan
                                    @can('booking_trash_view')
                                        <a href="{{ route('booking.trash') }}"
                                            class="btn btn-danger btn-sm d-flex gap-1 align-items-center">
                                            Trash <span>{{ $trashCount ?? 0 }}</span>
                                        </a>
                                    @endcan
                                </div>

                            </div>

                            <!-- BODY -->
                            <div class="card-body">

                                <!-- Filter Bar -->
                                <div class="row g-2 align-items-center mb-3 p-2 bg-light rounded border">
                                    <div class="col-md-5 col-sm-6">
                                        <label class="form-label mb-1 fw-bold fs-12 text-muted">
                                            <i class="mdi mdi-cube-outline me-1 text-primary"></i>1. Filter By Package
                                        </label>
                                        <select id="packageFilterSelect" class="form-select form-select-sm border-primary">
                                            <option value="">-- All Packages --</option>
                                            @if(isset($allPackages))
                                                @foreach($allPackages as $pkg)
                                                    @php
                                                        $pkgCode = $pkg->code ?: ($pkg->package_number ?: 'AZ');
                                                        $pkgTitle = $pkg->package_title ?: ($pkg->name ?: 'Package');
                                                    @endphp
                                                    <option value="{{ $pkg->id }}" {{ (isset($selectedPackageId) && $selectedPackageId == $pkg->id) ? 'selected' : '' }}>
                                                        [{{ $pkgCode }}] {{ $pkgTitle }}
                                                    </option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <label class="form-label mb-1 fw-bold fs-12 text-muted">
                                            <i class="mdi mdi-filter-variant me-1 text-primary"></i>2. Filter By Prefix
                                        </label>
                                        <select id="prefixFilterSelect" class="form-select form-select-sm border-primary">
                                            <option value="">-- All Prefixes --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 col-sm-12 d-flex justify-content-end align-items-end gap-2 pt-3">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="resetPrefixFilter">
                                            <i class="mdi mdi-refresh me-1"></i>Reset Filters
                                        </button>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table id="datatable" class="table table-bordered table-hover align-middle w-100 mb-0">

                                        <thead class="table-light">
                                            <tr>
                                                <th class="text-center" style="width: 55px;">S:NO</th>
                                                <th class="text-center" style="width: 110px;">Booking Date</th>
                                                <th class="text-center" style="width: 105px;">Prefix</th>
                                                <th class="text-center" style="width: 115px;">Invoice No</th>
                                                <th style="min-width: 160px;">Client / Company</th>
                                                <th style="min-width: 180px;">Package Type</th>
                                                <th class="text-center" style="width: 90px;">No of Pax</th>
                                                <th class="text-end" style="width: 125px;">Total Amount</th>
                                                <th class="text-end" style="width: 115px;">Balance</th>
                                                <th class="text-center" style="width: 85px;">Year</th>
                                                <th class="text-center" style="width: 170px; min-width: 170px;">Action</th>
                                            </tr>
                                        </thead>

                                        <tbody>
                                            @foreach ($bookings as $booking)
                                                @php
                                                    $hbList = $booking->persons->pluck('hb_number')->filter()->map(function($val) {
                                                        return \App\Models\BookingPerson::formatHbNumber($val);
                                                    })->filter()->unique()->values();

                                                    if ($hbList->isEmpty()) {
                                                        $fallbackPfx = $booking->booking_prefix;
                                                        if (!empty($fallbackPfx)) {
                                                            $hbList = collect([$fallbackPfx]);
                                                        }
                                                    }
                                                    $bookingPkgId = $booking->package_id ?? 0;
                                                @endphp
                                                <tr data-package-id="{{ $bookingPkgId }}"
                                                    data-prefixes="{{ $hbList->implode('|') }}">

                                                    <td class="text-center fw-semibold text-muted">{{ $loop->iteration }}</td>

                                                    <td class="text-center">
                                                        <span class="badge bg-light text-dark border px-2 py-1" style="font-size:11.5px; font-weight:600;">
                                                            <i class="mdi mdi-calendar-blank-outline me-1 text-primary"></i>
                                                            {{ $booking->created_at ? $booking->created_at->format('d M Y') : '—' }}
                                                        </span>
                                                    </td>

                                                    <td class="text-center">
                                                        @if($hbList->count() > 0)
                                                            @foreach($hbList as $hb)
                                                                <span class="badge bg-dark text-white fw-bold px-2 py-1 me-1 mb-1" style="font-size:11px; letter-spacing:0.5px;">{{ $hb }}</span>
                                                            @endforeach
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>

                                                    <td class="text-center">
                                                        <a href="{{ route('booking.invoice', $booking->id) }}" target="_blank"
                                                            class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 text-decoration-none"
                                                            style="font-size:11.5px; font-weight:700; letter-spacing:0.5px;"
                                                            title="View & Print Official Invoice">
                                                            <i class="mdi mdi-receipt me-1"></i>{{ $booking->invoice_no }}
                                                        </a>
                                                    </td>

                                                    <td>
                                                        <strong>
                                                            {{ $booking->client->name ?? ($booking->company->company_name ?? 'N/A') }}
                                                        </strong>
                                                        @if ($booking->company ?? $booking->client?->referral)
                                                            <div class="text-muted" style="font-size: 11px;">
                                                                <i class="mdi mdi-account-tie"></i> Ref: {{ ($booking->company ?? $booking->client?->referral)->company_name }}
                                                            </div>
                                                        @elseif ($booking->booking_for === 'company')
                                                            <span class="badge bg-secondary ms-1"
                                                                style="font-size:10px;">Company</span>
                                                        @endif
                                                    </td>

                                                    <td>
                                                        <div>
                                                            <span class="badge bg-primary">
                                                                {{ $booking->package->package_title ?? $booking->package->name ?? $booking->package_name ?? ucfirst($booking->package_type) }}
                                                            </span>
                                                            @if ($booking->camp)
                                                                <span class="badge bg-info-subtle text-info border border-info-subtle d-block mt-1 text-truncate" style="font-size:10.5px; max-width:180px;">
                                                                    <i class="mdi mdi-tent"></i> {{ $booking->camp }}
                                                                </span>
                                                            @endif
                                                            @if ($booking->room_type_summary)
                                                                <span class="badge bg-secondary-subtle text-dark border border-secondary-subtle d-block mt-1 text-truncate" style="font-size:10.5px; max-width:180px;" title="{{ $booking->room_type_summary }}">
                                                                    <i class="mdi mdi-bed text-primary me-1"></i> {{ $booking->room_type_summary }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </td>

                                                    <td class="text-center fw-semibold">{{ $booking->no_of_pax ?? 0 }}</td>

                                                    <td class="text-end fw-semibold">
                                                        {{ number_format($booking->total_amount) }}
                                                    </td>

                                                    <td class="text-end">
                                                        <span class="badge bg-warning text-dark fw-semibold px-2 py-1">
                                                            {{ number_format($booking->balance) }}
                                                        </span>
                                                    </td>

                                                    <td class="text-center">{{ $booking->package_year ?? '—' }}</td>

                                                    <td class="text-center">
                                                        <div class="d-flex justify-content-center align-items-center gap-1">

                                                            <!-- VIEW -->
                                                            @can('booking_show')
                                                                <a href="{{ route('booking.show', $booking->id) }}"
                                                                    class="btn btn-sm btn-outline-primary" title="View Details">
                                                                    <i class="mdi mdi-eye"></i>
                                                                </a>
                                                            @endcan

                                                            <!-- UPLOAD DOCUMENTS -->
                                                            <a href="{{ Route::has('documents.index') ? route('documents.index', ['booking_id' => $booking->id]) : url('admin/documents?booking_id=' . $booking->id) }}"
                                                                class="btn btn-sm btn-outline-primary"
                                                                title="Upload Documents & Passwords">
                                                                <i class="mdi mdi-folder-upload-outline"></i>
                                                            </a>

                                                            <!-- CLIENT INVOICE -->
                                                            <a href="{{ route('booking.invoice', $booking->id) }}"
                                                                target="_blank" class="btn btn-sm btn-outline-info"
                                                                title="Client Invoice & Statement">
                                                                <i class="mdi mdi-receipt-text-outline"></i>
                                                            </a>

                                                            <!-- EDIT -->
                                                            @can('booking_edit')
                                                                <a href="{{ route('booking.edit', $booking->id) }}"
                                                                    class="btn btn-sm btn-outline-success" title="Edit Booking">
                                                                    <i class="mdi mdi-pencil"></i>
                                                                </a>
                                                            @endcan

                                                            <a href="{{ route('booking.voucher', $booking->id) }}"
                                                                target="_blank" class="btn btn-sm btn-outline-warning"
                                                                title="Hotel Voucher">
                                                                <i class="mdi mdi-file-document-outline"></i>
                                                            </a>

                                                            @can('pilgrim_badge_view')
                                                            <a href="{{ route('pilgrim.bulk-badges', $booking->id) }}"
                                                                target="_blank" class="btn btn-sm btn-outline-dark"
                                                                title="Hajji ID Card">
                                                                <i class="mdi mdi-badge-account-horizontal"></i>
                                                            </a>
                                                            @endcan

                                                            <!-- DELETE -->
                                                            @can('booking_trash')
                                                                <form action="{{ route('booking.delete', $booking->id) }}"
                                                                    method="POST" onsubmit="return confirm('Are you sure?');">
                                                                    @csrf
                                                                    @method('DELETE')

                                                                    <button type="submit"
                                                                        class="btn btn-sm btn-outline-danger" title="Move to Trash">
                                                                        <i class="mdi mdi-delete"></i>
                                                                    </button>
                                                                </form>
                                                            @endcan
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot class="table-light fw-bold">
                                            <tr>
                                                <td colspan="6" class="text-end text-uppercase" style="font-size:12px; letter-spacing:0.5px;">Grand Total:</td>
                                                <td class="text-primary fw-bold fs-13 text-center">
                                                    <i class="mdi mdi-account-group me-1"></i>{{ $totalPax ?? $bookings->sum('no_of_pax') }}
                                                </td>
                                                <td class="fw-bold text-end">{{ number_format($bookings->sum('total_amount')) }}</td>
                                                <td class="fw-bold text-danger text-end">{{ number_format($bookings->sum('balance')) }}</td>
                                                <td class="text-center text-muted">—</td>
                                                <td></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>

                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        const packagePrefixesMap = @json($packagePrefixesMap ?? []);
        const allPrefixes = @json($allPrefixes ?? []);
        const initialSelectedPrefix = @json($selectedPrefix ?? '');

        let selectedPackageId = $('#packageFilterSelect').val() || '';
        let selectedPrefix = initialSelectedPrefix || '';

        // Function to populate Prefix dropdown based on selected package
        function updatePrefixDropdown(pkgId, preSelectVal = '') {
            const $prefixSelect = $('#prefixFilterSelect');
            $prefixSelect.empty();

            let list = [];
            let placeholder = '-- All Prefixes --';

            if (pkgId && packagePrefixesMap[pkgId] !== undefined) {
                list = packagePrefixesMap[pkgId];
                placeholder = (list && list.length > 0)
                    ? '-- All Prefixes for this Package --'
                    : '-- No Prefixes for this Package --';
            } else {
                list = allPrefixes;
                placeholder = '-- All Prefixes --';
            }

            $prefixSelect.append(`<option value="">${placeholder}</option>`);

            if (list && list.length > 0) {
                list.forEach(function(pfx) {
                    const isSel = (preSelectVal && (pfx.toUpperCase() === preSelectVal.toUpperCase())) ? 'selected' : '';
                    $prefixSelect.append(`<option value="${pfx}" ${isSel}>${pfx}</option>`);
                });
            }
        }

        // Initialize prefix dropdown on load
        updatePrefixDropdown(selectedPackageId, selectedPrefix);

        // Custom DataTables filter for exact Package ID and Prefix
        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
            if (settings.nTable.id !== 'datatable') {
                return true;
            }

            const row = settings.aoData[dataIndex].nTr;
            if (!row) return true;

            const rowPkgId = $(row).attr('data-package-id') !== undefined ? String($(row).attr('data-package-id')) : '';
            const rowPrefixesStr = $(row).attr('data-prefixes') !== undefined ? String($(row).attr('data-prefixes')) : '';
            const rowPrefixes = rowPrefixesStr.split('|').map(s => s.trim().toUpperCase()).filter(Boolean);

            // 1. Package Filter
            if (selectedPackageId !== '') {
                if (rowPkgId !== String(selectedPackageId)) {
                    return false;
                }
            }

            // 2. Prefix Filter
            if (selectedPrefix !== '') {
                const searchPfx = selectedPrefix.trim().toUpperCase();
                const searchClean = searchPfx.replace(/\s+/g, '');
                const hasMatch = rowPrefixes.some(p => p === searchPfx || p.replace(/\s+/g, '') === searchClean);
                if (!hasMatch) {
                    return false;
                }
            }

            return true;
        });

        let table = null;
        if ($.fn.DataTable) {
            table = $('#datatable').DataTable();
            table.columns.adjust();
            if (selectedPackageId || selectedPrefix) {
                table.draw();
            }
        }

        // When Package dropdown changes
        $('#packageFilterSelect').on('change', function() {
            selectedPackageId = $(this).val();
            selectedPrefix = '';
            updatePrefixDropdown(selectedPackageId);

            if (table) {
                table.draw();
            }
        });

        // When Prefix dropdown changes
        $('#prefixFilterSelect').on('change', function() {
            selectedPrefix = $(this).val();

            if (table) {
                table.draw();
            }
        });

        // Reset all filters
        $('#resetPrefixFilter').on('click', function() {
            $('#packageFilterSelect').val('');
            selectedPackageId = '';
            selectedPrefix = '';
            updatePrefixDropdown('');

            if (table) {
                table.draw();
            }
        });
    });
</script>
@endpush
