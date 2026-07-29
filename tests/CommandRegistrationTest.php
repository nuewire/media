<?php

declare(strict_types=1);

namespace Nuewire\Media\Tests;

final class CommandRegistrationTest extends TestCase
{
    public function test_install_command_is_registered(): void
    {
        self::assertTrue($this->app->make('artisan')->has('nuewire:media:install'));
    }
}
