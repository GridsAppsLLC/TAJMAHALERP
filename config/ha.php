<?php

return [
    // Opt in explicitly on the two HA nodes. Legacy installs remain unchanged.
    'enabled' => env('TAJMAHAL_HA_ENABLED', false),
    'role_file' => '/etc/tajmahal-app-ha/role',
    'primary_role' => env('TAJMAHAL_HA_PRIMARY_ROLE'),
    'server_uuid' => env('TAJMAHAL_HA_DB_UUID'),
    'server_port' => env('TAJMAHAL_HA_DB_PORT'),
    'database' => env('TAJMAHAL_HA_DATABASE', 'TAJMAHALERP'),
];
