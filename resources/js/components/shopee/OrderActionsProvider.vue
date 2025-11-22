<script lang="ts">
import { inject, provide, type Ref } from "vue";

type OrderAction = "ship" | "confirm";

type OrderActionsParams = {
    order: Ref<App.Shopee.Data.OrderData | null>;
    action: Ref<null | OrderAction>;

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

const order = ref<App.Shopee.Data.OrderData | null>(null);
const action = ref<null | OrderAction>(null);

provideOrderActions({
    order,
    action,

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

    <pre>{{ JSON.stringify(order, null, 2) }}</pre>
</template>
