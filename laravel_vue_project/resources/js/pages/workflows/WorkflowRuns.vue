<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/api/client';
import BaseCard from '@/components/ui/BaseCard.vue';
import BaseBadge from '@/components/ui/BaseBadge.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import DataTable from '@/components/ui/DataTable.vue';
import type { TableColumn } from '@/components/ui/DataTable.vue';

const route = useRoute();
const router = useRouter();
const workflowId = route.params.id as string;

interface Workflow {
    id: number;
    name: string;
}

interface RunLog {
    id: number;
    node_key: string;
    status: string;
    duration_ms: number;
    input: Record<string, any>;
    output: Record<string, any>;
}

interface Run {
    id: number;
    status: 'success' | 'failed' | 'running' | 'pending';
    trigger_data: Record<string, any> | null;
    duration_ms: number;
    started_at: string;
    completed_at: string | null;
    logs?: RunLog[];
}

const workflow = ref<Workflow | null>(null);
const runs = ref<Run[]>([]);
const loading = ref(true);
const expandedRunId = ref<number | null>(null);
const loadingLogs = ref<Record<number, boolean>>({});
const expandedLogs = ref<Record<number, boolean>>({});
const retryingRun = ref<number | null>(null);
const cancellingRun = ref<number | null>(null);

const statusColorMap: Record<string, 'green' | 'red' | 'yellow' | 'gray'> = {
    success: 'green',
    failed: 'red',
    running: 'yellow',
    pending: 'gray',
};

const runColumns: TableColumn[] = [
    { key: 'status', label: 'Status', width: 'w-28' },
    { key: 'trigger_data', label: 'Trigger Data' },
    { key: 'duration_ms', label: 'Duration', width: 'w-32' },
    { key: 'started_at', label: 'Started', width: 'w-44' },
    { key: 'completed_at', label: 'Completed', width: 'w-44' },
    { key: 'actions', label: '', width: 'w-40', align: 'right' },
];

function formatDuration(ms: number | null): string {
    if (ms == null) return '--';
    if (ms < 1000) return `${ms}ms`;
    if (ms < 60_000) return `${(ms / 1000).toFixed(1)}s`;
    const mins = Math.floor(ms / 60_000);
    const secs = Math.round((ms % 60_000) / 1000);
    return `${mins}m ${secs}s`;
}

function formatDate(iso: string | null): string {
    if (!iso) return '--';
    return new Date(iso).toLocaleString();
}

function triggerPreview(data: Record<string, any> | null): string {
    if (!data) return '--';
    const str = JSON.stringify(data);
    return str.length > 60 ? str.slice(0, 60) + '...' : str;
}

async function toggleRunExpand(run: Run) {
    if (expandedRunId.value === run.id) {
        expandedRunId.value = null;
        return;
    }

    expandedRunId.value = run.id;

    if (!run.logs) {
        loadingLogs.value[run.id] = true;
        try {
            const { data } = await api.get(`/workflows/${workflowId}/runs/${run.id}`);
            run.logs = data.logs ?? data.data?.logs ?? [];
        } finally {
            loadingLogs.value[run.id] = false;
        }
    }
}

function toggleLogExpand(logId: number) {
    expandedLogs.value[logId] = !expandedLogs.value[logId];
}

async function retryRun(runId: number) {
    retryingRun.value = runId;
    try {
        await api.post(`/workflows/${workflowId}/runs/${runId}/retry`);
        await fetchRuns();
    } finally {
        retryingRun.value = null;
    }
}

async function cancelRun(runId: number) {
    cancellingRun.value = runId;
    try {
        await api.post(`/workflows/${workflowId}/runs/${runId}/cancel`);
        await fetchRuns();
    } finally {
        cancellingRun.value = null;
    }
}

async function fetchRuns() {
    loading.value = true;
    try {
        const [wfRes, runsRes] = await Promise.all([
            api.get(`/workflows/${workflowId}`),
            api.get(`/workflows/${workflowId}/runs`),
        ]);
        workflow.value = wfRes.data.data ?? wfRes.data;
        runs.value = runsRes.data.data ?? runsRes.data;
    } finally {
        loading.value = false;
    }
}

onMounted(fetchRuns);
</script>

