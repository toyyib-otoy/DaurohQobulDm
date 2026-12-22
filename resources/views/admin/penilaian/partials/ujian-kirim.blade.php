{{--
    Admin > Penilaian > Kelas & Pelajaran > Ujian: ujian lewat HP (dimuat dari partials/ujian.blade.php). Isi file ini:
    1) Jendela "Kirim ke siswa": dibuka dari kartu soal yang sudah disetujui (partials/ujian-soal.blade.php).
       Siswa dipilih semua, per kelas, atau sebagian. Yang belum punya akun / sudah menerima soal ini tidak bisa dicentang.
    2) window.UJIAN_HP: data & perintah Vue untuk jendela ini, panel "Jawaban Siswa" (partials/ujian-jawaban.blade.php),
       dan panel "Tugas Mengoreksi Soal" (partials/ujian-tugas.blade.php).
       Dipasang sebagai "mixins" di kelas.blade.php. Semua nama diawali "hp".
    Server: Admin\UjianHpController (JSON, dimuat saat tab Ujian dibuka).
--}}

{{-- ===== Jendela: Kirim ke siswa ===== --}}
<div v-if="hpKirim" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 p-4" @mousedown.self="hpKirim = null">
    <div class="w-full max-w-2xl sm:my-auto max-h-[calc(100dvh-2rem)] flex flex-col rounded-3xl bg-white shadow-xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h3 class="text-base font-extrabold text-slate-800">{{ __('Kirim ke siswa') }}</h3>
                <p class="text-sm font-semibold text-amber-700" v-text="hpNama(hpKirim.soal)"></p>
                <p class="mt-0.5 text-xs text-slate-500">{{ __('Siswa melihat pertanyaan dan nilai tiap soal. Kunci jawabannya tidak ikut dikirim.') }}</p>
            </div>
            <button type="button" @click="hpKirim = null" class="w-8 h-8 shrink-0 rounded-xl text-slate-400 hover:bg-slate-100 flex items-center justify-center" aria-label="{{ __('Tutup') }}">{!! $tutupIkonUt !!}</button>
        </div>

        <div class="relative min-h-0 flex-1 overflow-y-auto px-5 sm:px-6 py-4 space-y-3">
            <p v-if="!hpKirim.siswa" class="py-10 text-center text-sm text-slate-400">{{ __('Memuat…') }}</p>
            <template v-else>
                <p v-if="hpKirim.soal.kelas.length" class="p-3 rounded-2xl bg-amber-50 ring-1 ring-amber-100 text-xs text-amber-900">
                    {{ __('Halaqoh yang dipilih asatid saat membuat soal') }}: <b v-text="hpKirim.soal.kelas.join(', ')"></b>
                </p>

                {{-- Saringan kelas + cari --}}
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" @click="hpKirim.kelas = ''" class="px-3 py-1.5 rounded-xl text-xs font-bold ring-1"
                        :class="hpKirim.kelas === '' ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">{{ __('Semua kelas') }}</button>
                    <button v-for="k in hpKirimKelas" :key="k.id" type="button" @click="hpKirim.kelas = k.id" class="px-3 py-1.5 rounded-xl text-xs font-bold ring-1"
                        :class="hpKirim.kelas === k.id ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'"
                        v-text="k.nama + ' (' + k.jumlah + ')'"></button>
                </div>
                <input type="search" v-model="hpKirim.cari" placeholder="{{ __('Cari nama / nomor santri...') }}" class="{{ $inputUt }}">

                <div class="flex flex-wrap items-center gap-2">
                    <button v-if="hpKirimBisa.length" type="button" @click="hpCentangSemua" class="px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 text-xs font-bold hover:bg-emerald-100"
                        v-text="(hpKirimSemua ? hpTeks.batalkanSemua : hpTeks.pilihSemua) + ' (' + hpKirimBisa.length + ')'"></button>
                    <p v-else-if="hpKirimCocok.length" class="text-xs text-slate-500">{{ __('Tidak ada yang bisa dipilih di sini. Semua sudah menerima soal ini atau belum punya akun.') }}</p>
                    <button v-if="hpKirim.dipilih.length" type="button" @click="hpKirim.dipilih = []" class="ml-auto px-2 py-1 rounded-lg text-xs font-bold text-rose-600 hover:bg-rose-50">{{ __('Kosongkan') }}</button>
                </div>

                <ul class="rounded-2xl ring-1 ring-slate-100 divide-y divide-slate-100">
                    <li v-for="s in hpKirimCocok.slice(0, 150)" :key="s.siswa_id">
                        <button type="button" @click="hpCentang(s)" :disabled="!hpBisaKirim(s)" class="w-full flex items-center gap-3 px-3 py-2.5 text-left hover:bg-slate-50 disabled:hover:bg-transparent"
                            :class="hpKirim.dipilih.includes(s.siswa_id) ? 'bg-emerald-50/60' : ''">
                            <span class="w-5 h-5 shrink-0 rounded-md ring-1 flex items-center justify-center text-xs font-bold"
                                :class="hpKirim.dipilih.includes(s.siswa_id) ? 'bg-emerald-600 text-white ring-emerald-600' : (hpBisaKirim(s) ? 'bg-white text-transparent ring-slate-300' : 'bg-slate-100 text-transparent ring-slate-200')">✓</span>
                            <img v-if="s.foto" :src="s.foto" alt="" class="w-9 h-9 shrink-0 rounded-lg object-cover bg-slate-100">
                            <span v-else class="w-9 h-9 shrink-0 rounded-lg bg-slate-100 text-slate-500 text-sm font-bold flex items-center justify-center" v-text="inisial(s.siswa)"></span>
                            <span class="flex-1 min-w-0">
                                <span class="block text-sm font-semibold truncate" :class="hpBisaKirim(s) ? 'text-slate-800' : 'text-slate-400'" v-text="s.siswa"></span>
                                <x-nama-arab vue="s.arab" kelas="text-xs text-slate-500" />
                                <span class="block text-[11px] text-slate-400 truncate" v-text="s.kelas || hpTeks.tanpaKelas"></span>
                            </span>
                            <span v-if="hpTandaSiswa(s)" class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold ring-1" :class="hpTandaSiswa(s).warna" v-text="hpTandaSiswa(s).teks"></span>
                        </button>
                    </li>
                    <li v-if="!hpKirimCocok.length" class="px-3 py-6 text-center text-xs text-slate-400">{{ __('Santri tidak ditemukan.') }}</li>
                </ul>
                <p v-if="hpKirimCocok.length > 150" class="text-center text-xs text-slate-400" v-text="hpT('tampilSebagian', { n: 150, total: hpKirimCocok.length })"></p>
            </template>
        </div>

        <div class="border-t border-slate-100 px-5 sm:px-6 py-4 flex flex-wrap items-center justify-end gap-2">
            <p class="mr-auto text-sm text-slate-600" v-text="hpT('dipilih', { n: hpKirim.dipilih.length })"></p>
            <button type="button" @click="hpKirim = null" class="px-5 py-2.5 rounded-2xl bg-white ring-1 ring-slate-200 text-sm font-semibold text-slate-600 hover:bg-slate-50">{{ __('Batal') }}</button>
            <button type="button" @click="hpKirimSoal" :disabled="hpMenyimpan || !hpKirim.dipilih.length" class="px-5 py-2.5 rounded-2xl bg-[#0b332c] text-white text-sm font-bold hover:bg-[#135347] disabled:opacity-50">
                <template v-if="hpMenyimpan">{{ __('Mengirim...') }}</template><template v-else>{{ __('Kirim soal') }}</template>
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Ujian lewat HP: dipasang sebagai mixins di aplikasi Vue halaman Kelas & Pelajaran (kelas.blade.php)
    window.UJIAN_HP = (function () {
        const RUTE = {
            data: @json(route('admin.penilaian.kelas.ujian-hp.data')),
            siswa: @json(route('admin.penilaian.kelas.ujian-hp.siswa', ['soal' => '__ID__'])),
            kirim: @json(route('admin.penilaian.kelas.ujian-hp.kirim', ['soal' => '__ID__'])),
            tarik: @json(route('admin.penilaian.kelas.ujian-hp.tarik')),
            jawaban: @json(route('admin.penilaian.kelas.ujian-hp.jawaban', ['ujianHp' => '__ID__'])),
            tugas: @json(route('admin.penilaian.kelas.ujian-hp.tugas')),
            ganti: @json(route('admin.penilaian.kelas.ujian-hp.tugas.ganti', ['tugas' => '__ID__'])),
        };
        const alamat = (url, id) => url.replace('__ID__', id);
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
        const unik = (d) => [...new Set(d)];

        return {
            data: () => ({
                hpTeks: {
                    tanpaKelas: @js(__('Tanpa kelas')),
                    pilihSemua: @js(__('Pilih semua')),
                    batalkanSemua: @js(__('Batalkan semua')),
                    dipilih: @js(__(':n siswa dipilih')),
                    tampilSebagian: @js(__('Tampil :n dari :total siswa. Pilih kelas atau ketik nama untuk mempersempit.')),
                    terkirim: @js(__('Sudah dikirim ke :n siswa')),
                    menjawab: @js(__(':n dari :total siswa sudah menjawab')),
                    menyusul: @js(__(':n jawaban baru menyusul')),
                    mengerjakan: @js(__(':n sedang mengerjakan')),
                    keluar: @js(__('Keluar halaman :n kali')),
                    jawaban: @js(__(':n jawaban')),
                    dikoreksi: @js(__(':n dari :total siswa dikoreksi')),
                    belumMenjawab: @js(__(':n siswa sekelas belum menjawab')),
                    tugasBerjalan: @js(__(':n tugas berjalan')),
                    tarikSemua: @js(__('Tarik soal dari :n siswa yang belum menjawab')),
                    yakinTarik: @js(__('Tarik soal ini dari :nama? Soalnya hilang dari halaman siswa. Bisa dikirim lagi nanti.')),
                    siswaBanyak: @js(__(':n siswa')),
                    akunDihapus: @js(__('(akun ustadz dihapus)')),
                    menjawabPada: @js(__('Dikirim :waktu')),
                    sedang: @js(__('Sedang mengerjakan')),
                    belum: @js(__('Belum menjawab')),
                    nilaiUstadz: @js(__('Nilai dari ustadz: :n dari :total')),
                    perTotal: @js(__('Nilai sempurna :total (jumlah nilai semua soal). Nilai di bawah ini per :total.')),
                    sempurna: @js(__('Nilai sempurna :total')),
                    belumDinilai: @js(__('Belum dinilai')),
                    tidakDijawab: @js(__('Tidak dijawab')),
                },
                // Tanda di daftar siswa jendela "Kirim ke siswa"
                hpTanda: {
                    akun: { teks: @js(__('Belum punya akun')), warna: 'bg-slate-50 text-slate-500 ring-slate-200' },
                    lama: { teks: @js(__('Punya soal lama')), warna: 'bg-amber-50 text-amber-700 ring-amber-200' },
                    belum: { teks: @js(__('Sudah dikirim')), warna: 'bg-sky-50 text-sky-700 ring-sky-200' },
                    mengerjakan: { teks: @js(__('Sedang mengerjakan')), warna: 'bg-sky-50 text-sky-700 ring-sky-200' },
                    dikirim: { teks: @js(__('Sudah menjawab')), warna: 'bg-emerald-50 text-emerald-700 ring-emerald-200' },
                    dikoreksi: { teks: @js(__('Sudah menjawab')), warna: 'bg-emerald-50 text-emerald-700 ring-emerald-200' },
                },
                hpKartu: [],          // jawaban yang belum dikirim ke ustadz (per ujian & kelas)
                hpTugas: [],          // semua tugas koreksi
                hpUstadz: [],         // pilihan ustadz
                hpTerkirim: {},       // {id soal: jumlah siswa}
                hpSiap: false,        // data sudah pernah dimuat
                hpMemuat: false,
                hpGalat: '',
                hpSaringKelas: '',    // nama kelas (dipakai panel Jawaban Siswa & Tugas)
                hpTabJawaban: 'belum',  // belum | sudah (dikirim ke ustadz)
                hpTabTugas: 'proses',   // proses | selesai
                hpKirim: null,        // jendela Kirim ke siswa: { soal, siswa, dipilih, kelas, cari }
                hpPilih: null,        // jendela pilih ustadz: { ganti, isi, ustadz_id, cari }
                hpLihat: null,        // jendela Lihat jawaban: { isi, soal, siswa, buka }
                hpMenyimpan: false,
            }),
            computed: {
                // ===== Jendela Kirim ke siswa =====
                hpKirimKelas() {
                    const urut = this.utKelas.map((k) => k.id);
                    const per = {};
                    ((this.hpKirim && this.hpKirim.siswa) || []).forEach((s) => {
                        const id = s.kelas_id || 0;
                        (per[id] ||= { id, nama: s.kelas || this.hpTeks.tanpaKelas, jumlah: 0 }).jumlah++;
                    });
                    return Object.values(per).sort((a, b) => (a.id === 0) - (b.id === 0) || urut.indexOf(a.id) - urut.indexOf(b.id));
                },
                hpKirimCocok() {
                    const k = this.hpKirim;
                    if (!k || !k.siswa) return [];
                    return k.siswa.filter((s) => (k.kelas === '' || (s.kelas_id || 0) === k.kelas) && cocokCari(k.cari, s.siswa, s.arab, s.nomor));
                },
                hpKirimBisa() { return this.hpKirimCocok.filter((s) => this.hpBisaKirim(s)); },
                hpKirimSemua() { return this.hpKirimBisa.every((s) => this.hpKirim.dipilih.includes(s.siswa_id)); },
                // ===== Panel Jawaban Siswa & Tugas Mengoreksi Soal (ikut saringan Bulan, Ujian, dan kelas) =====
                hpKelasAda() {
                    const urut = this.utKelas.map((k) => k.nama);
                    return unik(this.hpKartu.concat(this.hpTugas).map((x) => x.kelas).filter(Boolean)).sort((a, b) => urut.indexOf(a) - urut.indexOf(b));
                },
                hpKartuTampil() { return this.hpKartu.filter((k) => this.hpCocok(k)); },
                hpTugasTampil() { return this.hpTugas.filter((t) => this.hpCocok(t)); },
                hpTugasProses() { return this.hpTugasTampil.filter((t) => !t.selesai); },
                hpTugasSelesai() { return this.hpTugasTampil.filter((t) => t.selesai); },
                hpJumlahBaru() { return this.hpKartuTampil.filter((k) => k.baru).length; },
                // ===== Jendela lain =====
                hpUstadzCocok() { return this.hpPilih ? this.hpUstadz.filter((u) => cocokCari(this.hpPilih.cari, u.nama, u.arab)) : []; },
                hpBelumMenjawab() { return this.hpLihat ? this.hpLihat.siswa.filter((s) => !this.hpSudahJawab(s)) : []; },
            },
            watch: {
                tab(t) { if (t === 'ujian') this.hpMuat(); },
                utPanel(p) { if (p === 'jawaban' || p === 'tugas') this.hpMuat(); },
            },
            mounted() { if (this.tab === 'ujian') this.hpMuat(); },
            methods: {
                // Tulisan dengan isian, mis. hpT('menjawab', { n: 10, total: 12 })
                hpT(kunci, isi) { return this.hpTeks[kunci].replace(/:([a-z]+)/g, (asli, k) => (k in isi ? isi[k] : asli)); },
                hpNama(x) { return [x.nama_ujian, x.kitab].filter(Boolean).join(' · ') || '-'; },
                hpAsal(x) { return [x.nama_ujian, x.fan].filter(Boolean).join(' · ') || '-'; },
                hpPersen(sudah, semua) { return { width: (semua ? Math.round(sudah / semua * 100) : 0) + '%' }; },
                hpCocok(x) { return this.usCocokSaring(x) && (!this.hpSaringKelas || x.kelas === this.hpSaringKelas); },
                hpSudahJawab: (s) => s.status === 'dikirim' || s.status === 'dikoreksi',

                async hpMuat() {
                    if (this.hpMemuat) return;
                    this.hpMemuat = true;
                    try { this.hpIsi(await kirim(RUTE.data, 'GET')); } catch (e) { this.hpGalat = e.message; } finally { this.hpMemuat = false; }
                },
                hpIsi(json) {
                    this.hpKartu = json.kartu;
                    this.hpTugas = json.tugas;
                    this.hpUstadz = json.ustadz;
                    this.hpTerkirim = json.terkirim;
                    this.hpSiap = true;
                    this.hpGalat = '';
                    if (this.hpSaringKelas && !this.hpKelasAda.includes(this.hpSaringKelas)) this.hpSaringKelas = '';
                },
                // Simpan ke server: pesan ditampilkan, isi panel diperbarui. Hasil: true = berhasil
                async hpSimpan(url, method, body) {
                    if (this.hpMenyimpan) return false;
                    this.hpMenyimpan = true;
                    try {
                        const json = await kirim(url, method, body);
                        this.hpIsi(json);
                        window.notifikasi?.sukses(json.message);
                        return true;
                    } catch (e) { gagal(e); return false; } finally { this.hpMenyimpan = false; }
                },

                // ===== Kirim ke siswa =====
                async hpBukaKirim(s) {
                    this.hpKirim = { soal: s, siswa: null, dipilih: [], kelas: '', cari: '' };
                    try {
                        const json = await kirim(alamat(RUTE.siswa, s.id), 'GET');
                        if (this.hpKirim && this.hpKirim.soal.id === s.id) this.hpKirim.siswa = json.siswa;
                    } catch (e) { this.hpKirim = null; gagal(e); }
                },
                hpBisaKirim: (s) => s.akun && (s.terkirim === null || s.terkirim === 'lama'),
                hpTandaSiswa(s) { return s.terkirim ? this.hpTanda[s.terkirim] : (s.akun ? null : this.hpTanda.akun); },
                hpCentang(s) {
                    const d = this.hpKirim.dipilih;
                    this.hpKirim.dipilih = d.includes(s.siswa_id) ? d.filter((id) => id !== s.siswa_id) : d.concat(s.siswa_id);
                },
                // Semua yang tampil (kelas + pencarian) dan masih bisa dikirimi
                hpCentangSemua() {
                    const ids = this.hpKirimBisa.map((s) => s.siswa_id);
                    this.hpKirim.dipilih = this.hpKirimSemua
                        ? this.hpKirim.dipilih.filter((id) => !ids.includes(id))
                        : unik(this.hpKirim.dipilih.concat(ids));
                },
                async hpKirimSoal() {
                    if (await this.hpSimpan(alamat(RUTE.kirim, this.hpKirim.soal.id), 'POST', { siswa_ids: this.hpKirim.dipilih })) this.hpKirim = null;
                },

                // ===== Kirim jawaban ke ustadz / ganti ustadz =====
                hpBukaPilih(isi, ganti) { this.hpPilih = { ganti, isi, ustadz_id: null, cari: '' }; },
                hpTugasBerjalan(id) { return this.hpTugas.filter((t) => t.ustadz_id === id && !t.selesai).length; },
                async hpSimpanUstadz() {
                    const p = this.hpPilih;
                    const berhasil = p.ganti
                        ? await this.hpSimpan(alamat(RUTE.ganti, p.isi.id), 'PUT', { ustadz_id: p.ustadz_id })
                        : await this.hpSimpan(RUTE.tugas, 'POST', { ujian_hp_id: p.isi.ujian_hp_id, kelas_id: p.isi.kelas_id, ustadz_id: p.ustadz_id });
                    if (berhasil) this.hpPilih = null;
                },

                // ===== Lihat jawaban + tarik soal =====
                async hpBukaLihat(isi, tugas) {
                    this.hpLihat = { isi, tugas, soal: null, siswa: [], buka: null };
                    try {
                        const json = await kirim(alamat(RUTE.jawaban, isi.ujian_hp_id) + (tugas ? '?tugas=' + isi.id : '?kelas=' + (isi.kelas_id || '')), 'GET');
                        if (this.hpLihat && this.hpLihat.isi === isi) Object.assign(this.hpLihat, json);
                    } catch (e) { this.hpLihat = null; gagal(e); }
                },
                async hpTarik(siswa) {
                    if (!siswa.length || !confirm(this.hpT('yakinTarik', { nama: siswa.length === 1 ? siswa[0].siswa : this.hpT('siswaBanyak', { n: siswa.length }) }))) return;
                    const ids = siswa.map((s) => s.id);
                    if (!await this.hpSimpan(RUTE.tarik, 'POST', { peserta_ids: ids })) return;
                    this.hpLihat.siswa = this.hpLihat.siswa.filter((s) => !ids.includes(s.id));
                    if (!this.hpLihat.siswa.length) this.hpLihat = null;
                },
            },
        };
    })();
</script>
@endpush
