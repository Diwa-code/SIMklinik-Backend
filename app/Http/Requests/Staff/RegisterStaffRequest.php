<?php

namespace App\Http\Requests\Staff;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RegisterStaffRequest extends FormRequest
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
            'role' => 'required|string|in:doctor,pharmacist',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:mongodb.users,email',
            'password' => 'required|string|min:6',
            'phone' => 'sometimes|nullable|string',
            'address' => 'sometimes|nullable|string',
            'str_number' => 'required_if:role,doctor|nullable|string|unique:mongodb.doctors,str_number',
            'sip_number' => 'required_if:role,doctor|nullable|string|unique:mongodb.doctors,sip_number',
            'specialization' => 'required_if:role,doctor|nullable|string',
            'consultation_fee' => 'sometimes|nullable|numeric|min:0',
            'gender' => 'sometimes|nullable|string|in:L,P',
        ];
    }
}
