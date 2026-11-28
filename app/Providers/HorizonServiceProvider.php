<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        // Horizon dashboard access. In production, protect this properly:
        // allow only admin emails or your own auth logic.
        Horizon::auth(function ($request) {
            return app()->environment('local');
        });
    }
}
