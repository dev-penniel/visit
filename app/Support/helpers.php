<?php

use App\Models\Business;
use App\Models\PlatformSetting;
use Illuminate\Support\Number;

if (! function_exists('money')) {
    /**
     * Format an amount using the platform currency.
     */
    function money(float|string|int|null $amount, ?Business $business = null, string $currency = 'USD'): string
    {
        $currency = $business?->currency ?? PlatformSetting::get('currency', $currency);

        return Number::currency((float) ($amount ?? 0), $currency ?: 'USD');
    }
}

if (! function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];

        return collect($parts)
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'B';
    }
}
