<?php

declare(strict_types=1);

namespace App\Shopee\Data;

use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapOutputName(SnakeCaseMapper::class)]
class OrderItemData extends Data
{
    public function __construct(
        public int $modelId,
        public string $modelSku,
        public string $modelName,
        public int $modelQuantityPurchased,
        public int $modelDiscountedPrice,
        public int $modelOriginalPrice,
        public string $itemName,
        public string $itemSku,
        public string $imageUrl,
    ) {}

    public static function fromArray(array $item): self
    {
        return new self(
            modelId: $item['model_id'],
            modelSku: $item['model_sku'],
            modelName: $item['model_name'],
            modelQuantityPurchased: $item['model_quantity_purchased'],
            modelDiscountedPrice: $item['model_discounted_price'],
            modelOriginalPrice: $item['model_original_price'],
            itemName: $item['item_name'],
            itemSku: $item['item_sku'],
            imageUrl: $item['image_info']['image_url'] ?? '',
        );
    }
}
