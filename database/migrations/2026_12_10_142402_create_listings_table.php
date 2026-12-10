<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained()->cascadeOnDelete();
            $table->foreignId('market_id')->constrained();
            $table->string('external_id');
            $table->string('shop');
            $table->string('title', 1000);
            $table->string('brand')->nullable();
            $table->string('technology', 16);
            $table->string('condition', 16);
            $table->unsignedInteger('capacity_gb');
            $table->unsignedInteger('price');
            $table->unsignedInteger('price_per_tb');
            $table->text('url');
            $table->json('raw');
            $table->timestamp('last_seen_at')->index();
            $table->timestamps();

            $table->unique(['source_id', 'external_id']);
            $table->index(['price_per_tb', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
