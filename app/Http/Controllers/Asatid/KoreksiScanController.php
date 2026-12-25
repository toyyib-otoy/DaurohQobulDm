<?php

namespace App\Http\Controllers\Asatid;

use App\Http\Controllers\Controller;
use App\Models\JadwalMengajar;
use App\Models\Kelas;
use App\Models\KoreksiScan;
use App\Models\PendaftaranAsatid;
use App\Models\PendaftaranSiswa;
use App\Models\SoalUjian;
use App\Models\Ujian;
use App\Models\UjianHp;
use App\Support\DataCatatan;
use App\Support\PembacaLembar;
use App\Support\PembandingJawaban;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Akun Asatid > Penilaian > Ujian Akhir > Ujian Manual > Koreksi dengan Scan.
 * 1. index()   : pilih ujian & kitab -> halaqoh -> tanggal -> nama santri (urutan & aturannya sama dengan Isi Nilai Manual).
 * 2. simpanFoto(): lembar jawaban santri itu difoto, paling banyak KoreksiScan::MAKS_FOTO.
 * 3. koreksi() : halaman yang SAMA dengan Tugas Mengoreksi Soal (asatid/penilaian/koreksi): jawaban, kunci, usulan nilai, keputusan ustadz.
 *    Bedanya jawaban ditulis ustadz sambil melihat foto. Kotak yang kosong = belum ditulis, jadi tidak langsung bernilai 0.
 *    Kalau alat bacanya menyala (perintah scan:baca), kotak yang masih kosong diisi sistem dulu dari fotonya, lalu dicocokkan ustadz.
 * 4. selesai() : nilai semua lembar yang sudah difoto dikirim ke admin. Santri yang difoto belakangan bisa menyusul.
 * Kuncinya dari soal yang sudah disetujui admin (salinannya di UjianHp, sama dengan ujian lewat HP).
 * Ustadz hanya bisa membuka kitab + halaqoh yang terjadwal untuknya (JadwalMengajar), sama dengan Isi Nilai Manual.
 */
class KoreksiScanController extends Controller
{
    /** Jawaban santri lain yang diingat per soal (sama dengan TugasKoreksiController) */
    private const INGATAN = 60;

    /** GET /asatid/penilaian/ujian/scan — pilihan ujian, kitab & halaqohnya diambil dari Isi Nilai Manual, jadi selalu sama */
    public function index()
    {
        return view('asatid.penilaian.koreksi-scan', app(UjianController::class)->nilai()->getData());
    }

    /**
     * GET .../scan/peserta?ujian_id=&kitab_ids[]=&kelas_id= — soal yang sudah disetujui + santri halaqoh itu beserta keadaan lembarnya.
     * Isian & jadwal mengajarnya diperiksa di UjianController::peserta().
     */
    public function peserta(Request $request): JsonResponse
    {
        $peserta = app(UjianController::class)->peserta($request)->getData(true)['peserta'];
        $soal = $this->soal($request->integer('ujian_id'), $request->input('kitab_ids'), $request->integer('kelas_id'));
        $scan = KoreksiScan::with('ujianHp.ujian:id,nilai_maks')->untukSoal($soal->pluck('id'))
            ->whereIn('pendaftaran_siswa_id', array_column($peserta, 'id'))->get()->groupBy('pendaftaran_siswa_id');

        return response()->json([
            'soal' => $soal->map(fn (SoalUjian $s) => [
                'id'     => $s->id,
                'oleh'   => $s->pembuat?->name,
                'jumlah' => count($s->butir ?? []),
                'total'  => (int) collect($s->butir)->sum('nilai'),
            ]),
            // scan = [id soal => keadaan lembarnya]
            'peserta' => array_map(fn (array $p) => $p + [
                'scan' => (object) ($scan[$p['id']] ?? collect())
                    ->mapWithKeys(fn (KoreksiScan $s) => [$s->ujianHp->soal_ujian_id => $this->keadaan($s)])->all(),
            ], $peserta),
        ]);
    }

    /* =====================================================================
     |  Foto lembar jawaban
     * ===================================================================== */

