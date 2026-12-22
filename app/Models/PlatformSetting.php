<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $default = null): ?string
    {
        return Cache::rememberForever('setting.'.$key, function () use ($key, $default) {
            return static::query()->where('key', $key)->value('value') ?? $default;
        });
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('setting.'.$key);
    }

    public static function isLaunched(): bool
    {
        return static::query()
            ->where('key', 'launched_at')
            ->whereNotNull('value')
            ->exists();
    }

    public static function launchedAt(): ?Carbon
    {
        $value = static::get('launched_at');

        return filled($value) ? Carbon::parse($value) : null;
    }

    public static function launchAnnouncementSentAt(): ?Carbon
    {
        $value = static::get('launch_announcement_sent_at');

        return filled($value) ? Carbon::parse($value) : null;
    }
}
