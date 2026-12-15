<?php

namespace App\Models;

use App\Services\MaterialRequisitionForm\MerNumberGenerator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use DB;

class MaterialRequisitionForm extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 0;

    public const STATUS_APPROVED = 1;

    public const STATUS_FOR_LIQUIDATION = 2;

    /** Liquidated by the requester, waiting for the warehouse custodian. */
    public const STATUS_LIQUIDATED = 3;

    public const STATUS_DISAPPROVED = 4;

    /** Confirmed by the warehouse custodian, waiting for the auditor. */
    public const STATUS_LIQUIDATION_CONFIRMED = 10;

    public const STATUS_LIQUIDATION_AUDITED = 11;

    /**
     * Every new MRF gets the next MER number of the year it is created in, e.g. "26-00001".
     * mer_number is not fillable, so a form can never set or change it.
     */
    protected static function booted(): void
    {
        static::creating(function (MaterialRequisitionForm $materialRequisitionForm) {
            if ($materialRequisitionForm->mer_number !== null) {
                return;
            }

            if ($materialRequisitionForm->created_at === null) {
                $materialRequisitionForm->setCreatedAt($materialRequisitionForm->freshTimestamp());
            }

            $materialRequisitionForm->mer_number = app(MerNumberGenerator::class)->next($materialRequisitionForm->created_at);
        });
    }

    /** Latest disapproval sent back to the requester (request or liquidation), with its reason. */
    public function latestDisapproval()
    {
        return $this->hasOne(Pending::class, 'table_id')->ofMany(
            ['id' => 'max'],
            fn ($pendingQuery) => $pendingQuery
                ->where('table_name', $this->getTable())
                ->where('status', Pending::STATUS_DISAPPROVED)
        );
    }

    public function getRequestedNameAttribute()
    {
        $user = User::where('id', $this->requested_id)
            ->get();
        if ($user->isEmpty()) {
            return null;
        }
        $employee = $user[0]->employee;
        if($employee){
            return $employee->prefix . " " . $employee->first_name . " " . substr($employee->middle_name, 0, 1). "." . " " . $employee->last_name . " " . $employee->suffix;
        }
        return $user[0]->name;
    }

    public function getApprovedNameAttribute()
    {
        $user = User::where('id', $this->approved_id)
            ->get();
        if ($user->isEmpty()) {
            return null;
        }
        $employee = $user[0]->employee;
        if($employee){
            return $employee->prefix . " " . $employee->first_name . " " . substr($employee->middle_name, 0, 1). "." . " " . $employee->last_name . " " . $employee->suffix;
        }
        return $user[0]->name;
    }

    public function getProcessedNameAttribute()
    {
        $user = User::where('id', $this->processed_id)
            ->get();
        if ($user->isEmpty()) {
            return null;
        }
        $employee = $user[0]->employee;
        if($employee){
            return $employee->prefix . " " . $employee->first_name . " " . substr($employee->middle_name, 0, 1). "." . " " . $employee->last_name . " " . $employee->suffix;
        }
        return $user[0]->name;
    }

    public function getRequestTypeAssigneeNameAttribute()
    {
        $user = User::where('id', $this->req_type_assignee)
            ->get();
        if ($user->isEmpty()) {
            return null;
        }
        $employee = $user[0]->employee;
        if($employee){
            return $employee->prefix . " " . $employee->first_name . " " . substr($employee->middle_name, 0, 1). "." . " " . $employee->last_name . " " . $employee->suffix;
        }
        return $user[0]->name;
    }
    
    // Alternatively, use an Eloquent relationship:
    public function liquidationImages()
    {
        return $this->hasMany('App\Models\MaterialRequisitionFormLiquidationImage', 'material_requisition_form_id', 'id')->limit(10);
    }

    public function items()
    {
        return $this->hasMany('App\Models\MaterialRequisitionFormItems');
    }

    public function district()
    {
        return $this->belongsTo('App\Models\DataManagement\District', 'district_id', 'id');
    }

    public function municipality()
    {
        return $this->belongsTo('App\Models\DataManagement\Municipality', 'municipality_id', 'id');
    }

    public function barangay()
    {
        return $this->belongsTo('App\Models\DataManagement\Barangay', 'barangay_id', 'id');
    }

    public function user_requested()
    {
        return $this->belongsTo('App\Models\User', 'requested_id', 'id');
    }

    public function user_approved()
    {
        return $this->belongsTo('App\Models\User', 'approved_id', 'id');
    }

    public function request_type_assignee()
    {
        return $this->belongsTo('App\Models\User', 'req_type_assignee', 'id');
    }

    public function mrf_liquidations()
    {
        return $this->hasMany('App\Models\MaterialRequisitionFormLiquidation');
    }

    public function user_confirmed()
    {
        return $this->belongsTo('App\Models\User', 'confirmed_by', 'id');
    }

    public function user_audited()
    {
        return $this->belongsTo('App\Models\User', 'audit_by', 'id');
    }
    
    public function mcrt_items()
    {
        return $this->hasMany('App\Models\MaterialRequisitionFormMcrtDetails', 'mcrt_id', 'mcrt_no');
    }

    public function mst_items()
    {
        return $this->hasMany('App\Models\MaterialRequisitionFormMstDetails', 'mst_id', 'mst_no');
    }
    
    protected $fillable = [ 'project_name', 
                            'district_id', 
                            'municipality_id', 
                            'barangay_id', 
                            'sitio', 
                            'remarks',
                            'status',
                            'requested_id',
                            'requested_by',
                            'approved_id',
                            'approved_by',
                            'processed_id',
                            'processed_by',
                            'released_id',
                            'released_by',
                            'liquidated_id',
                            'liquidated_by',
                            'area_id',
                            'substation_id',
                            'feeder_id',
                            'cetd_remarks',
                            'date_acted',
                            'date_finished',
                            'linemans',
                            'liquidation_remarks',
                          ];
}
