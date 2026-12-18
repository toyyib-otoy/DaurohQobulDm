<?php

namespace App\Support;

use App\Models\Pengaturan;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Membuat file Excel (.xlsx) berisi tabel, memakai paket phpoffice/phpspreadsheet.
 * Dipakai tombol Excel di Export Data Santri (AdminSantriController@export).
 *
 * $kolom = [['judul' => 'Nama', 'lebar' => 20, 'tengah' => false, 'arab' => false], ...]
 *          lebar = perbandingan lebar kolom (sama dengan dokumen Print/PDF)
 * $grup  = [['judul' => 'Kelas 1' atau null, 'keterangan' => '12 santri', 'baris' => [[isi kolom 1, isi kolom 2, ...], ...]], ...]
 * $pisah = true: setiap kelompok di lembar (sheet) sendiri, nama lembarnya = judul kelompok
 */
class EksporExcel
{
    private const HIJAU = '0B332C'; // warna judul kolom, sama dengan dokumen Print/PDF
    private const GARIS = '94A3B8'; // warna garis tabel

    /** Kirim file Excel ke browser (langsung terunduh) */
    public static function kirim(string $namaFile, string $judul, string $keterangan, array $kolom, array $grup, bool $pisah = false, bool $mendatar = false)
    {
        $kolom = array_values($kolom);
        $pesantren = Pengaturan::profilPesantren()['nama'];

        $buku = new Spreadsheet();
        $buku->getProperties()->setTitle($judul)->setCreator($pesantren);
        $buku->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

        // Semua kelompok di satu lembar, atau satu lembar per kelompok
        $daftarLembar = $pisah && count($grup) > 1 ? array_map(fn ($g) => [$g], $grup) : [$grup];

        foreach ($daftarLembar as $i => $isi) {
            $sheet = $i === 0 ? $buku->getActiveSheet() : $buku->createSheet();
            $sheet->setTitle(self::namaLembar(count($daftarLembar) > 1 ? (string) $isi[0]['judul'] : $judul));
            self::isiLembar($sheet, $pesantren, $judul, $keterangan, $kolom, $isi, $mendatar);
        }
        $buku->setActiveSheetIndex(0);

        return response()->streamDownload(
            fn () => (new Xlsx($buku))->save('php://output'),
            Str::slug($namaFile) . '-' . now('Asia/Jakarta')->format('Y-m-d') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /** Isi satu lembar: kop 3 baris, lalu per kelompok: judul kelompok, judul kolom, data */
    private static function isiLembar(Worksheet $sheet, string $pesantren, string $judul, string $keterangan, array $kolom, array $grup, bool $mendatar): void
    {
        $akhir = Coordinate::stringFromColumnIndex(count($kolom)); // huruf kolom terakhir, mis. "H"
        $dicetak = __('Dicetak') . ' ' . now('Asia/Jakarta')->translatedFormat('d F Y, H:i') . ' WIB';

        // ----- Kop: nama pesantren, judul, keterangan (selebar tabel) -----
        $kop = [
            [$pesantren, ['bold' => true, 'size' => 14, 'color' => ['rgb' => self::HIJAU]]],
            [$judul, ['bold' => true, 'size' => 12]],
            [$keterangan . ' · ' . $dicetak, ['size' => 9, 'color' => ['rgb' => '475569']]],
        ];
        foreach ($kop as $i => [$teks, $huruf]) {
            $baris = $i + 1;
            $sheet->mergeCells("A{$baris}:{$akhir}{$baris}");
            $sheet->setCellValueExplicit("A{$baris}", (string) $teks, DataType::TYPE_STRING);
            $sheet->getStyle("A{$baris}")->applyFromArray(['font' => $huruf]);
        }

        $baris = 5;         // baris 4 dibiarkan kosong
        $barisJudul = null; // baris judul kolom kelompok terakhir

        if (! $grup) {
            $sheet->setCellValueExplicit("A{$baris}", __('Tidak ada santri yang cocok dengan pilihan ini.'), DataType::TYPE_STRING);
        }

        foreach ($grup as $g) {
            // Judul kelompok, mis. "Kelas 1 (12 santri)"
            if (! empty($g['judul'])) {
                $sheet->mergeCells("A{$baris}:{$akhir}{$baris}");
                $teks = $g['judul'] . (empty($g['keterangan']) ? '' : ' (' . $g['keterangan'] . ')');
                $sheet->setCellValueExplicit("A{$baris}", $teks, DataType::TYPE_STRING);
                $sheet->getStyle("A{$baris}:{$akhir}{$baris}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => self::HIJAU]],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7F1EE']],
                ]);
                $baris++;
            }

            // Judul kolom: tebal, putih di atas hijau tua
            $barisJudul = $baris;
            foreach ($kolom as $i => $k) {
                $sheet->setCellValueExplicit([$i + 1, $baris], (string) $k['judul'], DataType::TYPE_STRING);
            }
            $sheet->getStyle("A{$baris}:{$akhir}{$baris}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::HIJAU]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::HIJAU]]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);

            // Data: satu baris per santri
            foreach ($g['baris'] as $isi) {
                $baris++;
                foreach (array_values($isi) as $i => $nilai) {
                    self::tulis($sheet, $i + 1, $baris, $nilai);
                }
            }
            if ($baris > $barisJudul) {
                $sheet->getStyle('A' . ($barisJudul + 1) . ":{$akhir}{$baris}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GARIS]]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
                ]);
            }

            // Perataan: rata tengah (No, kasur, paspor) atau kanan-ke-kiri (nama Arab)
            foreach ($kolom as $i => $k) {
                $huruf = Coordinate::stringFromColumnIndex($i + 1);
                if ($k['tengah'] ?? false) {
                    $sheet->getStyle("{$huruf}{$barisJudul}:{$huruf}{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                } elseif (($k['arab'] ?? false) && $baris > $barisJudul) {
                    $sheet->getStyle($huruf . ($barisJudul + 1) . ":{$huruf}{$baris}")->applyFromArray([
                        'font' => ['size' => 12],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'readOrder' => Alignment::READORDER_RTL],
                    ]);
                }
            }

            $baris += 2; // satu baris kosong sebelum kelompok berikutnya
        }

        // Lebar kolom (lebar 20 = kira-kira 24 huruf)
        foreach ($kolom as $i => $k) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth(max(6, round($k['lebar'] * 1.2)));
        }

        // Siap print: kertas A4, muat selebar kertas, nomor halaman di bawah
        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation($mendatar ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.4)->setBottom(0.5)->setLeft(0.3)->setRight(0.3);
        $sheet->getHeaderFooter()->setOddFooter('&C&P / &N');

        // Lembar berisi satu kelompok: judul kolom tetap terlihat saat digulir,
        // diulang di setiap halaman print, dan bisa disaring/diurutkan (tombol panah di judul kolom)
        if (count($grup) === 1 && $barisJudul) {
            $terakhir = $barisJudul + count($grup[0]['baris']);
            $sheet->freezePane('A' . ($barisJudul + 1));
            $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($barisJudul, $barisJudul);
            $sheet->setAutoFilter("A{$barisJudul}:{$akhir}{$terakhir}");
        }
    }

