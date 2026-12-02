<?php

namespace Tests;

abstract class TestCase extends \Illuminate\Foundation\Testing\TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Referer', 'http://127.0.0.1:5173');
    }

    protected function beforeRefreshingDatabase()
    {
        $name = config('database.connections.mysql.database');
        if (! is_string($name) || ! str_ends_with($name, '_testing')) {
            throw new \RuntimeException('Tests require a dedicated *_testing database.');
        }
    }
}
