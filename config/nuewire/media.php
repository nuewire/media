<?php

declare(strict_types=1);

return [
    'locale' => env('NUEWIRE_MEDIA_LOCALE', 'id'),
    'supported_locales' => ['id', 'en'],
    'remember_locale' => (bool) env('NUEWIRE_MEDIA_REMEMBER_LOCALE', true),
    'locale_session_key' => 'nuewire.media.locale',
    'per_page' => (int) env('NUEWIRE_MEDIA_PER_PAGE', 12),

    'tables' => [
        'albums' => 'nue_album',
        'files' => 'nue_album_file',
    ],

    'authorization' => [
        'require_authenticated_user' => (bool) env('NUEWIRE_MEDIA_REQUIRE_AUTH', true),
        'gate' => env('NUEWIRE_MEDIA_GATE'),
        'guard' => env('NUEWIRE_MEDIA_GUARD'),
    ],

    'storage' => [
        // Null means the active disk configured by nuewire/filesystem.
        'disk' => env('NUEWIRE_MEDIA_DISK'),
        'directory' => trim((string) env('NUEWIRE_MEDIA_DIRECTORY', 'media'), '/'),
        'max_file_size_kb' => (int) env('NUEWIRE_MEDIA_MAX_FILE_SIZE_KB', 102400),
        'max_files_per_upload' => (int) env('NUEWIRE_MEDIA_MAX_FILES_PER_UPLOAD', 20),
        'allowed_extensions' => [
            'jpg', 'jpeg', 'png', 'webp', 'gif',
            'mp4', 'webm', 'mov', 'm4v',
            'mp3', 'wav', 'ogg', 'm4a',
            'pdf',
        ],
        'image_extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
        'video_extensions' => ['mp4', 'webm', 'mov', 'm4v'],
        'audio_extensions' => ['mp3', 'wav', 'ogg', 'm4a'],
    ],

    'public_route' => [
        'enabled' => (bool) env('NUEWIRE_MEDIA_PUBLIC_ROUTE', true),
        'prefix' => trim((string) env('NUEWIRE_MEDIA_PUBLIC_PREFIX', 'media'), '/'),
        'middleware' => ['web', 'throttle:120,1'],
    ],

    'revision' => [
        'history_limit' => (int) env('NUEWIRE_MEDIA_REVISION_LIMIT', 100),
    ],

    'permanent_delete' => [
        'require_exact_name' => (bool) env('NUEWIRE_MEDIA_FORCE_DELETE_CONFIRM_NAME', true),
    ],
];
