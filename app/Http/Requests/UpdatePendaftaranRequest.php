<?php

namespace App\Http\Requests;

use App\Models\PendaftaranSiswa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Aturan isian saat ADMIN mengedit data pendaftar.
 * Sengaja tidak memaksa huruf Arab (admin boleh memperbaiki data apa adanya).
 * Status, nomor pendaftaran, kode QR, dan akun tidak bisa diubah dari sini.
 */
class UpdatePendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Pembatasan akses sudah dilakukan middleware route (auth + peran:admin)
        return true;
    }

    public function rules(): array
    {
        $hp = ['required', 'regex:/^(\+62|62)8[0-9]{7,12}$/'];
        $p  = $this->route('pendaftaran'); // pendaftar yang sedang diedit

        return [
            // Data pribadi
            'nama_lengkap'      => 'required|string|max:150',
            'nama_lengkap_arab' => 'required|string|max:150',
            'tempat_lahir'      => 'required|string|max:100',
            'tanggal_lahir'     => 'required|date|before:today',
            // Email login: wajib kalau sudah punya akun; tidak boleh sama dengan pendaftar / akun lain
            'email'             => [
                Rule::requiredIf(fn () => (bool) $p?->user_id), 'nullable', 'email', 'max:255',
                Rule::unique('pendaftaran_siswas', 'email')->ignore($p?->id),
                Rule::unique('users', 'email')->ignore($p?->user_id),
            ],
            'status_pernikahan' => ['required', Rule::in(array_keys(PendaftaranSiswa::STATUS_PERNIKAHAN))],
            'no_hp'             => $hp,

            // Alamat
            'provinsi'  => 'required|string|max:100',
            'kota'      => 'required|string|max:100',
            'kecamatan' => 'required|string|max:100',
            'kelurahan' => 'nullable|string|max:100',
            'alamat'    => 'required|string|max:500',

            // Wali & muarrif
            'nama_wali'      => 'required|string|max:150',
            'pekerjaan_wali' => 'nullable|string|max:150',
            'hubungan_wali'  => 'nullable|string|max:100',
            'no_hp_wali'     => $hp,
            'nama_muarrif'   => 'required|string|max:150',
            'no_hp_muarrif'  => $hp,
            'nama_butuh'     => 'required|string|max:150',
            'no_hp_nya'      => $hp,

            // Pendidikan formal
            'pendidikan_terakhir' => ['required', Rule::in(array_keys(PendaftaranSiswa::PENDIDIKAN_TERAKHIR))],
            'nama_sekolah'        => 'required|string|max:150',
            'nama_daerah'         => 'required|string|max:150',

            // Riwayat pondok (daftar; minimal 1, maksimal 5)
            'riwayat_pondok'                 => 'required|array|min:1|max:5',
            'riwayat_pondok.*.asal_pondok'   => 'required|string|max:150',
            'riwayat_pondok.*.nama_pengasuh' => 'required|string|max:150',
            'riwayat_pondok.*.nama_daerah'   => 'required|string|max:150',
            'riwayat_pondok.*.tahun_belajar' => 'required|integer|min:0|max:30',

            // Riwayat kitab (daftar; minimal 1, maksimal 20)
            'riwayat_kitab'                  => 'required|array|min:1|max:20',
            'riwayat_kitab.*.nama_kitab'     => 'required|string|max:150',
            'riwayat_kitab.*.fan_kitab'      => ['required', Rule::in(PendaftaranSiswa::FAN_KITAB)],
            'riwayat_kitab.*.sudah_diujikan' => ['required', Rule::in(['sudah', 'belum'])],

            // Data tambahan
            'marhalah'         => 'required|string|max:150',
            'lama_belajar'     => 'required|string|max:150',
            'kesehatan'        => 'required|string|max:255',
            'status_ekonomi'   => 'required|string|max:255',
            'persentasimuslim' => 'required|numeric|min:0|max:100',
            'alumni'           => 'required|string|max:255',
            'tujuan'           => 'required|string|max:5000',
            'rencana'          => 'required|string|max:5000',
            'pernah_dauroh'    => 'nullable|in:tidak,ya',

            // Berkas: boleh kosong (berarti tidak diganti)
            'berkas_foto'          => 'nullable|image|max:5120',
            'berkas_rekomendasi'   => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'berkas_raport_ijazah' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'berkas_izin_belajar'  => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => __(':attribute wajib diisi.'),
            'max'      => __(':attribute terlalu panjang atau terlalu besar.'),
            'in'       => __(':attribute tidak valid.'),
            'regex'    => __('Format :attribute tidak valid (contoh: 6281234567890 atau +6281234567890).'),
            'image'    => __(':attribute harus berupa gambar.'),
            'mimes'    => __(':attribute harus berformat JPG, PNG, atau PDF.'),
            'integer'  => __(':attribute harus berupa bilangan bulat.'),
            'numeric'  => __(':attribute harus berupa angka.'),
            'email'    => __('Format :attribute tidak valid.'),
            'unique'   => __(':attribute sudah dipakai pendaftar/akun lain.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_lengkap' => __('Nama lengkap'),
            'nama_lengkap_arab' => __('Nama lengkap (Arab)'),
            'tempat_lahir' => __('Tempat lahir'),
            'tanggal_lahir' => __('Tanggal lahir'),
            'email' => __('Email'),
            'status_pernikahan' => __('Status pernikahan'),
            'no_hp' => __('No. WhatsApp'),
            'provinsi' => __('Provinsi'),
            'kota' => __('Kota/Kabupaten'),
            'kecamatan' => __('Kecamatan'),
            'alamat' => __('Alamat'),
            'nama_wali' => __('Nama wali'),
            'no_hp_wali' => __('No. WhatsApp wali'),
            'nama_muarrif' => __('Nama muarrif'),
            'no_hp_muarrif' => __('No. WhatsApp muarrif'),
            'nama_butuh' => __('Nama kontak darurat'),
            'no_hp_nya' => __('No. WhatsApp kontak darurat'),
            'pendidikan_terakhir' => __('Pendidikan terakhir'),
            'nama_sekolah' => __('Nama sekolah'),
            'nama_daerah' => __('Daerah lembaga'),
            'riwayat_pondok' => __('Riwayat pondok'),
            'riwayat_pondok.*.asal_pondok' => __('Asal pondok'),
            'riwayat_pondok.*.nama_pengasuh' => __('Nama pengasuh'),
            'riwayat_pondok.*.nama_daerah' => __('Daerah pondok'),
            'riwayat_pondok.*.tahun_belajar' => __('Lama belajar di pondok'),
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
            'tujuan' => __('Tujuan belajar'),
            'rencana' => __('Rencana setelah lulus'),
            'pernah_dauroh' => __('Pernah mengikuti Dauroh Qobul'),
            'berkas_foto' => __('Pas foto'),
            'berkas_rekomendasi' => __('Surat rekomendasi'),
            'berkas_raport_ijazah' => __('Raport/ijazah'),
            'berkas_izin_belajar' => __('Surat izin belajar'),
        ];
    }
}
