<?php

namespace App\Services;

use App\Models\SystemSetting;

class SettingsService
{
    public const DEFAULTS = [
        'app_name' => ['Sistem Peminjaman Ruangan FK Unsoed', 'string'],
        'timezone' => ['Asia/Jakarta', 'string'],
        'minimum_lead_minutes' => [0, 'integer'],
        'minimum_booking_minutes' => [30, 'integer'],
        'maximum_booking_minutes' => [480, 'integer'],
        'default_buffer_before_minutes' => [0, 'integer'],
        'default_buffer_after_minutes' => [0, 'integer'],
        'public_calendar_show_activity' => [false, 'boolean'],
        'booking_terms_version' => ['1', 'string'],
        'mail_notifications_enabled' => [true, 'boolean'],
        'whatsapp_notifications_enabled' => [false, 'boolean'],
    ];

    public function get(string $key, mixed $default = null): mixed
    {
        $fallback = $default ?? (self::DEFAULTS[$key][0] ?? null);

        return SystemSetting::getValue($key, $fallback);
    }

    public function all(): array
    {
        $rows = SystemSetting::query()->get()->keyBy('setting_key');
        $result = [];

        foreach (self::DEFAULTS as $key => [$defaultValue, $type]) {
            if ($rows->has($key)) {
                $row = $rows->get($key);
                $result[$key] = match ($row->value_type) {
                    'integer' => (int) $row->setting_value,
                    'boolean' => filter_var($row->setting_value, FILTER_VALIDATE_BOOLEAN),
                    'json' => json_decode((string) $row->setting_value, true),
                    default => $row->setting_value,
                };
            } else {
                $result[$key] = $defaultValue;
            }
        }

        return $result;
    }

    public function updateMany(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                continue;
            }
            $type = self::DEFAULTS[$key][1];
            SystemSetting::setValue($key, $value, $type);
        }
    }
}
