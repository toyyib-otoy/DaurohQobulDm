<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\PendaftaranAsatid;
use App\Models\PendaftaranSiswa;
use App\Models\SoalUjian;
use App\Models\TugasKoreksi;
use App\Models\UjianHp;
use App\Models\UjianHpPeserta;
use App\Models\User;
use App\Support\DataCatatan;
use App\Support\NamaArab;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Admin > Penilaian > Kelas & Pelajaran > Ujian: ujian lewat HP. Semua dibalas JSON (dipakai window.UJIAN_HP).
 * - Panel "Soal Ujian"            : tombol "Kirim ke siswa" di soal yang sudah disetujui (siswa, kirim).
 * - Panel "Jawaban Siswa"         : kartu jawaban per kelas & ujian, dikirim ke ustadz (data, jawaban, tarik, kirimTugas).
 * - Panel "Tugas Mengoreksi Soal" : tugas yang sedang dikoreksi / sudah dikoreksi (data, jawaban, gantiUstadz).
 * Tampilan: admin/penilaian/partials/ujian-kirim, ujian-jawaban, ujian-tugas.
 */
class UjianHpController extends Controller
{
    /** GET /admin/penilaian/ujian-hp — isi panel Jawaban Siswa & Tugas Mengoreksi Soal */
    public function data(): JsonResponse
    {
        return response()->json($this->isi());
    }

    /* =====================================================================
     |  Kirim soal ke siswa
     * ===================================================================== */

    /**
     * GET /admin/penilaian/ujian-hp/siswa/{soal} — semua siswa diterima untuk jendela "Kirim ke siswa".
     * terkirim: null = belum | lama = punya versi soal sebelum diubah (boleh dikirim ulang) | status UjianHpPeserta
     */
    public function siswa(SoalUjian $soal): JsonResponse
    {
        $versi = UjianHp::versiSama($soal)?->id;
        $punya = $this->pesertaSoal($soal)->get(['id', 'ujian_hp_id', 'pendaftaran_siswa_id', 'status'])->groupBy('pendaftaran_siswa_id');

        $siswa = PendaftaranSiswa::with(['kelasMaster:id,nama', 'user:id,aktif'])
            ->where('status', PendaftaranSiswa::DITERIMA)->orderBy('nama_lengkap')->get()
            ->map(function (PendaftaranSiswa $s) use ($punya, $versi) {
                $p = ($punya[$s->id] ?? collect())->sortByDesc(fn ($p) => $p->selesai())->first();

                return DataCatatan::siswa($s) + [
                    'kelas_id' => $s->kelas_id,
                    'akun'     => $s->user && $s->user->aktif !== false,
                    'terkirim' => ! $p ? null : ($p->selesai() || $p->ujian_hp_id === $versi ? $p->status : 'lama'),
                ];
            });

        return response()->json(['siswa' => $siswa]);
    }

