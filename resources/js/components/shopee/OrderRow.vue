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
import { computed, ref, onMounted, onUnmounted, watch } from "vue";
import { Loader2 } from "lucide-vue-next";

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
const shippingDocumentStatus = ref<string | null>(null);
const isPolling = ref(false);
let pollingInterval: ReturnType<typeof setInterval> | null = null;

const shouldPoll = computed(() => {
    return ["PROCESSED", "SHIPPED"].includes($props.order.order_status);
});

async function checkShippingDocumentStatus() {
    try {
        const response = await fetch(
            `/api/shopee/orders/${$props.order.order_sn}/shipping-document-status`,
        );
        const data = await response.json();
        shippingDocumentStatus.value = data.status;

        if (data.status === "READY") {
            stopPolling();
        }
    } catch (error) {
        console.error("Failed to check shipping document status:", error);
    }
}

function startPolling() {
    if (pollingInterval || !shouldPoll.value) return;

    isPolling.value = true;
    checkShippingDocumentStatus();
    pollingInterval = setInterval(checkShippingDocumentStatus, 5000);
}

function stopPolling() {
    if (pollingInterval) {
        clearInterval(pollingInterval);
        pollingInterval = null;
    }
    isPolling.value = false;
}

onMounted(() => {
    if (shouldPoll.value) {
        startPolling();
    }
});

onUnmounted(() => {
    stopPolling();
});

watch(shouldPoll, (newValue) => {
    if (newValue) {
        startPolling();
    } else {
        stopPolling();
    }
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
                <div v-if="shouldPoll">
                    <div class="text-muted-foreground text-sm font-medium">
                        Waybill
                    </div>
                    <div class="flex items-center gap-1.5">
                        <template v-if="shippingDocumentStatus === 'READY'">
                            <a
                                :href="`/shopee/orders/${order.order_sn}/waybill`"
                                target="_blank"
                                class="text-primary hover:underline"
                            >
                                Ready to download
                            </a>
                        </template>
                        <template v-else>
                            <Loader2 class="size-3 animate-spin" />
                            <span>Processing</span>
                        </template>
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
                <OrderDropdown :order="order" :shipping-document-status="shippingDocumentStatus" @debug="showDebug = true" />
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
                    <SheetDescription>Raw order payload</SheetDescription>
                </SheetHeader>

                <pre class="mt-4 rounded-lg bg-muted p-4 text-xs overflow-x-auto whitespace-pre-wrap break-all">{{ JSON.stringify(order, null, 2) }}</pre>
            </SheetContent>
        </Sheet>
    </div>
</template>
