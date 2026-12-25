<?php

namespace App\Http\Controllers;

use App\Models\KoreksiScan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Koreksi dengan Scan: pintu untuk alat baca di laptop (baca-scan.bat -> perintah scan:baca -> PembacaLembar::website).
 * Laptop yang menghubungi website, jadi laptopnya tidak perlu bisa dibuka dari internet.
 * Tanpa login (rutenya di bootstrap/app.php). Yang menjaga hanya kuncinya: PEMBACA_KUNCI di .env, sama di laptop & server.
 */
class PembacaScanController extends Controller
{
    /** POST /pembaca-scan {lembar, file, teks} — simpan hasil baca foto sebelumnya (kalau ada), lalu balas foto berikutnya: {lembar, file, isi} atau [] */
    public function __invoke(Request $request): JsonResponse
    {
        $kunci = (string) config('services.pembaca.kunci');
        abort_if($kunci === '' || ! hash_equals($kunci, (string) $request->bearerToken()), 403);

        $hasil = $request->validate([
            'lembar' => ['sometimes', 'integer'],
            'file'   => ['required_with:lembar', 'string'],
            'teks'   => ['nullable', 'string'],
        ]);
        if (isset($hasil['lembar'])) {
            KoreksiScan::find($hasil['lembar'])?->simpanBacaan($hasil['file'], (string) ($hasil['teks'] ?? ''));
        }
        if (! $tugas = KoreksiScan::tugasBaca()) {
            return response()->json([]);
        }
        [$scan, $file] = $tugas;

        return response()->json(['lembar' => $scan->id, 'file' => $file, 'isi' => base64_encode((string) Storage::disk(KoreksiScan::DISK)->get($file))]);
    }
}
