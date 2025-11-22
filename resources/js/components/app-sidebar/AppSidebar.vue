<script setup lang="ts">
import type { SidebarProps } from "@/components/ui/sidebar";
import { Link } from "@inertiajs/vue3";
import { GalleryVerticalEnd, HomeIcon } from "lucide-vue-next";
import {
    Sidebar,
    SidebarContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarRail,
    SidebarFooter,
} from "@/components/ui/sidebar";
import NavMain from "./NavMain.vue";
import NavUser from "./NavUser.vue";
import Shopee from "@/components/icons/Shopee.vue";
import Lazada from "@/components/icons/Lazada.vue";
import Tiktok from "@/components/icons/Tiktok.vue";

const props = defineProps<SidebarProps>();

const user = {
    name: "Jaggy",
    email: "jaggy@example.com",
    avatar: "/avatar.png",
};

const data = {
    navMain: [
        {
            title: "Home",
            url: "/",
            icon: HomeIcon,
            isActive: true,
        },
        {
            title: "Lazada",
            url: "/lazada",
            icon: Lazada,
        },
        {
            title: "Tiktok",
            url: "/tiktok",
            icon: Tiktok,
        },
        {
            title: "Shopee",
            url: "/shopee",
            icon: Shopee,
            items: [
                {
                    title: "Orders",
                    url: "/shopee/orders",
                },
                {
                    title: "Settings",
                    url: "/shopee/settings",
                },
            ],
        },
    ],
};
</script>

<template>
    <Sidebar v-bind="props">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/">
                            <div
                                class="flex aspect-square size-8 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground"
                            >
                                <GalleryVerticalEnd class="size-4" />
                            </div>
                            <div class="flex flex-col gap-0.5 leading-none">
                                <span class="font-medium">Fumaco LMS</span>
                                <span class="">v1.0.0</span>
                            </div>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="data.navMain" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser :user="user" />
        </SidebarFooter>

        <SidebarRail />
    </Sidebar>
</template>