    /** POST .../scan/foto — tambah satu foto ke lembar santri ini (lembarnya dibuat kalau belum ada) */
    public function simpanFoto(Request $request): JsonResponse
    {
        $data = $request->validate([
            'soal_id'  => ['required', 'integer'],
            'kelas_id' => ['required', 'integer'],
            'siswa_id' => ['required', 'integer'],
            'tanggal'  => ['required', 'date'],
            'foto'     => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], [
            'foto.*' => __('Foto ini tidak bisa dibaca. Coba foto lagi.'),
        ]);

        $scan = DB::transaction(function () use ($data, $request) {
            $soal = SoalUjian::where('status', SoalUjian::DISETUJUI)->whereNotNull('ujian_id')->lockForUpdate()->find($data['soal_id']);
            if (! $soal || ! $this->untukHalaqoh($soal, $data['kelas_id'])) {
                throw ValidationException::withMessages(['soal_id' => __('Soal ini sudah tidak ada atau bukan untuk halaqoh ini.')]);
            }
            $ujian = $this->versiTerbaru($soal);
            $this->pastikan($ujian, $data['kelas_id']);
            $siswa = PendaftaranSiswa::where('status', PendaftaranSiswa::DITERIMA)->where('kelas_id', $data['kelas_id'])->findOrFail($data['siswa_id']);

            $scan = KoreksiScan::untukSoal([$soal->id])->where('pendaftaran_siswa_id', $siswa->id)->lockForUpdate()->latest('id')->first()
                ?? new KoreksiScan(['ujian_hp_id' => $ujian->id, 'pendaftaran_siswa_id' => $siswa->id]);
            if ($scan->dikirim_at) {
                throw ValidationException::withMessages(['foto' => $this->pesanTerkirim()]);
            }
            if (count($scan->foto ?? []) >= KoreksiScan::MAKS_FOTO) {
                throw ValidationException::withMessages(['foto' => __('Paling banyak :n foto untuk satu santri.', ['n' => KoreksiScan::MAKS_FOTO])]);
            }
            $scan->fill(['kelas_id' => $data['kelas_id'], 'tanggal' => $data['tanggal']])->save();
            $request->attributes->set('sudah_dicatat', (bool) $scan->foto); // Aktivitas Pengguna: cukup foto pertama
            $scan->tambahFoto($data['foto']);

            return $scan;
        });

        return response()->json(['message' => __('Foto tersimpan.'), 'scan' => $this->keadaan($scan) + ['bacaan' => $this->bacaan($scan)]]);
    }

    /** GET .../scan/foto/{scan}/{nama} — file fotonya, hanya untuk ustadz yang mengajar kitab & halaqoh itu */
    public function foto(int $scan, string $nama)
    {
        $s = KoreksiScan::with('ujianHp.ujian.bulan')->findOrFail($scan);
        $this->pastikan($s->ujianHp, $s->kelas_id);
        $file = $s->cariFoto($nama);
        abort_unless($file && Storage::disk(KoreksiScan::DISK)->exists($file), 404);

        return Storage::disk(KoreksiScan::DISK)->response($file, null, ['Cache-Control' => 'private, max-age=604800']);
    }

    /** DELETE .../scan/foto/{scan}/{nama} — scan = null kalau fotonya habis dan belum ada jawaban atau nilainya (kembali "belum difoto") */
    public function hapusFoto(int $scan, string $nama): JsonResponse
    {
        $s = DB::transaction(function () use ($scan, $nama) {
            $s = KoreksiScan::with('ujianHp.ujian.bulan')->lockForUpdate()->findOrFail($scan);
            $this->pastikan($s->ujianHp, $s->kelas_id);
            if ($s->dikirim_at) {
                throw ValidationException::withMessages(['foto' => $this->pesanTerkirim()]);
            }
            abort_unless($s->cariFoto($nama), 404);
            $s->hapusFoto($nama);
            if (! $s->foto && ! $s->jumlahDinilai() && implode('', $s->jawaban ?? []) === '') {
                $s->delete();
            }

            return $s;
        });

        return response()->json(['message' => __('Foto dihapus.'), 'scan' => $s->exists ? $this->keadaan($s) : null]);
    }

    /* =====================================================================
     |  Koreksi (halaman asatid/penilaian/koreksi, sama dengan Tugas Mengoreksi Soal)
     * ===================================================================== */

