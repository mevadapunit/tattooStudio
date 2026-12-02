<?php

namespace App\ServiceProvider;

use App\core\tutorial\TutorialInterface;
use App\core\tutorial\TutorialRepository;
use Illuminate\Support\ServiceProvider;

class TutorialServiceProvider extends ServiceProvider
{
     /**
     * Register any application services.
     */

    public function register(): void
    {
        $this->app->bind(TutorialInterface::class,TutorialRepository::class
        );
    }


}
