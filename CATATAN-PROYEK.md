# Catatan Proyek Dauroh Qobul

Ringkasan hal penting dari percakapan dengan Claude (sampai 4 November 2026), supaya tetap ada walaupun riwayat chat dihapus.

---

## 1. Aturan kerja

- **Tampilan memakai Tailwind CSS**: kelas Tailwind langsung di file Blade. Warna dan font diatur di `resources/css/app.css`.
- **Interaksi memakai Vue 3**: template Vue ditulis langsung di file Blade, memakai `window.Vue` dari `resources/js/app.js`.
- **Setiap perubahan ditunjukkan dulu**: kode **sebelum** dan **sesudah**, nama file dan barisnya, lalu menunggu persetujuan sebelum dipasang.
- **Tulisan baru di tampilan selalu dibungkus `__('...')`**, supaya bisa diterjemahkan di **Pengaturan → Bahasa**.
  - Di HTML: `{{ __('Data Santri') }}`
  - Di Vue/JavaScript: `@js(__('Data Santri'))`
- **Sebelum naik ke server:** jalankan `npm run build` untuk mengecek tampilan Vue. Kalau ada migrasi baru, uji juga `php artisan migrate` dan `php artisan sesi:migrate` di MySQL lokal.

---

## 2. Cara kirim ke server (daurohqobul.com)

1. Commit perubahan:
   ```bash
   git add -A
   ```
   ```bash
   git commit -m "pesan perubahan"
   ```
2. Jalankan **`deploy.bat`**. Script ini otomatis:
   - mengirim ke branch `main`;
   - menarik kode di server;
   - menjalankan `npm run build`, `migrate`, `sesi:migrate`, dan `storage:link`;
   - membersihkan cache.
3. Pastikan di akhir muncul ✅ **"Deployment Finished"**.

**Paket PHP (composer).** Laptop memakai PHP 8.5, server PHP 8.4, dan server memasang paket tanpa mengecek versi PHP (`--ignore-platform-reqs` di `Dockerfile`).
- Karena itu `composer.json` punya `"config": { "platform": { "php": "8.4.1" } }`. **Jangan dihapus:** dengan ini `composer update` / `composer require` di laptop hanya memilih versi paket yang jalan di server. Angkanya dinaikkan hanya kalau `Dockerfile` pindah ke PHP yang lebih baru.
- Cek celah keamanan paket: `composer audit --locked --no-dev`.

**Melihat error di server.** Server memakai Docker, bukan cPanel. Jalankan dari **Git Bash** di laptop:
```bash
cd /d/laragon/www/DaurohQobulDm
```
```bash
source .deploy.conf && ssh $DEPLOY_USER@$DEPLOY_HOST "cd $DEPLOY_PATH && echo '$DEPLOY_SUDO_PASS' | sudo -S docker exec daurohqobuldm-app sh -c 'grep -n \"\.ERROR\" storage/logs/laravel.log | tail -n 8'"
```
Kalau awal barisnya `PS D:\laragon\...`, berarti perintah berjalan di **laptop**, bukan di server.

---

## 3. Fitur yang sudah dibuat

### Bahasa Arab dan tampilan kanan-ke-kiri
- **Tombol bahasa** di header admin, asatid, dan peserta (Indonesia ⇄ العربية). Saat bahasa Arab dipilih, tampilan berbalik kanan-ke-kiri (`dir="rtl"`).
- **Pengaturan → Bahasa**: daftar semua tulisan bahasa Indonesia per halaman (sekitar 2.258 tulisan). Kolom Arab diisi sendiri.
  - Kolom yang kosong tetap tampil dalam bahasa Indonesia. File `lang/ar.json` tidak dipakai lagi.
  - Terjemahan disimpan di tabel `terjemahan` (database utama, berlaku untuk semua sesi).
  - Tulisan yang berisi `:nama`, `:jumlah`, dan sejenisnya: tulis kata itu persis sama di terjemahan Arab.
  - Usulan terjemahan ada di `lang/usulan-ar.json` (2026-11-07: semua tulisan sudah punya usulan, termasuk fitur Penilaian, Nilai Harian, Pergantian Pelajaran, Pengingat). Usulan baru dipakai setelah admin menyalakan "Pakai semua usulan" lalu Simpan per halaman.
  - Usulan 2026-12-22: semua tulisan punya usulan lagi (4.002 tulisan, termasuk lonceng, Aktivitas Pengguna, pesan berhasil/gagal, dan pesan isian). Tulisan baru di kode dibungkus `__('…')` supaya muncul di sini; database tetap menyimpan bahasa Indonesia, terjemahannya dibuat saat ditampilkan (contoh: `AktivitasPengguna::aksiTampil()`). Kalau isi `lang/usulan-ar.json` dibetulkan, terjemahan yang sudah tersimpan tidak ikut berubah: nyalakan lagi "Pakai semua usulan" lalu Simpan di halaman itu.
  - Tombol **Simpan semua usulan** (2026-12-22), di kartu "Semua halaman sekaligus" di atas pilihan halaman: sekali tekan mengisi semua tulisan yang masih kosong di semua halaman. Terjemahan yang sudah tersimpan tidak diubah, kecuali kotak "Ganti juga …" dicentang. Kode: `PengaturanController::simpanSemuaUsulan`, `Terjemahan::simpanBanyak`, rute `admin.pengaturan.bahasa.semua`. Tekan sekali di laptop dan sekali di server (databasenya berbeda).
  - Kelompok halaman baru: "Admin — Penilaian", "Asatid — Penilaian"; panel Pergantian Pelajaran ikut "Admin — Dasbor"; pengingat pelajaran ikut "Asatid — Header & kerangka". Nama 6 penilaian Nilai Harian dibaca dari `NilaiHarian::ASPEK` (`TeksTampilan::dariKode`).
- **File penting:**
  - `app/Support/TeksTampilan.php`: pemindai tulisan dan pengelompokan halaman (daftar `HALAMAN`).
  - `app/Support/PemuatTerjemahan.php`, `app/Models/Terjemahan.php`
  - `resources/views/admin/pengaturan/tab-bahasa.blade.php`
  - `resources/views/partials/font-arab.blade.php`: aturan tampilan kanan-ke-kiri.

### Font Arab: Amiri (gaya kitab)
- **Berlaku untuk:** semua huruf Arab, memakai Amiri dari paket npm `@fontsource/amiri`. Huruf Latin tetap Plus Jakarta Sans.
- **Mengubah ukurannya:** di `resources/css/app.css`, cari `size-adjust: 125%;` (ada 2), ubah angkanya, lalu jalankan `npm run build`.

### Password
- **Ganti password sendiri** untuk asatid dan peserta, lewat kartu atau menu **Ganti Password** di dasbor masing-masing. Password lama wajib benar.
- **Reset password oleh admin**: password baru **diketik admin sendiri**, lalu dikirim otomatis ke WhatsApp. Tersedia di:
  - detail **Data Asatid**;
  - detail **Data Admin** (khusus Super Admin);
  - detail **Santri**.
- **File penting:**
  - `app/Support/ResetPasswordAkun.php`, `app/Models/Concerns/ResetPasswordAkun.php`
  - `app/Support/GantiPasswordSendiri.php`
  - `resources/views/partials/form-password-baru.blade.php`, `partials/reset-password-akun.blade.php`, `partials/ganti-password.blade.php`
- **Template WhatsApp:** "Reset password asatid" dan "Reset password admin" di **Pengaturan → Pesan**.

### Data Admin: Edit Data
- **Tombol Edit Data** di detail Data Admin (khusus Super Admin). Bisa mengubah nama, nama Arab, nomor WhatsApp, alamat, foto, email, dan password.

### Tombol Edit di menu admin (2026-11-14)
- **Laporan Absensi > detail**: tombol **Ubah kehadiran** → tiap santri pilih H/T/S/I/A → **Simpan perubahan** (form biasa, `PUT admin.laporan-absensi.update`, `LaporanAbsensiController@update`; hanya baris milik absensi itu). Terlambat/Alfa otomatis ikut Catatan > Pelanggaran.
- **Penilaian > Catatan**: tombol ✏️ (hanya catatan tulisan asatid) → jenis, isi, tanggal, jam (`PUT admin.penilaian.catatan.ubah`, `PenilaianController@ubah`).
- **Nilai Harian**: tombol ✏️ → 6 nilai, batas dari `NilaiHarian::ASPEK` (`PUT admin.penilaian.nilai-harian.ubah`, `ubahNilaiHarian`).
- **Penilaian Dakwah**: ✏️ memakai jendela Beri Nilai (`ubahId`), `PUT admin.penilaian.dakwah.nilai.ubah`. Cek isian bersama di `isianNilai()`; nama nilai/waktu lama tetap boleh walau pilihannya sudah dihapus.
- **Perizinan**: ✏️ memakai jendela Beri Izin (`ubahId`), `PUT admin.penilaian.perizinan.ubah`. Cek isian bersama di `isianIzin()`; waktu kembali tidak diubah di sini (tetap lewat "Ubah kembali"); mulai tidak boleh setelah waktu kembali.
- Penilai/pemberi izin awal tetap tercatat. Tidak ada migrasi baru.

### Halaman "Dalam masa pembuatan" (2026-11-14)
- Menu admin yang halamannya belum dibuat membuka satu halaman umum `admin/dalam-pembuatan.blade.php` (header + kartu "Dalam masa pembuatan" + tombol Kembali ke Dashboard). Judul, kelompok & ikon otomatis dari `MenuAdmin`.
- **Izin role untuk rute baru (2026-12-22):** `MenuAdmin::boleh()` mencocokkan nama rute dengan pola `active` tiap menu. Rute `admin.*` yang tidak cocok dengan menu mana pun dianggap boleh untuk SEMUA admin, jadi rute baru harus bernama di bawah pola menunya, atau polanya ditambahkan di `MenuAdmin`. Rute nilai (`penilaian.isi|nilai-*|ujian*|soal-ujian`) ikut "Kelas & Pelajaran"; `kelulusan.*` ikut "Laporan Kelulusan".
- Daftarnya di `App\Support\HalamanDalamPembuatan::DAFTAR` (nama rute => alamat); rutenya dibuat otomatis di `routes/web.php` (grup admin). Sekarang: Biaya Pendidikan, Pembayaran Santri, Laporan Akademik, Laporan Keuangan, Fitur Unggulan, Kurikulum Terintegrasi.
- **Kalau halaman aslinya sudah dibuat:** hapus barisnya dari DAFTAR, lalu buat rute aslinya dengan NAMA yang sama (mis. `admin.biaya-pendidikan.index`), supaya menu & izin Role tetap jalan.
- Menu asatid & peserta semuanya sudah punya halaman (lencana kartu Penilaian di beranda asatid sekarang "Nilai & catatan").

### Admin versi HP (layout)
- **Cara kerja:** dilihat dari **lebar layar**. Di bawah 1024px (`lg`), sidebar disembunyikan, bilah atas jadi hijau tua ringkas (tombol kembali + judul halaman), dan muncul menu bawah: Beranda, PSB, Santri, Pesan, Menu.
- **Tombol Menu** membuka lembar berisi semua menu sesuai izin role, Lihat Website, dan Keluar.
- **File penting:** `resources/views/layouts/admin.blade.php`, `resources/views/partials/menu-bawah-admin.blade.php`.
- Dashboard tetap punya file HP sendiri (`admin/dashboard-hp.blade.php`).
- **Tabel jadi kartu (pola):** di atas tabel ada blok `lg:hidden` berisi kartu per baris; tabelnya diberi `hidden lg:block`. Tombol di kartu memakai aksi/handler yang sama dengan tabel. Dipakai di Data Masuk, Data Santri, Buku Kas, Kelulusan, Laporan Absensi, Master Data, Daftar User.
- **Jadwal Mengajar di HP:** pilihan hari (bisa digeser) + daftar jam pelajaran hari itu. Ketuk jam kosong = Pengaturan › Tambah Pelajaran. Hapus lewat Pengaturan › Hapus Pelajaran (bisa di HP); geser kartu hanya di laptop.
- **Aturan grid untuk HP:** grid satu kolom tulis `grid grid-cols-1 md:grid-cols-2` (bukan `grid md:grid-cols-2`), supaya teks panjang (email) tidak mendorong kotak lebih lebar dari layar.
- Bilah simpan & toast yang menempel di bawah dinaikkan di HP (`bottom-24 lg:bottom-…`) agar tidak tertutup menu bawah.

