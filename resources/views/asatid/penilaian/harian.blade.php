{{--
    Akun Asatid > Penilaian > Nilai Harian (Asatid\PenilaianController@harian).
    Urutan: 1) pilih kelas  2) pilih fan/kategori (Bidang Ilmu kitab, menyaring daftar kitab)  3) pilih kitab
            4) pilih santri  5) isi 6 penilaian -> Simpan. Fan tidak disimpan terpisah: sudah mengikuti kitabnya.
    Batas tiap penilaian dari App\Models\NilaiHarian::ASPEK (total 100); angka di atas batas otomatis diturunkan ke batasnya
    (server juga menolak nilai di atas batas). Satu santri + kitab + bulan ajaran aktif = satu nilai:
    nilai kemarin langsung muncul dan tinggal diteruskan (bukan nilai baru tiap hari).
    Kitab yang tampil hanya yang dipilih admin untuk kelas & bulan itu (Nilai Harian > Pengaturan, App\Models\KitabDinilai);
    server menolak kitab yang lain. $tugas = kitab itu + kemajuannya, milik = akun ini terjadwal di Jadwal Mengajar ("Yang harus Anda nilai").
    Ustadz hanya melihat kelas & kitab yang terjadwal untuknya; admin melihat semuanya.
    Bisa dibuka dari tombol "Nilai Harian" di absensi kelas: ?kelas_id=&siswa_id=&kitab_id=&tanggal=
    Vue: #isi-nilai-harian.
    Dipakai juga oleh admin (Admin\IsiNilaiController@harian): $tataLetak, $rute, $bungkus, $batangBawah, $kembaliAdmin.
--}}
@extends($tataLetak ?? 'layouts.asatid')

@section('judul', __('Nilai Harian'))
@section('title', __('Isi Nilai Harian'))
@section('kembali', route('asatid.penilaian'))

@section('content')
@php
$kartu = 'bg-white rounded-3xl ring-1 ring-[#0b332c]/[0.06] shadow-[0_1px_2px_rgba(16,24,40,0.04),0_12px_32px_-16px_rgba(11,51,44,0.18)]';
$input = 'w-full rounded-2xl bg-[#f8fbfa] ring-1 ring-slate-200/80 border-0 px-4 py-3 text-[15px] text-slate-800 focus:ring-2 focus:ring-sky-500 outline-none';
$nomor = 'w-6 h-6 rounded-full bg-[#0b332c] text-white text-xs flex items-center justify-center';
@endphp

