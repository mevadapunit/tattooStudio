<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Convention Submission</title>
    <style>
        /* ── Reset & base ── */
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            line-height: 1.6;
            color: #1e1e1e;
            margin: 0;
            padding: 32px 16px;
            background-color: #f3f0ea;
            -webkit-font-smoothing: antialiased;
        }

        .container {
            max-width: 640px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
        }

        /* ── Header ── */
        .header {
            background: #1a1a1a;
            padding: 32px 36px 26px;
            border-bottom: 2px solid #000000;
            text-align: center;
        }

        .header .eyebrow {
            margin: 0 0 4px;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: #a89f91;
        }

        .header h1 {
            margin: 0;
            font-family: Georgia, 'Times New Roman', Times, serif;
            font-weight: 700;
            font-size: 26px;
            color: #ffffff;
            letter-spacing: 0.3px;
        }

        /* ── Content ── */
        .content {
            padding: 20px 36px 8px;
        }

        .section {
            padding: 22px 0;
            border-bottom: 1px solid #ece6dc;
        }
        .section:last-child {
            border-bottom: none;
            padding-bottom: 10px;
        }

        .section h2 {
            margin: 0 0 14px;
            font-family: Georgia, 'Times New Roman', Times, serif;
            font-size: 16px;
            font-weight: 700;
            color: #b22222;
            letter-spacing: 0.2px;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.8px;
        }

        .section p {
            margin: 0 0 6px;
            font-size: 14.5px;
            color: #2c2c2c;
        }
        .section p:last-child {
            margin-bottom: 0;
        }

        .section p strong {
            color: #1a1a1a;
            font-weight: 600;
            display: inline-block;
            min-width: 130px;
        }

        .section a {
            color: #b22222;
            text-decoration: none;
            border-bottom: 1px solid #e8d0d0;
            transition: border-color 0.2s;
            word-break: break-all;
        }
        .section a:hover {
            border-bottom-color: #b22222;
        }

        /* ── Simple Image ── */
        .image-frame {
            margin-top: 6px;
        }
        .image-frame img {
            display: block;
            max-width: 100%;
            height: auto;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        /* ── Footer ── */
        .footer {
            padding: 18px 36px;
            border-top: 1px solid #ece6dc;
            background: #faf8f5;
            text-align: center;
        }
        .footer p {
            margin: 0;
            font-size: 12px;
            color: #9a9387;
        }
        .footer .brand {
            font-weight: 600;
            color: #b22222;
        }

        /* ── Responsive ── */
        @media (max-width: 480px) {
            body { padding: 16px 8px; }
            .header { padding: 24px 20px 20px; }
            .header h1 { font-size: 20px; }
            .content { padding: 12px 20px 4px; }
            .section { padding: 16px 0; }
            .section p strong { min-width: 100px; }
            .footer { padding: 14px 20px; }
        }
    </style>
</head>
<body>

    <div class="container">

        <!-- HEADER -->
        <div class="header">
            <p class="eyebrow">TattooMe · Event Intake</p>
            <h1>New Convention Submission</h1>
        </div>

        <!-- CONTENT -->
        <div class="content">

            <!-- Contact -->
            <div class="section">
                <h2>Contact Information</h2>
                <p><strong>Contact person :</strong> {{ $submission->vContactPerson }}</p>
                <p><strong>Contact email :</strong> {{ $submission->vContactEmail }}</p>
                @if(!empty($submission->vPhoneNumber))
                    <p><strong>Phone number :</strong> {{ $submission->vPhoneNumber }}</p>
                @endif
            </div>

            <!-- Event -->
            <div class="section">
                <h2>Event Details</h2>
                <p><strong>Event name :</strong> {{ $submission->vEventName }}</p>
                @if(!empty($submission->vEventId))
                    <p><strong>Event ID :</strong> {{ $submission->vEventId }}</p>
                @endif
                @if(!empty($submission->vEventLocationName))
                    <p><strong>Event location :</strong> {{ $submission->vEventLocationName }}</p>
                @endif
                @if(!empty($submission->vStreetAddress) || !empty($submission->vCity) || !empty($submission->vState) || !empty($submission->vZip))
                    <p><strong>Address :</strong>
                        {{ $submission->vStreetAddress ?? '' }},
                        {{ $submission->vCity ?? '' }},
                        {{ $submission->vState ?? '' }}
                        {{ $submission->vZip ?? '' }}
                    </p>
                @endif
                <p><strong>Start date :</strong> {{ date('m/d/Y', strtotime($submission->dEventStartDate)) }}</p>
                <p><strong>End date :</strong> {{ date('m/d/Y', strtotime($submission->dEventEndDate)) }}</p>
            </div>

            <!-- Banner -->
            @if(!empty($submission->vEventBanner))
                <div class="section">
                    <h2>Event Banner</h2>
                    <div class="image-frame">
                        <img src="cid:Event Banner" alt="Event Banner">
                    </div>
                </div>
            @endif

            <!-- Description -->
            <div class="section">
                <h2>Description</h2>
                <p>{{ $submission->tEventDescription }}</p>
            </div>

            <!-- Links -->
            @if(!empty($submission->vFacebook) || !empty($submission->vInstagram) || !empty($submission->vWebsite) || !empty($submission->vEmail) || !empty($submission->vTickets))
                <div class="section">
                    <h2>Links</h2>
                    @if(!empty($submission->vFacebook))
                        <p><strong>Facebook :</strong> <a href="{{ $submission->vFacebook }}" target="_blank">{{ $submission->vFacebook }}</a></p>
                    @endif
                    @if(!empty($submission->vInstagram))
                        <p><strong>Instagram :</strong> <a href="{{ $submission->vInstagram }}" target="_blank">{{ $submission->vInstagram }}</a></p>
                    @endif
                    @if(!empty($submission->vWebsite))
                        <p><strong>Website :</strong> <a href="{{ $submission->vWebsite }}" target="_blank">{{ $submission->vWebsite }}</a></p>
                    @endif
                    @if(!empty($submission->vEmail))
                        <p><strong>Email :</strong> <a href="mailto:{{ $submission->vEmail }}">{{ $submission->vEmail }}</a></p>
                    @endif
                    @if(!empty($submission->vTickets))
                        <p><strong>Tickets :</strong> <a href="{{ $submission->vTickets }}" target="_blank">{{ $submission->vTickets }}</a></p>
                    @endif
                </div>
            @endif

            <!-- Booth -->
            @if(!empty($submission->tBoothInformation))
                <div class="section">
                    <h2>Booth Information</h2>
                    <p>{{ $submission->tBoothInformation }}</p>
                </div>
            @endif

            <!-- Stats -->
            @if(!empty($submission->iNumberOfTattooArtists) || !empty($submission->iNumberOfVendors))
                <div class="section">
                    <h2>Event Stats</h2>
                    @if(!empty($submission->iNumberOfTattooArtists))
                        <p><strong>Tattoo artists :</strong> {{ $submission->iNumberOfTattooArtists }}</p>
                    @endif
                    @if(!empty($submission->iNumberOfVendors))
                        <p><strong>Vendors :</strong> {{ $submission->iNumberOfVendors }}</p>
                    @endif
                </div>
            @endif

        </div>

        <!-- FOOTER -->
        <div class="footer">
            <p>
                <span class="brand">TattooMe</span> &middot;
                &copy; {{ date('Y') }} All rights reserved.
            </p>
        </div>

    </div>

</body>
</html>