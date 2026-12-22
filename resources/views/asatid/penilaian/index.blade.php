{{-- Akun Asatid > Penilaian: menu Nilai Harian, Ujian Lisan, Nilai Ujian, Tugas Mengoreksi Soal, Catatan (Asatid\PenilaianController@index) --}}
@extends('layouts.asatid')

@section('judul', __('Penilaian'))

@section('content')
@php
$kartu = 'bg-white rounded-3xl ring-1 ring-[#0b332c]/[0.06] shadow-[0_1px_2px_rgba(16,24,40,0.04),0_12px_32px_-16px_rgba(11,51,44,0.18)]';
$kelompok = [
    [
        'judul' => __('Kelas & Pelajaran'),
        'menu'  => [
            ['url' => route('asatid.penilaian.harian'), 'judul' => __('Nilai Harian'), 'ket' => __('Pilih kelas, kitab, lalu santri. Nilai 6 penilaian (total 100).'), 'warna' => 'from-sky-400 to-blue-600', 'cahaya' => 'bg-sky-400/30', 'segera' => false, 'jumlah' => $jumlahNilai, 'satuan' => __('nilai Anda'),
                'ikon' => 'M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10'],
            ['url' => route('asatid.penilaian.lisan'), 'judul' => __('Ujian Lisan'), 'ket' => __('Pilih santri, fan yang diujikan, tanggal, lalu isi nilai tiap pertanyaan.'), 'warna' => 'from-violet-400 to-purple-600', 'cahaya' => 'bg-violet-400/30', 'segera' => false, 'jumlah' => $jumlahLisan, 'satuan' => __('nilai Anda'),
                'ikon' => 'M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z'],
            ['url' => route('asatid.penilaian.ujian.nilai'), 'judul' => __('Nilai Ujian'), 'ket' => __('Pilih ujian & kitab, halaqoh, lalu tulis nilai tiap santri.'), 'warna' => 'from-orange-400 to-rose-500', 'cahaya' => 'bg-orange-400/30', 'segera' => false, 'jumlah' => $jumlahUjian, 'satuan' => __('nilai Anda'),
                'ikon' => 'M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5'],
            ['url' => route('asatid.penilaian.tugas-koreksi'), 'judul' => __('Tugas Mengoreksi Soal'), 'ket' => __('Koreksi jawaban ujian lewat HP yang dikirim admin.'), 'warna' => 'from-emerald-400 to-teal-600', 'cahaya' => 'bg-emerald-400/30', 'segera' => false, 'jumlah' => $jumlahTugas, 'satuan' => __('tugas menunggu'),
                'ikon' => 'M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z'],
        ],
    ],
    [
        'judul' => __('Perilaku & Prestasi'),
        'menu'  => [
            ['url' => route('asatid.penilaian.catatan'), 'judul' => __('Catatan'), 'ket' => __('Catat pencapaian atau pelanggaran santri. Langsung masuk ke admin.'), 'warna' => 'from-rose-400 via-amber-400 to-emerald-500', 'cahaya' => 'bg-amber-400/30', 'segera' => false, 'jumlah' => $jumlah,
                'ikon' => 'M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125'],
        ],
    ],
];
@endphp

<div class="space-y-6">
    {{-- ===== Hero ===== --}}
    <section class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-[#135347] via-[#0b332c] to-[#071f1a] text-white p-6 sm:p-8">
        <div class="pointer-events-none absolute inset-0 opacity-60" style="background-image: radial-gradient(rgba(255,255,255,0.07) 1px, transparent 1px); background-size: 18px 18px;"></div>
        <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-violet-400/25 blur-3xl"></div>
        <div class="relative">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-amber-200/80">{{ __('Penilaian') }}</p>
            <h2 class="mt-1 text-2xl sm:text-3xl font-extrabold tracking-tight">{{ __('Apa yang ingin Anda nilai?') }}</h2>
            <p class="mt-1.5 text-sm text-white/70">{{ __('Semua penilaian yang Anda isi langsung masuk ke admin.') }}</p>
            @if ($bulan)
            <span class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-white/10 ring-1 ring-white/15 px-3 py-1.5 text-xs">
                {{ __('Bulan ajaran aktif') }}: <b>{{ $bulan->nama }}{{ $bulan->tahunAjaran ? ' · ' . __('TA') . ' ' . $bulan->tahunAjaran->nama : '' }}</b>
            </span>
            @endif
        </div>
    </section>

    @foreach ($kelompok as $g)
    <section>
        <h3 class="mb-3 px-1 text-xs font-bold uppercase tracking-wider text-slate-400">{{ $g['judul'] }}</h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($g['menu'] as $m)
            <a href="{{ $m['url'] }}" class="group relative overflow-hidden {{ $kartu }} p-5 hover:-translate-y-1 hover:shadow-[0_24px_48px_-20px_rgba(11,51,44,0.35)] transition-all duration-300">
                <div class="pointer-events-none absolute -top-16 -right-16 w-44 h-44 rounded-full {{ $m['cahaya'] }} blur-3xl opacity-60 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative flex items-start justify-between gap-3">
                    <span class="w-12 h-12 rounded-2xl bg-gradient-to-br {{ $m['warna'] }} text-white flex items-center justify-center shadow-lg shadow-black/10 group-hover:scale-110 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $m['ikon'] }}"/></svg>
                    </span>
                    @if ($m['segera'])
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 bg-slate-100 rounded-full px-2.5 py-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span> {{ __('Segera hadir') }}
                    </span>
                    @else
                    <span class="text-right">
                        <span class="block text-xl font-extrabold text-slate-800 tabular-nums">{{ $m['jumlah'] }}</span>
                        <span class="block text-[10px] text-slate-400">{{ $m['satuan'] ?? __('catatan Anda') }}</span>
                    </span>
                    @endif
                </div>
                <h4 class="relative mt-4 text-lg font-extrabold text-slate-800">{{ $m['judul'] }}</h4>
                <p class="relative mt-1 text-sm text-slate-500">{{ $m['ket'] }}</p>
            </a>
            @endforeach
        </div>
    </section>
    @endforeach
</div>
@endsection
