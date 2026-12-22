<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\AktivitasPengguna;
use App\Models\Munaqosah;
use App\Models\PendaftaranSiswa;
use App\Models\UjianHpPeserta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Akun Siswa > Soal Ujian: ujian lewat HP yang dikirim admin (Admin\UjianHpController).
 * - Soal baru dikirim ke HP setelah siswa menekan "Mulai", dan tidak pernah berisi kunci jawaban (UjianHp::soalSiswa).
 * - Keluar dari halaman sebelum mengirim = percobaan hangus: siswa mulai dari awal dan tercatat di Sistem > Aktivitas Pengguna.
 * - Soal boleh dikosongkan (disimpan sebagai jawaban kosong). Jawaban dikirim sekali, dan setelah itu tidak bisa diubah.
 * - Tanda screenshot dari halaman ujian hanya dilaporkan ke Aktivitas Pengguna; ujiannya tetap berjalan.
 * Tampilan: siswa/soal-ujian (daftar) dan siswa/soal-ujian-kerjakan (halaman mengerjakan).
 */
class SoalUjianController extends Controller
{
    /** Tanda screenshot yang dikenali halaman ujian => keterangan di laporan admin */
    public const TANDA_SCREENSHOT = [
        'tombol'    => 'tombol screenshot di komputer ditekan',
        'tiga_jari' => 'tiga jari di layar, cara screenshot di banyak HP',
        'cetak'     => 'halaman soal dicetak',
        'tertutup'  => 'layar sempat tertutup, bisa juga karena panel notifikasi',
    ];

    /** Menu "Soal Ujian": yang belum dikerjakan di atas */
    public function index(): View
    {
        $siswa = $this->siswa();

        return view('siswa.soal-ujian', [
            'siswa' => $siswa,
            'user'  => Auth::user(),
            'ujian' => $this->ujianSaya()->with('ujianHp')->latest('id')->get()->sortBy(fn (UjianHpPeserta $p) => $p->selesai() ? 1 : 0)->values(),
            'notif' => SiswaDashboardController::notifikasi($siswa, $siswa->status === PendaftaranSiswa::DITERIMA ? Munaqosah::pengumumanUntuk($siswa) : null),
        ]);
    }

    /** Halaman mengerjakan: aturan dulu, soalnya diambil lewat mulai() */
    public function kerjakan(int $peserta): Response|RedirectResponse
    {
        $p = $this->ujianSaya()->with('ujianHp')->find($peserta);
        if (! $p || $p->selesai()) {
            return redirect()->route('siswa.soal-ujian')
                ->with($p ? 'success' : 'error', $p ? __('Jawaban ujian ini sudah Anda kirim.') : __('Soal ini sudah ditarik oleh admin.'));
        }

        // no-store: tombol kembali di HP tidak menampilkan salinan lama halaman ini
        return response()->view('siswa.soal-ujian-kerjakan', ['peserta' => $p, 'ujian' => $p->ujianHp])
            ->header('Cache-Control', 'no-store, private');
    }

    /** POST mulai — percobaan baru. Kunci yang sama = permintaan yang diulang karena internet lambat, bukan percobaan baru. */
    public function mulai(Request $request, int $peserta): JsonResponse
    {
        $kunci = $this->kunci($request);

        $p = DB::transaction(function () use ($peserta, $kunci) {
            $p = $this->barisTerkunci($peserta);
            abort_if($p->selesai(), 409, __('Jawaban ujian ini sudah Anda kirim.'));
            if (! $p->berlaku($kunci)) {
                // Percobaan sebelumnya belum ditutup (HP mati, browser ditutup paksa, atau dibuka di HP lain)
                if ($p->status === UjianHpPeserta::MENGERJAKAN) {
                    $this->catatKeluar($p);
                }
                $p->mulai($kunci);
                $this->catat($p, 'memulai ujian :judul (percobaan ke-:ke)');
            }

            return $p;
        });

        return response()->json(['soal' => $p->ujianHp->soalSiswa(), 'percobaan' => $p->percobaan]);
    }

    /** GET cek — tiap beberapa menit saat mengerjakan: login tetap hidup, dan ketahuan kalau soal ditarik / dibuka di HP lain */
    public function cek(int $peserta): JsonResponse
    {
        $p = $this->ujianSaya()->find($peserta) ?? abort(404, __('Soal ini sudah ditarik oleh admin.'));

        return response()->json(['status' => $p->status, 'percobaan' => $p->percobaan]);
    }

    /** POST keluar — siswa meninggalkan halaman sebelum selesai. Diabaikan kalau percobaannya sudah tidak berjalan. */
    public function keluar(Request $request, int $peserta): Response
    {
        $kunci = $this->kunci($request);

        DB::transaction(function () use ($peserta, $kunci) {
            $p = $this->barisTerkunci($peserta);
            if ($p->berlaku($kunci)) {
                $this->catatKeluar($p);
            }
        });

        return response()->noContent();
    }

