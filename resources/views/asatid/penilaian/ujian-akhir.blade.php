{{--
    Akun Asatid > Penilaian > Ujian Akhir (Asatid\PenilaianController@ujian): dua tombol.
    - Ujian Manual   : ujian kertas, isinya Isi Nilai Manual & Koreksi dengan Scan (asatid/penilaian/ujian-manual).
    - Ujian lewat HP : Tugas Mengoreksi Soal, jawaban siswa yang dikirim admin (asatid/penilaian/tugas-koreksi).
    Data: $jumlahManual (nilai ujian kertas dari ustadz ini, diisi manual atau lewat scan), $jumlahTugas (tugas koreksi yang belum selesai).
--}}
@extends('layouts.asatid')

@section('judul', __('Ujian Akhir'))
@section('kembali', route('asatid.penilaian'))

@section('content')
@php
$kartu = 'bg-white rounded-3xl ring-1 ring-[#0b332c]/[0.06] shadow-[0_1px_2px_rgba(16,24,40,0.04),0_12px_32px_-16px_rgba(11,51,44,0.18)]';
$tombol = [
    ['url' => route('asatid.penilaian.ujian.manual'), 'judul' => __('Ujian Manual'), 'ket' => __('Ujian di kertas. Nilainya ditulis sendiri, atau dikoreksi dengan scan.'),
        'warna' => 'from-orange-400 to-rose-500', 'cahaya' => 'bg-orange-400/30', 'jumlah' => $jumlahManual, 'satuan' => __('nilai Anda'), 'menunggu' => false,
        'ikon' => 'M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10'],
    ['url' => route('asatid.penilaian.tugas-koreksi'), 'judul' => __('Ujian lewat HP'), 'ket' => __('Ujian dengan aplikasi ini. Buka Tugas Mengoreksi Soal untuk mengoreksi jawaban santri.'),
        'warna' => 'from-emerald-400 to-teal-600', 'cahaya' => 'bg-emerald-400/30', 'jumlah' => $jumlahTugas, 'satuan' => __('tugas menunggu'), 'menunggu' => $jumlahTugas > 0,
        'ikon' => 'M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3'],
];
@endphp

<div class="space-y-6">
    {{-- ===== Hero ===== --}}
    <section class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-[#135347] via-[#0b332c] to-[#071f1a] text-white p-6 sm:p-8">
        <div class="pointer-events-none absolute inset-0 opacity-60" style="background-image: radial-gradient(rgba(255,255,255,0.07) 1px, transparent 1px); background-size: 18px 18px;"></div>
        <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-orange-400/25 blur-3xl"></div>
        <div class="relative">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-amber-200/80">{{ __('Penilaian') }}</p>
            <h2 class="mt-1 text-2xl sm:text-3xl font-extrabold tracking-tight">{{ __('Ujian Akhir') }}</h2>
            <p class="mt-1.5 text-sm text-white/70">{{ __('Pilih cara ujiannya.') }}</p>
        </div>
    </section>

    {{-- ===== Dua tombol ===== --}}
    <div class="grid sm:grid-cols-2 gap-4">
        @foreach ($tombol as $t)
        <a href="{{ $t['url'] }}" class="group relative overflow-hidden {{ $kartu }} p-5 hover:-translate-y-1 hover:shadow-[0_24px_48px_-20px_rgba(11,51,44,0.35)] transition-all duration-300">
            <div class="pointer-events-none absolute -top-16 -right-16 w-44 h-44 rounded-full {{ $t['cahaya'] }} blur-3xl opacity-60 group-hover:opacity-100 transition-opacity"></div>
            <div class="relative flex items-start justify-between gap-3">
                <span class="w-12 h-12 rounded-2xl bg-gradient-to-br {{ $t['warna'] }} text-white flex items-center justify-center shadow-lg shadow-black/10 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $t['ikon'] }}"/></svg>
                </span>
                <span class="text-right">
                    <span class="block text-xl font-extrabold tabular-nums {{ $t['menunggu'] ? 'text-rose-600' : 'text-slate-800' }}">{{ $t['jumlah'] }}</span>
                    <span class="block text-[10px] text-slate-400">{{ $t['satuan'] }}</span>
                </span>
            </div>
            <h3 class="relative mt-4 text-lg font-extrabold text-slate-800">{{ $t['judul'] }}</h3>
            <p class="relative mt-1 text-sm text-slate-500">{{ $t['ket'] }}</p>
        </a>
        @endforeach
    </div>
</div>
@endsection
