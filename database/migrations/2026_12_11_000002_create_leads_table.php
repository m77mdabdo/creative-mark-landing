<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique();
            $table->uuid('client_id')->nullable()->unique();

            $table->string('name', 80);
            $table->string('company', 100);
            $table->string('email', 120);
            $table->string('phone', 16);
            $table->string('has_company', 3);
            $table->string('has_subsidiary', 3);
            $table->string('city', 16);
            $table->string('activity', 16);

            $table->string('lang', 2)->default('ar');
            $table->string('source', 10)->default('direct');
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 150)->nullable();
            $table->string('utm_content', 150)->nullable();
            $table->string('utm_term', 150)->nullable();
            $table->string('click_id', 300)->nullable();
            $table->string('page_url', 500)->nullable();
            $table->string('referrer', 500)->nullable();
            $table->string('device', 8)->default('desktop');
            $table->string('user_agent', 300)->nullable();
            $table->string('ip', 45)->nullable();

            $table->boolean('is_duplicate')->default(false);
            $table->foreignId('rep_id')->nullable()->constrained('reps')->nullOnDelete();
            $table->string('status', 12)->default('new');
            $table->text('notes')->nullable();
            $table->timestamp('sheet_synced_at')->nullable();
            $table->timestamps();

            $table->index(['phone', 'created_at']);
            $table->index(['status', 'id']);
            $table->index(['source', 'id']);
            $table->index('created_at');
            $table->index(['sheet_synced_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
