<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        if ($app->configurationIsCached()) {
            throw new RuntimeException(
                'Refusing to run tests while configuration is cached (bootstrap/cache/config.php). Run `php artisan config:clear` first to protect your local database.'
            );
        }

        if ($app['config']->get('database.default') !== 'sqlite') {
            throw new RuntimeException(
                'Refusing to run tests against non-sqlite database connection ['.$app['config']->get('database.default').'].'
            );
        }

        return $app;
    }
}
