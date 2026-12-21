<?php

namespace App\Http\Controllers;

use App\Http\Requests\MedicalRecord\StoreMedicalRecordRequest;
use App\Services\MedicalRecordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicalRecordController extends Controller
{
    public function __construct(private MedicalRecordService $medicalRecordService) {}

    public function store(StoreMedicalRecordRequest $request): JsonResponse
    {
        return $this->medicalRecordService->store($request);
    }

    public function patientHistory(Request $request, $patientId): JsonResponse
    {
        return $this->medicalRecordService->patientHistory($request, $patientId);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        return $this->medicalRecordService->auditLogs($request);
    }
}
