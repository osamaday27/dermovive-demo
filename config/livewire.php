<?php

// Only the keys that differ from Livewire's defaults (merged with the package config).
return [
    'temporary_file_upload' => [
        'disk' => null,
        // Up to 2 GB for backup archives; normal forms keep their own stricter rules.
        'rules' => ['required', 'file', 'max:2097152'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => ['png', 'gif', 'bmp', 'svg', 'wav', 'mp4', 'mov', 'avi', 'wmv', 'mp3', 'm4a', 'jpg', 'jpeg', 'mpga', 'webp', 'wma'],
        'max_upload_time' => 30,
        'cleanup' => true,
    ],
];
