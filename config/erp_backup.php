<?php

return [
    'enabled' => env('ERP_BACKUP_ENABLED', false),
    'prefix' => env('ERP_BACKUP_S3_PREFIX', 'tajmahalstock-production'),
    'local_database_days' => (int) env('ERP_BACKUP_LOCAL_DATABASE_DAYS', 2),
    'local_full_days' => (int) env('ERP_BACKUP_LOCAL_FULL_DAYS', 7),
    'alert_email' => env('ERP_BACKUP_ALERT_EMAIL'),
];
