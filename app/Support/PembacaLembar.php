<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Koreksi dengan Scan: foto lembar jawaban -> teks -> jawaban per soal.
 *
 * baca() memakai Nuqta-Arabic-OCR, program pembaca tulisan tangan Arab yang gratis dan jalan di komputer sendiri (llama-server).
 * Tidak ada biaya, dan fotonya tidak dikirim ke layanan lain. Dinyalakan lewat baca-scan.bat, yang juga menjalankan perintah scan:baca.
 *
 * website(): server website terlalu kecil untuk membaca foto, jadi laptop yang mengambil fotonya, membacanya, lalu mengirim balik tulisannya.
 *
 * pisah(): alat baca mengembalikan satu halaman sebagai satu baris panjang (judul, pertanyaan tercetak, jawaban santri, semuanya berurutan).
 * Jadi letak tiap pertanyaan dicari dulu. Tulisan di antara satu pertanyaan dan pertanyaan berikutnya = jawabannya.
 * Tulisan yang terbaca boleh salah beberapa huruf. Pertanyaan yang tidak ketemu dibiarkan kosong, dan jawaban soal sebelumnya
 * juga dikosongkan kalau batasnya tidak jelas: lebih baik kosong daripada jawaban soal lain.
 *
 * Contoh: PembacaLembar::pisah(['١ ما هو النحو؟ علم ٢ ما أقسام الكلمة؟ ثلاثة'], ['ما هو النحو؟', 'ما أقسام الكلمة؟']) -> ['علم', 'ثلاثة']
 */
class PembacaLembar
{
    /** Alamat alat baca di komputer ini, sama dengan yang ada di baca-scan.bat */
    private const ALAMAT = 'http://127.0.0.1:8090';

    /** Kalimat perintah dari pembuat alatnya, jangan diterjemahkan */
    private const PERINTAH = 'Transcribe the Arabic text in this image without any diacritics.';

    /** Garis titik-titik untuk menulis jawaban. Dilarang ditulis alatnya, karena bisa membuatnya mengulang titik terus. */
    private const TITIK = ['.', ' .', '..', ' ..', '...', ' ...', '....', '.....', '......', '........', '................', '…', ' …'];

    private const MENYALA = 'pembaca-lembar-menyala';

    /** Bagian huruf pertanyaan yang boleh salah terbaca */
    private const SALAH = 0.34;

    /** Alat bacanya sedang jalan? (ditandai terus oleh perintah scan:baca) */
    public static function menyala(): bool
    {
        return Cache::has(self::MENYALA);
    }

    public static function tandaiMenyala(int $detik): void
    {
        Cache::put(self::MENYALA, true, $detik);
    }

    /** Alat bacanya sudah selesai dibuka dan siap dipakai? */
    public static function siap(): bool
    {
        try {
            return Http::timeout(3)->get(self::ALAMAT . '/health')->ok();
        } catch (Throwable) {
            return false;
        }
    }

    /** Baca satu foto (isi file JPG / PNG / WebP). Bisa hampir satu menit, jadi hanya dipanggil dari perintah scan:baca. */
    public static function baca(string $foto): string
    {
        if ($foto === '') {
            return '';
        }
        $jenis = getimagesizefromstring($foto)['mime'] ?? 'image/jpeg';
        $teks = (string) Http::timeout(280)->post(self::ALAMAT . '/v1/chat/completions', [
            'temperature' => 0,
            'top_k'       => 1,
            'max_tokens'  => 2048,
            'logit_bias'  => array_map(fn ($t) => [$t, false], self::TITIK),
            'messages'    => [['role' => 'user', 'content' => [
                ['type' => 'image_url', 'image_url' => ['url' => "data:{$jenis};base64," . base64_encode($foto)]],
                ['type' => 'text', 'text' => self::PERINTAH],
            ]]],
        ])->throw()->json('choices.0.message.content');

        return trim(preg_replace('/^\s*<think>.*?<\/think>/su', '', $teks) ?? $teks);
    }

