<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use App\Models\Kelas;
use App\Models\PendaftaranSiswa;
use App\Support\EksporDokumen;
use App\Support\EksporExcel;
use App\Support\TeksCari;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Data Santri = pendaftar yang sudah DITERIMA.
 * Kelas & kamar diambil dari Master Data (kelas_id / kamar_id).
 */
class AdminSantriController extends Controller
{
    /** GET /admin/santri — halaman Data Santri */
    public function index()
    {
        $santri = PendaftaranSiswa::with(['kelasMaster', 'kamarMaster'])
            ->where('status', PendaftaranSiswa::DITERIMA)
            ->orderBy('nama_lengkap')
            ->get()
            ->map(fn (PendaftaranSiswa $s) => $this->baris($s));

        return view('admin.datasantri', [
            'santri'       => $santri,
            // Kelas aktif, untuk kotak statistik & pilihan di form
            'kelasOptions' => Kelas::ordered()->where('is_active', true)->get(['id', 'nama', 'kode']),
            'kamarOptions' => $this->kamarOptions(),
            // Daftar persyaratan (kolom => nama) untuk kotak "Persyaratan belum lengkap" & saringan
            'syaratList'   => collect(PendaftaranSiswa::SYARAT)->map(fn ($nama) => __($nama)),
            // Kotak centang "Kolom yang dicetak" di jendela Export: { kunci: { judul, bawaan } }.
            // Kolom Nama selalu ikut, jadi tidak ditampilkan sebagai pilihan.
            'kolomEkspor'  => collect($this->daftarKolom())->reject(fn ($k) => $k['wajib'] ?? false)
                ->map(fn ($k) => ['judul' => $k['label'] ?? $k['judul'], 'bawaan' => $k['bawaan'] ?? false]),
        ]);
    }

    /**
     * GET /admin/santri/kartu-qr?ids=1,2,3 — halaman cetak kartu QR (dibuka di tab baru).
     * Tanpa ids = semua santri yang sudah diterima. Satu santri: ?ids=5
     * Ukuran kartu, saringan kelas & pencarian diatur Vue di halaman cetak.
     */
    public function kartuQr(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($v) => (int) $v)->filter()->unique();

        $santri = PendaftaranSiswa::with(['kelasMaster', 'kamarMaster'])
            ->where('status', PendaftaranSiswa::DITERIMA)
            ->when($ids->isNotEmpty(), fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('nama_lengkap')
            ->get()
            ->map(function (PendaftaranSiswa $s) {
                // Santri lama yang belum punya kode QR: dibuatkan sekarang
                if (! $s->kode_qr) {
                    $s->forceFill(['kode_qr' => PendaftaranSiswa::buatKodeQr()])->saveQuietly();
                }

                return [
                    'id'       => $s->id,
                    'nama'     => $s->nama_lengkap,
                    'arab'     => $s->nama_lengkap_arab,
                    'nomor'    => $s->nomor_pendaftaran,
                    'kelas_id' => $s->kelas_id,
                    'kelas'    => $s->kelasMaster?->nama,
                    'kamar'    => $s->kamarMaster?->nama,
                    'kasur'    => $s->nomor_kasur,
                    'foto'     => $s->berkas_foto ? \Illuminate\Support\Facades\Storage::disk('public')->url($s->berkas_foto) : null,
                    'qr'       => $s->qr_svg,
                ];
            })->values();

        return view('admin.santri-kartu-qr', [
            'santri'  => $santri,
            'kelas'   => Kelas::ordered()->get(['id', 'nama']),
            'profil'  => \App\Models\Pengaturan::profilPesantren(),
            'pilihan' => $ids->isNotEmpty(), // dibuka untuk santri tertentu saja
        ]);
    }

