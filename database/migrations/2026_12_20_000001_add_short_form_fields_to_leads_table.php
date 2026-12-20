<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The redesigned page asks fewer questions: no company, email or city, and one new question, "ناوي تبدأ إمتى؟".
 * Those three columns become optional (bookings from the earlier form keep their values), and the visitor's
 * choice about showing their first name in the booking notifications is kept with the booking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('company', 100)->nullable()->change();
            $table->string('email', 120)->nullable()->change();
            $table->string('city', 16)->nullable()->change();
            $table->string('start_when', 12)->nullable()->after('activity');
            $table->boolean('show_in_feed')->default(false)->after('start_when');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['start_when', 'show_in_feed']);
        });
    }
};