    /** GET .../scan/{ujian}/{kelas}?siswa= — semua lembar halaqoh itu yang nilainya belum dikirim. Isinya diambil per santri lewat siswa(). */
    public function koreksi(Request $request, int $ujian, int $kelas)
    {
        $u = UjianHp::with(['ujian.bulan', 'soal'])->find($ujian);
        if ($u && $this->boleh($u, $kelas)) {
            $baru = $u->soal?->status === SoalUjian::DISETUJUI ? $this->versiTerbaru($u->soal) : $u;
            $scan = KoreksiScan::belumDikirim()->with('siswa.kelasMaster')->where('kelas_id', $kelas)->whereIn('ujian_hp_id', [$u->id, $baru->id])->get()
                ->groupBy('ujian_hp_id');
            $isi = $scan[$u->id] ?? null;
            if (! $isi && isset($scan[$baru->id])) {
                return redirect()->route('asatid.penilaian.ujian.scan.koreksi', [$baru->id, $kelas] + $request->only('siswa'));
            }
            if ($isi) {
                $user = Auth::user();
                $asatid = PendaftaranAsatid::where('user_id', $user->id)->first();

                return view('asatid.penilaian.koreksi', [
                    'scan'   => [
                        'soal_id'  => $u->soal_ujian_id,
                        'kelas_id' => $kelas,
                        'buka'     => $request->integer('siswa'),   // id santri yang langsung dibuka
                        'daftar'   => route('asatid.penilaian.ujian.scan', [ // tanggal = yang dipakai saat memfoto santri terakhir
                            'ujian' => $u->ujian_id, 'kelompok' => $u->kelompok, 'kelas' => $kelas,
                            'tanggal' => $isi->sortBy('id')->last()->tanggal->toDateString(), 'soal' => $u->soal_ujian_id,
                        ]),
                    ],
                    'ujian'  => $u,
                    'kelas'  => Kelas::find($kelas)?->nama ?? __('Tanpa kelas'),
                    'siswa'  => $isi->sortBy(fn (KoreksiScan $s) => mb_strtolower((string) $s->siswa?->nama_lengkap))
                        ->map(fn (KoreksiScan $s) => $this->baris($s) + ['tanggal' => $s->tanggal->toDateString()] + DataCatatan::siswa($s->siswa))->values(),
                    'user'   => $user,
                    'asatid' => $asatid,
                    'notif'  => AsatidDashboardController::notifikasi($asatid),
                ]);
            }
        }

        return redirect()->route('asatid.penilaian.ujian.scan')->with('error', __('Tidak ada lembar yang perlu dikoreksi di sini. Foto lembar santri dulu.'));
    }

    /** GET .../scan/{ujian}/{kelas}/siswa/{scan} — foto, jawaban, kunci, nilai tersimpan, dan usulan sistem untuk satu santri */
    public function siswa(int $ujian, int $kelas, int $scan): JsonResponse
    {
        $s = $this->lembar($ujian, $kelas, $scan);
        $ingatan = $this->ingatan($s);
        $terbaca = $s->terbaca();
        if ($s->belumDibaca()) {
            $s->dahulukan();
        }

        $butir = [];
        foreach ($s->ujianHp->soalKunci() as $i => $b) {
            $jawaban = (string) ($s->jawaban[$i] ?? '');
            if ($jawaban === '' && ! isset($s->nilai[$i])) {
                $jawaban = $terbaca[$i]; // belum ditulis & belum dinilai ustadz: pakai hasil baca sistem
            }
            $butir[] = [
                'pertanyaan' => $b['pertanyaan'],
                'jawaban'    => $jawaban,
                'dibaca'     => $jawaban !== '' && $jawaban === $terbaca[$i], // masih persis hasil baca sistem
                'kunci'      => $b['jawaban'],
                'poin'       => $b['nilai'],
                'nilai'      => $s->nilai[$i]['nilai'] ?? null,
                'cara'       => $s->nilai[$i]['cara'] ?? null,
                'usulan'     => $this->bandingkan($b, $jawaban, $ingatan[$i] ?? [], $s->bacaan && ! $s->belumDibaca()),
            ];
        }

        return response()->json(['id' => $s->id, 'keluar' => 0, 'foto' => $s->daftarFoto(), 'bacaan' => $this->bacaan($s, $terbaca), 'butir' => $butir]);
    }

