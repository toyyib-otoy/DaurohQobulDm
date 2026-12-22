{{--
    Admin > Penilaian > Kelas & Pelajaran > Nilai Harian > panel "Pengaturan" (dimuat dari partials/nilai-harian.blade.php).
    Urutan: 1) pilih bulan  2) pilih kelas: semua, satu, atau beberapa sekaligus  3) centang kitab yang harus dinilai  -> Simpan pengaturan.
    - Tiap kelas punya centangnya sendiri. Beberapa kelas dipilih: tanda ✓ = dicentang di semuanya, tanda – = baru di sebagian
      ("Dicentang di: ..."). Kitab bertanda – yang tidak diklik tetap seperti semula di tiap kelas.
    - Asatid hanya bisa menilai kitab yang dicentang di sini. Melepas centang tidak menghapus nilai yang sudah masuk.
    - Kelas yang belum pernah diatur: kitab yang sudah punya nilai atau ada di Jadwal Mengajar langsung dicentang (tetap harus disimpan).
    - Asatid yang menilai tidak dipilih di sini: namanya dibaca dari Jadwal Mengajar bulan itu (kelas & kitab yang sama).
    Bawah file ini: window.NILAI_HARIAN = data & perintah Vue untuk panel ini dan panel "Sudah & Belum Dinilai"
    (partials/nilai-harian-belum.blade.php), dipasang sebagai "mixins" di kelas.blade.php. Semua nama diawali "nh".
    Server: PenilaianController@pengaturanHarian & simpanPengaturanHarian, App\Models\KitabDinilai.
--}}
@php
$nomorNh = 'w-6 h-6 shrink-0 rounded-full bg-[#0b332c] text-white text-xs flex items-center justify-center';
@endphp

