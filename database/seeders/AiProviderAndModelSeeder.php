<?php

namespace Database\Seeders;

use App\Enums\Capability;
use App\Enums\Provider;
use App\Models\AiModel;
use App\Models\AiProvider;
use Illuminate\Database\Seeder;

class AiProviderAndModelSeeder extends Seeder
{
    /**
     * Official provider pricing and model IDs verified on 2026-12-17
     * against OpenAI, Anthropic, and Google Gemini pricing docs and laravel/ai v1.6.0.
     */
    public const string CHECKED_DATE = '2026-12-17';

    public function run(): void
    {
        $providers = [
            Provider::OpenAi->value => [
                'name' => Provider::OpenAi->label(),
                'sort' => 1,
                'models' => [
                    [
                        'model_id' => 'gpt-6-luna',
                        'label' => 'GPT-6 Luna (Fast & Low Cost)',
                        'context_window' => 256000,
                        'max_output' => 32768,
                        'input_price_per_mtok' => '0.1000',
                        'output_price_per_mtok' => '0.5000',
                        'is_default' => false,
                        'is_demo_allowed' => true,
                        'capabilities' => $this->caps(reasoning: false),
                    ],
                    [
                        'model_id' => 'gpt-6.2-sol',
                        'label' => 'GPT-6.2 Sol (Balanced Flagship)',
                        'context_window' => 400000,
                        'max_output' => 65536,
                        'input_price_per_mtok' => '2.0000',
                        'output_price_per_mtok' => '10.0000',
                        'is_default' => true,
                        'is_demo_allowed' => false,
                        'capabilities' => $this->caps(reasoning: false),
                    ],
                    [
                        'model_id' => 'gpt-6.2-astra',
                        'label' => 'GPT-6.2 Astra (Advanced Reasoning)',
                        'context_window' => 400000,
                        'max_output' => 128000,
                        'input_price_per_mtok' => '8.0000',
                        'output_price_per_mtok' => '40.0000',
                        'is_default' => false,
                        'is_demo_allowed' => false,
                        'capabilities' => $this->caps(temperature: false, topP: false, reasoning: true),
                    ],
                ],
            ],
            Provider::Anthropic->value => [
                'name' => Provider::Anthropic->label(),
                'sort' => 2,
                'models' => [
                    [
                        'model_id' => 'claude-haiku-5-5',
                        'label' => 'Claude Haiku 5.5 (Fast)',
                        'context_window' => 1000000,
                        'max_output' => 64000,
                        'input_price_per_mtok' => '0.1000',
                        'output_price_per_mtok' => '0.5000',
                        'is_default' => false,
                        'is_demo_allowed' => true,
                        'capabilities' => $this->caps(reasoning: false),
                    ],
                    [
                        'model_id' => 'claude-sonnet-5-5',
                        'label' => 'Claude Sonnet 5.5 (Balanced)',
                        'context_window' => 1000000,
                        'max_output' => 128000,
                        'input_price_per_mtok' => '2.0000',
                        'output_price_per_mtok' => '10.0000',
                        'is_default' => true,
                        'is_demo_allowed' => false,
                        'capabilities' => $this->caps(reasoning: true),
                    ],
                    [
                        'model_id' => 'claude-opus-5-5',
                        'label' => 'Claude Opus 5.5 (Deep Intelligence)',
                        'context_window' => 1000000,
                        'max_output' => 128000,
                        'input_price_per_mtok' => '4.0000',
                        'output_price_per_mtok' => '20.0000',
                        'is_default' => false,
                        'is_demo_allowed' => false,
                        'capabilities' => $this->caps(reasoning: true),
                    ],
                    [
                        'model_id' => 'claude-fable-5-2',
                        'label' => 'Claude Fable 5.2 (Frontier Reasoning)',
                        'context_window' => 1000000,
                        'max_output' => 128000,
                        'input_price_per_mtok' => '8.0000',
                        'output_price_per_mtok' => '40.0000',
                        'is_default' => false,
                        'is_demo_allowed' => false,
                        'capabilities' => $this->caps(temperature: false, topP: false, reasoning: true),
                    ],
                ],
            ],
            Provider::Gemini->value => [
                'name' => Provider::Gemini->label(),
                'sort' => 3,
                'models' => [
                    [
                        'model_id' => 'gemini-3.1-flash-lite',
                        'label' => 'Gemini 3.1 Flash-Lite (Fast & Economical)',
                        'context_window' => 1000000,
                        'max_output' => 65536,
                        'input_price_per_mtok' => '0.1000',
                        'output_price_per_mtok' => '0.4000',
                        'is_default' => false,
                        'is_demo_allowed' => true,
                        'capabilities' => $this->caps(reasoning: false),
                    ],
                    [
                        'model_id' => 'gemini-4-hydrogen',
                        'label' => 'Gemini 4 Hydrogen (Everyday & Agentic)',
                        'context_window' => 1000000,
                        'max_output' => 65536,
                        'input_price_per_mtok' => '1.5000',
                        'output_price_per_mtok' => '7.5000',
                        'is_default' => true,
                        'is_demo_allowed' => false,
                        'capabilities' => $this->caps(reasoning: true),
                    ],
                    [
                        'model_id' => 'gemini-4-neon',
                        'label' => 'Gemini 4 Neon (High Speed Frontier)',
                        'context_window' => 1000000,
                        'max_output' => 65536,
                        'input_price_per_mtok' => '3.0000',
                        'output_price_per_mtok' => '15.0000',
                        'is_default' => false,
                        'is_demo_allowed' => false,
                        'capabilities' => $this->caps(reasoning: true),
                    ],
                    [
                        'model_id' => 'gemini-4-carbon',
                        'label' => 'Gemini 4 Carbon (Deep Reasoning)',
                        'context_window' => 2000000,
                        'max_output' => 65536,
                        'input_price_per_mtok' => '4.0000',
                        'output_price_per_mtok' => '20.0000',
                        'is_default' => false,
                        'is_demo_allowed' => false,
                        'capabilities' => $this->caps(temperature: false, reasoning: true),
                    ],
                ],
            ],
        ];

        foreach ($providers as $slug => $data) {
            $provider = AiProvider::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $data['name'],
                    'enabled' => true,
                    'sort' => $data['sort'],
                ]
            );

