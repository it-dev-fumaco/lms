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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { Printer, Loader2, FileCheck, CircleAlert, Search, Truck, ClipboardCheck } from "lucide-vue-next";
import { router } from "@inertiajs/vue3";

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

// --- Search ---
const searchQuery = ref("");

const handleSearch = () => {
    const q = searchQuery.value.trim();
    if (!q) return;
    router.visit(`/shopee/orders/${q}`);
};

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
    ["ready-to-ship", "confirmed", "processed", "shipped", "completed"].includes($props.status ?? ""),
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
const waybillDownloading = ref<string | null>(null); // tracks which carrier is downloading
const waybillResult = ref<{
    ready: string[];
    processing: string[];
    triggered: string[];
} | null>(null);
const waybillError = ref<string | null>(null);
const downloadSummary = ref<string | null>(null);

// Group ready order_sns by shipping_carrier using page data
const readyByCarrier = computed(() => {
    if (!waybillResult.value?.ready.length) return {};

    const allOrders = $props.paginated_orders?.orders ?? [];
    const groups: Record<string, string[]> = {};

    for (const sn of waybillResult.value.ready) {
        const order = allOrders.find((o) => o.order_sn === sn);
        const carrier = order?.shipping_carrier || "Unknown";

        if (!groups[carrier]) groups[carrier] = [];
        groups[carrier].push(sn);
    }

    return groups;
});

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

// --- Mass confirmation dialog ---

const showConfirmDialog = ref(false);
const confirmSubmitting = ref(false);
const confirmProgress = ref(0);
const confirmTotal = ref(0);
const confirmSuccess = ref<string[]>([]);
const confirmFailed = ref<{ order_sn: string; reason: string }[]>([]);

const confirmDone = computed(() =>
    confirmSubmitting.value === false && (confirmSuccess.value.length > 0 || confirmFailed.value.length > 0),
);

const openConfirmDialog = () => {
    showConfirmDialog.value = true;
    confirmSubmitting.value = false;
    confirmProgress.value = 0;
    confirmTotal.value = 0;
    confirmSuccess.value = [];
    confirmFailed.value = [];
};

const submitMassConfirm = async () => {
    const orderSns = Array.from(selectedOrders.value);
    confirmSubmitting.value = true;
    confirmProgress.value = 0;
    confirmTotal.value = orderSns.length;
    confirmSuccess.value = [];
    confirmFailed.value = [];

    for (const orderSn of orderSns) {
        try {
            const response = await fetch("/shopee/mass-confirm", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-XSRF-TOKEN": getCsrfToken(),
                },
                body: JSON.stringify({ order_sn: orderSn }),
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.error ?? "Failed to confirm order");
            }

            confirmSuccess.value.push(orderSn);
        } catch (e: any) {
            confirmFailed.value.push({
                order_sn: orderSn,
                reason: e.message ?? "Unknown error",
            });
        }

        confirmProgress.value++;
    }

    confirmSubmitting.value = false;

    if (confirmSuccess.value.length > 0) {
        setTimeout(() => {
            router.reload();
        }, 2000);
    }
};

// --- Mass shipping dialog ---

interface ShipGroup {
    key: string;
    logistics_channel_id: number;
    product_location_id: string;
    shipping_carrier: string;
    package_list: { package_number: string }[];
    order_sns: string[];
    order_count: number;
    parameters: any;
    error: string | null;
    // Local UI state
    selectedAddressId: number | null;
    selectedPickupTimeId: string | null;
}

const showShipDialog = ref(false);
const shipLoading = ref(false);
const shipSubmitting = ref(false);
const shipGroups = ref<ShipGroup[]>([]);
const shipError = ref<string | null>(null);
const shipResult = ref<{
    success_list: any[];
    fail_list: any[];
    shipped_orders: string[];
} | null>(null);

const totalPackageCount = computed(() =>
    shipGroups.value.reduce((sum, g) => sum + g.package_list.length, 0),
);

const getAddressList = (group: ShipGroup) => {
    return group.parameters?.pickup?.address_list ?? [];
};

const getSelectedAddress = (group: ShipGroup) => {
    return getAddressList(group).find(
        (addr: any) => addr.address_id === group.selectedAddressId,
    );
};

