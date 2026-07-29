<?php

declare(strict_types=1);

namespace Nuewire\Media\Tests;

use Livewire\Livewire;

final class ComponentRegistrationTest extends TestCase
{
    public function test_album_component_is_registered(): void
    {
        Livewire::test('nuewire-media-albums', ['locale' => 'en'])
            ->assertStatus(200)
            ->assertSee('Manage albums, media uploads, Archive, and revision history.');
    }
}
