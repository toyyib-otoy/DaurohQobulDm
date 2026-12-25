<?php

use App\Http\Controllers\Asatid\AbsensiController;
use App\Http\Controllers\Asatid\AsatidDashboardController;
use App\Http\Controllers\Asatid\PendaftaranAsatidController;
use App\Http\Controllers\Asatid\PenilaianController;
use Illuminate\Support\Facades\Route;

/* Dimuat dari routes/web.php:  require __DIR__ . '/asatid.php'; */

// ===== PUBLIK: formulir pendaftaran asatid (hanya lewat link khusus dari admin) =====
Route::prefix('asatid')->name('asatid.')->group(function () {
    Route::get('/daftar/{kode}', [PendaftaranAsatidController::class, 'create'])->name('daftar');
    Route::post('/daftar/{kode}', [PendaftaranAsatidController::class, 'store'])->middleware('throttle:20,1')->name('store');
    Route::get('/sukses/{nomor}', [PendaftaranAsatidController::class, 'sukses'])->name('sukses');
});

// ===== ASATID: akun asatid (login lewat halaman login yang sama) =====
Route::prefix('asatid')->name('asatid.')->middleware(['auth', 'peran:asatid'])->group(function () {
    Route::get('/beranda', [AsatidDashboardController::class, 'index'])->name('dashboard');
    Route::get('/profil', [AsatidDashboardController::class, 'profil'])->name('profil');
    Route::get('/ganti-password', [AsatidDashboardController::class, 'gantiPassword'])->name('ganti-password');
    Route::post('/ganti-password', [AsatidDashboardController::class, 'simpanGantiPassword'])->middleware('throttle:10,1')->name('ganti-password.simpan');
    Route::get('/jadwal', [AsatidDashboardController::class, 'jadwal'])->name('jadwal');
    Route::get('/jadwal/pengingat', [AsatidDashboardController::class, 'jadwalPengingat'])->name('jadwal.pengingat'); // pengingat ganti pelajaran
    Route::get('/tanda-pelajaran', [AsatidDashboardController::class, 'cekTanda'])->name('tanda.cek'); // tanda dari admin (tiap 20 detik)
    Route::post('/tanda-pelajaran/{id}/lihat', [AsatidDashboardController::class, 'lihatTanda'])->whereNumber('id')->name('tanda.lihat');
    // Penilaian: menu + Nilai Harian/Ujian Lisan/Ujian (menyusul) + Catatan (pencapaian / pelanggaran)
    Route::controller(PenilaianController::class)->prefix('penilaian')->group(function () {
        Route::get('/', 'index')->name('penilaian');
        Route::get('/harian', 'harian')->name('penilaian.harian');
        Route::get('/harian/peserta', 'pesertaHarian')->name('penilaian.harian.peserta');
        Route::post('/harian', 'simpanHarian')->middleware('throttle:120,1')->name('penilaian.harian.simpan');
        Route::get('/lisan', 'lisan')->name('penilaian.lisan');
        Route::post('/lisan', 'simpanLisan')->middleware('throttle:120,1')->name('penilaian.lisan.simpan');
        Route::get('/ujian', 'ujian')->name('penilaian.ujian'); // Ujian Akhir: tombol Ujian Manual & Ujian lewat HP
        Route::get('/ujian/manual', 'ujianManual')->name('penilaian.ujian.manual'); // Ujian Manual: tombol Isi Nilai Manual & Koreksi dengan Scan
        // Ujian (tulis): Nilai Ujian + kirim / hapus soal (Asatid\UjianController). Halaman Soal Ujian ada di menu sendiri (/asatid/soal-ujian).
        Route::controller(\App\Http\Controllers\Asatid\UjianController::class)->prefix('ujian')->name('penilaian.ujian.')->group(function () {
            Route::get('/soal', fn () => redirect()->route('asatid.soal-ujian'))->name('soal'); // alamat lama
            Route::post('/soal', 'simpanSoal')->middleware('throttle:60,1')->name('soal.simpan');
            Route::delete('/soal/{id}', 'hapusSoal')->whereNumber('id')->name('soal.hapus');
            Route::get('/nilai', 'nilai')->name('nilai');
            Route::get('/nilai/peserta', 'peserta')->name('nilai.peserta');
            Route::post('/nilai', 'simpanNilai')->middleware('throttle:120,1')->name('nilai.simpan');
        });
        // Koreksi dengan Scan: lembar jawaban kertas difoto, lalu dikoreksi seperti Tugas Mengoreksi Soal. {ujian} = id ujian_hp (salinan soal & kunci).
        Route::controller(\App\Http\Controllers\Asatid\KoreksiScanController::class)->prefix('ujian/scan')->name('penilaian.ujian.scan')->whereNumber(['ujian', 'kelas', 'scan'])->group(function () {
            Route::get('/', 'index');                                                                                                    // asatid.penilaian.ujian.scan
            Route::get('/peserta', 'peserta')->name('.peserta');                                                                         // JSON
            Route::post('/foto', 'simpanFoto')->middleware('throttle:120,1,scan-foto')->name('.foto');
            Route::get('/foto/{scan}/{nama}', 'foto')->name('.foto.lihat');                                                              // file foto, hanya untuk ustadz pengajarnya
            Route::delete('/foto/{scan}/{nama}', 'hapusFoto')->middleware('throttle:120,1,scan-foto')->name('.foto.hapus');
            Route::get('/{ujian}/{kelas}', 'koreksi')->name('.koreksi');
            Route::get('/{ujian}/{kelas}/siswa/{scan}', 'siswa')->name('.siswa');                                                        // JSON
            Route::post('/{ujian}/{kelas}/siswa/{scan}', 'simpan')->middleware('throttle:120,1')->name('.simpan');
            Route::post('/{ujian}/{kelas}/siswa/{scan}/usulan', 'usulan')->middleware('throttle:240,1,scan-usulan')->name('.usulan');    // JSON, setiap jawaban diubah
            Route::post('/{ujian}/{kelas}/selesai', 'selesai')->middleware('throttle:30,1')->name('.selesai');
        });
        // Tugas Mengoreksi Soal: jawaban ujian lewat HP yang dikirim admin (Penilaian > Kelas & Pelajaran > Ujian > Jawaban Siswa)
        Route::controller(\App\Http\Controllers\Asatid\TugasKoreksiController::class)->prefix('tugas-koreksi')->name('penilaian.tugas-koreksi')->group(function () {
            Route::get('/', 'index');                                                                                                    // asatid.penilaian.tugas-koreksi
            Route::get('/{tugas}', 'koreksi')->whereNumber('tugas')->name('.koreksi');
            Route::get('/{tugas}/siswa/{peserta}', 'siswa')->whereNumber(['tugas', 'peserta'])->name('.siswa');                          // JSON
            Route::post('/{tugas}/siswa/{peserta}', 'simpan')->whereNumber(['tugas', 'peserta'])->middleware('throttle:120,1')->name('.simpan');
            Route::post('/{tugas}/selesai', 'selesai')->whereNumber('tugas')->middleware('throttle:30,1')->name('.selesai');
        });
        Route::get('/kelas/{bagian}', 'kelas')->whereIn('bagian', PenilaianController::BAGIAN_KELAS)->name('penilaian.kelas');
        Route::get('/catatan', 'catatan')->name('penilaian.catatan');
        Route::post('/catatan', 'simpan')->middleware('throttle:60,1')->name('penilaian.catatan.simpan');
        Route::delete('/catatan/{id}', 'hapus')->whereNumber('id')->name('penilaian.catatan.hapus');
    });
    // Soal Ujian (menu di beranda): tab Buat Soal + tab Soal Disetujui (?tab=buat|disetujui)
    Route::get('/soal-ujian', [\App\Http\Controllers\Asatid\UjianController::class, 'soal'])->name('soal-ujian');
    // Hafalan: setoran hafalan santri per kitab (hasilnya masuk ke Admin > Akademik > Hafalan)
    Route::controller(\App\Http\Controllers\Asatid\HafalanController::class)->prefix('hafalan')->name('hafalan')->group(function () {
        Route::get('/', 'index');                                                    // asatid.hafalan
        Route::get('/peserta', 'peserta')->name('.peserta');                         // JSON
        Route::get('/riwayat', 'riwayat')->name('.riwayat');                         // JSON
        Route::post('/', 'simpan')->middleware('throttle:120,1')->name('.simpan');
        Route::post('/selesai', 'selesai')->middleware('throttle:60,1')->name('.selesai');
        Route::delete('/{hafalan}', 'hapus')->whereNumber('hafalan')->name('.hapus');
    });
    Route::get('/pesan', [AsatidDashboardController::class, 'pesan'])->name('pesan'); // Pesan dari Admin
    Route::get('/pesan-saya', [AsatidDashboardController::class, 'pesanSaya'])->name('pesan-saya'); // Pesan untuk Admin
    // Tulis Berita (masuk ke Admin > Landing Page > Berita > Kotak Masuk)
    Route::get('/berita', [AsatidDashboardController::class, 'berita'])->name('berita');
    Route::post('/berita', [AsatidDashboardController::class, 'simpanBerita'])->middleware('throttle:20,1')->name('berita.simpan');
    Route::post('/berita/{berita:id}', [AsatidDashboardController::class, 'ubahBerita'])->middleware('throttle:20,1')->name('berita.ubah');
    Route::delete('/berita/{berita:id}', [AsatidDashboardController::class, 'hapusBerita'])->name('berita.hapus');
    // Kirim Foto (masuk ke Admin > Landing Page > Galeri Foto > Kotak Masuk)
    Route::get('/foto', [AsatidDashboardController::class, 'foto'])->name('foto');
    Route::post('/foto', [AsatidDashboardController::class, 'simpanFoto'])->middleware('throttle:20,1')->name('foto.simpan');
    Route::post('/foto/{album}', [AsatidDashboardController::class, 'ubahFoto'])->whereNumber('album')->middleware('throttle:20,1')->name('foto.ubah');
    Route::delete('/foto/{album}', [AsatidDashboardController::class, 'hapusFoto'])->whereNumber('album')->name('foto.hapus');
    Route::post('/pesan-saya', [AsatidDashboardController::class, 'kirimPesan'])->middleware('throttle:10,1')->name('pesan-saya.kirim');
    Route::get('/peserta', [AsatidDashboardController::class, 'peserta'])->name('peserta');
    Route::get('/peserta/{siswa}', [AsatidDashboardController::class, 'pesertaShow'])->whereNumber('siswa')->name('peserta.show');

    // Absensi peserta (kelas & kegiatan)
    Route::controller(AbsensiController::class)->prefix('absensi')->group(function () {
        Route::get('/', 'index')->name('absensi');
        Route::get('/kelas', 'kelas')->name('absensi.kelas');
        Route::get('/kelas/peserta', 'pesertaKelas')->name('absensi.kelas.peserta');
        Route::post('/kelas', 'simpanKelas')->name('absensi.kelas.simpan');
        Route::get('/kegiatan', 'kegiatan')->name('absensi.kegiatan');
        Route::post('/kegiatan', 'mulaiKegiatan')->name('absensi.kegiatan.mulai');
        Route::get('/kegiatan/{absensi}', 'catatKegiatan')->name('absensi.kegiatan.catat');
        Route::post('/kegiatan/{absensi}/catat', 'simpanCatatan')->name('absensi.kegiatan.simpan');
        Route::get('/kegiatan/{absensi}/status', 'statusKegiatan')->name('absensi.kegiatan.status'); // pembaruan otomatis (dicatat bersama)
        Route::post('/kegiatan/{absensi}/selesai', 'selesaiKegiatan')->name('absensi.kegiatan.selesai');
        Route::get('/{absensi}', 'show')->whereNumber('absensi')->name('absensi.show');
        Route::delete('/{absensi}', 'destroy')->whereNumber('absensi')->name('absensi.destroy');
    });

    Route::post('/keluar', [AsatidDashboardController::class, 'logout'])->name('logout');
});
