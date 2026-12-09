<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Inventory\Support\BranchScoped;

class DeviceCalibration extends Model
{
    use BranchScoped;
    use HasFactory;

    protected $fillable = [
        'device_id',
        'calibration_date',
        'valid_until',
        'certificate_no',
        'lab_name',
        'result', // Geçti, Kaldı
        'notes',
        'document'
    ];

    protected $casts = [
        'calibration_date' => 'date',
        'valid_until' => 'date'
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }
}