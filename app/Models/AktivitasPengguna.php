<?php

namespace App\Models;

use App\Support\MasukSebagai;
use App\Support\SesiAplikasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Catatan aktivitas asatid & siswa: masuk/keluar (LoginController, event Logout) dan semua simpan/ubah/hapus
 * (Middleware\CatatAktivitas). Tampil di lonceng admin (NotifikasiAdmin: aktivitas_asatid / aktivitas_siswa)
 * dan halaman Sistem > Aktivitas Pengguna (admin/aktivitas).
 * Mode "Masuk sebagai" (admin melihat dasbor asatid/siswa) TIDAK dicatat.
 */
class AktivitasPengguna extends Model
{
    protected $connection = 'pusat';
    protected $table = 'aktivitas_pengguna';
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'peran', 'nama', 'aksi', 'url', 'ip', 'sesi'];

    /** Peran yang dicatat */
    public const PERAN = ['asatid', 'siswa'];

    /** Awal kalimat saat siswa meninggalkan halaman ujian (Siswa\SoalUjianController); ditandai merah di Aktivitas Pengguna */
    public const KELUAR_UJIAN = 'keluar dari halaman ujian';

    /** Awal kalimat saat halaman ujian menangkap tanda screenshot; juga ditandai merah */
    public const SCREENSHOT = 'diduga mengambil screenshot saat ujian';

    /** Nama rute (asatid.* / siswa.*) yang mengubah data => kalimat aktivitas. Rute lain: kalimat umum. */
    public const AKSI = [
        'asatid.absensi.kegiatan.mulai'      => 'memulai absensi kegiatan',
        'asatid.absensi.kegiatan.simpan'     => 'mencatat absensi kegiatan',
        'asatid.absensi.kegiatan.selesai'    => 'menutup absensi kegiatan',
        'asatid.absensi.kelas.simpan'        => 'menyimpan absensi kelas',
        'asatid.absensi.destroy'             => 'menghapus absensi',
        'asatid.ganti-password.simpan'       => 'mengganti password',
        'asatid.hafalan.simpan'              => 'menyimpan setoran hafalan',
        'asatid.hafalan.selesai'             => 'menandai hafalan selesai',
        'asatid.hafalan.hapus'               => 'menghapus setoran hafalan',
        'asatid.penilaian.catatan.simpan'    => 'menyimpan catatan santri',
        'asatid.penilaian.catatan.hapus'     => 'menghapus catatan santri',
        'asatid.penilaian.harian.simpan'     => 'menyimpan nilai harian',
        'asatid.penilaian.lisan.simpan'      => 'menyimpan nilai ujian lisan',
        'asatid.penilaian.ujian.nilai.simpan' => 'menyimpan nilai ujian',
        'asatid.penilaian.ujian.soal.simpan' => 'menyimpan soal ujian',
        'asatid.penilaian.ujian.soal.hapus'  => 'menghapus soal ujian',
        'asatid.penilaian.ujian.scan.foto'       => 'memfoto lembar jawaban ujian',
        'asatid.penilaian.ujian.scan.foto.hapus' => 'menghapus foto lembar jawaban ujian',
        'asatid.penilaian.ujian.scan.simpan'     => 'menyimpan koreksi lembar jawaban ujian',
        'asatid.penilaian.ujian.scan.selesai'    => 'mengirim nilai koreksi lembar jawaban ke admin',
        'asatid.penilaian.tugas-koreksi.simpan'  => 'menyimpan koreksi jawaban ujian',
        'asatid.penilaian.tugas-koreksi.selesai' => 'mengirim nilai koreksi ujian ke admin',
        'asatid.pesan-saya.kirim'            => 'mengirim pesan ke admin',
        'asatid.tanda.lihat'                 => 'melihat tanda ganti pelajaran',
        'siswa.ganti-password.simpan'        => 'mengganti password',
        'siswa.pesan-saya.kirim'             => 'mengirim pesan ke admin',
        'asatid.berita.simpan'               => 'mengirim berita ke admin',
        'asatid.berita.ubah'                 => 'mengubah berita',
        'asatid.berita.hapus'                => 'menghapus berita',
        'siswa.berita.simpan'                => 'mengirim berita ke admin',
        'siswa.berita.ubah'                  => 'mengubah berita',
        'siswa.berita.hapus'                 => 'menghapus berita',
    ];

    /** Kalimat selain AKSI yang disimpan di kolom aksi; :judul, :ke & :tanda = bagian yang berubah-ubah */
    public const KALIMAT = [
        'masuk (login)',
        'keluar (logout)',
        'memulai ujian :judul (percobaan ke-:ke)',
        'mengirim jawaban ujian :judul (percobaan ke-:ke)',
        self::KELUAR_UJIAN . ' :judul sebelum selesai (percobaan ke-:ke), harus mulai dari awal',
        self::SCREENSHOT . ' :judul (percobaan ke-:ke): :tanda',
    ];

    /** Awal kalimat umum: "menyimpan data (nama.rute)" */
    public const KALIMAT_UMUM = ['menghapus data', 'mengubah data', 'menyimpan data'];

    /**
     * Kalimat aktivitas dalam bahasa yang sedang dipakai. Di database selalu tersimpan bahasa Indonesia.
     * Terjemahannya diisi di Sistem > Pengaturan > Bahasa (Admin — Sistem).
     */
    public function aksiTampil(): string
    {
        $aksi = (string) $this->aksi;
        if (app()->getLocale() === 'id') {
            return $aksi;
        }

        // "menyimpan data (nama.rute)"
        if (preg_match('/^(' . implode('|', self::KALIMAT_UMUM) . ')( \(.+\))?$/u', $aksi, $c)) {
            return __($c[1]) . ($c[2] ?? '');
        }

        // Kalimat ujian: ambil judul, percobaan & tanda, lalu pasang di terjemahannya
        foreach (self::KALIMAT as $kalimat) {
            $pola = strtr(preg_quote($kalimat, '/'), ['\:judul' => '(?<judul>.+)', '\:ke' => '(?<ke>\d+)', '\:tanda' => '(?<tanda>.+)']);
            if (str_contains($kalimat, ':judul') && preg_match('/^' . $pola . '$/u', $aksi, $c)) {
                return __($kalimat, [
                    'judul' => $c['judul'],
                    'ke'    => $c['ke'],
                    'tanda' => __($c['tanda'] ?? ''),
                ]);
            }
        }

        return __($aksi);
    }

    public function scopeTerbaru(Builder $q): Builder
    {
        return $q->orderByDesc('id');
    }

    /** Catat satu aktivitas akun asatid/siswa (diam-diam gagal supaya aplikasi tidak ikut error). */
    public static function catat(?User $user, string $aksi, ?string $url = null): void
    {
        if (! $user || ! in_array($user->role, self::PERAN, true) || MasukSebagai::aktif()) {
            return;
        }

        try {
            static::create([
                'user_id' => $user->id,
                'peran'   => $user->role,
                'nama'    => $user->name,
                'aksi'    => mb_substr($aksi, 0, 255),
                'url'     => $url ? mb_substr($url, 0, 500) : null,
                'ip'      => request()?->ip(),
                'sesi'    => SesiAplikasi::aktif()?->nama,
            ]);
        } catch (\Throwable $e) {
            report($e); // mis. tabel belum dimigrasi
        }
    }

    /** Kalimat aktivitas dari nama rute */
    public static function aksiDariRute(?string $rute, string $metode): string
    {
        if ($rute && isset(self::AKSI[$rute])) {
            return self::AKSI[$rute];
        }

        return match ($metode) {
            'DELETE' => 'menghapus data',
            'PUT', 'PATCH' => 'mengubah data',
            default => 'menyimpan data',
        } . ($rute ? ' (' . $rute . ')' : '');
    }
}
