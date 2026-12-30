<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan status "dibatalkan" pada kolom status loans.
     * MySQL memakai ALTER ENUM; SQLite membangun ulang tabel karena enum berupa CHECK constraint.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement("ALTER TABLE loans MODIFY status ENUM('pending', 'disetujui', 'selesai', 'ditolak', 'dibatalkan') NOT NULL DEFAULT 'pending'");

            return;
        }

        if ($driver === 'sqlite') {
            Schema::disableForeignKeyConstraints();

            Schema::create('loans_tmp', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->dateTime('tanggal_pinjam');
                $table->dateTime('tanggal_kembali_rencana');
                $table->dateTime('tanggal_kembali_aktual')->nullable();
                $table->enum('status', ['pending', 'disetujui', 'selesai', 'ditolak', 'dibatalkan'])->default('pending');
                $table->text('keperluan');
                $table->text('catatan_admin')->nullable();
                $table->timestamps();
            });

            $columns = 'id, user_id, tanggal_pinjam, tanggal_kembali_rencana, tanggal_kembali_aktual, status, keperluan, catatan_admin, created_at, updated_at';
            DB::statement("INSERT INTO loans_tmp ({$columns}) SELECT {$columns} FROM loans");
            Schema::drop('loans');
            Schema::rename('loans_tmp', 'loans');

            Schema::enableForeignKeyConstraints();
        }
    }

    public function down(): void
    {
        DB::table('loans')->where('status', 'dibatalkan')->update(['status' => 'ditolak']);

        $driver = DB::getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement("ALTER TABLE loans MODIFY status ENUM('pending', 'disetujui', 'selesai', 'ditolak') NOT NULL DEFAULT 'pending'");

            return;
        }

        if ($driver === 'sqlite') {
            Schema::disableForeignKeyConstraints();

            Schema::create('loans_tmp', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->dateTime('tanggal_pinjam');
                $table->dateTime('tanggal_kembali_rencana');
                $table->dateTime('tanggal_kembali_aktual')->nullable();
                $table->enum('status', ['pending', 'disetujui', 'selesai', 'ditolak'])->default('pending');
                $table->text('keperluan');
                $table->text('catatan_admin')->nullable();
                $table->timestamps();
            });

            $columns = 'id, user_id, tanggal_pinjam, tanggal_kembali_rencana, tanggal_kembali_aktual, status, keperluan, catatan_admin, created_at, updated_at';
            DB::statement("INSERT INTO loans_tmp ({$columns}) SELECT {$columns} FROM loans");
            Schema::drop('loans');
            Schema::rename('loans_tmp', 'loans');

            Schema::enableForeignKeyConstraints();
        }
    }
};
