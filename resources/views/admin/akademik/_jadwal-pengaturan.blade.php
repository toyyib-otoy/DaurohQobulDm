{{--
    Jendela Pengaturan di Akademik > Jadwal Mengajar (tombol "Pengaturan" di judul halaman, juga tombol "+" di grid).
    Tiga menu: 1. Tambah Pelajaran  2. Hapus Pelajaran  3. Ganti Ustadz. Skrip: _jadwal-pengaturan-skrip.blade.php
    Semua tetap bisa disimpan walaupun bentrok: barisnya diberi tanda merah, lalu muncul di kotak eror halaman.
    Variabel dari jadwal.blade.php: $bulan, $label, $input, $kelasList
--}}
<dialog id="dialog-pengaturan" ref="dialog-pengaturan" class="dialog-akademik" style="width: min(760px, calc(100vw - 2rem))" @click.self="tutupDialog">
<div class="flex max-h-[calc(100vh-2rem)] flex-col">
    {{-- Judul & tab --}}
    <div class="border-b border-slate-100 px-5 pt-5 sm:px-6">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-lg font-extrabold text-slate-800">{{ __('Pengaturan Jadwal') }}</h2>
            <button type="button" @click="tutupDialog" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <p class="text-xs text-slate-500">{{ __('Bulan ke-:urutan', ['urutan' => $bulan->urutan]) }} · {{ $bulan->nama }} · {{ __('TA') }} {{ $bulan->tahunAjaran?->nama }}</p>
        <div class="-mb-px mt-3 flex gap-1 overflow-x-auto">
            @foreach (['tambah' => __('Tambah Pelajaran'), 'hapus' => __('Hapus Pelajaran'), 'ganti' => __('Ganti Ustadz')] as $kode => $nama)
            <button type="button" @click="tabPengaturan = '{{ $kode }}'"
                class="shrink-0 whitespace-nowrap border-b-2 px-3 py-2.5 text-sm font-bold transition-colors"
                :class="tabPengaturan === '{{ $kode }}' ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-500 hover:text-slate-700'">{{ $nama }}</button>
            @endforeach
        </div>
    </div>

    {{-- Isi (bisa digulir) --}}
    <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4 sm:px-6">

        {{-- ===== 1. Tambah Pelajaran: satu kelas + kitab + ustadz di satu atau banyak hari & jam sekaligus ===== --}}
        <template v-if="tabPengaturan === 'tambah'">
        <div class="space-y-4">
            <p class="text-sm text-slate-500">{{ __('Pilih kelas dan kitabnya, lalu satu atau beberapa hari dan jam sekaligus, lalu ustadznya.') }}</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block"><span class="{{ $label }}">{{ __('1. Kelas *') }}</span>
                    <select v-model="tambah.kelas" class="{{ $input }}">
                        <option value="">{{ __('Pilih kelas…') }}</option>
                        @foreach ($kelasList as $k)<option value="{{ $k->id }}">{{ $k->nama }}</option>@endforeach
                    </select></label>
                <label class="block"><span class="{{ $label }}">{{ __('2. Kitab (pelajaran)') }}</span>
                    <select v-model="tambah.kitab" class="{{ $input }}">
                        <option value="">{{ __('— Tanpa kitab —') }}</option>
                        <optgroup label="{{ __('Kurikulum bulan ini') }}">
                            <option v-for="k in kitabKurikulum" :key="k.id" :value="String(k.id)" v-text="labelKitab(k, tambah.kelas, null)"></option>
                        </optgroup>
                        <optgroup v-if="kitabLain.length" label="{{ __('Kitab lain') }}">
                            <option v-for="k in kitabLain" :key="k.id" :value="String(k.id)" v-text="labelKitab(k, tambah.kelas, null)"></option>
                        </optgroup>
                    </select></label>
            </div>

            {{-- 3. Hari: boleh lebih dari satu --}}
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="{{ $label }}">{{ __('3. Hari * (boleh lebih dari satu)') }}</span>
                    <span class="flex gap-3 text-xs font-semibold">
                        <button type="button" class="text-emerald-700 hover:underline" @click="semuaHari">{{ __('Semua hari') }}</button>
                        <button type="button" class="text-slate-500 hover:underline" @click="tambah.hari = []">{{ __('Kosongkan') }}</button>
                    </span>
                </div>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    <button type="button" v-for="(nama, no) in hari" :key="no" @click="pilihDi(tambah.hari, Number(no))"
                        class="rounded-full px-3.5 py-1.5 text-sm font-semibold ring-1 transition-colors"
                        :class="tambah.hari.includes(Number(no)) ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'"
                        v-text="nama"></button>
                </div>
            </div>

            {{-- 4. Jam pelajaran: boleh lebih dari satu --}}
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="{{ $label }}">{{ __('4. Jam pelajaran * (boleh lebih dari satu)') }}</span>
                    <span class="flex gap-3 text-xs font-semibold">
                        <button type="button" class="text-emerald-700 hover:underline" @click="semuaJam">{{ __('Semua jam') }}</button>
                        <button type="button" class="text-slate-500 hover:underline" @click="tambah.jam = []">{{ __('Kosongkan') }}</button>
                    </span>
                </div>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    <button type="button" v-for="w in waktu" :key="w.id" @click="pilihDi(tambah.jam, w.id)"
                        class="rounded-full px-3.5 py-1.5 text-sm font-semibold ring-1 transition-colors"
                        :class="tambah.jam.includes(w.id) ? 'bg-[#0b332c] text-white ring-[#0b332c]' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'"
                        v-text="w.nama + (w.jam ? ' · ' + w.jam.split('–')[0] : '')"></button>
                </div>
            </div>

            {{-- 5. Ustadz: dipisah kosong / bentrok untuk hari & jam yang dipilih (yang bentrok tetap bisa dipilih) --}}
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block"><span class="{{ $label }}">{{ __('5. Ustadz') }}</span>
                    <select v-model="tambah.ustadz" class="{{ $input }}">
                        <option value="">{{ __('— Belum ditentukan —') }}</option>
                        <optgroup v-if="tambahUstadz.kosong.length" label="{{ __('Kosong di semua jam yang dipilih') }}">
                            <option v-for="u in tambahUstadz.kosong" :key="u.id" :value="String(u.id)" v-text="u.label"></option>
                        </optgroup>
                        <optgroup v-if="tambahUstadz.bentrok.length" label="{{ __('Bentrok di sebagian jam (tetap bisa dipilih)') }}">
                            <option v-for="u in tambahUstadz.bentrok" :key="u.id" :value="String(u.id)" v-text="u.label"></option>
                        </optgroup>
                    </select></label>
                <label class="block"><span class="{{ $label }}">{{ __('Catatan') }}</span>
                    <input v-model="tambah.catatan" maxlength="255" class="{{ $input }}"></label>
            </div>

            {{-- Pratinjau: setiap hari × jam yang dipilih. Hilangkan centang = dilewati. --}}
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700" v-text="teks(@js(__('Akan ditambahkan (:jumlah)')), { jumlah: tambahJumlah })"></p>
                <div class="mt-1 max-h-60 overflow-y-auto rounded-xl ring-1 ring-slate-200 divide-y divide-slate-100">
                    <label v-for="b in tambahBaris" :key="b.kunci" class="flex items-start gap-2.5 px-3 py-2 text-sm cursor-pointer hover:bg-slate-50"
                        :class="{ 'bg-rose-50': b.pesan.length && !b.lewati, 'opacity-50': b.lewati }">
                        <input type="checkbox" class="mt-1 rounded text-emerald-600" :checked="!b.lewati" @change="pilihDi(tambah.lewati, b.kunci)">
                        <span class="min-w-0">
                            <b class="block text-slate-800" v-text="b.nama"></b>
                            <span v-for="(p, i) in b.pesan" :key="i" class="block text-xs font-semibold text-rose-600" v-text="p"></span>
                        </span>
                    </label>
                    <p v-if="!tambahBaris.length" class="px-3 py-6 text-center text-sm text-slate-400">{{ __('Pilih hari dan jam pelajaran dulu.') }}</p>
                </div>
            </div>
        </div>
        </template>

        {{-- ===== 2. Hapus Pelajaran: satu per satu (tong sampah) atau yang dicentang ===== --}}
        <template v-if="tabPengaturan === 'hapus'">
        <div class="space-y-3">
            <p class="text-sm text-slate-500">{{ __('Hapus satu per satu dengan tombol tong sampah, atau centang beberapa pelajaran lalu tekan tombol Hapus di bawah.') }}</p>
            @include('admin.akademik._jadwal-saringan', ['f' => 'hapus'])
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-700" v-text="teks(@js(__('Dicentang :pilih dari :jumlah')), { pilih: hapusTerpilih.length, jumlah: hapusCocok.length })"></p>
                    <div v-if="hapusCocok.length" class="flex gap-3 text-xs font-semibold">
                        <button type="button" class="text-emerald-700 hover:underline" @click="hapus.dicentang = hapusCocok.map((j) => j.id)">{{ __('Centang semua') }}</button>
                        <button type="button" class="text-slate-500 hover:underline" @click="hapus.dicentang = []">{{ __('Hapus centang') }}</button>
                    </div>
                </div>
                <div class="mt-1 max-h-80 overflow-y-auto rounded-xl ring-1 ring-slate-200 divide-y divide-slate-100">
                    <div v-for="j in hapusCocok" :key="j.id" class="flex items-start gap-2 px-3 py-2 text-sm hover:bg-slate-50" :class="{ 'bg-rose-50': hapus.dicentang.includes(j.id) }">
                        <label class="flex min-w-0 flex-1 cursor-pointer items-start gap-2.5">
                            <input type="checkbox" class="mt-1 rounded text-rose-600" :value="j.id" v-model="hapus.dicentang">
                            <span class="min-w-0">
                                <span class="block text-slate-800"><b v-text="namaSlot(j)"></b><span class="text-slate-500" v-text="' · ' + j.kelas"></span></span>
                                <span class="block text-xs text-slate-600" v-text="(j.kitab || @js(__('Tanpa kitab'))) + ' — ' + (j.ustadz || @js(__('Belum ada ustadz')))"></span>
                                <span v-if="pesanBentrok[j.id] || pesanCek[j.id]" class="block text-xs font-semibold" :class="pesanBentrok[j.id] ? 'text-rose-600' : 'text-amber-700'" v-text="pesanBentrok[j.id] || pesanCek[j.id]"></span>
                            </span>
                        </label>
                        <button type="button" @click="hapusSatu(j)" :disabled="menyimpan" title="{{ __('Hapus pelajaran ini') }}"
                            class="shrink-0 rounded-lg p-1.5 text-slate-400 hover:bg-rose-100 hover:text-rose-600 disabled:opacity-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                        </button>
                    </div>
                    <p v-if="!hapusCocok.length" class="px-3 py-6 text-center text-sm text-slate-400">{{ __('Tidak ada pelajaran yang cocok dengan saringan.') }}</p>
                </div>
            </div>
        </div>
        </template>

        {{-- ===== 3. Ganti Ustadz: satu atau banyak pelajaran sekaligus ===== --}}
        <template v-if="tabPengaturan === 'ganti'">
        <div class="space-y-3">
            <p class="text-sm text-slate-500">{{ __('Saring pelajarannya, centang yang mau diganti (satu atau banyak), lalu pilih ustadz baru. Bila ustadz baru sudah mengajar di jam yang sama, tetap bisa diganti tapi diberi tanda merah.') }}</p>
            @include('admin.akademik._jadwal-saringan', ['f' => 'ganti'])
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-700" v-text="teks(@js(__('Dicentang :pilih dari :jumlah')), { pilih: gantiTerpilih.length, jumlah: gantiCocok.length })"></p>
                    <div v-if="gantiCocok.length" class="flex gap-3 text-xs font-semibold">
                        <button type="button" class="text-emerald-700 hover:underline" @click="ganti.dicentang = gantiCocok.map((j) => j.id)">{{ __('Centang semua') }}</button>
                        <button type="button" class="text-slate-500 hover:underline" @click="ganti.dicentang = []">{{ __('Hapus centang') }}</button>
                    </div>
                </div>
                <div class="mt-1 max-h-72 overflow-y-auto rounded-xl ring-1 ring-slate-200 divide-y divide-slate-100">
                    <label v-for="j in gantiCocok" :key="j.id" class="flex items-start gap-2.5 px-3 py-2 text-sm cursor-pointer hover:bg-slate-50" :class="{ 'bg-rose-50': gantiPesan[j.id] }">
                        <input type="checkbox" class="mt-1 rounded text-emerald-600" :value="j.id" v-model="ganti.dicentang">
                        <span class="min-w-0">
                            <span class="block text-slate-800"><b v-text="namaSlot(j)"></b><span class="text-slate-500" v-text="' · ' + j.kelas"></span></span>
                            <span class="block text-xs text-slate-600" v-text="(j.kitab || @js(__('Tanpa kitab'))) + ' — ' + (j.ustadz || @js(__('Belum ada ustadz')))"></span>
                            <span v-if="gantiPesan[j.id]" class="block text-xs font-semibold text-rose-600" v-text="gantiPesan[j.id]"></span>
                        </span>
                    </label>
                    <p v-if="!gantiCocok.length" class="px-3 py-6 text-center text-sm text-slate-400">{{ __('Tidak ada pelajaran yang cocok dengan saringan.') }}</p>
                </div>
            </div>
            <label class="block"><span class="{{ $label }}">{{ __('Ustadz baru *') }}</span>
                <select v-model="ganti.ustadzBaru" class="{{ $input }}">
                    <option value="">{{ __('Pilih ustadz baru…') }}</option>
                    <option value="kosong">{{ __('— Kosongkan (belum ditentukan) —') }}</option>
                    <optgroup v-if="gantiUstadz.kosong.length" label="{{ __('Kosong di semua jam yang dicentang') }}">
                        <option v-for="u in gantiUstadz.kosong" :key="u.id" :value="String(u.id)" v-text="u.label"></option>
                    </optgroup>
                    <optgroup v-if="gantiUstadz.bentrok.length" label="{{ __('Bentrok di sebagian jam (tetap bisa dipilih)') }}">
                        <option v-for="u in gantiUstadz.bentrok" :key="u.id" :value="String(u.id)" v-text="u.label"></option>
                    </optgroup>
                </select></label>
        </div>
        </template>
    </div>

    {{-- Tombol bawah (selalu terlihat) --}}
    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 px-5 py-3 sm:px-6">
        <template v-if="tabPengaturan === 'tambah'">
            <p v-if="tambahAlasan" class="mr-auto text-xs font-semibold" :class="tambahMerah ? 'text-rose-600' : 'text-slate-500'" v-text="tambahAlasan"></p>
            <button type="button" @click="simpanTambah" :disabled="menyimpan || !tambah.kelas || !tambahJumlah"
                class="rounded-xl bg-[#0b332c] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#135347] disabled:opacity-50"
                v-text="teks(@js(__('Tambahkan :jumlah pelajaran')), { jumlah: tambahJumlah })"></button>
        </template>
        <template v-if="tabPengaturan === 'hapus'">
            <button type="button" @click="hapusYangDicentang" :disabled="menyimpan || !hapusTerpilih.length"
                class="rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-rose-700 disabled:opacity-50"
                v-text="teks(@js(__('Hapus :jumlah pelajaran')), { jumlah: hapusTerpilih.length })"></button>
        </template>
        <template v-if="tabPengaturan === 'ganti'">
            <p v-if="gantiAlasan" class="mr-auto text-xs font-semibold" :class="gantiMerah ? 'text-rose-600' : 'text-slate-500'" v-text="gantiAlasan"></p>
            <button type="button" @click="simpanGanti" :disabled="menyimpan || !gantiTerpilih.length || !ganti.ustadzBaru"
                class="rounded-xl bg-amber-500 px-5 py-2.5 text-sm font-bold text-white hover:bg-amber-600 disabled:opacity-50"
                v-text="teks(@js(__('Ganti ustadz di :jumlah pelajaran')), { jumlah: gantiTerpilih.length })"></button>
        </template>
        <button type="button" @click="tutupDialog" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50">{{ __('Tutup') }}</button>
    </div>
</div>
</dialog>
