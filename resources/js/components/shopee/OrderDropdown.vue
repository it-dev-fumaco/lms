<script setup lang="ts">
import {
    MoreVertical,
    CheckCircle2,
    Truck,
    Printer,
    Loader2,
    Bug,
    FileUp,
    Search,
    Download,
} from "lucide-vue-next";
import { Button } from "@/components/ui/button";
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
    DropdownMenuSeparator,
    DropdownMenuLabel,
    DropdownMenuSub,
    DropdownMenuSubTrigger,
    DropdownMenuSubContent,
} from "@/components/ui/dropdown-menu";
import { useOrderActions } from "./OrderActionsProvider.vue";
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";

const props = defineProps<{
    order: App.Shopee.Data.OrderData;
}>();

const emit = defineEmits<{
    debug: [];
}>();

const { openConfirmOrderDialog, openShipOrderDialog } = useOrderActions();

const page = usePage();
const isDeveloper = computed(() => (page.props as any).$app?.is_developer);

const handleConfirmOrderClick = () => openConfirmOrderDialog(props.order);
const handleShipOrderClick = () => openShipOrderDialog(props.order);
const waybillUrl = `/shopee/orders/${props.order.order_sn}/waybill`;

const hasWaybill = computed(() => props.order.waybill_status === "READY");
const isShippedOrProcessed = computed(() =>
    ["PROCESSED", "SHIPPED"].includes(props.order.order_status),
);

const shippingDocumentTypes = [
    { label: "Normal Air Waybill", value: "NORMAL_AIR_WAYBILL" },
    { label: "Thermal Air Waybill", value: "THERMAL_AIR_WAYBILL" },
    { label: "Normal Job Air Waybill", value: "NORMAL_JOB_AIR_WAYBILL" },
    { label: "Thermal Job Air Waybill", value: "THERMAL_JOB_AIR_WAYBILL" },
    { label: "Thermal Unpackaged Label", value: "THERMAL_UNPACKAGED_LABEL" },
];

const debugBase = `/api/shopee/debug/orders/${props.order.order_sn}`;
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

            <template v-if="isDeveloper">
                <DropdownMenuSeparator />
                <DropdownMenuLabel>Debug API</DropdownMenuLabel>

                <DropdownMenuSub>
                    <DropdownMenuSubTrigger>
                        <FileUp class="mr-2 h-4 w-4" />
                        <span>Create Waybill</span>
                    </DropdownMenuSubTrigger>
                    <DropdownMenuSubContent>
                        <DropdownMenuItem
                            v-for="type in shippingDocumentTypes"
                            :key="type.value"
                            as="a"
                            :href="`${debugBase}/create-waybill?type=${type.value}`"
                            target="_blank"
                        >
                            {{ type.label }}
                        </DropdownMenuItem>
                    </DropdownMenuSubContent>
                </DropdownMenuSub>

                <DropdownMenuItem
                    as="a"
                    :href="`${debugBase}/get-status`"
                    target="_blank"
                >
                    <Search class="mr-2 h-4 w-4" />
                    <span>Get Status</span>
                </DropdownMenuItem>

                <DropdownMenuSub>
                    <DropdownMenuSubTrigger>
                        <Download class="mr-2 h-4 w-4" />
                        <span>Download Waybill</span>
                    </DropdownMenuSubTrigger>
                    <DropdownMenuSubContent>
                        <DropdownMenuItem
                            v-for="type in shippingDocumentTypes"
                            :key="type.value"
                            as="a"
                            :href="`${debugBase}/download-waybill?type=${type.value}`"
                            target="_blank"
                        >
                            {{ type.label }}
                        </DropdownMenuItem>
                    </DropdownMenuSubContent>
                </DropdownMenuSub>
            </template>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
