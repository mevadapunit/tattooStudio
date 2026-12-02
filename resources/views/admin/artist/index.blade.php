@extends('admin.layout.main')
@php
    $role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp

@section('title', $role . ' | Artist-index')
@section('content')
<div class="row justify-content-center">

    <div class="col-lg-10">
        <div class="card">
            <div class="card-title pr">
                <h4>All Artists (<span id="totalCount">0</span>)</h4>
                @if (Session::has('msg'))
                    <p class="alert alert-info" id="autoHideAlert">{{ Session::get('msg') }}</p>
                @endif
            </div>
            <div class="card-title text-right">
                <a href="{{ route('artists.create') }}" class="btn btn-md btn-success mb-2">+ Add Artist</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    @if (auth()->guard('admins')->check())
                    <form id="searchForm">
                        <div class="row">
                            <div class="col-md-8">
                                <input type="text" class="form-control" name="search" id="searchInput"
                                    placeholder="Search by name, email or username..."
                                    value="{{ request()->input('search') }}">
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex" style="gap: 5px;">
                                    <button type="submit" class="btn btn-md btn-primary w-100">Search</button>
                                    <button type="button" class="btn btn-md btn-secondary w-100" id="resetBtn">Reset</button>
                                </div>
                            </div>
                        </div>
                    </form>
                    @endif

                    <table class="table student-data-table m-t-20">
                        <thead>
                            <tr>
                                <th>SN.</th>
                                <th>Action</th>
                                <th>Full name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Profile Image</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                        </tbody>
                    </table>

                    <!-- Pagination Container -->
                    <div id="paginationContainer">
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Change Password Modal -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" role="dialog" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="changePasswordModalLabel">Change Password</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="changePasswordForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label for="new_password">New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="new_password" name="password" placeholder="Enter new password" required>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="new_password">
                                    <i class="fa fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div id="password_error" class="text-danger mt-1" style="display:none;"></div>
                        <div class="password-strength mt-1">
                            <div class="progress" style="height: 5px;">
                                <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                            </div>
                            <small class="text-muted">Password strength: <span class="strength-text">Weak</span></small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="confirm_password" name="password_confirmation" placeholder="Enter confirm password" required>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="confirm_password">
                                    <i class="fa fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div id="confirm_password_error" class="text-danger mt-1" style="display:none;"></div>
                    </div>

                    <div class="password-requirements">
                        <small class="text-muted">Password must contain:</small>
                        <ul class="list-unstyled ml-3">
                            <li><i class="fa fa-times text-danger"></i> <span>At least 8 characters</span></li>
                            <li><i class="fa fa-times text-danger"></i> <span>At least one uppercase letter</span></li>
                            <li><i class="fa fa-times text-danger"></i> <span>At least one lowercase letter</span></li>
                            <li><i class="fa fa-times text-danger"></i> <span>At least one number</span></li>
                            <li><i class="fa fa-times text-danger"></i> <span>At least one special character</span></li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.min.js"></script>

