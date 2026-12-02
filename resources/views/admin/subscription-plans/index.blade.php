@extends('admin.layout.main')

@php
$role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp

@section('title', $role . ' | Subscription Plans')

@section('style')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
    .sp-page-container {
        padding: 0 1.5rem 2rem;
    }

    .sp-page-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1a1a2e;
    }

    .sp-page-subtitle {
        font-size: 0.95rem;
        color: #6c757d;
    }

    .sp-section-label {
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6c757d;
    }

    .sp-plan-card {
        border-radius: 12px;
        transition: all 0.2s ease;
    }

    .sp-plan-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1) !important;
    }

    .sp-plan-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
    }

    .sp-plan-icon--0 { background: linear-gradient(135deg, #ffc107, #ffb300); }
    .sp-plan-icon--1 { background: linear-gradient(135deg, #28a745, #20c997); }
    .sp-plan-icon--2 { background: linear-gradient(135deg, #007bff, #6610f2); }
    .sp-plan-icon--3 { background: linear-gradient(135deg, #dc3545, #e83e8c); }

    .sp-plan-name {
        font-size: 1.1rem;
        color: #1a1a2e;
    }

    .sp-plan-price {
        font-size: 1.5rem;
        color: #1a1a2e;
    }

    .sp-plan-price-unit {
        font-size: 1rem;
        font-weight: 400;
    }

    .sp-plan-desc {
        font-size: 0.85rem;
        line-height: 1.5;
    }

    .sp-btn-sm-rounded {
        border-radius: 8px;
        font-size: 0.8rem;
        padding: 0.5rem 0.75rem;
    }

    .sp-btn-subscribe {
        border-radius: 8px;
        padding: 0.625rem 1rem;
        font-size: 0.875rem;
    }

    .sp-btn-enrolled {
        background: #e8f5e9 !important;
        color: #2e7d32 !important;
        border: 1px solid #c8e6c9;
    }

    .table-responsive {
        border-radius: 12px;
        overflow: hidden;
    }

    .sp-history-thead {
        background: #1a1a2e;
    }

    .sp-history-th {
        border: none;
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .sp-history-tr:hover {
        background: #f8f9fa;
    }

    .sp-history-td-bold {
        font-weight: 600;
        color: #1a1a2e;
    }

    .sp-history-td {
        font-size: 0.85rem;
        color: #495057;
    }

    .sp-status-badge {
        display: inline-block;
        padding: 0.35rem 0.75rem;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: capitalize;
    }

    .sp-status-active { background: #e8f5e9; color: #2e7d32; }
    .sp-status-paid { background: #e3f2fd; color: #1565c0; }
    .sp-status-pending { background: #fff3e0; color: #ef6c00; }
    .sp-status-renew { background: #f3e5f5; color: #7b1fa2; }
    .sp-status-cancel { background: #fce4ec; color: #c62828; }
    .sp-status-action-required { background: #fff3e0; color: #ef6c00; }
    .sp-status-default { background: #f5f5f5; color: #616161; }

    .sp-compare-wrap {
        overflow-x: auto;
    }

    .sp-compare-table {
        width: 100%;
        min-width: 760px;
        border-collapse: separate;
        border-spacing: 0;
        background: #fff;
        border-radius: 12px;
        overflow: hidden;
    }

    .sp-compare-table th, .sp-compare-table td {
        border: 1px solid #e9ecef;
        padding: 10px 14px;
        vertical-align: middle;
    }

    .sp-compare-head-feature {
        background: #f1f3f5;
        text-align: left;
        min-width: 260px;
        font-weight: 700;
        color: #212529;
    }

    .sp-compare-head-plan {
        text-align: center !important;
        min-width: 110px;
    }

    .sp-compare-head-plan .plan-name {
        display: block;
        font-weight: 800;
        letter-spacing: .03em;
        font-size: .95rem;
    }

    .sp-compare-head-plan .plan-cycle {
        display: block;
        font-size: .72rem;
        opacity: .85;
        font-weight: 500;
    }

    .sp-compare-head-plan .plan-price {
        display: block;
        font-weight: 800;
        font-size: 1rem;
        margin-top: 2px;
    }

    .sp-compare-plan-limited  { background: #fff3b0; color: #5c4b00; }
    .sp-compare-plan-starter  { background: #2f9e44; color: #fff; }
    .sp-compare-plan-premium  { background: #1c5fc9; color: #fff; }
    .sp-compare-plan-elite    { background: #e03131; color: #fff; }

    .sp-compare-category td {
        background: #a9c9ec;
        color: #10263f;
        font-weight: 700;
        text-align: center !important;
        text-transform: uppercase;
        letter-spacing: .03em;
        font-size: .82rem;
        padding: 8px 14px;
    }

    .sp-compare-feature-name {
        text-align: left;
        color: #343a40;
    }

    .sp-compare-feature-name small {
        display: block;
        color: #868e96;
        font-weight: 500;
        font-size: .72rem;
    }

    .sp-compare-row:nth-child(even) td.sp-compare-feature-name {
        background: #f8f9fa;
    }

    .sp-compare-check, .sp-compare-cross {
        text-align: center;
        font-size: 1.05rem;
    }

    .sp-compare-check i { color: #2f9e44; }
    .sp-compare-cross i { color: #ced4da; }

    .sp-compare-footnote {
        font-size: .8rem;
        color: #868e96;
        font-style: italic;
    }

    .btn-action {
        padding: 0.375rem 0.75rem;
        font-size: 0.8rem;
        border-radius: 6px;
    }

    .search-box {
        max-width: 300px;
    }

    .delete-plan-btn {
        margin-left: 0;
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-4 py-4 sp-page-container">

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="fas fa-check-circle me-2 mr-1"></i>{{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2 mr-1"></i>{{ session('error') }}
        </div>
    @endif

    {{-- Page Header --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h4 class="fw-bold mb-1 sp-page-title">Subscription Plans</h4>
                    <p class="text-muted mb-0 sp-page-subtitle">Manage subscription plans for artists</p>
                </div>
                <a href="{{ route('admin.subscription-plans.create') }}" class="btn btn-primary d-none">
                    <i class="fas fa-plus me-2"></i> Add New Plan
                </a>
            </div>
        </div>
    </div>

    {{-- Search & Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            {{-- Search --}}
            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="input-group search-box">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="fas fa-search text-muted"></i>
                        </span>
                        <input type="text" id="searchInput" class="form-control border-start-0" placeholder="Search by plan name...">
                    </div>
                </div>
            </div>

            {{-- Plans Table --}}
            <div class="table-responsive" id="plansTableContainer">
                @include('admin.subscription-plans.partials.plans_ajax_listing', ['plans' => $plans])
            </div>
        </div>
    </div>

    {{-- Feature Comparison Table --}}
    <div class="mt-5 d-none">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <p class="fw-semibold text-muted mb-1 sp-section-label">Full Feature Comparison</p>
                <p class="text-muted mb-3 sp-section-sublabel">Subscription Levels for Professional Tattoo Artists</p>

                <div class="sp-compare-wrap">
                    <table class="sp-compare-table">
                        <thead>
                            <tr>
                                <th class="sp-compare-head-feature">FEATURES PROVIDED</th>
                                @foreach ($plans as $plan)
                                    <th class="sp-compare-head-plan plan-{{ strtolower($plan->name) }}">
                                        <span class="plan-name">{{ $plan->name }}</span>
                                        <span class="plan-cycle">Monthly</span>
                                        <span class="plan-price">${{ number_format($plan->price, 2) }}</span>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($compareData as $category => $rows)
                                <tr class="sp-compare-category">
                                    <td colspan="{{ 1 + $plans->count() }}">{{ $category }}</td>
                                </tr>
                                @foreach($rows as $row)
                                    <tr class="sp-compare-row">
                                        <td class="sp-compare-feature-name">
                                            {{ $row['label'] }}
                                            @if($row['note'])
                                                <small>{{ $row['note'] }}</small>
                                            @endif
                                        </td>
                                        @foreach ($plans as $plan)
                                            <td class="{{ $row['values'][$plan->id] ? 'sp-compare-check' : 'sp-compare-cross' }}">
                                                <i class="fas {{ $row['values'][$plan->id] ? 'fa-check-square' : 'fa-square' }}"></i>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>

                    <p class="sp-compare-footnote mt-3 mb-0">
                        * Elite Plan can ONLY start after your 3rd month.
                    </p>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script>
    let debounceTimer;

    $('#searchInput').on('input', function() {
        clearTimeout(debounceTimer);
        const search = $(this).val();

        debounceTimer = setTimeout(() => {
            loadPlans(search);
        }, 300);
    });

    function loadPlans(search = '') {
        const url = '{{ route('admin.subscription-plans.index') }}' + (search ? '?search=' + encodeURIComponent(search) : '');

        $.ajax({
            url: url,
            method: 'GET',
            data: {
                _ajax: true,
                search: search
            },
            success: function(response) {
                if (response.success) {
                    $('#plansTableContainer').html(response.html);
                }
            },
            error: function(xhr) {
                console.error('Error loading plans:', xhr);
            }
        });
    }

    $(document).on('submit', '.delete-plan-form', function(e) {
        e.preventDefault();

        const form = $(this);
        const planName = form.data('plan-name');

        Swal.fire({
            title: 'Delete Plan?',
            text: `Are you sure you want to delete "${planName}"? This action cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, Delete',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: form.attr('action'),
                    method: 'POST',
                    data: form.serialize(),
                    success: function(response) {
                        if (response.success) {
                            Swal.fire('Deleted!', response.message, 'success');
                            loadPlans($('#searchInput').val());
                        } else {
                            Swal.fire('Error', response.message || 'Failed to delete plan', 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', 'Failed to delete plan', 'error');
                    }
                });
            }
        });
    });
</script>
<script>
    setTimeout(function () {
        document.querySelectorAll('.alert').forEach(function (alert) {
            alert.classList.remove('show');

            setTimeout(function () {
                alert.remove();
            }, 150);
        });
    }, 3000);
</script>
@endsection