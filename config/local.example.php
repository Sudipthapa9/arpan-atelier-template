<?php

return [
    'APP_ENV' => 'production',
    'SITE_URL' => 'https://your-domain.com',
    'APP_TRUSTED_HOSTS' => 'your-domain.com,www.your-domain.com',
    'DB_HOST' => 'localhost',
    'DB_NAME' => 'cpaneluser_database',
    'DB_USER' => 'cpaneluser_dbuser',
    'DB_PASS' => 'replace-with-database-password',
    'HEALTH_CHECK_TOKEN' => 'replace-with-private-health-token',
    'MFA_SECRET_KEY' => 'replace-with-at-least-32-private-characters',
    'WHATSAPP_NUMBER' => '9779800000000',
    'APP_LOG_DIR' => '/home/cpaneluser/arpan-atelier-var/logs',
    'APP_SESSION_DIR' => '/home/cpaneluser/arpan-atelier-var/sessions',
    'ORDER_RESERVATION_TTL_SECONDS' => '86400',
    'TRUST_PROXY_HEADERS' => '0',
];
