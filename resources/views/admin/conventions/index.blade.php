@extends('admin.layout.main')

@section('title', 'Admin | Manage Conventions')

@section('content')
<div class="container-fluid py-4">

    <style>
        /* Fix: table-bordered was losing its header top/side borders inside the card */
        .convention-table {
            border: 1px solid #dee2e6;
        }
        .convention-table thead th {
            border: 1px solid #dee2e6 !important;
            border-bottom: 2px solid #dee2e6 !important;
            white-space: nowrap;
        }
        .convention-table tbody td {
            border: 1px solid #dee2e6 !important;
        }

        /* Banner thumbnail: extra breathing room + opens the image itself */
        .banner-thumb-cell {
            padding: 12px !important;
        }
        .banner-thumb-link {
            display: inline-block;
            margin: 2px;
        }
        .banner-thumb-link img {
            transition: transform .15s ease;
        }
        .banner-thumb-link:hover img {
            transform: scale(1.08);
        }

        /* Action buttons: icon + label, clear spacing between them */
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
            <h4 class="mb-0">Convention Management ({{ $pending->count() + $approved->count() + $rejected->count() }})</h4>
        </div>
    </div>
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    <!-- Tabs -->
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <ul class="nav nav-tabs" id="conventionTabs" role="tablist" style="border-bottom: none;">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" type="button" role="tab">
                        Pending ({{ $pending->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="approved-tab" data-bs-toggle="tab" data-bs-target="#approved" type="button" role="tab">
                        Approved ({{ $approved->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="rejected-tab" data-bs-toggle="tab" data-bs-target="#rejected" type="button" role="tab">
                        Rejected ({{ $rejected->count() }})
                    </button>
                </li>
            </ul>
        </div>
    </div>

    <!-- Tab Content -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="tab-content">

                {{-- PENDING --}}
                <div class="tab-pane fade show active" id="pending" role="tabpanel">
                    @if($pending->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle convention-table">
                                <thead class="table-light">
                                    <tr>
                                        <th>Image</th>
                                        <th>Event Name</th>
                                        <th>Contact</th>
                                        <th>Location &amp; Address</th>
                                        <th>Dates</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pending as $convention)
                                    <tr>
                                       <td class="banner-thumb-cell">
                                            @php
                                                $imagePath = $convention->vEventBanner
                                                    ? storage_path('app/public/' . $convention->vEventBanner)
                                                    : null;

                                                $imageUrl = $convention->vEventBanner
                                                    ? asset('storage/' . $convention->vEventBanner)
                                                    : null;
                                            @endphp

                                            @if($imagePath && file_exists($imagePath))
                                                <a href="{{ $imageUrl }}" target="_blank" class="banner-thumb-link" title="Open image">
                                                    <img src="{{ $imageUrl }}"
                                                        style="width:50px; height:50px; object-fit:cover; border-radius:5px;">
                                                </a>
                                            @else
                                               <img src="{{ asset('noimg.png') }}"
                                                alt="No Image"
                                                style="width:50px; height:50px; object-fit:cover; border-radius:5px;">
                                            @endif
                                        </td>
                                        <td>
                                            <div><strong>{{ $convention->vEventName }}</strong></div>
                                            <div class="text-muted small">Event ID : {{ $convention->vEventId ?? 'N/A' }}</div>
                                        </td>
                                        <td>
                                            <div>{{ $convention->vContactPerson ?? 'N/A' }}</div>
                                            <div class="text-muted small">
                                                @if($convention->vContactEmail)
                                                    <a href="mailto:{{ $convention->vContactEmail }}">
                                                        {{ $convention->vContactEmail }}
                                                    </a>
                                                @else
                                                    N/A
                                                @endif
                                            </div>
                                            <div class="text-muted small">{{ $convention->vPhoneNumber ?? 'N/A' }}</div>
                                        </td>
                                        <td>
                                            <div>{{ $convention->vEventLocationName ?? 'N/A' }}</div>
                                            <div class="text-muted small">
                                                {{ $convention->vStreetAddress }},
                                                {{ $convention->vCity }},
                                                {{ $convention->vState }}
                                                {{ $convention->vZip }}
                                            </div>
                                        </td>
                                        <td>
                                            <div>{{ \Carbon\Carbon::parse($convention->dEventStartDate)->format('M d, Y') }}</div>
                                            <div class="text-muted">to {{ \Carbon\Carbon::parse($convention->dEventEndDate)->format('M d, Y') }}</div>
                                        </td>
                                        <td>
                                            <div class="action-btn-group">
                                                <a href="{{ route('admin.conventions.show', $convention->iConventionSubmissionId) }}"
                                                   class="btn btn-sm btn-outline-primary" title="View Details">
                                                    <i class="fas fa-eye me-1 mr-1"></i>View
                                                </a>
                                                <a href="{{ route('admin.conventions.edit', $convention->iConventionSubmissionId) }}"
                                                  class="btn btn-sm btn-outline-info" title="Edit Convention">
                                                    <i class="fas fa-edit mr-1"></i>Edit
                                                </a>
                                                <button class="btn btn-sm btn-outline-success approve-btn"
                                                        data-id="{{ $convention->iConventionSubmissionId }}" title="Approve">
                                                    <i class="fas fa-check me-1 mr-1"></i>Approve
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger reject-btn"
                                                        data-id="{{ $convention->iConventionSubmissionId }}" title="Reject">
                                                    <i class="fas fa-times me-1 mr-1"></i>Reject
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">No pending conventions</div>
                    @endif
                </div>

                {{-- APPROVED --}}
                <div class="tab-pane fade" id="approved" role="tabpanel">
                    @if($approved->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle convention-table">
                                <thead class="table-light">
                                    <tr>
                                        <th>Image</th>
                                        <th>Event Name</th>
                                        <th>Contact</th>
                                        <th>Location &amp; Address</th>
                                        <th>Dates</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($approved as $convention)
                                    <tr>
                                        <td class="banner-thumb-cell">
                                            @php
                                                $imagePath = $convention->vEventBanner
                                                    ? storage_path('app/public/' . $convention->vEventBanner)
                                                    : null;

                                                $imageUrl = $convention->vEventBanner
                                                    ? asset('storage/' . $convention->vEventBanner)
                                                    : null;
                                            @endphp

                                            @if($imagePath && file_exists($imagePath))
                                                <a href="{{ $imageUrl }}" target="_blank" class="banner-thumb-link" title="Open image">
                                                    <img src="{{ $imageUrl }}"
                                                        style="width:50px; height:50px; object-fit:cover; border-radius:5px;">
                                                </a>
                                            @else
                                               <img src="{{ asset('noimg.png') }}"
                                                alt="No Image"
                                                style="width:50px; height:50px; object-fit:cover; border-radius:5px;">
                                            @endif
                                        </td>
                                        <td>
                                            <div><strong>{{ $convention->vEventName }}</strong></div>
                                            <div class="text-muted small">Event ID : {{ $convention->vEventId ?? 'N/A' }}</div>
                                        </td>
                                        <td>
                                            <div>{{ $convention->vContactPerson ?? 'N/A' }}</div>
                                            <div class="text-muted small">
                                                @if($convention->vContactEmail)
                                                    <a href="mailto:{{ $convention->vContactEmail }}">
                                                        {{ $convention->vContactEmail }}
                                                    </a>
                                                @else
                                                    N/A
                                                @endif
                                            </div>
                                            <div class="text-muted small">{{ $convention->vPhoneNumber ?? 'N/A' }}</div>
                                        </td>
                                        <td>
                                            <div>{{ $convention->vEventLocationName ?? 'N/A' }}</div>
                                            <div class="text-muted small">
                                                {{ $convention->vStreetAddress }},
                                                {{ $convention->vCity }},
                                                {{ $convention->vState }}
                                                {{ $convention->vZip }}
                                            </div>
                                        </td>
                                        <td>
                                            <div>{{ \Carbon\Carbon::parse($convention->dEventStartDate)->format('M d, Y') }}</div>
                                            <div class="text-muted">to {{ \Carbon\Carbon::parse($convention->dEventEndDate)->format('M d, Y') }}</div>
                                        </td>
                                        <td>
                                            <div class="action-btn-group">
                                                <a href="{{ route('admin.conventions.show', $convention->iConventionSubmissionId) }}"
                                                   class="btn btn-sm btn-outline-primary" title="View Details">
                                                    <i class="fas fa-eye me-1 mr-1"></i>View
                                                </a>
                                                 <a href="{{ route('admin.conventions.edit', $convention->iConventionSubmissionId) }}"
                                                  class="btn btn-sm btn-outline-info" title="Edit Convention">
                                                    <i class="fas fa-edit mr-1"></i>Edit
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">No approved conventions</div>
                    @endif
                </div>

                {{-- REJECTED --}}
                <div class="tab-pane fade" id="rejected" role="tabpanel">
                    @if($rejected->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle convention-table">
                                <thead class="table-light">
                                    <tr>
                                        <th>Image</th>
                                        <th>Event Name</th>
                                        <th>Contact</th>
                                        <th>Location &amp; Address</th>
                                        <th>Dates</th>
                                        <th>Reason</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($rejected as $convention)
                                    <tr>
                                        <td class="banner-thumb-cell">
                                            @php
                                                $imagePath = $convention->vEventBanner
                                                    ? storage_path('app/public/' . $convention->vEventBanner)
                                                    : null;

                                                $imageUrl = $convention->vEventBanner
                                                    ? asset('storage/' . $convention->vEventBanner)
                                                    : null;
                                            @endphp

                                            @if($imagePath && file_exists($imagePath))
                                                <a href="{{ $imageUrl }}" target="_blank" class="banner-thumb-link" title="Open image">
                                                    <img src="{{ $imageUrl }}"
                                                        style="width:50px; height:50px; object-fit:cover; border-radius:5px;">
                                                </a>
                                            @else
                                               <img src="{{ asset('noimg.png') }}"
                                                alt="No Image"
                                                style="width:50px; height:50px; object-fit:cover; border-radius:5px;">
                                            @endif
                                        </td>
                                        <td>
                                            <div><strong>{{ $convention->vEventName }}</strong></div>
                                            <div class="text-muted small"> Event ID : {{ $convention->vEventId ?? 'N/A' }}</div>
                                        </td>
                                        <td>
                                            <div>{{ $convention->vContactPerson ?? 'N/A' }}</div>
                                            <div class="text-muted small">
                                                @if($convention->vContactEmail)
                                                    <a href="mailto:{{ $convention->vContactEmail }}">
                                                        {{ $convention->vContactEmail }}
                                                    </a>
                                                @else
                                                    N/A
                                                @endif
                                            </div>
                                            <div class="text-muted small">{{ $convention->vPhoneNumber ?? 'N/A' }}</div>
                                        </td>
                                        <td>
                                            <div>{{ $convention->vEventLocationName ?? 'N/A' }}</div>
                                            <div class="text-muted small">
                                                {{ $convention->vStreetAddress }},
                                                {{ $convention->vCity }},
                                                {{ $convention->vState }}
                                                {{ $convention->vZip }}
                                            </div>
                                        </td>
                                        <td>
                                            <div>{{ \Carbon\Carbon::parse($convention->dEventStartDate)->format('M d, Y') }}</div>
                                            <div class="text-muted">to {{ \Carbon\Carbon::parse($convention->dEventEndDate)->format('M d, Y') }}</div>
                                        </td>
                                        <td>
                                            <span class="text-danger">{{ $convention->vRejectReason ?? 'No reason provided' }}</span>
                                        </td>
                                        <td>
                                            <div class="action-btn-group">
                                                <a href="{{ route('admin.conventions.show', $convention->iConventionSubmissionId) }}"
                                                   class="btn btn-sm btn-outline-primary" title="View Details">
                                                    <i class="fas fa-eye me-1 mr-1"></i>View
                                                </a>
                                                 <a href="{{ route('admin.conventions.edit', $convention->iConventionSubmissionId) }}"
                                                  class="btn btn-sm btn-outline-info" title="Edit Convention">
                                                    <i class="fas fa-edit mr-1"></i>Edit
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">No rejected conventions</div>
                    @endif
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Reject Modal --}}
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Reject Convention</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="background: none; font-size: 24px; color: white; opacity: 1; border: none;">
                    ✕
                </button>
            </div>
            <div class="modal-body">
                <p>Please provide a reason for rejection:</p>
                <textarea id="rejectReason" class="form-control" rows="4" placeholder="Enter rejection reason..."></textarea>
                <input type="hidden" id="rejectId">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmReject">Reject</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {

    console.log('Document ready - Convention Management');

    var ICON_APPROVE = '<i class="fas fa-check me-1"></i>Approve';
    var ICON_REJECT   = '<i class="fas fa-times me-1"></i>Reject';
    var SPINNER       = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Processing...';

    $(document).on('click', '.approve-btn', function() {
        var id = $(this).data('id');
        var $btn = $(this);

        console.log('Approve button clicked for ID:', id);

        Swal.fire({
            title: 'Approve Convention?',
            text: 'This convention will go live on the website.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, Approve',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $btn.prop('disabled', true).html(SPINNER);

                $.ajax({
                    url: '/admin/conventions/' + id + '/approve',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Approved!',
                            text: response.message
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        var msg = xhr.responseJSON?.message || 'Something went wrong.';
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg
                        });
                        $btn.prop('disabled', false).html(ICON_APPROVE);
                    }
                });
            }
        });
    });

    $(document).on('click', '.reject-btn', function() {
        var id = $(this).data('id');
        console.log('Reject button clicked for ID:', id);
        $('#rejectId').val(id);
        $('#rejectReason').val('');
        $('#rejectModal').modal('show');
    });


    $('#confirmReject').on('click', function() {
        var id = $('#rejectId').val();
        var reason = $('#rejectReason').val().trim();
        var $btn = $(this);
        var originalText = $btn.text();

        if (!reason) {
            Swal.fire({
                icon: 'error',
                title: 'Reason Required',
                text: 'Please provide a reason for rejection.'
            });
            return;
        }

        $btn.prop('disabled', true).html(SPINNER);

        $.ajax({
            url: '/admin/conventions/' + id + '/reject',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                reject_reason: reason
            },
            success: function(response) {
                $('#rejectModal').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Rejected!',
                    text: response.message
                }).then(() => {
                    location.reload();
                });
            },
            error: function(xhr) {
                var msg = xhr.responseJSON?.message || 'Something went wrong.';
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: msg
                });
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });

});
$(document).ready(function() {
    setTimeout(function() {
        $('.alert').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 3000);
});
</script>
@endsection