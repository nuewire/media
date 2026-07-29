<?php

declare(strict_types=1);

namespace Nuewire\Media\Support;

use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Nuewire\Media\Models\Album;
use Nuewire\Media\Models\AlbumFile;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class MediaFileManager
{
    public function __construct(
        private readonly FilesystemManager $filesystems,
        private readonly ActiveDiskResolver $disks,
    ) {}

    /** @return array{file_path:string,file_disk:string,file_extension:string,file_size:int} */
    public function store(Album $album, UploadedFile $file): array
    {
        $disk = $this->disks->resolve();
        $extension = strtolower((string) ($file->extension() ?: $file->getClientOriginalExtension()));
        $extension = preg_replace('/[^a-z0-9]+/', '', $extension) ?: 'bin';
        $allowed = array_values(array_filter((array) config('nuewire.media.storage.allowed_extensions', []), 'is_string'));
        if ($allowed !== [] && ! in_array($extension, $allowed, true)) {
            throw new RuntimeException('Ekstensi file media tidak diizinkan.');
        }
        $maximumBytes = max(1, (int) config('nuewire.media.storage.max_file_size_kb', 102400)) * 1024;
        if ((int) $file->getSize() > $maximumBytes) {
            throw new RuntimeException('Ukuran file media melebihi batas konfigurasi.');
        }
        $directory = $this->managedDirectory();
        $path = $directory.'/'.$album->getKey().'/'.now()->format('Y/m');
        $filename = Str::uuid()->toString().'.'.$extension;

        $stored = $this->filesystems->disk($disk)->putFileAs($path, $file, $filename);
        if ($stored === false || $stored === '') {
            throw new RuntimeException('File media gagal disimpan pada filesystem aktif.');
        }

        return [
            'file_path' => $this->managedPath((string) $stored),
            'file_disk' => $disk,
            'file_extension' => $extension,
            'file_size' => max(0, (int) $file->getSize()),
        ];
    }

    public function exists(AlbumFile $file): bool
    {
        if ((string) $file->file_disk === '' || (string) $file->file_path === '') {
            return false;
        }

        try {
            return $this->filesystems->disk((string) $file->file_disk)->exists($this->managedPath((string) $file->file_path));
        } catch (RuntimeException) {
            return false;
        }
    }

    public function delete(AlbumFile $file): void
    {
        if ((string) $file->file_disk === '' || (string) $file->file_path === '') {
            return;
        }

        $path = $this->managedPath((string) $file->file_path);
        $disk = $this->filesystems->disk((string) $file->file_disk);
        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException('File media gagal dihapus dari filesystem.');
        }
    }

    /** @param array{file_path?:mixed,file_disk?:mixed} $stored */
    public function deleteStored(array $stored): void
    {
        $disk = trim((string) ($stored['file_disk'] ?? ''));
        $path = trim((string) ($stored['file_path'] ?? ''));
        if ($disk !== '' && $path !== '') {
            $this->filesystems->disk($disk)->delete($this->managedPath($path));
        }
    }

    public function download(AlbumFile $file): StreamedResponse
    {
        $path = $this->managedPath((string) $file->file_path);
        $disk = $this->filesystems->disk((string) $file->file_disk);
        if (! $disk->exists($path)) {
            throw new RuntimeException('File media tidak ditemukan pada storage.');
        }

        $extension = trim((string) $file->file_extension);
        $base = Str::slug((string) ($file->caption ?: $file->album?->nama ?: 'media'), '-');
        $filename = ($base !== '' ? $base : 'media').($extension !== '' ? '.'.$extension : '');

        return $disk->download($path, $filename);
    }

    public function inline(AlbumFile $file): StreamedResponse
    {
        $path = $this->managedPath((string) $file->file_path);
        $disk = $this->filesystems->disk((string) $file->file_disk);
        if (! $disk->exists($path)) {
            throw new RuntimeException('File media tidak ditemukan pada storage.');
        }

        return $disk->response($path, basename($path), ['Content-Disposition' => 'inline']);
    }

    private function managedDirectory(): string
    {
        $directory = trim(str_replace('\\', '/', (string) config('nuewire.media.storage.directory', 'media')), '/');
        if ($directory === '' || $this->hasUnsafeSegment($directory)) {
            throw new RuntimeException('Direktori storage Nuewire Media harus berupa path relatif yang aman dan tidak boleh kosong.');
        }

        return $directory;
    }

    private function managedPath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path), '/');
        if ($path === '' || $this->hasUnsafeSegment($path)) {
            throw new RuntimeException('Path file media tidak valid.');
        }

        $directory = $this->managedDirectory();
        if ($path !== $directory && ! str_starts_with($path, $directory.'/')) {
            throw new RuntimeException('Path file berada di luar direktori Nuewire Media.');
        }

        return $path;
    }

    private function hasUnsafeSegment(string $path): bool
    {
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return true;
            }
        }

        return false;
    }
}
