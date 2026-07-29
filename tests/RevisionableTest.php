<?php

declare(strict_types=1);

namespace Nuewire\Media\Tests;

use Nuewire\Media\Models\Album;

final class RevisionableTest extends TestCase
{
    public function test_album_uses_revisionable_and_soft_deletes(): void
    {
        $traits = class_uses_recursive(Album::class);
        $this->assertContains('Venturecraft\\Revisionable\\RevisionableTrait', $traits);
        $this->assertContains('Illuminate\\Database\\Eloquent\\SoftDeletes', $traits);
    }
}
