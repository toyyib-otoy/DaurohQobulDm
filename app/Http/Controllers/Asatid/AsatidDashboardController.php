<?php

namespace App\Http\Controllers\Asatid;

use App\Http\Controllers\Concerns\BeritaSaya;
use App\Http\Controllers\Concerns\FotoSaya;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\PendaftaranAsatid;
use App\Models\PendaftaranSiswa;
use App\Models\BulanAjaran;
use App\Models\JadwalMengajar;
use App\Models\PesanAsatid;
use App\Models\TandaPelajaran;
use App\Models\WaktuPelajaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman-halaman akun asatid (role "asatid").
 * Beranda berisi kartu menu; tiap kartu membuka halamannya sendiri.
 * Semua halaman memakai layout resources/views/layouts/asatid.blade.php.
 */
class AsatidDashboardController extends Controller
{
    use BeritaSaya; // menu Tulis Berita (berita/tulis.blade.php)
    use FotoSaya;   // menu Kirim Foto (galeri/kirim.blade.php)

    /** Beranda: kartu menu */
    public function index()
    {
        return $this->tampil('asatid.dashboard', [
            'jumlahPeserta' => PendaftaranSiswa::where('status', PendaftaranSiswa::DITERIMA)->count(),
            // Jumlah jam mengajar per minggu (Akademik > Jadwal Mengajar, bulan aktif)
            'jumlahJam'     => self::jadwalSaya()->count(),
            'jumlahPesanBaru' => PesanAsatid::jumlahBaru(Auth::id()),
            'jumlahPesanSaya' => PesanAsatid::where('user_id', Auth::id())->dariAsatid()->count(),
            'jumlahSoalDisetujui' => \App\Models\SoalUjian::where('status', \App\Models\SoalUjian::DISETUJUI)->count(), // kartu Soal Ujian
        ]);
    }

    public function profil()
    {
        return $this->tampil('asatid.profil');
    }

    /** Menu "Ganti Password": asatid mengganti password sendiri (butuh password lama) */
    public function gantiPassword()
    {
        return $this->tampil('asatid.ganti-password');
    }

    public function simpanGantiPassword(Request $request)
    {
        \App\Support\GantiPasswordSendiri::simpan($request, PendaftaranAsatid::where('user_id', Auth::id())->first());

        return redirect()->route('asatid.ganti-password')->with('password_diganti', true);
    }

    /** Daftar peserta (santri yang sudah diterima), bisa dicari & disaring per kelas */
    public function peserta(Request $request)
    {
        $peserta = PendaftaranSiswa::query()
            ->with(['kelasMaster', 'kamarMaster'])
            ->where('status', PendaftaranSiswa::DITERIMA)
            // Cari nama Latin / nama Arab / nomor (tulisan Arab boleh beda harakat & bentuk huruf, lihat TeksCari)
            ->cari($request->q, ['nama_lengkap', 'nama_lengkap_arab', 'nomor_pendaftaran'])
            ->when($request->kelas, fn ($q, $k) => $q->where('kelas_id', $k))
            ->orderBy('nama_lengkap')
            ->paginate(12)
            ->withQueryString();

        $kelasList = Kelas::where('is_active', true)->ordered()->get(['id', 'nama']);

        return $this->tampil('asatid.peserta', compact('peserta', 'kelasList'));
    }

    /** Detail lengkap satu peserta, hanya untuk dilihat (tidak bisa diubah) */
    public function pesertaShow(PendaftaranSiswa $siswa)
    {
        abort_unless($siswa->status === PendaftaranSiswa::DITERIMA, 404);

        $siswa->load(['kelasMaster', 'kamarMaster']);

        // Rekap absensi peserta ini: ['hadir' => 3, 'terlambat' => 1, ...]
        $jumlah = \App\Models\AbsensiDetail::where('pendaftaran_siswa_id', $siswa->id)
            ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $absensi = collect(\App\Models\Absensi::STATUS)->map(fn ($s, $k) => (int) ($jumlah[$k] ?? 0))->all();

        return $this->tampil('asatid.peserta-detail', compact('siswa', 'absensi'));
    }

    public function jadwal()
    {
        return $this->tampil('asatid.jadwal', [
            'bulan'     => BulanAjaran::aktif(),
            'jadwal'    => self::jadwalSaya()->load(['kelas', 'kitab.bidangIlmu', 'waktu']),
            'jamList'   => WaktuPelajaran::where('is_active', true)->ordered()->get(),
        ]);
    }

