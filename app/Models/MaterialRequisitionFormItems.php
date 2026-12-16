<?php

namespace App\Models;

use App\Models\DataManagement\StockedItem;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialRequisitionFormItems extends Model
{
    use HasFactory;

    protected $table = 'material_requisition_form_items';

    protected $fillable = [
        'material_requisition_form_id',
        'nea_code',
        'item_id',
        'quantity',
        'unit_cost',
        'liquidation_quantity',
    ];

    public function materialRequisitionForm(): BelongsTo
    {
        return $this->belongsTo(MaterialRequisitionForm::class);
    }

    /** The Prism warehouse item. */
    public function item(): BelongsTo
    {
        return $this->belongsTo(StockedItem::class, 'item_id');
    }
}
