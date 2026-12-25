<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalMengajar;
use App\Models\Kelas;
use App\Models\NilaiUjian;
use App\Models\SoalUjian;
use App\Models\Ujian;
use App\Models\User;
use App\Support\LembarUjian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Admin > Penilaian > Ujian (tulis).
 * - Tab "Ujian" di Kelas & Pelajaran (datanya dari PenilaianController@kelas): pengaturan ujian + rekap nilai dari asatid.
 * - Panel "Soal Ujian" di tab Ujian (partials/ujian-soal.blade.php): soal kiriman asatid, diperiksa & diedit admin,
 *   lalu disetujui (= dikirim kembali ke asatid). Daftar soalnya dimuat PenilaianController@kelas.
 */
class UjianController extends Controller
{
    /* =====================================================================
     |  Pengaturan Ujian (tombol "Pengaturan Ujian")
     * ===================================================================== */

    /** POST /admin/penilaian/ujian — tambah / ubah ujian (isi "id" = ubah) */
    public function simpanUjian(Request $request): JsonResponse
    {
        // Bulan wajib dipilih. Pengecualian: ujian lama yang belum punya bulan & tidak dikirim bulannya (mis. tombol Aktif/Mati).
        // Nama ujian ditulis sendiri oleh admin (wajib).
        $lama = $request->filled('id') ? Ujian::with('bulan:bulan_ajaran.id')->find($request->integer('id')) : null;
        $tanpaBulan = $lama && $lama->bulan->isEmpty() && ! $request->input('bulan_ids');

        $data = $request->validate([
            'id'             => ['nullable', 'integer', 'exists:ujian,id'],
            'nama'           => ['required', 'string', 'max:150'],
            'bulan_ids'      => [$tanpaBulan ? 'nullable' : 'required', 'array'],
            'bulan_ids.*'    => ['integer', 'exists:bulan_ajaran,id'],
            'kitab_ids'      => ['required', 'array', 'min:1'],           // boleh dari banyak fan
            'kitab_ids.*'    => ['integer', 'exists:kitab,id'],
            'nilai_maks'     => ['required', 'integer', 'min:1', 'max:' . Ujian::MAKS_NILAI],
            'cara_soal'      => ['required', Rule::in(array_keys(Ujian::CARA_SOAL))],
            'kelompok_soal'  => ['nullable', 'array'],
            'is_active'      => ['boolean'],
        ], [
            'nama.required'           => __('Tulis nama ujian dulu.'),
            'bulan_ids.required'      => __('Centang minimal satu bulan.'),
            'kitab_ids.required'      => __('Centang minimal satu kitab.'),
            'kitab_ids.min'           => __('Centang minimal satu kitab.'),
            'kitab_ids.*.exists'      => __('Ada kitab yang tidak ditemukan.'),
            'nilai_maks.required'     => __('Isi nilai maksimal.'),
        ]);

        $kitabIds = array_values(array_unique(array_map('intval', $data['kitab_ids'])));
        $kelompok = $data['cara_soal'] === 'kelompok' ? $this->cekKelompok($data['kelompok_soal'] ?? [], $kitabIds) : null;

        $bulanIds = array_values(array_unique(array_map('intval', $data['bulan_ids'] ?? [])));
        // Kolom fan ujian hanya diisi kalau semua kitabnya dari satu fan (ujian banyak fan = kosong)
        $fanIds = \App\Models\Kitab::whereIn('id', $kitabIds)->pluck('bidang_ilmu_id')->unique()->values();
        $fanTunggal = $fanIds->count() === 1 ? $fanIds->first() : null;

        DB::transaction(function () use ($data, $kitabIds, $kelompok, $bulanIds, $fanTunggal) {
            $ujian = Ujian::updateOrCreate(['id' => $data['id'] ?? null], [
                'nama'           => trim($data['nama']),
                'bidang_ilmu_id' => $fanTunggal,
                'nilai_maks'     => $data['nilai_maks'],
                'cara_soal'      => $data['cara_soal'],
                'kelompok_soal'  => $kelompok,
                'is_active'      => $data['is_active'] ?? true,
            ]);
            $ujian->kitab()->sync($kitabIds);
            if ($bulanIds) {
                $ujian->bulan()->sync($bulanIds);
            }
        });

        $ujian = Ujian::daftar();

        return response()->json([
            'message'   => ! empty($data['id']) ? __('Ujian diperbarui.') : __('Ujian ditambahkan.'),
            'ujian'     => $ujian,
            'pengumpul' => JadwalMengajar::pengumpulUjian($ujian),
        ]);
    }

