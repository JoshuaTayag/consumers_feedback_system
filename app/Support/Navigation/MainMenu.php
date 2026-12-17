<?php

namespace App\Support\Navigation;

use App\Models\User;
use App\Support\ModulePermissions as Permissions;

/**
 * The main menu, also used for the home page shortcuts. Each link needs the same permission as
 * its page; links the user can't open, and sections left empty, are left out.
 */
final class MainMenu
{
    /** @return array<int, MenuSection> */
    public static function sectionsFor(User $user): array
    {
        return self::visibleTo($user, self::sections());
    }

    /** The MANAGEMENT menu on the right, or null when the user can open none of it. */
    public static function managementFor(User $user): ?MenuSection
    {
        return self::visibleTo($user, [new MenuSection('management', 'Management', 'fa-user-cog', [
            new MenuGroup(null, [
                new MenuItem('Users', 'users.index', Permissions::USER, 'fa-users', 'Logins and roles'),
                new MenuItem('Employees', 'employee.index', Permissions::EMPLOYEE, 'fa-id-badge', 'Names, positions and signatures'),
                new MenuItem('Roles', 'roles.index', Permissions::ROLE, 'fa-user-shield', 'What each role can do'),
            ]),
        ])])[0] ?? null;
    }

    /** @return array<int, MenuSection> */
    private static function sections(): array
    {
        return [
            new MenuSection('consumers', 'Consumers', 'fa-users', [
                new MenuGroup(null, [
                    new MenuItem('Membership', 'membership.index', Permissions::MEMBERSHIP, 'fa-id-card', 'Member records'),
                    new MenuItem('Pre-membership', 'pre_membership_index', Permissions::PRE_MEMBERSHIP, 'fa-chalkboard-teacher', 'Seminar attendees'),
                ]),
                new MenuGroup('Lifeline', [
                    new MenuItem('Applications', 'lifeline.index', Permissions::LIFELINE, 'fa-hand-holding-heart', 'Lifeline discount applications'),
                    new MenuItem('Reports', 'lifeline.report', Permissions::LIFELINE, 'fa-file-alt', 'Lifeline reports'),
                ]),
                new MenuGroup('Barangay Electricians', [
                    new MenuItem('Applications', 'electrician.index', Permissions::ELECTRICIAN, 'fa-helmet-safety', 'New and renewal applications'),
                    new MenuItem('Complaints', 'electricianComplaintIndex', Permissions::ELECTRICIAN, 'fa-exclamation-circle', 'Complaints against electricians'),
                    new MenuItem('Activities / Meetings', 'electricianActivityIndex', Permissions::ELECTRICIAN, 'fa-calendar-check', 'Attendance'),
                    new MenuItem('Report', 'electricianMasterlistReport', Permissions::ELECTRICIAN, 'fa-file-alt', 'Masterlist'),
                ]),
            ]),
            new MenuSection('service_connection', 'Service Connection', 'fa-plug', [
                new MenuGroup(null, [
                    new MenuItem('Regular Connection', 'service-connect-order.index', Permissions::SERVICE_CONNECT_ORDER, 'fa-plug', 'Service connect orders'),
                    new MenuItem('Change Meter', 'indexCM', Permissions::CHANGE_METER, 'fa-tachometer-alt', 'Change meter requests'),
                    new MenuItem('CM Request Slip', 'change-meter-request-slip.index', Permissions::CHANGE_METER_SLIP, 'fa-sticky-note', 'Slips waiting to become requests'),
                ]),
            ]),
            new MenuSection('ledger', 'Ledger', 'fa-file-invoice', [
                new MenuGroup(null, [
                    new MenuItem('Ledger', 'ledger.index', [], 'fa-file-invoice', 'Consumer bills and kWh history'),
                ]),
            ], isLink: true),
            new MenuSection('warehouse', 'Warehouse', 'fa-warehouse', [
                new MenuGroup(null, [
                    new MenuItem('MER', 'material-requisition-form.index', Permissions::MATERIAL_REQUISITION_FORM, 'fa-clipboard-list', 'Material requisitions'),
                    new MenuItem('kWh Meter Requests', 'kwh-meter-request.index', Permissions::KWH_METER_REQUEST, 'fa-boxes', 'Meters requested by crews'),
                    new MenuItem('kWh Meter Inventory', 'meters.index', Permissions::KWH_METER, 'fa-tachometer-alt', 'Meters in stock and assigned'),
                ]),
            ]),
            new MenuSection('data_management', 'Data Management', 'fa-database', [
                new MenuGroup('Address', [
                    new MenuItem('Municipalities', 'municipalities.index', Permissions::MUNICIPALITY, 'fa-city'),
                    new MenuItem('Barangays', 'barangays.index', Permissions::BARANGAY, 'fa-map-marker-alt'),
                ]),
                new MenuGroup('Distribution', [
                    new MenuItem('Areas', 'areas.index', Permissions::AREA, 'fa-map'),
                    new MenuItem('Feeders', 'feeders.index', Permissions::FEEDER, 'fa-project-diagram'),
                ]),
                new MenuGroup('Warehouse', [
                    new MenuItem('Structures', 'structure.index', Permissions::STRUCTURE, 'fa-sitemap'),
                    new MenuItem('kWh Meter Types', 'meter-type.index', Permissions::KWH_METER_TYPE, 'fa-tags'),
                ]),
                new MenuGroup('Change Meter', [
                    new MenuItem('Damage Causes', 'kwh-meter-damage-cause-types.index', Permissions::KWH_METER_DAMAGE_CAUSE, 'fa-bolt'),
                    new MenuItem('Contractors', 'change-meter-lead-contractor.index', Permissions::CHANGE_METER_CONTRACTOR, 'fa-hard-hat'),
                    new MenuItem('Contractor Crew', 'change-meter-contractor.index', Permissions::CHANGE_METER_CONTRACTOR, 'fa-users-cog'),
                ]),
            ]),
        ];
    }

    /**
     * @param  array<int, MenuSection>  $sections
     * @return array<int, MenuSection>
     */
    private static function visibleTo(User $user, array $sections): array
    {
        $visibleSections = [];

        foreach ($sections as $section) {
            $visibleGroups = [];

            foreach ($section->groups as $group) {
                $visibleItems = array_values(array_filter($group->items, fn (MenuItem $item) => $item->isVisibleTo($user)));

                if ($visibleItems !== []) {
                    $visibleGroups[] = new MenuGroup($group->title, $visibleItems);
                }
            }

            if ($visibleGroups !== []) {
                $visibleSections[] = new MenuSection($section->key, $section->label, $section->icon, $visibleGroups, $section->isLink);
            }
        }

        return $visibleSections;
    }
}