### Sidebar admin bisa digeser lebarnya (2026-12-18)
- **Cara pakai (laptop):** arahkan mouse ke tepi kanan sidebar (kursor ↔), tarik ke kiri/kanan. Lebar 200–400 px, awal 260 px. Ditarik sampai lebih kecil dari 140 px = sidebar ditutup (ikon saja). Klik dua kali di tepi = kembali 260 px. Mode bahasa Arab: tepi kiri, arah dibalik.
- **Diingat** per browser lewat cookie `sidebar_lebar` (dan `sidebar_tertutup` untuk buka/tutup). Kedua cookie ditulis JavaScript, jadi didaftarkan di `encryptCookies(except: [...])` di `bootstrap/app.php`. Kalau tidak, server tidak bisa membacanya dan lebar kembali ke awal setiap pindah halaman.
- **File:** `resources/views/layouts/admin.blade.php`.
  - Batas lebar ada di `$batasSidebar` (bagian `@php` sidebar).
  - Lebar dipasang lewat variabel CSS `--lebar-sidebar` (kelas `w-(--lebar-sidebar)`).
  - Pegangan geser = `<div role="separator">` di akhir `<aside>`.
  - Logika ada di metode Vue `mulaiGeser` / `saatGeser` / `selesaiGeser` / `lebarAwal`.
- Lebar 5rem saat sidebar tertutup ada di `<style>` layout. Aturan itu mengalahkan lebar hasil geser karena berada di luar lapisan Tailwind. Jangan dipindah ke kelas Tailwind.

### Pencarian nama santri: Latin + tulisan Arab (2026-12-18)
- **Semua kotak cari santri** (admin & ustadz) mencari di nama Latin, **nama Arab**, dan nomor pendaftaran. Beberapa halaman juga mencari kelas, kitab, atau catatan.
- **Tulisan Arab boleh diketik beda:**
  - harakat, tatwil, spasi, dan tanda tak terlihat (mis. ikut tersalin dari WhatsApp) diabaikan;
  - أ إ آ ٱ = ا, ة = ه, ى ی ئ = ي, ؤ = و, ک = ك;
  - angka Arab/Persia = angka biasa;
  - huruf besar/kecil Latin tidak berpengaruh.
- **Aturannya ada di 2 tempat dan harus sama.** Kalau diubah, ubah keduanya:
  - di layar (Vue): `window.cocokCari(kata, nama, arab, nomor, ...)` dan `window.rapikanCari(teks)` di `resources/js/app.js`;
  - di server: `App\Support\TeksCari` (`TeksCari::cocok($kata, [$nama, $arab, ...])`, `TeksCari::rapikan($teks)`).
- **Kotak cari santri yang baru wajib memakai aturan ini**, jangan `toLowerCase().includes()` atau `LIKE` biasa.
  - MySQL `LIKE` (collation `utf8mb4_unicode_ci`) TIDAK menyamakan harakat, hamzah, ة/ه, ى/ي, atau spasi.
  - Karena itu pencarian lewat server memakai scope `PendaftaranSiswa::cari($kata, $kolom)`: id + kolom yang dicari diambil dulu, disaring dengan TeksCari, lalu `whereKey`.
  - Kolom bawaannya: nama, nama Arab, nomor, nama wali (dipakai Data Masuk admin).
  - Daftar Peserta ustadz & Kotak Pesan memakai `['nama_lengkap', 'nama_lengkap_arab', 'nomor_pendaftaran']`, tanpa nama wali.
- **Halaman yang memakai aturan ini:**
  - Lewat server: Data Masuk, Daftar Peserta ustadz, Kotak Pesan (tab Siswa), tabel peserta Laporan Absensi, Ekspor Data Santri.
  - Di layar, admin: Data Santri, Kartu QR, Daftar User, Kelulusan, Hafalan, Munaqosah, Laporan (Absensi detail, Dakwah, Kelulusan, Nilai), Penilaian (Catatan, Dakwah, Kelas & Pelajaran: Harian/Lisan/Ujian, Perizinan), catat Absensi Kegiatan.
  - Di layar, ustadz: catat Absensi Kegiatan, Hafalan, Catatan, Ujian Lisan, Nilai Ujian.
- **Batasan:**
  - Tidak ada alih huruf: ketik "Ahmad" tidak menemukan أحمد, dan sebaliknya.
  - Santri tanpa nama Arab hanya ketemu lewat nama Latin atau nomor.
  - Pencarian nama **ustadz/admin** (Data Asatid, Data Admin, tab Asatid di Kotak Pesan) belum memakai aturan ini.

### Absensi kegiatan bersama (dibuat admin)
- **Admin > Akademik > Absensi Kegiatan** (`Admin/AbsensiKegiatanController`, view `admin/akademik/absensi-kegiatan`): buat (nama dari Master Data > Jenis Kegiatan + tanggal + jam mulai/terlambat/alfa + cara absen), Aktifkan/Nonaktifkan, Tutup (yang belum tercatat = Alfa), Ubah, Hapus. Terlihat siapa saja asatid yang mencatat.
- **Asatid > Absensi > Kegiatan**: daftar kegiatan aktif dari admin; SEMUA asatid bisa mencatat di kegiatan yang sama. Halaman catat memperbarui diri tiap 10 detik (`absensi.kegiatan.status`). Asatid tidak lagi membuat kegiatan sendiri.
- Migrasi `2026_11_13_100000_absensi_kegiatan_dari_admin`: `absensi.dari_admin`, `absensi.aktif`, `absensi_detail.dicatat_oleh` (perlu `migrate` + `sesi:migrate`).

- **Tutup otomatis (2026-11-06):** begitu tanggal + batas alfa lewat (jam WIB), absensi kegiatan tertutup sendiri dan yang belum tercatat = Alfa (`Absensi::tutupKalauLewat()` / `tutupYangLewat()`, dipanggil saat halaman absensi / laporan dibuka; tanpa cron).

### Penilaian (2026-11-06)
- **Admin > PENILAIAN**: Kelas & Pelajaran (`admin/penilaian/kelas`, 3 tombol: Nilai Harian · Ujian Lisan · Ujian) dan **Catatan** (`admin/penilaian/catatan`, `Admin/PenilaianController`): tombol Semua · Pencapaian · Pelanggaran, ringkasan, rekap per santri, semua catatan (saring + hapus).
- **Asatid > Penilaian** (`Asatid/PenilaianController`, view `asatid/penilaian/*`): kartu Nilai Harian/Ujian Lisan/Ujian (segera hadir) + **Catatan** = pilih santri (boleh beberapa) → jenis Pencapaian/Pelanggaran → isi catatan (wajib) → tanggal (hari ikut) & jam (otomatis sekarang, bisa diubah). Asatid hanya melihat/menghapus catatannya sendiri.
- Tabel `catatan_siswa` (kolom `jenis` = pencapaian | pelanggaran; migrasi `2026_11_14_120000_...`). Data bersama di `App\Support\DataCatatan`, model `CatatanSiswa`.
- Terlambat & Alfa dari absensi kelas/kegiatan ikut dihitung sebagai Pelanggaran, dibaca langsung dari tabel absensi (tidak disalin).
- **Nilai Harian (2026-11-07):** Asatid > Penilaian > Nilai Harian (`asatid/penilaian/harian`, route `asatid.penilaian.harian`): pilih kelas → kitab (yang terjadwal di kelas itu bulan ini paling atas) + tanggal → santri → 6 penilaian. Batas: menjawab pertanyaan guru 20, kelengkapan belajar 10, konsentrasi & keaktifan 20, menulis faidah 15, menjawab sistematis 20, tugas tepat waktu 15 (total 100). Batas ada di SATU tempat: `NilaiHarian::ASPEK`; dicek di layar, validasi server, dan saat menyimpan model. **Satu santri + kitab + bulan ajaran aktif = satu nilai** (2026-11-11): asatid meneruskan nilai yang sama setiap hari, bukan nilai baru tiap hari; kolom `tanggal` = terakhir dinilai. Tidak ada bulan ajaran aktif = tidak bisa menilai. Admin menyaring per bulan ajaran (awalnya bulan aktif). Tabel `nilai_harian` (migrasi `2026_11_15_100000_...` + `2026_11_17_100000_nilai_harian_per_bulan_ajaran`: tambah `bulan_ajaran_id`, nilai lama dobel di bulan yang sama → yang terbaru dipakai, sisanya dihapus; perlu `migrate` + `sesi:migrate`).
- Admin > Penilaian > Kelas & Pelajaran > Nilai Harian (`admin/penilaian/partials/nilai-harian.blade.php`): saringan kelas/kitab/periode, ringkasan, rekap per santri (rata-rata total & tiap penilaian), semua nilai (bisa dihapus).
- **Kitab yang harus dinilai (2026-12-22):** tab Nilai Harian di admin punya 3 panel (`?tab=harian&panel=nilai|belum|atur`): **Nilai** (isi lama) · **Sudah & Belum Dinilai** · **Pengaturan**.
  - **Pengaturan:** pilih bulan → kelas (semua, satu, atau beberapa sekaligus) → centang kitab → Simpan pengaturan. Tiap kelas menyimpan centangnya sendiri (PUT `kelas: [{id, kitab: [...]}]`); tanda – pada kitab = baru dicentang di sebagian kelas yang dipilih, dan yang tidak diklik tetap seperti semula. Tabel `kitab_dinilai` (migrasi `2026_12_22_120000_create_kitab_dinilai_table`, perlu `migrate` + `sesi:migrate`), model `KitabDinilai`. Satu baris = bulan + kelas + kitab.
  - **Aturannya ketat:** kitab yang tidak dicentang tidak bisa dinilai, baik oleh asatid maupun admin di Isi Nilai Harian (server juga menolak: `Asatid\PenilaianController@pastikanDinilai`). Kelas yang belum diatur di bulan aktif belum bisa dinilai, jadi setiap ganti bulan ajaran Pengaturan diisi dulu. Mengubah pengaturan tidak pernah menghapus nilai.
  - Kelas yang belum pernah diatur: kitab yang sudah punya nilai atau ada di Jadwal Mengajar langsung dicentang sebagai saran, tetapi tetap harus disimpan.
  - **Ustadz yang menilai tidak dipilih:** selalu dibaca dari Jadwal Mengajar bulan itu untuk kelas & kitab yang sama (bisa lebih dari satu), jadi ikut berubah kalau jadwalnya diubah. Belum ada di jadwal = "Ustadz belum ditentukan" di Sudah & Belum Dinilai.
  - **Nilai dikunci ke Jadwal Mengajar (2026-12-24, menggantikan aturan lama "asatid lain boleh mengisi untuk pengganti"):** asatid hanya bisa melihat & mengisi nilai untuk kelas + kitab yang terjadwal untuknya. Yang lain tidak tampil dan ditolak server (403) lewat `JadwalMengajar::pastikanMengajar`. Admin tidak dibatasi. **Nilai Harian:** jadwal bulan aktif saja. **Nilai Ujian:** jadwal bulan aktif, semua bulan sebelumnya, dan bulan ujiannya (`JadwalMengajar::bulanUjian`), karena pelajaran di ujian bisa dari bulan lalu; satu soal berisi beberapa kitab = cukup mengajar salah satunya. Pengganti: ganti ustadznya di Jadwal Mengajar, atau admin yang mengisi. Jadwal Mengajar kosong = tidak ada asatid yang bisa menilai. Tombol Nilai Harian di Absensi Kelas hanya muncul untuk kitab yang terjadwal. Ujian Lisan belum dikunci. Cadangan: `storage/app/cadangan/2026-12-24-sebelum-kunci-nilai/`.
  - Kitab yang terjadwal untuknya tampil di "Yang harus Anda nilai" dan diberi tanda "Tugas Anda".
  - **Sudah & Belum Dinilai:** `KitabDinilai::keadaan()`. Santri dihitung sudah dinilai kalau nilainya ada di bulan itu, siapa pun yang mengisi; kelasnya = kelas santri yang sekarang. Vue: `window.NILAI_HARIAN` di `partials/nilai-harian-pengaturan.blade.php`, nama berawalan `nh`.
