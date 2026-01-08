<script setup lang="ts">
import AppSidebar from "@/components/app-sidebar/AppSidebar.vue";
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from "@/components/ui/breadcrumb";
import { Separator } from "@/components/ui/separator";
import {
    SidebarInset,
    SidebarProvider,
    SidebarTrigger,
} from "@/components/ui/sidebar";
import { useColorMode } from "@vueuse/core";
import { Link } from "@inertiajs/vue3";
import { provideAppLayout, type AppBreadcrumb } from ".";
import { ref } from "vue";

useColorMode();

const breadcrumbs = ref<AppBreadcrumb[]>([]);

provideAppLayout({
    breadcrumbs,

    setPageBreadcrumbs($breadcrumbs) {
        breadcrumbs.value = $breadcrumbs;
    },
});
</script>

<template>
    <SidebarProvider>
        <AppSidebar />

        <SidebarInset>
            <header class="flex h-16 shrink-0 items-center gap-2 border-b">
                <div class="flex items-center gap-2 px-3">
                    <SidebarTrigger />
                    <Separator orientation="vertical" class="mr-2 h-4" />

                    <Breadcrumb>
                        <BreadcrumbList>
                            <template v-for="breadcrumb in breadcrumbs">
                                <BreadcrumbItem>
                                    <template v-if="breadcrumb.url">
                                        <BreadcrumbLink
                                            :href="breadcrumb.url"
                                            :as="Link"
                                        >
                                            {{ breadcrumb.text }}
                                        </BreadcrumbLink>
                                    </template>

                                    <template v-else>
                                        <BreadcrumbPage>
                                            {{ breadcrumb.text }}
                                        </BreadcrumbPage>
                                    </template>
                                </BreadcrumbItem>

                                <BreadcrumbSeparator class="last:hidden" />
                            </template>
                        </BreadcrumbList>
                    </Breadcrumb>
                </div>
            </header>

            <div class="@container/app">
                <slot />
            </div>
        </SidebarInset>
    </SidebarProvider>
</template>