<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <button
                        class="text-gray-400 hover:text-white transition-colors"
                        @click="router.push({ name: 'workflow.edit', params: { id: workflowId } })"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <h1 class="text-2xl font-bold text-white">
                        {{ workflow?.name ?? 'Loading...' }}
                    </h1>
                </div>
                <p class="mt-1 text-sm text-gray-400">Run History</p>
            </div>
            <BaseButton
                variant="secondary"
                size="sm"
                @click="router.push({ name: 'workflow.edit', params: { id: workflowId } })"
            >
                Back to Builder
            </BaseButton>
        </div>

        <!-- Runs Table -->
        <BaseCard :padding="false">
            <DataTable :columns="runColumns" :rows="runs" :loading="loading" row-key="id">
                <template #cell-status="{ row, value }">
                    <button class="cursor-pointer" @click="toggleRunExpand(row)">
                        <BaseBadge :color="statusColorMap[value] ?? 'gray'" size="sm">
                            {{ value }}
                        </BaseBadge>
                    </button>
                </template>
                <template #cell-trigger_data="{ row, value }">
                    <button
                        class="text-left text-xs font-mono text-gray-400 hover:text-gray-200 transition-colors"
                        @click="toggleRunExpand(row)"
                    >
                        {{ triggerPreview(value) }}
                    </button>
                </template>
                <template #cell-duration_ms="{ value }">
                    {{ formatDuration(value) }}
                </template>
                <template #cell-started_at="{ value }">
                    {{ formatDate(value) }}
                </template>
                <template #cell-completed_at="{ value }">
                    {{ formatDate(value) }}
                </template>
                <template #cell-actions="{ row }">
                    <div class="flex items-center justify-end gap-2">
                        <BaseButton
                            v-if="row.status === 'failed'"
                            variant="ghost"
                            size="sm"
                            :loading="retryingRun === row.id"
                            @click="retryRun(row.id)"
                        >
                            Retry
                        </BaseButton>
                        <BaseButton
                            v-if="row.status === 'running' || row.status === 'pending'"
                            variant="danger"
                            size="sm"
                            :loading="cancellingRun === row.id"
                            @click="cancelRun(row.id)"
                        >
                            Cancel
                        </BaseButton>
                        <BaseButton
                            variant="ghost"
                            size="sm"
                            @click="router.push({ name: 'workflow.run.detail', params: { id: workflowId, runId: row.id } })"
                        >
                            Details
                        </BaseButton>
                    </div>
                </template>
            </DataTable>
        </BaseCard>

        <!-- Expanded Run Logs -->
        <template v-for="run in runs" :key="'expand-' + run.id">
            <BaseCard
                v-if="expandedRunId === run.id"
                :title="`Run #${run.id} — Node Execution Log`"
                :padding="true"
            >
                <div v-if="loadingLogs[run.id]" class="flex justify-center py-8">
                    <div class="h-6 w-6 animate-spin rounded-full border-2 border-gray-600 border-t-indigo-500" />
                </div>
                <div v-else-if="run.logs && run.logs.length" class="space-y-3">
                    <div
                        v-for="log in run.logs"
                        :key="log.id"
                        class="rounded-lg border border-gray-700 bg-gray-900/50 p-4"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <BaseBadge :color="statusColorMap[log.status] ?? 'gray'" size="sm">
                                    {{ log.status }}
                                </BaseBadge>
                                <span class="font-mono text-sm text-gray-200">{{ log.node_key }}</span>
                            </div>
                            <div class="flex items-center gap-4">
                                <span class="text-xs text-gray-500">{{ formatDuration(log.duration_ms) }}</span>
                                <button
                                    class="text-xs text-indigo-400 hover:text-indigo-300 transition-colors"
                                    @click="toggleLogExpand(log.id)"
                                >
                                    {{ expandedLogs[log.id] ? 'Collapse' : 'Expand' }}
                                </button>
                            </div>
                        </div>
                        <div v-if="expandedLogs[log.id]" class="mt-3 space-y-2">
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase text-gray-500">Input</p>
                                <pre class="overflow-x-auto rounded bg-gray-950 p-3 text-xs text-gray-300">{{ JSON.stringify(log.input, null, 2) }}</pre>
                            </div>
                            <div>
                                <p class="mb-1 text-xs font-semibold uppercase text-gray-500">Output</p>
                                <pre class="overflow-x-auto rounded bg-gray-950 p-3 text-xs text-gray-300">{{ JSON.stringify(log.output, null, 2) }}</pre>
                            </div>
                        </div>
                    </div>
                </div>
                <p v-else class="text-sm text-gray-500">No execution logs for this run.</p>
            </BaseCard>
        </template>
    </div>
</template>
