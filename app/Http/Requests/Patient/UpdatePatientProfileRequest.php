<?php

namespace App\Http\Requests\Patient;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePatientProfileRequest extends FormRequest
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
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|string',
            'address' => 'sometimes|string',
            'nik' => 'sometimes|nullable|string',
            'bpjs_number' => 'sometimes|nullable|string',
            'place_of_birth' => 'sometimes|nullable|string',
            'date_of_birth' => 'sometimes|nullable|date',
            'gender' => 'sometimes|nullable|in:L,P',
            'blood_type' => 'sometimes|nullable|string',
            'rhesus' => 'sometimes|nullable|string|in:+,-',
            'marital_status' => 'sometimes|nullable|string',
            'occupation' => 'sometimes|nullable|string',
            'allergies' => 'sometimes|nullable|array',
            'chronic_diseases' => 'sometimes|nullable|array',
            'emergency_contact_name' => 'sometimes|nullable|string',
            'emergency_contact_phone' => 'sometimes|nullable|string',
            'emergency_contact_relation' => 'sometimes|nullable|string',
        ];
    }
}
