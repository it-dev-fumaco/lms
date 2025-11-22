<script lang="ts" setup>
import { Button, buttonVariants } from "@/components/ui/button";
import AppLayout from "@/layouts/AppLayout.vue";
import { Link } from "@inertiajs/vue3";
import { cn } from "@/lib/utils";
import OrderRow from "@/components/shopee/OrderRow.vue";
import OrderActionsProvider from "@/components/shopee/OrderActionsProvider.vue";
import { Deferred } from "@inertiajs/vue3";
import { Skeleton } from "@/components/ui/skeleton";

defineOptions({
    layout: AppLayout,
});

defineProps<{
    orders?: App.Shopee.Data.OrderData[];
}>();
</script>

<template>
    <OrderActionsProvider>
        <div class="p-4">
            <Deferred data="orders">
                <template #fallback>
                    <div class="space-y-4">
                        <Skeleton class="h-32 bg-gray-200 rounded" />
                        <Skeleton class="h-32 bg-gray-200 rounded" />
                        <Skeleton class="h-32 bg-gray-200 rounded" />
                    </div>
                </template>

                <OrderRow
                    v-for="order in orders"
                    :key="order.order_sn"
                    :order="order"
                />
            </Deferred>
        </div>
    </OrderActionsProvider>
</template>
