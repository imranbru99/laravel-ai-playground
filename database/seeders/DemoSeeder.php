<?php

namespace Database\Seeders;

use App\Enums\KeySource;
use App\Enums\Provider;
use App\Enums\RunStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Comparison;
use App\Models\Conversation;
use App\Models\Run;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AiProviderAndModelSeeder::class,
            PromptTemplateSeeder::class,
            ContentSeeder::class,
        ]);

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Playground Admin',
                'password' => 'password',
                'email_verified_at' => now(),
                'role' => UserRole::Admin,
                'status' => UserStatus::Active,
                'allow_platform_keys' => true,
            ]
        );

        $demoUser = User::query()->firstOrCreate(
            ['email' => 'demo@example.com'],
            [
                'name' => 'Demo Developer',
                'password' => 'password',
                'email_verified_at' => now(),
                'role' => UserRole::User,
                'status' => UserStatus::Active,
                'allow_platform_keys' => false,
            ]
        );

        $conversation = Conversation::query()->firstOrCreate(
            ['user_id' => $demoUser->id, 'title' => 'Laravel 13 AI SDK Architecture'],
            ['system_prompt' => 'You are a principal Laravel architect.', 'pinned' => true]
        );

        if ($conversation->runs()->count() === 0) {
            Run::create([
                'user_id' => $demoUser->id,
                'conversation_id' => $conversation->id,
                'provider' => Provider::OpenAi->value,
                'model' => 'gpt-6.2-sol',
                'mode' => 'chat',
                'params' => ['temperature' => 0.7, 'max_tokens' => 1024],
                'prompt' => 'How should I isolate per-user API keys in Laravel?',
                'response' => "Encrypt user API keys at rest with Eloquent's `encrypted` cast, never expose them to the browser, and construct isolated runtime providers with `AiManager::build()` instead of mutating global `config()`.",
                'status' => RunStatus::Completed,
                'input_tokens' => 42,
                'output_tokens' => 68,
                'cost_usd' => '0.00076400',
                'latency_ms' => 740,
                'first_token_ms' => 185,
                'key_source' => KeySource::User,
            ]);
        }

        if (Comparison::query()->where('user_id', $demoUser->id)->doesntExist()) {
            $comparison = Comparison::create([
                'user_id' => $demoUser->id,
                'prompt' => 'Summarize the benefit of disabling nginx fastcgi_buffering for SSE.',
                'params' => ['max_tokens' => 256],
                'blind_mode' => false,
            ]);

            $r1 = Run::create([
                'user_id' => $demoUser->id,
                'comparison_id' => $comparison->id,
                'provider' => Provider::OpenAi->value,
                'model' => 'gpt-6-luna',
                'mode' => 'compare',
                'prompt' => $comparison->prompt,
                'response' => 'Disabling `fastcgi_buffering` ensures nginx flushes each SSE chunk immediately to the client instead of buffering the entire PHP response until completion.',
                'status' => RunStatus::Completed,
                'input_tokens' => 24,
                'output_tokens' => 31,
                'cost_usd' => '0.00001790',
                'latency_ms' => 320,
                'first_token_ms' => 110,
                'key_source' => KeySource::User,
            ]);

            Run::create([
                'user_id' => $demoUser->id,
                'comparison_id' => $comparison->id,
                'provider' => Provider::Anthropic->value,
                'model' => 'claude-haiku-5-5',
                'mode' => 'compare',
                'prompt' => $comparison->prompt,
                'response' => 'Setting `X-Accel-Buffering: no` and `fastcgi_buffering off` prevents nginx from holding tokens in memory, giving users real-time streaming output.',
                'status' => RunStatus::Completed,
                'input_tokens' => 24,
                'output_tokens' => 29,
                'cost_usd' => '0.00001690',
                'latency_ms' => 390,
                'first_token_ms' => 130,
                'key_source' => KeySource::User,
            ]);

            $comparison->update(['winner_run_id' => $r1->id]);
        }

        $this->command?->info("Demo accounts ready: {$admin->email} (admin) & {$demoUser->email} (user) — password: password");
    }
}
