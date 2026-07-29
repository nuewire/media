# Panduan Nuewire Media

## Ringkasan

`nuewire/media` mengelola album dan file media pada area **Content → Media → Album**. Package menggunakan:

- `venturecraft/revisionable` untuk riwayat perubahan album.
- `nuewire/logs` untuk Audit Trails lifecycle album dan file.
- `nuewire/filesystem` sebagai sumber disk aktif untuk upload baru.
- Laravel Soft Deletes sebagai status **Archive** album.

## Instalasi

Melalui installer:

```bash
php artisan nuewire:install --feature=media
php artisan migrate
php artisan optimize:clear
```

Atau langsung:

```bash
composer require nuewire/media
php artisan nuewire:media:install --migrate
php artisan optimize:clear
```

Bila ACL terpasang:

```bash
php artisan nuewire:acl:sync
php artisan permission:cache-reset
```

## Navigasi

```text
Content
└── Media
    └── Album
```

URL admin:

```text
/admin/content/media/albums
```

Alias kompatibilitas:

```text
/admin/content/media-albums
/admin/content/media/album
```

## Skema database

### `nue_album`

```text
id
nama
slug
tanggal_kegiatan nullable
keterangan nullable
is_aktif
deleted_at nullable
```

### `nue_album_file`

```text
id
album_id
caption nullable
file_path
file_disk
file_extension
file_size
user_id nullable
```

Tabel bisnis tidak menggunakan `created_at` atau `updated_at` karena tidak tercantum pada skema yang ditetapkan. Tabel teknis `revisions` dibuat hanya bila belum tersedia dan tidak dihapus saat rollback package karena dapat dipakai model lain.

## Filesystem

Disk upload baru dipilih dengan urutan:

```text
NUEWIRE_MEDIA_DISK
→ nuewire.filesystem.active_disk
→ filesystems.default
```

Setiap record file menyimpan `file_disk` dan `file_path`. Perubahan disk aktif tidak memutus file yang sudah ada.

Path default:

```text
media/{album_id}/YYYY/MM/{uuid}.{extension}
```

Konfigurasi:

```env
NUEWIRE_MEDIA_DISK=
NUEWIRE_MEDIA_DIRECTORY=media
NUEWIRE_MEDIA_MAX_FILE_SIZE_KB=102400
NUEWIRE_MEDIA_MAX_FILES_PER_UPLOAD=20
```

Default file yang diterima mencakup gambar, video, audio, dan PDF. SVG sengaja tidak diizinkan secara default karena file SVG yang disajikan inline dapat membawa script aktif. Daftar ekstensi dapat diubah pada `config/nuewire/media.php`, tetapi perubahan harus disertai validasi MIME dan kebijakan keamanan aplikasi.

## Lifecycle album

```text
Aktif / Tidak Aktif
→ Archive
   ├── Restore
   └── Permanent Delete
```

### Archive

- Mengisi `deleted_at` pada album.
- Album tidak lagi tersedia pada galeri publik.
- Semua record dan file fisik tetap disimpan.
- Upload, perubahan caption, dan penghapusan file dinonaktifkan selama album berada di Archive.

### Restore

Restore hanya berhasil bila seluruh file yang tercatat masih tersedia pada disk asal. Ini mencegah album dipulihkan dalam keadaan media rusak atau hilang.

### Permanent delete

Permanent delete hanya tersedia dari Archive dan memerlukan nama album persis secara default.

Urutan operasi:

1. Memuat seluruh file album.
2. Menghapus file fisik dari masing-masing disk asal.
3. Menghapus record `nue_album_file`.
4. Menjalankan `forceDelete()` pada album.
5. Mencatat metadata penghapusan pada Audit Trails.

Storage dan database tidak mendukung transaksi atomik lintas sistem. Bila kegagalan database terjadi setelah sebagian file fisik terhapus, album tetap berada di Archive dan operasi dapat dijalankan ulang setelah masalah database diselesaikan.

## File individual

Tabel `nue_album_file` tidak memiliki `deleted_at`, sehingga file individual tidak memiliki Archive. Penghapusan file adalah operasi permanen dan hanya diizinkan ketika album tidak berada di Archive.

Caption dapat diubah tanpa mengganti file. Download admin diperbolehkan untuk album aktif maupun Archive selama pengguna memiliki permission.

## Revisionable

Revision history hanya diterapkan pada album, sesuai kebutuhan:

```text
nama
slug
tanggal_kegiatan
keterangan
is_aktif
deleted_at
```

Creation dan force-delete revision bawaan tidak diaktifkan; lifecycle tersebut dicatat melalui `nuewire/logs`. Riwayat file dan caption dicatat sebagai Audit Trails, bukan Revisionable.

## Audit Trails

Event album:

```text
media.album.created
media.album.updated
media.album.archived
media.album.restored
media.album.force-deleted
```

Event file:

```text
media.files.uploaded
media.file.caption-updated
media.file.downloaded
media.file.deleted
```

Audit hanya menyimpan metadata seperti disk, ekstensi, ukuran, caption, dan jumlah file. Isi file tidak pernah dimasukkan ke log.

## Permission

```text
media.albums.view
media.albums.create
media.albums.update
media.albums.archive
media.albums.restore
media.albums.force-delete

media.files.view
media.files.create
media.files.update
media.files.download
media.files.delete
```

`media.albums.force-delete` dan `media.files.delete` sebaiknya hanya diberikan kepada role administrator terbatas.

## Galeri publik

Default route:

```text
/media/{album-slug}
/media/{album-slug}/files/{file-id}
```

Galeri hanya menampilkan album yang:

- tidak berada di Archive;
- `is_aktif = true`.

Konfigurasi:

```env
NUEWIRE_MEDIA_PUBLIC_ROUTE=true
NUEWIRE_MEDIA_PUBLIC_PREFIX=media
```

Untuk aplikasi yang tidak memerlukan galeri publik, nonaktifkan route dan gunakan file hanya melalui halaman admin.

## Dashboard widget

```text
media.albums-total   3/12, default
media.files-total    3/12, opsional
media.storage-size   3/12, opsional
```

Widget ukuran memakai metadata `file_size` dari database dan tidak memindai remote storage saat dashboard dibuka.

## Batas versi 1.0

Belum disertakan:

- thumbnail atau image conversion;
- drag-and-drop urutan file;
- cover album;
- focal point/crop;
- metadata EXIF;
- background transcoding video;
- bulk caption editor;
- CDN URL transformation.

Fitur thumbnail sebaiknya menjadi prioritas berikutnya bila galeri memuat foto beresolusi tinggi. Implementasinya memerlukan kolom/record turunan atau storage convention yang belum tercakup pada skema saat ini.
