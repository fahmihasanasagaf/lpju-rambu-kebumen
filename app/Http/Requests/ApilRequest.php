<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Validasi APIL: aturan aset ditambah jenis APIL dari config/aset.php.
 */
class ApilRequest extends AssetRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'jenis_apil' => [$this->isCreating() ? 'required' : 'sometimes', 'string', Rule::in(config('aset.jenis_apil'))],
        ];
    }
}