    /**
     * POST screenshot — halaman ujian menangkap tanda screenshot. Hanya dicatat, siswa tidak dikeluarkan dari ujian.
     * Laporan yang tertahan karena internet putus boleh masuk setelah jawaban dikirim, asal dari percobaan yang sama.
     */
    public function screenshot(Request $request, int $peserta): Response
    {
        $kunci = $this->kunci($request);
        $tanda = $request->validate(['tanda' => ['required', Rule::in(array_keys(self::TANDA_SCREENSHOT))]])['tanda'];

        $p = $this->ujianSaya()->with('ujianHp')->find($peserta);
        if ($p && $p->kunci_percobaan === $kunci) {
            $this->catat($p, AktivitasPengguna::SCREENSHOT . ' :judul (percobaan ke-:ke): ' . self::TANDA_SCREENSHOT[$tanda]);
        }

        return response()->noContent();
    }

    /** POST kirim — semua jawaban sekaligus. Kiriman ulang percobaan yang sama tetap dianggap berhasil. */
    public function kirim(Request $request, int $peserta): JsonResponse
    {
        $kunci = $this->kunci($request);
        $data = $request->validate([
            'jawaban'   => ['required', 'array', 'max:500'],
            'jawaban.*' => ['nullable', 'string', 'max:10000'],   // kosong = siswa tidak menjawab soal itu
        ], [
            'jawaban.required' => __('Jawaban tidak terkirim lengkap. Coba kirim lagi.'),
            'jawaban.*.max'    => __('Jawaban terlalu panjang (paling banyak 10.000 huruf per soal).'),
        ]);

        DB::transaction(function () use ($peserta, $kunci, $data) {
            $p = $this->barisTerkunci($peserta);
            if ($p->selesai()) {
                abort_unless($p->kunci_percobaan === $kunci, 409, __('Jawaban ujian ini sudah Anda kirim.'));

                return;
            }
            abort_unless($p->berlaku($kunci), 409, __('Percobaan ini sudah tidak berlaku karena halaman ujian sempat ditinggalkan atau dibuka di tempat lain. Mulai lagi dari awal.'));
            abort_unless(count($data['jawaban']) === count($p->ujianHp->butir), 422, __('Jawaban tidak terkirim lengkap. Coba kirim lagi.'));

            $p->kirimJawaban(array_map(fn ($j) => (string) $j, $data['jawaban']), $this->siswa()->kelas_id);
            $this->catat($p, 'mengirim jawaban ujian :judul (percobaan ke-:ke)');
        });

        return response()->json(['message' => __('Jawaban terkirim.')]);
    }

    /* ---------------- Bantuan ---------------- */

    private function siswa(): PendaftaranSiswa
    {
        return PendaftaranSiswa::with('kelasMaster')->where('user_id', Auth::id())->firstOrFail();
    }

    /** Hanya ujian milik siswa yang sedang masuk */
    private function ujianSaya()
    {
        return UjianHpPeserta::where('pendaftaran_siswa_id', PendaftaranSiswa::where('user_id', Auth::id())->value('id') ?? 0);
    }

    /** Baris ujian dikunci selama transaksi, supaya dua permintaan bersamaan tidak saling menimpa */
    private function barisTerkunci(int $peserta): UjianHpPeserta
    {
        return $this->ujianSaya()->lockForUpdate()->find($peserta) ?? abort(404, __('Soal ini sudah ditarik oleh admin.'));
    }

    /** Kunci percobaan dari HP siswa. Kalimat aktivitasnya ditulis di sini, jadi catatan otomatis (CatatAktivitas) dimatikan. */
    private function kunci(Request $request): string
    {
        $request->attributes->set('sudah_dicatat', true);

        return $request->validate(['kunci' => ['required', 'string', 'regex:/^[a-z0-9]{20,64}$/']])['kunci'];
    }

    private function catatKeluar(UjianHpPeserta $p): void
    {
        $this->catat($p, AktivitasPengguna::KELUAR_UJIAN . ' :judul sebelum selesai (percobaan ke-:ke), harus mulai dari awal');
        $p->keluarHalaman();
    }

    /** Sistem > Aktivitas Pengguna & lonceng admin */
    private function catat(UjianHpPeserta $p, string $kalimat): void
    {
        AktivitasPengguna::catat(Auth::user(), strtr($kalimat, [
            ':judul' => '"' . Str::limit($p->ujianHp->judul(), 120) . '"',
            ':ke'    => $p->percobaan,
        ]), route('siswa.soal-ujian'));
    }
}
