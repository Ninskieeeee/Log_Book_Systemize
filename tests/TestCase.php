<?php

namespace Tests;

use Dotenv\Dotenv;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        if (! $app->environment('testing') || config('database.default') !== 'sqlite'
            || $app['db']->connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Tests require the isolated in-memory SQLite database.');
        }
        $defaults = Dotenv::parse(file_get_contents(base_path('.env.example')));
        config(['admin.name' => $defaults['ADMIN_NAME'], 'admin.email' => $defaults['ADMIN_EMAIL'], 'admin.password' => $defaults['ADMIN_PASSWORD'],
            'testing.password' => Str::password(24),
            'testing.replacement' => Str::password(24),
        ]);

        return $app;
    }
}
