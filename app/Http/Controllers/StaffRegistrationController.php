<?php

namespace App\Http\Controllers;

use App\Http\Requests\Staff\RegisterStaffRequest;
use App\Services\StaffRegistrationService;
use Illuminate\Http\JsonResponse;

class StaffRegistrationController extends Controller
{
    public function __construct(private StaffRegistrationService $staffRegistrationService) {}

    public function store(RegisterStaffRequest $request): JsonResponse
    {
        return $this->staffRegistrationService->store($request);
    }
}