    /**
     * "Atur kelompok": setiap kitab yang dicentang harus masuk tepat satu kelompok.
     * Hasil: [[2, 3], [5]] (kelompok kosong dibuang).
     */
    private function cekKelompok(array $kelompok, array $kitabIds): array
    {
        $hasil = [];
        $terpakai = [];
        foreach ($kelompok as $g) {
            $g = array_values(array_unique(array_map('intval', (array) $g)));
            if (! $g) {
                continue;
            }
            foreach ($g as $id) {
                if (! in_array($id, $kitabIds, true) || in_array($id, $terpakai, true)) {
                    throw ValidationException::withMessages(['kelompok_soal' => __('Setiap kitab hanya boleh masuk satu kelompok.')]);
                }
                $terpakai[] = $id;
            }
            $hasil[] = $g;
        }
        if (count($terpakai) !== count($kitabIds)) {
            throw ValidationException::withMessages(['kelompok_soal' => __('Semua kitab yang dicentang harus dimasukkan ke salah satu kelompok.')]);
        }

        return $hasil;
    }

    /** DELETE /admin/penilaian/ujian/{ujian} — nilai & soal yang sudah ada tetap tersimpan */
    public function hapusUjian(Ujian $ujian): JsonResponse
    {
        $ujian->delete();

        return response()->json(['message' => __('Ujian dihapus. Nilai & soal yang sudah ada tetap tersimpan.'), 'ujian' => Ujian::daftar()]);
    }

    /**
     * PUT /admin/penilaian/ujian/{ujian}/wajib — tombol X: ustadz ini tidak wajib (atau wajib lagi) mengumpulkan nilai
     * satu pelajaran (kelompok) di ujian ini. kelas_id diisi = halaqoh itu saja, kosong = semua halaqohnya. Nilai yang sudah masuk & Jadwal Mengajar tidak berubah.
     */
    public function aturWajib(Request $request, Ujian $ujian): JsonResponse
    {
        $data = $request->validate([
            'kelompok' => ['required', 'string', Rule::in(array_column($ujian->load(Ujian::MUAT)->kelompok(), 'kunci'))],
            'user_id'  => ['required', 'integer', Rule::exists('users', 'id')],
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
            'wajib'    => ['required', 'boolean'],
        ], [
            'kelompok.in' => __('Pelajaran ini sudah tidak ada di ujian itu. Muat ulang halamannya.'),
        ]);

        $userId = (int) $data['user_id'];
        $kelas = empty($data['kelas_id']) ? null : Kelas::find($data['kelas_id']);
        $tanda = $kelas ? $userId . '-' . $kelas->id : $userId;   // satu halaqoh, atau semua halaqoh

        DB::transaction(function () use ($data, $ujian, $userId, $kelas, $tanda) {
            $kini = Ujian::lockForUpdate()->findOrFail($ujian->id);
            $semua = $kini->tidak_wajib ?? [];
            // Semua halaqoh: tanda per halaqoh milik ustadz itu ikut dibuang
            $bebas = array_values(array_filter($semua[$data['kelompok']] ?? [], fn ($t) => (string) $t !== (string) $tanda
                && ($kelas || ! str_starts_with((string) $t, $userId . '-'))));
            if (! $data['wajib']) {
                $bebas[] = $tanda;
            }
            $semua[$data['kelompok']] = $bebas;
            $kini->update(['tidak_wajib' => array_filter($semua) ?: null]);
        });
        $isi = ['nama' => User::find($userId)->name, 'halaqoh' => $kelas?->nama];

        return response()->json([
            'message'   => match (true) {
                $kelas && $data['wajib'] => __(':nama wajib mengumpulkan nilai :halaqoh lagi.', $isi),
                (bool) $kelas            => __(':nama tidak wajib mengumpulkan nilai :halaqoh.', $isi),
                (bool) $data['wajib']    => __(':nama wajib mengumpulkan nilai ini lagi.', $isi),
                default                  => __(':nama tidak wajib mengumpulkan nilai ini.', $isi),
            },
            'pengumpul' => JadwalMengajar::pengumpulUjian(Ujian::daftar()),
        ]);
    }

