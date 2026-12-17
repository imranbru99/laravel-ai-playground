<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Safe in-memory demo product catalog search tool (no SQL, no external HTTP, no shell).
 */
class ProductSearchTool implements Tool
{
    /**
     * @var list<array{sku: string, name: string, category: string, price_usd: float, in_stock: bool}>
     */
    private const array CATALOG = [
        ['sku' => 'LAP-14PRO', 'name' => 'DevBook 14 Pro (32GB RAM)', 'category' => 'laptops', 'price_usd' => 1899.00, 'in_stock' => true],
        ['sku' => 'KEY-MECH75', 'name' => 'Tactile 75% Mechanical Keyboard', 'category' => 'peripherals', 'price_usd' => 149.00, 'in_stock' => true],
        ['sku' => 'MON-4K27', 'name' => 'CrispView 27" 4K USB-C Monitor', 'category' => 'monitors', 'price_usd' => 429.00, 'in_stock' => true],
        ['sku' => 'DOC-TB4', 'name' => 'ThunderDock 4 Hub', 'category' => 'accessories', 'price_usd' => 199.00, 'in_stock' => false],
        ['sku' => 'MIC-USBPRO', 'name' => 'StudioCast USB-C Podcast Mic', 'category' => 'audio', 'price_usd' => 119.00, 'in_stock' => true],
        ['sku' => 'CHR-ERGO', 'name' => 'ErgoMesh Developer Chair', 'category' => 'furniture', 'price_usd' => 549.00, 'in_stock' => true],
    ];

    public function description(): Stringable|string
    {
        return 'Search a safe demo catalog of developer hardware products by keyword and optional max price.';
    }

    public function handle(Request $request): Stringable|string
    {
        $query = strtolower(trim((string) ($request['query'] ?? '')));
        $maxPrice = isset($request['max_price']) && is_numeric($request['max_price'])
            ? (float) $request['max_price']
            : null;

        $matches = array_values(array_filter(self::CATALOG, function (array $item) use ($query, $maxPrice): bool {
            if ($maxPrice !== null && $item['price_usd'] > $maxPrice) {
                return false;
            }

            if ($query === '') {
                return true;
            }

            $haystack = strtolower($item['name'].' '.$item['category'].' '.$item['sku']);

            return str_contains($haystack, $query);
        }));

        return (string) json_encode([
            'count' => count($matches),
            'products' => $matches,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Search keyword such as keyboard, monitor, laptop, or audio')->required(),
            'max_price' => $schema->number()->description('Optional maximum price in USD'),
        ];
    }
}
