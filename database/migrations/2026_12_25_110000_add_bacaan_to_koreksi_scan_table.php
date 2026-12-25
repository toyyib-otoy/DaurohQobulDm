<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Koreksi dengan Scan: teks hasil baca sistem untuk tiap foto lembar (perintah scan:baca).
 * Data milik sesi (angkatan), jadi ikut dijalankan di database tiap sesi (php artisan sesi:migrate).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('koreksi_scan', 'bacaan')) {
            return;
        }

        Schema::table('koreksi_scan', function (Blueprint $table) {
            $table->json('bacaan')->nullable()->after('foto'); // {nama file foto: teks hasil baca}, foto yang belum dibaca tidak ada di sini
        });
    }

    public function down(): void
    {
        Schema::table('koreksi_scan', fn (Blueprint $table) => $table->dropColumn('bacaan'));
    }
};