    /**
     * Dipanggil di laptop: kirim hasil baca foto sebelumnya ke website ([lembar, file, teks], boleh kosong), sekaligus mengambil
     * foto berikutnya: [lembar, file, isi (base64)], kosong = tidak ada yang perlu dibaca. Yang menjawab: PembacaScanController.
     */
    public static function website(array $hasil = []): array
    {
        try {
            $jawab = Http::withToken((string) config('services.pembaca.kunci'))->acceptJson()->timeout(60)
                ->post(config('services.pembaca.website') . '/pembaca-scan', $hasil);
        } catch (ConnectionException) {
            throw new RuntimeException('Website belum bisa dihubungi. Periksa internet laptop ini. Nanti dicoba lagi sendiri.');
        }
        if (in_array($jawab->status(), [403, 404, 405], true)) {
            throw new RuntimeException('Website belum mengenali laptop ini. Jalankan deploy.bat dulu. Nanti dicoba lagi sendiri.');
        }
        if (! $jawab->ok() || ! is_array($jawab->json())) {
            throw new RuntimeException("Website sedang tidak bisa menjawab (kode {$jawab->status()}). Nanti dicoba lagi sendiri.");
        }

        return $jawab->json();
    }

    /**
     * @param  string[]  $halaman     teks tiap foto, urut difoto
     * @param  string[]  $pertanyaan  urut nomor soal
     * @return string[]               jawaban urut nomor soal, '' = tidak ada tulisan atau tidak ketemu
     */
    public static function pisah(array $halaman, array $pertanyaan): array
    {
        $hasil = array_fill(0, count($pertanyaan), '');
        $mutu = array_fill(0, count($pertanyaan), 0);
        foreach ($halaman as $teks) {
            foreach (self::satuHalaman($teks, $pertanyaan) as $i => [$jawaban, $nilai]) {
                // Soal yang sama ada di dua foto (difoto ulang): dipakai yang pertanyaannya terbaca lebih jelas
                if ($jawaban !== '' && $nilai > $mutu[$i]) {
                    [$hasil[$i], $mutu[$i]] = [$jawaban, $nilai];
                }
            }
        }

        return $hasil;
    }

    /** [nomor soal => [jawaban, seberapa jelas pertanyaannya terbaca 0..1]] */
    private static function satuHalaman(string $teks, array $pertanyaan): array
    {
        // Garis titik kadang terbaca sebagai titik-titik, garis panjang, atau "-" yang menempel di ujung kata
        $teks = trim(preg_replace(['/\x{0640}+/u', '/(?:[.․…·•_]\s*){3,}/u', '/(?<=\p{L})-+(?=\s|$)/u', '/\s+/u'], ['', ' ', '', ' '], $teks) ?? '');
        $aksara = mb_str_split($teks);
        $huruf = $letak = []; // huruf yang sudah dirapikan & letaknya di teks asli
        foreach ($aksara as $n => $a) {
            foreach (self::huruf($a) as $h) {
                $huruf[] = $h;
                $letak[] = $n;
            }
        }

        $temu = self::urutkan(array_map(fn ($p) => self::cari(self::huruf($p), $huruf), $pertanyaan));
        $hasil = [];
        $nomor = array_keys($temu);
        foreach ($nomor as $n => $i) {
            $berikut = $nomor[$n + 1] ?? null;
            $awal = $letak[$temu[$i]['akhir']] + 1;
            $akhir = $berikut === null ? count($aksara) : $letak[$temu[$berikut]['awal']];
            $isi = implode('', array_slice($aksara, $awal, $akhir - $awal));
            if (preg_match('/[?؟]\s*$/u', $pertanyaan[$i])) {
                $isi = preg_replace('/^[^?؟]{0,8}[?؟]/u', '', $isi) ?? $isi; // ujung pertanyaan yang salah terbaca
            }
            if ($berikut !== null) {
                $isi = self::sebelumNomor($isi, $berikut + 1, true) ?? $isi;
            }
            if ($i + 1 < count($pertanyaan) && $berikut !== $i + 1) {
                // Pertanyaan sesudahnya tidak ketemu: potong di nomornya. Kalau nomornya juga tidak ada, batasnya tidak jelas.
                $potong = self::sebelumNomor($isi, $i + 2, false);
                if ($potong !== null && preg_match('/(?<!\p{Nd})\p{Nd}{1,2}\s*[-.):]/u', $potong)) {
                    $potong = ''; // jawabannya sendiri bernomor (1- ... 2- ...), jadi nomor tadi belum tentu nomor soal
                }
                $isi = $potong ?? ($berikut === null ? $isi : '');
            }
            $hasil[$i] = [self::bersih($isi), $temu[$i]['nilai']];
        }

        return $hasil;
    }

    /** Huruf & angka-nya saja, sudah dirapikan (harakat, hamzah, ta marbuthah) supaya beda ejaan tidak dihitung salah */
    private static function huruf(string $teks): array
    {
        return mb_str_split(preg_replace('/[^\p{L}]+/u', '', TeksCari::rapikan($teks)) ?? '');
    }

