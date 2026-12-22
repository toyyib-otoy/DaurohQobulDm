{{-- Akun Siswa > Beranda: kartu menu (tampilan sama dengan dasbor asatid) --}}
@extends('layouts.siswa')

@section('content')
@php
use App\Models\PendaftaranSiswa;
$hariIni = now()->locale(app()->getLocale())->translatedFormat('l, d F Y');
$status = [
    PendaftaranSiswa::MENUNGGU => [__('Menunggu pengumuman'), 'bg-amber-50 text-amber-700 ring-amber-100'],
    PendaftaranSiswa::DITERIMA => [__('Diterima'), 'bg-emerald-50 text-emerald-700 ring-emerald-100'],
    PendaftaranSiswa::DITOLAK => [__('Tidak diterima'), 'bg-rose-50 text-rose-700 ring-rose-100'],
][$siswa->status] ?? ['-', 'bg-slate-100 text-slate-500 ring-slate-200'];

// Lencana kartu Tulis Berita: jumlah berita milik siswa ini yang tampil / menunggu
$jumlahBerita = \App\Models\Berita::jumlahMilik('siswa', $user->id);
$lencanaBerita = $jumlahBerita['tampil']
    ? [__(':jumlah berita tampil', ['jumlah' => $jumlahBerita['tampil']]), 'bg-cyan-50 text-cyan-700 ring-cyan-100']
    : ($jumlahBerita['menunggu']
        ? [__(':jumlah menunggu diperiksa', ['jumlah' => $jumlahBerita['menunggu']]), 'bg-amber-50 text-amber-700 ring-amber-100']
        : [__('Tulis berita'), 'bg-slate-100 text-slate-500 ring-slate-200']);
// Lencana kartu Kirim Foto: jumlah album milik siswa ini yang tampil / menunggu
$jumlahFoto = \App\Models\GaleriKiriman::jumlahMilik('siswa', $user->id);
$lencanaFoto = $jumlahFoto['tampil']
    ? [__(':jumlah album tampil', ['jumlah' => $jumlahFoto['tampil']]), 'bg-pink-50 text-pink-700 ring-pink-100']
    : ($jumlahFoto['menunggu']
        ? [__(':jumlah menunggu diperiksa', ['jumlah' => $jumlahFoto['menunggu']]), 'bg-amber-50 text-amber-700 ring-amber-100']
        : [__('Kirim foto'), 'bg-slate-100 text-slate-500 ring-slate-200']);
