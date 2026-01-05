<?php

declare(strict_types=1);

namespace App\Contexts;

use App\Models\Settings as EloquentSettings;

class Settings
{
    public function get(string $key, mixed $default = null): mixed
    {
        return EloquentSettings::where('key', $key)->first()?->value ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        EloquentSettings::updateOrCreate([
            'key' => $key,
        ], [
            'value' => $value,
        ]);
    }
}
