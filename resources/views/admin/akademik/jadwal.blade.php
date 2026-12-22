{{--
    Admin > Akademik > Jadwal Mengajar
    Tampilan: grid (jam × hari), per kelas, per ustadz.

    Seluruh halaman adalah aplikasi Vue #halaman-jadwal (skrip di bawah):
      - data jadwal SEMUA kelas bulan ini dikirim dari server lewat @json (JadwalMengajarController::barisJadwal),
        lalu grid & daftar digambar Vue (v-for). Saringan kelas & pencarian dikerjakan di layar.
      - kotak eror paling atas: ustadz bentrok, kelas dobel, melebihi frekuensi, dll. (dicek dari seluruh jadwal).
        Tidak ada yang ditolak saat menyimpan: semua tetap bisa diletakkan, lalu muncul di kotak ini untuk diperbaiki.
      - kartu jadwal = komponen <kartu-jadwal> (templatenya di <template id="tpl-kartu-jadwal">)
      - geser kartu (drag & drop) -> menu Pindah / Salin / Tukar, langsung tersimpan
      - tombol Pengaturan: Tambah Pelajaran / Hapus Pelajaran / Ganti Ustadz
        (jendela: _jadwal-pengaturan.blade.php, skrip: _jadwal-pengaturan-skrip.blade.php)
      - ikon pensil: jendela Ubah Jadwal untuk satu pelajaran (v-model ke data "form")
--}}
@extends('layouts.admin')

@section('title', __('Jadwal Mengajar'))

@section('content')
@php
use App\Models\Absensi;
use App\Models\JadwalMengajar;
$kartu = 'bg-white rounded-3xl ring-1 ring-[#0b332c]/[0.06] shadow-[0_1px_2px_rgba(16,24,40,0.04),0_12px_32px_-16px_rgba(11,51,44,0.18)]';
$input = 'mt-1 w-full rounded-xl bg-[#f8fbfa] ring-1 ring-slate-200 border-0 px-3 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-emerald-500 outline-none';
$label = 'block text-xs font-semibold text-slate-600';
$hari = JadwalMengajar::HARI;
$tautan = fn (array $ubah) => route('admin.jadwal.index', array_filter(array_merge(['bulan' => $bulan?->id, 'kelas' => $kelasFilter, 'tampilan' => $tampilan], $ubah)));

// ----- Data untuk Vue ($dataJadwal dibuat di controller: semua kelas bulan ini) -----
$dataWaktu = $waktuList->map(fn ($w) => ['id' => $w->id, 'nama' => $w->nama, 'urutan' => $w->urutan, 'jam' => $w->jam_mulai ? $w->jam_mulai . '–' . $w->jam_selesai : null])->values();
$dataKelas = $kelasList->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama])->values();
// Pilihan kitab di form: kitab kurikulum bulan ini (tahun ajaran & bulan ke cocok) ditandai "cocok"
$dataKitab = $kitabList->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama, 'frekuensi' => $k->frekuensi, 'cocok' => $kitabBulanIni->contains($k->id)])->values();
// Daftar ustadz untuk form: dipisah "kosong" / "bentrok" sesuai hari & jam yang dipilih. aktif = false bila akunnya dinonaktifkan
$dataUstadz = $ustadzList->map(fn ($u) => ['id' => $u->id, 'nama' => $u->nama, 'arab' => $u->arab, 'aktif' => $u->aktif])->values();
@endphp

