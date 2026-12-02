{{-- resources/views/admin/tutorial/index.blade.php --}}
@extends('admin.layout.main')
 @php
$role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp

@section('title', $role . ' | Tutorial Management')


@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4>Tutorials ({{ $tutorials->total() }})</h4>
                @if (Auth::guard('admins')->check())
                <a href="{{ route('admin.tutorials.create') }}" class="btn btn-success">
                    <i class="ti-plus"></i> Add Tutorial
                </a>
                @endif
            </div>
            <div class="card-body">
                @if (Session::has('success'))
                    <div class="alert alert-success">{{ Session::get('success') }}</div>
                @endif

                <!-- Dynamic Success Alert for Copy -->
                <div id="copySuccessAlert" style="display: none;" class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="ti-check-circle"></i> <span id="copySuccessMessage">Link copied successfully!</span>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="table-responsive" id="tutorial-sortable" data-page="{{ $tutorials->currentPage() ?? 1 }}">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                @if (Auth::guard('admins')->check())
                                <th>Sort</th>
                                @endif
                                <th>Category</th>
                                <th>Title</th>
                                <th>Description</th>
                                <th>View</th>
                                <th>Copy Link</th>
                                @if (Auth::guard('admins')->check())
                                <th>Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tutorials as $tutorial)
                            <tr data-id="{{ encrypt($tutorial->id) }}">
                                @if (Auth::guard('admins')->check())
                                <td><i class="ti-menu-alt"></i></td>
                                @endif
                                <td>{{ $tutorial->category ?? 'N/A' }}</td>
                                <td>{{ $tutorial->title ?? 'N/A' }}</td>
                               <td
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    title="{{ $tutorial->title_description ?? 'N/A' }}"
                                >
                                    {{ Str::limit($tutorial->title_description ?? 'N/A', 24) }}
                                </td>
                               <td>
                                    @if(Auth::guard('admins')->check())
                                        <a href="{{ route('admin.tutorials.show', encrypt($tutorial->id)) }}"
                                        target="_blank"
                                        class="btn btn-sm btn-info">
                                            <i class="ti-eye"></i> View
                                        </a>
                                    @elseif(Auth::guard('sales')->check() || Auth::guard('artists')->check())
                                        <a href="{{ route('artist.tutorials.show', encrypt($tutorial->id)) }}"
                                        target="_blank"
                                        class="btn btn-sm btn-info">
                                            <i class="ti-eye"></i> View
                                        </a>
                                    @endif
                                </td>
                               <td>
                                    @php
                                        if (Auth::guard('admins')->check()) {
                                            $showRoute = route('admin.tutorials.show', encrypt($tutorial->id));
                                        } else {
                                            $showRoute = route('artist.tutorials.show', encrypt($tutorial->id));
                                        }
                                    @endphp
                                    <button class="btn btn-sm btn-success copy-link-btn"
                                            data-link="{{ $showRoute }}"
                                            onclick="copyToClipboard(this)">
                                        <i class="ti-files"></i> Copy Link
                                    </button>
                                </td>
                                @if (Auth::guard('admins')->check())
                                <td>
                                    <a href="{{ route('admin.tutorials.edit', encrypt($tutorial->id)) }}" class="btn btn-sm btn-primary">
                                        <i class="ti-pencil"></i> Edit
                                    </a>
                                    <form action="{{ route('admin.tutorials.destroy', encrypt($tutorial->id)) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger show_confirm" data-toggle="tooltip">
                                            <i class="ti-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                                @endif
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if (isset($tutorials) && $tutorials instanceof \Illuminate\Pagination\AbstractPaginator)
                <div class="mt-3">
                    {{ $tutorials->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<script>
// Copy to Clipboard Function with Success Alert
function copyToClipboard(button) {
    var link = button.getAttribute('data-link');
    var originalText = button.innerHTML;

    // Modern way (works in most browsers)
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(link)
            .then(function() {
                // Show Success Alert

                // Change button temporarily
                button.innerHTML = '<i class="ti-check"></i> Link Copied!';
                button.classList.remove('btn-success');
                button.classList.add('btn-primary');

                setTimeout(function() {
                    button.innerHTML = originalText;
                    button.classList.remove('btn-primary');
                    button.classList.add('btn-success');
                }, 2000);
            })
            .catch(function(err) {
                // Show Error Alert
                showErrorAlert(' Failed to copy link!');
                console.error('Copy failed:', err);
                // Fallback method
                fallbackCopy(link, button);
            });
    } else {
        // Fallback for older browsers
        fallbackCopy(link, button);
    }
}

// Fallback Copy Method
function fallbackCopy(text, button) {
    var textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();

    try {
        var successful = document.execCommand('copy');
        if (successful) {
            // Show Success Alert
            // showSuccessAlert(' Link copied successfully!');

            var originalText = button.innerHTML;
            button.innerHTML = '<i class="ti-check"></i> Link Copied!';
            button.classList.remove('btn-success');
            button.classList.add('btn-primary');

            setTimeout(function() {
                button.innerHTML = originalText;
                button.classList.remove('btn-primary');
                button.classList.add('btn-success');
            }, 2000);
        } else {
            // Show Error Alert
            showErrorAlert(' Failed to copy link!');
        }
    } catch (err) {
        // Show Error Alert
        showErrorAlert(' Failed to copy link!');
        console.error('Copy failed:', err);
    }

    document.body.removeChild(textarea);
}

// Function to Show Success Alert
function showSuccessAlert(message) {
    var alertDiv = document.getElementById('copySuccessAlert');
    var messageSpan = document.getElementById('copySuccessMessage');

    // Remove any existing alert classes
    alertDiv.className = 'alert alert-success alert-dismissible fade show';
    messageSpan.textContent = message;
    alertDiv.style.display = 'block';

    // Auto hide after 5 seconds
    setTimeout(function() {
        alertDiv.style.display = 'none';
    }, 5000);
}

// Function to Show Error Alert (Optional - Red Alert)
function showErrorAlert(message) {
    var alertDiv = document.getElementById('copySuccessAlert');
    var messageSpan = document.getElementById('copySuccessMessage');

    // Change to error style
    alertDiv.className = 'alert alert-danger alert-dismissible fade show';
    messageSpan.textContent = message;
    alertDiv.style.display = 'block';

    // Auto hide after 5 seconds
    setTimeout(function() {
        alertDiv.style.display = 'none';
        // Reset to success style for next time
        alertDiv.className = 'alert alert-success alert-dismissible fade show';
    }, 5000);
}

$(document).ready(function() {
    @if (Auth::guard('admins')->check())
    var currentPage = parseInt($("#tutorial-sortable").data('page')) || 1;

    $("#tutorial-sortable tbody").sortable({
        update: function(event, ui) {
            var tutorialIds = [];
            $("#tutorial-sortable tbody tr").each(function() {
                tutorialIds.push($(this).data('id'));
            });

            $.ajax({
                url: "{{ route('admin.tutorials.sort') }}",
                type: 'POST',
                data: {
                    tutorial_ids: tutorialIds,
                    page: currentPage,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if(response.success) {
                        // Show Success Alert for sorting
                        showSuccessAlert('Sort order updated successfully!');
                    }
                }
            });
        }
    });
    @endif
});
</script>
@endsection