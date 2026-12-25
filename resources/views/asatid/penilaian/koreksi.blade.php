{{--
    Akun Asatid > Penilaian > Tugas Mengoreksi Soal > koreksi satu kelas (Asatid\TugasKoreksiController@koreksi).
    Satu layar = satu siswa. Tiap soal: jawaban siswa, kunci jawaban di bawahnya, lalu usulan nilai dari sistem.
    - Ada usulan   : tombol "Setuju" atau "Isi sendiri".
    - Tanpa usulan : tombol "Benar" (poin penuh), "Salah" (0), atau "Isi sendiri".
    - Tidak dijawab: langsung terisi 0, tetap bisa diubah lewat "Isi sendiri".
    Lembar jawaban diambil per siswa (asatid.penilaian.tugas-koreksi.siswa) dan disimpan per siswa, boleh sebagian dulu.
    Setelah semua siswa selesai muncul "Kirim nilai ke admin", lalu tugasnya hilang dari daftar.
    Data: $tugas (App\Models\TugasKoreksi), $ujian (App\Models\UjianHp), $kelas, $siswa ([{id, siswa, arab, nomor, foto, dinilai, poin, selesai}]).

    Koreksi dengan Scan (Asatid\KoreksiScanController@koreksi) memakai halaman ini juga, supaya cara koreksi & usulan nilainya sama persis.
    Bedanya hanya kalau $scan terisi (tanpa $tugas): { soal_id, kelas_id, buka (id santri yang langsung dibuka), daftar (alamat kembali) }.
    - Jawaban ditulis ustadz di kotaknya sambil melihat foto lembar. Usulan nilainya dihitung lagi setiap jawabannya diubah.
    - Kotak kosong = belum ditulis, jadi tidak langsung terisi 0.
    - Kalau alat baca menyala (perintah scan:baca), kotak yang masih kosong diisi sistem dari fotonya dan diberi tanda "Dibaca sistem".
      lembar.bacaan = keadaan pembacaan fotonya (KoreksiScanController::bacaan).
    Vue: #koreksi-soal.
--}}
@extends('layouts.asatid')

@section('judul', isset($scan) ? __('Koreksi dengan Scan') : __('Mengoreksi Soal'))
@section('kembali', $scan['daftar'] ?? route('asatid.penilaian.tugas-koreksi'))

@section('content')
@php
$kartu = 'bg-white rounded-3xl ring-1 ring-[#0b332c]/[0.06] shadow-[0_1px_2px_rgba(16,24,40,0.04),0_12px_32px_-16px_rgba(11,51,44,0.18)]';
$panah = 'w-11 h-11 shrink-0 rounded-2xl bg-[#f5f9f7] ring-1 ring-slate-200/70 flex items-center justify-center text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 disabled:opacity-40';
$tombol = 'rounded-2xl px-3 py-3 text-sm font-extrabold ring-1 transition';
$scan ??= null;
$ruteKoreksi = $scan ? route('asatid.penilaian.ujian.scan.koreksi', [$ujian->id, $scan['kelas_id']]) : route('asatid.penilaian.tugas-koreksi.koreksi', $tugas->id);
@endphp

{{-- Gerakan "naik" di layouts/asatid dilepas setelah selesai. Kalau tidak, batang bawah & jendela menempel ke ujung halaman, bukan ke layar.
     Tombol status koneksi dinaikkan supaya tidak menutupi tombol Simpan. --}}
<style>
    .anim-naik { animation-fill-mode: backwards; }
    #status-koneksi .bottom-5 { bottom: 6rem; }
</style>

