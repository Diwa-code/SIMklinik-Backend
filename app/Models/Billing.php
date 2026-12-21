<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

class Billing extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'billings';

    protected $fillable = [
        'appointment_id',
        'patient_id',
        'doctor_fee',
        'consultation_fee', // Biaya jasa dokter
        'action_fee',       // Biaya tindakan (misal: cek darah, jahit luka)
        'medicine_fee',     // Total harga obat yang ditebus
        'total_amount',     // Total tagihan
        'grand_total',      // Jumlah akhir yang harus dibayar
        'guarantor',        // Penjamin: Umum, BPJS, Asuransi
        'payment_status',   // unpaid, paid, cancelled
        'payment_method',   // cash, transfer, asuransi
        'stock_deducted',    // boolean penanda apakah stok FEFO sudah dipotong
    ];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function patient(): BelongsTo
    {
        // patient_id menyalin ID user dari appointment.
        return $this->belongsTo(User::class, 'patient_id');
    }
}
