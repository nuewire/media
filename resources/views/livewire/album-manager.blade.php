@php
    $t = fn (string $key, array $replace = []) => trans('nuewire-media::media.'.$key, $replace, $locale);
    $formatBytes = function (int $bytes): string {
        $units = ['B','KB','MB','GB','TB']; $size = max(0, (float) $bytes); $unit = 0;
        while ($size >= 1024 && $unit < count($units) - 1) { $size /= 1024; $unit++; }
        return number_format($size, $unit === 0 ? 0 : 1).' '.$units[$unit];
    };
@endphp
<div class="nwm">
<style>
.nwm{--b:#d8dee8;--bg:#fff;--muted:#667085;--text:#172033;--primary:#2563eb;--danger:#b42318;color:var(--text)}
.dark .nwm{--b:#334155;--bg:#0f172a;--muted:#94a3b8;--text:#e5e7eb}.nwm__panel,.nwm__dialog{background:var(--bg);border:1px solid var(--b);border-radius:14px;padding:18px}.nwm__head,.nwm__toolbar,.nwm__actions,.nwm__meta{display:flex;gap:10px;align-items:center;flex-wrap:wrap}.nwm__head{justify-content:space-between;margin-bottom:16px}.nwm__toolbar{margin-bottom:12px}.nwm__input,.nwm__select,.nwm__textarea{border:1px solid var(--b);background:var(--bg);color:var(--text);border-radius:9px;padding:9px 11px}.nwm__input{min-width:220px}.nwm__textarea{width:100%;min-height:120px}.nwm__button{border:1px solid var(--b);background:var(--bg);color:var(--text);border-radius:9px;padding:8px 11px;cursor:pointer}.nwm__button.primary{background:var(--primary);border-color:var(--primary);color:white}.nwm__button.danger{color:var(--danger)}.nwm__grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px}.nwm__card{border:1px solid var(--b);border-radius:12px;padding:14px;background:var(--bg)}.nwm__muted{color:var(--muted);font-size:.9rem}.nwm__badge{display:inline-flex;border-radius:999px;padding:3px 8px;font-size:.78rem;border:1px solid var(--b)}.nwm__badge.active{color:#067647}.nwm__badge.archive,.nwm__badge.inactive{color:#b54708}.nwm__modal{position:fixed;inset:0;background:rgba(2,6,23,.64);display:grid;place-items:center;padding:20px;z-index:80}.nwm__dialog{width:min(900px,100%);max-height:90vh;overflow:auto}.nwm__field{display:grid;gap:6px;margin-bottom:13px}.nwm__files{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}.nwm__file{border:1px solid var(--b);border-radius:12px;padding:12px}.nwm__preview{height:120px;display:grid;place-items:center;border-radius:9px;background:rgba(148,163,184,.12);font-size:2rem;margin-bottom:10px}.nwm__alert{padding:10px 12px;border-radius:9px;margin-bottom:12px}.nwm__alert.ok{background:#ecfdf3;color:#067647}.nwm__alert.error{background:#fef3f2;color:#b42318}.nwm__alert.warning{background:#fffbeb;color:#92400e;border:1px solid #f59e0b}.nwm__history{width:100%;border-collapse:collapse}.nwm__history th,.nwm__history td{border-bottom:1px solid var(--b);padding:9px;text-align:left;vertical-align:top}.nwm__pagination{margin-top:14px}@media(max-width:700px){.nwm__input,.nwm__select{width:100%;min-width:0}.nwm__toolbar>*{flex:1 1 100%}}
</style>
<section class="nwm__panel">
    <div class="nwm__head">
        <div><h1 style="margin:0">{{ $t('title') }}</h1><div class="nwm__muted">{{ $t('subtitle') }}</div></div>
        @if($ready && $canCreate)<button class="nwm__button primary" wire:click="create">{{ $t('actions.create') }}</button>@endif
    </div>
    @if($message)<div class="nwm__alert ok">{{ $message }}</div>@endif
    @if($errorMessage)<div class="nwm__alert error">{{ $errorMessage }}</div>@endif
    @if(! $ready)
        <div class="nwm__alert warning" role="alert">{{ $t('install') }}</div>
    @else
    <div class="nwm__toolbar">
        <input class="nwm__input" wire:model.live.debounce.300ms="search" placeholder="{{ $t('fields.search') }}">
        <select class="nwm__select" wire:model.live="filter">
            @foreach(['active','inactive','archive','all'] as $option)<option value="{{ $option }}">{{ $t('filters.'.$option) }}</option>@endforeach
        </select>
        <select class="nwm__select" wire:model.live="locale">@foreach($localeOptions as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select>
    </div>
    <p class="nwm__muted">{{ $t('archive_help') }}</p>
    <div class="nwm__grid">
        @forelse($albums as $album)
            <article class="nwm__card" wire:key="album-{{ $album->getKey() }}">
                <div class="nwm__head" style="margin-bottom:8px"><strong>{{ $album->nama }}</strong><span class="nwm__badge {{ $album->trashed() ? 'archive' : ($album->is_aktif ? 'active' : 'inactive') }}">{{ $album->trashed() ? $t('status.archive') : ($album->is_aktif ? $t('status.active') : $t('status.inactive')) }}</span></div>
                <div class="nwm__muted">/{{ $album->slug }}</div>
                @if($album->tanggal_kegiatan)<div style="margin-top:8px">{{ $album->tanggal_kegiatan->format('d M Y') }}</div>@endif
                @if($album->keterangan)<p>{{ \Illuminate\Support\Str::limit($album->keterangan, 140) }}</p>@endif
                <div class="nwm__meta nwm__muted"><span>{{ (int) $album->files_count }} {{ $t('fields.files') }}</span><span>{{ $formatBytes((int) ($album->files_sum_file_size ?? 0)) }}</span></div>
                <div class="nwm__actions" style="margin-top:12px">
                    <button class="nwm__button" wire:click="openFiles({{ $album->getKey() }})">{{ $t('actions.files') }}</button>
                    <button class="nwm__button" wire:click="history({{ $album->getKey() }})">{{ $t('actions.history') }}</button>
                    @if(! $album->trashed() && $canUpdate)<button class="nwm__button" wire:click="edit({{ $album->getKey() }})">{{ $t('actions.edit') }}</button>@endif
                    @if(! $album->trashed() && $canArchive)<button class="nwm__button danger" wire:click="archive({{ $album->getKey() }})" wire:confirm="{{ $t('actions.archive') }}?">{{ $t('actions.archive') }}</button>@endif
                    @if($album->trashed() && $canRestore)<button class="nwm__button" wire:click="restore({{ $album->getKey() }})">{{ $t('actions.restore') }}</button>@endif
                    @if($album->trashed() && $canForceDelete)<button class="nwm__button danger" wire:click="requestForceDelete({{ $album->getKey() }})">{{ $t('actions.permanent_delete') }}</button>@endif
                </div>
            </article>
        @empty
            <div class="nwm__muted">{{ $t('empty') }}</div>
        @endforelse
    </div>
    <div class="nwm__pagination">{{ $albums->links() }}</div>
    @endif
</section>

@if($ready && $editorOpen)
<div class="nwm__modal"><section class="nwm__dialog">
    <div class="nwm__head"><h2>{{ $editingId ? $t('actions.edit') : $t('actions.create') }}</h2><button class="nwm__button" wire:click="closeEditor">×</button></div>
    <div class="nwm__field"><label>{{ $t('fields.name') }}</label><input class="nwm__input" style="width:100%" wire:model="nama">@error('nama')<div class="nwm__alert error">{{ $message }}</div>@enderror</div>
    <div class="nwm__field"><label>{{ $t('fields.slug') }}</label><input class="nwm__input" style="width:100%" wire:model="slug">@error('slug')<div class="nwm__alert error">{{ $message }}</div>@enderror</div>
    <div class="nwm__field"><label>{{ $t('fields.activity_date') }}</label><input type="date" class="nwm__input" wire:model="tanggalKegiatan">@error('tanggalKegiatan')<div class="nwm__alert error">{{ $message }}</div>@enderror</div>
    <div class="nwm__field"><label>{{ $t('fields.description') }}</label><textarea class="nwm__textarea" wire:model="keterangan"></textarea>@error('keterangan')<div class="nwm__alert error">{{ $message }}</div>@enderror</div>
    <div class="nwm__field"><label><input type="checkbox" wire:model="isAktif"> {{ $t('fields.active') }}</label></div>
    <div class="nwm__actions" style="justify-content:flex-end"><button class="nwm__button" wire:click="closeEditor">{{ $t('actions.cancel') }}</button><button class="nwm__button primary" wire:click="save">{{ $t('actions.save') }}</button></div>
</section></div>
@endif

@if($ready && $filesOpen)
<div class="nwm__modal"><section class="nwm__dialog">
    <div class="nwm__head"><div><h2 style="margin:0">{{ $selectedAlbumName }}</h2><div class="nwm__muted">{{ $t('upload_help') }}</div></div><button class="nwm__button" wire:click="closeFiles">×</button></div>
    @if($canUpload && ! $selectedAlbumArchived)
        <div class="nwm__field"><label>{{ $t('fields.upload_files') }}</label><input type="file" multiple wire:model="uploads">@error('uploads')<div class="nwm__alert error">{{ $message }}</div>@enderror @error('uploads.*')<div class="nwm__alert error">{{ $message }}</div>@enderror</div>
        <button class="nwm__button primary" wire:click="upload" wire:loading.attr="disabled">{{ $t('actions.upload') }}</button>
    @endif
    <div class="nwm__files" style="margin-top:16px">
        @forelse($selectedFiles as $file)
            <article class="nwm__file" wire:key="media-file-{{ $file->getKey() }}">
                <div class="nwm__preview">{{ strtoupper($file->file_extension) }}</div>
                @if($captionEditingId === $file->getKey())
                    <input class="nwm__input" style="width:100%;margin-bottom:8px" wire:model="caption">
                    <div class="nwm__actions"><button class="nwm__button primary" wire:click="saveCaption">{{ $t('actions.save') }}</button><button class="nwm__button" wire:click="$set('captionEditingId', null)">{{ $t('actions.cancel') }}</button></div>
                @else
                    <strong>{{ $file->caption ?: basename($file->file_path) }}</strong>
                    <div class="nwm__meta nwm__muted"><span>{{ strtoupper($file->file_extension) }}</span><span>{{ $formatBytes((int) $file->file_size) }}</span><span>{{ $file->file_disk }}</span></div>
                    <div class="nwm__actions" style="margin-top:9px">
                        @if($canDownload)<button class="nwm__button" wire:click="downloadFile({{ $file->getKey() }})">{{ $t('actions.download') }}</button>@endif
                        @if($canUpdateFile && ! $selectedAlbumArchived)<button class="nwm__button" wire:click="editCaption({{ $file->getKey() }})">{{ $t('actions.edit_caption') }}</button>@endif
                        @if($canDeleteFile && ! $selectedAlbumArchived)<button class="nwm__button danger" wire:click="deleteFile({{ $file->getKey() }})" wire:confirm="{{ $t('actions.delete_file') }}?">{{ $t('actions.delete_file') }}</button>@endif
                    </div>
                @endif
            </article>
        @empty<div class="nwm__muted">{{ $t('empty') }}</div>@endforelse
    </div>
</section></div>
@endif

@if($ready && $historyOpen)
<div class="nwm__modal"><section class="nwm__dialog">
    <div class="nwm__head"><h2>{{ $t('history.title', ['name' => $historyTitle]) }}</h2><button class="nwm__button" wire:click="closeHistory">×</button></div>
    <table class="nwm__history"><thead><tr><th>{{ $t('history.field') }}</th><th>{{ $t('history.from') }}</th><th>{{ $t('history.to') }}</th><th>{{ $t('history.actor') }}</th><th>{{ $t('history.time') }}</th></tr></thead><tbody>
    @forelse($historyRows as $row)<tr><td>{{ $row['field'] }}</td><td>{{ $row['old'] }}</td><td>{{ $row['new'] }}</td><td>{{ $row['actor'] }}</td><td>{{ $row['time'] }}</td></tr>@empty<tr><td colspan="5">{{ $t('history.empty') }}</td></tr>@endforelse
    </tbody></table>
</section></div>
@endif

@if($ready && $forceDeleteOpen)
<div class="nwm__modal"><section class="nwm__dialog">
    <h2>{{ $t('force_delete.title') }}</h2><div class="nwm__alert error">{{ $t('force_delete.warning') }}</div><p>{{ $t('force_delete.instruction', ['name' => $forceDeleteName]) }}</p>
    <div class="nwm__field"><label>{{ $t('force_delete.confirmation') }}</label><input class="nwm__input" style="width:100%" wire:model="forceDeleteConfirmation">@error('forceDeleteConfirmation')<div class="nwm__alert error">{{ $message }}</div>@enderror</div>
    <div class="nwm__actions" style="justify-content:flex-end"><button class="nwm__button" wire:click="closeForceDelete">{{ $t('actions.cancel') }}</button><button class="nwm__button danger" wire:click="forceDelete">{{ $t('actions.permanent_delete') }}</button></div>
</section></div>
@endif
</div>
