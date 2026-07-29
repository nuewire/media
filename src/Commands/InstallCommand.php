<?php

declare(strict_types=1);

namespace Nuewire\Media\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Nuewire\Media\Support\ActiveDiskResolver;
use Throwable;

final class InstallCommand extends Command
{
    protected $signature = 'nuewire:media:install {--migrate : Run database migrations} {--force : Overwrite configuration and force production migrations}';
    protected $description = 'Install Nuewire Media configuration, database tables, and storage directory';

    public function handle(ActiveDiskResolver $disks): int
    {
        $arguments = ['--tag' => 'nuewire-media-config'];
        if ($this->option('force')) { $arguments['--force'] = true; }
        if ($this->call('vendor:publish', $arguments) !== self::SUCCESS) { return self::FAILURE; }
        if ($this->option('migrate') && $this->call('migrate', ['--force' => (bool) $this->option('force')]) !== self::SUCCESS) { return self::FAILURE; }

        $tables = (array) config('nuewire.media.tables', []);
        $ready = collect(['albums', 'files'])->every(static fn (string $key): bool => isset($tables[$key]) && Schema::hasTable((string) $tables[$key])) && Schema::hasTable('revisions');
        if (! $ready) { $this->components->warn('Migration Nuewire Media belum dijalankan. Jalankan php artisan migrate.'); }

        try {
            $disk = $disks->resolve();
            $directory = trim((string) config('nuewire.media.storage.directory', 'media'), '/');
            if ($directory !== '') { Storage::disk($disk)->makeDirectory($directory); }
            $this->components->info("Storage aktif: {$disk}/{$directory}");
        } catch (Throwable $exception) {
            $this->components->warn('Storage belum siap: '.$exception->getMessage());
        }

        if ($this->getApplication()?->has('nuewire:acl:sync')) {
            $this->components->warn('ACL terdeteksi. Jalankan php artisan nuewire:acl:sync untuk menyinkronkan permission Media.');
        }
        $this->components->info('Nuewire Media siap pada Content > Media.');
        return self::SUCCESS;
    }
}