    /** POST /admin/penilaian/ujian-hp/kirim/{soal} — kirim soal ke siswa yang dipilih. Yang sudah menerima dilewati. */
    public function kirim(Request $request, SoalUjian $soal): JsonResponse
    {
        if ($soal->status !== SoalUjian::DISETUJUI) {
            throw ValidationException::withMessages(['soal' => __('Soal ini belum disetujui, jadi belum bisa dikirim ke siswa.')]);
        }
        $data = $request->validate([
            'siswa_ids'   => ['required', 'array', 'min:1'],
            'siswa_ids.*' => ['integer', 'distinct'],
        ], [
            'siswa_ids.required' => __('Pilih siswa dulu.'),
            'siswa_ids.min'      => __('Pilih siswa dulu.'),
        ]);

        // Hanya siswa yang sudah diterima dan bisa masuk ke akunnya
        $siswa = PendaftaranSiswa::with('user:id,aktif')->where('status', PendaftaranSiswa::DITERIMA)
            ->whereIn('id', $data['siswa_ids'])->get(['id', 'user_id'])
            ->filter(fn ($s) => $s->user && $s->user->aktif !== false);

        $terkirim = DB::transaction(function () use ($soal, $siswa) {
            $ujian = UjianHp::dariSoal($soal, Auth::id());
            $punya = $this->pesertaSoal($soal)->whereIn('pendaftaran_siswa_id', $siswa->pluck('id'))
                ->lockForUpdate()->get()->groupBy('pendaftaran_siswa_id');

            $jumlah = 0;
            foreach ($siswa as $s) {
                $lama = $punya[$s->id] ?? collect();
                if ($lama->contains(fn ($p) => $p->selesai() || $p->ujian_hp_id === $ujian->id)) {
                    continue;
                }
                // Punya versi soal sebelum diubah dan belum menjawab: diganti versi yang baru
                if ($p = $lama->first()) {
                    $p->update(['ujian_hp_id' => $ujian->id, 'status' => UjianHpPeserta::BELUM, 'kunci_percobaan' => null]);
                } else {
                    $ujian->peserta()->create(['pendaftaran_siswa_id' => $s->id]);
                }
                $jumlah++;
            }
            if (! $jumlah) {
                throw ValidationException::withMessages(['siswa_ids' => __('Siswa yang dipilih sudah menerima soal ini atau belum punya akun.')]);
            }
            $this->buangKosong(UjianHp::where('soal_ujian_id', $soal->id)->pluck('id'));

            return $jumlah;
        });

        return $this->balas(__('Soal dikirim ke :n siswa.', ['n' => $terkirim]));
    }

    /** POST /admin/penilaian/ujian-hp/tarik — tarik soal dari siswa yang belum mengirim jawaban (peserta_ids) */
    public function tarik(Request $request): JsonResponse
    {
        $data = $request->validate([
            'peserta_ids'   => ['required', 'array', 'min:1'],
            'peserta_ids.*' => ['integer'],
        ]);

        $jumlah = DB::transaction(function () use ($data) {
            $peserta = UjianHpPeserta::belumSelesai()->whereIn('id', $data['peserta_ids'])->lockForUpdate()->get(['id', 'ujian_hp_id']);
            UjianHpPeserta::whereIn('id', $peserta->pluck('id'))->delete();
            $this->buangKosong($peserta->pluck('ujian_hp_id')->unique());

            return $peserta->count();
        });
        if (! $jumlah) {
            throw ValidationException::withMessages(['peserta_ids' => __('Tidak ada yang ditarik. Siswa ini sudah mengirim jawabannya.')]);
        }

        return $this->balas(__('Soal ditarik dari :n siswa.', ['n' => $jumlah]));
    }

    /* =====================================================================
     |  Jawaban siswa & tugas mengoreksi
     * ===================================================================== */

    /**
     * GET /admin/penilaian/ujian-hp/jawaban/{ujianHp}?kelas=ID — isi satu kartu "Belum dikirim"
     * GET ...?tugas=ID — isi satu tugas koreksi, ditambah siswa sekelas yang belum menjawab
     */
    public function jawaban(Request $request, UjianHp $ujianHp): JsonResponse
    {
        $tugas = $request->filled('tugas') ? $ujianHp->tugas()->findOrFail($request->integer('tugas')) : null;
        $kelasId = $tugas ? $tugas->kelas_id : ($request->integer('kelas') ?: null);

        $siswa = $ujianHp->peserta()->with('siswa.kelasMaster')->get()
            ->filter(fn (UjianHpPeserta $p) => $tugas
                ? $p->tugas_koreksi_id === $tugas->id || (! $p->selesai() && $p->kelasKartu() === $kelasId)
                : $p->tugas_koreksi_id === null && $p->kelasKartu() === $kelasId)
            ->sortBy(fn (UjianHpPeserta $p) => [$p->selesai() ? 0 : 1, mb_strtolower((string) $p->siswa?->nama_lengkap)])
            ->map(fn (UjianHpPeserta $p) => DataCatatan::siswa($p->siswa) + [
                'id'        => $p->id,
                'status'    => $p->status,
                'percobaan' => $p->percobaan,
                'keluar'    => $p->keluar,
                'dikirim'   => $this->waktu($p->dikirim_at),
                'jawaban'   => $p->jawaban ?? [],
                'nilai'     => $p->nilai ?? [],
                'poin'      => $p->jumlahDinilai() ? $p->poin() : null,
            ])->values();

        return response()->json(['soal' => $ujianHp->soalKunci(), 'siswa' => $siswa]);
    }

