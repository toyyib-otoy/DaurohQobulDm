<?php

namespace App\Models;

use App\Support\NamaArab;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/** Satu slot jadwal: bulan ajaran + hari + jam pelajaran + kelas + kitab + ustadz. */
class JadwalMengajar extends Model
{
    protected $table = 'jadwal_mengajar';

    protected $fillable = ['bulan_ajaran_id', 'hari', 'waktu_pelajaran_id', 'kelas_id', 'kitab_id', 'user_id', 'catatan'];

    protected $casts = ['hari' => 'integer'];

    /** 1 = Senin ... 7 = Ahad (sama dengan Carbon::dayOfWeekIso) */
    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Ahad'];

    public function bulanAjaran(): BelongsTo
    {
        return $this->belongsTo(BulanAjaran::class);
    }

    public function waktu(): BelongsTo
    {
        return $this->belongsTo(WaktuPelajaran::class, 'waktu_pelajaran_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function kitab(): BelongsTo
    {
        return $this->belongsTo(Kitab::class);
    }

    public function ustadz(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getNamaHariAttribute(): string
    {
        return self::HARI[$this->hari] ?? '-';
    }

    /** Kelas aktif yang diajar seorang ustadz untuk salah satu kitab ini, di salah satu bulan ini: [kelas_id, ...] */
    public static function kelasDiajar(int $userId, array $kitabIds, array $bulanIds): array
    {
        return static::where('user_id', $userId)->whereIn('kitab_id', $kitabIds)->whereIn('bulan_ajaran_id', $bulanIds)
            ->whereHas('kelas', fn ($k) => $k->where('is_active', true))
            ->distinct()->pluck('kelas_id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Bulan yang jadwalnya dihitung untuk Nilai Ujian: bulan aktif, semua bulan sebelumnya (pelajaran di ujian bisa dari bulan lalu),
     * dan bulan ujiannya sendiri (dicentang admin di Pengaturan Ujian).
     */
    public static function bulanUjian(iterable $bulanUjian): array
    {
        $aktif = BulanAjaran::aktif();
        $sampaiAktif = $aktif ? BulanAjaran::where('tahun_ajaran_id', '<', $aktif->tahun_ajaran_id)
            ->orWhere(fn ($q) => $q->where('tahun_ajaran_id', $aktif->tahun_ajaran_id)->where('urutan', '<=', $aktif->urutan))
            ->pluck('id') : [];

        return [...$sampaiAktif, ...$bulanUjian];
    }

    /**
     * Siapa yang harus mengumpulkan nilai ujian, menurut Jadwal Mengajar. $ujian = hasil Ujian::daftar().
     * Jadwalnya diambil dari bulan ujian itu. Kitab yang tidak terjadwal di bulan itu: dari bulan sebelumnya yang terdekat
     * (pelajaran di ujian bisa dari bulan lalu), lalu bulan sesudahnya sampai bulan aktif.
     * - jadwal : [{ujian_id, kelompok, kelas_id, ustadz: [id akun], bebas: [id akun], sebagian: [id akun]}]. ustadz = yang wajib mengumpulkan,
     *   bebas = yang dibebaskan admin (Ujian.tidak_wajib), sebagian = yang bebas di halaqoh itu saja. ustadz & bebas [] = terjadwal, tetapi ustadznya belum ditentukan
     * - ustadz : nama akunnya [{id, nama, arab, aktif}]
     */
    public static function pengumpulUjian(array $ujian): array
    {
        $urutan = BulanAjaran::orderBy('tahun_ajaran_id')->orderBy('urutan')->pluck('id')->flip();
        $aktif = BulanAjaran::aktif()?->id;
        $sampaiAktif = static::bulanUjian([]);
        $jadwal = static::whereNotNull('kitab_id')->whereHas('kelas', fn ($k) => $k->where('is_active', true))
            ->distinct()->get(['bulan_ajaran_id', 'kelas_id', 'kitab_id', 'user_id'])->groupBy('kitab_id');

        $hasil = [];
        foreach ($ujian as $u) {
            $milik = $u['bulan_ids'] ?: array_filter([$aktif]);   // ujian lama tanpa bulan: bulan aktif
            $akhir = collect($milik)->max(fn ($id) => $urutan[$id]);
            // Jauhnya satu bulan dari ujian ini: 0 = bulan ujiannya, 1, 2, ... = bulan sebelumnya, di atas 1000 = bulan sesudahnya
            $jauh = fn ($j) => in_array($j->bulan_ajaran_id, $milik)
                ? 0
                : (($urutan[$j->bulan_ajaran_id] < $akhir ? 0 : 1000) + abs($akhir - $urutan[$j->bulan_ajaran_id]));

            foreach ($u['kelompok'] as $k) {
                $kelas = [];
                foreach ($k['kitab_ids'] as $kitabId) {
                    $isi = ($jadwal[$kitabId] ?? collect())->whereIn('bulan_ajaran_id', [...$milik, ...$sampaiAktif]);
                    $dekat = $isi->min($jauh);
                    foreach ($isi->filter(fn ($j) => $jauh($j) === $dekat) as $j) {
                        $kelas[$j->kelas_id][] = $j->user_id;
                    }
                }
                $dibebaskan = array_map('strval', $u['tidak_wajib'][$k['kunci']] ?? []);   // "5" = semua halaqoh, "5-2" = halaqoh 2 saja
                foreach ($kelas as $kelasId => $akun) {
                    $semua = array_unique(array_filter($akun));
                    $sebagian = array_filter($semua, fn ($id) => in_array($id . '-' . $kelasId, $dibebaskan, true));
                    $bebas = [...array_intersect($semua, $dibebaskan), ...$sebagian];
                    $hasil[] = [
                        'ujian_id' => $u['id'], 'kelompok' => $k['kunci'], 'kelas_id' => $kelasId,
                        'ustadz'   => array_values(array_diff($semua, $bebas)),
                        'bebas'    => array_values(array_unique($bebas)),
                        'sebagian' => array_values($sebagian),
                    ];
                }
            }
        }
        $akun = collect($hasil)->flatMap(fn ($h) => [...$h['ustadz'], ...$h['bebas']])->unique();
        NamaArab::untukUser($akun);

        return [
            'jadwal' => $hasil,
            'ustadz' => User::whereIn('id', $akun)->get(['id', 'name', 'aktif'])
                ->map(fn ($a) => ['id' => $a->id, 'nama' => $a->name, 'arab' => NamaArab::user($a->id), 'aktif' => $a->aktif !== false]),
        ];
    }

    /** Penjaga nilai: ustadz yang tidak terjadwal di kelas & kitab ini ditolak, melihat maupun menyimpan. Admin selalu boleh. */
    public static function pastikanMengajar(int $kelasId, array $kitabIds, array $bulanIds): void
    {
        $boleh = Auth::user()->role === 'admin' || in_array($kelasId, static::kelasDiajar(Auth::id(), $kitabIds, $bulanIds), true);
        abort_unless($boleh, response()->json([
            'message' => __('Anda tidak terjadwal mengajar kitab ini di kelas ini, jadi nilainya tidak bisa dibuka atau diubah. Kalau jadwalnya keliru, hubungi admin.'),
        ], 403));
    }
}
