<?php

// Only the options that differ from Laravel's defaults (merged with the framework config).
return [
    'name' => env('APP_NAME', 'Dermovive Pharma'),
    'timezone' => env('APP_TIMEZONE', 'Africa/Dakar'),
    'locale' => env('APP_LOCALE', 'fr'),
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
    'faker_locale' => env('APP_FAKER_LOCALE', 'fr_FR'),
];