<div v-show="nhPanel === 'atur'" class="space-y-5">
    <section class="{{ $kartu }} p-5">
        <h2 class="font-extrabold text-slate-800">{{ __('Kitab yang harus dinilai') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('Asatid hanya bisa menilai kitab yang dicentang di sini. Nilai yang sudah masuk tidak berubah.') }} {{ __('Ustadz yang menilai mengikuti Jadwal Mengajar.') }}</p>

        {{-- ===== 1. Bulan ===== --}}
        <h3 class="mt-5 flex items-center gap-2 font-bold text-slate-800"><span class="{{ $nomorNh }}">1</span>{{ __('Pilih bulan') }}</h3>
        <select v-if="nhBulan.length" :value="nhBulanId" @change="nhGantiBulan" :disabled="nhMemuat" aria-label="{{ __('Pilih bulan') }}" class="mt-3 sm:max-w-xs {{ $inputSaring }}">
            <option v-for="b in nhBulan" :key="b.id" :value="b.id" v-text="nhNamaBulan(b)"></option>
        </select>
        <p v-else class="mt-3 p-4 rounded-2xl bg-amber-50 ring-1 ring-amber-200 text-sm text-amber-900">{{ __('Belum ada bulan ajaran. Tambahkan di Akademik > Tahun & Bulan Ajaran.') }}</p>

        {{-- ===== 2. Kelas: semua, satu, atau beberapa ===== --}}
        <template v-if="nhData">
            <h3 class="mt-5 flex items-center gap-2 font-bold text-slate-800"><span class="{{ $nomorNh }}">2</span>{{ __('Pilih kelas') }}</h3>
            <p v-if="nhKelas.length > 1" class="mt-1 text-sm text-slate-500">{{ __('Boleh satu kelas, beberapa kelas, atau semuanya.') }}</p>
            <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">
                <button v-for="k in nhPilihanKelas" :key="k.id" type="button" role="checkbox" :aria-checked="k.centang" @click="nhPilihKelas(k.id)"
                    class="flex min-w-0 items-center gap-3 rounded-2xl px-3.5 py-3 text-left ring-1 transition"
                    :class="[k.centang === 'true' ? 'bg-[#0b332c] text-white ring-[#0b332c] shadow-md' : 'bg-[#f8fbfa] text-slate-700 ring-slate-200 hover:bg-white', { 'col-span-full': !k.id }]">
                    <span class="w-5 h-5 shrink-0 rounded-md ring-1 flex items-center justify-center text-xs font-bold"
                        :class="{ true: 'bg-white text-[#0b332c] ring-white', mixed: 'bg-emerald-100 text-emerald-800 ring-emerald-300', false: 'bg-white text-transparent ring-slate-300' }[k.centang]"
                        v-text="k.centang === 'mixed' ? '–' : '✓'"></span>
                    <span class="min-w-0">
                        <span class="block break-words text-sm font-bold" dir="auto" v-text="k.nama"></span>
                        <span class="mt-0.5 block text-xs font-semibold" :class="k.centang === 'true' ? 'text-white/70' : k.warna" v-text="k.keterangan"></span>
                    </span>
                </button>
            </div>
            <p v-if="!nhKelas.length" class="mt-3 p-4 rounded-2xl bg-amber-50 ring-1 ring-amber-200 text-sm text-amber-900">{{ __('Belum ada kelas') }}</p>
        </template>
    </section>

    <p v-if="!nhData && nhBulan.length" class="{{ $kartu }} py-10 px-5 text-center text-sm text-slate-500">
        <template v-if="nhGalat">{{ __('Gagal memuat data. Coba lagi.') }} <button type="button" @click="nhMuat()" class="font-bold text-sky-700 underline">{{ __('Muat ulang') }}</button></template>
        <template v-else>{{ __('Memuat…') }}</template>
    </p>

    {{-- ===== 3. Kitab (+ ustadznya dari Jadwal Mengajar) ===== --}}
    <section v-if="nhData && nhKelasIds.length" class="{{ $kartu }} p-5">
        <h3 class="flex items-center gap-2 font-bold text-slate-800">
            <span class="{{ $nomorNh }}">3</span>
            <span class="min-w-0">{{ __('Pilih kitab yang dinilai') }} <span class="text-slate-400">·</span> <bdi v-text="nhJudulKelas"></bdi></span>
        </h3>
        <p v-if="nhKelasBaru.length" class="mt-3 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
            <b>{{ __('Kelas yang belum diatur') }}:</b> <bdi v-text="nhNamaKelas(nhKelasBaru)"></bdi>.
            <span v-if="nhSaran">{{ __('Kitab yang sudah punya nilai atau ada di Jadwal Mengajar sudah dicentang. Periksa dulu, lalu tekan Simpan pengaturan.') }}</span>
        </p>

        <template v-if="nhData.kitab.length">
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <template v-if="nhFanList.length > 1">
                    <button v-for="f in [{ id: '', nama: nhTeks.semuaFan }, ...nhFanList]" :key="f.id" type="button" @click="nhFan = f.id" :aria-pressed="nhFan === f.id"
                        class="rounded-full px-3.5 py-1.5 text-xs font-bold ring-1 transition"
                        :class="nhFan === f.id ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'" v-text="f.nama"></button>
                </template>
                <span class="ml-auto flex gap-1">
                    <button type="button" @click="nhCentangSemua(true)" class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-sky-700 hover:bg-sky-50">{{ __('Pilih semua') }}</button>
                    <button type="button" @click="nhCentangSemua(false)" class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-50">{{ __('Kosongkan') }}</button>
                </span>
            </div>

            <ul class="mt-2 overflow-hidden rounded-2xl ring-1 ring-slate-200 divide-y divide-slate-200">
                <li v-for="b in nhKitabTampil" :key="b.id" :class="b.kelas.length ? 'bg-sky-50' : 'bg-white'">
                    <button type="button" role="checkbox" :aria-checked="b.centang" @click="nhCentang(b.id, b.centang !== 'true')" class="flex w-full items-start sm:items-center gap-3 px-3 sm:px-4 py-3 text-left">
                        <span class="w-6 h-6 shrink-0 rounded-md ring-1 flex items-center justify-center text-sm font-bold"
                            :class="{ true: 'bg-sky-600 text-white ring-sky-600', mixed: 'bg-sky-100 text-sky-700 ring-sky-300', false: 'bg-white text-transparent ring-slate-300' }[b.centang]"
                            v-text="b.centang === 'mixed' ? '–' : '✓'"></span>
                        <span class="min-w-0 flex-1 sm:flex sm:items-center sm:gap-4">
                            <span class="block min-w-0 sm:flex-1">
                                <span class="block font-semibold text-slate-800 break-words" dir="auto" v-text="b.nama"></span>
                                <x-nama-arab vue="b.arab" />
                                <span class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span v-if="b.bidang" class="text-xs text-slate-400" dir="auto" v-text="b.bidang"></span>
                                    <span v-if="b.nilai" class="rounded-full bg-white px-2 py-0.5 text-[10px] font-bold text-sky-700 ring-1 ring-sky-200" v-text="nhT('adaNilai', { n: b.nilai })"></span>
                                </span>
                                <span v-if="b.centang === 'mixed'" class="mt-1 block text-xs font-semibold text-sky-700" v-text="nhT('dicentangDi', { kelas: nhNamaKelas(b.kelas) })"></span>
                                <span v-if="b.lepas.length" class="mt-1 block text-xs text-amber-700">{{ __('Nilai yang sudah masuk tetap tersimpan, tetapi kitab ini tidak bisa dinilai lagi.') }} <bdi v-if="nhKelasIds.length > 1" v-text="'(' + nhNamaKelas(b.lepas) + ')'"></bdi></span>
                            </span>
                            {{-- Ustadznya dari Jadwal Mengajar (hanya dibaca) --}}
                            <span class="mt-2 sm:mt-0 block min-w-0 sm:w-64 sm:shrink-0">
                                <template v-if="b.asatid.length">
                                    <span class="block text-[11px] font-semibold text-slate-500">{{ __('Ustadz sesuai jadwal') }}</span>
                                    <span v-for="a in b.asatid" :key="a.id" class="mt-1 block">
                                        <span class="block text-sm font-semibold text-slate-700 break-words" dir="auto" v-text="nhNamaAsatid(a.id)"></span>
                                        <x-nama-arab vue="a.arab" />
                                        <span v-if="nhKelasIds.length > 1" class="block text-xs text-slate-500 break-words" dir="auto" v-text="nhNamaKelas(a.kelas)"></span>
                                    </span>
                                </template>
                                <span v-if="b.tanpaJadwal.length || !b.asatid.length" class="mt-1 block text-xs break-words" :class="b.tanpaJadwal.length ? 'font-semibold text-amber-700' : 'text-slate-400'"
                                    v-text="b.asatid.length ? nhT('belumDijadwalkan', { kelas: nhNamaKelas(b.tanpaJadwal) }) : nhTeks.tanpaJadwal"></span>
                            </span>
                        </span>
                    </button>
                </li>
            </ul>
            <p v-if="nhTanpaAsatid" class="mt-3 text-sm text-amber-800">
                {{ __('Ada kitab yang belum punya ustadz di Jadwal Mengajar. Isi jadwalnya, supaya ketahuan siapa yang belum menilai.') }}
                <a v-if="nhRuteJadwal" :href="nhRuteJadwal + '?bulan=' + nhBulanId + (nhKelasIds.length > 1 ? '' : '&kelas=' + nhKelasIds[0])" target="_blank" rel="noopener" class="font-bold underline whitespace-nowrap">{{ __('Buka Jadwal Mengajar') }}</a>
            </p>
        </template>
        <p v-else class="mt-3 p-4 rounded-2xl bg-amber-50 ring-1 ring-amber-200 text-sm text-amber-900">{{ __('Belum ada kitab untuk bulan ini. Isi dulu di Kurikulum & Kitab.') }}</p>

        {{-- Tombol simpan menempel di bawah layar (di HP di atas menu bawah admin) --}}
        <div v-if="nhData.kitab.length" class="sticky bottom-20 lg:bottom-0 z-30 mt-4 flex items-center gap-2 sm:gap-3 rounded-2xl bg-white/95 px-3 sm:px-4 py-3 shadow-lg ring-1 ring-slate-200 backdrop-blur">
            <p class="min-w-0 flex-1 text-xs sm:text-sm text-slate-600">
                <span class="block" v-text="nhT('dipilih', { n: nhKitab.filter((k) => k.kelas.length).length })"></span>
                <span v-if="nhKelasIds.length > 1" class="block" v-text="nhT('kelasDipilih', { n: nhKelasIds.length })"></span>
                <b v-if="nhBerubah || nhSaran" class="block text-xs text-amber-700">{{ __('Belum disimpan') }}</b>
            </p>
            <button type="button" @click="nhSimpan" :disabled="nhMenyimpan" class="shrink-0 rounded-2xl bg-sky-600 px-4 sm:px-5 py-3 text-sm font-extrabold text-white hover:bg-sky-700 disabled:opacity-50">
                <span v-if="nhMenyimpan">{{ __('Menyimpan…') }}</span>
                <span v-else>{{ __('Simpan pengaturan') }}</span>
            </button>
        </div>
    </section>
    <p v-else-if="nhData && nhKelas.length" class="{{ $kartu }} py-10 px-5 text-center text-sm text-slate-500">{{ __('Pilih kelas dulu. Daftar kitabnya muncul di sini.') }}</p>
