<?php

namespace App\Models\BarangayElectrician;

use App\Models\Electrician;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The electrician's own electric service account (membership OR and account no.). */
class ElectricianAccountDetails extends Model
{
    use HasFactory;

    protected $table = 'barangay_electrician_account_details';

    protected $fillable = [
        'electrician_id',
        'membership_or',
        'membership_date',
        'account_no',
        'account_name',
    ];

    protected $casts = [
        'membership_date' => 'date',
    ];

    public function electrician(): BelongsTo
    {
        return $this->belongsTo(Electrician::class, 'electrician_id');
    }
}
