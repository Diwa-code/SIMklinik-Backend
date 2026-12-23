<?php

namespace App\Http\Controllers;

use App\Http\Requests\Appointment\AppointmentIdRequest;
use App\Http\Requests\Appointment\ConfirmAppointmentRequest;
use App\Http\Requests\Appointment\StoreAppointmentRequest;
use App\Http\Requests\Appointment\UpdateAppointmentRequest;
use App\Services\AppointmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function __construct(private AppointmentService $appointmentService) {}

    public function index(Request $request): JsonResponse
    {
        return $this->appointmentService->index($request);
    }

    public function recommend(AppointmentIdRequest $request): JsonResponse
    {
        return $this->appointmentService->recommend($request);
    }

    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        return $this->appointmentService->store($request);
    }

    public function updateDraft(UpdateAppointmentRequest $request, string $id): JsonResponse
    {
        return $this->appointmentService->updateDraft($request, $id);
    }

    public function confirm(ConfirmAppointmentRequest $request, string $id): JsonResponse
    {
        return $this->appointmentService->confirm($request, $id);
    }

    public function updateStatus(Request $request, $id): JsonResponse
    {
        return $this->appointmentService->updateStatus($request, $id);
    }

    public function getDoctorsByDate(AppointmentIdRequest $request): JsonResponse
    {
        return $this->appointmentService->getDoctorsByDate($request);
    }

    public function ticket(Request $request, string $id): JsonResponse
    {
        return $this->appointmentService->ticket($request, $id);
    }
}
