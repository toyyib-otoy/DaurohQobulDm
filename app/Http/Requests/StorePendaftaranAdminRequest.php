<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi formulir pendaftaran admin.
 * Aturan tiap isian disamakan dengan pendaftaran asatid.
 */
class StorePendaftaranAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $polaArab = '/\A[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\s،؛؟.\x{0027}-]+\z/u';

        return [
            'nama_lengkap'      => ['required', 'string', 'max:150'],
            'nama_lengkap_arab' => ['required', 'string', 'max:150', "regex:$polaArab"],
            'alamat'            => ['required', 'string', 'max:500', "regex:$polaArab"],
            'no_hp'             => ['required', 'string', 'regex:/^\+62[0-9]+$/', 'max:20'],

            // Email tidak boleh sudah dipakai pendaftar lain atau akun mana pun
            'email_login'       => [
                'required', 'email', 'max:255',
                'unique:pusat.pendaftaran_admin,email', // data asatid & admin ada di database utama
                'unique:pusat.pendaftaran_asatid,email',
                'unique:pendaftaran_siswas,email',
                'unique:users,email',
                'unique:pusat.users,email',
            ],
            'password_login'    => ['required', 'string', 'min:8', 'max:100'],

            'berkas_foto'       => ['required', 'image', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'required'                => __(':attribute wajib diisi.'),
            'image'                   => __(':attribute harus berupa gambar.'),
            'max'                     => __(':attribute terlalu besar atau terlalu panjang.'),
            'no_hp.regex'             => __('Format nomor WhatsApp tidak valid (contoh: +6281234567890).'),
            '*.regex'                 => __('Kolom ini harus ditulis menggunakan huruf Arab.'),
            'email_login.required'    => __('Email login wajib diisi.'),
            'email_login.email'       => __('Format email tidak valid.'),
            'email_login.unique'      => __('Email ini sudah digunakan. Silakan gunakan email lain.'),
            'password_login.required' => __('Password login wajib diisi.'),
            'password_login.min'      => __('Password minimal 8 karakter.'),
            'berkas_foto.max'         => __('Pas foto maksimal 5 MB.'),
            'berkas_foto.uploaded'    => __('Pas foto gagal diunggah. Pastikan ukurannya maksimal 5 MB lalu coba lagi.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_lengkap'      => __('Nama lengkap'),
            'nama_lengkap_arab' => __('Nama lengkap bahasa arab'),
            'alamat'            => __('Alamat'),
            'no_hp'             => __('Nomor WhatsApp'),
            'email_login'       => __('Email login'),
            'password_login'    => __('Password login'),
            'berkas_foto'       => __('Pas foto'),
        ];
    }
}
