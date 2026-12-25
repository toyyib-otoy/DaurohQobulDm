<?php

use App\Http\Controllers\Admin\AdminDataAsatidController;
use App\Http\Controllers\Admin\AdminDataAdminController;
use App\Http\Controllers\Admin\AdminSantriController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;


Route::get('/', [LandingController::class, 'index'])->name('landing');
// Pengunjung landing page mengirim pesan ke admin (tombol "Hubungi Admin" / partials/hubungi-admin)
Route::post('/hubungi-admin', [LandingController::class, 'kirimPesan'])->middleware('throttle:5,1')->name('hubungi-admin');
// Galeri Foto (Admin > Landing Page > Galeri Foto): album admin, asatid & siswa yang sudah tampil + foto berita
// Album: detail + suka, komentar, bagikan (tanpa login)
Route::controller(\App\Http\Controllers\GaleriController::class)->prefix('galeri')->name('galeri.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{album}', 'show')->whereNumber('album')->name('show');
    Route::post('{album}/suka', 'suka')->whereNumber('album')->middleware('throttle:30,1')->name('suka');
    Route::post('{album}/komentar', 'komentar')->whereNumber('album')->middleware('throttle:6,1')->name('komentar');
    Route::delete('komentar/{komentar}', 'hapusKomentar')->whereNumber('komentar')->name('komentar.hapus');
});
// Berita (Admin > Landing Page > Berita): daftar, detail, suka, komentar (tanpa login)
Route::controller(\App\Http\Controllers\BeritaController::class)->prefix('berita')->name('berita.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{berita}', 'show')->name('show');
    Route::post('{berita}/suka', 'suka')->middleware('throttle:30,1')->name('suka');
    Route::post('{berita}/komentar', 'komentar')->middleware('throttle:6,1')->name('komentar');
    Route::delete('komentar/{komentar}', 'hapusKomentar')->whereNumber('komentar')->name('komentar.hapus');
});

// route untuk Masuk/Login

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.store');
});


