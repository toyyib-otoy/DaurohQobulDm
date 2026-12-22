{{--
    Akun Siswa > Soal Ujian > halaman mengerjakan (Siswa\SoalUjianController@kerjakan).
    Sengaja berdiri sendiri, tanpa menu, lonceng, dan tombol muat ulang dari layouts/siswa, supaya siswa tidak keluar tanpa sengaja.
    Urutan layar (Vue #halaman-ujian, data "tahap"):
      aturan -> mengerjakan -> terkirim
                            -> hangus (keluar halaman: jawaban hilang, mulai dari awal, tercatat di Aktivitas Pengguna admin)
    Yang dihitung keluar: pindah aplikasi / tab, layar mati, telepon masuk, tombol kembali, muat ulang, tutup browser.
    Soal baru diambil setelah siswa menekan "Mulai", tanpa kunci jawaban. Skripnya ditulis sederhana supaya jalan di HP lama.
    Soal boleh dikosongkan: nomor yang kosong ditunjukkan dulu sebelum dikirim, dan nilainya 0.
    Screenshot: website tidak bisa memblokirnya di HP. Jadi soal ditutup begitu ada tanda screenshot (tutupSoal), dan tandanya
    dilaporkan ke Aktivitas Pengguna. Ujiannya tidak diulang karena tanda itu belum tentu pasti.
    Data: $peserta (App\Models\UjianHpPeserta), $ujian (App\Models\UjianHp).
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" translate="no" class="notranslate">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0b332c">
    <meta name="google" content="notranslate">
    <title>{{ __('Ujian') }} · {{ $ujian->judul() }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
        /* Menarik layar ke bawah tidak memuat ulang halaman */
        html, body { overscroll-behavior: none; }
        .teks-soal { -webkit-user-select: none; user-select: none; -webkit-touch-callout: none; }
        /* Halaman ujian tidak bisa dicetak */
        @media print { body { display: none !important; } }
    </style>
    @include('partials.font-arab')
</head>

@php
$kartu = 'bg-white rounded-3xl ring-1 ring-[#0b332c]/[0.06] shadow-[0_1px_2px_rgba(16,24,40,0.04),0_12px_32px_-16px_rgba(11,51,44,0.18)]';
$jumlahSoal = count($ujian->butir);
$aturan = [
    __('Soal boleh tidak dijawab, tetapi soal yang kosong bernilai 0. Kalau sudah selesai, tekan "Kirim jawaban". Jawaban hanya bisa dikirim sekali.'),
    __('Jangan keluar dari halaman ujian. Pindah ke aplikasi atau tab lain, tombol kembali, muat ulang, layar mati, dan mengangkat telepon juga dihitung keluar.'),
    __('Kalau keluar, semua jawaban hilang, ujian diulang dari awal, dan admin menerima laporannya.'),
    __('Dilarang screenshot atau memotret soal. Tanda screenshot dilaporkan ke admin.'),
    __('Siapkan dulu baterai, internet, dan papan ketik Arab sebelum menekan Mulai.'),
];
@endphp

<body class="min-h-screen bg-[#eef4f1] text-slate-800 antialiased">
    @include('partials.pita-masuk-sebagai')

    <div id="halaman-ujian" v-cloak>
        {{-- ================= Bagian atas: nama ujian + peringatan ================= --}}
        <header class="sticky top-0 z-30 bg-[#0b332c] text-white shadow-lg shadow-[#0b332c]/20">
            <div class="mx-auto max-w-3xl px-4 py-3 flex items-center gap-3">
                <div class="flex-1 min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-amber-200/80 truncate">{{ collect([$ujian->nama_ujian, $ujian->fan])->filter()->implode(' · ') ?: __('Ujian') }}</p>
                    <h1 class="font-extrabold leading-snug truncate">{{ $ujian->kitab ?: __('Ujian') }}</h1>
                </div>
                <span class="shrink-0 rounded-full bg-white/10 ring-1 ring-white/15 px-3 py-1.5 text-xs font-bold">{{ __(':n poin', ['n' => $ujian->total]) }}</span>
            </div>
            <template v-if="tahap === 'mengerjakan'">
                <p class="bg-rose-600 px-4 py-2 text-center text-xs font-bold">{{ __('Keluar = ulang dari awal. Dilarang screenshot.') }}</p>
                <div class="h-1.5 bg-white/15"><div class="h-full bg-amber-400 transition-all" :style="{ width: (soal.length ? terjawab / soal.length * 100 : 0) + '%' }"></div></div>
            </template>
        </header>

        <main class="mx-auto max-w-3xl px-4 pt-5" :class="tahap === 'mengerjakan' ? 'pb-32' : 'pb-12'">
            {{-- ================= 1. Aturan sebelum mulai ================= --}}
            <section v-if="tahap === 'aturan'" class="space-y-4">
                <div v-if="keluar" class="rounded-2xl bg-rose-50 ring-1 ring-rose-200 p-4 text-sm text-rose-800" v-text="teks.pernahKeluar.replace(':n', keluar)"></div>
                <div class="{{ $kartu }} p-5 sm:p-6">
                    <p class="text-sm text-slate-500">{{ __(':n soal', ['n' => $jumlahSoal]) }} · {{ __(':n poin', ['n' => $ujian->total]) }} · {{ __('tanpa batas waktu') }}</p>
                    <h2 class="mt-1 text-lg font-extrabold text-slate-800">{{ __('Baca dulu sebelum mulai') }}</h2>
                    <ol class="mt-4 space-y-3">
                        @foreach ($aturan as $i => $a)
                        <li class="flex items-start gap-3 text-[15px] leading-relaxed text-slate-700">
                            <span class="mt-0.5 w-6 h-6 shrink-0 rounded-full bg-[#0b332c] text-white text-xs font-bold flex items-center justify-center">{{ $i + 1 }}</span>
                            <span>{{ $a }}</span>
                        </li>
                        @endforeach
                    </ol>
                    <label class="mt-5 block"><span class="text-xs font-semibold text-slate-500">{{ __('Coba papan ketik Arab Anda di sini (tidak dinilai)') }}</span>
                        <input type="text" dir="auto" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="بسم الله" class="mt-1 w-full rounded-2xl bg-[#f8fbfa] ring-1 ring-slate-200/80 border-0 px-4 py-3 text-lg text-slate-800 focus:ring-2 focus:ring-amber-500 outline-none rtl:placeholder-shown:text-right"></label>
                </div>
                <p v-if="galat" class="p-3.5 rounded-2xl bg-rose-50 ring-1 ring-rose-100 text-sm text-rose-700" v-text="galat"></p>
                <button type="button" @click="mulai" :disabled="memuat" class="w-full rounded-2xl bg-orange-600 px-5 py-4 text-base font-extrabold text-white shadow-lg shadow-orange-600/25 hover:bg-orange-700 disabled:opacity-60">
                    <template v-if="memuat">{{ __('Menyiapkan soal...') }}</template><template v-else>{{ __('Mulai mengerjakan') }}</template>
                </button>
                <a href="{{ route('siswa.soal-ujian') }}" class="block py-2 text-center text-sm font-semibold text-slate-500 hover:text-slate-700">{{ __('Nanti saja') }}</a>
            </section>

            {{-- ================= 2. Mengerjakan ================= --}}
            <section v-if="tahap === 'mengerjakan'" class="space-y-4">
                <p v-if="terputus" class="rounded-2xl bg-amber-50 ring-1 ring-amber-200 px-4 py-3 text-sm text-amber-900">{{ __('Internet terputus. Teruskan saja mengerjakan, jawaban Anda masih ada di layar ini. Kirim setelah internet tersambung lagi.') }}</p>
                <div v-for="(s, i) in soal" :key="i" class="{{ $kartu }} p-5">
                    <div class="flex items-center gap-2">
                        <span class="rounded-xl bg-[#0b332c] px-3 py-1.5 text-xs font-extrabold text-white" v-text="teks.soalKe.replace(':n', i + 1)"></span>
                        <span class="rounded-xl bg-amber-100 px-3 py-1.5 text-xs font-extrabold text-amber-800" v-text="teks.poin.replace(':n', s.nilai)"></span>
                        <svg v-if="jawaban[i].trim()" class="ml-auto w-6 h-6 text-emerald-500" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    </div>
                    <p class="teks-soal mt-3 text-lg font-semibold leading-relaxed text-slate-800 whitespace-pre-line break-words" dir="auto" @contextmenu.prevent v-text="s.pertanyaan"></p>
                    <textarea v-model="jawaban[i]" :id="'jawaban-' + i" :aria-label="teks.jawabanKe.replace(':n', i + 1)" rows="4" maxlength="10000" dir="auto"
                        autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-gramm="false" placeholder="{{ __('Tulis jawaban di sini') }}"
                        @input="tinggikan" @paste.prevent="larangTempel" @drop.prevent="larangTempel" @copy.prevent @cut.prevent
                        class="mt-3 block w-full resize-none rounded-2xl bg-[#f8fbfa] ring-1 ring-slate-200/80 border-0 px-4 py-3 text-lg leading-relaxed text-slate-800 focus:ring-2 focus:ring-amber-500 outline-none rtl:placeholder-shown:text-right"></textarea>
                </div>

                {{-- Tombol kirim (menempel di bawah layar) --}}
                <div class="fixed inset-x-0 bottom-0 z-30 bg-white/95 backdrop-blur border-t border-slate-200 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                    <div class="mx-auto max-w-3xl flex items-center gap-3">
                        <p class="flex-1 min-w-0 text-sm font-bold" :class="terjawab === soal.length ? 'text-emerald-700' : 'text-slate-600'" v-text="teks.terjawab.replace(':n', terjawab).replace(':total', soal.length)"></p>
                        <button type="button" @click="periksa" :disabled="mengirim" class="shrink-0 rounded-2xl bg-[#0b332c] px-6 py-3 text-sm font-extrabold text-white hover:bg-[#135347] disabled:opacity-60">
                            <template v-if="mengirim">{{ __('Mengirim...') }}</template><template v-else>{{ __('Kirim jawaban') }}</template>
                        </button>
                    </div>
                </div>
            </section>

            {{-- ================= 3. Keluar sebelum selesai ================= --}}
            <section v-if="tahap === 'hangus'" class="{{ $kartu }} p-6 sm:p-8 text-center">
                <span class="mx-auto w-16 h-16 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                </span>
                <h2 class="mt-4 text-xl font-extrabold text-slate-800" v-text="hangus.judul"></h2>
                <p class="mt-2 text-[15px] leading-relaxed text-slate-600" v-text="hangus.pesan"></p>
                <button v-if="hangus.ulang" type="button" @click="ulangi" class="mt-6 w-full rounded-2xl bg-orange-600 px-5 py-3.5 text-base font-extrabold text-white hover:bg-orange-700">{{ __('Mulai dari awal') }}</button>
                <a href="{{ route('siswa.soal-ujian') }}" class="mt-3 block py-2 text-sm font-semibold text-slate-500 hover:text-slate-700">{{ __('Kembali ke daftar soal') }}</a>
            </section>

            {{-- ================= 4. Terkirim ================= --}}
            <section v-if="tahap === 'terkirim'" class="{{ $kartu }} p-6 sm:p-8 text-center">
                <span class="mx-auto w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </span>
                <h2 class="mt-4 text-xl font-extrabold text-slate-800">{{ __('Jawaban sudah dikirim') }}</h2>
                <p class="mt-2 text-[15px] leading-relaxed text-slate-600">{{ __('Jawaban Anda sudah diterima dan akan dikoreksi ustadz. Halaman ini sudah boleh ditinggalkan.') }}</p>
                <a href="{{ route('siswa.soal-ujian') }}" class="mt-6 block w-full rounded-2xl bg-[#0b332c] px-5 py-3.5 text-base font-extrabold text-white hover:bg-[#135347]">{{ __('Kembali ke daftar soal') }}</a>
            </section>
        </main>

        {{-- ================= Pertanyaan yakin (di dalam halaman, bukan jendela browser) ================= --}}
        <div v-if="tanya" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-gray-900/50 p-4" @click.self="tanya = null">
            <div class="w-full max-w-md rounded-3xl bg-white p-6 text-center shadow-xl" role="dialog" aria-modal="true">
                <template v-if="tanya === 'kirim'">
                    <h2 class="text-lg font-extrabold text-slate-800">{{ __('Kirim semua jawaban?') }}</h2>
                    <p v-if="kosong.length" class="mt-3 rounded-2xl bg-amber-50 ring-1 ring-amber-200 px-4 py-3 text-sm font-semibold leading-relaxed text-amber-900" v-text="terjawab ? teks.kosong.replace(':nomor', nomorKosong) : teks.kosongSemua"></p>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ __('Setelah dikirim, jawaban tidak bisa diubah lagi.') }}</p>
                    <div class="mt-5 grid grid-cols-2 gap-3">
                        <button type="button" @click="periksaLagi" class="rounded-2xl bg-white ring-1 ring-slate-200 px-4 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">{{ __('Periksa lagi') }}</button>
                        <button type="button" @click="kirim" class="rounded-2xl bg-[#0b332c] px-4 py-3 text-sm font-extrabold text-white hover:bg-[#135347]">{{ __('Ya, kirim') }}</button>
                    </div>
                </template>
                <template v-else>
                    <h2 class="text-lg font-extrabold text-rose-700">{{ __('Keluar dari ujian?') }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ __('Semua jawaban hilang, ujian diulang dari awal, dan admin menerima laporannya.') }}</p>
                    <div class="mt-5 grid grid-cols-2 gap-3">
                        <button type="button" @click="tinggalkan" class="rounded-2xl bg-white ring-1 ring-rose-200 px-4 py-3 text-sm font-bold text-rose-600 hover:bg-rose-50">{{ __('Keluar ujian') }}</button>
                        <button type="button" @click="tanya = null" class="rounded-2xl bg-[#0b332c] px-4 py-3 text-sm font-extrabold text-white hover:bg-[#135347]">{{ __('Teruskan ujian') }}</button>
                    </div>
                </template>
            </div>
        </div>

        {{-- ================= Penutup soal: muncul begitu ada tanda screenshot ================= --}}
        <div v-if="tirai && tahap === 'mengerjakan'" class="fixed inset-0 z-[60] flex items-center justify-center bg-[#0b332c] p-6 text-center text-white" role="alertdialog" aria-modal="true">
            <div class="w-full max-w-md">
                <svg class="mx-auto w-14 h-14 text-amber-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                <h2 class="mt-4 text-xl font-extrabold">{{ __('Soal ditutup') }}</h2>
                <p class="mt-2 text-[15px] leading-relaxed text-white/90">{{ __('Screenshot dilarang saat ujian. Soal ditutup karena ada tanda screenshot, atau karena layar ini tertutup jendela lain, misalnya panel notifikasi. Admin menerima laporannya.') }}</p>
                <p class="mt-3 text-sm font-bold text-amber-200">{{ __('Jawaban Anda masih ada.') }}</p>
                <button type="button" @click="tirai = false" class="mt-6 w-full rounded-2xl bg-orange-600 px-5 py-4 text-base font-extrabold text-white hover:bg-orange-700">{{ __('Teruskan ujian') }}</button>
            </div>
        </div>
    </div>

    {{-- Tampil hanya kalau halaman di atas tidak jalan (browser terlalu lama / internet putus saat memuat) --}}
    <div id="ujian-tidak-jalan" style="display: none" class="mx-auto max-w-md p-6 text-center">
        <p class="rounded-2xl bg-amber-50 ring-1 ring-amber-200 p-5 text-sm leading-relaxed text-amber-900">{{ __('Halaman ujian belum bisa dibuka di HP ini. Periksa internet, perbarui aplikasi Chrome, lalu buka lagi. Kalau tetap tidak bisa, hubungi admin.') }}</p>
        <a href="{{ route('siswa.soal-ujian') }}" class="mt-4 inline-block text-sm font-bold text-[#0b332c]">{{ __('Kembali ke daftar soal') }}</a>
    </div>

    @include('partials.vue-metode')
    @include('partials.notifikasi', ['bawah' => 'bottom-24'])

    <script>
        setTimeout(function () { if (!window.ujianSiap) document.getElementById('ujian-tidak-jalan').style.display = 'block'; }, 10000);

        document.addEventListener('DOMContentLoaded', function () {
            const RUTE = {
                mulai: @json(route('siswa.soal-ujian.mulai', $peserta->id)),
                cek: @json(route('siswa.soal-ujian.cek', $peserta->id)),
                keluar: @json(route('siswa.soal-ujian.keluar', $peserta->id)),
                kirim: @json(route('siswa.soal-ujian.kirim', $peserta->id)),
                screenshot: @json(route('siswa.soal-ujian.screenshot', $peserta->id)),
            };
            const CSRF = @json(csrf_token());
            const TEKS = {
                soalKe: @js(__('Soal :n')),
                poin: @js(__(':n poin')),
                jawabanKe: @js(__('Jawaban soal :n')),
                terjawab: @js(__(':n dari :total terjawab')),
                pernahKeluar: @js(__('Anda sudah :n kali keluar dari ujian ini. Jawaban sebelumnya tidak tersimpan, jadi mulai lagi dari awal.')),
                kosong: @js(__('Belum dijawab: soal nomor :nomor. Soal yang kosong bernilai 0.')),
                kosongSemua: @js(__('Belum ada soal yang dijawab. Kalau dikirim sekarang, nilainya 0.')),
                tempel: @js(__('Tempel (paste) tidak bisa dipakai saat ujian. Ketik jawabannya sendiri.')),
                keluarJudul: @js(__('Anda keluar dari halaman ujian')),
                keluarPesan: @js(__('Jawaban tadi hilang dan ujian harus diulang dari awal. Kejadian ini sudah dilaporkan ke admin.')),
                berhentiJudul: @js(__('Ujian ini dihentikan')),
                tempatLain: @js(__('Ujian ini dibuka di tab atau HP lain. Jawaban di layar ini tidak berlaku lagi.')),
                sesiHabis: @js(__('Anda sudah keluar dari akun. Masuk lagi, lalu mulai ujian dari awal.')),
                jaringan: @js(__('Internet tidak tersambung. Periksa internet Anda, lalu coba lagi.')),
                gagalKirim: @js(__('Jawaban belum terkirim, tetapi masih ada di layar ini. Periksa internet, lalu tekan "Kirim jawaban" lagi.')),
                gagalMulai: @js(__('Soal gagal dibuka. Coba lagi.')),
            };

            let kunci = '';          // tanda percobaan ini, dibuat baru setiap mulai dari awal
            let berjalan = false;    // true = keluar halaman dihitung
            let menunggu = false;    // jawaban sedang dikirim: hasilnya ditunggu dulu sebelum dihitung keluar
            let ditinggal = false;   // halaman ditinggalkan saat menunggu balasan server
            let adaRiwayat = false;  // penahan tombol kembali sudah dipasang
            let layar = null;        // penahan layar supaya tidak mati sendiri
            let tandaAntre = [];     // tanda screenshot yang belum sampai ke server
            let melapor = false;     // antrean di atas sedang dikirim
            let jedaTanda = 0;       // laporan "tertutup" yang ditunda sebentar
            let fokusKotak = 0;      // kapan terakhir kotak jawaban disentuh

            const loginHabis = (e) => e.status === 401 || e.status === 419;
            const buatKunci = () => Array.from(crypto.getRandomValues(new Uint8Array(20)), (b) => ('0' + b.toString(16)).slice(-2)).join('');

            async function minta(url, metode, isi) {
                const batas = window.AbortController ? new AbortController() : null;
                const jam = batas ? setTimeout(() => batas.abort(), 45000) : 0;
                let res;
                try {
                    res = await fetch(url, {
                        method: metode,
                        cache: 'no-store',
                        credentials: 'same-origin',
                        signal: batas ? batas.signal : undefined,
                        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                        body: isi ? JSON.stringify(isi) : undefined,
                    });
                } catch (e) {
                    const g = new Error(TEKS.jaringan);
                    g.status = 0;
                    throw g;
                } finally { clearTimeout(jam); }
                const json = await res.json().catch(() => ({}));
                if (res.ok) return json;
                const g = new Error((json.errors && Object.values(json.errors)[0][0]) || (res.status < 500 && json.message) || '');
                g.status = res.status;
                throw g;
            }

            // Laporan keluar: sendBeacon tetap terkirim walau halaman ditutup
            function laporkan() {
                const isi = new FormData();
                isi.append('_token', CSRF);
                isi.append('kunci', kunci);
                if (navigator.sendBeacon && navigator.sendBeacon(RUTE.keluar, isi)) return;
                fetch(RUTE.keluar, { method: 'POST', body: isi, credentials: 'same-origin', keepalive: true }).catch(() => {});
            }

            // Laporan tanda screenshot. Kalau internet putus, disimpan dulu lalu dikirim saat tersambung lagi.
            async function laporkanTanda(tanda) {
                if (tanda) tandaAntre.push({ kunci: kunci, tanda: tanda });
                if (melapor) return;
                melapor = true;
                try {
                    while (tandaAntre.length) {
                        await minta(RUTE.screenshot, 'POST', tandaAntre[0]);
                        tandaAntre.shift();
                    }
                } catch (e) {
                    if (e.status) tandaAntre.shift();   // ditolak server, jadi tidak diulang
                } finally { melapor = false; }
            }

            const ujian = window.Vue.createApp({
                data: () => ({
                    tahap: 'aturan',     // aturan | mengerjakan | hangus | terkirim
                    teks: TEKS,
                    keluar: @json($peserta->keluar + ($peserta->status === \App\Models\UjianHpPeserta::MENGERJAKAN ? 1 : 0)),
                    soal: [],            // [{ pertanyaan, nilai }]
                    jawaban: [],
                    percobaan: 0,
                    memuat: false,
                    mengirim: false,
                    galat: '',
                    tanya: null,         // null | 'kirim' | 'keluar'
                    tirai: false,        // true = soal ditutup karena ada tanda screenshot
                    hangus: { judul: '', pesan: '', ulang: true },
                    terputus: navigator.onLine === false,
                }),
                computed: {
                    terjawab() { return this.jawaban.filter((j) => j.trim()).length; },
                    kosong() { return this.jawaban.map((j, i) => (j.trim() ? 0 : i + 1)).filter(Boolean); },   // nomor soal yang belum dijawab
                    nomorKosong() { return this.kosong.slice(0, 20).join(', ') + (this.kosong.length > 20 ? ', …' : ''); },
                },
                mounted() {
                    window.ujianSiap = true;
                    document.getElementById('ujian-tidak-jalan').style.display = 'none'; // internet lambat: pesannya sempat muncul
                    // Pindah aplikasi / tab, layar mati, telepon masuk
                    document.addEventListener('visibilitychange', () => {
                        if (document.visibilityState === 'hidden') this.tinggalkan();
                        else if (this.tahap === 'hangus' && this.hangus.ulang && kunci) minta(RUTE.keluar, 'POST', { kunci }).catch(() => {}); // pastikan laporannya sampai
                    });
                    // Tutup browser / pindah alamat
                    window.addEventListener('pagehide', () => this.tinggalkan());
                    // Muat ulang / tutup: browser bertanya dulu
                    window.addEventListener('beforeunload', (e) => {
                        if (!berjalan) return;
                        e.preventDefault();
                        e.returnValue = '';
                    });
                    // Tombol kembali: tetap di halaman ini lalu ditanya
                    window.addEventListener('popstate', () => {
                        if (!berjalan) { adaRiwayat = false; return; }
                        history.pushState({ ujian: 1 }, '');
                        if (!menunggu) this.tanya = 'keluar';
                    });
                    window.addEventListener('offline', () => { this.terputus = true; });
                    window.addEventListener('online', () => { this.terputus = false; laporkanTanda(); });

                    // Tanda-tanda screenshot. Tombol daya + volume di HP tidak pernah sampai ke website, yang terlihat hanya akibatnya:
                    // di banyak HP Android halaman kehilangan fokus saat pratinjau screenshot muncul (sama seperti saat panel notifikasi ditarik).
                    document.addEventListener('focusin', () => { fokusKotak = Date.now(); });
                    window.addEventListener('blur', () => {
                        // Baru saja menyentuh kotak jawaban = papan ketik sedang muncul, bukan tanda screenshot
                        if (document.visibilityState !== 'hidden' && Date.now() - fokusKotak > 800) this.tutupSoal('tertutup');
                    });
                    document.addEventListener('touchstart', (e) => { if (e.touches.length > 2) this.tutupSoal('tiga_jari'); }, { passive: true });
                    ['keydown', 'keyup'].forEach((n) => window.addEventListener(n, (e) => {
                        if (e.key === 'PrintScreen' || (e.metaKey && e.shiftKey)) this.tutupSoal('tombol');   // Windows/Cmd + Shift + S/3/4/5
                    }));
                    window.addEventListener('beforeprint', () => this.tutupSoal('cetak'));
                    setInterval(() => this.cek(), 120000);
                },
                methods: {
                    async mulai() {
                        if (this.memuat) return;
                        this.memuat = true;
                        this.galat = '';
                        ditinggal = false;
                        berjalan = true;
                        if (!kunci) kunci = buatKunci();
                        if (!adaRiwayat) { history.pushState({ ujian: 1 }, ''); adaRiwayat = true; }
                        try {
                            const json = await minta(RUTE.mulai, 'POST', { kunci });
                            if (ditinggal) { laporkan(); return; }   // keluar sebelum soalnya sampai
                            this.soal = json.soal;
                            this.jawaban = json.soal.map(() => '');
                            this.percobaan = json.percobaan;
                            this.tirai = false;
                            this.tahap = 'mengerjakan';
                            window.scrollTo(0, 0);
                            this.tahanLayar();
                        } catch (e) {
                            if (ditinggal) return;
                            berjalan = false;
                            if (e.status >= 400 && e.status < 500) kunci = '';   // ditolak server: percobaan berikutnya memakai tanda baru
                            if (loginHabis(e)) this.berhenti(TEKS.sesiHabis, false);
                            else this.galat = e.message || TEKS.gagalMulai;
                        } finally { this.memuat = false; }
                    },
                    // Keluar dari halaman sebelum jawabannya terkirim
                    tinggalkan() {
                        clearTimeout(jedaTanda);   // fokus hilang karena pindah aplikasi: cukup dilaporkan sebagai "keluar"
                        this.tanya = null;
                        if (!berjalan) return;
                        ditinggal = true;
                        if (menunggu) return;   // jawaban sedang dikirim: diputuskan setelah ada hasilnya
                        laporkan();
                        this.keluar++;
                        this.akhiri(TEKS.keluarJudul, TEKS.keluarPesan, true);
                    },
                    // Ada tanda screenshot: soal langsung ditutup dan admin diberi tahu. Satu kali tutup = satu laporan.
                    tutupSoal(tanda) {
                        if (this.tahap !== 'mengerjakan' || this.tirai) return;
                        this.tirai = true;
                        if (document.activeElement) document.activeElement.blur();   // papan ketik ikut tertutup
                        jedaTanda = setTimeout(() => laporkanTanda(tanda), tanda === 'tertutup' ? 3000 : 0);
                    },
                    // Dihentikan bukan karena keluar halaman (soal ditarik, dibuka di HP lain, login habis)
                    berhenti(pesan, ulang) { this.akhiri(TEKS.berhentiJudul, pesan, ulang); },
                    akhiri(judul, pesan, ulang) {
                        berjalan = false;
                        this.tanya = null;
                        this.soal = [];
                        this.jawaban = [];
                        this.hangus = { judul: judul, pesan: pesan, ulang: ulang };
                        this.tahap = 'hangus';
                        this.lepasLayar();
                    },
                    ulangi() {
                        kunci = '';
                        this.galat = '';
                        this.tahap = 'aturan';
                        window.scrollTo(0, 0);
                    },
                    async cek() {
                        if (this.tahap !== 'mengerjakan' || menunggu) return;
                        try {
                            const json = await minta(RUTE.cek, 'GET');
                            if (!berjalan || menunggu) return;
                            if (json.status !== 'mengerjakan' || json.percobaan !== this.percobaan) this.berhenti(TEKS.tempatLain, json.status !== 'dikirim' && json.status !== 'dikoreksi');
                        } catch (e) {
                            if (!berjalan || menunggu) return;
                            if (e.status === 404) this.berhenti(e.message, false);
                            if (loginHabis(e)) this.berhenti(TEKS.sesiHabis, false);
                        }
                    },
                    periksa() { this.tanya = 'kirim'; },
                    // "Periksa lagi": langsung ke soal pertama yang masih kosong
                    periksaLagi() {
                        this.tanya = null;
                        if (!this.kosong.length) return;
                        const kotak = document.getElementById('jawaban-' + (this.kosong[0] - 1));
                        kotak.scrollIntoView({ block: 'center' });
                        kotak.focus({ preventScroll: true });
                    },
                    async kirim() {
                        this.tanya = null;
                        this.mengirim = menunggu = true;
                        ditinggal = false;
                        laporkanTanda();   // tanda yang tertahan karena internet putus
                        try {
                            await minta(RUTE.kirim, 'POST', { kunci: kunci, jawaban: this.jawaban });
                            berjalan = false;
                            this.soal = [];
                            this.jawaban = [];
                            this.tahap = 'terkirim';
                            window.scrollTo(0, 0);
                            this.lepasLayar();
                        } catch (e) {
                            menunggu = false;
                            if (e.status === 409 || e.status === 404) this.berhenti(e.message, e.status === 409);
                            else if (loginHabis(e)) this.berhenti(TEKS.sesiHabis, false);
                            else if (ditinggal) this.tinggalkan();
                            else window.notifikasi.gagal(e.status === 422 ? e.message : TEKS.gagalKirim);
                        } finally { this.mengirim = menunggu = false; }
                    },
                    larangTempel() { window.notifikasi.peringatan(TEKS.tempel); },
                    // Kotak jawaban ikut memanjang mengikuti tulisan
                    tinggikan(e) {
                        e.target.style.height = 'auto';
                        e.target.style.height = e.target.scrollHeight + 'px';
                    },
                    // Layar tidak mati sendiri selama ujian (kalau HP-nya mendukung)
                    async tahanLayar() {
                        try { if ('wakeLock' in navigator) layar = await navigator.wakeLock.request('screen'); } catch (e) { layar = null; }
                    },
                    lepasLayar() {
                        if (layar) layar.release().catch(() => {});
                        layar = null;
                    },
                },
            });
            ujian.mount('#halaman-ujian');
        });
    </script>
</body>

</html>
