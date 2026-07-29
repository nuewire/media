<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $album->nama }}</title>
    <style>
        body{font-family:system-ui,sans-serif;margin:0;background:#f6f7fb;color:#182230}
        .wrap{max-width:1120px;margin:auto;padding:32px 20px}
        .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:16px}
        .card{background:white;border:1px solid #dfe3ea;border-radius:14px;overflow:hidden}
        .media{width:100%;height:220px;object-fit:cover;background:#eef2f6}
        .body{padding:12px}.muted{color:#667085}
        .file{height:220px;display:grid;place-items:center;font-size:2rem;background:#eef2f6}
        a{color:#175cd3;text-decoration:none}
    </style>
</head>
<body>
<main class="wrap">
    <h1>{{ $album->nama }}</h1>

    @if($album->tanggal_kegiatan)
        <div class="muted">{{ $album->tanggal_kegiatan->format('d M Y') }}</div>
    @endif

    @if($album->keterangan)
        <p>{{ $album->keterangan }}</p>
    @endif

    <div class="grid">
        @forelse($album->files as $file)
            <article class="card">
                @if($file->mediaType() === 'image')
                    <img
                        class="media"
                        loading="lazy"
                        src="{{ route('nuewire.media.file', ['album' => $album->slug, 'file' => $file->getKey()]) }}"
                        alt="{{ $file->caption ?: $album->nama }}"
                    >
                @endif

                @if($file->mediaType() === 'video')
                    <video
                        class="media"
                        controls
                        preload="metadata"
                        src="{{ route('nuewire.media.file', ['album' => $album->slug, 'file' => $file->getKey()]) }}"
                    ></video>
                @endif

                @if($file->mediaType() === 'audio')
                    <div class="file">
                        <audio
                            controls
                            src="{{ route('nuewire.media.file', ['album' => $album->slug, 'file' => $file->getKey()]) }}"
                        ></audio>
                    </div>
                @endif

                @if($file->mediaType() === 'file')
                    <div class="file">{{ strtoupper($file->file_extension) }}</div>
                @endif

                <div class="body">
                    <strong>{{ $file->caption ?: basename($file->file_path) }}</strong>
                    <div>
                        <a href="{{ route('nuewire.media.file', ['album' => $album->slug, 'file' => $file->getKey()]) }}">
                            {{ trans('nuewire-media::media.public.download') }}
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <p class="muted">{{ trans('nuewire-media::media.public.empty') }}</p>
        @endforelse
    </div>
</main>
</body>
</html>
