<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\BidangIlmu;
use App\Models\BulanAjaran;
use App\Models\CatatanSiswa;
use App\Models\JadwalMengajar;
use App\Models\Kelas;
use App\Models\Kitab;
use App\Models\KitabDinilai;
use App\Models\NilaiHarian;
use App\Models\NilaiUjian;
use App\Models\PendaftaranAsatid;
use App\Models\PendaftaranSiswa;
use App\Models\SoalUjian;
use App\Models\Ujian;
use App\Models\NilaiUjianLisan;
use App\Models\UjianLisan;
use App\Models\User;
use App\Support\DaftarKitab;
use App\Support\DataCatatan;
use App\Support\NamaArab;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Admin > Penilaian.
 * - Kelas & Pelajaran : Nilai Harian (6 penilaian dari asatid, lihat App\Models\NilaiHarian)
 *                         + kitab yang harus dinilai & siapa yang sudah / belum (lihat App\Models\KitabDinilai)
 *                       / Ujian Lisan (pengaturan + nilai dari asatid & admin, lihat App\Models\UjianLisan & NilaiUjianLisan)
 *                       / Ujian (alurnya menyusul)
 * - Catatan           : catatan Pencapaian & Pelanggaran dari asatid
 *                       (+ Terlambat/Alfa dari absensi sebagai pelanggaran), lihat App\Support\DataCatatan
 */
class PenilaianController extends Controller
{
    public const BAGIAN_KELAS = ['harian', 'lisan', 'ujian'];

