<?php

namespace App\ServiceProvider;

use App\core\appointment\AppointmentInterface;
use App\core\appointment\AppointmentRepository;
use Illuminate\Support\ServiceProvider;

class AppointmentServiceProvider extends ServiceProvider
{
     /**
     * Register any application services.
     */

    public function register(): void
    {
        $this->app->bind(AppointmentInterface::class,AppointmentRepository::class
        );
    }


}
