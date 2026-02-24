<script lang="ts" setup>
import { AppLayout, useAppLayout } from "@/layouts/app";
import { Head } from "@inertiajs/vue3";
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";

defineOptions({
    layout: AppLayout,
});

const props = defineProps<{
    requests_today: number;
    requests_by_endpoint: { endpoint: string; count: number }[];
    requests_by_hour: { hour: string; count: number }[];
    recent_requests: {
        id: number;
        method: string;
        endpoint: string;
        status_code: number | null;
        duration_ms: number;
        source: string;
        created_at: string;
    }[];
}>();

const { setPageBreadcrumbs } = useAppLayout();

setPageBreadcrumbs([
    { text: "Shopee", url: "/shopee/settings" },
    { text: "Debug" },
]);
</script>

<template>
    <Head title="API Debug" />

    <div class="p-4 space-y-4">
        <Card>
            <CardHeader>
                <CardTitle>Requests Today</CardTitle>
            </CardHeader>
            <CardContent>
                <p class="text-3xl font-bold">{{ requests_today }}</p>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Requests by Endpoint</CardTitle>
            </CardHeader>
            <CardContent>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="pb-2 font-medium">Endpoint</th>
                            <th class="pb-2 font-medium text-right">Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in requests_by_endpoint"
                            :key="row.endpoint"
                            class="border-b last:border-0"
                        >
                            <td class="py-2 font-mono text-xs">{{ row.endpoint }}</td>
                            <td class="py-2 text-right">{{ row.count }}</td>
                        </tr>
                        <tr v-if="!requests_by_endpoint.length">
                            <td colspan="2" class="py-4 text-center text-muted-foreground">
                                No requests logged yet.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Requests by Hour (Last 24h)</CardTitle>
            </CardHeader>
            <CardContent>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="pb-2 font-medium">Hour</th>
                            <th class="pb-2 font-medium text-right">Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in requests_by_hour"
                            :key="row.hour"
                            class="border-b last:border-0"
                        >
                            <td class="py-2 font-mono text-xs">{{ row.hour }}</td>
                            <td class="py-2 text-right">{{ row.count }}</td>
                        </tr>
                        <tr v-if="!requests_by_hour.length">
                            <td colspan="2" class="py-4 text-center text-muted-foreground">
                                No requests in the last 24 hours.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Recent Requests (Last 50)</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left">
                                <th class="pb-2 font-medium">Endpoint</th>
                                <th class="pb-2 font-medium">Method</th>
                                <th class="pb-2 font-medium">Source</th>
                                <th class="pb-2 font-medium text-right">Status</th>
                                <th class="pb-2 font-medium text-right">Duration</th>
                                <th class="pb-2 font-medium text-right">Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="req in recent_requests"
                                :key="req.id"
                                class="border-b last:border-0"
                            >
                                <td class="py-2 font-mono text-xs">{{ req.endpoint }}</td>
                                <td class="py-2">{{ req.method }}</td>
                                <td class="py-2 uppercase text-xs">{{ req.source }}</td>
                                <td class="py-2 text-right">
                                    <span
                                        :class="{
                                            'text-green-600': req.status_code && req.status_code < 400,
                                            'text-red-600': req.status_code && req.status_code >= 400,
                                        }"
                                    >
                                        {{ req.status_code ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-2 text-right">{{ req.duration_ms }}ms</td>
                                <td class="py-2 text-right text-xs text-muted-foreground">
                                    {{ new Date(req.created_at).toLocaleString() }}
                                </td>
                            </tr>
                            <tr v-if="!recent_requests.length">
                                <td colspan="6" class="py-4 text-center text-muted-foreground">
                                    No requests logged yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