- **Absensi Kelas:** kolom "Catatan mudarris" dihapus (catatan lama tetap di `absensi_detail.catatan`, tidak dihapus). Diganti 2 tombol di kartu santri: **Nilai Harian** (kelas, pelajaran, tanggal, santri langsung terisi) dan **Catatan** (`?siswa=ID`, santri langsung terpilih). Keduanya buka tab baru supaya absensi tidak hilang.
- **Absensi Kelas pakai KITAB (2026-11-07):** langkah 2 "Pilih kitab" (bukan bidang ilmu). Kolom baru `absensi.kitab_id` (migrasi `2026_11_15_110000_tambah_kitab_absensi`); `bidang_ilmu_id` tetap diisi dari bidang ilmu kitab, jadi absensi lama tetap tampil ("Pelajaran" di laporan bila belum ada kitab). Kelas + jam + hari cocok jadwal guru → kitab terpilih otomatis. Daftar kitab bersama di `App\Support\DaftarKitab` (dipakai absensi & nilai harian). Absensi lama tanpa kitab dianggap sama bila bidang ilmunya sama (tidak dobel saat diubah).
- **Pengingat ganti pelajaran (2026-11-07):** `asatid/partials/pengingat-pelajaran.blade.php`, dimuat di `layouts/asatid` (semua halaman asatid). Dari jadwal mengajar guru (`AsatidDashboardController::dataPengingat`, diperbarui tiap 30 menit lewat `asatid.jadwal.pengingat`). Jam dari HP guru: 5 menit sebelum mulai & saat mulai → jendela + bunyi (Web Audio) + getar + notifikasi browser (kalau diizinkan) + tombol "Absen sekarang" (kelas, kitab, jam, tanggal terisi). Tiap pengingat sekali (localStorage). Lonceng juga menampilkan "Sekarang/Berikutnya". Batasan: hanya selama web terbuka; bunyi butuh halaman disentuh sekali. Notifikasi HP saat browser tertutup = belum (perlu Web Push + penjadwal server).
- **Pergantian Pelajaran di dasbor admin (2026-11-07):** panel "Jadwal Hari Ini" (laptop & HP) diganti `admin/partials/pergantian-pelajaran` (+ `-skrip`, dibungkus `v-pre` karena berada di dalam aplikasi Vue dasbor; skrip dimuat SETELAH mount dasbor). Jadwal hari ini per jam ke (Sekarang/Berikutnya/Nanti/Selesai, jam WIB), status guru: sudah absen (absensi kelas + jam ke hari ini), tanda terkirim, dilihat guru. Tombol "Kirim tanda ke semua guru jam ini" + "Tanda" per guru (`Admin\PergantianPelajaranController`, route `admin.pergantian.data|tanda`, panel diperbarui tiap 30 detik). Tabel `tanda_pelajaran` (satu jadwal + tanggal = satu baris; dikirim ulang = belum dilihat lagi). Guru: pengingat-pelajaran mengecek `asatid.tanda.cek` tiap 20 detik → jendela "Admin: sudah pergantian pelajaran"; ditutup/Absen = `asatid.tanda.lihat` (tidak tercatat saat admin "Masuk sebagai"). Pengingat otomatis tetap jalan.
- **Nama Arab di halaman admin (2026-11-14):** setiap nama santri/asatid/admin di halaman admin diberi nama Arab di bawahnya lewat komponen `<x-nama-arab :teks="..." />` / `<x-nama-arab vue="n.arab" />` (`resources/views/components/nama-arab.blade.php`, rata kiri, kosong = tidak tampil). Nomor pendaftaran yang dulu tampil di bawah nama dihapus (diganti nama Arab); nomor tetap di kartu QR, kolom No. Pendaftaran, halaman detail, dan pencarian. Nama dari akun (oleh/penilai/pencatat/pengabsen/pengirim, admin yang login): `App\Support\NamaArab` (`untukUser($ids)` sekali di awal daftar, lalu `user($id)`) dan `$user->nama_arab`; baris JSON memakai kunci `oleh_arab`. Dropdown `<select>` tidak diubah.
- **Ujian Lisan (2026-11-14):** Admin > Penilaian > Kelas & Pelajaran > tab **Ujian Lisan** (`admin/penilaian/partials/ujian-lisan.blade.php`, Vue di `kelas.blade.php`): tombol **Pengaturan Ujian Lisan** (fan + kitab boleh kosong + jumlah pertanyaan + nilai maksimal tiap pertanyaan, bisa dibedakan; aktif/mati, ubah, hapus) dan **Beri Nilai** (admin ikut menilai), lalu daftar nilai (ubah, hapus). Asatid > Penilaian > **Ujian Lisan** (`asatid/penilaian/lisan.blade.php`): santri → fan yang diujikan (ujian aktif) → tanggal (WIB) → nilai tiap pertanyaan. Satu santri + ujian + tanggal = satu nilai (dinilai lagi = diperbarui). Tabel `ujian_lisan` & `nilai_ujian_lisan` (nama fan/kitab & batas nilai disalin, jadi ujian yang dihapus tidak merusak nilai lama). Simpan nilai lewat `NilaiUjianLisan::simpanDari()` (dipakai admin & asatid). **Catatan per santri (2026-11-14):** langkah 5 "Catatan" (boleh kosong) di paling bawah form asatid & jendela Beri Nilai admin; kolom `nilai_ujian_lisan.catatan` (migrasi `2026_11_22_100000_tambah_catatan_nilai_ujian_lisan`, perlu `migrate` + `sesi:migrate`). Tampil di daftar nilai admin (kotak kuning di bawah nilai, ikut dicari) dan "Nilai yang Anda isi" asatid; dinilai ulang = catatan lama muncul lagi. Migrasi `2026_11_19_100000_...` (perlu `migrate` + `sesi:migrate`). Nilai Harian asatid juga punya langkah **Pilih fan / kategori** (menyaring kitab).
  - **Siswa yang ikut + sudah / belum diuji (2026-12-22):** di Pengaturan Ujian Lisan, di bawah nilai, admin memilih "Semua siswa" atau "Pilih kelas / siswa" (kelas yang dicentang ikut seluruhnya termasuk siswa baru; bisa juga satu per satu). Disimpan di `ujian_lisan.kelas_ids` & `siswa_ids` (migrasi `2026_12_22_110000_tambah_peserta_ujian_lisan`, perlu `migrate` + `sesi:migrate`); keduanya kosong = semua siswa, jadi ujian & nilai lama tidak berubah. Aturannya di `UjianLisan::ikut()` (server) dan `liIkut()` / `ikut()` (layar). Siswa di luar daftar ditolak saat dinilai, kecuali sudah punya nilai di ujian itu; nilainya tidak pernah dihapus.
  - Tab Ujian Lisan: satu kartu kemajuan per ujian aktif (jumlah, batang persen, per kelas), lalu daftar "Sudah diuji" / "Belum diuji" (tombol Beri Nilai langsung terisi) dengan saringan ujian, kelas, cari. Vue: `window.UJIAN_LISAN` di `partials/ujian-lisan-peserta.blade.php`, nama berawalan `li`. Halaman asatid hanya menampilkan siswa yang ikut, dengan tanda yang sama.
  - **Penulisan nilai ujian (tulis & lisan):** angkanya saja, mis. 70, bukan 70/100. Nilai sempurnanya dijelaskan satu kali di atas daftar ("Nilai sempurna 100 …", dari pengaturan ujian); kalau tiap ujian berbeda, ditulis kecil di bawah nilainya ("sempurna 50").
- **Ujian tulis (2026-11-14):** alur: admin atur ujian → asatid kirim soal → admin periksa/edit & setujui → asatid isi nilai → rekap admin.
  - **Admin > Kelas & Pelajaran > tab Ujian**: tombol **Pengaturan Ujian** (nama/periode bebas boleh kosong, fan, centang kitab ≥1 dari fan itu, nilai maksimal bawaan 100, aktif/mati, ubah, hapus), lalu **2 panel** (alamat `?tab=ujian&panel=nilai|soal`):
    - **Nilai** (`admin/penilaian/partials/ujian.blade.php`, Vue `window.UJIAN_TULIS`, nama berawalan `ut`): **berbentuk kartu seperti Ujian Lisan sejak 2026-12-25**: kartu Bulan & Halaqoh (nilai yang masuk, berapa ustadz belum mengumpulkan), kartu **Pelajaran yang diujikan** (satu per ujian & kelompok kitab: Sudah / Belum dinilai, nama ustadz yang belum mengumpulkan, per halaqoh), lalu daftar **Belum mengumpulkan** (satu kotak per ustadz + santri yang belum dinilai) · Semua nilai (✏️ ubah, 🗑️ hapus) · Rekap per santri (muncul setelah satu pelajaran dipilih).
      - Siapa yang harus mengumpulkan: `JadwalMengajar::pengumpulUjian()` = ustadz di Jadwal Mengajar pada bulan ujian itu; kitab yang tidak terjadwal di bulan itu memakai bulan sebelumnya yang terdekat, lalu bulan sesudahnya sampai bulan aktif. Tidak dilihat siapa yang mengisi (nilai dari admin juga dihitung). Baru sebagian = tetap di daftar; satu kitab dua ustadz = keduanya tercatat; tidak ada di jadwal = keterangan kuning.
    - **Soal Ujian** (`admin/penilaian/partials/ujian-soal.blade.php`, Vue `window.UJIAN_SOAL`, nama berawalan `us`): Menunggu/Disetujui/Semua; **Periksa** = edit pertanyaan/jawaban/nilai (tambah/hapus butir) + catatan → **Setujui & kirim ke asatid** (atau Simpan dulu). Kiriman asli asatid disimpan di `butir_asli`; butir yang diubah/ditambah admin diberi tanda.
    - Kedua Vue dipasang lewat `mixins: [window.UJIAN_TULIS, window.UJIAN_SOAL]` di `kelas.blade.php`; datanya dari `PenilaianController@kelas` (`ujianTulis`, `nilaiUjian`, `soalUjian`, `panelUjian`). Simpan/hapus lewat `Admin/UjianController`. Tidak ada menu sidebar Soal Ujian lagi; alamat lama `admin/penilaian/soal-ujian` diarahkan ke panel Soal.
  - **Asatid > menu Soal Ujian** (kartu sendiri di beranda, setelah Penilaian; route `asatid.soal-ujian`, view `asatid/soal-ujian.blade.php`, `Asatid/UjianController@soal`), 2 tab (`?tab=buat|disetujui`): **Buat Soal** = halaqoh (boleh beberapa) → ujian & kelompok kitab (sesuai pengaturan admin) → pertanyaan/jawaban/nilai → Kirim ke admin; "Soal saya": menunggu = ubah/hapus (dikirim ulang), disetujui = versi koreksi admin + catatan. **Soal Disetujui** = soal SEMUA asatid yang sudah disetujui admin (hanya dibaca; saringan ujian + cari; "Lihat soal" = pertanyaan, jawaban, nilai; lencana "Soal Anda"). Alamat lama `asatid/penilaian/ujian/soal` & `asatid/penilaian/kelas/ujian` diarahkan ke sini. Beranda asatid sekarang 9 kartu (laptop 3 × 3; HP: Ganti Password selebar layar lewat `penuhHp`).
  - **Nilai ujian juga per kelompok (2026-11-14):** cara pembuatan soal dari admin berlaku SAMA untuk nilai. Tombol di Nilai Ujian asatid = `u.kelompok` (sama dengan Buat Soal); kolom & kartu rekap admin = satu per kelompok. `nilai_ujian.kitab_ids` + `nilai_ujian.kelompok` (kunci `Ujian::kunci()` = id kitab urut digabung "-", mis. "2-3"); satu santri + ujian + kelompok = satu nilai; kiriman yang kitabnya tidak sama dengan kelompok admin ditolak (`Ujian::cariKelompok`). Migrasi `2026_11_23_100000_nilai_ujian_per_kelompok` (kitab_id lama -> kitab_ids [id], kelompok "id"; perlu `migrate` + `sesi:migrate`). Kalau admin MENGUBAH cara pembuatan soal setelah nilai diisi, nilai lama tetap ada di "Semua nilai" tapi tidak masuk kolom rekap (kelompoknya beda).
  - **Asatid > Penilaian > Nilai Ujian** (kelompok "Kelas & Pelajaran"; `asatid/penilaian/ujian-nilai`): ujian & kelompok kitab → halaqoh (santri dimuat `asatid.penilaian.ujian.nilai.peserta`) → tanggal → satu angka per santri (0..maks) → Simpan; hanya yang baru/berubah dikirim.
  - **Bulan ujian (2026-11-14):** di Pengaturan Ujian, kolom "Nama / periode" diganti CENTANG BULAN AJARAN (boleh 1, 2, 3 bulan sekaligus = satu ujian; dikelompokkan per tahun ajaran, bulan aktif diberi titik hijau, form baru otomatis mencentang bulan aktif). Wajib minimal 1 bulan. `ujian.nama` diisi otomatis dari nama bulan urut tahun ajaran & urutan (`Ujian::namaDariBulan`, mis. "Muharram, Rabi'ul Akhir"); tabel `ujian_bulan` (migrasi `2026_11_24_100000_create_ujian_bulan_table`, perlu `migrate` + `sesi:migrate`). Ujian lama tanpa bulan tetap memakai nama lamanya (Aktif/Mati tetap bisa; saat Ubah tinggal centang bulan).
  - **Pilihan Bulan / Ujian / Halaqoh berbentuk kartu** di atas tab Ujian (2026-12-25, menggantikan dropdown), dipakai bersama semua panel (`utBarisKartu`, `utPilih`, `utSaring`): Nilai = Bulan + Halaqoh, Soal Ujian = Bulan + Ujian, Jawaban Siswa & Tugas = Bulan + Ujian + Halaqoh. Klik = pilih, klik lagi = kembali ke semua; awalnya semua di "Semua". Ganti bulan tidak memilihkan ujian, hanya kembali ke Semua ujian bila ujian terpilih tidak ada di bulan itu (`utUjianBulan`, `utIdUjianBulan`).
  - **Cara pembuatan soal diatur admin** (Pengaturan Ujian, setelah kitab dicentang): **Per kitab** (satu soal tiap kitab) · **Seluruh fan** (satu soal untuk semua kitab) · **Atur kelompok** (tiap kitab dimasukkan ke Kelompok 1/2/…; kitab satu kelompok = satu soal; setiap kitab wajib tepat di satu kelompok). Kolom `ujian.cara_soal` + `ujian.kelompok_soal` ([[2,3],[5]]). `Ujian::kelompok()` = tombol pilihan asatid di Buat Soal; `Ujian::cariKelompok()` menolak kiriman yang kitabnya tidak sama persis dengan salah satu kelompok. Soal menyimpan `soal_ujian.kitab_ids` (json) + nama kelompok di kolom `kitab` (mis. "jurmiyyah + متممة" / "Seluruh fan Nahwu"). Migrasi `2026_11_21_100000_ujian_kelompok_soal` (kitab_id lama disalin ke kitab_ids lalu dihapus; perlu `migrate` + `sesi:migrate`).
  - Tabel `ujian`, `ujian_kitab`, `soal_ujian`, `nilai_ujian` (migrasi `2026_11_20_100000_create_ujian_tables`, perlu `migrate` + `sesi:migrate`). Satu santri + ujian + kitab = satu nilai (diisi lagi = diperbarui). Nama ujian/fan/kitab disalin ke soal & nilai. Model `Ujian`, `SoalUjian` (cek butir di `butirDari()`), `NilaiUjian` (`simpanDari()`).
