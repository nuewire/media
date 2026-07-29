# Nuewire Media

Album and media-file management for the Nuewire Laravel suite.

## Install

```bash
composer require nuewire/media
php artisan nuewire:media:install --migrate
php artisan optimize:clear
```

The admin page is registered at **Content → Media → Albums**:

```text
/admin/content/media/albums
```

Public albums are available by default at:

```text
/media/{album-slug}
```

See `docs/PANDUAN.md` for storage, permissions, audit events, Archive behavior, and production guidance.
