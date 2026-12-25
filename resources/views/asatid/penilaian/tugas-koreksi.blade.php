{{--
    Akun Asatid > Penilaian > Ujian Akhir > Ujian lewat HP: Tugas Mengoreksi Soal (Asatid\TugasKoreksiController@index).
    Kartu = jawaban satu kelas untuk satu ujian lewat HP, dikirim admin ke ustadz ini. Dikelompokkan per kelas.
    Tugas hilang dari sini setelah nilainya dikirim ke admin. Data: $kelompok = [nama kelas => TugasKoreksi[]].
--}}
@extends('layouts.asatid')

@section('judul', __('Tugas Mengoreksi Soal'))
@section('kembali', route('asatid.penilaian.ujian'))

@section('content')
@php
$kartu = 'bg-white rounded-3xl ring-1 ring-[#0b332c]/[0.06] shadow-[0_1px_2px_rgba(16,24,40,0.04),0_12px_32px_-16px_rgba(11,51,44,0.18)]';
$ikon = 'M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z';
$jumlah = $kelompok->flatten(1)->count();
@endphp

<div class="space-y-6">
    <section class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-[#135347] via-[#0b332c] to-[#071f1a] text-white p-6">
        <div class="pointer-events-none absolute inset-0 opacity-60" style="background-image: radial-gradient(rgba(255,255,255,0.07) 1px, transparent 1px); background-size: 18px 18px;"></div>
        <div class="pointer-events-none absolute -top-20 -right-10 w-64 h-64 rounded-full bg-emerald-400/25 blur-3xl"></div>
        <div class="relative flex items-center gap-4">
            <span class="w-14 h-14 shrink-0 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-600 flex items-center justify-center shadow-lg shadow-black/20">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon }}"/></svg>
            </span>
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-amber-200/80">{{ __('Ujian lewat HP') }}</p>
                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">{{ __('Tugas Mengoreksi Soal') }}</h2>
                <p class="text-sm text-white/70">{{ $jumlah ? __(':n tugas menunggu koreksi Anda.', ['n' => $jumlah]) : __('Tidak ada tugas yang menunggu.') }}</p>
            </div>
        </div>
    </section>

    @forelse ($kelompok as $kelas => $tugas)
    <section>
        <h3 class="mb-3 px-1 flex items-center gap-2 text-sm font-extrabold text-slate-700">
            {{ $kelas }} <span class="rounded-full bg-white ring-1 ring-slate-200 px-2 py-0.5 text-[11px] font-bold text-slate-500">{{ __(':n ujian', ['n' => $tugas->count()]) }}</span>
        </h3>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach ($tugas as $t)
            @php
            $u = $t->ujianHp;
            $persen = $t->peserta_count ? round($t->dikoreksi_count / $t->peserta_count * 100) : 0;
            @endphp
            <a href="{{ route('asatid.penilaian.tugas-koreksi.koreksi', $t->id) }}" class="block {{ $kartu }} p-5 hover:-translate-y-0.5 transition-transform">
                @if ($u->nama_ujian || $u->fan)
                <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-600">{{ collect([$u->nama_ujian, $u->fan])->filter()->implode(' · ') }}</p>
                @endif
                <h4 class="text-lg font-extrabold text-slate-800 leading-snug">{{ $u->kitab ?: __('Ujian') }}</h4>
                <p class="mt-1 text-sm text-slate-500">{{ __(':n soal', ['n' => count($u->butir)]) }} · {{ __(':n poin', ['n' => $u->total]) }}</p>
                <div class="mt-4 h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $persen }}%"></div></div>
                <p class="mt-2 text-sm font-semibold text-slate-600">{{ __(':n dari :total siswa sudah dikoreksi', ['n' => $t->dikoreksi_count, 'total' => $t->peserta_count]) }}</p>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs text-slate-400">{{ __('Dikirim admin') }} {{ $t->dikirim_at?->copy()->timezone('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WIB</p>
                    <span class="rounded-2xl px-4 py-2.5 text-sm font-bold text-white {{ $persen === 100.0 ? 'bg-emerald-600' : 'bg-[#0b332c]' }}">{{ $persen === 100.0 ? __('Kirim nilai ke admin') : ($t->dikoreksi_count ? __('Lanjutkan') : __('Mulai mengoreksi')) }}</span>
                </div>
            </a>
            @endforeach
        </div>
    </section>
    @empty
    <p class="{{ $kartu }} px-5 py-12 text-center text-sm text-slate-400">{{ __('Belum ada tugas. Jawaban siswa muncul di sini setelah dikirim admin.') }}</p>
    @endforelse
</div>
@endsection
