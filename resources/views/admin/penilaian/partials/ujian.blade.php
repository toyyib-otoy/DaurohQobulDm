{{--
    Admin > Penilaian > Kelas & Pelajaran > Ujian (dimuat dari admin/penilaian/kelas.blade.php, di dalam Vue #halaman-penilaian-kelas).
    - Tombol "Pengaturan Ujian": bulan ajaran (boleh 1, 2, 3 bulan), nama ujian (ditulis sendiri), fan & kitab (boleh banyak fan),
      kitab yang diujikan (boleh beberapa), nilai maksimal, cara pembuatan soal, aktif.
    - Baris tombol: panel Nilai | Soal Ujian | Jawaban Siswa | Tugas Mengoreksi Soal, di bawahnya Pengaturan Ujian | Isi Nilai Ujian.
    - Pilihan berbentuk kartu, klik = memilih, klik lagi = kembali ke semua. Panel Nilai: Bulan, Halaqoh, lalu Pelajaran yang diujikan
      (satu kartu per ujian & kitab, bentuknya sama dengan kartu Ujian Lisan). Soal Ujian: Bulan, Ujian.
      Jawaban Siswa & Tugas: Bulan, Ujian, Halaqoh. Di bawahnya kartu info ujian terpilih.
    - Empat panel (alamat ?panel=nilai|soal|jawaban|tugas):
      1) Nilai                : daftar Belum mengumpulkan (per ustadz), Semua nilai (ubah / hapus), Rekap per santri. Nilai diisi asatid atau dari ujian lewat HP.
                                Siapa yang harus mengumpulkan nilai = ustadz di Jadwal Mengajar (JadwalMengajar::pengumpulUjian),
                                kecuali yang dibebaskan admin dengan tombol X (Ujian.tidak_wajib): di kartu pelajaran = semua halaqohnya,
                                di daftar Belum mengumpulkan = halaqoh itu saja.
      2) Soal Ujian           : soal kiriman asatid, diperiksa / diedit lalu disetujui admin, lalu dikirim ke siswa (partials/ujian-soal.blade.php).
      3) Jawaban Siswa        : jawaban ujian lewat HP per kelas & ujian, dikirim ke ustadz (partials/ujian-jawaban.blade.php).
      4) Tugas Mengoreksi Soal: kemajuan koreksi ustadz (partials/ujian-tugas.blade.php).
    Data: $ujianTulis (Ujian::daftar), $nilaiUjian (NilaiUjian::baris), $soalUjian (SoalUjian::baris), $kelasList, $panelUjian, $bulanUjian,
          $pengumpulUjian (JadwalMengajar::pengumpulUjian).
    Vue: data/computed/methods ada di window.UJIAN_TULIS (bawah file ini), dipasang sebagai "mixins" di kelas.blade.php.
    Semua nama di sini diawali "ut" supaya tidak bentrok dengan Nilai Harian / Ujian Lisan.
--}}
@php
$inputUt = 'w-full rounded-xl bg-[#f8fbfa] ring-1 ring-slate-200/80 border-0 px-3 py-2.5 text-sm text-slate-700 focus:ring-2 focus:ring-amber-500 outline-none';
$dasarKartuUt = 'rounded-3xl shadow-[0_1px_2px_rgba(16,24,40,0.04),0_12px_32px_-16px_rgba(11,51,44,0.18)]'; // = $kartu tanpa latar & garis tepi (berubah saat dipilih)
$tutupIkonUt = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>';
@endphp

