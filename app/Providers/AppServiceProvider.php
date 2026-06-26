<?php

namespace App\Providers;

use App\Contracts\Ecoflow\EcoflowMqttClient;
use App\Services\Ecoflow\Mqtt\EcoflowMqttClient as EcoflowMqttClientImplementation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(EcoflowMqttClient::class, EcoflowMqttClientImplementation::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Http::macro('ecoflow', function () {
            return Http::baseUrl(config('services.ecoflow.host'))
                ->timeout(config('services.ecoflow.timeout'))
                ->connectTimeout(config('services.ecoflow.connect_timeout'))
                ->acceptJson();
        });

        Http::macro('ecoflowApp', function () {
            return Http::baseUrl(config('services.ecoflow_app.api_host'))
                ->timeout(config('services.ecoflow_app.timeout'))
                ->acceptJson();
        });
    }
}
