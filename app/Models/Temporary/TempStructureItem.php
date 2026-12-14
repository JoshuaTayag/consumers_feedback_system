<?php

namespace App\Models\Temporary;

use App\Models\DataManagement\StockedItem;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A user's draft item list while creating a new structure.
 */
class TempStructureItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'item_id',
        'unit_cost',
        'quantity',
    ];

    /** The warehouse item in Prism. */
    public function item(): HasOne
    {
        return $this->hasOne(StockedItem::class, 'id', 'item_id');
    }
}
