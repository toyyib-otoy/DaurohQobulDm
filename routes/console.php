<?php

use App\Models\KoreksiScan;
use App\Models\Sesi;
use App\Support\PembacaLembar;
use App\Support\PengelolaSesi;
use App\Support\SesiAplikasi;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Perbarui tabel di database semua sesi (selain sesi utama) + samakan akun admin/asatid.
 * Jalankan setelah "php artisan migrate" (sudah otomatis di deploy.sh).
 */
Artisan::command('sesi:migrate', function () {
    if (! Schema::connection('pusat')->hasTable('sesi')) {
        $this->warn('Tabel sesi belum ada. Jalankan "php artisan migrate" dulu.');

        return 0;
    }

    $gagal = 0;
    foreach (Sesi::whereNotNull('database')->orderBy('id')->get() as $sesi) {
        try {
            PengelolaSesi::siapkan($sesi);
            $this->info("✓ {$sesi->nama} ({$sesi->database})");
        } catch (Throwable $e) {
            $gagal++;
            $this->error("✗ {$sesi->nama} ({$sesi->database}): " . $e->getMessage());
        }
    }
    $this->line('Selesai.');

    return $gagal ? 1 : 0;
})->purpose('Migrasi database semua sesi dauroh & samakan akun admin/asatid');

/*
 * Koreksi dengan Scan: baca foto lembar jawaban satu per satu selama jendelanya terbuka (dijalankan lewat baca-scan.bat).
 * Hanya di komputer yang punya alat bacanya. Kalau tidak dijalankan, jawaban ditulis ustadz seperti biasa.
 */
Artisan::command('scan:baca {--sekali : Baca semua yang ada sekarang, lalu berhenti}', function () {
    $sekali = $this->option('sekali');
    $siap = false;
    $coba = [];
    while (true) {
        try {
            if (! $siap && ! ($siap = PembacaLembar::siap())) {
                $this->line('Menunggu alat baca siap...');
                sleep(3);
                continue;
            }
            SesiAplikasi::lupakan(); // sesi yang aktif bisa diganti admin selama jendela ini terbuka
            $koneksi = ($sesi = SesiAplikasi::aktif()) ? SesiAplikasi::koneksiSesi($sesi) : 'pusat';
            $scan = KoreksiScan::on($koneksi)->perluDibaca()->oldest('id')->first();
            PembacaLembar::tandaiMenyala($scan ? 300 : 30);
            if (! $scan) {
                if ($sekali) {
                    return 0;
                }
                sleep(2);
                continue;
            }
            foreach ($scan->belumDibaca() as $file) {
                $mulai = microtime(true);
                $coba[$file] = ($coba[$file] ?? 0) + 1;
                // Sudah dua kali gagal: dilewati supaya foto lain tidak menunggu. Jawabannya ditulis ustadz.
                $scan->simpanBacaan($file, $coba[$file] > 2 ? '' : PembacaLembar::baca((string) Storage::disk(KoreksiScan::DISK)->get($file)));
                $this->info(sprintf('%s  Lembar %d: satu foto selesai dibaca (%d detik)', now('Asia/Jakarta')->format('H:i:s'), $scan->id, microtime(true) - $mulai));
            }
        } catch (Throwable $e) {
            $siap = false;
            $this->error(mb_substr($e->getMessage(), 0, 200));
            sleep(3);
        }
    }
})->purpose('Baca foto lembar jawaban (Koreksi dengan Scan) dengan alat baca di komputer ini');
