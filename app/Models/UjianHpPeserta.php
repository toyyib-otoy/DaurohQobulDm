<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu siswa di satu ujian lewat HP (UjianHp).
 * Status: belum -> mengerjakan (menekan Mulai) -> dikirim (semua jawaban terkirim) -> dikoreksi (semua jawaban dinilai ustadz).
 * Keluar dari halaman ujian = kembali ke "belum": jawabannya tidak disimpan, siswa mulai lagi dari awal.
 * "kunci_percobaan" dibuat di HP siswa setiap menekan Mulai. Hanya percobaan dengan kunci itu yang boleh mengirim jawaban,
 * jadi tab / HP kedua tidak bisa dipakai bersamaan.
 */
class UjianHpPeserta extends Model
{
    public const BELUM = 'belum';
    public const MENGERJAKAN = 'mengerjakan';
    public const DIKIRIM = 'dikirim';
    public const DIKOREKSI = 'dikoreksi';

    /** Status yang jawabannya sudah masuk */
    public const SELESAI = [self::DIKIRIM, self::DIKOREKSI];

    protected $table = 'ujian_hp_peserta';

    protected $fillable = [
        'ujian_hp_id', 'pendaftaran_siswa_id', 'kelas_id', 'status', 'percobaan', 'keluar', 'kunci_percobaan',
        'mulai_at', 'dikirim_at', 'jawaban', 'nilai', 'tugas_koreksi_id', 'dikoreksi_oleh', 'dikoreksi_at',
    ];

    protected $casts = [
        'percobaan'    => 'integer',
        'keluar'       => 'integer',
        'jawaban'      => 'array',
        'nilai'        => 'array',
        'mulai_at'     => 'datetime',
        'dikirim_at'   => 'datetime',
        'dikoreksi_at' => 'datetime',
    ];

    public function ujianHp(): BelongsTo
    {
        return $this->belongsTo(UjianHp::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(PendaftaranSiswa::class, 'pendaftaran_siswa_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function tugas(): BelongsTo
    {
        return $this->belongsTo(TugasKoreksi::class, 'tugas_koreksi_id');
    }

    /** Yang jawabannya belum masuk */
    public function scopeBelumSelesai(Builder $q): Builder
    {
        return $q->whereNotIn('status', self::SELESAI);
    }

    public function selesai(): bool
    {
        return in_array($this->status, self::SELESAI, true);
    }

    /** Kelas untuk mengelompokkan kartu: kelas saat mengirim jawaban, atau kelas siswa sekarang kalau belum menjawab */
    public function kelasKartu(): ?int
    {
        return $this->selesai() ? $this->kelas_id : $this->siswa?->kelas_id;
    }

    /** Percobaan dengan kunci ini masih berlaku? */
    public function berlaku(?string $kunci): bool
    {
        return $this->status === self::MENGERJAKAN && $kunci !== null && $this->kunci_percobaan === $kunci;
    }

    /** Siswa menekan "Mulai": percobaan baru. Panggil keluarHalaman() dulu kalau percobaan lama masih terbuka. */
    public function mulai(string $kunci): void
    {
        $this->update([
            'status'          => self::MENGERJAKAN,
            'percobaan'       => $this->percobaan + 1,
            'kunci_percobaan' => $kunci,
            'mulai_at'        => now(),
        ]);
    }

    /** Siswa keluar sebelum selesai: percobaan ini hangus */
    public function keluarHalaman(): void
    {
        $this->update([
            'status'          => self::BELUM,
            'keluar'          => $this->keluar + 1,
            'kunci_percobaan' => null,
        ]);
    }

    /** Semua jawaban dikirim ke admin. Kuncinya tetap disimpan supaya kiriman ulang karena koneksi putus tidak dianggap gagal. */
    public function kirimJawaban(array $jawaban, ?int $kelasId): void
    {
        $this->update([
            'status'     => self::DIKIRIM,
            'jawaban'    => array_values($jawaban),
            'kelas_id'   => $kelasId,
            'dikirim_at' => now(),
        ]);
    }

    /**
     * Simpan nilai dari ustadz: [{nilai, cara}] urut nomor soal, null = belum dinilai.
     * Kalau semua nomor sudah dinilai statusnya "dikoreksi", kalau ada yang dikosongkan lagi kembali "dikirim".
     */
    public function simpanNilai(array $nilai, int $ustadzId): void
    {
        $lengkap = $nilai && ! in_array(null, $nilai, true);
        $this->update([
            'nilai'          => $nilai,
            'status'         => $lengkap ? self::DIKOREKSI : self::DIKIRIM,
            'dikoreksi_oleh' => $ustadzId,
            'dikoreksi_at'   => $lengkap ? now() : null,
        ]);
    }

    /** Jumlah poin yang sudah diberikan ustadz */
    public function poin(): int
    {
        return (int) array_sum(array_map(fn ($n) => (int) ($n['nilai'] ?? 0), $this->nilai ?? []));
    }

    /** Berapa nomor yang sudah dinilai */
    public function jumlahDinilai(): int
    {
        return count(array_filter($this->nilai ?? [], fn ($n) => isset($n['nilai'])));
    }
}
