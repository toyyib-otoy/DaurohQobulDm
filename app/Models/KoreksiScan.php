<?php

namespace App\Models;

use App\Support\PembacaLembar;
use App\Support\SesiAplikasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Lembar jawaban kertas satu santri yang difoto ustadz (Koreksi dengan Scan).
 * Soal & kuncinya dari UjianHp, sama dengan ujian lewat HP. Bedanya, jawaban ditulis ustadz sambil melihat fotonya.
 * Alurnya: difoto -> tiap soal dinilai (dikoreksi_at terisi) -> dikirim ke admin (dikirim_at terisi, masuk ke NilaiUjian).
 * Fotonya disimpan di storage/app/private, jadi hanya bisa dibuka lewat Asatid\KoreksiScanController@foto setelah login.
 */
class KoreksiScan extends Model
{
    public const MAKS_FOTO = 5;

    /** Tempat foto: storage/app/private (tidak bisa dibuka langsung dari internet) */
    public const DISK = 'local';

    protected $table = 'koreksi_scan';

    protected $fillable = [
        'ujian_hp_id', 'pendaftaran_siswa_id', 'kelas_id', 'tanggal', 'foto', 'bacaan', 'jawaban', 'nilai',
        'dikoreksi_oleh', 'dikoreksi_at', 'dikirim_at',
    ];

    protected $casts = [
        'tanggal'      => 'date',
        'foto'         => 'array',
        'bacaan'       => 'array',
        'jawaban'      => 'array',
        'nilai'        => 'array',
        'dikoreksi_at' => 'datetime',
        'dikirim_at'   => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleted(fn (KoreksiScan $s) => Storage::disk(self::DISK)->delete($s->foto ?? []));
    }

