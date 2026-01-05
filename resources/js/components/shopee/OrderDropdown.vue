<script setup lang="ts">
import { MoreVertical, CheckCircle2, Truck } from "lucide-vue-next";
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
}>();

const { openConfirmOrderDialog, openShipOrderDialog } = useOrderActions();

const handleConfirmOrderClick = () => openConfirmOrderDialog(props.order);
const handleShipOrderClick = () => openShipOrderDialog(props.order);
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
                v-if="order.order_status === 'PROCESSED'"
            >
                <Truck class="mr-2 h-4 w-4" />
                <span>Ship Order</span>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
