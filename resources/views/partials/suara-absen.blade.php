{{--
    Suara pengumuman saat mencatat, dibacakan oleh browser (fitur bawaan HP/laptop):
      "Muhammad hadir" · "Muhammad terlambat 15 menit" · "Muhammad kembali tepat waktu" · dst.
    Dipakai di: absensi/partials/catat-kegiatan.blade.php (admin & asatid)
                admin/penilaian/perizinan.blade.php (Pindai Kembali & Sudah kembali)
    Tombol "Suara nyala / Suara mati" ada di halaman itu; pilihannya diingat per perangkat (localStorage "suara_absen").
    Bahasa suara mengikuti bahasa tampilan (Arab: nama Arab santri yang dibacakan, kalau ada).
--}}
@push('scripts')
<script>
window.suaraAbsen = {
    arab: document.documentElement.lang === 'ar',
    nyala() { try { return localStorage.getItem('suara_absen') !== 'mati'; } catch (e) { return true; } },
    atur(nyala) {
        try { localStorage.setItem('suara_absen', nyala ? 'nyala' : 'mati'); } catch (e) {}
        if (nyala) this.ucapkan(@js(__('Suara nyala')));
    },
    /** ucapkan(':nama hadir', santri) -> "muhammad hadir" */
    ucapkan(kalimat, santri, lama) {
        if (!kalimat || !window.speechSynthesis || !this.nyala()) return;
        const nama = (this.arab && santri?.arab) || santri?.nama || '';
        // huruf kecil semua, supaya nama berhuruf besar tidak dieja per huruf
        const teks = kalimat.replace(':nama', nama).replace(':lama', lama || '').trim().toLowerCase();
        const u = new SpeechSynthesisUtterance(teks);
        u.lang = this.arab ? 'ar-SA' : 'id-ID';
        // Utamakan suara laki-laki (urut dari yang paling bagus): Ardi (Edge, perlu internet), Andika (Windows); Arab: Hamed, Naayf
        const sebahasa = speechSynthesis.getVoices().filter((v) => (this.arab ? /^ar/i : /^(id|in)([-_]|$)/i).test(v.lang));
        const lakiLaki = ['Ardi', 'Andika', 'Hamed', 'Naayf'].map((n) => sebahasa.find((v) => v.name.includes(n))).find(Boolean);
        u.voice = lakiLaki || sebahasa[0] || null;
        // Perangkat ini tidak punya suara laki-laki (mis. HP): nada diturunkan supaya terdengar lebih berat
        if (!lakiLaki) u.pitch = 0.7;
        speechSynthesis.speak(u);
    },
};
// iPhone: suara baru boleh keluar setelah layar disentuh, jadi "pancing" sekali dengan ucapan kosong
document.addEventListener('click', () => window.speechSynthesis?.speak(new SpeechSynthesisUtterance('')), { once: true });
</script>
@endpush
