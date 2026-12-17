<?php

namespace App\Models;

use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * A lifeline rate application. 4Ps applicants have a 4Ps household id (pppp_id);
 * non-4Ps applicants have a SWDO certificate, an annual income and a validity period.
 */
class Lifeline extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    public const STATUS_PENDING = 0;

    public const STATUS_APPROVED = 1;

    public const STATUS_UNTAGGED = 2;

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_UNTAGGED => 'Un-tagged',
    ];

    public const STATUS_TONES = [
        self::STATUS_PENDING => 'primary',
        self::STATUS_APPROVED => 'success',
        self::STATUS_UNTAGGED => 'danger',
    ];

    public const TYPE_FOUR_PS = '4ps';

    public const TYPE_NON_FOUR_PS = 'non_4ps';

    public const TYPE_LABELS = [
        self::TYPE_FOUR_PS => '4Ps',
        self::TYPE_NON_FOUR_PS => 'Non 4Ps',
    ];

    /** Non-4Ps validity ending within this many days is shown as "expiring soon". */
    public const DAYS_BEFORE_EXPIRY_WARNING = 30;

    public const VALIDITY_EXPIRED = 'expired';

    public const VALIDITY_EXPIRING_SOON = 'expiring_soon';

    public const VALIDITY_FILTER_LABELS = [
        self::VALIDITY_EXPIRED => 'Expired',
        self::VALIDITY_EXPIRING_SOON => 'Expiring soon',
    ];

    /** The LFTag value written to Billing for each applicant type. */
    public const BILLING_TAGS = [
        self::TYPE_FOUR_PS => '4Ps',
        self::TYPE_NON_FOUR_PS => 'Non-4Ps',
    ];

    protected $fillable = [
        'control_no',
        'first_name',
        'middle_name',
        'last_name',
        'maiden_name',
        'house_no_zone_purok_sitio',
        'street',
        'district_id',
        'municipality_id',
        'barangay_id',
        'postal_code',
        'date_of_birth',
        'marital_status',
        'contact_no',
        'account_no',
        'ownership',
        'representative_id_no',
        'representative_full_name',
        'pppp_id',
        'valid_id_no',
        'valid_id_type',
        'date_of_application',
        'swdo_certificate_no',
        'annual_income',
        'validity_period_from',
        'validity_period_to',
        'application_status',
        'approved_by',
        'approved_date',
        'dis_approved_date',
        'remarks',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'date_of_application' => 'date',
        'validity_period_from' => 'date',
        'validity_period_to' => 'date',
        'application_status' => 'integer',
        'approved_date' => 'datetime',
        'dis_approved_date' => 'datetime',
    ];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Applications that keep their account from applying again: pending or approved. */
    public function scopeBlockingAccount(Builder $query): Builder
    {
        return $query->whereIn('application_status', [self::STATUS_PENDING, self::STATUS_APPROVED]);
    }

    /**
     * Non-4Ps applications that are not un-tagged and whose validity ended before today
     * (expired) or ends within the warning days (expiring soon). Same rule as validity().
     */
    public function scopeWithValidity(Builder $query, string $validity): Builder
    {
        $today = now()->toDateString();

        return $query
            ->where('application_status', '<>', self::STATUS_UNTAGGED)
            ->where(fn ($typeQuery) => $typeQuery->whereNull('pppp_id')->orWhere('pppp_id', ''))
            ->when($validity === self::VALIDITY_EXPIRED, fn ($validityQuery) => $validityQuery->whereDate('validity_period_to', '<', $today))
            ->when($validity === self::VALIDITY_EXPIRING_SOON, fn ($validityQuery) => $validityQuery->whereDate('validity_period_to', '>=', $today)
                ->whereDate('validity_period_to', '<=', now()->addDays(self::DAYS_BEFORE_EXPIRY_WARNING)->toDateString()));
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('application_status', self::STATUS_PENDING);
    }

    public function isPending(): bool
    {
        return $this->application_status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->application_status === self::STATUS_APPROVED;
    }

    public function isUntagged(): bool
    {
        return $this->application_status === self::STATUS_UNTAGGED;
    }

    public function applicantType(): string
    {
        return trim((string) $this->pppp_id) !== '' ? self::TYPE_FOUR_PS : self::TYPE_NON_FOUR_PS;
    }

    public function isFourPs(): bool
    {
        return $this->applicantType() === self::TYPE_FOUR_PS;
    }

    /** @return array{label: string, tone: string} */
    public function statusLabel(): array
    {
        return [
            'label' => self::STATUS_LABELS[$this->application_status] ?? 'Unknown',
            'tone' => self::STATUS_TONES[$this->application_status] ?? 'secondary',
        ];
    }

    /**
     * When the lifeline was un-tagged. Older records saved the un-tag date in approved_date.
     */
    public function untaggedOn(): ?CarbonInterface
    {
        return $this->dis_approved_date ?? $this->approved_date;
    }

    /**
     * How the "Valid Until" date looks on the list. 4Ps lifelines are valid until delisted;
     * non-4Ps ones end on validity_period_to. Un-tagged lifelines are no longer active.
     *
     * @return array{label: string, tone: string, hint: ?string}
     */
    public function validity(): array
    {
        if ($this->isFourPs()) {
            return ['label' => 'Until delisted', 'tone' => 'light', 'hint' => null];
        }

        if ($this->validity_period_to === null) {
            return ['label' => 'N/A', 'tone' => 'light', 'hint' => null];
        }

        $validUntilLabel = $this->validity_period_to->format('M d, Y');

        return match (true) {
            $this->isUntagged() => ['label' => $validUntilLabel, 'tone' => 'secondary', 'hint' => 'Un-tagged'],
            $this->validity_period_to->endOfDay()->isPast() => ['label' => $validUntilLabel, 'tone' => 'danger', 'hint' => 'Expired'],
            $this->validity_period_to->lte(now()->addDays(self::DAYS_BEFORE_EXPIRY_WARNING)) => ['label' => $validUntilLabel, 'tone' => 'warning', 'hint' => 'Expiring soon'],
            default => ['label' => $validUntilLabel, 'tone' => 'success', 'hint' => null],
        };
    }

    public function fullName(): string
    {
        return trim(preg_replace('/\s+/', ' ', "{$this->first_name} {$this->middle_name} {$this->last_name}"));
    }

    public function fullAddress(): string
    {
        return collect([
            $this->house_no_zone_purok_sitio,
            $this->street,
            $this->barangay?->barangay_name,
            $this->municipality?->municipality_name,
        ])->map(fn ($part) => trim((string) $part))->filter()->implode(', ');
    }
}
