<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/api/client';
import BaseCard from '@/components/ui/BaseCard.vue';
import BaseBadge from '@/components/ui/BaseBadge.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import DataTable from '@/components/ui/DataTable.vue';
import type { TableColumn } from '@/components/ui/DataTable.vue';

const router = useRouter();

interface Stats {
    total_workflows: number;
    runs_today: number;
    success_rate: number;
    avg_duration_ms: number;
}

interface Run {
    id: number;
    workflow_name: string;
    status: 'success' | 'failed' | 'running' | 'pending';
    duration_ms: number;
    started_at: string;
}

const stats = ref<Stats | null>(null);
const recentRuns = ref<Run[]>([]);
const loadingStats = ref(true);
const loadingRuns = ref(true);

const statusColorMap: Record<string, 'green' | 'red' | 'yellow' | 'gray'> = {
    success: 'green',
    failed: 'red',
    running: 'yellow',
    pending: 'gray',
};

const statCards = computed(() => {
    if (!stats.value) return [];
    return [
        {
            label: 'Total Workflows',
            value: stats.value.total_workflows.toLocaleString(),
            icon: '⬡',
            color: 'text-indigo-400',
            bg: 'bg-indigo-500/10',
        },
        {
            label: 'Runs Today',
            value: stats.value.runs_today.toLocaleString(),
            icon: '▶',
            color: 'text-blue-400',
            bg: 'bg-blue-500/10',
        },
        {
            label: 'Success Rate',
            value: `${stats.value.success_rate.toFixed(1)}%`,
            icon: '✓',
            color: 'text-green-400',
            bg: 'bg-green-500/10',
        },
        {
            label: 'Avg Duration',
            value: formatDuration(stats.value.avg_duration_ms),
            icon: '◷',
            color: 'text-yellow-400',
            bg: 'bg-yellow-500/10',
        },
    ];
});

const runColumns: TableColumn[] = [
    { key: 'workflow_name', label: 'Workflow' },
    { key: 'status', label: 'Status' },
    { key: 'duration_ms', label: 'Duration' },
    { key: 'started_at', label: 'Started At' },
];

function formatDuration(ms: number): string {
    if (ms < 1000) return `${ms}ms`;
    if (ms < 60_000) return `${(ms / 1000).toFixed(1)}s`;
    const mins = Math.floor(ms / 60_000);
    const secs = Math.round((ms % 60_000) / 1000);
    return `${mins}m ${secs}s`;
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleString();
}

async function fetchStats() {
    try {
        const { data } = await api.get('/stats');
        stats.value = data;
    } finally {
        loadingStats.value = false;
    }
}

async function fetchRecentRuns() {
    try {
        const { data } = await api.get('/runs', { params: { limit: 10 } });
        recentRuns.value = data.data ?? data;
    } finally {
        loadingRuns.value = false;
    }
}

onMounted(() => {
    fetchStats();
    fetchRecentRuns();
});
</script>

<template>
    <div class="space-y-8">
        <!-- Stat Cards -->
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <template v-if="loadingStats">
                <div
                    v-for="i in 4"
                    :key="i"
                    class="animate-pulse rounded-xl border border-gray-700 bg-gray-800 p-6"
                >
                    <div class="h-4 w-24 rounded bg-gray-700" />
                    <div class="mt-4 h-8 w-16 rounded bg-gray-700" />
                </div>
            </template>
            <template v-else>
                <BaseCard v-for="card in statCards" :key="card.label" :padding="true">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-400">{{ card.label }}</p>
                            <p class="mt-2 text-3xl font-bold text-white">{{ card.value }}</p>
                        </div>
                        <span
                            :class="[card.bg, card.color, 'flex h-10 w-10 items-center justify-center rounded-lg text-lg']"
                        >
                            {{ card.icon }}
                        </span>
                    </div>
                </BaseCard>
            </template>
        </div>

        <!-- Quick Actions -->
        <div class="flex items-center gap-4">
            <BaseButton variant="primary" @click="router.push({ name: 'workflows' })">
                New Workflow
            </BaseButton>
            <BaseButton variant="secondary" @click="router.push({ name: 'workflows' })">
                View All Runs
            </BaseButton>
        </div>

        <!-- Recent Runs -->
        <BaseCard title="Recent Runs" subtitle="Latest 10 workflow executions">
            <DataTable
                :columns="runColumns"
                :rows="recentRuns"
                :loading="loadingRuns"
                row-key="id"
            >
                <template #cell-status="{ value }">
                    <BaseBadge :color="statusColorMap[value] ?? 'gray'" size="sm">
                        {{ value }}
                    </BaseBadge>
                </template>
                <template #cell-duration_ms="{ value }">
                    {{ formatDuration(value) }}
                </template>
                <template #cell-started_at="{ value }">
                    {{ formatDate(value) }}
                </template>
            </DataTable>
        </BaseCard>
    </div>
</template>
