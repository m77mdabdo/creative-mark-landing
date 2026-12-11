<?php

namespace Database\Seeders;

use App\Models\Rep;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Placeholder reps so round-robin works on day one. Rename them from the dashboard → المناديب. */
    public function run(): void
    {
        if (Rep::count() === 0) {
            Rep::create(['name' => 'مندوب 1', 'active' => true]);
            Rep::create(['name' => 'مندوب 2', 'active' => true]);
        }
    }
}
