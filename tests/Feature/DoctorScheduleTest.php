<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

class DoctorScheduleTest extends TestCase
{
    public function test_loading_schedules_deactivates_past_dates_and_keeps_today_active(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 12:00:00'));

        $doctorUser = User::create([
            'name' => 'Doctor Schedule Test',
            'email' => 'doctor-schedule-'.uniqid().'@example.test',
            'password' => 'password123',
            'role' => 'doctor',
        ]);

        $doctor = Doctor::create([
            'user_id' => (string) $doctorUser->_id,
            'str_number' => 'STR-'.uniqid(),
            'sip_number' => 'SIP-'.uniqid(),
            'specialization' => 'General Practice',
            'is_active' => true,
        ]);

        try {
            $pastSchedule = DoctorSchedule::create([
                'doctor_id' => (string) $doctor->_id,
                'schedule_date' => '2026-11-30',
                'start_time' => '08:00',
                'end_time' => '12:00',
                'quota' => 10,
                'is_active' => true,
            ]);

            $todaySchedule = DoctorSchedule::create([
                'doctor_id' => (string) $doctor->_id,
                'schedule_date' => '2026-12-09',
                'start_time' => '13:00',
                'end_time' => '17:00',
                'quota' => 10,
                'is_active' => true,
            ]);

            $response = $this->actingAs($doctorUser)
                ->getJson('/api/doctor-schedules/'.$doctor->_id);

            $response->assertOk()
                ->assertJsonCount(2, 'data')
                ->assertJsonPath('data.0.schedule_date', '2026-11-30')
                ->assertJsonPath('data.0.is_active', false)
                ->assertJsonPath('data.1.schedule_date', '2026-12-09')
                ->assertJsonPath('data.1.is_active', true);

            $this->assertFalse((bool) DoctorSchedule::find($pastSchedule->_id)->is_active);
            $this->assertTrue((bool) DoctorSchedule::find($todaySchedule->_id)->is_active);
        } finally {
            DoctorSchedule::where('doctor_id', (string) $doctor->_id)->delete();
            $doctor->delete();
            $doctorUser->delete();
        }
    }

    public function test_doctor_can_update_an_active_schedule(): void
    {
        $doctorUser = User::create([
            'name' => 'Doctor Schedule Update Test',
            'email' => 'doctor-schedule-update-'.uniqid().'@example.test',
            'password' => 'password123',
            'role' => 'doctor',
        ]);

        $doctor = Doctor::create([
            'user_id' => (string) $doctorUser->_id,
            'str_number' => 'STR-'.uniqid(),
            'sip_number' => 'SIP-'.uniqid(),
            'specialization' => 'General Practice',
            'is_active' => true,
        ]);

        try {
            $schedule = DoctorSchedule::create([
                'doctor_id' => (string) $doctor->_id,
                'schedule_date' => '2099-12-31',
                'start_time' => '08:00',
                'end_time' => '12:00',
                'quota' => 10,
                'is_active' => true,
            ]);

            $response = $this->actingAs($doctorUser)
                ->putJson('/api/doctor-schedules/'.$schedule->_id, [
                    'start_time' => '09:00',
                    'end_time' => '13:00',
                    'quota' => 15,
                ]);

            $response->assertOk()
                ->assertJsonPath('data.start_time', '09:00')
                ->assertJsonPath('data.end_time', '13:00')
                ->assertJsonPath('data.quota', 15);

            $updatedSchedule = DoctorSchedule::find($schedule->_id);
            $this->assertSame('09:00', $updatedSchedule->start_time);
            $this->assertSame('13:00', $updatedSchedule->end_time);
            $this->assertSame(15, (int) $updatedSchedule->quota);
        } finally {
            DoctorSchedule::where('doctor_id', (string) $doctor->_id)->delete();
            $doctor->delete();
            $doctorUser->delete();
        }
    }
}
