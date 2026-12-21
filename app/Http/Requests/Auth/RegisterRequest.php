<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:mongodb.users,email',
            'password' => 'required|string|min:6',
            'phone' => 'required|string',
            'address' => 'required|string',
            'role' => 'sometimes|string|in:patient',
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
