<?php

namespace Database\Seeders;

use App\Models\Rep;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** The sales team (same names as the Google Sheet "Sales Team" tab). Manage them from the dashboard → المناديب. */
    public function run(): void
    {
        if (Rep::count() === 0) {
            foreach (['mohamed abdo', 'مرام', 'جني', 'هناء'] as $name) {
                Rep::create(['name' => $name, 'active' => true]);
            }
        }
    }
}
