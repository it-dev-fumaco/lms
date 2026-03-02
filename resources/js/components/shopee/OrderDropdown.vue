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
import { ref, onMounted, onUnmounted, computed } from "vue";

const props = defineProps<{
    order: App.Shopee.Data.OrderData;
}>();

const emit = defineEmits<{
    debug: [];
    "debug-api": [data: unknown];
}>();

const { openConfirmOrderDialog, openShipOrderDialog } = useOrderActions();

const page = usePage();
const isDeveloper = computed(() => (page.props as any).$app?.is_developer);

const handleConfirmOrderClick = () => openConfirmOrderDialog(props.order);
const handleShipOrderClick = () => openShipOrderDialog(props.order);
const waybillUrl = `/shopee/orders/${props.order.order_sn}/waybill`;

const hasWaybill = ref(props.order.has_waybill);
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

const debugLoading = ref(false);

async function debugApiCall(url: string, body?: Record<string, unknown>) {
    debugLoading.value = true;
    try {
        const response = await fetch(url, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: body ? JSON.stringify(body) : undefined,
        });
        const data = await response.json();
        emit("debug-api", data);
    } catch (error) {
        emit("debug-api", { error: String(error) });
    } finally {
        debugLoading.value = false;
    }
}

const debugCreateWaybill = (type: string) =>
    debugApiCall(`/api/shopee/debug/orders/${props.order.order_sn}/create-waybill`, { type });

const debugGetStatus = () =>
    debugApiCall(`/api/shopee/debug/orders/${props.order.order_sn}/get-status`);

const debugDownloadWaybill = (type: string) =>
    debugApiCall(`/api/shopee/debug/orders/${props.order.order_sn}/download-waybill`, { type });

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
                            @click="debugCreateWaybill(type.value)"
                        >
                            {{ type.label }}
                        </DropdownMenuItem>
                    </DropdownMenuSubContent>
                </DropdownMenuSub>

                <DropdownMenuItem @click="debugGetStatus">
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
                            @click="debugDownloadWaybill(type.value)"
                        >
                            {{ type.label }}
                        </DropdownMenuItem>
                    </DropdownMenuSubContent>
                </DropdownMenuSub>
            </template>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
