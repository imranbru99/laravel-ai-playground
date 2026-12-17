<?php

namespace App\Actions\Playground;

use App\Models\Conversation;

class ExportConversation
{
    public function toMarkdown(Conversation $conversation): string
    {
        $runs = $conversation->runs()->orderBy('id')->get();
        $lines = [
            '# '.$conversation->title,
            '',
            'Exported from '.config('app.name', 'Laravel AI Playground').' on '.now()->toDateTimeString().' UTC.',
            '',
        ];

        if (filled($conversation->system_prompt)) {
            $lines[] = '## System Prompt';
            $lines[] = '';
            $lines[] = '> '.str_replace("\n", "\n> ", (string) $conversation->system_prompt);
            $lines[] = '';
        }

        foreach ($runs as $index => $run) {
            $turn = $index + 1;
            $lines[] = "---\n";
            $lines[] = "### Turn {$turn} — User";
            $lines[] = '';
            $lines[] = $run->prompt;
            $lines[] = '';
            $lines[] = "### Turn {$turn} — Assistant (`{$run->provider}/{$run->model}`)";
            $lines[] = '';
            $lines[] = $run->response ?? '_No response text recorded._';
            $lines[] = '';
            $lines[] = sprintf(
                '_Status: %s | Tokens: %s in / %s out | Cost: %s | Latency: %s ms_',
                $run->status->value,
                $run->input_tokens ?? 'n/a',
                $run->output_tokens ?? 'n/a',
                $run->formattedCost(),
                $run->latency_ms ?? 'n/a',
            );
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Conversation $conversation): array
    {
        return [
            'id' => $conversation->id,
            'title' => $conversation->title,
            'system_prompt' => $conversation->system_prompt,
            'pinned' => $conversation->pinned,
            'exported_at' => now()->toIso8601String(),
            'runs' => $conversation->runs()->orderBy('id')->get()->map(fn ($run): array => [
                'ulid' => $run->ulid,
                'provider' => $run->provider,
                'model' => $run->model,
                'status' => $run->status->value,
                'params' => $run->params,
                'prompt' => $run->prompt,
                'response' => $run->response,
                'input_tokens' => $run->input_tokens,
                'output_tokens' => $run->output_tokens,
                'cost_usd' => $run->cost_usd,
                'cost_label' => $run->formattedCost(),
                'first_token_ms' => $run->first_token_ms,
                'latency_ms' => $run->latency_ms,
                'created_at' => $run->created_at?->toIso8601String(),
            ])->all(),
        ];
    }
}
