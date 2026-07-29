<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $name = (string) config('nuewire.media.tables.albums', 'nue_album');
        if (Schema::hasTable($name)) {
            return;
        }

        Schema::create($name, static function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 220);
            $table->string('slug', 220)->unique();
            $table->date('tanggal_kegiatan')->nullable()->index();
            $table->text('keterangan')->nullable();
            $table->boolean('is_aktif')->default(true)->index();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists((string) config('nuewire.media.tables.albums', 'nue_album'));
    }
};
