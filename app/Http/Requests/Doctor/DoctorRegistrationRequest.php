<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DoctorRegistrationRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:mongodb.users,email',
            'password' => 'required|string|min:6',
            'str_number' => 'required|string|unique:mongodb.doctors,str_number',
            'sip_number' => 'required|string|unique:mongodb.doctors,sip_number',
            'specialization' => 'required|string',
            'consultation_fee' => 'sometimes|numeric|min:0',
            'gender' => 'sometimes|string|in:L,P',
        ];
    }
}
