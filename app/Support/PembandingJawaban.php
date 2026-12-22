<?php

namespace App\Support;

/**
 * Pembanding jawaban siswa dengan kunci jawaban (bahasa Arab) TANPA AI, dipakai di Asatid > Penilaian > Tugas Mengoreksi Soal.
 * Sistem mencocokkan KATA, tidak mengerti arti. Jadi usulan nilai hanya diberikan kalau yakin;
 * selain itu nilai = null ("cek dulu") dan bedanya ditunjukkan. Yang memutuskan nilai selalu ustadz.
 *
 * Soal yang tidak dijawab langsung diusulkan 0. Selain itu diperiksa berurutan:
 * 1. ingatan : isinya sama dengan jawaban siswa lain yang sudah dinilai ustadz -> nilai yang sama
 * 2. tulisan : sama dengan kunci setelah dirapikan (harakat, hamzah, spasi)    -> nilai penuh
 * 3. ya/tidak: pertanyaan "هل ..." dijawab ya / tidak saja                      -> penuh atau 0
 * 4. kata    : semua kata penting ada -> penuh ; hanya kurang lengkap -> sebagian ; satu angka yang berbeda -> 0
 * 5. cek     : ada kata diganti, ditambah, tertukar, atau dibalik maksudnya     -> tanpa usulan
 *
 * Cara menulis kunci: "/" = sama-sama benar (واجب / فرض عين), kurung = boleh tidak ditulis siswa (خديجة (بنت خويلد)).
 *
 * Contoh: PembandingJawaban::banding('كم عدد الأنبياء؟', 'خمسة وعشرون', '٢٥', 10)
 *         -> ['nilai' => 10, 'cara' => 'kata', 'alasan' => 'Semua kata penting ada', ...]
 */
class PembandingJawaban
{
    /** Kata sambung yang tidak menentukan benar / salah (sudah dirapikan) */
    private const UMUM = ['هو', 'هي', 'هم', 'هما', 'من', 'في', 'علي', 'عن', 'الي', 'ان', 'انه', 'انها', 'كان', 'كانت', 'يكون', 'تكون', 'التي', 'الذي', 'الذين', 'ما', 'هل', 'كم', 'هذا', 'هذه', 'ذلك', 'تلك', 'ثم', 'مع', 'قد', 'اي', 'كل', 'بين', 'به', 'بها', 'له', 'لها', 'فيه', 'فيها', 'منه', 'منها', 'عليه', 'عليها', 'نعم', 'اجل', 'او', 'ام', 'اما', 'بماذا', 'ماذا', 'لماذا', 'كيف', 'اين', 'متي', 'بن', 'ابن', 'و'];

    /** Kata peniadaan / pengecualian: membalik maksud kata sesudahnya */
    private const TIADA = ['لا', 'لم', 'لن', 'ليس', 'ليست', 'غير', 'بغير', 'بلا', 'دون', 'بدون', 'كلا', 'الا', 'سوي'];

    private const ATAU = ['او', 'ام'];

    /** Ucapan yang boleh ada / tidak ada tanpa mengubah jawaban */
    private const UCAPAN = ['بسم الله الرحمن الرحيم', 'صلي الله عليه وسلم', 'عليه الصلاه والسلام', 'رضي الله عنهما', 'رضي الله عنهم', 'رضي الله عنها', 'رضي الله عنه', 'رحمه الله', 'رحمهم الله', 'عليه السلام', 'عليها السلام', 'عليهما السلام', 'عليهم السلام', 'سبحانه وتعالي', 'عز وجل', 'والله اعلم بالصواب', 'والله اعلم', 'تعالي'];

