<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Nilai Harian: kitab yang harus dinilai di satu kelas pada satu bulan ajaran.
 * Diatur di Admin > Penilaian > Kelas & Pelajaran > Nilai Harian > Pengaturan.
 * - Asatid hanya bisa menilai kitab yang ada di sini (server juga menolak yang lain, lihat Asatid\PenilaianController).
 * - Asatid yang bertugas menilai = asatid di Jadwal Mengajar bulan itu untuk kelas & kitab yang sama (bisa lebih dari satu).
 * - Mengubah pengaturan tidak menghapus nilai yang sudah masuk (tabel nilai_harian).
 */
class KitabDinilai extends Model
{
    protected $table = 'kitab_dinilai';

    protected $fillable = ['bulan_ajaran_id', 'kelas_id', 'kitab_id'];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function kitab(): BelongsTo
    {
        return $this->belongsTo(Kitab::class);
    }

    /** Yang berlaku di satu bulan: kelasnya aktif, kitabnya aktif dan memang kitab bulan itu (Kurikulum & Kitab) */
    public function scopeBerlaku(Builder $q, BulanAjaran $bulan): Builder
    {
        return $q->where('bulan_ajaran_id', $bulan->id)
            ->whereHas('kelas', fn ($k) => $k->where('is_active', true))
            ->whereHas('kitab', fn ($k) => $k->where('is_active', true)->untukBulan($bulan));
    }

    /**
     * Keadaan penilaian satu bulan. Kunci = "kelas-kitab", mis. "1-5" (kelas santri yang sekarang).
     * - jadwal : {kunci: [id asatid]} dari Jadwal Mengajar ([] = terjadwal, asatidnya belum ditentukan)
     * - nilai  : {kunci: jumlah santri yang sudah punya nilai}, termasuk kitab yang belum diatur
     * - tugas  : kitab yang harus dinilai [{kelas_id, kitab_id, asatid: [id], total, sudah, belum: [id santri], terakhir, penilai: [id]}]
     * Santri dihitung sudah dinilai kalau nilainya ada, siapa pun yang mengisinya (penilai = akun yang mengisi).
     */
    public static function keadaan(BulanAjaran $bulan): array
    {
        $kelasSantri = PendaftaranSiswa::where('status', PendaftaranSiswa::DITERIMA)->whereNotNull('kelas_id')->pluck('kelas_id', 'id');
        $anggota = $kelasSantri->keys()->groupBy(fn ($id) => $kelasSantri[$id]);
        $nilai = NilaiHarian::where('bulan_ajaran_id', $bulan->id)->whereIn('pendaftaran_siswa_id', $kelasSantri->keys())
            ->get(['pendaftaran_siswa_id', 'kitab_id', 'tanggal', 'dinilai_oleh'])
            ->groupBy(fn ($n) => $kelasSantri[$n->pendaftaran_siswa_id] . '-' . $n->kitab_id);
        $jadwal = JadwalMengajar::where('bulan_ajaran_id', $bulan->id)->whereNotNull('kitab_id')
            ->get(['kelas_id', 'kitab_id', 'user_id'])->groupBy(fn ($j) => $j->kelas_id . '-' . $j->kitab_id)
            ->map(fn ($j) => $j->pluck('user_id')->filter()->unique()->values()->all());

        $tugas = static::berlaku($bulan)->get()->map(function (self $k) use ($anggota, $nilai, $jadwal) {
            $kunci = $k->kelas_id . '-' . $k->kitab_id;
            $santri = $anggota[$k->kelas_id] ?? collect();
            $dinilai = $nilai[$kunci] ?? collect();

            return [
                'kelas_id' => $k->kelas_id,
                'kitab_id' => $k->kitab_id,
                'asatid'   => $jadwal[$kunci] ?? [],
                'total'    => $santri->count(),
                'sudah'    => $dinilai->count(),
                'belum'    => $santri->diff($dinilai->pluck('pendaftaran_siswa_id'))->values()->all(),
                'terakhir' => $dinilai->max('tanggal')?->toDateString(),
                'penilai'  => $dinilai->pluck('dinilai_oleh')->filter()->unique()->values()->all(),
            ];
        })->values();

        return ['jadwal' => $jadwal, 'nilai' => $nilai->map->count(), 'tugas' => $tugas];
    }

    /** Untuk halaman mengisi Nilai Harian: kitab yang harus dinilai bulan ini. milik = akun yang sedang mengisi terjadwal di kelas & kitab itu. */
    public static function untukPengisi(?BulanAjaran $bulan, int $userId): Collection
    {
        return $bulan
            ? self::keadaan($bulan)['tugas']->map(fn ($t) => [
                'kelas_id' => $t['kelas_id'], 'kitab_id' => $t['kitab_id'], 'total' => $t['total'], 'sudah' => $t['sudah'],
                'milik'    => in_array($userId, $t['asatid'], true),
            ])
            : collect();
    }
}
