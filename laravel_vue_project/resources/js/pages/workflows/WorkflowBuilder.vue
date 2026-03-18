<script setup lang="ts">
import { ref, computed, onMounted, markRaw } from 'vue';
import { useRoute } from 'vue-router';
import { VueFlow, useVueFlow } from '@vue-flow/core';
import { Background } from '@vue-flow/background';
import { MiniMap } from '@vue-flow/minimap';
import { Controls } from '@vue-flow/controls';
import type { Node, Edge, Connection } from '@vue-flow/core';
import '@vue-flow/core/dist/style.css';
import '@vue-flow/core/dist/theme-default.css';
import '@vue-flow/minimap/dist/style.css';
import '@vue-flow/controls/dist/style.css';

import TriggerNode from '@/components/workflow/TriggerNode.vue';
import ActionNode from '@/components/workflow/ActionNode.vue';
import ConditionNode from '@/components/workflow/ConditionNode.vue';
import NodePalette from '@/components/workflow/NodePalette.vue';
import NodeConfigPanel from '@/components/workflow/NodeConfigPanel.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseBadge from '@/components/ui/BaseBadge.vue';

import { useWorkflowStore } from '@/stores/workflows';
import { useNotificationStore } from '@/stores/notifications';
import * as workflowsApi from '@/api/workflows';
import type { Workflow, WorkflowNode, WorkflowEdge, NodeCatalogItem } from '@/api/workflows';

const route = useRoute();
const workflowStore = useWorkflowStore();
const notifications = useNotificationStore();

// ── Custom node types ───────────────────────────────────────────────────────
const nodeTypes = {
    'trigger-node': markRaw(TriggerNode),
    'action-node': markRaw(ActionNode),
    'condition-node': markRaw(ConditionNode),
};

// ── Vue Flow ────────────────────────────────────────────────────────────────
const { onConnect, onNodeDragStop, project, addNodes, addEdges, fitView } = useVueFlow({
    defaultEdgeOptions: {
        type: 'smoothstep',
        animated: true,
        style: { stroke: '#6366f1' },
    },
});

const nodes = ref<Node[]>([]);
const edges = ref<Edge[]>([]);

// ── State ───────────────────────────────────────────────────────────────────
const workflow = ref<Workflow | null>(null);
const catalog = ref<NodeCatalogItem[]>([]);
const loading = ref(true);
const saving = ref(false);
const selectedNode = ref<Node | null>(null);
const configPanelOpen = ref(false);

// Map from vue-flow node id (string) -> API node id (number)
const nodeIdMap = ref<Map<string, number>>(new Map());

const workflowId = computed(() => Number(route.params.id));

const statusBadgeColor = computed(() => {
    const s = workflow.value?.status;
    if (s === 'active') return 'green' as const;
    if (s === 'paused') return 'yellow' as const;
    if (s === 'archived') return 'red' as const;
    return 'gray' as const;
});

// ── Helpers ─────────────────────────────────────────────────────────────────

function categoryToNodeType(category: string): string {
    const c = category.toLowerCase();
    if (c.includes('trigger')) return 'trigger-node';
    if (c.includes('condition')) return 'condition-node';
    return 'action-node';
}

function apiNodeToFlowNode(apiNode: WorkflowNode): Node {
    return {
        id: `node-${apiNode.id}`,
        type: categoryToNodeType(apiNode.type),
        position: { x: apiNode.position_x, y: apiNode.position_y },
        data: {
            label: apiNode.label,
            type: apiNode.type,
            config: apiNode.config,
            configSchema: (apiNode as Record<string, unknown>).config_schema ?? {},
        },
    };
}

function apiEdgeToFlowEdge(apiEdge: WorkflowEdge): Edge {
    return {
        id: `edge-${apiEdge.id}`,
        source: `node-${apiEdge.source_node_id}`,
        target: `node-${apiEdge.target_node_id}`,
        sourceHandle: apiEdge.source_handle ?? undefined,
        targetHandle: apiEdge.target_handle ?? undefined,
    };
}

// ── Load data ───────────────────────────────────────────────────────────────

