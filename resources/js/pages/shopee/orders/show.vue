<script lang="ts" setup>
import { AppLayout, useAppLayout } from "@/layouts/app";
import { Head, Link } from "@inertiajs/vue3";
import OrderRow from "@/components/shopee/OrderRow.vue";
import OrderActionsProvider from "@/components/shopee/OrderActionsProvider.vue";
import { Button } from "@/components/ui/button";
import { ExternalLink, ArrowLeft } from "lucide-vue-next";

defineOptions({
    layout: AppLayout,
});

const props = defineProps<{
    order: App.Shopee.Data.OrderData;
    statusChange: { status: string } | null;
    erpDocuments: {
        salesOrder: string | null;
        deliveryNote: string | null;
        packingSlip: string | null;
        salesInvoice: string | null;
    } | null;
}>();

const { setPageBreadcrumbs } = useAppLayout();

setPageBreadcrumbs([
    { text: "Shopee", url: "/shopee/settings" },
    { text: "Orders", url: "/shopee/orders" },
    {
        text: props.order.order_sn,
        url: `/shopee/orders/${props.order.order_sn}`,
    },
]);

const erpBaseUrl = import.meta.env.VITE_ERP_URL || "";
</script>

<template>
    <Head :title="`Order ${order.order_sn}`" />

    <OrderActionsProvider>
        <div class="p-4">
            <div class="mb-4">
                <Link
                    href="/shopee/orders"
                    class="inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Back to Orders
                </Link>
            </div>

            <OrderRow :order="order" />

            <div class="mt-6 border rounded-xl p-6" v-if="erpDocuments">
                <h3 class="font-semibold mb-4">ERP Documents</h3>

                <div class="grid grid-cols-2 @2xl/app:grid-cols-4 gap-4">
                    <div>
                        <div class="text-muted-foreground text-sm font-medium">
                            Sales Order
                        </div>
                        <a
                            v-if="erpDocuments.salesOrder"
                            :href="`${erpBaseUrl}/app/sales-order/${erpDocuments.salesOrder}`"
                            target="_blank"
                            class="inline-flex items-center gap-1 text-blue-600 hover:underline"
                        >
                            {{ erpDocuments.salesOrder }}
                            <ExternalLink class="h-3 w-3" />
                        </a>
                        <span v-else class="text-muted-foreground">-</span>
                    </div>

                    <div>
                        <div class="text-muted-foreground text-sm font-medium">
                            Delivery Note
                        </div>
                        <a
                            v-if="erpDocuments.deliveryNote"
                            :href="`${erpBaseUrl}/app/delivery-note/${erpDocuments.deliveryNote}`"
                            target="_blank"
                            class="inline-flex items-center gap-1 text-blue-600 hover:underline"
                        >
                            {{ erpDocuments.deliveryNote }}
                            <ExternalLink class="h-3 w-3" />
                        </a>
                        <span v-else class="text-muted-foreground">-</span>
                    </div>

                    <div>
                        <div class="text-muted-foreground text-sm font-medium">
                            Packing Slip
                        </div>
                        <a
                            v-if="erpDocuments.packingSlip"
                            :href="`${erpBaseUrl}/app/packing-slip/${erpDocuments.packingSlip}`"
                            target="_blank"
                            class="inline-flex items-center gap-1 text-blue-600 hover:underline"
                        >
                            {{ erpDocuments.packingSlip }}
                            <ExternalLink class="h-3 w-3" />
                        </a>
                        <span v-else class="text-muted-foreground">-</span>
                    </div>

                    <div>
                        <div class="text-muted-foreground text-sm font-medium">
                            Sales Invoice
                        </div>
                        <a
                            v-if="erpDocuments.salesInvoice"
                            :href="`${erpBaseUrl}/app/sales-invoice/${erpDocuments.salesInvoice}`"
                            target="_blank"
                            class="inline-flex items-center gap-1 text-blue-600 hover:underline"
                        >
                            {{ erpDocuments.salesInvoice }}
                            <ExternalLink class="h-3 w-3" />
                        </a>
                        <span v-else class="text-muted-foreground">-</span>
                    </div>
                </div>
            </div>

            <div
                class="mt-6 border rounded-xl p-6"
                v-if="!erpDocuments && !statusChange"
            >
                <p class="text-muted-foreground text-sm">
                    This order has not been confirmed yet. No ERP documents
                    available.
                </p>
            </div>
        </div>
    </OrderActionsProvider>
</template>
