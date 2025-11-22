<script setup lang="ts">
import { Card, CardHeader, CardContent } from "@/components/ui/card";

defineProps<{
    order: App.Shopee.Data.OrderData;
}>();
</script>

<template>
    <Card>
        <CardHeader>
            <div class="flex gap-4">
                <div>
                    <div class="text-muted-foreground text-sm font-medium">
                        Order Number
                    </div>
                    <a href="#">{{ order.order_sn }}</a>
                </div>
                <div>
                    <div class="text-muted-foreground text-sm font-medium">
                        Customer
                    </div>
                    <div>{{ order.buyer_username }}</div>
                </div>
                <div>
                    <div class="text-muted-foreground text-sm font-medium">
                        Date
                    </div>
                    <div>{{ order.create_time }}</div>
                </div>
                <div>
                    <div class="text-muted-foreground text-sm font-medium">
                        Total
                    </div>
                    <div>₱{{ order.total_amount }}</div>
                </div>
            </div>
        </CardHeader>

        <CardContent>
            <div class="space-y-4 py-2">Order Items Here</div>
        </CardContent>
    </Card>
</template>
