<?php

// Only explicitly named proxy peers may assert the original scheme.
return [
    'proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))),
        static fn ($ip) => filter_var($ip, FILTER_VALIDATE_IP) !== false)),
];
