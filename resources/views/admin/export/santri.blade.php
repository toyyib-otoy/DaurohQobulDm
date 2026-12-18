{{-- Dokumen Export Data Santri: semua / per kelas / per kamar.
     Kolom mengikuti centang di jendela Export ($kolom dari AdminSantriController::daftarKolom); "No" selalu paling depan. --}}
@extends('admin.export._dokumen')

@php
    $teks = fn ($nilai) => \App\Support\EksporDokumen::teks($nilai);
    // Lebar kolom dalam persen: No (5) + lebar semua kolom yang dipilih
    $totalLebar = 5 + array_sum(array_column($kolom, 'lebar'));
    $persen = fn ($lebar) => round($lebar / $totalLebar * 100, 1);
@endphp

@section('isi')
@forelse ($grup as $i => $g)
<div class="{{ $i && $pisah ? 'halaman-baru' : '' }}">
    @if ($i === 0 || $pisah)
        @include('admin.export._kop')
    @endif
    @if ($g['judul'])
    <h2 class="grup">{!! $teks($g['judul']) !!} ({{ __(':jumlah santri', ['jumlah' => $g['santri']->count()]) }})</h2>
    @endif
    <table class="data">
        <thead>
            <tr>
                <th style="width: {{ $persen(5) }}%;" class="tengah">{{ __('No') }}</th>
                @foreach ($kolom as $k)
                <th style="width: {{ $persen($k['lebar']) }}%;" @class(['tengah' => $k['tengah'] ?? false])>{{ $k['judul'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($g['santri'] as $n => $s)
            <tr>
                <td class="tengah">{{ $n + 1 }}</td>
                @foreach ($kolom as $kunci => $k)
                    @if ($kunci === 'nama')
                    {{-- Nama + jabatan kamar (huruf kecil) --}}
                    <td>{!! $teks($s->nama_lengkap) !!}@if ($s->kamar_id && $s->jabatan_kamar) <span class="kecil">({{ __(\App\Models\PendaftaranSiswa::JABATAN_KAMAR[$s->jabatan_kamar] ?? '') }})</span>@endif</td>
                    @else
                    <td @class(['tengah' => $k['tengah'] ?? false]) @if ($k['arab'] ?? false) style="text-align: right;" @endif>{!! $teks((string) ($k['isi']($s) ?? '-')) !!}</td>
                    @endif
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@empty
    @include('admin.export._kop')
    <p class="kosong">{{ __('Tidak ada santri yang cocok dengan pilihan ini.') }}</p>
@endforelse
@endsection