    /* =====================================================================
     |  Nilai Ujian (dari asatid): ubah / hapus
     * ===================================================================== */

    /** PUT /admin/penilaian/nilai-ujian/{nilai} — ubah nilai (0..nilai maksimal) */
    public function ubahNilai(Request $request, NilaiUjian $nilai): JsonResponse
    {
        $data = $request->validate([
            'nilai'   => ['required', 'integer', 'min:0', 'max:' . (int) $nilai->nilai_maks],
            'tanggal' => ['required', 'date'],
        ], [
            'nilai.max' => __('Nilai paling tinggi :maks.', ['maks' => $nilai->nilai_maks]),
        ]);

        $nilai->update($data);
        $nilai->load(NilaiUjian::MUAT);

        return response()->json([
            'message' => __('Nilai ujian :nama diperbarui.', ['nama' => $nilai->siswa?->nama_lengkap]),
            'baris'   => $nilai->baris(),
        ]);
    }

    /** DELETE /admin/penilaian/nilai-ujian/{nilai} */
    public function hapusNilai(NilaiUjian $nilai): JsonResponse
    {
        $nilai->delete();

        return response()->json(['message' => __('Nilai ujian dihapus.')]);
    }

    /* =====================================================================
     |  Soal Ujian (panel di tab Ujian)
     * ===================================================================== */

    /**
     * PUT /admin/penilaian/soal-ujian/{soal} — admin mengedit soal.
     * setujui = true -> status "disetujui" (terkirim ke asatid). Kiriman asli asatid disimpan sekali di "butir_asli".
     */
    public function simpanSoal(Request $request, SoalUjian $soal): JsonResponse
    {
        $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:5000'],
            'setujui'       => ['boolean'],
        ]);
        $butir = SoalUjian::butirDari($request);

        $soal->butir_asli ??= $soal->butir;
        $soal->butir = $butir;
        $soal->catatan_admin = trim((string) $request->input('catatan_admin')) ?: null;
        if ($request->boolean('setujui')) {
            $soal->status = SoalUjian::DISETUJUI;
            $soal->diperiksa_oleh = Auth::id();
            $soal->diperiksa_at = now();
        }
        $soal->save();
        $soal->load(['pembuat:id,name', 'pemeriksa:id,name']);

        return response()->json([
            'message' => $request->boolean('setujui')
                ? __('Soal disetujui dan dikirim ke :nama.', ['nama' => $soal->pembuat?->name ?? __('asatid')])
                : __('Perubahan soal disimpan.'),
            'baris' => $soal->baris(),
        ]);
    }

    /** GET /admin/penilaian/soal-ujian/{soal}/export?format=cetak|word — lembar soal untuk kertas, hanya soal yang disetujui */
    public function eksporSoal(Request $request, SoalUjian $soal)
    {
        $data = $request->validate([
            'format' => ['required', Rule::in(['cetak', 'word'])],
            'nama'   => ['nullable', 'string', 'max:120'],   // nama pelajaran di kop
            'tahun'  => ['nullable', 'string', 'max:20'],
            'warna1' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],   // baris judul tabel
            'warna2' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],   // kotak nomor & soal
        ]);
        abort_unless($soal->status === SoalUjian::DISETUJUI, 403, __('Soal ini belum disetujui.'));

        $lembar = LembarUjian::data($soal, $data['nama'] ?? null, $data['tahun'] ?? null, [$data['warna1'] ?? null, $data['warna2'] ?? null]);
        if ($data['format'] === 'cetak') {
            return view('admin.export.lembar-ujian', $lembar);
        }
        $isi = LembarUjian::word($lembar);

        return response()->streamDownload(fn () => print($isi), $lembar['namaFile'] . '.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    /** DELETE /admin/penilaian/soal-ujian/{soal} */
    public function hapusSoal(SoalUjian $soal): JsonResponse
    {
        $soal->delete();

        return response()->json(['message' => __('Soal dihapus.')]);
    }
}
