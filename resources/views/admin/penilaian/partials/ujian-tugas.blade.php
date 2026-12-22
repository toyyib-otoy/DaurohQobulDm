{{--
    Admin > Penilaian > Kelas & Pelajaran > Ujian > panel "Tugas Mengoreksi Soal" (dimuat dari partials/ujian.blade.php).
    Tugas koreksi yang sudah dikirim ke ustadz lewat panel "Jawaban Siswa". Dua tab:
    - Dalam proses pengoreksian ustadz : kemajuan koreksi tiap tugas, ustadznya masih bisa diganti.
    - Sudah dikoreksi                  : nilainya sudah masuk ke panel "Nilai".
    Vue: window.UJIAN_HP (partials/ujian-kirim.blade.php). Jendela "Lihat" & "Ganti ustadz" ada di partials/ujian-jawaban.blade.php.
--}}
<div v-show="utPanel === 'tugas'" @if ($panelUjian !== 'tugas') style="display: none" @endif class="space-y-5">
    <section class="{{ $kartu }} p-4 sm:p-5 flex flex-wrap items-center gap-3">
        <div class="grid grid-cols-2 gap-2 w-full lg:w-auto">
            <button type="button" @click="hpTabTugas = 'proses'" class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl text-sm font-bold ring-1"
                :class="hpTabTugas === 'proses' ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">
                {{ __('Dalam proses pengoreksian ustadz') }}
                <span class="rounded-full px-2 py-0.5 text-[11px]" :class="hpTabTugas === 'proses' ? 'bg-white/20' : 'bg-slate-100'" v-text="hpTugasProses.length"></span>
            </button>
            <button type="button" @click="hpTabTugas = 'selesai'" class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl text-sm font-bold ring-1"
                :class="hpTabTugas === 'selesai' ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">
                {{ __('Sudah dikoreksi') }}
                <span class="rounded-full px-2 py-0.5 text-[11px]" :class="hpTabTugas === 'selesai' ? 'bg-white/20' : 'bg-slate-100'" v-text="hpTugasSelesai.length"></span>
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
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <section v-for="t in (hpTabTugas === 'proses' ? hpTugasProses : hpTugasSelesai)" :key="t.id" class="{{ $kartu }} p-5 flex flex-col">
                <div class="flex items-start gap-3">
                    <div class="flex-1 min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-600" v-text="hpAsal(t)"></p>
                        <h3 class="mt-0.5 font-extrabold text-slate-800" v-text="t.kitab || '-'"></h3>
                    </div>
                    <span class="shrink-0 max-w-[45%] truncate rounded-xl bg-[#0b332c] px-3 py-1.5 text-xs font-extrabold text-white" v-text="t.kelas || hpTeks.tanpaKelas"></span>
                </div>
                <div class="mt-3 flex items-center gap-3 rounded-2xl bg-[#f8fbfa] ring-1 ring-slate-100 p-3">
                    <span class="w-9 h-9 shrink-0 rounded-xl bg-amber-100 text-amber-700 text-sm font-extrabold flex items-center justify-center" v-text="inisial(t.ustadz)"></span>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-bold text-slate-800 truncate" v-text="t.ustadz || hpTeks.akunDihapus"></p>
                        <x-nama-arab vue="t.ustadz_arab" kelas="text-xs text-slate-500" />
                    </div>
                </div>
                <p class="mt-3 text-sm font-bold text-slate-700" v-text="hpT('dikoreksi', { n: t.dikoreksi, total: t.siswa })"></p>
                <div class="mt-1.5 h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full" :class="t.selesai ? 'bg-emerald-500' : 'bg-amber-400'" :style="hpPersen(t.dikoreksi, t.siswa)"></div></div>
                <p v-if="t.selesai && t.rata !== null" class="mt-2 text-sm text-slate-600">{{ __('Rata-rata nilai') }}: <b class="text-emerald-700" v-text="bulat(t.rata)"></b> <span class="text-xs text-slate-400" v-text="'(' + hpT('sempurna', { total: t.nilai_maks }) + ')'"></span></p>
                <p v-if="!t.selesai && t.belum" class="mt-2 text-xs font-semibold text-sky-700" v-text="hpT('belumMenjawab', { n: t.belum })"></p>
                <p class="mt-1 text-xs text-slate-400">
                    {{ __('Dikirim') }} <span v-text="t.dikirim"></span>
                    <template v-if="t.selesai"> · {{ __('selesai') }} <span v-text="t.selesai"></span></template>
                </p>
                <div class="mt-auto pt-4">
                    <div class="pt-3 border-t border-slate-100 grid grid-cols-2 gap-2">
                        <button type="button" @click="hpBukaLihat(t, true)" class="px-4 py-2.5 rounded-2xl bg-white ring-1 ring-slate-200 text-sm font-bold text-slate-700 hover:bg-slate-50">{{ __('Lihat') }}</button>
                        <button v-if="!t.selesai" type="button" @click="hpBukaPilih(t, true)" class="px-4 py-2.5 rounded-2xl bg-white ring-1 ring-amber-200 text-sm font-bold text-amber-700 hover:bg-amber-50">{{ __('Ganti ustadz') }}</button>
                        {{-- Halaman dimuat ulang supaya nilai yang baru masuk ikut tampil --}}
                        <a v-else href="{{ route('admin.penilaian.kelas.index', ['tab' => 'ujian', 'panel' => 'nilai']) }}" class="px-4 py-2.5 rounded-2xl bg-emerald-50 ring-1 ring-emerald-200 text-center text-sm font-bold text-emerald-700 hover:bg-emerald-100">{{ __('Buka Nilai') }}</a>
                    </div>
                </div>
            </section>
        </div>
        <p v-if="!(hpTabTugas === 'proses' ? hpTugasProses : hpTugasSelesai).length" class="{{ $kartu }} px-5 py-12 text-center text-sm text-slate-400">
            <template v-if="hpTabTugas === 'proses'">{{ __('Tidak ada tugas yang sedang dikoreksi. Kirim jawaban siswa ke ustadz lewat tab Jawaban Siswa.') }}</template>
            <template v-else>{{ __('Belum ada tugas yang selesai dikoreksi.') }}</template>
        </p>
    </template>
</div>
