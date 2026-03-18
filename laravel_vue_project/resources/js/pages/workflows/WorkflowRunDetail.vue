<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/api/client';
import BaseCard from '@/components/ui/BaseCard.vue';
import BaseBadge from '@/components/ui/BaseBadge.vue';
import BaseButton from '@/components/ui/BaseButton.vue';

const route = useRoute();
const router = useRouter();
const workflowId = route.params.id as string;
const runId = route.params.runId as string;

interface RunLog {
    id: number;
    node_key: string;
    status: string;
    duration_ms: number;
    input: Record<string, any>;
    output: Record<string, any>;
    error_message?: string;
    started_at?: string;
}

interface Run {
    id: number;
    status: 'success' | 'failed' | 'running' | 'pending';
    trigger_data: Record<string, any> | null;
    duration_ms: number;
    started_at: string;
    completed_at: string | null;
    error_message?: string;
    logs: RunLog[];
}

const run = ref<Run | null>(null);
const loading = ref(true);
const error = ref<string | null>(null);
const expandedNodes = ref<Record<number, boolean>>({});

const statusColorMap: Record<string, 'green' | 'red' | 'yellow' | 'gray'> = {
    success: 'green',
    failed: 'red',
    running: 'yellow',
    pending: 'gray',
};

const statusIconMap: Record<string, string> = {
    success: '✓',
    failed: '✕',
    running: '◌',
    pending: '○',
};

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

function toggleNode(logId: number) {
    expandedNodes.value[logId] = !expandedNodes.value[logId];
}

async function fetchRun() {
    loading.value = true;
    error.value = null;
    try {
        const { data } = await api.get(`/workflows/${workflowId}/runs/${runId}`);
        run.value = data.data ?? data;
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to load run details.';
    } finally {
        loading.value = false;
    }
}

onMounted(fetchRun);
</script>

<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <button
                    class="text-gray-400 hover:text-white transition-colors"
                    @click="router.push({ name: 'workflow.runs', params: { id: workflowId } })"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>
                <h1 class="text-2xl font-bold text-white">Run #{{ runId }}</h1>
            </div>
            <BaseButton
                variant="secondary"
                size="sm"
                @click="router.push({ name: 'workflow.runs', params: { id: workflowId } })"
            >
                Back to Runs
            </BaseButton>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="flex justify-center py-16">
            <div class="h-8 w-8 animate-spin rounded-full border-2 border-gray-600 border-t-indigo-500" />
        </div>

        <!-- Error -->
        <BaseCard v-else-if="error" :padding="true">
            <div class="rounded-lg border border-red-800 bg-red-900/20 p-4">
                <p class="text-sm text-red-300">{{ error }}</p>
            </div>
        </BaseCard>

        <template v-else-if="run">
            <!-- Run Metadata -->
            <BaseCard title="Run Metadata" :padding="true">
                <div class="grid grid-cols-2 gap-6 sm:grid-cols-4">
                    <div>
                        <p class="text-xs font-semibold uppercase text-gray-500">Status</p>
                        <div class="mt-1">
                            <BaseBadge :color="statusColorMap[run.status] ?? 'gray'" size="lg">
                                {{ run.status }}
                            </BaseBadge>
                        </div>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase text-gray-500">Duration</p>
                        <p class="mt-1 text-lg font-semibold text-white">{{ formatDuration(run.duration_ms) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase text-gray-500">Started</p>
                        <p class="mt-1 text-sm text-gray-300">{{ formatDate(run.started_at) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase text-gray-500">Completed</p>
                        <p class="mt-1 text-sm text-gray-300">{{ formatDate(run.completed_at) }}</p>
                    </div>
                </div>

                <!-- Trigger Data -->
                <div v-if="run.trigger_data" class="mt-6">
                    <p class="mb-2 text-xs font-semibold uppercase text-gray-500">Trigger Data</p>
                    <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs text-gray-300">{{ JSON.stringify(run.trigger_data, null, 2) }}</pre>
                </div>
            </BaseCard>

            <!-- Error Display -->
            <BaseCard v-if="run.status === 'failed' && run.error_message" title="Error" :padding="true">
                <div class="rounded-lg border border-red-800 bg-red-900/20 p-4">
                    <pre class="whitespace-pre-wrap text-sm text-red-300">{{ run.error_message }}</pre>
                </div>
            </BaseCard>

            <!-- Node Execution Timeline -->
            <BaseCard title="Execution Timeline" :padding="true">
                <div v-if="run.logs && run.logs.length" class="relative">
                    <!-- Vertical line -->
                    <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-700" />

                    <div
                        v-for="(log, idx) in run.logs"
                        :key="log.id"
                        class="relative pl-12 pb-8 last:pb-0"
                    >
                        <!-- Timeline dot -->
                        <div
                            :class="[
                                'absolute left-2 top-1 flex h-5 w-5 items-center justify-center rounded-full text-xs font-bold',
                                log.status === 'success' ? 'bg-green-500/20 text-green-400 ring-2 ring-green-500/40' :
                                log.status === 'failed' ? 'bg-red-500/20 text-red-400 ring-2 ring-red-500/40' :
                                log.status === 'running' ? 'bg-yellow-500/20 text-yellow-400 ring-2 ring-yellow-500/40' :
                                'bg-gray-600/20 text-gray-400 ring-2 ring-gray-500/40',
                            ]"
                        >
                            {{ statusIconMap[log.status] ?? '○' }}
                        </div>

                        <!-- Node card -->
                        <div class="rounded-lg border border-gray-700 bg-gray-900/50 p-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <BaseBadge :color="statusColorMap[log.status] ?? 'gray'" size="sm">
                                        {{ log.status }}
                                    </BaseBadge>
                                    <span class="font-mono text-sm font-medium text-gray-200">{{ log.node_key }}</span>
                                </div>
                                <div class="flex items-center gap-4">
                                    <span class="text-xs text-gray-500">{{ formatDuration(log.duration_ms) }}</span>
                                    <button
                                        class="text-xs text-indigo-400 hover:text-indigo-300 transition-colors"
                                        @click="toggleNode(log.id)"
                                    >
                                        {{ expandedNodes[log.id] ? 'Collapse' : 'Expand' }}
                                    </button>
                                </div>
                            </div>

                            <!-- Error for this node -->
                            <div v-if="log.status === 'failed' && log.error_message" class="mt-3">
                                <div class="rounded border border-red-800 bg-red-900/20 p-2">
                                    <p class="text-xs text-red-300">{{ log.error_message }}</p>
                                </div>
                            </div>

                            <!-- Expanded I/O -->
                            <div v-if="expandedNodes[log.id]" class="mt-3 space-y-3">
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
                </div>
                <p v-else class="text-sm text-gray-500">No execution logs available.</p>
            </BaseCard>
        </template>
    </div>
</template>
