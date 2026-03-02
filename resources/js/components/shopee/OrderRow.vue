<script setup lang="ts">
import OrderItemRow from "./OrderItemRow.vue";
import OrderDropdown from "./OrderDropdown.vue";
import { Button } from "@/components/ui/button";
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetDescription,
} from "@/components/ui/sheet";
import { Link } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { Loader2, FileCheck, CircleX } from "lucide-vue-next";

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

const showDebug = ref(false);
const debugApiResult = ref<unknown>(null);

const handleDebugApi = (data: unknown) => {
    debugApiResult.value = data;
    showDebug.value = true;
};

const showWaybillStatus = computed(() => $props.order.waybill_status != null);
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
                <div v-if="showWaybillStatus">
                    <div class="text-muted-foreground text-sm font-medium">
                        Waybill
                    </div>
                    <div v-if="order.waybill_status === 'READY'" class="flex items-center gap-1 text-green-600">
                        <FileCheck class="h-3.5 w-3.5" />
                        <span>Ready</span>
                    </div>
                    <div v-else class="flex items-center gap-1 text-muted-foreground">
                        <Loader2 class="h-3.5 w-3.5 animate-spin" />
                        <span>Processing</span>
                    </div>
                </div>
            </div>

            <div
                class="flex items-center gap-2 mt-4 @2xl/app:mt-0"
                v-if="!withoutActions"
            >
                <Button as-child size="sm">
                    <Link :href="`/shopee/orders/${order.order_sn}`">View</Link>
                </Button>
                <OrderDropdown :order="order" @debug="showDebug = true; debugApiResult = null" @debug-api="handleDebugApi" />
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

        <Sheet v-model:open="showDebug">
            <SheetContent class="sm:max-w-[600px] overflow-y-auto">
                <SheetHeader>
                    <SheetTitle>Debug: {{ order.order_sn }}</SheetTitle>
                    <SheetDescription>{{ debugApiResult ? 'API response' : 'Raw order payload' }}</SheetDescription>
                </SheetHeader>

                <pre class="mt-4 rounded-lg bg-muted p-4 text-xs overflow-x-auto whitespace-pre-wrap break-all">{{ JSON.stringify(debugApiResult ?? order, null, 2) }}</pre>
            </SheetContent>
        </Sheet>
    </div>
</template>
