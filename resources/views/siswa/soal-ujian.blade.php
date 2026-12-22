{{--
    Akun Siswa > Soal Ujian: daftar ujian lewat HP yang dikirim admin (Penilaian > Kelas & Pelajaran > Ujian > Soal Ujian > Kirim ke siswa).
    Data: $ujian = App\Models\UjianHpPeserta milik siswa ini, yang belum dikerjakan di atas (Siswa\SoalUjianController@index).
    Nilai tidak ditampilkan di sini. Mengerjakannya di siswa/soal-ujian-kerjakan.
--}}
@extends('layouts.siswa')

@section('judul', __('Soal Ujian'))
@section('kembali', route('siswa.dashboard'))

@section('content')
@php
$kartu = 'bg-white rounded-3xl ring-1 ring-[#0b332c]/[0.06] shadow-[0_1px_2px_rgba(16,24,40,0.04),0_12px_32px_-16px_rgba(11,51,44,0.18)]';
$ikonSoal = 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z';
$belum = $ujian->reject(fn ($p) => $p->selesai())->count();
@endphp

<div class="space-y-5">
    <section class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-[#135347] via-[#0b332c] to-[#071f1a] text-white p-6">
        <div class="pointer-events-none absolute inset-0 opacity-60" style="background-image: radial-gradient(rgba(255,255,255,0.07) 1px, transparent 1px); background-size: 18px 18px;"></div>
        <div class="pointer-events-none absolute -top-20 -right-10 w-64 h-64 rounded-full bg-orange-400/25 blur-3xl"></div>
        <div class="relative flex items-center gap-4">
            <span class="w-14 h-14 shrink-0 rounded-2xl bg-gradient-to-br from-orange-400 to-rose-500 flex items-center justify-center shadow-lg shadow-black/20">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikonSoal }}"/></svg>
            </span>
            <div class="min-w-0">
                
                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">{{ __('Soal Ujian') }}</h2>
                <p class="text-sm text-white/70">{{ $belum ? __(':n ujian menunggu Anda kerjakan.', ['n' => $belum]) : __('Tidak ada ujian yang menunggu.') }}</p>
            </div>
        </div>
    </section>

    @forelse ($ujian as $p)
    @php $u = $p->ujianHp; @endphp
    <section class="{{ $kartu }} p-5">
        <div class="flex items-start gap-3">
            <span class="w-11 h-11 shrink-0 rounded-2xl flex items-center justify-center {{ $p->selesai() ? 'bg-emerald-50 text-emerald-600' : 'bg-orange-50 text-orange-600' }}">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $p->selesai() ? 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z' : $ikonSoal }}"/></svg>
            </span>
            <div class="flex-1 min-w-0">
                @if ($u->nama_ujian || $u->fan)
                <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-600">{{ collect([$u->nama_ujian, $u->fan])->filter()->implode(' · ') }}</p>
                @endif
                <h3 class="font-extrabold text-slate-800 leading-snug">{{ $u->kitab ?: __('Ujian') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ __(':n soal', ['n' => count($u->butir)]) }} · {{ __(':n poin', ['n' => $u->total]) }}</p>
            </div>
        </div>
        @if ($p->selesai())
        <p class="mt-4 rounded-2xl bg-emerald-50 ring-1 ring-emerald-100 px-4 py-3 text-sm font-semibold text-emerald-800">
            {{ __('Jawaban sudah dikirim') }} · {{ $p->dikirim_at->copy()->timezone('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WIB
        </p>
        @else
        @if ($p->keluar || $p->status === \App\Models\UjianHpPeserta::MENGERJAKAN)
        <p class="mt-4 rounded-2xl bg-rose-50 ring-1 ring-rose-100 px-4 py-3 text-sm text-rose-800">{{ __('Ujian ini pernah dibuka tetapi belum selesai. Jawabannya tidak tersimpan, jadi harus mulai dari awal.') }}</p>
        @endif
        <a href="{{ route('siswa.soal-ujian.kerjakan', $p->id) }}" class="mt-4 flex items-center justify-center gap-2 rounded-2xl bg-[#0b332c] px-5 py-3.5 text-sm font-bold text-white hover:bg-[#135347]">
            {{ __('Buka soal') }}
            <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
        </a>
        @endif
    </section>
    @empty
    <p class="{{ $kartu }} px-5 py-12 text-center text-sm text-slate-400">{{ __('Belum ada soal ujian. Soal muncul di sini setelah dikirim admin.') }}</p>
    @endforelse
</div>
@endsection
