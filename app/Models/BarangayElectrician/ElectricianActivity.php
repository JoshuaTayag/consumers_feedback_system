<?php

namespace App\Models\BarangayElectrician;

use App\Models\DataManagement\District;
use App\Models\Electrician;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** A seminar or meeting for barangay electricians, with its attendance list. */
class ElectricianActivity extends Model
{
    use HasFactory;

    /** target_participants value meaning "all districts". */
    public const ALL_DISTRICTS = 100;

    protected $table = 'electrician_activities';

    protected $fillable = [
        'activity_name',
        'facilited_by',
        'date_conducted_from',
        'date_conducted_to',
        'time_conducted_from',
        'time_conducted_to',
        'venue',
        'target_participants',
        'status',
    ];

    protected $casts = [
        'date_conducted_from' => 'date',
        'date_conducted_to' => 'date',
        'target_participants' => 'integer',
    ];

    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(Electrician::class, 'electrician_attendance', 'activity_id', 'electrician_id')
            ->withTimestamps();
    }

    public function targetParticipantsLabel(): string
    {
        if ($this->target_participants === self::ALL_DISTRICTS) {
            return 'All districts';
        }

        return District::find($this->target_participants)?->district_name ?? 'N/A';
    }

    public function dateRange(): string
    {
        $from = $this->date_conducted_from?->format('M d, Y');
        $to = $this->date_conducted_to?->format('M d, Y');

        return $from === $to || $to === null ? (string) $from : $from.' to '.$to;
    }

    public function timeRange(): string
    {
        $format = fn ($time) => $time ? date('h:i A', strtotime($time)) : null;

        return collect([$format($this->time_conducted_from), $format($this->time_conducted_to)])->filter()->implode(' - ');
    }
}
