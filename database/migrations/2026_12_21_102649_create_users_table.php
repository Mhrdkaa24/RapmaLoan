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
        // Tabel "users" sudah dibuat oleh migration 0001_01_01_000000_create_users_table.
        // Migration ini menambahkan kolom khusus aplikasi.
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['developer', 'admin', 'peminjam'])->default('peminjam')->after('email');
            $table->string('no_hp', 20)->nullable()->after('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'no_hp']);
        });
    }
};
