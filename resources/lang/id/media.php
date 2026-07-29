<?php

return [
    'title' => 'Media',
    'subtitle' => 'Kelola album, unggahan media, Archive, dan revision history.',
    'install' => 'Tabel Album belum tersedia. Jalankan php artisan nuewire:media:install --migrate.',
    'actions' => [
        'create' => 'Buat Album', 'save' => 'Simpan', 'cancel' => 'Batal', 'edit' => 'Ubah',
        'archive' => 'Arsipkan', 'restore' => 'Pulihkan', 'permanent_delete' => 'Hapus Permanen',
        'files' => 'Kelola File', 'upload' => 'Unggah File', 'download' => 'Unduh',
        'history' => 'Riwayat', 'edit_caption' => 'Ubah Caption', 'delete_file' => 'Hapus File', 'close' => 'Tutup',
    ],
    'fields' => [
        'name' => 'Nama', 'slug' => 'Slug', 'activity_date' => 'Tanggal Kegiatan', 'description' => 'Keterangan',
        'active' => 'Aktif', 'status' => 'Status', 'files' => 'File', 'size' => 'Ukuran', 'caption' => 'Caption',
        'extension' => 'Ekstensi', 'disk' => 'Disk', 'search' => 'Cari album…', 'upload_files' => 'Pilih beberapa file',
    ],
    'filters' => ['active' => 'Aktif', 'inactive' => 'Tidak Aktif', 'archive' => 'Archive', 'all' => 'Semua'],
    'status' => ['active' => 'Aktif', 'inactive' => 'Tidak Aktif', 'archive' => 'Archive'],
    'empty' => 'Belum ada data.',
    'archive_help' => 'Archive hanya menyembunyikan album. File tetap disimpan sampai album dihapus permanen.',
    'upload_help' => 'File disimpan pada disk aktif dari Nuewire Filesystem. Setiap file tetap mengingat disk asalnya.',
    'history' => ['title' => 'Riwayat :name', 'field' => 'Field', 'from' => 'Dari', 'to' => 'Menjadi', 'actor' => 'Pelaku', 'time' => 'Waktu', 'empty' => 'Belum ada revision.'],
    'force_delete' => [
        'title' => 'Hapus Album Permanen',
        'warning' => 'Seluruh file fisik dalam album akan dihapus dan tidak dapat dipulihkan.',
        'instruction' => 'Ketik nama album “:name” untuk melanjutkan.',
        'confirmation' => 'Konfirmasi nama album',
    ],
    'messages' => [
        'album_created' => 'Album berhasil dibuat.', 'album_updated' => 'Album berhasil diperbarui.',
        'album_archived' => 'Album dipindahkan ke Archive.', 'album_restored' => 'Album berhasil dipulihkan.',
        'album_force_deleted' => 'Album dan seluruh file berhasil dihapus permanen.',
        'files_uploaded' => ':count file berhasil diunggah.', 'caption_updated' => 'Caption berhasil diperbarui.',
        'file_deleted' => 'File berhasil dihapus permanen.',
        'restore_missing_files' => 'Album tidak dapat dipulihkan karena :count file tidak ditemukan pada storage.',
    ],
    'validation' => ['confirm_name' => 'Nama konfirmasi tidak cocok dengan nama album.'],
    'public' => ['back' => 'Kembali', 'empty' => 'Belum ada media dalam album ini.', 'download' => 'Buka media'],
];
