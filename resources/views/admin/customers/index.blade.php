@extends('admin.layout.main')
@php
    $role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp

@section('title', $role . ' | Customer Index')
@section('content')
<div class="row justify-content-center">

    <div class="col-lg-10">
        <div class="card">
            <div class="card-title text-right">
                @if (Auth::guard('admins')->check())
                <a href="{{route('admin.addCustomer')}}" class="btn btn-md btn-success">+ Add Customer</a>
                @endif
            </div>
            <div class="card-title pr">
                <h4>All Customers (<span id="totalCount">0</span>)</h4>
                @if (Session::has('msg'))
                <p class="alert alert-info">{{ Session::get('msg') }}</p>
                @endif
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <!-- Loader -->
                    <div id="tableLoader" style="display: none; text-align: center; padding: 30px;">
                        <i class="fa fa-spinner fa-spin fa-3x" style="color: #007bff;"></i>
                        <p>Loading customers...</p>
                    </div>

                    <table class="table student-data-table m-t-20">
                        <form id="searchForm" action="{{ route('admin.customers') }}" method="get">
                            <div class="row">
                                <div class="col-md-8">
                                    <select name="search_customer" class="form-control" id="searchInput">
                                        <option value="">Select Customer</option>
                                        @foreach ($allCustomers as $customer)
                                        <option value="{{ $customer->id }}"
                                            {{ request('search_customer') == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->name }} - {{ $customer->email }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex" style="gap: 5px;">
                                        <button type="submit" class="btn btn-md btn-success w-100">Search</button>
                                        <button type="button" class="btn btn-md btn-secondary w-100" id="resetBtn">Reset</button>
                                    </div>
                                </div>
                            </div>
                        </form>

                        <thead>
                            <tr>
                                <th>SN.</th>
                                <th>Action</th>
                                <th>Customer Name</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Profile Image</th>
                                @if (Auth::guard('artists')->check())
                                <th>State</th>
                                <th>Zip Code</th>
                                @else
                                <th>Created By</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <!-- AJAX will load here -->
                        </tbody>
                    </table>

                    <div id="paginationContainer">
                        <!-- AJAX will load here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    loadCustomers();

    $('#searchForm').on('submit', function(e) {
        e.preventDefault();
        loadCustomers();
    });

    $('#resetBtn').on('click', function() {
        $('#searchInput').val('');
        loadCustomers();
    });

    $(document).on('click', '#paginationContainer .pagination a', function(e) {
        e.preventDefault();
        let page = $(this).attr('href').split('page=')[1];
        loadCustomers(page);
    });

    // Delete confirmation
    $(document).on('click', '.show_confirm', function(e) {
        e.preventDefault();
        let form = $(this).closest('form');

        Swal.fire({
            title: 'Are you sure?',
            text: "This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: form.serialize(),
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: response.message || 'Record deleted successfully.',
                                timer: 1500,
                                showConfirmButton: false
                            });
                            loadCustomers();
                        } else {
                            Swal.fire('Error!', response.message || 'Something went wrong.', 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Error!', 'Failed to delete.', 'error');
                    }
                });
            }
        });
    });
});

function loadCustomers(page = 1) {
    $('#tableLoader').show();
    $('#tableBody').html('');
    $('#paginationContainer').html('');

    $.ajax({
        url: "{{ route('admin.customers') }}",
        type: 'GET',
        data: {
            page: page,
            search_customer: $('#searchInput').val()
        },
        success: function(response) {
            $('#tableBody').html(response.data);
            $('#paginationContainer').html(response.pagination);
            $('#totalCount').text(response.total);
            $('#tableLoader').hide();
        },
        error: function() {
            $('#tableBody').html('<tr><td colspan="6" class="text-center"><b>Error loading data</b></td></tr>');
            $('#tableLoader').hide();
        }
    });
}

function resetFilters() {
    window.location.href = "{{ route('admin.customers') }}";
}
</script>
@endsection