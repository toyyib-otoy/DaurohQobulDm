<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Batasi halaman berdasarkan role, contoh di route: ->middleware('peran:admin')
 *
 * Kalau yang membuka bukan role yang sesuai (mis. akun asatid membuka halaman admin),
 * ia diarahkan ke halamannya sendiri dengan pesan, bukan halaman 403 kosong.
 */
class PeranMiddleware
{
    /** Nama yang tampil di pesan */
    public const NAMA_PERAN = [
        'admin'  => 'admin',
        'asatid' => 'asatid',
        'siswa'  => 'siswa',
    ];

    public function handle(Request $request, Closure $next, string $peran)
    {
        $user = $request->user();

        if ($user?->role === $peran) {
            // Siswa yang belum DITERIMA tidak boleh membuka dasbor siswa (kecuali Super Admin "Masuk sebagai")
            if ($peran === 'siswa' && ! \App\Support\MasukSebagai::aktif() && ! $user->pendaftaran?->bolehMasukDasbor()) {
                $pesan = $user->pendaftaran?->alasanBelumBolehMasuk() ?? __('Akun siswa ini belum terhubung ke data pendaftaran.');
                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['email' => $pesan]);
            }

            return $next($request);
        }

        // Permintaan data (fetch/JSON) atau akun tanpa role yang dikenal: tetap 403
        if (! $user || $request->expectsJson() || ! isset(self::NAMA_PERAN[$user->role])) {
            abort(403, __('Anda tidak memiliki akses ke halaman ini.'));
        }

        $tujuan = $user->halamanAwal();

        // Jaga-jaga supaya tidak berputar-putar ke halaman yang sama
        if (rtrim($request->url(), '/') === rtrim($tujuan, '/')) {
            abort(403, __('Anda tidak memiliki akses ke halaman ini.'));
        }

        return redirect($tujuan)->with('error',
            __('Halaman tadi khusus :peran. Anda sedang masuk sebagai :saya (:email). Keluar dulu lalu masuk dengan akun yang sesuai.', [
                'peran' => __(self::NAMA_PERAN[$peran] ?? $peran), 'saya' => __(self::NAMA_PERAN[$user->role]), 'email' => $user->email,
            ]));
    }
}
