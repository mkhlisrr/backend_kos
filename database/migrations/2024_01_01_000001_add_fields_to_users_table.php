<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->enum('occupation', ['mahasiswa', 'karyawan', 'wiraswasta', 'lainnya'])->nullable()->after('phone');
            $table->string('avatar')->nullable()->after('occupation');
            $table->enum('role', ['user', 'admin'])->default('user')->after('avatar');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'occupation', 'avatar', 'role']);
        });
    }
};
