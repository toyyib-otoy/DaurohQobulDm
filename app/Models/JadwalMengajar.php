<?php

namespace App\Models;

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

    /** Penjaga nilai: ustadz yang tidak terjadwal di kelas & kitab ini ditolak, melihat maupun menyimpan. Admin selalu boleh. */
    public static function pastikanMengajar(int $kelasId, array $kitabIds, array $bulanIds): void
    {
        $boleh = Auth::user()->role === 'admin' || in_array($kelasId, static::kelasDiajar(Auth::id(), $kitabIds, $bulanIds), true);
        abort_unless($boleh, response()->json([
            'message' => __('Anda tidak terjadwal mengajar kitab ini di kelas ini, jadi nilainya tidak bisa dibuka atau diubah. Kalau jadwalnya keliru, hubungi admin.'),
        ], 403));
    }
}
