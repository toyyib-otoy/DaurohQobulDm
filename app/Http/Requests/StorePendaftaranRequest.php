<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        throw new \Illuminate\Http\Exceptions\HttpResponseException(
            response()->json([
                'message' => __('Data belum valid.'),
                'errors'  => $validator->errors(),
            ], 422)
        );
    }



    public function rules(): array
    {
        $polaArab = '/\A[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\s،؛؟.\x{0027}-]+\z/u';

        return [
            // Step 1: Data pribadi
            'nama_lengkap' => [
                'required',
                'string',
                'max:150',
            ],

            'nama_lengkap_arab' => [
                'required',
                'string',
                'max:150',
                "regex:$polaArab",
            ],

            'tempat_lahir' => [
                'required',
                'string',
                'max:100',
                "regex:$polaArab",
            ],

            'tanggal_lahir' => [
                'required',
                'date',
                'before:today',
            ],

            'status_pernikahan' => [
                'required',
                'in:K,L',
            ],

            'no_hp' => [
                'required',
                'string',
                'regex:/^\+62[0-9]+$/',
                'max:20',
            ],

            // Step 2: Alamat
            'provinsi' => [
                'required',
                'string',
                'max:100',
                "regex:$polaArab",
            ],

            'kota' => [
                'required',
                'string',
                'max:100',
                "regex:$polaArab",
            ],

            'kecamatan' => [
                'required',
                'string',
                'max:100',
                "regex:$polaArab",
            ],

            'kelurahan' => [
                'required', // wajib (sama dengan formulir di browser)
                'string',
                'max:100',
                "regex:$polaArab",
            ],

            'alamat' => [
                'required',
                'string',
                'max:500',
                "regex:$polaArab",
            ],

            // Step 3: Data wali dan penghubung
            'nama_wali' => [
                'required',
                'string',
                'max:150',
                "regex:$polaArab",
            ],

            'pekerjaan_wali' => [
                'nullable',
                'string',
                'max:100',
                "regex:$polaArab",
            ],

            'hubungan_wali' => [
                'nullable',
                'string',
                'max:100',
                "regex:$polaArab",
            ],

            'no_hp_wali' => [
                'required',
                'regex:/^(\+62|62)8[0-9]{7,12}$/',
            ],

            'nama_muarrif' => [
                'required', // wajib (sama dengan formulir di browser)
                'string',
                'max:150',
                "regex:$polaArab",
            ],

            'no_hp_muarrif' => [
                'required', // wajib (sama dengan formulir di browser)
                'regex:/^(\+62|62)8[0-9]{7,12}$/',
            ],

            'nama_butuh' => [
                'required', // wajib (sama dengan formulir di browser)
                'string',
                'max:150',
                "regex:$polaArab",
            ],

            'no_hp_nya' => [
                'required', // wajib (sama dengan formulir di browser)
                'regex:/^(\+62|62)8[0-9]{7,12}$/',
            ],

            // Step 4: Riwayat pendidikan pondok
            'riwayat_pondok' => [
                'required',
                'array',
                'min:1',
                'max:5',
            ],

            'riwayat_pondok.*.asal_pondok' => [
                'required',
                'string',
                'max:255',
            ],

            'riwayat_pondok.*.nama_pengasuh' => [
                'required',
                'string',
                'max:255',
            ],

            'riwayat_pondok.*.nama_daerah' => [
                'required',
                'string',
                'max:255',
            ],

            'riwayat_pondok.*.tahun_belajar' => [
                'required',
                'integer',
                'min:0',
                'max:30',
            ],

            'pendidikan_terakhir' => [
                'required',
                'in:K,L,M,o',
            ],

            'nama_sekolah' => [
                'required', // wajib (sama dengan formulir di browser)
                'string',
                'max:100',
                "regex:$polaArab",
            ],

            'nama_daerah' => [
                'required', // wajib (sama dengan formulir di browser)
                'string',
                'max:100',
                "regex:$polaArab",
            ],

            // Riwayat kitab
            'riwayat_kitab' => [
                'required',
                'array',
                'min:1',
                'max:20',
            ],

            'riwayat_kitab.*.nama_kitab' => [
                'required',
                'string',
                'max:255',
            ],

            'riwayat_kitab.*.fan_kitab' => [
                'required',
                'string',
                'in:فقه,أصول الفقه,نحو,صرف,توحيد,مصطلح الحديث,تجويد,سيرة النبي,منطق,وغيرها',
            ],

            'riwayat_kitab.*.sudah_diujikan' => [
                'required',
                'in:sudah,belum',
            ],

            // Step 5: Data tambahan dan akun
            'marhalah' => [
                'required',
                'string',
                'max:100',
            ],

            'lama_belajar' => [
                'required',
                'string',
                'max:100',
            ],

            'kesehatan' => [
                'required',
                'string',
                'max:255',
            ],

            'status_ekonomi' => [
                'required',
                'string',
                'max:100',
            ],

            'persentasimuslim' => [
                'required',
                'numeric',
                'min:0',
                'max:100',
            ],

            'alumni' => [
                'required',
                'string',
                'max:100',
            ],

            'tujuan' => [
                'required',
                'string',
                'max:5000', // kolom TEXT (lihat migrasi 2026_11_12_100000)
            ],

            'rencana' => [
                'required',
                'string',
                'max:5000', // kolom TEXT (lihat migrasi 2026_11_12_100000)
            ],

            'pernah_dauroh' => [
                'required',
                'in:tidak,ya',
            ],

            'email_login'    => ['required', 'email', 'max:255', 'unique:pendaftaran_siswas,email', 'unique:users,email'],
            'password_login' => ['required', 'string', 'min:8', 'max:100'],

            // Step 6: Berkas dan persetujuan
            'berkas_foto' => [
                'required',
                'image',
                'max:5120',
            ],

            'berkas_rekomendasi' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],

            'berkas_raport_ijazah' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],

            'berkas_izin_belajar' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],

            // Catatan peserta untuk admin (boleh kosong)
            'catatan_peserta' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'setuju' => [
                'accepted',
            ],
        ];
    }



    protected function prepareForValidation(): void
    {
        // Pendaftaran dinonaktifkan admin (PSB > Data Masuk Peserta) -> tolak sebelum validasi
        abort_unless(\App\Models\PendaftaranSiswa::pendaftaranDibuka(), 403, __('Mohon maaf, pendaftaran sedang ditutup.'));

        $riwayat = $this->input('riwayat_pondok');

        if (is_string($riwayat)) {
            $decoded = json_decode($riwayat, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                $this->merge([
                    'riwayat_pondok' => $decoded,
                ]);
            }
        }
    }

    public function messages(): array
    {
        return [
            'required'         => __(':attribute wajib diisi.'),
            'digits'           => __(':attribute harus :digits digit angka.'),
            'image'            => __(':attribute harus berupa gambar.'),
            'max'              => __(':attribute terlalu besar atau terlalu panjang.'),
            'accepted'         => __('Anda harus menyetujui pernyataan kebenaran data.'),
            'string'           => __(':attribute harus berupa teks.'),
            'date'             => __(':attribute bukan tanggal yang benar.'),
            'before'           => __(':attribute harus sebelum hari ini.'),
            'in'               => __('Pilihan :attribute tidak valid. Silakan pilih ulang.'),
            'numeric'          => __(':attribute harus berupa angka.'),
            'integer'          => __(':attribute harus berupa angka bulat.'),
            'array'            => __(':attribute belum diisi dengan benar.'),
            'file'             => __(':attribute harus berupa berkas.'),
            'mimes'            => __(':attribute harus berformat JPG, PNG, atau PDF.'),
            'email'            => __('Format :attribute tidak valid.'),
            'unique'           => __(':attribute ini sudah dipakai.'),
            'min'              => __(':attribute terlalu kecil atau terlalu pendek.'),
            'persentasimuslim.max' => __('Persentase muslim maksimal 100.'),
            'riwayat_pondok.*.tahun_belajar.max' => __('Lama belajar maksimal 30 tahun.'),
            'riwayat_pondok.min' => __('Minimal isi satu riwayat pondok.'),
            'riwayat_pondok.max' => __('Maksimal 5 riwayat pondok.'),
            'berkas_*.max'      => __(':attribute maksimal 5 MB.'),
            'berkas_*.uploaded' => __(':attribute gagal diunggah. Pastikan ukurannya maksimal 5 MB lalu coba lagi.'),
            // Pesan nomor WhatsApp HARUS di atas '*.regex': Laravel memakai pesan pertama yang cocok,
            // jadi tanpa ini nomor yang salah ditolak dengan pesan "harus huruf Arab".
            'no_hp.regex' => __('Format nomor WhatsApp tidak valid (contoh: +6281234567890).'),
            'no_hp_wali.regex' => __('Format nomor WhatsApp wali tidak valid (contoh: +6281234567890).'),
            'no_hp_muarrif.regex' => __('Format nomor WhatsApp muarrif tidak valid (contoh: +6281234567890).'),
            'no_hp_nya.regex' => __('Format nomor WhatsApp yang bisa dihubungi tidak valid (contoh: +6281234567890).'),

            'riwayat_kitab.required' => __('Riwayat kitab wajib diisi.'),
            'riwayat_kitab.min' => __('Minimal masukkan satu kitab.'),
            'riwayat_kitab.max' => __('Maksimal 20 kitab.'),
            'riwayat_kitab.*.nama_kitab.required' => __('Nama kitab wajib diisi.'),
            'riwayat_kitab.*.fan_kitab.required' => __('Fan kitab wajib dipilih.'),
            'riwayat_kitab.*.fan_kitab.in' => __('Pilihan fan kitab tidak valid.'),
            'riwayat_kitab.*.sudah_diujikan.required' => __('Status ujian wajib dipilih.'),
            'riwayat_kitab.*.sudah_diujikan.in' => __('Status ujian tidak valid.'),
            '*.regex' => __('Kolom ini harus ditulis menggunakan huruf Arab.'),
            'email_login.required' => __('Email login wajib diisi.'),
            'email_login.email' => __('Format email tidak valid.'),
            'email_login.unique' => __('Email ini sudah digunakan. Silakan gunakan email lain.'),
            'password_login.required' => __('Password login wajib diisi.'),
            'password_login.min' => __('Password minimal 8 karakter.'),


        ];
    }

    public function attributes(): array
    {
        return [
            'nama_lengkap' => __('Nama lengkap'),
            'nama_lengkap_arab' => __('Nama lengkap bahasa arab'),
            'tempat_lahir' => __('Tempat lahir'),
            'tanggal_lahir' => __('Tanggal lahir'),
            'status_pernikahan' => __('Status pernikahan'),
            'no_hp' => __('Nomor WhatsApp'),
            'alamat' => __('Alamat'),
            'provinsi' => __('Provinsi'),
            'kota' => __('Kota/Kabupaten'),
            'kecamatan' => __('Kecamatan'),
            'kelurahan' => __('Kelurahan/Desa'),
            'nama_wali' => __('Nama wali'),
            'pekerjaan_wali' => __('Pekerjaan wali'),
            'pendidikan_terakhir' => __('Pendidikan terakhir'),
            'nama_sekolah' => __('Nama sekolah'),
            'hubungan_wali' => __('Hubungan dengan wali'),
            'no_hp_wali' => __('Nomor WhatsApp wali'),
            'nama_muarrif' => __('Nama Muarrif'),
            'no_hp_muarrif' => __('Nomor WhatsApp muarrif'),
            'nama_butuh' => __('Nama Yang Bisa Di Hubungi'),
            'no_hp_nya' => __('Nomor WhatsApp yang bisa dihubungi'),
            'asal_pondok' => __('Asal pondok'),
            'nama_pengasuh' => __('Nama pengasuh'),
            'nama_daerah' => __('Nama daerah'),
            'tahun_belajar' => __('Tahun belajar'),
            'nama_kitab' => __('Nama kitab'),
            'fan_kitab' => __('Fan kitab'),
            'sudah_diujikan' => __('Status ujian'),
            'riwayat_pondok' => __('Riwayat pondok'),
            'riwayat_pondok.*.asal_pondok' => __('Asal pondok'),
            'riwayat_pondok.*.nama_pengasuh' => __('Nama pengasuh'),
            'riwayat_pondok.*.nama_daerah' => __('Nama daerah pondok'),
            'riwayat_pondok.*.tahun_belajar' => __('Lama belajar'),
            'riwayat_kitab' => __('Riwayat kitab'),
            'riwayat_kitab.*.nama_kitab' => __('Nama kitab'),
            'riwayat_kitab.*.fan_kitab' => __('Fan kitab'),
            'riwayat_kitab.*.sudah_diujikan' => __('Status ujian kitab'),
            'marhalah' => __('Marhalah'),
            'lama_belajar' => __('Lama belajar'),
            'kesehatan' => __('Kesehatan'),
            'status_ekonomi' => __('Status ekonomi'),
            'persentasimuslim' => __('Persentase muslim'),
            'alumni' => __('Alumni'),
            'tujuan' => __('Tujuan'),
            'rencana' => __('Rencana'),
            'pernah_dauroh' => __('Pernah mengikuti Dauroh Qobul'),
            'email_login' => __('Email login'),
            'password_login' => __('Password login'),
            'berkas_foto' => __('Berkas pas foto'),
            'berkas_rekomendasi' => __('Berkas surat rekomendasi'),
            'berkas_raport_ijazah' => __('Berkas raport/ijazah terakhir'),
            'berkas_izin_belajar' => __('Berkas surat izin belajar dari orang tua/wali'),
            'catatan_peserta' => __('Catatan untuk admin'),
            'setuju' => __('Pernyataan kebenaran data'),
        ];
    }
}
