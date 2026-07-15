<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->ensureMongoIndexes();
    }

    private function ensureMongoIndexes(): void
    {
        if (config('database.default') !== 'mongodb') {
            return;
        }

        try {
            Schema::connection('mongodb')->table('user_profiles', function ($collection) {
                $collection->unique('email');
                $collection->index('age');
            });

            Schema::connection('mongodb')->table('auth_users', function ($collection) {
                $collection->unique('email');
            });
        } catch (\Throwable) {
            // Indexes will be created once MongoDB is available.
        }
    }
}
