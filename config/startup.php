<?php

/*
 * Structure of the startup direction (requirements §7): four layers, 12 projects, in this order.
 * Names are product names and are not translated; one-line descriptions live in the startup lang files under
 * projects.items.{key}.
 *
 * status: null until the owner decides to publish one of idea, in_development, pilot, live
 * (App\Enums\StartupProjectStatus). While null, no pill is shown.
 * claude: true shows the "Claude AI" badge. Only RSG Insight is confirmed by requirements §7.
 */
return [
    'layers' => [
        'core' => [
            'hub' => ['name' => 'RSG Hub', 'status' => null, 'claude' => false],
            'connect' => ['name' => 'RSG Connect', 'status' => null, 'claude' => false],
        ],
        'devices' => [
            'pos' => ['name' => 'RSG POS', 'status' => null, 'claude' => false],
            'scale' => ['name' => 'RSG Scale', 'status' => null, 'claude' => false],
            'shelf' => ['name' => 'RSG Shelf', 'status' => null, 'claude' => false],
            'selfcheck' => ['name' => 'RSG SelfCheck', 'status' => null, 'claude' => false],
            'kiosk' => ['name' => 'RSG Kiosk', 'status' => null, 'claude' => false],
        ],
        'mobile_online' => [
            'mobile' => ['name' => 'RSG Mobile', 'status' => null, 'claude' => false],
            'shop' => ['name' => 'RSG Shop', 'status' => null, 'claude' => false],
        ],
        'intelligence' => [
            'insight' => ['name' => 'RSG Insight', 'status' => null, 'claude' => true],
            'docs_ai' => ['name' => 'RSG Docs AI', 'status' => null, 'claude' => false],
            'guard' => ['name' => 'RSG Guard', 'status' => null, 'claude' => false],
        ],
    ],
];
