<?php

namespace App\Models;

use App\Models\BarangayElectrician\ElectricianAccountDetails;
use App\Models\BarangayElectrician\ElectricianActivity;
use App\Models\BarangayElectrician\ElectricianAddress;
use App\Models\BarangayElectrician\ElectricianComplaint;
use App\Models\BarangayElectrician\ElectricianEducationalBackground;
use App\Models\Concerns\PreventsDeletionWhenReferenced;
use App\Services\Electrician\ElectricianDocumentNumberGenerator;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/** A barangay electrician's accreditation application (new or renewal). */
class Electrician extends Model implements Auditable
{
    use HasFactory, PreventsDeletionWhenReferenced, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    public const STATUS_PENDING = 1;

    public const STATUS_APPROVED = 2;

    public const STATUS_DISAPPROVED = 3;

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_DISAPPROVED => 'Disapproved',
    ];

    public const TYPE_LABELS = [
        1 => 'New',
        2 => 'Renewal',
    ];

    public const SEX_LABELS = [
        0 => 'Male',
        1 => 'Female',
    ];

    /** An accreditation is valid for one year from the date of application. */
    private const DAYS_BEFORE_EXPIRY_WARNING = 330;

    public const VALIDITY_EXPIRED = 'expired';

    public const VALIDITY_EXPIRING_SOON = 'expiring_soon';

    public const VALIDITY_FILTER_LABELS = [
        self::VALIDITY_EXPIRED => 'Expired',
        self::VALIDITY_EXPIRING_SOON => 'Expiring soon',
    ];

    protected $table = 'barangay_electricians';

    protected $fillable = [
        'first_name', 'middle_name', 'last_name', 'name_ext', 'sex',
        'civil_status', 'date_of_birth', 'email_address', 'fb_account', 'spouse_first_name',
        'spouse_middle_name', 'spouse_last_name', 'valid_id_type', 'valid_id_number',
        'application_type', 'application_status', 'tesda_course_title', 'tesda_name_of_school',
        'tesda_national_certificate_no', 'tesda_date_issued', 'tesda_valid_until_date',
        'rme_license_no', 'rme_issued_on', 'rme_issued_at', 'rme_valid_until',
        'ree_license_no', 'ree_issued_on', 'ree_issued_at', 'ree_valid_until',
        'remarks', 'application_status_remarks', 'date_of_application', 'created_by',
        'primary_contact_no', 'secondary_contact_no',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'date_of_application' => 'date',
        'application_status' => 'integer',
        'application_type' => 'integer',
    ];

    /** Every new application gets the next number of its year; control_number is not fillable. */
    protected static function booted(): void
    {
        static::creating(function (Electrician $electrician) {
            if ($electrician->control_number !== null) {
                return;
            }

            if ($electrician->created_at === null) {
                $electrician->setCreatedAt($electrician->freshTimestamp());
            }

            $electrician->control_number = app(ElectricianDocumentNumberGenerator::class)
                ->next(ElectricianDocumentNumberGenerator::APPLICATION, $electrician->created_at);
        });
    }

    public function address(): HasOne
    {
        return $this->hasOne(ElectricianAddress::class, 'electrician_id');
    }

    public function accountDetail(): HasOne
    {
        return $this->hasOne(ElectricianAccountDetails::class, 'electrician_id');
    }

    public function educationalBackgrounds(): HasMany
    {
        return $this->hasMany(ElectricianEducationalBackground::class, 'electrician_id');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(ElectricianComplaint::class, 'electrician_id');
    }

    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(ElectricianActivity::class, 'electrician_attendance', 'electrician_id', 'activity_id')
            ->withTimestamps();
    }

    /**
     * Approved accreditations that have expired, or that expire soon (the yellow ones on the
     * list: more than 330 days since the application, not yet a year).
     */
    public function scopeWithValidity(Builder $query, string $validity): Builder
    {
        $oneYearAgo = now()->subYear()->toDateString();

        return $query
            ->where('application_status', self::STATUS_APPROVED)
            ->when($validity === self::VALIDITY_EXPIRED, fn ($validityQuery) => $validityQuery->whereDate('date_of_application', '<', $oneYearAgo))
            ->when($validity === self::VALIDITY_EXPIRING_SOON, fn ($validityQuery) => $validityQuery
                ->whereDate('date_of_application', '>=', $oneYearAgo)
                ->whereDate('date_of_application', '<', now()->subDays(self::DAYS_BEFORE_EXPIRY_WARNING)->toDateString()));
    }

    public function scopeExpiringSoon(Builder $query): Builder
    {
        return $query->withValidity(self::VALIDITY_EXPIRING_SOON);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('application_status', self::STATUS_APPROVED);
    }

    public function fullName(): string
    {
        return trim($this->last_name.', '.$this->first_name.' '.($this->middle_name ?? '').' '.($this->name_ext ?? ''));
    }

    public function isApproved(): bool
    {
        return $this->application_status === self::STATUS_APPROVED;
    }

    /** @return array{label: string, tone: string} */
    public function statusLabel(): array
    {
        return match ($this->application_status) {
            self::STATUS_APPROVED => ['label' => 'Approved', 'tone' => 'success'],
            self::STATUS_DISAPPROVED => ['label' => 'Disapproved', 'tone' => 'danger'],
            default => ['label' => 'Pending', 'tone' => 'warning'],
        };
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->application_type] ?? 'N/A';
    }

    public function sexLabel(): string
    {
        return self::SEX_LABELS[(int) $this->sex] ?? 'N/A';
    }

    public function expiresOn(): ?CarbonInterface
    {
        return $this->date_of_application?->copy()->addYear();
    }

    /** Green while valid, yellow in the last month, red once expired. */
    public function expiryTone(): string
    {
        $daysSinceApplication = $this->date_of_application?->diffInDays(now());

        return match (true) {
            $daysSinceApplication === null => 'secondary',
            $daysSinceApplication <= self::DAYS_BEFORE_EXPIRY_WARNING => 'success',
            $this->expiresOn()->isPast() => 'danger',
            default => 'warning',
        };
    }

    protected function deletionReferences(): array
    {
        return [
            'complaints' => 'Complaints',
            'activities' => 'Activity Attendance',
        ];
    }
}