    /**
     * Tulis satu sel. Angka pendek tanpa 0 di depan (No, nomor kasur, nomor paspor) disimpan sebagai angka.
     * Selain itu sebagai teks: angka 0 di depan nomor HP tidak hilang, dan isian berawalan "=" tidak dianggap rumus.
     */
    private static function tulis(Worksheet $sheet, int $kolom, int $baris, mixed $nilai): void
    {
        if ($nilai === null || $nilai === '') {
            return; // sel dibiarkan kosong
        }

        if (is_int($nilai) || (is_string($nilai) && preg_match('/^[1-9]\d{0,5}$/', $nilai))) {
            $sheet->setCellValueExplicit([$kolom, $baris], (int) $nilai, DataType::TYPE_NUMERIC);
        } else {
            $sheet->setCellValueExplicit([$kolom, $baris], (string) $nilai, DataType::TYPE_STRING);
        }
    }

    /** Nama lembar Excel: tanpa tanda \ / ? * : [ ] dan maksimal 31 huruf (nama kembar diberi angka oleh PhpSpreadsheet) */
    private static function namaLembar(string $nama): string
    {
        $nama = preg_replace('/[\\\\\/?*:\[\]]+/u', ' ', $nama);
        $nama = trim((string) preg_replace('/\s+/u', ' ', (string) $nama), " '");

        return rtrim(mb_substr($nama !== '' ? $nama : 'Data', 0, 31), " '");
    }
}
