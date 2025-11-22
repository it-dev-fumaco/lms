<script lang="ts">
import { inject, provide, type Ref } from "vue";

type OrderAction = "ship" | "confirm";

type OrderActionsParams = {
    order: Ref<App.Shopee.Data.OrderData | null>;
    action: Ref<null | OrderAction>;

    closeDialog(): void;
    openConfirmOrderDialog(order: App.Shopee.Data.OrderData): void;
    openShipOrderDialog(order: App.Shopee.Data.OrderData): void;
};

export const OrderActionsContextKey = Symbol("Order");

export const useOrderActions = (): OrderActionsParams => {
    return inject<OrderActionsParams>(OrderActionsContextKey)!;
};

export const provideOrderActions = (params: OrderActionsParams) => {
    provide(OrderActionsContextKey, params);
};
</script>

<script setup lang="ts">
import { ref } from "vue";
import OrderConfirmationDialog from "./OrderConfirmationDialog.vue";
import OrderShippingDialog from "./OrderShippingDialog.vue";

const order = ref<App.Shopee.Data.OrderData | null>(null);
const action = ref<null | OrderAction>(null);

provideOrderActions({
    order,
    action,

    closeDialog() {
        order.value = null;
        action.value = null;
    },

    openConfirmOrderDialog: ($order) => {
        order.value = $order;
        action.value = "confirm";
    },

    openShipOrderDialog: ($order) => {
        order.value = $order;

        action.value = "ship";
    },
});
</script>

<template>
    <slot />

    <OrderConfirmationDialog />
    <OrderShippingDialog />
</template>
