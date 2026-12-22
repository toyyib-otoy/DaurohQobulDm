<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Daftar tulisan tampilan per halaman untuk Sistem > Pengaturan > Bahasa.
 *
 * Cara kerja: semua file tampilan (resources/views) dan file PHP (app/) dipindai,
 * lalu setiap tulisan yang dibungkus __('...') atau @lang('...') dikumpulkan.
 * Tulisan yang BELUM dibungkus tidak muncul (dan tidak bisa diterjemahkan).
 *
 * Mengelompokkan file ke "halaman": ubah daftar HALAMAN di bawah.
 * Aturan dibaca dari atas; file masuk ke aturan PERTAMA yang awalannya cocok.
 */
class TeksTampilan
{
    /** kode halaman => [nama halaman, awalan path file (relatif dari folder proyek)] */
    public const HALAMAN = [
        'admin-menu'      => ['Admin — Menu sidebar & header', ['resources/views/layouts/admin', 'app/Support/MenuAdmin.php', 'app/Providers/AppServiceProvider.php']],
        'admin-dasbor'    => ['Admin — Dasbor', ['resources/views/admin/dashboard', 'resources/views/admin/partials/pergantian-pelajaran']],
        'admin-penilaian' => ['Admin — Penilaian', ['resources/views/admin/penilaian/', 'resources/views/admin/laporan-dakwah/', 'app/Http/Controllers/Admin/PenilaianController.php', 'app/Http/Controllers/Admin/PenilaianDakwahController.php', 'app/Http/Controllers/Admin/UjianController.php', 'app/Http/Controllers/Admin/UjianHpController.php', 'app/Http/Controllers/Admin/PergantianPelajaranController.php']],
        'admin-santri'    => ['Admin — Data Santri & Pendaftaran', ['resources/views/admin/datasantri', 'resources/views/admin/pendaftaran/', 'resources/views/admin/santri-kartu-qr', 'resources/views/partials/detail-santri', 'resources/views/partials/rincian-peserta']],
        'admin-asatid'    => ['Admin — Data Asatid', ['resources/views/admin/asatid/']],
        'admin-admin'     => ['Admin — Data Admin', ['resources/views/admin/data-admin/']],
        'admin-akademik'  => ['Admin — Akademik', ['resources/views/admin/akademik/']],
        'admin-keuangan'  => ['Admin — Keuangan', ['resources/views/admin/keuangan/']],
        'admin-absensi'   => ['Admin — Laporan Absensi', ['resources/views/admin/laporan-absensi/']],
        'admin-master'    => ['Admin — Master Data', ['resources/views/admin/master-data/', 'resources/views/components/master-data/', 'app/Http/Controllers/Admin/MasterDataController.php']],
        'admin-pesan'     => ['Admin — Pesan Peserta', ['resources/views/admin/pesan-peserta/']],
        'admin-beranda'   => ['Admin — Beranda & Pita Pengumuman', ['resources/views/admin/landing-', 'resources/views/admin/_pita-pratinjau']],
        'admin-sistem'    => ['Admin — Sistem (User, Role)', ['resources/views/admin/sistem/']],
        'admin-atur'      => ['Admin — Pengaturan', ['resources/views/admin/pengaturan/']],
        'admin-berita'    => ['Admin — Berita', ['resources/views/admin/berita/', 'app/Http/Controllers/Admin/BeritaController.php']],
        'admin-galeri'    => ['Admin — Galeri Foto', ['resources/views/admin/galeri/', 'app/Http/Controllers/Admin/GaleriController.php']],
        'admin-lain'      => ['Admin — Lainnya', ['resources/views/admin/']],
        'daftar'          => ['Formulir Pendaftaran', ['resources/views/psb/', 'resources/views/pendaftaran-admin/', 'resources/views/asatid/daftar', 'resources/views/asatid/sukses']],
        'asatid-kerangka' => ['Asatid — Header & kerangka', ['resources/views/layouts/asatid', 'resources/views/asatid/partials/pengingat-pelajaran']],
        'asatid-dasbor'   => ['Asatid — Dasbor', ['resources/views/asatid/dashboard']],
        'asatid-absensi'  => ['Asatid — Absensi', ['resources/views/asatid/absensi/']],
        'asatid-penilaian' => ['Asatid — Penilaian', ['resources/views/asatid/penilaian/', 'app/Http/Controllers/Asatid/PenilaianController.php', 'app/Http/Controllers/Asatid/UjianController.php', 'app/Http/Controllers/Asatid/TugasKoreksiController.php', 'app/Support/PembandingJawaban.php']],
        'asatid-lain'     => ['Asatid — Halaman lain (jadwal, peserta, penilaian, profil, pesan)', ['resources/views/asatid/']],
        'siswa-kerangka'  => ['Peserta — Header & kerangka', ['resources/views/layouts/siswa']],
        'siswa-dasbor'    => ['Peserta — Dasbor', ['resources/views/siswa/dashboard']],
        'siswa-lain'      => ['Peserta — Halaman lain (profil, kelulusan, pesan)', ['resources/views/siswa/', 'app/Http/Controllers/Siswa/SoalUjianController.php']],
        'login'           => ['Halaman Login', ['resources/views/auth/']],
        'berita'          => ['Berita (landing page, halaman berita, formulir Tulis Berita)', ['resources/views/berita/', 'app/Http/Controllers/BeritaController.php', 'app/Http/Controllers/Concerns/BeritaSaya.php', 'app/Support/TulisBerita.php', 'app/Models/Berita']],
        'galeri'          => ['Galeri Foto (halaman publik & bagian landing page)', ['resources/views/galeri/', 'app/Support/Galeri.php', 'app/Support/KirimFoto.php', 'app/Http/Controllers/GaleriController.php', 'app/Http/Controllers/Concerns/FotoSaya.php', 'app/Models/GaleriKiriman', 'app/Models/GaleriKomentar']],
        'beranda'         => ['Beranda publik', ['resources/views/landing', 'resources/views/layouts/app', 'resources/views/partials/navbar', 'resources/views/partials/footer']],
        'bersama'         => ['Bagian bersama (lonceng, pita, tombol, dialog)', ['resources/views/']],
        'sistem'          => ['Pesan dari sistem (notifikasi, peringatan, dll.)', ['app/']],
    ];

