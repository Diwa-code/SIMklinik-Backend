<?php

namespace App\Http\Controllers;

use App\Http\Requests\Medicine\StoreMedicineRequest;
use App\Services\MedicineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicineController extends Controller
{
    public function __construct(private MedicineService $medicineService) {}

    public function index(): JsonResponse
    {
        return $this->medicineService->index();
    }

    public function show($id): JsonResponse
    {
        return $this->medicineService->show($id);
    }

    public function store(StoreMedicineRequest $request): JsonResponse
    {
        return $this->medicineService->store($request);
    }

    public function update(Request $request, $id): JsonResponse
    {
        return $this->medicineService->update($request, $id);
    }

    public function destroy($id): JsonResponse
    {
        return $this->medicineService->destroy($id);
    }
}