- **Penilaian Dakwah (2026-11-10):** Admin > PENILAIAN > **Penilaian Dakwah** (`admin/penilaian/dakwah`, `Admin/PenilaianDakwahController`), 2 panel: **Khitoba'** (tombol Pengaturan Nilai = jenis nilai + waktu khitoba'; Beri Nilai = santri → waktu → tanggal → nilai → catatan) dan **Khurujud Dakwah** (tombol Jenis Nilai; Beri Nilai = santri → tanggal → nilai → catatan). Di bawahnya rincian hasil (cari + hapus). Pilihan ditulis admin sendiri (tombol +) di tabel `pilihan_dakwah`; hasil di `nilai_dakwah` (nama nilai/waktu disimpan sebagai tulisan, jadi pilihan yang dihapus tidak merusak nilai lama). Migrasi `2026_11_16_100000_...` (perlu `migrate` + `sesi:migrate`). Ringkasan gabungan: Admin > LAPORAN > **Laporan Dakwah** (`admin/laporan-dakwah`): saringan periode & jenis, angka ringkas, sebaran nilai, rekap per santri, semua penilaian. Asatid belum bisa menilai dakwah.
- **Perizinan (2026-11-14):** Admin > PENILAIAN > **Perizinan** (`admin/penilaian/perizinan`, `Admin/PerizinanController`, khusus admin). Tombol **Jenis Izin** (nama ditulis admin sendiri, tabel `jenis_izin`) dan **Beri Izin** (santri → jenis → mulai tanggal+jam → berakhir tanggal+jam → catatan; tabel `izin_santri`). Satu santri boleh beberapa izin sehari. **Beri Izin banyak santri sekaligus (2026-11-18):** santri dicentang (boleh beberapa), saringan kelas + tombol Pilih semua/Batalkan semua (mengikuti kelas & pencarian); jenis/waktu/catatan sama, tiap santri tetap satu baris `izin_santri` (POST `siswa_ids[]`, balasan `baris_baru`). Ubah Izin tetap satu santri (`siswa_id`). Tombol **Sudah kembali** mencatat waktu kembali (otomatis jam sekarang WIB, bisa diubah / dibatalkan). Tombol **Pindai Kembali** (`PerizinanController@pindai`, route `admin.penilaian.perizinan.pindai`): kartu QR santri (`kode_qr`) dipindai kamera (html5-qrcode lewat `window.muatPemindaiQr`, sama seperti absensi kegiatan) atau alat scanner USB / ketik nomor pendaftaran → izin yang sedang berjalan & belum kembali (batas paling awal) ditandai kembali sekarang; hasil tepat / terlambat / tidak sedang izin tampil besar + bunyi bip. Kamera butuh https atau localhost. Status: Belum mulai / Sedang izin / Terlambat / Kembali tepat waktu (dihitung ulang tiap 30 detik di layar pakai jam server WIB). **Terlambat** (kembali lewat batas, atau batas lewat tapi belum kembali) otomatis tampil di Penilaian > Catatan > Pelanggaran (`DataCatatan::barisIzin`, sumber `izin`, label "Terlambat izin"; tidak disimpan ke `catatan_siswa`, jadi ikut berubah bila waktu kembali dikoreksi). Waktu disimpan sebagai WIB apa adanya (`IzinSantri::sekarang()`, jangan `now()` biasa). Migrasi `2026_11_18_100000_create_perizinan_tables` (perlu `migrate` + `sesi:migrate`).
- **Aktif / Nonaktif akun (2026-11-14):** Sistem > Daftar User, kolom **Status** (tombol geser, khusus Super Admin, tidak bisa untuk akun sendiri; route `admin.akun.aktif`). Kolom `users.aktif` (migrasi `2026_11_18_110000_tambah_aktif_users`, perlu `migrate` + `sesi:migrate`; akun admin/asatid tersalin ke semua sesi lewat AkunBersama). Nonaktif = ditolak di `LoginController` dan yang sedang masuk dikeluarkan oleh `CekSesiLogin` (kecuali saat Super Admin "Masuk sebagai" akun itu).
- Master Data **Jenis Pelanggaran & Jenis Pencapaian sudah DIHAPUS** (model, tab, seeder, migrasi). Migrasi `2026_11_14_130000_hapus_jenis_pelanggaran_pencapaian` membuang tabelnya di server.
- **Kelulusan** disembunyikan dari menu Akademik (akan diperbaiki); halaman `admin/kelulusan` & datanya masih ada.

### Absensi Kegiatan berulang (2026-11-17)
- Formulir **Buat Absensi Kegiatan** punya **Pengulangan: Sekali | Berulang**. Berulang = pilih hari (tombol S S R K J S A + cepat Setiap hari / Senin–Jumat / Sabtu & Ahad), seperti alarm HP → tabel `jadwal_kegiatan` (model `JadwalKegiatan`, saklar `nyala`). Kartu alarm di atas daftar: jam besar, hari menyala, saklar ON/OFF, Ubah, Hapus (rute `admin.absensi-kegiatan.jadwal.*`).
- Pembuatan otomatis: `JadwalKegiatan::buatHariIni()` dipanggil dari `Absensi::tutupYangLewat()` (halaman absensi admin/asatid, laporan). Sekali per hari (`terakhir_dibuat`, jadi absensi yang dihapus admin tidak dibuat ulang); langsung aktif; dilewati bila pertama dicek setelah batas alfa. Absensinya punya `absensi.jadwal_kegiatan_id` (lencana "↻ Berulang"). Migrasi `2026_11_29_100000_create_jadwal_kegiatan_table` (perlu `migrate` + `sesi:migrate`).
- Laporan Nilai: tulisan predikat (Mumtaz/Jayyid…) dihapus dari kartu, ringkasan, tabel, dan jendela rincian (warna nilai tetap).
- **Kartu berulang digabung ke daftar** (diminta user): bagian "Kegiatan berulang" di atas DIHAPUS; tiap jadwal = satu kartu bergaya sama dengan kartu absensi, di depan tab Berjalan/Semua (hari, saklar ON/OFF, absensi hari ini: tercatat + Absen/Tutup, Hasil terakhir, Ubah, Hapus). Tab **Selesai hanya absensi sekali**; absensi dari jadwal tidak tampil sebagai kartu sendiri (`whereNull('jadwal_kegiatan_id')`).
- **Asatid: absensi kegiatan muncul 1 jam sebelum jam mulai** (`Absensi::MENIT_DIBUKA_SEBELUM`, `sudahDibuka()`, dipakai `kegiatanAdmin()` & `bolehDicatatOleh`). Absen sebelum jam mulai = Hadir.
- **Jadwal diubah/dimatikan**: absensi otomatis yang belum ada catatannya disesuaikan (`JadwalKegiatan::sesuaikanYangSudahDibuat`, di awal `buatHariIni`): hari tidak termasuk / OFF → dibuang (+ `terakhir_dibuat` dikosongkan), masih berlaku → jam & metode ikut jadwal baru.
- Formulir: `'j' => null` wajib dioper ke `_form-absensi-kegiatan` (kalau tidak, `$j` sisa @foreach jadwal ikut terbawa → formulir Buat berubah jadi Ubah Berulang). Sekali/Berulang ditukar lewat `gantiPengulangan` (Vue), bukan CSS `:has` (HP lama).

### Istimaroh: panel 6 Detail Absensi (2026-11-17)
- Sekarang **8 panel**: … 5 Nilai Suluk · **6 Detail Absensi** · 7 Catatan Pencapaian & Pelanggaran · 8 Catatan Mandub. Ada di tombol kartu tab Musyrifin, tab Lajnah tampilan Panel, dan halaman detail.
- `_panel-absensi.blade.php` (hanya dibaca): kotak jumlah Hadir/Terlambat/Sakit/Izin/Alfa (klik = saring) + persen kehadiran + daftar absensi kelas & kegiatan. Data `MunaqosahController::absensiSantri` (kunci `absensi` di `dataPanel`), Vue di `_skrip-panel` (`STATUS_ABSENSI`, `absensiTampil`, `persenHadir`).

### Dasbor admin & Aktivitas Pengguna (2026-11-17)
- Dasbor (laptop & HP): **Perlu Tindakan** dan **Pendaftar Terbaru** DIHAPUS. Kotak pesan jadi **Pesan Siswa & Asatid** (PesanPeserta + PesanAsatid, lencana Siswa/Asatid); laptop langsung membuka percakapan teratas (`?pesan=` siswa / `?asatid=` user id), balas asatid kembali ke dasbor (`kembali=dashboard`). HP tidak membuka percakapan (pesan tidak tertandai dibaca); tombol lonceng HP = lembar **Notifikasi**.
- **Aktivitas asatid & siswa** → tabel pusat `aktivitas_pengguna` (model `AktivitasPengguna`, migrasi `2026_11_30_100000_...`, perlu `migrate`): masuk (`LoginController`), keluar (event `Logout` di `AppServiceProvider`), semua POST/PUT/PATCH/DELETE yang berhasil (middleware `CatatAktivitas` di grup web; kalimat per rute di `AktivitasPengguna::AKSI`). Mode "Masuk sebagai" tidak dicatat.
- Tampil di lonceng (`NotifikasiAdmin` jenis `aktivitas_asatid` / `aktivitas_siswa`, 24 jam terakhir, 5 terbaru per peran + "dan N lainnya"; bisa dimatikan di Pengaturan) dan halaman **Sistem › Aktivitas Pengguna** (`admin/aktivitas`, saring Semua/Asatid/Siswa + cari).

