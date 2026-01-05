<script lang="ts" setup>
import { Switch } from "@/components/ui/switch";
import { computed } from "vue";
import { router, usePage } from "@inertiajs/vue3";

const page = usePage();

const isEnabled = computed<boolean>({
    get: () => page.props.hasAutomaticConfirmationEnabled as boolean,
    set: (value: boolean) =>
        router.put("/shopee/settings", {
            key: "shopee:auto-confirm-orders",
            value,
        }),
});
</script>

<template>
    <div
        class="px-6 py-4 border rounded-xl flex gap-12 justify-between items-center"
    >
        <div>
            <h3 class="font-semibold">Automatically confirm orders</h3>
            <p class="text-muted-foreground">
                When this is toggled, orders that we're placed in the 3 hours
                ago will automatically be confirmed and sent to ERPNext.
            </p>
        </div>

        <div class="shrink-0">
            <Switch v-model="isEnabled" />
        </div>
    </div>
</template>
