{{--
    Admin > Penilaian > Kelas & Pelajaran > Ujian > panel "Jawaban Siswa" (dimuat dari partials/ujian.blade.php).
    Jawaban ujian lewat HP, dikelompokkan per kelas & ujian dalam bentuk kartu. Dua tab:
    - Belum dikirim : tombol "Lihat" (jawaban tiap siswa + kunci) dan "Kirim ke ustadz".
    - Sudah dikirim : jawaban yang sudah dikirim ke ustadz, ustadznya bisa diganti selama belum selesai dikoreksi.
    Di file ini juga ada dua jendela yang dipakai bersama panel "Tugas Mengoreksi Soal": pilih ustadz & lihat jawaban.
    Vue: window.UJIAN_HP (partials/ujian-kirim.blade.php). Server: Admin\UjianHpController.
--}}
<div v-show="utPanel === 'jawaban'" @if ($panelUjian !== 'jawaban') style="display: none" @endif class="space-y-5">
    {{-- ===== Tab Belum dikirim | Sudah dikirim + saringan kelas ===== --}}
    <section class="{{ $kartu }} p-4 sm:p-5 flex flex-wrap items-center gap-3">
        <div class="grid grid-cols-2 gap-2 w-full sm:w-auto">
            <button type="button" @click="hpTabJawaban = 'belum'" class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl text-sm font-bold ring-1"
                :class="hpTabJawaban === 'belum' ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">
                {{ __('Belum dikirim') }}
                <span class="rounded-full px-2 py-0.5 text-[11px]" :class="hpTabJawaban === 'belum' ? 'bg-white/20' : 'bg-slate-100'" v-text="hpKartuTampil.length"></span>
            </button>
            <button type="button" @click="hpTabJawaban = 'sudah'" class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl text-sm font-bold ring-1"
                :class="hpTabJawaban === 'sudah' ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">
                {{ __('Sudah dikirim') }}
                <span class="rounded-full px-2 py-0.5 text-[11px]" :class="hpTabJawaban === 'sudah' ? 'bg-white/20' : 'bg-slate-100'" v-text="hpTugasTampil.length"></span>
            </button>
        </div>
        <select v-model="hpSaringKelas" aria-label="{{ __('Kelas') }}" class="flex-1 min-w-[10rem] {{ $inputUt }}">
            <option value="">{{ __('Semua kelas') }}</option>
            <option v-for="k in hpKelasAda" :key="k" :value="k" v-text="k"></option>
        </select>
        <button type="button" @click="hpMuat" :disabled="hpMemuat" title="{{ __('Muat ulang') }}" aria-label="{{ __('Muat ulang') }}"
            class="w-11 h-11 shrink-0 rounded-xl bg-white ring-1 ring-slate-200 text-slate-500 hover:bg-slate-50 flex items-center justify-center disabled:opacity-60">
            <svg class="w-5 h-5" :class="hpMemuat ? 'animate-spin' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
        </button>
    </section>
    <p v-if="hpGalat" class="p-3.5 rounded-2xl bg-rose-50 ring-1 ring-rose-100 text-sm text-rose-700" v-text="hpGalat"></p>
    <p v-if="!hpSiap && !hpGalat" class="{{ $kartu }} py-12 text-center text-sm text-slate-400">{{ __('Memuat…') }}</p>

    <template v-if="hpSiap">
    {{-- ===== Belum dikirim ke ustadz ===== --}}
    <template v-if="hpTabJawaban === 'belum'">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <section v-for="k in hpKartuTampil" :key="k.kunci" class="{{ $kartu }} p-5 flex flex-col">
                <div class="flex items-start gap-3">
                    <div class="flex-1 min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-600" v-text="hpAsal(k)"></p>
                        <h3 class="mt-0.5 font-extrabold text-slate-800" v-text="k.kitab || '-'"></h3>
                    </div>
                    <span class="shrink-0 max-w-[45%] truncate rounded-xl bg-[#0b332c] px-3 py-1.5 text-xs font-extrabold text-white" v-text="k.kelas || hpTeks.tanpaKelas"></span>
                </div>
                <p class="mt-4 text-sm font-bold text-slate-700" v-text="hpT('menjawab', { n: k.dijawab, total: k.siswa })"></p>
                <div class="mt-1.5 h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-emerald-500" :style="hpPersen(k.dijawab, k.siswa)"></div></div>
                <div v-if="k.mengerjakan || k.keluar || k.baru < k.dijawab" class="mt-3 flex flex-wrap gap-1.5">
                    <span v-if="k.baru < k.dijawab" class="rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700 ring-1 ring-amber-200" v-text="hpT('menyusul', { n: k.baru })"></span>
                    <span v-if="k.mengerjakan" class="rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-sky-700 ring-1 ring-sky-200" v-text="hpT('mengerjakan', { n: k.mengerjakan })"></span>
                    <span v-if="k.keluar" class="rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700 ring-1 ring-rose-200" v-text="hpT('keluar', { n: k.keluar })"></span>
                </div>
                <p v-if="k.terakhir" class="mt-2 text-xs text-slate-400">{{ __('Jawaban terakhir masuk') }} <span v-text="k.terakhir"></span></p>
                <div class="mt-auto pt-4">
                    <div class="pt-3 border-t border-slate-100 grid grid-cols-2 items-center gap-2">
                        <button type="button" @click="hpBukaLihat(k, false)" class="px-4 py-2.5 rounded-2xl bg-white ring-1 ring-slate-200 text-sm font-bold text-slate-700 hover:bg-slate-50">{{ __('Lihat') }}</button>
                        <button v-if="k.baru" type="button" @click="hpBukaPilih(k, false)" class="px-4 py-2.5 rounded-2xl bg-[#0b332c] text-white text-sm font-bold hover:bg-[#135347]">{{ __('Kirim ke ustadz') }}</button>
                        <span v-else class="text-center text-sm font-semibold text-slate-400">{{ __('Menunggu jawaban') }}</span>
                    </div>
                </div>
            </section>
        </div>
        <p v-if="!hpKartuTampil.length" class="{{ $kartu }} px-5 py-12 text-center text-sm text-slate-400">{{ __('Belum ada jawaban di sini. Kirim soal ke siswa dulu lewat tab Soal Ujian, tombol "Kirim ke siswa".') }}</p>
    </template>

    {{-- ===== Sudah dikirim ke ustadz ===== --}}
    <template v-else>
        <ul v-if="hpTugasTampil.length" class="{{ $kartu }} px-5 divide-y divide-slate-100">
            <li v-for="t in hpTugasTampil" :key="t.id" class="py-4 flex flex-wrap items-center gap-3">
                <div class="flex-1 min-w-[13rem]">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-600" v-text="hpAsal(t)"></p>
                    <p class="font-extrabold text-slate-800"><span v-text="t.kitab || '-'"></span> <span class="ml-1 rounded-lg bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600" v-text="t.kelas || hpTeks.tanpaKelas"></span></p>
                    <p class="mt-1 text-sm text-slate-600"><span v-text="hpT('jawaban', { n: t.siswa })"></span> {{ app()->getLocale() === 'ar' ? '←' : '→' }} <b v-text="t.ustadz || hpTeks.akunDihapus"></b></p>
                    <x-nama-arab vue="t.ustadz_arab" kelas="text-xs text-slate-500" />
                    <p class="text-xs text-slate-400">{{ __('Dikirim') }} <span v-text="t.dikirim"></span></p>
                </div>
                <span class="rounded-full px-2.5 py-1 text-[11px] font-bold ring-1" :class="t.selesai ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-sky-50 text-sky-700 ring-sky-200'">
                    <template v-if="t.selesai">{{ __('Sudah dikoreksi') }}</template><template v-else>{{ __('Sedang dikoreksi') }}</template>
                </span>
                <div class="flex gap-2">
                    <button type="button" @click="hpBukaLihat(t, true)" class="px-4 py-2 rounded-xl bg-white ring-1 ring-slate-200 text-sm font-bold text-slate-700 hover:bg-slate-50">{{ __('Lihat') }}</button>
                    <button v-if="!t.selesai" type="button" @click="hpBukaPilih(t, true)" class="px-4 py-2 rounded-xl bg-white ring-1 ring-amber-200 text-sm font-bold text-amber-700 hover:bg-amber-50">{{ __('Ganti ustadz') }}</button>
                </div>
            </li>
        </ul>
        <p v-else class="{{ $kartu }} px-5 py-12 text-center text-sm text-slate-400">{{ __('Belum ada jawaban yang dikirim ke ustadz.') }}</p>
    </template>
    </template>
