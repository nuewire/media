<?php

declare(strict_types=1);

namespace Nuewire\Media\Tests;

use Illuminate\Support\Facades\Schema;

final class SchemaTest extends TestCase
{
    public function test_migrations_create_requested_tables(): void
    {
        $this->artisan('migrate')->assertSuccessful();
        $this->assertTrue(Schema::hasColumns('nue_album', ['id','nama','slug','tanggal_kegiatan','keterangan','is_aktif','deleted_at']));
        $this->assertTrue(Schema::hasColumns('nue_album_file', ['id','album_id','caption','file_path','file_disk','file_extension','file_size','user_id']));
        $this->assertTrue(Schema::hasTable('revisions'));
    }
}