### Hafalan (2026-11-17)
- **Admin > AKADEMIK > Hafalan** (`admin/hafalan?tab=rekap|setoran`, `Admin/HafalanController`, view `admin/akademik/hafalan/index`): tombol **Pengaturan Hafalan** (kitab wajib dihafal dicentang dari Kurikulum & Kitab + pilihan nilai yang ditulis admin, contoh bawaan `Hafalan::NILAI_BAWAAN`; disimpan per sesi di pengaturan `hafalan_kitab` / `hafalan_nilai`), tab **Rekap Santri** (santri × kitab: jumlah setoran, halaman terakhir, nilai terakhir, ✓ Hafal) dan **Semua Setoran** (Buka / Hapus). Tombol **Nilai Hafalan** = halaman isi yang sama dengan asatid (`admin/hafalan/nilai`, layout admin; `?kelas=&siswa=&kitab=` langsung membuka santri & kitab).
- **Asatid > Hafalan** (`asatid/hafalan`, `Asatid/HafalanController`, view `asatid/hafalan.blade.php`, kartu di beranda asatid): halaqoh → santri → kitab → tabel semua setoran + baris baru (tanggal, halaman dari–sampai; "dari" otomatis melanjutkan halaman terakhir, ragu-ragu, kesalahan, nilai) → tombol paling bawah **Tandai sudah hafal seluruh kitab** (bisa dibatalkan). Asatid hanya ubah/hapus baris miliknya; admin semua.
- Aksi JSON bersama di trait `App\Http\Controllers\Concerns\AksiHafalan`. Tabel `hafalan` (setoran) & `hafalan_selesai` (tanda hafal per santri+kitab), migrasi `2026_11_28_100000_create_hafalan_tables` (perlu `migrate` + `sesi:migrate`).

### Kalender Pendidikan (2026-11-21)
- **Admin > AKADEMIK > Kalender Pendidikan** (`admin/kalender-pendidikan?bulan=2026-11` atau `?hijri=1448-6`, `Admin/KalenderPendidikanController`, view `admin/akademik/kalender-pendidikan`). Kalender satu bulan, patokan **Masehi | Hijriyah**; tiap kotak = tanggal Masehi + tanggal Hijriyah (kecil, oranye). Klik tanggal = Tambah kegiatan mulai hari itu; klik pita = Ubah. Daftar kegiatan (Bulan ini / Semua) dengan lama + kemajuan ("Hari ke-x dari y · sisa z hari", "Dimulai n hari lagi", "Selesai").
- Isian: nama, warna, tanggal mulai & selesai **Masehi**; Hijriyah otomatis (Umm al-Qura, `KalenderPendidikan::hijriyah`, formulir memanggil `admin.kalender.hijriyah`). Bisa beda 1 hari dari rukyat Indonesia.
- **Warna dipilih langsung per kegiatan** (2026-11-22, Jenis dibuang): 36 pilihan (`KalenderPendidikan::PALET`, 12 warna x terang/sedang/tua) + "Warna lain…" (pemilih warna bebas). Disimpan kode hex di kolom `warna`; pita/titik/garis memakai atribut style dari `KalenderPendidikan::gayaWarna()` (bukan kelas Tailwind). Tabel `jenis_kalender` & kolom `jenis_id` dibiarkan di database, tidak dipakai lagi.
- **Dasbor admin**: kotak `admin/partials/kalender-dasbor.blade.php` (Sedang berjalan + garis kemajuan, Akan datang 30 hari), data `KalenderPendidikan::ringkasDasbor()`. Laptop: bersebelahan dengan Pergantian Pelajaran (`xl:grid-cols-2`); HP: di bawah Pergantian Pelajaran.
- Terjemahan: nama bulan Hijriyah & nama warna lewat `__()` (didaftarkan di `TeksTampilan` halaman admin-akademik); tanggal Masehi ikut `app()->getLocale()`.
- Tabel per sesi: `kalender_pendidikan` (+ `warna`), migrasi `2026_12_06_100000_create_kalender_pendidikan_table` + `2026_12_08_100000_jenis_kalender_buatan_sendiri` + `2026_12_09_100000_warna_kegiatan_kalender` (kegiatan lama mengambil warna jenisnya) (perlu `migrate` + `sesi:migrate`).

### Munaqosah (2026-11-17)
- **Admin > AKADEMIK > Munaqosah** (`admin/munaqosah?tab=musyrifin|lajnah`, `Admin/MunaqosahController`, view `admin/akademik/munaqosah/`): musyawarah asatid, santri lulus/diterima atau tidak. Hanya di dasbor admin; izin = satu menu (`admin.munaqosah.index`) di Role & Permission.
- **Tab Musyrifin Dauroh:** 3 tombol **Pengaturan Nilai Ilmu / Suluk / Catatan Mandub** (nama label + jenis: isian pendek, isian panjang, dropdown, centang; dropdown/centang diberi pilihan sendiri; urutan naik/turun; disimpan sekaligus per bagian lewat `PUT admin.munaqosah.kolom`). Lalu kartu santri DITERIMA yang belum dikirim (lencana "Belum diisi" / "Dikembalikan Lajnah").
- **Kartu tab Musyrifin = 7 tombol panel + "Kirim ke Lajnah"** (2026-11-17): tiap tombol membuka MODAL di halaman yang sama (tab panel di atas modal untuk pindah panel). Isi modal dimuat sekali per santri: `GET admin.munaqosah.data` (JSON) + `GET admin.munaqosah.profil` (HTML detail santri, dimasukkan `v-html`). Nilai Ilmu / Suluk / Catatan Mandub punya tombol **Simpan** sendiri (`POST admin.munaqosah.bagian`, santri tetap di Musyrifin; tanda ✓ hijau di tombol bila terisi; peringatan bila ada isian belum disimpan saat menutup). **Kirim ke Lajnah** (`POST admin.munaqosah.kirim`) memakai isian yang sudah disimpan; bila masih ada bagian kosong, ditanya dulu. Tampilan panel dipakai bersama halaman detail: `_panel-isian`, `_panel-nilai`, `_panel-dakwah`, `_panel-catatan` + `_skrip-panel` (mixin Vue `window.MUNAQOSAH_PANEL`, tulisan panel di `tp`).
- **Halaman detail** (dibuka dari kartu tab Lajnah di TAB BARU, `admin/munaqosah/{santri}`): 1 detail santri (`partials/detail-santri` dengan `rahasia` + `tanpaSyarat`, jadi tanpa persyaratan, catatan admin & berkas) · 2 Nilai Ilmu · 3 Nilai Harian/Ujian Lisan/Ujian (sama seperti Laporan Nilai) · 4 Nilai Dakwah · 5 Nilai Suluk · 6 Catatan Pencapaian & Pelanggaran (`DataCatatan::semuaBaris`) · 7 Catatan Mandub · **Simpan & kirim ke Lajnah** (status jadi `lajnah`, kartu pindah tab).
- **Tab Lajnah Qobul Darul Musthofa:** saringan Semua/Menunggu/Lulus/Tidak; lencana keputusan di kartu. Di detail: isian Musyrifin hanya dibaca, lalu **catatan khusus Lajnah** + tombol **Lulus / Diterima**, **Tidak**, **Simpan catatan saja**, **Batalkan keputusan** (keputusan boleh diubah; tercatat siapa & kapan, jam WIB). **Kembalikan ke Musyrifin** hanya selama belum diputuskan (isian tetap ada).
- Tabel `munaqosah_kolom` & `munaqosah` (satu santri = satu baris; isian json berisi salinan label, jadi kolom yang dihapus tidak menghilangkan isian lama). Migrasi `2026_11_26_100000_create_munaqosah_tables` (perlu `migrate` + `sesi:migrate`).
- Halaman daftar memuat ulang sendiri saat kembali dari tab detail (supaya kartu pindah).
- **Nama tampilan diganti jadi "Istimaroh"** (2026-11-17): hanya tulisan (menu, judul, tombol kembali). Alamat `admin/munaqosah`, nama rute, tabel & kode tetap "munaqosah".
- **Laporan > Laporan Kelulusan** (2026-11-17, `admin/laporan-kelulusan?tab=lulus|tidak`, `Admin/LaporanKelulusanController`, view `admin/laporan-kelulusan/index`): santri yang sudah diputuskan Lajnah. Tiap tab punya **Pengaturan Pesan** sendiri (isian `{nama} {nomor} {kelas} {catatan} {pesantren}`; `{catatan}` = catatan Lajnah; contoh bawaan di `LaporanKelulusanController::BAWAAN`; disimpan untuk semua sesi di Pengaturan pusat `pesan_kelulusan_lulus|tidak`). Kirim ke `no_hp` santri: per santri atau sekaligus, lewat **Fonnte** (dikirim satu per satu dari halaman, jeda 2 detik, bisa Berhenti) atau **WA saya** (wa.me; sekaligus = antrean satu per satu). Tanda "Sudah diberitahu" di kolom `munaqosah.diberitahu_pada/_lewat/_keputusan` (migrasi `2026_11_27_100000_...`, perlu `migrate` + `sesi:migrate`); keputusan diubah sesudahnya = kembali "Belum".
- **Dasbor siswa ikut Istimaroh** (2026-11-17): santri yang sudah diberitahu di Laporan Kelulusan langsung melihat hasilnya (`Munaqosah::pengumumanUntuk`, dioper `SiswaDashboardController@tampil` sebagai `$istimaroh`): halaman Pengumuman Kelulusan (kotak Lulus/Tidak saja, TANPA isi pesan WA — diminta user), lencana kartu beranda, lonceng 14 hari. Belum diberitahu / keputusan diubah = tetap "Belum diumumkan". Data Kelulusan lama hanya dipakai bila belum ada hasil Istimaroh.
- **Tab Lajnah punya 2 tampilan** (tombol "Tampilan: Ringkas | Panel", diingat per perangkat lewat localStorage `tampilan_lajnah`): Ringkas = kartu lama; Panel = kartu 7 tombol seperti Musyrifin, modal sama (`lajnah = true` → isian hanya dibaca, tanpa tombol Simpan) + tombol **Buka & putuskan** (halaman detail di tab baru).

