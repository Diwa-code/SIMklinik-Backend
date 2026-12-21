<?php

namespace App\Http\Controllers;

use App\Http\Requests\Billing\StoreBillingRequest;
use App\Services\BillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function __construct(private BillingService $billingService) {}

    public function index(Request $request): JsonResponse
    {
        return $this->billingService->index($request);
    }

    public function show(Request $request, $id): JsonResponse
    {
        return $this->billingService->show($request, $id);
    }

    public function store(StoreBillingRequest $request): JsonResponse
    {
        return $this->billingService->store($request);
    }

    public function update(Request $request, $id): JsonResponse
    {
        return $this->billingService->update($request, $id);
    }
}