    private const ANGKA = ['واحد' => 1, 'واحده' => 1, 'اثنان' => 2, 'اثنين' => 2, 'اثنتان' => 2, 'اثنتين' => 2, 'اثنا' => 2, 'اثني' => 2, 'اثنتا' => 2, 'اثنتي' => 2, 'ثلاث' => 3, 'ثلاثه' => 3, 'اربع' => 4, 'اربعه' => 4, 'خمس' => 5, 'خمسه' => 5, 'ست' => 6, 'سته' => 6, 'سبع' => 7, 'سبعه' => 7, 'ثمان' => 8, 'ثماني' => 8, 'ثمانيه' => 8, 'تسع' => 9, 'تسعه' => 9, 'عشر' => 10, 'عشره' => 10, 'عشرون' => 20, 'عشرين' => 20, 'ثلاثون' => 30, 'ثلاثين' => 30, 'اربعون' => 40, 'اربعين' => 40, 'خمسون' => 50, 'خمسين' => 50, 'ستون' => 60, 'ستين' => 60, 'سبعون' => 70, 'سبعين' => 70, 'ثمانون' => 80, 'ثمانين' => 80, 'تسعون' => 90, 'تسعين' => 90, 'مايه' => 100, 'ميه' => 100, 'مايتان' => 200, 'مايتين' => 200];

    private const PECAHAN = ['نصف' => '1/2', 'ثلث' => '1/3', 'ثلثان' => '2/3', 'ثلثين' => '2/3', 'ثلثا' => '2/3', 'ربع' => '1/4', 'سدس' => '1/6', 'ثمن' => '1/8'];

    /** Sifat yang bentuk muannatsnya bermakna sama (واجب = واجبة). Kata lain TIDAK: زوج (suami) bukan زوجة (istri). */
    private const SIFAT = ['واجب', 'مستحب', 'مندوب', 'مسنون', 'باطل', 'فاسد', 'صحيح', 'جايز', 'محرم', 'مكروه', 'مباح', 'لازم', 'مفيد', 'مركب', 'مرفوع', 'منصوب', 'مجرور', 'مجزوم', 'مبني', 'معرب', 'طاهر', 'نجس', 'ظاهر', 'مقدر', 'موجود', 'معلوم'];

    /** Nama huruf = hurufnya (soal tajwid: الهمزة والهاء = ء ه) */
    private const HURUF = ['همزه' => 'ء', 'الف' => 'ا', 'با' => 'ب', 'تا' => 'ت', 'ثا' => 'ث', 'جيم' => 'ج', 'حا' => 'ح', 'خا' => 'خ', 'دال' => 'د', 'ذال' => 'ذ', 'را' => 'ر', 'زاي' => 'ز', 'زا' => 'ز', 'سين' => 'س', 'شين' => 'ش', 'صاد' => 'ص', 'ضاد' => 'ض', 'طا' => 'ط', 'ظا' => 'ظ', 'عين' => 'ع', 'غين' => 'غ', 'فا' => 'ف', 'قاف' => 'ق', 'كاف' => 'ك', 'لام' => 'ل', 'ميم' => 'م', 'نون' => 'ن', 'ها' => 'ه', 'واو' => 'و', 'يا' => 'ي'];

    /** Huruf yang sering tertukar saat menulis */
    private const TERTUKAR = ['ظ' => 'ز', 'ض' => 'ز', 'ذ' => 'ز', 'ص' => 'س', 'ث' => 'س', 'ط' => 'ت', 'ح' => 'ه', 'ق' => 'ك', 'ع' => 'ا'];

