<?php

namespace App\Models;

use App\Models\DataManagement\MeterType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Meter extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    public const STATUS_AVAILABLE = 0;

    public const STATUS_ASSIGNED = 1;

    /** Set on a consumer's old meter when a change meter request is posted as completed. */
    public const STATUS_UNAVAILABLE = 2;

    /** Transaction types, as listed in config('constants.meter_transaction_type'). */
    public const CONTROL_TYPE_CHANGE_METER = 'Change Meter';

    public const CONTROL_TYPE_NEW_CONNECTION = 'New Connection';

    public const CONTROL_TYPE_KWH_METER_REQUEST = 'kWh Meter Request';

    protected $fillable = [
        'meter_type_id',
        'serial_number',
        'leyeco_seal_number',
        'erc_seal_number',
        'control_type',
        'control_no',
        'account_number',
        'status',
        'kwh_meter_request_id',
        'withdrawn_by',
        'seriv_number',
    ];

    public function meterType()
    {
        return $this->belongsTo(MeterType::class);
    }

    public function changeMeterRequest()
    {
        return $this->belongsTo(ChangeMeterRequest::class, 'control_no', 'control_no');
    }

    public function kwhMeterRequest()
    {
        return $this->belongsTo(KwhMeterRequest::class);
    }

    public function withdrawnBy()
    {
        return $this->belongsTo(User::class, 'withdrawn_by');
    }

    public function kwhMeterRequestSerialNumbers()
    {
        return $this->hasMany(KwhMeterRequestSerialNumber::class, 'meter_id', 'id');
    }

    /** The kWh meter request this meter is assigned to, through its assignment row. */
    public function currentKwhMeterRequest()
    {
        return $this->hasOneThrough(
            KwhMeterRequest::class,
            KwhMeterRequestSerialNumber::class,
            'meter_id',
            'id',
            'id',
            'kwh_meter_request_id'
        )->whereNull('kwh_meter_request_serial_numbers.returned_at');
    }

    public static function controlTypes(): array
    {
        return [self::CONTROL_TYPE_CHANGE_METER, self::CONTROL_TYPE_NEW_CONNECTION, self::CONTROL_TYPE_KWH_METER_REQUEST];
    }

    public function isAvailable(): bool
    {
        return (int) $this->status === self::STATUS_AVAILABLE;
    }

    public function isAssigned(): bool
    {
        return (int) $this->status === self::STATUS_ASSIGNED;
    }

    public function isUnavailable(): bool
    {
        return (int) $this->status === self::STATUS_UNAVAILABLE;
    }

    /** ['label' => ..., 'tone' => success|warning|danger] for badges on the Meters pages. */
    public function statusLabel(): array
    {
        return match ((int) $this->status) {
            self::STATUS_ASSIGNED => ['label' => 'Assigned', 'tone' => 'success'],
            self::STATUS_UNAVAILABLE => ['label' => 'Unavailable', 'tone' => 'danger'],
            default => ['label' => 'Available', 'tone' => 'warning'],
        };
    }
}
