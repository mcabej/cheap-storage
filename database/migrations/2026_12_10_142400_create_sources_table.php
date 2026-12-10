<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_private_only')->default(false);
            $table->unsignedSmallInteger('retention_hours')->nullable();
            $table->boolean('keeps_price_history')->default(true);
            $table->timestamp('refresh_started_at')->nullable();
            $table->timestamp('last_refreshed_at')->nullable();
            $table->timestamps();
        });

        // docs/sources.md: personal use only, at most 24 hours of retention, and no price history.
        DB::table('sources')->insert([
            'slug' => 'pricepergig',
            'name' => 'pricepergig',
            'is_enabled' => true,
            'is_private_only' => true,
            'retention_hours' => 24,
            'keeps_price_history' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sources');
    }
};