Route::prefix('admin')->name('admin.')->middleware(['auth', 'peran:admin'])->group(function () {
    Route::get('beranda', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('beranda/tampilan/{mode}', [DashboardController::class, 'tampilan'])->name('dashboard.tampilan'); // ganti tampilan HP / laptop
    // Dasbor > Pergantian Pelajaran: pantau jam pelajaran hari ini + kirim tanda ganti pelajaran ke guru
    Route::get('pergantian-pelajaran', [\App\Http\Controllers\Admin\PergantianPelajaranController::class, 'data'])->name('pergantian.data');
    Route::post('pergantian-pelajaran/tanda', [\App\Http\Controllers\Admin\PergantianPelajaranController::class, 'tanda'])->middleware('throttle:60,1')->name('pergantian.tanda');
    Route::post('logout', [\App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('logout');

    // Manajemen Data
    Route::post('santri/massal', [AdminSantriController::class, 'massal'])->name('santri.massal'); // tombol Kelola Massal
    Route::get('santri/kartu-qr', [AdminSantriController::class, 'kartuQr'])->name('santri.kartu-qr'); // cetak kartu QR (semua / terpilih / satu)
    Route::get('santri/export', [AdminSantriController::class, 'export'])->name('santri.export'); // Print / PDF / Word
    Route::post('santri/{santri}/jabatan-kamar', [AdminSantriController::class, 'jabatanKamar'])->whereNumber('santri')->name('santri.jabatan-kamar'); // Ketua / Wakil kamar
    Route::resource('santri', AdminSantriController::class);
    // Data Asatid: daftar, detail, terima/tolak, hapus, dan link pendaftaran khusus
    // Pesan admin -> asatid (dibaca di dasbor asatid)
    Route::post('asatid/pesan', [AdminDataAsatidController::class, 'kirimPesan'])->name('asatid.pesan.kirim');
    Route::delete('asatid/pesan/{pesan}', [AdminDataAsatidController::class, 'hapusPesan'])->name('asatid.pesan.hapus');
    Route::post('asatid/tambah-cepat', [AdminDataAsatidController::class, 'tambahCepat'])->name('asatid.tambah-cepat');
    Route::post('asatid/link-baru', [AdminDataAsatidController::class, 'linkBaru'])->name('asatid.link-baru');
    Route::post('asatid/{asatid}/terima', [AdminDataAsatidController::class, 'terima'])->name('asatid.terima');
    Route::post('asatid/{asatid}/tolak', [AdminDataAsatidController::class, 'tolak'])->name('asatid.tolak');
    Route::post('asatid/{asatid}/reset-password', [AdminDataAsatidController::class, 'resetPassword'])->middleware('throttle:10,1')->name('asatid.reset-password');
    Route::resource('asatid', AdminDataAsatidController::class)->only(['index', 'show', 'edit', 'update', 'destroy']);
    // Data Admin: sama seperti Data Asatid, akun yang diterima ber-role admin
    Route::post('data-admin/tambah-cepat', [AdminDataAdminController::class, 'tambahCepat'])->name('data-admin.tambah-cepat');
    Route::post('data-admin/link-baru', [AdminDataAdminController::class, 'linkBaru'])->name('data-admin.link-baru');
    Route::post('data-admin/{dataAdmin}/terima', [AdminDataAdminController::class, 'terima'])->name('data-admin.terima');
    Route::post('data-admin/{dataAdmin}/tolak', [AdminDataAdminController::class, 'tolak'])->name('data-admin.tolak');
    Route::post('data-admin/{dataAdmin}/reset-password', [AdminDataAdminController::class, 'resetPassword'])->middleware('throttle:10,1')->name('data-admin.reset-password'); // khusus Super Admin
    Route::resource('data-admin', AdminDataAdminController::class)->only(['index', 'show', 'edit', 'update', 'destroy'])
        ->parameters(['data-admin' => 'dataAdmin']);

    // ===== Akademik =====
    // Tahun & Bulan Ajaran
    Route::controller(\App\Http\Controllers\Admin\TahunAjaranController::class)->group(function () {
        Route::get('tahun-ajaran', 'index')->name('tahun-ajaran.index');
        Route::post('tahun-ajaran', 'store')->name('tahun-ajaran.store');
        Route::put('tahun-ajaran/{tahunAjaran}', 'update')->name('tahun-ajaran.update');
        Route::delete('tahun-ajaran/{tahunAjaran}', 'destroy')->name('tahun-ajaran.destroy');
        Route::post('tahun-ajaran/{tahunAjaran}/aktifkan', 'aktifkan')->name('tahun-ajaran.aktifkan');
        Route::post('tahun-ajaran/{tahunAjaran}/isi-bulan', 'isiBulan')->name('tahun-ajaran.isi-bulan');
        Route::post('tahun-ajaran/{tahunAjaran}/bulan', 'storeBulan')->name('bulan-ajaran.store');
        Route::put('bulan-ajaran/{bulanAjaran}', 'updateBulan')->name('bulan-ajaran.update');
        Route::delete('bulan-ajaran/{bulanAjaran}', 'destroyBulan')->name('bulan-ajaran.destroy');
        Route::post('bulan-ajaran/{bulanAjaran}/aktifkan', 'aktifkanBulan')->name('bulan-ajaran.aktifkan');
    });
    // Kelulusan akhir dauroh (diumumkan ke dasbor peserta)
    Route::controller(\App\Http\Controllers\Admin\KelulusanController::class)->group(function () {
        Route::get('kelulusan', 'index')->name('kelulusan.index');
        Route::post('kelulusan', 'simpan')->name('kelulusan.simpan');
        Route::post('kelulusan/umumkan', 'umumkan')->name('kelulusan.umumkan');
        Route::delete('kelulusan/umumkan', 'tarik')->name('kelulusan.tarik');
    });
    // Kurikulum & Kitab
    Route::resource('kurikulum', \App\Http\Controllers\Admin\KurikulumController::class)->only(['index', 'store', 'update', 'destroy']);
    // Jadwal Mengajar
    Route::get('jadwal/export', [\App\Http\Controllers\Admin\JadwalMengajarController::class, 'export'])->name('jadwal.export'); // Print / PDF / Word
    Route::post('jadwal/{jadwal}/geser', [\App\Http\Controllers\Admin\JadwalMengajarController::class, 'geser'])->name('jadwal.geser');
    // Tombol Pengaturan: Hapus Pelajaran & Ganti Ustadz (satu atau banyak sekaligus). Tambah Pelajaran memakai jadwal.store.
    Route::post('jadwal/hapus-banyak', [\App\Http\Controllers\Admin\JadwalMengajarController::class, 'hapusBanyak'])->name('jadwal.hapus-banyak');
    Route::post('jadwal/ganti-ustadz', [\App\Http\Controllers\Admin\JadwalMengajarController::class, 'gantiUstadz'])->name('jadwal.ganti-ustadz');
    Route::resource('jadwal', \App\Http\Controllers\Admin\JadwalMengajarController::class)->only(['index', 'store', 'update', 'destroy']);
    // Munaqosah: musyawarah asatid (Musyrifin Dauroh -> Lajnah Qobul Darul Musthofa)
    Route::controller(\App\Http\Controllers\Admin\MunaqosahController::class)->prefix('munaqosah')->name('munaqosah.')->group(function () {
        Route::get('/', 'index')->name('index');                            // ?tab=musyrifin|lajnah
        Route::put('kolom/{bagian}', 'simpanKolom')->name('kolom');         // pengaturan ilmu / suluk / mandub
        Route::get('{santri}', 'show')->whereNumber('santri')->name('show'); // halaman detail (tab baru)
        Route::post('{santri}', 'simpan')->whereNumber('santri')->name('simpan');                   // Simpan -> pindah ke Lajnah
        Route::get('{santri}/data', 'data')->whereNumber('santri')->name('data');                   // isi modal (JSON)
        Route::get('{santri}/profil', 'profil')->whereNumber('santri')->name('profil');             // panel Detail Santri (HTML)
        Route::post('{santri}/bagian/{bagian}', 'simpanBagian')->whereNumber('santri')->name('bagian'); // Simpan satu panel
        Route::post('{santri}/kirim', 'kirim')->whereNumber('santri')->name('kirim');               // tombol Kirim ke Lajnah
        Route::post('{santri}/kembalikan', 'kembalikan')->whereNumber('santri')->name('kembalikan');
        Route::post('{santri}/keputusan', 'keputusan')->whereNumber('santri')->name('keputusan');   // lulus / tidak + catatan Lajnah
    });
    // Hafalan: laporan setoran hafalan dari asatid + pengaturan (kitab, pilihan nilai) + admin ikut menilai
    Route::controller(\App\Http\Controllers\Admin\HafalanController::class)->prefix('hafalan')->name('hafalan.')->group(function () {
        Route::get('/', 'index')->name('index');                  // ?tab=rekap|setoran
        Route::put('pengaturan', 'pengaturan')->name('pengaturan');
        Route::get('nilai', 'nilai')->name('nilai');              // halaman isi (sama dengan asatid)
        Route::get('peserta', 'peserta')->name('peserta');        // JSON
        Route::get('riwayat', 'riwayat')->name('riwayat');        // JSON
        Route::post('/', 'simpan')->name('simpan');
        Route::post('selesai', 'selesai')->name('selesai');       // tandai / batalkan hafal seluruh kitab
        Route::delete('{hafalan}', 'hapus')->whereNumber('hafalan')->name('hapus');
    });
    // Kalender Pendidikan: kegiatan per tanggal (Masehi + Hijriyah)
    Route::controller(\App\Http\Controllers\Admin\KalenderPendidikanController::class)->prefix('kalender-pendidikan')->name('kalender.')->group(function () {
        Route::get('/', 'index')->name('index');                  // ?bulan=2026-11 atau ?hijri=1448-6
        Route::get('hijriyah', 'hijriyah')->name('hijriyah');     // JSON: tulisan Hijriyah untuk formulir
        Route::post('/', 'simpan')->name('simpan');
        Route::put('{kalender}', 'ubah')->whereNumber('kalender')->name('ubah');
        Route::delete('{kalender}', 'hapus')->whereNumber('kalender')->name('hapus');
    });

    // Landing Page > Hero & Statistik (angka di bagian atas beranda)
    Route::get('landing-hero', [\App\Http\Controllers\Admin\LandingHeroController::class, 'index'])->name('landing-hero.index');
    // Laporan > Laporan Absensi (hasil absensi kelas & kegiatan dari asatid)
    // Absensi kegiatan dibuat admin, dicatat bersama semua asatid
    // Kegiatan berulang (seperti alarm): ubah, saklar ON/OFF, hapus (dibuat lewat store dengan pengulangan=berulang)
    Route::put('absensi-kegiatan/jadwal/{jadwal}', [\App\Http\Controllers\Admin\AbsensiKegiatanController::class, 'ubahJadwal'])->whereNumber('jadwal')->name('absensi-kegiatan.jadwal.ubah');
    Route::post('absensi-kegiatan/jadwal/{jadwal}/nyala', [\App\Http\Controllers\Admin\AbsensiKegiatanController::class, 'nyalaJadwal'])->whereNumber('jadwal')->name('absensi-kegiatan.jadwal.nyala');
    Route::delete('absensi-kegiatan/jadwal/{jadwal}', [\App\Http\Controllers\Admin\AbsensiKegiatanController::class, 'hapusJadwal'])->whereNumber('jadwal')->name('absensi-kegiatan.jadwal.hapus');
    Route::post('absensi-kegiatan/{absensi}/aktif', [\App\Http\Controllers\Admin\AbsensiKegiatanController::class, 'aktif'])->name('absensi-kegiatan.aktif');
    Route::post('absensi-kegiatan/{absensi}/tutup', [\App\Http\Controllers\Admin\AbsensiKegiatanController::class, 'tutup'])->name('absensi-kegiatan.tutup');
    // Admin ikut mengabsen (halaman catat sama dengan asatid)
    Route::get('absensi-kegiatan/{absensi}/catat', [\App\Http\Controllers\Admin\AbsensiKegiatanController::class, 'catat'])->name('absensi-kegiatan.catat');
    Route::post('absensi-kegiatan/{absensi}/catat', [\App\Http\Controllers\Admin\AbsensiKegiatanController::class, 'simpanCatatan'])->name('absensi-kegiatan.catat.simpan');
    Route::get('absensi-kegiatan/{absensi}/status', [\App\Http\Controllers\Admin\AbsensiKegiatanController::class, 'status'])->name('absensi-kegiatan.catat.status');
    Route::resource('absensi-kegiatan', \App\Http\Controllers\Admin\AbsensiKegiatanController::class)
        ->only(['index', 'store', 'update', 'destroy'])->parameters(['absensi-kegiatan' => 'absensi']);
    Route::get('laporan-nilai', [\App\Http\Controllers\Admin\LaporanNilaiController::class, 'index'])->name('laporan-nilai.index'); // ringkasan nilai Kelas & Pelajaran per santri
    Route::get('laporan-absensi', [\App\Http\Controllers\Admin\LaporanAbsensiController::class, 'index'])->name('laporan-absensi.index');
    Route::get('laporan-absensi/{absensi}', [\App\Http\Controllers\Admin\LaporanAbsensiController::class, 'show'])->name('laporan-absensi.show');
    Route::put('laporan-absensi/{absensi}', [\App\Http\Controllers\Admin\LaporanAbsensiController::class, 'update'])->name('laporan-absensi.update'); // Ubah kehadiran
    Route::delete('laporan-absensi/{absensi}', [\App\Http\Controllers\Admin\LaporanAbsensiController::class, 'destroy'])->name('laporan-absensi.destroy');

    // Penilaian: Kelas & Pelajaran, Catatan (pencapaian & pelanggaran dari asatid)
    Route::controller(\App\Http\Controllers\Admin\PenilaianController::class)->prefix('penilaian')->name('penilaian.')->group(function () {
        Route::get('kelas', 'kelas')->name('kelas.index');
        Route::put('nilai-harian/{nilai}', 'ubahNilaiHarian')->whereNumber('nilai')->name('nilai-harian.ubah');
        Route::delete('nilai-harian/{nilai}', 'hapusNilaiHarian')->whereNumber('nilai')->name('nilai-harian.hapus');
        // Nilai Harian > Pengaturan: kitab yang harus dinilai per bulan & kelas + siapa yang sudah / belum (JSON)
        Route::get('nilai-harian/pengaturan', 'pengaturanHarian')->name('nilai-harian.pengaturan');
        Route::put('nilai-harian/pengaturan', 'simpanPengaturanHarian')->name('nilai-harian.pengaturan.simpan');
        // Ujian Lisan: pengaturan (tombol Pengaturan) + nilai (admin ikut menilai)
        Route::post('ujian-lisan', 'simpanUjianLisan')->name('ujian-lisan.simpan');
        Route::delete('ujian-lisan/{ujian}', 'hapusUjianLisan')->whereNumber('ujian')->name('ujian-lisan.hapus');
        Route::post('nilai-lisan', 'simpanNilaiLisan')->name('nilai-lisan.simpan');
        Route::delete('nilai-lisan/{nilai}', 'hapusNilaiLisan')->whereNumber('nilai')->name('nilai-lisan.hapus');
        Route::get('catatan', 'catatan')->name('catatan.index');
        Route::post('catatan', 'simpan')->name('catatan.simpan'); // admin ikut menulis catatan
        Route::put('catatan/{catatan}', 'ubah')->whereNumber('catatan')->name('catatan.ubah');
        Route::delete('catatan/{catatan}', 'hapus')->whereNumber('catatan')->name('catatan.hapus');
    });
    // Penilaian > Kelas & Pelajaran: admin ikut mengisi Nilai Harian & Nilai Ujian (halaman + simpan sama seperti asatid)
    Route::prefix('penilaian/isi')->name('penilaian.isi.')->group(function () {
        Route::get('harian', [\App\Http\Controllers\Admin\IsiNilaiController::class, 'harian'])->name('harian');
        Route::get('harian/peserta', [\App\Http\Controllers\Asatid\PenilaianController::class, 'pesertaHarian'])->name('harian.peserta');
        Route::post('harian', [\App\Http\Controllers\Asatid\PenilaianController::class, 'simpanHarian'])->name('harian.simpan');
        Route::get('ujian', [\App\Http\Controllers\Admin\IsiNilaiController::class, 'ujian'])->name('ujian');
        Route::get('ujian/peserta', [\App\Http\Controllers\Asatid\UjianController::class, 'peserta'])->name('ujian.peserta');
        Route::post('ujian', [\App\Http\Controllers\Asatid\UjianController::class, 'simpanNilai'])->name('ujian.simpan');
    });
    // Penilaian > Ujian (tulis): pengaturan + nilai dari asatid (tab Ujian) + halaman Soal Ujian
    Route::controller(\App\Http\Controllers\Admin\UjianController::class)->prefix('penilaian')->name('penilaian.')->group(function () {
        Route::post('ujian', 'simpanUjian')->name('ujian.simpan');
        Route::delete('ujian/{ujian}', 'hapusUjian')->whereNumber('ujian')->name('ujian.hapus');
        Route::put('ujian/{ujian}/wajib', 'aturWajib')->whereNumber('ujian')->name('ujian.wajib'); // tombol X: ustadz tidak wajib mengumpulkan nilai
        Route::put('nilai-ujian/{nilai}', 'ubahNilai')->whereNumber('nilai')->name('nilai-ujian.ubah');
        Route::delete('nilai-ujian/{nilai}', 'hapusNilai')->whereNumber('nilai')->name('nilai-ujian.hapus');
        // Soal Ujian sekarang panel di tab Ujian; alamat lama diarahkan ke sana
        Route::get('soal-ujian', fn () => redirect()->route('admin.penilaian.kelas.index', ['tab' => 'ujian', 'panel' => 'soal']))->name('soal-ujian.index');
        Route::put('soal-ujian/{soal}', 'simpanSoal')->whereNumber('soal')->name('soal-ujian.simpan');
        Route::get('soal-ujian/{soal}/export', 'eksporSoal')->whereNumber('soal')->name('soal-ujian.export'); // Print / Word (soal disetujui)
        Route::delete('soal-ujian/{soal}', 'hapusSoal')->whereNumber('soal')->name('soal-ujian.hapus');
    });
    // Ujian lewat HP: kirim soal ke siswa, jawaban siswa, tugas mengoreksi soal (semua JSON, dipakai panel di tab Ujian).
    // Namanya di bawah penilaian.kelas.* supaya ikut izin menu "Kelas & Pelajaran" (Sistem > Role & Permission).
    Route::controller(\App\Http\Controllers\Admin\UjianHpController::class)->prefix('penilaian/ujian-hp')->name('penilaian.kelas.ujian-hp.')->group(function () {
        Route::get('/', 'data')->name('data');
        Route::get('siswa/{soal}', 'siswa')->whereNumber('soal')->name('siswa');
        Route::post('kirim/{soal}', 'kirim')->whereNumber('soal')->name('kirim');
        Route::post('tarik', 'tarik')->name('tarik');
        Route::get('jawaban/{ujianHp}', 'jawaban')->whereNumber('ujianHp')->name('jawaban');
        Route::post('tugas', 'kirimTugas')->name('tugas');
        Route::put('tugas/{tugas}', 'gantiUstadz')->whereNumber('tugas')->name('tugas.ganti');
    });
    // Penilaian Dakwah: Khitoba' & Khurujud Dakwah + Laporan Dakwah
    Route::controller(\App\Http\Controllers\Admin\PenilaianDakwahController::class)->group(function () {
        Route::get('penilaian/dakwah', 'index')->name('penilaian.dakwah.index');
        Route::post('penilaian/dakwah/pilihan', 'simpanPilihan')->name('penilaian.dakwah.pilihan');
        Route::delete('penilaian/dakwah/pilihan/{pilihan}', 'hapusPilihan')->whereNumber('pilihan')->name('penilaian.dakwah.pilihan.hapus');
        Route::post('penilaian/dakwah/nilai', 'simpanNilai')->name('penilaian.dakwah.nilai');
        Route::put('penilaian/dakwah/nilai/{nilai}', 'ubahNilai')->whereNumber('nilai')->name('penilaian.dakwah.nilai.ubah');
        Route::delete('penilaian/dakwah/nilai/{nilai}', 'hapusNilai')->whereNumber('nilai')->name('penilaian.dakwah.nilai.hapus');
        Route::get('laporan-dakwah', 'laporan')->name('laporan-dakwah.index');
    });
    // Laporan Kelulusan: hasil keputusan Lajnah (Istimaroh) + pemberitahuan WhatsApp ke santri
    Route::controller(\App\Http\Controllers\Admin\LaporanKelulusanController::class)->prefix('laporan-kelulusan')->name('laporan-kelulusan.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('pesan/{jenis}', 'simpanPesan')->whereIn('jenis', ['lulus', 'tidak'])->name('pesan');
        Route::post('{santri}/fonnte', 'kirimFonnte')->whereNumber('santri')->name('fonnte');
        Route::post('{santri}/wa', 'tandaiWa')->whereNumber('santri')->name('wa');
    });
    // Perizinan santri (yang terlambat kembali otomatis masuk catatan pelanggaran)
    Route::controller(\App\Http\Controllers\Admin\PerizinanController::class)->prefix('penilaian/perizinan')->name('penilaian.perizinan.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('jenis', 'simpanJenis')->name('jenis');
        Route::delete('jenis/{jenis}', 'hapusJenis')->whereNumber('jenis')->name('jenis.hapus');
        Route::post('/', 'simpan')->name('simpan');
        Route::put('{izin}', 'ubah')->whereNumber('izin')->name('ubah'); // Ubah izin
        Route::put('{izin}/kembali', 'kembali')->whereNumber('izin')->name('kembali');
        Route::post('pindai', 'pindai')->name('pindai'); // Pindai Kembali (kartu QR santri)
        Route::delete('{izin}', 'hapus')->whereNumber('izin')->name('hapus');
    });

    // Menu yang halamannya belum dibuat -> halaman umum "Dalam masa pembuatan" (daftarnya di App\Support\HalamanDalamPembuatan)
    foreach (\App\Support\HalamanDalamPembuatan::DAFTAR as $nama => $alamat) {
        Route::get($alamat, fn () => \App\Support\HalamanDalamPembuatan::tampil($nama))->name($nama);
    }

    // Sistem > Pengaturan: route-nya ada di routes/pengaturan.php
    // Route::resource('wali', AdminWaliController::class);
});


// Ganti bahasa tampilan (Indonesia / Arab) -> cookie "bahasa", lalu kembali ke halaman tadi
Route::get('bahasa/{kode}', function (string $kode) {
    return back()->withCookie(cookie()->forever('bahasa', $kode));
})->whereIn('kode', array_keys(\App\Http\Middleware\PilihBahasa::BAHASA))->name('bahasa');

// Lonceng notifikasi (admin, asatid, siswa): tandai dibaca / hapus
Route::post('notifikasi/status', [\App\Http\Controllers\NotifikasiController::class, 'status'])
    ->middleware('auth')->name('notifikasi.status');


require __DIR__ . '/psb.php';
require __DIR__ . '/asatid.php';
require __DIR__ . '/pengaturan.php';
require __DIR__ . '/sistem.php'; // Sistem > Role & Permission, Daftar User
require __DIR__ . '/keuangan.php'; // Keuangan > Buku Kas
require __DIR__ . '/landing.php'; // Landing Page > Pita Pengumuman

// Formulir pendaftaran admin (publik, hanya bisa dibuka lewat link khusus dari halaman Data Admin)
Route::get('daftar-admin/{kode}', [\App\Http\Controllers\PendaftaranAdminController::class, 'create'])->name('pendaftaran-admin.daftar');
Route::post('daftar-admin/{kode}', [\App\Http\Controllers\PendaftaranAdminController::class, 'store'])->middleware('throttle:200,1')->name('pendaftaran-admin.store');
Route::get('daftar-admin-sukses/{nomor}', [\App\Http\Controllers\PendaftaranAdminController::class, 'sukses'])->name('pendaftaran-admin.sukses');
