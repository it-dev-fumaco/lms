<script lang="ts" setup>
import { Button, buttonVariants } from "@/components/ui/button";
import { AppLayout } from "@/layouts/app";
import { Link } from "@inertiajs/vue3";
import { cn } from "@/lib/utils";
import AutoConfirmationToggleSection from "./__components__/AutomaticConfirmationToggleSection.vue";

defineOptions({
    layout: AppLayout,
});

defineProps<{
    authorizationLink: string;
}>();
</script>

<template>
    <div class="p-4">
        <section>
            <a
                :href="authorizationLink"
                :class="cn(buttonVariants(), 'bg-[#EE4D2D]')"
            >
                Link Shopee
            </a>

            <Link href="/shopee/orders"> Orders </Link>
        </section>

        <AutoConfirmationToggleSection class="mt-8" />
    </div>
</template>
