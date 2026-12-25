<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Support\Env;

/**
 * Boots the application with LAB_MODE=vulnerable.
 *
 * LabServiceProvider decides at register/boot time whether to load the lab,
 * so the environment variable must be set before the application is created.
 */
abstract class LabTestCase extends TestCase
{
    public function createApplication(): Application
    {
        $this->setLabMode('vulnerable');

        return parent::createApplication();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->setLabMode('safe');
    }

    protected function setLabMode(string $mode): void
    {
        putenv("LAB_MODE={$mode}");
        $_ENV['LAB_MODE'] = $mode;
        $_SERVER['LAB_MODE'] = $mode;

        // Dotenv's immutable writer may overwrite variables it loaded from .env
        // for an earlier test; a fresh repository treats LAB_MODE as externally set.
        $repository = new \ReflectionProperty(Env::class, 'repository');
        $repository->setValue(null, null);
    }
}