    /**
     * GET /admin/santri/export — Print, PDF, Word, atau Excel.
     * kelompok: semua | kelas | kamar. Saringan kelas, kamar, status, syarat, dan pencarian ikut terpakai.
     * kolom: kolom yang dicentang di jendela Export, mis. "nomor,kelas,alamat". Tanpa ?kolom = kolom bawaan.
     */
    public function export(Request $request)
    {
        $v = $request->validate([
            'format'   => ['required', Rule::in([...EksporDokumen::FORMAT, 'excel'])],
            'kelompok' => ['nullable', Rule::in(['semua', 'kelas', 'kamar'])],
            'kelas'    => ['nullable', 'string', 'max:20'],
            'kamar'    => ['nullable', 'string', 'max:20'],
            'status'   => ['nullable', Rule::in(['aktif', 'belum punya akun'])],
            'syarat'   => ['nullable', 'string', 'max:50'],
            'q'        => ['nullable', 'string', 'max:100'],
            'pisah'    => ['nullable', 'boolean'],
            'kolom'    => ['nullable', 'string', 'max:300'],
        ]);
        $kelompok = $v['kelompok'] ?? 'semua';

        // Saring dengan aturan yang sama seperti panel Filter di halaman Data Santri
        $saring = function ($q, ?string $nilai, string $kolom) {
            if ($nilai === 'kosong') {
                $q->whereNull($kolom);
            } elseif ($nilai) {
                $q->where($kolom, (int) $nilai);
            }
        };
        $santri = PendaftaranSiswa::with(['kelasMaster', 'kamarMaster'])
            ->where('status', PendaftaranSiswa::DITERIMA)
            ->tap(fn ($q) => $saring($q, $v['kelas'] ?? null, 'kelas_id'))
            ->tap(fn ($q) => $saring($q, $v['kamar'] ?? null, 'kamar_id'))
            ->when(($v['status'] ?? null) === 'aktif', fn ($q) => $q->whereNotNull('user_id'))
            ->when(($v['status'] ?? null) === 'belum punya akun', fn ($q) => $q->whereNull('user_id'))
            ->orderBy('nama_lengkap')
            ->get();

        $syarat = $v['syarat'] ?? '';
        $kurang = fn ($s) => collect(PendaftaranSiswa::SYARAT)->reject(fn ($nama, $kolom) => $s->$kolom)->keys();
        $santri = $santri->filter(fn ($s) => match (true) {
            $syarat === 'kurang' => $kurang($s)->isNotEmpty(),
            $syarat === 'lengkap' => $kurang($s)->isEmpty(),
            array_key_exists($syarat, PendaftaranSiswa::SYARAT) => $kurang($s)->contains($syarat),
            default => true,
        });

        if (TeksCari::rapikan($v['q'] ?? '') !== '') {
            // Sama seperti kotak pencarian di layar (cocokCari): semua data detail santri ikut dicari,
            // tulisan Arab boleh beda harakat & bentuk huruf (lihat TeksCari)
            $santri = $santri->filter(fn ($s) => TeksCari::cocok($v['q'], [$this->teksCari($s)]));
        }
        $santri = $santri->values();

        $grup = match ($kelompok) {
            'kelas' => $this->grupSantri($santri, Kelas::ordered()->get(), 'kelas_id', __('Belum ada kelas')),
            'kamar' => $this->grupSantri($santri, Kamar::ordered()->get(), 'kamar_id', __('Belum ada kamar')),
            default => $santri->isEmpty() ? collect() : collect([['judul' => null, 'santri' => $santri]]),
        };

        $namaKelompok = ['semua' => __('Semua Santri'), 'kelas' => __('Per Kelas'), 'kamar' => __('Per Kamar')][$kelompok];
        $judul = __('Data Santri') . ' · ' . $namaKelompok;
        $keterangan = __(':jumlah santri', ['jumlah' => $santri->count()]);

        // Kolom yang dicentang (?kolom= kosong = hanya No & Nama). Kolom banyak -> kertas mendatar (lebar No = 5).
        $kolom = $this->kolomEkspor($request->has('kolom') ? explode(',', (string) $request->input('kolom')) : null);
        $mendatar = 5 + array_sum(array_column($kolom, 'lebar')) > 115;

        if ($v['format'] === 'excel') {
            return EksporExcel::kirim(
                'data-santri-' . $kelompok,
                $judul,
                $keterangan,
                [['judul' => __('No'), 'lebar' => 5, 'tengah' => true], ...array_values($kolom)],
                $grup->map(fn ($g) => [
                    'judul'      => $g['judul'],
                    'keterangan' => __(':jumlah santri', ['jumlah' => $g['santri']->count()]),
                    // Satu baris per santri: nomor urut, lalu isi setiap kolom yang dipilih
                    'baris'      => $g['santri']->values()
                        ->map(fn ($s, $n) => [$n + 1, ...array_map(fn ($k) => $k['isi']($s), array_values($kolom))])
                        ->all(),
                ])->all(),
                $request->boolean('pisah'),
                $mendatar,
            );
        }

        return EksporDokumen::kirim('admin.export.santri', [
            'judul'      => $judul,
            'keterangan' => $keterangan,
            'grup'       => $grup,
            'pisah'      => $request->boolean('pisah'),
            'kolom'      => $kolom,
        ], $v['format'], 'data-santri-' . $kelompok, $mendatar);
    }

