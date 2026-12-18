<?php

namespace App\Support;

/**
 * Aturan pencarian nama santri untuk pencarian lewat server (daftar yang disaring server, ekspor).
 * Sama dengan window.cocokCari di resources/js/app.js (pencarian di layar): kalau aturan diubah, ubah keduanya.
 *
 * Kata yang diketik dan teks yang dicari dirapikan dulu dengan cara yang sama, supaya nama Arab tetap ketemu
 * walau cara mengetiknya beda: huruf kecil, harakat & tatwil & spasi diabaikan,
 * tanda tak terlihat (mis. tanda arah teks yang ikut tersalin dari WhatsApp/Word) juga diabaikan,
 * أ إ آ ٱ = ا, ة = ه, ى ی ئ = ي, ؤ = و, ک = ك, angka ٠-٩ / ۰-۹ = 0-9.
 *
 * Contoh: TeksCari::cocok('احمد', ['Ahmad', 'أَحْمَد', '2026001'])  -> true
 */
class TeksCari
{
    /** Huruf yang dianggap sama: kiri diganti kanan */
    private const HURUF_SAMA = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', // alif berhamzah / bermad / washal -> alif
        'ة' => 'ه',                                     // ta marbuthah -> ha
        'ى' => 'ي', 'ی' => 'ي', 'ئ' => 'ي',              // alif maqshurah, ya Persia, ya berhamzah -> ya
        'ؤ' => 'و',                                     // wau berhamzah -> wau
        'ک' => 'ك',                                     // kaf Persia -> kaf
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    /** Teks yang sudah dirapikan, siap dibandingkan. Selain teks/angka (mis. null) dianggap kosong. */
    public static function rapikan(mixed $teks): string
    {
        $teks = mb_strtolower(is_scalar($teks) ? (string) $teks : '');
        // Harakat, tanda Al-Qur'an, tatwil, tanda tak terlihat, dan spasi dibuang
        $teks = preg_replace('/[\x{0610}-\x{061A}\x{061C}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}\x{0640}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}\s]+/u', '', $teks) ?? '';

        return strtr($teks, self::HURUF_SAMA);
    }

    /** Apakah kata yang diketik ada di salah satu isian? Kata kosong = selalu cocok. */
    public static function cocok(mixed $kata, iterable $isian): bool
    {
        $kata = self::rapikan($kata);
        if ($kata === '') {
            return true;
        }
        foreach ($isian as $teks) {
            if (str_contains(self::rapikan($teks), $kata)) {
                return true;
            }
        }

        return false;
    }
}
