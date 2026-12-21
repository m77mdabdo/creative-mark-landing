<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes only, no data change. The numbers page groups bookings of the last 30 days by source and campaign
 * (read straight from the index), and the leads list can be filtered by "ناوي تبدأ إمتى؟" and stay newest-first.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->index(['created_at', 'is_duplicate', 'source', 'status'], 'leads_created_source_dup_index');   // covers the per-source numbers
            $table->index(['start_when', 'id'], 'leads_start_when_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex('leads_created_source_dup_index');
            $table->dropIndex('leads_start_when_id_index');
        });
    }
};