    /**
     * GET /admin/penilaian/kelas?tab=harian|lisan|ujian
     * Nilai Harian disaring: &kelas_id=&kitab_id=&bulan_id= (kosong = bulan ajaran aktif, "semua" = semua bulan);
     * satu santri + kitab + bulan ajaran = satu nilai. Rekap per santri dihitung Vue.
     */
    public function kelas(Request $request)
    {
        $tab = in_array($request->query('tab'), self::BAGIAN_KELAS, true) ? $request->query('tab') : 'harian';

        $f = $request->validate([
            'kelas_id' => ['nullable', 'integer'],
            'kitab_id' => ['nullable', 'integer'],
            'bulan_id' => ['nullable', 'regex:/^(\d+|semua)$/'],
        ]);
        $bulanId = $f['bulan_id'] ?? (string) (BulanAjaran::aktif()?->id ?? 'semua');

        $nilai = NilaiHarian::with(['siswa', 'kelas:id,nama', 'kitab:id,nama', 'bulanAjaran:id,nama', 'penilai:id,name'])
            ->when($f['kelas_id'] ?? null, fn ($q, $v) => $q->where('kelas_id', $v))
            ->when($f['kitab_id'] ?? null, fn ($q, $v) => $q->where('kitab_id', $v))
            ->when($bulanId !== 'semua', fn ($q) => $q->where('bulan_ajaran_id', $bulanId))
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->get()
            ->tap(fn ($n) => NamaArab::untukUser($n->pluck('dinilai_oleh'))) // nama Arab penilai sekaligus
            ->map(fn (NilaiHarian $n) => $n->baris())->values();
        $ujianTulis = Ujian::daftar();

        return view('admin.penilaian.kelas', [
            'tab'       => $tab,
            'nilai'     => $nilai,
            'aspek'     => NilaiHarian::daftarAspek(),
            // tab Nilai Harian: panel Nilai | Sudah & Belum Dinilai | Pengaturan
            'panelHarian' => in_array($request->query('panel'), ['belum', 'atur'], true) ? $request->query('panel') : 'nilai',
            'kelasList' => Kelas::ordered()->get(['id', 'nama', 'is_active']),
            'kitabList' => Kitab::orderBy('nama')->get(['id', 'nama']),
            'bulanList' => BulanAjaran::with('tahunAjaran:id,nama')->orderByDesc('tahun_ajaran_id')->orderByDesc('urutan')
                ->get(['id', 'tahun_ajaran_id', 'nama', 'urutan', 'is_active']),
            'saring'    => [
                'kelas_id' => $f['kelas_id'] ?? null,
                'kitab_id' => $f['kitab_id'] ?? null,
                'bulan_id' => $bulanId,
            ],
            'saringDiubah' => (bool) array_filter($f),
            // Ujian Lisan
            'ujianLisan' => UjianLisan::daftar(),
            'nilaiLisan' => NilaiUjianLisan::with(['siswa.kelasMaster', 'penilai:id,name'])
                ->orderByDesc('tanggal')->orderByDesc('id')->get()
                ->tap(fn ($n) => NamaArab::untukUser($n->pluck('dinilai_oleh'))) // nama Arab penilai sekaligus
                ->map(fn (NilaiUjianLisan $n) => $n->baris())->values(),
            'fanList'    => BidangIlmu::orderBy('urutan')->orderBy('nama')->get(['id', 'nama']),
            'kitabFan'   => Kitab::orderBy('nama')->get(['id', 'nama', 'bidang_ilmu_id', 'tahun_ajaran_id', 'bulan_ke', 'is_active']), // tahun ajaran + bulan ke- : saringan kitab per bulan di Pengaturan Ujian
            'siswaList'  => DataCatatan::daftarSiswa(),
            // Ujian (tulis): pengaturan + nilai dari asatid + jumlah soal per kitab (lihat Admin\UjianController)
            'ujianTulis' => $ujianTulis,
            'pengumpulUjian' => JadwalMengajar::pengumpulUjian($ujianTulis), // siapa yang harus mengumpulkan nilainya
            'nilaiUjian' => NilaiUjian::with(NilaiUjian::MUAT)->orderByDesc('tanggal')->orderByDesc('id')->get()
                ->tap(fn ($n) => NamaArab::untukUser($n->pluck('dinilai_oleh')))
                ->map(fn (NilaiUjian $n) => $n->baris())->values(),
            'soalUjian'  => SoalUjian::with(['pembuat:id,name', 'pemeriksa:id,name'])->latest('id')->get()
                ->tap(fn ($s) => NamaArab::untukUser($s->pluck('dibuat_oleh')))
                ->map(fn (SoalUjian $s) => $s->baris())->values(),
            // tab Ujian: panel Nilai | Soal Ujian | Jawaban Siswa | Tugas Mengoreksi Soal
            'panelUjian' => in_array($request->query('panel'), ['soal', 'jawaban', 'tugas'], true) ? $request->query('panel') : 'nilai',
            // Bulan ajaran untuk Pengaturan Ujian (centang bulan) & saringan bulan, urut tahun ajaran lalu urutan bulan
            'bulanUjian' => BulanAjaran::with('tahunAjaran:id,nama')->orderBy('tahun_ajaran_id')->orderBy('urutan')->get()
                ->map(fn ($b) => ['id' => $b->id, 'nama' => $b->nama, 'ta' => $b->tahunAjaran?->nama, 'ta_id' => $b->tahun_ajaran_id, 'urutan' => (int) $b->urutan, 'aktif' => (bool) $b->is_active])->values(),
        ]);
    }

    /* =====================================================================
     |  Ujian Lisan
     * ===================================================================== */