    /**
     * Semua kolom yang bisa dicentang di jendela Export / Cetak, urut seperti di tabel cetak
     * (kolom "No" selalu paling depan). Menambah kolom baru cukup satu baris di sini.
     * judul = kepala kolom · label = tulisan di kotak centang (kalau beda dengan judul)
     * lebar = perbandingan lebar kolom · bawaan = sudah dicentang dari awal · wajib = selalu ikut
     * tengah / arab = perataan isi · isi = nilai kolom untuk satu santri
     */
    private function daftarKolom(): array
    {
        $syarat = PendaftaranSiswa::SYARAT;
        // Gabungkan beberapa isian dengan koma, yang kosong dilewati; semuanya kosong = null (tercetak "-")
        $gabung = fn (...$bagian) => collect($bagian)->map(fn ($v) => trim((string) $v))->filter()->unique()->implode(', ') ?: null;

        return [
            'nomor'      => ['judul' => __('Nomor'), 'label' => __('Nomor Pendaftaran'), 'lebar' => 12, 'bawaan' => true, 'isi' => fn ($s) => $s->nomor_pendaftaran],
            'nama'       => ['judul' => __('Nama'), 'lebar' => 20, 'wajib' => true,
                'isi' => fn ($s) => $s->nama_lengkap . ($s->kamar_id && $s->jabatan_kamar ? ' (' . __(PendaftaranSiswa::JABATAN_KAMAR[$s->jabatan_kamar] ?? '') . ')' : '')],
            'nama_arab'  => ['judul' => __('Nama Arab'), 'lebar' => 17, 'bawaan' => true, 'arab' => true, 'isi' => fn ($s) => $s->nama_lengkap_arab],
            'kelas'      => ['judul' => __('Kelas'), 'lebar' => 11, 'bawaan' => true, 'isi' => fn ($s) => $s->kelasMaster?->nama],
            'kamar'      => ['judul' => __('Kamar'), 'lebar' => 11, 'bawaan' => true, 'isi' => fn ($s) => $s->kamarMaster?->nama],
            'kasur'      => ['judul' => __('Kasur'), 'label' => __('No. Kasur'), 'lebar' => 8, 'bawaan' => true, 'tengah' => true, 'isi' => fn ($s) => $s->nomor_kasur],
            // Nomor paspor "0" = belum diisi (nilai bawaan kolomnya)
            'paspor'     => ['judul' => __('No. Paspor'), 'lebar' => 9, 'tengah' => true, 'isi' => fn ($s) => $s->syarat_no_paspor ?: null],
            'wali'       => ['judul' => __('Wali'), 'label' => __('Nama Wali'), 'lebar' => 16, 'bawaan' => true, 'isi' => fn ($s) => $s->nama_wali],
            'hp_wali'    => ['judul' => __('No. WA Wali'), 'lebar' => 13, 'isi' => fn ($s) => $s->no_hp_wali],
            'hp'         => ['judul' => __('No. WA Santri'), 'lebar' => 13, 'isi' => fn ($s) => $s->no_hp],
            'lahir'      => ['judul' => __('Tempat, Tanggal Lahir'), 'lebar' => 16, 'isi' => fn ($s) => $gabung($s->tempat_lahir, $s->tanggal_lahir?->translatedFormat('d F Y'))],
            'daerah'     => ['judul' => __('Nama Daerah'), 'lebar' => 13, 'isi' => fn ($s) => $s->nama_daerah],
            'asal'       => ['judul' => __('Asal (Kota, Provinsi)'), 'lebar' => 15, 'isi' => fn ($s) => $gabung($s->kota, $s->provinsi)],
            'alamat'     => ['judul' => __('Alamat Lengkap'), 'lebar' => 26, 'isi' => fn ($s) => $gabung($s->alamat, $s->kelurahan, $s->kecamatan, $s->kota, $s->provinsi)],
            'pondok'     => ['judul' => __('Pondok Asal'), 'lebar' => 18, 'isi' => fn ($s) => $s->pondok_terakhir],
            'masuk'      => ['judul' => __('Tanggal Masuk'), 'lebar' => 11, 'isi' => fn ($s) => ($s->diproses_at ?? $s->created_at)?->translatedFormat('d M Y')],
            // "3/5 · Belum: Paspor, Raport" atau "5/5 lengkap"
            'syarat'     => ['judul' => __('Persyaratan'), 'lebar' => 15, 'isi' => function ($s) use ($syarat) {
                $kurang = collect($syarat)->reject(fn ($nama, $kolom) => $s->$kolom)->map(fn ($nama) => __($nama));
                $angka = (count($syarat) - $kurang->count()) . '/' . count($syarat);

                return $kurang->isEmpty() ? $angka . ' ' . __('lengkap') : $angka . ' · ' . __('Belum:') . ' ' . $kurang->implode(', ');
            }],
            'catatan'    => ['judul' => __('Catatan Admin'), 'lebar' => 20, 'isi' => fn ($s) => $s->catatan_admin],
            // Kolom kosong untuk ditulis tangan setelah dicetak
            'keterangan' => ['judul' => __('Keterangan'), 'label' => __('Keterangan (kolom kosong untuk ditulis)'), 'lebar' => 18, 'isi' => fn ($s) => ''],
        ];
    }

