<?php

declare(strict_types=1);

namespace Nuewire\Media\Tests;

use Nuewire\Media\Models\Album;
use Nuewire\Media\Models\AlbumFile;

final class ArchiveWorkflowTest extends TestCase
{
    public function test_archiving_album_keeps_file_records(): void
    {
        $album = Album::query()->create(['nama' => 'Kegiatan', 'slug' => '', 'is_aktif' => true]);
        AlbumFile::query()->create([
            'album_id' => $album->getKey(), 'caption' => 'Foto', 'file_path' => 'media/1/a.jpg',
            'file_disk' => 'local', 'file_extension' => 'jpg', 'file_size' => 10, 'user_id' => null,
        ]);

        $album->delete();

        self::assertTrue(Album::withTrashed()->findOrFail($album->getKey())->trashed());
        self::assertSame(1, AlbumFile::query()->where('album_id', $album->getKey())->count());
    }
}
