<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BulanAjaran;
use App\Models\JadwalMengajar;
use App\Models\Kelas;
use App\Models\Kitab;
use App\Models\PendaftaranAsatid;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WaktuPelajaran;
use App\Support\EksporDokumen;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Akademik > Jadwal Mengajar
 * Jadwal per bulan ajaran: baris = jam pelajaran (Master Data > Waktu Pelajaran), kolom = hari.
 * Tiap slot berisi kelas + kitab (Kurikulum) + ustadz (akun asatid yang sudah diterima).
 * Jadwal ini tampil juga di dasbor asatid (menu Jadwal Pelajaran).
 *
 * Bentrok ustadz, kelas dobel, dan kitab melebihi frekuensi TIDAK ditolak saat menyimpan:
 * semuanya tetap bisa diletakkan, lalu halaman menampilkannya di kotak eror paling atas supaya diperbaiki.
 * Tombol Pengaturan: Tambah Pelajaran (store), Hapus Pelajaran (hapusBanyak), Ganti Ustadz (gantiUstadz).
 */
class JadwalMengajarController extends Controller
{
    /** Simpanan ustadzList() supaya tidak dibaca dua kali dari database dalam satu permintaan */
    private ?Collection $ustadz = null;

    public function index(Request $request)
    {
        $tahunList = TahunAjaran::with('bulan')->orderByDesc('is_active')->orderByDesc('tanggal_mulai')->get();
        $bulan = $request->query('bulan')
            ? BulanAjaran::with('tahunAjaran')->find($request->query('bulan'))
            : BulanAjaran::aktif();
        $bulan ??= $tahunList->first()?->bulan->first()?->load('tahunAjaran');

        $kelasFilter = $request->query('kelas');
        $tampilan = in_array($request->query('tampilan'), ['grid', 'ustadz', 'kelas'], true) ? $request->query('tampilan') : 'grid';

        // Semua jadwal bulan ini (semua kelas). Saringan kelas dikerjakan di layar, supaya
        // pengecekan eror (mis. ustadz bentrok dengan kelas lain) selalu melihat seluruh jadwal.
        $jadwal = $bulan
            ? JadwalMengajar::with(['kelas', 'kitab', 'ustadz:id,name'])->where('bulan_ajaran_id', $bulan->id)->get()
            : collect();

        return view('admin.akademik.jadwal', [
            'tahunList' => $tahunList,
            'bulan' => $bulan,
            'dataJadwal' => $this->barisJadwal($jadwal, $bulan),
            'waktuList' => WaktuPelajaran::ordered()->where('is_active', true)->get(),
            'kelasList' => Kelas::ordered()->get(),
            'kitabList' => Kitab::where('is_active', true)->orderBy('nama')->get(),
            // Kitab kurikulum bulan ini (tahun ajaran & bulan ke cocok) -> ditampilkan di pilihan form
            'kitabBulanIni' => $bulan ? Kitab::untukBulan($bulan)->pluck('id') : collect(),
            'ustadzList' => $this->ustadzList(),
            'kelasFilter' => $kelasFilter,
            'tampilan' => $tampilan,
        ]);
    }