<script>
$(document).ready(function() {
    loadArtists();

    $('#searchForm').on('submit', function(e) {
        e.preventDefault();
        loadArtists();
    });

    $('#resetBtn').on('click', function() {
        $('#searchInput').val('');
        loadArtists();
    });

    $(document).on('click', '#paginationContainer .pagination a', function(e) {
        e.preventDefault();
        var page = $(this).attr('href').split('page=')[1];
        loadArtists(page);
    });

    $(document).on('click', '.show_confirm', function(e) {
        e.preventDefault();
        var form = $(this).closest('form');
        Swal.fire({
            title: 'Delete artist?',
            text: 'This cannot be undone!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete'
        }).then(result => {
            if (result.isConfirmed) form.submit();
        });
    });

    $(document).on('click', '.change-password-btn', function() {
        var artistId = $(this).data('artist-id');
        var artistName = $(this).data('artist-name');
        $('#changePasswordModalLabel').text('Change Password for ' + artistName);
        $('#changePasswordForm').attr('action', '/admin/artists/' + artistId + '/update-password');
        $('#changePasswordModal').modal('show');
    });

    $(document).on('click', '.toggle-password', function() {
        var input = $('#' + $(this).data('target'));
        var icon = $(this).find('i');
        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            input.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    $(document).on('input', '#new_password', function() {
        var v = $(this).val();
        var s = 0;
        if (v.length >= 8) s += 20;
        if (/[A-Z]/.test(v)) s += 20;
        if (/[a-z]/.test(v)) s += 20;
        if (/[0-9]/.test(v)) s += 20;
        if (/[^A-Za-z0-9]/.test(v)) s += 20;

        var bar = $('.progress-bar');
        bar.css('width', s + '%');
        bar.removeClass('bg-success bg-warning bg-danger');
        if (s >= 80) bar.addClass('bg-success');
        else if (s >= 40) bar.addClass('bg-warning');
        else bar.addClass('bg-danger');
        $('.strength-text').text(s >= 80 ? 'Strong' : s >= 40 ? 'Medium' : 'Weak');
    });

    $('#changePasswordForm').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var formData = new FormData(form[0]);
        var url = form.attr('action');

        $('.text-danger[id$="_error"]').hide();

        var password = $('#new_password').val();
        var confirmPassword = $('#confirm_password').val();

        if (password !== confirmPassword) {
            $('#confirm_password_error').text('Password confirmation does not match').show();
            return;
        }

        $.ajax({
            url: url,
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                Swal.fire('Success', response.message || 'Password updated successfully!', 'success')
                    .then(() => {
                        $('#changePasswordModal').modal('hide');
                        form[0].reset();
                    });
            },
            error: function(xhr) {
                var data = xhr.responseJSON;
                if (data && data.errors) {
                    Object.keys(data.errors).forEach(field => {
                        var errEl = $('#' + field + '_error');
                        if (errEl.length) {
                            errEl.text(data.errors[field][0]).show();
                        }
                    });
                } else {
                    Swal.fire('Error', data?.message || 'Something went wrong', 'error');
                }
            }
        });
    });

    $('#changePasswordModal').on('hidden.bs.modal', function() {
        $('#changePasswordForm')[0].reset();
        $('.progress-bar').css('width', '0%');
        $('.strength-text').text('Weak');
    });
});

function loadArtists(page = 1) {
    $('#tableBody').html('<tr><td colspan="6" style="text-align: center;">Loading...</td></tr>');
    $('#paginationContainer').html('');

    $.ajax({
        url: "{{ route('artists.index') }}",
        type: 'GET',
        data: {
            page: page,
            search: $('#searchInput').val()
        },
        success: function(response) {
            $('#tableBody').html(response.data);
            $('#paginationContainer').html(response.pagination);
            $('#totalCount').text(response.total);
        },
        error: function() {
            $('#tableBody').html('<tr><td colspan="6" style="text-align: center;"><b>Error loading data</b></td></tr>');
        }
    });
}

function resetFilters() {
    window.location.href = "{{ route('artists.index') }}";
}
</script>
<script>
    $(document).ready(function() {
        setTimeout(function() {
            $('#autoHideAlert').fadeOut(500);
        }, 3000);
    });
</script>
<style>
    .toggle-password {
        border: 1px solid #ced4da;
        border-left: none;
        cursor: pointer;
    }
    .toggle-password:hover {
        background-color: #f8f9fa;
    }
    .password-strength .progress-bar {
        transition: width 0.3s ease, background-color 0.3s ease;
    }
    .password-requirements ul li {
        margin-bottom: 2px;
    }
    .password-requirements i {
        width: 16px;
        margin-right: 5px;
    }
    .invalid-feedback {
        display: block !important;
    }
    .change-password-btn {
        cursor: pointer;
    }
    .change-password-btn:hover {
        opacity: 0.8;
    }
</style>
@endsection