</div>

{{-- ===== Jendela: pilih ustadz (Kirim ke ustadz / Ganti ustadz) ===== --}}
<div v-if="hpPilih" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 p-4" @mousedown.self="hpPilih = null">
    <div class="w-full max-w-lg sm:my-auto max-h-[calc(100dvh-2rem)] flex flex-col rounded-3xl bg-white shadow-xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h3 class="text-base font-extrabold text-slate-800">
                    <template v-if="hpPilih.ganti">{{ __('Ganti ustadz') }}</template><template v-else>{{ __('Kirim ke ustadz') }}</template>
                </h3>
                <p class="text-sm font-semibold text-amber-700" v-text="hpNama(hpPilih.isi)"></p>
                <p class="text-xs text-slate-500"><span dir="auto" v-text="hpPilih.isi.kelas || hpTeks.tanpaKelas"></span> · <span v-text="hpT('jawaban', { n: hpPilih.ganti ? hpPilih.isi.siswa : hpPilih.isi.baru })"></span></p>
            </div>
            <button type="button" @click="hpPilih = null" class="w-8 h-8 shrink-0 rounded-xl text-slate-400 hover:bg-slate-100 flex items-center justify-center" aria-label="{{ __('Tutup') }}">{!! $tutupIkonUt !!}</button>
        </div>
        <div class="relative min-h-0 flex-1 overflow-y-auto px-5 sm:px-6 py-4 space-y-3">
            <p v-if="hpPilih.ganti" class="p-3 rounded-2xl bg-amber-50 ring-1 ring-amber-100 text-xs text-amber-900">{{ __('Tugas ini pindah ke ustadz yang baru. Nilai yang sudah disimpan ustadz sebelumnya tetap ada.') }}</p>
            <p v-else-if="hpPilih.isi.dijawab < hpPilih.isi.siswa" class="p-3 rounded-2xl bg-sky-50 ring-1 ring-sky-100 text-xs text-sky-900">{{ __('Masih ada siswa yang belum menjawab. Jawaban mereka nanti muncul lagi di sini dan bisa dikirim menyusul.') }}</p>
            <input type="search" v-model="hpPilih.cari" placeholder="{{ __('Cari ustadz...') }}" class="{{ $inputUt }}">
            <ul class="rounded-2xl ring-1 ring-slate-100 divide-y divide-slate-100">
                <li v-for="u in hpUstadzCocok" :key="u.id">
                    <button type="button" @click="hpPilih.ustadz_id = u.id" :disabled="hpPilih.ganti && u.id === hpPilih.isi.ustadz_id"
                        class="w-full flex items-center gap-3 px-3 py-3 text-left hover:bg-slate-50 disabled:opacity-60 disabled:hover:bg-transparent"
                        :class="hpPilih.ustadz_id === u.id ? 'bg-emerald-50/60' : ''">
                        <span class="w-5 h-5 shrink-0 rounded-full ring-1 flex items-center justify-center" :class="hpPilih.ustadz_id === u.id ? 'ring-emerald-600' : 'ring-slate-300'">
                            <span class="w-2.5 h-2.5 rounded-full" :class="hpPilih.ustadz_id === u.id ? 'bg-emerald-600' : 'bg-transparent'"></span>
                        </span>
                        <span class="flex-1 min-w-0">
                            <span class="block text-sm font-semibold text-slate-800 truncate" v-text="u.nama"></span>
                            <x-nama-arab vue="u.arab" kelas="text-xs text-slate-500" />
                            <span v-if="hpTugasBerjalan(u.id)" class="block text-[11px] text-slate-400" v-text="hpT('tugasBerjalan', { n: hpTugasBerjalan(u.id) })"></span>
                        </span>
                        <span v-if="hpPilih.ganti && u.id === hpPilih.isi.ustadz_id" class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">{{ __('Sekarang') }}</span>
                        <span v-if="u.id === hpPilih.isi.pembuat_id" class="shrink-0 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700 ring-1 ring-amber-200">{{ __('Pembuat soal') }}</span>
                    </button>
                </li>
                <li v-if="!hpUstadzCocok.length" class="px-3 py-6 text-center text-xs text-slate-400">{{ __('Ustadz tidak ditemukan.') }}</li>
            </ul>
        </div>
        <div class="border-t border-slate-100 px-5 sm:px-6 py-4 flex justify-end gap-2">
            <button type="button" @click="hpPilih = null" class="px-5 py-2.5 rounded-2xl bg-white ring-1 ring-slate-200 text-sm font-semibold text-slate-600 hover:bg-slate-50">{{ __('Batal') }}</button>
            <button type="button" @click="hpSimpanUstadz" :disabled="hpMenyimpan || !hpPilih.ustadz_id" class="px-5 py-2.5 rounded-2xl bg-[#0b332c] text-white text-sm font-bold hover:bg-[#135347] disabled:opacity-50">
                <template v-if="hpMenyimpan">{{ __('Mengirim...') }}</template>
                <template v-else-if="hpPilih.ganti">{{ __('Ganti ustadz') }}</template>
                <template v-else>{{ __('Kirim tugas') }}</template>
            </button>
        </div>
    </div>
