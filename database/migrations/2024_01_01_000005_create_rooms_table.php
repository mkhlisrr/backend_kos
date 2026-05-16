<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kos_id')->constrained('kos')->onDelete('cascade');
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('type', ['standar', 'deluxe', 'vip']);
            $table->text('description')->nullable();
            $table->decimal('size_sqm', 5, 2)->nullable();
            $table->tinyInteger('capacity')->default(1);
            $table->bigInteger('price_per_month');
            $table->bigInteger('deposit')->default(0);
            $table->tinyInteger('min_stay_months')->default(1);
            $table->tinyInteger('stock')->default(1);
            $table->string('thumbnail')->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index(['kos_id', 'type', 'is_available', 'price_per_month']);
        });

        Schema::create('room_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->onDelete('cascade');
            $table->string('image_path');
            $table->timestamps();
        });

        Schema::create('room_facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->onDelete('cascade');
            $table->string('facility_name');
            $table->string('icon')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_facilities');
        Schema::dropIfExists('room_images');
        Schema::dropIfExists('rooms');
    }
};
