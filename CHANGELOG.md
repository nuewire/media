# Changelog

## Unreleased

- Keep the Album manager page available when the album tables have not been migrated.
- Show `php artisan nuewire:media:install --migrate` instead of exposing a database exception.

## 1.0.0 - 2026-07-29

- Added album and media-file management.
- Added Revisionable history for albums.
- Added Nuewire Filesystem disk resolution and per-file disk metadata.
- Added Nuewire Logs audit events.
- Added Archive, restore, and permanent-delete workflow for albums.
- Added optional public album gallery.
