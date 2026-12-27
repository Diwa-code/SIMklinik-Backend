<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var array<string, list<array{name: string, key: array<string, int>, options?: array<string, mixed>}>>
     */
    private array $indexes = [
        'users' => [
            [
                'name' => 'idx_users_email_unique',
                'key' => ['email' => 1],
                'options' => ['unique' => true],
            ],
        ],
        'appointments' => [
            [
                'name' => 'idx_appointments_date_status_doctor',
                'key' => ['date' => 1, 'status' => 1, 'doctor_id' => 1],
            ],
            [
                'name' => 'idx_appointments_patient_created',
                'key' => ['patient_id' => 1, 'created_at' => -1],
            ],
        ],
        'doctor_schedules' => [
            [
                'name' => 'idx_doctor_schedules_doctor_date_active',
                'key' => ['doctor_id' => 1, 'schedule_date' => 1, 'is_active' => 1],
            ],
        ],
        'medicines' => [
            [
                'name' => 'idx_medicines_name',
                'key' => ['name' => 1],
            ],
            [
                'name' => 'idx_medicines_batches_exp_date',
                'key' => ['batches.exp_date' => 1],
            ],
        ],
        'medical_records' => [
            [
                'name' => 'idx_medical_records_patient_examined',
                'key' => ['patient_id' => 1, 'examined_at' => -1],
            ],
            [
                'name' => 'idx_medical_records_appointment',
                'key' => ['appointment_id' => 1],
            ],
        ],
        'medical_record_audit_logs' => [
            [
                'name' => 'idx_audit_logs_user_accessed',
                'key' => ['user_id' => 1, 'accessed_at' => -1],
            ],
            [
                'name' => 'idx_audit_logs_patient_accessed',
                'key' => ['patient_id' => 1, 'accessed_at' => -1],
            ],
            [
                'name' => 'idx_audit_logs_accessed_at',
                'key' => ['accessed_at' => -1],
            ],
        ],
        'billings' => [
            [
                'name' => 'idx_billings_appointment',
                'key' => ['appointment_id' => 1],
            ],
            [
                'name' => 'idx_billings_patient_created',
                'key' => ['patient_id' => 1, 'created_at' => -1],
            ],
        ],
    ];

    public function up(): void
    {
        $database = DB::connection('mongodb')->getDatabase();

        foreach ($this->indexes as $collectionName => $definitions) {
            $collection = $database->selectCollection($collectionName);

            foreach ($definitions as $definition) {
                $options = ['name' => $definition['name'], ...($definition['options'] ?? [])];
                $collection->createIndex($definition['key'], $options);
            }
        }
    }

    public function down(): void
    {
        $database = DB::connection('mongodb')->getDatabase();

        foreach ($this->indexes as $collectionName => $definitions) {
            $collection = $database->selectCollection($collectionName);
            $existing = array_map(
                fn ($index) => $index->getName(),
                iterator_to_array($collection->listIndexes())
            );

            foreach ($definitions as $definition) {
                if (in_array($definition['name'], $existing, true)) {
                    $collection->dropIndex($definition['name']);
                }
            }
        }
    }
};
