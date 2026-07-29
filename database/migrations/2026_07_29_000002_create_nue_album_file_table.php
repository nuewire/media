<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $files = (string) config('nuewire.media.tables.files', 'nue_album_file');
        $albums = (string) config('nuewire.media.tables.albums', 'nue_album');
        if (Schema::hasTable($files)) {
            return;
        }

        Schema::create($files, static function (Blueprint $table) use ($albums): void {
            $table->id();
            $table->foreignId('album_id')->constrained($albums)->cascadeOnDelete();
            $table->string('caption', 500)->nullable();
            $table->string('file_path', 1024);
            $table->string('file_disk', 100);
            $table->string('file_extension', 20);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('user_id', 64)->nullable()->index();
            $table->index(['album_id', 'file_extension']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists((string) config('nuewire.media.tables.files', 'nue_album_file'));
    }
};