    /** POST .../siswa/{scan}/usulan {nomor, jawaban} — usulan nilai untuk jawaban yang sedang ditulis ustadz. Tidak menyimpan apa pun. */
    public function usulan(Request $request, int $ujian, int $kelas, int $scan): JsonResponse
    {
        $request->attributes->set('sudah_dicatat', true); // bukan perubahan, jadi tidak masuk Aktivitas Pengguna
        $s = $this->lembar($ujian, $kelas, $scan);
        $butir = $s->ujianHp->soalKunci();
        $data = $request->validate([
            'nomor'   => ['required', 'integer', 'min:0', 'max:' . (count($butir) - 1)],
            'jawaban' => ['nullable', 'string', 'max:10000'],
        ]);

        return response()->json(['usulan' => $this->bandingkan($butir[$data['nomor']], (string) ($data['jawaban'] ?? ''), $this->ingatan($s)[$data['nomor']] ?? [])]);
    }

    /** POST .../siswa/{scan} — simpan jawaban & nilai satu santri, boleh sebagian dulu: nilai[i] = {nilai, cara} atau null */
    public function simpan(Request $request, int $ujian, int $kelas, int $scan): JsonResponse
    {
        $s = DB::transaction(function () use ($request, $ujian, $kelas, $scan) {
            $s = $this->lembar($ujian, $kelas, $scan, true);
            $butir = $s->ujianHp->soalKunci();
            $request->validate([
                'jawaban'       => ['required', 'array', 'size:' . count($butir)],
                'jawaban.*'     => ['nullable', 'string', 'max:10000'],
                'nilai'         => ['required', 'array', 'size:' . count($butir)],
                'nilai.*'       => ['nullable', 'array'],
                'nilai.*.nilai' => ['nullable', 'integer'],
                'nilai.*.cara'  => ['nullable', 'string'],
            ]);

            $terbaca = $s->terbaca();
            $nilai = $jawaban = [];
            foreach ($butir as $i => $b) {
                $n = $request->input("nilai.$i.nilai");
                if ($n !== null && ($n < 0 || $n > $b['nilai'])) {
                    throw ValidationException::withMessages(["nilai.$i" => __('Nilai soal :n harus 0 sampai :maks.', ['n' => $i + 1, 'maks' => $b['nilai']])]);
                }
                $jawaban[] = $j = trim((string) $request->input("jawaban.$i"));
                $nilai[] = $n === null ? null : ['nilai' => (int) $n, 'cara' => $request->input("nilai.$i.cara") === 'setuju' ? 'setuju' : 'sendiri']
                    + ($j !== '' && $j === $terbaca[$i] ? ['dibaca' => true] : []); // tulisannya masih persis hasil baca sistem
            }
            $s->simpanKoreksi($jawaban, $nilai, Auth::id());

            return $s;
        });

        return response()->json(['message' => __('Koreksi tersimpan.'), 'siswa' => $this->baris($s)]);
    }

    /**
     * POST .../scan/{ujian}/{kelas}/selesai — kirim nilai semua lembar yang sudah difoto ke admin.
     * tanggal = tanggal ujian untuk semua lembar ini; kosong = tiap lembar tetap memakai tanggalnya sendiri.
     * 409 + "kertas" = ada santri yang sudah punya nilai untuk ujian ini; dikirim lagi dengan ganti=true kalau ustadz setuju menggantinya.
     */
    public function selesai(Request $request, int $ujian, int $kelas): JsonResponse
    {
        $tanggal = $request->validate(['tanggal' => ['nullable', 'date']])['tanggal'] ?? null;

        return DB::transaction(function () use ($request, $ujian, $kelas, $tanggal) {
            $u = UjianHp::with('ujian.bulan')->findOrFail($ujian);
            $this->pastikan($u, $kelas);
            $scan = KoreksiScan::belumDikirim()->with('siswa:id,nama_lengkap')->where('ujian_hp_id', $ujian)->where('kelas_id', $kelas)->lockForUpdate()->get();
            if ($scan->isEmpty()) {
                throw ValidationException::withMessages(['scan' => $this->pesanTerkirim()]);
            }
            if ($belum = $scan->whereNull('dikoreksi_at')->count()) {
                throw ValidationException::withMessages(['scan' => __('Masih ada :n siswa yang belum selesai dikoreksi.', ['n' => $belum])]);
            }

            $lama = $u->nilaiLama($scan->pluck('pendaftaran_siswa_id'));
            if ($lama->isNotEmpty() && ! $request->boolean('ganti')) {
                return response()->json([
                    'message' => __('Ada siswa yang sudah punya nilai untuk ujian ini.'),
                    'kertas'  => $scan->whereIn('pendaftaran_siswa_id', $lama->keys())->map(fn (KoreksiScan $s) => [
                        'nama' => $s->siswa?->nama_lengkap,
                        'lama' => $lama[$s->pendaftaran_siswa_id]->nilai,
                        'baru' => $u->jadiNilai($s->poin()),
                    ])->values(),
                ], 409);
            }

            foreach ($scan as $s) {
                $s->setRelation('ujianHp', $u)->fill($tanggal ? ['tanggal' => $tanggal] : [])->kirimNilai(Auth::id());
            }
            $pesan = __('Nilai :n siswa sudah dikirim ke admin.', ['n' => $scan->count()]);
            $request->session()->flash('success', $pesan); // tampil di daftar santri

            return response()->json(['message' => $pesan]);
        });
    }