    /**
     * Semua halaman beserta tulisannya:
     * kode => ['nama' => ..., 'teks' => ['Tulisan Indonesia' => ['file1', 'file2']]]
     */
    public static function semua(): array
    {
        $hasil = collect(self::HALAMAN)->map(fn ($h) => ['nama' => $h[0], 'teks' => []])->all();
        $dasar = base_path() . DIRECTORY_SEPARATOR;

        $file = array_merge(File::allFiles(resource_path('views')), File::allFiles(app_path()));

        foreach ($file as $f) {
            if ($f->getExtension() !== 'php') {
                continue;
            }

            $path = str_replace('\\', '/', substr($f->getPathname(), strlen($dasar)));
            $kode = self::halamanUntuk($path);
            if (! $kode) {
                continue;
            }

            $namaPendek = preg_replace(['#^resources/views/#', '#\.blade\.php$#', '#\.php$#'], '', $path);
            foreach (self::cariTeks(File::get($f->getPathname())) as $teks) {
                $hasil[$kode]['teks'][$teks][] = $namaPendek;
            }
        }

        // Label yang disimpan di konstanta (tampil lewat __($variabel), jadi tidak terbaca pemindai di atas)
        foreach (self::dariKode() as $kode => $daftar) {
            foreach ($daftar as $sumber => $semuaTeks) {
                foreach ($semuaTeks as $teks) {
                    if (is_string($teks) && trim($teks) !== '') {
                        $hasil[$kode]['teks'][$teks][] = $sumber;
                    }
                }
            }
        }

        foreach ($hasil as &$h) {
            $h['teks'] = array_map(fn ($daftar) => array_values(array_unique($daftar)), $h['teks']);
        }

        return $hasil;
    }

