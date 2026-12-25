{{--
    Lembar soal ujian untuk dicetak (tombol Print di Penilaian > Kelas & Pelajaran > Ujian > Soal Ujian).
    Letak, ukuran, dan warnanya sama dengan file Word-nya (resources/word/lembar-ujian.docx), kertas F4.
    CSS ditulis di sini, bukan Tailwind, karena semua ukurannya milimeter di kertas. Tailwind + Vue hanya untuk bilah tombol.
    Data dari App\Support\LembarUjian::data: $namaFile, $pelajaran, $tahun, $butir, $warna (pertama & kedua).
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=840">
    <title>{{ $namaFile }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* margin 0 = tanggal & alamat situs tidak ikut tercetak; jarak tepi diatur di .lembar dan .jarak */
        @page { size: 210mm 330mm; margin: 0; }
        /* Untuk soal Latin: huruf ini hanya dipakai kata Arab di dalamnya */
        @font-face { font-family: 'Naskh Arab'; src: local('KFGQPC Uthman Taha Naskh Bold'); unicode-range: U+600-6FF, U+750-77F, U+8A0-8FF, U+FB50-FDFF, U+FE70-FEFF; }
        .lembar { width: 210mm; padding: 2mm 5mm 0; color: #000; -webkit-print-color-adjust: exact; print-color-adjust: exact; font: bold 12pt/1.688 Dubai, 'Amiri Kitab', Arial, sans-serif; }
        .lembar td, .lembar th { padding: 0 1.9mm; vertical-align: top; }
        .lembar .titik { overflow: hidden; white-space: nowrap; }

        /* Kop: kotak sudut bulat bergaris tebal + tipis */
        .kop { position: relative; height: 48.05mm; border: 3pt solid #000; border-radius: 24.4pt; }
        .kop::after { content: ''; position: absolute; inset: 1pt; border: 1pt solid #000; border-radius: 20.4pt; }
        .kop img { position: absolute; }
        .kop .basmalah { top: 3.1mm; left: 50%; width: 42.9mm; margin-left: -21.45mm; }
        .kop .logo { top: 5.1mm; left: 7.4mm; width: 29.95mm; }
        .kop table { position: absolute; top: 13.7mm; left: 2.9mm; width: 192.2mm; table-layout: fixed; }
        .kop td { height: 11mm; }
        .kop .judul { text-align: center; }
        .kop u { text-underline-offset: 1.5pt; text-decoration-thickness: .75pt; text-decoration-skip-ink: none; }

        /* Tabel soal: kepala tabel & jarak tepi atas / bawah diulang di setiap halaman */
        .soal { width: 190.2mm; margin: 0 auto; table-layout: fixed; border-collapse: collapse; }
        .soal th, .soal td { border: .5pt solid #000; }
        .soal .jarak td { height: 7.8mm; border: 0; }
        .soal th { height: 7.4mm; background: {{ $warna[0]['kotak'] }}; color: {{ $warna[0]['tulisan'] }}; }
        .soal td { height: 9.15mm; }
        .soal .warna2 { background: {{ $warna[1]['kotak'] }}; color: {{ $warna[1]['tulisan'] }}; }
        .soal tbody { break-inside: avoid; }
        .soal p { font: bold 12pt/1.685 'KFGQPC Uthman Taha Naskh', 'Amiri Kitab', 'Times New Roman', serif; }
        .soal p[dir=ltr] { font-family: 'Naskh Arab', 'Amiri Kitab', 'Times New Roman', serif; }
        .soal .titik { font-weight: normal; color: #a6a6a6; } /* abu-abu: tulisan santri di atasnya lebih mudah dibaca alat baca (scan:baca) */

        @media screen { .lembar { min-height: 330mm; margin: 1rem auto; background: #fff; box-shadow: 0 1px 6px #0003; } }
    </style>
</head>
<body class="bg-slate-200 print:bg-white">
    <div id="bilah-cetak" class="print:hidden sticky top-0 z-10 bg-white border-b border-slate-200 shadow-sm pointer-coarse:[zoom:2]">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
            <div>
                <p class="font-bold text-slate-800" dir="auto">{{ $namaFile }}</p>
                <p class="text-xs text-slate-500">{{ __('Kertas F4 (21 x 33 cm)') }}</p>
            </div>
            <button type="button" @click="cetak" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">{{ __('Print') }}</button>
        </div>
    </div>

    <main class="lembar" lang="ar" dir="rtl">
        <header class="kop">
            <img src="{{ asset('images/lembar-ujian/basmalah.png') }}" alt="بسم الله الرحمن الرحيم" class="basmalah">
            <img src="{{ asset('images/lembar-ujian/logo.png') }}" alt="دار المصطفى" class="logo">
            <table>
                <colgroup><col style="width: 42.3mm"><col style="width: 5mm"><col style="width: 47.5mm"><col style="width: 17.5mm"><col style="width: 5mm"><col style="width: 40.2mm"><col></colgroup>
                <tr>
                    <td colspan="6" class="judul">الاختبار <u>في {{ $pelajaran }}</u> في دورة القبول بدار المصطفى {{ $tahun }} هـ</td>
                    <td></td>
                </tr>
                @foreach ([['الاسم بحسب الجواز', 'الحلقة'], ['المنطقة', 'التاريخ']] as [$kanan, $kiri])
                <tr>
                    <td>{{ $kanan }}</td><td>:</td><td class="titik">{{ str_repeat('. ', 20) }}</td>
                    <td>{{ $kiri }}</td><td>:</td><td class="titik">{{ str_repeat('. ', 14) }}</td>
                    <td></td>
                </tr>
                @endforeach
            </table>
        </header>

        <table class="soal">
            <colgroup><col style="width: 10mm"><col><col style="width: 7.5mm"></colgroup>
            <thead>
                <tr class="jarak"><td colspan="3"></td></tr>
                <tr><th>ر</th><th>السؤال</th><th>ن</th></tr>
            </thead>
            <tfoot>
                <tr class="jarak"><td colspan="3"></td></tr>
            </tfoot>
            @foreach ($butir as $b)
            <tbody>
                <tr>
                    <td rowspan="2" class="warna2">{{ $b['no'] }}</td>
                    <td class="warna2">
                        @foreach ($b['baris'] as $baris)
                        <p dir="{{ $baris['arab'] ? 'rtl' : 'ltr' }}">{{ $baris['teks'] }}</p>
                        @endforeach
                    </td>
                    <td rowspan="2" class="warna2"></td>
                </tr>
                <tr><td><p class="titik">{{ str_repeat('. ', 102) }}</p></td></tr>
            </tbody>
            @endforeach
        </table>
    </main>

    <script type="module">
        window.Vue.createApp({ methods: { cetak() { window.print(); } } }).mount('#bilah-cetak');
    </script>
</body>
</html>
