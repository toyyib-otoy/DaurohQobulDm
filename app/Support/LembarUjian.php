<?php

namespace App\Support;

use App\Models\SoalUjian;
use DOMDocument;
use DOMNode;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Lembar soal ujian di kertas: kop Darul Musthofa, lalu tiap pertanyaan dengan satu baris titik untuk jawaban.
 * Bentuknya mengikuti contoh lembar ujian dari admin (kertas F4, 210 x 330 mm). Kunci jawaban tidak ikut.
 * Dipakai tombol "Print / Word" di Penilaian > Kelas & Pelajaran > Ujian > Soal Ujian (Admin\UjianController@eksporSoal).
 * - Print: resources/views/admin/export/lembar-ujian.blade.php
 * - Word : resources/word/lembar-ujian.docx. File ini boleh dibuka dan dirapikan di Word (mis. mengganti kop),
 *          asalkan tanda [[PELAJARAN]] [[TAHUN]] [[NO]] [[SOAL]] tetap ada. Tanda itu diisi di sini.
 */
class LembarUjian
{
    /** Warna bawaan tabel soal: [pertama = baris judul, kedua = kotak nomor & soal]. Dipilih admin di jendela Print / Word. */
    public const WARNA = ['#8eaadb', '#d9e2f3'];

    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /** Tulisan Arab: huruf, harakat, angka, dan tanda bacanya */
    private const ARAB = '\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}';

    /** Potongan Latin di dalam tulisan Arab, mis. "present tense 2" */
    private const LATIN = '\p{Latin}(?:[^' . self::ARAB . ']*[\p{Latin}0-9])?';

    /**
     * Isi lembar: judul kop + pertanyaan. Dipakai Print dan Word.
     * Nama pelajaran / tahun yang dikosongkan menjadi titik-titik, supaya bisa ditulis tangan.
     * $warna = [pertama, kedua], mis. ['#a8d08d', '#e2efd9']; yang kosong memakai warna bawaan.
     */
    public static function data(SoalUjian $soal, ?string $pelajaran, ?string $tahun, array $warna = []): array
    {
        $pelajaran = self::bersih($pelajaran);
        $tahun = self::bersih($tahun);

        return [
            'namaFile'  => trim(preg_replace('/[\/\\\\:*?"<>|%\s]+/u', ' ', "Soal Ujian {$tahun} - " . ($pelajaran ?: $soal->kitab))),
            'pelajaran' => self::angkaArab($pelajaran) ?: '. . . . . . . . . . . .',
            'tahun'     => str_replace('/', "\u{200F}/", self::angkaArab($tahun)) ?: '. . . . .', // 200F: 1448/1449 dibaca dari kanan
            'butir'     => collect($soal->butir)->values()->map(fn ($b, $i) => [
                'no'    => self::angkaArab($i + 1) . '.',
                'baris' => self::baris($b['pertanyaan'] ?? ''),
            ])->all(),
            'warna'     => array_map(fn ($pilihan, $bawaan) => self::warna($pilihan ?: $bawaan), $warna, self::WARNA),
        ];
    }

    /** Warna kotak + warna tulisan di atasnya: hitam, atau putih kalau warnanya gelap (supaya tetap terbaca) */
    private static function warna(string $kode): array
    {
        [$r, $g, $b] = array_map(fn ($h) => (hexdec($h) / 255) ** 2.2, str_split(substr($kode, 1), 2));

        return ['kotak' => $kode, 'tulisan' => 0.2126 * $r + 0.7152 * $g + 0.0722 * $b < 0.18 ? '#ffffff' : '#000000'];
    }

    /** Buang spasi tepi, tab, dan karakter kendali (file Word rusak kalau ada karakter kendali) */
    private static function bersih(?string $teks): string
    {
        return trim(preg_replace('/\p{Cc}/u', ' ', (string) $teks));
    }

    /** Angka di tulisan Arab: 1448 -> ١٤٤٨. Angka di potongan Latin dibiarkan. */
    private static function angkaArab(string $teks): string
    {
        return preg_replace_callback('/' . self::LATIN . '(*SKIP)(*F)|[0-9]/u', fn ($m) => mb_substr('٠١٢٣٤٥٦٧٨٩', (int) $m[0], 1), $teks);
    }

    /** Pertanyaan per baris: [{teks, arab}]. Arah baris mengikuti huruf pertamanya; baris kosong dilewati. */
    private static function baris(string $pertanyaan): array
    {
        $hasil = [];
        foreach (preg_split('/\R/u', $pertanyaan) as $teks) {
            $teks = self::bersih($teks);
            if ($teks !== '') {
                $arab = ! preg_match('/\p{L}/u', $teks, $huruf) || preg_match('/[' . self::ARAB . ']/u', $huruf[0]);
                $hasil[] = ['teks' => $arab ? self::angkaArab($teks) : $teks, 'arab' => $arab];
            }
        }

        return $hasil ?: [['teks' => '', 'arab' => true]]; // sel tabel Word wajib punya satu baris
    }

