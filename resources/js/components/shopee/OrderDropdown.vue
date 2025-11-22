<script setup lang="ts">
import { MoreVertical, CheckCircle2, Truck } from "lucide-vue-next";
import { Button } from "@/components/ui/button";
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";

const props = defineProps<{
    order: App.Shopee.Data.OrderData;
}>();

const handleConfirmOrderClick = () => {};

const handleShipOrderClick = () => {};
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button variant="ghost" size="icon-sm">
                <MoreVertical class="h-4 w-4" />
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
            <DropdownMenuItem @click="handleConfirmOrderClick">
                <CheckCircle2 class="mr-2 h-4 w-4" />
                <span>Confirm Order</span>
            </DropdownMenuItem>
            <DropdownMenuItem @click="handleShipOrderClick">
                <Truck class="mr-2 h-4 w-4" />
                <span>Ship Order</span>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
