<?php

namespace App\Models\Temporary;

use App\Models\DataManagement\StockedItem;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A user's draft item list while creating a new MRF. */
class TempMaterialRequisitionFormItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'material_requisition_form_id',
        'nea_code',
        'item_id',
        'quantity',
        'unit_cost',
    ];

    /** The Prism warehouse item. */
    public function item(): BelongsTo
    {
        return $this->belongsTo(StockedItem::class, 'item_id');
    }
}
