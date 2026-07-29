<?php

declare(strict_types=1);

namespace Nuewire\Media\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Venturecraft\Revisionable\RevisionableTrait;

final class Album extends Model
{
    use RevisionableTrait;
    use SoftDeletes;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'tanggal_kegiatan' => 'date',
        'is_aktif' => 'boolean',
        'deleted_at' => 'datetime',
    ];

    protected $revisionEnabled = true;
    protected $revisionCleanup = true;
    protected $revisionCreationsEnabled = false;
    protected $revisionForceDeleteEnabled = false;
    protected $historyLimit = 100;
    protected $keepRevisionOf = ['nama', 'slug', 'tanggal_kegiatan', 'keterangan', 'is_aktif', 'deleted_at'];
    protected $revisionFormattedFieldNames = [
        'nama' => 'Nama',
        'slug' => 'Slug',
        'tanggal_kegiatan' => 'Tanggal kegiatan',
        'keterangan' => 'Keterangan',
        'is_aktif' => 'Status aktif',
        'deleted_at' => 'Archive',
    ];
    protected $revisionFormattedFields = [
        'is_aktif' => 'boolean:Tidak aktif|Aktif',
        'deleted_at' => 'isEmpty:Tidak diarsipkan|Diarsipkan',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setTable((string) config('nuewire.media.tables.albums', 'nue_album'));
        $this->historyLimit = max(1, (int) config('nuewire.media.revision.history_limit', 100));
    }

    protected static function booted(): void
    {
        static::saving(static function (self $album): void {
            $base = Str::slug((string) ($album->slug ?: $album->nama));
            $base = $base !== '' ? $base : 'album';
            $slug = $base;
            $suffix = 2;

            while (self::withTrashed()
                ->where('slug', $slug)
                ->when($album->exists, static fn (Builder $query): Builder => $query->where($album->getKeyName(), '!=', $album->getKey()))
                ->exists()) {
                $slug = $base.'-'.$suffix++;
            }

            $album->slug = $slug;
        });
    }

    public function files(): HasMany
    {
        return $this->hasMany(AlbumFile::class, 'album_id');
    }

    public function identifiableName(): string
    {
        return (string) $this->nama;
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    public function scopePublik(Builder $query): Builder
    {
        return $query->aktif()->whereNull('deleted_at');
    }
}