    public function ujianHp(): BelongsTo
    {
        return $this->belongsTo(UjianHp::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(PendaftaranSiswa::class, 'pendaftaran_siswa_id');
    }

    /** Yang nilainya belum dikirim ke admin */
    public function scopeBelumDikirim(Builder $q): Builder
    {
        return $q->whereNull('dikirim_at');
    }

    /** Lembar untuk satu soal, dari semua versinya (soal yang diubah admin menjadi versi baru, lihat UjianHp::dariSoal) */
    public function scopeUntukSoal(Builder $q, iterable $soalIds): Builder
    {
        return $q->whereHas('ujianHp', fn ($u) => $u->whereIn('soal_ujian_id', $soalIds));
    }

    /* ---------------- Foto ---------------- */

    /** Folder foto semua lembar satu sesi */
    public static function folderFoto(?Sesi $sesi): string
    {
        return 'koreksi-scan/' . ($sesi?->folder ?: 'utama');
    }

    public function tambahFoto(UploadedFile $file): void
    {
        $folder = self::folderFoto(SesiAplikasi::aktif()) . '/' . $this->ujian_hp_id;
        $this->update(['foto' => [...$this->foto ?? [], $file->store($folder, self::DISK)]]);
    }

    public function hapusFoto(string $nama): void
    {
        $file = $this->cariFoto($nama);
        $this->update([
            'foto'   => array_values(array_diff($this->foto ?? [], [$file])),
            'bacaan' => $this->bacaan ? array_diff_key($this->bacaan, [$nama => 1]) : null,
        ]);
        Storage::disk(self::DISK)->delete($file);
    }

    /** Letak file foto dari namanya, atau null kalau bukan foto lembar ini */
    public function cariFoto(string $nama): ?string
    {
        return collect($this->foto)->first(fn (string $f) => basename($f) === $nama);
    }

    /** Foto untuk layar: [{nama, url}] */
    public function daftarFoto(): array
    {
        return array_map(fn (string $f) => [
            'nama' => basename($f),
            'url'  => route('asatid.penilaian.ujian.scan.foto.lihat', [$this->id, basename($f)]),
        ], $this->foto ?? []);
    }

    /* ---------------- Hasil baca sistem (perintah scan:baca, lihat PembacaLembar) ---------------- */

    /** Lembar yang masih punya foto belum dibaca sistem. Yang semua soalnya sudah dinilai ustadz tidak perlu dibaca lagi. */
    public function scopePerluDibaca(Builder $q): Builder
    {
        return $q->belumDikirim()->whereNull('dikoreksi_at')->whereRaw('JSON_LENGTH(foto) > COALESCE(JSON_LENGTH(bacaan), 0)');
    }

    /** Halaman koreksinya sedang dibuka ustadz: fotonya dibaca lebih dulu daripada lembar lain */
    public function dahulukan(): void
    {
        Cache::put('koreksi-scan-dibuka', $this->id, 60);
    }

    /** Foto berikutnya yang perlu dibaca: [lembarnya, letak filenya], null = tidak ada. Dipanggil terus oleh alat baca, jadi sekaligus tanda alatnya menyala. */
    public static function tugasBaca(?string $koneksi = null): ?array
    {
        $s = self::on($koneksi)->perluDibaca()->orderByRaw('id = ? desc', [(int) Cache::get('koreksi-scan-dibuka')])->oldest('id')->first();
        PembacaLembar::tandaiMenyala($s ? 300 : 30);

        return $s ? [$s, $s->belumDibaca()[0]] : null;
    }

    /** Letak file foto yang belum dibaca sistem */
    public function belumDibaca(): array
    {
        return array_values(array_filter($this->foto ?? [], fn (string $f) => ! isset($this->bacaan[basename($f)])));
    }

    /** Barisnya diambil lagi, karena selama dibaca fotonya bisa saja sudah dihapus */
    public function simpanBacaan(string $file, string $teks): void
    {
        $this->getConnection()->transaction(function () use ($file, $teks) {
            $s = self::on($this->getConnectionName())->lockForUpdate()->find($this->id);
            if ($s && in_array($file, $s->foto ?? [], true)) {
                $s->timestamps = false; // bukan perubahan dari ustadz
                $s->update(['bacaan' => [basename($file) => $teks] + ($s->bacaan ?? [])]);
            }
        });
    }

    /** Jawaban menurut hasil baca sistem, urut nomor soal. "" = tidak ada tulisan atau tidak terbaca. */
    public function terbaca(): array
    {
        return PembacaLembar::pisah(
            array_map(fn (string $f) => $this->bacaan[basename($f)] ?? '', $this->foto ?? []),
            array_column($this->ujianHp->soalKunci(), 'pertanyaan'),
        );
    }

    /* ---------------- Nilai ---------------- */

    /** Simpan jawaban & nilai dari ustadz, keduanya urut nomor soal. Nilai null = soal itu belum dinilai. */
    public function simpanKoreksi(array $jawaban, array $nilai, int $ustadzId): void
    {
        $this->update([
            'jawaban'        => $jawaban,
            'nilai'          => $nilai,
            'dikoreksi_oleh' => $ustadzId,
            'dikoreksi_at'   => $nilai && ! in_array(null, $nilai, true) ? now() : null,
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

    /** Kirim ke admin: masuk ke Nilai Ujian (sumber "scan"). Nilai lama untuk ujian yang sama diganti. */
    public function kirimNilai(int $ustadzId): void
    {
        $ujian = $this->ujianHp;
        NilaiUjian::updateOrCreate(['pendaftaran_siswa_id' => $this->pendaftaran_siswa_id] + $ujian->kunciNilai(), [
            'kitab_ids'    => $ujian->kitab_ids,
            'kelas_id'     => $this->kelas_id,
            'nama_ujian'   => $ujian->nama_ujian,
            'fan'          => $ujian->fan,
            'kitab'        => $ujian->kitab,
            'nilai_maks'   => $ujian->nilaiMaks(),
            'nilai'        => $ujian->jadiNilai($this->poin()),
            'tanggal'      => $this->tanggal->toDateString(),
            'dinilai_oleh' => $ustadzId,
            'sumber'       => NilaiUjian::SCAN,
        ]);
        $this->update(['dikirim_at' => now()]);
    }
}
