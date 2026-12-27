<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function approveInstaller(): string
    {
        $this->get('/install')->assertOk()->assertSessionHas('installer.file');
        $file = \App\Services\Setup::path(session('installer.file'));
        touch($file);

        return $file;
    }
}
