<?php

namespace App\Support;

use App\Models\Kamar;
use App\Models\PendaftaranAdmin;
use App\Models\PendaftaranAsatid;
use App\Models\PendaftaranSiswa;
use App\Models\Pengaturan;
use Illuminate\Support\Facades\Route;

/**
 * Notifikasi untuk admin (ikon lonceng di kanan atas).
 *
 * Semua notifikasi dihitung langsung dari data yang ada (tidak disimpan terpisah),
 * jadi otomatis hilang begitu masalahnya sudah dibereskan.
 * Tiap jenis bisa dihidupkan/dimatikan di menu Sistem > Pengaturan.
 */
class NotifikasiAdmin
{
    /**
     * Daftar jenis notifikasi.
     * Menambah jenis baru: tambah satu baris di sini + satu blok di kumpulkan().
     */
    public const JENIS = [
        'pendaftar_baru' => [
            'judul' => 'Pendaftar baru',
            'keterangan' => 'Ada pendaftar yang masih menunggu verifikasi.',
            'ikon' => 'user-plus',
            'warna' => 'amber',
        ],
        'asatid_baru' => [
            'judul' => 'Pendaftar asatid baru',
            'keterangan' => 'Ada calon asatid yang menunggu verifikasi.',
            'ikon' => 'cap',
            'warna' => 'emerald',
        ],
        'admin_baru' => [
            'judul' => 'Pendaftar admin baru',
            'keterangan' => 'Ada calon admin yang menunggu verifikasi.',
            'ikon' => 'user-plus',
            'warna' => 'sky',
        ],
        'catatan_peserta' => [
            'judul' => 'Catatan dari peserta',
            'keterangan' => 'Pendaftar yang menunggu menulis catatan untuk admin.',
            'ikon' => 'chat',
            'warna' => 'sky',
        ],
        'pesan_peserta' => [
            'judul' => 'Pesan dari peserta',
            'keterangan' => 'Peserta mengirim pesan lewat dasbor siswa yang belum dibaca admin.',
            'ikon' => 'chat',
            'warna' => 'emerald',
        ],
        'pesan_asatid' => [
            'judul' => 'Pesan dari asatid',
            'keterangan' => 'Asatid mengirim pesan lewat dasbor asatid yang belum dibaca admin.',
            'ikon' => 'chat',
            'warna' => 'violet',
        ],
        'pesan_umum' => [
            'judul' => 'Pesan dari pengunjung',
            'keterangan' => 'Pengunjung landing page mengirim pesan lewat tombol Hubungi Admin.',
            'ikon' => 'chat',
            'warna' => 'amber',
        ],
        'berita_baru' => [
            'judul' => 'Berita menunggu diperiksa',
            'keterangan' => 'Asatid atau siswa mengirim berita yang menunggu ditampilkan di landing page.',
            'ikon' => 'koran',
            'warna' => 'emerald',
        ],
        'foto_baru' => [
            'judul' => 'Foto menunggu diperiksa',
            'keterangan' => 'Asatid atau siswa mengirim foto yang menunggu ditampilkan di Galeri Foto.',
            'ikon' => 'foto',
            'warna' => 'rose',
        ],
        'aktivitas_asatid' => [
            'judul' => 'Aktivitas asatid',
            'keterangan' => 'Asatid masuk/keluar, atau menyimpan, mengubah, dan menghapus data (24 jam terakhir).',
            'ikon' => 'aktivitas',
            'warna' => 'violet',
        ],
        'aktivitas_siswa' => [
            'judul' => 'Aktivitas siswa',
            'keterangan' => 'Siswa masuk/keluar, atau menyimpan, mengubah, dan menghapus data (24 jam terakhir).',
            'ikon' => 'aktivitas',
            'warna' => 'sky',
        ],
        'syarat_belum_lengkap' => [
            'judul' => 'Persyaratan belum lengkap',
            'keterangan' => 'Santri sudah diterima, tapi ada persyaratan yang belum dicentang.',
            'ikon' => 'clipboard',
            'warna' => 'rose',
        ],
        'belum_kelas' => [
            'judul' => 'Santri belum dapat kelas',
            'keterangan' => 'Santri sudah diterima, tapi kelasnya belum dipilih.',
            'ikon' => 'cap',
            'warna' => 'emerald',
        ],
        'belum_kamar' => [
            'judul' => 'Santri belum dapat kamar/kasur',
            'keterangan' => 'Santri sudah diterima, tapi kamar atau nomor kasurnya belum diatur.',
            'ikon' => 'bed',
            'warna' => 'violet',
        ],
        'kamar_penuh' => [
            'judul' => 'Kamar penuh',
            'keterangan' => 'Isi kamar sudah mencapai kapasitas.',
            'ikon' => 'home',
            'warna' => 'orange',
        ],
    ];

