<?php
/**
 * Every menu (page) the system has. tbl_menus holds which role has which of them;
 * a role can open a page only if it holds its menu (see Auth::can).
 */
class Menu
{
    /**
     * link => [name, icon, group, order, default role ids]
     * The Administrator (role 1) gets every staff menu by default. Patient-portal and
     * dentist-clinical menus need a patient or dentist profile, so they go to those roles.
     */
    public static function catalog(): array
    {
        $staff = [Auth::ADMIN];
        return [
            'dashboard'           => ['Dashboard', 'typcn typcn-device-desktop', 'Main', 1, [1, 2, 3, 4, 5, 6, 7, 8]],

            // patient portal
            'portal/book'         => ['Book Appointment', 'typcn typcn-calendar-outline', 'My care', 10, [3]],
            'portal/appointments' => ['My Appointments', 'typcn typcn-time', 'My care', 11, [3]],
            'portal/records'      => ['My Dental History', 'typcn typcn-document-text', 'My care', 12, [3]],

            // front desk / administration
            'requests'            => ['Appointment Requests', 'typcn typcn-th-list', 'Appointments', 20, array_merge($staff, [5])],
            'appointments'        => ['Appointments', 'typcn typcn-calendar', 'Appointments', 21, array_merge($staff, [5, 6])],
            'followups'           => ['Follow-ups', 'typcn typcn-bell', 'Appointments', 22, $staff],
            'patients'            => ['Patients', 'typcn typcn-group-outline', 'People', 30, array_merge($staff, [5, 8])],
            'staff'               => ['Dentists & Staff', 'typcn typcn-user-add-outline', 'People', 31, array_merge($staff, [6])],
            'schedules'           => ['Schedules', 'typcn typcn-clipboard', 'People', 32, array_merge($staff, [6])],

            // dentist (clinical)
            'schedule'            => ['My Schedule', 'typcn typcn-calendar-outline', 'Clinical', 40, [2, 7]],
            'mypatients'          => ['My Patients', 'typcn typcn-group', 'Clinical', 41, [2]],
            'records'             => ['Dental Records', 'typcn typcn-document-add', 'Clinical', 42, [2]],
            'workload'            => ['My Workload', 'typcn typcn-chart-bar-outline', 'Clinical', 43, [2]],

            // medicines
            'medicines'           => ['Medicines', 'typcn typcn-beaker', 'Medicines', 50, $staff],
            'assignment'          => ['Medicine Assignment', 'typcn typcn-pipette', 'Medicines', 51, array_merge($staff, [2])],
            'categories'          => ['Categories', 'typcn typcn-tags', 'Medicines', 52, $staff],
            'units'               => ['Units', 'typcn typcn-sort-numerically-outline', 'Medicines', 53, $staff],
            'stock'               => ['Stock', 'typcn typcn-archive', 'Medicines', 54, array_merge($staff, [6])],
            'stock/receive'       => ['Stock In (purchases)', 'typcn typcn-download', 'Medicines', 55, $staff],
            'stock/issue'         => ['Stock Out', 'typcn typcn-upload', 'Medicines', 56, $staff],
            'stock/count'         => ['Stock Count', 'typcn typcn-clipboard', 'Medicines', 57, $staff],
            'stock/card'          => ['Stock Card', 'typcn typcn-document-text', 'Medicines', 58, array_merge($staff, [6])],
            'stock/suppliers'     => ['Suppliers', 'typcn typcn-business-card', 'Medicines', 59, $staff],

            // everyone signed in
            'messages'            => ['Messages', 'typcn typcn-messages', 'Communication', 60, [1, 2, 3, 5, 8]],
            'enquiries'           => ['Website Enquiries', 'typcn typcn-mail', 'Communication', 61, array_merge($staff, [8])],
            'feedback'            => ['Patient Feedback', 'typcn typcn-star-outline', 'Communication', 62, array_merge($staff, [8])],

            // management
            'catalog'             => ['Services', 'typcn typcn-heart-outline', 'Clinic', 70, $staff],
            'content'             => ['Website Content', 'typcn typcn-world-outline', 'Clinic', 71, $staff],
            'posts'               => ['Announcements', 'typcn typcn-news', 'Clinic', 71, $staff],
            'partners'            => ['Partners & Insurances', 'typcn typcn-briefcase', 'Clinic', 71, $staff],
            'reports'             => ['Reports', 'typcn typcn-chart-pie-outline', 'Clinic', 72, array_merge($staff, [6])],
        ] + self::reportMenus(array_merge($staff, [6])) + [
            'audit'              => ['Audit Log', 'typcn typcn-eye-outline', 'System', 80, [1, 4]],
            'users'               => ['Users', 'typcn typcn-user-outline', 'System', 81, [1, 4]],
            'roles'               => ['Roles & Menus', 'typcn typcn-key-outline', 'System', 82, [1, 4]],
            'company'             => ['Company & Sites', 'typcn typcn-home-outline', 'System', 83, [1, 4]],
        ];
    }

    /**
     * One sub-menu per report ("reports/stock", ...). A link "parent/child" whose parent
     * the role also holds is drawn under that parent in the sidebar.
     */
    private static function reportMenus(array $roles): array
    {
        $menus = [];
        $order = 73;
        foreach (ReportsController::REPORTS as $key => $r) {
            $menus['reports/' . $key] = [$r[0], 'typcn typcn-document-text', 'Reports', $order++, $roles];
        }
        return $menus;
    }

    /** Give a role one menu from the catalogue */
    public static function grant(int $roleId, string $link): void
    {
        $m = self::catalog()[$link] ?? null;
        if (!$m) {
            return;
        }
        DB::run(
            'INSERT INTO tbl_menus (role_id, menu_name, menu_link, menu_icon, menu_group, sort_order) VALUES (?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE menu_name = VALUES(menu_name), menu_icon = VALUES(menu_icon),
             menu_group = VALUES(menu_group), sort_order = VALUES(sort_order)',
            [$roleId, $m[0], $link, $m[1], $m[2], $m[3]]
        );
    }

    /** Default menus for every role (installer, and "Restore defaults" on the Roles screen) */
    public static function seedDefaults(?int $onlyRole = null): void
    {
        foreach (self::catalog() as $link => $m) {
            foreach ($m[4] as $roleId) {
                if ($onlyRole === null || $onlyRole === $roleId) {
                    self::grant($roleId, $link);
                }
            }
        }
    }
}
