{{--
    Jendela "Foto lembar jawaban" + mixin Vue window.FOTO_LEMBAR, dipakai di dua halaman Koreksi dengan Scan:
    daftar santri (asatid/penilaian/koreksi-scan) dan halaman koreksi (asatid/penilaian/koreksi, mode scan).
    Cara pakai: @include di dalam elemen Vue halamannya, tambahkan mixins: [window.FOTO_LEMBAR], lalu panggil
        bukaFoto(siswaId, nama, { soal_id, kelas_id, tanggal }, scan)      scan = keadaan lembar (KoreksiScanController::keadaan) atau null
    Halamannya wajib punya fotoBerubah(siswaId, scan): dipanggil tiap foto ditambah / dihapus (scan null = lembarnya kembali "belum difoto").
    Data diHalamanKoreksi: true di halaman koreksi, jadi tombol "Koreksi sekarang" tidak tampil di sana.
    Foto diperkecil dulu di HP (window.perkecilFoto, sisi terpanjang 1920 px), lalu dikirim satu per satu.
--}}
<div v-if="lembarFoto" class="fixed inset-0 z-70 flex items-start justify-center overflow-y-auto bg-gray-900/40 p-4" @mousedown.self="tutupFoto">
    <div class="my-auto w-full max-w-lg max-h-[calc(100dvh-2rem)] flex flex-col rounded-3xl bg-white shadow-xl" role="dialog" aria-modal="true">
        <div class="relative min-h-0 flex-1 overflow-y-auto p-5 sm:p-6">
            <h3 class="text-lg font-extrabold text-slate-800">{{ __('Foto lembar jawaban') }}</h3>
            <p class="text-sm font-semibold text-slate-600" v-text="lembarFoto.nama"></p>

            <div v-if="sisaFoto > 0" class="mt-4 grid grid-cols-2 gap-3">
                {{-- capture = HP langsung membuka kamera belakang. Di laptop membuka pilihan file. --}}
                <label class="flex cursor-pointer flex-col items-center gap-2 rounded-2xl bg-emerald-600 px-3 py-5 text-center text-sm font-extrabold text-white hover:bg-emerald-700 focus-within:ring-4 focus-within:ring-emerald-200" :class="mengirimFoto ? 'pointer-events-none opacity-50' : ''">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/></svg>
                    {{ __('Buka kamera') }}
                    <input type="file" accept="image/*" capture="environment" class="sr-only" @change="pilihFoto">
                </label>
                <label class="flex cursor-pointer flex-col items-center gap-2 rounded-2xl bg-white px-3 py-5 text-center text-sm font-extrabold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50 focus-within:ring-2 focus-within:ring-emerald-500" :class="mengirimFoto ? 'pointer-events-none opacity-50' : ''">
                    <svg class="w-8 h-8 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 19.5h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25z"/></svg>
                    {{ __('Pilih dari galeri') }}
                    <input type="file" accept="image/*" multiple class="sr-only" @change="pilihFoto">
                </label>
            </div>
            <p class="mt-3 text-xs leading-relaxed text-slate-500">{{ __('Taruh lembar di tempat yang terang, foto dari atas, dan pastikan semua tulisan masuk. Kalau lembarnya lebih dari satu, foto satu per satu (paling banyak :n).', ['n' => \App\Models\KoreksiScan::MAKS_FOTO]) }}</p>

            <p v-if="galatFoto" class="mt-3 p-3 rounded-2xl bg-rose-50 ring-1 ring-rose-100 text-sm text-rose-700" v-text="galatFoto"></p>
            <p v-if="mengirimFoto" class="mt-3 text-sm font-semibold text-emerald-700">{{ __('Mengirim foto…') }}</p>

            <div v-if="fotoLembar.length" class="mt-4 grid grid-cols-3 gap-3">
                <div v-for="f in fotoLembar" :key="f.nama" class="relative">
                    <img :src="f.url" :data-perbesar="lembarFoto.nama" alt="" class="aspect-[3/4] w-full rounded-2xl bg-slate-100 object-cover ring-1 ring-slate-200">
                    <button type="button" @click="hapusFoto(f)" :disabled="mengirimFoto > 0" title="{{ __('Hapus foto') }}" aria-label="{{ __('Hapus foto') }}"
                        class="absolute -right-2 -top-2 flex h-8 w-8 items-center justify-center rounded-full bg-white text-rose-600 shadow ring-1 ring-rose-200 hover:bg-rose-50 disabled:opacity-50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
        </div>
        <div class="grid gap-3 border-t border-slate-100 p-4" :class="diHalamanKoreksi ? '' : 'grid-cols-2'">
            <button type="button" @click="tutupFoto" :disabled="mengirimFoto > 0" class="rounded-2xl bg-white ring-1 ring-slate-200 px-4 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50 disabled:opacity-50">{{ __('Tutup') }}</button>
            <button v-if="!diHalamanKoreksi" type="button" @click="lanjutKoreksi" :disabled="mengirimFoto > 0 || !fotoLembar.length" class="rounded-2xl bg-emerald-600 px-4 py-3 text-sm font-extrabold text-white hover:bg-emerald-700 disabled:opacity-50">{{ __('Koreksi sekarang') }}</button>
        </div>
    </div>