    /** Path ikon (gaya Heroicons outline). */
    public const IKON = [
        'user-plus' => 'M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21c-2.331 0-4.512-.645-6.374-1.766z',
        'chat' => 'M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z',
        'clipboard' => 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z',
        'cap' => 'M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342',
        'bed' => 'M3 7.5V18m18-6v6M3 15h18M3 12h18v-1.5A2.25 2.25 0 0018.75 8.25h-7.5V12M7.5 10.5a1.5 1.5 0 100-3 1.5 1.5 0 000 3z',
        'aktivitas' => 'M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z',
        'koran' => 'M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25M16.5 7.5V18a2.25 2.25 0 002.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 002.25 2.25h13.5M6 7.5h3v3H6v-3z',
        'foto' => 'M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z',
        'home' => 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
    ];

    /** Kelas warna ikon (ditulis lengkap supaya Tailwind ikut membuatnya). */
    public const WARNA = [
        'amber' => 'bg-amber-50 text-amber-600 ring-amber-100',
        'sky' => 'bg-sky-50 text-sky-600 ring-sky-100',
        'rose' => 'bg-rose-50 text-rose-600 ring-rose-100',
        'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
        'violet' => 'bg-violet-50 text-violet-600 ring-violet-100',
        'orange' => 'bg-orange-50 text-orange-600 ring-orange-100',
    ];

    /** Apakah jenis notifikasi ini dihidupkan? (bawaan: hidup) */
    public static function aktif(string $jenis): bool
    {
        return Pengaturan::ambil('notif_' . $jenis, '1') !== '0';
    }

