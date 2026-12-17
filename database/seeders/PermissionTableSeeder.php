<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'user-list',
            'user-create',
            'user-edit',
            'user-delete',

            'role-list',
            'role-create',
            'role-edit',
            'role-delete',

            'membership-list',
            'membership-create',
            'membership-edit',
            'membership-delete',

            'pre-membership-list',
            'pre-membership-create',
            'pre-membership-edit',
            'pre-membership-delete',

            'service-connect-order-list',
            'service-connect-order-create',
            'service-connect-order-edit',
            'service-connect-order-delete',

            'lifeline-list',
            'lifeline-create',
            'lifeline-edit',
            'lifeline-delete',
            'lifeline-approve',

            'material-requisition-form-list',
            'material-requisition-form-create',
            'material-requisition-form-edit',
            'material-requisition-form-delete',
            'material-requisition-form-process',

            'electrician-list',
            'electrician-create',
            'electrician-edit',
            'electrician-delete',

            'cashier-transaction-list',
            'cashier-transaction-create',
            'cashier-transaction-edit',
            'cashier-transaction-delete',

            'change-meter-request-list',
            'change-meter-request-create',
            'change-meter-request-edit',
            'change-meter-request-delete',

            'kwh-meter-type-list',
            'kwh-meter-type-create',
            'kwh-meter-type-edit',
            'kwh-meter-type-delete',

            'structure-list',
            'structure-create',
            'structure-edit',
            'structure-delete',

            'kwh-meter-list',
            'kwh-meter-create',
            'kwh-meter-edit',
            'kwh-meter-delete',
            'kwh-meter-assign',

            'kwh-meter-request-list',
            'kwh-meter-request-create',
            'kwh-meter-request-edit',
            'kwh-meter-request-delete',

            'change-meter-request-dispatch',
            'change-meter-request-assign',
            'change-meter-request-post',
            'change-meter-request-reset-status',

            'barangay-list',
            'barangay-create',
            'barangay-edit',
            'barangay-delete',

            'feeder-list',
            'feeder-create',
            'feeder-edit',
            'feeder-delete',

            'area-list',
            'area-create',
            'area-edit',
            'area-delete',

            'municipality-list',
            'municipality-create',
            'municipality-edit',
            'municipality-delete',

            'employee-list',
            'employee-create',
            'employee-edit',
            'employee-delete',

            'kwh-meter-damage-cause-list',
            'kwh-meter-damage-cause-create',
            'kwh-meter-damage-cause-edit',
            'kwh-meter-damage-cause-delete',

            'change-meter-contractor-list',
            'change-meter-contractor-create',
            'change-meter-contractor-edit',
            'change-meter-contractor-delete',

            'change-meter-request-slip-list',
            'change-meter-request-slip-create',
            'change-meter-request-slip-edit',
            'change-meter-request-slip-delete',

        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }
    }
}
