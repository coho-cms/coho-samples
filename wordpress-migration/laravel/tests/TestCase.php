<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** The address as it is written. Laravel's own takes the slash off the end, and here it matters. */
    protected function prepareUrlForRequest($uri): string
    {
        return rtrim(config('app.url'), '/') . $uri;
    }
}