    /**
     * Kumpulkan notifikasi yang sedang aktif.
     *
     * @return array{items: array<int, array>, total: int}
     */
    public static function kumpulkan(): array
    {
        $items = [];
        $total = 0;
        $diterima = fn () => PendaftaranSiswa::where('status', PendaftaranSiswa::DITERIMA);
        $urlSantri = Route::has('admin.santri.index') ? route('admin.santri.index') : null;

        // 1. Pendaftar baru: satu baris per pendaftar (5 terbaru)
        if (static::aktif('pendaftar_baru')) {
            $q = PendaftaranSiswa::where('status', PendaftaranSiswa::MENUNGGU);
            $total += $n = (clone $q)->count();
            foreach ((clone $q)->latest()->take(5)->get(['id', 'nama_lengkap', 'nomor_pendaftaran', 'created_at']) as $p) {
                $items[] = static::item('pendaftar_baru',
                    __('Pendaftar baru: :nama', ['nama' => '<b>' . \App\Support\TeksAman::e($p->nama_lengkap) . '</b>']),
                    $p->nomor_pendaftaran,
                    route('admin.pendaftaran.show', $p->id),
                    $p->created_at, 'pendaftar_baru:' . $p->id);
            }
            $items[] = static::lainnya('pendaftar_baru', $n, $q, __('dan :n pendaftar baru lainnya'), Route::has('admin.pendaftaran.index') ? route('admin.pendaftaran.index') : null);
        }

        // 1b. Pendaftar asatid baru: satu baris per pendaftar (5 terbaru)
        if (static::aktif('asatid_baru')) {
            $q = PendaftaranAsatid::where('status', PendaftaranAsatid::MENUNGGU);
            $total += $n = (clone $q)->count();
            foreach ((clone $q)->latest()->take(5)->get(['id', 'nama_lengkap', 'nomor_pendaftaran', 'created_at']) as $a) {
                $items[] = static::item('asatid_baru',
                    __('Pendaftar asatid baru: :nama', ['nama' => '<b>' . \App\Support\TeksAman::e($a->nama_lengkap) . '</b>']),
                    $a->nomor_pendaftaran,
                    route('admin.asatid.show', $a->id),
                    $a->created_at, 'asatid_baru:' . $a->id);
            }
            $items[] = static::lainnya('asatid_baru', $n, $q, __('dan :n pendaftar asatid lainnya'), Route::has('admin.asatid.index') ? route('admin.asatid.index') : null);
        }

        // 1c. Pendaftar admin baru: satu baris per pendaftar (5 terbaru)
        if (static::aktif('admin_baru')) {
            $q = PendaftaranAdmin::where('status', PendaftaranAdmin::MENUNGGU);
            $total += $n = (clone $q)->count();
            foreach ((clone $q)->latest()->take(5)->get(['id', 'nama_lengkap', 'nomor_pendaftaran', 'created_at']) as $a) {
                $items[] = static::item('admin_baru',
                    __('Pendaftar admin baru: :nama', ['nama' => '<b>' . \App\Support\TeksAman::e($a->nama_lengkap) . '</b>']),
                    $a->nomor_pendaftaran,
                    route('admin.data-admin.show', $a->id),
                    $a->created_at, 'admin_baru:' . $a->id);
            }
            $items[] = static::lainnya('admin_baru', $n, $q, __('dan :n pendaftar admin lainnya'), Route::has('admin.data-admin.index') ? route('admin.data-admin.index') : null);
        }

        // 2. Catatan dari peserta: satu baris per pendaftar (5 terbaru)
        if (static::aktif('catatan_peserta')) {
            $q = PendaftaranSiswa::where('status', PendaftaranSiswa::MENUNGGU)
                ->whereNotNull('catatan_peserta')->where('catatan_peserta', '!=', '');
            $total += $n = (clone $q)->count();
            foreach ((clone $q)->latest()->take(5)->get(['id', 'nama_lengkap', 'catatan_peserta', 'created_at']) as $p) {
                $items[] = static::item('catatan_peserta',
                    __(':nama menulis catatan untuk admin', ['nama' => '<b>' . \App\Support\TeksAman::e($p->nama_lengkap) . '</b>']),
                    __('Baca di detail siswa'),
                    route('admin.pendaftaran.show', $p->id),
                    $p->created_at, 'catatan_peserta:' . $p->id . ':' . crc32((string) $p->catatan_peserta));
            }
            $items[] = static::lainnya('catatan_peserta', $n, $q, __('dan :n catatan peserta lainnya'), Route::has('admin.pendaftaran.index') ? route('admin.pendaftaran.index') : null);
        }

        // Pesan dari peserta (dasbor siswa) yang belum dibaca admin
        if (static::aktif('pesan_peserta') && \Illuminate\Support\Facades\Schema::hasTable('pesan_peserta')) {
            $q = \App\Models\PesanPeserta::dariPeserta()->belumDibaca();
            $total += $n = (clone $q)->count();
            foreach ((clone $q)->with('peserta:id,nama_lengkap')->latest()->take(5)->get() as $p) {
                $items[] = static::item('pesan_peserta',
                    __(':nama mengirim pesan: :isi', ['nama' => '<b>' . \App\Support\TeksAman::e($p->peserta?->nama_lengkap ?? __('Peserta')) . '</b>', 'isi' => \App\Support\TeksAman::e(\Illuminate\Support\Str::limit($p->judul ?: $p->isi, 40))]),
                    __('Buka Pesan Peserta'),
                    route('admin.pesan-peserta.show', $p->pendaftaran_siswa_id),
                    $p->created_at, 'pesan_peserta:' . $p->id);
            }
            $items[] = static::lainnya('pesan_peserta', $n, $q, __('dan :n pesan peserta lainnya'), Route::has('admin.pesan-peserta.index') ? route('admin.pesan-peserta.index') : null);
        }

        // Pesan dari asatid (dasbor asatid > Pesan untuk Admin) yang belum dibaca admin
        if (static::aktif('pesan_asatid') && \Illuminate\Support\Facades\Schema::connection('pusat')->hasColumn('pesan_asatid', 'dari')) {
            $q = \App\Models\PesanAsatid::dariAsatid()->belumDibaca();
            $total += $n = (clone $q)->count();
            $nama = PendaftaranAsatid::whereIn('user_id', (clone $q)->select('user_id'))->pluck('nama_lengkap', 'user_id');
            foreach ((clone $q)->latest('id')->take(5)->get() as $p) {
                $items[] = static::item('pesan_asatid',
                    __(':nama mengirim pesan: :isi', ['nama' => '<b>' . \App\Support\TeksAman::e($nama[$p->user_id] ?? __('Asatid')) . '</b>', 'isi' => \App\Support\TeksAman::e(\Illuminate\Support\Str::limit($p->judul ?: $p->isi, 40))]),
                    __('Buka Kotak Pesan › Asatid'),
                    route('admin.pesan-peserta.asatid.show', $p->user_id),
                    $p->created_at, 'pesan_asatid:' . $p->id);
            }
            $items[] = static::lainnya('pesan_asatid', $n, $q, __('dan :n pesan asatid lainnya'), route('admin.pesan-peserta.index', ['asal' => 'asatid']));
        }

        // Pesan pengunjung landing page (Hubungi Admin) yang belum dibaca
        if (static::aktif('pesan_umum') && \Illuminate\Support\Facades\Schema::connection('pusat')->hasTable('pesan_umum')) {
            $q = \App\Models\PesanUmum::belumDibaca();
            $total += $n = (clone $q)->count();
            foreach ((clone $q)->latest('id')->take(5)->get() as $p) {
                $items[] = static::item('pesan_umum',
                    __(':nama (pengunjung) mengirim pesan: :isi', ['nama' => '<b>' . \App\Support\TeksAman::e($p->nama) . '</b>', 'isi' => \App\Support\TeksAman::e(\Illuminate\Support\Str::limit($p->isi, 40))]),
                    __('Buka Kotak Pesan › Umum'),
                    route('admin.pesan-peserta.index', ['asal' => 'umum']),
                    $p->created_at, 'pesan_umum:' . $p->id);
            }
            $items[] = static::lainnya('pesan_umum', $n, $q, __('dan :n pesan pengunjung lainnya'), route('admin.pesan-peserta.index', ['asal' => 'umum']));
        }

        // Berita asatid & siswa yang menunggu diperiksa (Landing Page > Berita > Kotak Masuk)
        if (static::aktif('berita_baru') && \Illuminate\Support\Facades\Schema::connection('pusat')->hasTable('berita')) {
            $q = \App\Models\Berita::where('status', \App\Models\Berita::MENUNGGU);
            $total += $n = (clone $q)->count();
            foreach ((clone $q)->latest('id')->take(5)->get() as $b) {
                $items[] = static::item('berita_baru',
                    __(':nama (:peran) mengirim berita: :judul', ['nama' => '<b>' . \App\Support\TeksAman::e($b->penulis_nama) . '</b>', 'peran' => \App\Support\TeksAman::e(mb_strtolower(\App\Models\Berita::labelPeran($b->penulis_peran))), 'judul' => \App\Support\TeksAman::e(\Illuminate\Support\Str::limit($b->judul, 40))]),
                    __('Buka Landing Page › Berita › Kotak Masuk'),
                    route('admin.berita.index', ['tab' => 'menunggu']),
                    $b->created_at, 'berita_baru:' . $b->id);
            }
            $items[] = static::lainnya('berita_baru', $n, $q, __('dan :n berita lainnya menunggu diperiksa'), route('admin.berita.index', ['tab' => 'menunggu']));
        }

        // Foto (album) asatid & siswa yang menunggu diperiksa (Landing Page > Galeri Foto > Kotak Masuk)
        if (static::aktif('foto_baru') && \Illuminate\Support\Facades\Schema::connection('pusat')->hasTable('galeri_kiriman')) {
            $q = \App\Models\GaleriKiriman::where('status', \App\Models\GaleriKiriman::MENUNGGU);
            $total += $n = (clone $q)->count();
            foreach ((clone $q)->withCount('foto')->latest('id')->take(5)->get() as $a) {
                $items[] = static::item('foto_baru',
                    __(':nama (:peran) mengirim :n foto', ['nama' => '<b>' . \App\Support\TeksAman::e($a->penulis_nama) . '</b>', 'peran' => \App\Support\TeksAman::e(mb_strtolower(\App\Models\Berita::labelPeran($a->penulis_peran))), 'n' => (int) $a->foto_count])
                        . ($a->keterangan ? ': ' . \App\Support\TeksAman::e(\Illuminate\Support\Str::limit($a->keterangan, 40)) : ''),
                    __('Buka Landing Page › Galeri Foto › Kotak Masuk'),
                    route('admin.galeri.index', ['tab' => 'masuk']),
                    $a->created_at, 'foto_baru:' . $a->id);
            }
            $items[] = static::lainnya('foto_baru', $n, $q, __('dan :n kiriman foto lainnya menunggu diperiksa'), route('admin.galeri.index', ['tab' => 'masuk']));
        }

        // Aktivitas asatid & siswa 24 jam terakhir (AktivitasPengguna): satu baris per aktivitas (5 terbaru per peran)
        foreach (['asatid' => 'Asatid', 'siswa' => 'Siswa'] as $peran => $label) {
            if (! static::aktif('aktivitas_' . $peran)) {
                continue;
            }
            try {
                $q = \App\Models\AktivitasPengguna::where('peran', $peran)->where('created_at', '>=', now()->subDay());
                $total += $n = (clone $q)->count();
                $daftar = (clone $q)->terbaru()->take(5)->get();
            } catch (\Throwable $e) {
                continue; // tabel belum dimigrasi
            }
            $urlAktivitas = Route::has('admin.aktivitas.index') ? route('admin.aktivitas.index', ['peran' => $peran]) : null;
            foreach ($daftar as $a) {
                $items[] = static::item('aktivitas_' . $peran,
                    '<b>' . \App\Support\TeksAman::e($a->nama ?? __($label)) . '</b> ' . \App\Support\TeksAman::e($a->aksiTampil()),
                    __($label) . ' · ' . $a->created_at->timezone('Asia/Jakarta')->format('H:i'),
                    $urlAktivitas, $a->created_at, 'aktivitas:' . $a->id);
            }
            $items[] = static::lainnya('aktivitas_' . $peran, $n, $q, $peran === 'asatid' ? __('dan :n aktivitas asatid lainnya (24 jam)') : __('dan :n aktivitas siswa lainnya (24 jam)'), $urlAktivitas);
        }

        // 3-5. Ringkasan per jenis (satu baris berisi jumlah)
        $ringkasan = [
            'syarat_belum_lengkap' => [
                fn ($q) => $q->where(function ($w) {
                    foreach (array_keys(PendaftaranSiswa::SYARAT) as $kolom) {
                        $w->orWhere($kolom, false)->orWhereNull($kolom);
                    }
                }),
                __(':n santri diterima, persyaratannya belum lengkap'),
            ],
            'belum_kelas' => [
                fn ($q) => $q->whereNull('kelas_id'),
                __(':n santri diterima belum dapat kelas'),
            ],
            'belum_kamar' => [
                fn ($q) => $q->where(fn ($w) => $w->whereNull('kamar_id')->orWhereNull('nomor_kasur')),
                __(':n santri diterima belum dapat kamar/kasur'),
            ],
        ];
        foreach ($ringkasan as $jenis => [$saring, $teks]) {
            if (! static::aktif($jenis)) {
                continue;
            }
            $n = $saring($diterima())->count();
            if ($n > 0) {
                $total += $n;
                // Persyaratan: langsung buka Data Santri yang tersaring "Belum lengkap"
                $url = $jenis === 'syarat_belum_lengkap' && $urlSantri ? $urlSantri . '?syarat=kurang' : $urlSantri;
                $items[] = static::item($jenis, str_replace(':n', '<b>' . $n . '</b>', $teks), __('Lihat data santri'), $url, null, "{$jenis}:{$n}", $n);
            }
        }

        // 6. Kamar penuh: satu baris per kamar
        if (static::aktif('kamar_penuh')) {
            $urlKamar = Route::has('admin.master-data.index') ? route('admin.master-data.index', ['tab' => 'kamar']) : null;
            $kamarPenuh = Kamar::where('is_active', true)->where('kapasitas', '>', 0)
                ->withCount('santri')->get()
                ->filter(fn ($k) => $k->santri_count >= $k->kapasitas);
            $total += $kamarPenuh->count();
            foreach ($kamarPenuh as $k) {
                $items[] = static::item('kamar_penuh',
                    __('Kamar :nama sudah penuh', ['nama' => '<b>' . \App\Support\TeksAman::e($k->nama) . '</b>']),
                    __(':isi/:kapasitas santri', ['isi' => $k->santri_count, 'kapasitas' => $k->kapasitas]),
                    $urlKamar, null, "kamar_penuh:{$k->id}:{$k->santri_count}");
            }
        }

        return ['items' => array_values(array_filter($items)), 'total' => $total];
    }