    /**
     * Tulisan dari konstanta PHP yang ditampilkan dengan __($variabel).
     * kode halaman => ['sumber (nama konstanta)' => [daftar tulisan]]
     * Menambah konstanta baru: tulis di sini + bungkus tempat tampilnya dengan __(...).
     */
    public static function dariKode(): array
    {
        $statusAbsensi = array_column(\App\Models\Absensi::STATUS, 0);
        $hari = array_values(\App\Models\JadwalMengajar::HARI);
        $aspekNilai = array_column(\App\Models\NilaiHarian::ASPEK, 0); // 6 penilaian Nilai Harian
        $siswa = \App\Models\PendaftaranSiswa::class;
        $dataPeserta = [
            'PendaftaranSiswa::SYARAT' => array_values($siswa::SYARAT),
            'PendaftaranSiswa::BERKAS' => array_values($siswa::BERKAS),
            'PendaftaranSiswa::STATUS_PERNIKAHAN' => array_values($siswa::STATUS_PERNIKAHAN),
            'PendaftaranSiswa::PENDIDIKAN_TERAKHIR' => array_values($siswa::PENDIDIKAN_TERAKHIR),
            'PendaftaranSiswa::PERNAH_DAUROH' => array_values($siswa::PERNAH_DAUROH),
            'status pendaftaran' => ['Diterima', 'Ditolak', 'Menunggu Verifikasi'],
        ];

        // [label, keterangan] => satu daftar tulisan
        $rata = fn (array $daftar, array $kunci) => collect($daftar)->flatMap(fn ($d) => array_map(fn ($k) => $d[$k] ?? '', $kunci))->unique()->values()->all();
        $catatanSiswa = ['CatatanSiswa::JENIS' => array_values(\App\Models\CatatanSiswa::JENIS)];
        $statusSoal = ['SoalUjian::STATUS' => array_values(\App\Models\SoalUjian::STATUS)];
        $predikat = ['PendaftaranSiswa::PREDIKAT' => $siswa::PREDIKAT];
        $singkatanAbsensi = ['Absensi::STATUS' => [...$statusAbsensi, ...array_column(\App\Models\Absensi::STATUS, 1)]];

        return [
            'admin-santri'   => $dataPeserta + ['PendaftaranSiswa::JABATAN_KAMAR' => array_values($siswa::JABATAN_KAMAR)],
            'siswa-lain'     => $dataPeserta + $predikat,
            'admin-absensi'  => $singkatanAbsensi,
            'asatid-absensi' => ['Absensi::STATUS' => $statusAbsensi],
            'asatid-lain'    => ['Absensi::STATUS' => $statusAbsensi, 'JadwalMengajar::HARI' => $hari],
            'admin-akademik' => $predikat + [
                'JadwalMengajar::HARI' => $hari,
                'MunaqosahKolom::BAGIAN & JENIS' => [...array_values(\App\Models\MunaqosahKolom::BAGIAN), ...array_values(\App\Models\MunaqosahKolom::JENIS)],
                'Munaqosah::KEPUTUSAN' => array_values(\App\Models\Munaqosah::KEPUTUSAN),
                'BulanAjaran::NAMA_HIJRIYAH' => \App\Models\BulanAjaran::NAMA_HIJRIYAH,   // nama bulan di Kalender Pendidikan
                'KalenderPendidikan::NAMA_WARNA' => array_merge(\App\Models\KalenderPendidikan::NAMA_WARNA, \App\Models\KalenderPendidikan::KECERAHAN),  // nama warna kegiatan kalender
            ],
            'admin-penilaian'  => ['NilaiHarian::ASPEK' => $aspekNilai] + $catatanSiswa + $statusSoal + [
                'IzinSantri::STATUS' => array_values(\App\Models\IzinSantri::STATUS),
                'Ujian::CARA_SOAL' => array_values(\App\Models\Ujian::CARA_SOAL),
                'NilaiDakwah::JENIS' => array_values(\App\Models\NilaiDakwah::JENIS),
                'PilihanDakwah::KELOMPOK' => array_values(\App\Models\PilihanDakwah::KELOMPOK),
            ],
            'asatid-penilaian' => ['NilaiHarian::ASPEK' => $aspekNilai] + $catatanSiswa + $statusSoal,
            'admin-pesan'      => [
                'PesanPesertaController::TUJUAN & ASAL' => [...array_values(\App\Http\Controllers\Admin\PesanPesertaController::TUJUAN), ...array_values(\App\Http\Controllers\Admin\PesanPesertaController::ASAL)],
            ],
            'admin-beranda'    => [
                'PitaPengumuman (jenis, tempat, posisi, ukuran)' => [
                    ...array_values(\App\Models\PitaPengumuman::JENIS), ...array_values(\App\Models\PitaPengumuman::TUJUAN),
                    ...array_values(\App\Models\PitaPengumuman::POSISI), ...array_values(\App\Models\PitaPengumuman::UKURAN),
                ],
            ],
            'admin-sistem'     => [
                'AktivitasPengguna::AKSI' => [...array_values(\App\Models\AktivitasPengguna::AKSI), ...\App\Models\AktivitasPengguna::KALIMAT_UMUM],
                'AktivitasPengguna::KALIMAT' => \App\Models\AktivitasPengguna::KALIMAT,
                'SoalUjianController::TANDA_SCREENSHOT' => array_values(\App\Http\Controllers\Siswa\SoalUjianController::TANDA_SCREENSHOT),
            ],
            'admin-lain'       => ['LaporanKelulusanController::ISIAN' => array_values(\App\Http\Controllers\Admin\LaporanKelulusanController::ISIAN)],
            'bersama'          => ['BulanAjaran::NAMA_MASEHI' => \App\Models\BulanAjaran::NAMA_MASEHI],
            'sistem'           => [
                'PeranMiddleware::NAMA_PERAN' => array_values(\App\Http\Middleware\PeranMiddleware::NAMA_PERAN),
                'lang/id/validation.php (pesan isian bawaan)' => collect(require lang_path('id/validation.php'))->flatten()->unique()->values()->all(),
            ],
            'admin-atur'     => [
                'PengaturanController::TAB' => array_column(\App\Http\Controllers\Admin\PengaturanController::TAB, 'label'),
                'NotifikasiAdmin::JENIS' => array_merge(...array_map(fn ($j) => [$j['judul'], $j['keterangan']], array_values(NotifikasiAdmin::JENIS))),
                'PesanWa::GRUP' => array_values(PesanWa::GRUP),
                'PesanWa::ISIAN' => array_values(PesanWa::ISIAN),
                'PesanWa::TEMPLATE' => $rata(PesanWa::TEMPLATE, ['judul', 'penerima', 'kapan']),
                'CadanganDatabase::KELOMPOK' => $rata(CadanganDatabase::KELOMPOK, ['label', 'keterangan']),
                'TeksTampilan::HALAMAN' => array_column(self::HALAMAN, 0),
            ],
        ];
    }