    /** GET /asatid/jadwal/pengingat — JSON jadwal seminggu untuk pengingat ganti pelajaran (diperbarui tiap 30 menit) */
    public function jadwalPengingat(): JsonResponse
    {
        return response()->json(['jadwal' => self::dataPengingat()]);
    }

    /** GET /asatid/tanda-pelajaran — tanda ganti pelajaran dari admin yang belum dilihat (dicek tiap 20 detik) */
    public function cekTanda(): JsonResponse
    {
        $t = TandaPelajaran::with(['jadwal.kelas:id,nama', 'jadwal.kitab:id,nama', 'jadwal.waktu'])
            ->where('user_id', Auth::id())
            ->whereDate('tanggal', now('Asia/Jakarta')->toDateString())
            ->whereNull('dilihat_at')
            ->latest('dikirim_at')->first();

        if (! $t || ! $t->jadwal) {
            return response()->json(['tanda' => null]);
        }
        $j = $t->jadwal;

        // Jenis pesan menurut jam saat admin mengirim tanda:
        // habis = jam pelajaran guru sudah lewat, sekarang = sedang berjalan, ganti = belum mulai (pergantian pelajaran)
        $jamKirim = ($t->dikirim_at ?? now())->copy()->setTimezone('Asia/Jakarta')->format('H:i');
        $mulai = $j->waktu?->jam_mulai ? substr($j->waktu->jam_mulai, 0, 5) : null;
        $selesai = $j->waktu?->jam_selesai ? substr($j->waktu->jam_selesai, 0, 5) : null;
        $jenis = match (true) {
            $selesai && $jamKirim >= $selesai => 'habis',
            $mulai && $jamKirim >= $mulai     => 'sekarang',
            default                           => 'ganti',
        };

        return response()->json(['tanda' => [
            'id'      => $t->id,
            'jenis'   => $jenis,
            'kunci'   => $t->id . ':' . $t->dikirim_at?->timestamp, // dikirim ulang = muncul lagi
            'jam'     => $j->waktu?->nama,
            'mulai'   => $j->waktu?->jam_mulai,
            'selesai' => $j->waktu?->jam_selesai,
            'kelas'   => $j->kelas?->nama,
            'kitab'   => $j->kitab?->nama,
            'absen'   => route('asatid.absensi.kelas', array_filter([
                'kelas_id' => $j->kelas_id, 'kitab_id' => $j->kitab_id, 'waktu_pelajaran_id' => $j->waktu_pelajaran_id,
            ])),
        ]]);
    }

