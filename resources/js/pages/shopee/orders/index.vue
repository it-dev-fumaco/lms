<script lang="ts" setup>
import { Button, buttonVariants } from "@/components/ui/button";
import AppLayout from "@/layouts/AppLayout.vue";
import { Link } from "@inertiajs/vue3";
import { cn } from "@/lib/utils";
import OrderRow from "@/components/shopee/OrderRow.vue";

defineOptions({
    layout: AppLayout,
});

defineProps<{
    orders: App.Shopee.Data.OrderData[];
}>();
</script>

<template>
    <div class="p-4">
        <OrderRow v-for="order in orders" :key="order.orderSn" :order="order" />
    </div>
</template>
