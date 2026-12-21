<?php

namespace App\Http\Controllers;

use App\Services\DoctorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorController extends Controller
{
    public function __construct(private DoctorService $doctorService) {}

    public function store(Request $request): JsonResponse
    {
        return $this->doctorService->store($request);
    }
}