    /**
     * GET /admin/jadwal/export — Print, PDF, atau Word.
     * kelompok: semua (satu tabel) | kelas | ustadz (satu tabel untuk tiap kelas/ustadz).
     */
    public function export(Request $request)
    {
        $v = $request->validate([
            'format'   => ['required', Rule::in(EksporDokumen::FORMAT)],
            'bulan'    => ['required', 'integer', Rule::exists('bulan_ajaran', 'id')],
            'kelompok' => ['nullable', Rule::in(['semua', 'kelas', 'ustadz'])],
            'kelas'    => ['nullable', 'integer'],
            'ustadz'   => ['nullable', 'integer'],
            'pisah'    => ['nullable', 'boolean'],
        ]);
        $kelompok = $v['kelompok'] ?? 'semua';
        $bulan = BulanAjaran::with('tahunAjaran')->findOrFail($v['bulan']);

        $jadwal = JadwalMengajar::with(['kelas', 'kitab'])
            ->where('bulan_ajaran_id', $bulan->id)
            ->when($v['kelas'] ?? null, fn ($q, $k) => $q->where('kelas_id', $k))
            ->when($kelompok === 'ustadz' ? ($v['ustadz'] ?? null) : null, fn ($q, $u) => $q->where('user_id', $u))
            ->get();

        $ustadzList = $this->ustadzList();
        $namaUstadz = $ustadzList->pluck('nama', 'id');
        $arabUstadz = $ustadzList->pluck('arab', 'id');
        $urutKelas = Kelas::ordered()->pluck('id')->flip();
        $semuaWaktu = WaktuPelajaran::ordered()->get();

        // Satu kelompok = satu tabel; hanya jam yang berisi pelajaran yang ditampilkan
        $buatGrup = fn ($isi, $judul, $arab = null) => [
            'judul' => $judul,
            'arab' => $arab,
            'waktu' => $semuaWaktu->whereIn('id', $isi->pluck('waktu_pelajaran_id'))->values(),
            'slot' => $isi->sortBy(fn ($j) => $urutKelas[$j->kelas_id] ?? 999)->groupBy(fn ($j) => $j->waktu_pelajaran_id . '-' . $j->hari),
            'tampilKelas' => $kelompok !== 'kelas',
            'tampilUstadz' => $kelompok !== 'ustadz',
        ];

        $grup = match ($kelompok) {
            'kelas' => $jadwal->groupBy('kelas_id')
                ->sortBy(fn ($isi, $id) => $urutKelas[$id] ?? 999)
                ->map(fn ($isi) => $buatGrup($isi, $isi->first()->kelas?->nama ?? '-'))->values(),
            'ustadz' => $jadwal->groupBy(fn ($j) => $j->user_id ?? 0)
                ->sortBy(fn ($isi, $id) => $id ? ($namaUstadz[$id] ?? '') : "\u{10FFFF}") // belum ada ustadz di akhir
                ->map(fn ($isi, $id) => $buatGrup($isi, $namaUstadz[$id] ?? __('Belum ada ustadz'), $arabUstadz[$id] ?? null))->values(),
            default => $jadwal->isEmpty() ? collect() : collect([$buatGrup($jadwal, null)]),
        };

        $namaKelompok = ['semua' => __('Semua Kelas'), 'kelas' => __('Per Kelas'), 'ustadz' => __('Per Ustadz')][$kelompok];

        return EksporDokumen::kirim('admin.export.jadwal', [
            'judul'      => __('Jadwal Pelajaran') . ' · ' . $namaKelompok,
            'keterangan' => __('Tahun Ajaran') . ' ' . $bulan->tahunAjaran?->nama . ('H'),
            'grup'       => $grup,
            'hariList'   => collect(JadwalMengajar::HARI)->only($jadwal->pluck('hari')->unique()->all())->all(),
            'namaUstadz' => $namaUstadz,
            'arabUstadz' => $arabUstadz,
            'pisah'      => $request->boolean('pisah'),
        ], $v['format'], 'jadwal-pelajaran-' . $kelompok, true);
    }