$kartuMenu = [
    [
        'judul' => __('Profil'),
        'ket'   => __('Data diri yang Anda isi saat mendaftar'),
        'url'   => route('siswa.profil'),
        'warna' => 'from-emerald-400 to-teal-600',
        'cahaya'=> 'bg-emerald-400/30',
        'lencana' => [$siswa->nomor_pendaftaran, 'bg-emerald-50 text-emerald-700 ring-emerald-100'],
        'ikon'  => 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z',
    ],
    [
        'judul' => __('Soal Ujian'),
        'ket'   => __('Kerjakan ujian yang dikirim admin'),
        'url'   => route('siswa.soal-ujian'),
        'warna' => 'from-orange-400 to-rose-500',
        'cahaya'=> 'bg-orange-400/30',
        'lencana' => $jumlahSoalUjian > 0
            ? [__(':jumlah ujian baru', ['jumlah' => $jumlahSoalUjian]), 'bg-rose-50 text-rose-700 ring-rose-100']
            : [__('Tidak ada ujian baru'), 'bg-slate-100 text-slate-500 ring-slate-200'],
        'ikon'  => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
    ],
    [
        'judul' => __('Pengumuman Kelulusan'),
        'ket'   => __('Hasil kelulusan di akhir masa dauroh'),
        'url'   => route('siswa.kelulusan'),
        'warna' => 'from-amber-400 to-orange-500',
        'cahaya'=> 'bg-amber-400/30',
        // Kelulusan akhir: hasil Istimaroh setelah santri diberitahu (Laporan Kelulusan); cadangan: Kelulusan lama setelah diumumkan
        'lencana' => match (true) {
            $siswa->status !== PendaftaranSiswa::DITERIMA => [__('Khusus peserta'), 'bg-slate-100 text-slate-500 ring-slate-200'],
            $istimaroh?->keputusan === \App\Models\Munaqosah::LULUS => [__('Lulus / Diterima'), 'bg-emerald-50 text-emerald-700 ring-emerald-100'],
            (bool) $istimaroh => [__('Belum lulus'), 'bg-rose-50 text-rose-700 ring-rose-100'],
            ! $diumumkan => [__('Belum diumumkan'), 'bg-amber-50 text-amber-700 ring-amber-100'],
            $siswa->status_kelulusan === PendaftaranSiswa::LULUS => [__('Lulus') . ($siswa->predikat_kelulusan ? ' · ' . __($siswa->predikat_kelulusan) : ''), 'bg-emerald-50 text-emerald-700 ring-emerald-100'],
            $siswa->status_kelulusan === PendaftaranSiswa::TIDAK_LULUS => [__('Belum lulus'), 'bg-rose-50 text-rose-700 ring-rose-100'],
            default => [__('Sudah diumumkan'), 'bg-sky-50 text-sky-700 ring-sky-100'],
        },
        'ikon'  => 'M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5',
    ],
    [
        'judul' => __('Pesan dari Admin'),
        'ket'   => __('Pesan khusus dan balasan dari admin'),
        'url'   => route('siswa.pesan-admin'),
        'warna' => 'from-sky-400 to-blue-600',
        'cahaya'=> 'bg-sky-400/30',
        'lencana' => $jumlahPesanBaru > 0
            ? [__(':jumlah pesan baru', ['jumlah' => $jumlahPesanBaru]), 'bg-rose-50 text-rose-700 ring-rose-100']
            : [__('Tidak ada pesan baru'), 'bg-slate-100 text-slate-500 ring-slate-200'],
        'ikon'  => 'M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75',
    ],
    [
        'judul' => __('Pesan untuk Admin'),
        'ket'   => __('Tanyakan atau sampaikan sesuatu ke admin'),
        'url'   => route('siswa.pesan-saya'),
        'warna' => 'from-violet-400 to-purple-600',
        'cahaya'=> 'bg-violet-400/30',
        'lencana' => [$jumlahPesanSaya ? __(':jumlah pesan terkirim', ['jumlah' => $jumlahPesanSaya]) : __('Tulis pesan'), 'bg-violet-50 text-violet-700 ring-violet-100'],
        'ikon'  => 'M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5',
    ],
    [
        'judul' => __('Tulis Berita'),
        'ket'   => __('Kirim berita kegiatan untuk landing page'),
        'url'   => route('siswa.berita'),
        'warna' => 'from-cyan-500 to-teal-700',
        'cahaya'=> 'bg-cyan-400/30',
        'lencana' => $lencanaBerita,
        'ikon'  => 'M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25M16.5 7.5V18a2.25 2.25 0 002.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 002.25 2.25h13.5M6 7.5h3v3H6v-3z',
    ],
    [
        'judul' => __('Kirim Foto'),
        'ket'   => __('Kirim foto kegiatan untuk Galeri Foto'),
        'url'   => route('siswa.foto'),
        'warna' => 'from-pink-400 to-rose-600',
        'cahaya'=> 'bg-pink-400/30',
        'lencana' => $lencanaFoto,
        'ikon'  => 'M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z',
    ],
    [
        'judul' => __('Ganti Password'),
        'ket'   => __('Ubah password untuk masuk ke akun Anda'),
        'url'   => route('siswa.ganti-password'),
        'warna' => 'from-slate-500 to-slate-700',
        'cahaya'=> 'bg-slate-400/30',
        'lencana' => [__('Keamanan akun'), 'bg-slate-100 text-slate-600 ring-slate-200'],
        'ikon'  => 'M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z',
    ],
];
@endphp

