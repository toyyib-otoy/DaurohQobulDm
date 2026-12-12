<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jadwal Mengajar: satu kelas BOLEH punya lebih dari satu pelajaran di hari & jam yang sama.
 * Dulu database menolaknya (index unik "jadwal_kelas_unik"). Sekarang tetap disimpan, lalu halaman
 * Jadwal Mengajar menampilkannya di kotak eror ("Kelas dobel") supaya diperbaiki admin.
 * Data milik sesi (angkatan): jalankan juga php artisan sesi:migrate.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('jadwal_mengajar', 'jadwal_kelas_unik')) {
            return;
        }

        // Index biasa pengganti DULU. MySQL memakai index unik itu untuk foreign key bulan_ajaran_id,
        // jadi index unik baru boleh dihapus setelah ada index lain yang kolom depannya sama.
        if (! Schema::hasIndex('jadwal_mengajar', 'jadwal_kelas_slot')) {
            Schema::table('jadwal_mengajar', function (Blueprint $t) {
                $t->index(['bulan_ajaran_id', 'hari', 'waktu_pelajaran_id', 'kelas_id'], 'jadwal_kelas_slot');
            });
        }

        Schema::table('jadwal_mengajar', function (Blueprint $t) {
            $t->dropUnique('jadwal_kelas_unik');
        });
    }

    public function down(): void
    {
        // Hanya berhasil bila tidak ada kelas dobel (hapus dulu pelajaran yang dobel).
        if (! Schema::hasIndex('jadwal_mengajar', 'jadwal_kelas_unik')) {
            Schema::table('jadwal_mengajar', function (Blueprint $t) {
                $t->unique(['bulan_ajaran_id', 'hari', 'waktu_pelajaran_id', 'kelas_id'], 'jadwal_kelas_unik');
            });
        }

        if (Schema::hasIndex('jadwal_mengajar', 'jadwal_kelas_slot')) {
            Schema::table('jadwal_mengajar', function (Blueprint $t) {
                $t->dropIndex('jadwal_kelas_slot');
            });
        }
    }
};
