<?php

namespace App\Console\Commands;

use App\Models\Portal;
use App\Services\ModuleService;
use Illuminate\Console\Command;

class SyncModules extends Command
{
    protected $signature = 'modules:sync';

    protected $description = 'Write every module.json, with its permissions, to the database for this app\'s portal';

    public function handle(ModuleService $modules): int
    {
        $portal = Portal::current();

        if (! $portal) {
            $this->error('This app\'s portal ('.config('app.portal_slug').') is missing. Add it on the Portals page or run "php artisan db:seed".');

            return self::FAILURE;
        }

        ['added' => $added, 'removed' => $removed] = $modules->sync($portal);

        $added->each(fn (string $name) => $this->line("Added {$name}"));
        $removed->each(fn (string $name) => $this->line("Removed {$name}"));
        $this->info("{$added->count()} permissions added, {$removed->count()} removed.");

        $this->info("{$portal->name}: {$modules->all()->count()} modules synced.");

        return self::SUCCESS;
    }
}
