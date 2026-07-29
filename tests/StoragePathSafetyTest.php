<?php

declare(strict_types=1);

namespace Nuewire\Media\Tests;

use Nuewire\Media\Models\AlbumFile;
use Nuewire\Media\Support\MediaFileManager;
use RuntimeException;

final class StoragePathSafetyTest extends TestCase
{
    public function test_paths_outside_media_directory_are_rejected(): void
    {
        $file = new AlbumFile(['file_disk' => 'local', 'file_path' => '../secret.txt']);
        $this->expectException(RuntimeException::class);
        app(MediaFileManager::class)->delete($file);
    }
}