const getTimeSlots = (group: ShipGroup) => {
    return getSelectedAddress(group)?.time_slot_list ?? [];
};

const onAddressChange = (group: ShipGroup) => {
    const slots = getTimeSlots(group);
    group.selectedPickupTimeId = slots[0]?.pickup_time_id ?? null;
};

const openShipDialog = async () => {
    showShipDialog.value = true;
    shipLoading.value = true;
    shipGroups.value = [];
    shipError.value = null;
    shipResult.value = null;

    try {
        const response = await fetch("/shopee/mass-ship/parameters", {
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

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.error ?? "Failed to fetch shipping parameters");
        }

        shipGroups.value = (data.groups ?? []).map((g: any) => {
            const addressList = g.parameters?.pickup?.address_list ?? [];
            const firstAddress = addressList[0] ?? null;
            const firstSlot = firstAddress?.time_slot_list?.[0] ?? null;

            return {
                ...g,
                selectedAddressId: firstAddress?.address_id ?? null,
                selectedPickupTimeId: firstSlot?.pickup_time_id ?? null,
            };
        });
    } catch (e: any) {
        shipError.value = e.message ?? "Something went wrong";
    } finally {
        shipLoading.value = false;
    }
};

const submitMassShip = async () => {
    shipSubmitting.value = true;
    shipError.value = null;
    shipResult.value = null;

    try {
        const groups = shipGroups.value.map((group) => {
            const result: any = {
                package_list: group.package_list,
                order_sns: group.order_sns,
                shipping_carrier: group.shipping_carrier,
            };

            // Always include pickup if we have an address selected
            if (group.selectedAddressId) {
                result.pickup = {
                    address_id: group.selectedAddressId,
                    pickup_time_id: group.selectedPickupTimeId ?? "",
                };
            }

            return result;
        });

        const response = await fetch("/shopee/mass-ship", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-XSRF-TOKEN": getCsrfToken(),
            },
            body: JSON.stringify({ groups }),
        });

        const data = await response.json();

        if (!response.ok && !data.success_list) {
            throw new Error(data.error ?? "Failed to ship orders");
        }

        shipResult.value = data;

        if (data.shipped_orders?.length > 0) {
            setTimeout(() => {
                router.reload();
            }, 2000);
        }
    } catch (e: any) {
        shipError.value = e.message ?? "Something went wrong";
    } finally {
        shipSubmitting.value = false;
    }
};

const downloadWaybills = async (carrier: string, orderSns: string[]) => {
    if (!orderSns.length) return;

    waybillDownloading.value = carrier;

    try {
        const response = await fetch("/shopee/mass-waybill/download", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/pdf",
                "X-XSRF-TOKEN": getCsrfToken(),
            },
            body: JSON.stringify({ order_sns: orderSns }),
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

        const processing = waybillResult.value?.processing.length ?? 0;
        const triggered = waybillResult.value?.triggered.length ?? 0;

        const parts: string[] = [`Downloaded ${orderSns.length} (${carrier})`];
        if (processing > 0) parts.push(`${processing} still processing`);
        if (triggered > 0) parts.push(`${triggered} creation triggered`);

        downloadSummary.value = parts.join(". ") + ".";
    } catch (e: any) {
        waybillError.value = e.message ?? "Download failed";
    } finally {
        waybillDownloading.value = null;
    }
};
</script>

