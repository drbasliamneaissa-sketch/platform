<?php

return [
    'base_domain' => env('TENANCY_BASE_DOMAIN', 'draissabaslimane.com'),
    'default_slug' => env('DEFAULT_DOCTOR_SLUG', 'baslimane'),
    'reserved_subdomains' => ['www', 'app', 'api', 'admin', 'admin-platform', 'mail', 'ftp', 'cpanel'],
];
