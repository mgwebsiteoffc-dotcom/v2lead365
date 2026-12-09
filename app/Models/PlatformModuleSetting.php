<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Single row: which modules the Super Admin has switched off for every customer. */
class PlatformModuleSetting extends Model
{
    protected $table = 'platform_module_settings';

    protected $fillable = ['disabled_modules'];

    protected $casts = ['disabled_modules' => 'array'];

    public static function current(): self
    {
        $setting = static::query()->first();

        if (!$setting) {
            $setting = static::create(['disabled_modules' => []]);
        }

        return $setting;
    }

    /** @return string[] */
    public function disabled(): array
    {
        return array_values(array_filter(array_map('strval', (array) ($this->disabled_modules ?? []))));
    }

    public function setEnabled(string $key, bool $enabled): void
    {
        $disabled = array_values(array_diff($this->disabled(), [$key]));

        if (!$enabled) {
            $disabled[] = $key;
        }

        $this->update(['disabled_modules' => $disabled]);
    }
}