### Berita (2026-11-18)
- **Alur:** admin, asatid, siswa bisa menulis. Tulisan asatid/siswa = status `menunggu` (Kotak Masuk admin). Admin **Tampilkan** + batas tanggal (WIB s/d 23.59; kosong = terus) / **Tolak** + catatan. Lewat batas = "Selesai tayang" (dihitung, `Berita::status_efektif`), bisa **Tampilkan lagi** berulang. Tulisan admin langsung tampil. Penulis bisa ubah/hapus selama belum tampil; yang ditolak diperbaiki → menunggu lagi.
- **Admin > LANDING PAGE > Berita** (`admin/landing/berita?tab=menunggu|tampil|selesai|ditolak|semua`, `Admin\BeritaController`, view `admin/berita/index`, rute di `routes/landing.php`): tab, Tulis Berita, Tampilkan/Ubah batas/Turunkan/Tolak/Ubah/Hapus, jendela Komentar (hapus). Lonceng: jenis `berita_baru`.
- **Asatid & Siswa:** kartu **Tulis Berita** di beranda (asatid 11 kartu: Tulis Berita & Ganti Password `separuh` di laptop) → `asatid/berita`, `siswa/berita` (trait `Concerns\BeritaSaya`, view bersama `berita/tulis.blade.php`).
- **Publik:** bagian **Berita Terkini** di landing sebelum Kontak (`berita/partials/berita-terkini`, 1 besar + 3 kecil), `/berita` (semua), `/berita/{slug}` (detail TANPA top bar lewat `@section('tanpaNavbar', true)` di `layouts/app`; galeri foto, Suka, Bagikan WA/FB/IG/X/Telegram/salin, Komentar). Suka & komentar tanpa login, browser dikenali dari cookie `pengunjung_berita`; komentar milik sendiri bisa dihapus.
- **Foto:** boleh banyak (maks 20), diperkecil DI BROWSER (sisi terpanjang 1920px, JPEG 85%; `berita/partials/skrip-tulis`, mixin `window.MIXIN_TULIS_BERITA`) jadi besar foto asli tidak dibatasi. Disimpan di disk `bersama` folder `berita/{id}/`.
- **Data:** database UTAMA (`pusat`): `berita`, `berita_foto`, `berita_suka`, `berita_komentar` (migrasi `2026_12_01_100000_create_berita_tables`, perlu `migrate` + `sesi:migrate`). Kategori dari Master Data > Kategori Berita (nama & warna disalin; kelas warna di `Berita::KELAS_WARNA`, dibaca Tailwind lewat `@source` di app.css). Penulis disalin (nama, foto); akun siswa dicocokkan juga dengan `sesi_id`.
- **Kategori & lokasi (2026-11-18):** kategori "Alumni" dihapus (seeder + migrasi `2026_12_02_100000_berita_lokasi_peta`). Pilihan **Lainnya…** (`__lain`) = kategori ditulis sendiri (tanpa warna Master Data). Lokasi: tombol **Pakai lokasi saya sekarang** (geolocation HP, butuh https/localhost) atau **Cari tempat**; nama daerah dari OpenStreetMap Nominatim (tanpa kunci API), titik disimpan di `berita.lat/lng`. Detail berita: label lokasi -> Google Maps, kartu peta OSM (iframe) di bawah isi.
- **Awas nama metode Vue:** `metodeHalaman` sudah punya `kirimForm`, `kembali`, `konfirmasi`, `bukaDialog`, `tutupDialog`, `pindahHalaman` — mixin halaman jangan memakai nama itu (ditimpa).

