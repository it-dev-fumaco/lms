<script setup lang="ts">
import {
    MoreVertical,
    CheckCircle2,
    Truck,
    Printer,
    Loader2,
    Bug,
} from "lucide-vue-next";
import { Button } from "@/components/ui/button";
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { useOrderActions } from "./OrderActionsProvider.vue";
import { ref, onMounted, onUnmounted, computed } from "vue";

const props = defineProps<{
    order: App.Shopee.Data.OrderData;
}>();

const emit = defineEmits<{
    debug: [];
}>();

const { openConfirmOrderDialog, openShipOrderDialog } = useOrderActions();

const handleConfirmOrderClick = () => openConfirmOrderDialog(props.order);
const handleShipOrderClick = () => openShipOrderDialog(props.order);
const waybillUrl = `/shopee/orders/${props.order.order_sn}/waybill`;

const hasWaybill = ref(props.order.has_waybill);
const isShippedOrProcessed = computed(() =>
    ["PROCESSED", "SHIPPED"].includes(props.order.order_status),
);

let pollInterval: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    if (isShippedOrProcessed.value && !hasWaybill.value) {
        pollInterval = setInterval(async () => {
            try {
                const response = await fetch(
                    `/api/shopee/orders/${props.order.order_sn}/shipping-document-status`,
                );
                const data = await response.json();

                if (data.status === "READY") {
                    hasWaybill.value = true;
                    if (pollInterval) {
                        clearInterval(pollInterval);
                        pollInterval = null;
                    }
                }
            } catch {
                // Silently retry on next interval
            }
        }, 5000);
    }
});

onUnmounted(() => {
    if (pollInterval) {
        clearInterval(pollInterval);
    }
});
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button variant="ghost" size="icon-sm">
                <MoreVertical class="h-4 w-4" />
            </Button>
        </DropdownMenuTrigger>

        <DropdownMenuContent align="end">
            <DropdownMenuItem
                @click="handleConfirmOrderClick"
                v-if="order.order_status === 'READY_TO_SHIP'"
            >
                <CheckCircle2 class="mr-2 h-4 w-4" />
                <span>Confirm Order</span>
            </DropdownMenuItem>

            <DropdownMenuItem
                @click="handleShipOrderClick"
                v-if="order.order_status === 'CONFIRMED'"
            >
                <Truck class="mr-2 h-4 w-4" />
                <span>Ship Order</span>
            </DropdownMenuItem>

            <DropdownMenuItem
                as="a"
                :href="waybillUrl"
                target="_blank"
                v-if="isShippedOrProcessed && hasWaybill"
            >
                <Printer class="mr-2 h-4 w-4" />
                <span>Print Waybill</span>
            </DropdownMenuItem>

            <DropdownMenuItem
                disabled
                v-if="isShippedOrProcessed && !hasWaybill"
            >
                <Loader2 class="mr-2 h-4 w-4 animate-spin" />
                <span>Waybill Processing...</span>
            </DropdownMenuItem>

            <DropdownMenuItem @click="emit('debug')">
                <Bug class="mr-2 h-4 w-4" />
                <span>Debug</span>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
