<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Sayfalar, derlenmiş CSS ve JS olmadan da test edilebilir
        $this->withoutVite();
    }
}
