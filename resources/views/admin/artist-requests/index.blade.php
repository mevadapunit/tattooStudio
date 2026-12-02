@extends('admin.layout.main')
@section('title', 'Admin | Artist Account Requests')

@section('content')
<div class="container-fluid py-4">

    <style>
        .artist-request-table {
            border: 1px solid #dee2e6;
        }
        .artist-request-table thead th {
            border: 1px solid #dee2e6 !important;
            border-bottom: 2px solid #dee2e6 !important;
            white-space: nowrap;
        }
        .artist-request-table tbody td {
            border: 1px solid #dee2e6 !important;
        }

        .action-btn-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .action-btn-group .btn {
            white-space: nowrap;
        }
    </style>

    <!-- Header -->
    
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <h4 class="mb-0">Artist Account Requests ({{ $requests->total() }})</h4>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Card with Table -->
    <div class="card shadow-sm">
        <div class="card-body">
            @if($requests->count() > 0)
                <div class="table-responsive">
                    <table class="table table-bordered align-middle artist-request-table">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Submitted On</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($requests as $key => $request)
                            <tr>
                                <td>{{ $requests->firstItem() + $key }}</td>
                                <td>
                                    <div><strong>{{ $request->first_name }} {{ $request->last_name }}</strong></div>
                                </td>
                                <td>
                                    <a href="mailto:{{ $request->email }}">
                                        {{ $request->email }}
                                    </a>
                                </td>
                                <td>{{ $request->phone }}</td>
                                <td>{{ $request->created_at->format('M d, Y') }}</td>
                                <td>
                                    <div class="action-btn-group">
                                        <a href="{{ route('admin.artist-requests.show', $request->id) }}"
                                           class="btn btn-sm btn-outline-primary" title="View Details">
                                            <i class="fas fa-eye me-1"></i> View
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger delete-btn"
                                                data-id="{{ $request->id }}" title="Delete">
                                            <i class="fas fa-trash me-1"></i> Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    {{ $requests->links() }}
                </div>
            @else
                <div class="text-center text-muted py-4">No artist account requests found</div>
            @endif
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {

    $(document).on('click', '.delete-btn', function() {
        var id = $(this).data('id');
        var $btn = $(this);

        Swal.fire({
            title: 'Are you sure?',
            text: "This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Deleting...');

                $.ajax({
                    url: "{{ route('admin.artist-requests.destroy', '') }}/" + id,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: response.message || 'Request deleted successfully.'
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        var msg = xhr.responseJSON?.message || 'Something went wrong.';
                        Swal.fire({ icon: 'error', title: 'Error!', text: msg });
                        $btn.prop('disabled', false).html('<i class="fas fa-trash me-1"></i>Delete');
                    }
                });
            }
        });
    });

});
</script>
@endsection