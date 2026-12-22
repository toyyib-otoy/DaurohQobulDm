<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use App\Models\JadwalMengajar;
use App\Models\Kitab;
use App\Models\TahunAjaran;
use App\Models\PendaftaranSiswa;
use App\Models\PendaftaranAsatid;
use App\Models\PesanUmum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingController extends Controller
{
    /**
     * Tampilkan halaman depan (landing page) Ribath Masjid Riyadh Solo.
     */
    public function index(): View
    {
        $stats = [
            ['value' => 200, 'suffix' => '+', 'label' => 'Santri Aktif'],
            ['value' => 15, 'suffix' => '', 'label' => 'Tahun Berpengalaman'],
            ['value' => null, 'suffix' => '', 'label' => 'Program Terpadu'],
        ];

        $fitur = [
            [
                'icon' => 'book',
                'color' => 'blue',
                'title' => 'Manajemen Akademik',
                'desc' => 'Kurikulum 45 kitab klasik dengan tracking progress real-time untuk setiap santri',
                'points' => ['45+ Kitab Klasik', 'Progress Real-time', 'Assessment Digital'],
            ],
            [
                'icon' => 'users',
                'color' => 'purple',
                'title' => 'Portal Wali Santri',
                'desc' => 'Pantau perkembangan putra Anda kapan saja melalui dashboard yang mudah digunakan',
                'points' => ['Dashboard Interaktif', 'Laporan Berkala', 'Notifikasi Real-time'],
            ],
            [
                'icon' => 'calendar',
                'color' => 'orange',
                'title' => 'Jadwal Terintegrasi',
                'desc' => '18+ jam aktivitas harian terorganisir dari subuh hingga malam dengan reminder otomatis',
                'points' => ['18+ Jam Aktivitas', 'Reminder Otomatis', 'Sinkronisasi Cloud'],
            ],
        ];

        $kurikulum = [
            [
                'icon' => 'book-open',
                'color' => 'blue',
                'title' => 'Kelas Tamhidi',
                'level' => 'Kelas 1',
                'duration' => '1 Tahun',
                'desc' => 'Membekali santri baru dengan kemampuan bahasa Arab dan pelajaran dasar agama yang wajib diketahui oleh seorang Muslim. Dapat dilewati melalui ujian.',
                'points' => ['Bahasa Arab Dasar', 'Fiqh Pemula', 'Akidah Islam'],
                'progress' => 1,
            ],
            [
                'icon' => 'academic-cap',
                'color' => 'purple',
                'title' => 'Ibtida 1 & 2',
                'level' => 'Kelas 2-3',
                'duration' => '2 Tahun',
                'desc' => 'Mematangkan fiqh dan nahwu dari dasar, praktek membaca untuk meningkatkan kemampuan membaca, dan mengajarkan kitab dasar dari mata pelajaran lain.',
                'points' => ['Fiqh Menengah', 'Nahwu Shorf', 'Hadits Dasar'],
                'progress' => 2,
            ],
            [
                'icon' => 'globe',
                'color' => 'green',
                'title' => 'Tsanawiyah 1 & 2',
                'level' => 'Kelas 4-5',
                'duration' => '2 Tahun',
                'desc' => 'Pematangan fiqh tingkat lanjut sebagai persiapan masuk kelas takhassus dan penguasaan ilmu lain untuk pengembangan.',
                'points' => ['Fiqh Lanjutan', 'Ushul Fiqh', 'Tafsir Al-Quran'],
                'progress' => 3,
            ],
            [
                'icon' => 'target',
                'color' => 'orange',
                'title' => 'Program Takhassus',
                'level' => 'Spesialisasi',
                'duration' => '2-3 Tahun',
                'desc' => 'Penjurusan lebih dalam ke suatu ilmu. Saat ini tersedia jurusan ilmu fiqh dengan rancangan yang terus dikembangkan.',
                'points' => ['Spesialisasi Fiqh', 'Penelitian Mendalam', 'Metodologi Ijtihad'],
                'progress' => 4,
                'highlight' => true,
            ],
            [
                'icon' => 'award',
                'color' => 'teal',
                'title' => '45 Kitab Kuning Klasik',
                'level' => 'Semua Level',
                'duration' => '5 Tahun',
                'desc' => 'Pembelajaran komprehensif 45 kitab klasik meliputi Nahwu, Shorf, Fiqh, Tauhid, Tajwid, Tafsir, Hadits, Ushul Fiqh, Mantiq, dan Balaghoh.',
                'points' => ['45 Kitab Klasik', 'Metodologi Studi', 'Pemahaman Komprehensif'],
                'progress' => 5,
            ],
        ];

        $perbandingan = [
            ['program' => 'Kelas Tamhidi', 'durasi' => '1 Tahun', 'fokus' => 'Bahasa Arab & Dasar Agama', 'target' => 'Siap lanjut ke Ibtida'],
            ['program' => 'Ibtida 1 & 2', 'durasi' => '2 Tahun', 'fokus' => 'Fiqh & Nahwu Shorf', 'target' => 'Menguasai kitab dasar'],
            ['program' => 'Tsanawiyah 1 & 2', 'durasi' => '2 Tahun', 'fokus' => 'Fiqh Lanjut & Ushul', 'target' => 'Siap masuk Takhassus'],
            ['program' => 'Program Takhassus', 'durasi' => '2-3 Tahun', 'fokus' => 'Spesialisasi Fiqh', 'target' => 'Ahli bidang tertentu'],
            ['program' => 'Total Program', 'durasi' => '5 Tahun', 'fokus' => '45 Kitab Klasik', 'target' => 'Ulama yang kompeten', 'highlight' => true],
        ];

        $kontak = [
            'alamat' => '93GM+V56, Jl. Gedangan, Gedangan, Salam, Kec. Karangpandan, Kabupaten Karanganyar, Jawa Tengah 57791',
            'whatsapp' => '+967 733262518',
            'email' => 'daurohdmsolo.com',
            'jam' => __('Fast Response - Hubungi Kami Kapan Saja'),
        ];

        // Angka statistik di bagian atas beranda
        // - peserta: pendaftar yang sudah diterima (otomatis dari database)
        // - assatid: pendaftar asatid yang sudah diterima (otomatis dari database)
        $jumlahPeserta = PendaftaranSiswa::where('status', PendaftaranSiswa::DITERIMA)->count();
        $jumlahAssatid = PendaftaranAsatid::where('status', PendaftaranAsatid::DITERIMA)->count();

        // Berita Terkini (Admin > Landing Page > Berita): 1 besar + 3 kecil
        $beritaTerkini = rescue(fn () => Berita::sedangTampil()->with('foto')->latest('tampil_mulai')->take(4)->get(), collect(), false);

        // Galeri Foto (slider di atas Kontak): 12 foto terbaru dari unggahan admin + foto berita
        $galeriFoto = rescue(fn () => \App\Support\Galeri::semua(null, 12), collect(), false);

        // Kurikulum Dauroh Qobul (data dari menu Akademik): tahun ajaran > bulan > kitab
        $kurikulumDauroh = rescue(fn () => $this->kurikulumDauroh(), [], false);

        return view('landing', compact('stats', 'fitur', 'kurikulum', 'perbandingan', 'kontak', 'jumlahPeserta', 'jumlahAssatid', 'beritaTerkini', 'kurikulumDauroh', 'galeriFoto'));
    }

    /**
     * Kurikulum untuk kartu "Kurikulum Dauroh Qobul" di landing page.
     * - Tahun ajaran & bulan: Akademik > Tahun Ajaran (yang aktif paling depan)
     * - Kitab per bulan: Akademik > Kurikulum & Kitab (bulan ke kosong = semua bulan)
     * - Jam per minggu: isian "Frekuensi per minggu" pada kitab
     * - Jam berapa: jam pelajaran yang dipakai kitab itu di Jadwal Mengajar bulan tersebut
     */
    private function kurikulumDauroh(): array
    {
        $tahunList = TahunAjaran::with('bulan')->orderByDesc('is_active')->orderByDesc('tanggal_mulai')->get()
            ->filter(fn ($t) => $t->bulan->isNotEmpty());

        $kitabList = Kitab::where('is_active', true)->whereIn('tahun_ajaran_id', $tahunList->pluck('id'))->orderBy('nama')->get();

        // Jam pelajaran per (bulan, kitab), diambil dari Jadwal Mengajar
        $waktu = JadwalMengajar::with('waktu')->whereNotNull('kitab_id')
            ->whereIn('bulan_ajaran_id', $tahunList->flatMap->bulan->pluck('id'))->get()
            ->filter(fn ($j) => $j->waktu)
            ->groupBy(fn ($j) => $j->bulan_ajaran_id . '-' . $j->kitab_id)
            ->map(fn ($grup) => $grup->pluck('waktu')->unique('id')->sortBy('jam_mulai')
                ->map(fn ($w) => $w->nama . ' · ' . $w->jam_mulai . '–' . $w->jam_selesai)->values()->all());

        return $tahunList->map(fn ($t) => [
            'id' => $t->id,
            'nama' => $t->nama,
            'aktif' => (bool) $t->is_active,
            'bulan' => $t->bulan->map(fn ($b) => [
                'id' => $b->id,
                'urutan' => $b->urutan,
                'nama' => $b->nama,
                'aktif' => (bool) $b->is_active,
                'kitab' => $kitabList->where('tahun_ajaran_id', $t->id)
                    ->filter(fn ($k) => empty($k->bulan_ke) || in_array($b->urutan, array_map('intval', $k->bulan_ke), true))
                    ->map(fn ($k) => [
                        'id' => $k->id,
                        'nama' => $k->nama,
                        'nama_arab' => $k->nama_arab,
                        'jam' => $k->frekuensi,
                        'waktu' => $waktu[$b->id . '-' . $k->id] ?? [],
                    ])->values()->all(),
            ])->values()->all(),
        ])->values()->all();
    }

    /**
     * Pesan pengunjung untuk admin (pop-up "Hubungi Admin" di landing page & footer).
     * Masuk ke Admin > Kotak Pesan > tab Umum. Isian "situs" disembunyikan: kalau terisi berarti bot.
     */
    public function kirimPesan(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('hubungiAdmin', [
            'nama'   => ['required', 'string', 'max:100'],
            'kontak' => ['required', 'string', 'max:100'],
            'isi'    => ['required', 'string', 'max:2000'],
            'situs'  => ['prohibited'], // jebakan bot
        ], [
            'nama.required'   => __('Nama wajib diisi.'),
            'kontak.required' => __('Nomor WhatsApp atau email wajib diisi.'),
            'isi.required'    => __('Tulis pesan Anda terlebih dahulu.'),
            'isi.max'         => __('Pesan maksimal 2000 karakter.'),
            'situs.prohibited' => __('Pesan tidak dapat dikirim.'),
        ]);

        PesanUmum::create($data + ['ip' => $request->ip()]);

        return back()->with('success', __('Pesan Anda terkirim ke admin. Kami akan membalas lewat kontak yang Anda tulis.'));
    }
}
