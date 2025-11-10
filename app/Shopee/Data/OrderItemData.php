<?php

declare(strict_types=1);

namespace App\Shopee\Data;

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
        public string $itemName,
        public string $imageUrl
    ) {}

    public static function fromArray(array $item): self
    {
        return new self(
            modelId: $item['model_id'],
            modelSku: $item['model_sku'],
            modelName: $item['model_name'],
            itemName: $item['item_name'],
            imageUrl: $item['image_info']['image_url'] ?? '',
        );
    }
}
