<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An MRV or SERIV number CETD assigned to an MRF (type MRV or SERIV, number in type_number). */
class MaterialRequisitionFormLiquidation extends Model
{
    use HasFactory;

    public const TYPE_MRV = 'MRV';

    public const TYPE_SERIV = 'SERIV';

    protected $fillable = [
        'user_id',
        'material_requisition_form_id',
        'type',
        'type_number',
        'date_acted',
        'date_finished',
        'image_path',
        'remarks',
        'lineman',
    ];

    public function materialRequisitionForm(): BelongsTo
    {
        return $this->belongsTo(MaterialRequisitionForm::class);
    }
}
