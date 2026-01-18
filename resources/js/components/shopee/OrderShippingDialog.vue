<script lang="ts" setup>
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetDescription,
} from "@/components/ui/sheet";
import { useOrderActions } from "./OrderActionsProvider.vue";
import { computed, ref, watch } from "vue";
import { Button, SubmitButton } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import { Form } from "@inertiajs/vue3";
import OrderRow from "./OrderRow.vue";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";

const { order, action, closeDialog } = useOrderActions();

const isOpen = computed({
    get: () => action.value === "ship" && Boolean(order.value),
    set: (value) => closeDialog(),
});

const formAction = computed(() => {
    if (!order.value) {
        return "";
    }

    return `/shopee/orders/${order.value.order_sn}/ship`;
});

const shippingParameters = ref<any>(null);
const isFetching = ref(true);
const isSubmitting = ref(false);
const selectedAddressId = ref<string | null>(null);
const selectedPickupTimeId = ref<string | null>(null);

const selectedAddress = computed(() => {
    if (!shippingParameters.value?.pickup?.address_list) return null;
    return shippingParameters.value.pickup.address_list.find(
        (addr: any) => addr.address_id === selectedAddressId.value,
    );
});

const timeSlots = computed(() => {
    return selectedAddress.value?.time_slot_list || [];
});

watch(
    () => order.value,
    async ($order) => {
        if (action.value !== "ship") {
            return;
        }

        if (!$order) {
            return;
        }

        isFetching.value = true;
        selectedAddressId.value = null;
        selectedPickupTimeId.value = null;

        try {
            const response = await fetch(
                `/shopee/orders/${$order.order_sn}/shipping-parameters`,
            );
            const data = await response.json();
            shippingParameters.value = data;

            if (data.pickup?.address_list?.[0]) {
                selectedAddressId.value =
                    data.pickup.address_list[0].address_id;
            }

            if (timeSlots.value?.[0]) {
                selectedPickupTimeId.value = timeSlots.value[0].pickup_time_id;
            }
        } catch (error) {
            console.error("Failed to fetch shipping parameters:", error);
        } finally {
            isFetching.value = false;
        }
    },
);
</script>

<template>
    <Sheet v-model:open="isOpen">
        <SheetContent
            class="sm:max-w-[600px]"
            @interact-outside="(e: Event) => isSubmitting && e.preventDefault()"
            @escape-keydown="(e: Event) => isSubmitting && e.preventDefault()"
        >
            <SheetHeader>
                <SheetTitle> Ship order {{ order?.order_sn }} </SheetTitle>
                <SheetDescription>
                    When an order is shipped, it will
                    <strong>update the status in ERPNext</strong> and in
                    <strong>Shopee</strong>.
                </SheetDescription>
            </SheetHeader>

            <template v-if="!order">
                <Skeleton class="h-32 rounded" />
            </template>

            <template v-else-if="isFetching">
                <Skeleton class="h-32 rounded" />
            </template>

            <template v-else>
                <OrderRow :order without-actions />

                <div class="space-y-4 mt-6">
                    <div>
                        <label class="text-sm font-medium">Address</label>

                        <Select v-model="selectedAddressId">
                            <SelectTrigger>
                                <SelectValue placeholder="Select address" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="address in shippingParameters?.pickup
                                        ?.address_list"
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

                    <div v-if="timeSlots.length > 0">
                        <label class="text-sm font-medium">Pick up time</label>
                        <Select v-model="selectedPickupTimeId">
                            <SelectTrigger>
                                <SelectValue placeholder="Select pickup time" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="timeslot in timeSlots"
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

                    <div v-else class="text-sm text-gray-500">
                        Select an address to show available timeslots.
                    </div>
                </div>
            </template>

            <div class="flex justify-end gap-3 mt-4">
                <Button
                    type="button"
                    variant="secondary"
                    :disabled="isSubmitting"
                    @click.prevent="closeDialog"
                >
                    Cancel
                </Button>

                <Form
                    :action="formAction"
                    method="POST"
                    @start="isSubmitting = true"
                    @finish="isSubmitting = false"
                    @success="closeDialog"
                    #default="{ processing }"
                >
                    <input
                        type="hidden"
                        name="address_id"
                        :value="selectedAddressId"
                    />
                    <input
                        type="hidden"
                        name="pickup_time_id"
                        :value="selectedPickupTimeId"
                    />

                    <SubmitButton type="submit" :processing="processing">
                        Ship it
                    </SubmitButton>
                </Form>
            </div>
        </SheetContent>
    </Sheet>
</template>
