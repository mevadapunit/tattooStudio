<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

class AnalyzeApp extends Command
{
    // Command signature
    protected $signature = 'app:analyze';

    // Command description
    protected $description = 'Generate a full analysis report of the Laravel app';

    public function handle()
    {
        $this->info("Starting Laravel app analysis...");

        // --- Controllers ---
        $controllers = glob(app_path('Http/Controllers/*.php'));

        // --- Models ---
        $models = glob(app_path('Models/*.php'));

        // --- Middleware ---
        $middleware = glob(app_path('Http/Middleware/*.php'));

        // --- Views ---
        $views = glob(resource_path('views/**/*.blade.php'));

        // --- Routes ---
        $routes = [];
        foreach (Route::getRoutes() as $route) {
            $routes[] = [
                'uri' => $route->uri(),
                'method' => implode(',', $route->methods()),
                'action' => $route->getActionName(),
                'middleware' => implode(',', $route->middleware()),
            ];
        }

        // --- Packages ---
        $packages = [];
        exec('composer show -i', $output);
        $packages = $output;

        // --- Service Providers ---
        $serviceProviders = config('app.providers');

        // --- Combine everything ---
        $report = [
            'controllers' => $controllers,
            'models' => $models,
            'middleware' => $middleware,
            'views' => $views,
            'routes' => $routes,
            'packages' => $packages,
            'service_providers' => $serviceProviders,
        ];

        // --- Save report ---
        $file = storage_path('app/laravel_analysis_report.json');
        file_put_contents($file, json_encode($report, JSON_PRETTY_PRINT));

        $this->info("Analysis complete. Report saved to: $file");
    }
}
