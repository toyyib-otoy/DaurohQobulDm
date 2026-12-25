{{--
    Akun Asatid > Penilaian > Ujian Akhir > Ujian Manual > Koreksi dengan Scan (Asatid\KoreksiScanController@index).
    Urutannya sama dengan Isi Nilai Manual: 1) ujian & kitab  2) halaqoh  3) tanggal ujian  4) nama santri.
    Ketuk nama santri -> foto lembar jawabannya (partials/foto-lembar) -> halaman koreksi (asatid/penilaian/koreksi, mode scan).
    Kuncinya dari soal yang disetujui admin untuk kitab & halaqoh itu. Kalau soalnya lebih dari satu, ustadz memilih dulu soal yang dikerjakan.
    Pilihan disimpan di alamat halaman (?ujian=&kelompok=&kelas=&tanggal=&soal=), jadi tetap ada saat kembali dari halaman koreksi.
    Data sama dengan Isi Nilai Manual: $ujian, $bukanTugas, $kelasList, $hariIni. Santri & keadaan lembarnya dari scan.peserta (JSON).
    Vue: #koreksi-scan.
--}}
@extends('layouts.asatid')

@section('judul', __('Koreksi dengan Scan'))
@section('kembali', route('asatid.penilaian.ujian.manual'))

@section('content')
@php
$kartu = 'bg-white rounded-3xl ring-1 ring-[#0b332c]/[0.06] shadow-[0_1px_2px_rgba(16,24,40,0.04),0_12px_32px_-16px_rgba(11,51,44,0.18)]';
$input = 'w-full rounded-2xl bg-[#f8fbfa] ring-1 ring-slate-200/80 border-0 px-4 py-3 text-[15px] text-slate-800 focus:ring-2 focus:ring-sky-500 outline-none';
$nomor = 'w-6 h-6 rounded-full bg-[#0b332c] text-white text-xs flex items-center justify-center';
$pilihan = 'px-3.5 py-2 rounded-2xl text-sm font-semibold ring-1 transition';
$aktif = "'bg-sky-600 text-white ring-sky-600' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'";
@endphp

{{-- Gerakan "naik" di layouts/asatid dilepas setelah selesai. Kalau tidak, batang bawah & jendela menempel ke ujung halaman, bukan ke layar. --}}
<style>
    .anim-naik { animation-fill-mode: backwards; }
    #status-koneksi .bottom-5 { bottom: 6rem; }
</style>

