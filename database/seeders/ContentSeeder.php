<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            [
                'sort' => 1,
                'question' => 'How are my OpenAI, Anthropic, and Google Gemini API keys stored?',
                'answer' => 'Your API keys are encrypted at rest with Laravel encryption, masked down to the last four characters, never sent back to the browser after saving, and never written to application logs. Even administrators cannot view your stored keys.',
            ],
            [
                'sort' => 2,
                'question' => 'Where are my prompts and uploaded files sent?',
                'answer' => 'When you run a prompt, it is transmitted directly from the server to the official API endpoint of the provider you selected (OpenAI, Anthropic, or Google). Uploaded images and PDFs are stored on a private disk and automatically deleted after 24 hours.',
            ],
            [
                'sort' => 3,
                'question' => 'Does Laravel AI Playground silently switch providers if one fails?',
                'answer' => 'No. Because you are testing and comparing specific models, the playground never silently falls back to another provider. Errors are mapped to clear diagnostic messages.',
            ],
            [
                'sort' => 4,
                'question' => 'How does the Laravel code export work?',
                'answer' => 'Every run can be exported as a runnable Laravel AI SDK Agent class, a streaming SSE controller, a plain Laravel Http:: client call, a cURL command, and matching .env lines. Keys are always referenced via env() and never embedded.',
            ],
            [
                'sort' => 5,
                'question' => 'Why are some parameters like Temperature hidden for certain models?',
                'answer' => 'Every model in our database carries explicit capability flags. Reasoning models that reject custom temperature or top_p values automatically hide those controls so your requests succeed cleanly.',
            ],
            [
                'sort' => 6,
                'question' => 'Is Laravel AI Playground affiliated with OpenAI, Anthropic, or Google?',
                'answer' => 'No. Laravel AI Playground is an independent developer tool built with Laravel and the official Laravel AI SDK. It is not affiliated with, endorsed by, or sponsored by OpenAI, Anthropic, or Google.',
            ],
        ];

        foreach ($faqs as $faq) {
            Faq::query()->updateOrCreate(
                ['question' => $faq['question']],
                [
                    'answer' => $faq['answer'],
                    'sort' => $faq['sort'],
                    'published' => true,
                ]
            );
        }

        $pages = [
            [
                'slug' => 'about',
                'title' => 'About Laravel AI Playground',
                'meta_description' => 'Learn why Laravel AI Playground exists and how it helps PHP and Laravel engineers test and compare frontier AI models.',
                'body' => "## Built for Laravel Engineers\n\nLaravel AI Playground is an independent developer workbench for testing, comparing, and learning **OpenAI**, **Anthropic Claude**, and **Google Gemini** through the official Laravel AI SDK (`laravel/ai`).\n\n### Core Principles\n\n- **Bring Your Own Keys (BYOK):** Your keys stay encrypted at rest, are injected at runtime via on-demand providers, and are never exposed to the browser or logs.\n- **Transparent Metrics:** Inspect input/output token counts, estimated USD costs calculated with decimal arithmetic, time-to-first-token (TTFT), and total latency.\n- **Copy-Paste Production Code:** Export any run into a runnable Laravel AI SDK agent, streaming controller, plain `Http::` client snippet, or cURL command.\n\n### Non-Affiliation Notice\n\nLaravel AI Playground is an independent project and is **not affiliated with OpenAI, Anthropic, or Google**.",
            ],
            [
                'slug' => 'privacy',
                'title' => 'Privacy Policy',
                'meta_description' => 'How Laravel AI Playground handles your account, encrypted API keys, prompts, attachments, and provider data transmission.',
                'body' => "## Data Transmission to AI Providers\n\nWhen you execute a prompt, comparison, structured extraction, tool run, or vision/document analysis, **your prompt and any attached image or PDF are sent to the AI provider you explicitly selected** (OpenAI, Anthropic, or Google) using their official API endpoint. Your use of those APIs is governed by that provider's API privacy policy and data terms.\n\n## API Key Security\n\n- Personal API keys are encrypted at rest using Laravel's authenticated encryption.\n- Only the last four characters are displayed in your account.\n- Keys are never returned to the browser, never stored in client state, never written to logs, and cannot be viewed by administrators.\n\n## Uploaded Attachments & Retention\n\n- Vision images and PDF documents are stored on a private disk and automatically purged after **24 hours**.\n- Shared links (`/s/{token}`) are read-only, marked `noindex`, revocable at any time, and **never include uploaded attachments**.\n\n## Account Deletion\n\nYou can permanently delete your account and associated API keys, conversations, runs, templates, and share links at any time from **Profile & Security**.\n\n*Laravel AI Playground is not affiliated with OpenAI, Anthropic, or Google.*",
            ],
            [
                'slug' => 'terms',
                'title' => 'Terms of Service',
                'meta_description' => 'Terms governing use of Laravel AI Playground, bring-your-own-key billing responsibility, and acceptable use.',
                'body' => "## Acceptable Use\n\nYou agree to use Laravel AI Playground lawfully and in compliance with the acceptable use policies of OpenAI, Anthropic, and Google.\n\n## Bring Your Own API Keys & Billing\n\n- When using your own API keys, all token usage and provider charges are billed directly by your chosen AI provider.\n- Cost figures shown in the playground are estimates computed from the model pricing table and may differ from your provider invoice.\n- Prompts and attachments are transmitted directly to the AI provider you select.\n\n## Availability & Non-Affiliation\n\nThis service is provided \"as is\" without warranty. Laravel AI Playground is an independent developer tool and is **not affiliated with OpenAI, Anthropic, or Google**.",
            ],
        ];

        foreach ($pages as $page) {
            Page::query()->updateOrCreate(
                ['slug' => $page['slug']],
                [
                    'title' => $page['title'],
                    'meta_description' => $page['meta_description'],
                    'body' => $page['body'],
                    'published' => true,
                ]
            );
        }

        $posts = [
            [
                'slug' => 'streaming-three-ai-providers-with-laravel-ai-sdk',
                'title' => 'Streaming OpenAI, Claude, and Gemini with the Laravel AI SDK',
                'excerpt' => 'How to build a single streaming runner with runtime on-demand providers, Server-Sent Events, and zero global config mutation.',
                'meta_description' => 'Step-by-step architecture guide for streaming OpenAI, Anthropic Claude, and Google Gemini cleanly in Laravel 13 using laravel/ai.',
                'body' => "Building a multi-provider AI app in Laravel is cleanest when a single service owns all communication with `laravel/ai`.\n\n### Why On-Demand Providers Matter\n\nNever mutate `config(['ai.providers.openai.key' => ...])` at runtime — under queue workers or Laravel Octane, mutating global config risks leaking credentials across requests. Instead, use `AiManager::build([...])` to construct an isolated provider per run and flush it in a `finally` block.\n\n### Disabling Proxy Buffering for SSE\n\nWhen deploying behind nginx or FastPanel, always emit `X-Accel-Buffering: no` and disable `fastcgi_buffering` on stream routes so tokens reach the browser immediately instead of waiting for the full response.",
                'published_at' => now()->subDays(3),
            ],
            [
                'slug' => 'atomic-budget-caps-for-production-ai-apps',
                'title' => 'Atomic Budget Caps: Preventing Runaway AI Spend Under Concurrency',
                'excerpt' => 'Why checking spent totals after the call fails under parallel traffic, and how reserve-then-settle transactions enforce hard caps.',
                'meta_description' => 'Learn how to enforce hard daily and monthly AI spending caps in Laravel using atomic database reservations before provider calls.',
                'body' => "A common mistake in AI web apps is checking `SUM(cost_usd)` before making an API call and recording the cost afterward. If ten users hit your endpoint at the same millisecond, all ten pass the check and blow through your daily cap.\n\n### Reserve First, Settle After\n\n1. Compute a conservative maximum cost from input length and `max_tokens` using decimal math (`bcmath`, never `float`).\n2. Lock the daily and monthly budget bucket rows with `SELECT ... FOR UPDATE` inside a database transaction.\n3. Verify `spent + reserved + estimated <= cap` and increment `reserved` atomically.\n4. After the provider responds (or fails), release the reservation and add the actual settled cost.",
                'published_at' => now()->subDay(),
            ],
        ];

        foreach ($posts as $post) {
            Post::query()->updateOrCreate(
                ['slug' => $post['slug']],
                $post
            );
        }
    }
}
