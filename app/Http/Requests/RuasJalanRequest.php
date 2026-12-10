<?php

namespace App\Http\Requests;

use App\Models\JenisAset;
use App\Models\KategoriAset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * "Tambah per ruas jalan": setiap titik adalah satu aset dengan jenis (LPJU, rambu, APIL, atau jenis tambahan
 * `lain-{id}` dari Master data), kategori, koordinat,
 * dan datanya sendiri. Kolom di luar `titik` adalah data awal: dipakai untuk titik yang tidak mengisi kolom itu.
 * Dipakai Web\RuasJalanController dan Api\RuasJalanController.
 */
class RuasJalanRequest extends FormRequest
{
    /** Batas titik per simpan agar satu permintaan tetap ringan. */
    public const MAX_TITIK = 100;

    /** Batas foto per simpan: PHP bawaan hanya menerima 20 file per permintaan (max_file_uploads). */
    public const MAX_FOTO = 20;

    /** Kolom aset yang boleh diisi per titik atau lewat data awal. */
    public const KOLOM_DATA = ['desa_id', 'sumber_dana_id', 'kewenangan', 'alamat', 'ruas_jalan', 'tahun_anggaran', 'tanggal_diterima', 'tanggal_pasang', 'status'];

    /**
     * Hak akses dijaga middleware role di rute.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Isi kolom yang kosong pada setiap titik dengan data awal, lalu yang divalidasi adalah data lengkap per titik.
     */
    protected function prepareForValidation(): void
    {
        $dataAwal = array_filter($this->only(self::KOLOM_DATA), 'filled');
        $titik = $this->input('titik');
        if (! is_array($titik)) {
            return;
        }

        $this->merge(['titik' => array_map(
            fn ($point) => is_array($point) ? [...$dataAwal, ...array_filter($point, 'filled')] : $point,
            $titik,
        )]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'titik' => ['required', 'array', 'min:1', 'max:'.self::MAX_TITIK],
            'titik.*.jenis' => ['required', Rule::in([...array_keys(KategoriAset::KOLOM), ...JenisAset::pluck('id')->map(fn (int $id): string => "lain-{$id}")])],
            'titik.*.desa_id' => ['required', 'integer', 'exists:desa,id'],
            'titik.*.sumber_dana_id' => ['nullable', 'integer', 'exists:sumber_dana,id'],
            'titik.*.kewenangan' => ['nullable', 'string', Rule::in(array_keys(config('aset.kewenangan')))],
            'titik.*.alamat' => ['required', 'string', 'max:255'],
            'titik.*.ruas_jalan' => ['nullable', 'string', 'max:255'],
            'titik.*.tahun_anggaran' => ['nullable', 'integer'],
            'titik.*.tanggal_diterima' => ['nullable', 'date'],
            'titik.*.tanggal_pasang' => ['nullable', 'date'],
            'titik.*.status' => ['nullable', 'in:baik,rusak,perbaikan'],
            'titik.*.foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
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
                if (is_string($jenis) && str_starts_with($jenis, 'lain-') && filled($titik['foto'] ?? null)) {
                    $validator->errors()->add("titik.{$urutan}.foto", 'Jenis aset tambahan belum mendukung foto (titik '.($urutan + 1).').');
                }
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
    public function attributes(): array
    {
        return [
            'titik.*.jenis' => 'jenis aset',
            'titik.*.desa_id' => 'desa',
            'titik.*.sumber_dana_id' => 'sumber dana',
            'titik.*.alamat' => 'alamat',
            'titik.*.tahun_anggaran' => 'tahun anggaran',
            'titik.*.tanggal_pasang' => 'tanggal pasang',
            'titik.*.status' => 'status',
            'titik.*.foto' => 'foto',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titik.required' => 'Tandai minimal satu titik aset di peta.',
            'titik.max' => 'Maksimal '.self::MAX_TITIK.' titik sekali simpan.',
            'titik.*.foto.max' => 'Foto terlalu besar: maksimal 2 MB (JPG, PNG, atau WEBP).',
        ];
    }
}
