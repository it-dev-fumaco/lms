<script lang="ts" setup>
import { AppLayout, useAppLayout } from "@/layouts/app";
import { Head, router } from "@inertiajs/vue3";
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { Button, buttonVariants } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import { computed, onMounted, onUnmounted } from "vue";
import {
    VisXYContainer,
    VisLine,
    VisAxis,
    VisCrosshair,
    VisTooltip,
} from "@unovis/vue";

defineOptions({
    layout: AppLayout,
});

const props = defineProps<{
    period: string;
    page: number;
    range_start: string;
    range_end: string;
    chart: {
        labels: string[];
        http: { endpoint: string; data: number[] }[];
        cli: { endpoint: string; data: number[] }[];
    };
    requests_by_endpoint: { endpoint: string; count: number }[];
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

const periods = [
    { label: "1h", value: "1h" },
    { label: "6h", value: "6h" },
    { label: "24h", value: "24h" },
    { label: "3d", value: "3d" },
    { label: "7d", value: "7d" },
];

const COLORS = [
    "#3b82f6",
    "#ef4444",
    "#10b981",
    "#f59e0b",
    "#8b5cf6",
    "#ec4899",
    "#06b6d4",
    "#84cc16",
    "#f97316",
    "#6366f1",
];

function formatLabel(label: string): string {
    const d = new Date(label.replace(" ", "T"));
    if (props.period === "7d")
        return d.toLocaleDateString(undefined, {
            month: "short",
            day: "numeric",
        });
    if (props.period === "3d")
        return d.toLocaleDateString(undefined, {
            month: "short",
            day: "numeric",
            hour: "2-digit",
            minute: "2-digit",
        });
    return d.toLocaleTimeString(undefined, {
        hour: "2-digit",
        minute: "2-digit",
    });
}

type ChartRecord = { x: number; [key: string]: number };

function buildChartRecords(
    datasets: { endpoint: string; data: number[] }[],
): ChartRecord[] {
    return props.chart.labels.map((_, i) => {
        const record: ChartRecord = { x: i };
        datasets.forEach((ds, j) => {
            record[`y${j}`] = ds.data[i];
        });
        return record;
    });
}

function buildYAccessors(datasets: { endpoint: string; data: number[] }[]) {
    return datasets.map((_, j) => (d: ChartRecord) => d[`y${j}`]);
}

function buildColorAccessor(datasets: { endpoint: string; data: number[] }[]) {
    return (_d: ChartRecord, i: number) => COLORS[i % COLORS.length];
}

function buildCrosshairTemplate(
    datasets: { endpoint: string; data: number[] }[],
) {
    return (d: ChartRecord) => {
        const idx = Math.round(d.x);
        const label = formatLabel(props.chart.labels[idx]);
        const lines = datasets
            .map(
                (ds, j) =>
                    `<span style="color:${COLORS[j % COLORS.length]}">\u25CF</span> ${ds.endpoint}: <b>${ds.data[idx] ?? 0}</b>`,
            )
            .join("<br>");
        return `<div style="font-size:12px"><b>${label}</b><br>${lines}</div>`;
    };
}

const httpData = computed(() => buildChartRecords(props.chart.http));
const httpY = computed(() => buildYAccessors(props.chart.http));
const httpColor = computed(() => buildColorAccessor(props.chart.http));
const httpTemplate = computed(() =>
    buildCrosshairTemplate(props.chart.http),
);

const cliData = computed(() => buildChartRecords(props.chart.cli));
const cliY = computed(() => buildYAccessors(props.chart.cli));
const cliColor = computed(() => buildColorAccessor(props.chart.cli));
const cliTemplate = computed(() =>
    buildCrosshairTemplate(props.chart.cli),
);

const xAccessor = (d: ChartRecord) => d.x;
const tickFormat = (tick: number) =>
    props.chart.labels[tick] ? formatLabel(props.chart.labels[tick]) : "";

const totalRequests = computed(() =>
    props.requests_by_endpoint.reduce((sum, row) => sum + row.count, 0),
);

const httpTotal = computed(() =>
    props.chart.http.reduce(
        (sum, ds) => sum + ds.data.reduce((s, v) => s + v, 0),
        0,
    ),
);

const cliTotal = computed(() =>
    props.chart.cli.reduce(
        (sum, ds) => sum + ds.data.reduce((s, v) => s + v, 0),
        0,
    ),
);

const rangeDisplay = computed(() => {
    const start = new Date(props.range_start);
    const end = new Date(props.range_end);
    const opts: Intl.DateTimeFormatOptions = {
        month: "short",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    };
    return `${start.toLocaleDateString(undefined, opts)} — ${end.toLocaleDateString(undefined, opts)}`;
});

function navigate(period: string, page: number) {
    router.get(
        "/shopee/debug",
        { period, page },
        { preserveState: true, preserveScroll: true },
    );
}

// Poll every 30 seconds
let pollInterval: ReturnType<typeof setInterval>;

onMounted(() => {
    pollInterval = setInterval(() => {
        router.reload({ preserveScroll: true });
    }, 30_000);
});

onUnmounted(() => {
    clearInterval(pollInterval);
});
</script>

<template>
    <Head title="API Debug" />

    <div class="p-4 space-y-4">
        <!-- Period selector + navigation -->
        <Card>
            <CardContent class="pt-6">
                <div
                    class="flex items-center justify-between gap-4 flex-wrap"
                >
                    <div class="flex gap-1">
                        <button
                            v-for="p in periods"
                            :key="p.value"
                            :class="
                                cn(
                                    buttonVariants({
                                        variant:
                                            p.value === period
                                                ? 'default'
                                                : 'outline',
                                        size: 'sm',
                                    }),
                                    'rounded-full',
                                )
                            "
                            @click="navigate(p.value, 0)"
                        >
                            {{ p.label }}
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            @click="navigate(period, page + 1)"
                        >
                            &larr; Older
                        </Button>

                        <span
                            class="text-sm text-muted-foreground whitespace-nowrap"
                        >
                            {{ rangeDisplay }}
                        </span>

                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="page === 0"
                            @click="navigate(period, page - 1)"
                        >
                            Newer &rarr;
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Metrics -->
        <div class="grid grid-cols-3 gap-4">
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm font-medium text-muted-foreground">Total Requests</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ totalRequests.toLocaleString() }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm font-medium text-muted-foreground">HTTP Requests</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ httpTotal.toLocaleString() }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm font-medium text-muted-foreground">CLI Requests</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ cliTotal.toLocaleString() }}</div>
                </CardContent>
            </Card>
        </div>

        <!-- HTTP chart -->
        <Card>
            <CardHeader>
                <CardTitle>HTTP Requests</CardTitle>
            </CardHeader>
            <CardContent>
                <template v-if="chart.http.length">
                    <div class="flex flex-wrap gap-3 mb-3">
                        <span
                            v-for="(ds, i) in chart.http"
                            :key="ds.endpoint"
                            class="flex items-center gap-1.5 text-xs"
                        >
                            <span
                                class="inline-block w-3 h-0.5 rounded"
                                :style="{
                                    backgroundColor:
                                        COLORS[i % COLORS.length],
                                }"
                            />
                            <span class="font-mono">{{ ds.endpoint }}</span>
                        </span>
                    </div>
                    <div class="h-72" :key="`http-${period}-${page}`">
                        <VisXYContainer :data="httpData" :padding="{ top: 5, bottom: 5 }">
                            <VisLine
                                :x="xAccessor"
                                :y="httpY"
                                :color="httpColor"
                                :lineWidth="2"
                            />
                            <VisAxis type="x" :tickFormat="tickFormat" :numTicks="Math.min(chart.labels.length, 12)" />
                            <VisAxis type="y" :gridLine="true" />
                            <VisCrosshair :template="httpTemplate" />
                            <VisTooltip />
                        </VisXYContainer>
                    </div>
                </template>
                <p
                    v-else
                    class="text-sm text-muted-foreground text-center py-8"
                >
                    No HTTP requests in this period.
                </p>
            </CardContent>
        </Card>

        <!-- CLI chart -->
        <Card>
            <CardHeader>
                <CardTitle>CLI Requests</CardTitle>
            </CardHeader>
            <CardContent>
                <template v-if="chart.cli.length">
                    <div class="flex flex-wrap gap-3 mb-3">
                        <span
                            v-for="(ds, i) in chart.cli"
                            :key="ds.endpoint"
                            class="flex items-center gap-1.5 text-xs"
                        >
                            <span
                                class="inline-block w-3 h-0.5 rounded"
                                :style="{
                                    backgroundColor:
                                        COLORS[i % COLORS.length],
                                }"
                            />
                            <span class="font-mono">{{ ds.endpoint }}</span>
                        </span>
                    </div>
                    <div class="h-72" :key="`cli-${period}-${page}`">
                        <VisXYContainer :data="cliData" :padding="{ top: 5, bottom: 5 }">
                            <VisLine
                                :x="xAccessor"
                                :y="cliY"
                                :color="cliColor"
                                :lineWidth="2"
                            />
                            <VisAxis type="x" :tickFormat="tickFormat" :numTicks="Math.min(chart.labels.length, 12)" />
                            <VisAxis type="y" :gridLine="true" />
                            <VisCrosshair :template="cliTemplate" />
                            <VisTooltip />
                        </VisXYContainer>
                    </div>
                </template>
                <p
                    v-else
                    class="text-sm text-muted-foreground text-center py-8"
                >
                    No CLI requests in this period.
                </p>
            </CardContent>
        </Card>

        <!-- Requests by endpoint -->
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
                            <td class="py-2 font-mono text-xs">
                                {{ row.endpoint }}
                            </td>
                            <td class="py-2 text-right">{{ row.count }}</td>
                        </tr>
                        <tr v-if="!requests_by_endpoint.length">
                            <td
                                colspan="2"
                                class="py-4 text-center text-muted-foreground"
                            >
                                No requests in this period.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>

        <!-- Recent requests -->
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
                                <th class="pb-2 font-medium text-right">
                                    Status
                                </th>
                                <th class="pb-2 font-medium text-right">
                                    Duration
                                </th>
                                <th class="pb-2 font-medium text-right">
                                    Time
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="req in recent_requests"
                                :key="req.id"
                                class="border-b last:border-0"
                            >
                                <td class="py-2 font-mono text-xs">
                                    {{ req.endpoint }}
                                </td>
                                <td class="py-2">{{ req.method }}</td>
                                <td class="py-2 uppercase text-xs">
                                    {{ req.source }}
                                </td>
                                <td class="py-2 text-right">
                                    <span
                                        :class="{
                                            'text-green-600':
                                                req.status_code &&
                                                req.status_code < 400,
                                            'text-red-600':
                                                req.status_code &&
                                                req.status_code >= 400,
                                        }"
                                    >
                                        {{ req.status_code ?? "-" }}
                                    </span>
                                </td>
                                <td class="py-2 text-right">
                                    {{ req.duration_ms }}ms
                                </td>
                                <td
                                    class="py-2 text-right text-xs text-muted-foreground"
                                >
                                    {{
                                        new Date(
                                            req.created_at,
                                        ).toLocaleString()
                                    }}
                                </td>
                            </tr>
                            <tr v-if="!recent_requests.length">
                                <td
                                    colspan="6"
                                    class="py-4 text-center text-muted-foreground"
                                >
                                    No requests in this period.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
