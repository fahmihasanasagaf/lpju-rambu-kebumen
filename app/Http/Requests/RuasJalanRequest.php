<?php

namespace App\Http\Requests;

use App\Models\KategoriAset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * "Tambah per ruas jalan": kolom bersama untuk semua titik, lalu setiap titik punya jenis aset
 * (LPJU, rambu, APIL), kategori, dan koordinatnya sendiri. Dipakai Web\RuasJalanController dan Api\RuasJalanController.
 */
class RuasJalanRequest extends FormRequest
{
    /** Batas titik per simpan agar satu permintaan tetap ringan. */
    public const MAX_TITIK = 100;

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
        return [
            'desa_id' => ['required', 'integer', 'exists:desa,id'],
            'sumber_dana_id' => ['required', 'integer', 'exists:sumber_dana,id'],
            'alamat' => ['required', 'string', 'max:255'],
            'tahun_anggaran' => ['nullable', 'integer'],
            'tanggal_diterima' => ['nullable', 'date'],
            'tanggal_pasang' => ['nullable', 'date'],
            'status' => ['nullable', 'in:baik,rusak,perbaikan'],
            'titik' => ['required', 'array', 'min:1', 'max:'.self::MAX_TITIK],
            'titik.*.jenis' => ['required', Rule::in(array_keys(KategoriAset::KOLOM))],
            'titik.*.kategori' => ['nullable', 'string', 'max:255'],
            'titik.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'titik.*.longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * Kategori setiap titik harus ada di master data kategori aset untuk jenis asetnya,
     * dan wajib diisi bila jenis aset itu sudah punya kategori.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $pilihan = [];
            foreach ((array) $this->input('titik', []) as $urutan => $titik) {
                $jenis = $titik['jenis'] ?? null;
                if (! is_string($jenis) || ! isset(KategoriAset::KOLOM[$jenis])) {
                    continue;
                }

                $pilihan[$jenis] ??= KategoriAset::namaUntuk($jenis);
                $kategori = $titik['kategori'] ?? null;
                $label = config('aset.label')[$jenis] ?? strtoupper($jenis);
                if ($pilihan[$jenis] !== [] && ! in_array($kategori, $pilihan[$jenis], true)) {
                    $validator->errors()->add("titik.{$urutan}.kategori", "Pilih jenis {$label} untuk titik ".($urutan + 1).'.');
                } elseif ($pilihan[$jenis] === [] && filled($kategori)) {
                    $validator->errors()->add("titik.{$urutan}.kategori", "{$label} belum punya kategori di Master data.");
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titik.required' => 'Tandai minimal satu titik aset di peta.',
            'titik.max' => 'Maksimal '.self::MAX_TITIK.' titik sekali simpan.',
        ];
    }
}
