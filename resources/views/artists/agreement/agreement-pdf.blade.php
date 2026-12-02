<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Image License Agreement</title>
    <style>
        /* ============================================================
           OFFICIAL REPORT STYLE - CLEAN & PROFESSIONAL
           ============================================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            padding: 50px 60px;
            line-height: 1.6;
            color: #1a1a1a;
            background: #ffffff;
        }

        /* ---------- HEADER ---------- */
        .header {
            text-align: center;
            border-bottom: 3px double #1a1a1a;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .header .logo {
            font-size: 26px;
            font-weight: 700;
            letter-spacing: 2px;
            color: #1a1a1a;
            text-transform: uppercase;
        }

        .header .logo span {
            color: #2f7cff;
        }

        .header .subhead {
            font-size: 14px;
            color: #666;
            margin-top: 4px;
            letter-spacing: 1px;
        }

        .header h1 {
            font-size: 28px;
            font-weight: 700;
            margin-top: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header .meta {
            font-size: 13px;
            color: #555;
            margin-top: 8px;
        }

        .header .meta span {
            margin: 0 12px;
        }

        /* ---------- CONTENT ---------- */
        .content {
            margin-bottom: 30px;
        }

        .content h3 {
            font-size: 16px;
            font-weight: 700;
            margin-top: 22px;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #1a1a1a;
        }

        .content p {
            font-size: 14px;
            margin-bottom: 10px;
            text-align: justify;
        }

        .content ul {
            padding-left: 30px;
            margin-bottom: 12px;
        }

        .content ul li {
            font-size: 14px;
            margin-bottom: 4px;
            text-align: justify;
        }

            /* ============================================================
            SIGNATURE BOX , NO BACKGROUND
            ============================================================ */
            .signature-box {
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #ccc;
            }

            .signature-box .title {
                font-size: 14px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                margin-bottom: 10px;
                color: #1a1a1a;
            }

            .signature-box .row {
                display: flex;
                justify-content: space-between;
                padding: 3px 0;
                border-bottom: none;
            }

            .signature-box .label {
                font-weight: 600;
                color: #333;
                font-size: 13px;
                min-width: 120px;
            }

            .signature-box .value {
                color: #1a1a1a;
                font-size: 13px;
            }

            /* 🔥 Signature Image - Right Side, Chhota */
            .signature-image-wrapper {
                margin-top: 10px;
                text-align: right;  /* Right side */
                padding: 5px 0;
                border: none;
                background: transparent;  /* Background hatao */
            }

            .signature-image-wrapper .sig-label {
                font-weight: 600;
                font-size: 12px;
                color: #555;
                display: block;
                margin-bottom: 4px;
                text-transform: uppercase;
                letter-spacing: 0.3px;
            }

            .signature-image-wrapper img {
                max-width: 150px;
                max-height: 60px;

            }

            .signature-image-wrapper .no-sig {
                color: #999;
                font-style: italic;
                font-size: 12px;
            }

        /* ---------- FOOTER ---------- */
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #1a1a1a;
            text-align: center;
            font-size: 12px;
            color: #888;
        }

        .footer p {
            margin: 3px 0;
        }

        .footer .legal {
            font-size: 11px;
            color: #aaa;
            margin-top: 5px;
        }

        /* ---------- WATERMARK / STAMP ---------- */
        .verified-stamp {
            display: inline-block;
            border: 3px solid #28a745;
            color: #28a745;
            padding: 4px 16px;
            font-size: 16px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            border-radius: 4px;
            margin-top: 10px;
        }

        /* ---------- PRINT OPTIMIZATION ---------- */
        @media print {
            body {
                padding: 30px 40px;
            }
            .signature-box .signature-image-wrapper img {
                max-width: 250px;
            }
        }

        @media (max-width: 600px) {
            body {
                padding: 20px;
            }
            .signature-box .row {
                flex-direction: column;
                padding: 8px 0;
            }
            .signature-box .label {
                min-width: unset;
            }
        }
    </style>
