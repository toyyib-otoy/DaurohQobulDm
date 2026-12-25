<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Ujian lewat HP: satu soal yang sudah disetujui (SoalUjian) lalu dikirim admin ke siswa yang dipilih.
 * Alurnya: admin mengirim -> siswa menjawab (UjianHpPeserta) -> admin mengirim jawaban satu kelas ke ustadz (TugasKoreksi)
 *          -> ustadz mengoreksi -> nilainya masuk ke Nilai Ujian (NilaiUjian, sumber "hp").
 * "butir" = salinan soal beserta kuncinya saat dikirim. Soal yang diubah lalu dikirim lagi menjadi baris baru,
 * jadi siswa yang sudah menjawab tetap dinilai dengan soal yang ia kerjakan.
 * Salinan yang sama dipakai Koreksi dengan Scan (KoreksiScan) sebagai soal & kunci untuk lembar kertas.
 */
class UjianHp extends Model
{
    protected $table = 'ujian_hp';

    protected $fillable = [
        'soal_ujian_id', 'ujian_id', 'kitab_ids', 'kelompok', 'nama_ujian', 'fan', 'kitab', 'butir', 'total', 'dikirim_oleh',
    ];

    protected $casts = [
        'kitab_ids' => 'array',
        'butir'     => 'array',
    ];

    public function soal(): BelongsTo
    {
        return $this->belongsTo(SoalUjian::class, 'soal_ujian_id');
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class);
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(UjianHpPeserta::class);
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(TugasKoreksi::class);
    }

    /** Lembar kertas yang dikoreksi dengan scan memakai soal ini */
    public function scan(): HasMany
    {
        return $this->hasMany(KoreksiScan::class);
    }

    /** Ujian HP untuk soal ini. Dipakai lagi kalau soalnya belum diubah sejak terakhir dikirim, kalau sudah diubah dibuat baru. */
    public static function dariSoal(SoalUjian $soal, ?int $olehId): self
    {
        $butir = self::rapikan($soal->butir);

        return self::versiSama($soal) ?? self::create([
            'soal_ujian_id' => $soal->id,
            'ujian_id'      => $soal->ujian_id,
            'kitab_ids'     => array_map('intval', $soal->kitab_ids ?? []),
            'kelompok'      => Ujian::kunci($soal->kitab_ids ?? []),
            'nama_ujian'    => $soal->nama_ujian,
            'fan'           => $soal->fan,
            'kitab'         => $soal->kitab,
            'butir'         => $butir,
            'total'         => array_sum(array_column($butir, 'nilai')),
            'dikirim_oleh'  => $olehId,
        ]);
    }

    /** Ujian HP yang isinya sama persis dengan soal sekarang (null = belum pernah dikirim, atau soalnya sudah diubah) */
    public static function versiSama(SoalUjian $soal): ?self
    {
        $butir = self::rapikan($soal->butir);

        return self::where('soal_ujian_id', $soal->id)->latest('id')->get()
            ->first(fn (self $u) => self::rapikan($u->butir) === $butir);
    }

    /** Butir dengan urutan & jenis isi yang tetap, supaya bisa dibandingkan */
    private static function rapikan(?array $butir): array
    {
        return array_map(fn ($b) => [
            'pertanyaan' => (string) ($b['pertanyaan'] ?? ''),
            'jawaban'    => (string) ($b['jawaban'] ?? ''),
            'nilai'      => (int) ($b['nilai'] ?? 0),
        ], array_values($butir ?? []));
    }

    /** Soal untuk layar siswa: TANPA kunci jawaban, hanya pertanyaan dan poinnya */
    public function soalSiswa(): array
    {
        return array_map(fn ($b) => ['pertanyaan' => $b['pertanyaan'], 'nilai' => $b['nilai']], self::rapikan($this->butir));
    }

    /** Soal untuk admin & ustadz: beserta kunci jawabannya */
    public function soalKunci(): array
    {
        return self::rapikan($this->butir);
    }

    /** "Ujian Akhir · jurmiyyah + متممة" */
    public function judul(): string
    {
        return collect([$this->nama_ujian, $this->kitab])->filter()->unique()->implode(' · ') ?: __('Ujian');
    }

    /** Nilai maksimal di Nilai Ujian (dari Pengaturan Ujian; 100 kalau pengaturannya sudah dihapus) */
    public function nilaiMaks(): int
    {
        return (int) ($this->ujian?->nilai_maks ?: 100);
    }

    /** Poin siswa dijadikan nilai ujian, mis. 40 dari 50 poin -> 80 dari 100 */
    public function jadiNilai(int $poin): int
    {
        return $this->total ? (int) round($poin / $this->total * $this->nilaiMaks()) : 0;
    }

    /** Penanda nilai ujian ini di tabel nilai_ujian. Ujian yang pengaturannya sudah dihapus dikenali dari namanya. */
    public function kunciNilai(): array
    {
        return ['ujian_id' => $this->ujian_id, 'kelompok' => $this->kelompok]
            + ($this->ujian_id ? [] : ['nama_ujian' => $this->nama_ujian]);
    }

    /** Nilai yang sudah ada untuk ujian ini, dari mana pun asalnya: [id siswa => NilaiUjian] */
    public function nilaiLama(iterable $siswaIds): Collection
    {
        return NilaiUjian::where($this->kunciNilai())
            ->whereIn('pendaftaran_siswa_id', collect($siswaIds)->all())->get()->keyBy('pendaftaran_siswa_id');
    }

    /** Yang berasal dari ujian kertas: diisi manual atau lewat scan */
    public function nilaiKertas(iterable $siswaIds): Collection
    {
        return $this->nilaiLama($siswaIds)->where('sumber', '!=', NilaiUjian::HP);
    }

    /** Isi kartu untuk Vue */
    public function baris(): array
    {
        return [
            'ujian_hp_id' => $this->id,
            'soal_id'     => $this->soal_ujian_id,
            'ujian_id'    => $this->ujian_id,
            'nama_ujian'  => $this->nama_ujian,
            'fan'         => $this->fan,
            'kitab'       => $this->kitab,
            'kelompok'    => $this->kelompok,
            'jumlah_soal' => count($this->butir ?? []),
            'total'       => (int) $this->total,
        ];
    }
}
