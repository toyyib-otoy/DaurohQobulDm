{{--
    Admin > Penilaian > Kelas & Pelajaran > Nilai Harian > panel "Sudah & Belum Dinilai" (dimuat dari partials/nilai-harian.blade.php).
    Kitab yang dihitung = yang dicentang di panel Pengaturan untuk bulan itu.
    - Asatid : tiap asatid, kitab & kelas yang harus dinilai, dan nama santri yang belum dinilai.
      Asatidnya dari Jadwal Mengajar bulan itu. Kitab yang belum punya asatid di jadwal dikumpulkan paling atas.
    - Santri : tiap santri, kitab yang belum & sudah dinilai.
    Santri dihitung sudah dinilai kalau nilainya ada di bulan itu, siapa pun yang mengisinya.
    Data & perintah Vue: window.NILAI_HARIAN di partials/nilai-harian-pengaturan.blade.php.
--}}
<div v-show="nhPanel === 'belum'" class="space-y-5">
    {{-- ===== Saringan ===== --}}
    <section class="{{ $kartu }} p-4 sm:p-5 grid grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        <label class="block col-span-2"><span class="text-xs font-semibold text-slate-500">{{ __('Bulan ajaran') }}</span>
            <select :value="nhBulanId" @change="nhGantiBulan" :disabled="nhMemuat" class="mt-1 {{ $inputSaring }}">
                <option v-for="b in nhBulan" :key="b.id" :value="b.id" v-text="nhNamaBulan(b)"></option>
            </select></label>
        <label class="block col-span-2 lg:col-span-1"><span class="text-xs font-semibold text-slate-500">{{ __('Kelas') }}</span>
            <select v-model="nhSaring.kelas" class="mt-1 {{ $inputSaring }}">
                <option value="">{{ __('Semua kelas') }}</option>
                <option v-for="k in nhKelas" :key="k.id" :value="k.id" v-text="k.nama"></option>
            </select></label>
        <label class="block col-span-2"><span class="text-xs font-semibold text-slate-500">{{ __('Cari') }}</span>
            <input type="search" v-model="nhSaring.cari" placeholder="{{ __('Nama / nomor santri / kitab…') }}" class="mt-1 {{ $inputSaring }}"></label>
    </section>

    <p v-if="!nhBulan.length" class="{{ $kartu }} py-10 px-5 text-center text-sm text-slate-500">{{ __('Belum ada bulan ajaran. Tambahkan di Akademik > Tahun & Bulan Ajaran.') }}</p>
    <p v-else-if="!nhData" class="{{ $kartu }} py-10 px-5 text-center text-sm text-slate-500">
        <template v-if="nhGalat">{{ __('Gagal memuat data. Coba lagi.') }} <button type="button" @click="nhMuat()" class="font-bold text-sky-700 underline">{{ __('Muat ulang') }}</button></template>
        <template v-else>{{ __('Memuat…') }}</template>
    </p>

    <template v-else>
        {{-- ===== Yang belum bisa dinilai sama sekali ===== --}}
        <div v-if="nhBelumDiatur.length" class="flex flex-col sm:flex-row sm:items-center gap-3 rounded-3xl bg-amber-50 px-5 py-4 text-sm text-amber-900 ring-1 ring-amber-200">
            <p class="flex-1">
                <b>{{ __('Kelas yang belum diatur') }}:</b> <bdi v-text="nhBelumDiatur.map((k) => k.nama).join(', ')"></bdi>.
                {{ __('Santrinya belum bisa dinilai bulan ini.') }}
            </p>
            <button type="button" @click="nhPilihPanel('atur')" class="shrink-0 self-start rounded-xl bg-amber-500 px-4 py-2 text-sm font-bold text-white hover:bg-amber-600">{{ __('Buka Pengaturan') }}</button>
        </div>
        <p v-if="nhTanpaKelas.length" class="rounded-3xl bg-amber-50 px-5 py-4 text-sm text-amber-900 ring-1 ring-amber-200">
            <b>{{ __('Belum punya kelas, jadi belum bisa dinilai') }}:</b> <bdi v-text="nhTanpaKelas.slice(0, 10).map((s) => s.siswa).join(', ')"></bdi>
            <b v-if="nhTanpaKelas.length > 10" v-text="'+' + (nhTanpaKelas.length - 10)"></b>
        </p>

        <template v-if="nhTugas.length">
            {{-- ===== Kemajuan ===== --}}
            <section class="{{ $kartu }} p-5">
                <div class="flex items-baseline gap-3">
                    <p class="flex-1 text-lg font-extrabold text-slate-800" v-text="nhT('nilaiMasuk', { n: nhMaju.sudah, total: nhMaju.total })"></p>
                    <span class="text-lg font-extrabold text-sky-600 tabular-nums" v-text="nhMaju.persen + '%'"></span>
                </div>
                <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="nhMaju.persen" aria-label="{{ __('Sudah & Belum Dinilai') }}">
                    <div class="h-full rounded-full bg-sky-500 transition-all duration-500" :style="{ width: nhMaju.persen + '%' }"></div>
                </div>
                <p class="mt-2 text-xs text-slate-500">{{ __('Satu santri untuk satu kitab dihitung satu nilai.') }}</p>
            </section>

            {{-- ===== Asatid | Santri + saringan lengkap ===== --}}
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex flex-1 gap-2">
                    <button type="button" @click="nhTampil = 'asatid'" :aria-pressed="nhTampil === 'asatid'" class="flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold ring-1 transition-colors"
                        :class="nhTampil === 'asatid' ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">
                        {{ __('Asatid') }} <span v-if="nhJumlahBelum(nhAsatid)" class="rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-extrabold text-[#0b332c]" v-text="nhJumlahBelum(nhAsatid)"></span>
                    </button>
                    <button type="button" @click="nhTampil = 'santri'" :aria-pressed="nhTampil === 'santri'" class="flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold ring-1 transition-colors"
                        :class="nhTampil === 'santri' ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'">
                        {{ __('Santri') }} <span v-if="nhJumlahBelum(nhSantri)" class="rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-extrabold text-[#0b332c]" v-text="nhJumlahBelum(nhSantri)"></span>
                    </button>
                </div>
                <select v-model="nhSaring.lengkap" aria-label="{{ __('Status') }}" class="sm:max-w-xs sm:w-64 {{ $inputSaring }}">
                    <option value="">{{ __('Semua') }}</option>
                    <option value="belum">{{ __('Belum lengkap') }}</option>
                    <option value="sudah">{{ __('Sudah lengkap') }}</option>
                </select>
            </div>

            {{-- ================= Asatid ================= --}}
            <div v-if="nhTampil === 'asatid'" class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                <section v-for="a in nhAsatidTampil" :key="a.id" class="{{ $kartu }} p-5">
                    <div class="flex items-start gap-3">
                        <span class="w-11 h-11 shrink-0 rounded-2xl flex items-center justify-center font-extrabold" :class="a.id ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-700'" v-text="a.id ? inisial(a.nama) : '?'"></span>
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold text-slate-800 break-words" dir="auto" v-text="a.nama"></h3>
                            <x-nama-arab vue="a.arab" />
                        </div>
                        <div class="shrink-0 text-right">
                            <span class="inline-block rounded-full px-2.5 py-1 text-xs font-bold ring-1" :class="nhWarna(a.status)" v-text="nhTeks.asatid[a.status]"></span>
                            <span v-if="a.total" class="mt-1 block text-xs text-slate-500 tabular-nums" v-text="nhT('dari', { n: a.sudah, total: a.total })"></span>
                        </div>
                    </div>
                    <p v-if="!a.id" class="mt-3 text-sm text-amber-800">
                        {{ __('Ada kitab yang belum punya ustadz di Jadwal Mengajar. Isi jadwalnya, supaya ketahuan siapa yang belum menilai.') }}
                        <a v-if="nhRuteJadwal" :href="nhRuteJadwal + '?bulan=' + nhBulanId" target="_blank" rel="noopener" class="font-bold underline whitespace-nowrap">{{ __('Buka Jadwal Mengajar') }}</a>
                    </p>

                    {{-- Tiap kitab & kelas + nama santri yang belum dinilai --}}
                    <ul class="mt-3 divide-y divide-slate-100 border-t border-slate-100">
                        <li v-for="t in a.tugas" :key="t.kunci" class="py-3">
                            <div class="flex items-start gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-slate-800 break-words"><bdi v-text="t.kitab"></bdi> <span class="font-normal text-slate-400">·</span> <bdi class="font-normal text-slate-500" v-text="t.kelas"></bdi></p>
                                    <p v-if="t.terakhir" class="mt-1 text-xs text-slate-400">
                                        <span v-text="nhTeks.terakhir"></span> <bdi v-text="tglPanjang(t.terakhir)"></bdi>
                                        <template v-if="t.penilai.length"><span v-text="' ' + nhTeks.oleh + ' '"></span><bdi v-text="t.penilai.map(nhNamaAsatid).join(', ')"></bdi></template>
                                    </p>
                                </div>
                                <span v-if="t.total" class="shrink-0 text-sm font-bold tabular-nums" :class="t.belum.length ? 'text-amber-700' : 'text-emerald-700'" v-text="nhT('dari', { n: t.sudah, total: t.total })"></span>
                            </div>
                            <p v-if="t.belum.length" class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                                <span class="text-slate-500">{{ __('Belum dinilai') }}:</span>
                                <span v-for="s in nhNamaBelum(t)" :key="s.siswa_id" dir="auto" class="rounded-lg bg-rose-50 px-2 py-0.5 font-semibold text-rose-700 ring-1 ring-rose-200" v-text="s.siswa"></span>
                                <button v-if="t.belum.length > 6 && !nhBuka.includes(t.kunci)" type="button" @click="nhBuka.push(t.kunci)" title="{{ __('Lihat semua') }}"
                                    class="rounded-lg bg-white px-2 py-0.5 font-bold text-sky-700 ring-1 ring-sky-200 hover:bg-sky-50" v-text="'+' + (t.belum.length - 6)"></button>
                            </p>
                            <p v-else-if="!t.total" class="mt-1 text-xs text-slate-400" v-text="nhTeks.asatid.kosong"></p>
                        </li>
                    </ul>
                </section>
                <p v-if="!nhAsatidTampil.length" class="{{ $kartu }} lg:col-span-2 py-10 text-center text-sm text-slate-400">{{ __('Tidak ada asatid yang cocok.') }}</p>
            </div>

            {{-- ================= Santri ================= --}}
            <section v-else class="{{ $kartu }} p-4 sm:p-6">
                <ul class="divide-y divide-slate-100">
                    <li v-for="s in nhSantriTampil" :key="s.siswa_id" class="flex items-start gap-3 py-3">
                        <img v-if="s.foto" :src="s.foto" :data-perbesar="s.siswa" alt="" class="w-10 h-10 shrink-0 rounded-xl object-cover bg-slate-100">
                        <span v-else class="w-10 h-10 shrink-0 rounded-xl bg-slate-100 text-slate-500 font-bold flex items-center justify-center" v-text="inisial(s.siswa)"></span>
                        <div class="min-w-0 flex-1 lg:flex lg:items-start lg:gap-6">
                            <div class="min-w-0 lg:w-64 lg:shrink-0">
                                <p class="font-semibold text-slate-800 break-words" v-text="s.siswa"></p>
                                <x-nama-arab vue="s.arab" />
                                <p class="text-xs text-slate-400" dir="auto" v-text="s.kelas"></p>
                            </div>
                            <div class="mt-2 lg:mt-0 min-w-0 flex-1 space-y-1.5 text-xs">
                                <p v-if="s.kitabBelum.length" class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-slate-500">{{ __('Belum dinilai') }}:</span>
                                    <span v-for="(k, i) in s.kitabBelum" :key="i" dir="auto" class="rounded-lg bg-rose-50 px-2 py-0.5 font-semibold text-rose-700 ring-1 ring-rose-200" v-text="k"></span>
                                </p>
                                <p v-if="s.kitabSudah.length" class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-slate-500">{{ __('Sudah dinilai') }}:</span>
                                    <span v-for="(k, i) in s.kitabSudah" :key="i" dir="auto" class="rounded-lg bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700 ring-1 ring-emerald-200" v-text="k"></span>
                                </p>
                            </div>
                        </div>
                        <div class="shrink-0 text-right">
                            <span class="inline-block rounded-full px-2.5 py-1 text-xs font-bold ring-1" :class="nhWarna(s.status)" v-text="nhTeks.santri[s.status]"></span>
                            <span class="mt-1 block text-xs text-slate-500 tabular-nums" v-text="nhT('dari', { n: s.sudah, total: s.total })"></span>
                        </div>
                    </li>
                </ul>
                <p v-if="!nhSantriTampil.length" class="py-10 text-center text-sm text-slate-400">{{ __('Tidak ada santri yang cocok.') }}</p>
            </section>
        </template>
        <div v-else class="{{ $kartu }} py-14 px-6 text-center">
            <p class="font-bold text-slate-700">{{ __('Belum ada kitab yang harus dinilai') }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ __('Pilih dulu kitabnya di tab Pengaturan. Setelah itu asatid bisa menilai, dan yang belum dinilai muncul di sini.') }}</p>
        </div>
    </template>
</div>
