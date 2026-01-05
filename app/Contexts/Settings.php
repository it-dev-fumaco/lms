<?php

declare(strict_types=1);

namespace App\Contexts;

use App\Models\Settings as EloquentSettings;

class Settings
{
    private function casts(): array
    {
        return [
            'shopee:auto-confirm-orders' => 'boolean',
        ];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = EloquentSettings::where('key', $key)->first()?->value ?? $default;

        foreach ($this->casts() as $castKey => $castType) {
            if ($key === $castKey) {
                return $this->{"cast{$castType}"}($value);
            }
        }

        return $value;
    }

    public function set(string $key, mixed $value): void
    {
        EloquentSettings::updateOrCreate([
            'key' => $key,
        ], [
            'value' => $value,
        ]);
    }

    private function castBoolean(mixed $value)
    {
        return in_array($value, ['1', 'true']);
    }
}
