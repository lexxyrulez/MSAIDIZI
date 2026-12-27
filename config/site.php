<?php

use App\Models\Helper;
use App\Models\Report;
use App\Models\User;

return [
    'name' => 'Msaidizi',
    'color' => '#0f766e',
    'tagline' => 'House helpers checked by their local government',
    'description' => 'Find a house helper in Tanzania. Every helper uploads an introduction letter from her street or village government, and the admin checks it before households can call her.',
    'organisation' => null,
    'perks' => ['Helpers checked with a local government letter', 'Call or WhatsApp the helper directly', 'Free to use'],
    'nav' => [
        'helper' => [
            ['dashboard', 'dashboard', '🏠', 'My profile'],
            ['profile.edit', 'profile.*', '✏️', 'Edit profile'],
            ['account.edit', 'account.*', '👤', 'My account'],
        ],
        'employer' => [
            ['home', ['home', 'helpers.show'], '🔎', 'Find a helper'],
            ['dashboard', 'dashboard', '📞', 'Helpers I contacted'],
            ['account.edit', 'account.*', '👤', 'My account'],
        ],
    ],
    'words' => [
        User::ROLES, Helper::SKILLS, Helper::STAY, Helper::EDUCATION,
        Helper::STATUSES, Report::REASONS,
    ],
];
