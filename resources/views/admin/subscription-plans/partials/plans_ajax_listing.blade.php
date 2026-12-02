<style>
    .sp-plan-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 1.5rem;
    }

    .sp-plan-card {
        background: #ffffff;
        border: 1px solid #e9ecef;
        border-radius: 14px;
        overflow: hidden;
        transition: all 0.2s ease;
        display: flex;
        flex-direction: column;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    .sp-plan-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        border-color: #ff7a45;
    }

    .sp-plan-card-top {
        background: linear-gradient(135deg, #fff4ee, #ffe8dc);
        padding: 1.25rem;
        position: relative;
        border-bottom: 1px solid #f0d9cc;
    }

    .sp-plan-badge {
        position: absolute;
        top: 14px;
        right: 14px;
        background: rgba(255, 122, 69, 0.15);
        color: #d9530f;
        border: 1px solid rgba(255, 122, 69, 0.4);
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 4px 10px;
        border-radius: 50px;
        font-weight: 600;
    }

    .sp-plan-price {
        font-size: 2rem;
        font-weight: 800;
        color: #1a1a2e;
        margin: 0.5rem 0 0;
    }

    .sp-plan-price small {
        font-size: 0.9rem;
        font-weight: 500;
        color: #6c757d;
    }

    .sp-plan-card-body {
        padding: 1.25rem;
        flex-grow: 1;
    }

    .sp-plan-name {
        color: #1a1a2e;
        font-size: 1.1rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        text-decoration: none;
        display: block;
    }

    .sp-plan-desc {
        color: #6c757d;
        font-size: 0.85rem;
        line-height: 1.5;
        margin: 0;
    }

    .sp-plan-card-footer {
        padding: 1rem 1.25rem;
        border-top: 1px solid #f0f0f0;
        display: flex;
        gap: 0.5rem;
    }

    .sp-plan-card-footer .btn-action {
        flex: 1;
        border-radius: 8px;
        font-size: 0.8rem;
        padding: 0.5rem;
        font-weight: 500;
        text-align: center;
    }

    .sp-plan-empty {
        text-align: center;
        padding: 4rem 0;
        color: #6c757d;
    }
</style>

<div class="sp-plan-grid">
    @forelse ($plans as $plan)
        <div class="sp-plan-card">
            <div class="sp-plan-card-top">
                <span class="sp-plan-badge">Plan #{{ $plan->id }}</span>
                <p class="sp-plan-price">
                    ${{ number_format($plan->price, 2) }} <small>/month</small>
                </p>
            </div>
            <div class="sp-plan-card-body">
                <span class="sp-plan-name">{{ $plan->name }}</span>
                <p class="sp-plan-desc">{{ $plan->description ?? 'No description' }}</p>
            </div>
            <div class="sp-plan-card-footer">
                <a href="{{ route('admin.subscription-plans.edit', $plan->id) }}" class="btn btn-warning btn-action" title="Edit">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
            </div>
        </div>
    @empty
        <div class="sp-plan-empty" style="grid-column: 1 / -1;">
            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
            No subscription plans found.
        </div>
    @endforelse
</div>

{{-- Pagination --}}
@if ($plans->hasPages())
<div class="d-flex justify-content-center mt-4">
    {!! $plans->links() !!}
</div>
@endif