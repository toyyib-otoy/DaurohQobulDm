<?php

// Pesan isian bawaan dalam bahasa Arab. Teks Indonesianya di lang/id/validation.php;
// terjemahannya diisi admin di Sistem > Pengaturan > Bahasa (halaman "Pesan dari sistem").

$isi = require __DIR__ . '/../id/validation.php';

array_walk_recursive($isi, function (&$teks) {
    $teks = __($teks, [], 'ar');
});

return $isi;