    /** POST /asatid/tanda-pelajaran/{id}/lihat — guru sudah melihat tanda (admin melihat "Dilihat guru") */
    public function lihatTanda(string $id): JsonResponse
    {
        // Admin yang sedang "Masuk sebagai" guru tidak mengubah status
        if (! \App\Support\MasukSebagai::aktif()) {
            TandaPelajaran::where('user_id', Auth::id())->whereKey($id)->whereNull('dilihat_at')->update(['dilihat_at' => now()]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Jadwal mengajar guru yang login (bulan aktif) untuk pengingat ganti pelajaran
     * (partials asatid/partials/pengingat-pelajaran): hari, jam mulai/selesai, kelas, kitab, alamat "Absen sekarang".
     */
    public static function dataPengingat(): array
    {
        return self::jadwalSaya()->load(['kelas:id,nama', 'kitab:id,nama', 'waktu'])
            ->filter(fn ($j) => $j->waktu?->jam_mulai)
            ->map(fn ($j) => [
                'id'      => $j->id,
                'hari'    => $j->hari, // 1 = Senin ... 7 = Ahad
                'mulai'   => $j->waktu->jam_mulai,
                'selesai' => $j->waktu->jam_selesai,
                'jam'     => $j->waktu->nama,
                'kelas'   => $j->kelas?->nama,
                'kitab'   => $j->kitab?->nama,
                'absen'   => route('asatid.absensi.kelas', array_filter([
                    'kelas_id' => $j->kelas_id, 'kitab_id' => $j->kitab_id, 'waktu_pelajaran_id' => $j->waktu_pelajaran_id,
                ])),
            ])->values()->all();
    }

    /** Pesan dari Admin (kotak masuk). Pesan yang tampil otomatis ditandai sudah dibaca. */
    public function pesan()
    {
        $pesan = PesanAsatid::with('pengirim:id,name')->where('user_id', Auth::id())->dariAdmin()->latest('id')->paginate(15);

        $baru = $pesan->getCollection()->whereNull('dibaca_at')->pluck('id');
        // Saat admin "Masuk sebagai" (hanya melihat), pesan tidak ditandai dibaca
        if ($baru->isNotEmpty() && ! \App\Support\MasukSebagai::aktif()) {
            PesanAsatid::whereIn('id', $baru)->update(['dibaca_at' => now()]);
        }

        return $this->tampil('asatid.pesan', ['pesan' => $pesan, 'idBaru' => $baru->all()]);
    }

    /** Pesan untuk Admin: tulis pesan + riwayat pesan beserta balasan admin */
    public function pesanSaya()
    {
        $pesan = PesanAsatid::where('user_id', Auth::id())->dariAsatid()->with('balasan')->latest('id')->paginate(10);

        return $this->tampil('asatid.pesan-saya', compact('pesan'));
    }

    public function kirimPesan(Request $request)
    {
        $data = $request->validate([
            'judul' => ['nullable', 'string', 'max:150'],
            'isi'   => ['required', 'string', 'max:2000'],
        ], ['isi.required' => __('Tulis pesan Anda terlebih dahulu.'), 'isi.max' => __('Pesan maksimal 2000 karakter.')]);

        PesanAsatid::create($data + ['user_id' => Auth::id(), 'dari' => PesanAsatid::DARI_ASATID]);

        return redirect()->route('asatid.pesan-saya')->with('success', __('Pesan terkirim ke admin. Balasan akan muncul di halaman ini.'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /** Data yang dipakai semua halaman asatid (profil singkat + notifikasi) */
    private function tampil(string $view, array $data = [])
    {
        $user = Auth::user();
        $asatid = PendaftaranAsatid::where('user_id', $user->id)->first();

        return view($view, $data + [
            'user'    => $user,
            'asatid'  => $asatid,
            'notif'   => self::notifikasi($asatid),
        ]);
    }

    /**
     * Notifikasi untuk asatid (lonceng di kanan atas).
     * Dihitung dari data yang ada, jadi hilang sendiri kalau sudah tidak relevan.
     */
    /** Jadwal mengajar milik asatid yang login, di bulan ajaran aktif */
    public static function jadwalSaya()
    {
        $bulan = BulanAjaran::aktif();

        return $bulan
            ? JadwalMengajar::where('bulan_ajaran_id', $bulan->id)->where('user_id', Auth::id())->get()
            : new \Illuminate\Database\Eloquent\Collection(); // tetap koleksi Eloquent agar ->load() tidak error
    }

    public static function notifikasi(?PendaftaranAsatid $asatid): array
    {
        $items = [];

        // Pesan dari admin yang belum dibaca (paling atas)
        if ($pesanBaru = PesanAsatid::jumlahBaru(Auth::id())) {
            $items[] = [
                'kunci' => 'pesan_admin:' . PesanAsatid::where('user_id', Auth::id())->dariAdmin()->belumDibaca()->max('id'),
                'teks'  => __('Ada :n pesan baru dari admin', ['n' => "<b>{$pesanBaru}</b>"]),
                'ket'   => __('Buka Pesan dari Admin'),
                'url'   => route('asatid.pesan'),
                'warna' => 'bg-violet-50 text-violet-600 ring-violet-100',
                'ikon'  => 'M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75',
            ];
        }

        // Tugas mengoreksi soal ujian (jawaban dari HP) yang belum selesai
        $tugas = \App\Models\TugasKoreksi::untukUstadz(Auth::id())->pluck('id');
        if ($n = $tugas->count()) {
            $items[] = [
                'kunci' => 'tugas_koreksi:' . $n . ':' . $tugas->max(),
                'teks'  => __('Ada :n tugas mengoreksi soal dari admin', ['n' => "<b>{$n}</b>"]),
                'ket'   => __('Buka Tugas Mengoreksi Soal'),
                'url'   => route('asatid.penilaian.tugas-koreksi'),
                'warna' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
                'ikon'  => 'M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z',
            ];
        }

        // Peserta baru yang diterima 7 hari terakhir
        $baru = PendaftaranSiswa::where('status', PendaftaranSiswa::DITERIMA)
            ->where('diproses_at', '>=', now()->subDays(7))->count();
        if ($baru > 0) {
            $items[] = [
                'kunci' => 'peserta_baru:' . $baru . ':' . PendaftaranSiswa::where('status', PendaftaranSiswa::DITERIMA)->max('id'),
                'teks'  => __(':n peserta baru diterima minggu ini', ['n' => "<b>{$baru}</b>"]),
                'ket'   => __('Lihat di Daftar Peserta'),
                'url'   => route('asatid.peserta'),
                'warna' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
                'ikon'  => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
            ];
        }

        // Catatan dari admin saat menerima pendaftaran
        if ($asatid?->catatan_admin) {
            $items[] = [
                'kunci' => 'catatan_admin:' . crc32($asatid->catatan_admin),
                'teks'  => __('Catatan dari admin') . ': <b>' . \App\Support\TeksAman::e(\Illuminate\Support\Str::limit($asatid->catatan_admin, 80)) . '</b>',
                'ket'   => optional($asatid->diproses_at)->locale(app()->getLocale())->diffForHumans(),
                'url'   => route('asatid.profil'),
                'warna' => 'bg-amber-50 text-amber-600 ring-amber-100',
                'ikon'  => 'M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z',
            ];
        }

        // Jadwal mengajar (Akademik > Jadwal Mengajar, bulan aktif)
        $jadwal = self::jadwalSaya();
        $hariIni = $jadwal->where('hari', now('Asia/Jakarta')->dayOfWeekIso)->count();
        $items[] = [
            'kunci' => 'jadwal:' . now('Asia/Jakarta')->toDateString() . ':' . ($jadwal->isEmpty() ? 'kosong' : $hariIni), // muncul lagi tiap hari
            'teks'  => $jadwal->isEmpty()
                ? __('Jadwal mengajar Anda belum diatur oleh admin')
                : ($hariIni ? __('Hari ini Anda mengajar :n jam', ['n' => "<b>{$hariIni}</b>"]) : __('Hari ini tidak ada jadwal mengajar')),
            'ket'   => __('Lihat Jadwal Pelajaran'),
            'url'   => route('asatid.jadwal'),
            'warna' => 'bg-sky-50 text-sky-600 ring-sky-100',
            'ikon'  => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
        ];

        // Pelajaran yang sedang berlangsung / berikutnya hari ini (pengingat ganti pelajaran)
        if ($p = self::pelajaranSekarang($jadwal)) {
            $j = $p['jadwal'];
            $judul = e(trim(($j->waktu?->nama ?? '') . ' · ' . ($j->kelas?->nama ?? '-') . ' · ' . ($j->kitab?->nama ?? '-'), ' ·'));
            $items[] = [
                'kunci' => 'pelajaran:' . now('Asia/Jakarta')->toDateString() . ':' . $j->id . ':' . ($p['sekarang'] ? 'sekarang' : 'berikut'),
                'teks'  => ($p['sekarang'] ? __('Sekarang') : __('Berikutnya')) . ': ' . "<b>{$judul}</b>",
                'ket'   => $p['sekarang']
                    ? __('Pukul') . ' ' . $j->waktu->jam_mulai . ($j->waktu->jam_selesai ? '–' . $j->waktu->jam_selesai : '') . ' · ' . __('ketuk untuk absen')
                    : __('Mulai pukul') . ' ' . $j->waktu->jam_mulai,
                'url'   => route('asatid.absensi.kelas', array_filter(['kelas_id' => $j->kelas_id, 'kitab_id' => $j->kitab_id, 'waktu_pelajaran_id' => $j->waktu_pelajaran_id])),
                'warna' => 'bg-amber-50 text-amber-600 ring-amber-100',
                'ikon'  => 'M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0',
            ];
        }

        return $items;
    }

    /** Pelajaran hari ini (jam WIB) yang sedang berlangsung, atau kalau tidak ada: yang berikutnya. Null = tidak ada lagi. */
    private static function pelajaranSekarang($jadwal): ?array
    {
        $sekarang = now('Asia/Jakarta');
        $jam = $sekarang->format('H:i');
        $hariIni = $jadwal->where('hari', $sekarang->dayOfWeekIso)->load(['kelas:id,nama', 'kitab:id,nama', 'waktu'])
            ->filter(fn ($j) => $j->waktu?->jam_mulai)->sortBy(fn ($j) => $j->waktu->jam_mulai)->values();

        $jalan = $hariIni->first(fn ($j) => $j->waktu->jam_mulai <= $jam && $jam < ($j->waktu->jam_selesai ?: '23:59'));
        if ($jalan) {
            return ['jadwal' => $jalan, 'sekarang' => true];
        }
        $berikut = $hariIni->first(fn ($j) => $j->waktu->jam_mulai > $jam);

        return $berikut ? ['jadwal' => $berikut, 'sekarang' => false] : null;
    }

    /** Penulis untuk menu Tulis Berita (trait BeritaSaya) */
    protected function penulisBerita(): array
    {
        $asatid = PendaftaranAsatid::where('user_id', Auth::id())->first();

        return \App\Support\TulisBerita::penulis(Auth::user(), $asatid?->nama_lengkap, $asatid?->foto_url);
    }
}
