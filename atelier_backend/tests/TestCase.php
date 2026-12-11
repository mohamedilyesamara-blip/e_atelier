<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    /**
     * The test client would otherwise send "Accept-Language: en-us": requests are made in
     * French, the shop's main language, unless a test sends another one.
     *
     * @var array<string, string>
     */
    protected $defaultHeaders = ['Accept-Language' => 'fr'];

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
