<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ujian Lisan: siswa yang ikut tiap ujian, diatur admin di Pengaturan Ujian Lisan (per kelas dan / atau per siswa).
 * Kedua kolom kosong = semua siswa ikut, jadi ujian & nilai yang sudah ada tidak berubah.
 * Data milik sesi (angkatan), jadi ikut dijalankan di database tiap sesi (php artisan sesi:migrate).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ujian_lisan') && ! Schema::hasColumn('ujian_lisan', 'kelas_ids')) {
            Schema::table('ujian_lisan', function (Blueprint $table) {
                $table->json('kelas_ids')->nullable()->after('is_active');  // seluruh siswa di kelas ini (siswa baru otomatis ikut)
                $table->json('siswa_ids')->nullable()->after('kelas_ids');  // siswa yang dipilih satu per satu
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ujian_lisan', 'kelas_ids')) {
            Schema::table('ujian_lisan', fn (Blueprint $table) => $table->dropColumn(['kelas_ids', 'siswa_ids']));
        }
    }
};