<div id="halaman-jadwal">
<div class="space-y-6 mx-4 md:mx-10 lg:mx-20">
    @include('admin.akademik._flash')

    @if (! $bulan)
    <div class="{{ $kartu }} py-16 px-6 text-center">
        <p class="text-lg font-bold text-slate-700">{{ __('Belum ada bulan ajaran') }}</p>
        <p class="mt-1 text-sm text-slate-500">{{ __('Jadwal mengajar dibuat per bulan ajaran. Buat tahun ajaran dan bulannya dulu.') }}</p>
        <a href="{{ route('admin.tahun-ajaran.index') }}" class="mt-4 inline-flex rounded-xl bg-[#0b332c] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#135347]">{{ __('Buka Tahun & Bulan Ajaran') }}</a>
    </div>
    @else

    {{-- ===== Judul & tombol ===== --}}
    <x-header-admin :label="__('Akademik')" :judul="__('Jadwal Mengajar')"
        :keterangan="__('Bulan ke-:urutan', ['urutan' => $bulan->urutan]) . ' · ' . $bulan->nama . ' · ' . __('TA') . ' ' . $bulan->tahunAjaran?->nama">
        <x-slot:aksi>
                <button type="button" @click="bukaDialog('dialog-ekspor')" class="inline-flex items-center gap-2 rounded-2xl bg-emerald-400 px-4 py-2.5 text-sm font-bold text-[#0b332c] hover:bg-emerald-300 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    {{ __('Export / Cetak') }}
                </button>
                {{-- Pengaturan: Tambah Pelajaran / Hapus Pelajaran / Ganti Ustadz (satu atau banyak sekaligus) --}}
                <button type="button" @click="bukaPengaturan()" class="inline-flex items-center gap-2 rounded-2xl bg-amber-300 px-4 py-2.5 text-sm font-bold text-[#3b2a00] hover:bg-amber-200 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    {{ __('Pengaturan') }}
                </button>
        </x-slot:aksi>
    </x-header-admin>

    {{-- ===== Kotak eror (paling atas): masalah jadwal bulan ini, dicek dari SEMUA kelas =====
         Merah = eror (ustadz bentrok, kelas dobel, melebihi frekuensi). Kuning = perlu dicek.
         Klik pelajarannya = buka jendela Ubah Jadwal. Dibungkus <template>: tidak tampil sebelum Vue siap. --}}
    <template v-if="jadwal.length">
    <section v-if="masalahSemua.length" class="{{ $kartu }} overflow-hidden">
        <div class="px-5 py-4" :class="masalah.eror.length ? 'bg-rose-50' : 'bg-amber-50'">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                <svg class="w-5 h-5 shrink-0" :class="masalah.eror.length ? 'text-rose-600' : 'text-amber-600'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                <h2 class="font-bold text-slate-800">{{ __('Perlu diperbaiki') }}</h2>
                <span v-if="masalah.eror.length" class="rounded-full bg-rose-600 px-2.5 py-0.5 text-xs font-bold text-white" v-text="teks(@js(__(':jumlah eror')), { jumlah: masalah.eror.length })"></span>
                <span v-if="masalah.cek.length" class="rounded-full bg-amber-400 px-2.5 py-0.5 text-xs font-bold text-[#3b2a00]" v-text="teks(@js(__(':jumlah perlu dicek')), { jumlah: masalah.cek.length })"></span>
            </div>
            <p class="mt-1 text-xs text-slate-600">{{ __('Dicek dari seluruh jadwal bulan ini (semua kelas). Klik pelajarannya untuk mengubah, atau pakai tombol Pengaturan.') }}</p>
        </div>
        <ul class="divide-y divide-slate-100">
            <li v-for="g in masalahTampil" :key="g.kunci" class="flex gap-3 px-5 py-3">
                <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full" :class="g.merah ? 'bg-rose-500' : 'bg-amber-400'"></span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm leading-snug">
                        <b :class="g.merah ? 'text-rose-700' : 'text-amber-800'" v-text="g.judul"></b>
                        <span class="text-slate-600" v-text="' · ' + g.ket"></span>
                    </p>
                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                        <button type="button" v-for="c in g.chip.slice(0, 8)" :key="c.j.id" @click="bukaUbah(c.j)" title="{{ __('Ubah pelajaran ini') }}"
                            class="rounded-lg px-2 py-1 text-left text-xs font-semibold ring-1 transition-colors"
                            :class="g.merah ? 'bg-rose-50 text-rose-800 ring-rose-200 hover:bg-rose-100' : 'bg-amber-50 text-amber-900 ring-amber-200 hover:bg-amber-100'"
                            v-text="c.label"></button>
                        <span v-if="g.chip.length > 8" class="self-center text-xs text-slate-400" v-text="teks(@js(__('+:jumlah lagi')), { jumlah: g.chip.length - 8 })"></span>
                        <button type="button" v-if="g.aksi" @click="bukaPengaturan(g.aksi.tab, g.aksi.isi)"
                            class="rounded-lg bg-[#0b332c] px-2.5 py-1 text-xs font-bold text-white hover:bg-[#135347]" v-text="g.aksi.label"></button>
                    </div>
                </div>
            </li>
        </ul>
        <button type="button" v-if="masalahSemua.length > 5" @click="semuaMasalah = !semuaMasalah"
            class="w-full border-t border-slate-100 py-2.5 text-xs font-bold text-emerald-700 hover:bg-emerald-50"
            v-text="semuaMasalah ? @js(__('Ringkas')) : teks(@js(__('Tampilkan semua (:jumlah)')), { jumlah: masalahSemua.length })"></button>
    </section>
    <p v-else class="flex items-center gap-2 rounded-2xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 ring-1 ring-emerald-200">
        <svg class="w-5 h-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ __('Tidak ada eror di jadwal bulan ini.') }}
    </p>
    </template>

    {{-- ===== Periode ===== --}}
    <section class="{{ $kartu }} p-5">
        <div class="flex items-center justify-between gap-3">
            <h2 class="flex items-center gap-2 font-bold text-slate-800">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                {{ __('Periode') }}
            </h2>
            <a href="{{ route('admin.tahun-ajaran.index') }}" class="rounded-xl bg-[#0b332c] px-3 py-2 text-xs font-bold text-white hover:bg-[#135347]">{{ __('Kelola Tahun & Bulan') }}</a>
        </div>
        <form method="GET" class="mt-4 grid sm:grid-cols-2 gap-3">
            <input type="hidden" name="tampilan" value="{{ $tampilan }}">
            <label><span class="{{ $label }}">{{ __('Tahun ajaran') }}</span>
                {{-- Ganti tahun -> buka bulan pertama tahun itu (alamatnya ada di value) --}}
                <select class="{{ $input }}" @change="pindahHalaman">
                    @foreach ($tahunList as $t)
                    <option value="{{ $t->bulan->first() ? route('admin.jadwal.index', ['bulan' => $t->bulan->first()->id, 'tampilan' => $tampilan]) : '' }}" @selected($bulan->tahun_ajaran_id === $t->id)>{{ $t->nama }}{{ $t->is_active ? ' ✓ ' . __('aktif') : '' }}{{ $t->bulan->isEmpty() ? ' ' . __('(belum ada bulan)') : '' }}</option>
                    @endforeach
                </select></label>
            <label><span class="{{ $label }}">{{ __('Bulan ajaran') }}</span>
                <select name="bulan" @change="kirimForm" class="{{ $input }}">
                    @foreach ($tahunList->firstWhere('id', $bulan->tahun_ajaran_id)?->bulan ?? [] as $b)
                    <option value="{{ $b->id }}" @selected($b->id === $bulan->id)>{{ __('Bulan ke-:urutan', ['urutan' => $b->urutan]) }} · {{ $b->nama }}{{ $b->is_active ? ' ✓ ' . __('aktif') : '' }}</option>
                    @endforeach
                </select></label>
        </form>
        <div class="mt-3 rounded-2xl bg-[#f8fbfa] px-4 py-3 text-sm">
            <p>{{ __('Status:') }} <b class="{{ $bulan->is_active ? 'text-emerald-600' : 'text-slate-500' }}">{{ $bulan->is_active ? __('Bulan aktif') : __('Tidak aktif') }}</b>
                @unless ($bulan->is_active)
                <span class="text-xs text-slate-400">· {{ __('jadwal yang tampil di dasbor asatid adalah jadwal bulan aktif') }}</span>
                @endunless
            </p>
            @if ($bulan->tanggal_mulai)
            <p class="text-slate-600">{{ __('Periode:') }} {{ $bulan->periode }} <span class="text-emerald-700">({{ Absensi::hijriyahTampil($bulan->tanggal_mulai->toDateString()) }} – {{ Absensi::hijriyahTampil($bulan->tanggal_selesai->toDateString()) }})</span></p>
            @endif
        </div>
    </section>

    {{-- ===== Cari, kelas, tampilan ===== --}}
    <section class="{{ $kartu }} p-4 flex flex-col lg:flex-row lg:items-center gap-3">
        <label class="flex-1 flex items-center gap-2 rounded-xl bg-[#f8fbfa] ring-1 ring-slate-200 px-3 focus-within:ring-2 focus-within:ring-emerald-500">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
            <input type="search" v-model.trim="cari" placeholder="{{ __('Cari jadwal (kitab, ustadz, kelas)…') }}" class="flex-1 bg-transparent border-0 py-2.5 text-sm outline-none focus:ring-0">
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-600">{{ __('Kelas:') }}
            <select @change="pindahHalaman" class="min-w-0 flex-1 lg:flex-none rounded-xl bg-[#f8fbfa] ring-1 ring-slate-200 border-0 px-3 py-2.5 text-sm">
                <option value="{{ $tautan(['kelas' => null]) }}">{{ __('Semua Kelas') }}</option>
                @foreach ($kelasList as $k)<option value="{{ $tautan(['kelas' => $k->id]) }}" @selected((string) $kelasFilter === (string) $k->id)>{{ $k->nama }}</option>@endforeach
            </select></label>
        <div class="flex flex-wrap gap-1.5">
            @foreach (['grid' => __('Grid'), 'kelas' => __('Per Kelas'), 'ustadz' => __('Per Ustadz')] as $kode => $nama)
            <a href="{{ $tautan(['tampilan' => $kode]) }}" class="flex-1 lg:flex-none text-center whitespace-nowrap rounded-xl px-3 sm:px-4 py-2.5 text-sm font-semibold transition-colors {{ $tampilan === $kode ? 'bg-[#0b332c] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">{{ $nama }}</a>
            @endforeach
        </div>
    </section>

    @if ($waktuList->isEmpty())
    <div class="{{ $kartu }} p-6 text-center text-sm text-slate-500">{{ __('Belum ada jam pelajaran. Tambahkan di') }} <a href="{{ route('admin.master-data.index', ['tab' => 'waktu-pelajaran']) }}" class="font-semibold text-emerald-700 hover:underline">{{ __('Master Data › Waktu Pelajaran') }}</a>.</div>
    @endif

    {{-- ===== Tampilan GRID (digambar Vue dari data) ===== --}}
    @if ($tampilan === 'grid' && $waktuList->isNotEmpty())
    <p class="mb-5 hidden lg:flex items-center gap-2 px-1 text-xs text-slate-500">
        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9h16.5m-16.5 6.75h16.5"/></svg>
        <span>{{ __('Geser kartu ke hari/jam lain, lalu pilih') }} <b>{{ __('Pindah') }}</b> {{ __('atau') }} <b>{{ __('Salin') }}</b>. {{ __('Bila tempat itu sudah berisi pelajaran kelas yang sama, pilih') }} <b>{{ __('Tukar') }}</b>. {{ __('Langsung tersimpan.') }} {{ __('Klik ikon pensil untuk mengubah isi jadwal.') }}</span>
    </p>
    {{-- ===== HP (di bawah lg): pilih hari, lalu daftar jam pelajaran hari itu ===== --}}
    <div class="lg:hidden space-y-3">
        <p class="px-1 text-xs text-slate-500">{{ __('Ketuk jadwal untuk mengubah, atau ketuk slot kosong untuk menambah.') }}</p>
        {{-- Deretan hari (bisa digeser ke samping) --}}
        <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1">
            <button type="button" v-for="(namaHari, nomor) in hari" :key="nomor" @click="hariDipilih = Number(nomor)"
                class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition-colors"
                :class="hariDipilih === Number(nomor) ? 'bg-[#0b332c] text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200'"
                v-text="namaHari"></button>
        </div>
        {{-- Satu kartu = satu jam pelajaran di hari terpilih --}}
        <article v-for="w in waktu" :key="w.id" class="rounded-2xl bg-white p-4 ring-1 ring-slate-200/80 shadow-[0_1px_2px_rgba(16,24,40,0.04)] flex gap-3">
            <div class="w-16 shrink-0 self-start rounded-xl bg-emerald-50 text-emerald-700 px-2 py-2 text-center">
                <p class="text-xs font-bold leading-tight" v-text="w.nama"></p>
                <p v-if="w.jam" class="mt-0.5 text-[10px] tabular-nums" v-text="w.jam.split('–')[0]"></p>
            </div>
            <div class="min-w-0 flex-1 space-y-2">
                {{-- Ketuk jadwal = buka form ubah (sama seperti ikon pensil di grid) --}}
                <button type="button" v-for="j in isiSlot(hariDipilih, w.id)" :key="j.id" @click="bukaUbah(j)"
                    class="block w-full rounded-xl px-3 py-2 text-left ring-1" :class="[warnaKartu(j)[0], { 'ring-2 ring-rose-500': pesanBentrok[j.id], 'ring-2 ring-amber-400': !pesanBentrok[j.id] && pesanCek[j.id] }]">
                    <span class="block text-sm font-bold leading-tight" :class="warnaKartu(j)[1]" v-text="j.kitab || @js(__('Tanpa kitab'))"></span>
                    <span class="mt-0.5 block text-[11px] font-semibold text-slate-700" v-text="j.kelas"></span>
                    <span class="mt-0.5 block text-xs" :class="j.ustadz ? 'text-slate-600' : 'text-amber-600'" v-text="j.ustadz || @js(__('Ustadz belum ditentukan'))"></span>
                    <span v-if="j.ustadz_arab" dir="rtl" lang="ar" class="block text-right text-sm text-slate-600" v-text="j.ustadz_arab"></span>
                    <span v-if="pesanBentrok[j.id]" class="mt-0.5 block text-[10px] text-rose-600" v-text="pesanBentrok[j.id]"></span>
                    <span v-else-if="pesanCek[j.id]" class="mt-0.5 block text-[10px] text-amber-700" v-text="pesanCek[j.id]"></span>
                </button>
                {{-- Ketuk slot = buka Pengaturan > Tambah Pelajaran untuk hari & jam ini --}}
                <button type="button" @click="bukaTambah(hariDipilih, w.id)"
                    class="w-full rounded-xl border border-dashed border-slate-200 py-2 text-xs text-slate-400 hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-600"
                    v-text="isiSlot(hariDipilih, w.id).length ? '+' : @js(__('Kosong'))"></button>
            </div>
        </article>
    </div>

    {{-- Laptop: grid jam × hari --}}
    <section class="{{ $kartu }} overflow-x-auto hidden lg:block">
        {{-- table-fixed: semua kolom hari sama lebar, sel berbentuk agak kotak --}}
        <table class="w-full min-w-[1040px] table-fixed border-collapse text-sm">
            <thead>
                <tr class="bg-[#f8fbfa]">
                    <th class="w-32 px-3 py-3 text-left font-bold text-slate-700">{{ __('Waktu') }}</th>
                    <th v-for="(namaHari, nomor) in hari" :key="nomor" class="px-2 py-3 font-bold text-slate-700" v-text="namaHari"></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="w in waktu" :key="w.id" class="border-t border-slate-100 align-top">
                    <td class="px-3 py-3">
                        <p class="font-bold text-slate-700" v-text="w.nama"></p>
                        <p v-if="w.jam" class="text-[11px] text-slate-400 tabular-nums" v-text="w.jam"></p>
                    </td>
                    {{-- Satu sel = satu slot (hari + jam). Kartu bisa dijatuhkan di sini. --}}
                    <td v-for="(namaHari, nomor) in hari" :key="nomor"
                        class="p-2 border-l border-slate-100 transition-colors" :class="{ 'bg-emerald-50': sorot === nomor + '-' + w.id }"
                        @dragover.prevent="sorot = nomor + '-' + w.id" @dragleave="sorot = null" @drop.prevent="lepas(Number(nomor), w.id, $event)">
                        {{-- Tinggi minimum 112px; tombol "+" mengisi sisa ruang (sel kosong = kotak penuh) --}}
                        <div class="flex min-h-28 flex-col gap-3">
                            <kartu-jadwal v-for="j in isiSlot(Number(nomor), w.id)" :key="j.id" :j="j"
                                :bentrok="pesanBentrok[j.id]" :cek="pesanCek[j.id]"
                                @ubah="bukaUbah" @seret="seret = j" @selesai-seret="seret = null; sorot = null"></kartu-jadwal>
                            <button type="button" @click="bukaTambah(Number(nomor), w.id)"
                                class="w-full flex-1 min-h-7 rounded-xl border border-dashed border-slate-200 text-[11px] text-slate-300 hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-600 transition-colors"
                                v-text="isiSlot(Number(nomor), w.id).length ? '+' : @js(__('Kosong'))"></button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </section>

    {{-- Menu kecil saat kartu dilepas di slot lain: Pindah / Salin (langsung tersimpan) / batal --}}
    {{-- Dibungkus <template>: isinya tidak tampil sebelum Vue siap (jangan pakai style="display:none" + :style, keduanya bertabrakan) --}}
    <template v-if="tawaran">
    <div :style="{ left: tawaran.x + 'px', top: tawaran.y + 'px' }"
        class="fixed z-50 w-56 -translate-x-1/2 rounded-2xl bg-white p-2 shadow-2xl shadow-[#0b332c]/30 ring-1 ring-slate-200">
        <div class="flex items-start justify-between gap-2 px-2 pb-2 pt-1">
            <p class="text-xs text-slate-500">
                <b class="block text-slate-700" v-text="tawaran.j.kitab || @js(__('Tanpa kitab'))"></b>
                <span v-text="'→ ' + hari[tawaran.hari] + ', ' + namaWaktu(tawaran.waktu)"></span>
            </p>
            <button type="button" @click="tawaran = null" title="{{ __('Batal') }}" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        {{-- Tukar: hanya bila slot tujuan berisi pelajaran kelas yang sama --}}
        <button v-if="tawaran.pasangan" type="button" @click="kirimGeser('tukar')" :disabled="menyimpan"
            class="mb-1.5 w-full rounded-xl bg-amber-400 px-3 py-2 text-left text-sm font-bold text-[#0b332c] hover:bg-amber-300 disabled:opacity-50">
            <span class="block">⇄ {{ __('Tukar') }}</span>
            <span class="block truncate text-[11px] font-semibold opacity-80" v-text="@js(__('dengan')) + ' ' + (tawaran.pasangan.kitab || @js(__('Tanpa kitab'))) + (tawaran.pasangan.ustadz ? ' · ' + tawaran.pasangan.ustadz : '')"></span>
        </button>
        <div class="grid grid-cols-2 gap-1.5">
            <button type="button" @click="kirimGeser('pindah')" :disabled="menyimpan"
                class="rounded-xl bg-[#0b332c] px-3 py-2 text-sm font-bold text-white hover:bg-[#135347] disabled:opacity-50">{{ __('Pindah') }}</button>
            <button type="button" @click="kirimGeser('salin')" :disabled="menyimpan"
                class="rounded-xl bg-sky-400 px-3 py-2 text-sm font-bold text-[#0b332c] hover:bg-sky-300 disabled:opacity-50">{{ __('Salin') }}</button>
        </div>
    </div>
    </template>
    @endif

    {{-- ===== Tampilan PER KELAS / PER USTADZ (digambar Vue dari data) ===== --}}
    @if ($tampilan !== 'grid')
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
        <section v-for="g in kelompok" :key="g.kunci" class="{{ $kartu }} p-5">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-2xl flex items-center justify-center text-sm font-extrabold text-white" :class="g.latar" v-text="g.singkat"></span>
                <div class="min-w-0 flex-1">
                    <h3 class="font-bold text-slate-800 truncate" v-text="g.judul"></h3>
                    <p v-if="g.judulArab" dir="rtl" lang="ar" class="text-sm text-slate-500 truncate" v-text="g.judulArab"></p>
                    <p class="text-xs text-slate-400" v-text="g.daftar.length + ' ' + @js(__('jam / minggu'))"></p>
                </div>
            </div>
            <div class="mt-4 space-y-1.5">
                <kartu-jadwal v-for="j in g.daftar" :key="j.id" :j="j" lengkap :bentrok="pesanBentrok[j.id]" :cek="pesanCek[j.id]" @ubah="bukaUbah"></kartu-jadwal>
            </div>
        </section>
        <div v-if="!kelompok.length" class="{{ $kartu }} md:col-span-2 xl:col-span-3 py-12 text-center text-sm text-slate-500"
            v-text="jadwalKelas.length ? @js(__('Tidak ada jadwal yang cocok dengan pencarian.')) : (kelasFilter ? @js(__('Kelas ini belum punya jadwal di bulan ini.')) : @js(__('Belum ada jadwal di bulan ini.')))"></div>
    </div>
    @endif
    @endif
