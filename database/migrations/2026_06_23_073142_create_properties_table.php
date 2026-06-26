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
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('city', 100);
            $table->text('address');
            $table->enum('type', ['HOTEL', 'VILLA', 'APARTMENT', 'GUEST_HOUSE']);
            $table->decimal('rating', 2, 1)->default(0.0);
            $table->timestamps();

            $table->index('city');
            $table->index('type');
            $table->index('rating');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
