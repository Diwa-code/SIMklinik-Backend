<?php

namespace App\Http\Requests\Medicine;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMedicineRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return self::rulesForDeferredValidation();
    }

    /**
     * @return array<string, string>
     */
    public static function rulesForDeferredValidation(): array
    {
        return [
            'name' => 'sometimes|string',
            'category' => 'sometimes|string',
            'base_price' => 'sometimes|numeric|min:0',
            'batches' => 'sometimes|array|min:1',
            'batches.*.batch_no' => 'required_with:batches|string',
            'batches.*.stock' => 'required_with:batches|integer|min:0',
            'batches.*.exp_date' => 'required_with:batches|date',
        ];
    }
}