async function loadWorkflow() {
    loading.value = true;
    try {
        const [wfRes, catalogRes] = await Promise.all([
            workflowsApi.getWorkflow(workflowId.value),
            workflowsApi.getNodeCatalog(),
        ]);

        workflow.value = wfRes.data.data;
        catalog.value = catalogRes.data.data;

        const apiNodes = workflow.value.nodes ?? [];
        const apiEdges = workflow.value.edges ?? [];

        nodes.value = apiNodes.map(apiNodeToFlowNode);
        edges.value = apiEdges.map(apiEdgeToFlowEdge);

        nodeIdMap.value.clear();
        for (const n of apiNodes) {
            nodeIdMap.value.set(`node-${n.id}`, n.id);
        }

        setTimeout(() => fitView({ padding: 0.2 }), 100);
    } catch {
        notifications.error('Failed to load workflow');
    } finally {
        loading.value = false;
    }
}

onMounted(loadWorkflow);

// ── Drop from palette ───────────────────────────────────────────────────────

function onDragOver(event: DragEvent) {
    event.preventDefault();
    if (event.dataTransfer) {
        event.dataTransfer.dropEffect = 'move';
    }
}

async function onDrop(event: DragEvent) {
    if (!event.dataTransfer) return;
    const raw = event.dataTransfer.getData('application/ghostwire-node');
    if (!raw) return;

    const catalogItem: NodeCatalogItem = JSON.parse(raw);
    const flowBounds = (event.currentTarget as HTMLElement).getBoundingClientRect();
    const position = project({
        x: event.clientX - flowBounds.left,
        y: event.clientY - flowBounds.top,
    });

    try {
        const res = await workflowsApi.createNode(workflowId.value, {
            type: catalogItem.type,
            label: catalogItem.label,
            config: {},
            position_x: Math.round(position.x),
            position_y: Math.round(position.y),
        });

        const apiNode = res.data.data;
        const flowNode = apiNodeToFlowNode(apiNode);
        nodeIdMap.value.set(flowNode.id, apiNode.id);
        addNodes([flowNode]);
    } catch {
        notifications.error('Failed to create node');
    }
}

// ── Connect edges ───────────────────────────────────────────────────────────

onConnect(async (connection: Connection) => {
    const sourceApiId = nodeIdMap.value.get(connection.source);
    const targetApiId = nodeIdMap.value.get(connection.target);
    if (!sourceApiId || !targetApiId) return;

    try {
        const res = await workflowsApi.createEdge(workflowId.value, {
            source_node_id: sourceApiId,
            target_node_id: targetApiId,
            source_handle: connection.sourceHandle ?? undefined,
            target_handle: connection.targetHandle ?? undefined,
        });

        const apiEdge = res.data.data;
        addEdges([apiEdgeToFlowEdge(apiEdge)]);
    } catch {
        notifications.error('Failed to create connection');
    }
});

// ── Node drag stop — save position ──────────────────────────────────────────

onNodeDragStop(async ({ node }: { node: Node }) => {
    const apiId = nodeIdMap.value.get(node.id);
    if (!apiId) return;
    try {
        await workflowsApi.updateNode(workflowId.value, apiId, {
            position_x: Math.round(node.position.x),
            position_y: Math.round(node.position.y),
        });
    } catch {
        // Silent — positions are non-critical
    }
});

// ── Node click → config panel ───────────────────────────────────────────────

function onNodeClick({ node }: { node: Node }) {
    selectedNode.value = node;
    configPanelOpen.value = true;
}

async function onConfigSave(data: { label: string; config: Record<string, unknown> }) {
    if (!selectedNode.value) return;
    const apiId = nodeIdMap.value.get(selectedNode.value.id);
    if (!apiId) return;

    try {
        await workflowsApi.updateNode(workflowId.value, apiId, {
            label: data.label,
            config: data.config,
        });
        selectedNode.value.data = {
            ...selectedNode.value.data,
            label: data.label,
            config: data.config,
        };
        configPanelOpen.value = false;
        notifications.success('Node updated');
    } catch {
        notifications.error('Failed to update node');
    }
}

// ── Toolbar actions ─────────────────────────────────────────────────────────

