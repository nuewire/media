<?php

declare(strict_types=1);

namespace Nuewire\Media\Tests;

use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

final class ComponentRegistrationTest extends TestCase
{
    public function test_album_component_is_registered(): void
    {
        Livewire::test('nuewire-media-albums', ['locale' => 'en'])
            ->assertStatus(200)
            ->assertSee('Manage albums, media uploads, Archive, and revision history.');
    }

    public function test_album_component_handles_missing_tables(): void
    {
        Schema::dropIfExists('nue_album_file');
        Schema::dropIfExists('nue_album');

        Livewire::test('nuewire-media-albums', ['locale' => 'id'])
            ->assertStatus(200)
            ->assertSee('Tabel Album belum tersedia')
            ->assertSee('php artisan nuewire:media:install --migrate')
            ->assertDontSee('Buat Album');
    }
}
