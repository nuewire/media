<?php

declare(strict_types=1);

namespace Nuewire\Media\Livewire;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Nuewire\Media\Concerns\InteractsWithMediaManager;
use Nuewire\Media\Models\Album;
use Nuewire\Media\Models\AlbumFile;
use Nuewire\Media\Support\MediaActivityLogger;
use Nuewire\Media\Support\MediaFileManager;
use Nuewire\Media\Support\RevisionPresenter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class AlbumManager extends Component
{
    use InteractsWithMediaManager;
    use WithFileUploads;
    use WithPagination;

    public string $locale = 'id';
    public string $search = '';
    public string $filter = 'active';
    public bool $editorOpen = false;
    public ?int $editingId = null;
    public string $nama = '';
    public string $slug = '';
    public ?string $tanggalKegiatan = null;
    public string $keterangan = '';
    public bool $isAktif = true;
    public ?string $message = null;
    public ?string $errorMessage = null;

    public bool $filesOpen = false;
    public ?int $selectedAlbumId = null;
    public string $selectedAlbumName = '';
    /** @var array<int,TemporaryUploadedFile> */
    public array $uploads = [];
    public ?int $captionEditingId = null;
    public string $caption = '';

    public bool $historyOpen = false;
    public string $historyTitle = '';
    /** @var list<array<string,string>> */
    public array $historyRows = [];

    public bool $forceDeleteOpen = false;
    public ?int $forceDeleteId = null;
    public string $forceDeleteName = '';
    public string $forceDeleteConfirmation = '';

    public function mount(?string $locale = null): void
    {
        $this->ensureAuthorized('media.albums.view');
        $this->locale = $this->resolveLocale($locale);
        $this->rememberLocale($this->locale);
    }

    public function updatedLocale(string $locale): void
    {
        $this->locale = $this->resolveLocale($locale);
        $this->rememberLocale($this->locale);
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedFilter(): void { $this->resetPage(); }

    public function create(): void
    {
        $this->ensureAuthorized('media.albums.create');
        $this->resetEditor();
        $this->editorOpen = true;
    }

    public function edit(int $id): void
    {
        $this->ensureAuthorized('media.albums.update');
        $album = Album::query()->findOrFail($id);
        $this->editingId = (int) $album->getKey();
        $this->nama = (string) $album->nama;
        $this->slug = (string) $album->slug;
        $this->tanggalKegiatan = $album->tanggal_kegiatan?->format('Y-m-d');
        $this->keterangan = (string) ($album->keterangan ?? '');
        $this->isAktif = (bool) $album->is_aktif;
        $this->editorOpen = true;
        $this->resetValidation();
    }

    public function save(MediaActivityLogger $activity): void
    {
        $this->ensureAuthorized($this->editingId === null ? 'media.albums.create' : 'media.albums.update');
        $table = (string) config('nuewire.media.tables.albums', 'nue_album');
        $this->validate([
            'nama' => ['required', 'string', 'max:220'],
            'slug' => ['nullable', 'string', 'max:220', Rule::unique($table, 'slug')->ignore($this->editingId)],
            'tanggalKegiatan' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:30000'],
            'isAktif' => ['boolean'],
        ]);

        $album = $this->editingId === null ? new Album() : Album::query()->findOrFail($this->editingId);
        $created = ! $album->exists;
        $album->fill([
            'nama' => trim($this->nama),
            'slug' => trim($this->slug),
            'tanggal_kegiatan' => $this->tanggalKegiatan ?: null,
            'keterangan' => trim($this->keterangan) ?: null,
            'is_aktif' => $this->isAktif,
        ])->save();

        $activity->record(
            $created ? 'media.album.created' : 'media.album.updated',
            $created ? 'created' : 'updated',
            $album,
            ['nama' => $album->nama, 'slug' => $album->slug, 'tanggal_kegiatan' => $album->tanggal_kegiatan?->format('Y-m-d'), 'is_aktif' => $album->is_aktif],
        );

        $this->message = $this->t($created ? 'messages.album_created' : 'messages.album_updated');
        $this->errorMessage = null;
        $this->resetEditor();
    }

    public function openFiles(int $id): void
    {
        $this->ensureAuthorized('media.files.view');
        $album = Album::withTrashed()->findOrFail($id);
        $this->selectedAlbumId = (int) $album->getKey();
        $this->selectedAlbumName = (string) $album->nama;
        $this->filesOpen = true;
        $this->uploads = [];
        $this->captionEditingId = null;
        $this->caption = '';
        $this->resetValidation();
    }

    public function upload(MediaFileManager $files, MediaActivityLogger $activity): void
    {
        $this->ensureAuthorized('media.files.create');
        $album = Album::query()->findOrFail($this->selectedAlbumId);
        $allowed = array_values(array_filter((array) config('nuewire.media.storage.allowed_extensions', []), 'is_string'));
        $maxFiles = max(1, (int) config('nuewire.media.storage.max_files_per_upload', 20));
        $uploadRules = [
            'required',
            'file',
            'max:'.max(1, (int) config('nuewire.media.storage.max_file_size_kb', 102400)),
        ];
        if ($allowed !== []) {
            $uploadRules[] = 'mimes:'.implode(',', $allowed);
        }
        $this->validate([
            'uploads' => ['required', 'array', 'min:1', 'max:'.$maxFiles],
            'uploads.*' => $uploadRules,
        ]);

        $stored = [];
        try {
            foreach ($this->uploads as $upload) {
                if (! $upload instanceof TemporaryUploadedFile) { continue; }
                $metadata = $files->store($album, $upload);
                $stored[] = [$metadata, pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME)];
            }

            DB::transaction(function () use ($album, $stored): void {
                foreach ($stored as [$metadata, $caption]) {
                    AlbumFile::query()->create(array_merge($metadata, [
                        'album_id' => $album->getKey(),
                        'caption' => trim((string) $caption) ?: null,
                        'user_id' => Auth::user() ? (string) Auth::user()->getAuthIdentifier() : null,
                    ]));
                }
            });
        } catch (Throwable $exception) {
            foreach ($stored as [$metadata]) {
                try { $files->deleteStored($metadata); } catch (Throwable $cleanup) { report($cleanup); }
            }
            throw $exception;
        }

        $activity->record('media.files.uploaded', 'uploaded', $album, [
            'album' => $album->nama,
            'count' => count($stored),
            'extensions' => array_values(array_unique(array_map(static fn (array $item): string => (string) $item[0]['file_extension'], $stored))),
        ]);
        $this->uploads = [];
        $this->message = $this->t('messages.files_uploaded', ['count' => count($stored)]);
        $this->errorMessage = null;
    }

    public function editCaption(int $id): void
    {
        $this->ensureAuthorized('media.files.update');
        $file = AlbumFile::query()->where('album_id', $this->selectedAlbumId)
            ->whereHas('album', static fn (Builder $query): Builder => $query->whereNull('deleted_at'))
            ->findOrFail($id);
        $this->captionEditingId = (int) $file->getKey();
        $this->caption = (string) ($file->caption ?? '');
    }

    public function saveCaption(MediaActivityLogger $activity): void
    {
        $this->ensureAuthorized('media.files.update');
        $this->validate(['caption' => ['nullable', 'string', 'max:500']]);
        $file = AlbumFile::query()->where('album_id', $this->selectedAlbumId)
            ->whereHas('album', static fn (Builder $query): Builder => $query->whereNull('deleted_at'))
            ->findOrFail($this->captionEditingId);
        $file->caption = trim($this->caption) ?: null;
        $file->save();
        $activity->record('media.file.caption-updated', 'updated', $file, ['album_id' => $file->album_id, 'caption' => $file->caption]);
        $this->captionEditingId = null;
        $this->caption = '';
        $this->message = $this->t('messages.caption_updated');
    }

    public function deleteFile(int $id, MediaFileManager $files, MediaActivityLogger $activity): void
    {
        $this->ensureAuthorized('media.files.delete');
        $file = AlbumFile::query()->with('album')->where('album_id', $this->selectedAlbumId)
            ->whereHas('album', static fn (Builder $query): Builder => $query->whereNull('deleted_at'))
            ->findOrFail($id);
        $properties = ['album_id' => $file->album_id, 'caption' => $file->caption, 'file_disk' => $file->file_disk, 'file_extension' => $file->file_extension, 'file_size' => $file->file_size];
        $files->delete($file);
        $file->delete();
        $activity->record('media.file.deleted', 'deleted', $file, $properties);
        $this->message = $this->t('messages.file_deleted');
        $this->errorMessage = null;
    }

    public function downloadFile(int $id, MediaFileManager $files, MediaActivityLogger $activity): StreamedResponse
    {
        $this->ensureAuthorized('media.files.download');
        $file = AlbumFile::query()->with('album')->findOrFail($id);
        $activity->record('media.file.downloaded', 'downloaded', $file, ['album_id' => $file->album_id, 'file_extension' => $file->file_extension, 'file_size' => $file->file_size]);
        return $files->download($file);
    }

    public function archive(int $id, MediaActivityLogger $activity): void
    {
        $this->ensureAuthorized('media.albums.archive');
        $album = Album::query()->withCount('files')->findOrFail($id);
        $album->delete();
        $activity->record('media.album.archived', 'archived', $album, ['nama' => $album->nama, 'files_count' => $album->files_count]);
        $this->message = $this->t('messages.album_archived');
        $this->errorMessage = null;
    }

    public function restore(int $id, MediaFileManager $files, MediaActivityLogger $activity): void
    {
        $this->ensureAuthorized('media.albums.restore');
        $album = Album::onlyTrashed()->with('files')->findOrFail($id);
        $missing = $album->files->filter(static fn (AlbumFile $file): bool => ! $files->exists($file))->count();
        if ($missing > 0) {
            $this->errorMessage = $this->t('messages.restore_missing_files', ['count' => $missing]);
            return;
        }
        $album->restore();
        $activity->record('media.album.restored', 'restored', $album, ['nama' => $album->nama, 'files_count' => $album->files->count()]);
        $this->message = $this->t('messages.album_restored');
        $this->errorMessage = null;
    }

    public function history(int $id, RevisionPresenter $presenter): void
    {
        $this->ensureAuthorized('media.albums.view');
        $album = Album::withTrashed()->findOrFail($id);
        $this->historyTitle = (string) $album->nama;
        $this->historyRows = $presenter->rows($album, $this->locale);
        $this->historyOpen = true;
    }

    public function requestForceDelete(int $id): void
    {
        $this->ensureAuthorized('media.albums.force-delete');
        $album = Album::onlyTrashed()->findOrFail($id);
        $this->forceDeleteId = (int) $album->getKey();
        $this->forceDeleteName = (string) $album->nama;
        $this->forceDeleteConfirmation = '';
        $this->forceDeleteOpen = true;
    }

    public function forceDelete(MediaFileManager $files, MediaActivityLogger $activity): void
    {
        $this->ensureAuthorized('media.albums.force-delete');
        $album = Album::onlyTrashed()->with('files')->findOrFail($this->forceDeleteId);
        if ((bool) config('nuewire.media.permanent_delete.require_exact_name', true) && ! hash_equals((string) $album->nama, $this->forceDeleteConfirmation)) {
            $this->addError('forceDeleteConfirmation', $this->t('validation.confirm_name'));
            return;
        }

        $properties = ['nama' => $album->nama, 'slug' => $album->slug, 'files_count' => $album->files->count(), 'total_size' => (int) $album->files->sum('file_size')];
        foreach ($album->files as $file) { $files->delete($file); }
        DB::transaction(function () use ($album): void {
            $album->files()->delete();
            $album->forceDelete();
        });
        $activity->record('media.album.force-deleted', 'force-deleted', $album, $properties);
        $this->forceDeleteOpen = false;
        $this->message = $this->t('messages.album_force_deleted');
        $this->errorMessage = null;
    }

    public function closeEditor(): void { $this->resetEditor(); }
    public function closeFiles(): void { $this->filesOpen = false; $this->selectedAlbumId = null; $this->uploads = []; $this->captionEditingId = null; }
    public function closeHistory(): void { $this->historyOpen = false; $this->historyRows = []; }
    public function closeForceDelete(): void { $this->forceDeleteOpen = false; $this->forceDeleteId = null; $this->forceDeleteConfirmation = ''; }

    public function render()
    {
        $ready = $this->tablesReady();
        $albums = null;
        $selectedFiles = collect();
        $selectedAlbumArchived = false;

        if ($ready) {
            $query = Album::query()->withCount('files')->withSum('files', 'file_size');
            if ($this->filter === 'archive') { $query->onlyTrashed(); }
            elseif ($this->filter === 'all') { $query->withTrashed(); }
            elseif ($this->filter === 'inactive') { $query->where('is_aktif', false); }
            else { $query->where('is_aktif', true); }
            $search = trim($this->search);
            if ($search !== '') {
                $query->where(static function (Builder $builder) use ($search): void {
                    $builder->where('nama', 'like', '%'.$search.'%')->orWhere('slug', 'like', '%'.$search.'%')->orWhere('keterangan', 'like', '%'.$search.'%');
                });
            }

            $albums = $query->orderByDesc('tanggal_kegiatan')->orderByDesc('id')->paginate(max(1, (int) config('nuewire.media.per_page', 12)));

            if ($this->selectedAlbumId !== null) {
                $selected = Album::withTrashed()->find($this->selectedAlbumId);
                $selectedAlbumArchived = (bool) $selected?->trashed();
                $selectedFiles = AlbumFile::query()->where('album_id', $this->selectedAlbumId)->orderBy('id')->get();
            }
        }

        return view('nuewire-media::livewire.album-manager', [
            'ready' => $ready,
            'albums' => $albums,
            'selectedFiles' => $selectedFiles,
            'selectedAlbumArchived' => $selectedAlbumArchived,
            'localeOptions' => $this->localeOptions(),
            'canCreate' => $this->canDo('media.albums.create'),
            'canUpdate' => $this->canDo('media.albums.update'),
            'canArchive' => $this->canDo('media.albums.archive'),
            'canRestore' => $this->canDo('media.albums.restore'),
            'canForceDelete' => $this->canDo('media.albums.force-delete'),
            'canUpload' => $this->canDo('media.files.create'),
            'canUpdateFile' => $this->canDo('media.files.update'),
            'canDownload' => $this->canDo('media.files.download'),
            'canDeleteFile' => $this->canDo('media.files.delete'),
        ]);
    }

    private function tablesReady(): bool
    {
        try {
            foreach ([new Album(), new AlbumFile()] as $model) {
                if (! Schema::connection($model->getConnectionName())->hasTable($model->getTable())) {
                    return false;
                }
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function resetEditor(): void
    {
        $this->editorOpen = false;
        $this->editingId = null;
        $this->nama = '';
        $this->slug = '';
        $this->tanggalKegiatan = null;
        $this->keterangan = '';
        $this->isAktif = true;
        $this->resetValidation();
    }

    /** @param array<string,mixed> $replace */
    private function t(string $key, array $replace = []): string
    {
        return trans('nuewire-media::media.'.$key, $replace, $this->locale);
    }
}
