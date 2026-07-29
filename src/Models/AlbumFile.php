<?php

declare(strict_types=1);

namespace Nuewire\Media\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AlbumFile extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setTable((string) config('nuewire.media.tables.files', 'nue_album_file'));
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class, 'album_id')->withTrashed();
    }

    public function mediaType(): string
    {
        $extension = strtolower((string) $this->file_extension);
        if (in_array($extension, (array) config('nuewire.media.storage.image_extensions', []), true)) {
            return 'image';
        }
        if (in_array($extension, (array) config('nuewire.media.storage.video_extensions', []), true)) {
            return 'video';
        }
        if (in_array($extension, (array) config('nuewire.media.storage.audio_extensions', []), true)) {
            return 'audio';
        }
        return 'file';
    }
}