</div>

@if ($bulan)
{{-- ===== Dialog Ubah Jadwal (ikon pensil di kartu / klik pelajaran di kotak eror). Isian memakai v-model ke data "form".
     Pelajaran baru ditambahkan lewat Pengaturan > Tambah Pelajaran.
     Bentrok ustadz, kelas dobel, dan melebihi frekuensi TIDAK ditolak: diberi tanda merah di sini, lalu muncul di kotak eror. --}}
<dialog id="dialog-jadwal" ref="dialog-jadwal" class="dialog-akademik" @click.self="tutupDialog">
    <form method="POST" :action="alamatUbah.replace('__ID__', form.id)" class="p-5 sm:p-6 space-y-4">
        @csrf
        <input type="hidden" name="_method" value="PUT">
        <input type="hidden" name="bulan_ajaran_id" value="{{ $bulan->id }}">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-extrabold text-slate-800">{{ __('Ubah Jadwal') }}</h2>
            <button type="button" @click="tutupDialog" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <p class="text-xs text-slate-500">{{ __('Bulan ke-:urutan', ['urutan' => $bulan->urutan]) }} · {{ $bulan->nama }} · {{ __('TA') }} {{ $bulan->tahunAjaran?->nama }}</p>
        <div class="grid grid-cols-2 gap-3">
            <label><span class="{{ $label }}">{{ __('Hari *') }}</span>
                <select name="hari" v-model="form.hari" required class="{{ $input }}">@foreach ($hari as $n => $h)<option value="{{ $n }}">{{ __($h) }}</option>@endforeach</select></label>
            <label><span class="{{ $label }}">{{ __('Jam pelajaran *') }}</span>
                <select name="waktu_pelajaran_id" v-model="form.waktu_pelajaran_id" required class="{{ $input }}">@foreach ($waktuList as $w)<option value="{{ $w->id }}">{{ $w->nama }}{{ $w->jam_mulai ? ' (' . $w->jam_mulai . ')' : '' }}</option>@endforeach</select></label>
            <label class="col-span-2"><span class="{{ $label }}">{{ __('Kelas *') }}</span>
                <select name="kelas_id" v-model="form.kelas_id" required class="{{ $input }}"><option value="">{{ __('Pilih kelas…') }}</option>@foreach ($kelasList as $k)<option value="{{ $k->id }}">{{ $k->nama }}</option>@endforeach</select></label>
            <label class="col-span-2"><span class="{{ $label }}">{{ __('Kitab') }}</span>
                <select name="kitab_id" v-model="form.kitab_id" class="{{ $input }}">
                    <option value="">{{ __('— Tanpa kitab —') }}</option>
                    {{-- Semua kitab bisa dipilih; yang jatahnya di kelas ini sudah habis ditandai "penuh" --}}
                    <optgroup label="{{ __('Kurikulum bulan ini') }}">
                        <option v-for="k in kitabKurikulum" :key="k.id" :value="String(k.id)" v-text="labelKitab(k, form.kelas_id, form.id)"></option>
                    </optgroup>
                    <optgroup v-if="kitabLain.length" label="{{ __('Kitab lain') }}">
                        <option v-for="k in kitabLain" :key="k.id" :value="String(k.id)" v-text="labelKitab(k, form.kelas_id, form.id)"></option>
                    </optgroup>
                    {{-- Kitab lama yang sudah nonaktif: tetap jadi pilihan supaya tidak terhapus diam-diam saat disimpan --}}
                    <option v-if="form.kitabLama" :value="form.kitabLama.id" v-text="form.kitabLama.nama + ' (' + @js(__('nonaktif')) + ')'"></option>
                </select>
                <span v-if="pesanKitabForm" class="mt-1 block text-[11px] font-semibold text-rose-600" v-text="pesanKitabForm"></span>
            </label>
            <label class="col-span-2"><span class="{{ $label }}">{{ __('Ustadz') }} <span class="font-normal text-slate-400">{{ __('(akun asatid yang diterima)') }}</span></span>
                <select name="user_id" v-model="form.user_id" class="{{ $input }}">
                    <option value="">{{ __('— Belum ditentukan —') }}</option>
                    {{-- Ustadz yang kosong di hari & jam yang dipilih --}}
                    <optgroup :label="@js(__('Kosong di')) + ' ' + namaSlotForm">
                        <option v-for="u in ustadzKosong" :key="u.id" :value="String(u.id)" v-text="labelUstadz(u)"></option>
                    </optgroup>
                    {{-- Ustadz yang sudah mengajar kelas lain di jam itu: tetap bisa dipilih (jadi bentrok, muncul di kotak eror) --}}
                    <optgroup v-if="ustadzTerisi.length" label="{{ __('Sudah mengajar di jam ini (bentrok, tetap bisa dipilih)') }}">
                        <option v-for="u in ustadzTerisi" :key="u.id" :value="String(u.id)" v-text="labelUstadz(u) + ' — ' + @js(__('mengajar')) + ' ' + ustadzSibuk[u.id]"></option>
                    </optgroup>
                </select>
                <span v-if="form.user_id && ustadzSibuk[form.user_id]" class="mt-1 block text-[11px] font-semibold text-rose-600"
                    v-text="teks(@js(__('Bentrok: ustadz ini sudah mengajar kelas :kelas di jam ini. Tetap bisa disimpan, nanti muncul di kotak eror.')), { kelas: ustadzSibuk[form.user_id] })"></span>
                <span v-if="form.ustadzLama" class="mt-1 block text-[11px] font-semibold text-amber-700"
                    v-text="teks(@js(__('Ustadz lama (:nama) bukan akun asatid lagi. Pilih ustadz lain.')), { nama: form.ustadzLama })"></span>
                @if ($ustadzList->isEmpty())<span class="mt-1 block text-[11px] text-amber-700">{{ __('Belum ada asatid yang diterima di Manajemen Data › Data Asatid.') }}</span>@endif
            </label>
            {{-- Jam tujuan sudah berisi pelajaran kelas yang sama: pilih Tukar (keduanya bertukar tempat) --}}
            <label v-if="pasanganForm" class="col-span-2 flex items-start gap-2.5 rounded-xl bg-amber-50 p-3 ring-1 ring-amber-200 cursor-pointer">
                <input type="checkbox" name="tukar" value="1" v-model="form.tukar" class="mt-0.5 h-4 w-4 accent-amber-600">
                <span class="text-xs text-amber-900">
                    <b class="block" v-text="@js(__('Tukar dengan')) + ' ' + (pasanganForm.kitab || @js(__('Tanpa kitab'))) + (pasanganForm.ustadz ? ' · ' + pasanganForm.ustadz : '')"></b>
                    <span v-text="form.tukar ? @js(__('Pelajaran itu pindah ke hari & jam lama jadwal ini.')) : @js(__('Jam ini sudah ada pelajaran kelas yang sama. Centang untuk menukar. Tanpa centang, kelas ini jadi dobel di jam itu (tetap bisa disimpan, muncul di kotak eror).'))"></span>
                </span>
            </label>
            {{-- Kelas sudah punya pelajaran lain di hari & jam pilihan (tidak ditukar) --}}
            <p v-if="formDobel" class="col-span-2 rounded-xl bg-rose-50 p-3 text-xs font-semibold text-rose-700 ring-1 ring-rose-200"
                v-text="teks(@js(__('Kelas dobel: kelas ini sudah ada pelajaran :kitab di jam ini. Tetap bisa disimpan, nanti muncul di kotak eror.')), { kitab: formDobel.kitab || @js(__('Tanpa kitab')) })"></p>
            <label class="col-span-2"><span class="{{ $label }}">{{ __('Catatan') }}</span>
                <input name="catatan" v-model="form.catatan" maxlength="255" class="{{ $input }}"></label>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
            <button type="button" @click="hapusDariUbah" :disabled="menyimpan"
                class="mr-auto inline-flex items-center gap-1.5 rounded-xl px-3 py-2.5 text-sm font-semibold text-rose-600 hover:bg-rose-50 disabled:opacity-50">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                {{ __('Hapus jadwal ini') }}
            </button>
            <button type="button" @click="tutupDialog" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50">{{ __('Batal') }}</button>
            <button class="rounded-xl bg-[#0b332c] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#135347]">{{ __('Simpan') }}</button>
        </div>
    </form>
