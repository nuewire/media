<?php

declare(strict_types=1);

namespace Nuewire\Media\Http\Controllers;

use Nuewire\Media\Models\Album;
use Nuewire\Media\Models\AlbumFile;
use Nuewire\Media\Support\MediaFileManager;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class MediaFileController
{
    public function __invoke(string $album, int $file, MediaFileManager $files): StreamedResponse
    {
        $albumModel = Album::query()->publik()->where('slug', $album)->firstOrFail();
        $media = AlbumFile::query()->where('album_id', $albumModel->getKey())->findOrFail($file);

        return $files->inline($media);
    }
}
