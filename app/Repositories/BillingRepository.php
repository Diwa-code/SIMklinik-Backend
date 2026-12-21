<?php

namespace App\Repositories;

use App\Models\Billing;
use Illuminate\Database\Eloquent\Builder;

class BillingRepository
{
    public function query(): Builder
    {
        return Billing::query();
    }
}