    /**
     * Pengaturan > Tambah Pelajaran: satu kelas + satu kitab + satu ustadz di satu atau banyak hari & jam sekaligus.
     * slot = [{hari: 1, waktu: 2}, {hari: 3, waktu: 2}, ...]
     * Tidak ditolak walaupun bentrok / kelas dobel / melebihi frekuensi: erornya tampil di kotak atas halaman.
     * Dijawab JSON: baris baru langsung ditambahkan ke layar tanpa memuat ulang halaman.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'bulan_ajaran_id' => ['required', 'integer', Rule::exists('bulan_ajaran', 'id')],
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'kitab_id' => ['nullable', 'integer', Rule::exists('kitab', 'id')],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', PendaftaranAsatid::ROLE)],
            'catatan' => ['nullable', 'string', 'max:255'],
            'slot' => ['required', 'array', 'min:1', 'max:100'],
            'slot.*.hari' => ['required', 'integer', Rule::in(array_keys(JadwalMengajar::HARI))],
            'slot.*.waktu' => ['required', 'integer', Rule::in(WaktuPelajaran::pluck('id')->all())],
        ], [
            'kelas_id.required' => __('Pilih kelas.'),
            'slot.required' => __('Pilih minimal satu hari dan satu jam pelajaran.'),
            'user_id.exists' => __('Ustadz harus akun asatid yang sudah diterima.'),
        ]);

        $isi = [
            'bulan_ajaran_id' => $data['bulan_ajaran_id'],
            'kelas_id' => $data['kelas_id'],
            'kitab_id' => $data['kitab_id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'catatan' => $data['catatan'] ?? null,
        ];
        $baru = DB::transaction(fn () => collect($data['slot'])
            ->unique(fn ($s) => $s['hari'] . '-' . $s['waktu']) // hari & jam yang sama terkirim dua kali = satu
            ->map(fn ($s) => JadwalMengajar::create($isi + ['hari' => (int) $s['hari'], 'waktu_pelajaran_id' => (int) $s['waktu']]))
            ->values());

        return response()->json([
            'pesan' => __(':jumlah pelajaran ditambahkan.', ['jumlah' => $baru->count()]),
            'baris' => $this->barisJadwal($baru, BulanAjaran::find($data['bulan_ajaran_id'])),
        ]);
    }

    /** Jendela Ubah Jadwal (ikon pensil). Bentrok / kelas dobel / melebihi frekuensi tidak ditolak: tampil di kotak eror. */
    public function update(Request $request, JadwalMengajar $jadwal)
    {
        $data = $this->validasi($request);
        // Centang "Tukar": jam tujuan berisi pelajaran kelas yang sama -> keduanya bertukar tempat
        if ($request->boolean('tukar')) {
            $this->tukarKartu($jadwal, (int) $data['hari'], (int) $data['waktu_pelajaran_id'], $data);

            return back()->with('success', __('Jadwal ditukar.'));
        }
        $jadwal->update($data);

        return back()->with('success', __('Jadwal diperbarui.'));
    }

    public function destroy(JadwalMengajar $jadwal)
    {
        $jadwal->delete();

        return back()->with('success', __('Jadwal dihapus.'));
    }

