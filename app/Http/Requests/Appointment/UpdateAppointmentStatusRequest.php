<?php

namespace App\Http\Requests\Appointment;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAppointmentStatusRequest extends FormRequest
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
            'status' => 'required|string|in:waiting,called,in_consultation,skipped,completed,cancelled',
        ];
    }
}
