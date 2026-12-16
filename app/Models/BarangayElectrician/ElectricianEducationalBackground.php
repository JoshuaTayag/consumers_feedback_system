<?php

namespace App\Models\BarangayElectrician;

use App\Models\Electrician;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class ElectricianEducationalBackground extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'barangay_electrician_educational_backgrounds';

    protected $fillable = [
        'electrician_id',
        'educational_stage',
        'name_of_school',
        'degree_recieved',
        'year_graduated',
    ];

    public function electrician(): BelongsTo
    {
        return $this->belongsTo(Electrician::class, 'electrician_id');
    }

    public function stageName(): string
    {
        return collect(config('constants.educational_background'))->firstWhere('id', (int) $this->educational_stage)['name'] ?? 'N/A';
    }
}
