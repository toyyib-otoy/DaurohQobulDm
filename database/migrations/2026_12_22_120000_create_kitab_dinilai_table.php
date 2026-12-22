<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penilaian > Kelas & Pelajaran > Nilai Harian > Pengaturan: kitab yang harus dinilai asatid, per bulan ajaran & kelas.
 * Kitab yang tidak ada di sini tidak bisa dinilai. Nilai yang sudah masuk (tabel nilai_harian) tidak ikut berubah.
 * Asatid yang bertugas menilai tidak disimpan di sini: selalu dibaca dari Jadwal Mengajar.
 * Data milik sesi (angkatan), jadi ikut dijalankan di database tiap sesi (php artisan sesi:migrate).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kitab_dinilai')) {
            Schema::create('kitab_dinilai', function (Blueprint $table) {
                $table->id();
                $table->foreignId('bulan_ajaran_id')->constrained('bulan_ajaran')->cascadeOnDelete();
                $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
                $table->foreignId('kitab_id')->constrained('kitab')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['bulan_ajaran_id', 'kelas_id', 'kitab_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kitab_dinilai');
    }
};
