<?php

namespace App\Http\Requests;

use App\Models\KategoriAset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi aset LPJU, dipakai controller Web dan Api; RambuRequest dan ApilRequest hanya mengganti jenisnya.
 * POST mewajibkan kolom utama; PUT (termasuk POST dengan _method=PUT untuk unggah foto) boleh sebagian.
 * Kategori (jenis_lpju, jenis_rambu, jenis_apil) diambil dari master data kategori aset.
 */
class AssetRequest extends FormRequest
{
    /** Kunci jenis aset di config/aset.php. */
    protected string $jenis = 'lpju';

    /**
     * Hak akses dijaga middleware role di rute.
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
        $required = $this->isCreating() ? 'required' : 'sometimes';

        return [
            'desa_id' => [$required, 'integer', 'exists:desa,id'],
            'sumber_dana_id' => ['nullable', 'integer', 'exists:sumber_dana,id'],
            'kewenangan' => ['nullable', 'string', Rule::in(array_keys(config('aset.kewenangan')))],
            'alamat' => [$required, 'string', 'max:255'],
            'ruas_jalan' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'tahun_anggaran' => ['nullable', 'integer'],
            'tanggal_diterima' => ['nullable', 'date'],
            'tanggal_pasang' => ['nullable', 'date'],
            'status' => [$this->isCreating() ? 'nullable' : 'sometimes', 'in:baik,rusak,perbaikan'],
            'keterangan_histori' => ['nullable', 'string', 'max:255'],
            'penanggung_jawab_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'operator')],
            KategoriAset::KOLOM[$this->jenis] => $this->kategoriRules(),
        ];
    }

    /**
     * Kategori wajib dipilih dari master data bila jenis aset ini sudah punya kategori.
     * Saat edit, nilai lama record ini tetap diterima agar data lama bisa disimpan ulang tanpa diubah.
     *
     * @return list<mixed>
     */
    protected function kategoriRules(): array
    {
        $allowed = KategoriAset::namaUntuk($this->jenis);
        $wajib = $allowed !== [];

        if (! $this->isCreating()) {
            $id = $this->route($this->jenis) ?? $this->route('id');
            $current = config('aset.jenis')[$this->jenis]::find($id)?->{KategoriAset::KOLOM[$this->jenis]};
            if (filled($current)) {
                $allowed[] = $current;
            }
        }

        return [$this->isCreating() ? ($wajib ? 'required' : 'nullable') : 'sometimes', $wajib ? 'string' : 'nullable', 'max:255', Rule::in($allowed)];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'foto.max' => 'Ukuran foto terlalu besar: maksimal 2 MB per file (JPG, PNG, atau WEBP).',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukuran file maksimal 2 MB dan format JPG, PNG, atau WEBP.',
            'penanggung_jawab_id.exists' => 'Petugas yang dipilih bukan akun operator.',
        ];
    }

    protected function isCreating(): bool
    {
        return $this->isMethod('POST');
    }
}
