<?php

// Blade route name => SPA path under the panel root (see App\Spa\SpaNav::ported).
// The sidebar has no calendar item (the Blade calendar sits on the artist dashboard).
return [
    'admin.getAppointment' => 'appointments',
];
