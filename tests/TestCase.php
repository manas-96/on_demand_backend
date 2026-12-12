<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Emails and pushes sent after the response run immediately in tests, so assertions see them.
        $this->withoutDefer();
    }
}
