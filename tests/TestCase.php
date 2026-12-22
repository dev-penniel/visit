<?php

namespace Tests;

use App\Models\PlatformSetting;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    protected function launchPlatform(): void
    {
        PlatformSetting::set('launched_at', now()->toDateTimeString());
    }
}