### Navbar halaman publik (2026-11-18)
- `partials/navbar.blade.php` + Vue di `resources/js/app.js` (#navbar-app). Daftar menu SATU kali di `$menuNavbar` (desktop & HP, dengan ikon lucide + keterangan).
- Landing page: navbar transparan (tulisan putih) di atas hero, berubah jadi kapsul putih mengambang setelah digulir 24px (`tergulir`, `padat`). Halaman lain (berita, galeri): langsung kapsul (`data-transparan="0"`). Tanda `data-transparan` dibaca SEBELUM `mount` karena Vue mengosongkan isi elemen saat memasang template in-DOM.
- Desktop: menu turun terbuka saat kursor diarahkan / diklik. HP: tombol garis tiga -> X, lembar menu dari bawah, tombol Masuk | Daftar berdampingan.

### Galeri Foto (2026-11-18)
- **Admin > LANDING PAGE > Galeri Foto** (`admin/landing/galeri`, `Admin\GaleriController`, view `admin/galeri/index`, rute di `routes/landing.php`): hanya admin mengunggah (banyak sekaligus, diperkecil di browser lewat `window.perkecilFoto` dari `berita/partials/skrip-tulis`; maks 30 per unggah) + keterangan & tanggal kegiatan; ubah, hapus. Tab **Dari berita**: Sembunyikan / Tampilkan lagi (`berita_foto.sembunyi_galeri`).
- **Isi galeri** = `galeri_foto` + foto berita berstatus `tampil` (termasuk selesai tayang) yang tidak disembunyikan; foto berita TIDAK disalin (`App\Support\Galeri::semua($asal, $batas)`).
- **Publik:** `/galeri` (`GaleriController`, `galeri/index`; saringan Semua/Unggahan admin/Dari berita, kolom bertumpuk = foto utuh, klik = diperbesar + geser + Baca berita) dan bagian **Galeri Foto** di landing di bawah Berita Terkini (`galeri/partials/galeri-landing`, 8 terbaru). Link navbar HP & footer (Berita & Artikel, Galeri Foto) sudah benar.
- Migrasi `2026_12_03_100000_create_galeri_foto_table` (database utama; perlu `migrate` + `sesi:migrate`).

### Galeri Foto bentuk ALBUM + Kirim Foto asatid & siswa (2026-11-18)
- Semua foto galeri sekarang milik **album** (`galeri_kiriman`, model `GaleriKiriman`; `galeri_foto.kiriman_id`). Foto lama otomatis jadi 1 album per foto (status tampil) oleh migrasi `2026_12_05_100000_create_galeri_kiriman_tables` (perlu `migrate` + `sesi:migrate`).
- **Kirim Foto** (asatid `/asatid/foto`, siswa `/siswa/foto`; trait `Concerns\FotoSaya`, view `galeri/kirim`, kartu di beranda): album (maks 30 foto) + keterangan + tanggal -> status `menunggu`. Ubah/hapus selama belum tampil; ditolak -> perbaiki & kirim ulang.
- **Admin > Galeri Foto**: tab Kotak Masuk (Tampilkan / Tolak + catatan), Album (unggah admin langsung tampil, ubah, hapus), Dari berita. Notifikasi lonceng `foto_baru`.
- **Publik**: `/galeri` satu kotak per album (+ saringan "Kiriman asatid & siswa"), `/galeri/{id}` = album + Suka (`galeri_suka`), Bagikan, Komentar (`galeri_komentar`, balas hanya admin & pengirim; admin login bisa hapus semua komentar). Cookie `pengunjung_berita` dipakai bersama berita.
- Aturan simpan bersama: `App\Support\KirimFoto`; mixin Vue formulir: `galeri/partials/skrip-album` (`window.MIXIN_ALBUM_FOTO`).
- Terjemahan Arab (2026-11-18): 242 tulisan yang belum punya usulan (Berita, Galeri, Kirim Foto, beranda publik, tukar jadwal, perizinan, notifikasi) ditambahkan ke `lang/usulan-ar.json` -> sekarang semua tulisan punya usulan. Pesan sistem Kirim Foto & komentar galeri sudah dibungkus `__()`.

### Data Santri: Ketua & Wakil kamar (2026-11-06)
- Kartu kamar > daftar anggota: tombol ⋮ per santri → Ketua / Wakil / Anggota biasa (`AdminSantriController@jabatanKamar`, rute `admin.santri.jabatan-kamar`). Lencana tampil di daftar anggota, denah kasur, dan kolom Kamar tabel.
- Kolom `pendaftaran_siswas.jabatan_kamar` (migrasi `2026_11_14_110000_...`). Satu kamar maks 1 ketua & 1 wakil (yang lama otomatis lepas). Pindah kamar → jabatan lepas (model `booted()` + Kelola Massal).

### Daftar Peserta asatid: Kartu / Foto
- Tombol Kartu | Foto di `asatid/peserta.blade.php`; pilihan diingat per perangkat (localStorage `tampilan_peserta`).

### Notifikasi pojok kanan bawah (semua halaman)
- File: `resources/views/partials/notifikasi.blade.php`, dipasang di semua layout + login, PSB, Dashboard HP, pendaftaran asatid/admin.
- Otomatis dari server: `->with('success'|'sukses'|'status')` hijau, `'error'` merah, `'warning'` kuning, `$errors` merah ("Ada N isian yang belum benar").
- Dari JavaScript: `notifikasi.sukses('…')`, `.gagal()`, `.peringatan()`, `.info()`. Menutup sendiri (5 dtk, error 8 dtk), berhenti saat disentuh/kursor, ✕ untuk tutup. Tampil di atas pop-up.
- Kotak pesan sukses/gagal lama di atas halaman sudah dihapus. Ringkasan `$errors` di formulir yang kolomnya tidak punya teks merah sendiri DIBIARKAN.
- Halaman baru: cukup `->with('success', '…')` di controller, tidak perlu kotak pesan di view.

### Formulir pendaftaran: validasi & pesan error
- Berkas dibaca & dicek (ukuran 5 MB, format JPG/PNG/PDF; pas foto JPG/PNG/WEBP) SAAT DIPILIH (`pilihFile`). Berkas dari Drive/awan yang tidak bisa dibaca -> pesan di kolom berkas, bukan "koneksi".
- Gagal kirim: pesan sesuai jenis (403 ditutup, 413 terlalu besar, 419 sesi habis, 429 terlalu sering, 5xx server, offline vs berkas tidak terkirim).
- Semua pesan validasi server berbahasa Indonesia (`StorePendaftaranRequest::messages/attributes`). Error riwayat pondok/kitab diarahkan ke kolomnya (langkah 4).
- Kelurahan, Nama & No. WA Muarrif, Nama & No. WA yang bisa dihubungi, Nama Sekolah, Nama Daerah: WAJIB (browser & server).

### Data Santri: cek persyaratan belum lengkap
- Kotak "Persyaratan belum lengkap" di atas pencarian: jumlah santri + satu tombol per syarat (klik = saring tabel).
- Saringan "Persyaratan" di panel Filter; kolom "Persyaratan" (3/5 + nama syarat yang belum) di tabel & kartu HP.
- Alamat `admin/santri?syarat=kurang` langsung tersaring; notifikasi lonceng "Persyaratan belum lengkap" memakai alamat ini.
- Data dari `AdminSantriController::baris()` → `syarat_kurang`. Syarat baru cukup ditambah di `PendaftaranSiswa::SYARAT`.

### Data Santri: Excel, pilih kolom cetak, No. Paspor (2026-12-18)
- Halaman tidak berkedip lagi saat dibuka: `#data-santri-app` diberi `v-cloak` (aturan CSS-nya di `resources/css/app.css`).
- Kolom **No. Paspor** di sebelah No. Kasur (tabel & kartu HP). Isinya `syarat_no_paspor` (isian "No Paspor" di Persyaratan & Ketentuan); nilai "0" = belum diisi (nilai bawaan kolom), tampil kosong.
- Jendela Export: tombol **Excel** (.xlsx) + kotak centang **Kolom yang dicetak** (nama daerah, alamat lengkap, No. WA, TTL, pondok asal, persyaratan, catatan admin, kolom Keterangan kosong untuk ditulis, dll.). No & Nama selalu ikut. Pilihan terakhir diingat per perangkat (localStorage `kolom_ekspor_santri`); "Kembalikan bawaan" = kolom cetakan lama.
- Daftar kolom satu tempat: `AdminSantriController::daftarKolom()` (judul, lebar, isi). Kolom baru cukup satu baris di situ, otomatis ikut Print/PDF/Word/Excel. Kolom banyak (lebar > 115) -> kertas otomatis mendatar.
- Excel dibuat `App\Support\EksporExcel` (paket `phpoffice/phpspreadsheet`, terpasang otomatis di server lewat `composer install` saat deploy). Per kelas/kamar + "Setiap kelompok mulai di halaman baru" = satu lembar (sheet) per kelompok. Nomor HP disimpan sebagai teks (angka 0 di depan tidak hilang).

### Tombol koneksi & muat ulang bisa ditarik
- Satu file untuk semua halaman: `resources/views/partials/status-koneksi.blade.php`.
- Bisa ditarik (jari/mouse); saat dilepas menempel ke sisi kiri/kanan terdekat. Posisi diingat per perangkat (localStorage `posisi_status_koneksi`).
- Klik dua kali pegangan (titik-titik) = kembali ke posisi awal.

### Header halaman admin seragam
- **Gaya header:** kartu hijau tua dengan label kecil, judul, keterangan, dan tombol di kanan.
- **Komponen bersama:** `resources/views/components/header-admin.blade.php`. Contoh pemakaian dan daftar gaya tombol ada di bagian atas file itu.

### Jadwal: nama ustadz Indonesia + Arab
- **Tempat:** grid, per kelas, per ustadz, pilihan ustadz, dan Jadwal Hari Ini di dasbor.
- **Asal nama Arab:** isian *Nama Lengkap (Arab)* di Data Asatid.

### Jadwal Mengajar: tombol Pengaturan + kotak eror (2026-12-12)
- **Tombol Salin Jadwal, Ubah Sekaligus, Tambah Jadwal dihapus** → satu tombol **Pengaturan** (jendela 3 tab):
  - **Tambah Pelajaran:** satu kelas + kitab + ustadz di banyak hari × jam sekaligus. Daftar "Akan ditambahkan" bisa dihilangkan centangnya satu-satu, dan memberi tanda merah sebelum disimpan.
  - **Hapus Pelajaran:** tong sampah per baris, atau centang banyak lalu Hapus. Menghapus semua pelajaran bulan itu = konfirmasi khusus.
  - **Ganti Ustadz:** saring (kelas/ustadz/kitab/hari/hanya yang bermasalah) → centang → ustadz baru atau "Kosongkan".
- **Tidak ada yang ditolak:** ustadz bentrok, kelas dobel, dan kitab melebihi frekuensi tetap tersimpan, hanya ditandai. Kelas dobel butuh migrasi `2026_12_12_100000_jadwal_boleh_kelas_dobel` (indeks unik `jadwal_kelas_unik` diganti indeks biasa `jadwal_kelas_slot`; perlu `migrate` + `sesi:migrate`).
- **Kotak "Perlu diperbaiki"** paling atas halaman, dihitung di layar dari SELURUH jadwal bulan itu (semua kelas):
  - Merah = ustadz bentrok, kelas dobel, melebihi frekuensi.
  - Kuning = belum ada ustadz, akun ustadz nonaktif, kitab bukan kurikulum bulan ini.
  - Klik nama pelajaran = jendela Ubah. Tombol "Isi ustadznya"/"Ganti ustadznya" membuka Pengaturan › Ganti Ustadz yang sudah tersaring.
- Kartu bercincin merah (eror) atau kuning (perlu dicek) + keterangan. Saringan kelas sekarang dikerjakan di layar (semua jadwal bulan dimuat), supaya bentrok dengan kelas lain tetap terlihat.
- **Ubah satu pelajaran (ikon pensil) tetap ada:** ganti kitab di sini (fitur ganti kitab sekaligus dihapus), plus tombol "Hapus jadwal ini". Salin jadwal dari bulan lain juga dihapus (belum ada penggantinya).
- **File:**
  - `JadwalMengajarController`: `store` = banyak slot, jawab JSON; `hapusBanyak`; `gantiUstadz`; `barisJadwal()` = bentuk data layar yang sama untuk halaman & jawaban simpan.
  - View `admin/akademik/jadwal.blade.php` + `_jadwal-pengaturan.blade.php` (jendela) + `_jadwal-pengaturan-skrip.blade.php` (mixin Vue `JADWAL_PENGATURAN`) + `_jadwal-saringan.blade.php`.
  - Rute baru `admin.jadwal.hapus-banyak` dan `admin.jadwal.ganti-ustadz`; `admin.jadwal.salin` dan `admin.jadwal.ubah-sekaligus` dihapus.
- **Sudah diuji di server** (dibatalkan lagi/rollback): tambah banyak slot + kelas dobel, tolak tanpa hari/jam dan ustadz bukan asatid, ganti ustadz, geser salin/tukar, hapus banyak.

### Kotak Pesan admin: Siswa · Asatid · Umum
- **Halaman admin:** menu **Kotak Pesan** (`admin/pesan-peserta?asal=siswa|asatid|umum`), lonceng admin ikut memberi tahu.
- **Asatid → admin:** dasbor asatid › **Pesan untuk Admin** (`asatid/pesan-saya`). Disimpan di `pesan_asatid` (database utama) dengan kolom `dari` = `asatid`; balasan admin = `dari` `admin` dan muncul di "Pesan dari Admin".
- **Pengunjung → admin:** tombol **Hubungi Admin** (hero landing) dan **Hubungi Admin langsung** (footer) membuka `partials/hubungi-admin`. Disimpan di tabel `pesan_umum` (database utama). Admin membalas lewat tautan WA/email.

### Suara saat absen & kembali izin (2026-12-12)
- Browser membacakan nama + keterangan: "Muhammad hadir", "Muhammad terlambat 15 menit", "Muhammad kembali tepat waktu", "Muhammad tidak sedang izin", dst.
- Di halaman catat Absensi Kegiatan (admin & asatid, Pindai QR & Cari Nama) dan Perizinan (Pindai Kembali & Sudah kembali). Catatan asatid lain (tiap 10 detik) tidak dibacakan; galat hanya bip.
- Terlambat absensi dihitung dari jam mulai sampai jam dicatat; perizinan memakai `baris.telat` dari server.
- Tombol 🔊/🔇 (localStorage `suara_absen`, per perangkat, bawaan nyala).
- File: `partials/suara-absen.blade.php` (`window.suaraAbsen.ucapkan(kalimat, santri, lama)`); kalimat di `KALIMAT` tiap halaman, dibungkus `__()`. Bahasa suara ikut tampilan (Arab: nama Arab).
- Batasan: suara keluar setelah halaman disentuh sekali; HP perlu suara Bahasa Indonesia.
- Suara laki-laki diutamakan kalau ada di perangkat: Ardi (Edge, perlu internet) → Andika (Windows); Arab: Hamed → Naayf; kalau tidak ada, suara pertama bahasa itu. Chrome di laptop hanya punya "Google Bahasa Indonesia" (perempuan), jadi pakai Edge; HP Android ikut pengaturan text-to-speech HP.

### Ujian lewat HP, tanpa AI (2026-12-22)
- **Alur:** soal yang disetujui admin (Penilaian > Kelas & Pelajaran > Ujian > Soal Ujian) → tombol **Kirim ke siswa** (semua/sebagian) → siswa mengerjakan di **Soal Ujian** → admin membagi per kelas & ujian di tab **Jawaban Siswa** → ustadz mengoreksi di Penilaian > **Tugas Mengoreksi Soal** → nilainya masuk ke tab **Nilai** bertanda "Lewat HP". Nilai Ujian (kertas) tidak berubah.
- **Tabel:** `ujian_hp` (salinan soal saat dikirim), `ujian_hp_peserta` (jawaban tiap siswa), `tugas_koreksi`, dan kolom `nilai_ujian.sumber` (`kertas` | `hp`). Migrasi `2026_12_22_100000_create_ujian_hp_tables.php`.
- **Siswa** (`Siswa\SoalUjianController`, `siswa/soal-ujian*.blade.php`): soal baru diambil setelah menekan Mulai, tanpa kunci jawaban. Keluar halaman (pindah aplikasi/tab, layar mati, kembali, muat ulang) = jawaban hilang, mulai lagi, tercatat di Aktivitas Pengguna (tanda merah) & lonceng admin. Satu percobaan memakai satu `kunci`; dibuka di HP lain = percobaan lama tidak berlaku. Tidak ada batas waktu. Soal boleh dikosongkan: nomornya ditunjukkan dulu sebelum dikirim, nilainya 0. Yang sudah mengirim tidak bisa mengulang.
- **Tanda screenshot:** website tidak bisa memblokir screenshot HP dan tidak diberi tahu kalau terjadi. Jadi soal langsung ditutup begitu ada tanda (tiga jari di layar, PrintScreen, Windows/Cmd + Shift, cetak, atau layar tertutup jendela lain), dan tandanya masuk ke Aktivitas Pengguna ("Diduga screenshot") & lonceng admin. Ujiannya tidak diulang karena tanda itu belum tentu pasti. Screenshot di iPhone dan di sebagian HP Android tetap tidak ketahuan; kalau harus benar-benar diblokir perlu aplikasi ujian (exam browser).
- **Admin** (`Admin\UjianHpController`, `partials/ujian-kirim|ujian-jawaban|ujian-tugas.blade.php`): soal yang diubah setelah dikirim menjadi versi baru, yang belum menjawab bisa dikirimi ulang; "Tarik soal" untuk yang belum menjawab; jawaban menyusul digabung ke tugas ustadz yang sama selama belum selesai; ustadz bisa diganti selama belum selesai.
- **Ustadz** (`Asatid\TugasKoreksiController`, `asatid/penilaian/tugas-koreksi|koreksi.blade.php`): usulan sistem → "Setuju", atau "Benar/Salah/Isi sendiri". Soal yang tidak dijawab langsung terisi 0, tetap bisa diubah. Kalau siswa sudah punya nilai kertas untuk ujian yang sama, ustadz ditanya dulu sebelum diganti.
- **Usulan nilai** (`app/Support/PembandingJawaban.php`): membandingkan kata, bukan makna. Harakat, bentuk hamzah, "al-", angka, urutan daftar, dan salah ejaan kecil diabaikan; jawaban yang sama dengan yang sudah dinilai ustadz memakai nilai itu. Ragu = tidak memberi usulan. Cara menulis kunci: `واجب / فرض` = sama-sama benar, `خديجة (بنت خويلد)` = boleh tidak ditulis.
- **Batasan:** halaman web tidak bisa mengunci HP; HP kedua atau layar terbagi tidak selalu terdeteksi, jadi ujian tetap perlu diawasi.

### Soal ujian di kertas: Print / Word (2026-12-23)
- **Letak:** Penilaian > Kelas & Pelajaran > Ujian > Soal Ujian, tombol **Print / Word** di kartu soal yang **Disetujui** (server juga menolak soal yang belum disetujui). Print terbuka di tab baru, Word langsung terunduh. Route `admin.penilaian.soal-ujian.export` (`?format=cetak|word&nama=&tahun=&warna1=&warna2=`, `Admin\UjianController@eksporSoal`); izinnya ikut menu Kelas & Pelajaran.
- **Bentuk:** mengikuti file contoh dari admin: kertas F4 (210 x 330 mm), kop Darul Musthofa, tiap soal satu baris titik, kolom ن kosong. Kunci jawaban tidak ikut. Angka di tulisan Arab menjadi ١٢٣, di tulisan Latin tetap 123.
- **Judul kop** "الاختبار في … في دورة القبول بدار المصطفى … هـ": nama pelajaran terisi otomatis, diutamakan yang bertulisan Arab (nama kitab, fan, lalu nama ujian); tahun dari bulan ajaran ujian itu, atau bulan yang aktif. Keduanya bisa diganti. Nama yang dipakai diingat per kitab di browser itu (localStorage `lembar-ujian:<kitab>`). Dikosongkan = titik-titik untuk ditulis tangan.
- **Warna tabel** dipilih di jendela yang sama: warna pertama = baris judul (ر · السؤال · ن), warna kedua = kotak nomor & soal. Ada 8 pasangan jadi (daftar `usWarna` di `partials/ujian-soal.blade.php`) atau pilih sendiri. Di atas warna gelap tulisannya otomatis putih. Pilihan terakhir diingat di browser itu untuk semua lembar (localStorage `lembar-ujian-warna`). Tanpa pilihan = biru bawaan (`LembarUjian::WARNA`). Warna tabel di pola Word selalu diganti dengan pilihan ini, jadi tidak perlu diubah di file Word-nya.
- **Titik jawaban abu-abu** (`#a6a6a6`) di Print dan Word sejak 2026-12-25, supaya tulisan santri di atasnya lebih mudah dibaca pembaca foto (lihat Koreksi dengan Scan). Jangan dihitamkan lagi tanpa diuji: di lembar uji, titik hitam hanya memunculkan 8 dari 21 usulan nilai, abu-abu 18 dari 21.
- **File:** `app/Support/LembarUjian.php` (menyusun isi & file Word, tanpa paket tambahan), `admin/export/lembar-ujian.blade.php` (halaman Print), `resources/word/lembar-ujian.docx` (pola Word), `public/images/lembar-ujian/` (logo & basmalah). Jendelanya di `partials/ujian-soal.blade.php` (`usLembar`, `usBukaLembar`).
- **Mengubah kop:** buka `resources/word/lembar-ujian.docx` di Word, ubah, lalu simpan; tanda `[[PELAJARAN]]` `[[TAHUN]]` `[[NO]]` `[[SOAL]]` harus tetap ada. Halaman Print tidak ikut berubah, jadi ubah juga di `lembar-ujian.blade.php`.
- **Batasan:** komputer tanpa huruf Dubai & KFGQPC Uthman Taha Naskh memakai huruf pengganti. Garis kop 2 mm dari tepi kertas (seperti contoh), jadi sebagian printer bisa memotongnya.

### Asatid: Ujian Akhir, Ujian Manual, Koreksi dengan Scan (2026-12-25)
- **Susunan menu** di Asatid → Penilaian: **Ujian Akhir** (dulu "Nilai Ujian") → **Ujian Manual** atau **Ujian lewat HP**. Ujian Manual → **Isi Nilai Manual** (halaman lama, tidak berubah) atau **Koreksi dengan Scan**. Ujian lewat HP → **Tugas Mengoreksi Soal**.
- **Alur scan:** ujian & kitab → halaqoh → tanggal → ketuk nama santri → foto lembarnya (1–5 foto) → koreksi → **Kirim nilai ke admin**. Santri yang difoto belakangan bisa menyusul. Nilainya masuk ke tab **Nilai** admin bertanda "Lewat scan".
- **Kunci jawaban** dari soal yang disetujui admin untuk kitab & halaqoh itu. Belum ada = ustadz diarahkan ke Buat soal ujian atau Isi Nilai Manual. Lebih dari satu = ustadz memilih dulu. Kitab & halaqoh yang boleh dibuka mengikuti Jadwal Mengajar.
- **Cara koreksi sama persis dengan Tugas Mengoreksi Soal**, karena halamannya memang satu file (`asatid/penilaian/koreksi.blade.php`, mode scan kalau `$scan` terisi) dan usulannya dari `PembandingJawaban`. Bedanya: jawaban ditulis ustadz sambil melihat foto, kata kuncinya diketuk, atau terisi dari pembaca foto (di bawah). Kotak kosong = belum ditulis, jadi tidak langsung 0.
- **Sudah punya nilai** (kertas, HP, atau scan): ditanya dulu sebelum diganti. Setelah dikirim, koreksinya terkunci; perubahan lewat Isi Nilai Manual.
- **Kalau admin membetulkan soal** setelah lembar difoto: lembar yang belum dikirim ikut kunci yang baru. Yang sudah dinilai hanya ikut kalau pertanyaan & poinnya tetap sama.
- **File:** `Asatid\KoreksiScanController`, `Models/KoreksiScan`, `asatid/penilaian/koreksi-scan.blade.php`, `asatid/penilaian/partials/foto-lembar.blade.php`. Route `asatid.penilaian.ujian.scan.*`. Tabel `koreksi_scan` (migrasi `2026_12_25_100000`), satu baris per santri per soal.
- **Foto** diperkecil di HP (sisi terpanjang 1920 px, sekitar 0,3 MB), disimpan di `storage/app/private/koreksi-scan/<sesi>/<ujian>/`, hanya bisa dibuka ustadz yang mengajar kelas itu. Ikut terhapus saat admin menghapus satu santri, data Peserta (Hapus data), atau sesi. Letak foldernya hanya ditulis di `KoreksiScan::folderFoto()`.
- **Pembaca foto (gratis, jalan di laptop):** klik dua kali `baca-scan.bat`, biarkan jendelanya terbuka selama mengoreksi, tutup kalau sudah selesai. Alatnya Nuqta-Arabic-OCR lewat llama.cpp di `D:\pembaca-tulisan` (di luar proyek, tidak ikut git, sekitar 0,8 GB). Hanya bisa dihubungi dari komputer itu sendiri (`127.0.0.1:8090`), fotonya tidak dikirim ke layanan lain. Satu foto sekitar 35–50 detik. Kalau jendelanya tertutup, jawaban ditulis ustadz seperti biasa.
- **Foto dari website juga dibaca laptop** (2026-12-25), karena memori server 2 GB tidak kuat menjalankan alatnya. Selama `baca-scan.bat` terbuka, laptop menghubungi website (`POST /pembaca-scan`), mengambil foto yang belum dibaca, lalu mengirim balik tulisannya. Kotak jawaban di HP ustadz terisi sendiri.
  - Laptop harus menyala, layarnya tidak ditutup, dan ada internet. Foto yang masuk saat laptop mati dibaca begitu `baca-scan.bat` dibuka lagi. Lembar yang sedang dibuka ustadz didahulukan, yang semua soalnya sudah dinilai dilewati.
  - Pengaturannya di `.env` laptop: `PEMBACA_WEBSITE` (alamat website, hanya di laptop) dan `PEMBACA_KUNCI` (kunci rahasia, dikirim ke server oleh `deploy.sh` seperti token WhatsApp). Kunci diganti = jalankan `deploy.bat` lagi.
  - Pesan "Website belum mengenali laptop ini" = kuncinya di server belum sama atau kodenya belum di-deploy: jalankan `deploy.bat`.
- **Aturan hasil baca:** hanya mengisi kotak yang masih kosong dan belum dinilai, diberi tanda "Dibaca sistem", dan tidak pernah memberi nilai sendiri. Nilai untuk tulisan yang masih hasil baca tidak dipakai sebagai usulan santri lain. Foto yang dua kali gagal dibaca dilewati.
- **File pembaca foto:** `app/Support/PembacaLembar.php` (membaca foto dan memisahkan jawaban per soal), perintah `scan:baca` di `routes/console.php`, `PembacaScanController` (pintu di website untuk laptop, rutenya di `bootstrap/app.php`), kolom `bacaan` di tabel `koreksi_scan` (migrasi `2026_12_25_110000`). Tempat alatnya ditulis di `baca-scan.bat` (`ALAT=`).
- **Belum dicoba dengan tulisan santri asli.** Ujinya memakai lembar cetak aplikasi yang diisi tulisan buatan komputer. Foto miring masih terbaca, foto terbalik tidak. Cetakan lama yang titik-titiknya hitam lebih sulit dibaca daripada yang abu-abu.

---

## 4. Masalah yang sudah dibereskan

- **Formulir pendaftaran atau edit santri kadang "Server Error" (500).**
  - Penyebab: kolom **tujuan** dan **rencana** di database hanya muat 255 huruf.
  - Perbaikan: kolom diperbesar menjadi TEXT (migrasi `2026_11_12_100000_perbesar_tujuan_rencana_pendaftaran_siswas.php`), dan batas formulir menjadi 5.000 huruf.
- **Pesan error nomor WhatsApp keliru ("harus huruf Arab").**
  - Perbaikan: pesan dibetulkan di formulir pendaftaran santri dan di halaman edit asatid/admin.
  - Contoh nomor di formulir sekarang `+6281234567890`.
- **Paket composer punya 100 catatan keamanan (2026-12-18).**
  - Perbaikan: `composer update` (65 paket produksi + 16 paket alat pengembang). Laravel 13.24 → 13.48, Symfony 8.1 → 8.2, Guzzle 7 → 8 (dipakai `Http::` di `WhatsAppService`), dll. Audit sekarang bersih.
  - Diuji: 117 halaman GET admin/asatid/siswa/publik tanpa error 500, Export Data Santri semua format, WhatsAppService dengan kiriman palsu, semua tampilan Blade terkompilasi.
  - Tes contoh bawaan `tests/Feature/ExampleTest.php` memang gagal (database tes kosong tanpa tabel), bukan karena update.

---

## 5. Belum dikerjakan (bisa diminta nanti)

- **Penilaian Kelas & Pelajaran:** Nilai Harian, Ujian Lisan, dan Ujian (kertas maupun lewat HP) sudah jadi.
- **Kelulusan:** menunya disembunyikan, menunggu perbaikan. Kalau ditampilkan lagi, hapus `admin.kelulusan.*` dari pola "Laporan Kelulusan" di `MenuAdmin`.

- **Formulir pendaftaran online**, perbaikan yang sudah diusulkan tapi belum dipasang:
  - WhatsApp dikirim *setelah* peserta mendapat jawaban, supaya formulir tidak tertahan saat Fonnte lambat;
  - cegah tombol Kirim terpencet dua kali;
  - ambil token baru otomatis kalau sesi halaman habis, supaya isian tidak hilang;
  - cek total ukuran berkas sebelum dikirim.
  - Pola yang sama berlaku untuk formulir asatid dan admin.
- **Terjemahan:**
  - Pesan dari sistem (notifikasi lonceng, pesan berhasil/gagal) belum ikut diterjemahkan.
  - Nama hari dan bulan masih bahasa Indonesia.
- **Halaman publik dan login** belum punya tombol bahasa dan belum berbalik kanan-ke-kiri.
- **Cache terjemahan:** kalau tab Bahasa dibuka sebelum tabel `terjemahan` dibuat di server, daftarnya bisa "tersangkut kosong". Untuk sementara jalankan `php artisan optimize:clear`. Kodenya bisa diperbaiki supaya tidak terjadi lagi.
- **Foto 404 di server:** file fotonya tidak ada di server. Ini bukan penyebab gagal simpan.
- **Pencarian (2026-12-18):**
  - Kotak "Cari Santri, Ustadz..." di bar atas admin (`layouts/admin.blade.php`) hanya hiasan, belum mencari apa pun.
  - Pencarian nama ustadz/admin belum memakai aturan Arab `cocokCari` / `TeksCari`.
- **Peringatan PHP 8.5 di laptop (2026-12-18):** "null sebagai kunci array" masih muncul di:
  - `AdminSantriController::teksCari` (baris ±417–419, kode lama);
  - `PesanPesertaController` baris 42, `PengaturanController` baris 47, `BukuKasController` baris 29;
  - tampilan `partials/detail-santri.blade.php`.
  - Di server (PHP 8.4) tidak muncul. Cara memperbaiki: lihat catatan "null kunci" (cek kunci dulu sebelum dipakai).
- **Batang "Simpan" di halaman asatid (2026-12-22):** di Nilai Harian, Ujian Lisan, Nilai Ujian, Catatan, dan Soal Ujian batangnya berada di ujung halaman, bukan menempel di bawah layar. Penyebabnya `.anim-naik` di `layouts/asatid.blade.php` (`both` membuat `fixed` ikut kerangka halaman). Di `koreksi.blade.php` sudah diakali. Kalau diperbaiki untuk semua, tombol status koneksi perlu dinaikkan juga.
- **Semua halaman admin versi HP:** Tahap 1–3 selesai (2026-11-05). Sisa kecil: geser jadwal di tampilan per hari Jadwal (HP) belum ada (hapus sudah bisa lewat Pengaturan); beberapa kata baru belum diterjemahkan Arab ("Pilih semua", "Diubah", "Nonaktif").
- **Admin ikut mengabsen kegiatan (2026-11-14):** Penilaian > Absensi Kegiatan (menu dipindah dari AKADEMIK ke PENILAIAN; alamat tetap `admin/absensi-kegiatan`). Kartu kegiatan yang **aktif** punya tombol **Absen** → `admin.absensi-kegiatan.catat` (`AbsensiKegiatanController@catat/simpanCatatan/status`). Halaman catat (pindai QR / cari nama) dipakai bersama asatid & admin: tampilan `absensi/partials/catat-kegiatan.blade.php` (variabel `$rute` simpan/status/selesai), aturan simpan `App\Support\CatatKegiatan`. Catatan admin & asatid saling terlihat (pembaruan 10 detik); kegiatan nonaktif/ditutup ditolak.

### Alat pengembang: Alt + Klik → VS Code (2026-11-17, hanya lokal)
- Di browser lokal: tahan **Alt** → area disorot + label `file.blade.php:baris`; **Alt + Klik** → VS Code membuka file Blade itu di barisnya (`vscode://file/...`).
- Sekarang berupa **paket Composer** `lokal/blade-ke-vscode` di folder `D:/laragon/www/paket/blade-ke-vscode` (README berisi cara pasang di proyek lain). Di proyek ini dipasang `require-dev` lewat repositori `path` → server (`composer install --no-dev` di Dockerfile) tidak ikut memasang & tidak butuh folder paket (sudah diuji).
- Cara kerja: saat Blade dikompilasi, tiap tag HTML di `resources/views` diberi `data-sumber="resources/views/...:baris"` (dilewati: isi script/style/svg, `{{ }}`, `{!! !!}`, `@php`, argumen direktif, komentar Blade, `<x-…>`); middleware grup web menyisipkan skrip sebelum `</body>`.
- Aktif hanya bila `APP_ENV=local`. `.env`: `BLADE_KE_VSCODE=false` (matikan), `BLADE_KE_VSCODE_EDITOR=cursor|phpstorm|…`, `BLADE_KE_VSCODE_FOLDER=` (bila jalan di Docker). Setelah mengubah: `php artisan view:clear`.
