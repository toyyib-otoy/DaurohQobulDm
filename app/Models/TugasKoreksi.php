<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Tugas mengoreksi soal: jawaban satu kelas untuk satu ujian lewat HP yang dikirim admin ke satu ustadz.
 * Ustadznya bisa diganti admin selama belum selesai (koreksi yang sudah disimpan tetap ada).
 * selesai_at terisi = semua nilai sudah dikirim ke admin dan masuk ke Nilai Ujian.
 */
class TugasKoreksi extends Model
{
    protected $table = 'tugas_koreksi';

    protected $fillable = ['ujian_hp_id', 'kelas_id', 'nama_kelas', 'ustadz_id', 'dikirim_oleh', 'dikirim_at', 'selesai_at'];

    protected $casts = [
        'dikirim_at' => 'datetime',
        'selesai_at' => 'datetime',
    ];

    public function ujianHp(): BelongsTo
    {
        return $this->belongsTo(UjianHp::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function ustadz(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ustadz_id');
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(UjianHpPeserta::class);
    }

    /** Tugas yang belum selesai milik satu ustadz */
    public function scopeUntukUstadz(Builder $q, ?int $userId): Builder
    {
        return $q->where('ustadz_id', $userId)->whereNull('selesai_at');
    }

    /**
     * Kirim semua nilai tugas ini ke admin: tiap siswa mendapat satu Nilai Ujian (sumber "hp"), lalu tugasnya ditutup.
     * Nilai yang sudah ada untuk ujian yang sama diperbarui. Tanggalnya = tanggal siswa mengirim jawaban (WIB).
     */
    public function kirimNilai(int $ustadzId): int
    {
        return DB::transaction(function () use ($ustadzId) {
            $ujian = $this->ujianHp;
            $peserta = $this->peserta()->get();
            foreach ($peserta as $p) {
                NilaiUjian::updateOrCreate(['pendaftaran_siswa_id' => $p->pendaftaran_siswa_id] + $ujian->kunciNilai(), [
                    'kitab_ids'    => $ujian->kitab_ids,
                    'kelas_id'     => $p->kelas_id,
                    'nama_ujian'   => $ujian->nama_ujian,
                    'fan'          => $ujian->fan,
                    'kitab'        => $ujian->kitab,
                    'nilai_maks'   => $ujian->nilaiMaks(),
                    'nilai'        => $ujian->jadiNilai($p->poin()),
                    'tanggal'      => ($p->dikirim_at ?? now())->copy()->timezone('Asia/Jakarta')->toDateString(),
                    'dinilai_oleh' => $ustadzId,
                    'sumber'       => NilaiUjian::HP,
                ]);
            }
            $this->update(['selesai_at' => now()]);

            return $peserta->count();
        });
    }
}