    /**
     * Tempat-tempat di $teks yang mirip $cari (boleh ada huruf salah, kurang, atau lebih), yang paling mirip dulu.
     * Cara menghitung: jarak edit, tetapi boleh mulai dan berhenti di mana saja di dalam teks.
     */
    private static function cari(array $cari, array $teks): array
    {
        $m = count($cari);
        if (! $m || ! $teks) {
            return [];
        }
        $jarak = range(0, $m);
        $mulai = array_fill(0, $m + 1, 0);
        $calon = [];
        foreach ($teks as $j => $h) {
            $serong = 0;      // jarak[k-1] di huruf sebelumnya
            $serongMulai = $j;
            $mulai[0] = $j + 1;
            for ($k = 1; $k <= $m; $k++) {
                $ganti = $serong + ($cari[$k - 1] === $h ? 0 : 1);
                $gantiMulai = $serongMulai;
                [$serong, $serongMulai] = [$jarak[$k], $mulai[$k]];
                if ($jarak[$k] + 1 < $ganti) {           // huruf lebih di teks
                    $ganti = $jarak[$k] + 1;
                    $gantiMulai = $mulai[$k];
                }
                if ($jarak[$k - 1] + 1 < $ganti) {       // huruf hilang di teks
                    $ganti = $jarak[$k - 1] + 1;
                    $gantiMulai = $mulai[$k - 1];
                }
                [$jarak[$k], $mulai[$k]] = [$ganti, $gantiMulai];
            }
            if ($jarak[$m] <= $m * self::SALAH) {
                $calon[] = ['awal' => $mulai[$m], 'akhir' => $j, 'nilai' => 1 - $jarak[$m] / $m];
            }
        }
        usort($calon, fn ($a, $b) => [$b['nilai'], $a['akhir']] <=> [$a['nilai'], $b['akhir']]);

        // Dari tempat yang saling menumpuk cukup satu, paling banyak 4 tempat
        $pilih = [];
        foreach ($calon as $c) {
            if (count($pilih) < 4 && ! array_filter($pilih, fn ($p) => $c['awal'] <= $p['akhir'] && $p['awal'] <= $c['akhir'])) {
                $pilih[] = $c;
            }
        }

        return $pilih;
    }

    /** Pilih satu tempat untuk tiap pertanyaan supaya urutannya sesuai nomor dan jumlah kemiripannya paling tinggi. [nomor => tempat] */
    private static function urutkan(array $calon): array
    {
        $jalan = [];
        foreach ($calon as $i => $tempat) {
            foreach ($tempat as $t) {
                $lama = ['nilai' => 0, 'isi' => []];
                foreach ($jalan as $j) {
                    if ($j['nomor'] < $i && $j['akhir'] < $t['awal'] && $j['nilai'] > $lama['nilai']) {
                        $lama = $j;
                    }
                }
                $jalan[] = ['nomor' => $i, 'akhir' => $t['akhir'], 'nilai' => $lama['nilai'] + $t['nilai'], 'isi' => $lama['isi'] + [$i => $t]];
            }
        }
        usort($jalan, fn ($a, $b) => $b['nilai'] <=> $a['nilai']);

        return $jalan[0]['isi'] ?? [];
    }

    /** Tulisan sebelum nomor soal tercetak, null kalau nomornya tidak ada. $diAkhir = nomornya harus tepat di ujung. */
    private static function sebelumNomor(string $teks, int $nomor, bool $diAkhir): ?string
    {
        $angka = strtr((string) $nomor, ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩']);
        $pola = '/(?<!\p{Nd})(?:' . $nomor . '|' . $angka . ')(?!\p{Nd})' . ($diAkhir ? '[^\p{L}\p{Nd}]*$' : '') . '/u';

        return preg_match($pola, $teks, $m, PREG_OFFSET_CAPTURE) ? substr($teks, 0, $m[0][1]) : null;
    }

    /** Buang tanda baca di ujung-ujungnya. Yang tersisa tanpa huruf & angka = kosong. */
    private static function bersih(string $teks): string
    {
        $teks = preg_replace(['/^[^\p{L}\p{Nd}(«"]+/u', '/[^\p{L}\p{M}\p{Nd})»".!؟]+$/u'], '', $teks) ?? '';

        return preg_match('/[\p{L}\p{Nd}]/u', $teks) ? trim($teks) : '';
    }
}
