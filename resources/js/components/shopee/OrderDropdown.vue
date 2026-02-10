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
const waybillUrl = `/shopee/orders/${props.order.order_sn}/waybill`;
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
                v-if="['PROCESSED', 'SHIPPED'].includes(order.order_status)"
                :disabled="shippingDocumentStatus !== 'READY'"
            >
                <Printer class="mr-2 h-4 w-4" />
                <span>Print Waybill ({{ shippingDocumentStatus }})</span>
            </DropdownMenuItem>

            <DropdownMenuItem
                as="a"
                :href="`/shopee/orders/${order.order_sn}/debug/parameter`"
                target="_blank"
                v-if="['PROCESSED', 'SHIPPED'].includes(order.order_status)"
            >
                <Bug class="mr-2 h-4 w-4" />
                <span>DEBUG: Parameter</span>
            </DropdownMenuItem>

            <DropdownMenuItem
                as="a"
                :href="`/shopee/orders/${order.order_sn}/debug/status`"
                target="_blank"
                v-if="['PROCESSED', 'SHIPPED'].includes(order.order_status)"
            >
                <Bug class="mr-2 h-4 w-4" />
                <span>DEBUG: Status</span>
            </DropdownMenuItem>

            <DropdownMenuItem
                v-for="type in ['NORMAL_AIR_WAYBILL', 'THERMAL_AIR_WAYBILL', 'NORMAL_JOB_AIR_WAYBILL', 'THERMAL_JOB_AIR_WAYBILL', 'THERMAL_UNPACKAGED_LABEL']"
                :key="`print-${type}`"
                as="a"
                :href="`/shopee/orders/${order.order_sn}/debug/print?type=${type}`"
                target="_blank"
                v-if="['PROCESSED', 'SHIPPED'].includes(order.order_status)"
            >
                <Bug class="mr-2 h-4 w-4" />
                <span>DEBUG: Print ({{ type }})</span>
            </DropdownMenuItem>

            <DropdownMenuItem
                v-for="type in ['NORMAL_AIR_WAYBILL', 'THERMAL_AIR_WAYBILL', 'NORMAL_JOB_AIR_WAYBILL', 'THERMAL_JOB_AIR_WAYBILL', 'THERMAL_UNPACKAGED_LABEL']"
                :key="`download-${type}`"
                as="a"
                :href="`/shopee/orders/${order.order_sn}/debug/download?type=${type}`"
                target="_blank"
                v-if="['PROCESSED', 'SHIPPED'].includes(order.order_status)"
            >
                <Bug class="mr-2 h-4 w-4" />
                <span>DEBUG: Download ({{ type }})</span>
            </DropdownMenuItem>

            <DropdownMenuItem @click="emit('debug')">
                <Bug class="mr-2 h-4 w-4" />
                <span>Debug</span>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
