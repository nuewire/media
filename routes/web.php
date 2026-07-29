<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Nuewire\Media\Http\Controllers\AlbumGalleryController;
use Nuewire\Media\Http\Controllers\MediaFileController;

$prefix = trim((string) config('nuewire.media.public_route.prefix', 'media'), '/');
$middleware = (array) config('nuewire.media.public_route.middleware', ['web', 'throttle:120,1']);

Route::middleware($middleware)->prefix($prefix)->group(static function (): void {
    Route::get('/{album}', AlbumGalleryController::class)->name('nuewire.media.album');
    Route::get('/{album}/files/{file}', MediaFileController::class)->whereNumber('file')->name('nuewire.media.file');
});