<div id="koreksi-soal" v-cloak class="space-y-4 pb-28">
    {{-- ===== Ujian & kemajuan ===== --}}
    <section class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-[#135347] via-[#0b332c] to-[#071f1a] text-white p-5 sm:p-6">
        <div class="pointer-events-none absolute inset-0 opacity-60" style="background-image: radial-gradient(rgba(255,255,255,0.07) 1px, transparent 1px); background-size: 18px 18px;"></div>
        <div class="relative">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-amber-200/80">{{ collect([$ujian->nama_ujian, $ujian->fan])->filter()->implode(' · ') ?: ($scan ? __('Ujian Manual') : __('Ujian lewat HP')) }}</p>
            <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">{{ $ujian->kitab ?: __('Ujian') }}</h2>
            <p class="text-sm text-white/70">{{ $kelas }} · {{ __(':n soal', ['n' => count($ujian->butir)]) }} · {{ __(':n poin', ['n' => $ujian->total]) }}</p>
            <div class="mt-4 h-2 rounded-full bg-white/15 overflow-hidden"><div class="h-full rounded-full bg-emerald-400 transition-all" :style="{ width: (siswa.length ? selesai / siswa.length * 100 : 0) + '%' }"></div></div>
            <p class="mt-2 text-sm font-semibold text-white/90" v-text="isi('kemajuan', { n: selesai, total: siswa.length })"></p>
        </div>
    </section>

    {{-- ===== Semua siswa selesai ===== --}}
    <section v-if="semuaSelesai && !berubah" class="rounded-3xl bg-emerald-50 ring-1 ring-emerald-200 p-5 flex flex-col sm:flex-row sm:items-center gap-4">
        <div class="flex-1">
            <p class="font-extrabold text-emerald-900">{{ $scan ? __('Semua lembar yang difoto sudah dikoreksi') : __('Semua siswa sudah dikoreksi') }}</p>
            <p class="mt-0.5 text-sm text-emerald-800">{{ $scan ? __('Foto lembar santri berikutnya, atau kirim nilainya ke admin kalau sudah semua.') : __('Anda masih bisa memeriksa lagi. Kalau sudah yakin, kirim nilainya ke admin.') }}</p>
        </div>
        @if ($scan)
        <a href="{{ $scan['daftar'] }}" class="shrink-0 rounded-2xl bg-white px-5 py-3 text-center text-sm font-extrabold text-emerald-700 ring-1 ring-emerald-300 hover:bg-emerald-50">{{ __('Foto santri lain') }}</a>
        @endif
        <button type="button" @click="tanya = 'kirim'" class="shrink-0 rounded-2xl bg-emerald-600 px-5 py-3 text-sm font-extrabold text-white hover:bg-emerald-700">{{ __('Kirim nilai ke admin') }}</button>
    </section>

    {{-- ===== Siswa yang sedang dikoreksi ===== --}}
    <section v-if="kini" class="{{ $kartu }} p-4">
        <div class="flex items-center gap-3">
            <button type="button" @click="buka(ke - 1)" :disabled="ke === 0 || memuat" title="{{ __('Siswa sebelumnya') }}" class="{{ $panah }}">
                <svg class="w-5 h-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
            </button>
            <img v-if="kini.foto" :src="kini.foto" alt="" data-perbesar class="hidden sm:block w-12 h-12 shrink-0 rounded-2xl object-cover bg-slate-100">
            <button type="button" @click="bukaDaftar = !bukaDaftar" :aria-expanded="bukaDaftar ? 'true' : 'false'" class="flex-1 min-w-0 flex items-center gap-2 text-left">
                <span class="flex-1 min-w-0">
                    <span class="block text-xs font-semibold text-slate-500" v-text="isi('siswaKe', { n: ke + 1, total: siswa.length })"></span>
                    <span class="block font-extrabold text-slate-800 leading-snug break-words" v-text="kini.siswa"></span>
                    <x-nama-arab vue="kini.arab" />
                </span>
                <svg class="w-5 h-5 shrink-0 text-slate-400 transition-transform" :class="bukaDaftar ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
            </button>
            <button type="button" @click="buka(ke + 1)" :disabled="ke === siswa.length - 1 || memuat" title="{{ __('Siswa berikutnya') }}" class="{{ $panah }}">
                <svg class="w-5 h-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
            </button>
        </div>

        <div v-if="bukaDaftar" class="mt-4 border-t border-slate-100 pt-3">
            <input type="search" v-model="cari" placeholder="{{ __('Cari nama / nomor…') }}" class="w-full rounded-2xl bg-[#f8fbfa] ring-1 ring-slate-200/80 border-0 px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-emerald-500 outline-none">
            <ul class="mt-2 max-h-80 overflow-y-auto divide-y divide-slate-100">
                <li v-for="s in daftarTampil" :key="s.id">
                    <button type="button" @click="buka(s.urutan)" class="w-full flex items-center gap-3 rounded-xl px-2 py-2.5 text-left hover:bg-slate-50" :class="s.urutan === ke ? 'bg-emerald-50/70' : ''">
                        <span class="flex-1 min-w-0">
                            <span class="block text-sm font-semibold text-slate-800 truncate" v-text="s.siswa"></span>
                            <x-nama-arab vue="s.arab" kelas="text-xs text-slate-500" />
                        </span>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold ring-1"
                            :class="s.selesai ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : (s.dinilai ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-slate-100 text-slate-500 ring-slate-200')"
                            v-text="s.selesai ? isi('poinDari', { n: s.poin, total: total }) : (s.dinilai ? isi('sebagian', { n: s.dinilai, total: jumlahSoal }) : teks.belum)"></span>
                    </button>
                </li>
                <li v-if="!daftarTampil.length" class="py-6 text-center text-sm text-slate-400">{{ __('Tidak ada siswa yang cocok.') }}</li>
            </ul>
        </div>
        <p v-if="lembar && lembar.keluar" class="mt-3 rounded-2xl bg-rose-50 ring-1 ring-rose-100 px-4 py-2.5 text-xs font-semibold text-rose-700" v-text="isi('keluar', { n: lembar.keluar })"></p>
    </section>

    <p v-if="galat" class="p-3.5 rounded-2xl bg-rose-50 ring-1 ring-rose-100 text-sm text-rose-700" v-text="galat"></p>
    <p v-if="memuat" class="{{ $kartu }} px-5 py-12 text-center text-sm text-slate-400">{{ __('Memuat jawaban…') }}</p>

    {{-- ===== Soal, jawaban, kunci, nilai ===== --}}
    @if ($scan)
    <div v-else-if="lembar" class="space-y-4 lg:grid lg:grid-cols-5 lg:items-start lg:gap-4 lg:space-y-0">
        {{-- Foto lembarnya: di HP ada di atas soal, di layar lebar ada di sampingnya dan ikut turun --}}
        <section class="{{ $kartu }} p-4 lg:sticky lg:top-20 lg:col-span-2 lg:max-h-[calc(100dvh-11rem)] lg:overflow-y-auto">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-sm font-bold text-slate-700">{{ __('Foto lembar jawaban') }}</h3>
                <button type="button" @click="bukaFoto(kini.siswa_id, kini.siswa, { soal_id: scan.soal_id, kelas_id: scan.kelas_id, tanggal: kini.tanggal }, { foto: lembar.foto })"
                    class="shrink-0 rounded-xl bg-white px-3 py-2 text-xs font-bold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">{{ __('Tambah / hapus foto') }}</button>
            </div>
            <div id="foto-lembar-ini" class="mt-3 flex gap-3 overflow-x-auto lg:flex-col">
                <img v-for="f in lembar.foto" :key="f.nama" :src="f.url" :data-perbesar="kini.siswa" alt="" class="h-56 w-auto max-w-none shrink-0 rounded-2xl bg-slate-100 ring-1 ring-slate-200 lg:h-auto lg:w-full">
                <p v-if="!lembar.foto.length" class="w-full py-6 text-center text-sm text-slate-400">{{ __('Belum ada foto') }}</p>
            </div>
        </section>
        <div class="space-y-4 lg:col-span-3">
            <p v-if="lembar.bacaan === 'jalan'" class="flex items-center gap-3 rounded-2xl bg-sky-50 px-4 py-3 text-sm font-semibold leading-relaxed text-sky-900 ring-1 ring-sky-200" role="status">
                <svg class="w-5 h-5 shrink-0 animate-spin" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M4 12a8 8 0 018-8" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                <span>{{ __('Sistem sedang membaca fotonya, biasanya sekitar satu menit untuk satu foto. Jawabannya nanti masuk sendiri ke kotak yang masih kosong. Anda boleh mulai mengoreksi sambil menunggu.') }}</span>
            </p>
            <p v-else-if="lembar.bacaan === 'mati'" class="rounded-2xl bg-slate-50 px-4 py-3 text-sm font-semibold leading-relaxed text-slate-700 ring-1 ring-slate-200" role="status">{{ __('Fotonya menunggu dibaca, karena alat baca di laptop admin belum dinyalakan. Setelah dinyalakan, jawabannya masuk sendiri ke sini. Kalau tidak mau menunggu, tulis sendiri jawabannya.') }}</p>
            <p v-else-if="lembar.bacaan === 'kosong'" class="rounded-2xl bg-amber-50 px-4 py-3 text-sm font-semibold leading-relaxed text-amber-900 ring-1 ring-amber-200">{{ __('Fotonya sudah dibaca sistem, tetapi jawabannya tidak ketemu. Pastikan seluruh lembar masuk ke foto, terang, tidak buram, dan tidak terbalik, lalu foto lagi. Atau tulis sendiri jawabannya.') }}</p>
            <p v-else-if="adaDibaca" class="rounded-2xl bg-amber-50 px-4 py-3 text-sm font-semibold leading-relaxed text-amber-900 ring-1 ring-amber-200">{{ __('Kotak bertanda “Dibaca sistem” diisi dari fotonya dan bisa salah baca. Cocokkan dulu dengan fotonya, betulkan kalau perlu.') }}</p>
    @else
    <template v-else-if="lembar">
    @endif
        <section v-for="(b, i) in lembar.butir" :key="lembar.id + '-' + i" class="{{ $kartu }} p-5">
            <div class="flex items-center gap-2">
                <span class="rounded-xl bg-[#0b332c] px-3 py-1.5 text-xs font-extrabold text-white" v-text="isi('soalKe', { n: i + 1 })"></span>
                <span class="rounded-xl bg-amber-100 px-3 py-1.5 text-xs font-extrabold text-amber-800" v-text="isi('poin', { n: b.poin })"></span>
                <span class="ml-auto rtl:ml-0 rtl:mr-auto rounded-xl px-3 py-1.5 text-xs font-extrabold" :class="isian[i].nilai === null ? 'bg-slate-100 text-slate-500' : 'bg-emerald-600 text-white'"
                    v-text="isian[i].nilai === null ? teks.belum : isi('nilai', { n: isian[i].nilai, total: b.poin })"></span>
            </div>
            <p class="mt-3 text-lg font-semibold leading-relaxed text-slate-800 whitespace-pre-line break-words" dir="auto" v-text="b.pertanyaan"></p>

            @if ($scan)
            <div class="mt-4 flex items-center justify-between gap-3">
                <span class="flex flex-wrap items-center gap-2">
                    <label :for="'jawaban-' + i" class="text-xs font-bold text-slate-500">{{ __('Jawaban siswa') }}</label>
                    <span v-if="b.dibaca" class="rounded-lg bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-800 ring-1 ring-amber-200">{{ __('Dibaca sistem') }}</span>
                </span>
                <button v-if="lembar.foto.length" type="button" @click="lihatFoto" class="shrink-0 rounded-xl bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700 ring-1 ring-sky-200 hover:bg-sky-100 lg:hidden">{{ __('Lihat foto') }}</button>
            </div>
            <textarea :id="'jawaban-' + i" v-model="b.jawaban" @input="cariUsulan(i)" rows="2" maxlength="10000" dir="auto" placeholder="{{ __('Tulis jawaban santri dari fotonya…') }}"
                class="mt-1 block w-full field-sizing-content rounded-2xl bg-white ring-1 ring-slate-300 border-0 px-4 py-3 text-lg leading-relaxed text-slate-900 placeholder:text-sm placeholder:text-slate-400 focus:ring-2 focus:ring-emerald-500 outline-none"></textarea>
            {{-- Kata-kata kunci: diketuk = masuk ke kotak jawaban, jadi tidak perlu mengetik semuanya --}}
            <p class="mt-2 text-xs text-slate-500">{{ __('Atau ketuk kata yang ada di jawaban santri:') }}</p>
            <div class="mt-1 flex flex-wrap gap-1.5" dir="auto">
                <button v-for="k in b.kata" :key="k" type="button" @click="tambahKata(i, k)" class="rounded-xl bg-slate-100 px-3 py-1.5 text-base font-semibold text-slate-700 hover:bg-emerald-50 active:bg-emerald-100" v-text="k"></button>
            </div>
            @else
            <p class="mt-4 text-xs font-bold text-slate-500">{{ __('Jawaban siswa') }}</p>
            <div v-if="b.jawaban" class="mt-1 rounded-2xl bg-white ring-1 ring-slate-300 px-4 py-3 text-lg leading-relaxed text-slate-900 whitespace-pre-line break-words" dir="auto" v-text="b.jawaban"></div>
            <p v-else class="mt-1 rounded-2xl bg-slate-50 ring-1 ring-slate-200 px-4 py-3 text-sm font-semibold text-slate-500">{{ __('Tidak dijawab') }}</p>
            @endif
            <p class="mt-3 text-xs font-bold text-emerald-700">{{ __('Kunci jawaban') }}</p>
            <div class="mt-1 rounded-2xl bg-emerald-50 ring-1 ring-emerald-200 px-4 py-3 text-lg leading-relaxed text-emerald-950 whitespace-pre-line break-words" dir="auto" v-text="b.kunci"></div>

            {{-- Perbandingan dari sistem --}}
            <div class="mt-3 rounded-2xl ring-1 px-4 py-3" :class="b.usulan.nilai === null ? 'bg-slate-50 ring-slate-200' : 'bg-sky-50 ring-sky-200'">
                <p class="text-sm font-extrabold" :class="b.usulan.nilai === null ? 'text-slate-700' : 'text-sky-900'"
                    v-text="b.usulan.nilai !== null ? isi('usulan', { n: b.usulan.nilai, total: b.poin }) : menungguBaca && !b.jawaban ? teks.menunggu : teks.tanpaUsulan"></p>
                <p class="mt-0.5 text-xs text-slate-500" v-text="b.usulan.alasan"></p>
                <dl v-if="bedanya(b.usulan).length" class="mt-2 space-y-1.5">
                    <div v-for="d in bedanya(b.usulan)" :key="d.judul" class="flex flex-wrap items-center gap-1.5">
                        <dt class="text-xs font-semibold text-slate-500" v-text="d.judul"></dt>
                        <dd v-for="(k, n) in d.kata" :key="n" class="rounded-lg px-2 py-0.5 text-sm font-semibold ring-1" :class="d.warna"><bdi v-text="k"></bdi></dd>
                    </div>
                </dl>
            </div>

            {{-- Keputusan ustadz --}}
            <div class="mt-3 grid gap-2" :class="b.usulan.nilai === null ? 'grid-cols-3' : 'grid-cols-2'">
                <button v-if="b.usulan.nilai !== null" type="button" @click="beri(i, b.usulan.nilai, 'setuju')" class="{{ $tombol }}"
                    :class="!isian[i].buka && isian[i].nilai === b.usulan.nilai ? 'bg-emerald-600 text-white ring-emerald-600' : 'bg-white text-emerald-700 ring-emerald-300 hover:bg-emerald-50'">{{ __('Setuju') }} (<span v-text="b.usulan.nilai"></span>)</button>
                <template v-else>
                    <button type="button" @click="beri(i, b.poin, 'sendiri')" class="{{ $tombol }}"
                        :class="!isian[i].buka && isian[i].nilai === b.poin ? 'bg-emerald-600 text-white ring-emerald-600' : 'bg-white text-emerald-700 ring-emerald-300 hover:bg-emerald-50'">{{ __('Benar') }} (<span v-text="b.poin"></span>)</button>
                    <button type="button" @click="beri(i, 0, 'sendiri')" class="{{ $tombol }}"
                        :class="!isian[i].buka && isian[i].nilai === 0 ? 'bg-rose-600 text-white ring-rose-600' : 'bg-white text-rose-600 ring-rose-300 hover:bg-rose-50'">{{ __('Salah') }} (0)</button>
                </template>
                <button type="button" @click="isiSendiri(i)" class="{{ $tombol }}" :class="isian[i].buka ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-700 ring-slate-300 hover:bg-slate-50'">{{ __('Isi sendiri') }}</button>
            </div>
            <label v-if="isian[i].buka" class="mt-3 flex items-center justify-center gap-3">
                <span class="text-sm font-semibold text-slate-600">{{ __('Nilai') }}</span>
                <input type="number" inputmode="numeric" min="0" :max="b.poin" :id="'nilai-' + i" :value="isian[i].nilai" @input="ketik(i, $event)"
                    class="w-28 rounded-2xl bg-white ring-1 ring-slate-300 border-0 px-3 py-2.5 text-center text-xl font-extrabold text-slate-800 focus:ring-2 focus:ring-emerald-500 outline-none tabular-nums">
                <span class="text-sm font-semibold text-slate-500" v-text="isi('dari', { total: b.poin })"></span>
            </label>
        </section>
    @if ($scan)
        </div>
    </div>
    @else
    </template>
    @endif

    {{-- ===== Batang bawah: jumlah + simpan ===== --}}
    <div v-if="lembar" class="fixed inset-x-0 bottom-0 z-30 bg-white/90 backdrop-blur border-t border-slate-200 px-4 py-3">
        <div class="mx-auto max-w-6xl flex items-center gap-3">
            <p class="flex-1 min-w-0">
                <span class="block font-extrabold text-slate-800" v-text="isi('jumlah', { n: poin, total: total }) + (nilaiMaks === total ? '' : ' = ' + isi('jadiNilai', { n: Math.round(poin / (total || 1) * nilaiMaks) }))"></span>
                <span class="block text-xs text-slate-500" v-text="isi('dinilai', { n: dinilai, total: jumlahSoal })"></span>
            </p>
            <button v-if="berubah" type="button" @click="simpan" :disabled="menyimpan" class="shrink-0 rounded-2xl bg-emerald-600 px-5 py-3 text-sm font-extrabold text-white shadow-lg hover:bg-emerald-700 disabled:opacity-50"
                v-text="menyimpan ? teks.menyimpan : (dinilai === jumlahSoal && berikut >= 0 ? teks.simpanLanjut : teks.simpan)"></button>
            @if ($scan)
            <a v-else-if="semuaSelesai" href="{{ $scan['daftar'] }}" class="shrink-0 rounded-2xl bg-emerald-600 px-5 py-3 text-sm font-extrabold text-white shadow-lg hover:bg-emerald-700">{{ __('Foto santri lain') }}</a>
            @else
            <button v-else-if="semuaSelesai" type="button" @click="tanya = 'kirim'" class="shrink-0 rounded-2xl bg-emerald-600 px-5 py-3 text-sm font-extrabold text-white shadow-lg hover:bg-emerald-700">{{ __('Kirim nilai ke admin') }}</button>
            @endif
            <button v-else-if="berikut >= 0" type="button" @click="buka(berikut)" :disabled="memuat" class="shrink-0 rounded-2xl bg-[#0b332c] px-5 py-3 text-sm font-extrabold text-white shadow-lg hover:bg-[#135347] disabled:opacity-50">{{ __('Siswa berikutnya') }}</button>
        </div>
    </div>

    {{-- ===== Jendela: kirim nilai / ada nilai kertas ===== --}}
    <div v-if="tanya" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 p-4" @mousedown.self="tanya = null">
        <div class="my-auto w-full max-w-lg max-h-[calc(100dvh-2rem)] flex flex-col rounded-3xl bg-white shadow-xl" role="dialog" aria-modal="true">
            <div class="relative min-h-0 flex-1 overflow-y-auto p-6">
                <template v-if="tanya === 'kirim'">
                    <h3 class="text-lg font-extrabold text-slate-800">{{ __('Kirim nilai ke admin?') }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600" v-text="isi('tanyaKirim', { n: siswa.length })"></p>
                    @if ($scan)
                    <label class="mt-4 block text-sm font-bold text-slate-700">{{ __('Tanggal ujian') }}
                        <input type="date" v-model="tanggal" class="mt-1 w-full rounded-2xl bg-[#f8fbfa] ring-1 ring-slate-200/80 border-0 px-4 py-3 text-[15px] font-normal text-slate-800 focus:ring-2 focus:ring-emerald-500 outline-none">
                    </label>
                    <p v-if="!tanggal" class="mt-1.5 text-xs text-slate-500">{{ __('Tanggal lembarnya tidak sama semua. Biarkan kosong kalau sudah benar, atau pilih satu tanggal untuk semuanya.') }}</p>
                    @endif
                </template>
                <template v-else>
                    <h3 class="text-lg font-extrabold text-slate-800">{{ $scan ? __('Sudah ada nilai untuk ujian ini') : __('Sudah ada nilai dari ujian kertas') }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ __('Siswa di bawah ini sudah punya nilai untuk ujian yang sama. Kalau diteruskan, nilai lamanya diganti.') }}</p>
                    <ul class="mt-3 divide-y divide-slate-100 rounded-2xl ring-1 ring-slate-200 px-4">
                        <li v-for="(k, n) in kertas" :key="n" class="flex items-center gap-3 py-2.5 text-sm">
                            <span class="flex-1 min-w-0 truncate font-semibold text-slate-800" v-text="k.nama"></span>
                            <span class="shrink-0 text-slate-500" v-text="isi('ganti', { lama: k.lama, baru: k.baru })"></span>
                        </li>
                    </ul>
                </template>
                <p v-if="galat" class="mt-3 p-3 rounded-2xl bg-rose-50 ring-1 ring-rose-100 text-sm text-rose-700" v-text="galat"></p>
            </div>
            <div class="grid grid-cols-2 gap-3 border-t border-slate-100 p-4">
                <button type="button" @click="tanya = null" class="rounded-2xl bg-white ring-1 ring-slate-200 px-4 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">{{ __('Batal') }}</button>
                <button type="button" @click="kirim(tanya === 'kertas')" :disabled="menyimpan" class="rounded-2xl bg-emerald-600 px-4 py-3 text-sm font-extrabold text-white hover:bg-emerald-700 disabled:opacity-50"
                    v-text="menyimpan ? teks.mengirim : (tanya === 'kertas' ? teks.yaGanti : teks.yaKirim)"></button>
            </div>
        </div>
    </div>

    @includeWhen($scan, 'asatid.penilaian.partials.foto-lembar')
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const SCAN = @js($scan);   // null = Tugas Mengoreksi Soal
    const RUTE = {
        tugas: @js($ruteKoreksi),
        daftar: @js($scan['daftar'] ?? route('asatid.penilaian.tugas-koreksi')),
    };
    const CSRF = @json(csrf_token());

    Vue.createApp({
        mixins: SCAN ? [window.FOTO_LEMBAR] : [],   // jendela foto (partials/foto-lembar)
        data: () => ({
            scan: SCAN,
            diHalamanKoreksi: true,                 // untuk jendela foto
            siswa: @json($siswa),
            jumlahSoal: @json(count($ujian->butir)),
            total: @json((int) $ujian->total),
            nilaiMaks: @json($ujian->nilaiMaks()),
            teks: {
                kemajuan: @js(__(':n dari :total siswa sudah dikoreksi')),
                siswaKe: @js(__('Siswa :n dari :total')) + ' · ' + @js($kelas),
                soalKe: @js(__('Soal :n')),
                poin: @js(__(':n poin')),
                poinDari: @js(__(':n dari :total')),
                belum: @js(__('Belum dinilai')),
                sebagian: @js(__(':n dari :total soal')),
                keluar: @js(__('Siswa ini keluar dari halaman ujian :n kali sebelum mengirim jawaban.')),
                nilai: @js(__('Nilai :n dari :total')),
                usulan: @js(__('Usulan sistem: :n dari :total')),
                tanpaUsulan: @js(__('Sistem tidak memberi usulan, mohon dinilai sendiri')),
                menunggu: @js(__('Menunggu hasil baca fotonya')),
                ada: @js(__('Sesuai kunci:')),
                kurang: @js(__('Tidak ada di jawaban:')),
                ejaan: @js(__('Ejaan beda (siswa ≠ kunci):')),
                tambahan: @js(__('Kata lain dari siswa:')),
                dari: @js(__('dari :total')),
                jumlah: @js(__('Jumlah :n dari :total poin')),
                jadiNilai: @js(__('nilai :n')),
                dinilai: @js(__(':n dari :total soal dinilai')),
                simpan: @js(__('Simpan')),
                simpanLanjut: @js(__('Simpan & lanjut')),
                menyimpan: @js(__('Menyimpan…')),
                mengirim: @js(__('Mengirim...')),
                belumLengkap: @js(__('Koreksi tersimpan. Masih ada :n soal yang belum dinilai.')),
                tanyaKirim: @js($scan
                    ? __('Nilai :n siswa masuk ke admin. Setelah itu koreksinya terkunci. Kalau ada yang salah, ubah lewat Isi Nilai Manual. Santri yang belum difoto bisa menyusul.')
                    : __('Nilai :n siswa masuk ke admin dan tugas ini hilang dari daftar Anda. Setelah itu nilainya hanya bisa diubah oleh admin.')),
                ganti: @js(__('nilai :lama diganti :baru')),
                yaKirim: @js(__('Ya, kirim')),
                yaGanti: @js(__('Ya, ganti')),
                buang: @js(__('Nilai yang belum disimpan akan hilang. Lanjutkan?')),
                gagalMuat: @js(__('Gagal memuat jawaban. Coba lagi.')),
                gagalSimpan: @js(__('Gagal menyimpan. Coba lagi.')),
            },
            ke: 0,              // urutan siswa yang dibuka
            lembar: null,       // { id, keluar, butir: [{ pertanyaan, jawaban, kunci, poin, usulan }] }, saat scan ditambah foto: [{ nama, url }]
            isian: [],          // per soal: { nilai: angka | null, cara: 'setuju' | 'sendiri', buka: true = kotak angka tampil }
            tersimpan: '',      // isian terakhir yang sudah disimpan
            awal: '',           // isian saat lembar dibuka (soal kosong sudah terisi 0)
            bukaDaftar: false,
            cari: '',
            memuat: false,
            menyimpan: false,
            galat: '',
            tanya: null,        // null | 'kirim' | 'kertas'
            kertas: [],         // [{ nama, lama, baru }]
            tanggal: '',        // scan: tanggal ujian saat mengirim nilai. Kosong = tanggal tiap lembar tidak sama
        }),
        computed: {
            kini() { return this.siswa[this.ke] || null; },
            selesai() { return this.siswa.filter((s) => s.selesai).length; },
            semuaSelesai() { return this.selesai === this.siswa.length; },
            dinilai() { return this.isian.filter((n) => n.nilai !== null).length; },
            poin() { return this.isian.reduce((jumlah, n) => jumlah + (n.nilai || 0), 0); },
            // Yang dikirim saat menyimpan. Saat scan, jawaban yang ditulis ustadz ikut disimpan.
            ringkas() {
                return JSON.stringify({
                    nilai: this.isian.map((n) => (n.nilai === null ? null : { nilai: n.nilai, cara: n.cara })),
                    ...(SCAN && { jawaban: this.lembar.butir.map((b) => b.jawaban) }),
                });
            },
            berubah() { return !!this.lembar && this.ringkas !== this.tersimpan; },
            adaDibaca() { return this.lembar.butir.some((b) => b.dibaca); },
            menungguBaca() { return ['jalan', 'mati'].includes(this.lembar.bacaan); },   // fotonya belum selesai dibaca sistem
            perluTanya() { return this.berubah && this.ringkas !== this.awal; },   // ada nilai yang diisi ustadz dan belum disimpan
            // Siswa berikutnya yang belum selesai (berputar ke atas lagi), -1 = tidak ada
            berikut() {
                for (let x = 1; x < this.siswa.length; x++) {
                    const i = (this.ke + x) % this.siswa.length;
                    if (!this.siswa[i].selesai) return i;
                }
                return -1;
            },
            daftarTampil() {
                return this.siswa.map((s, urutan) => ({ ...s, urutan })).filter((s) => cocokCari(this.cari, s.siswa, s.arab, s.nomor)); // resources/js/app.js
            },
        },
        mounted() {
            this.ke = Math.max(0, this.siswa.findIndex((s) => !s.selesai));
            if (SCAN) {
                const dipilih = this.siswa.findIndex((s) => s.siswa_id === SCAN.buka);   // santri yang diketuk di daftar
                if (dipilih >= 0) this.ke = dipilih;
                if (this.siswa.every((s) => s.tanggal === this.siswa[0].tanggal)) this.tanggal = this.siswa[0].tanggal;
            }
            if (this.kini) this.muat();
            window.addEventListener('beforeunload', (e) => { if (this.perluTanya) e.preventDefault(); });
        },
        methods: {
            isi(kunci, data) { return this.teks[kunci].replace(/:([a-z]+)/g, (asli, k) => (k in data ? data[k] : asli)); },
            // Kata yang cocok / kurang / beda ejaan / tambahan, hanya yang ada isinya
            bedanya(u) {
                return [
                    { judul: this.teks.ada, kata: u.ada, warna: 'bg-emerald-50 text-emerald-800 ring-emerald-200' },
                    { judul: this.teks.kurang, kata: u.kurang, warna: 'bg-rose-50 text-rose-700 ring-rose-200' },
                    { judul: this.teks.ejaan, kata: u.ejaan.map((e) => e.siswa + ' ≠ ' + e.kunci), warna: 'bg-amber-50 text-amber-800 ring-amber-200' },
                    { judul: this.teks.tambahan, kata: u.tambahan, warna: 'bg-white text-slate-600 ring-slate-200' },
                ].filter((d) => d.kata.length);
            },
            async minta(url, metode, data) {
                const res = await fetch(url, {
                    method: metode,
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: data ? JSON.stringify(data) : undefined,
                });
                const json = await res.json().catch(() => ({}));
                if (res.ok) return json;
                const e = new Error((json.errors && Object.values(json.errors)[0][0]) || (res.status < 500 && json.message) || '');
                e.json = json;
                throw e;
            },
            buka(urutan) {
                if (urutan === this.ke && this.lembar) { this.bukaDaftar = false; return; }
                if (this.perluTanya && !confirm(this.teks.buang)) return;
                this.ke = urutan;
                this.bukaDaftar = false;
                this.cari = '';
                this.muat();
            },
            async muat() {
                const id = this.kini.id;
                this.lembar = null;
                this.galat = '';
                this.memuat = true;
                try {
                    const lembar = await this.minta(RUTE.tugas + '/siswa/' + id, 'GET');
                    if (this.kini.id !== id) return;   // sudah pindah ke siswa lain
                    this.isian = lembar.butir.map((b) => ({
                        nilai: b.nilai,
                        cara: b.cara || 'sendiri',
                        // Kotak angka langsung tampil kalau nilai tersimpannya tidak sama dengan salah satu tombol
                        buka: b.nilai !== null && (b.usulan.nilai === null ? b.nilai !== b.poin && b.nilai !== 0 : b.cara !== 'setuju' || b.nilai !== b.usulan.nilai),
                    }));
                    // Kata-kata kunci yang bisa diketuk
                    if (SCAN) lembar.butir.forEach((b) => { b.kata = [...new Set(b.kunci.split(/[\s\/()\[\].,:;،؛؟?!«»"]+/).filter(Boolean))]; });
                    this.lembar = lembar;
                    this.tersimpan = this.ringkas;
                    // Soal yang tidak dijawab siswa langsung diberi 0. Saat scan, kotak kosong berarti belum ditulis, jadi dibiarkan.
                    if (!SCAN) lembar.butir.forEach((b, i) => { if (!b.jawaban && b.nilai === null) this.isian[i] = { nilai: 0, cara: 'setuju', buka: false }; });
                    this.awal = this.ringkas;
                    if (this.menungguBaca) this.tungguBaca();
                    window.scrollTo({ top: 0 });
                } catch (e) {
                    if (this.kini.id === id) this.galat = e.message || this.teks.gagalMuat;
                } finally {
                    if (this.kini.id === id) this.memuat = false;
                }
            },
            beri(i, nilai, cara) { this.isian[i] = { nilai, cara, buka: false }; },
            isiSendiri(i) {
                this.isian[i] = { nilai: this.isian[i].nilai, cara: 'sendiri', buka: true };
                this.$nextTick(() => { const k = document.getElementById('nilai-' + i); k.focus(); k.select(); });
            },
            // Angka di luar 0..poin dikembalikan ke batasnya
            ketik(i, e) {
                let v = parseInt(e.target.value, 10);
                v = Number.isNaN(v) ? null : Math.max(0, Math.min(this.lembar.butir[i].poin, v));
                this.isian[i] = { nilai: v, cara: 'sendiri', buka: true };
                if (v !== null && String(e.target.value) !== String(v)) e.target.value = v;
            },
            async simpan() {
                const dikirim = this.ringkas;   // yang diubah selama menyimpan tetap dianggap belum tersimpan
                this.menyimpan = true;
                this.galat = '';
                try {
                    const { message, siswa } = await this.minta(RUTE.tugas + '/siswa/' + this.kini.id, 'POST', JSON.parse(dikirim));
                    Object.assign(this.kini, siswa);
                    this.tersimpan = this.awal = dikirim;
                    window.notifikasi.sukses(siswa.selesai ? message : this.isi('belumLengkap', { n: this.jumlahSoal - siswa.dinilai }));
                    if (siswa.selesai && this.berikut >= 0 && !this.berubah) this.buka(this.berikut);
                    else if (siswa.selesai) window.scrollTo({ top: 0, behavior: 'smooth' });
                } catch (e) {
                    window.notifikasi.gagal(e.message || this.teks.gagalSimpan);
                } finally { this.menyimpan = false; }
            },
            async kirim(ganti) {
                this.menyimpan = true;
                this.galat = '';
                try {
                    await this.minta(RUTE.tugas + '/selesai', 'POST', { ganti, ...(SCAN && { tanggal: this.tanggal }) });
                    location.href = RUTE.daftar;
                } catch (e) {
                    this.menyimpan = false;
                    if (e.json && e.json.kertas) { this.kertas = e.json.kertas; this.tanya = 'kertas'; }
                    else this.galat = e.message || this.teks.gagalSimpan;
                }
            },

            /* ---------------- Hanya saat scan ---------------- */
            tambahKata(i, kata) {
                const b = this.lembar.butir[i];
                b.jawaban = (b.jawaban.trim() + ' ' + kata).trim();
                this.cariUsulan(i);
            },
            // Usulan nilai diminta lagi ke server setelah ustadz berhenti menulis sebentar
            cariUsulan(i) {
                const url = RUTE.tugas + '/siswa/' + this.lembar.id + '/usulan', b = this.lembar.butir[i];
                b.dibaca = false;   // sudah diubah ustadz
                clearTimeout(b.jeda);
                b.jeda = setTimeout(async () => {
                    const jawaban = b.jawaban;
                    const { usulan } = await this.minta(url, 'POST', { nomor: i, jawaban }).catch(() => ({}));
                    if (!usulan || b.jawaban !== jawaban || !this.lembar || this.lembar.butir[i] !== b) return;   // sudah diubah lagi atau pindah siswa
                    b.usulan = usulan;
                    // Tadi setuju dengan usulan lama: dikosongkan, supaya ustadz memutuskan lagi
                    if (this.isian[i].cara === 'setuju' && this.isian[i].nilai !== usulan.nilai) this.isian[i] = { nilai: null, cara: 'sendiri', buka: false };
                }, 500);
            },
            // Ditanyakan lagi tiap 4 detik, atau 15 detik kalau alat bacanya belum menyala. Hasilnya hanya mengisi kotak yang masih kosong dan belum dinilai.
            tungguBaca() {
                const lembar = this.lembar;
                setTimeout(async () => {
                    if (this.lembar !== lembar) return;   // sudah pindah siswa
                    const baru = await this.minta(RUTE.tugas + '/siswa/' + lembar.id, 'GET').catch((e) => (e.json ? { butir: [] } : null));   // null = koneksi putus, dicoba lagi
                    if (this.lembar !== lembar) return;
                    if (!baru) { this.tungguBaca(); return; }
                    const belumDiubah = !this.berubah;
                    baru.butir.forEach((b, i) => {
                        const kotak = lembar.butir[i];
                        if (kotak.jawaban || this.isian[i].nilai !== null || document.activeElement.id === 'jawaban-' + i) return;
                        Object.assign(kotak, { jawaban: b.jawaban, usulan: b.usulan, dibaca: b.dibaca });
                    });
                    if (belumDiubah) this.tersimpan = this.awal = this.ringkas;
                    lembar.bacaan = baru.bacaan || '';
                    if (this.menungguBaca) this.tungguBaca();
                }, lembar.bacaan === 'jalan' ? 4000 : 15000);
            },
            lihatFoto() { document.querySelector('#foto-lembar-ini img').click(); },   // dibuka besar oleh partials/pratinjau-foto
            // Dari jendela foto. scan null = fotonya habis dan belum ada nilainya, jadi lembarnya sudah tidak ada.
            fotoBerubah(siswaId, scan) {
                if (scan) {
                    const sudahDitanyakan = this.menungguBaca;
                    this.lembar.foto = scan.foto;
                    if (scan.bacaan) this.lembar.bacaan = scan.bacaan;
                    if (this.menungguBaca && !sudahDitanyakan) this.tungguBaca();
                    return;
                }
                this.tersimpan = this.ringkas;
                location.href = RUTE.daftar;
            },
        },
    }).mount('#koreksi-soal');
});
</script>
@endpush
