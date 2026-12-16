<?php

namespace App\Models\BarangayElectrician;

use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use App\Models\Electrician;
use App\Services\Electrician\ElectricianDocumentNumberGenerator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/** A complaint filed against a barangay electrician, with its sanction and status. */
class ElectricianComplaint extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    public const OTHER_NATURE = 'others';

    public const SANCTION_REPRIMAND = 1;

    public const SANCTION_SUSPENSION = 2;

    public const SANCTION_REVOCATION = 3;

    public const SANCTION_LABELS = [
        self::SANCTION_REPRIMAND => 'Reprimand',
        self::SANCTION_SUSPENSION => 'Suspension',
        self::SANCTION_REVOCATION => 'Revocation of Accreditation',
    ];

    public const STATUS_ONGOING = 1;

    public const STATUS_RESOLVED = 2;

    public const STATUS_UNRESOLVED = 3;

    public const STATUS_LABELS = [
        self::STATUS_ONGOING => 'Ongoing',
        self::STATUS_RESOLVED => 'Resolved',
        self::STATUS_UNRESOLVED => 'Un-Resolved',
    ];

    protected $table = 'barangay_electrician_complaints';

    protected $fillable = [
        'date',
        'complainant_name',
        'electrician_id',
        'act_of_misconduct',
        'remarks',
        'nature_of_complaint',
        'other_nature_of_complaint',
        'sanction_type',
        'revocation_date',
        'date_of_suspension_from',
        'date_of_suspension_to',
        'status_of_complaint',
        'status_explanation',
        'sanction_remarks',
        'file_path',
        'complainant_contact_no',
        'complainant_district_id',
        'complainant_municipality_id',
        'complainant_barangay_id',
    ];

    protected $casts = [
        'date' => 'date',
        'revocation_date' => 'date',
        'date_of_suspension_from' => 'date',
        'date_of_suspension_to' => 'date',
        'nature_of_complaint' => 'integer',
        'act_of_misconduct' => 'integer',
        'sanction_type' => 'integer',
        'status_of_complaint' => 'integer',
    ];

    /** Every new complaint gets the next number of its year; control_number is not fillable. */
    protected static function booted(): void
    {
        static::creating(function (ElectricianComplaint $electricianComplaint) {
            if ($electricianComplaint->control_number !== null) {
                return;
            }

            if ($electricianComplaint->created_at === null) {
                $electricianComplaint->setCreatedAt($electricianComplaint->freshTimestamp());
            }

            $electricianComplaint->control_number = app(ElectricianDocumentNumberGenerator::class)
                ->next(ElectricianDocumentNumberGenerator::COMPLAINT, $electricianComplaint->created_at);
        });
    }

    public function electrician(): BelongsTo
    {
        return $this->belongsTo(Electrician::class, 'electrician_id')->withTrashed();
    }

    public function complainantDistrict(): BelongsTo
    {
        return $this->belongsTo(District::class, 'complainant_district_id');
    }

    public function complainantMunicipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class, 'complainant_municipality_id');
    }

    public function complainantBarangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class, 'complainant_barangay_id');
    }

    public function complainantAddress(): string
    {
        return collect([
            $this->complainantBarangay?->barangay_name,
            $this->complainantMunicipality?->municipality_name,
            $this->complainantDistrict?->district_name,
        ])->filter()->implode(', ');
    }

    public function natureLabel(): string
    {
        if ($this->nature_of_complaint === null) {
            return $this->other_nature_of_complaint ?? 'N/A';
        }

        return collect(config('constants.nature_of_complaint_barangay_electrician'))
            ->firstWhere('id', $this->nature_of_complaint)['name'] ?? 'N/A';
    }

    /** @return array{label: string, tone: string} */
    public function misconductLabel(): array
    {
        $label = collect(config('constants.act_of_misconduct'))->firstWhere('id', $this->act_of_misconduct)['name'] ?? 'N/A';

        return [
            'label' => $label,
            'tone' => match ($this->act_of_misconduct) {
                1 => 'info',
                2 => 'warning',
                default => 'danger',
            },
        ];
    }

    public function sanctionLabel(): string
    {
        return self::SANCTION_LABELS[$this->sanction_type] ?? 'N/A';
    }

    /** @return array{label: string, tone: string} */
    public function statusLabel(): array
    {
        return match ($this->status_of_complaint) {
            self::STATUS_RESOLVED => ['label' => 'Resolved', 'tone' => 'success'],
            self::STATUS_UNRESOLVED => ['label' => 'Un-Resolved', 'tone' => 'danger'],
            default => ['label' => 'Ongoing', 'tone' => 'warning'],
        };
    }
}
