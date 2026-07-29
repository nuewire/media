<?php

declare(strict_types=1);

namespace Nuewire\Media;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Nuewire\Media\Commands\InstallCommand;
use Nuewire\Media\Livewire\AlbumManager;
use Nuewire\Media\Models\Album;
use Nuewire\Media\Models\AlbumFile;
use Nuewire\Media\Support\ActiveDiskResolver;
use Nuewire\Media\Support\MediaActivityLogger;
use Nuewire\Media\Support\MediaFileManager;
use Nuewire\Media\Support\RevisionPresenter;
use Nuewire\Support\LivewireComponentRegistrar;
use Nuewire\Support\NuewirePaths;

final class MediaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->replaceConfigRecursivelyFrom(__DIR__.'/../config/nuewire/media.php', 'nuewire.media');
        $this->app->singleton(ActiveDiskResolver::class);
        $this->app->singleton(MediaFileManager::class);
        $this->app->singleton(RevisionPresenter::class);
        $this->app->singleton(MediaActivityLogger::class);
        if ($this->app->runningInConsole()) { $this->commands([InstallCommand::class]); }
        $this->registerPlatformNavigation();
        $this->registerPlatformDashboard();
        $this->registerAclPermissions();
    }

    public function boot(): void
    {
        $paths = $this->app->make(NuewirePaths::class);
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'nuewire-media');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'nuewire-media');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        if ((bool) config('nuewire.media.public_route.enabled', true)) { $this->loadRoutesFrom(__DIR__.'/../routes/web.php'); }

        $this->app->make(LivewireComponentRegistrar::class)->register('nuewire-media-albums', AlbumManager::class);
        $this->publishes([__DIR__.'/../config/nuewire/media.php' => $paths->configFile('media')], 'nuewire-media-config');
        $this->publishes([__DIR__.'/../resources/views' => $paths->publishedViews('media')], 'nuewire-media-views');
        $this->publishes([__DIR__.'/../resources/lang' => $paths->publishedTranslations('media')], 'nuewire-media-translations');
    }

    private function registerPlatformNavigation(): void
    {
        $class = 'Nuewire\\Platform\\Navigation\\NavigationRegistry';
        $this->app->afterResolving($class, static function (object $registry): void {
            if (! method_exists($registry, 'register')) { return; }
            if (! method_exists($registry, 'registerArea')) {
                $registry->register('media-albums', [
                    'label' => ['id' => 'Media', 'en' => 'Media'],
                    'description' => ['id' => 'Kelola album dan file media.', 'en' => 'Manage media albums and files.'],
                    'group' => ['id' => 'Konten', 'en' => 'Content'],
                    'component' => 'nuewire-media-albums',
                    'permission' => 'media.albums.view',
                    'icon' => 'M',
                    'order' => 25,
                ]);
                return;
            }
            if (method_exists($registry, 'registerGroup')) {
                $registry->registerGroup('content', 'media', ['label' => ['id' => 'Media', 'en' => 'Media'], 'order' => 25]);
            }
            $nested = method_exists($registry, 'supportsNestedPaths') && $registry->supportsNestedPaths();
            $registry->register('media.albums', [
                'area' => 'content',
                'group' => 'media',
                'slug' => $nested ? 'media/albums' : 'media-albums',
                'aliases' => $nested ? ['media-albums', 'media/album'] : ['media'],
                'label' => ['id' => 'Album', 'en' => 'Albums'],
                'description' => ['id' => 'Kelola album, unggahan media, Archive, dan revision history.', 'en' => 'Manage albums, media uploads, Archive, and revision history.'],
                'component' => 'nuewire-media-albums',
                'permission' => 'media.albums.view',
                'icon' => 'content',
                'order' => 10,
            ]);
        });
    }

    private function registerPlatformDashboard(): void
    {
        $class = 'Nuewire\\Platform\\Dashboard\\DashboardRegistry';
        $this->app->afterResolving($class, static function (object $registry): void {
            if (! method_exists($registry, 'register')) { return; }
            if (method_exists($registry, 'registerGroup')) {
                $registry->registerGroup('content', ['label' => ['id' => 'Konten', 'en' => 'Content'], 'order' => 30]);
            }
            $ready = static fn (): bool => Schema::hasTable((string) config('nuewire.media.tables.albums', 'nue_album'));
            $route = static fn (object $context): string => $context->route('content', 'media-albums');
            $registry->register('media.albums-total', [
                'group' => 'content', 'label' => ['id' => 'Album Media', 'en' => 'Media Albums'],
                'description' => ['id' => 'Jumlah album yang belum diarsipkan.', 'en' => 'Albums that have not been archived.'],
                'type' => 'stat', 'permission' => 'media.albums.view', 'visible' => $ready, 'width' => 3, 'default' => true,
                'cache_ttl' => 120, 'cache_scope' => 'global',
                'resolver' => static fn (object $context): array => ['value' => number_format(Album::query()->count()), 'meta' => $context->locale === 'en' ? 'Available albums' : 'Album tersedia', 'url' => $route($context)],
                'order' => 55,
            ]);
            $registry->register('media.files-total', [
                'group' => 'content', 'label' => ['id' => 'File Media', 'en' => 'Media Files'],
                'description' => ['id' => 'Jumlah file pada album non-Archive.', 'en' => 'Files in non-archived albums.'],
                'type' => 'stat', 'permission' => 'media.files.view', 'visible' => static fn (): bool => $ready() && Schema::hasTable((string) config('nuewire.media.tables.files', 'nue_album_file')), 'width' => 3, 'default' => false,
                'cache_ttl' => 120, 'cache_scope' => 'global',
                'resolver' => static fn (object $context): array => ['value' => number_format(AlbumFile::query()->whereHas('album', static fn ($query) => $query->whereNull('deleted_at'))->count()), 'meta' => $context->locale === 'en' ? 'Stored media' : 'Media tersimpan', 'url' => $route($context)],
                'order' => 56,
            ]);
            $registry->register('media.storage-size', [
                'group' => 'content', 'label' => ['id' => 'Ukuran Media', 'en' => 'Media Size'],
                'description' => ['id' => 'Total metadata ukuran file media.', 'en' => 'Total recorded media-file size.'],
                'type' => 'stat', 'permission' => 'media.files.view', 'visible' => $ready, 'width' => 3, 'default' => false,
                'cache_ttl' => 300, 'cache_scope' => 'global',
                'resolver' => static function (object $context) use ($route): array {
                    $bytes = (int) AlbumFile::query()->whereHas('album', static fn ($query) => $query->whereNull('deleted_at'))->sum('file_size');
                    $units = ['B','KB','MB','GB','TB']; $size = (float) $bytes; $unit = 0;
                    while ($size >= 1024 && $unit < count($units) - 1) { $size /= 1024; $unit++; }
                    return ['value' => number_format($size, $unit === 0 ? 0 : 1).' '.$units[$unit], 'meta' => $context->locale === 'en' ? 'Database metadata' : 'Metadata database', 'url' => $route($context)];
                },
                'order' => 57,
            ]);
        });
    }

    private function registerAclPermissions(): void
    {
        $class = 'Nuewire\\Acl\\Contracts\\PermissionRegistry';
        $this->app->afterResolving($class, static function (object $registry): void {
            if (! method_exists($registry, 'registerMany')) { return; }
            $registry->registerMany([
                'media.albums.view' => ['id' => 'Melihat album media', 'en' => 'View media albums'],
                'media.albums.create' => ['id' => 'Membuat album media', 'en' => 'Create media albums'],
                'media.albums.update' => ['id' => 'Mengubah album media', 'en' => 'Update media albums'],
                'media.albums.archive' => ['id' => 'Mengarsipkan album media', 'en' => 'Archive media albums'],
                'media.albums.restore' => ['id' => 'Memulihkan album media', 'en' => 'Restore media albums'],
                'media.albums.force-delete' => ['id' => 'Menghapus permanen album dan seluruh file', 'en' => 'Permanently delete albums and all files'],
                'media.files.view' => ['id' => 'Melihat file media', 'en' => 'View media files'],
                'media.files.create' => ['id' => 'Mengunggah file media', 'en' => 'Upload media files'],
                'media.files.update' => ['id' => 'Mengubah caption media', 'en' => 'Update media captions'],
                'media.files.download' => ['id' => 'Mengunduh file media', 'en' => 'Download media files'],
                'media.files.delete' => ['id' => 'Menghapus permanen file media', 'en' => 'Permanently delete media files'],
            ], 'media');
        });
    }
}
