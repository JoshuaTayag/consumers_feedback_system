<?php

namespace App\Models\DataManagement;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * A reusable set of warehouse items (e.g. a pole assembly) that a Material
 * Requisition Form can copy its items from.
 */
class Structure extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    public const STATUS_ACTIVE = 1;

    public const STATUS_INACTIVE = 0;

    protected $fillable = [
        'structure_code',
        'remarks',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function structureItems(): HasMany
    {
        return $this->hasMany(StructureItem::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
