{{--
    Admin > Penilaian > Kelas & Pelajaran > Ujian Lisan: siswa yang ikut ujian. Dimuat dari partials/ujian-lisan.blade.php,
    di dalam form Pengaturan Ujian Lisan, tepat di bawah nilai. Isi file ini:
    1) Pilihan "Semua siswa" atau "Pilih kelas / siswa". Kelas yang dicentang ikut seluruhnya, termasuk siswa baru nanti.
       Bisa juga satu per satu. Yang sudah punya nilai di ujian ini langsung dicentang, dan nilainya tetap ada walau centangnya dilepas.
    2) window.UJIAN_LISAN: data & perintah Vue untuk pilihan di atas, kartu kemajuan, serta daftar "Sudah diuji" / "Belum diuji".
       Dipasang sebagai "mixins" di kelas.blade.php. Semua nama diawali "li".
    Server: App\Models\UjianLisan::aturPeserta() & ikut(). kelas_ids & siswa_ids kosong = semua siswa ikut.
--}}
<div>
    <p class="text-xs font-semibold text-slate-500">{{ __('Siswa yang ikut ujian lisan') }}</p>
    <div class="mt-1.5 grid grid-cols-2 gap-1 rounded-2xl bg-white p-1 ring-1 ring-slate-200">
        <button type="button" @click="formUjian.semua = true" :aria-pressed="formUjian.semua" class="rounded-xl px-3 py-2 text-sm font-bold transition"
            :class="formUjian.semua ? 'bg-violet-600 text-white' : 'text-slate-600 hover:bg-slate-50'">{{ __('Semua siswa') }}</button>
        <button type="button" @click="liMulaiPilih" :aria-pressed="!formUjian.semua" class="rounded-xl px-3 py-2 text-sm font-bold transition"
            :class="formUjian.semua ? 'text-slate-600 hover:bg-slate-50' : 'bg-violet-600 text-white'">{{ __('Pilih kelas / siswa') }}</button>
    </div>

    <p v-if="formUjian.semua" class="mt-1.5 text-xs text-slate-500" v-text="liT('semuaIkut', { n: siswaList.length })"></p>
    <div v-else class="mt-2 space-y-2">
        <p v-if="liFormDinilai.size" class="rounded-xl bg-emerald-50 px-3 py-2 text-xs leading-relaxed text-emerald-900 ring-1 ring-emerald-100">{{ __('Yang bertanda "Sudah diuji" sudah punya nilai di ujian ini. Nilainya tetap tersimpan walau centangnya dilepas.') }}</p>
        <input type="search" v-model="liCariPeserta" placeholder="{{ __('Cari nama / nomor / kelas…') }}" class="w-full rounded-xl bg-white ring-1 ring-slate-200/80 border-0 px-3 py-2.5 text-sm text-slate-700 focus:ring-2 focus:ring-violet-500 outline-none">

        <ul class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200 divide-y divide-slate-100">
            <li v-for="k in liPilihKelas" :key="k.id">
                {{-- Kelas: dicentang = seluruh kelas ikut (saat mencari, hanya nama kelasnya yang tampil) --}}
                <p v-if="liCariPeserta.trim()" class="px-3 pt-2 text-[11px] font-semibold text-slate-400" v-text="k.nama"></p>
                <div v-else class="flex items-center">
                    <button type="button" role="checkbox" :aria-checked="k.penuh ? 'true' : (k.dipilih ? 'mixed' : 'false')" @click="liCentangKelas(k)" class="flex min-w-0 flex-1 items-center gap-3 px-3 py-2.5 text-left hover:bg-slate-50">
                        <span class="w-5 h-5 shrink-0 rounded-md ring-1 flex items-center justify-center text-xs font-bold"
                            :class="k.penuh ? 'bg-violet-600 text-white ring-violet-600' : (k.dipilih ? 'bg-violet-100 text-violet-700 ring-violet-300' : 'bg-white text-transparent ring-slate-300')"
                            v-text="k.dipilih && !k.penuh ? '–' : '✓'"></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-bold text-slate-800" v-text="k.nama"></span>
                            <span class="block text-xs text-slate-500" v-text="k.keterangan"></span>
                        </span>
                    </button>
                    <button v-if="k.siswa.length" type="button" @click="liBukaKelas(k.id)" :aria-expanded="liKelasBuka.includes(k.id)" class="shrink-0 flex items-center gap-1 px-3 py-3 text-xs font-bold text-violet-700 hover:bg-violet-50">
                        <span v-text="liKelasBuka.includes(k.id) ? liTeks.tutup : liTeks.lihatSiswa"></span>
                        <svg class="w-3.5 h-3.5 transition" :class="liKelasBuka.includes(k.id) ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                    </button>
                </div>

                {{-- Siswa di kelas ini --}}
                <ul v-if="liCariPeserta.trim() || liKelasBuka.includes(k.id)" class="bg-[#f8fbfa] py-1">
                    <li v-for="s in k.tampil" :key="s.siswa_id">
                        <button type="button" role="checkbox" :aria-checked="liFormIkut(s)" @click="liCentangSiswa(k, s)" class="flex w-full items-center gap-3 py-2 pl-6 pr-3 text-left hover:bg-white">
                            <span class="w-5 h-5 shrink-0 rounded-md ring-1 flex items-center justify-center text-xs font-bold"
                                :class="liFormIkut(s) ? 'bg-violet-600 text-white ring-violet-600' : 'bg-white text-transparent ring-slate-300'">✓</span>
                            <img v-if="s.foto" :src="s.foto" alt="" class="w-8 h-8 shrink-0 rounded-lg object-cover bg-slate-100">
                            <span v-else class="w-8 h-8 shrink-0 rounded-lg bg-slate-200 text-slate-600 text-sm font-bold flex items-center justify-center" v-text="inisial(s.siswa)"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-slate-800" v-text="s.siswa"></span>
                                <x-nama-arab vue="s.arab" kelas="text-xs text-slate-500" />
                            </span>
                            <span v-if="liFormDinilai.has(s.siswa_id)" class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200">{{ __('Sudah diuji') }}</span>
                        </button>
                    </li>
                </ul>
            </li>
            <li v-if="!liPilihKelas.length" class="px-3 py-6 text-center text-xs text-slate-400">{{ __('Santri tidak ditemukan.') }}</li>
        </ul>
        <div class="flex items-center gap-2">
            <p class="flex-1 text-sm text-slate-600" v-text="liT('ikutUjian', { n: liFormJumlah })"></p>
            <button v-if="formUjian.kelas_ids.length || formUjian.siswa_ids.length" type="button" @click="formUjian.kelas_ids = []; formUjian.siswa_ids = []" class="px-2 py-1 rounded-lg text-xs font-bold text-rose-600 hover:bg-rose-50">{{ __('Kosongkan') }}</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Ujian Lisan (siswa yang ikut, sudah / belum diuji): dipasang sebagai mixins di aplikasi Vue halaman Kelas & Pelajaran (kelas.blade.php)
    window.UJIAN_LISAN = (function () {
        const unik = (d) => [...new Set(d)];
        const kunci = (ujianId, siswaId) => ujianId + '-' + siswaId;

        return {
            data: () => ({
                liTeks: {
                    ujianLisan: @js(__('Ujian Lisan')),
                    tanpaKelas: @js(__('Tanpa kelas')),
                    mati: @js(__('mati')),
                    dihapus: @js(__('dihapus')),
                    tutup: @js(__('Tutup')),
                    lihatSiswa: @js(__('Lihat siswa')),
                    // Kartu kemajuan
                    dariSiswa: @js(__('dari :total siswa sudah diuji')),
                    dari: @js(__(':n dari :total')),
                    siswa: @js(__(':n siswa')),
                    luar: @js(__(':n siswa lain sudah punya nilai, tetapi tidak ada di daftar peserta.')),
                    pertanyaanSama: @js(__(':n pertanyaan, masing-masing :maks')),
                    pertanyaanBeda: @js(__(':n pertanyaan (:rincian)')),
                    nilaiSempurna: @js(__('Nilai sempurna :maks')),
                    sempurna: @js(__('sempurna :maks')),
                    semuaSiswa: @js(__('semua siswa')),
                    // Keterangan di atas daftar nilai
                    perMaks: @js(__('Nilai sempurna :maks. Semua nilai di bawah ini per :maks, sesuai Pengaturan Ujian Lisan.')),
                    perSoal: @js(__('Tiap pertanyaan (P1, P2, dan seterusnya) per :maks.')),
                    maksBeda: @js(__('Nilai sempurna tiap ujian tidak sama, jadi ditulis kecil di bawah nilainya.')),
                    // Tanda di pilihan siswa
                    sudah: @js(__('Sudah diuji')),
                    belum: @js(__('Belum diuji')),
                    sebagian: @js(__(':n dari :total ujian')),
                    tidakIkut: @js(__('Tidak ikut')),
                    // Daftar "Belum diuji" kosong
                    kosong: @js(__('Tidak ada siswa yang belum diuji.')),
                    tidakAktif: @js(__('Ujian ini sudah dimatikan atau dihapus, jadi tidak ada daftar belum diuji.')),
                    belumAdaUjian: @js(__('Belum ada ujian lisan yang aktif.')),
                    // Form pengaturan
                    semuaIkut: @js(__('Semua siswa ikut (:n siswa), termasuk siswa baru nanti.')),
                    ikutUjian: @js(__(':n siswa ikut ujian ini')),
                    seluruhKelas: @js(__('Seluruh kelas ikut (:n siswa), termasuk siswa baru nanti')),
                    dipilih: @js(__(':n dari :total siswa ikut')),
                    belumAdaSiswa: @js(__('Belum ada siswa')),
                    belumDisimpan: @js(__('Ada isian yang belum disimpan. Tetap tutup?')),
                },
                liTampil: 'sudah',                            // sudah | belum
                liSaring: { ujian: '', kelas: '', cari: '' }, // '' = semua, kelas 0 = tanpa kelas
                liCariPeserta: '',
                liKelasBuka: [],                              // kelas yang daftar siswanya sedang dibuka di form pengaturan
                liFormAwal: '',                               // isi form saat dibuka, untuk tahu ada perubahan yang belum disimpan
            }),
            watch: {
                // Form pengaturan pindah ke ujian lain: pencarian & kelas yang terbuka ditutup lagi
                formUjian() { this.liCariPeserta = ''; this.liKelasBuka = []; this.liFormAwal = this.liIsiForm(); },
                // Ujian yang sedang disaring dihapus: kembali ke "Semua ujian"
                ujianLisan() { if (!this.liPilihanUjian.some((u) => u.id === this.liSaring.ujian)) this.liSaring.ujian = ''; },
            },
            computed: {
                // Siswa per kelas (urutan Master Data), paling bawah yang belum punya kelas (id 0)
                liKelas() {
                    const per = { 0: [] };
                    this.utKelas.forEach((k) => { per[k.id] = []; });
                    this.siswaList.forEach((s) => (per[s.kelas_id || 0] || per[0]).push(s));
                    const kelas = this.utKelas.map((k) => ({ id: k.id, nama: k.nama, siswa: per[k.id] }));
                    return per[0].length ? [...kelas, { id: 0, nama: this.liTeks.tanpaKelas, siswa: per[0] }] : kelas;
                },
                liSudah() { return new Set(this.nilaiLisan.map((n) => kunci(n.ujian_id, n.siswa_id))); },

                /* ===== Kartu kemajuan ===== */
                liKartu() {
                    return this.ujianLisanAktif.map((u) => {
                        const kelas = this.liKelas.map((k) => {
                            const peserta = k.siswa.filter((s) => this.liIkut(u, s));
                            return { id: k.id, nama: k.nama, jumlah: peserta.length, sudah: peserta.filter((s) => this.liSudahDiuji(u.id, s.siswa_id)).length };
                        }).filter((k) => k.jumlah);
                        const peserta = kelas.reduce((n, k) => n + k.jumlah, 0);
                        const sudah = kelas.reduce((n, k) => n + k.sudah, 0);
                        const dinilai = unik(this.nilaiLisan.filter((n) => n.ujian_id === u.id).map((n) => n.siswa_id)).length;
                        return { ujian: u, kelas, peserta, sudah, belum: peserta - sudah, persen: peserta ? Math.floor(sudah / peserta * 100) : 0, luar: dinilai - sudah };
                    });
                },

                /* ===== Daftar sudah / belum diuji ===== */
                liPilihanUjian() {
                    const dihapus = unik(this.nilaiLisan.map((n) => this.liUjianNilai(n)).filter((id) => typeof id === 'string'));
                    return [
                        ...this.ujianLisan.map((u) => ({ id: u.id, nama: this.judulUjian(u) + (u.is_active ? '' : ' (' + this.liTeks.mati + ')') })),
                        ...dihapus.map((id) => ({ id, nama: id.slice(2) + ' (' + this.liTeks.dihapus + ')' })),
                    ];
                },
                liBelum() {
                    const f = this.liSaring;
                    const ujian = this.ujianLisanAktif.filter((u) => !f.ujian || u.id === f.ujian);
                    return this.liKelas.filter((k) => f.kelas === '' || k.id === f.kelas)
                        .map((k) => ({
                            id: k.id,
                            nama: k.nama,
                            siswa: k.siswa.map((s) => {
                                const cocok = cocokCari(f.cari, s.siswa, s.arab, s.nomor); // atau yang dicari nama fan / kitabnya
                                return { s, ujian: ujian.filter((u) => this.liIkut(u, s) && !this.liSudahDiuji(u.id, s.siswa_id) && (cocok || cocokCari(f.cari, u.fan, u.kitab))) };
                            }).filter((b) => b.ujian.length),
                        }))
                        .filter((k) => k.siswa.length);
                },
                liJumlahBelum() { return this.liBelum.reduce((n, k) => n + k.siswa.length, 0); },
                liJumlahSudah() { return unik(this.nilaiLisanTersaring.map((n) => n.siswa_id)).length; },
                liPesanKosong() {
                    if (!this.ujianLisanAktif.length) return this.liTeks.belumAdaUjian;
                    if (this.liSaring.ujian && !this.ujianAktif(this.liSaring.ujian)) return this.liTeks.tidakAktif;
                    return this.liTeks.kosong;
                },
                // Nilai sempurna yang sama untuk semua nilai yang tampil. Berbeda-beda = null, jadi ditulis di bawah tiap nilai
                liMaksSama() {
                    const m = unik(this.nilaiLisanTersaring.map((n) => n.total_maks));
                    return m.length === 1 ? m[0] : null;
                },
                liKeterangan() {
                    if (!this.liMaksSama) return this.liTeks.maksBeda;
                    const soal = unik(this.nilaiLisanTersaring.flatMap((n) => n.maks));
                    return this.liT('perMaks', { maks: this.liMaksSama }) + (soal.length === 1 ? ' ' + this.liT('perSoal', { maks: soal[0] }) : '');
                },
                // Ujian yang bisa dipilih di jendela Beri Nilai
                liUjianSantri() { return this.santriLisan ? this.liUjianSiswa(this.santriLisan) : this.ujianLisanAktif; },

                /* ===== Form pengaturan: siswa yang ikut ===== */
                liFormDinilai() { return new Set(this.nilaiLisan.filter((n) => this.formUjian.id && n.ujian_id === this.formUjian.id).map((n) => n.siswa_id)); },
                liFormJumlah() { return this.siswaList.filter((s) => this.liFormIkut(s)).length; },
                liPilihKelas() {
                    const cari = this.liCariPeserta.trim();
                    return this.liKelas.map((k) => {
                        const total = k.siswa.length;
                        const seluruh = this.formUjian.kelas_ids.includes(k.id);
                        const dipilih = k.siswa.filter((s) => this.liFormIkut(s)).length;
                        return {
                            ...k, seluruh, dipilih,
                            penuh: seluruh || (total > 0 && dipilih === total),
                            tampil: k.siswa.filter((s) => cocokCari(cari, s.siswa, s.arab, s.nomor, k.nama)),
                            keterangan: seluruh ? this.liT('seluruhKelas', { n: total })
                                : (!total ? this.liTeks.belumAdaSiswa : (dipilih ? this.liT('dipilih', { n: dipilih, total }) : this.liT('siswa', { n: total }))),
                        };
                    }).filter((k) => !cari || k.tampil.length);
                },
            },
            methods: {
                // Tulisan dengan isian, mis. liT('dari', { n: 2, total: 10 })
                liT(nama, isi) { return this.liTeks[nama].replace(/:([a-z]+)/g, (asli, k) => (k in isi ? isi[k] : asli)); },
                // Sama dengan UjianLisan::ikut() di server
                liIkut(u, s) { return (!u.kelas_ids && !u.siswa_ids) || (u.kelas_ids || []).includes(s.kelas_id) || (u.siswa_ids || []).includes(s.siswa_id); },
                liSudahDiuji(ujianId, siswaId) { return this.liSudah.has(kunci(ujianId, siswaId)); },
                // Ujian dari satu nilai: id-nya, atau "x:judul" kalau ujiannya sudah dihapus
                liUjianNilai(n) { return this.ujianLisan.some((u) => u.id === n.ujian_id) ? n.ujian_id : 'x:' + this.judulUjian(n); },
                // Ujian aktif untuk satu siswa: yang ia ikuti + yang sudah ada nilainya
                liUjianSiswa(s) { return this.ujianLisanAktif.filter((u) => this.liIkut(u, s) || this.liSudahDiuji(u.id, s.siswa_id)); },
                liTanda(s) {
                    const ujian = this.liUjianSiswa(s);
                    const n = ujian.filter((u) => this.liSudahDiuji(u.id, s.siswa_id)).length;
                    if (!ujian.length) return { teks: this.liTeks.tidakIkut, warna: 'bg-slate-50 text-slate-500 ring-slate-200' };
                    if (!n) return { teks: this.liTeks.belum, warna: 'bg-amber-50 text-amber-700 ring-amber-200' };
                    if (n === ujian.length) return { teks: this.liTeks.sudah, warna: 'bg-emerald-50 text-emerald-700 ring-emerald-200' };
                    return { teks: this.liT('sebagian', { n, total: ujian.length }), warna: 'bg-sky-50 text-sky-700 ring-sky-200' };
                },
                liTeksPeserta(u) {
                    return !u.kelas_ids && !u.siswa_ids ? this.liTeks.semuaSiswa : this.liT('siswa', { n: this.siswaList.filter((s) => this.liIkut(u, s)).length });
                },
                liRincian(u) {
                    const sama = unik(u.maks).length === 1;
                    return [
                        this.liT('nilaiSempurna', { maks: u.total_maks }),
                        this.liT(sama ? 'pertanyaanSama' : 'pertanyaanBeda', { n: u.maks.length, maks: u.maks[0], rincian: u.maks.join(' + ') }),
                    ].join(' · ');
                },
                // Dari kartu kemajuan: daftar di bawahnya disaring ke ujian (dan kelas) itu
                liPilih(ujianId, tampil, kelasId = '') {
                    this.liSaring = { ujian: ujianId, kelas: kelasId, cari: '' };
                    this.liTampil = tampil;
                    this.$nextTick(() => this.$refs.liDaftar?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
                },

                /* ===== Form pengaturan: siswa yang ikut ===== */
                liIsiForm() { const f = this.formUjian; return JSON.stringify(f.semua ? { ...f, kelas_ids: [], siswa_ids: [] } : f); },
                // Tombol Selesai / ✕: tanya dulu kalau isian form belum disimpan
                liTutupAtur() { if (this.liIsiForm() === this.liFormAwal || confirm(this.liTeks.belumDisimpan)) this.modalAturLisan = false; },
                liFormIkut(s) { return this.formUjian.kelas_ids.includes(s.kelas_id) || this.formUjian.siswa_ids.includes(s.siswa_id); },
                // Pindah dari "Semua siswa": yang sudah punya nilai di ujian ini langsung dicentang
                liMulaiPilih() {
                    const f = this.formUjian;
                    if (f.semua && !f.kelas_ids.length && !f.siswa_ids.length) {
                        f.siswa_ids = this.siswaList.filter((s) => this.liFormDinilai.has(s.siswa_id)).map((s) => s.siswa_id);
                    }
                    f.semua = false;
                },
                liBukaKelas(id) { this.liKelasBuka = this.liKelasBuka.includes(id) ? this.liKelasBuka.filter((x) => x !== id) : [...this.liKelasBuka, id]; },
                liCentangKelas(k) {
                    const f = this.formUjian;
                    const anggota = k.siswa.map((s) => s.siswa_id);
                    f.siswa_ids = f.siswa_ids.filter((id) => !anggota.includes(id));
                    if (k.penuh) f.kelas_ids = f.kelas_ids.filter((id) => id !== k.id);
                    else if (k.id) f.kelas_ids = [...f.kelas_ids, k.id];
                    else f.siswa_ids = [...f.siswa_ids, ...anggota]; // "Tanpa kelas" selalu dicatat satu per satu
                },
                liCentangSiswa(k, s) {
                    const f = this.formUjian;
                    if (k.seluruh) {
                        // Satu siswa dilepas dari kelas yang ikut seluruhnya: sisanya dicatat satu per satu
                        f.kelas_ids = f.kelas_ids.filter((id) => id !== k.id);
                        f.siswa_ids = unik([...f.siswa_ids, ...k.siswa.map((x) => x.siswa_id)]).filter((id) => id !== s.siswa_id);
                        return;
                    }
                    f.siswa_ids = f.siswa_ids.includes(s.siswa_id) ? f.siswa_ids.filter((id) => id !== s.siswa_id) : [...f.siswa_ids, s.siswa_id];
                },
            },
        };
    })();
</script>
@endpush