</dialog>

{{-- ===== Dialog export / cetak jadwal ===== --}}
<dialog id="dialog-ekspor" ref="dialog-ekspor" class="dialog-akademik" @click.self="tutupDialog">
    <div class="p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-extrabold text-slate-800">{{ __('Export / Cetak Jadwal') }}</h2>
            <button type="button" @click="tutupDialog" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <p class="text-sm text-slate-500">{{ __('Periode:') }} <b>{{ $bulan->nama }}</b></p>
        <label class="block"><span class="{{ $label }}">{{ __('Susun jadwal') }}</span>
            <select v-model="ekspor.kelompok" class="{{ $input }}">
                <option value="semua">{{ __('Semua dalam satu tabel') }}</option>
                <option value="kelas">{{ __('Per kelas') }}</option>
                <option value="ustadz">{{ __('Per ustadz') }}</option>
            </select></label>
        <label class="block"><span class="{{ $label }}">{{ __('Kelas') }}</span>
            <select v-model="ekspor.kelas" class="{{ $input }}">
                <option value="">{{ __('Semua kelas') }}</option>
                @foreach ($kelasList as $k)<option value="{{ $k->id }}">{{ $k->nama }}</option>@endforeach
            </select></label>
        <label v-if="ekspor.kelompok === 'ustadz'" class="block"><span class="{{ $label }}">{{ __('Ustadz') }}</span>
            <select v-model="ekspor.ustadz" class="{{ $input }}">
                <option value="">{{ __('Semua ustadz') }}</option>
                @foreach ($ustadzList as $u)<option value="{{ $u->id }}">{{ $u->nama }}</option>@endforeach
            </select></label>
        <label v-if="ekspor.kelompok !== 'semua'" class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
            <input type="checkbox" v-model="ekspor.pisah" class="accent-emerald-600"> {{ __('Setiap kelompok mulai di halaman baru') }}
        </label>
        <div class="grid grid-cols-3 gap-2 pt-2">
            <button type="button" @click="jalankanEkspor('cetak')" class="rounded-xl bg-emerald-600 px-3 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">{{ __('Print') }}</button>
            <button type="button" @click="jalankanEkspor('pdf')" class="rounded-xl bg-rose-600 px-3 py-2.5 text-sm font-bold text-white hover:bg-rose-700">PDF</button>
            <button type="button" @click="jalankanEkspor('word')" class="rounded-xl bg-sky-600 px-3 py-2.5 text-sm font-bold text-white hover:bg-sky-700">Word</button>
        </div>
    </div>
