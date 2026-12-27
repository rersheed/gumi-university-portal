<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Tests never reach real services such as Paystack; any call that is not faked fails loudly.
        \Illuminate\Support\Facades\Http::preventStrayRequests();
    }
}
