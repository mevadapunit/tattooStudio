@extends('admin.layout.main')

@php
$role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp

@section('title', $role . ' | Subscription Plan Features')

@section('style')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
    .sp-page-container { padding: 0 1.5rem 2rem; }
    .sp-page-title { font-size: 1.5rem; font-weight: 700; color: #1a1a2e; }
    .sp-page-subtitle { font-size: 0.95rem; color: #6c757d; }
    .sp-section-label { font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; color: #6c757d; }

    .sp-compare-wrap { overflow-x: auto; }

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

    .feature-toggle { width: 22px; height: 22px; cursor: pointer; accent-color: #28a745; }
    .feature-toggle:disabled { opacity: 0.5; cursor: not-allowed; }

    .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center; }
    .modal-overlay.show { display: flex; }
    .modal-box { background: #fff; border-radius: 12px; padding: 1.5rem; max-width: 400px; width: 90%; box-shadow: 0 20px 50px rgba(0,0,0,0.2); }
    .modal-box h5 { margin-bottom: 1rem; color: #1a1a2e; }
    .modal-box .btn-group { display: flex; gap: 0.5rem; justify-content: flex-end; margin-top: 1rem; }
    .btn-confirm { background: #28a745; color: #fff; border: none; padding: 0.5rem 1.25rem; border-radius: 6px; }
    .btn-confirm.inactive { background: #dc3545; }
    .btn-cancel { background: #6c757d; color: #fff; border: none; padding: 0.5rem 1.25rem; border-radius: 6px; }

    .btn-action { padding: 0.375rem 0.75rem; font-size: 0.8rem; border-radius: 6px; }
</style>
@endsection

@section('content')
<div class="container-fluid px-4 py-4 sp-page-container">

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

    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h4 class="fw-bold mb-1 sp-page-title">Subscription Plan Features</h4>
                    <p class="text-muted mb-0 sp-page-subtitle">
                        Manage feature matrix for all subscription plans
                    </p>
                </div>

                <a href="{{ route('admin.subscription-plans.features.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i> Add Feature
                </a>
            </div>

            <div class="mt-3">
                <small class="text-muted">
                    <strong>Note:</strong> You can edit the feature name, description, and order using the Edit icon.
                    Use the checkbox to enable or disable a plan feature.
                </small>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body sp-compare-wrap">
            <table class="sp-compare-table">
                <thead>
                    <tr>
                        <th class="sp-compare-head-feature">FEATURES PROVIDED</th>
                        @foreach ($plans as $plan)
                            @php $c = $planColors[$plan->id] ?? ['#6c757d', '#ffffff']; @endphp
                            <th class="sp-compare-head-plan"
                                style="background: {{ $c[0] }}; color: {{ $c[1] }};">
                                <span class="plan-name">{{ $plan->name }}</span>
                                <span class="plan-cycle">Monthly</span>
                                <span class="plan-price">${{ number_format($plan->price, 2) }}</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($matrix as $section => $rows)
                        <tr class="sp-compare-category">
                            <td colspan="{{ 1 + $plans->count() }}">{{ $section }}</td>
                        </tr>
                        @foreach ($rows as $row)
                            <tr class="sp-compare-row" data-feature-id="{{ $row['feature']->id }}">
                                <td class="sp-compare-feature-name d-flex align-items-center justify-content-between">
                                    <div>
                                        {{ $row['feature']->name }}
                                        @if($row['feature']->note)
                                            <small>{{ $row['feature']->note }}</small>
                                        @endif
                                    </div>
                                    <a href="{{ route('admin.subscription-plans.features.edit', $row['feature']->id) }}" class="btn btn-sm btn ms-2" title="Edit Feature">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </td>
                                @foreach ($plans as $plan)
                                    <td class="{{ $row['values'][$plan->id] ? 'sp-compare-check' : 'sp-compare-cross' }} checkbox-cell">
                                        <i class="fas {{ $row['values'][$plan->id] ? 'fa-check-square' : 'fa-square' }}"></i>
                                        <input type="checkbox"
                                               class="feature-toggle d-none"
                                               data-plan-id="{{ $plan->id }}"
                                               data-feature-id="{{ $row['feature']->id }}"
                                               {{ $row['values'][$plan->id] ? 'checked' : '' }}>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Confirmation Modal --}}
    <div class="modal-overlay" id="confirmModal">
        <div class="modal-box">
            <h5 id="modalTitle"></h5>
            <p id="modalMessage" class="text-muted mb-0"></p>
            <div class="btn-group">
                <button type="button" class="btn-cancel" id="modalCancel">Cancel</button>
                <button type="button" class="btn-confirm" id="modalConfirm">Confirm</button>
            </div>
        </div>
    </div>

</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script>
    let pendingToggle = null;

    $('.sp-compare-row td.checkbox-cell').on('click', function(e) {
        if ($(e.target).is('.feature-toggle')) return;

        const checkbox = $(this).find('.feature-toggle');
        const isChecked = checkbox.is(':checked');
        const planId = checkbox.data('plan-id');
        const featureId = checkbox.data('feature-id');

        pendingToggle = { checkbox, planId, featureId, isChecked: !isChecked };

        const planName = $('th.sp-compare-head-plan[data-plan-id="' + planId + '"] .plan-name').text();
        const featureName = $(this).closest('tr').find('.sp-compare-feature-name').text().trim();

        $('#modalTitle').text(!isChecked ? 'Enable Feature?' : 'Disable Feature?');
        $('#modalMessage').html(`Are you sure you want to <strong>${!isChecked ? 'enable' : 'disable'}</strong> "${featureName}" for <strong>${planName}</strong> plan?`);

        $('#modalConfirm')
            .toggleClass('inactive', isChecked)
            .text(!isChecked ? 'Yes, Enable' : 'Yes, Disable');

        $('#confirmModal').addClass('show');
    });

    $('#modalCancel, #confirmModal').on('click', function(e) {
        if (e.target === this || e.target.id === 'modalCancel') {
            $('#confirmModal').removeClass('show');
            if (pendingToggle) {
                pendingToggle = null;
            }
        }
    });

    $('#modalConfirm').on('click', function() {
        if (!pendingToggle) return;

        const { checkbox, planId, featureId, isChecked } = pendingToggle;
        const btn = $(this);
        const originalText = btn.text();
        const td = checkbox.closest('td');
        const icon = td.find('i.fas');

        btn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: '{{ route('admin.subscription-plans.features.toggle') }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                subscription_plan_id: planId,
                subscription_plan_feature_id: featureId,
                is_enabled: isChecked
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: response.message,
                        showConfirmButton: false,
                        timer: 1500
                    });

                    checkbox.prop('checked', isChecked);
                    td.toggleClass('sp-compare-check sp-compare-cross', true);
                    td.removeClass(isChecked ? 'sp-compare-cross' : 'sp-compare-check');
                    td.addClass(isChecked ? 'sp-compare-check' : 'sp-compare-cross');
                    icon.toggleClass('fa-check-square fa-square', true);
                    icon.removeClass(isChecked ? 'fa-square' : 'fa-check-square');
                    icon.addClass(isChecked ? 'fa-check-square' : 'fa-square');
                } else {
                    Swal.fire('Error', response.message || 'Failed to update', 'error');
                }
                closeModal();
            },
            error: function(xhr) {
                Swal.fire('Error', 'Failed to update feature', 'error');
                closeModal();
            }
        });

        function closeModal() {
            $('#confirmModal').removeClass('show');
            btn.prop('disabled', false).text(originalText);
            pendingToggle = null;
        }
    });

    // Prevent modal close when clicking inside modal-box
    $('#confirmModal .modal-box').on('click', function(e) {
        e.stopPropagation();
    });
</script>
<script>
    setTimeout(function () {
        $('.alert').alert('close');
    }, 3000);
</script>
@endsection