<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pending extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 0;

    public const STATUS_APPROVED = 1;

    public const STATUS_DISAPPROVED = 2;

    protected $table = 'pending';

    protected $fillable = [
        'transaction',
        'table_name',
        'url',
        'table_id',
        'sender_user_id',
        'recipient_user_id',
        'approval_step',
        'status',
        'created_at',
        'updated_at',
        'remarks',
    ];

    public function senderUser()
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function recipientUser()
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function kwhMeterRequest()
    {
        return $this->belongsTo(KwhMeterRequest::class, 'table_id');
    }

    public function materialRequisitionForm()
    {
        return $this->belongsTo(MaterialRequisitionForm::class, 'table_id');
    }

    public function scopeForRecipient(Builder $query, int $userId): Builder
    {
        return $query->where('recipient_user_id', $userId);
    }

    /** Rows still waiting for an answer (older rows may have a null status). */
    public function scopeWaiting(Builder $query): Builder
    {
        return $query->where(fn (Builder $statusQuery) => $statusQuery
            ->where('status', self::STATUS_PENDING)
            ->orWhereNull('status'));
    }

    public function isWaiting(): bool
    {
        return $this->status === null || (int) $this->status === self::STATUS_PENDING;
    }
}
