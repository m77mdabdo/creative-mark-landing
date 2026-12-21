<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Meta Conversions API: the browser's Meta ids (_fbp / _fbc, so Meta can match the booking to the ad click) and
 * when the booking was confirmed by Meta. New nullable columns only; existing rows are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('fbp', 100)->nullable()->after('click_id');
            $table->string('fbc', 400)->nullable()->after('fbp');
            $table->timestamp('meta_sent_at')->nullable()->after('sheet_synced_at');
            $table->index(['meta_sent_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['meta_sent_at', 'id']);
            $table->dropColumn(['fbp', 'fbc', 'meta_sent_at']);
        });
    }
};