<div v-show="tab === 'ujian'" @if ($tab !== 'ujian') style="display: none" @endif class="space-y-5">
    {{-- ===== Tombol panel: Nilai | Soal Ujian | Jawaban Siswa | Tugas Mengoreksi Soal, lalu Pengaturan Ujian | Isi Nilai Ujian ===== --}}
    <div class="flex flex-col gap-3">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <button type="button" @click="utPilihPanel('nilai')" class="flex items-center justify-center gap-2 rounded-2xl px-4 py-3.5 text-sm font-extrabold ring-1 transition"
            :class="utPanel === 'nilai' ? 'bg-[#0b332c] text-white ring-[#0b332c] shadow-md shadow-[#0b332c]/25' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
            {{ __('Nilai') }}
        </button>
        <button type="button" @click="utPilihPanel('soal')" class="flex items-center justify-center gap-2 rounded-2xl px-4 py-3.5 text-sm font-extrabold ring-1 transition"
            :class="utPanel === 'soal' ? 'bg-[#0b332c] text-white ring-[#0b332c] shadow-md shadow-[#0b332c]/25' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
            {{ __('Soal Ujian') }}
            <span v-if="usJumlah('menunggu')" class="rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-extrabold text-[#0b332c]" v-text="usJumlah('menunggu') + ' ' + utTeks.menunggu"></span>
        </button>
        <button type="button" @click="utPilihPanel('jawaban')" class="flex items-center justify-center gap-2 rounded-2xl px-4 py-3.5 text-sm font-extrabold ring-1 transition"
            :class="utPanel === 'jawaban' ? 'bg-[#0b332c] text-white ring-[#0b332c] shadow-md shadow-[#0b332c]/25' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 3.75H6.912a2.25 2.25 0 00-2.15 1.588L2.35 13.177a2.25 2.25 0 00-.1.661V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 00-2.15-1.588H15M2.25 13.5h3.86a2.25 2.25 0 012.012 1.244l.256.512a2.25 2.25 0 002.013 1.244h3.218a2.25 2.25 0 002.013-1.244l.256-.512a2.25 2.25 0 012.013-1.244h3.859M12 3v8.25m0 0l-3-3m3 3l3-3"/></svg>
            {{ __('Jawaban Siswa') }}
            <span v-if="hpJumlahBaru" class="rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-extrabold text-[#0b332c]" v-text="hpJumlahBaru"></span>
        </button>
        <button type="button" @click="utPilihPanel('tugas')" class="flex items-center justify-center gap-2 rounded-2xl px-4 py-3.5 text-sm font-extrabold ring-1 transition"
            :class="utPanel === 'tugas' ? 'bg-[#0b332c] text-white ring-[#0b332c] shadow-md shadow-[#0b332c]/25' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z"/></svg>
            {{ __('Tugas Mengoreksi Soal') }}
            <span v-if="hpTugasProses.length" class="rounded-full bg-sky-100 px-2 py-0.5 text-[11px] font-extrabold text-sky-800" v-text="hpTugasProses.length"></span>
        </button>
    </div>
    <div class="grid grid-cols-2 gap-3 lg:flex">
        <button type="button" @click="utBukaAtur()" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-2xl px-4 py-3.5 bg-white ring-1 ring-slate-200 text-sm font-bold text-slate-700 hover:bg-slate-50">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75"/></svg>
            {{ __('Pengaturan Ujian') }}
        </button>
        {{-- Admin ikut mengisi nilai (halaman sama seperti asatid) --}}
        <a href="{{ route('admin.penilaian.isi.ujian') }}" class="inline-flex items-center justify-center gap-2 text-center rounded-2xl px-4 py-3.5 bg-orange-600 text-sm font-bold text-white shadow-sm hover:bg-orange-700">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            {{ __('Isi Nilai Ujian') }}
        </a>
    </div>
    </div>
    <p v-if="!utUjian.length" class="p-3 rounded-2xl bg-amber-50 ring-1 ring-amber-200 text-sm text-amber-900">{{ __('Belum ada ujian. Tambahkan dulu lewat tombol Pengaturan Ujian.') }}</p>

    {{-- ===== Pilihan berbentuk kartu, dipakai bersama semua panel: Bulan, Ujian, Halaqoh (lihat utBarisKartu) ===== --}}
    <template v-if="utUjian.length">
    <section v-for="b in utBarisKartu" :key="b.jenis" :aria-label="b.judul">
        <h3 class="mb-2 px-1 text-sm font-bold text-slate-600" v-text="b.judul"></h3>
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3">
            <button v-for="k in b.kartu" :key="'k' + k.id" type="button" @click="utPilih(b.jenis, k.id)" :aria-pressed="utSaring[b.jenis] === k.id"
                class="{{ $dasarKartuUt }} flex min-w-0 flex-col p-4 text-left transition"
                :class="utSaring[b.jenis] === k.id ? 'bg-amber-50 ring-2 ring-amber-500' : 'bg-white ring-1 ring-slate-200 hover:bg-amber-50'">
                <span class="flex w-full items-start gap-2">
                    <span class="min-w-0 flex-1 break-words font-extrabold text-slate-800" v-text="k.nama"></span>
                    <svg v-if="utSaring[b.jenis] === k.id" class="h-5 w-5 shrink-0 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <span v-if="k.ket" class="mt-0.5 block text-xs text-slate-500" v-text="k.ket"></span>
                <template v-if="k.hitung">
                    <span v-if="k.hitung.total" class="mt-2 flex w-full flex-wrap items-baseline gap-x-2">
                        <span class="text-2xl font-extrabold text-slate-800 tabular-nums" v-text="k.hitung.sudah"></span>
                        <span class="text-xs text-slate-600" v-text="utT('dariNilai', { total: k.hitung.total })"></span>
                    </span>
                    <span v-if="k.hitung.total" class="mt-1 flex w-full items-center gap-2">
                        <span class="block h-2 flex-1 overflow-hidden rounded-full bg-amber-100"><span class="block h-full rounded-full bg-amber-500 transition-all duration-500" :style="{ width: k.hitung.persen + '%' }"></span></span>
                        <span class="text-xs font-bold text-slate-700 tabular-nums" v-text="k.hitung.persen + '%'"></span>
                    </span>
                    <span class="mt-2 block text-xs font-bold" :class="utStatus(k.hitung).warna" v-text="utStatus(k.hitung).teks"></span>
                </template>
            </button>
        </div>
    </section>

    {{-- ===== Pelajaran yang diujikan: satu kartu per ujian & kitab, bentuknya sama dengan kartu Ujian Lisan ===== --}}
    <section v-if="utPanel === 'nilai'" aria-label="{{ __('Pelajaran yang diujikan') }}">
        <div class="mb-2 flex flex-wrap items-center gap-2 px-1">
            <h3 class="flex-1 text-sm font-bold text-slate-600">{{ __('Pelajaran yang diujikan') }}</h3>
            <button v-if="utSaring.ujian" type="button" @click="utPilih('ujian', '')" class="rounded-xl bg-white px-3 py-1.5 text-xs font-bold text-amber-700 ring-1 ring-amber-200 hover:bg-amber-50">{{ __('Semua pelajaran') }}</button>
        </div>
        <div class="grid grid-cols-1 gap-4" :class="utKartu.length > 1 ? 'md:grid-cols-2 2xl:grid-cols-3' : ''">
            <article v-for="k in utKartuTampil" :key="k.kunci" class="{{ $dasarKartuUt }} bg-white p-5"
                :class="[utKartuDipilih(k) ? 'ring-2 ring-amber-500' : 'ring-1 ring-[#0b332c]/[0.06]', utKartu.length === 1 ? 'lg:grid lg:grid-cols-2 lg:gap-10' : '']">
                <div class="min-w-0">
                    <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-amber-600" v-text="[k.ujian.nama, k.fan].filter(Boolean).join(' · ')"></p>
                    <h4 class="mt-0.5 font-extrabold text-slate-800" v-text="k.nama"></h4>

                    <template v-if="k.total">
                        <p class="mt-3 flex items-baseline gap-2">
                            <span class="text-3xl font-extrabold text-slate-800" v-text="k.sudah"></span>
                            <span class="flex-1 text-sm text-slate-600" v-text="utT('dariSantri', { total: k.total })"></span>
                            <span class="text-sm font-bold text-slate-700" v-text="k.persen + '%'"></span>
                        </p>
                        <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-amber-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="k.persen" :aria-label="k.nama">
                            <div class="h-full rounded-full bg-amber-500 transition-all duration-500" :style="{ width: k.persen + '%' }"></div>
                        </div>
                        <div class="mt-4 grid grid-cols-2 gap-2">
                            <button type="button" @click="utPilihKartu(k, 'daftar')" class="flex items-center gap-1.5 sm:gap-2 rounded-2xl bg-emerald-50 px-2.5 sm:px-3 py-2.5 text-left text-emerald-800 ring-1 ring-emerald-200 transition hover:bg-emerald-100">
                                <svg class="hidden h-5 w-5 shrink-0 sm:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span class="flex-1 text-[13px] sm:text-sm font-bold">{{ __('Sudah dinilai') }}</span>
                                <b class="text-lg" v-text="k.sudah"></b>
                            </button>
                            <button type="button" @click="utPilihKartu(k, 'belum')" class="flex items-center gap-1.5 sm:gap-2 rounded-2xl bg-amber-50 px-2.5 sm:px-3 py-2.5 text-left text-amber-800 ring-1 ring-amber-200 transition hover:bg-amber-100">
                                <svg class="hidden h-5 w-5 shrink-0 sm:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span class="flex-1 text-[13px] sm:text-sm font-bold">{{ __('Belum dinilai') }}</span>
                                <b class="text-lg" v-text="k.total - k.sudah"></b>
                            </button>
                        </div>
                        {{-- Siapa yang belum mengumpulkan nilainya --}}
                        <p v-if="k.sudah < k.total" class="mt-3 flex flex-wrap items-center gap-1.5 text-xs">
                            <span class="text-slate-500">{{ __('Belum mengumpulkan') }}:</span>
                            <span v-for="id in k.ustadz" :key="id" class="inline-flex max-w-full items-center rounded-lg bg-rose-50 ps-2 font-semibold text-rose-700 ring-1 ring-rose-200">
                                <bdi class="min-w-0 break-words py-0.5" v-text="utNamaUstadz(id)"></bdi>
                                {{-- X = ustadz ini tidak wajib mengumpulkan nilai pelajaran ini --}}
                                <button type="button" @click="utAturWajib(k, id, false)" :disabled="utMenyimpan" title="{{ __('Tidak wajib mengumpulkan') }}" :aria-label="utTeks.bebaskan + ': ' + utNamaUstadz(id)"
                                    class="ms-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-rose-500 hover:bg-rose-200 hover:text-rose-800 disabled:opacity-40">{!! $tutupIkonUt !!}</button>
                            </span>
                            <span v-if="k.tanpaUstadz" class="rounded-lg bg-amber-50 px-2 py-0.5 font-semibold text-amber-800 ring-1 ring-amber-200" v-text="nhTeks.tanpaAsatid"></span>
                        </p>
                        <p v-else class="mt-3 text-xs font-bold text-emerald-700">{{ __('Semua nilai sudah masuk.') }}</p>
                    </template>
                    <p v-else-if="k.terjadwal" class="mt-3 rounded-2xl bg-slate-50 p-3 text-sm text-slate-500 ring-1 ring-slate-200" v-text="k.bebas.length ? utTeks.tidakDitunggu : nhTeks.asatid.kosong"></p>
                    <p v-else class="mt-3 rounded-2xl bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-200">
                        {{ __('Pelajaran ini belum ada di Jadwal Mengajar, jadi belum ketahuan siapa yang harus mengumpulkan nilainya.') }}
                        <a v-if="utRuteJadwal" :href="utRuteJadwal" target="_blank" rel="noopener" class="font-bold underline whitespace-nowrap">{{ __('Buka Jadwal Mengajar') }}</a>
                    </p>

                    {{-- Dibebaskan admin dengan tombol X. Diklik = wajib lagi --}}
                    <p v-if="k.bebas.length" class="mt-3 flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="text-slate-500">{{ __('Tidak wajib') }}:</span>
                        <button v-for="b in k.daftarBebas" :key="b.kunci" type="button" @click="utAturWajib(k, b.id, true, b.kelas_id)" :disabled="utMenyimpan" title="{{ __('Wajibkan lagi') }}" :aria-label="utTeks.wajibkan + ': ' + b.nama"
                            class="inline-flex min-h-7 max-w-full items-center gap-1.5 rounded-lg bg-slate-100 px-2 py-0.5 font-semibold text-slate-600 ring-1 ring-slate-200 hover:bg-slate-200 disabled:opacity-40">
                            <bdi class="min-w-0 break-words" v-text="b.nama"></bdi>
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3"/></svg>
                        </button>
                    </p>

                    <p v-if="k.nilai.length" class="mt-3 text-xs text-slate-500">
                        {{ __('Rata-rata') }} <b class="text-slate-700" v-text="bulat(k.nilai.reduce((a, b) => a + b, 0) / k.nilai.length)"></b>
                        · {{ __('Tertinggi') }} <b class="text-emerald-700" v-text="Math.max(...k.nilai)"></b>
                        · {{ __('Terendah') }} <b class="text-rose-600" v-text="Math.min(...k.nilai)"></b>
                    </p>
                    <p class="text-xs text-slate-500" :class="k.nilai.length ? 'mt-1' : 'mt-3'">
                        {{ __('Soal') }}: <b class="text-emerald-700" v-text="utJumlahSoal(k, 'disetujui')"></b> {{ __('disetujui') }}
                        · <b class="text-amber-600" v-text="utJumlahSoal(k, 'menunggu')"></b> {{ __('menunggu') }}
                        · {{ __('nilai maks') }} <b v-text="k.ujian.nilai_maks"></b>
                    </p>
                </div>

                {{-- Per halaqoh + ustadznya: diklik = daftar halaqoh itu --}}
                <details v-if="k.tugas.length" :open="utKartu.length < 3" class="mt-4 border-t border-slate-100 pt-3" :class="utKartu.length === 1 ? 'lg:mt-0 lg:border-t-0 lg:pt-0' : ''">
                    <summary class="cursor-pointer text-xs font-bold text-slate-500">{{ __('Per halaqoh') }}</summary>
                    <ul class="mt-2 max-h-72 overflow-y-auto">
                        <li v-for="t in k.tugas" :key="t.kunci">
                            <button type="button" @click="utPilihKartu(k, t.belum.length ? 'belum' : 'daftar', t.kelas_id)" class="w-full rounded-xl px-2 py-2 text-left transition hover:bg-slate-50">
                                <span class="grid grid-cols-[6.5rem_minmax(0,1fr)_auto] items-center gap-3">
                                    <span class="truncate text-sm font-semibold text-slate-700" v-text="t.kelas"></span>
                                    <span class="h-2 overflow-hidden rounded-full bg-amber-100"><span class="block h-full rounded-full bg-amber-500" :style="{ width: (t.sudah / t.total * 100) + '%' }"></span></span>
                                    <span class="text-xs text-slate-500 tabular-nums" v-text="utT('dari', { n: t.sudah, total: t.total })"></span>
                                </span>
                                <span class="mt-0.5 block text-xs" :class="t.belum.length ? 'font-semibold text-rose-700' : 'text-slate-500'" v-text="(t.belum.length ? t.ustadz : [...t.ustadz, ...t.bebas]).map(utNamaUstadz).join(', ') || nhTeks.tanpaAsatid"></span>
                            </button>
                        </li>
                    </ul>
                </details>
            </article>
        </div>
        <button v-if="utKartuTampil.length < utKartu.length" type="button" @click="utSemuaKartu = true" class="mt-3 w-full rounded-2xl bg-white px-4 py-3 text-sm font-bold text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50" v-text="utT('lihatSemua', { jumlah: utKartu.length })"></button>
        <p v-if="!utKartu.length" class="{{ $kartu }} px-5 py-8 text-center text-sm text-slate-500">{{ __('Tidak ada pelajaran yang diujikan untuk pilihan ini.') }}</p>
        {{-- Ujian yang sedang dimatikan: diklik = kartunya ikut tampil --}}
        <p v-if="utUjianMati.length" class="mt-3 flex flex-wrap items-center gap-1.5 px-1 text-xs text-slate-500">
            {{ __('Dimatikan') }}:
            <button v-for="u in utUjianMati" :key="u.id" type="button" @click="utPilih('ujian', utSaring.ujian === u.id ? '' : u.id)" :aria-pressed="utSaring.ujian === u.id" class="rounded-full px-2.5 py-1 ring-1"
                :class="utSaring.ujian === u.id ? 'bg-amber-50 font-bold text-amber-800 ring-amber-500' : 'bg-white text-slate-500 ring-slate-200 hover:bg-slate-50'" v-text="u.judul"></button>
        </p>
    </section>

    {{-- Kartu info: isi pengaturan ujian yang dipilih --}}
    <div v-if="utUjianTerpilih" class="rounded-2xl bg-amber-50/60 ring-1 ring-amber-100 p-4 flex flex-col sm:flex-row sm:items-start gap-3">
        <div class="flex-1 min-w-0 space-y-1.5">
            <p class="flex flex-wrap items-center gap-2">
                <b class="text-slate-800" v-text="utUjianTerpilih.judul"></b>
                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1"
                    :class="utUjianTerpilih.is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-500 ring-slate-200'"
                    v-text="utUjianTerpilih.is_active ? utTeks.aktifBesar : utTeks.matiBesar"></span>
            </p>
            <p class="text-xs text-slate-600"><span class="font-semibold text-slate-500">{{ __('Bulan') }}:</span> <span v-text="utNamaBulan(utUjianTerpilih.bulan_ids) || '–'"></span></p>
            <p class="text-xs text-slate-600"><span class="font-semibold text-slate-500">{{ __('Fan') }}:</span> <span v-text="utUjianTerpilih.fan || '–'"></span></p>
            <p class="text-xs text-slate-600"><span class="font-semibold text-slate-500">{{ __('Kitab') }}:</span> <span v-text="utUjianTerpilih.kitab.map((k) => k.nama).join(', ') || '–'"></span></p>
            <p class="text-xs text-slate-600">
                <span class="font-semibold text-slate-500">{{ __('Soal & nilai') }}:</span> <span v-text="utUjianTerpilih.kelompok.map((k) => k.label || k.nama).join(' · ') || '–'"></span>
            </p>
            <p class="text-xs text-slate-600">
                {{ __('Nilai maks') }} <b v-text="utUjianTerpilih.nilai_maks"></b>
                · <b v-text="utUjianTerpilih.jumlah_soal"></b> {{ __('soal') }}
                · <b v-text="utUjianTerpilih.jumlah_nilai"></b> {{ __('nilai') }}
            </p>
        </div>
        <button type="button" @click="utBukaUbahUjian(utUjianTerpilih)" class="shrink-0 inline-flex items-center gap-1.5 self-start px-3.5 py-2 rounded-xl bg-white ring-1 ring-amber-200 text-xs font-bold text-amber-700 hover:bg-amber-50">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
            {{ __('Ubah pengaturan') }}
        </button>
    </div>
    </template>

    {{-- ================= Panel 1: Nilai ================= --}}
    <div v-show="utPanel === 'nilai'" @if ($panelUjian !== 'nilai') style="display: none" @endif>
    {{-- ===== Daftar sesuai kartu yang dipilih: Belum mengumpulkan | Semua nilai | Rekap per santri ===== --}}
    <section ref="utDaftar" class="{{ $kartu }} p-4 sm:p-5 scroll-mt-4">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="utTampil = 'belum'" :aria-pressed="utTampil === 'belum'" class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-sm font-bold ring-1"
                :class="utTampil === 'belum' ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">
                {{ __('Belum mengumpulkan') }} <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-extrabold text-amber-800" v-text="utBelum.length"></span></button>
            <button type="button" @click="utTampil = 'daftar'" :aria-pressed="utTampil === 'daftar'" class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-sm font-bold ring-1"
                :class="utTampil === 'daftar' ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">
                {{ __('Semua nilai') }} <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-extrabold text-emerald-800" v-text="utNilaiTersaring.length"></span></button>
            <button v-if="utUjianTerpilih" type="button" @click="utTampil = 'rekap'" :aria-pressed="utTampil === 'rekap'" class="px-3.5 py-2 rounded-xl text-sm font-bold ring-1"
                :class="utTampil === 'rekap' ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">{{ __('Rekap per santri') }}</button>
        </div>
        {{-- Kartu yang sedang dipilih: ✕ = kembali ke semua --}}
        <div v-if="utDipilih.length" class="mt-3 flex flex-wrap gap-1.5">
            <button v-for="d in utDipilih" :key="d.jenis" type="button" @click="utPilih(d.jenis, '')" title="{{ __('Hapus pilihan ini') }}" class="inline-flex max-w-full items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800 ring-1 ring-amber-200 hover:bg-amber-100">
                <span class="truncate" v-text="d.teks"></span> {!! $tutupIkonUt !!}
            </button>
        </div>
        <input type="search" v-model="utSaring.cari" :placeholder="utTampil === 'belum' ? utTeks.cariUstadz : utTeks.cariSantri" aria-label="{{ __('Cari') }}" class="mt-3 {{ $inputUt }}">

        {{-- Nilai ditulis angkanya saja; nilai sempurnanya (dari Pengaturan Ujian) dijelaskan satu kali di sini --}}
        <p v-if="utTampil !== 'belum' && utNilaiTampil.length" class="mt-4 rounded-2xl bg-amber-50 px-3.5 py-2.5 text-xs leading-relaxed text-amber-900 ring-1 ring-amber-100"
            v-text="utMaksSama ? utTeks.perMaks.replaceAll(':maks', utMaksSama) : utTeks.maksBeda"></p>
        <p v-if="utTampil !== 'belum' && utNilaiLuar" class="mt-2 px-1 text-xs text-slate-500" v-text="utT('nilaiLuar', { n: utNilaiLuar })"></p>

        {{-- Belum mengumpulkan: satu kotak per ustadz, dengan pelajaran, halaqoh, dan nama santri yang belum dinilai --}}
        <div v-if="utTampil === 'belum'" class="mt-4 space-y-4">
            <p v-if="utTanpaJadwal.length" class="rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
                <b>{{ __('Belum ada di Jadwal Mengajar, jadi belum ketahuan siapa yang harus mengumpulkan nilainya') }}:</b> <bdi v-text="utTanpaJadwal.map((k) => k.nama + ' (' + k.ujian.nama + ')').join(', ')"></bdi>.
                <a v-if="utRuteJadwal" :href="utRuteJadwal" target="_blank" rel="noopener" class="font-bold underline whitespace-nowrap">{{ __('Buka Jadwal Mengajar') }}</a>
            </p>
            <p v-if="utSaring.kelas === '' && nhTanpaKelas.length" class="rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
                <b>{{ __('Belum punya kelas, jadi belum bisa dinilai') }}:</b> <bdi v-text="nhTanpaKelas.slice(0, 10).map((s) => s.siswa).join(', ')"></bdi>
                <b v-if="nhTanpaKelas.length > 10" v-text="'+' + (nhTanpaKelas.length - 10)"></b>
            </p>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                <section v-for="a in utBelumTampil" :key="a.id" class="rounded-2xl bg-[#f8fbfa] p-4 ring-1 ring-slate-100">
                    <div class="flex items-start gap-3">
                        <span class="w-11 h-11 shrink-0 rounded-2xl flex items-center justify-center font-extrabold" :class="a.id ? 'bg-rose-50 text-rose-700' : 'bg-amber-100 text-amber-800'" v-text="a.id ? inisial(a.nama) : '?'"></span>
                        <div class="min-w-0 flex-1">
                            <h4 class="font-bold text-slate-800 break-words"><bdi v-text="a.nama"></bdi></h4>
                            <x-nama-arab vue="a.arab" />
                            <p class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                <span v-if="a.id" class="rounded-full px-2.5 py-1 font-bold ring-1" :class="nhWarna(a.sudah ? 'sebagian' : 'belum')" v-text="a.sudah ? nhTeks.asatid.sebagian : utTeks.belumKumpul"></span>
                                <span class="text-slate-500 tabular-nums" v-text="utT('dari', { n: a.sudah, total: a.total })"></span>
                            </p>
                        </div>
                    </div>
                    <p v-if="!a.id" class="mt-3 text-sm text-amber-800">
                        {{ __('Ada kitab yang belum punya ustadz di Jadwal Mengajar. Isi jadwalnya, supaya ketahuan siapa yang belum menilai.') }}
                        <a v-if="utRuteJadwal" :href="utRuteJadwal" target="_blank" rel="noopener" class="font-bold underline whitespace-nowrap">{{ __('Buka Jadwal Mengajar') }}</a>
                    </p>
                    <ul class="mt-3 divide-y divide-slate-200 border-t border-slate-200">
                        <li v-for="t in a.tugas" :key="t.kunci" class="py-3">
                            <div class="flex items-start gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-slate-800 break-words"><bdi v-text="t.kelompok.nama"></bdi></p>
                                    <p class="text-xs text-slate-500"><bdi class="font-semibold text-slate-600" v-text="t.kelas"></bdi> · <bdi v-text="t.ujian.nama"></bdi></p>
                                    <p v-if="utLewatHp(t)" class="mt-1 text-xs font-semibold text-sky-700" v-text="utLewatHp(t)"></p>
                                </div>
                                <span class="shrink-0 text-sm font-bold text-amber-700 tabular-nums" v-text="utT('dari', { n: t.sudah, total: t.total })"></span>
                                {{-- X = ustadz ini tidak wajib mengumpulkan nilai halaqoh ini. Dikembalikan dari "Tidak wajib" di kartu pelajarannya --}}
                                <button v-if="a.id" type="button" @click="utAturWajib(t, a.id, false, t.kelas_id)" :disabled="utMenyimpan" title="{{ __('Tidak wajib di halaqoh ini') }}"
                                    :aria-label="utTeks.bebaskanHalaqoh + ': ' + [a.nama, t.kelompok.nama, t.kelas].join(', ')"
                                    class="-mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-500 ring-1 ring-rose-200 hover:bg-rose-200 hover:text-rose-800 disabled:opacity-40">{!! $tutupIkonUt !!}</button>
                            </div>
                            <p class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                                <span class="text-slate-500">{{ __('Belum dinilai') }}:</span>
                                <span v-for="s in utNamaBelum(a, t)" :key="s.siswa_id" dir="auto" class="rounded-lg bg-rose-50 px-2 py-0.5 font-semibold text-rose-700 ring-1 ring-rose-200" v-text="s.siswa"></span>
                                <button v-if="utNamaBelum(a, t).length < t.belum.length" type="button" @click="utBuka.push(a.id + '|' + t.kunci)" title="{{ __('Lihat semua') }}"
                                    class="rounded-lg bg-white px-2 py-0.5 font-bold text-sky-700 ring-1 ring-sky-200 hover:bg-sky-50" v-text="utNamaBelum(a, t).length ? '+' + (t.belum.length - utNamaBelum(a, t).length) : utT('jumlahSantri', { jumlah: t.belum.length })"></button>
                            </p>
                        </li>
                    </ul>
                </section>
            </div>
            <p v-if="!utBelumTampil.length && utPesanKosong" class="py-10 text-center text-sm" :class="utSelesai ? 'font-bold text-emerald-700' : 'text-slate-500'" v-text="utPesanKosong"></p>
        </div>

        {{-- Rekap: satu baris per santri, satu kolom per kitab --}}
        <div v-else-if="utUjianTerpilih && utTampil === 'rekap'" class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-500 border-b border-slate-100">
                        <th class="py-2 pr-3 font-semibold">{{ __('Santri') }}</th>
                        <th v-for="g in utUjianTerpilih.kelompok" :key="g.kunci" class="py-2 px-2 font-semibold text-center">
                            <span v-if="g.fan" class="block text-[10px] font-semibold uppercase tracking-wide text-amber-600" v-text="g.fan"></span>
                            <span class="block" v-text="g.nama"></span>
                        </th>
                        <th class="py-2 pl-2 font-semibold text-center">{{ __('Rata-rata') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="r in utRekap" :key="r.siswa_id">
                        <td class="py-2.5 pr-3">
                            <span class="block font-semibold text-slate-800" v-text="r.siswa"></span>
                            <x-nama-arab vue="r.arab" />
                            <span v-if="r.halaqoh" class="block text-xs text-slate-400" v-text="r.halaqoh"></span>
                        </td>
                        <td v-for="g in utUjianTerpilih.kelompok" :key="g.kunci" class="py-2.5 px-2 text-center tabular-nums">
                            <span v-if="r.nilai[g.kunci] !== undefined" class="font-bold text-slate-700" v-text="r.nilai[g.kunci]"></span>
                            <span v-else class="text-slate-300">–</span>
                            <span v-if="!utMaksSama && r.nilai[g.kunci] !== undefined" class="block text-[10px] text-slate-400" v-text="utTeks.sempurna.replace(':maks', r.maks[g.kunci])"></span>
                        </td>
                        <td class="py-2.5 pl-2 text-center">
                            <span class="inline-block min-w-[3rem] rounded-xl px-2.5 py-1 font-extrabold tabular-nums ring-1" :class="warnaTotal(r.persen)" v-text="bulat(r.rata)"></span>
                        </td>
                    </tr>
                    <tr v-if="!utRekap.length"><td :colspan="utUjianTerpilih.kelompok.length + 2" class="py-10 text-center text-sm text-slate-400">{{ __('Belum ada nilai untuk ujian ini.') }}</td></tr>
                </tbody>
            </table>
        </div>

        {{-- Semua nilai --}}
        <ul v-else class="mt-3 divide-y divide-slate-100">
            <li v-for="n in utNilaiTampil" :key="n.id" class="py-3 flex flex-wrap items-start gap-3">
                <img v-if="n.foto" :src="n.foto" alt="" class="w-10 h-10 shrink-0 rounded-xl object-cover bg-slate-100">
                <span v-else class="w-10 h-10 shrink-0 rounded-xl bg-slate-100 text-slate-500 font-bold flex items-center justify-center" v-text="inisial(n.siswa)"></span>
                <div class="flex-1 min-w-[12rem]">
                    <p class="font-semibold text-slate-800">
                        <span v-text="n.siswa"></span>
                        <span v-if="n.halaqoh" class="ml-1 text-xs font-normal text-slate-400" v-text="n.halaqoh"></span>
                    </p>
                    <x-nama-arab vue="n.arab" />
                    <p class="text-xs text-slate-500">
                        <span class="font-semibold text-amber-700" v-text="n.kitab || '-'"></span>
                        <template v-if="n.fan || n.nama_ujian"> · <span v-text="[n.nama_ujian, n.fan].filter(Boolean).join(' · ')"></span></template>
                        · <span v-text="tglPanjang(n.tanggal)"></span>
                        <template v-if="n.oleh"> · {{ __('oleh') }} <span v-text="n.oleh"></span></template>
                    </p>
                    <x-nama-arab vue="n.oleh_arab" kelas="text-xs text-slate-400" />
                </div>
                <div class="flex items-center gap-1">
                    <span v-if="n.sumber === 'hp'" class="rounded-full bg-sky-50 px-2 py-1 text-[11px] font-bold text-sky-700 ring-1 ring-sky-200">{{ __('Lewat HP') }}</span>
                    <span class="text-center">
                        <span class="block min-w-[2.75rem] rounded-full px-2.5 py-1 text-sm font-extrabold ring-1" :class="warnaTotal(n.persen)" v-text="n.nilai"></span>
                        <span v-if="!utMaksSama" class="mt-0.5 block text-[10px] text-slate-400" v-text="utTeks.sempurna.replace(':maks', n.nilai_maks)"></span>
                    </span>
                    <button type="button" @click="utBukaUbah(n)" title="{{ __('Ubah nilai') }}" aria-label="{{ __('Ubah nilai') }}"
                        class="w-9 h-9 rounded-xl text-slate-400 hover:text-emerald-700 hover:bg-emerald-50 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                    </button>
                    <button type="button" @click="utHapusNilai(n)" :disabled="utMenghapus === n.id" title="{{ __('Hapus nilai') }}" aria-label="{{ __('Hapus nilai') }}"
                        class="w-9 h-9 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center disabled:opacity-40">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.134-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.067-2.09 1.02-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                    </button>
                </div>
            </li>
            <li v-if="!utNilaiTampil.length" class="py-10 text-center text-sm text-slate-400">{{ __('Belum ada nilai ujian. Nilai diisi asatid di menu Penilaian > Ujian.') }}</li>
        </ul>
    </section>
    </div>

    {{-- ================= Panel 2: Soal Ujian ================= --}}
    @include('admin.penilaian.partials.ujian-soal')

    {{-- ================= Panel 3 & 4: Jawaban Siswa, Tugas Mengoreksi Soal (ujian lewat HP) ================= --}}
    @include('admin.penilaian.partials.ujian-jawaban')
    @include('admin.penilaian.partials.ujian-tugas')
    @include('admin.penilaian.partials.ujian-kirim')

    {{-- ===== Modal: Pengaturan Ujian ===== --}}
    <div v-if="utModalAtur" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 p-4" @mousedown.self="utModalAtur = false">
        <div class="w-full max-w-2xl sm:my-auto max-h-[calc(100dvh-2rem)] flex flex-col rounded-3xl bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-extrabold text-slate-800">{{ __('Pengaturan Ujian') }}</h3>
                <button type="button" @click="utModalAtur = false" class="w-8 h-8 rounded-xl text-slate-400 hover:bg-slate-100 flex items-center justify-center" aria-label="{{ __('Tutup') }}">{!! $tutupIkonUt !!}</button>
            </div>

            <div class="relative min-h-0 flex-1 overflow-y-auto p-6 space-y-6">
                <div>
                    <p class="text-sm font-bold text-slate-700">{{ __('Daftar ujian') }}</p>
                    <ul class="mt-2 divide-y divide-slate-100 rounded-2xl ring-1 ring-slate-100">
                        <li v-for="u in utUjian" :key="u.id" class="flex flex-wrap items-center gap-2 px-3 py-2.5">
                            <div class="flex-1 min-w-[10rem]">
                                <p class="text-sm font-semibold" :class="u.is_active ? 'text-slate-800' : 'text-slate-400 line-through'" v-text="u.judul"></p>
                                <p class="text-xs text-slate-400">
                                    <span v-if="u.fan" class="font-semibold text-slate-500" v-text="u.fan + ':'"></span>
                                    <span v-text="u.kitab.map((k) => k.nama).join(', ')"></span>
                                    · {{ __('maks') }} <span v-text="u.nilai_maks"></span>
                                    · <span v-text="u.jumlah_soal"></span> {{ __('soal') }} · <span v-text="u.jumlah_nilai"></span> {{ __('nilai') }}
                                </p>
                                <p class="text-xs text-amber-700">{{ __('Soal') }}: <span v-text="u.kelompok.map((g) => g.label || g.nama).join(' · ')"></span></p>
                            </div>
                            <button type="button" @click="utAktifkan(u)" class="px-2.5 py-1.5 rounded-xl text-xs font-bold ring-1"
                                :class="u.is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-50 text-slate-500 ring-slate-200'">
                                <template v-if="u.is_active">{{ __('Aktif') }}</template><template v-else>{{ __('Mati') }}</template>
                            </button>
                            <button type="button" @click="utUbahUjian(u)" class="px-2.5 py-1.5 rounded-xl text-xs font-bold text-amber-700 hover:bg-amber-50">{{ __('Ubah') }}</button>
                            <button type="button" @click="utHapusUjian(u)" class="px-2.5 py-1.5 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50">{{ __('Hapus') }}</button>
                        </li>
                        <li v-if="!utUjian.length" class="px-3 py-4 text-center text-xs text-slate-400">{{ __('Belum ada ujian. Isi form di bawah.') }}</li>
                    </ul>
                </div>

                <form class="rounded-2xl bg-amber-50/50 ring-1 ring-amber-100 p-4 space-y-4" @submit.prevent="utSimpanUjian">
                    <p class="text-sm font-bold text-amber-800">
                        <template v-if="utForm.id">{{ __('Ubah ujian') }}</template><template v-else>{{ __('Tambah ujian') }}</template>
                    </p>
                    {{-- 1. Bulan ujian (boleh lebih dari satu) -> fan & kitab yang diajarkan di bulan itu --}}
                    <div>
                        <p class="text-xs font-semibold text-slate-500">1. {{ __('Bulan ujian (boleh lebih dari satu)') }}</p>
                        <div v-for="t in utBulanPerTa" :key="t.ta" class="mt-1.5 flex flex-wrap items-center gap-2">
                            <span v-if="t.ta" class="text-[11px] font-semibold text-slate-400" v-text="utTeks.ta + ' ' + t.ta"></span>
                            <label v-for="b in t.bulan" :key="b.id" class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm ring-1 cursor-pointer"
                                :class="utForm.bulan_ids.includes(b.id) ? 'bg-amber-500 text-white ring-amber-500' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">
                                <input type="checkbox" :value="b.id" v-model="utForm.bulan_ids" @change="utRapikanPilihan" class="sr-only">
                                <span v-if="b.aktif" class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                <span v-text="b.nama"></span>
                            </label>
                        </div>
                        <p v-if="!utBulan.length" class="mt-1 text-xs text-amber-700">{{ __('Belum ada bulan ajaran. Tambahkan di Akademik > Tahun & Bulan Ajaran.') }}</p>
                    </div>

                    {{-- 2. Nama ujian (ditulis sendiri) --}}
                    <label class="block"><span class="text-xs font-semibold text-slate-500">2. {{ __('Nama ujian') }}</span>
                        <input type="text" v-model="utForm.nama" maxlength="150" required placeholder="{{ __('cth. Ujian Tengah Dauroh') }}" class="mt-1 {{ $inputUt }}"></label>

                    {{-- 3. Fan & kitab yang diajarkan di bulan yang dicentang (boleh dari banyak fan) --}}
                    <div>
                        <p class="flex items-center gap-2 text-xs font-semibold text-slate-500">
                            3. {{ __('Fan & kitab yang diujikan (boleh banyak fan)') }}
                            <span v-if="utForm.kitab_ids.length" class="ml-auto rounded-full bg-amber-500 px-2 py-0.5 text-[11px] font-bold text-white" v-text="utForm.kitab_ids.length + ' ' + utTeks.kitab"></span>
                        </p>
                        <p v-if="!utForm.bulan_ids.length" class="mt-1.5 text-xs text-slate-400">{{ __('Centang bulan dulu.') }}</p>
                        <div v-else class="mt-1.5 space-y-2">
                            <div v-for="f in utFanDiBulan" :key="f.id" class="rounded-xl bg-white ring-1 ring-slate-200 p-3">
                                <div class="flex items-center gap-2">
                                    <b class="flex-1 text-sm text-slate-700" v-text="f.nama"></b>
                                    <button type="button" @click="utPilihSemuaFan(f)" class="px-2.5 py-1 rounded-lg text-[11px] font-bold ring-1"
                                        :class="f.semua ? 'bg-amber-500 text-white ring-amber-500' : 'bg-white text-amber-700 ring-amber-200 hover:bg-amber-50'"
                                        v-text="f.semua ? utTeks.lepasSemua : utTeks.pilihSemua"></button>
                                </div>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <label v-for="k in f.kitab" :key="k.id" class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm ring-1 cursor-pointer"
                                        :class="utForm.kitab_ids.includes(k.id) ? 'bg-amber-500 text-white ring-amber-500' : 'bg-[#f8fbfa] text-slate-600 ring-slate-200 hover:bg-white'">
                                        <input type="checkbox" :value="k.id" v-model="utForm.kitab_ids" class="sr-only">
                                        <span v-text="k.nama"></span>
                                    </label>
                                </div>
                                {{-- Soal & nilai fan ini: satu untuk seluruh fan, atau per kitab --}}
                                <div v-if="f.dipilih.length" class="mt-3 pt-3 border-t border-dashed border-slate-200">
                                    <div v-if="f.dipilih.length > 1" class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-semibold text-slate-500">{{ __('Soal & nilai') }}:</span>
                                        <button type="button" @click="utForm.gabung[f.id] = true" class="px-3 py-1.5 rounded-lg text-xs font-bold ring-1"
                                            :class="utForm.gabung[f.id] ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">{{ __('Satu untuk seluruh fan') }}</button>
                                        <button type="button" @click="utForm.gabung[f.id] = false" class="px-3 py-1.5 rounded-lg text-xs font-bold ring-1"
                                            :class="!utForm.gabung[f.id] ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">{{ __('Per kitab') }}</button>
                                    </div>
                                    <p class="text-xs text-amber-800" :class="f.dipilih.length > 1 ? 'mt-2' : ''">
                                        &rarr; <span v-text="utTeks.asatidMembuat.replace(/:n/g, utKelompokFan(f).length) + ' '"></span>
                                        <b v-text="utKelompokFan(f).join(' · ')"></b>
                                    </p>
                                </div>
                            </div>
                            <p v-if="!utFanDiBulan.length" class="text-xs text-amber-700">{{ __('Belum ada kitab yang diajarkan di bulan ini. Atur bulannya di Kurikulum & Kitab.') }}</p>
                        </div>
                    </div>

                    <label class="block sm:w-1/2"><span class="text-xs font-semibold text-slate-500">{{ __('Nilai maksimal') }}</span>
                        <input type="number" min="1" max="{{ \App\Models\Ujian::MAKS_NILAI }}" v-model.number="utForm.nilai_maks" required class="mt-1 {{ $inputUt }}"></label>

                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" v-model="utForm.is_active" class="rounded text-amber-600">
                        {{ __('Aktif (muncul di dasbor asatid)') }}
                    </label>
                    <div class="flex justify-end gap-2">
                        <button v-if="utForm.id" type="button" @click="utFormBaru()" class="px-4 py-2 rounded-2xl bg-white ring-1 ring-slate-200 text-sm font-semibold text-slate-600 hover:bg-slate-50">{{ __('Batal ubah') }}</button>
                        <button :disabled="utMenyimpan" class="px-5 py-2 rounded-2xl bg-amber-600 text-white text-sm font-bold hover:bg-amber-700 disabled:opacity-50">
                            <template v-if="utMenyimpan">{{ __('Menyimpan...') }}</template>
                            <template v-else-if="utForm.id">{{ __('Simpan perubahan') }}</template>
                            <template v-else>{{ __('Tambah ujian') }}</template>
                        </button>
                    </div>
                </form>
            </div>
            <div class="border-t border-slate-100 px-6 py-4 text-right">
                <button type="button" @click="utModalAtur = false" class="px-5 py-2.5 rounded-2xl bg-[#0b332c] text-white text-sm font-bold hover:bg-[#135347]">{{ __('Selesai') }}</button>
            </div>
        </div>
    </div>

    {{-- ===== Modal: Ubah nilai ujian ===== --}}
    <div v-if="utUbah" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 p-4 sm:items-center" @mousedown.self="utUbah = null">
        <form class="w-full max-w-md rounded-3xl bg-white shadow-xl" @submit.prevent="utSimpanUbah">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div class="min-w-0">
                    <h3 class="text-base font-extrabold text-slate-800">{{ __('Ubah Nilai Ujian') }}</h3>
                    <p class="text-xs text-slate-500 truncate" v-text="utUbah.siswa + ' · ' + (utUbah.kitab || '-')"></p>
                </div>
                <button type="button" @click="utUbah = null" class="w-8 h-8 rounded-xl text-slate-400 hover:bg-slate-100 flex items-center justify-center" aria-label="{{ __('Tutup') }}">{!! $tutupIkonUt !!}</button>
            </div>
            <div class="px-6 py-5 grid grid-cols-2 gap-3">
                <label class="block"><span class="text-[11px] font-semibold text-slate-500">{{ __('Nilai') }} <span class="text-slate-400" v-text="'(0–' + utUbah.nilai_maks + ')'"></span></span>
                    <input type="number" min="0" :max="utUbah.nilai_maks" v-model.number="utUbah.nilai" required class="mt-1 {{ $inputUt }} text-lg font-bold text-center"></label>
                <label class="block"><span class="text-[11px] font-semibold text-slate-500">{{ __('Tanggal') }}</span>
                    <input type="date" v-model="utUbah.tanggal" required class="mt-1 {{ $inputUt }}"></label>
            </div>
            <div class="border-t border-slate-100 px-6 py-4 flex justify-end gap-2">
                <button type="button" @click="utUbah = null" class="px-5 py-2.5 rounded-2xl bg-white ring-1 ring-slate-200 text-sm font-semibold text-slate-600 hover:bg-slate-50">{{ __('Batal') }}</button>
                <button :disabled="utMenyimpan" class="px-5 py-2.5 rounded-2xl bg-[#0b332c] text-white text-sm font-bold hover:bg-[#135347] disabled:opacity-50">
                    <template v-if="utMenyimpan">{{ __('Menyimpan...') }}</template>
                    <template v-else>{{ __('Simpan Perubahan') }}</template>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // Tab Ujian: dipasang sebagai mixins di aplikasi Vue halaman Kelas & Pelajaran (kelas.blade.php)
    window.UJIAN_TULIS = (function () {
        const RUTE = {
            ujian: @json(route('admin.penilaian.ujian.simpan')),
            wajib: @json(route('admin.penilaian.ujian.wajib', ['ujian' => '__ID__'])),
            hapusUjian: @json(route('admin.penilaian.ujian.hapus', ['ujian' => '__ID__'])),
            ubahNilai: @json(route('admin.penilaian.nilai-ujian.ubah', ['nilai' => '__ID__'])),
            hapusNilai: @json(route('admin.penilaian.nilai-ujian.hapus', ['nilai' => '__ID__'])),
        };
        async function kirim(url, method, body) {
            const res = await fetch(url, {
                method,
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                body: body ? JSON.stringify(body) : undefined,
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error((json.errors && Object.values(json.errors)[0][0]) || json.message || @js(__('Gagal menyimpan. Coba lagi.')));
            return json;
        }
        const gagal = (e) => (window.notifikasi ? window.notifikasi.gagal(e.message) : alert(e.message));
        const BULAN = @json($bulanUjian);   // [{id, nama, ta, aktif}] urut tahun ajaran & urutan
        const BULAN_AKTIF = (BULAN.find((b) => b.aktif) || {}).id || null;
        const formKosong = () => ({ id: null, nama: '', bulan_ids: BULAN_AKTIF ? [BULAN_AKTIF] : [], bidang_ilmu_id: '', kitab_ids: [], nilai_maks: 100, gabung: {}, is_active: true });
        // gabung = {fan_id: true} -> fan itu satu soal & satu nilai untuk seluruh kitabnya; selain itu per kitab
        const UJIAN = @json($ujianTulis);

        return {
            data: () => ({
                utUjian: UJIAN,
                utNilai: @json($nilaiUjian),
                utSoal: @json($soalUjian),
                utKelas: @json($kelasList),
                utTeks: {
                    perMaks: @js(__('Nilai sempurna :maks. Semua nilai di bawah ini per :maks, sesuai Pengaturan Ujian.')),
                    maksBeda: @js(__('Nilai sempurna tiap ujian tidak sama, jadi ditulis kecil di bawah nilainya.')),
                    sempurna: @js(__('sempurna :maks')),
                    // Kartu Bulan / Halaqoh / Pelajaran + daftar Belum mengumpulkan
                    bulan: @js(__('Bulan')), halaqoh: @js(__('Halaqoh')), ujian: @js(__('Ujian')),
                    semuaBulan: @js(__('Semua bulan')), semuaHalaqoh: @js(__('Semua halaqoh')), semuaUjian: @js(__('Semua ujian')),
                    jumlahUjian: @js(__(':n ujian')),
                    dari: @js(__(':n dari :total')),
                    dariNilai: @js(__('dari :total nilai')),
                    dariSantri: @js(__('dari :total santri sudah dinilai')),
                    ustadzBelum: @js(__(':n ustadz belum mengumpulkan')),
                    belumKumpul: @js(__('Belum mengumpulkan')),
                    // Tombol X: ustadz yang tidak wajib mengumpulkan nilai (di kartu = semua halaqoh, di daftar = halaqoh itu saja)
                    bebaskanHalaqoh: @js(__('Tidak wajib di halaqoh ini')),
                    bebaskan: @js(__('Tidak wajib mengumpulkan')), wajibkan: @js(__('Wajibkan lagi')), tidakWajib: @js(__('Tidak wajib')),
                    tidakDitunggu: @js(__('Tidak ada nilai yang ditunggu.')),
                    belumDijadwalkan: @js(__('Belum dijadwalkan')),
                    lihatSemua: @js(__('Tampilkan semua (:jumlah)')),
                    jumlahSantri: @js(__(':jumlah santri')),
                    cariUstadz: @js(__('Cari asatid / kitab / ujian / halaqoh…')),
                    cariSantri: @js(__('Nama / nomor santri / kitab…')),
                    semuaMasuk: @js(__('Semua nilai sudah masuk.')),
                    asatidTidakAda: @js(__('Tidak ada asatid yang cocok.')),
                    tidakAdaPelajaran: @js(__('Tidak ada pelajaran yang diujikan untuk pilihan ini.')),
                    nilaiLuar: @js(__('Termasuk :n nilai lama yang tidak dihitung di kartu (ujiannya dimatikan atau dihapus, atau pembagian kitabnya sudah diubah).')),
                    hpKoreksi: @js(__('Lewat HP: sedang dikoreksi :nama (:n dari :total)')),
                    hpBelumKirim: @js(__('Lewat HP: :n jawaban belum dikirim ke ustadz')),
                    hpBelumJawab: @js(__('Lewat HP: siswa belum menjawab')),
                    aktif: @js(__('aktif')), mati: @js(__('mati')), aktifBesar: @js(__('Aktif')), matiBesar: @js(__('Mati')), ta: @js(__('TA')), kitab: @js(__('kitab')), menunggu: @js(__('menunggu')), kelompok: @js(__('Kelompok')), seluruhFan: @js(__('Seluruh fan')), asatidMembuat: @js(__('Asatid membuat :n soal & :n nilai:')), pilihSemua: @js(__('Pilih semua')), lepasSemua: @js(__('Lepas semua')), tanpaFan: @js(__('Tanpa fan')), fan: @js(__('Fan')) },
                utPanel: @json($panelUjian),   // nilai | soal | jawaban | tugas
                utBulan: BULAN,
                utPengumpul: @json($pengumpulUjian), // siapa yang harus mengumpulkan nilai, dari Jadwal Mengajar (JadwalMengajar::pengumpulUjian)
                // Kartu yang dipilih, awalnya semua (''). kelompok = kitab di dalam ujian itu, kelas 0 = tanpa kelas
                utSaring: { bulan: '', ujian: '', kelompok: '', kelas: '', cari: '' },
                utTampil: 'belum',             // belum | daftar | rekap
                utSemuaKartu: false,           // awalnya 6 kartu pelajaran dulu
                utBuka: [],                    // tugas yang semua nama santrinya sedang dibuka
                utModalAtur: false,
                utForm: formKosong(),
                utUbah: null,
                utMenyimpan: false,
                utMenghapus: null,
            }),
            watch: { utUjian() { this.utRapikanSaring(); } },
            computed: {
                utUjianTerpilih() { return this.utUjian.find((u) => u.id === this.utSaring.ujian) || null; },
                // Kitab aktif yang diajarkan di salah satu bulan yang dicentang (Kurikulum: tahun ajaran + bulan ke-).
                // Kitab yang sudah dicentang tetap ikut tampil (mis. ujian lama yang kurikulumnya berubah).
                utKitabDiBulan() {
                    return this.kitabFan.filter((k) => this.utDiajarkan(k) || this.utForm.kitab_ids.includes(k.id));
                },
                // Fan yang punya kitab di bulan itu, masing-masing dengan kitabnya (id 0 = kitab tanpa fan)
                utFanDiBulan() {
                    const per = {};
                    this.utKitabDiBulan.forEach((k) => {
                        const id = k.bidang_ilmu_id || 0;
                        (per[id] ||= { id, nama: this.utNamaFan(id) || this.utTeks.tanpaFan, kitab: [] }).kitab.push(k);
                    });
                    return Object.values(per)
                        .map((f) => ({ ...f, dipilih: f.kitab.filter((k) => this.utForm.kitab_ids.includes(k.id)), semua: f.kitab.every((k) => this.utForm.kitab_ids.includes(k.id)) }))
                        .sort((a, b) => (a.id === 0) - (b.id === 0) || a.nama.localeCompare(b.nama));
                },
                // Bulan yang dipakai ujian mana pun (untuk tombol saringan)
                utBulanDipakai() {
                    const dipakai = new Set(this.utUjian.flatMap((u) => u.bulan_ids));
                    return this.utBulan.filter((b) => dipakai.has(b.id));
                },
                // Ujian di bulan terpilih ("Semua bulan" = semua ujian)
                utUjianBulan() { return this.utUjian.filter((u) => !this.utSaring.bulan || u.bulan_ids.includes(this.utSaring.bulan)); },
                utIdUjianBulan() { return new Set(this.utUjianBulan.map((u) => u.id)); },
                // Centang bulan di form, dikelompokkan per tahun ajaran
                utBulanPerTa() {
                    const per = [];
                    this.utBulan.forEach((b) => {
                        let t = per.find((x) => x.ta === b.ta);
                        if (!t) per.push((t = { ta: b.ta, bulan: [] }));
                        t.bulan.push(b);
                    });
                    return per;
                },
                // Kitab yang dicentang (dari fan mana saja), urut fan lalu nama
                utKitabDipilih() {
                    return this.kitabFan.filter((k) => this.utForm.kitab_ids.includes(k.id))
                        .sort((a, b) => this.utNamaFan(a.bidang_ilmu_id).localeCompare(this.utNamaFan(b.bidang_ilmu_id)) || a.nama.localeCompare(b.nama));
                },
                /* ===== Kartu: siapa yang sudah & belum mengumpulkan nilai ===== */
                // Satu tugas = satu ujian, satu kitab (kelompok), satu halaqoh: santri yang sudah & belum dinilai + ustadznya menurut jadwal.
                // Santri yang pindah halaqoh dihitung sekali: di halaqohnya sekarang, atau di halaqoh saat dinilai kalau yang sekarang tidak ikut ujian itu.
                utHitungan() {
                    const kini = new Map(this.siswaList.map((s) => [s.siswa_id, s.kelas_id]));
                    const kelas = [...this.utKelas, { id: 0, nama: this.liTeks.tanpaKelas }];
                    const santri = {}, jadwal = {}, nilai = {}, tempat = {}, tugas = [];
                    [...this.siswaList].sort((a, b) => a.siswa.localeCompare(b.siswa)).forEach((s) => (santri[s.kelas_id || 0] ||= []).push(s));
                    this.utPengumpul.jadwal.forEach((j) => { (jadwal[j.ujian_id + '|' + j.kelompok] ||= {})[j.kelas_id] = j; });
                    this.utNilai.forEach((n) => (nilai[n.ujian_id + '|' + n.kelompok] ||= []).push(n));
                    this.utUjian.forEach((u) => u.kelompok.forEach((g) => {
                        const kartu = u.id + '|' + g.kunci;
                        const terjadwal = jadwal[kartu] || {}, masuk = nilai[kartu] || [];
                        const ikut = new Set([...Object.keys(terjadwal).map(Number), ...masuk.map((n) => n.kelas_id || 0)]);
                        const dinilai = new Set(masuk.map((n) => n.siswa_id));
                        masuk.forEach((n) => { tempat[n.id] = ikut.has(kini.get(n.siswa_id)) ? kini.get(n.siswa_id) : n.kelas_id || 0; });
                        kelas.filter((k) => ikut.has(k.id)).forEach((k) => {
                            const angka = masuk.filter((n) => tempat[n.id] === k.id).map((n) => n.nilai);
                            const { ustadz, bebas, sebagian } = terjadwal[k.id] || { ustadz: [], bebas: [], sebagian: [] };
                            // Semua ustadznya dibebaskan admin (tombol X) = nilainya tidak ditunggu
                            const belum = k.is_active && (ustadz.length || !bebas.length) ? (santri[k.id] || []).filter((s) => !dinilai.has(s.siswa_id)) : [];
                            if (angka.length + belum.length + bebas.length) tugas.push({ kunci: kartu + '|' + k.id, kartu, ujian: u, kelompok: g, kelas_id: k.id, kelas: k.nama, ustadz, bebas, sebagian, angka, belum, sudah: angka.length, total: angka.length + belum.length });
                        });
                    }));
                    return { tugas, tempat, terjadwal: new Set(Object.keys(jadwal)) };
                },
                // Ujian yang punya kartu: yang aktif, atau yang dimatikan tetapi sedang dipilih
                utUjianTampil() { return this.utUjianBulan.filter((u) => u.is_active || u.id === this.utSaring.ujian); },
                utUjianMati() { return this.utUjianBulan.filter((u) => !u.is_active); },
                utTugasBulan() {
                    const id = new Set(this.utUjianTampil.map((u) => u.id));
                    return this.utHitungan.tugas.filter((t) => id.has(t.ujian.id));
                },
                utKartuHalaqoh() {
                    const tugas = this.utTugasBulan.filter((t) => t.ujian.is_active);
                    const ada = new Set(tugas.map((t) => t.kelas_id));
                    return [
                        { id: '', nama: this.utTeks.semuaHalaqoh, hitung: this.utJumlah(tugas) },
                        ...[...this.utKelas.filter((k) => k.is_active || ada.has(k.id)), ...(ada.has(0) ? [{ id: 0, nama: this.liTeks.tanpaKelas }] : [])]
                            .map((k) => ({ id: k.id, nama: k.nama, hitung: { ...this.utJumlah(tugas.filter((t) => t.kelas_id === k.id)), kosong: !this.siswaList.some((s) => s.kelas_id === k.id) } })),
                    ];
                },
                // Baris kartu kecil. Panel Nilai: Bulan, Halaqoh. Soal: Bulan, Ujian. Jawaban & Tugas: Bulan, Ujian, Halaqoh
                utBarisKartu() {
                    const nilai = this.utPanel === 'nilai';
                    const aktif = this.utHitungan.tugas.filter((t) => t.ujian.is_active);
                    const isi = (cocok) => {
                        const n = this.utUjian.filter((u) => u.is_active && cocok(u)).length;
                        return { ket: this.utT('jumlahUjian', { n }), hitung: nilai && n > 0 && this.utJumlah(aktif.filter((t) => cocok(t.ujian))) };
                    };
                    const bulan = this.utBulanDipakai.map((b) => {
                        const { ket, hitung } = isi((u) => u.bulan_ids.includes(b.id));
                        return { id: b.id, nama: b.nama + (b.aktif ? ' (' + this.utTeks.aktif + ')' : ''), ket: [b.ta, ket].filter(Boolean).join(' · '), hitung };
                    });
                    const ujian = this.utUjianBulan.map((u) => ({ id: u.id, nama: u.judul + (u.is_active ? '' : ' (' + this.utTeks.mati + ')'), ket: this.utNamaBulan(u.bulan_ids) }));
                    return [
                        ...(bulan.length ? [{ jenis: 'bulan', judul: this.utTeks.bulan, kartu: [{ id: '', nama: this.utTeks.semuaBulan, ...isi(() => true) }, ...bulan] }] : []),
                        ...(nilai ? [] : [{ jenis: 'ujian', judul: this.utTeks.ujian, kartu: [{ id: '', nama: this.utTeks.semuaUjian }, ...ujian] }]),
                        ...(this.utPanel === 'soal' ? [] : [{ jenis: 'kelas', judul: this.utTeks.halaqoh, kartu: nilai ? this.utKartuHalaqoh : this.utKartuHalaqoh.map(({ id, nama }) => ({ id, nama })) }]),
                    ];
                },
                // Kartu pelajaran: satu per ujian & kitab. Urutan: belum lengkap, belum terjadwal, lalu yang sudah lengkap
                utKartu() {
                    const kelas = this.utSaring.kelas;
                    const urut = (k) => (!k.total ? 1 : (k.sudah < k.total ? 0 : 2));
                    return this.utUjianTampil.flatMap((u) => u.kelompok.map((g) => {
                        const kunci = u.id + '|' + g.kunci;
                        const tugas = this.utTugasBulan.filter((t) => t.kartu === kunci && (kelas === '' || t.kelas_id === kelas));
                        return { kunci, ujian: u, kelompok: g, fan: g.fan, nama: g.nama, tugas: tugas.filter((t) => t.total), daftarBebas: this.utDaftarBebas(tugas), terjadwal: this.utHitungan.terjadwal.has(kunci), nilai: tugas.flatMap((t) => t.angka), ...this.utJumlah(tugas) };
                    })).filter((k) => kelas === '' || k.total || k.bebas.length).sort((a, b) => urut(a) - urut(b));
                },
                utKartuTampil() { return this.utKartu.filter((k, i) => this.utSemuaKartu || i < 6 || this.utKartuDipilih(k)); },
                // Tanda pilihan di atas daftar; ✕ = kembali ke semua
                utDipilih() {
                    const s = this.utSaring, u = this.utUjianTerpilih;
                    const kelas = this.utKartuHalaqoh.find((k) => k.id === s.kelas);
                    return [
                        s.bulan && { jenis: 'bulan', teks: this.utNamaBulan([s.bulan]) },
                        s.kelas !== '' && kelas && { jenis: 'kelas', teks: kelas.nama },
                        u && { jenis: 'ujian', teks: [u.nama, (u.kelompok.find((k) => k.kunci === s.kelompok) || {}).nama].filter(Boolean).join(' · ') },
                    ].filter(Boolean);
                },
                // Tugas sesuai semua kartu yang dipilih
                utTugasPilihan() {
                    const s = this.utSaring;
                    return this.utTugasBulan.filter((t) => (s.kelas === '' || t.kelas_id === s.kelas) && (!s.ujian || t.ujian.id === s.ujian) && (!s.kelompok || t.kelompok.kunci === s.kelompok));
                },
                // Ustadz yang nilainya belum lengkap. id 0 = ustadznya belum ditentukan di jadwal, ditaruh paling atas
                utBelum() {
                    const per = {};
                    this.utTugasPilihan.filter((t) => t.ustadz.length || !t.bebas.length).forEach((t) => (t.ustadz.length ? t.ustadz : [0]).forEach((id) => (per[id] ||= []).push(t)));
                    return Object.keys(per).map(Number).map((id) => ({
                        ...this.utJumlah(per[id]), id, nama: this.utNamaUstadz(id), arab: (this.utPengumpul.ustadz.find((a) => a.id === id) || {}).arab,
                        tugas: per[id].filter((t) => t.belum.length),
                    })).filter((a) => a.tugas.length).sort((a, b) => (a.id !== 0) - (b.id !== 0) || !!a.sudah - !!b.sudah || a.nama.localeCompare(b.nama));
                },
                // Ikut pencarian: hanya pelajaran & halaqoh yang cocok (nama ustadz yang cocok = semua miliknya)
                utBelumTampil() {
                    return this.utBelum.map((a) => ({ ...a, tugas: a.tugas.filter((t) => cocokCari(this.utSaring.cari, a.nama, a.arab, t.kelompok.nama, t.kelas, t.ujian.nama, ...t.belum.flatMap((s) => [s.siswa, s.arab, s.nomor]))) }))
                        .filter((a) => a.tugas.length);
                },
                utTanpaJadwal() { return this.utKartu.filter((k) => !k.total && !k.terjadwal && (!this.utSaring.ujian || this.utKartuDipilih(k))); },
                utRuteJadwal() { return this.nhRuteJadwal && this.nhRuteJadwal + (this.utSaring.bulan ? '?bulan=' + this.utSaring.bulan : ''); },
                utSelesai() { return this.utTugasPilihan.some((t) => t.total) && !this.utBelum.length && !this.utTanpaJadwal.length; },
                // Tulisan kalau tidak ada ustadz yang tampil. '' = sudah dijelaskan di kotak kuning (belum ada di Jadwal Mengajar)
                utPesanKosong() {
                    if (this.utSelesai) return this.utTeks.semuaMasuk;
                    if (this.utBelum.length) return this.utTeks.asatidTidakAda;
                    if (!this.utKartu.length) return this.utTeks.tidakAdaPelajaran;
                    if (this.utTanpaJadwal.length) return '';
                    return this.utTugasPilihan.length ? this.utTeks.tidakDitunggu : this.nhTeks.asatid.kosong;
                },

                /* ===== Nilai ===== */
                // Nilai ujian yang dipilih (atau semua ujian di bulan itu) dan halaqoh yang dipilih
                utNilaiUjian() {
                    const s = this.utSaring, tempat = this.utHitungan.tempat;
                    return this.utNilai.filter((n) => (s.ujian ? n.ujian_id === s.ujian : (!s.bulan || this.utIdUjianBulan.has(n.ujian_id)))
                        && (s.kelas === '' || (n.id in tempat ? tempat[n.id] : n.kelas_id || 0) === s.kelas));
                },
                utNilaiTersaring() { return this.utNilaiUjian.filter((n) => !this.utSaring.kelompok || n.kelompok === this.utSaring.kelompok); },
                // Yang tampil di daftar: ikut pencarian. Rekap selalu memuat semua kitab ujian itu
                utNilaiTampil() {
                    return (this.utTampil === 'rekap' ? this.utNilaiUjian : this.utNilaiTersaring)
                        .filter((n) => cocokCari(this.utSaring.cari, n.siswa, n.arab, n.nomor, n.kitab)); // lihat resources/js/app.js
                },
                // Nilai lama yang ada di daftar tetapi tidak ikut dihitung di kartu
                utNilaiLuar() {
                    const id = new Set(this.utUjianTampil.map((u) => u.id));
                    return this.utNilaiTampil.filter((n) => !(n.id in this.utHitungan.tempat && id.has(n.ujian_id))).length;
                },
                // Nilai sempurna yang sama untuk semua nilai yang tampil. Berbeda-beda = null, jadi ditulis di bawah tiap nilai
                utMaksSama() {
                    const m = [...new Set(this.utNilaiTampil.map((n) => n.nilai_maks))];
                    return m.length === 1 ? m[0] : null;
                },
                // Satu baris per santri: nilai tiap kitab + rata-rata
                utRekap() {
                    const u = this.utUjianTerpilih;
                    if (!u) return [];
                    const peta = {};
                    this.utNilaiTampil.forEach((n) => {
                        const r = peta[n.siswa_id] ||= { siswa_id: n.siswa_id, siswa: n.siswa, arab: n.arab, halaqoh: n.halaqoh, nilai: {}, maks: {}, persen: [] };
                        r.nilai[n.kelompok] = n.nilai;
                        r.maks[n.kelompok] = n.nilai_maks;
                        r.persen.push(n.persen);
                    });
                    return Object.values(peta).map((r) => {
                        const v = Object.values(r.nilai);
                        return { ...r, rata: v.reduce((a, b) => a + b, 0) / v.length, persen: r.persen.reduce((a, b) => a + b, 0) / r.persen.length };
                    }).sort((a, b) => b.rata - a.rata || a.siswa.localeCompare(b.siswa));
                },
            },
            methods: {
                // Pindah panel; alamat ?panel=... ikut berubah
                utPilihPanel(p) {
                    this.utPanel = p;
                    const url = new URL(location.href);
                    url.searchParams.set('panel', p);
                    history.replaceState(null, '', url);
                },
                // Tulisan dengan isian, mis. utT('dari', { n: 2, total: 10 })
                utT(nama, isi) { return this.utTeks[nama].replace(/:([a-z]+)/g, (asli, k) => (k in isi ? isi[k] : asli)); },
                // Kartu diklik: jadi pilihan (diklik lagi = kembali ke semua)
                utPilih(jenis, id) {
                    const s = this.utSaring;
                    s[jenis] = s[jenis] === id ? '' : id;
                    if (jenis === 'ujian') s.kelompok = '';
                    // Pelajaran yang dipilih tidak ada di bulan / halaqoh itu: kembali ke semua pelajaran
                    else if (this.utPanel === 'nilai' && !this.utKartu.some((k) => this.utKartuDipilih(k))) s.ujian = '';
                    this.utRapikanSaring();
                },
                // Dari kartu pelajaran: daftar di bawahnya langsung ke pelajaran (dan halaqoh) itu
                utPilihKartu(k, tampil, kelasId = this.utSaring.kelas) {
                    Object.assign(this.utSaring, { ujian: k.ujian.id, kelompok: k.kelompok.kunci, kelas: kelasId, cari: '' });
                    this.utTampil = tampil;
                    this.$nextTick(() => this.$refs.utDaftar?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
                },
                utKartuDipilih(k) { return k.ujian.id === this.utSaring.ujian && (!this.utSaring.kelompok || k.kelompok.kunci === this.utSaring.kelompok); },
                // Pilihan yang sudah tidak ada (bulan diganti, ujian diubah / dihapus) kembali ke semua
                utRapikanSaring() {
                    const s = this.utSaring;
                    if (!this.utBulanDipakai.some((b) => b.id === s.bulan)) s.bulan = '';
                    if (!this.utUjianBulan.some((u) => u.id === s.ujian)) s.ujian = '';
                    if (!this.utUjianTerpilih?.kelompok.some((k) => k.kunci === s.kelompok)) s.kelompok = '';
                    if (!this.utKartuHalaqoh.some((k) => k.id === s.kelas)) s.kelas = '';
                    if (!s.ujian && this.utTampil === 'rekap') this.utTampil = 'daftar';
                },
                // Hitungan beberapa tugas sekaligus + ustadz yang nilainya belum lengkap
                utJumlah(tugas) {
                    const sudah = tugas.reduce((n, t) => n + t.sudah, 0), total = tugas.reduce((n, t) => n + t.total, 0);
                    const belum = tugas.filter((t) => t.belum.length);
                    return { sudah, total, persen: total ? Math.floor(sudah / total * 100) : 0, ustadz: [...new Set(belum.flatMap((t) => t.ustadz))], bebas: [...new Set(tugas.flatMap((t) => t.bebas))], tanpaUstadz: belum.some((t) => !t.ustadz.length) };
                },
                // Baris "Tidak wajib" di kartu: yang bebas di semua halaqoh cukup namanya, yang sebagian ditulis halaqohnya
                utDaftarBebas(tugas) {
                    const per = {};
                    tugas.forEach((t) => t.bebas.forEach((id) => {
                        const satu = t.sebagian.includes(id), kunci = satu ? id + '-' + t.kelas_id : String(id);
                        per[kunci] ||= { kunci, id, kelas_id: satu ? t.kelas_id : null, nama: this.utNamaUstadz(id) + (satu ? ' (' + t.kelas + ')' : '') };
                    }));
                    return Object.values(per);
                },
                utStatus(h) {
                    if (!h.total) return { teks: h.kosong ? this.nhTeks.asatid.kosong : (h.bebas.length ? this.utTeks.tidakWajib : this.utTeks.belumDijadwalkan), warna: 'text-slate-500' };
                    if (h.sudah === h.total) return { teks: this.nhTeks.asatid.lengkap, warna: 'text-emerald-700' };
                    return h.ustadz.length ? { teks: this.utT('ustadzBelum', { n: h.ustadz.length }), warna: 'text-rose-700' } : { teks: this.nhTeks.tanpaAsatid, warna: 'text-amber-700' };
                },
                utNamaUstadz(id) {
                    const a = this.utPengumpul.ustadz.find((x) => x.id === id);
                    return a ? a.nama + (a.aktif ? '' : ' (' + this.nhTeks.nonaktif + ')') : this.nhTeks.tanpaAsatid;
                },
                // Nama santri yang belum dinilai: yang dicari, atau 6 pertama. Belum ada satu pun yang dinilai = cukup jumlahnya. Diklik = semua
                utNamaBelum(a, t) {
                    if (this.utBuka.includes(a.id + '|' + t.kunci)) return t.belum;
                    const dicari = this.utSaring.cari.trim() ? t.belum.filter((s) => cocokCari(this.utSaring.cari, s.siswa, s.arab, s.nomor)) : [];
                    return dicari.length ? dicari : t.belum.slice(0, t.sudah ? 6 : 0);
                },
                utJumlahSoal(k, status) {
                    return this.utSoal.filter((x) => x.ujian_id === k.ujian.id && x.status === status && [...x.kitab_ids].sort((a, b) => a - b).join('-') === k.kelompok.kunci).length;
                },
                // Ujian lewat HP: sampai di mana jawabannya (kosong = ujian kertas)
                utLewatHp(t) {
                    const sama = (x) => x.ujian_id === t.ujian.id && x.kelompok === t.kelompok.kunci && (x.kelas_id || 0) === t.kelas_id;
                    const kartu = this.hpKartu.filter(sama), baru = kartu.reduce((n, k) => n + k.baru, 0);
                    return [
                        ...this.hpTugas.filter((x) => sama(x) && !x.selesai).map((x) => this.utT('hpKoreksi', { nama: x.ustadz || '-', n: x.dikoreksi, total: x.siswa })),
                        baru ? this.utT('hpBelumKirim', { n: baru }) : (kartu.length ? this.utTeks.hpBelumJawab : ''),
                    ].filter(Boolean).join(' · ');
                },
                utBukaAtur() { this.utFormBaru(); this.utModalAtur = true; },
                // Tombol "Ubah pengaturan" di kartu info: buka Pengaturan Ujian langsung pada ujian ini
                utBukaUbahUjian(u) { this.utUbahUjian(u); this.utModalAtur = true; },
                utNamaBulan(ids) { return this.utBulan.filter((b) => (ids || []).includes(b.id)).map((b) => b.nama).join(', '); },
                // Pilihan soal & nilai untuk satu fan (yang akan dilihat asatid)
                utKelompokFan(f) {
                    // Satu untuk seluruh fan: tetap ditulis nama kitabnya, mis. "jurmiyyah + متممة"
                    const awal = f.id ? f.nama + ': ' : '';   // fan di depan, "Nahwu: jurmiyyah + متممة"
                    if (this.utForm.gabung[f.id] && f.dipilih.length > 1) return [awal + f.dipilih.map((k) => k.nama).join(' + ')];
                    return f.dipilih.map((k) => awal + k.nama);
                },
                // Pilihan per fan -> cara_soal + kelompok_soal yang disimpan (tanpa ubah database):
                // semua fan "satu" = seluruh_fan, semua "per kitab" = per_kitab, campuran = kelompok
                utCaraSimpan(ids) {
                    const per = {};
                    ids.forEach((id) => (per[(this.kitabFan.find((k) => k.id === id) || {}).bidang_ilmu_id || 0] ||= []).push(id));
                    const fan = Object.entries(per).filter(([, g]) => g.length > 1);
                    const gabung = fan.filter(([id]) => this.utForm.gabung[id]);
                    if (!gabung.length) return { cara_soal: 'per_kitab', kelompok_soal: null };
                    if (gabung.length === fan.length) return { cara_soal: 'seluruh_fan', kelompok_soal: null };
                    return {
                        cara_soal: 'kelompok',
                        kelompok_soal: Object.entries(per).flatMap(([id, g]) => (this.utForm.gabung[id] && g.length > 1 ? [g] : g.map((k) => [k]))),
                    };
                },
                utFormBaru() { this.utForm = formKosong(); },
                // Kitab aktif ini diajarkan di salah satu bulan yang dicentang? (kosong tahun ajaran / bulan ke- = semua)
                utDiajarkan(k) {
                    return !!k.is_active && this.utBulan.some((b) => this.utForm.bulan_ids.includes(b.id)
                        && (!k.tahun_ajaran_id || k.tahun_ajaran_id === b.ta_id)
                        && (!k.bulan_ke || !k.bulan_ke.length || k.bulan_ke.map(Number).includes(b.urutan)));
                },
                utNamaFan(id) { return id ? (this.fanList.find((f) => f.id === id) || {}).nama || '' : ''; },
                // Tombol "Pilih semua / Lepas semua" di satu fan
                utPilihSemuaFan(f) {
                    const ids = f.kitab.map((k) => k.id);
                    this.utForm.kitab_ids = f.semua
                        ? this.utForm.kitab_ids.filter((id) => !ids.includes(id))
                        : [...new Set([...this.utForm.kitab_ids, ...ids])];
                },
                // Bulan diganti: kitab yang tidak diajarkan lagi di bulan itu dilepas
                utRapikanPilihan() {
                    const f = this.utForm;
                    f.kitab_ids = f.kitab_ids.filter((id) => this.utDiajarkan(this.kitabFan.find((k) => k.id === id) || {}));
                },
                utUbahUjian(u) {
                    // Pilihan tiap fan dari pengaturan tersimpan: seluruh_fan = semua fan "satu";
                    // kelompok = fan yang kitabnya digabung dalam satu kelompok (lebih dari satu kitab)
                    const fanDari = (id) => (this.kitabFan.find((k) => k.id === id) || {}).bidang_ilmu_id || 0;
                    const gabung = {};
                    if (u.cara_soal === 'seluruh_fan') u.kitab_ids.forEach((id) => { gabung[fanDari(id)] = true; });
                    if (u.cara_soal === 'kelompok') (u.kelompok_soal || []).filter((g) => g.length > 1).forEach((g) => { gabung[fanDari(g[0])] = true; });
                    this.utForm = {
                        id: u.id, nama: u.nama || '', bulan_ids: [...u.bulan_ids], bidang_ilmu_id: u.bidang_ilmu_id || '', kitab_ids: [...u.kitab_ids],
                        nilai_maks: u.nilai_maks, gabung, is_active: u.is_active,
                    };
                },
                async utKirimUjian(isi) {
                    this.utMenyimpan = true;
                    try {
                        const json = await kirim(RUTE.ujian, 'POST', isi);
                        this.utPengumpul = json.pengumpul;
                        this.utUjian = json.ujian;
                        window.notifikasi?.sukses(json.message);
                        return true;
                    } catch (e) { gagal(e); return false; } finally { this.utMenyimpan = false; }
                },
                async utSimpanUjian() {
                    const f = this.utForm;
                    if (!f.bulan_ids.length) return gagal(new Error(@js(__('Centang minimal satu bulan.'))));
                    if (!f.nama.trim()) return gagal(new Error(@js(__('Tulis nama ujian dulu.'))));
                    if (!f.kitab_ids.length) return gagal(new Error(@js(__('Centang minimal satu kitab.'))));
                    const ids = this.utKitabDipilih.map((k) => k.id);
                    if (await this.utKirimUjian({
                        id: f.id, nama: f.nama.trim(), bulan_ids: f.bulan_ids, kitab_ids: ids,
                        nilai_maks: f.nilai_maks, is_active: f.is_active, ...this.utCaraSimpan(ids),
                    })) this.utFormBaru();
                },
                // Tombol X: ustadz ini tidak wajib mengumpulkan nilainya (wajib = true: wajib lagi). kelasId diisi = halaqoh itu saja. k = kartu atau tugas
                async utAturWajib(k, id, wajib, kelasId = null) {
                    if (this.utMenyimpan) return;
                    this.utMenyimpan = true;
                    try {
                        const json = await kirim(RUTE.wajib.replace('__ID__', k.ujian.id), 'PUT', { kelompok: k.kelompok.kunci, user_id: id, kelas_id: kelasId, wajib });
                        this.utPengumpul = json.pengumpul;
                        this.utRapikanSaring();
                        window.notifikasi?.sukses(json.message);
                    } catch (e) { gagal(e); } finally { this.utMenyimpan = false; }
                },
                utAktifkan(u) {
                    this.utKirimUjian({
                        id: u.id, nama: u.nama || u.judul, bulan_ids: u.bulan_ids, bidang_ilmu_id: u.bidang_ilmu_id, kitab_ids: u.kitab_ids, nilai_maks: u.nilai_maks,
                        cara_soal: u.cara_soal, kelompok_soal: u.kelompok_soal, is_active: !u.is_active,
                    });
                },
                async utHapusUjian(u) {
                    if (!confirm(@js(__('Hapus ujian :nama? Nilai & soal yang sudah ada tetap tersimpan.')).replace(':nama', u.judul))) return;
                    try {
                        const json = await kirim(RUTE.hapusUjian.replace('__ID__', u.id), 'DELETE');
                        this.utUjian = json.ujian;
                        if (this.utForm.id === u.id) this.utFormBaru();
                        window.notifikasi?.sukses(json.message);
                    } catch (e) { gagal(e); }
                },
                utBukaUbah(n) { this.utUbah = { ...n }; },
                async utSimpanUbah() {
                    const u = this.utUbah;
                    this.utMenyimpan = true;
                    try {
                        const json = await kirim(RUTE.ubahNilai.replace('__ID__', u.id), 'PUT', { nilai: u.nilai, tanggal: u.tanggal });
                        this.utNilai = this.utNilai.map((x) => (x.id === u.id ? json.baris : x));
                        this.utUbah = null;
                        window.notifikasi?.sukses(json.message);
                    } catch (e) { gagal(e); } finally { this.utMenyimpan = false; }
                },
                async utHapusNilai(n) {
                    if (!confirm(@js(__('Hapus nilai ujian :nama (:kitab)?')).replace(':nama', n.siswa).replace(':kitab', n.kitab || '-'))) return;
                    this.utMenghapus = n.id;
                    try {
                        const json = await kirim(RUTE.hapusNilai.replace('__ID__', n.id), 'DELETE');
                        this.utNilai = this.utNilai.filter((x) => x.id !== n.id);
                        window.notifikasi?.sukses(json.message);
                    } catch (e) { gagal(e); } finally { this.utMenghapus = null; }
                },
            },
        };
    })();
</script>
@endpush