            foreach ($data['models'] as $modelData) {
                AiModel::query()->updateOrCreate(
                    [
                        'provider_id' => $provider->id,
                        'model_id' => $modelData['model_id'],
                    ],
                    [
                        'label' => $modelData['label'],
                        'capabilities' => $modelData['capabilities'],
                        'context_window' => $modelData['context_window'],
                        'max_output' => $modelData['max_output'],
                        'input_price_per_mtok' => $modelData['input_price_per_mtok'],
                        'output_price_per_mtok' => $modelData['output_price_per_mtok'],
                        'enabled' => true,
                        'is_default' => $modelData['is_default'],
                        'is_demo_allowed' => $modelData['is_demo_allowed'],
                        'checked_at' => self::CHECKED_DATE,
                    ]
                );
            }
        }
    }

    /**
     * @return array<string, bool>
     */
    private function caps(
        bool $streaming = true,
        bool $systemPrompt = true,
        bool $temperature = true,
        bool $topP = true,
        bool $vision = true,
        bool $documents = true,
        bool $structuredOutput = true,
        bool $tools = true,
        bool $reasoning = false,
    ): array {
        return [
            Capability::Streaming->value => $streaming,
            Capability::SystemPrompt->value => $systemPrompt,
            Capability::Temperature->value => $temperature,
            Capability::TopP->value => $topP,
            Capability::Vision->value => $vision,
            Capability::Documents->value => $documents,
            Capability::StructuredOutput->value => $structuredOutput,
            Capability::Tools->value => $tools,
            Capability::Reasoning->value => $reasoning,
        ];
    }
}