<div id="koreksi-scan" v-cloak class="space-y-5 pb-28">
    {{-- ===== Hero ===== --}}
    <section class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-[#135347] via-[#0b332c] to-[#071f1a] text-white p-6">
        <div class="pointer-events-none absolute inset-0 opacity-60" style="background-image: radial-gradient(rgba(255,255,255,0.07) 1px, transparent 1px); background-size: 18px 18px;"></div>
        <div class="pointer-events-none absolute -top-20 -right-10 w-64 h-64 rounded-full bg-sky-400/25 blur-3xl"></div>
        <div class="relative flex items-center gap-4">
            <span class="w-14 h-14 shrink-0 rounded-2xl bg-gradient-to-br from-sky-400 to-blue-600 flex items-center justify-center shadow-lg shadow-black/20">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 3.75H6A2.25 2.25 0 003.75 6v1.5M16.5 3.75H18A2.25 2.25 0 0120.25 6v1.5m0 9V18A2.25 2.25 0 0118 20.25h-1.5m-9 0H6A2.25 2.25 0 013.75 18v-1.5M3.75 12h16.5"/></svg>
            </span>
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-amber-200/80">{{ __('Ujian Manual') }}</p>
                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">{{ __('Koreksi dengan Scan') }}</h2>
                <p class="text-sm text-white/70">{{ __('Pilih ujian & kitab, halaqoh, lalu foto lembar jawaban tiap santri.') }}</p>
            </div>
        </div>
    </section>

    @if (! count($ujian))
    <p class="p-4 rounded-2xl bg-amber-50 ring-1 ring-amber-200 text-sm text-amber-900">
        @if ($bukanTugas)
        {{ __('Tidak ada ujian untuk kitab dan halaqoh yang Anda ajar. Kalau seharusnya ada, minta admin memeriksa Jadwal Mengajar.') }}
        @else
        {{ __('Belum ada ujian yang aktif. Minta admin mengaturnya di Penilaian') }} &rsaquo; {{ __('Kelas & Pelajaran') }} &rsaquo; {{ __('Ujian') }}.
        @endif
    </p>
    @endif

    {{-- ===== 1. Ujian & kitab ===== --}}
    <section class="{{ $kartu }} p-5">
        <h3 class="flex items-center gap-2 font-bold text-slate-800"><span class="{{ $nomor }}">1</span>{{ __('Ujian & kitab') }}</h3>
        <div class="mt-3 space-y-3">
            <div v-for="u in ujian" :key="u.id" class="rounded-2xl ring-1 p-3" :class="form.ujian_id === u.id ? 'ring-sky-300 bg-sky-50/50' : 'ring-slate-200'">
                <p class="text-sm font-bold text-slate-700" v-text="u.judul"></p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <button v-for="g in u.kelompok" :key="g.kunci" type="button" @click="pilihKelompok(u.id, g.kunci)" class="{{ $pilihan }}"
                        :class="form.ujian_id === u.id && form.kelompok === g.kunci ? {{ $aktif }}" v-text="g.label || g.nama"></button>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== 2. Halaqoh ===== --}}
    <section class="{{ $kartu }} p-5">
        <h3 class="flex items-center gap-2 font-bold text-slate-800"><span class="{{ $nomor }}">2</span>{{ __('Halaqoh') }}</h3>
        <div class="mt-3 flex flex-wrap gap-2">
            <button v-for="k in kelasPilihan" :key="k.id" type="button" @click="pilihKelas(k.id)" class="{{ $pilihan }}" :class="form.kelas_id === k.id ? {{ $aktif }}">
                <span v-text="k.nama"></span> <span class="opacity-70 text-xs" v-text="'(' + k.santri_count + ')'"></span>
            </button>
        </div>
    </section>

    {{-- ===== 3. Tanggal ===== --}}
    <section class="{{ $kartu }} p-5">
        <h3 class="flex items-center gap-2 font-bold text-slate-800"><span class="{{ $nomor }}">3</span>{{ __('Tanggal ujian') }}</h3>
        <input type="date" v-model="form.tanggal" @change="ingat" class="mt-3 {{ $input }}">
    </section>

    <p v-if="galat" class="p-3.5 rounded-2xl bg-rose-50 ring-1 ring-rose-100 text-sm text-rose-700" v-text="galat"></p>

    {{-- ===== Soal yang dikerjakan (hanya kalau yang disetujui lebih dari satu) ===== --}}
    <section v-if="soal.length > 1" class="{{ $kartu }} p-5">
        <h3 class="font-bold text-slate-800">{{ __('Soal yang dikerjakan') }}</h3>
        <p class="mt-0.5 text-sm text-slate-500">{{ __('Ada beberapa soal yang disetujui untuk kitab dan halaqoh ini. Pilih yang ada di lembar santri.') }}</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <button v-for="s in soal" :key="s.id" type="button" @click="form.soal_id = s.id; ingat()" class="{{ $pilihan }} text-left" :class="form.soal_id === s.id ? {{ $aktif }}">
                <span class="block" v-text="isi('soalOleh', { nama: s.oleh || '-' })"></span>
                <span class="block text-xs opacity-80" v-text="isi('soalIsi', { n: s.jumlah, total: s.total })"></span>
            </button>
        </div>
    </section>

    {{-- ===== 4. Santri ===== --}}
    <section v-if="siap" class="{{ $kartu }} p-5">
        <h3 class="flex items-center gap-2 font-bold text-slate-800"><span class="{{ $nomor }}">4</span>{{ __('Pilih santri') }}</h3>
        <p v-if="memuat" class="py-8 text-center text-sm text-slate-400">{{ __('Memuat santri…') }}</p>
        <div v-else-if="!soal.length" class="mt-3 rounded-2xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
            <p>{{ __('Belum ada soal yang disetujui admin untuk kitab dan halaqoh ini, jadi sistem belum punya kunci jawabannya.') }}</p>
            <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 font-bold">
                <a href="{{ route('asatid.soal-ujian') }}" class="underline">{{ __('Buat soal ujian') }}</a>
                <a href="{{ route('asatid.penilaian.ujian.nilai') }}" class="underline">{{ __('Isi Nilai Manual') }}</a>
            </p>
        </div>
        <p v-else-if="!form.soal_id" class="mt-3 rounded-2xl bg-slate-50 p-4 text-sm text-slate-500 ring-1 ring-slate-200">{{ __('Pilih dulu soal yang dikerjakan.') }}</p>
        <template v-else>
            <p class="mt-1 text-sm text-slate-500">{{ __('Ketuk nama santri untuk memfoto lembarnya atau melanjutkan koreksinya.') }}</p>
            <input type="search" v-model="cari" placeholder="{{ __('Cari nama / nomor…') }}" class="mt-3 {{ $input }}">
            <ul class="mt-2 divide-y divide-slate-100">
                <li v-for="s in santriTampil" :key="s.id">
                    <button type="button" @click="pilih(s)" class="w-full flex items-center gap-3 rounded-2xl px-2 py-2.5 text-left hover:bg-slate-50">
                        <img v-if="s.foto" :src="s.foto" alt="" class="w-11 h-11 shrink-0 rounded-xl object-cover bg-slate-100">
                        <span v-else class="w-11 h-11 shrink-0 rounded-xl bg-slate-100 text-slate-500 font-bold flex items-center justify-center" v-text="(s.nama || '?').trim().charAt(0).toUpperCase()"></span>
                        <span class="flex-1 min-w-0">
                            <span class="block font-semibold text-slate-800 truncate" v-text="s.nama"></span>
                            <x-nama-arab vue="s.arab" />
                            <span v-if="s.oleh" class="block text-[11px] text-emerald-700 truncate" v-text="isi('sudah', { nilai: s.nilai, nama: s.oleh })"></span>
                        </span>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold ring-1" :class="keadaan(s).warna" v-text="keadaan(s).teks"></span>
                    </button>
                </li>
                <li v-if="!santriTampil.length" class="py-8 text-center text-sm text-slate-400">{{ __('Tidak ada santri di halaqoh ini.') }}</li>
            </ul>
        </template>
    </section>
    <p v-else class="p-4 rounded-2xl bg-slate-50 ring-1 ring-slate-200 text-sm text-slate-500">{{ __('Pilih ujian & kitab serta halaqoh dulu, lalu daftar santri akan muncul.') }}</p>

    {{-- ===== Batang bawah: kemajuan + lanjut mengoreksi ===== --}}
    <div v-if="lanjut" class="fixed inset-x-0 bottom-0 z-30 bg-white/90 backdrop-blur border-t border-slate-200 px-4 py-3">
        <div class="mx-auto max-w-6xl flex items-center gap-3">
            <p class="flex-1 min-w-0 text-sm font-semibold text-slate-700" v-text="isi('kemajuan', { n: difoto, total: peserta.length })"></p>
            <a :href="lanjut.url" class="shrink-0 rounded-2xl bg-emerald-600 px-5 py-3 text-sm font-extrabold text-white shadow-lg hover:bg-emerald-700" v-text="lanjut.selesai ? teks.periksa : teks.lanjut"></a>
        </div>
    </div>

    @include('asatid.penilaian.partials.foto-lembar')
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const PESERTA = @js(route('asatid.penilaian.ujian.scan.peserta'));

    Vue.createApp({
        mixins: [window.FOTO_LEMBAR],
        data: () => ({
            ujian: @js($ujian),
            kelas: @js($kelasList),
            teks: {
                belum: @js(__('Belum difoto')),
                difoto: @js(__('Sudah difoto')),
                sebagian: @js(__('Sebagian dinilai')),
                siap: @js(__('Nilai :n, belum dikirim')),
                nilai: @js(__('Nilai :n')),
                sudah: @js(__('Sudah dinilai :nilai oleh :nama')),
                terkirim: @js(__('Nilai santri ini sudah dikirim ke admin. Kalau ada yang salah, ubah lewat Isi Nilai Manual.')),
                kemajuan: @js(__(':n dari :total santri sudah difoto')),
                lanjut: @js(__('Lanjut mengoreksi')),
                periksa: @js(__('Periksa & kirim nilai')),
                soalOleh: @js(__('Soal dari :nama')),
                soalIsi: @js(__(':n soal, :total poin')),
                gagal: @js(__('Gagal memuat santri. Coba lagi.')),
            },
            form: { ujian_id: null, kelompok: '', kelas_id: null, tanggal: @js($hariIni), soal_id: null },
            soal: [],       // soal yang disetujui untuk kitab & halaqoh ini: [{ id, oleh, jumlah, total }]
            peserta: [],    // santri + scan: { id soal: keadaan lembarnya }
            cari: '',
            memuat: false,
            galat: '',
        }),
        computed: {
            kelompok() { return ((this.ujian.find((u) => u.id === this.form.ujian_id) || {}).kelompok || []).find((g) => g.kunci === this.form.kelompok) || null; },
            siap() { return !!(this.kelompok && this.form.kelas_id); },
            // Hanya halaqoh yang terjadwal untuk ustadz ini pada kitab yang dipilih
            kelasPilihan() { return this.kelompok ? this.kelas.filter((k) => this.kelompok.kelas_ids.includes(k.id)) : this.kelas; },
            santriTampil() { return this.peserta.filter((s) => cocokCari(this.cari, s.nama, s.arab, s.nomor)); }, // resources/js/app.js
            lembarTerbuka() { return this.peserta.map((s) => this.lembar(s)).filter((l) => l && !l.dikirim); },
            difoto() { return this.peserta.filter((s) => this.lembar(s)).length; },
            // Lembar yang dibuka tombol "Lanjut mengoreksi": yang belum selesai dulu
            lanjut() { return this.lembarTerbuka.find((l) => !l.selesai) || this.lembarTerbuka[0] || null; },
        },
        mounted() {
            const q = new URLSearchParams(location.search);
            const g = (this.ujian.find((u) => u.id === Number(q.get('ujian'))) || { kelompok: [] }).kelompok.find((x) => x.kunci === q.get('kelompok'));
            if (g) {
                Object.assign(this.form, { ujian_id: Number(q.get('ujian')), kelompok: g.kunci, soal_id: Number(q.get('soal')) || null });
                if (g.kelas_ids.includes(Number(q.get('kelas')))) this.form.kelas_id = Number(q.get('kelas'));
                if (/^\d{4}-\d\d-\d\d$/.test(q.get('tanggal') || '')) this.form.tanggal = q.get('tanggal');
                this.muat();
            }
            window.addEventListener('pageshow', (e) => { if (e.persisted) this.muat(); }); // kembali dari halaman koreksi: keadaan lembar diambil lagi
        },
        methods: {
            isi(kunci, data) { return this.teks[kunci].replace(/:([a-z]+)/g, (asli, k) => (k in data ? data[k] : asli)); },
            lembar(s) { return s.scan[this.form.soal_id] || null; },
            keadaan(s) {
                const l = this.lembar(s);
                if (l && !l.dikirim) {
                    if (l.selesai) return { teks: this.isi('siap', { n: l.nilai }), warna: 'bg-amber-50 text-amber-700 ring-amber-200' };
                    if (l.dinilai) return { teks: this.teks.sebagian, warna: 'bg-amber-50 text-amber-700 ring-amber-200' };
                    return { teks: this.teks.difoto, warna: 'bg-sky-50 text-sky-700 ring-sky-200' };
                }
                if (l || s.nilai !== null) return { teks: this.isi('nilai', { n: s.nilai !== null ? s.nilai : l.nilai }), warna: 'bg-emerald-50 text-emerald-700 ring-emerald-200' };
                return { teks: this.teks.belum, warna: 'bg-slate-100 text-slate-500 ring-slate-200' };
            },
            pilihKelompok(ujianId, kunci) {
                Object.assign(this.form, { ujian_id: ujianId, kelompok: kunci, soal_id: null });
                // Halaqoh yang tadi dipilih bukan jadwalnya untuk kitab ini: pilih halaqoh lagi
                if (!this.kelompok.kelas_ids.includes(this.form.kelas_id)) this.form.kelas_id = null;
                this.muat();
            },
            pilihKelas(id) {
                this.form.kelas_id = id;
                this.form.soal_id = null;
                this.muat();
            },
            ingat() {
                const f = this.form;
                history.replaceState(null, '', '?' + new URLSearchParams({ ujian: f.ujian_id || '', kelompok: f.kelompok, kelas: f.kelas_id || '', tanggal: f.tanggal, soal: f.soal_id || '' }));
            },
            async muat() {
                this.ingat();
                this.galat = '';
                this.soal = [];
                this.peserta = [];
                if (!this.siap) return;
                const kunci = this.form.kelompok + '|' + this.form.ujian_id + '|' + this.form.kelas_id;
                const berlaku = () => kunci === this.form.kelompok + '|' + this.form.ujian_id + '|' + this.form.kelas_id; // belum pindah pilihan
                this.memuat = true;
                try {
                    const q = new URLSearchParams({ ujian_id: this.form.ujian_id, kelas_id: this.form.kelas_id });
                    this.kelompok.kitab_ids.forEach((id) => q.append('kitab_ids[]', id));
                    const res = await fetch(PESERTA + '?' + q, { headers: { Accept: 'application/json' } });
                    const json = await res.json().catch(() => ({}));
                    if (!berlaku()) return;
                    if (!res.ok) throw new Error((res.status < 500 && json.message) || this.teks.gagal);
                    this.soal = json.soal;
                    this.peserta = json.peserta;
                    if (!this.soal.some((s) => s.id === this.form.soal_id)) this.form.soal_id = this.soal.length === 1 ? this.soal[0].id : null;
                    this.ingat();
                } catch (e) {
                    if (berlaku()) this.galat = e.message || this.teks.gagal;
                } finally {
                    if (berlaku()) this.memuat = false;
                }
            },
            pilih(s) {
                const l = this.lembar(s);
                if (l && l.dikirim) return window.notifikasi.info(this.teks.terkirim);
                if (l && l.foto.length) { location.href = l.url; return; }
                this.bukaFoto(s.id, s.nama, { soal_id: this.form.soal_id, kelas_id: this.form.kelas_id, tanggal: this.form.tanggal }, l);
            },
            // Dari jendela foto (partials/foto-lembar)
            fotoBerubah(siswaId, scan) {
                const s = this.peserta.find((x) => x.id === siswaId);
                if (scan) s.scan[this.form.soal_id] = scan;
                else delete s.scan[this.form.soal_id];
            },
        },
    }).mount('#koreksi-scan');
});
</script>
@endpush