    /** Kode halaman untuk sebuah file (aturan pertama yang cocok). */
    public static function halamanUntuk(string $path): ?string
    {
        foreach (self::HALAMAN as $kode => [, $awalan]) {
            foreach ($awalan as $a) {
                if (str_starts_with($path, $a)) {
                    return $kode;
                }
            }
        }

        return null;
    }

    /** Ambil semua tulisan di dalam __('...'), __("..."), @lang('...') dan trans('...') dari isi sebuah file. */
    public static function cariTeks(string $isi): array
    {
        preg_match_all('/(?<![\w$>:])(?:__|@lang|trans)\(\s*(?:\'((?:\\\\.|[^\'\\\\])*)\'|"((?:\\\\.|[^"\\\\])*)")\s*[,)]/s', $isi, $cocok, PREG_SET_ORDER);

        $teks = [];
        foreach ($cocok as $c) {
            if (isset($c[2]) && $c[2] !== '') {
                if (str_contains($c[2], '$')) {
                    continue; // berisi variabel PHP, bukan tulisan tetap
                }
                $t = stripcslashes($c[2]);
            } else {
                $t = str_replace(["\\'", '\\\\'], ["'", '\\'], $c[1]);
            }

            if (trim($t) !== '' && $t !== '...') { // '...' = contoh di komentar kode
                $teks[] = $t;
            }
        }

        return array_values(array_unique($teks));
    }
}
