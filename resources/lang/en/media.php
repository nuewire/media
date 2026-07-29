<?php

return [
    'title' => 'Media',
    'subtitle' => 'Manage albums, media uploads, Archive, and revision history.',
    'install' => 'The Album tables are not available. Run php artisan nuewire:media:install --migrate.',
    'actions' => [
        'create' => 'Create Album', 'save' => 'Save', 'cancel' => 'Cancel', 'edit' => 'Edit',
        'archive' => 'Archive', 'restore' => 'Restore', 'permanent_delete' => 'Delete Permanently',
        'files' => 'Manage Files', 'upload' => 'Upload Files', 'download' => 'Download',
        'history' => 'History', 'edit_caption' => 'Edit Caption', 'delete_file' => 'Delete File', 'close' => 'Close',
    ],
    'fields' => [
        'name' => 'Name', 'slug' => 'Slug', 'activity_date' => 'Activity Date', 'description' => 'Description',
        'active' => 'Active', 'status' => 'Status', 'files' => 'Files', 'size' => 'Size', 'caption' => 'Caption',
        'extension' => 'Extension', 'disk' => 'Disk', 'search' => 'Search albums…', 'upload_files' => 'Choose multiple files',
    ],
    'filters' => ['active' => 'Active', 'inactive' => 'Inactive', 'archive' => 'Archive', 'all' => 'All'],
    'status' => ['active' => 'Active', 'inactive' => 'Inactive', 'archive' => 'Archive'],
    'empty' => 'No data yet.',
    'archive_help' => 'Archive only hides an album. Files remain stored until the album is permanently deleted.',
    'upload_help' => 'Files are stored on the active Nuewire Filesystem disk. Each file retains its original disk.',
    'history' => ['title' => ':name History', 'field' => 'Field', 'from' => 'From', 'to' => 'To', 'actor' => 'Actor', 'time' => 'Time', 'empty' => 'No revisions yet.'],
    'force_delete' => [
        'title' => 'Permanently Delete Album',
        'warning' => 'All physical files in the album will be deleted and cannot be restored.',
        'instruction' => 'Type the album name “:name” to continue.',
        'confirmation' => 'Album-name confirmation',
    ],
    'messages' => [
        'album_created' => 'Album created.', 'album_updated' => 'Album updated.',
        'album_archived' => 'Album moved to Archive.', 'album_restored' => 'Album restored.',
        'album_force_deleted' => 'Album and all files permanently deleted.',
        'files_uploaded' => ':count files uploaded.', 'caption_updated' => 'Caption updated.',
        'file_deleted' => 'File permanently deleted.',
        'restore_missing_files' => 'The album cannot be restored because :count files are missing from storage.',
    ],
    'validation' => ['confirm_name' => 'The confirmation does not match the album name.'],
    'public' => ['back' => 'Back', 'empty' => 'No media in this album yet.', 'download' => 'Open media'],
];
