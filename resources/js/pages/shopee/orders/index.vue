<script lang="ts" setup>
import { Button, buttonVariants } from "@/components/ui/button";
import { AppLayout, useAppLayout } from "@/layouts/app";
import { computed } from "vue";
import OrderRow from "@/components/shopee/OrderRow.vue";
import OrderActionsProvider from "@/components/shopee/OrderActionsProvider.vue";
import { Deferred } from "@inertiajs/vue3";
import { Skeleton } from "@/components/ui/skeleton";
import { Link, Head } from "@inertiajs/vue3";
import { cn } from "@/lib/utils";

defineOptions({
    layout: AppLayout,
});

defineProps<{
    status?: string;
    orders?: App.Shopee.Data.OrderData[];
}>();

const { setPageBreadcrumbs } = useAppLayout();

setPageBreadcrumbs([
    { text: "Shopee", url: "/shopee/settings" },
    { text: "Orders", url: "/shopee/orders" },
]);

const statuses = computed(() => [
    { text: "Unpaid", value: "unpaid" },
    { text: "Ready to ship", value: "ready-to-ship" },
    { text: "Confirmed", value: "confirmed" },
    { text: "Processed", value: "processed" },
    { text: "Shipped", value: "shipped" },
    { text: "Completed", value: "completed" },
    { text: "In cancel", value: "in-cancel" },
    { text: "Cancelled", value: "cancelled" },
    { text: "Invoice pending", value: "invoice-pending" },
]);
</script>

<template>
    <Head title="Orders" />

    <OrderActionsProvider>
        <div class="p-4">
            <div class="flex flex-wrap gap-1 mb-4">
                <Link
                    :href="`?status=${$status.value}`"
                    :class="
                        cn(
                            buttonVariants({
                                variant:
                                    $status.value === status
                                        ? 'default'
                                        : 'outline',
                                size: 'sm',
                            }),
                            'rounded-full ',
                        )
                    "
                    v-for="$status in statuses"
                    :key="$status.value"
                >
                    {{ $status.text }}
                </Link>
            </div>

            <Deferred data="orders">
                <template #fallback>
                    <div class="space-y-4">
                        <Skeleton class="h-32 bg-gray-200 rounded" />
                        <Skeleton class="h-32 bg-gray-200 rounded" />
                        <Skeleton class="h-32 bg-gray-200 rounded" />
                    </div>
                </template>

                <div class="space-y-4">
                    <OrderRow
                        v-for="order in orders"
                        :key="order.order_sn"
                        :order="order"
                    />
                </div>
            </Deferred>
        </div>
    </OrderActionsProvider>
</template>
