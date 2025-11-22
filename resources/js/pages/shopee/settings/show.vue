<script lang="ts" setup>
import { Button, buttonVariants } from "@/components/ui/button";
import AppLayout from "@/layouts/AppLayout.vue";
import { Link } from "@inertiajs/vue3";
import { cn } from "@/lib/utils";

defineOptions({
    layout: AppLayout,
});

defineProps<{
    authorizationLink: string;
}>();
</script>

<template>
    <div class="p-4">
        <a
            :href="authorizationLink"
            :class="cn(buttonVariants(), 'bg-[#EE4D2D]')"
        >
            Link Shopee
        </a>

        <Link href="/shopee/orders"> Orders </Link>
    </div>
</template>
