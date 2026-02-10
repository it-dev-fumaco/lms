<script setup lang="ts">
import {
    MoreVertical,
    CheckCircle2,
    Truck,
    Printer,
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

const props = defineProps<{
    order: App.Shopee.Data.OrderData;
    shippingDocumentStatus?: string | null;
}>();

const emit = defineEmits<{
    debug: [];
}>();

const { openConfirmOrderDialog, openShipOrderDialog } = useOrderActions();

const handleConfirmOrderClick = () => openConfirmOrderDialog(props.order);
const handleShipOrderClick = () => openShipOrderDialog(props.order);
const handlePrintWaybillClick = () => {
    window.open(`/shopee/orders/${props.order.order_sn}/waybill`, "_blank");
};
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
                @click="handlePrintWaybillClick"
                v-if="['PROCESSED', 'SHIPPED'].includes(order.order_status)"
                :disabled="shippingDocumentStatus !== 'READY'"
            >
                {{ shippingDocumentStatus }}
                <Printer class="mr-2 h-4 w-4" />
                <span>Print Waybill</span>
            </DropdownMenuItem>

            <DropdownMenuItem @click="emit('debug')">
                <Bug class="mr-2 h-4 w-4" />
                <span>Debug</span>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
