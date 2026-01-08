<script setup lang="ts">
import OrderItemRow from "./OrderItemRow.vue";
import OrderDropdown from "./OrderDropdown.vue";
import { Button } from "@/components/ui/button";
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";

const $props = withDefaults(
    defineProps<{
        order: App.Shopee.Data.OrderData;
        withoutActions?: boolean;
    }>(),
    {
        withoutActions: false,
    },
);

const date = computed(() => {
    return new Date($props.order.create_time).toLocaleDateString();
});
</script>

<template>
    <div
        class="border rounded-xl [--padding-x:theme(spacing.6)] [--padding-y:theme(spacing.3)]"
    >
        <header
            class="flex flex-col @2xl/app:flex-row @2xl/app:justify-between @2xl/app:items-center px-(--padding-x) pt-(--padding-y) text-sm"
        >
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
                    <div>{{ date }}</div>
                </div>
                <div>
                    <div class="text-muted-foreground text-sm font-medium">
                        Total
                    </div>
                    <div>₱{{ order.total_amount }}</div>
                </div>
            </div>

            <div
                class="flex items-center gap-2 mt-4 @2xl/app:mt-0"
                v-if="!withoutActions"
            >
                <Button as-child size="sm">
                    <Link :href="`/shopee/orders/${order.order_sn}`">View</Link>
                </Button>
                <OrderDropdown :order="order" />
            </div>
        </header>

        <div class="px-(--padding-x) pb-4 pt-4">
            <div class="space-y-2">
                <OrderItemRow
                    v-for="item in order.items"
                    :key="item.model_id"
                    :orderItem="item"
                />
            </div>
        </div>
    </div>
</template>
