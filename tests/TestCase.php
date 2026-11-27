<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') === 'pgsql' && config('database.connections.pgsql.database') !== 'brokerage_testing') {
            throw new \RuntimeException('Refusing to run tests against non-testing database. Run php artisan config:clear first.');
        }
    }
}
