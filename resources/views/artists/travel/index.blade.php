@extends('admin.layout.main')
@section('title', env('APP_NAME') . ' | Travel Destinations')

@section('content')
<style>
    .table-responsive {
        position: relative;
    }
</style>

<div class="row justify-content-center">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-title pr">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 id="travelTotalCount">All Conventions/Travel Destinations ({{ $travels->total() }})</h4>
                    <a href="{{ route('travel.create') }}" class="btn btn-md btn-success mb-3">+ Add Travel</a>
                </div>

                @if (Session::has('success'))
                    <div class="alert alert-success">{{ Session::get('success') }}</div>
                @endif
                @if (Session::has('error'))
                    <div class="alert alert-danger">{{ Session::get('error') }}</div>
                @endif
            </div>

            <!-- Search Filters - Simple Input -->
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <input type="text" id="travelSearch" class="form-control" placeholder="Search by destination, city, artist...">
                    </div>
                    <div class="col-md-3">
                        <input type="date" id="travelStartDate" class="form-control" placeholder="Start Date">
                    </div>
                    <div class="col-md-3">
                        <input type="date" id="travelEndDate" class="form-control" placeholder="End Date">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100" id="travelSearchBtn">Search</button>
                    </div>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table student-data-table m-t-20">
                        <thead>
                            <tr>
                                <th>SN.</th>
                                <th>Action</th>
                                <th>Artist Name</th>
                                <th>Travel Destination</th>
                                <th>City</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                            </tr>
                        </thead>
                        <tbody id="travelTableBody">
                            @include('artists.travel.travel_ajax_listing', ['travels' => $travels])
                        </tbody>
                    </table>
                    <div id="travelPagination">
                        {{ $travels->appends(request()->query())->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {

    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert-success, .alert-danger');
        alerts.forEach(function(alert) {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.remove();
            }, 500);
        });
    }, 3000);

    // ============ LOAD TRAVEL DATA ============
    function loadTravelData(page = 1) {
        var search = document.getElementById('travelSearch').value;
        var startDate = document.getElementById('travelStartDate').value;
        var endDate = document.getElementById('travelEndDate').value;

        var tbody = document.getElementById('travelTableBody');
        tbody.innerHTML = `
            <tr>
                <td colspan="7" style="text-align: center; padding: 40px;">
                    <div class="spinner-border spinner-border-sm text-primary" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <div style="font-size: 13px; color: #6c757d; margin-top: 5px;">Loading...</div>
                </td>
            </tr>
        `;

        var url = "{{ route('travel.index') }}?search=" + encodeURIComponent(search) +
            "&start_date=" + encodeURIComponent(startDate) +
            "&end_date=" + encodeURIComponent(endDate) +
            "&page=" + page +
            "&_ajax=1";

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(response => {
            if (response.success) {
                document.getElementById('travelTableBody').innerHTML = response.html;
                document.getElementById('travelPagination').innerHTML = response.pagination;
                document.getElementById('travelTotalCount').textContent = 'All Conventions/Travel Destinations (' + response.total + ')';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('travelTableBody').innerHTML = `
                <tr>
                    <td colspan="6" style="text-align: center; padding: 30px; color: red;">
                        Error loading data. Please try again.
                    </td>
                </tr>
            `;
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error loading data'
            });
        });
    }

    // Search Button
    document.getElementById('travelSearchBtn').addEventListener('click', function() {
        loadTravelData(1);
    });

    // Enter Key
    document.getElementById('travelSearch').addEventListener('keypress', function(e) {
        if (e.which === 13) loadTravelData(1);
    });
    document.getElementById('travelStartDate').addEventListener('keypress', function(e) {
        if (e.which === 13) loadTravelData(1);
    });
    document.getElementById('travelEndDate').addEventListener('keypress', function(e) {
        if (e.which === 13) loadTravelData(1);
    });

    // Pagination
    document.addEventListener('click', function(e) {
        if (e.target.closest('#travelPagination a')) {
            e.preventDefault();
            var page = e.target.closest('#travelPagination a').href.split('page=')[1];
            if (page) {
                loadTravelData(page);
            }
        }
    });
});

// ============ DELETE TRAVEL ============
function deleteTravel(id, btn) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
            btn.disabled = true;

            fetch("{{ route('travel.destroy', '') }}/" + id, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(response => {
                if (response.success) {
                    var row = btn.closest('tr');
                    row.remove();

                    document.querySelectorAll('#travelTableBody tr').forEach(function(tr, index) {
                        tr.querySelector('td:first-child').textContent = index + 1;
                    });

                    var currentCount = parseInt(document.getElementById('travelTotalCount').textContent.match(/\d+/)[0]) || 0;
                    document.getElementById('travelTotalCount').textContent = 'All Conventions/Travel Destinations (' + (currentCount - 1) + ')';

                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted!',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to delete!'
                    });
                    btn.innerHTML = '<i class="ti-trash"></i>';
                    btn.disabled = false;
                }
            })
            .catch(error => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Something went wrong!'
                });
                btn.innerHTML = '<i class="ti-trash"></i>';
                btn.disabled = false;
            });
        }
    });
}
</script>

@endsection