</div>

@push('scripts')
<script>
    // Nilai Harian: panel Pengaturan + Sudah & Belum Dinilai. Dipasang sebagai mixins di aplikasi Vue halaman Kelas & Pelajaran (kelas.blade.php)
    window.NILAI_HARIAN = (function () {
        const RUTE = @json(route('admin.penilaian.nilai-harian.pengaturan')); // GET ?bulan_id= : isi satu bulan, PUT : simpan satu / beberapa kelas
        const BULAN = @json($bulanUjian);
        const URUT = { belum: 0, sebagian: 1, kosong: 2, lengkap: 3 };
        const susun = (daftar) => [...daftar].sort((a, b) => a - b).join(); // urutan mencentang tidak dianggap perubahan
        // Hitungan sudah / total satu asatid atau satu santri
        const hitung = (sudah, total) => ({
            sudah, total, persen: total ? Math.floor(sudah / total * 100) : 0,
            status: !total ? 'kosong' : (sudah >= total ? 'lengkap' : (sudah ? 'sebagian' : 'belum')),
        });

        return {
            data: () => ({
                nhTeks: {
                    bulanKe: @js(__('Bulan ke-:n')),
                    aktif: @js(__('aktif')),
                    nonaktif: @js(__('nonaktif')),
                    belumDiatur: @js(__('Belum diatur')),
                    kelasBelumDiatur: @js(__(':n belum diatur')),
                    jumlahKitab: @js(__(':n kitab')),
                    semuaFan: @js(__('Semua fan')),
                    tanpaFan: @js(__('Tanpa fan')),
                    adaNilai: @js(__(':n santri sudah dinilai')),
                    semuaKelas: @js(__('Semua kelas')),
                    siswa: @js(__(':n siswa')),
                    dipilih: @js(__('Kitab dipilih: :n')),
                    kelasDipilih: @js(__('Kelas dipilih: :n')),
                    dicentangDi: @js(__('Dicentang di: :kelas')),
                    tanpaJadwal: @js(__('Belum ada ustadz yang dijadwalkan')),
                    belumDijadwalkan: @js(__('Belum dijadwalkan: :kelas')),
                    belumDisimpan: @js(__('Pilihan kitab yang belum disimpan akan hilang. Lanjutkan?')),
                    // Sudah & Belum Dinilai
                    dari: @js(__(':n dari :total')),
                    nilaiMasuk: @js(__(':n dari :total nilai sudah masuk')),
                    tanpaAsatid: @js(__('Ustadz belum ditentukan')),
                    terakhir: @js(__('Terakhir dinilai')),
                    oleh: @js(__('oleh')),
                    asatid: {
                        belum: @js(__('Belum menilai')), sebagian: @js(__('Baru sebagian')),
                        lengkap: @js(__('Sudah lengkap')), kosong: @js(__('Belum ada santri')),
                    },
                    santri: { belum: @js(__('Belum dinilai')), sebagian: @js(__('Baru sebagian')), lengkap: @js(__('Sudah lengkap')) },
                },
                nhPanel: @json($panelHarian),   // nilai | belum | atur
                nhBulan: BULAN,
                nhBulanId: (BULAN.find((b) => b.aktif) || BULAN[BULAN.length - 1] || {}).id || null, // awalnya bulan aktif
                nhData: null,                   // isi bulan itu dari server (KitabDinilai::keadaan + daftar kitab & nama asatid)
                nhRuteJadwal: @json(\App\Support\MenuAdmin::boleh(auth()->user(), 'admin.jadwal.index') ? route('admin.jadwal.index') : null), // null = akun ini tidak boleh membukanya
                nhMemuat: false,
                nhGalat: false,
                nhMenyimpan: false,
                // Pengaturan
                nhKelasIds: [],                 // kelas yang dipilih (satu, beberapa, atau semua)
                nhFan: '',
                nhPilih: {},                    // {id kelas: [id kitab yang dicentang]}
                nhAwal: {},                     // {id kelas: centang saat dibuka / terakhir disimpan}
                // Sudah & Belum Dinilai
                nhTampil: 'asatid',             // asatid | santri
                nhSaring: { kelas: '', lengkap: '', cari: '' }, // '' = semua
                nhBuka: [],                     // tugas yang semua nama santrinya sedang dibuka
            }),
            watch: { tab(t) { if (t === 'harian' && !this.nhData) this.nhMuat(); } },
            mounted() { if (this.tab === 'harian') this.nhMuat(); },
            computed: {
                /* ===== Pengaturan ===== */
                // Kelas aktif + jumlah santri & kitab yang harus dinilai
                nhKelas() {
                    const tugas = this.nhData ? this.nhData.tugas : [];
                    return this.utKelas.filter((k) => k.is_active).map((k) => ({
                        id: k.id, nama: k.nama,
                        santri: this.siswaList.filter((s) => s.kelas_id === k.id).length,
                        kitab: tugas.filter((t) => t.kelas_id === k.id).length,
                    }));
                },
                nhBelumDiatur() { return this.nhData ? this.nhKelas.filter((k) => k.santri && !k.kitab) : []; },
                nhSisa() { return this.nhData ? this.nhData.tugas.reduce((n, t) => n + t.belum.length, 0) : 0; }, // nilai yang belum masuk
                // Langkah 2: "Semua kelas" (id 0) + tiap kelas. centang: true | mixed (sebagian) | false
                nhPilihanKelas() {
                    const n = this.nhKelasIds.length, total = this.nhKelas.length;
                    const semua = {
                        id: 0, nama: this.nhTeks.semuaKelas, centang: n === total ? 'true' : (n ? 'mixed' : 'false'), warna: 'text-slate-500',
                        keterangan: this.nhT('siswa', { n: this.nhKelas.reduce((s, k) => s + k.santri, 0) }),
                    };
                    return [...(total > 1 ? [semua] : []), ...this.nhKelas.map((k) => ({
                        ...k, centang: String(this.nhKelasIds.includes(k.id)), warna: k.kitab ? 'text-emerald-700' : 'text-amber-700',
                        keterangan: k.kitab ? this.nhT('jumlahKitab', { n: k.kitab }) : this.nhTeks.belumDiatur,
                    }))];
                },
                nhJudulKelas() { return this.nhKelas.length > 1 && this.nhKelasIds.length === this.nhKelas.length ? this.nhTeks.semuaKelas : this.nhNamaKelas(this.nhKelasIds); },
                // Kelas terpilih yang belum pernah diatur di bulan itu; centangnya baru saran sampai disimpan
                nhKelasBaru() { return this.nhKelasIds.filter((id) => !this.nhData.tugas.some((t) => t.kelas_id === id)); },
                nhSaran() { return this.nhKelasBaru.some((id) => this.nhAwal[id]); },
                // Semua kitab bulan itu untuk kelas terpilih. Isinya daftar id kelas: kelas = yang mencentangnya, lepas = punya nilai tetapi tidak dicentang,
                // tanpaJadwal = dicentang tetapi belum ada ustadznya di Jadwal Mengajar. asatid = ustadz di jadwal + kelasnya, nilai = jumlah santri yang sudah dinilai
                nhKitab() {
                    const d = this.nhData, ids = this.nhKelasIds;
                    return d.kitab.map((k) => {
                        const jadwal = (id) => d.jadwal[id + '-' + k.id] || [], nilai = (id) => d.nilai[id + '-' + k.id] || 0;
                        const kelas = ids.filter((id) => this.nhPilih[id].includes(k.id));
                        return {
                            ...k, kelas, centang: kelas.length === ids.length ? 'true' : (kelas.length ? 'mixed' : 'false'),
                            nilai: ids.reduce((n, id) => n + nilai(id), 0), lepas: ids.filter((id) => nilai(id) && !kelas.includes(id)),
                            asatid: d.asatid.map((a) => ({ ...a, kelas: ids.filter((id) => jadwal(id).includes(a.id)) })).filter((a) => a.kelas.length),
                            tanpaJadwal: kelas.filter((id) => !jadwal(id).length),
                        };
                    });
                },
                nhKitabTampil() { return this.nhKitab.filter((k) => this.nhFan === '' || (k.bidang_ilmu_id || 0) === this.nhFan); },
                nhTanpaAsatid() { return this.nhKitab.some((k) => k.tanpaJadwal.length); },
                nhFanList() {
                    const peta = {};
                    this.nhData.kitab.forEach((k) => { peta[k.bidang_ilmu_id || 0] = k.bidang || this.nhTeks.tanpaFan; });
                    return Object.keys(peta).map((id) => ({ id: Number(id), nama: peta[id] })).sort((a, b) => a.nama.localeCompare(b.nama));
                },
                nhBerubah() { return this.nhKelasIds.some((id) => this.nhKelasBerubah(id)); },

                /* ===== Sudah & Belum Dinilai ===== */
                nhSiswa() { return Object.fromEntries(this.siswaList.map((s) => [s.siswa_id, s])); },
                nhTanpaKelas() { return this.siswaList.filter((s) => !s.kelas_id); },
                // Tiap kitab yang harus dinilai (kelas · kitab), urut kelas lalu kitab, ikut saringan kelas
                nhTugas() {
                    if (!this.nhData) return [];
                    const kitab = Object.fromEntries(this.nhData.kitab.map((k) => [k.id, k]));
                    const urut = this.utKelas.map((k) => k.id);
                    return this.nhData.tugas.filter((t) => this.nhSaring.kelas === '' || t.kelas_id === this.nhSaring.kelas)
                        .map((t) => ({ ...t, kunci: t.kelas_id + '-' + t.kitab_id, kelas: this.nhNamaKelas(t.kelas_id), kitab: kitab[t.kitab_id].nama, arab: kitab[t.kitab_id].arab }))
                        .sort((a, b) => urut.indexOf(a.kelas_id) - urut.indexOf(b.kelas_id) || a.kitab.localeCompare(b.kitab));
                },
                nhMaju() { return hitung(this.nhTugas.reduce((n, t) => n + t.sudah, 0), this.nhTugas.reduce((n, t) => n + t.total, 0)); },
                // Per asatid. id 0 = asatidnya belum ditentukan, ditaruh paling atas; lalu yang belum menilai
                nhAsatid() {
                    const per = {};
                    this.nhTugas.forEach((t) => (t.asatid.length ? t.asatid : [0]).forEach((id) => { (per[id] = per[id] || []).push(t); }));
                    return Object.keys(per).map(Number).map((id) => ({
                        id, tugas: per[id],
                        nama: id ? this.nhNamaAsatid(id) : this.nhTeks.tanpaAsatid,
                        arab: (this.nhData.asatid.find((a) => a.id === id) || {}).arab,
                        ...hitung(per[id].reduce((n, t) => n + t.sudah, 0), per[id].reduce((n, t) => n + t.total, 0)),
                    })).sort((a, b) => (a.id !== 0) - (b.id !== 0) || URUT[a.status] - URUT[b.status] || a.nama.localeCompare(b.nama));
                },
                // Per santri: kitab yang belum & sudah dinilai
                nhSantri() {
                    const per = {};
                    this.nhTugas.forEach((t) => { (per[t.kelas_id] = per[t.kelas_id] || []).push(t); });
                    return this.siswaList.filter((s) => per[s.kelas_id]).map((s) => {
                        const belum = per[s.kelas_id].filter((t) => t.belum.includes(s.siswa_id));
                        const sudah = per[s.kelas_id].filter((t) => !t.belum.includes(s.siswa_id));
                        return { ...s, kitabBelum: belum.map((t) => t.kitab), kitabSudah: sudah.map((t) => t.kitab), ...hitung(sudah.length, sudah.length + belum.length) };
                    }).sort((a, b) => URUT[a.status] - URUT[b.status] || a.siswa.localeCompare(b.siswa));
                },
                nhAsatidTampil() {
                    return this.nhAsatid.filter((a) => this.nhCocok(a) && cocokCari(this.nhSaring.cari, a.nama, a.arab, ...a.tugas.map((t) => t.kitab), ...a.tugas.map((t) => t.kelas)));
                },
                nhSantriTampil() {
                    return this.nhSantri.filter((s) => this.nhCocok(s) && cocokCari(this.nhSaring.cari, s.siswa, s.arab, s.nomor, s.kelas, ...s.kitabBelum, ...s.kitabSudah));
                },
            },
            methods: {
                // Tulisan dengan isian, mis. nhT('dari', { n: 2, total: 10 })
                nhT(nama, isi) { return this.nhTeks[nama].replace(/:([a-z]+)/g, (asli, k) => (k in isi ? isi[k] : asli)); },
                nhNamaBulan(b) { return [this.nhT('bulanKe', { n: b.urutan }), b.nama, b.ta].filter(Boolean).join(' · ') + (b.aktif ? ' (' + this.nhTeks.aktif + ')' : ''); },
                // Satu id kelas, atau beberapa sekaligus: "halaqoh 1, halaqoh 2"
                nhNamaKelas(id) { return [].concat(id).map((x) => (this.utKelas.find((k) => k.id === x) || {}).nama || '-').join(', '); },
                nhNamaAsatid(id) {
                    const a = this.nhData.asatid.find((x) => x.id === id);
                    return a ? a.nama + (a.aktif ? '' : ' (' + this.nhTeks.nonaktif + ')') : '-';
                },
                // Pindah panel; alamat ?panel=... ikut berubah
                nhPilihPanel(p) {
                    this.nhPanel = p;
                    const url = new URL(location.href);
                    url.searchParams.set('panel', p);
                    history.replaceState(null, '', url);
                    if (p !== 'nilai') this.nhMuat(); // ambil keadaan terbaru (nilai & Jadwal Mengajar bisa sudah berubah)
                },
                async nhMuat(bulanId = this.nhBulanId) {
                    if (!bulanId || this.nhMemuat) return;
                    if (bulanId !== this.nhBulanId) this.nhData = null;
                    this.nhBulanId = bulanId;
                    this.nhMemuat = true;
                    this.nhGalat = false;
                    try {
                        this.nhData = await this.kirim(RUTE + '?bulan_id=' + bulanId, 'GET');
                        this.nhKelasIds.filter((id) => !this.nhKelasBerubah(id)).forEach(this.nhIsiKelas); // centang yang belum disimpan tidak ditimpa
                    } catch (e) { this.nhGalat = true; } finally { this.nhMemuat = false; }
                },

                /* ===== Pengaturan ===== */
                nhKelasBerubah(id) { return susun(this.nhPilih[id]) !== this.nhAwal[id]; }, // centangnya belum disimpan
                // Tanya dulu kalau centang di kelas-kelas itu belum disimpan
                nhBolehLepas(ids) { return !ids.some((id) => this.nhKelasBerubah(id)) || confirm(this.nhTeks.belumDisimpan); },
                nhGantiBulan(e) {
                    if (!this.nhBolehLepas(this.nhKelasIds)) { e.target.value = this.nhBulanId; return; }
                    this.nhKelasIds.forEach((id) => { this.nhAwal[id] = susun(this.nhPilih[id]); });
                    this.nhMuat(Number(e.target.value));
                },
                // Klik kelas = dipilih / dilepas. id 0 = "Semua kelas". Centang kitab di kelas lain yang sedang dipilih tidak ikut berubah
                nhPilihKelas(id) {
                    const semua = this.nhKelas.map((k) => k.id), kena = id ? [id] : semua;
                    const baru = kena.filter((x) => !this.nhKelasIds.includes(x));
                    if (baru.length) {
                        baru.forEach(this.nhIsiKelas);
                        this.nhKelasIds = semua.filter((x) => baru.includes(x) || this.nhKelasIds.includes(x)); // urutan Master Data
                    } else if (this.nhBolehLepas(kena)) {
                        this.nhKelasIds = this.nhKelasIds.filter((x) => !kena.includes(x));
                    }
                },
                // Centang awal satu kelas: pengaturan yang tersimpan, atau (belum pernah diatur) kitab yang sudah punya nilai / terjadwal
                nhIsiKelas(id) {
                    const { tugas, kitab, jadwal, nilai } = this.nhData;
                    const diatur = tugas.filter((t) => t.kelas_id === id).map((t) => t.kitab_id);
                    this.nhPilih[id] = diatur.length ? diatur : kitab.map((k) => k.id).filter((k) => jadwal[id + '-' + k] || nilai[id + '-' + k]);
                    this.nhAwal[id] = susun(this.nhPilih[id]);
                },
                // Centang / lepas satu kitab di semua kelas yang dipilih
                nhCentang(kitab, ya) {
                    this.nhKelasIds.forEach((id) => { this.nhPilih[id] = this.nhPilih[id].filter((x) => x !== kitab).concat(ya ? kitab : []); });
                },
                // Semua yang tampil (ikut pilihan fan)
                nhCentangSemua(ya) { this.nhKitabTampil.forEach((k) => this.nhCentang(k.id, ya)); },
                async nhSimpan() {
                    this.nhMenyimpan = true;
                    try {
                        const kelas = this.nhKelasIds.map((id) => ({ id, kitab: this.nhPilih[id] }));
                        const json = await this.kirim(RUTE, 'PUT', { bulan_id: this.nhBulanId, kelas });
                        this.nhData = json;
                        kelas.forEach((k) => { this.nhAwal[k.id] = susun(k.kitab); });
                        window.notifikasi?.sukses(json.message);
                    } catch (e) { this.gagal(e); } finally { this.nhMenyimpan = false; }
                },

                /* ===== Sudah & Belum Dinilai ===== */
                nhCocok(x) { return !this.nhSaring.lengkap || (this.nhSaring.lengkap === 'sudah') === (URUT[x.status] >= URUT.kosong); },
                nhJumlahBelum: (daftar) => daftar.filter((x) => URUT[x.status] < URUT.kosong).length,
                nhWarna: (status) => ({
                    belum: 'bg-rose-50 text-rose-700 ring-rose-200',
                    sebagian: 'bg-amber-50 text-amber-700 ring-amber-200',
                    lengkap: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                    kosong: 'bg-slate-50 text-slate-500 ring-slate-200',
                }[status]),
                // Santri yang belum dinilai di satu tugas, urut abjad: 6 nama dulu, sisanya lewat tombol +n
                nhNamaBelum(t) {
                    const santri = t.belum.map((id) => this.nhSiswa[id]).filter(Boolean).sort((a, b) => a.siswa.localeCompare(b.siswa));
                    return this.nhBuka.includes(t.kunci) ? santri : santri.slice(0, 6);
                },
            },
        };
    })();
</script>
@endpush
