<?php

// Blade route name => SPA path under the panel root (see App\Spa\SpaNav::ported).
// artists.index sits in the admin menu (/admin/artists) and the sales menu (/studio/artists).
return [
    'artists.index' => 'artists',
    'admin.artist.report' => 'artist-report',
    'admin.artist-requests.index' => 'artist-requests',
    'sales.index' => 'sales',
];
