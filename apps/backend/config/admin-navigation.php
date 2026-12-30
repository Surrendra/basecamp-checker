<?php

return [
    [
        'label' => 'navigation.workspace',
        'items' => [
            [
                'permission' => 'dashboard.view',
                'route' => 'dashboard',
                'label' => 'navigation.dashboard',
                'icon' => 'dashboard',
                'active' => 'dashboard',
            ],
        ],
    ],
    [
        'label' => 'master.master_data',
        'items' => [
            [
                'permission' => 'basecamps.view',
                'route' => 'admin.carousels.index',
                'label' => 'carousel.title',
                'icon' => 'camp',
                'active' => ['admin.carousels.*', 'admin.basecamps.carousel', 'admin.basecamps.carousel-images.*'],
            ],
            [
                'permission' => 'mountains.view',
                'route' => 'admin.mountains.index',
                'label' => 'master.mountains',
                'icon' => 'mountain',
                'active' => 'admin.mountains.*',
            ],
            [
                'permission' => 'basecamps.view',
                'route' => 'admin.basecamps.index',
                'label' => 'master.basecamps',
                'icon' => 'camp',
                'active' => 'admin.basecamps.*',
            ],
        ],
    ],
    [
        'label' => 'trails.trails',
        'items' => [
            [
                'permission' => 'trails.view',
                'route' => 'admin.trails.index',
                'label' => 'trails.trails',
                'icon' => 'mountain',
                'active' => 'admin.trails.*',
            ],
            [
                'permission' => 'trail_quotas.view',
                'route' => 'admin.trail_quotas.index',
                'label' => 'trails.trail_quotas',
                'icon' => 'mountain',
                'active' => 'admin.trail_quotas.*',
            ],
            [
                'permission' => 'trail_closures.view',
                'route' => 'admin.trail_closures.index',
                'label' => 'trails.trail_closures',
                'icon' => 'mountain',
                'active' => 'admin.trail_closures.*',
            ],
        ],
    ],
    [
        'label' => 'reservations.operations',
        'items' => [
            [
                'permission' => 'reservations.checkin',
                'route' => 'admin.check-ins.create',
                'label' => 'reservations.walk_in',
                'icon' => 'users',
                'active' => 'admin.check-ins.*',
            ],
            [
                'permission' => 'reservations.view',
                'route' => 'admin.reservations.index',
                'label' => 'reservations.title',
                'icon' => 'assignment',
                'active' => 'admin.reservations.*',
            ],
        ],
    ],
    [
        'label' => 'navigation.people_access',
        'items' => [
            [
                'permission' => 'users.view',
                'route' => 'admin.users.index',
                'label' => 'navigation.users',
                'icon' => 'users',
                'active' => 'admin.users.*',
            ],
            [
                'permission' => 'roles.view',
                'route' => 'admin.roles.index',
                'label' => 'navigation.roles',
                'icon' => 'shield',
                'active' => 'admin.roles.*',
            ],
            [
                'permission' => 'permissions.view',
                'route' => 'admin.permissions.index',
                'label' => 'navigation.permissions',
                'icon' => 'key',
                'active' => 'admin.permissions.*',
            ],
            [
                'permission' => 'basecamp_staff.view',
                'route' => 'admin.staff-assignments.index',
                'label' => 'navigation.assignments',
                'icon' => 'assignment',
                'active' => 'admin.staff-assignments.*',
            ],
        ],
    ],
];
