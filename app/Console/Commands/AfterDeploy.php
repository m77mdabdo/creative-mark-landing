<?php

namespace App\Console\Commands;

use Dotenv\Dotenv;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Runs from the server cron every minute (no SSH needed on shared hosting):
 *   php artisan landing:after-deploy; php artisan schedule:run
 *
 * 1. First run: creates .env from .env.production.example and an app key (made on the server).
 * 2. Waits quietly until the database settings in .env work.
 * 3. When a new build arrives (BUILD changes) or .env is edited: migrations, seed (only fills an empty team), fresh caches.
 * 4. If ADMIN_PASSWORD is filled in .env: creates/updates the dashboard account, then erases the value.
 */
class AfterDeploy extends Command
{
    protected $signature = 'landing:after-deploy';

    protected $description = 'Finish a deploy on the server: env, key, migrations, caches, first admin';

    public function handle(): int
    {
        // one run at a time, without touching cache or database (they may not be set up yet)
        $lock = fopen(storage_path('framework/after-deploy.lock'), 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            return self::SUCCESS;
        }

        $envPath = base_path('.env');
        if (! file_exists($envPath)) {
            copy(base_path('.env.production.example'), $envPath);
            @chmod($envPath, 0600);
            $this->info('.env created from .env.production.example');
        }

        $env = Dotenv::parse((string) file_get_contents($envPath));
        if (empty($env['APP_KEY'])) {
            Artisan::call('key:generate', ['--force' => true]);
            $this->info('App key generated on the server.');

            return self::SUCCESS;   // next run starts with the key loaded
        }

        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $this->warn('Waiting for working database settings in .env.');

            return self::SUCCESS;
        }

        // A new build or an edited .env both need fresh caches (config is cached in production).
        $build = trim((string) @file_get_contents(base_path('BUILD'))) ?: 'local';
        $state = $build.'|'.md5_file($envPath);
        $marker = storage_path('app/deployed-build');
        if (trim((string) @file_get_contents($marker)) !== $state) {
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--force' => true]);
            Artisan::call('optimize:clear');
            Artisan::call('config:cache');
            Artisan::call('route:cache');
            Artisan::call('view:cache');
            Cache::increment('page-version');   // landing pages re-render with the new code
            file_put_contents($marker, $state);
            $this->info("Build {$build} is live.");
        }

        $password = (string) ($env['ADMIN_PASSWORD'] ?? '');
        if ($password !== '') {
            $code = Artisan::call('landing:admin', ['--email' => $env['ADMIN_EMAIL'] ?? null, '--password' => $password]);
            if ($code === self::SUCCESS) {
                $this->eraseAdminPassword($envPath);
                $this->info('Dashboard account ready; ADMIN_PASSWORD erased from .env.');
            } else {
                $this->error('ADMIN_PASSWORD must be at least 10 characters.');
            }
        }

        return self::SUCCESS;
    }

    private function eraseAdminPassword(string $envPath): void
    {
        $text = (string) file_get_contents($envPath);
        file_put_contents($envPath, preg_replace('/^ADMIN_PASSWORD=.*$/m', 'ADMIN_PASSWORD=""', $text));
    }
}
