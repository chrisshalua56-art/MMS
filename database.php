<?php

return [
    'host'           => getenv('MMS_DB_HOST') ?: 'localhost',
    'db_name'        => getenv('MMS_DB_NAME') ?: 'mms_db',
    'username'       => getenv('MMS_DB_USER') ?: 'root',
    'password'       => getenv('MMS_DB_PASS') !== false ? getenv('MMS_DB_PASS') : '',
    'webhook_secret' => getenv('MMS_WEBHOOK_SECRET') ?: 'change-me-in-production-mms-webhook-secret',
    'app_url'        => getenv('MMS_APP_URL') ?: '',
];
