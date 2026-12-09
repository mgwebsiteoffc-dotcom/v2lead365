<?php

namespace App\Support;

use App\Models\PlatformModuleSetting;

/**
 * Platform-wide module switches (Super Admin → Modules). A module switched off
 * here is unavailable to every organisation, whatever their own setting says.
 */
class PlatformModules
{
    /** @var string[]|null */
    protected static ?array $disabled = null;

    /** @return string[] */
    public static function disabled(): array
    {
        if (static::$disabled === null) {
            try {
                static::$disabled = PlatformModuleSetting::current()->disabled();
            } catch (\Throwable) {
                // Table not migrated yet: treat everything as available.
                static::$disabled = [];
            }
        }

        return static::$disabled;
    }

    public static function isEnabled(string $key): bool
    {
        return !in_array($key, static::disabled(), true);
    }

    public static function setEnabled(string $key, bool $enabled): void
    {
        PlatformModuleSetting::current()->setEnabled($key, $enabled);
        static::$disabled = null;
    }

    /** Forget the cached list (after a change or on long-running processes). */
    public static function flush(): void
    {
        static::$disabled = null;
    }
}
