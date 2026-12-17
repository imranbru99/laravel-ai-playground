<?php

use Filament\FilamentManager;
use Laravel\Ai\AiManager;
use Livewire\LivewireManager;

it('boots core packages and registers the three target AI providers', function (): void {
    expect(app(AiManager::class))->toBeInstanceOf(AiManager::class)
        ->and(app(FilamentManager::class))->toBeInstanceOf(FilamentManager::class)
        ->and(app(LivewireManager::class))->toBeInstanceOf(LivewireManager::class);

    $providers = config('ai.providers');

    expect($providers)
        ->toBeArray()
        ->toHaveKeys(['openai', 'anthropic', 'gemini']);
});

it('keeps platform AI provider keys blank during tests', function (): void {
    expect(config('ai.providers.openai.key'))->toBeEmpty()
        ->and(config('ai.providers.anthropic.key'))->toBeEmpty()
        ->and(config('ai.providers.gemini.key'))->toBeEmpty();
});
