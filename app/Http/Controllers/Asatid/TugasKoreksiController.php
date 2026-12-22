<?php

namespace App\Http\Controllers\Asatid;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\PendaftaranAsatid;
use App\Models\TugasKoreksi;
use App\Models\UjianHpPeserta;
use App\Support\DataCatatan;
use App\Support\PembandingJawaban;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Akun Asatid > Penilaian > Tugas Mengoreksi Soal: jawaban ujian lewat HP yang dikirim admin (Admin\UjianHpController@kirimTugas).
 * - Daftar tugas dikelompokkan per kelas & ujian. Tugas yang nilainya sudah dikirim hilang dari daftar.
 * - Koreksi per siswa: jawaban siswa, kunci jawaban di bawahnya, dan usulan nilai dari sistem (App\Support\PembandingJawaban, tanpa AI).
 *   Yang memutuskan selalu ustadz: setuju dengan usulan, atau mengisi nilai sendiri. Boleh disimpan sebagian dulu.
 * - Setelah semua siswa dikoreksi, nilainya dikirim ke admin dan masuk ke Nilai Ujian (TugasKoreksi::kirimNilai).
 * Nilai ujian kertas tetap diisi di menu Nilai Ujian (Asatid\UjianController).
 */
class TugasKoreksiController extends Controller
{
    /** Jawaban siswa lain yang diingat per soal, supaya halaman tetap cepat di ujian yang pesertanya banyak */
    private const INGATAN = 60;

    /** GET /asatid/penilaian/tugas-koreksi */
    public function index()
    {
        $urut = Kelas::ordered()->pluck('id')->flip();

        return $this->tampil('asatid.penilaian.tugas-koreksi', [
            'kelompok' => TugasKoreksi::untukUstadz(Auth::id())->with(['ujianHp', 'kelas:id,nama'])
                ->withCount(['peserta', 'peserta as dikoreksi_count' => fn ($q) => $q->where('status', UjianHpPeserta::DIKOREKSI)])
                ->latest('dikirim_at')->latest('id')->get()
                ->sortBy(fn (TugasKoreksi $t) => $urut[$t->kelas_id ?? 0] ?? 9999)
                ->groupBy(fn (TugasKoreksi $t) => $this->namaKelas($t)),
        ]);
    }

    /** GET /asatid/penilaian/tugas-koreksi/{tugas} — halaman koreksi. Jawabannya diambil per siswa lewat siswa(). */
    public function koreksi(int $tugas)
    {
        $t = TugasKoreksi::untukUstadz(Auth::id())->with(['ujianHp', 'kelas:id,nama', 'peserta.siswa.kelasMaster'])->find($tugas);
        if (! $t) {
            return redirect()->route('asatid.penilaian.tugas-koreksi')->with('error', $this->pesanHilang());
        }

        return $this->tampil('asatid.penilaian.koreksi', [
            'tugas' => $t,
            'ujian' => $t->ujianHp,
            'kelas' => $this->namaKelas($t),
            'siswa' => $t->peserta->sortBy(fn (UjianHpPeserta $p) => mb_strtolower((string) $p->siswa?->nama_lengkap))
                ->map(fn (UjianHpPeserta $p) => $this->baris($p) + DataCatatan::siswa($p->siswa))->values(),
        ]);
    }

    /** GET .../{tugas}/siswa/{peserta} — lembar jawaban satu siswa: soal, jawaban, kunci, nilai tersimpan, usulan sistem */
    public function siswa(int $tugas, int $peserta): JsonResponse
    {
        $t = $this->tugas($tugas);
        $p = $t->peserta()->findOrFail($peserta);
        $ingatan = $this->ingatan($p);

        $butir = [];
        foreach ($t->ujianHp->soalKunci() as $i => $b) {
            $jawaban = (string) ($p->jawaban[$i] ?? '');
            $butir[] = [
                'pertanyaan' => $b['pertanyaan'],
                'jawaban'    => $jawaban,
                'kunci'      => $b['jawaban'],
                'poin'       => $b['nilai'],
                'nilai'      => $p->nilai[$i]['nilai'] ?? null,
                'cara'       => $p->nilai[$i]['cara'] ?? null,
                'usulan'     => PembandingJawaban::banding($b['pertanyaan'], $b['jawaban'], $jawaban, $b['nilai'], $ingatan[$i] ?? []),
            ];
        }

        return response()->json(['id' => $p->id, 'keluar' => $p->keluar, 'butir' => $butir]);
    }

