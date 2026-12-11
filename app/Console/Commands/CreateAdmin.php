<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'landing:admin {--email=} {--password= : leave empty to generate a strong one}';

    protected $description = 'Create or reset the dashboard admin account';

    public function handle(): int
    {
        $email = strtolower($this->option('email') ?: config('landing.admin.email'));
        $password = $this->option('password') ?: Str::password(16, symbols: false);
        if (strlen($password) < 10) {
            $this->error('Password must be at least 10 characters.');

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $user->name ?: config('landing.admin.name');
        $user->password = Hash::make($password);
        $user->is_admin = true;
        $user->save();

        $this->info("Admin ready: {$email}");
        if (! $this->option('password')) {
            $this->line("Generated password (shown once): {$password}");
        }

        return self::SUCCESS;
    }
}
