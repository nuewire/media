<?php

declare(strict_types=1);

namespace Nuewire\Media\Http\Controllers;

use Illuminate\Contracts\View\View;
use Nuewire\Media\Models\Album;

final class AlbumGalleryController
{
    public function __invoke(string $album): View
    {
        $model = Album::query()->publik()->where('slug', $album)->with('files')->firstOrFail();

        return view('nuewire-media::public.album', ['album' => $model]);
    }
}
