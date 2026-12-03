<?php

return [
    'navigation_group_icons' => [
        'Workspace' => 'overview',
        'Learning' => 'book',
        'Teaching' => 'teaching',
        'Management' => 'calendar',
        'Account' => 'user',
        'Administration' => 'settings',
    ],
    'admin_navigation' => [
        'Administration' => [
            ['route' => 'admin.overview', 'label' => 'Overview', 'icon' => 'overview'],
            ['route' => 'admin.users.index', 'pattern' => 'admin.users.*', 'label' => 'Users', 'icon' => 'user'],
            ['route' => 'admin.categories.index', 'pattern' => 'admin.categories.*', 'label' => 'Skill categories', 'icon' => 'skills'],
            ['route' => 'admin.offerings.index', 'pattern' => 'admin.offerings.*', 'label' => 'Skill offerings', 'icon' => 'book'],
            ['route' => 'admin.bookings.index', 'pattern' => 'admin.bookings.*', 'label' => 'Bookings and sessions', 'icon' => 'calendar'],
            ['route' => 'admin.credits.index', 'pattern' => 'admin.credits.*', 'label' => 'Credit transactions', 'icon' => 'wallet'],
            ['route' => 'admin.storage.index', 'label' => 'Storage', 'icon' => 'file'],
        ],
    ],
    'navigation' => [
        'Workspace' => [
            ['route' => 'workspace', 'label' => 'Overview', 'icon' => 'overview'],
            ['route' => 'workspace.explore', 'label' => 'Explore Skills', 'icon' => 'compass'],
        ],
        'Learning' => [
            ['route' => 'workspace.learning', 'label' => 'My Learning', 'icon' => 'book'],
        ],
        'Teaching' => [
            ['route' => 'workspace.teaching', 'label' => 'My Teaching', 'icon' => 'teaching'],
            ['route' => 'workspace.skills', 'label' => 'My Skills', 'icon' => 'skills'],
            ['route' => 'workspace.availability', 'label' => 'Availability', 'icon' => 'clock'],
        ],
        'Management' => [
            ['route' => 'workspace.schedule', 'label' => 'My Schedule', 'icon' => 'calendar'],
            ['route' => 'workspace.wallet', 'label' => 'Time Wallet', 'icon' => 'wallet'],
        ],
        'Account' => [
            ['route' => 'workspace.profile', 'label' => 'My Profile', 'icon' => 'user'],
            ['route' => 'workspace.settings', 'label' => 'Settings', 'icon' => 'settings'],
        ],
    ],
];