</dialog>

{{-- ===== Dialog Pengaturan: Tambah Pelajaran / Hapus Pelajaran / Ganti Ustadz (skrip: _jadwal-pengaturan-skrip) ===== --}}
@include('admin.akademik._jadwal-pengaturan')
@endif
</div>

{{-- ===== Template komponen <kartu-jadwal> (dibaca Vue, tidak tampil sendiri) =====
     props: j (data jadwal), lengkap (tampilkan hari & jam), bentrok (pesan eror: bentrok / kelas dobel / melebihi frekuensi),
            cek (pesan kuning: akun ustadz nonaktif / bukan kurikulum bulan ini) --}}
<template id="tpl-kartu-jadwal">
    <div class="group relative rounded-xl px-2.5 py-2 ring-1 transition hover:shadow-md cursor-grab active:cursor-grabbing"
        :class="[warna[0], { 'ring-2 ring-rose-500 animate-pulse': bentrok, 'ring-2 ring-amber-400': !bentrok && cek }]"
        :title="bentrok || cek || ''" :draggable="!lengkap" @dragstart="$emit('seret')" @dragend="$emit('selesai-seret')">
        <div class="absolute right-1 top-1 flex gap-0.5 opacity-70 group-hover:opacity-100 transition-opacity">
            <button type="button" title="{{ __('Ubah jadwal') }}" @click="$emit('ubah', j)"
                class="rounded-md bg-white/90 p-1 text-slate-500 ring-1 ring-slate-200 hover:text-sky-600">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
            </button>
            <form method="POST" :action="alamatHapus" @submit="konfirmasi" data-konfirmasi="{{ __('Hapus jadwal ini?') }}">
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <input type="hidden" name="_method" value="DELETE">
                <button title="{{ __('Hapus') }}" class="rounded-md bg-white/90 p-1 text-slate-500 ring-1 ring-slate-200 hover:text-rose-600">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </form>
        </div>
        <p v-if="lengkap" class="text-[10px] font-bold uppercase tracking-wider text-slate-400" v-text="namaHari + ' · ' + namaWaktu"></p>
        <p class="pr-10 text-sm font-bold leading-tight mb-2" :class="warna[1]" v-text="j.kitab || @js(__('Tanpa kitab'))"></p>
        <p class="mt-0.5 text-sm leading-tight" :class="[j.ustadz ? 'text-slate-600' : 'text-amber-600', j.ustadz_arab ? '' : 'mb-1']" v-text="j.ustadz || @js(__('Ustadz belum ditentukan'))"></p>
        <p v-if="j.ustadz_arab" dir="rtl" lang="ar" class="text-[15px] leading-snug text-slate-600 mb-1" v-text="j.ustadz_arab"></p>
        <div class="mt-1 flex items-center justify-between gap-1">
            <span class="truncate text-[11px] font-semibold text-slate-700" v-text="j.kelas"></span>
            <span v-if="j.inisial" class="shrink-0 text-[9px] font-bold text-slate-400" v-text="j.inisial"></span>
        </div>
        <p v-if="j.catatan" class="mt-0.5 text-[10px] italic text-slate-500" v-text="j.catatan"></p>
        <p v-if="bentrok" class="mt-1 text-[10px] font-semibold leading-tight text-rose-600" v-text="bentrok"></p>
        <p v-else-if="cek" class="mt-1 text-[10px] font-semibold leading-tight text-amber-700" v-text="cek"></p>
    </div>
</template>
@endsection

@push('styles')
@include('admin.akademik._dialog-style')
@endpush