{{-- ===== Sambutan ===== --}}
<section class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-[#135347] via-[#0b332c] to-[#071f1a] text-white px-6 py-7 sm:px-9 sm:py-9">
    <div class="pointer-events-none absolute inset-0 opacity-60"
        style="background-image: radial-gradient(rgba(255,255,255,0.07) 1px, transparent 1px); background-size: 18px 18px;"></div>
    <div class="pointer-events-none absolute -top-24 -right-16 w-80 h-80 rounded-full bg-emerald-400/25 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-32 left-1/4 w-80 h-80 rounded-full bg-amber-300/10 blur-3xl"></div>

    <div class="relative flex flex-col sm:flex-row sm:items-end gap-5">
        <div class="flex-1 min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-amber-200/90">{{ $hariIni }}</p>
            <h2 class="mt-2 text-2xl sm:text-4xl font-extrabold tracking-tight leading-tight">
                {{ __('Ahlan Wasahlan,') }}<br><span class="text-emerald-300">{{ $siswa->nama_lengkap }}</span>
            </h2>
            @if ($siswa->nama_lengkap_arab)
            <p class="mt-1 text-xl sm:text-2xl text-emerald-100/80" dir="rtl">{{ $siswa->nama_lengkap_arab }}</p>
            @endif
            <p class="mt-3 text-sm text-white/65 max-w-lg">{{ __('Pilih menu di bawah untuk melihat profil, pengumuman, dan pesan dari admin.') }}</p>
        </div>
        <div class="shrink-0 rounded-2xl bg-white/10 ring-1 ring-white/15 px-4 py-3">
            <p class="text-[11px] text-white/60">{{ __('Status pendaftaran') }}</p>
            <p class="mt-0.5 font-extrabold {{ $siswa->status === PendaftaranSiswa::DITERIMA ? 'text-emerald-300' : ($siswa->status === PendaftaranSiswa::DITOLAK ? 'text-rose-300' : 'text-amber-200') }}">{{ $status[0] }}</p>
        </div>
    </div>
</section>

{{-- ===== Kartu menu ===== --}}
<div class="mt-6 sm:mt-8 flex items-end justify-between">
    <h3 class="text-lg sm:text-xl font-extrabold text-slate-800">{{ __('Menu') }}</h3>
    <p class="text-xs text-slate-400">{{ __(':jumlah menu', ['jumlah' => count($kartuMenu)]) }}</p>
</div>

<div class="mt-4 grid grid-cols-2 gap-3 sm:gap-5">
    @foreach ($kartuMenu as $k)
    {{-- Kartu terakhir yang sendirian di barisnya (jumlah kartu ganjil) dibuat melebar penuh --}}
    <a href="{{ $k['url'] }}" @class([
        'group relative overflow-hidden rounded-3xl bg-white ring-1 ring-[#0b332c]/[0.06] p-4 sm:p-6 flex flex-col min-h-[170px] sm:min-h-[210px] shadow-[0_1px_2px_rgba(16,24,40,0.04),0_12px_32px_-16px_rgba(11,51,44,0.18)] transition duration-300 hover:-translate-y-1 hover:shadow-[0_24px_48px_-20px_rgba(11,51,44,0.35)] hover:ring-emerald-200',
        'col-span-2' => $loop->last && $loop->count % 2 === 1,
    ])>
        <span class="pointer-events-none absolute -top-10 -right-10 w-32 h-32 rounded-full blur-2xl opacity-0 group-hover:opacity-100 transition-opacity duration-500 {{ $k['cahaya'] }}"></span>

        <div class="relative flex items-start justify-between gap-2">
            <span class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-gradient-to-br {{ $k['warna'] }} text-white flex items-center justify-center shadow-lg shadow-black/10 group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                <svg class="w-6 h-6 sm:w-7 sm:h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $k['ikon'] }}"/></svg>
            </span>
            <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#f5f9f7] text-slate-400 flex items-center justify-center group-hover:bg-[#0b332c] group-hover:text-white transition-colors">
                <svg class="w-4 h-4 -rotate-45 group-hover:rotate-0 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
            </span>
        </div>

        <div class="relative mt-auto pt-5">
            <h4 class="text-base sm:text-xl font-extrabold text-slate-800 leading-tight">{{ $k['judul'] }}</h4>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 leading-snug">{{ $k['ket'] }}</p>
            <span class="mt-3 inline-flex text-[10px] sm:text-[11px] font-semibold px-2.5 py-1 rounded-full ring-1 {{ $k['lencana'][1] }}">{{ $k['lencana'][0] }}</span>
        </div>
    </a>
    @endforeach
</div>

{{-- ===== Kartu QR: tombol melayang "QR Saya" + panel buka-tutup ===== --}}
@include('siswa._kartu-qr')
@endsection
