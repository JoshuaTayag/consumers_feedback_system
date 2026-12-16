<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A photo of an MRF: type BEFORE (sent with the request) or AFTER (sent with the liquidation). */
class MaterialRequisitionFormLiquidationImage extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'material_requisition_form_id', 'image_path', 'type'];

    public function materialRequisitionForm(): BelongsTo
    {
        return $this->belongsTo(MaterialRequisitionForm::class);
    }
}
