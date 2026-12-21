<?php

namespace App\Repositories;

use App\Models\MedicalRecordAuditLog;
use Illuminate\Database\Eloquent\Builder;

class MedicalRecordAuditLogRepository
{
    public function query(): Builder
    {
        return MedicalRecordAuditLog::query();
    }
}
