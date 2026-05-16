<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 20)->unique();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('room_id')->constrained('rooms')->onDelete('cascade');
            $table->foreignId('kos_id')->constrained('kos')->onDelete('cascade');
            $table->date('start_date');
            $table->date('end_date');
            $table->tinyInteger('duration_months');
            $table->bigInteger('price_per_month');
            $table->bigInteger('total_price');
            $table->enum('status', [
                'waiting_payment',
                'payment_uploaded',
                'payment_rejected',
                'active',
                'completed',
                'cancelled',
            ])->default('waiting_payment');
            $table->text('notes')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'kos_id', 'room_id', 'status', 'start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
