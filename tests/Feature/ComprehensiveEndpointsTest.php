<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Billing;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Medicine;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ComprehensiveEndpointsTest extends TestCase
{
    /**
     * Test Auth: Register Pasien & Login
     */
    public function test_patient_registration_and_login(): void
    {
        $email = 'pasien.test.'.uniqid().'@test.com';

        // 1. Register Pasien
        $response = $this->postJson('/api/register', [
            'name' => 'Budi Santoso',
            'email' => $email,
            'password' => 'password123',
            'phone' => '081234567890',
            'address' => 'Jl. Kesehatan No. 10',
            'nik' => '3201123456789001',
            'bpjs_number' => '0001234567890',
            'gender' => 'L',
            'place_of_birth' => 'Jakarta',
            'date_of_birth' => '1995-05-15',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('user.email', $email)
            ->assertJsonPath('user.role', 'patient');

        $this->assertNotNull($response->json('token'));

        // 2. Login Pasien
        $loginResponse = $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'password123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('user.email', $email);

        $this->assertNotNull($loginResponse->json('token'));
        $this->assertNotNull($loginResponse->json('profile_data'));
    }

    public function test_public_registration_cannot_create_a_pharmacist_account(): void
    {
        $email = 'pharmacist.public.'.uniqid().'@test.com';

        $response = $this->postJson('/api/register', [
            'name' => 'Apoteker Publik',
            'email' => $email,
            'password' => 'password123',
            'phone' => '081234567890',
            'address' => 'Klinik',
            'role' => 'pharmacist',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('role');
        $this->assertNull(User::where('email', $email)->first());
    }

    /**
     * Test Auth: Registrasi Dokter dengan Secret Key & Login Dokter
     */
    public function test_doctor_registration_with_secret_and_login(): void
    {
        $email = 'dr.spesialis.'.uniqid().'@test.com';

        // 1. Registrasi tanpa secret key (harus 403)
        $unauthorizedResp = $this->postJson('/api/doctors/register', [
            'name' => 'dr. John Doe, Sp.A',
            'email' => $email,
            'password' => 'password123',
            'str_number' => 'STR-'.uniqid(),
            'sip_number' => 'SIP-'.uniqid(),
            'specialization' => 'Poliklinik Anak',
        ]);
        $unauthorizedResp->assertStatus(403);

        // A missing server-side secret must not fall back to a known default.
        config()->set('app.doctor_register_secret', null);
        $defaultSecretResp = $this->withHeader('X-Register-Secret', 'RAHASIA_KLINIK')
            ->postJson('/api/doctors/register', [
                'name' => 'dr. Default Secret',
                'email' => 'dr.default.'.uniqid().'@test.com',
                'password' => 'password123',
                'str_number' => 'STR-'.uniqid(),
                'sip_number' => 'SIP-'.uniqid(),
                'specialization' => 'Poliklinik Anak',
            ]);
        $defaultSecretResp->assertStatus(403);

        // 3. Registrasi dengan secret key yang dikonfigurasi server
        $secret = 'test-secret-'.uniqid();
        config()->set('app.doctor_register_secret', $secret);
        $registerResp = $this->withHeader('X-Register-Secret', $secret)
            ->postJson('/api/doctors/register', [
                'name' => 'dr. John Doe, Sp.A',
                'email' => $email,
                'password' => 'password123',
                'str_number' => 'STR-'.uniqid(),
                'sip_number' => 'SIP-'.uniqid(),
                'specialization' => 'Poliklinik Anak',
                'consultation_fee' => 75000,
                'gender' => 'L',
            ]);

        $registerResp->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.doctor_profile.specialization', 'Poliklinik Anak');

        // 4. Login Dokter
        $loginResp = $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'password123',
        ]);

        $loginResp->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('user.role', 'doctor');

        $this->assertNotNull($loginResp->json('profile_data'));
    }

    /**
     * Test Medicine CRUD: index, show, store, update, destroy
     */
    public function test_medicine_crud_endpoints(): void
    {
        $admin = User::create([
            'name' => 'Admin Apotek',
            'email' => 'admin.apotek.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        // 1. Store medicine (POST /api/medicines)
        $storeResp = $this->actingAs($admin)->postJson('/api/medicines', [
            'name' => 'Paracetamol 500mg',
            'category' => 'Tablet',
            'base_price' => 3500,
            'batches' => [
                [
                    'batch_no' => 'PCT-001',
                    'stock' => 50,
                    'exp_date' => '2027-01-01',
                ],
            ],
        ]);

        $storeResp->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Paracetamol 500mg');

        $medicineId = $storeResp->json('data.id') ?? $storeResp->json('data._id');

        // 2. Index medicines (GET /api/medicines)
        $indexResp = $this->actingAs($admin)->getJson('/api/medicines');
        $indexResp->assertStatus(200)
            ->assertJsonPath('status', 'success');
        $this->assertNotEmpty($indexResp->json('data'));

        // 3. Show medicine (GET /api/medicines/{id})
        $showResp = $this->actingAs($admin)->getJson('/api/medicines/'.$medicineId);
        $showResp->assertStatus(200)
            ->assertJsonPath('status', 'success');

        // 4. Update medicine (PUT /api/medicines/{id})
        $updateResp = $this->actingAs($admin)->putJson('/api/medicines/'.$medicineId, [
            'name' => 'Paracetamol 500mg Forte',
            'base_price' => 4000,
        ]);
        $updateResp->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Paracetamol 500mg Forte');

        // 5. Delete medicine (DELETE /api/medicines/{id})
        $deleteResp = $this->actingAs($admin)->deleteJson('/api/medicines/'.$medicineId);
        $deleteResp->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertNull(Medicine::find($medicineId));
    }

    /**
     * Test Doctor Schedule: show and delete (deactivate)
     */
    public function test_doctor_schedule_show_and_delete(): void
    {
        $admin = User::create([
            'name' => 'Admin Klinik',
            'email' => 'admin.sched.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $doctorUser = User::create([
            'name' => 'dr. Sarah',
            'email' => 'dr.sarah.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'doctor',
        ]);

        $doctor = Doctor::create([
            'user_id' => $doctorUser->_id,
            'str_number' => 'STR-'.uniqid(),
            'sip_number' => 'SIP-'.uniqid(),
            'specialization' => 'Poliklinik Umum',
            'is_active' => true,
        ]);

        $schedule = DoctorSchedule::create([
            'doctor_id' => (string) $doctor->_id,
            'schedule_date' => now()->addDays(2)->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'quota' => 15,
            'is_active' => true,
        ]);

        // GET /api/doctor-schedules/{doctorId}
        $showResp = $this->actingAs($admin)->getJson('/api/doctor-schedules/'.(string) $doctor->_id);
        $showResp->assertStatus(200)
            ->assertJsonPath('message', 'Jadwal Praktik Dokter Dimuat');
        $this->assertCount(1, $showResp->json('data'));

        // DELETE /api/doctor-schedules/{id}
        $deleteResp = $this->actingAs($admin)->deleteJson('/api/doctor-schedules/'.(string) $schedule->_id);
        $deleteResp->assertStatus(200)
            ->assertJsonPath('message', 'Jadwal praktik berhasil dinonaktifkan');

        $scheduleFresh = DoctorSchedule::find($schedule->_id);
        $this->assertFalse($scheduleFresh->is_active);
    }

    /**
     * Test Appointments: Index for Patient and Doctor/Admin
     */
    public function test_appointments_index_for_patient_and_doctor(): void
    {
        $patient1 = User::create([
            'name' => 'Pasien A',
            'email' => 'pasien.a.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'patient',
        ]);

        $patient2 = User::create([
            'name' => 'Pasien B',
            'email' => 'pasien.b.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'patient',
        ]);

        $doctorUser = User::create([
            'name' => 'dr. Rudi',
            'email' => 'dr.rudi.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'doctor',
        ]);

        $doctor = Doctor::create([
            'user_id' => $doctorUser->_id,
            'str_number' => 'STR-'.uniqid(),
            'sip_number' => 'SIP-'.uniqid(),
            'specialization' => 'Poliklinik Umum',
            'is_active' => true,
        ]);

        // Create appointments
        $app1 = Appointment::create([
            'patient_id' => (string) $patient1->_id,
            'doctor_id' => (string) $doctor->_id,
            'queue_number' => 'A-001',
            'date' => now()->format('Y-m-d'),
            'complaint' => 'Demam',
            'guarantor' => 'Umum',
            'status' => 'waiting',
            'payment_status' => 'unpaid',
        ]);

        $app2 = Appointment::create([
            'patient_id' => (string) $patient2->_id,
            'doctor_id' => (string) $doctor->_id,
            'queue_number' => 'A-002',
            'date' => now()->format('Y-m-d'),
            'complaint' => 'Batuk',
            'guarantor' => 'Umum',
            'status' => 'waiting',
            'payment_status' => 'unpaid',
        ]);

        // Patient 1 only sees their own appointment
        $patientResp = $this->actingAs($patient1)->getJson('/api/appointments');
        $patientResp->assertStatus(200)
            ->assertJsonPath('status', 'success');
        $patientData = $patientResp->json('data');
        $this->assertCount(1, $patientData);
        $retrievedId = $patientData[0]['id'] ?? $patientData[0]['_id'] ?? null;
        $this->assertEquals((string) $app1->_id, (string) $retrievedId);

        // Doctor sees all non-draft appointments
        $doctorResp = $this->actingAs($doctorUser)->getJson('/api/appointments');
        $doctorResp->assertStatus(200)
            ->assertJsonPath('status', 'success');
        $doctorData = $doctorResp->json('data');
        $this->assertGreaterThanOrEqual(2, count($doctorData));
    }

    /**
     * Test Billings: index, show, update
     */
    public function test_billings_index_show_and_update(): void
    {
        $admin = User::create([
            'name' => 'Admin Kasir 2',
            'email' => 'admin.kasir2.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $patient = User::create([
            'name' => 'Pasien Billing',
            'email' => 'pasien.bill.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'patient',
        ]);

        $otherPatient = User::create([
            'name' => 'Pasien Billing Lain',
            'email' => 'pasien.bill.other.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'patient',
        ]);

        $appointment = Appointment::create([
            'patient_id' => (string) $patient->_id,
            'queue_number' => 'A-010',
            'date' => now()->format('Y-m-d'),
            'complaint' => 'Sakit kepala',
            'guarantor' => 'Umum',
            'status' => 'completed',
            'payment_status' => 'pending_payment',
        ]);

        $billing = Billing::create([
            'appointment_id' => (string) $appointment->_id,
            'patient_id' => (string) $patient->_id,
            'doctor_fee' => 50000,
            'medicine_fee' => 25000,
            'total_amount' => 75000,
            'guarantor' => 'Umum',
            'payment_status' => 'unpaid',
            'stock_deducted' => false,
        ]);

        $otherAppointment = Appointment::create([
            'patient_id' => (string) $otherPatient->_id,
            'queue_number' => 'A-011',
            'date' => now()->format('Y-m-d'),
            'complaint' => 'Batuk',
            'guarantor' => 'Umum',
            'status' => 'completed',
            'payment_status' => 'pending_payment',
        ]);
        $otherBilling = Billing::create([
            'appointment_id' => (string) $otherAppointment->_id,
            'patient_id' => (string) $otherPatient->_id,
            'doctor_fee' => 30000,
            'medicine_fee' => 0,
            'total_amount' => 30000,
            'guarantor' => 'Umum',
            'payment_status' => 'unpaid',
            'stock_deducted' => false,
        ]);

        // GET /api/billings
        $indexResp = $this->actingAs($admin)->getJson('/api/billings');
        $indexResp->assertStatus(200)
            ->assertJsonPath('status', 'success');
        $this->assertNotEmpty($indexResp->json('data'));

        // GET /api/billings/{id}
        $showResp = $this->actingAs($admin)->getJson('/api/billings/'.(string) $billing->_id);
        $showResp->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.total_amount', 75000);

        $patientIndexResp = $this->actingAs($patient)->getJson('/api/billings');
        $patientIndexResp->assertStatus(200)
            ->assertJsonPath('status', 'success');
        $patientBillingIds = array_map(
            fn (array $item): string => (string) ($item['id'] ?? $item['_id']),
            $patientIndexResp->json('data')
        );
        $this->assertContains((string) $billing->_id, $patientBillingIds);
        $this->assertNotContains((string) $otherBilling->_id, $patientBillingIds);

        $patientOwnBillingResp = $this->actingAs($patient)
            ->getJson('/api/billings/'.(string) $billing->_id);
        $patientOwnBillingResp->assertStatus(200)
            ->assertJsonPath('data.patient_id', (string) $patient->_id);

        $patientOtherBillingResp = $this->actingAs($patient)
            ->getJson('/api/billings/'.(string) $otherBilling->_id);
        $patientOtherBillingResp->assertStatus(404);

        // PUT /api/billings/{id} (update payment_status to paid)
        $updateResp = $this->actingAs($admin)->putJson('/api/billings/'.(string) $billing->_id, [
            'payment_status' => 'paid',
            'payment_method' => 'cash',
        ]);
        $updateResp->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.payment_method', 'cash');

        $appointmentFresh = Appointment::find($appointment->_id);
        $this->assertEquals('paid', $appointmentFresh->payment_status);
    }

    public function test_billing_creation_requires_a_completed_appointment(): void
    {
        $pharmacist = User::create([
            'name' => 'Apoteker Billing',
            'email' => 'pharmacist.billing.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'pharmacist',
        ]);
        $patient = User::create([
            'name' => 'Pasien Belum Selesai',
            'email' => 'patient.pending.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'patient',
        ]);
        $appointment = Appointment::create([
            'patient_id' => (string) $patient->_id,
            'queue_number' => 'A-012',
            'date' => now()->format('Y-m-d'),
            'complaint' => 'Demam',
            'guarantor' => 'Umum',
            'status' => 'waiting',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($pharmacist)->postJson('/api/billings', [
            'appointment_id' => (string) $appointment->_id,
            'guarantor' => 'Umum',
        ]);

        $response->assertStatus(422);
        $this->assertFalse(
            Billing::where('appointment_id', (string) $appointment->_id)->exists()
        );
    }

    /**
     * Test Patient Profile: GET & PUT /api/patient/profile, completeness indicator, and appointment integration
     */
    public function test_patient_profile_and_appointment_completeness_flow(): void
    {
        // 1. Registrasi awal hanya dengan data dasar (detail sengaja dikosongkan)
        $email = 'pasien.minimal.'.uniqid().'@test.com';
        $registerResp = $this->postJson('/api/register', [
            'name' => 'Pasien Minimal',
            'email' => $email,
            'password' => 'password123',
            'phone' => '089999999999',
            'address' => 'Surabaya',
        ]);

        $registerResp->assertStatus(201)
            ->assertJsonPath('status', 'success');

        // Pastikan indikator completeness menyatakan belum lengkap
        $completeness = $registerResp->json('profile_completeness');
        $this->assertFalse($completeness['is_complete']);
        $this->assertFalse($completeness['is_appointment_ready']);
        $this->assertContains('nik', $completeness['missing_critical_fields']);

        $patientUser = User::where('email', $email)->first();

        // 2. GET /api/patient/profile
        $getProfileResp = $this->actingAs($patientUser)->getJson('/api/patient/profile');
        $getProfileResp->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.email', $email)
            ->assertJsonPath('data.profile_completeness.is_complete', false);

        // 3. Coba buat appointment dengan opsi strict (harus ditolak 422 dengan code INCOMPLETE_PROFILE)
        $strictAppointmentResp = $this->actingAs($patientUser)->postJson('/api/appointments', [
            'date' => now()->format('Y-m-d'),
            'complaint' => 'Pusing berputar',
            'guarantor' => 'Umum',
            'require_complete_profile' => true,
        ]);

        $strictAppointmentResp->assertStatus(422)
            ->assertJsonPath('code', 'INCOMPLETE_PROFILE');

        // 4. Pasien melengkapi profil via PUT /api/patient/profile
        $updateProfileResp = $this->actingAs($patientUser)->putJson('/api/patient/profile', [
            'nik' => '3578012345670002',
            'place_of_birth' => 'Surabaya',
            'date_of_birth' => '1990-08-20',
            'gender' => 'L',
            'blood_type' => 'B',
            'rhesus' => '+',
            'marital_status' => 'Menikah',
            'occupation' => 'Karyawan Swasta',
            'allergies' => ['Ampicillin', 'Kacang'],
            'chronic_diseases' => ['Maag kronis'],
            'emergency_contact_name' => 'Siti (Istri)',
            'emergency_contact_phone' => '081233333333',
            'emergency_contact_relation' => 'Pasangan',
        ]);

        $updateProfileResp->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.patient_profile.nik', '3578012345670002')
            ->assertJsonPath('data.patient_profile.blood_type', 'B')
            ->assertJsonPath('data.profile_completeness.is_complete', true)
            ->assertJsonPath('data.profile_completeness.is_appointment_ready', true)
            ->assertJsonPath('data.profile_completeness.percentage', 100);

        // 5. Buat appointment kembali dengan strict requirement (sekarang harus sukses 201)
        $successAppointmentResp = $this->actingAs($patientUser)->postJson('/api/appointments', [
            'date' => now()->format('Y-m-d'),
            'complaint' => 'Pusing berputar',
            'guarantor' => 'Umum',
            'require_complete_profile' => true,
        ]);

        $successAppointmentResp->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('profile_completeness.is_appointment_ready', true);
    }

    /**
     * Test Skenario: Pasien antrean 3 tidak ada saat dipanggil, status dikembalikan ke 'waiting'.
     * Dokter lanjut ke pasien antrean 4 hingga selesai, lalu memanggil kembali pasien antrean 3.
     */
    public function test_doctor_can_return_patient_to_waiting_and_recall_after_next_patient(): void
    {
        $doctorUser = User::create([
            'name' => 'dr. Wijaya',
            'email' => 'dr.wijaya.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'doctor',
        ]);

        $doctor = Doctor::create([
            'user_id' => (string) $doctorUser->_id,
            'str_number' => 'STR-'.uniqid(),
            'sip_number' => 'SIP-'.uniqid(),
            'specialization' => 'Poliklinik Umum',
            'consultation_fee' => 50000,
            'gender' => 'L',
            'is_active' => true,
        ]);

        $patientThree = User::create([
            'name' => 'Pasien Antrean 3',
            'email' => 'pasien3.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'patient',
        ]);

        $patientFour = User::create([
            'name' => 'Pasien Antrean 4',
            'email' => 'pasien4.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'patient',
        ]);

        $today = date('Y-m-d');

        $appointmentThree = Appointment::create([
            'patient_id' => (string) $patientThree->_id,
            'doctor_id' => (string) $doctor->_id,
            'queue_number' => 'A-003',
            'date' => $today,
            'complaint' => 'Demam ringan',
            'guarantor' => 'umum',
            'status' => 'waiting',
            'call_count' => 0,
        ]);

        $appointmentFour = Appointment::create([
            'patient_id' => (string) $patientFour->_id,
            'doctor_id' => (string) $doctor->_id,
            'queue_number' => 'A-004',
            'date' => $today,
            'complaint' => 'Batuk berdahak',
            'guarantor' => 'umum',
            'status' => 'waiting',
            'call_count' => 0,
        ]);

        // 1. Dokter memanggil antrean 3
        $firstCallResp = $this->actingAs($doctorUser, 'api')
            ->patchJson('/api/appointments/'.$appointmentThree->_id.'/status', [
                'status' => 'called',
            ]);

        $firstCallResp->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', 'called')
            ->assertJsonPath('data.call_count', 1);
        $this->assertNotNull($firstCallResp->json('data.last_called_at'));

        // 2. Pasien antrean 3 belum hadir, kembalikan ke 'waiting'
        $returnResp = $this->actingAs($doctorUser, 'api')
            ->patchJson('/api/appointments/'.$appointmentThree->_id.'/status', [
                'status' => 'waiting',
            ]);

        $returnResp->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', 'waiting')
            ->assertJsonPath('data.is_recalled', true);
        $this->assertNotNull($returnResp->json('data.returned_to_waiting_at'));

        // 3. Dokter melanjutkan antrean 4 hingga selesai
        $callFourResp = $this->actingAs($doctorUser, 'api')
            ->patchJson('/api/appointments/'.$appointmentFour->_id.'/status', [
                'status' => 'called',
            ]);
        $callFourResp->assertStatus(200)
            ->assertJsonPath('data.status', 'called')
            ->assertJsonPath('data.call_count', 1);

        $completeFourResp = $this->actingAs($doctorUser, 'api')
            ->patchJson('/api/appointments/'.$appointmentFour->_id.'/status', [
                'status' => 'completed',
            ]);
        $completeFourResp->assertStatus(200)
            ->assertJsonPath('data.status', 'completed');

        // 4. Dokter memanggil kembali antrean 3
        $recallResp = $this->actingAs($doctorUser, 'api')
            ->patchJson('/api/appointments/'.$appointmentThree->_id.'/status', [
                'status' => 'called',
            ]);

        $recallResp->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', 'called')
            ->assertJsonPath('data.call_count', 2)
            ->assertJsonPath('data.is_recalled', true);
    }

    /**
     * Test Doctor / Pharmacist can view patient profile via staff endpoint GET /api/patients/{id}/profile
     */
    public function test_staff_can_view_patient_profile(): void
    {
        // 1. Register a patient
        $email = 'patient_staff_view_'.uniqid().'@simklinik.com';
        $password = 'password123';
        $regResp = $this->postJson('/api/register', [
            'name' => 'Pasien Untuk Dokter',
            'email' => $email,
            'password' => $password,
            'phone' => '08123456789',
            'address' => 'Jl. Sehat No. 1',
        ]);
        $regResp->assertStatus(201);
        $patientUser = User::where('email', $email)->first();

        $this->actingAs($patientUser)->putJson('/api/patient/profile', [
            'nik' => '3578012345670002',
            'bpjs_number' => '0001234567890',
            'place_of_birth' => 'Surabaya',
            'date_of_birth' => '1990-08-20',
            'gender' => 'L',
            'blood_type' => 'B',
            'rhesus' => '+',
            'marital_status' => 'Menikah',
            'occupation' => 'Karyawan Swasta',
            'allergies' => ['Ampicillin', 'Kacang'],
            'chronic_diseases' => ['Maag kronis'],
            'emergency_contact_name' => 'Siti (Istri)',
            'emergency_contact_phone' => '081233333333',
            'emergency_contact_relation' => 'Pasangan',
        ])->assertStatus(200);

        // 2. Register & login a doctor
        $doctorEmail = 'doc_view_'.uniqid().'@simklinik.com';
        $docRegResp = $this->withHeader('X-Register-Secret', config('app.doctor_register_secret', 'KlinikSehatRahasia2026!'))
            ->postJson('/api/doctors/register', [
                'name' => 'Dr. Budi Sp.PD',
                'email' => $doctorEmail,
                'password' => 'password123',
                'phone' => '0811111111',
                'address' => 'Klinik Utama',
                'str_number' => 'STR-'.uniqid(),
                'sip_number' => 'SIP-'.uniqid(),
                'specialization' => 'Penyakit Dalam',
                'consultation_fee' => 100000,
                'gender' => 'L',
            ]);
        $docRegResp->assertStatus(201);
        $docUser = User::where('email', $doctorEmail)->first();

        // 3. Doctor attempts to view patient profile
        $response = $this->actingAs($docUser)->getJson('/api/patients/'.$patientUser->_id.'/profile');
        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.email', $email)
            ->assertJsonPath('data.patient_profile.nik', '3578012345670002')
            ->assertJsonPath('data.patient_profile.bpjs_number', '0001234567890')
            ->assertJsonPath('data.patient_profile.gender', 'L');
    }

    public function test_public_ticket_requires_valid_token(): void
    {
        $patientUser = User::create([
            'name' => 'Pasien Tiket',
            'email' => 'pasien.tiket.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'phone' => '08123456789',
            'address' => 'Jl. Tiket No. 1',
            'role' => 'patient',
        ]);

        $this->actingAs($patientUser)->putJson('/api/patient/profile', [
            'nik' => '3578012345670009',
            'bpjs_number' => '0001234567999',
            'place_of_birth' => 'Surabaya',
            'date_of_birth' => '1992-04-12',
            'gender' => 'P',
            'blood_type' => 'O',
            'rhesus' => '-',
        ]);

        $doctorUser = User::create([
            'name' => 'dr. Tiket',
            'email' => 'dr.tiket.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'role' => 'doctor',
        ]);

        $doctor = Doctor::create([
            'user_id' => (string) $doctorUser->_id,
            'str_number' => 'STR-TICKET-',
            'sip_number' => 'SIP-TICKET-',
            'specialization' => 'Penyakit Dalam',
            'consultation_fee' => 100000,
            'is_active' => true,
        ]);

        $appointment = Appointment::create([
            'patient_id' => (string) $patientUser->_id,
            'doctor_id' => (string) $doctor->_id,
            'queue_number' => 'A-001',
            'date' => now()->format('Y-m-d'),
            'practice_start_time' => '08:00',
            'practice_end_time' => '09:00',
            'complaint' => 'Demam',
            'guarantor' => 'BPJS',
            'status' => 'waiting',
            'ticket_token' => 'valid-ticket-token',
        ]);

        $this->getJson('/api/tickets/'.$appointment->_id.'?token=wrong-token')
            ->assertNotFound()
            ->assertJsonPath('status', 'error');

        $this->getJson('/api/tickets/'.$appointment->_id.'?token=valid-ticket-token')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.queue_number', 'A-001')
            ->assertJsonPath('data.patient.name', 'Pasien Tiket')
            ->assertJsonPath('data.patient.nik', '3578012345670009')
            ->assertJsonPath('data.patient.bpjs_number', '0001234567999')
            ->assertJsonPath('data.doctor.name', 'dr. Tiket');
    }
}
