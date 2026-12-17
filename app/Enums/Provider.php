<?php

namespace App\Enums;

use Laravel\Ai\Enums\Lab;

enum Provider: string
{
    case OpenAi = 'openai';
    case Anthropic = 'anthropic';
    case Gemini = 'gemini';

    public function label(): string
    {
        return match ($this) {
            self::OpenAi => 'OpenAI',
            self::Anthropic => 'Anthropic Claude',
            self::Gemini => 'Google Gemini',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::OpenAi => 'badge-openai',
            self::Anthropic => 'badge-anthropic',
            self::Gemini => 'badge-gemini',
        };
    }

    public function envKey(): string
    {
        return match ($this) {
            self::OpenAi => 'OPENAI_API_KEY',
            self::Anthropic => 'ANTHROPIC_API_KEY',
            self::Gemini => 'GEMINI_API_KEY',
        };
    }

    public function sdkLab(): Lab
    {
        return match ($this) {
            self::OpenAi => Lab::OpenAI,
            self::Anthropic => Lab::Anthropic,
            self::Gemini => Lab::Gemini,
        };
    }

    public function apiBaseUrl(): string
    {
        return match ($this) {
            self::OpenAi => 'https://api.openai.com/v1',
            self::Anthropic => 'https://api.anthropic.com/v1',
            self::Gemini => 'https://generativelanguage.googleapis.com/v1beta',
        };
    }

    public function keyDocsUrl(): string
    {
        return match ($this) {
            self::OpenAi => 'https://platform.openai.com/api-keys',
            self::Anthropic => 'https://console.anthropic.com/settings/keys',
            self::Gemini => 'https://aistudio.google.com/apikey',
        };
    }
}