async function saveWorkflow() {
    saving.value = true;
    try {
        const nodeUpdates = nodes.value.map((n) => {
            const apiId = nodeIdMap.value.get(n.id);
            if (!apiId) return null;
            return workflowsApi.updateNode(workflowId.value, apiId, {
                position_x: Math.round(n.position.x),
                position_y: Math.round(n.position.y),
            });
        }).filter(Boolean);

        await Promise.all(nodeUpdates);
        notifications.success('Workflow saved');
    } catch {
        notifications.error('Failed to save workflow');
    } finally {
        saving.value = false;
    }
}

async function toggleActivation() {
    if (!workflow.value) return;
    const newStatus = workflow.value.status === 'active' ? 'paused' : 'active';
    const updated = await workflowStore.updateWorkflow(workflowId.value, { status: newStatus });
    if (updated) {
        workflow.value = updated;
    }
}

async function runWorkflow() {
    await workflowStore.triggerWorkflow(workflowId.value);
}
</script>

<template>
    <div class="flex h-[calc(100vh-64px)] flex-col">
        <!-- Toolbar -->
        <div class="flex items-center justify-between border-b border-gray-700 bg-gray-900 px-4 py-2.5">
            <div class="flex items-center gap-3">
                <router-link
                    :to="{ name: 'workflows' }"
                    class="rounded-md p-1.5 text-gray-400 hover:bg-gray-800 hover:text-gray-200 transition-colors"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                </router-link>
                <div v-if="workflow">
                    <h1 class="text-sm font-semibold text-gray-100">{{ workflow.name }}</h1>
                </div>
                <BaseBadge v-if="workflow" :color="statusBadgeColor" size="sm">
                    {{ workflow.status }}
                </BaseBadge>
            </div>
            <div class="flex items-center gap-2">
                <BaseButton variant="secondary" size="sm" :loading="saving" @click="saveWorkflow">
                    Save
                </BaseButton>
                <BaseButton
                    v-if="workflow"
                    :variant="workflow.status === 'active' ? 'secondary' : 'primary'"
                    size="sm"
                    @click="toggleActivation"
                >
                    {{ workflow.status === 'active' ? 'Pause' : 'Activate' }}
                </BaseButton>
                <BaseButton
                    variant="ghost"
                    size="sm"
                    :disabled="workflow?.status !== 'active'"
                    @click="runWorkflow"
                >
                    Run
                </BaseButton>
            </div>
        </div>

        <!-- Main area -->
        <div class="flex flex-1 overflow-hidden">
            <!-- Left sidebar: palette -->
            <NodePalette :catalog="catalog" />

            <!-- Canvas -->
            <div
                class="relative flex-1"
                @dragover="onDragOver"
                @drop="onDrop"
            >
                <div v-if="loading" class="flex h-full items-center justify-center">
                    <div class="h-8 w-8 animate-spin rounded-full border-2 border-gray-600 border-t-indigo-500" />
                </div>
                <VueFlow
                    v-else
                    v-model:nodes="nodes"
                    v-model:edges="edges"
                    :node-types="nodeTypes"
                    :default-viewport="{ x: 0, y: 0, zoom: 1 }"
                    :min-zoom="0.2"
                    :max-zoom="4"
                    class="h-full w-full bg-gray-950"
                    @node-click="onNodeClick"
                >
                    <Background :gap="20" :size="1" pattern-color="#1f2937" />
                    <MiniMap
                        class="!bottom-4 !right-4 !rounded-lg !border !border-gray-700 !bg-gray-900"
                        node-color="#4f46e5"
                    />
                    <Controls
                        class="!bottom-4 !left-4 !rounded-lg !border !border-gray-700 !bg-gray-800 [&>button]:!border-gray-700 [&>button]:!bg-gray-800 [&>button]:!text-gray-300 [&>button:hover]:!bg-gray-700"
                    />
                </VueFlow>
            </div>
        </div>

        <!-- Right slide-over: node config -->
        <NodeConfigPanel
            :node="selectedNode"
            :open="configPanelOpen"
            @save="onConfigSave"
            @close="configPanelOpen = false"
        />
    </div>
</template>
