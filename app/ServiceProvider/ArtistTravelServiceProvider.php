<?php

namespace App\ServiceProvider;

use App\core\travel\TravelInterface;
use App\core\travel\TravelRepository;
use Illuminate\Support\ServiceProvider;

class ArtistTravelServiceProvider extends ServiceProvider
{
     /**
     * Register any application services.
     */

    public function register(): void
    {
        $this->app->bind(TravelInterface::class,TravelRepository::class
        );
    }


}
