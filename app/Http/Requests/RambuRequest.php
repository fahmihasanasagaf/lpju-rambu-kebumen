<?php

namespace App\Http\Requests;

use App\Models\Rambu;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Validasi rambu: aturan aset ditambah jenis rambu dari config/rambu-jenis.php.
 */
class RambuRequest extends AssetRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $allowed = array_values((array) config('rambu-jenis.kategori', []));

        // Saat edit, nilai lama record ini tetap diterima agar data lama bisa disimpan ulang tanpa diubah.
        $current = $this->isCreating() ? null : Rambu::find($this->route('rambu') ?? $this->route('id'))?->jenis_rambu;
        if (filled($current)) {
            $allowed[] = $current;
        }

        return [
            ...parent::rules(),
            'jenis_rambu' => [$this->isCreating() ? 'required' : 'sometimes', 'string', 'max:255', Rule::in($allowed)],
        ];
    }
}
