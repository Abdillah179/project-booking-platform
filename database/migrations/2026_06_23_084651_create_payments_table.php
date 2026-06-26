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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->enum('method', ['BANK_TRANSFER', 'CASH', 'CREDIT_CARD', 'E_WALLET'])->default('BANK_TRANSFER');
            $table->enum('status', ['SUCCESS', 'FAILED'])->default('SUCCESS');
            $table->string('reference_number')->nullable();
            $table->timestamp('paid_at');
            $table->timestamps();

            $table->index('booking_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
