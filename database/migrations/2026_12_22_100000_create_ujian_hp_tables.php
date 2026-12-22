<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ujian lewat HP (Admin > Penilaian > Kelas & Pelajaran > Ujian, Siswa > Soal Ujian, Asatid > Penilaian > Tugas Mengoreksi Soal).
 * - ujian_hp         : soal yang dikirim admin ke siswa. "butir" = salinan soal + kunci saat dikirim,
 *                      jadi soal yang diubah / dihapus sesudahnya tidak merusak ujian yang sedang berjalan.
 * - ujian_hp_peserta : satu siswa di satu ujian: status, jumlah keluar halaman, jawaban, dan nilai tiap jawaban.
 *                      Status: belum -> mengerjakan -> dikirim -> dikoreksi. Keluar halaman = kembali ke "belum".
 * - tugas_koreksi    : jawaban satu kelas untuk satu ujian yang dikirim admin ke satu ustadz (ustadznya bisa diganti).
 * - nilai_ujian.sumber : asal nilai: kertas (diisi langsung) | hp (dari tugas koreksi).
 * Data milik sesi (angkatan), jadi ikut dijalankan di database tiap sesi (php artisan sesi:migrate).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ujian_hp')) {
            Schema::create('ujian_hp', function (Blueprint $table) {
                $table->id();
                $table->foreignId('soal_ujian_id')->nullable()->constrained('soal_ujian')->nullOnDelete();
                $table->foreignId('ujian_id')->nullable()->constrained('ujian')->nullOnDelete();
                $table->json('kitab_ids')->nullable();
                $table->string('kelompok', 100)->default('');     // kunci kitab "2-3", sama dengan nilai_ujian.kelompok
                $table->string('nama_ujian', 150)->nullable();    // salinan
                $table->string('fan', 150)->nullable();           // salinan
                $table->string('kitab', 150)->nullable();         // salinan
                $table->json('butir');                            // [{pertanyaan, jawaban, nilai}] saat dikirim
                $table->unsignedInteger('total')->default(0);     // jumlah poin semua butir
                $table->foreignId('dikirim_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tugas_koreksi')) {
            Schema::create('tugas_koreksi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ujian_hp_id')->constrained('ujian_hp')->cascadeOnDelete();
                $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
                $table->string('nama_kelas', 150)->nullable();    // salinan
                $table->foreignId('ustadz_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('dikirim_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('dikirim_at')->nullable();
                $table->timestamp('selesai_at')->nullable();      // terisi = semua nilai sudah dikirim ke admin
                $table->timestamps();
                $table->index(['ustadz_id', 'selesai_at']);
            });
        }

        if (! Schema::hasTable('ujian_hp_peserta')) {
            Schema::create('ujian_hp_peserta', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ujian_hp_id')->constrained('ujian_hp')->cascadeOnDelete();
                $table->foreignId('pendaftaran_siswa_id')->constrained('pendaftaran_siswas')->cascadeOnDelete();
                $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete(); // kelas saat mengirim jawaban
                $table->string('status', 20)->default('belum');   // belum | mengerjakan | dikirim | dikoreksi
                $table->unsignedSmallInteger('percobaan')->default(0); // berapa kali menekan Mulai
                $table->unsignedSmallInteger('keluar')->default(0);    // berapa kali keluar halaman sebelum selesai
                $table->string('kunci_percobaan', 64)->nullable();     // tanda percobaan yang sedang berlaku
                $table->timestamp('mulai_at')->nullable();
                $table->timestamp('dikirim_at')->nullable();
                $table->json('jawaban')->nullable();              // ["...", ...] urut nomor soal
                $table->json('nilai')->nullable();                // [{nilai, cara: setuju|sendiri} | null, ...] urut nomor soal
                $table->foreignId('tugas_koreksi_id')->nullable()->constrained('tugas_koreksi')->nullOnDelete();
                $table->foreignId('dikoreksi_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('dikoreksi_at')->nullable();
                $table->timestamps();
                $table->unique(['ujian_hp_id', 'pendaftaran_siswa_id'], 'ujian_hp_satu_per_siswa');
                $table->index(['pendaftaran_siswa_id', 'status']);
            });
        }

        if (Schema::hasTable('nilai_ujian') && ! Schema::hasColumn('nilai_ujian', 'sumber')) {
            Schema::table('nilai_ujian', function (Blueprint $table) {
                $table->string('sumber', 10)->default('kertas')->after('dinilai_oleh'); // kertas | hp
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('nilai_ujian', 'sumber')) {
            Schema::table('nilai_ujian', fn (Blueprint $table) => $table->dropColumn('sumber'));
        }
        Schema::dropIfExists('ujian_hp_peserta');
        Schema::dropIfExists('tugas_koreksi');
        Schema::dropIfExists('ujian_hp');
    }
};