    /* =====================================================================
     |  Bantuan
     * ===================================================================== */

    /** Soal yang disetujui admin untuk ujian, kelompok kitab, dan halaqoh ini, yang terbaru dulu */
    private function soal(int $ujianId, array $kitabIds, int $kelasId): Collection
    {
        return SoalUjian::with('pembuat:id,name')->where('ujian_id', $ujianId)->where('status', SoalUjian::DISETUJUI)
            ->latest('diperiksa_at')->latest('id')->get()
            ->filter(fn (SoalUjian $s) => Ujian::kunci($s->kitab_ids ?? []) === Ujian::kunci($kitabIds) && $this->untukHalaqoh($s, $kelasId))->values();
    }

    private function untukHalaqoh(SoalUjian $soal, int $kelasId): bool
    {
        return in_array($kelasId, array_map('intval', $soal->kelas_ids ?? []), true);
    }

    /**
     * Salinan soal & kunci yang terbaru. Kalau admin membetulkan soalnya setelah lembar difoto, lembar yang belum dikirim ikut yang baru.
     * Lembar yang sudah dinilai hanya ikut kalau pertanyaan & poinnya tetap sama (yang dibetulkan kuncinya saja).
     */
    private function versiTerbaru(SoalUjian $soal): UjianHp
    {
        $baru = UjianHp::dariSoal($soal, Auth::id());
        $tanya = fn (UjianHp $u) => array_map(fn ($b) => [$b['pertanyaan'], $b['nilai']], $u->soalKunci());
        $lama = UjianHp::where('soal_ujian_id', $soal->id)->where('id', '!=', $baru->id)->whereHas('scan', fn ($q) => $q->belumDikirim())->get();
        foreach ($lama as $u) {
            KoreksiScan::belumDikirim()->where('ujian_hp_id', $u->id)
                ->when($tanya($u) !== $tanya($baru), fn ($q) => $q->whereNull('nilai'))
                ->update(['ujian_hp_id' => $baru->id]);
        }

        return $baru;
    }

    /** Ustadz ini terjadwal mengajar kitab & halaqohnya? (aturannya sama dengan Isi Nilai Manual) */
    private function boleh(UjianHp $u, int $kelasId): bool
    {
        return in_array($kelasId, JadwalMengajar::kelasDiajar(Auth::id(), $u->kitab_ids ?? [], $this->bulan($u)), true);
    }

    /** Sama dengan boleh(), tetapi langsung menolak (403) */
    private function pastikan(UjianHp $u, ?int $kelasId): void
    {
        JadwalMengajar::pastikanMengajar((int) $kelasId, $u->kitab_ids ?? [], $this->bulan($u));
    }

    private function bulan(UjianHp $u): array
    {
        return JadwalMengajar::bulanUjian($u->ujian?->bulan->pluck('id') ?? []);
    }

    /** Lembar yang boleh dikoreksi ustadz ini dan nilainya belum dikirim. $kunci = barisnya dikunci selama transaksi. */
    private function lembar(int $ujian, int $kelas, int $scan, bool $kunci = false): KoreksiScan
    {
        $s = KoreksiScan::belumDikirim()->with('ujianHp.ujian.bulan')->where('ujian_hp_id', $ujian)->where('kelas_id', $kelas)
            ->when($kunci, fn ($q) => $q->lockForUpdate())->find($scan) ?? abort(409, $this->pesanTerkirim());
        $this->pastikan($s->ujianHp, $kelas);

        return $s;
    }

