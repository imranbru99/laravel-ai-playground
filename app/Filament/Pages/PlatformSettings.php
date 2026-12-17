<?php

namespace App\Filament\Pages;

use App\Services\Audit\AuditLogger;
use App\Services\Settings\SettingsStore;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PlatformSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 90;

    protected static ?string $navigationLabel = 'Settings';

    protected string $view = 'filament.pages.platform-settings';

    public string $site_name = '';

    public string $site_tagline = '';

    public string $maintenance_banner = '';

    public bool $demo_enabled = false;

    public int $demo_max_output_tokens = 256;

    public int $demo_runs_per_ip_per_day = 5;

    public string $daily_budget_usd = '5.00';

    public string $monthly_budget_usd = '50.00';

    public int $default_daily_run_limit = 100;

    public int $rate_limit_per_minute = 20;

    public int $max_concurrent_streams_per_user = 3;

    public int $data_retention_days = 90;

    public bool $abuse_review_enabled = false;

    public function mount(SettingsStore $settings): void
    {
        $this->site_name = $settings->getString('site_name', 'Laravel AI Playground');
        $this->site_tagline = $settings->getString('site_tagline');
        $this->maintenance_banner = $settings->getString('maintenance_banner');
        $this->demo_enabled = $settings->getBool('demo_enabled', false);
        $this->demo_max_output_tokens = $settings->getInt('demo_max_output_tokens', 256);
        $this->demo_runs_per_ip_per_day = $settings->getInt('demo_runs_per_ip_per_day', 5);
        $this->daily_budget_usd = $settings->getString('daily_budget_usd', '5.00');
        $this->monthly_budget_usd = $settings->getString('monthly_budget_usd', '50.00');
        $this->default_daily_run_limit = $settings->getInt('default_daily_run_limit', 100);
        $this->rate_limit_per_minute = $settings->getInt('rate_limit_per_minute', 20);
        $this->max_concurrent_streams_per_user = $settings->getInt('max_concurrent_streams_per_user', 3);
        $this->data_retention_days = $settings->getInt('data_retention_days', 90);
        $this->abuse_review_enabled = $settings->getBool('abuse_review_enabled', false);
    }

    public function save(SettingsStore $settings, AuditLogger $audit): void
    {
        $this->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'maintenance_banner' => ['nullable', 'string', 'max:255'],
            'demo_max_output_tokens' => ['required', 'integer', 'min:32', 'max:1024'],
            'demo_runs_per_ip_per_day' => ['required', 'integer', 'min:1', 'max:50'],
            'daily_budget_usd' => ['required', 'numeric', 'min:0'],
            'monthly_budget_usd' => ['required', 'numeric', 'min:0'],
            'default_daily_run_limit' => ['required', 'integer', 'min:1', 'max:10000'],
            'rate_limit_per_minute' => ['required', 'integer', 'min:1', 'max:300'],
            'max_concurrent_streams_per_user' => ['required', 'integer', 'min:1', 'max:10'],
            'data_retention_days' => ['required', 'integer', 'min:7', 'max:3650'],
        ]);

        $pairs = [
            'site_name' => [$this->site_name, 'identity'],
            'site_tagline' => [$this->site_tagline, 'identity'],
            'maintenance_banner' => [$this->maintenance_banner, 'identity'],
            'demo_enabled' => [$this->demo_enabled, 'demo'],
            'demo_max_output_tokens' => [$this->demo_max_output_tokens, 'demo'],
            'demo_runs_per_ip_per_day' => [$this->demo_runs_per_ip_per_day, 'demo'],
            'daily_budget_usd' => [$this->daily_budget_usd, 'budgets'],
            'monthly_budget_usd' => [$this->monthly_budget_usd, 'budgets'],
            'default_daily_run_limit' => [$this->default_daily_run_limit, 'limits'],
            'rate_limit_per_minute' => [$this->rate_limit_per_minute, 'limits'],
            'max_concurrent_streams_per_user' => [$this->max_concurrent_streams_per_user, 'limits'],
            'data_retention_days' => [$this->data_retention_days, 'privacy'],
            'abuse_review_enabled' => [$this->abuse_review_enabled, 'privacy'],
        ];

        foreach ($pairs as $key => [$value, $group]) {
            $settings->set($key, $value, $group);
        }

        $audit->log('settings.updated', null, [
            'demo_enabled' => $this->demo_enabled,
            'daily_budget_usd' => $this->daily_budget_usd,
            'monthly_budget_usd' => $this->monthly_budget_usd,
            'abuse_review_enabled' => $this->abuse_review_enabled,
        ]);

        Notification::make()
            ->title('Platform settings saved')
            ->success()
            ->send();
    }
}
