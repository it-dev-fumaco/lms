<?php

declare(strict_types=1);

namespace App\Shopee\Data;

use Illuminate\Support\Str;
use Livewire\Wireable;
use Spatie\LaravelData\Concerns\WireableData;
use Spatie\LaravelData\Data;

class OrderItemData extends Data implements Wireable
{
    use WireableData;

    public function __construct(
        public int $modelId,
        public string $modelSku,
        public string $modelName,
        public int $modelQuantityPurchased,
        public int $modelDiscountedPrice,
        public int $modelOriginalPrice,
        public string $itemName,
        public string $imageUrl,
    ) {}

    public static function fromArray(array $item): self
    {
        $item = collect($item)->mapWithKeys(fn ($value, $key) => [
            Str::snake($key) => $value,
        ])->toArray();

        return new self(
            modelId: $item['model_id'],
            modelSku: $item['model_sku'],
            modelName: $item['model_name'],
            modelQuantityPurchased: $item['model_quantity_purchased'],
            modelDiscountedPrice: $item['model_discounted_price'],
            modelOriginalPrice: $item['model_original_price'],
            itemName: $item['item_name'],
            imageUrl: $item['image_info']['image_url'] ?? '',
        );
    }
}
