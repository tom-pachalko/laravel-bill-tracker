<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\App;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Keep Feature assertions on English UI copy; locale switch is covered separately.
        App::setLocale('en');

        // CI (and fresh clones) may lack public/build; tests do not assert Vite assets.
        $this->withoutVite();
    }
}
