<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

class AdminNavigation
{
    /**
     * Sidebar groups, child links, and the hero used by each admin section.
     *
     * @return list<array{
     *     key: string,
     *     label: string,
     *     icon: string,
     *     image: string,
     *     items: list<array{label: string, route: string, icon: string, match: list<string>}>
     * }>
     */
    public static function groups(): array
    {
        return [
            [
                'key' => 'admissions',
                'label' => 'Admissions',
                'icon' => 'clipboard',
                'image' => 'images/heroes/admissions.jpg',
                'items' => [
                    ['label' => 'Applications', 'route' => 'admin.applications.index', 'icon' => 'document', 'match' => ['admin.applications.*']],
                    ['label' => 'Learners', 'route' => 'admin.learners.index', 'icon' => 'users', 'match' => ['admin.learners.*']],
                    ['label' => 'Guardians', 'route' => 'admin.guardians.index', 'icon' => 'heart', 'match' => ['admin.guardians.*']],
                    ['label' => 'School classes', 'route' => 'admin.school-classes.index', 'icon' => 'academic', 'match' => ['admin.school-classes.*']],
                ],
            ],
            [
                'key' => 'enrolment',
                'label' => 'Enrolment',
                'icon' => 'bag',
                'image' => 'images/heroes/enrolment.jpg',
                'items' => [
                    ['label' => 'School list', 'route' => 'admin.school-lists.index', 'icon' => 'list', 'match' => ['admin.school-lists.*', 'admin.learner-enrolment-items.*']],
                    ['label' => 'List items', 'route' => 'admin.enrolment-items.index', 'icon' => 'cube', 'match' => ['admin.enrolment-items.*']],
                ],
            ],
            [
                'key' => 'finance',
                'label' => 'Finance',
                'icon' => 'banknotes',
                'image' => 'images/heroes/finance.jpg',
                'items' => [
                    ['label' => 'Fee schedules', 'route' => 'admin.fee-schedules.index', 'icon' => 'calendar', 'match' => ['admin.fee-schedules.*']],
                    ['label' => 'Invoices', 'route' => 'admin.invoices.index', 'icon' => 'receipt', 'match' => ['admin.invoices.*']],
                    ['label' => 'Outstanding', 'route' => 'admin.outstanding.index', 'icon' => 'exclaim', 'match' => ['admin.outstanding.*']],
                    ['label' => 'Payments', 'route' => 'admin.payments.index', 'icon' => 'credit-card', 'match' => ['admin.payments.*']],
                    ['label' => 'Reports', 'route' => 'admin.finance-reports.index', 'icon' => 'chart', 'match' => ['admin.finance-reports.*']],
                ],
            ],
            [
                'key' => 'management',
                'label' => 'Management',
                'icon' => 'cog',
                'image' => 'images/heroes/management.jpg',
                'items' => [
                    ['label' => 'Users', 'route' => 'admin.users.index', 'icon' => 'user', 'match' => ['admin.users.*']],
                    ['label' => 'Settings', 'route' => 'admin.settings.edit', 'icon' => 'adjust', 'match' => ['admin.settings.*']],
                ],
            ],
        ];
    }

    /**
     * Hero details for the current admin route.
     *
     * @return array{key: string, label: string, icon: string, image: string}
     */
    public static function currentSection(): array
    {
        if (Route::currentRouteNamed('admin.dashboard')) {
            return [
                'key' => 'dashboard',
                'label' => 'Dashboard',
                'icon' => 'home',
                'image' => 'images/heroes/dashboard.jpg',
            ];
        }

        foreach (self::groups() as $group) {
            foreach ($group['items'] as $item) {
                if (self::matches($item['match'])) {
                    return [
                        'key' => $group['key'],
                        'label' => $group['label'],
                        'icon' => $group['icon'],
                        'image' => $group['image'],
                    ];
                }
            }
        }

        return [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'icon' => 'home',
            'image' => 'images/heroes/dashboard.jpg',
        ];
    }

    /**
     * @param  list<string>  $patterns
     */
    public static function matches(array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (Route::currentRouteNamed($pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array{items: list<array{match: list<string>}>}  $group
     */
    public static function groupIsActive(array $group): bool
    {
        foreach ($group['items'] as $item) {
            if (self::matches($item['match'])) {
                return true;
            }
        }

        return false;
    }
}