    /**
     * @param  array  $ingatan  jawaban soal ini yang sudah dinilai ustadz: [['jawab' => ..., 'nilai' => ...], ...] (yang terakhir didahulukan)
     * @return array{nilai: ?int, cara: string, alasan: string, cocok: float|int, ada: string[], kurang: string[], ejaan: array[], tambahan: string[]}
     */
    public static function banding(string $tanya, string $kunci, string $jawab, int $poin, array $ingatan = []): array
    {
        if (trim($jawab) === '') {
            return self::hasil(0, 'kosong', __('Soal ini tidak dijawab siswa'));
        }
        $j = self::kata($jawab);
        if (! $j) {
            return self::hasil(null, 'cek', __('Jawaban kosong'));
        }
        foreach (array_reverse($ingatan) as $lama) {
            if (self::sama(self::kata($lama['jawab']), $j)) {
                return self::hasil((int) $lama['nilai'], 'ingatan', __('Sama dengan jawaban yang sudah dinilai ustadz'));
            }
        }

        // Kunci: "/" memisahkan jawaban yang sama-sama benar (pecahan 1/2 tetap utuh), ( ... ) = boleh tidak ditulis siswa
        $boleh = [];
        $luar = preg_replace_callback('/[(\[]([^()\[\]]*)[)\]]/u', function ($m) use (&$boleh) {
            $boleh[] = $m[1];

            return ' ';
        }, $kunci);
        if (! self::kata($luar)) {
            [$luar, $boleh] = [$kunci, []];
        }
        $boleh = self::kata(implode('، ', $boleh));
        if (self::tulisan(self::kata($kunci)) === self::tulisan($j)) {
            return self::hasil($poin, 'tulisan', __('Tulisan sama dengan kunci'));
        }
        $t = self::kata($tanya);
        $semua = [];
        foreach (preg_split('/(?<!\p{Nd})\s*\/\s*|\s*\/\s*(?!\p{Nd})/u', $luar) as $satu) {
            if ($k = self::kata($satu)) {
                $semua[] = self::satuKunci($t, $k, $boleh, $j, $poin);
            }
        }
        usort($semua, fn ($a, $b) => [$b['nilai'] ?? -1, $b['cocok']] <=> [$a['nilai'] ?? -1, $a['cocok']]);

        return $semua[0] ?? self::hasil(null, 'cek', __('Kunci kosong'));
    }

    private static function satuKunci(array $t, array $k, array $boleh, array $j, int $poin): array
    {
        if (self::tulisan($k) === self::tulisan($j)) {
            return self::hasil($poin, 'tulisan', __('Tulisan sama dengan kunci'), [], 2);
        }
        $soal = self::penting($t);
        $kPenting = self::penting($k);
        $jPenting = self::penting($j);
        $pilihan = self::punya($t, self::ATAU); // pertanyaan "ini atau itu": kata di soal tetap dihitung

        // Pertanyaan "hal ..." yang dijawab ya / tidak saja
        if (($t[0]['rapi'] ?? '') === 'هل' && ! $jPenting) {
            $kSisi = self::sisi($k, $soal);
            $jSisi = self::sisi($j, $soal);
            if ($kSisi !== null && $jSisi !== null) {
                if ($kSisi !== $jSisi) {
                    return self::hasil(0, 'kata', __('Ya / tidak berlawanan dengan kunci'), [], 1);
                }
                $lengkap = ! array_filter($kPenting, fn ($w) => ! self::cari($w, $soal));

                return $lengkap ? self::hasil($poin, 'kata', __('Ya / tidak sesuai kunci'), [], 1) : self::hasil(null, 'cek', __('Hanya menjawab ya / tidak, kunci lebih lengkap'), [], 0.5);
            }
        }

        // Kata yang wajib ada: kata penting di kunci yang belum disebut di pertanyaan (kalau ada)
        $wajib = array_values(array_filter($kPenting, fn ($w) => ! self::cari($w, $soal))) ?: $kPenting;
        $ada = $kurang = $ejaan = [];
        $skor = 0;
        foreach ($wajib as $w) {
            $c = self::cari($w, $jPenting);
            if (! $c) {
                $kurang[] = $w['asli'];
            } elseif ($c['mutu'] === 2) {
                $ada[] = $w['asli'];
                $skor++;
            } else {
                $ejaan[] = ['siswa' => $c['asli'], 'kunci' => $w['asli']];
                $skor += 0.5;
            }
        }
        $bebas = self::penting($boleh);
        $tambahan = array_values(array_filter($jPenting, fn ($w) => ! self::cari($w, $kPenting) && ! self::cari($w, $bebas) && ($pilihan || ! self::cari($w, $soal))));
        $cocok = $wajib ? $skor / count($wajib) : 0;
        $rinci = ['ada' => $ada, 'kurang' => $kurang, 'ejaan' => $ejaan, 'tambahan' => array_column($tambahan, 'asli')];
        $cek = fn (string $alasan) => self::hasil(null, 'cek', $alasan, $rinci, $cocok);

        // Kunci hanya satu angka dan siswa menulis satu angka lain = pasti salah
        $angka = array_values(array_filter($jPenting, fn ($w) => $w['rapi'][0] === '#'));
        if (count($wajib) === 1 && $wajib[0]['rapi'][0] === '#' && $skor == 0 && count($angka) === 1) {
            return self::hasil(0, 'kata', __('Angkanya berbeda dari kunci'), $rinci, 0.1);
        }
        if (! $kPenting) {
            $searah = self::sisi($k, $soal) !== null && self::sisi($k, $soal) === self::sisi($j, $soal);

            return $searah && ! $tambahan ? self::hasil($poin, 'kata', __('Ya / tidak sesuai kunci'), $rinci, 1) : $cek(__('Kunci terlalu umum untuk dibandingkan'));
        }
        foreach ($kPenting as $w) {
            $c = self::cari($w, $jPenting);
            if ($c && $c['tiada'] !== $w['tiada']) {
                return $cek(__('Peniadaan (لا، ليس، غير) berbeda dari kunci'));
            }
        }
        if (self::jumlahTiada($j) > self::jumlahTiada($k) + self::jumlahTiada($boleh)) {
            return $cek(__('Peniadaan (لا، ليس، غير) berbeda dari kunci'));
        }
        if (self::punya($j, self::ATAU) && ! self::punya($k, self::ATAU)) {
            return $cek(__('Siswa menjawab dengan "atau"'));
        }
        if (self::terbalik($kPenting, $jPenting)) {
            return $cek(__('Kata tertukar tempat, maksudnya bisa berbeda'));
        }
        if ($tambahan) {
            return $cek($kurang ? __('Ada kata yang diganti, artinya bisa sama bisa berbeda') : __('Semua kata kunci ada, tapi ada kata tambahan'));
        }
        if ($cocok <= 0.5) {
            return $cek(__('Baru :n dari :total kata penting', ['n' => count($ada), 'total' => count($wajib)]));
        }

        return self::hasil((int) round($poin * $cocok), $kurang || $ejaan ? 'sebagian' : 'kata', $kurang ? __(':n dari :total kata penting ada', ['n' => count($ada), 'total' => count($wajib)]) : __('Semua kata penting ada'), $rinci, $cocok);
    }

