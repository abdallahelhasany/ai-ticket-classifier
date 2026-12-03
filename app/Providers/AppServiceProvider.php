<?php

namespace App\Providers;

use App\Classification\Classifier;
use App\Classification\HttpClassifier;
use App\Classification\LocalClassifier;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Classifier::class, fn ($app) => match (config('classifier.driver')) {
            'local' => $app->make(LocalClassifier::class),
            'http' => $app->make(HttpClassifier::class),
            default => throw new \InvalidArgumentException('CLASSIFIER_DRIVER must be "local" or "http".'),
        });
    }

    public function boot(): void
    {
        //
    }
}
