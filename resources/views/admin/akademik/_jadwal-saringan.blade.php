{{--
    Saringan daftar pelajaran di jendela Pengaturan (menu Hapus Pelajaran & Ganti Ustadz).
    $f = nama data Vue yang diisi: 'hapus' atau 'ganti'. Pilihan saringan dari computed pilihanSaring (_jadwal-pengaturan-skrip).
--}}
<div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
    <label class="block"><span class="{{ $label }}">{{ __('Kelas') }}</span>
        <select v-model="{{ $f }}.kelas" class="{{ $input }}">
            <option value="">{{ __('Semua kelas') }}</option>
            <option v-for="k in pilihanSaring.kelas" :key="k.id" :value="String(k.id)" v-text="k.nama"></option>
        </select></label>
    <label class="block"><span class="{{ $label }}">{{ __('Ustadz') }}</span>
        <select v-model="{{ $f }}.ustadz" class="{{ $input }}">
            <option value="">{{ __('Semua ustadz') }}</option>
            <option value="0">{{ __('Belum ada ustadz') }}</option>
            <option v-for="u in pilihanSaring.ustadz" :key="u.id" :value="String(u.id)" v-text="u.nama + ' (' + u.jumlah + ')'"></option>
        </select></label>
    <label class="block"><span class="{{ $label }}">{{ __('Kitab') }}</span>
        <select v-model="{{ $f }}.kitab" class="{{ $input }}">
            <option value="">{{ __('Semua kitab') }}</option>
            <option value="0">{{ __('Tanpa kitab') }}</option>
            <option v-for="k in pilihanSaring.kitab" :key="k.id" :value="String(k.id)" v-text="k.nama"></option>
        </select></label>
    <label class="block"><span class="{{ $label }}">{{ __('Hari') }}</span>
        <select v-model="{{ $f }}.hari" class="{{ $input }}">
            <option value="">{{ __('Semua hari') }}</option>
            <option v-for="(nama, no) in hari" :key="no" :value="String(no)" v-text="nama"></option>
        </select></label>
</div>
<label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
    <input type="checkbox" v-model="{{ $f }}.eror" class="h-4 w-4 accent-rose-600">
    {{ __('Hanya yang bermasalah (tanda merah / kuning, termasuk yang belum ada ustadz)') }}
</label>
