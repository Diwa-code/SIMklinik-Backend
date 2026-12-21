<?php

namespace App\Services;

use App\Http\Requests\DoctorSchedule\StoreDoctorScheduleRequest;
use App\Http\Requests\DoctorSchedule\UpdateDoctorScheduleRequest;
use App\Repositories\DoctorRepository;
use App\Repositories\DoctorScheduleRepository;
use Illuminate\Http\Request;

class DoctorScheduleService
{
    public function __construct(
        private DoctorRepository $doctorRepository,
        private DoctorScheduleRepository $doctorScheduleRepository,
    ) {}

    /**
     * Memuat jadwal berdasarkan ID dokter dan menonaktifkan jadwal yang sudah lewat.
     */
    public function show($doctorId)
    {
        $doctor = $this->doctorRepository->query()->find($doctorId)
            ?? $this->doctorRepository->query()->where('user_id', $doctorId)->first();

        $targetDoctorId = $doctor ? (string) $doctor->_id : $doctorId;

        $this->doctorScheduleRepository->query()
            ->where('doctor_id', $targetDoctorId)
            ->where('is_active', true)
            ->where('schedule_date', '<', today()->toDateString())
            ->update(['is_active' => false]);

        $schedules = $this->doctorScheduleRepository->query()->where('doctor_id', $targetDoctorId)
            ->orderBy('schedule_date')
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'message' => 'Jadwal Praktik Dokter Dimuat',
            'data' => $schedules,
        ]);
    }

    /**
     * Admin atau Dokter menambahkan jadwal praktik baru
     */
    public function store(StoreDoctorScheduleRequest $request)
    {
        $doctor = $this->doctorRepository->query()->find($request->doctor_id)
            ?? $this->doctorRepository->query()->where('user_id', $request->doctor_id)->first();

        if (! $doctor) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data profil dokter tidak ditemukan. Pastikan parameter doctor_id valid.',
            ], 404);
        }

        $schedule = $this->doctorScheduleRepository->query()->create([
            'doctor_id' => (string) $doctor->_id,
            'schedule_date' => $request->schedule_date,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'quota' => $request->quota,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Jadwal Praktik Berhasil Ditambahkan',
            'data' => $schedule,
        ], 201);
    }

    /**
     * Memperbarui jadwal praktik (jam, kuota, atau status aktif)
     */
    public function update(Request $request, $id)
    {
        $schedule = $this->doctorScheduleRepository->query()->find($id);

        if (! $schedule) {
            return response()->json([
                'status' => 'error',
                'message' => 'Jadwal praktik tidak ditemukan.',
            ], 404);
        }

        $request->validate(UpdateDoctorScheduleRequest::rulesForDeferredValidation());

        $schedule->update($request->only([
            'schedule_date', 'start_time', 'end_time', 'quota', 'is_active',
        ]));

        return response()->json([
            'message' => 'Jadwal Praktik Berhasil Diperbarui',
            'data' => $schedule->fresh(),
        ], 200);
    }

    /**
     * Menonaktifkan / menghapus jadwal praktik (soft deactivate via is_active=false)
     */
    public function destroy($id)
    {
        $schedule = $this->doctorScheduleRepository->query()->find($id);

        if (! $schedule) {
            return response()->json([
                'status' => 'error',
                'message' => 'Jadwal praktik tidak ditemukan.',
            ], 404);
        }

        // Soft-deactivate: tandai jadwal tidak aktif agar data historis tetap terjaga
        $schedule->update(['is_active' => false]);

        return response()->json([
            'message' => 'Jadwal praktik berhasil dinonaktifkan',
        ], 200);
    }
}
