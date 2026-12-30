<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dateTime('dibatalkan_pada')->nullable()->after('catatan_admin');
            $table->dateTime('pengembalian_diajukan_pada')->nullable()->after('dibatalkan_pada');
            $table->text('catatan_pengembalian')->nullable()->after('pengembalian_diajukan_pada');
            $table->dateTime('perpanjangan_diajukan_pada')->nullable()->after('catatan_pengembalian');
            $table->dateTime('tanggal_kembali_diminta')->nullable()->after('perpanjangan_diajukan_pada');
            $table->text('alasan_perpanjangan')->nullable()->after('tanggal_kembali_diminta');
            $table->unsignedInteger('denda')->default(0)->after('alasan_perpanjangan');
            $table->dateTime('overdue_reminded_at')->nullable()->after('denda');
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn([
                'dibatalkan_pada',
                'pengembalian_diajukan_pada',
                'catatan_pengembalian',
                'perpanjangan_diajukan_pada',
                'tanggal_kembali_diminta',
                'alasan_perpanjangan',
                'denda',
                'overdue_reminded_at',
            ]);
        });
    }
};
