<script setup lang="ts">
import { Button } from ".";
import { LoaderCircle } from "lucide-vue-next";

withDefaults(
    defineProps<{
        disabled?: boolean;
        processing?: boolean;
    }>(),
    {
        processing: false,
    },
);
</script>

<template>
    <Button type="submit" :disabled="processing || disabled">
        <LoaderCircle v-if="processing" class="size-4 animate-spin" />

        <slot />
    </Button>
</template>
