<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $connection = $_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION');
        if ($connection !== 'sqlite') {
            throw new RuntimeException('Тесты только на sqlite, сейчас '.$connection);
        }

        parent::setUp();
    }
}
