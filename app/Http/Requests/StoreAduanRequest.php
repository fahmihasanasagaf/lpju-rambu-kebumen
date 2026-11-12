<?php

namespace App\Http\Requests;

use App\Models\Aduan;
use App\Rules\Recaptcha;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi aduan dari warga (tanpa login), dipakai Web\AduanController dan Api\AduanController.
 */
class StoreAduanRequest extends FormRequest
{
    /**
     * Form publik: siapa pun boleh mengirim, captcha dan batas kiriman per IP yang menyaring.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jenis_aset' => ['required', Rule::in(array_keys(config('aset.jenis')))],
            'aset_id' => ['required', 'integer'],
            'kategori_aduan' => ['required', Rule::in(Aduan::KATEGORI)],
            'nama_pelapor' => ['required', 'string', 'max:255'],
            'kontak_pelapor' => ['nullable', 'string', 'max:255'],
            'alamat_kejadian' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            // Form publik tanpa login: captcha mencegah kiriman massal oleh bot.
            'captcha_token' => ['required', 'string', new Recaptcha($this->ip())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'captcha_token.required' => 'Centang verifikasi captcha terlebih dahulu.',
            'foto.max' => 'Ukuran foto terlalu besar: maksimal 2 MB per file (JPG, PNG, atau WEBP).',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukuran file maksimal 2 MB dan format JPG, PNG, atau WEBP.',
        ];
    }
}
