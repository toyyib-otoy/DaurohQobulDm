{{--
    Skrip jendela Pengaturan di Akademik > Jadwal Mengajar (templatenya: _jadwal-pengaturan.blade.php).
    Dipasang sebagai mixin aplikasi Vue halaman jadwal:   mixins: [JADWAL_PENGATURAN({ ...data dari halaman... })]
    Memakai data & metode milik halaman (jadwal.blade.php): jadwal, hari, waktu, menyimpan, pesanBentrok, pesanCek,
    teks(), namaSlot(), namaWaktu(), sudahKitab(), bukaDialog().

    Tiga menu, semuanya langsung tersimpan (fetch JSON) tanpa memuat ulang halaman:
      - Tambah Pelajaran : satu kelas + kitab + ustadz di banyak hari & jam sekaligus  -> POST admin.jadwal.store
      - Hapus Pelajaran  : satu per satu (tong sampah) atau yang dicentang             -> POST admin.jadwal.hapus-banyak
      - Ganti Ustadz     : satu atau banyak pelajaran sekaligus                         -> POST admin.jadwal.ganti-ustadz
    Bentrok / kelas dobel / melebihi frekuensi diberi tanda merah tapi TIDAK menghalangi simpan.
--}}
<script>
    window.JADWAL_PENGATURAN = function (D) {
        const T = {
            tanpaKitab: @js(__('Tanpa kitab')),
            dobel: @js(__('Kelas dobel: kelas ini sudah ada :kitab di jam ini')),
            bentrok: @js(__('Ustadz bentrok: sudah mengajar kelas :kelas di jam ini')),
            lebih: @js(__('Melebihi frekuensi: kitab ini menjadi :jumlah kali seminggu, batasnya :batas')),
            nJadwal: @js(__(':jumlah jadwal')),
            belumPunya: @js(__('belum punya jadwal')),
            bentrokJam: @js(__('bentrok :jumlah jam')),
            nonaktif: @js(__('nonaktif')),
            pilihKelas: @js(__('Pilih kelas dulu.')),
            pilihSlot: @js(__('Pilih minimal satu hari dan satu jam pelajaran.')),
            adaMerahSimpan: @js(__(':jumlah bertanda merah. Tetap bisa disimpan, nanti muncul di kotak eror.')),
            centangHapus: @js(__('Centang dulu pelajaran yang mau dihapus.')),
            centangGanti: @js(__('Centang dulu pelajaran yang mau diganti ustadznya.')),
            pilihUstadzBaru: @js(__('Pilih ustadz baru.')),
            gantiBentrok: @js(__('Bentrok: ustadz baru sudah mengajar kelas :kelas di jam ini')),
            gantiGanda: @js(__('Bentrok: ustadz baru akan mengajar dua kelas di jam ini')),
            yakinSatu: @js(__('Hapus pelajaran :pelajaran?')),
            yakinBanyak: @js(__('Hapus :jumlah pelajaran yang dicentang? Tidak bisa dibatalkan.')),
            yakinSemua: @js(__('SEMUA pelajaran bulan ini (:jumlah) akan dihapus. Tidak bisa dibatalkan. Yakin?')),
            gagalSimpan: @js(__('Gagal menyimpan. Muat ulang halaman lalu coba lagi.')),
            putus: @js(__('Tidak tersambung ke server. Coba lagi.')),
            adaMerah: @js(__(':jumlah pelajaran bertanda merah. Lihat kotak eror di atas halaman.')),
            tersimpanEror: @js(__('Tersimpan, tapi ada eror')),
        };
        const urutWaktu = (id) => (D.WAKTU.find((w) => w.id === id) || {}).urutan || 0;
        // Isi awal menu Tambah Pelajaran. lewati = "hari-jam" yang centangnya dihilangkan di daftar "Akan ditambahkan"
        const tambahKosong = (kelas) => ({ kelas: kelas ? String(kelas) : '', kitab: '', ustadz: '', catatan: '', hari: [], jam: [], lewati: [] });
        // Saringan menu Hapus / Ganti: kelas, ustadz ('0' = belum ada), kitab ('0' = tanpa kitab), hari, hanya yang bermasalah
        const saringanKosong = () => ({ kelas: '', ustadz: '', kitab: '', hari: '', eror: false });

        return {
            data() {
                return {
                    tabPengaturan: 'tambah', // 'tambah' | 'hapus' | 'ganti'
                    tambah: tambahKosong(D.KELAS_FILTER),
                    hapus: Object.assign(saringanKosong(), { dicentang: [] }),
                    ganti: Object.assign(saringanKosong(), { dicentang: [], ustadzBaru: '' }), // ustadzBaru: id, 'kosong', atau ''
                };
            },
            computed: {
                /* ----- 1. Tambah Pelajaran ----- */
                // Daftar "Akan ditambahkan": setiap hari × jam yang dipilih, dengan tanda merahnya
                tambahBaris() {
                    const t = this.tambah;
                    const kitab = t.kitab ? D.KITAB.find((k) => String(k.id) === t.kitab) : null;
                    let ke = kitab && t.kelas ? this.sudahKitab(kitab.id, t.kelas, null) : 0; // pelajaran ke berapa kitab ini di kelas ini
                    const hasil = [];
                    [...t.hari].sort((a, b) => a - b).forEach((h) => {
                        [...t.jam].sort((a, b) => urutWaktu(a) - urutWaktu(b)).forEach((w) => {
                            const kunci = h + '-' + w;
                            const lewati = t.lewati.includes(kunci);
                            const isi = this.jadwal.filter((x) => x.hari === h && x.waktu === w);
                            const pesan = [];
                            const dobel = t.kelas && isi.find((x) => String(x.kelas_id) === t.kelas);
                            if (dobel) pesan.push(this.teks(T.dobel, { kitab: dobel.kitab || T.tanpaKitab }));
                            const sibuk = t.ustadz ? isi.filter((x) => String(x.user_id) === t.ustadz) : [];
                            if (sibuk.length) pesan.push(this.teks(T.bentrok, { kelas: sibuk.map((x) => x.kelas).join(', ') }));
                            if (kitab && kitab.frekuensi && t.kelas && !lewati) {
                                ke++;
                                if (ke > kitab.frekuensi) pesan.push(this.teks(T.lebih, { jumlah: ke, batas: kitab.frekuensi }));
                            }
                            hasil.push({ kunci, hari: h, waktu: w, lewati, pesan, nama: D.HARI[h] + ', ' + this.namaWaktu(w) });
                        });
                    });
                    return hasil;
                },
                tambahKunci() {
                    return this.tambahBaris.map((b) => b.kunci).join(',');
                },
                tambahJumlah() {
                    return this.tambahBaris.filter((b) => !b.lewati).length;
                },
                tambahMerah() {
                    return this.tambahBaris.filter((b) => !b.lewati && b.pesan.length).length;
                },
                tambahUstadz() {
                    return this.pilihanUstadz(this.tambahBaris.filter((b) => !b.lewati), new Set());
                },
                // Keterangan di samping tombol Tambahkan ('' = tidak ada)
                tambahAlasan() {
                    if (!this.tambah.kelas) return T.pilihKelas;
                    if (!this.tambahJumlah) return T.pilihSlot;
                    if (this.tambahMerah) return this.teks(T.adaMerahSimpan, { jumlah: this.tambahMerah });
                    return '';
                },

                /* ----- Saringan Hapus & Ganti ----- */
                // Pilihan saringan: kelas / ustadz / kitab yang ada di jadwal bulan ini (+ yang sedang dipilih)
                pilihanSaring() {
                    const kelas = {};
                    const ustadz = {};
                    const kitab = {};
                    this.jadwal.forEach((j) => {
                        kelas[j.kelas_id] = true;
                        if (j.user_id) {
                            if (!ustadz[j.user_id]) ustadz[j.user_id] = { id: j.user_id, nama: j.ustadz || '?', jumlah: 0 };
                            ustadz[j.user_id].jumlah++;
                        }
                        if (j.kitab_id) kitab[j.kitab_id] = { id: j.kitab_id, nama: j.kitab || '?' };
                    });
                    // Pilihan yang sedang dipakai saringan tetap ada walaupun pelajarannya sudah habis (mis. setelah diganti)
                    [this.hapus, this.ganti].forEach((s) => {
                        if (s.kelas) kelas[s.kelas] = true;
                        if (s.ustadz && s.ustadz !== '0' && !ustadz[s.ustadz]) {
                            const u = D.USTADZ.find((x) => String(x.id) === s.ustadz);
                            ustadz[s.ustadz] = { id: Number(s.ustadz), nama: u ? u.nama : '?', jumlah: 0 };
                        }
                        if (s.kitab && s.kitab !== '0' && !kitab[s.kitab]) {
                            const k = D.KITAB.find((x) => String(x.id) === s.kitab);
                            kitab[s.kitab] = { id: Number(s.kitab), nama: k ? k.nama : '?' };
                        }
                    });
                    const abjad = (a, b) => String(a.nama).localeCompare(String(b.nama));
                    return {
                        kelas: D.KELAS.filter((k) => kelas[k.id]),
                        ustadz: Object.values(ustadz).sort(abjad),
                        kitab: Object.values(kitab).sort(abjad),
                    };
                },

                /* ----- 2. Hapus Pelajaran ----- */
                hapusCocok() {
                    return this.saring(this.hapus);
                },
                // Hanya yang terlihat (cocok saringan) DAN dicentang yang dihapus
                hapusTerpilih() {
                    return this.hapusCocok.filter((j) => this.hapus.dicentang.includes(j.id));
                },

                /* ----- 3. Ganti Ustadz ----- */
                gantiCocok() {
                    return this.saring(this.ganti);
                },
                gantiKunci() {
                    return this.gantiCocok.map((j) => j.id).join(',');
                },
                gantiTerpilih() {
                    return this.gantiCocok.filter((j) => this.ganti.dicentang.includes(j.id));
                },
                // { idJadwal: 'pesan' } -> pelajaran yang jadi bentrok bila ustadznya diganti dengan ustadz baru
                gantiPesan() {
                    const baru = this.ganti.ustadzBaru;
                    const pesan = {};
                    if (!baru || baru === 'kosong') return pesan;
                    const dipilih = new Set(this.gantiTerpilih.map((j) => j.id));
                    const perSlot = {};
                    this.gantiTerpilih.forEach((j) => { perSlot[j.hari + '-' + j.waktu] = (perSlot[j.hari + '-' + j.waktu] || 0) + 1; });
                    this.gantiTerpilih.forEach((j) => {
                        const lain = this.jadwal.find((x) => !dipilih.has(x.id) && x.hari === j.hari && x.waktu === j.waktu && String(x.user_id) === baru);
                        if (lain) pesan[j.id] = this.teks(T.gantiBentrok, { kelas: lain.kelas });
                        else if (perSlot[j.hari + '-' + j.waktu] > 1) pesan[j.id] = T.gantiGanda;
                    });
                    return pesan;
                },
                gantiMerah() {
                    return Object.keys(this.gantiPesan).length;
                },
                gantiUstadz() {
                    return this.pilihanUstadz(this.gantiTerpilih, new Set(this.gantiTerpilih.map((j) => j.id)));
                },
                gantiAlasan() {
                    if (!this.gantiTerpilih.length) return T.centangGanti;
                    if (!this.ganti.ustadzBaru) return T.pilihUstadzBaru;
                    if (this.gantiMerah) return this.teks(T.adaMerahSimpan, { jumlah: this.gantiMerah });
                    return '';
                },
            },
            watch: {
                // Hari / jam dikurangi: centang "dilewati" milik hari & jam yang sudah tidak dipilih dibuang
                tambahKunci(kunci) {
                    const ada = kunci.split(',');
                    this.tambah.lewati = this.tambah.lewati.filter((k) => ada.includes(k));
                },
                // Ganti Ustadz: saringan berubah -> semua pelajaran yang cocok langsung dicentang
                // (tanpa saringan apa pun tidak ada yang dicentang, supaya tidak mengganti seluruh jadwal tanpa sengaja)
                gantiKunci: {
                    immediate: true,
                    handler() {
                        const g = this.ganti;
                        const adaSaringan = g.kelas || g.ustadz || g.kitab || g.hari || g.eror;
                        g.dicentang = adaSaringan ? this.gantiCocok.map((j) => j.id) : [];
                    },
                },
            },
            methods: {
                // Buka jendela Pengaturan. tab: 'tambah' | 'hapus' | 'ganti' (kosong = tab terakhir).
                // isi: Tambah -> { hari: [..], jam: [..] } (dari tombol "+" di grid). Hapus/Ganti -> isi saringan, mis. { ustadz: '0' }
                bukaPengaturan(tab, isi) {
                    if (tab) this.tabPengaturan = tab;
                    if (isi && this.tabPengaturan === 'tambah') {
                        // kelas = kelas yang sedang dibuka di halaman, atau pilihan terakhir
                        this.tambah = Object.assign(tambahKosong(D.KELAS_FILTER || this.tambah.kelas), { hari: isi.hari || [], jam: isi.jam || [] });
                    } else if (isi) {
                        Object.assign(this[this.tabPengaturan], saringanKosong(), isi);
                    }
                    this.bukaDialog('dialog-pengaturan');
                },
                // Klik pilihan (hari, jam, atau centang "dilewati"): belum ada -> masuk, sudah ada -> keluar
                pilihDi(daftar, nilai) {
                    const i = daftar.indexOf(nilai);
                    if (i >= 0) daftar.splice(i, 1);
                    else daftar.push(nilai);
                },
                semuaHari() {
                    this.tambah.hari = Object.keys(D.HARI).map(Number);
                },
                semuaJam() {
                    this.tambah.jam = D.WAKTU.map((w) => w.id);
                },
                // Pelajaran yang cocok dengan saringan s, urut hari -> jam -> kelas
                saring(s) {
                    const sama = (nilai, pilih) => pilih === '' || String(nilai || 0) === pilih;
                    return this.jadwal
                        .filter((j) => sama(j.kelas_id, s.kelas) && sama(j.user_id, s.ustadz) && sama(j.kitab_id, s.kitab) && sama(j.hari, s.hari)
                            && (!s.eror || !j.user_id || this.pesanBentrok[j.id] || this.pesanCek[j.id]))
                        .sort(D.urutJadwal);
                },
                // Pilihan ustadz untuk sekumpulan hari & jam: { kosong: [...], bentrok: [...] }, tiap item { id, label }.
                // baris: [{ hari, waktu }]. kecuali: id pelajaran yang tidak dihitung (pelajaran yang ustadznya sedang diganti)
                pilihanUstadz(baris, kecuali) {
                    const sibuk = {};  // "hari-jam" -> { idUstadz: true }
                    const jumlah = {}; // idUstadz -> banyak jadwal bulan ini
                    this.jadwal.forEach((x) => {
                        if (!x.user_id) return;
                        jumlah[x.user_id] = (jumlah[x.user_id] || 0) + 1;
                        if (kecuali.has(x.id)) return;
                        const k = x.hari + '-' + x.waktu;
                        if (!sibuk[k]) sibuk[k] = {};
                        sibuk[k][x.user_id] = true;
                    });
                    // Dua pelajaran di hari & jam yang sama -> satu ustadz pasti bentrok di jam itu
                    const ganda = {};
                    baris.forEach((b) => { ganda[b.hari + '-' + b.waktu] = (ganda[b.hari + '-' + b.waktu] || 0) + 1; });
                    const hasil = { kosong: [], bentrok: [] };
                    D.USTADZ.forEach((u) => {
                        const n = baris.filter((b) => {
                            const k = b.hari + '-' + b.waktu;
                            return (sibuk[k] && sibuk[k][u.id]) || ganda[k] > 1;
                        }).length;
                        let label = u.nama + ' — ' + (jumlah[u.id] ? this.teks(T.nJadwal, { jumlah: jumlah[u.id] }) : T.belumPunya);
                        if (n) label += ' · ' + this.teks(T.bentrokJam, { jumlah: n });
                        if (!u.aktif) label += ' · ' + T.nonaktif;
                        (n ? hasil.bentrok : hasil.kosong).push({ id: u.id, label });
                    });
                    return hasil;
                },
                // Kirim ke server (JSON). Hasil: jawaban server, atau null bila gagal (pesan gagal sudah ditampilkan).
                async kirimPengaturan(alamat, isi) {
                    this.menyimpan = true;
                    try {
                        const res = await fetch(alamat, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': D.CSRF },
                            body: JSON.stringify(Object.assign({ bulan_ajaran_id: D.BULAN }, isi)),
                        });
                        const hasil = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            notifikasi.gagal(hasil.errors ? Object.values(hasil.errors)[0][0] : (hasil.message || T.gagalSimpan));
                            return null;
                        }
                        return hasil;
                    } catch (err) {
                        notifikasi.gagal(T.putus);
                        return null;
                    } finally {
                        this.menyimpan = false;
                    }
                },
                // Pesan berhasil; bila ada pelajaran yang baru disimpan bertanda merah, beri peringatan juga
                beriTahu(pesan, ids) {
                    notifikasi.sukses(pesan);
                    const merah = ids.filter((id) => this.pesanBentrok[id]).length;
                    if (merah) notifikasi.peringatan(this.teks(T.adaMerah, { jumlah: merah }), T.tersimpanEror);
                },

                /* ----- 1. Tambah Pelajaran ----- */
                async simpanTambah() {
                    const t = this.tambah;
                    if (!t.kelas) { notifikasi.gagal(T.pilihKelas); return; }
                    if (!this.tambahJumlah) { notifikasi.gagal(T.pilihSlot); return; }
                    const hasil = await this.kirimPengaturan(D.ALAMAT.tambah, {
                        kelas_id: Number(t.kelas),
                        kitab_id: t.kitab ? Number(t.kitab) : null,
                        user_id: t.ustadz ? Number(t.ustadz) : null,
                        catatan: t.catatan || null,
                        slot: this.tambahBaris.filter((b) => !b.lewati).map((b) => ({ hari: b.hari, waktu: b.waktu })),
                    });
                    if (!hasil) return;
                    this.jadwal.push(...hasil.baris);
                    this.beriTahu(hasil.pesan, hasil.baris.map((b) => b.id));
                    // Siap menambah pelajaran berikutnya untuk kelas yang sama
                    this.tambah = tambahKosong(t.kelas);
                },

                /* ----- 2. Hapus Pelajaran ----- */
                // Hasil: true bila berhasil
                async hapusJadwal(ids) {
                    const hasil = await this.kirimPengaturan(D.ALAMAT.hapus, { ids });
                    if (!hasil) return false;
                    const hilang = new Set(hasil.ids);
                    this.jadwal = this.jadwal.filter((j) => !hilang.has(j.id));
                    this.hapus.dicentang = this.hapus.dicentang.filter((id) => !hilang.has(id));
                    notifikasi.sukses(hasil.pesan);
                    return true;
                },
                async hapusSatu(j) {
                    if (!confirm(this.teks(T.yakinSatu, { pelajaran: (j.kitab || T.tanpaKitab) + ' · ' + j.kelas + ' · ' + this.namaSlot(j) }))) return;
                    await this.hapusJadwal([j.id]);
                },
                async hapusYangDicentang() {
                    const ids = this.hapusTerpilih.map((j) => j.id);
                    if (!ids.length) { notifikasi.gagal(T.centangHapus); return; }
                    const kalimat = ids.length === this.jadwal.length ? T.yakinSemua : T.yakinBanyak;
                    if (!confirm(this.teks(kalimat, { jumlah: ids.length }))) return;
                    await this.hapusJadwal(ids);
                },

                /* ----- 3. Ganti Ustadz ----- */
                async simpanGanti() {
                    const g = this.ganti;
                    const ids = this.gantiTerpilih.map((j) => j.id);
                    if (!ids.length) { notifikasi.gagal(T.centangGanti); return; }
                    if (!g.ustadzBaru) { notifikasi.gagal(T.pilihUstadzBaru); return; }
                    const hasil = await this.kirimPengaturan(D.ALAMAT.ganti, { ids, user_id: g.ustadzBaru === 'kosong' ? null : Number(g.ustadzBaru) });
                    if (!hasil) return;
                    // Data pelajaran diperbarui dari jawaban server (nama ustadz, inisial, status akun)
                    hasil.baris.forEach((b) => {
                        const lama = this.jadwal.find((j) => j.id === b.id);
                        if (lama) Object.assign(lama, b);
                    });
                    this.beriTahu(hasil.pesan, ids);
                    g.ustadzBaru = '';
                },
            },
        };
    };
</script>
