<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Koreksi dengan Scan dibuang: tabel & foto lembarnya dihapus.
 * Nilai yang sudah dikirim ke admin lewat scan tetap ada, menjadi nilai ujian kertas biasa (diubah lewat Isi Nilai Manual).
 * Data milik sesi (angkatan), jadi ikut dijalankan di database tiap sesi (php artisan sesi:migrate).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('nilai_ujian', 'sumber')) {
            DB::table('nilai_ujian')->where('sumber', 'scan')->update(['sumber' => 'kertas']);
        }

        if (Schema::hasTable('koreksi_scan')) {
            $ujian = DB::table('koreksi_scan')->distinct()->pluck('ujian_hp_id');
            Schema::drop('koreksi_scan');

            // Salinan soal yang dibuat hanya untuk scan. Yang pernah dikirim ke HP siswa tidak disentuh.
            DB::table('ujian_hp')->whereIn('id', $ujian)
                ->whereNotExists(fn ($q) => $q->from('ujian_hp_peserta')->whereColumn('ujian_hp_peserta.ujian_hp_id', 'ujian_hp.id'))
                ->whereNotExists(fn ($q) => $q->from('tugas_koreksi')->whereColumn('tugas_koreksi.ujian_hp_id', 'ujian_hp.id'))
                ->delete();
        }

        Storage::disk('local')->deleteDirectory('koreksi-scan');
    }

    public function down(): void
    {
        // Datanya sudah dihapus, tidak ada yang bisa dikembalikan
    }
};