    /** Pengaturan > Hapus Pelajaran: hapus satu atau banyak jadwal sekaligus (yang dicentang / tombol tong sampah). */
    public function hapusBanyak(Request $request)
    {
        $data = $request->validate([
            'bulan_ajaran_id' => ['required', 'integer'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], ['ids.required' => __('Centang dulu pelajaran yang mau dihapus.')]);

        $ids = JadwalMengajar::where('bulan_ajaran_id', $data['bulan_ajaran_id'])->whereIn('id', $data['ids'])->pluck('id');
        JadwalMengajar::whereIn('id', $ids)->delete();

        return response()->json([
            'pesan' => __(':jumlah pelajaran dihapus.', ['jumlah' => $ids->count()]),
            'ids' => $ids,
        ]);
    }

    /**
     * Pengaturan > Ganti Ustadz: ganti ustadz di satu atau banyak jadwal sekaligus. user_id kosong = ustadz dikosongkan.
     * Tetap disimpan walaupun ustadz baru sudah mengajar di jam yang sama (layar memberi tanda merah).
     */
    public function gantiUstadz(Request $request)
    {
        $data = $request->validate([
            'bulan_ajaran_id' => ['required', 'integer', Rule::exists('bulan_ajaran', 'id')],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', PendaftaranAsatid::ROLE)],
        ], [
            'ids.required' => __('Centang dulu pelajaran yang mau diganti ustadznya.'),
            'user_id.exists' => __('Ustadz harus akun asatid yang sudah diterima.'),
        ]);

        $ids = JadwalMengajar::where('bulan_ajaran_id', $data['bulan_ajaran_id'])->whereIn('id', $data['ids'])->pluck('id');
        JadwalMengajar::whereIn('id', $ids)->update(['user_id' => $data['user_id'] ?? null]);

        return response()->json([
            'pesan' => __('Ustadz diganti di :jumlah pelajaran.', ['jumlah' => $ids->count()]),
            'baris' => $this->barisJadwal(JadwalMengajar::whereIn('id', $ids)->get(), BulanAjaran::find($data['bulan_ajaran_id'])),
        ]);
    }

    /**
     * Kartu ditarik ke slot lain di tampilan Grid: "pindah" (ganti hari/jam), "salin" (tambah jadwal sama di hari/jam baru),
     * atau "tukar" (slot tujuan sudah berisi pelajaran kelas yang sama: kedua kartu bertukar tempat, kitab & ustadz ikut kartunya).
     * Tidak ditolak walaupun bentrok (tampil di kotak eror). Langsung tersimpan; dijawab JSON supaya halaman tidak dimuat ulang.
     */
    public function geser(Request $request, JadwalMengajar $jadwal)
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['pindah', 'salin', 'tukar'])],
            'hari' => ['required', 'integer', Rule::in(array_keys(JadwalMengajar::HARI))],
            'waktu_pelajaran_id' => ['required', 'integer', Rule::exists('waktu_pelajaran', 'id')],
        ]);
        $baru = ['hari' => (int) $data['hari'], 'waktu_pelajaran_id' => (int) $data['waktu_pelajaran_id']]
            + $jadwal->only(['bulan_ajaran_id', 'kelas_id', 'kitab_id', 'user_id', 'catatan']);

        if ($data['mode'] === 'tukar') {
            $asal = ['hari' => $jadwal->hari, 'waktu_pelajaran_id' => $jadwal->waktu_pelajaran_id];
            $pasangan = $this->tukarKartu($jadwal, $baru['hari'], $baru['waktu_pelajaran_id']);

            return response()->json([
                'pesan' => __('Jadwal ditukar.'),
                'id' => $jadwal->id,
                'pasangan_id' => $pasangan->id,
                'pasangan_hari' => $asal['hari'],
                'pasangan_waktu' => $asal['waktu_pelajaran_id'],
            ]);
        }

        if ($data['mode'] === 'pindah') {
            $jadwal->update($baru);

            return response()->json(['pesan' => __('Jadwal dipindah.'), 'id' => $jadwal->id]);
        }

        $salinan = JadwalMengajar::create($baru);

        return response()->json(['pesan' => __('Jadwal disalin.'), 'id' => $salinan->id]);
    }

    /**
     * Tukar tempat dua kartu satu kelas: $jadwal ke slot tujuan, kartu di slot tujuan ke slot asal $jadwal.
     * Kartunya yang dipindah (bukan isinya), jadwal riwayat seperti tanda pelajaran tetap ikut kartunya.
     * $isiBaru = isi form (kitab, ustadz, catatan baru). Kosong = isi kartu tidak diganti (geser kartu).
     * Bentrok ustadz / frekuensi tidak ditolak (tampil di kotak eror). Hasil: kartu pasangan (sekarang di slot asal $jadwal).
     */
    private function tukarKartu(JadwalMengajar $jadwal, int $hari, int $waktuId, array $isiBaru = []): JadwalMengajar
    {
        if (isset($isiBaru['kelas_id']) && (int) $isiBaru['kelas_id'] !== (int) $jadwal->kelas_id) {
            throw ValidationException::withMessages(['jadwal' => __('Tukar hanya bisa dengan pelajaran kelas yang sama.')]);
        }
        $pasangan = JadwalMengajar::where('bulan_ajaran_id', $jadwal->bulan_ajaran_id)
            ->where('kelas_id', $jadwal->kelas_id)->where('hari', $hari)->where('waktu_pelajaran_id', $waktuId)
            ->whereKeyNot($jadwal->id)->first();
        if (! $pasangan) {
            throw ValidationException::withMessages(['jadwal' => __('Tidak ada pelajaran kelas ini di tempat tujuan untuk ditukar. Muat ulang halaman lalu coba lagi.')]);
        }

        $asal = ['hari' => $jadwal->hari, 'waktu_pelajaran_id' => $jadwal->waktu_pelajaran_id];
        $tujuan = ['hari' => $hari, 'waktu_pelajaran_id' => $waktuId];

        // Kartu ini diparkir dulu di hari 0, baru kedua kartu ditaruh di tempat barunya
        // (aman juga untuk database lama yang masih melarang satu kelas punya dua pelajaran di jam yang sama)
        DB::transaction(function () use ($jadwal, $pasangan, $asal, $tujuan, $isiBaru) {
            $jadwal->update(['hari' => 0]);
            $pasangan->update($asal);
            $jadwal->update(array_merge($isiBaru, $tujuan));
        });

        return $pasangan;
    }

    /* ---------------- Bantuan ---------------- */

    /**
     * Data jadwal untuk layar (Vue). Dipakai saat halaman dibuka dan dikirim balik setelah
     * Tambah Pelajaran / Ganti Ustadz, supaya bentuk datanya selalu sama.
     */
    private function barisJadwal(Collection $jadwal, ?BulanAjaran $bulan): array
    {
        if ($jadwal->isEmpty()) {
            return [];
        }
        // Hasil Tambah Pelajaran berupa koleksi biasa: dijadikan koleksi Eloquent supaya relasinya bisa dimuat sekaligus
        $jadwal = (new EloquentCollection($jadwal->all()))->loadMissing(['kelas', 'kitab', 'ustadz:id,name']);
        $ustadz = $this->ustadzList()->keyBy('id');
        $indeksKelas = Kelas::ordered()->pluck('id')->flip();
        $kurikulum = $bulan ? Kitab::untukBulan($bulan)->pluck('id')->flip() : collect();

        return $jadwal->map(function (JadwalMengajar $j) use ($ustadz, $indeksKelas, $kurikulum) {
            $u = $j->user_id ? ($ustadz[$j->user_id] ?? null) : null;
            $nama = $u->nama ?? $j->ustadz?->name; // akun yang bukan asatid lagi: tetap tampil nama akunnya

            return [
                'id' => $j->id,
                'hari' => (int) $j->hari,
                'waktu' => (int) $j->waktu_pelajaran_id,
                'kelas_id' => $j->kelas_id,
                'kitab_id' => $j->kitab_id,
                'user_id' => $j->user_id,
                'catatan' => $j->catatan,
                'kelas' => $j->kelas?->nama,
                'kitab' => $j->kitab?->nama,
                'frekuensi' => $j->kitab?->frekuensi, // batas jadwal kitab ini per kelas dalam seminggu
                'kurikulum' => ! $j->kitab_id || isset($kurikulum[$j->kitab_id]), // false = kitab bukan kurikulum bulan ini
                'ustadz' => $nama,
                'ustadz_arab' => $u->arab ?? null, // nama Arab ustadz (tampil di bawah nama Indonesia)
                'ustadz_aktif' => ! $j->user_id || ($u && $u->aktif), // false = akun nonaktif / bukan asatid lagi
                'inisial' => self::inisial($nama),
                'warna' => ($indeksKelas[$j->kelas_id] ?? 0) % 6, // indeks warna kelas
            ];
        })->values()->all();
    }

    /** Inisial nama ustadz di kartu, mis. "Ustadz Ahmad Fauzi" -> "AF" */
    private static function inisial(?string $nama): string
    {
        $nama = preg_replace('/^(Ustadz|Ust\.?|Syekh|KH\.?)\s+/i', '', trim((string) $nama));

        return collect(preg_split('/\s+/', $nama))->filter()->take(3)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    }

    /**
     * Akun asatid yang sudah diterima: [id, nama, arab, aktif]
     * (nama Indonesia & Arab dari data pendaftaran asatid bila ada; aktif = false bila dinonaktifkan di Sistem > Daftar User)
     */
    private function ustadzList(): Collection
    {
        if ($this->ustadz) {
            return $this->ustadz;
        }
        $data = PendaftaranAsatid::whereNotNull('user_id')->get(['user_id', 'nama_lengkap', 'nama_lengkap_arab'])->keyBy('user_id');

        return $this->ustadz = User::where('role', PendaftaranAsatid::ROLE)->orderBy('name')->get(['id', 'name', 'aktif'])
            ->map(fn ($u) => (object) [
                'id' => $u->id,
                'nama' => $data[$u->id]->nama_lengkap ?? $u->name,
                'arab' => $data[$u->id]->nama_lengkap_arab ?? null,
                'aktif' => $u->aktif !== false,
            ])
            ->sortBy('nama')->values();
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'bulan_ajaran_id' => ['required', 'integer', Rule::exists('bulan_ajaran', 'id')],
            'hari' => ['required', 'integer', Rule::in(array_keys(JadwalMengajar::HARI))],
            'waktu_pelajaran_id' => ['required', 'integer', Rule::exists('waktu_pelajaran', 'id')],
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'kitab_id' => ['nullable', 'integer', Rule::exists('kitab', 'id')],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', PendaftaranAsatid::ROLE)],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'kelas_id.required' => __('Pilih kelas.'),
            'waktu_pelajaran_id.required' => __('Pilih jam pelajaran.'),
            'user_id.exists' => __('Ustadz harus akun asatid yang sudah diterima.'),
        ]);
    }
}