</div>

@push('scripts')
@include('berita.partials.skrip-tulis') {{-- window.perkecilFoto. Harus di dalam push: <script> tidak boleh ada di dalam elemen Vue. --}}
<script>
(() => {
    const FOTO = @js(route('asatid.penilaian.ujian.scan.foto'));
    const MAKS = @js(\App\Models\KoreksiScan::MAKS_FOTO);
    const GAGAL = @js(__('Foto gagal dikirim. Periksa koneksi, lalu coba lagi.'));

    async function kirim(url, metode, isi) {
        const res = await fetch(url, { method: metode, body: isi, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) } });
        const json = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error((json.errors && Object.values(json.errors)[0][0]) || (res.status < 500 && json.message) || GAGAL);
        return json.scan;
    }

    window.FOTO_LEMBAR = {
        data: () => ({
            lembarFoto: null,   // lembar yang jendelanya terbuka: { siswaId, nama, isi: { soal_id, kelas_id, tanggal }, scan }
            mengirimFoto: 0,    // berapa foto yang belum selesai dikirim
            galatFoto: '',
            diHalamanKoreksi: false,
        }),
        computed: {
            fotoLembar() { return (this.lembarFoto && this.lembarFoto.scan && this.lembarFoto.scan.foto) || []; },
            sisaFoto() { return MAKS - this.fotoLembar.length; },
        },
        methods: {
            bukaFoto(siswaId, nama, isi, scan) {
                this.galatFoto = '';
                this.lembarFoto = { siswaId, nama, isi, scan };
            },
            tutupFoto() { if (!this.mengirimFoto) this.lembarFoto = null; },
            lanjutKoreksi() { location.href = this.lembarFoto.scan.url; },
            async pilihFoto(e) {
                const file = [...e.target.files].slice(0, this.sisaFoto);
                e.target.value = ''; // supaya foto yang sama bisa dipilih lagi
                const l = this.lembarFoto;
                this.galatFoto = '';
                this.mengirimFoto = file.length;
                try {
                    for (const f of file) {
                        const data = new FormData();
                        Object.entries({ ...l.isi, siswa_id: l.siswaId }).forEach(([k, v]) => data.append(k, v));
                        data.append('foto', await window.perkecilFoto(f));
                        l.scan = { ...l.scan, ...await kirim(FOTO, 'POST', data) };
                        this.mengirimFoto--;
                        this.fotoBerubah(l.siswaId, l.scan);
                    }
                } catch (err) {
                    this.galatFoto = err.message || GAGAL;
                } finally { this.mengirimFoto = 0; }
            },
            async hapusFoto(f) {
                if (!confirm(@js(__('Hapus foto ini?')))) return;
                const l = this.lembarFoto;
                this.galatFoto = '';
                this.mengirimFoto = 1;
                try {
                    const scan = await kirim(f.url, 'DELETE');
                    l.scan = scan && { ...l.scan, ...scan };
                    this.fotoBerubah(l.siswaId, l.scan);
                } catch (err) {
                    this.galatFoto = err.message || GAGAL;
                } finally { this.mengirimFoto = 0; }
            },
        },
    };
})();
</script>
@endpush
