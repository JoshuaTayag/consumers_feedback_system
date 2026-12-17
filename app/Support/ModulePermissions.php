<?php

namespace App\Support;

use App\Policies\MaterialRequisitionFormPolicy;

/**
 * Permissions that open each module's list page: any one of them is enough. Used by the menu and
 * the home page so they only show what the user can open. Keep in step with the controllers.
 */
final class ModulePermissions
{
    public const MEMBERSHIP = ['membership-list', 'membership-create', 'membership-edit', 'membership-delete'];

    public const PRE_MEMBERSHIP = ['pre-membership-list', 'pre-membership-create', 'pre-membership-edit', 'pre-membership-delete'];

    public const LIFELINE = ['lifeline-list', 'lifeline-create', 'lifeline-edit', 'lifeline-delete', 'lifeline-approve'];

    public const ELECTRICIAN = ['electrician-list', 'electrician-create', 'electrician-edit', 'electrician-delete'];

    public const SERVICE_CONNECT_ORDER = ['service-connect-order-list', 'service-connect-order-create', 'service-connect-order-edit', 'service-connect-order-delete'];

    public const CHANGE_METER = [
        'change-meter-request-list', 'change-meter-request-create', 'change-meter-request-edit', 'change-meter-request-delete',
        'change-meter-request-dispatch', 'change-meter-request-assign', 'change-meter-request-post', 'change-meter-request-reset-status',
    ];

    public const CHANGE_METER_SLIP = ['change-meter-request-slip-list', 'change-meter-request-slip-create', 'change-meter-request-slip-edit', 'change-meter-request-slip-delete'];

    public const MATERIAL_REQUISITION_FORM = MaterialRequisitionFormPolicy::MODULE_PERMISSIONS;

    public const KWH_METER_REQUEST = ['kwh-meter-request-list', 'kwh-meter-request-create', 'kwh-meter-request-edit', 'kwh-meter-request-delete'];

    public const KWH_METER = ['kwh-meter-list', 'kwh-meter-create', 'kwh-meter-edit', 'kwh-meter-delete', 'kwh-meter-assign'];

    public const MUNICIPALITY = ['municipality-list', 'municipality-create', 'municipality-edit', 'municipality-delete'];

    public const BARANGAY = ['barangay-list', 'barangay-create', 'barangay-edit', 'barangay-delete'];

    public const AREA = ['area-list', 'area-create', 'area-edit', 'area-delete'];

    public const FEEDER = ['feeder-list', 'feeder-create', 'feeder-edit', 'feeder-delete'];

    public const STRUCTURE = ['structure-list', 'structure-create', 'structure-edit', 'structure-delete'];

    public const KWH_METER_TYPE = ['kwh-meter-type-list', 'kwh-meter-type-create', 'kwh-meter-type-edit', 'kwh-meter-type-delete'];

    public const KWH_METER_DAMAGE_CAUSE = ['kwh-meter-damage-cause-list', 'kwh-meter-damage-cause-create', 'kwh-meter-damage-cause-edit', 'kwh-meter-damage-cause-delete'];

    public const CHANGE_METER_CONTRACTOR = ['change-meter-contractor-list', 'change-meter-contractor-create', 'change-meter-contractor-edit', 'change-meter-contractor-delete'];

    public const USER = ['user-list', 'user-create', 'user-edit', 'user-delete'];

    public const EMPLOYEE = ['employee-list', 'employee-create', 'employee-edit', 'employee-delete'];

    public const ROLE = ['role-list', 'role-create', 'role-edit', 'role-delete'];

    /** "permission:a|b|c" for a controller's middleware. */
    public static function middleware(array $permissionNames): string
    {
        return 'permission:'.implode('|', $permissionNames);
    }
}