<template>
    <Head title="Orders" />

    <OrderActionsProvider>
        <div class="p-4">
            <form @submit.prevent="handleSearch" class="flex gap-2 mb-4">
                <div class="relative flex-1 max-w-sm">
                    <Search class="absolute left-2.5 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search by order number..."
                        class="w-full rounded-md border border-input bg-background px-3 py-2 pl-9 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    />
                </div>
                <Button size="sm" type="submit" :disabled="!searchQuery.trim()">
                    Search
                </Button>
            </form>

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
                        v-if="selectedOrders.size > 0 && status === 'ready-to-ship'"
                        size="sm"
                        @click="openConfirmDialog"
                    >
                        <ClipboardCheck class="h-4 w-4 mr-1.5" />
                        Confirm Orders ({{ selectedOrders.size }})
                    </Button>

                    <Button
                        v-if="selectedOrders.size > 0 && status === 'confirmed'"
                        size="sm"
                        @click="openShipDialog"
                    >
                        <Truck class="h-4 w-4 mr-1.5" />
                        Ship Orders ({{ selectedOrders.size }})
                    </Button>

                    <Button
                        v-if="selectedOrders.size > 0 && ['processed', 'shipped', 'completed'].includes(status ?? '')"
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

                        <div class="flex flex-wrap justify-end gap-3 pt-2">
                            <Button
                                variant="secondary"
                                @click="showWaybillDialog = false"
                            >
                                Close
                            </Button>
                            <Button
                                v-for="(sns, carrier) in readyByCarrier"
                                :key="carrier"
                                :disabled="waybillDownloading !== null"
                                @click="downloadWaybills(carrier as string, sns)"
                            >
                                <Loader2 v-if="waybillDownloading === carrier" class="h-4 w-4 mr-1.5 animate-spin" />
                                Download {{ carrier }} ({{ sns.length }})
                            </Button>
                        </div>
                    </template>
                </div>
            </SheetContent>
        </Sheet>
        <!-- Mass Confirmation Dialog -->
        <Sheet v-model:open="showConfirmDialog">
            <SheetContent class="sm:max-w-[480px]">
                <SheetHeader>
                    <SheetTitle>Confirm Orders</SheetTitle>
                    <SheetDescription>
                        This will generate a <strong>Sales Order</strong> and a
                        <strong>Draft Delivery Receipt</strong> in ERPNext for
                        each selected order.
                    </SheetDescription>
                </SheetHeader>

                <div class="mt-4 space-y-4">
                    <!-- Progress / Results -->
                    <template v-if="confirmSubmitting || confirmDone">
                        <div class="space-y-3">
                            <!-- Progress bar -->
                            <div class="space-y-1.5">
                                <div class="flex justify-between text-xs text-muted-foreground">
                                    <span>{{ confirmProgress }} / {{ confirmTotal }}</span>
                                    <span v-if="confirmSubmitting">Processing...</span>
                                    <span v-else>Done</span>
                                </div>
                                <div class="h-2 rounded-full bg-muted overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-primary transition-all duration-300"
                                        :style="{ width: confirmTotal ? `${(confirmProgress / confirmTotal) * 100}%` : '0%' }"
                                    />
                                </div>
                            </div>

                            <div class="space-y-2 text-sm">
                                <div v-if="confirmSuccess.length" class="flex items-center gap-2 text-green-600">
                                    <FileCheck class="h-4 w-4" />
                                    <span>{{ confirmSuccess.length }} confirmed</span>
                                </div>
                                <div v-if="confirmFailed.length" class="space-y-1">
                                    <div class="flex items-center gap-2 text-destructive">
                                        <CircleAlert class="h-4 w-4" />
                                        <span>{{ confirmFailed.length }} failed</span>
                                    </div>
                                    <ul class="ml-6 text-xs text-muted-foreground space-y-0.5">
                                        <li v-for="fail in confirmFailed" :key="fail.order_sn">
                                            {{ fail.order_sn }}: {{ fail.reason }}
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <div v-if="confirmDone" class="flex justify-end gap-3 pt-2">
                            <Button variant="secondary" @click="showConfirmDialog = false">
                                Close
                            </Button>
                        </div>
                    </template>

                    <!-- Initial state -->
                    <template v-else>
                        <div class="text-sm text-muted-foreground">
                            {{ selectedOrders.size }} orders will be confirmed.
                        </div>

                        <div class="flex justify-end gap-3 pt-2">
                            <Button
                                variant="secondary"
                                @click="showConfirmDialog = false"
                            >
                                Cancel
                            </Button>
                            <Button @click="submitMassConfirm">
                                Confirm {{ selectedOrders.size }} orders
                            </Button>
                        </div>
                    </template>
                </div>
            </SheetContent>
        </Sheet>

        <!-- Mass Shipping Dialog -->
        <Sheet v-model:open="showShipDialog">
            <SheetContent class="sm:max-w-[520px] overflow-y-auto">
                <SheetHeader>
                    <SheetTitle>Ship Orders</SheetTitle>
                    <SheetDescription>
                        Mass ship {{ selectedOrders.size }} confirmed orders.
                    </SheetDescription>
                </SheetHeader>

                <div class="mt-4 space-y-4">
                    <div v-if="shipLoading" class="space-y-3">
                        <Skeleton class="h-6 w-48 rounded" />
                        <Skeleton class="h-6 w-36 rounded" />
                    </div>

                    <div v-else-if="shipError && !shipResult" class="text-sm text-destructive">
                        {{ shipError }}
                    </div>

                    <template v-else-if="shipResult">
                        <div class="space-y-2 text-sm">
                            <div v-if="shipResult.success_list.length" class="flex items-center gap-2 text-green-600">
                                <FileCheck class="h-4 w-4" />
                                <span>{{ shipResult.shipped_orders.length }} orders shipped successfully</span>
                            </div>
                            <div v-if="shipResult.fail_list.length" class="space-y-1">
                                <div class="flex items-center gap-2 text-destructive">
                                    <CircleAlert class="h-4 w-4" />
                                    <span>{{ shipResult.fail_list.length }} packages failed</span>
                                </div>
                                <ul class="ml-6 text-xs text-muted-foreground space-y-0.5">
                                    <li v-for="fail in shipResult.fail_list" :key="fail.package_number">
                                        {{ fail.package_number }}: {{ fail.fail_reason }}
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-2">
                            <Button variant="secondary" @click="showShipDialog = false">
                                Close
                            </Button>
                        </div>
                    </template>

                    <template v-else-if="shipGroups.length">
                        <div
                            v-for="(group, index) in shipGroups"
                            :key="group.key"
                            class="rounded-lg border p-4 space-y-3"
                        >
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-sm font-medium">{{ group.shipping_carrier }}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ group.order_count }} orders, {{ group.package_list.length }} packages
                                    </div>
                                </div>
                                <Badge variant="outline" class="text-xs">
                                    {{ index + 1 }} / {{ shipGroups.length }}
                                </Badge>
                            </div>

                            <div v-if="group.error" class="text-sm text-destructive">
                                {{ group.error }}
                            </div>

                            <template v-else-if="group.parameters">
                                <div v-if="getAddressList(group).length" class="space-y-3">
                                    <div>
                                        <label class="text-xs font-medium">Pickup Address</label>
                                        <Select
                                            :model-value="group.selectedAddressId"
                                            @update:model-value="(v: any) => { group.selectedAddressId = v; onAddressChange(group); }"
                                        >
                                            <SelectTrigger class="text-xs">
                                                <SelectValue placeholder="Select address" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem
                                                    v-for="address in getAddressList(group)"
                                                    :key="address.address_id"
                                                    :value="address.address_id"
                                                >
                                                    {{ address.address_id }} -
                                                    {{ address.address }} {{ address.town }}
                                                    {{ address.city }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    <div v-if="getTimeSlots(group).length > 0">
                                        <label class="text-xs font-medium">Pickup Time</label>
                                        <Select
                                            :model-value="group.selectedPickupTimeId"
                                            @update:model-value="(v: any) => { group.selectedPickupTimeId = v; }"
                                        >
                                            <SelectTrigger class="text-xs">
                                                <SelectValue placeholder="Select pickup time" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem
                                                    v-for="timeslot in getTimeSlots(group)"
                                                    :key="timeslot.pickup_time_id"
                                                    :value="timeslot.pickup_time_id"
                                                >
                                                    {{
                                                        new Date(
                                                            timeslot.date * 1000,
                                                        ).toLocaleDateString()
                                                    }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div v-if="shipError" class="text-sm text-destructive">
                            {{ shipError }}
                        </div>

                        <div class="flex justify-end gap-3 pt-2">
                            <Button
                                variant="secondary"
                                :disabled="shipSubmitting"
                                @click="showShipDialog = false"
                            >
                                Cancel
                            </Button>
                            <Button
                                :disabled="shipSubmitting"
                                @click="submitMassShip"
                            >
                                <Loader2 v-if="shipSubmitting" class="h-4 w-4 mr-1.5 animate-spin" />
                                Ship {{ totalPackageCount }} packages
                            </Button>
                        </div>
                    </template>
                </div>
            </SheetContent>
        </Sheet>
    </OrderActionsProvider>
</template>
