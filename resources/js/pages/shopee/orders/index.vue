<script lang="ts" setup>
import { Button, buttonVariants } from "@/components/ui/button";
import { AppLayout, useAppLayout } from "@/layouts/app";
import { computed, onMounted, reactive, ref, watch } from "vue";
import OrderRow from "@/components/shopee/OrderRow.vue";
import OrderActionsProvider from "@/components/shopee/OrderActionsProvider.vue";
import { Deferred } from "@inertiajs/vue3";
import { Skeleton } from "@/components/ui/skeleton";
import { Link, Head } from "@inertiajs/vue3";
import { cn } from "@/lib/utils";
import { Badge } from "@/components/ui/badge";
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetDescription,
} from "@/components/ui/sheet";
import { Printer, Loader2, FileCheck, CircleAlert } from "lucide-vue-next";

defineOptions({
    layout: AppLayout,
});

const $props = defineProps<{
    status?: string;
    cursor?: string;
    paginated_orders?: {
        orders: App.Shopee.Data.OrderData[];
        more: boolean;
        next_cursor: string;
    };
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

const counts = reactive<Record<string, number | null>>({});

onMounted(() => {
    statuses.value.forEach(async ({ value }) => {
        try {
            const response = await fetch(`/api/shopee/orders-count?status=${value}`);
            const data = await response.json();
            counts[value] = data.count;
        } catch {
            counts[value] = null;
        }
    });
});

const isFirstPage = computed(() => !$props.cursor);

const nextPageUrl = computed(() => {
    if (!$props.paginated_orders?.more) return null;

    const params = new URLSearchParams();
    if ($props.status) params.set("status", $props.status);
    params.set("cursor", $props.paginated_orders.next_cursor);

    return `?${params.toString()}`;
});

const firstPageUrl = computed(() => {
    const params = new URLSearchParams();
    if ($props.status) params.set("status", $props.status);

    return `?${params.toString()}`;
});

// --- Bulk selection ---

const showBulkSelect = computed(() =>
    ["shipped", "completed"].includes($props.status ?? ""),
);

const selectedOrders = ref(new Set<string>());

watch(
    [() => $props.status, () => $props.cursor],
    () => { selectedOrders.value = new Set(); },
);

const toggleOrder = (orderSn: string) => {
    const next = new Set(selectedOrders.value);
    if (next.has(orderSn)) {
        next.delete(orderSn);
    } else {
        next.add(orderSn);
    }
    selectedOrders.value = next;
};

const allSelected = computed(() => {
    const orders = $props.paginated_orders?.orders ?? [];
    return orders.length > 0 && orders.every((o) => selectedOrders.value.has(o.order_sn));
});

const toggleAll = () => {
    const orders = $props.paginated_orders?.orders ?? [];
    if (allSelected.value) {
        selectedOrders.value = new Set();
    } else {
        selectedOrders.value = new Set(orders.map((o) => o.order_sn));
    }
};

// --- Mass waybill dialog ---

const showWaybillDialog = ref(false);
const waybillLoading = ref(false);
const waybillDownloading = ref(false);
const waybillResult = ref<{
    ready: string[];
    processing: string[];
    triggered: string[];
} | null>(null);
const waybillError = ref<string | null>(null);
const downloadSummary = ref<string | null>(null);

function getCsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : "";
}

const openWaybillDialog = async () => {
    showWaybillDialog.value = true;
    waybillLoading.value = true;
    waybillResult.value = null;
    waybillError.value = null;
    downloadSummary.value = null;

    try {
        const response = await fetch("/shopee/mass-waybill", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-XSRF-TOKEN": getCsrfToken(),
            },
            body: JSON.stringify({
                order_sns: Array.from(selectedOrders.value),
            }),
        });

        if (!response.ok) {
            throw new Error("Failed to check waybill status");
        }

        waybillResult.value = await response.json();
    } catch (e: any) {
        waybillError.value = e.message ?? "Something went wrong";
    } finally {
        waybillLoading.value = false;
    }
};

const downloadWaybills = async () => {
    if (!waybillResult.value?.ready.length) return;

    waybillDownloading.value = true;

    try {
        const response = await fetch("/shopee/mass-waybill/download", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/pdf",
                "X-XSRF-TOKEN": getCsrfToken(),
            },
            body: JSON.stringify({
                order_sns: waybillResult.value.ready,
            }),
        });

        if (!response.ok) {
            const data = await response.json().catch(() => null);
            throw new Error(data?.message ?? "Failed to download waybills");
        }

        const blob = await response.blob();
        const url = URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = url;
        a.target = "_blank";
        a.rel = "noopener";
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(() => URL.revokeObjectURL(url), 10000);

        const ready = waybillResult.value.ready.length;
        const processing = waybillResult.value.processing.length;
        const triggered = waybillResult.value.triggered.length;

        const parts: string[] = [`Downloaded ${ready}`];
        if (processing > 0) parts.push(`${processing} still processing`);
        if (triggered > 0) parts.push(`${triggered} creation triggered`);

        downloadSummary.value = parts.join(". ") + ".";
    } catch (e: any) {
        waybillError.value = e.message ?? "Download failed";
    } finally {
        waybillDownloading.value = false;
    }
};
</script>

