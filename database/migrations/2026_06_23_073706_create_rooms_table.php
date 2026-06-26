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
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedTinyInteger('capacity');
            $table->decimal('price_per_night', 12, 2);
            $table->unsignedSmallInteger('total_unit')->default(0);
            $table->unsignedSmallInteger('available_unit')->default(0);
            $table->timestamps();

            $table->index('property_id');
            $table->index('price_per_night');
            $table->index('capacity');
            $table->index('available_unit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
