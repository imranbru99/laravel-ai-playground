<?php

namespace App\Services\Settings;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SettingsStore
{
    private const string CACHE_KEY = 'app_settings_map_v1';

    /**
     * Default settings across operations, budgets, limits, and guest demo.
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'site_name' => 'Laravel AI Playground',
            'site_tagline' => 'Test, compare, and learn OpenAI, Anthropic Claude, and Google Gemini through Laravel.',
            'demo_enabled' => false,
            'demo_max_output_tokens' => 256,
            'demo_runs_per_ip_per_day' => 5,
            'daily_budget_usd' => '5.00',
            'monthly_budget_usd' => '50.00',
            'default_daily_run_limit' => 100,
            'rate_limit_per_minute' => 20,
            'max_concurrent_streams_per_user' => 3,
            'data_retention_days' => 90,
            'abuse_review_enabled' => false,
            'maintenance_banner' => '',
        ];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (array_key_exists($key, $all)) {
            return $all[$key];
        }

        $defaults = $this->defaults();

        return $default ?? ($defaults[$key] ?? null);
    }

    public function getBool(string $key, bool $default = false): bool
    {
        return filter_var($this->get($key, $default), FILTER_VALIDATE_BOOLEAN);
    }

    public function getInt(string $key, int $default = 0): int
    {
        return (int) $this->get($key, $default);
    }

    public function getString(string $key, string $default = ''): string
    {
        return (string) ($this->get($key, $default) ?? $default);
    }

    public function set(string $key, mixed $value, string $group = 'general'): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => ['v' => $value], 'group' => $group]
        );

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if (! Schema::hasTable('settings')) {
            return $this->defaults();
        }

        /** @var array<string, mixed> $stored */
        $stored = Cache::remember(self::CACHE_KEY, 300, function (): array {
            $map = [];

            foreach (Setting::query()->get() as $setting) {
                $payload = $setting->value;
                $map[$setting->key] = is_array($payload) && array_key_exists('v', $payload)
                    ? $payload['v']
                    : $payload;
            }

            return $map;
        });

        return [...$this->defaults(), ...$stored];
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
