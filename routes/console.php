<?php

use App\Models\KoreksiScan;
use App\Models\Sesi;
use App\Support\PembacaLembar;
use App\Support\PengelolaSesi;
use App\Support\SesiAplikasi;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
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
 * Fotonya dari aplikasi di laptop ini, dan dari website (PEMBACA_WEBSITE di .env). Kalau tidak dijalankan, jawaban ditulis ustadz seperti biasa.
 */
Artisan::command('scan:baca {--sekali : Baca semua yang ada sekarang, lalu berhenti}', function () {
    if (PHP_OS_FAMILY === 'Windows' && class_exists('FFI')) { // laptop tidak tidur sendiri selama perintah ini jalan
        FFI::cdef('unsigned SetThreadExecutionState(unsigned);', 'kernel32.dll')->SetThreadExecutionState(0x80000001);
    }
    $website = config('services.pembaca.website');
    $siap = false;
    $coba = $hasil = []; // $coba = berapa kali tiap foto dicoba, $hasil = hasil baca yang belum dikirim ke website
    $terakhir = '';
    $kabar = function (string $teks) use (&$terakhir) {
        if ($teks !== $terakhir) { // pesan yang sama cukup sekali
            $terakhir = $teks;
            $this->line(now('Asia/Jakarta')->format('H:i:s') . '  ' . $teks);
        }
    };
    $baca = function (string $asal, int $lembar, string $file, string $foto) use (&$coba, $kabar) {
        $kabar("{$asal}, lembar {$lembar}: fotonya sedang dibaca...");
        $mulai = microtime(true);
        $coba[$file] = ($coba[$file] ?? 0) + 1;
        $teks = $coba[$file] > 2 ? '' : PembacaLembar::baca($foto); // dua kali gagal: dilewati supaya foto lain tidak menunggu
        $kabar(sprintf('%s, lembar %d: selesai (%d detik)', $asal, $lembar, microtime(true) - $mulai));

        return $teks;
    };
    while (true) {
        try {
            if (! $siap && ! ($siap = PembacaLembar::siap())) {
                $kabar('Menunggu alat baca siap...');
                sleep(3);
                continue;
            }
            // Foto di aplikasi laptop ini. Dilewati kalau MySQL-nya sedang mati, karena foto dari website tidak memerlukannya.
            if (rescue(fn () => (bool) DB::connection('pusat')->getPdo(), false, false)) {
                SesiAplikasi::lupakan(); // sesi yang aktif bisa diganti admin selama jendela ini terbuka
                $koneksi = ($sesi = SesiAplikasi::aktif()) ? SesiAplikasi::koneksiSesi($sesi) : 'pusat';
                if ($tugas = KoreksiScan::tugasBaca($koneksi)) {
                    [$scan, $file] = $tugas;
                    $scan->simpanBacaan($file, $baca('Laptop', $scan->id, $file, (string) Storage::disk(KoreksiScan::DISK)->get($file)));
                    continue;
                }
            }
            // Foto di website: hasil foto sebelumnya dikirim, sekaligus foto berikutnya diambil
            if ($website) {
                $tugas = PembacaLembar::website($hasil);
                $hasil = [];
                if ($tugas) {
                    $teks = $baca('Website', $tugas['lembar'], $tugas['file'], base64_decode($tugas['isi']));
                    $hasil = ['lembar' => $tugas['lembar'], 'file' => $tugas['file'], 'teks' => $teks];
                    continue;
                }
            }
            if ($this->option('sekali')) {
                return 0;
            }
            $kabar('Siap. Menunggu foto dari ' . ($website ?: 'aplikasi di laptop ini') . ' ...');
            sleep(2);
        } catch (Throwable $e) {
            $siap = false;
            $kabar(mb_substr($e->getMessage(), 0, 200));
            sleep(3);
        }
    }
})->purpose('Baca foto lembar jawaban (Koreksi dengan Scan) dengan alat baca di komputer ini');