    /** POST /admin/penilaian/ujian-lisan — tambah / ubah pengaturan ujian (isi "id" = ubah) */
    public function simpanUjianLisan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id'                 => ['nullable', 'integer', 'exists:ujian_lisan,id'],
            'bidang_ilmu_id'     => ['required', 'integer', 'exists:bidang_ilmu,id'],
            'kitab_id'           => ['nullable', 'integer', Rule::exists('kitab', 'id')->where('bidang_ilmu_id', (int) $request->input('bidang_ilmu_id'))],
            'nilai_pertanyaan'   => ['required', 'array', 'min:1', 'max:' . UjianLisan::MAKS_PERTANYAAN],
            'nilai_pertanyaan.*' => ['required', 'integer', 'min:1', 'max:' . UjianLisan::MAKS_NILAI],
            'is_active'          => ['boolean'],
            // Siswa yang ikut: semua, atau kelas_ids dan / atau siswa_ids
            'semua_siswa'        => ['sometimes', 'boolean'],
            'kelas_ids'          => ['array'],
            'kelas_ids.*'        => ['integer'],
            'siswa_ids'          => ['array'],
            'siswa_ids.*'        => ['integer'],
        ], [
            'bidang_ilmu_id.required'     => __('Pilih fan / kategori.'),
            'bidang_ilmu_id.exists'       => __('Fan / kategori tidak ditemukan.'),
            'kitab_id.exists'             => __('Kitab ini bukan dari fan yang dipilih.'),
            'nilai_pertanyaan.required'   => __('Isi jumlah pertanyaan.'),
            'nilai_pertanyaan.max'        => __('Pertanyaan paling banyak :max.'),
            'nilai_pertanyaan.*.required' => __('Nilai tiap pertanyaan wajib diisi.'),
            'nilai_pertanyaan.*.min'      => __('Nilai tiap pertanyaan minimal 1.'),
            'nilai_pertanyaan.*.max'      => __('Nilai tiap pertanyaan paling besar :max.'),
        ]);

        $ujian = UjianLisan::findOrNew($data['id'] ?? null);
        $ujian->fill([
            'bidang_ilmu_id'   => $data['bidang_ilmu_id'],
            'kitab_id'         => $data['kitab_id'] ?? null,
            'nilai_pertanyaan' => $data['nilai_pertanyaan'],
            'is_active'        => $data['is_active'] ?? true,
        ]);
        // Tidak ikut dikirim (tombol Aktif / Mati) = pesertanya tetap
        if (array_key_exists('semua_siswa', $data)) {
            $ujian->aturPeserta((bool) $data['semua_siswa'], $data['kelas_ids'] ?? [], $data['siswa_ids'] ?? []);
        }
        $ujian->save();

        return response()->json([
            'message' => $ujian->wasRecentlyCreated ? __('Ujian lisan ditambahkan.') : __('Pengaturan ujian lisan disimpan.'),
            'ujian'   => UjianLisan::daftar(),
        ]);
    }

    /** DELETE /admin/penilaian/ujian-lisan/{ujian} — nilai yang sudah ada tetap tersimpan (nama fan & kitab sudah disalin) */
    public function hapusUjianLisan(UjianLisan $ujian): JsonResponse
    {
        $ujian->delete();

        return response()->json(['message' => __('Ujian lisan dihapus. Nilai yang sudah ada tetap tersimpan.'), 'ujian' => UjianLisan::daftar()]);
    }

    /** POST /admin/penilaian/nilai-lisan — admin ikut menilai (sama seperti asatid) */
    public function simpanNilaiLisan(Request $request): JsonResponse
    {
        $nilai = NilaiUjianLisan::simpanDari($request);

        return response()->json([
            'message' => __('Nilai ujian lisan :nama tersimpan: :total dari :maks.', [
                'nama' => $nilai->siswa?->nama_lengkap, 'total' => $nilai->total, 'maks' => $nilai->total_maks,
            ]),
            'baris' => $nilai->baris(),
        ]);
    }

    /** DELETE /admin/penilaian/nilai-lisan/{nilai} — hapus nilai ujian lisan yang salah */
    public function hapusNilaiLisan(NilaiUjianLisan $nilai): JsonResponse
    {
        $nilai->delete();

        return response()->json(['message' => __('Nilai ujian lisan dihapus.')]);
    }

    /** PUT /admin/penilaian/nilai-harian/{nilai} — ubah 6 penilaian (batasnya dari NilaiHarian::ASPEK, total dihitung model) */
    public function ubahNilaiHarian(Request $request, NilaiHarian $nilai): JsonResponse
    {
        $aturan = collect(NilaiHarian::ASPEK)->mapWithKeys(fn ($a, $kolom) => [$kolom => ['required', 'integer', 'min:0', 'max:' . $a[1]]])->all();
        $nama = collect(NilaiHarian::ASPEK)->mapWithKeys(fn ($a, $kolom) => [$kolom => __($a[0])])->all();

        $nilai->update($request->validate($aturan, [], $nama));
        $nilai->load(['siswa', 'kelas:id,nama', 'kitab:id,nama', 'bulanAjaran:id,nama', 'penilai:id,name']);

        return response()->json([
            'message' => __('Nilai harian :nama diperbarui.', ['nama' => $nilai->siswa?->nama_lengkap]),
            'baris'   => $nilai->baris(),
        ]);
    }

    /** DELETE /admin/penilaian/nilai-harian/{nilai} — hapus nilai harian yang salah */
    public function hapusNilaiHarian(NilaiHarian $nilai): JsonResponse
    {
        $nilai->delete();

        return response()->json(['message' => __('Nilai harian dihapus.')]);
    }

    /** GET /admin/penilaian/nilai-harian/pengaturan?bulan_id= — kitab yang harus dinilai bulan itu & siapa yang sudah / belum */
    public function pengaturanHarian(Request $request): JsonResponse
    {
        $data = $request->validate(['bulan_id' => ['required', 'integer', 'exists:bulan_ajaran,id']]);

        return response()->json($this->isiPengaturanHarian(BulanAjaran::find($data['bulan_id'])));
    }

    /**
     * PUT /admin/penilaian/nilai-harian/pengaturan — simpan kitab yang harus dinilai di satu atau beberapa kelas sekaligus (satu bulan).
     * kelas = [{id, kitab: [id, ...]}, ...], tiap kelas punya daftar kitabnya sendiri. Kelas yang tidak dikirim tidak berubah.
     * Kitab yang dilepas: nilainya tetap tersimpan. Asatidnya tidak dipilih, selalu mengikuti Jadwal Mengajar.
     */
    public function simpanPengaturanHarian(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bulan_id'        => ['required', 'integer', 'exists:bulan_ajaran,id'],
            'kelas'           => ['required', 'array'],
            'kelas.*.id'      => ['required', 'integer', 'distinct', 'exists:kelas,id'],
            'kelas.*.kitab'   => ['present', 'array'],
            'kelas.*.kitab.*' => ['required', 'integer', Rule::in(Kitab::pluck('id'))],
        ], ['kelas.*.kitab.*.in' => __('Ada kitab yang tidak ditemukan. Muat ulang halaman.')]);
        $bulan = BulanAjaran::find($data['bulan_id']);
        $kelas = collect($data['kelas']);

        DB::transaction(fn () => $kelas->each(function ($k) use ($bulan) {
            $kunci = ['bulan_ajaran_id' => $bulan->id, 'kelas_id' => $k['id']];
            KitabDinilai::where($kunci)->whereNotIn('kitab_id', $k['kitab'])->delete();
            foreach ($k['kitab'] as $id) {
                KitabDinilai::firstOrCreate($kunci + ['kitab_id' => $id]);
            }
        }));

        return response()->json([
            'message' => $kelas->count() > 1
                ? __('Pengaturan :bulan disimpan untuk :n kelas.', ['bulan' => $bulan->nama, 'n' => $kelas->count()])
                : __('Pengaturan :kelas (:bulan) disimpan. Kitab yang harus dinilai: :n.', [
                    'kelas' => Kelas::find($kelas->first()['id'])->nama, 'bulan' => $bulan->nama, 'n' => count($kelas->first()['kitab']),
                ]),
        ] + $this->isiPengaturanHarian($bulan));
    }

    /** Isi panel Pengaturan & Sudah / Belum Dinilai untuk satu bulan */
    private function isiPengaturanHarian(BulanAjaran $bulan): array
    {
        $isi = KitabDinilai::keadaan($bulan);
        // Akun yang namanya tampil: asatid di Jadwal Mengajar bulan itu + yang sudah mengisi nilai (bisa juga admin)
        $akun = $isi['jadwal']->flatten()->concat($isi['tugas']->flatMap(fn ($t) => $t['penilai']))->unique();
        $data = PendaftaranAsatid::whereIn('user_id', $akun)->get(['user_id', 'nama_lengkap', 'nama_lengkap_arab'])->keyBy('user_id');

        return $isi + [
            'bulan_id' => $bulan->id,
            'kitab'    => DaftarKitab::pilihan($bulan),
            'asatid'   => User::whereIn('id', $akun)->get(['id', 'name', 'aktif'])->map(fn ($u) => [
                'id'    => $u->id,
                'nama'  => $data[$u->id]->nama_lengkap ?? $u->name,
                'arab'  => $data[$u->id]->nama_lengkap_arab ?? null,
                'aktif' => $u->aktif !== false,
            ]),
        ];
    }

    /** GET /admin/penilaian/catatan?jenis=pencapaian|pelanggaran&dari=&sampai= */
    public function catatan(Request $request)
    {
        $f = $request->validate([
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);
        $jenis = array_key_exists((string) $request->query('jenis'), CatatanSiswa::JENIS) ? $request->query('jenis') : '';

        Absensi::tutupYangLewat(); // Alfa dari absensi kegiatan yang waktunya habis ikut terhitung

        return view('admin.penilaian.catatan', [
            'baris'  => DataCatatan::semuaBaris($f['dari'] ?? null, $f['sampai'] ?? null),
            'siswa'  => DataCatatan::daftarSiswa(), // pilihan santri untuk tombol "Tulis Catatan"
            'jenis'  => $jenis,
            'dari'   => $f['dari'] ?? null,
            'sampai' => $f['sampai'] ?? null,
        ]);
    }

    /** POST /admin/penilaian/catatan — admin menulis satu catatan untuk satu atau beberapa santri sekaligus (sama seperti asatid) */
    public function simpan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'siswa'   => ['required', 'array', 'min:1', 'max:200'],
            'siswa.*' => ['integer', Rule::exists('pendaftaran_siswas', 'id')->where('status', PendaftaranSiswa::DITERIMA)],
            'jenis'   => ['required', Rule::in(array_keys(CatatanSiswa::JENIS))],
            'catatan' => ['required', 'string', 'max:5000'],
            'tanggal' => ['required', 'date'],
            'jam'     => ['nullable', 'date_format:H:i'],
        ], [
            'siswa.required'   => __('Pilih minimal satu santri.'),
            'siswa.*.exists'   => __('Ada santri yang tidak ditemukan / belum diterima.'),
            'jenis.required'   => __('Pilih jenisnya: Pencapaian atau Pelanggaran.'),
            'catatan.required' => __('Catatan wajib diisi.'),
            'tanggal.required' => __('Tanggal wajib diisi.'),
        ]);

        $baru = DB::transaction(fn () => collect(array_unique($data['siswa']))->map(fn ($id) => CatatanSiswa::create([
            'pendaftaran_siswa_id' => $id,
            'jenis'                => $data['jenis'],
            'catatan'              => trim($data['catatan']),
            'tanggal'              => $data['tanggal'],
            'jam'                  => $data['jam'] ?? null,
            'dicatat_oleh'         => Auth::id(),
        ])));

        $baru->each->load(['siswa.kelasMaster', 'pencatat:id,name']);

        return response()->json([
            'message' => __(':jumlah catatan :jenis tersimpan.', [
                'jumlah' => $baru->count(), 'jenis' => strtolower(__(CatatanSiswa::JENIS[$data['jenis']])),
            ]),
            'baris' => $baru->map(fn ($c) => DataCatatan::baris($c))->values(),
        ]);
    }

    /** PUT /admin/penilaian/catatan/{catatan} — ubah catatan asatid (jenis, isi, tanggal, jam) */
    public function ubah(Request $request, CatatanSiswa $catatan): JsonResponse
    {
        $data = $request->validate([
            'jenis'   => ['required', 'in:' . implode(',', array_keys(CatatanSiswa::JENIS))],
            'catatan' => ['required', 'string', 'max:5000'],
            'tanggal' => ['required', 'date'],
            'jam'     => ['nullable', 'date_format:H:i'],
        ], [
            'catatan.required' => __('Isi catatan dulu.'),
            'tanggal.required' => __('Isi tanggal dulu.'),
        ]);

        $catatan->update([
            'jenis'   => $data['jenis'],
            'catatan' => trim($data['catatan']),
            'tanggal' => $data['tanggal'],
            'jam'     => $data['jam'] ?? null,
        ]);
        $catatan->load(['siswa.kelasMaster', 'pencatat:id,name']);

        return response()->json(['message' => __('Catatan diperbarui.'), 'baris' => DataCatatan::baris($catatan)]);
    }

    /** DELETE /admin/penilaian/catatan/{catatan} — hapus catatan asatid yang salah */
    public function hapus(CatatanSiswa $catatan): JsonResponse
    {
        $catatan->delete();

        return response()->json(['message' => __('Catatan dihapus.')]);
    }
}
