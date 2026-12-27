<?php

namespace App\Providers;

use App\Services\ModuleService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One per request, so the module.json files are read once.
        $this->app->scoped(ModuleService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // migrate:fresh or db:wipe on the live site would delete the data of every portal.
        DB::prohibitDestructiveCommands($this->app->isProduction());
        // A list that asks the database again for each row fails here, before it is slow on the live site.
        Model::preventLazyLoading(! $this->app->isProduction());

        // The React forms show the same rules: resources/js/utils/passwordRules.js.
        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers()->symbols());
    }
}