    /** Kolom yang dicetak, urut seperti daftarKolom(). $pilih = kunci yang dicentang; null = kolom bawaan. Nama selalu ikut. */
    private function kolomEkspor(?array $pilih): array
    {
        return collect($this->daftarKolom())
            ->filter(fn ($k, $kunci) => ($k['wajib'] ?? false) || ($pilih === null ? ($k['bawaan'] ?? false) : in_array($kunci, $pilih, true)))
            ->all();
    }

    /** Kelompokkan santri mengikuti urutan Master Data; yang belum punya kelas/kamar di paling akhir */
    private function grupSantri($santri, $master, string $kolom, string $judulKosong)
    {
        $grup = $master->map(fn ($m) => ['judul' => $m->nama, 'santri' => $santri->where($kolom, $m->id)->values()]);
        $grup->push(['judul' => $judulKosong, 'santri' => $santri->whereNull($kolom)->values()]);

        return $grup->filter(fn ($g) => $g['santri']->isNotEmpty())
            ->map(function ($g) use ($kolom) {
                if ($kolom === 'kamar_id') {
                    // Di kamar: Ketua, Wakil, lalu urut nomor kasur
                    $g['santri'] = $g['santri']->sortBy([
                        fn ($a, $b) => (['ketua' => 0, 'wakil' => 1][$a->jabatan_kamar] ?? 9) <=> (['ketua' => 0, 'wakil' => 1][$b->jabatan_kamar] ?? 9),
                        fn ($a, $b) => ($a->nomor_kasur ?: 999) <=> ($b->nomor_kasur ?: 999),
                    ])->values();
                }

                return $g;
            })->values();
    }