    /** POST .../{tugas}/siswa/{peserta} — simpan nilai satu siswa: nilai[i] = {nilai, cara} atau null kalau soalnya belum dinilai */
    public function simpan(Request $request, int $tugas, int $peserta): JsonResponse
    {
        $p = DB::transaction(function () use ($request, $tugas, $peserta) {
            $t = $this->tugas($tugas, true);
            $p = $t->peserta()->lockForUpdate()->findOrFail($peserta);
            $butir = $t->ujianHp->soalKunci();
            $request->validate([
                'nilai'         => ['required', 'array', 'size:' . count($butir)],
                'nilai.*'       => ['nullable', 'array'],
                'nilai.*.nilai' => ['nullable', 'integer'],
                'nilai.*.cara'  => ['nullable', 'string'],
            ]);

            $nilai = [];
            foreach ($butir as $i => $b) {
                $n = $request->input("nilai.$i.nilai");
                if ($n !== null && ($n < 0 || $n > $b['nilai'])) {
                    throw ValidationException::withMessages(["nilai.$i" => __('Nilai soal :n harus 0 sampai :maks.', ['n' => $i + 1, 'maks' => $b['nilai']])]);
                }
                $nilai[] = $n === null ? null : ['nilai' => (int) $n, 'cara' => $request->input("nilai.$i.cara") === 'setuju' ? 'setuju' : 'sendiri'];
            }
            $p->simpanNilai($nilai, Auth::id());

            return $p;
        });

        return response()->json(['message' => __('Koreksi tersimpan.'), 'siswa' => $this->baris($p)]);
    }

    /**
     * POST .../{tugas}/selesai — kirim semua nilai ke admin.
     * 409 + "kertas" = ada siswa yang sudah punya nilai kertas untuk ujian ini; dikirim lagi dengan ganti=true kalau ustadz setuju menggantinya.
     */
    public function selesai(Request $request, int $tugas): JsonResponse
    {
        return DB::transaction(function () use ($request, $tugas) {
            $t = $this->tugas($tugas, true);
            $u = $t->ujianHp;
            $peserta = $t->peserta()->with('siswa:id,nama_lengkap')->lockForUpdate()->get();
            if ($belum = $peserta->where('status', '!=', UjianHpPeserta::DIKOREKSI)->count()) {
                throw ValidationException::withMessages(['tugas' => __('Masih ada :n siswa yang belum selesai dikoreksi.', ['n' => $belum])]);
            }

            $kertas = $u->nilaiKertas($peserta->pluck('pendaftaran_siswa_id'));
            if ($kertas->isNotEmpty() && ! $request->boolean('ganti')) {
                return response()->json([
                    'message' => __('Ada siswa yang sudah punya nilai dari ujian kertas.'),
                    'kertas'  => $peserta->whereIn('pendaftaran_siswa_id', $kertas->keys())->map(fn (UjianHpPeserta $p) => [
                        'nama' => $p->siswa?->nama_lengkap,
                        'lama' => $kertas[$p->pendaftaran_siswa_id]->nilai,
                        'baru' => $u->jadiNilai($p->poin()),
                    ])->values(),
                ], 409);
            }

            $pesan = __('Nilai :n siswa sudah dikirim ke admin.', ['n' => $t->kirimNilai(Auth::id())]);
            $request->session()->flash('success', $pesan); // tampil di daftar tugas

            return response()->json(['message' => $pesan]);
        });
    }

    /* ---------------- Bantuan ---------------- */

    /** Tugas milik ustadz ini yang belum selesai. $kunci = barisnya dikunci selama transaksi. */
    private function tugas(int $id, bool $kunci = false): TugasKoreksi
    {
        return TugasKoreksi::untukUstadz(Auth::id())->with('ujianHp')->when($kunci, fn ($q) => $q->lockForUpdate())->find($id)
            ?? abort(409, $this->pesanHilang());
    }

    private function pesanHilang(): string
    {
        return __('Tugas ini sudah selesai atau sudah dialihkan admin ke ustadz lain.');
    }

    private function namaKelas(TugasKoreksi $t): string
    {
        return $t->kelas?->nama ?? $t->nama_kelas ?? __('Tanpa kelas');
    }

    /** Kemajuan koreksi satu siswa */
    private function baris(UjianHpPeserta $p): array
    {
        return [
            'id'      => $p->id,
            'dinilai' => $p->jumlahDinilai(),
            'poin'    => $p->poin(),
            'selesai' => $p->status === UjianHpPeserta::DIKOREKSI,
        ];
    }

    /** Jawaban siswa lain di ujian yang sama yang sudah dinilai: [nomor soal => [['jawab', 'nilai'], ...]], yang terbaru di belakang */
    private function ingatan(UjianHpPeserta $p): array
    {
        $ingatan = [];
        $lain = UjianHpPeserta::where('ujian_hp_id', $p->ujian_hp_id)->where('id', '!=', $p->id)->whereNotNull('nilai')
            ->orderBy('updated_at')->get(['id', 'jawaban', 'nilai']);
        foreach ($lain as $l) {
            foreach ($l->nilai as $i => $n) {
                if (isset($n['nilai'])) {
                    $jawab = trim((string) ($l->jawaban[$i] ?? ''));
                    unset($ingatan[$i][$jawab]);
                    $ingatan[$i][$jawab] = ['jawab' => $jawab, 'nilai' => $n['nilai']]; // jawaban yang sama persis cukup sekali
                }
            }
        }

        return array_map(fn (array $isi) => array_slice(array_values($isi), -self::INGATAN), $ingatan);
    }

    private function tampil(string $view, array $data = [])
    {
        $user = Auth::user();
        $asatid = PendaftaranAsatid::where('user_id', $user->id)->first();

        return view($view, $data + [
            'user'   => $user,
            'asatid' => $asatid,
            'notif'  => AsatidDashboardController::notifikasi($asatid),
        ]);
    }
}