    /**
     * @param  string  $kunci  pengenal unik notifikasi (untuk status dibaca/dihapus, lihat StatusNotifikasi)
     * @param  int  $bobot  berapa angka di lonceng yang diwakili baris ini
     */
    /** Bila data lebih dari 5: satu baris tambahan "dan N lainnya" supaya angka lonceng = jumlah baris. */
    private static function lainnya(string $jenis, int $total, $q, string $teks, ?string $url): ?array
    {
        $sisa = $total - 5;
        if ($sisa <= 0) {
            return null;
        }
        $idTerbaru = (int) (clone $q)->max('id');

        return static::item($jenis, str_replace(':n', '<b>' . $sisa . '</b>', $teks), null, $url, null, "{$jenis}:lain:{$total}:{$idTerbaru}", $sisa);
    }

    private static function item(string $jenis, string $teksHtml, ?string $keterangan, ?string $url, $waktu = null, ?string $kunci = null, int $bobot = 1): array
    {
        $j = static::JENIS[$jenis];

        return [
            'jenis' => $jenis,
            'kunci' => $kunci ?? $jenis,
            'bobot' => $bobot,
            'teks' => $teksHtml, // sudah di-escape di atas (e()), aman ditampilkan dengan {!! !!}
            'keterangan' => $keterangan,
            'url' => $url,
            'waktu' => $waktu?->locale(app()->getLocale())->diffForHumans(),
            'ikon' => static::IKON[$j['ikon']],
            'warna' => static::WARNA[$j['warna']],
        ];
    }
}
