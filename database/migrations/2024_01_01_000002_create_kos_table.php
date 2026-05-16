<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kos', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->enum('type', ['putra', 'putri', 'campur']);
            $table->text('address');
            $table->string('rt_rw')->nullable();
            $table->string('village')->nullable();
            $table->string('district');
            $table->string('city');
            $table->string('province');
            $table->string('postal_code')->nullable();
            $table->string('maps_url')->nullable();
            $table->string('thumbnail')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['city', 'type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kos');
    }
};