</div>

{{-- ===== Jendela: lihat jawaban siswa ===== --}}
<div v-if="hpLihat" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 p-4" @mousedown.self="hpLihat = null">
    <div class="w-full max-w-3xl sm:my-auto max-h-[calc(100dvh-2rem)] flex flex-col rounded-3xl bg-white shadow-xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h3 class="text-base font-extrabold text-slate-800">{{ __('Jawaban Siswa') }} · <span v-text="hpLihat.isi.kelas || hpTeks.tanpaKelas"></span></h3>
                <p class="text-sm font-semibold text-amber-700" v-text="hpNama(hpLihat.isi)"></p>
                <p v-if="hpLihat.tugas" class="text-xs text-slate-500">{{ __('Dikoreksi oleh') }} <b v-text="hpLihat.isi.ustadz || hpTeks.akunDihapus"></b></p>
            </div>
            <button type="button" @click="hpLihat = null" class="w-8 h-8 shrink-0 rounded-xl text-slate-400 hover:bg-slate-100 flex items-center justify-center" aria-label="{{ __('Tutup') }}">{!! $tutupIkonUt !!}</button>
        </div>
        <div class="relative min-h-0 flex-1 overflow-y-auto px-5 sm:px-6 py-4 space-y-3">
            <p v-if="!hpLihat.soal" class="py-10 text-center text-sm text-slate-400">{{ __('Memuat…') }}</p>
            <p v-else-if="hpLihat.siswa.some((s) => s.poin !== null)" class="rounded-2xl bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900 ring-1 ring-amber-100" v-text="hpT('perTotal', { total: hpLihat.isi.total })"></p>
            <ul v-if="hpLihat.soal" class="space-y-2">
                <li v-for="s in hpLihat.siswa" :key="s.id" class="rounded-2xl ring-1 ring-slate-200 overflow-hidden">
                    <div class="flex items-center gap-2 pr-3" :class="hpLihat.buka === s.id ? 'bg-slate-50' : ''">
                        <button type="button" @click="hpLihat.buka = hpLihat.buka === s.id ? null : s.id" :disabled="!hpSudahJawab(s)" class="flex-1 min-w-0 flex items-center gap-3 p-3 text-left">
                            <img v-if="s.foto" :src="s.foto" alt="" class="w-9 h-9 shrink-0 rounded-lg object-cover bg-slate-100">
                            <span v-else class="w-9 h-9 shrink-0 rounded-lg bg-slate-100 text-slate-500 text-sm font-bold flex items-center justify-center" v-text="inisial(s.siswa)"></span>
                            <span class="flex-1 min-w-0">
                                <span class="block text-sm font-semibold text-slate-800 truncate" v-text="s.siswa"></span>
                                <x-nama-arab vue="s.arab" kelas="text-xs text-slate-500" />
                                <span class="block text-xs" :class="hpSudahJawab(s) ? 'text-emerald-700' : 'text-slate-400'"
                                    v-text="hpSudahJawab(s) ? hpT('menjawabPada', { waktu: s.dikirim }) : (s.status === 'mengerjakan' ? hpTeks.sedang : hpTeks.belum)"></span>
                                <span v-if="s.keluar" class="block text-xs font-semibold text-rose-600" v-text="hpT('keluar', { n: s.keluar })"></span>
                            </span>
                        </button>
                        <span v-if="s.poin !== null" class="shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-sm font-extrabold text-emerald-700 ring-1 ring-emerald-200" v-text="s.poin"></span>
                        <button v-if="!hpSudahJawab(s)" type="button" @click="hpTarik([s])" :disabled="hpMenyimpan" class="shrink-0 px-3 py-1.5 rounded-xl text-xs font-bold text-rose-600 ring-1 ring-rose-200 hover:bg-rose-50 disabled:opacity-50">{{ __('Tarik soal') }}</button>
                        <svg v-else class="w-4 h-4 shrink-0 text-slate-400 transition" :class="hpLihat.buka === s.id ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                    </div>
                    <ol v-if="hpLihat.buka === s.id" class="border-t border-slate-100 bg-[#f8fbfa] p-3 space-y-3">
                        <li v-for="(b, i) in hpLihat.soal" :key="i" class="rounded-xl bg-white ring-1 ring-slate-200 p-3 space-y-2.5">
                            <div class="flex items-start gap-2">
                                <span class="w-6 h-6 shrink-0 rounded-lg bg-[#0b332c] text-white text-xs font-extrabold flex items-center justify-center" v-text="i + 1"></span>
                                <p class="flex-1 min-w-0 text-sm font-semibold text-slate-800 whitespace-pre-line break-words" dir="auto" v-text="b.pertanyaan"></p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold text-slate-500">{{ __('Jawaban siswa') }}</p>
                                <p class="mt-0.5 text-sm text-slate-800 whitespace-pre-line break-words" dir="auto" v-text="s.jawaban[i] || hpTeks.tidakDijawab"></p>
                            </div>
                            <div class="rounded-lg bg-emerald-50 ring-1 ring-emerald-100 px-3 py-2">
                                <p class="text-[11px] font-semibold text-emerald-700">{{ __('Kunci jawaban') }}</p>
                                <p class="mt-0.5 text-sm text-emerald-900 whitespace-pre-line break-words" dir="auto" v-text="b.jawaban"></p>
                            </div>
                            <p class="text-xs font-semibold text-slate-500" v-text="s.nilai[i] ? hpT('nilaiUstadz', { n: s.nilai[i].nilai, total: b.nilai }) : hpTeks.belumDinilai"></p>
                        </li>
                    </ol>
                </li>
            </ul>
        </div>
        <div v-if="hpBelumMenjawab.length > 1" class="border-t border-slate-100 px-5 sm:px-6 py-3 text-right">
            <button type="button" @click="hpTarik(hpBelumMenjawab)" :disabled="hpMenyimpan" class="px-4 py-2 rounded-xl text-xs font-bold text-rose-600 ring-1 ring-rose-200 hover:bg-rose-50 disabled:opacity-50" v-text="hpT('tarikSemua', { n: hpBelumMenjawab.length })"></button>
        </div>
    </div>
</div>