    /** POST /admin/santri — tombol "Tambah Cepat": langsung jadi santri (status diterima) */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nama_wali'    => ['nullable', 'string', 'max:255'],
            'no_hp_wali'   => ['nullable', 'string', 'max:20'],
            'kota'         => ['nullable', 'string', 'max:255'],
            'kelas_id'     => ['nullable', 'integer', Rule::exists('kelas', 'id')],
            'kamar_id'     => ['nullable', 'integer', Rule::exists('kamar', 'id')],
        ], [
            'nama_lengkap.required' => __('Nama santri wajib diisi.'),
        ]);

        $this->cekKapasitas($data['kamar_id'] ?? null, 1);

        // Nomor pendaftaran dibuat di dalam transaksi agar tidak dobel
        $santri = DB::transaction(fn () => PendaftaranSiswa::create($data + [
            'nomor_pendaftaran' => PendaftaranSiswa::buatNomor(),
            'status'            => PendaftaranSiswa::DITERIMA,
            'diproses_at'       => now(),
        ]));

        return response()->json([
            'message'      => __('Santri :nama berhasil ditambahkan.', ['nama' => $santri->nama_lengkap]),
            'santri'       => $this->baris($santri->load(['kelasMaster', 'kamarMaster'])),
            'kamarOptions' => $this->kamarOptions(),
        ], 201);
    }

    /** POST /admin/santri/massal — tombol "Kelola Massal": pindahkan banyak santri sekaligus */
    public function massal(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids'      => ['required', 'array', 'min:1'],
            'ids.*'    => ['integer', Rule::exists('pendaftaran_siswas', 'id')],
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
            'kamar_id' => ['nullable', 'integer', Rule::exists('kamar', 'id')],
        ], [
            'ids.required' => __('Pilih minimal satu santri.'),
        ]);

        // Hanya kolom yang dipilih yang diubah ("Tidak diubah" = tidak dikirim)
        $ubah = array_filter([
            'kelas_id' => $data['kelas_id'] ?? null,
            'kamar_id' => $data['kamar_id'] ?? null,
        ]);

        if (! $ubah) {
            throw ValidationException::withMessages(['kelas_id' => __('Pilih kelas atau kamar tujuan.')]);
        }

        if (isset($ubah['kamar_id'])) {
            // Santri yang memang sudah di kamar itu tidak dihitung dua kali
            $sudahDiSana = PendaftaranSiswa::whereIn('id', $data['ids'])->where('kamar_id', $ubah['kamar_id'])->count();
            $this->cekKapasitas($ubah['kamar_id'], count($data['ids']) - $sudahDiSana);
        }

        if (isset($ubah['kamar_id'])) {
            // Santri yang benar-benar pindah kamar: nomor kasur lamanya dikosongkan (denah kamar)
            PendaftaranSiswa::whereIn('id', $data['ids'])
                ->where(fn ($q) => $q->whereNull('kamar_id')->orWhere('kamar_id', '!=', $ubah['kamar_id']))
                ->update(['nomor_kasur' => null, 'jabatan_kamar' => null]); // jabatan Ketua/Wakil kamar lama ikut lepas
        }

        PendaftaranSiswa::whereIn('id', $data['ids'])->update($ubah);

        $santri = PendaftaranSiswa::with(['kelasMaster', 'kamarMaster'])
            ->whereIn('id', $data['ids'])
            ->get()
            ->map(fn (PendaftaranSiswa $s) => $this->baris($s));

        return response()->json([
            'message'      => __(':n santri berhasil dipindahkan.', ['n' => count($data['ids'])]),
            'santri'       => $santri,
            'kamarOptions' => $this->kamarOptions(),
        ]);
    }

    /**
     * POST /admin/santri/{santri}/jabatan-kamar — body { jabatan: 'ketua' | 'wakil' | null }
     * Satu kamar hanya 1 ketua & 1 wakil: pemegang jabatan yang lama otomatis jadi anggota biasa.
     * Hasil: jabatan semua anggota kamar itu (supaya tampilan langsung sama dengan server).
     */
    public function jabatanKamar(Request $request, PendaftaranSiswa $santri): JsonResponse
    {
        $data = $request->validate([
            'jabatan' => ['nullable', Rule::in(array_keys(PendaftaranSiswa::JABATAN_KAMAR))],
        ]);
        $jabatan = $data['jabatan'] ?? null;

        if (! $santri->kamar_id) {
            throw ValidationException::withMessages(['jabatan' => __('Santri ini belum punya kamar.')]);
        }

        DB::transaction(function () use ($santri, $jabatan) {
            if ($jabatan) {
                PendaftaranSiswa::where('kamar_id', $santri->kamar_id)->where('jabatan_kamar', $jabatan)
                    ->whereKeyNot($santri->id)->update(['jabatan_kamar' => null]);
            }
            $santri->forceFill(['jabatan_kamar' => $jabatan])->saveQuietly();
        });

        $label = $jabatan ? strtolower(__(PendaftaranSiswa::JABATAN_KAMAR[$jabatan])) : __('anggota biasa');

        return response()->json([
            'message' => __(':nama sekarang :jabatan.', ['nama' => $santri->nama_lengkap, 'jabatan' => $label]),
            'jabatan' => PendaftaranSiswa::where('kamar_id', $santri->kamar_id)->pluck('jabatan_kamar', 'id'),
        ]);
    }

    /* ------------------------------------------------------------------ */

    /** Satu baris tabel untuk Vue */
    private function baris(PendaftaranSiswa $s): array
    {
        return [
            'id'            => $s->id,
            'nama'          => $s->nama_lengkap,
            'nama_arab'     => $s->nama_lengkap_arab,
            'foto'          => $s->berkas_foto ? \Illuminate\Support\Facades\Storage::disk('public')->url($s->berkas_foto) : null,
            'nomor'         => $s->nomor_pendaftaran,
            'kelas_id'      => $s->kelas_id,
            'kamar_id'      => $s->kamar_id,
            'kelas'         => $s->kelasMaster?->nama,
            'kamar'         => $s->kamarMaster?->nama,
            'nomor_kasur'   => $s->nomor_kasur,
            'no_paspor'     => $s->syarat_no_paspor ?: null, // isian "No Paspor" di Persyaratan & Ketentuan; "0" = belum diisi
            'jabatan_kamar' => $s->kamar_id ? $s->jabatan_kamar : null, // ketua | wakil | null
            'jabatan_url'   => route('admin.santri.jabatan-kamar', $s),
            'tanggal_masuk' => ($s->diproses_at ?? $s->created_at)?->translatedFormat('d M Y'),
            'asal' => $s->provinsi,
            'status'        => $s->user_id ? 'aktif' : 'belum punya akun',
            // Kolom persyaratan yang BELUM dicentang admin, mis. ['syarat_paspor', 'syarat_raport']
            'syarat_kurang' => collect(PendaftaranSiswa::SYARAT)->reject(fn ($nama, $kolom) => $s->$kolom)->keys()->values(),
            'detail_url'    => route('admin.pendaftaran.show', $s),
            'hapus_url'     => route('admin.pendaftaran.destroy', $s), // tombol tempat sampah
            'cari'          => $this->teksCari($s), // semua data detail, untuk kotak pencarian
        ];
    }

    /**
     * Gabungan semua data di halaman detail santri (pribadi, alamat, wali, pendidikan,
     * riwayat pondok & kitab, data tambahan) supaya bisa dicari, mis. nama pondok asal.
     */
    private function teksCari(PendaftaranSiswa $s): string
    {
        $pondok = collect($s->riwayat_pondok ?? [])
            ->flatMap(fn ($r) => [$r['asal_pondok'] ?? null, $r['nama_pengasuh'] ?? null, $r['nama_daerah'] ?? null]);
        $kitab = collect($s->riwayat_kitab ?? [])->pluck('nama_kitab');

        return collect([
            $s->nama_lengkap, $s->nama_lengkap_arab, $s->nomor_pendaftaran,
            $s->kelasMaster?->nama, $s->kamarMaster?->nama,
            $s->tempat_lahir, $s->no_hp, $s->email,
            $s->provinsi, $s->kota, $s->kecamatan, $s->kelurahan, $s->alamat,
            $s->nama_wali, $s->pekerjaan_wali, $s->hubungan_wali, $s->no_hp_wali,
            $s->nama_muarrif, $s->no_hp_muarrif, $s->nama_butuh, $s->no_hp_nya,
            // Data berkode: tulisan aslinya + terjemahannya (sama seperti yang tampil di halaman detail)
            ...collect([
                PendaftaranSiswa::STATUS_PERNIKAHAN[$s->status_pernikahan] ?? null,
                PendaftaranSiswa::PENDIDIKAN_TERAKHIR[$s->pendidikan_terakhir] ?? null,
                PendaftaranSiswa::PERNAH_DAUROH[$s->pernah_dauroh] ?? null,
            ])->filter()->flatMap(fn ($teks) => [$teks, __($teks)])->all(),
            $s->nama_sekolah, $s->nama_daerah,
            $s->marhalah, $s->lama_belajar, $s->kesehatan, $s->status_ekonomi, $s->alumni,
        ])->merge($pondok)->merge($kitab)
            ->filter(fn ($nilai) => is_scalar($nilai) && $nilai !== '')
            ->implode(' | ');
    }

    /** Pilihan kamar aktif, lengkap dengan isi/kapasitas, mis. "Kamar Umar (3/12)" */
    private function kamarOptions()
    {
        return Kamar::ordered()->where('is_active', true)->withCount('santri')->get()
            ->map(fn (Kamar $k) => [
                'id' => $k->id, 'nama' => $k->nama, 'label' => $k->label_isi,
                // untuk kartu kamar & denah di halaman Data Santri
                'kapasitas' => (int) $k->kapasitas, 'kasur_per_baris' => $k->kasur_per_baris ?: 4,
            ]);
    }

    /** Tolak kalau kamar tidak cukup untuk $tambahan santri baru (kapasitas 0 = tanpa batas) */
    private function cekKapasitas(?int $kamarId, int $tambahan): void
    {
        $kamar = $kamarId ? Kamar::withCount('santri')->find($kamarId) : null;

        if (! $kamar || $kamar->kapasitas <= 0 || $tambahan <= 0) {
            return;
        }

        $sisa = $kamar->kapasitas - $kamar->santri_count;

        if ($tambahan > $sisa) {
            throw ValidationException::withMessages([
                'kamar_id' => __('Kamar :nama hanya tersisa :sisa tempat (kapasitas :kapasitas).', ['nama' => $kamar->nama, 'sisa' => $sisa, 'kapasitas' => $kamar->kapasitas]),
            ]);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