</head>
<body>

    <!-- ========================================================== -->
    <!-- HEADER - Official Report Style -->
    <!-- ========================================================== -->
    <div class="header">
        <div class="logo">Tattoo<span>Me</span></div>
        <div class="subhead">Artist Content License Agreement</div>
        <h1>Image License Agreement</h1>
        <div class="meta">
            <span>Signed Date: <strong>{{ $agreement->signed_at ? \Carbon\Carbon::parse($agreement->signed_at)->format('F d, Y') : 'N/A' }}</strong></span>
            |
            <span>Time: <strong>{{ $agreement->signed_at ? \Carbon\Carbon::parse($agreement->signed_at)->format('h:i A') : 'N/A' }}</strong></span>
        </div>
    </div>

    <!-- ========================================================== -->
    <!-- CONTENT -->
    <!-- ========================================================== -->
    <div class="content">
        <p>This Image License Agreement (&ldquo;Agreement&rdquo;) is between you (&ldquo;Artist&rdquo;) and TattooMe.</p>

        <h3>1. Grant of License</h3>
        <p>The Artist gives permission for TattooMe to upload images from Instagram or other social media platforms in order to showcase your work on our website and mobile application. By uploading or submitting photographs or still images of tattoos through TattooMe, you grant TattooMe a <strong>perpetual, worldwide, non-exclusive, royalty-free</strong> license to use, display, store, reproduce, adapt, publish, and distribute such images (&ldquo;Images&rdquo;).</p>

        <h3>2. Scope of Use</h3>
        <p>TattooMe may use the Images for the following purposes:</p>
        <ul>
            <li>Displaying tattoo artwork within the TattooMe platform</li>
            <li>Maintaining an internal image database of tattoo work</li>
            <li>Marketing and promotional materials related to TattooMe</li>
            <li>Advertising, social media, emails, and similar promotional channels</li>
            <li>Internal business, training, and platform improvement purposes</li>
        </ul>

        <h3>3. Ownership</h3>
        <p>You retain <strong>full ownership</strong> of your Images. This Agreement does not transfer ownership of your work to TattooMe.</p>

        <h3>4. Client Likeness and Consent</h3>
        <p>You represent that you have obtained permission from any identifiable individual appearing in the Images, including clients whose tattoos or body parts are shown, to allow TattooMe to use the Images as described in this Agreement.</p>

        <h3>5. Representations and Warranties</h3>
        <p>You represent and warrant that:</p>
        <ul>
            <li>You own the Images or have the legal right to license them</li>
            <li>The Images do not infringe intellectual property, privacy, or publicity rights</li>
            <li>The Images comply with applicable laws and regulations</li>
            <li>The Images are not defamatory, obscene, or unlawful</li>
        </ul>

        <h3>6. Indemnification</h3>
        <p>You agree to indemnify and hold harmless TattooMe from claims, damages, or liabilities arising from a breach of this Agreement or the rights you grant under it.</p>

        <h3>7. Electronic Agreement</h3>
        <p>This Agreement is entered into electronically. Your electronic signature indicates your intent to be bound by its terms.</p>

        <h3>8. Acceptance</h3>
        <p>By signing below, you acknowledge that you have read, understand, and agree to this Image License Agreement.</p>
    </div>

    <!-- ========================================================== -->
    <!-- SIGNATURE BOX - Official Format -->
    <!-- ========================================================== -->
   <div class="signature-box">
    <div class="title"> Artist Details &amp; Signature</div>

    @php
        $originalArtist = \App\Models\User::find($agreement->artist_id);
        $nameChanged = ($originalArtist && $originalArtist->name != $agreement->artist_name);
        $emailChanged = ($originalArtist && $originalArtist->email != $agreement->artist_email);
    @endphp

    <div class="row">
        <span class="label">Artist</span>
        <span class="value">{{ $agreement->artist_name }}</span>
    </div>

    @if($nameChanged)
        <div class="row" style="color: #666; font-size: 13px;">
            <span class="label">Registered Artist</span>
            <span class="value">{{ $originalArtist->name ?? 'N/A' }}</span>
        </div>
    @endif

    <div class="row">
        <span class="label">Email</span>
        <span class="value">{{ $agreement->artist_email ?? 'N/A' }}</span>
    </div>

    @if($emailChanged)
        <div class="row" style="color: #666; font-size: 13px;">
            <span class="label">Registered Email</span>
            <span class="value">{{ $originalArtist->email ?? 'N/A' }}</span>
        </div>
    @endif

    <div class="row">
        <span class="label">Signed Date</span>
        <span class="value">{{ $agreement->signed_at ? \Carbon\Carbon::parse($agreement->signed_at)->format('F d, Y h:i A') : 'N/A' }}</span>
    </div>

    {{-- Signature Right Side --}}
        <div class="signature-image-wrapper">
            <span class="sig-label">Signature</span>
            @if($agreement->signature_image)
                @php
                    $signaturePath = public_path('storage/' . $agreement->signature_image);
                @endphp
                @if(file_exists($signaturePath))
                    <img src="{{ $signaturePath }}" alt="Signature">
                @else
                    <span class="no-sig"> Signature file not found</span>
                @endif
            @else
                <span class="no-sig">No signature available</span>
            @endif
        </div>
    </div>

    <!-- ========================================================== -->
    <!-- FOOTER -->
    <!-- ========================================================== -->
    <div class="footer">
        <p>This is a legally binding document. Please retain a copy for your records.</p>
        <p>TattooMe &bull; All rights reserved &bull; Electronic signature is legally binding</p>
        <div class="legal">
            <p>Generated on: {{ now('America/Los_Angeles')->format('F d, Y h:i A') }}</p>
        </div>
    </div>

</body>
</html>