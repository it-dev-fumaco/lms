<script setup lang="ts">
import { computed } from "vue";

const $props = defineProps<{
    orderItem: App.Shopee.Data.OrderItemData;
}>();

const isDiscounted = computed(() => {
    return (
        $props.orderItem.model_discounted_price !==
        $props.orderItem.model_original_price
    );
});
</script>

<template>
    <div class="flex justify-between">
        <div class="flex gap-4">
            <div
                class="size-16 rounded overflow-hidden shrink-0"
                v-if="orderItem.image_url"
            >
                <img
                    :src="orderItem.image_url"
                    :alt="orderItem.model_name"
                    class="h-full w-full object-cover"
                />
            </div>

            <div class="text-sm">
                <div class="text-muted-foreground">
                    {{ orderItem.item_sku ?? orderItem.model_sku }}
                </div>
                <div class="font-medium">{{ orderItem.model_name }}</div>
                <div>{{ orderItem.item_name }}</div>
            </div>
        </div>

        <div class="flex gap-4">
            <div>
                <div class="text-muted-foreground text-sm font-medium">
                    Quantity
                </div>
                <div>{{ orderItem.model_quantity_purchased }}</div>
            </div>

            <div>
                <div class="text-muted-foreground text-sm font-medium">
                    Price
                </div>
                <template v-if="isDiscounted">
                    <div>{{ orderItem.model_discounted_price }}</div>
                </template>

                <template v-else>
                    <div>{{ orderItem.model_original_price }}</div>
                </template>
            </div>
        </div>
    </div>
</template>
