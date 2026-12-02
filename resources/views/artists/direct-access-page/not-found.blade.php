@extends('artists.front-layouts.app')

@section('title', 'TattooMe | Artist Not Found')

@section('custom-css')
<style>
    /* ── main card – exact same style as referral expired ── */
    .not-found-card {
        background: linear-gradient(145deg, #1a1a1a, #101010);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 20px;
        padding: 55px 40px;
        text-align: center;
        color: #fff;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
        max-width: 620px;
        width: 100%;
        margin: 0 auto;
        transition: all 0.2s;
    }

    /* icon wrapper – same as expired page */
    .not-found-icon-wrap {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 90px;
        height: 90px;
        background: rgba(255, 77, 0, 0.10);
        border-radius: 50%;
        margin-bottom: 22px;
    }

    .not-found-icon {
        font-size: 42px;
        color: #ff6a33;
    }

    .not-found-title {
        font-weight: 700;
        font-size: 26px;
        margin-bottom: 14px;
        letter-spacing: -0.3px;
        color: #fff;
    }

    .not-found-subtitle {
        font-size: 15px;
        color: rgba(255, 255, 255, 0.7);
        max-width: 460px;
        margin: 0 auto 26px;
        line-height: 1.7;
    }

    /* same divider as referral page */
    .divider-line {
        width: 60px;
        height: 2px;
        background: rgba(255, 255, 255, 0.15);
        margin: 0 auto 26px;
    }

    .not-found-note {
        font-size: 14px;
        color: rgba(255, 255, 255, 0.55);
        max-width: 420px;
        margin: 0 auto 30px;
        line-height: 1.6;
    }

    /* CTA buttons – exact same as referral page */
    .cta-group {
        display: flex;
        flex-direction: column;
        gap: 14px;
        max-width: 320px;
        margin: 0 auto;
    }

    .btn-primary-cta {
        background: linear-gradient(135deg, #ff7a00, #ff4d00);
        color: #fff;
        padding: 14px 24px;
        border-radius: 50px;
        font-weight: 600;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.25s ease;
        box-shadow: 0 8px 20px rgba(255, 77, 0, 0.3);
        border: none;
        cursor: pointer;
    }

    .btn-primary-cta:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 28px rgba(255, 77, 0, 0.45);
        color: #fff;
    }

    .btn-secondary-cta {
        background: transparent;
        border: 1px solid rgba(255, 255, 255, 0.25);
        color: rgba(255, 255, 255, 0.85);
        padding: 13px 24px;
        border-radius: 50px;
        font-weight: 500;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.25s ease;
    }

    .btn-secondary-cta:hover {
        background: rgba(255, 255, 255, 0.08);
        color: #fff;
        border-color: rgba(255, 255, 255, 0.4);
    }

    /* mobile responsive – same as referral page */
    @media (max-width: 576px) {
        .not-found-card {
            padding: 40px 22px;
        }
    }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <section class="not-found py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <!-- ─── ARTIST NOT FOUND CARD ─── -->
                    <div class="not-found-card">
                        <div class="not-found-icon-wrap">
                            <i class="fas fa-user-slash not-found-icon"></i>
                        </div>

                        <h3 class="not-found-title">{{ $message ?? 'Artist Not Found' }}</h3>

                        <p class="not-found-subtitle">
                            The artist you're looking for might not exist or has been removed.
                        </p>

                        <div class="divider-line"></div>

                        <p class="not-found-note">
                            If you believe this is an error, please contact our support team.
                        </p>

                        <div class="cta-group">
                            <a href="{{ route('public.artists.index') }}" class="btn-primary-cta">
                                <i class="fas fa-users"></i> Browse All Artists
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@section('custom-js')
<script>
    // Any custom JS if needed
</script>
@endsection