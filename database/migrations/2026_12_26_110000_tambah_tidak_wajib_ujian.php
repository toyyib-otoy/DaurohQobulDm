<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penilaian > Kelas & Pelajaran > Ujian: tombol X di samping nama ustadz "Belum mengumpulkan".
 * tidak_wajib = {kunci kelompok kitab: [id akun ustadz]} yang dibebaskan admin. Kosong = semua ustadz di jadwal wajib.
 * Data milik sesi (angkatan), jadi ikut dijalankan di database tiap sesi (php artisan sesi:migrate).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ujian', 'tidak_wajib')) {
            Schema::table('ujian', fn (Blueprint $table) => $table->json('tidak_wajib')->nullable()->after('is_active'));
        }
    }

    public function down(): void
    {
        Schema::table('ujian', fn (Blueprint $table) => $table->dropColumn('tidak_wajib'));
    }
};
