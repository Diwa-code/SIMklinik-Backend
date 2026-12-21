<?php

namespace App\Services;

use App\Http\Requests\Medicine\StoreMedicineRequest;
use App\Http\Requests\Medicine\UpdateMedicineRequest;
use App\Repositories\MedicineRepository;
use Illuminate\Http\Request;

class MedicineService
{
    public function __construct(private MedicineRepository $medicineRepository) {}

    /**
     * Menampilkan daftar inventaris obat di apotek
     */
    public function index()
    {
        $medicines = $this->medicineRepository->query()->orderBy('name')->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar inventaris obat berhasil dimuat',
            'data' => $medicines,
        ], 200);
    }

    /**
     * Menampilkan detail satu data obat
     */
    public function show($id)
    {
        $medicine = $this->medicineRepository->query()->find($id);

        if (! $medicine) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data obat tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Detail obat berhasil dimuat',
            'data' => $medicine,
        ], 200);
    }

    /**
     * Menambah data obat baru beserta batches-nya (Hanya untuk Admin / Apoteker)
     */
    public function store(StoreMedicineRequest $request)
    {
        $medicine = $this->medicineRepository->query()->create([
            'name' => $request->name,
            'category' => $request->category,
            'base_price' => $request->base_price,
            'batches' => $request->batches,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Obat baru dengan manajemen batch FEFO berhasil ditambahkan',
            'data' => $medicine,
        ], 201);
    }

    /**
     * Memperbarui data obat atau menambah/mengubah batches (Hanya untuk Admin / Apoteker)
     */
    public function update(Request $request, $id)
    {
        $medicine = $this->medicineRepository->query()->find($id);

        if (! $medicine) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data obat tidak ditemukan.',
            ], 404);
        }

        $request->validate(UpdateMedicineRequest::rulesForDeferredValidation());

        // Update field yang dikirimkan
        $medicine->update($request->only([
            'name', 'category', 'base_price', 'batches',
        ]));

        return response()->json([
            'status' => 'success',
            'message' => 'Data obat dan manajemen batch berhasil diperbarui',
            'data' => $medicine->fresh(),
        ], 200);
    }

    /**
     * Menghapus data obat dari inventaris (Hanya untuk Admin)
     */
    public function destroy($id)
    {
        $medicine = $this->medicineRepository->query()->find($id);

        if (! $medicine) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data obat tidak ditemukan.',
            ], 404);
        }

        $medicine->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Data obat berhasil dihapus dari inventaris',
        ], 200);
    }
}
