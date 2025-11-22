<script setup lang="ts">
import OrderItemRow from "./OrderItemRow.vue";
defineProps<{
    order: App.Shopee.Data.OrderData;
}>();
</script>

<template>
    <div class="border rounded-xl">
        <header class="flex">
            <div class="flex gap-4">
                <div>
                    <div class="text-muted-foreground text-sm font-medium">
                        Order Number
                    </div>
                    <a href="#">{{ order.order_sn }}</a>
                </div>
                <div>
                    <div class="text-muted-foreground text-sm font-medium">
                        Customer
                    </div>
                    <div>{{ order.buyer_username }}</div>
                </div>
                <div>
                    <div class="text-muted-foreground text-sm font-medium">
                        Date
                    </div>
                    <div>{{ order.create_time }}</div>
                </div>
                <div>
                    <div class="text-muted-foreground text-sm font-medium">
                        Total
                    </div>
                    <div>₱{{ order.total_amount }}</div>
                </div>
            </div>
        </header>

        <div>
            <div class="space-y-4 py-2">
                <OrderItemRow
                    v-for="item in order.items"
                    :key="item.model_id"
                    :orderItem="item"
                />
            </div>
        </div>
    </div>
</template>
