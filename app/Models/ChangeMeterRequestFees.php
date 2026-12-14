<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class ChangeMeterRequestFees extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    /** Fee names a change meter request can have (the schedule of fees inputs). */
    public const FEE_TYPES = [
        'membership', 'energy_deposit', 'conn_fee', 'xformer_rental', 'xformer_test', 'xformer_installation',
        'xformer_removal', 'consumer_xfmr', 'consumer_pole', 'grounding_clamp', 'grounding_rod', 'meter_seal',
        'hotline_clamp', 'meter_accessories', 'discredit_fee', 'calibration_fee', 'others', 'housewiring_kit',
        'excess_conductor', 'conductor_duplex', 'circuit_breaker',
    ];

    public function change_meter_request()
    {
        return $this->belongsTo('App\Models\ChangeMeterRequest');
    }

    protected $table = 'change_meter_fees';

    protected $fillable = [
        'cm_control_no', 'fees', 'amount', // Add these fields to allow mass assignment
    ];
}
