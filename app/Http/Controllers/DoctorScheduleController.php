<?php

namespace App\Http\Controllers;

use App\Http\Requests\DoctorSchedule\StoreDoctorScheduleRequest;
use App\Services\DoctorScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorScheduleController extends Controller
{
    public function __construct(private DoctorScheduleService $doctorScheduleService) {}

    public function show($doctorId): JsonResponse
    {
        return $this->doctorScheduleService->show($doctorId);
    }

    public function store(StoreDoctorScheduleRequest $request): JsonResponse
    {
        return $this->doctorScheduleService->store($request);
    }

    public function update(Request $request, $id): JsonResponse
    {
        return $this->doctorScheduleService->update($request, $id);
    }

    public function destroy($id): JsonResponse
    {
        return $this->doctorScheduleService->destroy($id);
    }
}