    /**
     * Keadaan pembacaan fotonya: jalan = sedang atau segera dibaca, mati = menunggu alat bacanya dinyalakan,
     * kosong = sudah dibaca tetapi tidak satu pun jawaban ketemu, '' = tidak ada yang perlu dikabarkan.
     */
    private function bacaan(KoreksiScan $s, array $terbaca = []): string
    {
        if ($s->dikoreksi_at) {
            return '';
        }
        if ($s->belumDibaca()) {
            return PembacaLembar::menyala() ? 'jalan' : 'mati';
        }

        return $s->bacaan && implode('', $terbaca) === '' ? 'kosong' : '';
    }

    private function pesanTerkirim(): string
    {
        return __('Lembar ini sudah dikirim ke admin atau sudah dihapus. Muat ulang halamannya.');
    }

    /** Usulan nilai, aturannya sama dengan Tugas Mengoreksi Soal. Kotak kosong = belum ditulis, jadi belum ada usulan (bukan 0). $dibaca = fotonya sudah dibaca sistem. */
    private function bandingkan(array $butir, string $jawaban, array $ingatan, bool $dibaca = false): array
    {
        $usulan = PembandingJawaban::banding($butir['pertanyaan'], $butir['jawaban'], $jawaban, $butir['nilai'], $ingatan);

        return trim($jawaban) !== '' ? $usulan : [
            'nilai'  => null,
            'alasan' => $dibaca
                ? __('Tulisan untuk soal ini tidak terbaca dari fotonya. Tulis sendiri jawabannya, atau langsung beri nilai.')
                : __('Tulis jawaban santri dari fotonya supaya sistem bisa mengusulkan nilai, atau langsung beri nilai.'),
        ] + $usulan;
    }

    /** Kemajuan koreksi satu santri, bentuknya sama dengan TugasKoreksiController::baris() */
    private function baris(KoreksiScan $s): array
    {
        return [
            'id'      => $s->id,
            'dinilai' => $s->jumlahDinilai(),
            'poin'    => $s->poin(),
            'selesai' => $s->dikoreksi_at !== null,
        ];
    }

    /** Keadaan lembar untuk daftar santri & jendela foto */
    private function keadaan(KoreksiScan $s): array
    {
        return $this->baris($s) + [
            'foto'    => $s->daftarFoto(),
            'dikirim' => $s->dikirim_at !== null,
            'nilai'   => $s->dikoreksi_at ? $s->ujianHp->jadiNilai($s->poin()) : null,
            'url'     => route('asatid.penilaian.ujian.scan.koreksi', [$s->ujian_hp_id, $s->kelas_id, 'siswa' => $s->pendaftaran_siswa_id]),
        ];
    }

    /** Jawaban santri lain untuk soal yang sama yang sudah dinilai: [nomor soal => [['jawab', 'nilai'], ...]], yang terbaru di belakang */
    private function ingatan(KoreksiScan $s): array
    {
        $ingatan = [];
        $lain = KoreksiScan::where('ujian_hp_id', $s->ujian_hp_id)->where('id', '!=', $s->id)->whereNotNull('nilai')
            ->orderBy('updated_at')->get(['id', 'jawaban', 'nilai']);
        foreach ($lain as $l) {
            foreach ($l->nilai as $i => $n) {
                $jawab = trim((string) ($l->jawaban[$i] ?? ''));
                // Tidak diingat: dinilai tanpa menulis jawabannya, atau tulisannya masih hasil baca sistem (bisa salah baca, padahal dinilai dari fotonya)
                if (isset($n['nilai']) && $jawab !== '' && empty($n['dibaca'])) {
                    unset($ingatan[$i][$jawab]);
                    $ingatan[$i][$jawab] = ['jawab' => $jawab, 'nilai' => $n['nilai']]; // jawaban yang sama persis cukup sekali
                }
            }
        }

        return array_map(fn (array $isi) => array_slice(array_values($isi), -self::INGATAN), $ingatan);
    }
}
