@extends('layout.mobile-master')

@section('content')
    <div class="pt-3 pb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h4 class="fs-18 fw-bold text-dark m-0">Trashed Hajj Packages</h4>
            <p class="text-muted fs-13 mb-0">Restore deleted Hajj packages back to active mobile listings.</p>
        </div>
        <a href="{{ route('mobile-ops.hajj-packages.index') }}" class="btn btn-outline-secondary btn-sm px-3">
            <i class="mdi mdi-arrow-left me-1"></i> Back to Hajj Packages
        </a>
    </div>

    <div class="card border-0 shadow-sm mt-3" style="border-radius: 12px;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Package Title</th>
                            <th>Code</th>
                            <th>Deleted At</th>
                            <th class="text-end pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($packages as $package)
                            <tr>
                                <td class="ps-3 text-muted fs-12">{{ $packages->firstItem() + $loop->index }}</td>
                                <td class="fw-bold text-dark">{{ $package->package_title ?: $package->name }}</td>
                                <td><span class="badge bg-secondary">{{ $package->code ?: '—' }}</span></td>
                                <td class="fs-12 text-muted">{{ $package->deleted_at?->format('d M, Y h:i A') }}</td>
                                <td class="text-end pe-3">
                                    <form action="{{ route('mobile-ops.hajj-packages.restore', $package->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">
                                            <i class="mdi mdi-restore me-1"></i> Restore
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">Trash is empty.</td>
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