    /**
     * POST /admin/penilaian/ujian-hp/tugas — kirim jawaban satu kartu (ujian_hp_id + kelas_id) ke ustadz.
     * Jawaban yang menyusul digabung ke tugas ustadz itu yang belum selesai.
     */
    public function kirimTugas(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ujian_hp_id' => ['required', 'integer', 'exists:ujian_hp,id'],
            'kelas_id'    => ['nullable', 'integer'],
            'ustadz_id'   => $this->aturanUstadz(),
        ], $this->pesanUstadz());
        $kelasId = $data['kelas_id'] ?? null;

        $jumlah = DB::transaction(function () use ($data, $kelasId) {
            $siap = UjianHpPeserta::where('ujian_hp_id', $data['ujian_hp_id'])->where('kelas_id', $kelasId)
                ->where('status', UjianHpPeserta::DIKIRIM)->whereNull('tugas_koreksi_id')->lockForUpdate()->pluck('id');
            if ($siap->isEmpty()) {
                throw ValidationException::withMessages(['ujian_hp_id' => __('Belum ada jawaban baru yang bisa dikirim ke ustadz.')]);
            }
            $tugas = $this->tugasTerbuka((int) $data['ujian_hp_id'], $kelasId, (int) $data['ustadz_id'])
                ?? TugasKoreksi::create([
                    'ujian_hp_id'  => $data['ujian_hp_id'],
                    'kelas_id'     => $kelasId,
                    'nama_kelas'   => $kelasId ? Kelas::find($kelasId)?->nama : null,
                    'ustadz_id'    => $data['ustadz_id'],
                    'dikirim_oleh' => Auth::id(),
                    'dikirim_at'   => now(),
                ]);
            UjianHpPeserta::whereIn('id', $siap)->update(['tugas_koreksi_id' => $tugas->id]);

            return $siap->count();
        });

        return $this->balas(__(':n jawaban dikirim ke :nama untuk dikoreksi.', ['n' => $jumlah, 'nama' => User::find($data['ustadz_id'])?->name]));
    }

    /** PUT /admin/penilaian/ujian-hp/tugas/{tugas} — ganti ustadz (selama belum selesai). Koreksi yang sudah disimpan tetap ada. */
    public function gantiUstadz(Request $request, TugasKoreksi $tugas): JsonResponse
    {
        $data = $request->validate(['ustadz_id' => $this->aturanUstadz()], $this->pesanUstadz());

        DB::transaction(function () use ($data, $tugas) {
            $kini = TugasKoreksi::lockForUpdate()->find($tugas->id) ?? throw (new ModelNotFoundException)->setModel(TugasKoreksi::class);
            if ($kini->selesai_at) {
                throw ValidationException::withMessages(['ustadz_id' => __('Tugas ini sudah selesai dikoreksi, jadi ustadznya tidak bisa diganti.')]);
            }
            // Ustadz tujuan sudah memegang kelas & ujian yang sama: digabung jadi satu tugas
            $lain = $this->tugasTerbuka($kini->ujian_hp_id, $kini->kelas_id, (int) $data['ustadz_id']);
            if ($lain && $lain->id !== $kini->id) {
                UjianHpPeserta::where('tugas_koreksi_id', $kini->id)->update(['tugas_koreksi_id' => $lain->id]);
                $kini->delete();
            } else {
                $kini->update(['ustadz_id' => $data['ustadz_id'], 'dikirim_oleh' => Auth::id(), 'dikirim_at' => now()]);
            }
        });

        return $this->balas(__('Tugas dialihkan ke :nama.', ['nama' => User::find($data['ustadz_id'])?->name]));
    }

    /* =====================================================================
     |  Bantuan
     * ===================================================================== */

    /** Balasan setelah menyimpan: pesan + isi panel terbaru */
    private function balas(string $pesan): JsonResponse
    {
        return response()->json(['message' => $pesan] + $this->isi());
    }

    /**
     * kartu    : jawaban yang belum dikirim ke ustadz, per ujian & kelas (termasuk yang siswanya belum ada yang menjawab)
     * tugas    : semua tugas koreksi beserta kemajuannya
     * ustadz   : pilihan ustadz (akun aktif)
     * terkirim : [id soal => jumlah siswa yang sudah dikirimi]
     */
    private function isi(): array
    {
        $namaKelas = Kelas::ordered()->pluck('nama', 'id');
        $urutKelas = $namaKelas->keys()->flip();
        $ujian = UjianHp::with(['soal:id,dibuat_oleh', 'ujian:id,nilai_maks'])->get()->keyBy('id');
        // Tanpa kolom "jawaban" (bisa panjang); isinya diambil saat kartu dibuka
        $peserta = UjianHpPeserta::with('siswa:id,kelas_id')
            ->get(['id', 'ujian_hp_id', 'pendaftaran_siswa_id', 'kelas_id', 'status', 'keluar', 'dikirim_at', 'nilai', 'tugas_koreksi_id'])
            ->groupBy(fn (UjianHpPeserta $p) => $p->ujian_hp_id . '-' . (int) $p->kelasKartu());
        $urut = fn (?int $kelasId) => $kelasId ? ($urutKelas[$kelasId] ?? 9998) : 9999;

        $kartu = $peserta->map(function (Collection $isi, string $kunci) use ($ujian, $namaKelas) {
            $u = $ujian[$isi->first()->ujian_hp_id];
            $kelasId = $isi->first()->kelasKartu();
            $masuk = $isi->filter(fn ($p) => $p->selesai());

            return $u->baris() + [
                'kunci'       => $kunci,
                'kelas_id'    => $kelasId,
                'kelas'       => $kelasId ? ($namaKelas[$kelasId] ?? null) : null,
                'siswa'       => $isi->count(),
                'dijawab'     => $masuk->count(),
                'baru'        => $masuk->whereNull('tugas_koreksi_id')->count(),
                'mengerjakan' => $isi->where('status', UjianHpPeserta::MENGERJAKAN)->count(),
                'keluar'      => (int) $isi->sum('keluar'),
                'terakhir'    => $this->waktu($masuk->max('dikirim_at')),
                'pembuat_id'  => $u->soal?->dibuat_oleh,
            ];
        })
            // Yang semua jawabannya sudah dikirim ke ustadz pindah ke "Sudah dikirim"
            ->filter(fn (array $k) => $k['baru'] > 0 || $k['dijawab'] === 0)
            ->sortBy(fn (array $k) => [$k['baru'] ? 0 : 1, -$k['ujian_hp_id'], $urut($k['kelas_id'])])->values();

        $daftarTugas = TugasKoreksi::with('ustadz:id,name')->latest('id')->get();
        NamaArab::untukUser($daftarTugas->pluck('ustadz_id'));
        $tugas = $daftarTugas->map(function (TugasKoreksi $t) use ($ujian, $peserta, $namaKelas) {
            $u = $ujian[$t->ujian_hp_id];
            $sekelas = $peserta[$t->ujian_hp_id . '-' . (int) $t->kelas_id] ?? collect();
            $isi = $sekelas->where('tugas_koreksi_id', $t->id);
            $dinilai = $isi->where('status', UjianHpPeserta::DIKOREKSI);

            return $u->baris() + [
                'id'          => $t->id,
                'kelas_id'    => $t->kelas_id,
                'kelas'       => $t->kelas_id ? ($namaKelas[$t->kelas_id] ?? $t->nama_kelas) : $t->nama_kelas,
                'ustadz_id'   => $t->ustadz_id,
                'ustadz'      => $t->ustadz?->name,
                'ustadz_arab' => NamaArab::user($t->ustadz_id),
                'siswa'       => $isi->count(),
                'dikoreksi'   => $dinilai->count(),
                'belum'       => $sekelas->reject(fn ($p) => $p->selesai())->count(),   // siswa sekelas yang belum menjawab
                'rata'        => $dinilai->count() ? round($dinilai->avg(fn ($p) => $u->jadiNilai($p->poin())), 1) : null,
                'nilai_maks'  => $u->nilaiMaks(),
                'dikirim'     => $this->waktu($t->dikirim_at),
                'selesai'     => $this->waktu($t->selesai_at),
                'pembuat_id'  => $u->soal?->dibuat_oleh,
            ];
        });

        return [
            'kartu'    => $kartu,
            'tugas'    => $tugas,
            'ustadz'   => $this->ustadz(),
            'terkirim' => (object) $peserta->flatten(1)->filter(fn ($p) => $ujian[$p->ujian_hp_id]->soal_ujian_id)
                ->countBy(fn ($p) => $ujian[$p->ujian_hp_id]->soal_ujian_id)->all(),
        ];
    }

    /** Akun asatid yang aktif: [id, nama, arab] */
    private function ustadz(): Collection
    {
        $data = PendaftaranAsatid::whereNotNull('user_id')->get(['user_id', 'nama_lengkap', 'nama_lengkap_arab'])->keyBy('user_id');

        return User::where('role', PendaftaranAsatid::ROLE)->where('aktif', true)->get(['id', 'name'])
            ->map(fn (User $u) => [
                'id'   => $u->id,
                'nama' => $data[$u->id]->nama_lengkap ?? $u->name,
                'arab' => $data[$u->id]->nama_lengkap_arab ?? null,
            ])->sortBy('nama')->values();
    }

    private function aturanUstadz(): array
    {
        return ['required', 'integer', Rule::exists('users', 'id')->where('role', PendaftaranAsatid::ROLE)->where('aktif', true)];
    }

    private function pesanUstadz(): array
    {
        return [
            'ustadz_id.required' => __('Pilih ustadz dulu.'),
            'ustadz_id.exists'   => __('Ustadz ini tidak ditemukan atau akunnya dinonaktifkan.'),
        ];
    }

    /** Tugas ustadz ini untuk ujian & kelas yang sama yang belum selesai */
    private function tugasTerbuka(int $ujianHpId, ?int $kelasId, int $ustadzId): ?TugasKoreksi
    {
        return TugasKoreksi::untukUstadz($ustadzId)->where('ujian_hp_id', $ujianHpId)->where('kelas_id', $kelasId)->first();
    }

    /** Semua peserta dari semua versi satu soal */
    private function pesertaSoal(SoalUjian $soal)
    {
        return UjianHpPeserta::whereHas('ujianHp', fn ($q) => $q->where('soal_ujian_id', $soal->id));
    }

    /** Buang ujian HP yang sudah tidak punya siswa, kecuali yang dipakai Koreksi dengan Scan */
    private function buangKosong(iterable $ujianHpIds): void
    {
        UjianHp::whereIn('id', $ujianHpIds)->doesntHave('peserta')->doesntHave('scan')->delete();
    }

    /** Waktu untuk tampilan (WIB), mis. "2026-12-22 10:30" */
    private function waktu(?Carbon $waktu): ?string
    {
        return $waktu?->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i');
    }
}
