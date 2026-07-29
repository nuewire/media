# Nuewire Media 1.0.0 / Installer 2.5.0

Tanggal rilis: 29 Juli 2026

## Package baru

- `nuewire/media` 1.0.0
- `nuewire/installer` 2.5.0

## Fitur

- Album dan multi-file media.
- Slug unik dan tanggal kegiatan opsional.
- Upload melalui active disk `nuewire/filesystem`.
- Revisionable untuk album.
- Audit Trails melalui `nuewire/logs`.
- Archive, restore, dan permanent delete untuk album.
- Pengelolaan caption, download admin, dan permanent delete file individual.
- Galeri publik opsional.
- Permission granular dan dashboard widgets.

## Keamanan

- Path file dibatasi ke direktori package.
- File tetap menggunakan disk asal setelah active disk berubah.
- SVG tidak diizinkan secara default.
- Album Archive tidak dapat dimodifikasi atau dipublikasikan.
- Permanent delete album memerlukan konfirmasi nama persis.

## Installer

Fitur `media` menarik dependency:

```text
Platform
Filesystem
Platform Logs
```

Finalisasi otomatis menjalankan:

```bash
php artisan nuewire:media:install
```
