<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kos_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kos_id')->constrained('kos')->onDelete('cascade');
            $table->string('image_path');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('kos_facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kos_id')->constrained('kos')->onDelete('cascade');
            $table->string('facility_name');
            $table->string('icon')->nullable();
            $table->timestamps();
        });

        Schema::create('kos_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kos_id')->constrained('kos')->onDelete('cascade');
            $table->string('rule_text');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kos_rules');
        Schema::dropIfExists('kos_facilities');
        Schema::dropIfExists('kos_images');
    }
};
