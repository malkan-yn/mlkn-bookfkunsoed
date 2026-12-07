<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'updated_at' => 'datetime',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::query()->where('setting_key', $key)->first();
        if (! $row) {
            return $default;
        }

        return match ($row->value_type) {
            'integer' => (int) $row->setting_value,
            'boolean' => filter_var($row->setting_value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode((string) $row->setting_value, true),
            default => $row->setting_value,
        };
    }

    public static function setValue(string $key, mixed $value, string $type = 'string'): void
    {
        $serialized = match ($type) {
            'boolean' => $value ? 'true' : 'false',
            'json' => json_encode($value, JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };

        static::query()->updateOrCreate(
            ['setting_key' => $key],
            [
                'setting_value' => $serialized,
                'value_type' => $type,
                'updated_at' => now(),
            ]
        );
    }
}
