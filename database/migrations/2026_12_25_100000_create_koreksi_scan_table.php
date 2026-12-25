<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Koreksi dengan Scan (Asatid > Penilaian > Ujian Akhir > Ujian Manual > Koreksi dengan Scan).
 * Satu baris = lembar jawaban kertas satu santri untuk satu soal: fotonya, jawaban yang ditulis ulang, dan nilai tiap jawaban.
 * Soal & kuncinya memakai ujian_hp (salinan soal yang disetujui), sama dengan ujian lewat HP. Siswa tidak melihat apa pun.
 * Setelah dikirim, nilainya masuk ke nilai_ujian (sumber "scan").
 * Data milik sesi (angkatan), jadi ikut dijalankan di database tiap sesi (php artisan sesi:migrate).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('koreksi_scan')) {
            return;
        }

        Schema::create('koreksi_scan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_hp_id')->constrained('ujian_hp')->cascadeOnDelete();
            $table->foreignId('pendaftaran_siswa_id')->constrained('pendaftaran_siswas')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete(); // halaqoh saat difoto
            $table->date('tanggal');                          // tanggal ujian yang dipilih ustadz
            $table->json('foto')->nullable();                 // [nama file di storage/app/private, ...] urut difoto
            $table->json('jawaban')->nullable();              // ["...", ...] urut nomor soal, "" = belum ditulis
            $table->json('nilai')->nullable();                // [{nilai, cara: setuju|sendiri} | null, ...] urut nomor soal
            $table->foreignId('dikoreksi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dikoreksi_at')->nullable();    // terisi = semua soal sudah dinilai
            $table->timestamp('dikirim_at')->nullable();      // terisi = nilainya sudah dikirim ke admin
            $table->timestamps();
            $table->unique(['ujian_hp_id', 'pendaftaran_siswa_id'], 'koreksi_scan_satu_per_siswa');
            $table->index(['pendaftaran_siswa_id', 'dikirim_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('koreksi_scan');
    }
};
