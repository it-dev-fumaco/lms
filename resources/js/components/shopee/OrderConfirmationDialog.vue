<script lang="ts" setup>
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetDescription,
} from "@/components/ui/sheet";
import { useOrderActions } from "./OrderActionsProvider.vue";
import { computed } from "vue";
import { Button, SubmitButton } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import { Form } from "@inertiajs/vue3";
import OrderRow from "./OrderRow.vue";

const { order, action, closeDialog } = useOrderActions();

const isOpen = computed({
    get: () => action.value === "confirm" && Boolean(order.value),
    set: (value) => closeDialog(),
});

const formAction = computed(() => {
    if (!order.value) {
        return "";
    }

    return `/shopee/orders/${order.value.order_sn}/confirm`;
});
</script>

<template>
    <Sheet v-model:open="isOpen">
        <SheetContent class="sm:max-w-[600px]">
            <SheetHeader>
                <SheetTitle> Confirm order {{ order?.order_sn }} </SheetTitle>
                <SheetDescription>
                    When an order is confirmed, it will
                    <strong>generate a Sales Order</strong> and a
                    <strong>Draft Delivery Receipt</strong> in ERPNext.
                </SheetDescription>
            </SheetHeader>

            <template v-if="!order">
                <Skeleton class="h-32 rounded" />
            </template>

            <template v-else>
                <OrderRow :order without-actions />
            </template>

            <div class="flex justify-end gap-3 mt-4">
                <Button
                    type="button"
                    variant="secondary"
                    @click.prevent="closeDialog"
                >
                    Cancel
                </Button>

                <Form
                    :action="formAction"
                    method="POST"
                    @success="closeDialog"
                    #default="{ processing }"
                >
                    <SubmitButton type="submit" :processing="processing">
                        Confirm order
                    </SubmitButton>
                </Form>
            </div>
        </SheetContent>
    </Sheet>
</template>