    /** Isi file Word (.docx) dari template */
    public static function word(array $data): string
    {
        $file = tempnam(sys_get_temp_dir(), 'ujian');
        try {
            copy(resource_path('word/lembar-ujian.docx'), $file);
            $zip = new ZipArchive;
            $zip->open($file);
            $dok = new DOMDocument;
            $dok->loadXML($zip->getFromName('word/document.xml'));
            self::isiTemplate($dok, $data);
            $zip->addFromString('word/document.xml', $dok->saveXML());
            $zip->close();

            return file_get_contents($file);
        } finally {
            unlink($file);
        }
    }

    private static function isiTemplate(DOMDocument $dok, array $data): void
    {
        $cari = new DOMXPath($dok);
        $cari->registerNamespace('w', self::W);
        self::isiTanda($cari, 'PELAJARAN', $data['pelajaran'], $dok);
        self::isiTanda($cari, 'TAHUN', $data['tahun'], $dok);

        // Pola satu soal = baris [[SOAL]] + baris titik di bawahnya; digandakan sebanyak soal, lalu polanya dibuang
        $pola = $cari->query("//w:tr[.//w:t[contains(., '[[SOAL]]')]]")->item(0) ?? self::tandaHilang('SOAL');
        $titik = $cari->query('following-sibling::w:tr[1]', $pola)->item(0);
        self::warnaiTabel($cari, $pola->parentNode, $data['warna']);
        foreach ($data['butir'] as $b) {
            $baru = $pola->parentNode->insertBefore($pola->cloneNode(true), $pola);
            $pola->parentNode->insertBefore($titik->cloneNode(true), $pola);
            self::isiTanda($cari, 'NO', $b['no'], $baru);

            $contoh = $cari->query(".//w:p[.//w:t[contains(., '[[SOAL]]')]]", $baru)->item(0);
            foreach ($b['baris'] as $baris) {
                $p = $contoh->parentNode->insertBefore($contoh->cloneNode(true), $contoh);
                if (! $baris['arab']) {
                    self::buang($cari, 'w:pPr/w:bidi', $p); // baris Latin mulai dari kiri
                }
                self::isiTanda($cari, 'SOAL', $baris['teks'], $p, $baris['arab']);
            }
            $contoh->parentNode->removeChild($contoh);
        }
        $pola->parentNode->removeChild($titik);
        $pola->parentNode->removeChild($pola);
    }

    /** Ganti [[TANDA]] dengan isinya. Tulisan Arab dan Latin dipisah, karena Word butuh itu supaya arah & hurufnya benar. */
    private static function isiTanda(DOMXPath $cari, string $tanda, string $isi, DOMNode $di, bool $arab = true): void
    {
        $t = $cari->query(".//w:t[contains(., '[[{$tanda}]]')]", $di)->item(0) ?? self::tandaHilang($tanda);
        $run = $t->parentNode;
        // potongan yang hurufnya berbeda dari arah barisnya
        $beda = $arab ? self::LATIN : '[' . self::ARAB . '](?:[^\p{Latin}]*[' . self::ARAB . '])?';
        $potongan = preg_split("/({$beda})/u", str_replace("[[{$tanda}]]", $isi, $t->textContent), -1, PREG_SPLIT_DELIM_CAPTURE);

        foreach ($potongan as $i => $teks) {
            if ($teks === '') {
                continue;
            }
            $baru = $run->parentNode->insertBefore($run->cloneNode(true), $run);
            if ($arab === ($i % 2 === 1)) { // nomor ganjil = hasil tangkapan $beda
                self::buang($cari, 'w:rPr/w:rtl', $baru);
            }
            $isiBaru = $cari->query('w:t', $baru)->item(0);
            $isiBaru->textContent = $teks; // tanda < > & diamankan DOM
            $isiBaru->setAttribute('xml:space', 'preserve');
        }
        $run->parentNode->removeChild($run);
    }

    /** Kotak yang berwarna di tabel soal: baris judul memakai warna pertama, sisanya warna kedua */
    private static function warnaiTabel(DOMXPath $cari, DOMNode $tabel, array $warna): void
    {
        foreach ($cari->query(".//w:tc/w:tcPr/w:shd[@w:fill != 'auto']", $tabel) as $shd) {
            $w = $warna[$cari->query('ancestor::w:tr[1]/w:trPr/w:tblHeader', $shd)->length ? 0 : 1];
            $shd->setAttributeNS(self::W, 'w:fill', substr($w['kotak'], 1));
            foreach (['themeFill', 'themeFillTint', 'themeFillShade'] as $tema) {
                $shd->removeAttributeNS(self::W, $tema); // kalau tertinggal, Word tetap memakai biru dari temanya
            }
            if ($w['tulisan'] === '#ffffff') {
                foreach ($cari->query('ancestor::w:tc[1]//w:rPr', $shd) as $huruf) {
                    self::buang($cari, 'w:color', $huruf);
                    $putih = $huruf->insertBefore($huruf->ownerDocument->createElementNS(self::W, 'w:color'), $cari->query('w:sz', $huruf)->item(0));
                    $putih->setAttributeNS(self::W, 'w:val', 'FFFFFF');
                }
            }
        }
    }

    private static function buang(DOMXPath $cari, string $jalur, DOMNode $di): void
    {
        foreach (iterator_to_array($cari->query($jalur, $di)) as $n) {
            $n->parentNode->removeChild($n);
        }
    }

    private static function tandaHilang(string $tanda): never
    {
        throw new RuntimeException("Tanda [[{$tanda}]] tidak ada di resources/word/lembar-ujian.docx.");
    }
}
