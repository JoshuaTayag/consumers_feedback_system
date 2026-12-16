<?php

namespace App\Models\BarangayElectrician;

use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use App\Models\Electrician;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectricianAddress extends Model
{
    use HasFactory;

    protected $table = 'barangay_electrician_addresses';

    protected $fillable = [
        'electrician_id',
        'house_no_sitio_purok_street',
        'district_id',
        'municipality_id',
        'barangay_id',
        'postal_code',
    ];

    public function electrician(): BelongsTo
    {
        return $this->belongsTo(Electrician::class, 'electrician_id');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'district_id');
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class, 'municipality_id');
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class, 'barangay_id');
    }

    /** "Sitio 1, Barangay, Municipality, District" without empty parts. */
    public function fullAddress(): string
    {
        return collect([
            $this->house_no_sitio_purok_street,
            $this->barangay?->barangay_name,
            $this->municipality?->municipality_name,
            $this->district?->district_name,
        ])->filter()->implode(', ');
    }
}