<template>
    <Head title="Orders" />

    <OrderActionsProvider>
        <div class="p-4">
            <div class="flex flex-wrap gap-1 mb-4">
                <Link
                    :href="`?status=${$status.value}`"
                    preserve-state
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
                    <Badge
                        v-if="counts[$status.value] != null"
                        variant="secondary"
                        :class="cn(
                            'ml-1 rounded-full px-1.5 py-0 text-[10px] min-w-[1.25rem] justify-center',
                            $status.value === status && 'bg-foreground text-background',
                        )"
                    >
                        {{ counts[$status.value] }}
                    </Badge>
                </Link>
            </div>

            <Deferred data="paginated_orders">
                <template #fallback>
                    <div class="space-y-4">
                        <Skeleton class="h-32 bg-gray-200 rounded" />
                        <Skeleton class="h-32 bg-gray-200 rounded" />
                        <Skeleton class="h-32 bg-gray-200 rounded" />
                    </div>
                </template>

                <div v-if="showBulkSelect && paginated_orders?.orders?.length" class="flex items-center gap-3 mb-4">
                    <label class="flex items-center gap-2 text-sm cursor-pointer">
                        <input
                            type="checkbox"
                            class="h-4 w-4 rounded border-gray-300"
                            :checked="allSelected"
                            @change="toggleAll"
                        />
                        Select all
                    </label>

                    <Button
                        v-if="selectedOrders.size > 0"
                        size="sm"
                        @click="openWaybillDialog"
                    >
                        <Printer class="h-4 w-4 mr-1.5" />
                        Print Waybills ({{ selectedOrders.size }})
                    </Button>
                </div>

                <div class="space-y-4">
                    <div
                        v-for="order in paginated_orders?.orders"
                        :key="order.order_sn"
                        class="flex gap-3 items-start"
                    >
                        <input
                            v-if="showBulkSelect"
                            type="checkbox"
                            class="h-4 w-4 mt-4 rounded border-gray-300 shrink-0"
                            :checked="selectedOrders.has(order.order_sn)"
                            @change="toggleOrder(order.order_sn)"
                        />
                        <OrderRow
                            :order="order"
                            class="flex-1 min-w-0"
                        />
                    </div>

                    <div
                        v-if="!paginated_orders?.orders?.length"
                        class="text-center text-muted-foreground py-8"
                    >
                        No orders found.
                    </div>

                    <div
                        v-if="paginated_orders?.orders?.length"
                        class="flex items-center justify-between pt-4"
                    >
                        <Button
                            as-child
                            variant="outline"
                            size="sm"
                            v-if="!isFirstPage"
                        >
                            <Link :href="firstPageUrl" preserve-state>First page</Link>
                        </Button>
                        <span v-else />

                        <Button
                            as-child
                            variant="outline"
                            size="sm"
                            v-if="nextPageUrl"
                        >
                            <Link :href="nextPageUrl" preserve-state>Next page</Link>
                        </Button>
                    </div>
                </div>
            </Deferred>
        </div>

        <!-- Mass Waybill Dialog -->
        <Sheet v-model:open="showWaybillDialog">
            <SheetContent class="sm:max-w-[480px]">
                <SheetHeader>
                    <SheetTitle>Print Waybills</SheetTitle>
                    <SheetDescription>
                        Download merged waybills for selected orders.
                    </SheetDescription>
                </SheetHeader>

                <div class="mt-4 space-y-4">
                    <div v-if="waybillLoading" class="space-y-3">
                        <Skeleton class="h-6 w-48 rounded" />
                        <Skeleton class="h-6 w-36 rounded" />
                        <Skeleton class="h-6 w-40 rounded" />
                    </div>

                    <div v-else-if="waybillError" class="text-sm text-destructive">
                        {{ waybillError }}
                    </div>

                    <template v-else-if="waybillResult">
                        <div class="space-y-2 text-sm">
                            <div v-if="waybillResult.ready.length" class="flex items-center gap-2 text-green-600">
                                <FileCheck class="h-4 w-4" />
                                <span>{{ waybillResult.ready.length }} ready to download</span>
                            </div>
                            <div v-if="waybillResult.processing.length" class="flex items-center gap-2 text-muted-foreground">
                                <Loader2 class="h-4 w-4 animate-spin" />
                                <span>{{ waybillResult.processing.length }} still processing</span>
                            </div>
                            <div v-if="waybillResult.triggered.length" class="flex items-center gap-2 text-amber-600">
                                <CircleAlert class="h-4 w-4" />
                                <span>{{ waybillResult.triggered.length }} creation triggered</span>
                            </div>
                        </div>

                        <div v-if="downloadSummary" class="rounded-md bg-muted p-3 text-sm">
                            {{ downloadSummary }}
                        </div>

                        <div class="flex justify-end gap-3 pt-2">
                            <Button
                                variant="secondary"
                                @click="showWaybillDialog = false"
                            >
                                Close
                            </Button>
                            <Button
                                :disabled="!waybillResult.ready.length || waybillDownloading"
                                @click="downloadWaybills"
                            >
                                <Loader2 v-if="waybillDownloading" class="h-4 w-4 mr-1.5 animate-spin" />
                                Download ({{ waybillResult.ready.length }})
                            </Button>
                        </div>
                    </template>
                </div>
            </SheetContent>
        </Sheet>
    </OrderActionsProvider>
</template>
