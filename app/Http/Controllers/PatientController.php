<?php

namespace App\Http\Controllers;

use App\Http\Requests\Patient\UpdatePatientProfileRequest;
use App\Services\PatientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function __construct(private PatientService $patientService) {}

    public function profile(Request $request): JsonResponse
    {
        return $this->patientService->profile($request);
    }

    public function updateProfile(UpdatePatientProfileRequest $request): JsonResponse
    {
        return $this->patientService->updateProfile($request);
    }

    public function showByStaff(string $id): JsonResponse
    {
        return $this->patientService->showByStaff($id);
    }
}