<div id="isi-nilai-harian" v-cloak class="space-y-5 pb-28 {{ $bungkus ?? '' }}">
    @isset($kembaliAdmin)
    <a href="{{ $kembaliAdmin }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-slate-900">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
        {{ __('Kembali ke Kelas & Pelajaran') }}
    </a>
    @endisset
    {{-- ===== Hero ===== --}}
    <section class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-[#135347] via-[#0b332c] to-[#071f1a] text-white p-6">
        <div class="pointer-events-none absolute inset-0 opacity-60" style="background-image: radial-gradient(rgba(255,255,255,0.07) 1px, transparent 1px); background-size: 18px 18px;"></div>
        <div class="pointer-events-none absolute -top-20 -right-10 w-64 h-64 rounded-full bg-sky-400/25 blur-3xl"></div>
        <div class="relative flex items-center gap-4">
            <span class="w-14 h-14 shrink-0 rounded-2xl bg-gradient-to-br from-sky-400 to-blue-600 flex items-center justify-center shadow-lg shadow-black/20">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
            </span>
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-amber-200/80">{{ __('Penilaian') }}</p>
                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">{{ __('Nilai Harian') }}</h2>
                <p class="text-sm text-white/70">{{ __('Pilih kelas, fan, kitab, lalu santri. Total nilai maksimal 100.') }}</p>
            </div>
        </div>
    </section>

    {{-- ================= TAHAP PILIH (kelas, kitab, santri) ================= --}}
    <template v-if="!santri">
        @if ($bukanTugas ?? false)
        <p v-if="!form.kelas_id" class="p-4 rounded-2xl bg-amber-50 ring-1 ring-amber-200 text-sm text-amber-900">{{ __('Anda tidak terjadwal mengajar kitab ini di kelas ini, jadi nilainya tidak bisa dibuka atau diubah. Kalau jadwalnya keliru, hubungi admin.') }}</p>
        @endif
        {{-- ===== Tugas akun ini: ketuk untuk langsung membuka kelas & kitabnya ===== --}}
        <section v-if="tugasSaya.length" class="{{ $kartu }} p-5">
            <h3 class="font-bold text-slate-800">{{ __('Yang harus Anda nilai') }}</h3>
            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2">
                <button v-for="t in tugasSaya" :key="t.kelas_id + '-' + t.kitab_id" type="button" @click="bukaTugas(t)"
                    class="w-full min-w-0 flex items-center gap-3 rounded-2xl px-4 py-3 text-left ring-1 transition-all"
                    :class="form.kelas_id === t.kelas_id && form.kitab_id === t.kitab_id ? 'bg-sky-50 ring-2 ring-sky-500' : 'bg-[#f8fbfa] ring-slate-200 hover:bg-white'">
                    <span class="flex-1 min-w-0">
                        <span class="block font-semibold text-slate-800 break-words" dir="auto" v-text="t.kitab"></span>
                        <span class="block text-xs text-slate-500" dir="auto" v-text="t.kelas"></span>
                    </span>
                    <span class="shrink-0 rounded-xl px-2.5 py-1.5 text-xs font-bold ring-1"
                        :class="t.sudah >= t.total ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : (t.sudah ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-rose-50 text-rose-700 ring-rose-200')"
                        v-text="t.sudah ? teksDari.replace(':n', t.sudah).replace(':total', t.total) : teksBelum"></span>
                </button>
            </div>
        </section>

        {{-- ===== 1. Kelas ===== --}}
        <section class="{{ $kartu }} p-5">
            <h3 class="flex items-center gap-2 font-bold text-slate-800"><span class="{{ $nomor }}">1</span>{{ __('Pilih kelas') }}</h3>
            <div v-if="kelasList.length" class="mt-3 flex flex-wrap gap-2">
                <button v-for="k in kelasList" :key="k.id" type="button" @click="pilihKelas(k.id)"
                    class="rounded-2xl px-4 py-2.5 text-sm font-semibold ring-1 transition-all"
                    :class="form.kelas_id === k.id ? 'bg-[#0b332c] text-white ring-[#0b332c] shadow-md' : 'bg-[#f8fbfa] text-slate-700 ring-slate-200 hover:bg-white'">
                    <span v-text="k.nama"></span>
                    <span class="ml-1 text-xs opacity-60" v-text="'(' + k.santri_count + ')'"></span>
                </button>
            </div>
            <p v-else class="mt-3 p-4 rounded-2xl bg-amber-50 ring-1 ring-amber-200 text-sm text-amber-900">
                @if (isset($kembaliAdmin))
                {{ __('Belum ada kelas. Minta admin mengisinya di Master Data') }} &rsaquo; {{ __('Kelas.') }}
                @elseif (! $bulan)
                {{ __('Belum ada bulan ajaran aktif. Minta admin mengaktifkannya di Tahun & Bulan Ajaran.') }}
                @else
                {{ __('Admin belum memasukkan Anda ke Jadwal Mengajar bulan ini. Setelah diatur, kelas dan kitab yang Anda ampu akan tampil di sini.') }}
                @endif
            </p>
        </section>

        {{-- ===== 2. Fan / kategori (Bidang Ilmu) — menyaring daftar kitab ===== --}}
        <section v-if="form.kelas_id && fanList.length" class="{{ $kartu }} p-5">
            <h3 class="flex items-center gap-2 font-bold text-slate-800"><span class="{{ $nomor }}">2</span>{{ __('Pilih fan / kategori') }}</h3>
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" @click="pilihFan(null)"
                    class="rounded-2xl px-4 py-2.5 text-sm font-semibold ring-1 transition-all"
                    :class="fan === null ? 'bg-[#0b332c] text-white ring-[#0b332c] shadow-md' : 'bg-[#f8fbfa] text-slate-700 ring-slate-200 hover:bg-white'">
                    {{ __('Semua fan') }}
                    <span class="ml-1 text-xs opacity-60" v-text="'(' + kitabKelas.length + ')'"></span>
                </button>
                <button v-for="f in fanList" :key="f.id" type="button" @click="pilihFan(f.id)"
                    class="rounded-2xl px-4 py-2.5 text-sm font-semibold ring-1 transition-all"
                    :class="fan === f.id ? 'bg-[#0b332c] text-white ring-[#0b332c] shadow-md' : 'bg-[#f8fbfa] text-slate-700 ring-slate-200 hover:bg-white'">
                    <span v-text="f.nama"></span>
                    <span class="ml-1 text-xs opacity-60" v-text="'(' + f.jumlah + ')'"></span>
                </button>
            </div>
        </section>

        {{-- ===== 3. Kitab (nilai berlaku untuk bulan ajaran aktif) ===== --}}
        <section v-if="form.kelas_id" class="{{ $kartu }} p-5">
            <h3 class="flex items-center gap-2 font-bold text-slate-800"><span class="{{ $nomor }}">3</span>{{ __('Pilih kitab') }}</h3>
            <p v-if="ditolak && kitabKelas.length" class="mt-3 p-4 rounded-2xl bg-amber-50 ring-1 ring-amber-200 text-sm text-amber-900">
                <b><bdi v-text="ditolak"></bdi>:</b> {{ __('Kitab ini tidak termasuk yang dinilai di kelas ini untuk bulan ini. Minta admin menambahkannya di Nilai Harian › Pengaturan.') }}
            </p>
            <div v-if="kitabUrut.length" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2">
                <button v-for="k in kitabUrut" :key="k.id" type="button" @click="pilihKitab(k.id)"
                    class="w-full min-w-0 flex items-center gap-3 rounded-2xl px-4 py-3 text-left ring-1 transition-all"
                    :class="form.kitab_id === k.id ? 'bg-sky-50 ring-2 ring-sky-500' : 'bg-[#f8fbfa] ring-slate-200 hover:bg-white'">
                    <span class="flex-1 min-w-0">
                        <span class="block font-semibold text-slate-800 break-words" v-text="k.nama"></span>
                        <span v-if="k.arab" dir="rtl" class="block text-slate-600 break-words" v-text="k.arab"></span>
                        <span v-if="k.bidang" class="block text-xs text-slate-400 truncate" v-text="k.bidang"></span>
                    </span>
                    <span v-if="k.milik" class="shrink-0 rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-sky-700 ring-1 ring-sky-200">{{ __('Tugas Anda') }}</span>
                    <span v-else-if="dijadwal(k.id)" class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200">{{ __('Terjadwal') }}</span>
                </button>
            </div>
            @if ($bulan)
            <p v-else class="mt-3 p-4 rounded-2xl bg-amber-50 ring-1 ring-amber-200 text-sm text-amber-900">
                {{ __('Kitab yang harus dinilai di kelas ini belum diatur untuk bulan ini.') }}
                @isset($rute['atur'])
                <a href="{{ $rute['atur'] }}" class="font-bold underline">{{ __('Buka Pengaturan') }}</a>
                @else
                {{ __('Minta admin mengaturnya di Nilai Harian › Pengaturan.') }}
                @endisset
            </p>
            @endif

            @if ($bulan)
            <div class="mt-4 rounded-2xl bg-sky-50 ring-1 ring-sky-200 px-4 py-3">
                <p class="text-xs font-semibold text-sky-700">{{ __('Bulan ajaran') }}</p>
                <p class="font-bold text-slate-800">{{ __('Bulan ke-:n', ['n' => $bulan->urutan]) }} · {{ $bulan->nama }}</p>
                @if ($bulan->periode)
                <p class="text-xs text-slate-500">{{ $bulan->periode }}</p>
                @endif
                <p class="mt-1.5 text-xs text-slate-600">{{ __('Satu kitab = satu nilai untuk bulan ini. Santri yang sudah dinilai bisa diteruskan nilainya setiap hari.') }}</p>
            </div>
            @else
            <p class="mt-4 p-4 rounded-2xl bg-amber-50 ring-1 ring-amber-200 text-sm text-amber-900">{{ __('Belum ada bulan ajaran aktif. Minta admin mengaktifkannya di Tahun & Bulan Ajaran.') }}</p>
            @endif
        </section>

        {{-- ===== 4. Santri ===== --}}
        <section v-if="form.kelas_id && form.kitab_id" ref="daftarSantri" class="scroll-mt-24 {{ $kartu }} p-5">
            <h3 class="flex items-center gap-2 font-bold text-slate-800">
                <span class="{{ $nomor }}">4</span>{{ __('Pilih santri') }}
                <span v-if="peserta.length" class="ml-auto rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">
                    <span v-text="sudahDinilai"></span>/<span v-text="peserta.length"></span> {{ __('dinilai') }}
                </span>
            </h3>
            <p v-if="memuat" class="py-6 text-center text-sm text-slate-400">{{ __('Memuat santri…') }}</p>
            <template v-else>
                <ul class="mt-2 divide-y divide-slate-100">
                    <li v-for="p in peserta" :key="p.id">
                        <button type="button" @click="buka(p)" class="w-full flex items-center gap-3 py-2.5 text-left">
                            <img v-if="p.foto" :src="p.foto" alt="" class="w-10 h-10 shrink-0 rounded-xl object-cover bg-slate-100">
                            <span v-else class="w-10 h-10 shrink-0 rounded-xl bg-slate-100 text-slate-500 font-bold flex items-center justify-center" v-text="inisial(p.nama)"></span>
                            <span class="flex-1 min-w-0">
                                <span class="block font-semibold text-slate-800 truncate" v-text="p.nama"></span>
                                <span class="block text-xs text-slate-400 truncate" v-text="p.oleh ? [@js(__('Terakhir dinilai')) + ' ' + tglPendek(p.terakhir), p.oleh].join(' · ') : p.nomor"></span>
                            </span>
                            <span v-if="p.total !== null && p.total !== undefined" class="shrink-0 min-w-[3rem] rounded-xl px-2.5 py-1.5 text-center text-sm font-extrabold tabular-nums ring-1" :class="warnaTotal(p.total)" v-text="p.total"></span>
                            <span v-else class="shrink-0 rounded-xl bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-400 ring-1 ring-slate-200">{{ __('Belum') }}</span>
                        </button>
                    </li>
                </ul>
                <p v-if="!peserta.length" class="py-6 text-center text-sm text-slate-400">{{ __('Belum ada santri di kelas ini.') }}</p>
            </template>
            <p v-if="galat" class="mt-3 p-3.5 rounded-2xl bg-rose-50 ring-1 ring-rose-100 text-sm text-rose-700" v-text="galat"></p>
        </section>
    </template>

    {{-- ================= TAHAP NILAI (6 penilaian untuk satu santri) ================= --}}
    <template v-else>
        <section class="{{ $kartu }} p-5 flex items-center gap-4">
            <img v-if="santri.foto" :src="santri.foto" alt="" class="w-16 h-16 shrink-0 rounded-2xl object-cover bg-slate-100">
            <span v-else class="w-16 h-16 shrink-0 rounded-2xl bg-gradient-to-br from-sky-400 to-blue-600 text-white text-2xl font-extrabold flex items-center justify-center" v-text="inisial(santri.nama)"></span>
            <div class="flex-1 min-w-0">
                <h3 class="text-lg font-extrabold text-slate-800 truncate" v-text="santri.nama"></h3>
                <p v-if="santri.arab" dir="rtl" class="text-slate-600 truncate" v-text="santri.arab"></p>
                <p class="text-xs text-slate-400 truncate" v-text="judulSesi"></p>
            </div>
            <div class="shrink-0 text-center">
                <span class="block text-3xl font-extrabold tabular-nums" :class="warnaTotal(total).split(' ')[1]" v-text="total"></span>
                <span class="block text-[10px] text-slate-400">{{ __('dari 100') }}</span>
            </div>
        </section>

        <section v-for="(a, i) in aspek" :key="a.kunci" class="{{ $kartu }} p-5">
            <div class="flex items-start gap-3">
                <span class="{{ $nomor }} mt-0.5 shrink-0" v-text="i + 1"></span>
                <h4 class="flex-1 font-bold text-slate-800 leading-snug" v-text="a.label"></h4>
                <span class="shrink-0 rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-bold text-sky-700 ring-1 ring-sky-200">{{ __('maks.') }} <span v-text="a.maks"></span></span>
            </div>
            <div class="mt-4 flex items-center gap-3">
                <input type="range" min="0" :max="a.maks" step="1" :value="nilai[a.kunci]" @input="atur(a, $event)"
                    class="flex-1 accent-sky-600 h-2">
                <input type="number" inputmode="numeric" min="0" :max="a.maks" :value="nilai[a.kunci]" @input="atur(a, $event)"
                    class="w-20 rounded-2xl bg-[#f8fbfa] ring-1 ring-slate-200/80 border-0 px-3 py-2.5 text-center text-lg font-extrabold text-slate-800 focus:ring-2 focus:ring-sky-500 outline-none tabular-nums">
            </div>
            <div class="mt-3 flex gap-2">
                <button type="button" @click="nilai[a.kunci] = 0" class="flex-1 rounded-xl py-2 text-xs font-bold ring-1"
                    :class="nilai[a.kunci] === 0 ? 'bg-rose-500 text-white ring-rose-500' : 'bg-white text-slate-500 ring-slate-200 hover:bg-slate-50'">0</button>
                <button type="button" @click="nilai[a.kunci] = Math.round(a.maks / 2)" class="flex-1 rounded-xl py-2 text-xs font-bold ring-1"
                    :class="nilai[a.kunci] === Math.round(a.maks / 2) ? 'bg-amber-500 text-white ring-amber-500' : 'bg-white text-slate-500 ring-slate-200 hover:bg-slate-50'">{{ __('Setengah') }} (<span v-text="Math.round(a.maks / 2)"></span>)</button>
                <button type="button" @click="nilai[a.kunci] = a.maks" class="flex-1 rounded-xl py-2 text-xs font-bold ring-1"
                    :class="nilai[a.kunci] === a.maks ? 'bg-emerald-500 text-white ring-emerald-500' : 'bg-white text-slate-500 ring-slate-200 hover:bg-slate-50'">{{ __('Nilai penuh') }} (<span v-text="a.maks"></span>)</button>
            </div>
        </section>

        <p v-if="galat" class="p-3.5 rounded-2xl bg-rose-50 ring-1 ring-rose-100 text-sm text-rose-700" v-text="galat"></p>

        {{-- Tombol simpan (menempel di bawah layar) --}}
        <div class="{{ $batangBawah ?? 'fixed inset-x-0 bottom-0 z-30 bg-white/90 backdrop-blur border-t border-slate-200 px-4 py-3' }}">
            <div class="mx-auto max-w-6xl flex items-center gap-3">
                <button type="button" @click="tutup" class="shrink-0 px-4 py-3 rounded-2xl bg-white ring-1 ring-slate-200 text-sm font-semibold text-slate-600 hover:bg-slate-50">{{ __('Kembali') }}</button>
                <p class="flex-1 min-w-0 text-xs text-slate-500 truncate">{{ __('Total') }}: <b class="text-slate-800" v-text="total + ' / 100'"></b></p>
                <button type="button" @click="simpan" :disabled="menyimpan"
                    class="shrink-0 px-5 py-3 rounded-2xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-extrabold shadow-lg disabled:opacity-50">
                    <span v-if="menyimpan">{{ __('Menyimpan…') }}</span>
                    <span v-else>{{ __('Simpan nilai') }}</span>
                </button>
            </div>
        </div>
    </template>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const PESERTA = @json($rute['peserta'] ?? route('asatid.penilaian.harian.peserta'));
    const SIMPAN = @json($rute['simpan'] ?? route('asatid.penilaian.harian.simpan'));
    const CSRF = @json(csrf_token());
    const ASPEK = @json($aspek);
    const awal = @json($awal);
    const angka = (v) => (v ? Number(v) : null);
    const NAMA_BULAN = @json($bulan?->nama);
    const kosong = () => Object.fromEntries(ASPEK.map((a) => [a.kunci, 0]));

    Vue.createApp({
        data: () => ({
            aspek: ASPEK,
            kelasList: @json($kelasList),
            kitabList: @json($kitabList),
            tugas: @json($tugas),  // kitab yang harus dinilai (pengaturan admin): {kelas_id, kitab_id, total, sudah, milik}
            terjadwal: @json($terjadwal),
            form: { kelas_id: angka(awal.kelas_id), kitab_id: null },
            fan: null,             // fan / kategori (bidang ilmu) yang dipilih; null = semua fan
            tanpaFan: @js(__('Tanpa fan')),
            teksDari: @js(__(':n dari :total')),
            teksBelum: @js(__('Belum dinilai')),
            ditolak: '',           // kitab dari absensi yang tidak termasuk yang dinilai
            peserta: [],
            santri: null,          // santri yang sedang dinilai
            nilai: kosong(),
            bukaSiswa: angka(awal.siswa_id), // dari absensi: langsung buka santri ini
            memuat: false,
            menyimpan: false,
            galat: '',
        }),
        computed: {
            // Kitab yang harus dinilai di kelas terpilih (diatur admin)
            kitabKelas() {
                const t = this.tugas.filter((x) => x.kelas_id === this.form.kelas_id);
                return this.kitabList.filter((k) => t.some((x) => x.kitab_id === k.id))
                    .map((k) => ({ ...k, milik: t.find((x) => x.kitab_id === k.id).milik }));
            },
            // Tugas akun ini di semua kelas, yang belum lengkap di atas
            tugasSaya() {
                const nama = (list, id) => (list.find((x) => x.id === id) || {}).nama || '-';
                return this.tugas.filter((t) => t.milik && t.total)
                    .map((t) => ({ ...t, kelas: nama(this.kelasList, t.kelas_id), kitab: nama(this.kitabList, t.kitab_id) }))
                    .sort((a, b) => (a.sudah >= a.total) - (b.sudah >= b.total));
            },
            // Tugas akun ini, lalu yang terjadwal di kelas ini (dan sesuai pelajaran dari absensi) ditaruh paling atas
            kitabUrut() {
                const bidang = angka(awal.bidang_ilmu_id);
                const skor = (k) => (k.milik ? 4 : 0) + (this.dijadwal(k.id) ? 2 : 0) + (bidang && k.bidang_ilmu_id === bidang ? 1 : 0);
                return this.kitabKelas
                    .filter((k) => this.fan === null || (k.bidang_ilmu_id || 0) === this.fan)
                    .sort((a, b) => skor(b) - skor(a));
            },
            // Daftar fan dari kitab yang dinilai di kelas ini (id 0 = kitab tanpa fan), urut abjad
            fanList() {
                const peta = {};
                this.kitabKelas.forEach((k) => {
                    const id = k.bidang_ilmu_id || 0;
                    peta[id] = peta[id] || { id, nama: k.bidang || this.tanpaFan, jumlah: 0 };
                    peta[id].jumlah++;
                });
                return Object.values(peta).sort((a, b) => (a.id === 0) - (b.id === 0) || a.nama.localeCompare(b.nama));
            },
            total() { return ASPEK.reduce((n, a) => n + (Number(this.nilai[a.kunci]) || 0), 0); },
            sudahDinilai() { return this.peserta.filter((p) => p.total !== null && p.total !== undefined).length; },
            judulSesi() {
                const cari = (list, id) => (list.find((x) => x.id === id) || {}).nama || '-';
                const kitab = this.kitabList.find((x) => x.id === this.form.kitab_id) || {};
                return [cari(this.kelasList, this.form.kelas_id), kitab.bidang, kitab.nama || '-', NAMA_BULAN].filter(Boolean).join(' · ');
            },
        },
        mounted() {
            // Dari absensi kelas: kitabnya ikut dibawa, langsung dipilih (kalau termasuk yang dinilai)
            const dariAbsensi = this.kitabList.find((k) => k.id === angka(awal.kitab_id));
            if (this.form.kelas_id && dariAbsensi) {
                if (this.kitabKelas.some((k) => k.id === dariAbsensi.id)) this.pilihKitab(dariAbsensi.id);
                else this.ditolak = dariAbsensi.nama;
            } else if (this.form.kelas_id && awal.bidang_ilmu_id) {
                // (tautan lama: hanya pelajaran) kalau hanya ada satu kitab untuk pelajaran itu, langsung dipilih
                const cocok = this.kitabKelas.filter((k) => k.bidang_ilmu_id === angka(awal.bidang_ilmu_id));
                if (cocok.length === 1) this.pilihKitab(cocok[0].id);
            }
        },
        methods: {
            inisial: (n) => (n || '?').trim().charAt(0).toUpperCase(),
            tglPendek: (t) => (t ? new Date(t + 'T12:00:00').toLocaleDateString(@js(\App\Http\Middleware\PilihBahasa::kodeTanggal()), { day: 'numeric', month: 'short' }) : '–'),
            dijadwal(id) { return (this.terjadwal[this.form.kelas_id] || []).includes(id); },
            warnaTotal(t) {
                if (t >= 80) return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
                if (t >= 60) return 'bg-amber-50 text-amber-700 ring-amber-200';
                return 'bg-rose-50 text-rose-700 ring-rose-200';
            },
            pilihKelas(id) {
                if (this.form.kelas_id === id) return;
                this.form.kelas_id = id;
                this.form.kitab_id = null;
                this.peserta = [];
                this.ditolak = '';
                if (this.fan !== null && !this.fanList.some((f) => f.id === this.fan)) this.fan = null; // fan itu tidak ada di kelas ini
            },
            // Dari "Yang harus Anda nilai": kelas & kitabnya langsung terpilih, layar turun ke daftar santri
            bukaTugas(t) {
                this.pilihKelas(t.kelas_id);
                this.fan = null;
                this.pilihKitab(t.kitab_id);
                this.$nextTick(() => this.$refs.daftarSantri.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            },
            // Ganti fan: kitab yang dipilih dikosongkan kalau bukan dari fan itu
            pilihFan(id) {
                this.fan = id;
                const k = this.kitabList.find((x) => x.id === this.form.kitab_id);
                if (k && id !== null && (k.bidang_ilmu_id || 0) !== id) {
                    this.form.kitab_id = null;
                    this.peserta = [];
                }
            },
            pilihKitab(id) {
                this.form.kitab_id = id;
                this.ditolak = '';
                // Fan ikut menyesuaikan kitab yang dipilih (mis. dari tombol di absensi)
                const k = this.kitabList.find((x) => x.id === id);
                if (k && this.fan !== null) this.fan = k.bidang_ilmu_id || 0;
                this.muatPeserta();
            },
            async muatPeserta() {
                if (!this.form.kelas_id || !this.form.kitab_id) return;
                this.galat = '';
                this.memuat = true;
                try {
                    const url = new URL(PESERTA);
                    Object.entries(this.form).forEach(([k, v]) => url.searchParams.set(k, v));
                    const res = await fetch(url, { headers: { Accept: 'application/json' } });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(json.message || @js(__('Gagal memuat santri.')));
                    this.peserta = json.peserta;
                    // Dari absensi: langsung buka santri yang dipilih (sekali saja)
                    if (this.bukaSiswa) {
                        const p = this.peserta.find((x) => x.id === this.bukaSiswa);
                        this.bukaSiswa = null;
                        if (p) this.buka(p);
                    }
                } catch (e) {
                    this.galat = e.message;
                } finally {
                    this.memuat = false;
                }
            },
            buka(p) {
                this.galat = '';
                this.santri = p;
                this.nilai = p.nilai ? { ...p.nilai } : kosong();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },
            tutup() {
                this.santri = null;
                this.galat = '';
            },
            // Angka di luar 0..maks langsung dikembalikan ke batasnya
            atur(a, e) {
                let v = parseInt(e.target.value, 10);
                if (Number.isNaN(v)) v = 0;
                v = Math.max(0, Math.min(a.maks, v));
                this.nilai[a.kunci] = v;
                if (String(e.target.value) !== String(v) && e.target.value !== '') e.target.value = v;
            },
            async simpan() {
                this.galat = '';
                this.menyimpan = true;
                try {
                    const res = await fetch(SIMPAN, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
                        body: JSON.stringify({ ...this.form, siswa_id: this.santri.id, ...this.nilai }),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        const galat = json.errors ? Object.values(json.errors)[0][0] : null;
                        throw new Error(galat || json.message || @js(__('Gagal menyimpan.')));
                    }
                    Object.assign(this.santri, { nilai: { ...this.nilai }, total: json.total, oleh: json.oleh, terakhir: json.terakhir });
                    const tugas = this.tugas.find((t) => t.kelas_id === this.form.kelas_id && t.kitab_id === this.form.kitab_id);
                    if (tugas) tugas.sudah = this.sudahDinilai;
                    window.notifikasi?.sukses(json.message);
                    this.tutup();
                } catch (e) {
                    this.galat = e.message;
                } finally {
                    this.menyimpan = false;
                }
            },
        },
    }).mount('#isi-nilai-harian');
});
</script>
@endpush