@push('scripts')
@if ($bulan)
@include('admin.akademik._jadwal-pengaturan-skrip')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const HARI = @json(array_map(fn ($h) => __($h), $hari));         // { 1: 'Senin', ... 7: 'Ahad' }
        const WAKTU = @json($dataWaktu);   // jam pelajaran
        const KELAS = @json($dataKelas);
        const KITAB = @json($dataKitab);
        const USTADZ = @json($dataUstadz);
        const ALAMAT_HAPUS = @json(route('admin.jadwal.destroy', '__ID__'));
        const ALAMAT_GESER = @json(route('admin.jadwal.geser', '__ID__')); // Pindah / Salin / Tukar kartu (langsung tersimpan)
        const CSRF = @json(csrf_token());
        // Warna kartu per kelas: [latar kartu, warna teks judul, warna lingkaran]
        const WARNA = [
            ['bg-sky-50 ring-sky-200', 'text-sky-800', 'bg-sky-500'],
            ['bg-emerald-50 ring-emerald-200', 'text-emerald-800', 'bg-emerald-500'],
            ['bg-violet-50 ring-violet-200', 'text-violet-800', 'bg-violet-500'],
            ['bg-amber-50 ring-amber-200', 'text-amber-800', 'bg-amber-500'],
            ['bg-rose-50 ring-rose-200', 'text-rose-800', 'bg-rose-500'],
            ['bg-teal-50 ring-teal-200', 'text-teal-800', 'bg-teal-500'],
        ];
        // Isi jendela Ubah Jadwal. ustadzLama / kitabLama: ustadz / kitab lama yang tidak ada lagi di daftar pilihan
        const kosongkanForm = () => ({ id: null, hari: '1', waktu_pelajaran_id: String(WAKTU[0]?.id ?? ''), kelas_id: '', kitab_id: '', user_id: '', catatan: '', tukar: false, ustadzLama: '', kitabLama: null });
        const urutWaktu = (id) => WAKTU.find((w) => w.id === id)?.urutan ?? 0;
        // Urutan pelajaran: hari -> jam -> kelas
        const urutJadwal = (a, b) => a.hari - b.hari || urutWaktu(a.waktu) - urutWaktu(b.waktu) || a.warna - b.warna || a.kelas_id - b.kelas_id;
        // Kelompokkan daftar pelajaran -> [[...], [...]]. kunci(j) = null: pelajaran itu tidak ikut.
        const kelompokkan = (daftar, kunci) => {
            const hasil = {};
            daftar.forEach((j) => {
                const k = kunci(j);
                if (k === null) return;
                if (!hasil[k]) hasil[k] = [];
                hasil[k].push(j);
            });
            return Object.values(hasil);
        };
        const TANPA_KITAB = @js(__('Tanpa kitab'));
        const BELUM_USTADZ = @js(__('Belum ada ustadz'));

        const app = Vue.createApp({
            // Jendela Pengaturan (Tambah Pelajaran / Hapus Pelajaran / Ganti Ustadz): _jadwal-pengaturan-skrip.blade.php
            mixins: [JADWAL_PENGATURAN({
                HARI, WAKTU, KELAS, KITAB, USTADZ, CSRF, urutJadwal,
                BULAN: @json($bulan->id),
                KELAS_FILTER: @json($kelasFilter),
                ALAMAT: {
                    tambah: @json(route('admin.jadwal.store')),
                    hapus: @json(route('admin.jadwal.hapus-banyak')),
                    ganti: @json(route('admin.jadwal.ganti-ustadz')),
                },
            })],
            data() {
                return {
                    hari: HARI,
                    waktu: WAKTU,
                    jadwal: @json($dataJadwal), // SEMUA kelas bulan ini (saringan kelas dikerjakan di layar)
                    tampilan: @json($tampilan),
                    kelasFilter: @json($kelasFilter),
                    cari: '',
                    // Hari yang dipilih di HP: hari ini (Ahad = 7) bila ada, kalau tidak hari pertama
                    hariDipilih: HARI[new Date().getDay() || 7] ? (new Date().getDay() || 7) : Number(Object.keys(HARI)[0]),
                    seret: null,        // kartu yang sedang digeser
                    sorot: null,        // slot "hari-jam" yang sedang dilewati kartu
                    tawaran: null,      // menu Pindah/Salin: { j, hari, waktu, x, y }
                    menyimpan: false,   // sedang mengirim ke server
                    semuaMasalah: false, // kotak eror: tampilkan semua (bukan 5 pertama)
                    form: kosongkanForm(),
                    alamatUbah: @json(route('admin.jadwal.update', '__ID__')),
                    // Pilihan Export: awalnya mengikuti tampilan dan kelas yang sedang dibuka
                    ekspor: { kelompok: @json($tampilan === 'grid' ? 'semua' : $tampilan), kelas: @json((string) $kelasFilter), ustadz: '', pisah: true },
                };
            },
            computed: {
                // Jadwal kelas yang sedang dibuka (saringan Kelas). Tanpa saringan: semua kelas.
                jadwalKelas() {
                    if (!this.kelasFilter) return this.jadwal;
                    return this.jadwal.filter((j) => String(j.kelas_id) === String(this.kelasFilter));
                },
                // ... yang cocok dengan kata pencarian
                jadwalTampil() {
                    const kata = this.cari.toLowerCase();
                    if (!kata) return this.jadwalKelas;
                    return this.jadwalKelas.filter((j) =>
                        [j.kitab, j.ustadz, j.ustadz_arab, j.kelas, j.catatan, HARI[j.hari], WAKTU.find((w) => w.id === j.waktu)?.nama]
                            .join(' ').toLowerCase().includes(kata));
                },
                /*
                 * Kotak eror: masalah jadwal bulan ini, dicek dari SEMUA kelas (tidak ikut saringan & pencarian).
                 *   eror (merah) : ustadz bentrok, kelas dobel, kitab melebihi frekuensi
                 *   cek (kuning) : belum ada ustadz, akun ustadz nonaktif / bukan asatid lagi, kitab bukan kurikulum bulan ini
                 * Tiap kelompok: { kunci, merah, judul, ket, chip: [{ j, label }], aksi? }
                 * perJadwal / perJadwalCek: { idJadwal: 'pesan singkat' } untuk tanda di kartu.
                 */
                masalah() {
                    const urut = [...this.jadwal].sort(urutJadwal);
                    const bentrok = [];
                    const dobel = [];
                    const lebih = [];
                    const cek = [];
                    const perJadwal = {};
                    const perJadwalCek = {};
                    const tandai = (daftar, pesan, tempat) => daftar.forEach((j) => { if (!tempat[j.id]) tempat[j.id] = pesan; });

                    // Satu hari & jam: satu ustadz di dua kelas, atau satu kelas dengan dua pelajaran
                    kelompokkan(urut, (j) => j.hari + '-' + j.waktu).forEach((isi) => {
                        const slot = this.namaSlot(isi[0]);
                        kelompokkan(isi, (j) => j.user_id || null).forEach((daftar) => {
                            if (daftar.length < 2) return;
                            bentrok.push({
                                kunci: 'u' + daftar[0].id, merah: true, judul: @js(__('Ustadz bentrok')),
                                ket: this.teks(@js(__(':ustadz mengajar :jumlah kelas sekaligus di :slot')), { ustadz: daftar[0].ustadz || '?', jumlah: daftar.length, slot }),
                                chip: daftar.map((j) => ({ j, label: j.kelas + ' · ' + (j.kitab || TANPA_KITAB) })),
                            });
                            tandai(daftar, this.teks(@js(__('Ustadz bentrok: mengajar :jumlah kelas di jam ini')), { jumlah: daftar.length }), perJadwal);
                        });
                        kelompokkan(isi, (j) => j.kelas_id).forEach((daftar) => {
                            if (daftar.length < 2) return;
                            dobel.push({
                                kunci: 'k' + daftar[0].id, merah: true, judul: @js(__('Kelas dobel')),
                                ket: this.teks(@js(__('Kelas :kelas punya :jumlah pelajaran di :slot')), { kelas: daftar[0].kelas, jumlah: daftar.length, slot }),
                                chip: daftar.map((j) => ({ j, label: (j.kitab || TANPA_KITAB) + ' · ' + (j.ustadz || BELUM_USTADZ) })),
                            });
                            tandai(daftar, this.teks(@js(__('Kelas dobel: :jumlah pelajaran di jam ini')), { jumlah: daftar.length }), perJadwal);
                        });
                    });
                    // Satu kitab di satu kelas lebih sering dari frekuensinya (kali seminggu)
                    kelompokkan(urut, (j) => (j.kitab_id ? j.kelas_id + '-' + j.kitab_id : null)).forEach((daftar) => {
                        const batas = daftar[0].frekuensi;
                        if (!batas || daftar.length <= batas) return;
                        lebih.push({
                            kunci: 'f' + daftar[0].id, merah: true, judul: @js(__('Melebihi frekuensi')),
                            ket: this.teks(@js(__('Kitab :kitab di kelas :kelas: :jumlah kali seminggu, batasnya :batas')), { kitab: daftar[0].kitab, kelas: daftar[0].kelas, jumlah: daftar.length, batas }),
                            chip: daftar.map((j) => ({ j, label: this.namaSlot(j) })),
                        });
                        tandai(daftar, this.teks(@js(__('Melebihi frekuensi kitab (:jumlah/:batas)')), { jumlah: daftar.length, batas }), perJadwal);
                    });

                    // Perlu dicek (kuning)
                    const kosong = urut.filter((j) => !j.user_id);
                    if (kosong.length) {
                        cek.push({
                            kunci: 'kosong', merah: false, judul: BELUM_USTADZ,
                            ket: this.teks(@js(__(':jumlah pelajaran belum ditentukan ustadznya')), { jumlah: kosong.length }),
                            chip: kosong.map((j) => ({ j, label: this.namaSlot(j) + ' · ' + j.kelas })),
                            aksi: { label: @js(__('Isi ustadznya')), tab: 'ganti', isi: { ustadz: '0' } },
                        });
                    }
                    kelompokkan(urut, (j) => (j.user_id && !j.ustadz_aktif ? j.user_id : null)).forEach((daftar) => {
                        cek.push({
                            kunci: 'n' + daftar[0].user_id, merah: false, judul: @js(__('Akun ustadz nonaktif')),
                            ket: this.teks(@js(__('Akun :ustadz nonaktif atau bukan asatid lagi, tapi masih punya :jumlah pelajaran')), { ustadz: daftar[0].ustadz || '?', jumlah: daftar.length }),
                            chip: daftar.map((j) => ({ j, label: this.namaSlot(j) + ' · ' + j.kelas })),
                            aksi: { label: @js(__('Ganti ustadznya')), tab: 'ganti', isi: { ustadz: String(daftar[0].user_id) } },
                        });
                        tandai(daftar, @js(__('Akun ustadz nonaktif')), perJadwalCek);
                    });
                    kelompokkan(urut, (j) => (j.kitab_id && !j.kurikulum ? j.kitab_id : null)).forEach((daftar) => {
                        cek.push({
                            kunci: 'b' + daftar[0].kitab_id, merah: false, judul: @js(__('Bukan kurikulum bulan ini')),
                            ket: this.teks(@js(__('Kitab :kitab tidak ada di Kurikulum bulan ini (:jumlah pelajaran)')), { kitab: daftar[0].kitab, jumlah: daftar.length }),
                            chip: daftar.map((j) => ({ j, label: this.namaSlot(j) + ' · ' + j.kelas })),
                        });
                        tandai(daftar, @js(__('Kitab bukan kurikulum bulan ini')), perJadwalCek);
                    });

                    return { eror: [...bentrok, ...dobel, ...lebih], cek, perJadwal, perJadwalCek };
                },
                masalahSemua() {
                    return [...this.masalah.eror, ...this.masalah.cek];
                },
                // 5 kelompok pertama, atau semuanya bila "Tampilkan semua" ditekan
                masalahTampil() {
                    return this.semuaMasalah ? this.masalahSemua : this.masalahSemua.slice(0, 5);
                },
                // { idJadwal: 'pesan' } -> kartu bergaris merah (eror) / kuning (perlu dicek)
                pesanBentrok() {
                    return this.masalah.perJadwal;
                },
                pesanCek() {
                    return this.masalah.perJadwalCek;
                },
                // Tampilan per kelas / per ustadz
                kelompok() {
                    const perKelas = this.tampilan === 'kelas';
                    const grup = {};
                    const urutWaktu = (id) => WAKTU.find((w) => w.id === id)?.urutan ?? 0;
                    [...this.jadwalTampil]
                        .sort((a, b) => a.hari - b.hari || urutWaktu(a.waktu) - urutWaktu(b.waktu))
                        .forEach((j) => (grup[perKelas ? j.kelas_id : (j.user_id ?? 0)] ??= []).push(j));
                    return Object.entries(grup).map(([kunci, daftar]) => {
                        const judul = perKelas ? (KELAS.find((k) => String(k.id) === kunci)?.nama ?? '-') : (daftar[0].ustadz ?? @js(__('Belum ada ustadz')));
                        return {
                            kunci, daftar, judul,
                            judulArab: perKelas ? null : (daftar[0].ustadz_arab ?? null), // per ustadz: nama Arab di bawah nama
                            singkat: perKelas ? judul.slice(0, 2).toUpperCase() : (kunci !== '0' ? daftar[0].inisial : '?'),
                            latar: perKelas ? WARNA[daftar[0].warna][2] : (kunci !== '0' ? 'bg-[#0b332c]' : 'bg-slate-300'),
                        };
                    });
                },
                // Banyak pelajaran tiap kitab di tiap kelas: { "idKelas-idKitab": n } (untuk batas frekuensi)
                hitungKitab() {
                    const hitung = {};
                    this.jadwal.forEach((j) => {
                        if (!j.kitab_id) return;
                        const k = j.kelas_id + '-' + j.kitab_id;
                        hitung[k] = (hitung[k] || 0) + 1;
                    });
                    return hitung;
                },
                // Pilihan kitab: kurikulum bulan ini lebih dulu, lalu kitab lain (semuanya bisa dipilih)
                kitabKurikulum() {
                    return KITAB.filter((k) => k.cocok);
                },
                kitabLain() {
                    return KITAB.filter((k) => !k.cocok);
                },
                // Nama hari & jam yang sedang dipilih di form, mis. "Senin, Jam ke-2"
                namaSlotForm() {
                    return (HARI[this.form.hari] ?? '') + ', ' + this.namaWaktu(Number(this.form.waktu_pelajaran_id));
                },
                // Saat hari/jam diganti: pelajaran kelas yang sama di jam tujuan (bisa ditukar)
                pasanganForm() {
                    const f = this.form;
                    const asal = f.id && this.jadwal.find((x) => x.id === f.id);
                    if (!asal || String(asal.kelas_id) !== f.kelas_id || (String(asal.hari) === f.hari && String(asal.waktu) === f.waktu_pelajaran_id)) return null;
                    return this.jadwal.find((x) => x.id !== f.id && String(x.hari) === f.hari && String(x.waktu) === f.waktu_pelajaran_id && String(x.kelas_id) === f.kelas_id) || null;
                },
                // Kelas pilihan sudah punya pelajaran lain di hari & jam pilihan (dan tidak bisa ditukar) -> kelas dobel
                formDobel() {
                    const f = this.form;
                    if (!f.id || this.pasanganForm) return null;
                    return this.jadwal.find((x) => x.id !== f.id && String(x.hari) === f.hari && String(x.waktu) === f.waktu_pelajaran_id && String(x.kelas_id) === f.kelas_id) || null;
                },
                // Kitab pilihan melebihi frekuensinya di kelas ini
                pesanKitabForm() {
                    const f = this.form;
                    const k = f.kitab_id && KITAB.find((x) => String(x.id) === f.kitab_id);
                    if (!k || !k.frekuensi || !f.kelas_id) return '';
                    const jumlah = this.sudahKitab(k.id, f.kelas_id, f.id) + 1;
                    return jumlah > k.frekuensi
                        ? this.teks(@js(__('Melebihi frekuensi: kitab ini di kelas ini menjadi :jumlah kali seminggu, batasnya :batas. Tetap bisa disimpan, nanti muncul di kotak eror.')), { jumlah, batas: k.frekuensi })
                        : '';
                },
                // { idUstadz: 'nama kelas' } -> ustadz yang sudah mengajar di hari & jam pilihan form
                ustadzSibuk() {
                    const f = this.form;
                    const tukarId = f.tukar && this.pasanganForm ? this.pasanganForm.id : null; // pelajaran yang ditukar akan pergi dari jam ini
                    const sibuk = {};
                    this.jadwal.forEach((x) => {
                        if (x.id === f.id || x.id === tukarId || !x.user_id) return;
                        if (String(x.hari) === f.hari && String(x.waktu) === f.waktu_pelajaran_id) sibuk[x.user_id] = sibuk[x.user_id] ? sibuk[x.user_id] + ', ' + x.kelas : x.kelas;
                    });
                    return sibuk;
                },
                ustadzKosong() {
                    return USTADZ.filter((u) => !this.ustadzSibuk[u.id]);
                },
                ustadzTerisi() {
                    return USTADZ.filter((u) => this.ustadzSibuk[u.id]);
                },
            },
            methods: {
                ...metodeHalaman, // bukaDialog, tutupDialog, kirimForm, pindahHalaman, konfirmasi
                // Isi tanda :nama di kalimat terjemahan, mis. teks('Hapus :jumlah pelajaran', { jumlah: 3 })
                teks(kalimat, isi) {
                    return String(kalimat).replace(/:([a-z_]+)/gi, (cocok, kunci) => (isi && Object.prototype.hasOwnProperty.call(isi, kunci) ? isi[kunci] : cocok));
                },
                // Print dibuka di tab baru; PDF dan Word langsung terunduh
                jalankanEkspor(format) {
                    const e = this.ekspor;
                    const isi = { format, bulan: @json($bulan->id), kelompok: e.kelompok, kelas: e.kelas, ustadz: e.kelompok === 'ustadz' ? e.ustadz : '', pisah: e.pisah ? 1 : 0 };
                    const alamat = @json(route('admin.jadwal.export')) + '?' + new URLSearchParams(Object.entries(isi).filter(([, nilai]) => nilai !== ''));
                    if (format === 'cetak') window.open(alamat, '_blank');
                    else window.location.href = alamat;
                    this.$refs['dialog-ekspor'].close();
                },
                // Kartu di satu slot (hari + jam), diurutkan sesuai urutan kelas
                isiSlot(hari, waktu) {
                    return this.jadwalTampil.filter((j) => j.hari === hari && j.waktu === waktu)
                        .sort((a, b) => a.warna - b.warna || a.kelas_id - b.kelas_id);
                },
                // Warna kartu kelas (dipakai daftar HP)
                warnaKartu(j) {
                    return WARNA[j.warna] ?? WARNA[0];
                },
                namaWaktu(id) {
                    return WAKTU.find((w) => w.id === id)?.nama ?? '';
                },
                // "Senin, Jam ke-2"
                namaSlot(j) {
                    return HARI[j.hari] + ', ' + this.namaWaktu(j.waktu);
                },
                // Banyak pelajaran kitab ini di kelas ini (pelajaran kecualiId tidak dihitung)
                sudahKitab(kitabId, kelasId, kecualiId) {
                    let jumlah = this.hitungKitab[kelasId + '-' + kitabId] || 0;
                    const lama = kecualiId && this.jadwal.find((x) => x.id === kecualiId);
                    if (lama && String(lama.kelas_id) === String(kelasId) && String(lama.kitab_id) === String(kitabId)) jumlah--;
                    return jumlah;
                },
                // Tulisan pilihan kitab untuk kelas terpilih, mis. "Jurumiyah (sudah 1/3)" atau "Safinah (penuh 2/2)"
                labelKitab(k, kelasId, kecualiId) {
                    if (!k.frekuensi) return k.nama;
                    if (!kelasId) return k.nama + ' (' + k.frekuensi + 'x/' + @js(__('minggu')) + ')';
                    const sudah = this.sudahKitab(k.id, kelasId, kecualiId);
                    return k.nama + ' (' + (sudah >= k.frekuensi ? @js(__('penuh')) : @js(__('sudah'))) + ' ' + sudah + '/' + k.frekuensi + ')';
                },
                // Tulisan pilihan ustadz di jendela Ubah: nama — nama Arab (nonaktif)
                labelUstadz(u) {
                    return u.nama + (u.arab ? ' — ' + u.arab : '') + (u.aktif ? '' : ' (' + @js(__('nonaktif')) + ')');
                },
                // Kartu dijatuhkan di slot lain: tampilkan menu Pindah / Salin di dekat kursor
                lepas(hari, waktu, e) {
                    const j = this.seret;
                    this.seret = null;
                    this.sorot = null;
                    if (!j || (j.hari === hari && j.waktu === waktu)) return;
                    this.tawaran = {
                        j, hari, waktu,
                        // pelajaran kelas yang sama di slot tujuan (bisa ditukar)
                        pasangan: this.jadwal.find((x) => x.hari === hari && x.waktu === waktu && x.kelas_id === j.kelas_id && x.id !== j.id) || null,
                        x: Math.min(Math.max(e.clientX, 120), window.innerWidth - 120),
                        y: Math.min(e.clientY + 8, window.innerHeight - 200),
                    };
                },
                // Pilih Pindah / Salin / Tukar: langsung simpan ke server.
                // Tidak ditolak walaupun bentrok / kelas dobel / melebihi frekuensi: kartunya diberi tanda merah & muncul di kotak eror.
                async kirimGeser(mode) {
                    const { j, hari, waktu } = this.tawaran;
                    const judulGagal = { salin: @js(__('Tidak bisa disalin')), tukar: @js(__('Tidak bisa ditukar')), pindah: @js(__('Tidak bisa dipindah')) }[mode];
                    this.menyimpan = true;
                    try {
                        const res = await fetch(ALAMAT_GESER.replace('__ID__', j.id), {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                            body: JSON.stringify({ mode, hari, waktu_pelajaran_id: waktu }),
                        });
                        const hasil = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            const pesan = hasil.errors ? Object.values(hasil.errors)[0][0] : (hasil.message || @js(__('Gagal menyimpan. Muat ulang halaman lalu coba lagi.')));
                            notifikasi.gagal(pesan, judulGagal);
                            return;
                        }
                        let ids = [j.id];
                        if (mode === 'tukar') {
                            const p = this.jadwal.find((x) => x.id === hasil.pasangan_id);
                            if (p) {
                                p.hari = hasil.pasangan_hari;
                                p.waktu = hasil.pasangan_waktu;
                            }
                            j.hari = hari;
                            j.waktu = waktu;
                            ids = [j.id, hasil.pasangan_id];
                        } else if (mode === 'pindah') {
                            j.hari = hari;
                            j.waktu = waktu;
                        } else {
                            this.jadwal.push({ ...j, id: hasil.id, hari, waktu });
                            ids = [hasil.id];
                        }
                        this.beriTahu(hasil.pesan, ids);
                    } catch (err) {
                        notifikasi.gagal(@js(__('Tidak tersambung ke server. Coba lagi.')));
                    } finally {
                        this.menyimpan = false;
                        this.tawaran = null;
                    }
                },
                // Tombol "+" di grid / slot kosong di HP: buka Pengaturan > Tambah Pelajaran untuk hari & jam itu
                bukaTambah(hari, waktu) {
                    this.bukaPengaturan('tambah', { hari: [hari], jam: [waktu] });
                },
                // Ikon pensil / klik pelajaran di kotak eror: buka jendela Ubah Jadwal
                bukaUbah(j) {
                    const ustadzAda = !j.user_id || USTADZ.some((u) => u.id === j.user_id);
                    const kitabAda = !j.kitab_id || KITAB.some((k) => k.id === j.kitab_id);
                    this.form = {
                        id: j.id, hari: String(j.hari), waktu_pelajaran_id: String(j.waktu), kelas_id: String(j.kelas_id),
                        kitab_id: j.kitab_id ? String(j.kitab_id) : '', user_id: j.user_id && ustadzAda ? String(j.user_id) : '', catatan: j.catatan ?? '', tukar: false,
                        ustadzLama: ustadzAda ? '' : (j.ustadz || '?'), // akun ustadz lama bukan asatid lagi: harus dipilih ulang
                        kitabLama: kitabAda ? null : { id: String(j.kitab_id), nama: j.kitab || '?' }, // kitab sudah nonaktif: tetap jadi pilihan
                    };
                    this.bukaDialog('dialog-jadwal');
                },
                // Tombol "Hapus jadwal ini" di jendela Ubah
                async hapusDariUbah() {
                    if (!this.form.id || !confirm(@js(__('Hapus jadwal ini?')))) return;
                    if (await this.hapusJadwal([this.form.id])) this.$refs['dialog-jadwal'].close();
                },
                // Tekan Esc = tutup menu Pindah/Salin
                tutupTawaran(e) {
                    if (e.key === 'Escape') this.tawaran = null;
                },
            },
            mounted() {
                window.addEventListener('keydown', this.tutupTawaran);
            },
            unmounted() {
                window.removeEventListener('keydown', this.tutupTawaran);
            },
        });

        // Komponen kartu jadwal (template: <template id="tpl-kartu-jadwal"> di atas)
        app.component('kartu-jadwal', {
            template: '#tpl-kartu-jadwal',
            props: { j: Object, lengkap: Boolean, bentrok: String, cek: String },
            emits: ['ubah', 'seret', 'selesai-seret'],
            computed: {
                warna() { return WARNA[this.j.warna] ?? WARNA[0]; },
                namaHari() { return HARI[this.j.hari]; },
                namaWaktu() { return WAKTU.find((w) => w.id === this.j.waktu)?.nama ?? ''; },
                alamatHapus() { return ALAMAT_HAPUS.replace('__ID__', this.j.id); },
            },
            methods: { konfirmasi: metodeHalaman.konfirmasi },
        });

        app.mount('#halaman-jadwal');
    });
</script>
@else
<script>
    document.addEventListener('DOMContentLoaded', () => Vue.createApp({ methods: { ...metodeHalaman } }).mount('#halaman-jadwal'));
</script>
@endif
@endpush
