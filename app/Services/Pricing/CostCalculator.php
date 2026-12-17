<?php

namespace App\Services\Pricing;

use App\Models\AiModel;

class CostCalculator
{
    /**
     * Calculate USD cost with bcmath decimal precision (8 decimal places).
     * Returns null when token usage is missing so UI displays "estimate unavailable".
     */
    public function calculate(AiModel $model, ?int $inputTokens, ?int $outputTokens): ?string
    {
        if ($inputTokens === null && $outputTokens === null) {
            return null;
        }

        $inputCount = max(0, $inputTokens ?? 0);
        $outputCount = max(0, $outputTokens ?? 0);

        $inputCost = bcdiv(
            bcmul((string) $inputCount, (string) $model->input_price_per_mtok, 10),
            '1000000',
            10
        );

        $outputCost = bcdiv(
            bcmul((string) $outputCount, (string) $model->output_price_per_mtok, 10),
            '1000000',
            10
        );

        $total = bcadd($inputCost, $outputCost, 8);

        return number_format((float) $total, 8, '.', '');
    }

    /**
     * Conservative upper-bound cost estimate used for atomic platform budget reservation.
     */
    public function estimateMaxCost(AiModel $model, string $prompt, ?string $systemPrompt, int $maxOutputTokens): string
    {
        $estimatedInputChars = mb_strlen($prompt) + mb_strlen($systemPrompt ?? '');
        $estimatedInputTokens = max(100, (int) ceil($estimatedInputChars / 3) + 250);
        $boundedOutputTokens = min($maxOutputTokens, $model->max_output);

        return $this->calculate($model, $estimatedInputTokens, $boundedOutputTokens) ?? '0.01000000';
    }
}
