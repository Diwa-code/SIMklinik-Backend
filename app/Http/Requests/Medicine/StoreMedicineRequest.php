<?php

namespace App\Http\Requests\Medicine;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMedicineRequest extends FormRequest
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
        return [
            'name' => 'required|string',
            'category' => 'required|string',
            'base_price' => 'required|numeric|min:0',
            'batches' => 'required|array|min:1',
            'batches.*.batch_no' => 'required|string',
            'batches.*.stock' => 'required|integer|min:0',
            'batches.*.exp_date' => 'required|date',
        ];
    }
}