    private static function hasil(?int $nilai, string $cara, string $alasan, array $rinci = [], float $cocok = 0): array
    {
        return ['nilai' => $nilai, 'cara' => $cara, 'alasan' => $alasan, 'cocok' => $cocok] + $rinci + ['ada' => [], 'kurang' => [], 'ejaan' => [], 'tambahan' => []];
    }

    /** Pecah teks jadi kata: [{asli, rapi, bagian}] ; bagian = potongan kalimat (dipisah koma, titik dua, huruf wau). Angka digabung jadi #114. */
    private static function kata(string $teks): array
    {
        $teks = preg_replace('/[\x{061C}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $teks) ?? '';
        $teks = preg_replace(['/(\p{Nd})\s*\/\s*(?=\p{Nd})/u', '/(\p{Nd})[.,٫](?=\p{Nd})/u', '/(?<=\p{L}|\p{M})(?=\p{Nd})|(?<=\p{Nd})(?=\p{L})/u'], ['$1⁄', '$1٫', ' '], $teks) ?? '';
        $kata = [];
        $bagian = 0;
        foreach (preg_split('/([^\p{L}\p{M}\p{N}⁄٫]+)/u', $teks, -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_DELIM_CAPTURE) as $asli) {
            if (! preg_match('/[\p{L}\p{N}]/u', $asli)) {
                $bagian += preg_match('/[،,;؛:.\n\-–—•|]/u', $asli);
                continue;
            }
            $rapi = TeksCari::rapikan($asli);
            $rapi = $rapi === 'ء' ? $rapi : str_replace(['ء', '⁄', '٫'], ['', '/', '.'], $rapi);
            if ($rapi === '') {
                continue;
            }
            $bagian += $rapi === 'و' || str_starts_with($rapi, 'و') && (mb_strlen($rapi) > 3 || in_array(self::lepasWau($rapi), self::TIADA, true)) ? 1 : 0;
            $kata[] = ['asli' => $asli, 'rapi' => $rapi, 'bagian' => $bagian];
        }

        return self::gabungAngka(self::tanpaUcapan($kata));
    }

    private static function tanpaUcapan(array $kata): array
    {
        foreach (self::UCAPAN as $ucapan) {
            $u = explode(' ', $ucapan);
            for ($i = 0; $i + count($u) <= count($kata); $i++) {
                if (count($kata) > count($u) && array_column(array_slice($kata, $i, count($u)), 'rapi') === $u) {
                    array_splice($kata, $i, count($u));
                }
            }
        }

        return $kata;
    }

    /** اثنا عشر -> #12 ; مائة وأربعة عشر -> #114 ; ٣ -> #3 ; الثلثان -> #2/3 */
    private static function gabungAngka(array $kata): array
    {
        $hasil = [];
        $jalan = null; // angka yang sedang dirangkai
        foreach ($kata as $i => $w) {
            $n = $pecah = null;
            if (preg_match('/^[وبف]?الاثنين$/u', $w['rapi'])) { // hari Senin
                $jalan = null;
                $hasil[] = $w;
                continue;
            }
            $digit = ctype_digit($w['rapi']);
            foreach (self::tanpaAwalan($w['rapi']) as $h) {
                $n ??= self::ANGKA[$h] ?? (ctype_digit($h) ? (int) $h : null);
                $pecah ??= self::PECAHAN[$h] ?? (preg_match('/^\d+[.\/]\d+$/', $h) ? $h : null);
            }
            if ($n === null && in_array($w['rapi'], ['احد', 'احدي'], true) && in_array($kata[$i + 1]['rapi'] ?? '', ['عشر', 'عشره'], true)) {
                $n = 1;
            }
            if ($n === null) {
                $jalan = null;
                $hasil[] = $pecah === null ? $w : ['rapi' => '#' . $pecah] + $w;
                continue;
            }
            if ($jalan !== null && ! $digit) {
                $lama = $hasil[$jalan]['n'];
                $hasil[$jalan]['n'] = $n === 100 && $lama < 10 ? $lama * 100 : $lama + $n;
                $hasil[$jalan]['asli'] .= ' ' . $w['asli'];
                $hasil[$jalan]['rapi'] = '#' . $hasil[$jalan]['n'];
                continue;
            }
            $hasil[] = ['rapi' => '#' . $n, 'n' => $n] + $w;
            $jalan = $digit ? null : count($hasil) - 1;
        }

        return $hasil;
    }

    private static function tulisan(array $kata): string
    {
        return implode('', array_column($kata, 'rapi'));
    }

    private static function lepasWau(string $k): string
    {
        return preg_replace('/^[وف](?=..)/u', '', $k);
    }

    private static function punya(array $kata, array $daftar): bool
    {
        return (bool) array_filter($kata, fn ($w) => in_array($w['rapi'], $daftar, true) || in_array(self::lepasWau($w['rapi']), $daftar, true));
    }

    private static function jumlahTiada(array $kata): int
    {
        return count(array_filter($kata, fn ($w) => self::punya([$w], self::TIADA)));
    }

    /** Ya = true, tidak = false, tidak jelas = null */
    private static function sisi(array $kata, array $soal): ?bool
    {
        $awal = $kata[0]['rapi'] ?? '';
        if (in_array($awal, self::TIADA, true)) {
            return false;
        }
        if (in_array($awal, ['نعم', 'اجل', 'بلي'], true)) {
            return true;
        }
        $p = self::penting($kata);

        return $p && self::cari($p[0], $soal) ? ! $p[0]['tiada'] : null;
    }

    /** Kata penting saja, ditandai apakah ditiadakan (didahului لا، ليس، غير ...) */
    private static function penting(array $kata): array
    {
        $hasil = [];
        $tiada = false;
        foreach ($kata as $w) {
            if (self::punya([$w], self::TIADA)) {
                $tiada = true;
            } elseif (! self::punya([$w], self::UMUM)) {
                $hasil[] = $w + ['tiada' => $tiada];
                $tiada = false;
            }
        }

        return $hasil;
    }

    private static function tanpaAwalan(string $k): array
    {
        $hasil = [$k];
        foreach (['وبال' => 2, 'فبال' => 2, 'ولل' => 2, 'وال' => 2, 'فال' => 2, 'بال' => 2, 'كال' => 2, 'لل' => 2, 'ال' => 2, 'وب' => 3, 'ول' => 3, 'و' => 2, 'ف' => 3, 'ب' => 3, 'ل' => 3] as $a => $sisa) {
            if (str_starts_with($k, $a) && mb_strlen($k) - mb_strlen($a) >= $sisa) {
                $hasil[] = mb_substr($k, mb_strlen($a));
            }
        }

        return $hasil;
    }

    /** Semua bentuk dasar satu kata => asalnya: 0 utuh (tanpa ال/و/ب/ل di depan), 1 dibuang ة / ات, 2 dibuang akhiran lain */
    private static function bentuk(string $k): array
    {
        static $simpan = [];
        if (isset($simpan['_' . $k])) {
            return $simpan['_' . $k];
        }
        if ($k[0] === '#') {
            return $simpan['_' . $k] = [$k => 0];
        }
        $hasil = mb_strlen($k) === 1 ? ['§' . $k => 0] : [];
        $tambah = function (string $f, int $asal) use (&$hasil) {
            $hasil[$f] = min($hasil[$f] ?? 9, $asal);
        };
        foreach (self::tanpaAwalan($k) as $h) {
            $tambah(in_array($h, ['ابي', 'ابا'], true) ? 'ابو' : $h, 0);
            if (isset(self::HURUF[$h])) {
                $tambah('§' . self::HURUF[$h], 0);
            }
            // Dua / jamak (ـان ـون ـين) dianggap satu bentuk, tapi tidak sama dengan kata tunggalnya
            if (preg_match('/^(.{3,})(?:ان|ون|ين)$/u', $h, $m)) {
                $tambah($m[1] . 'ين', 0);
                continue;
            }
            // يصح = تصح
            if (preg_match('/^[يت](.{2,})$/u', $h, $m)) {
                $tambah('~' . $m[1], 0);
            }
            foreach (['ها' => 2, 'هم' => 2, 'ات' => 1, 'يه' => 2, 'ه' => 1, 'ي' => 2, 'ا' => 2] as $s => $asal) {
                if (str_ends_with($h, $s) && mb_strlen($h) - mb_strlen($s) >= 3) {
                    $sisa = mb_substr($h, 0, -mb_strlen($s));
                    $tambah($sisa, in_array($sisa, self::SIFAT, true) ? 0 : $asal);
                }
            }
        }

        return $simpan['_' . $k] = $hasil;
    }

    /** Cari satu kata di daftar kata: mutu 2 = kata yang sama, 1 = mirip (ejaan, atau beda ة / jumlah) */
    private static function cari(array $w, array $daftar): ?array
    {
        $a = self::bentuk($w['rapi']);
        $terbaik = null;
        foreach ($daftar as $i => $d) {
            $b = self::bentuk($d['rapi']);
            $mutu = 0;
            foreach (array_intersect_key($a, $b) as $f => $asal) {
                $mutu = max($mutu, $asal + $b[$f] === 1 ? 1 : 2);
            }
            $mutu = $mutu ?: (self::mirip($w['rapi'], $d['rapi']) ? 1 : 0);
            $nilai = $mutu * 2 + (($w['tiada'] ?? false) === ($d['tiada'] ?? false) ? 1 : 0);
            if ($mutu && $nilai > ($terbaik['pas'] ?? 0)) {
                $terbaik = ['mutu' => $mutu, 'letak' => $i, 'pas' => $nilai] + $d + ['tiada' => false];
            }
        }

        return $terbaik;
    }

    /** Ejaannya mirip? Dibandingkan tanpa ال, supaya الغين tidak dianggap العين. Angka & nama huruf harus persis. */
    private static function mirip(string $a, string $b): bool
    {
        $inti = function (string $k): array {
            $semua = self::tanpaAwalan($k);
            foreach (['وبال', 'فبال', 'ولل', 'وال', 'فال', 'بال', 'كال', 'لل', 'ال'] as $p) {
                if (str_starts_with($k, $p) && mb_strlen($k) - mb_strlen($p) >= 2) {
                    return [mb_substr($k, mb_strlen($p))];
                }
            }

            return $semua;
        };
        foreach ($inti($a) as $x) {
            foreach ($inti($b) as $y) {
                if ($x[0] === '#' || $y[0] === '#' || isset(self::HURUF[$x]) || isset(self::HURUF[$y]) || mb_strlen($x) < 3 || mb_strlen($y) < 3) {
                    continue;
                }
                if (strtr($x, self::TERTUKAR) === strtr($y, self::TERTUKAR) || (min(mb_strlen($x), mb_strlen($y)) >= 5 && self::jarak($x, $y) === 1)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Jumlah huruf yang berbeda */
    private static function jarak(string $x, string $y): int
    {
        if (abs(mb_strlen($x) - mb_strlen($y)) > 1) {
            return 9;
        }
        $x = mb_str_split($x);
        $y = mb_str_split($y);
        $baris = range(0, count($y));
        foreach ($x as $i => $cx) {
            $baru = [$i + 1];
            foreach ($y as $n => $cy) {
                $baru[] = min($baris[$n + 1] + 1, $baru[$n] + 1, $baris[$n] + ($cx === $cy ? 0 : 1));
            }
            $baris = $baru;
        }

        return end($baris);
    }

    /** Kata tertukar tempat? Urutan antarbagian (a dan b dan c) bebas, tapi isi tiap bagian harus tetap berkumpul dan urut. */
    private static function terbalik(array $k, array $j): bool
    {
        $letak = $terpakai = [];
        foreach ($k as $w) {
            $lalu = isset($letak[$w['bagian']]) ? end($letak[$w['bagian']]) : -1;
            $pilih = null;
            foreach ($j as $i => $d) {
                if (! isset($terpakai[$i]) && $d['tiada'] === $w['tiada'] && self::cari($w, [$d]) && ($pilih === null || ($pilih < $lalu && $i > $lalu))) {
                    $pilih = $i;
                }
            }
            if ($pilih !== null) {
                $terpakai[$pilih] = true;
                $letak[$w['bagian']][] = $pilih;
            }
        }
        $rentang = [];
        foreach ($letak as $g) {
            $urut = $g;
            sort($urut);
            if ($urut !== $g) {
                return true;
            }
            $rentang[] = [min($g), max($g)];
        }
        sort($rentang);
        for ($i = 1; $i < count($rentang); $i++) {
            if ($rentang[$i][0] < $rentang[$i - 1][1]) {
                return true;
            }
        }

        return false;
    }

    /** Dua jawaban siswa isinya sama? (kata penting sama semua, peniadaan sama, tidak tertukar) */
    private static function sama(array $a, array $b): bool
    {
        if (self::tulisan($a) === self::tulisan($b)) {
            return true;
        }
        $pa = self::penting($a);
        $pb = self::penting($b);
        if (! $pa || ! $pb || self::jumlahTiada($a) !== self::jumlahTiada($b) || self::punya($a, self::ATAU) !== self::punya($b, self::ATAU)) {
            return false;
        }
        foreach ([[$pa, $pb], [$pb, $pa]] as [$x, $y]) {
            foreach ($x as $w) {
                $c = self::cari($w, $y);
                if (($c['mutu'] ?? 0) !== 2 || $c['tiada'] !== $w['tiada']) {
                    return false;
                }
            }
        }

        return ! self::terbalik($pa, $pb);
    }
}
