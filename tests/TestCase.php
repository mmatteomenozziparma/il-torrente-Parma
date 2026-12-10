<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Il sito sceglie la lingua dal browser: nei test simuliamo un lettore italiano.
        $this->withHeader('Accept-Language', 'it-IT,it;q=0.9');
    }
}
