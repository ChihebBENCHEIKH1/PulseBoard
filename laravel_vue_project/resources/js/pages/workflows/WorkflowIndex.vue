<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useWorkflowStore } from '@/stores/workflows';
import { useNotificationStore } from '@/stores/notifications';
import type { Workflow } from '@/api/workflows';

import BaseButton from '@/components/ui/BaseButton.vue';
import BaseCard from '@/components/ui/BaseCard.vue';
import BaseBadge from '@/components/ui/BaseBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import BaseDropdown from '@/components/ui/BaseDropdown.vue';
import type { DropdownItem } from '@/components/ui/BaseDropdown.vue';

const router = useRouter();
const workflowStore = useWorkflowStore();
const notifications = useNotificationStore();

// ── New workflow modal ──────────────────────────────────────────────────────
const showNewModal = ref(false);
const newName = ref('');
const newDescription = ref('');
const creating = ref(false);

// ── Delete confirm modal ────────────────────────────────────────────────────
const showDeleteModal = ref(false);
const deleteTarget = ref<Workflow | null>(null);
const deleting = ref(false);

// ── Data ────────────────────────────────────────────────────────────────────
const workflows = computed(() => workflowStore.workflows);
const loading = computed(() => workflowStore.loading);

onMounted(() => {
    workflowStore.fetchWorkflows();
});

// ── Status badge color ──────────────────────────────────────────────────────
function statusColor(status: Workflow['status']): 'green' | 'yellow' | 'red' | 'gray' {
    if (status === 'active') return 'green';
    if (status === 'paused') return 'yellow';
    if (status === 'archived') return 'red';
    return 'gray';
}

// ── Format time ─────────────────────────────────────────────────────────────
function formatTime(dateStr?: string): string {
    if (!dateStr) return 'Never';
    const d = new Date(dateStr);
    return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
}

// ── Actions ─────────────────────────────────────────────────────────────────

async function createWorkflow() {
    if (!newName.value.trim()) return;
    creating.value = true;
    const wf = await workflowStore.createWorkflow({
        name: newName.value.trim(),
        description: newDescription.value.trim() || undefined,
    });
    creating.value = false;
    if (wf) {
        showNewModal.value = false;
        newName.value = '';
        newDescription.value = '';
        router.push({ name: 'workflow.edit', params: { id: wf.id } });
    }
}

function openDeleteConfirm(wf: Workflow) {
    deleteTarget.value = wf;
    showDeleteModal.value = true;
}

async function confirmDelete() {
    if (!deleteTarget.value) return;
    deleting.value = true;
    await workflowStore.deleteWorkflow(deleteTarget.value.id);
    deleting.value = false;
    showDeleteModal.value = false;
    deleteTarget.value = null;
}

async function duplicateWorkflow(wf: Workflow) {
    await workflowStore.duplicateWorkflow(wf.id);
}

function goToBuilder(wf: Workflow) {
    router.push({ name: 'workflow.edit', params: { id: wf.id } });
}

function dropdownItems(wf: Workflow): DropdownItem[] {
    return [
        { key: 'edit', label: 'Edit' },
        { key: 'duplicate', label: 'Duplicate' },
        { divider: true },
        { key: 'delete', label: 'Delete', danger: true },
    ];
}

function onDropdownSelect(item: DropdownItem, wf: Workflow) {
    if (item.key === 'edit') goToBuilder(wf);
    else if (item.key === 'duplicate') duplicateWorkflow(wf);
    else if (item.key === 'delete') openDeleteConfirm(wf);
}
</script>

<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-100">Workflows</h1>
                <p class="mt-1 text-sm text-gray-400">Automate your processes with visual workflows</p>
            </div>
            <BaseButton @click="showNewModal = true">
                New Workflow
            </BaseButton>
        </div>

        <!-- Loading -->
        <div v-if="loading && workflows.length === 0" class="flex justify-center py-16">
            <div class="h-8 w-8 animate-spin rounded-full border-2 border-gray-600 border-t-indigo-500" />
        </div>

        <!-- Empty state -->
        <BaseCard v-else-if="workflows.length === 0" :padding="false">
            <EmptyState
                title="No workflows yet"
                description="Create your first workflow to start automating tasks."
                icon="inbox"
            >
                <template #action>
                    <BaseButton size="sm" @click="showNewModal = true">Create Workflow</BaseButton>
                </template>
            </EmptyState>
        </BaseCard>

        <!-- Workflow grid -->
        <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <BaseCard
                v-for="wf in workflows"
                :key="wf.id"
                :padding="false"
                class="group transition-colors hover:border-gray-600 cursor-pointer"
                @click="goToBuilder(wf)"
            >
                <div class="px-5 py-4">
                    <div class="flex items-start justify-between">
                        <div class="min-w-0 flex-1">
                            <h3 class="truncate text-sm font-semibold text-gray-100">{{ wf.name }}</h3>
                            <p v-if="wf.description" class="mt-1 line-clamp-2 text-xs text-gray-400">
                                {{ wf.description }}
                            </p>
                        </div>
                        <div class="ml-3 flex items-center gap-2" @click.stop>
                            <BaseBadge :color="statusColor(wf.status)" size="sm">
                                {{ wf.status }}
                            </BaseBadge>
                            <BaseDropdown
                                :items="dropdownItems(wf)"
                                align-right
                                @select="(item: DropdownItem) => onDropdownSelect(item, wf)"
                            >
                                <template #trigger>
                                    <button class="rounded-md p-1 text-gray-500 opacity-0 group-hover:opacity-100 hover:bg-gray-700 hover:text-gray-300 transition-all">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                            <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" />
                                        </svg>
                                    </button>
                                </template>
                            </BaseDropdown>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center gap-4 text-xs text-gray-500">
                        <span>Updated {{ formatTime(wf.updated_at) }}</span>
                    </div>
                </div>
            </BaseCard>
        </div>

        <!-- New workflow modal -->
        <BaseModal v-model="showNewModal" title="New Workflow" size="sm">
            <form class="space-y-4" @submit.prevent="createWorkflow">
                <BaseInput
                    v-model="newName"
                    label="Name"
                    placeholder="My Workflow"
                    required
                />
                <BaseInput
                    v-model="newDescription"
                    label="Description"
                    placeholder="What does this workflow do?"
                />
            </form>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <BaseButton variant="secondary" size="sm" @click="showNewModal = false">Cancel</BaseButton>
                    <BaseButton size="sm" :loading="creating" :disabled="!newName.trim()" @click="createWorkflow">
                        Create
                    </BaseButton>
                </div>
            </template>
        </BaseModal>

        <!-- Delete confirm modal -->
        <BaseModal v-model="showDeleteModal" title="Delete Workflow" size="sm">
            <p class="text-sm text-gray-300">
                Are you sure you want to delete
                <span class="font-semibold text-gray-100">{{ deleteTarget?.name }}</span>?
                This action cannot be undone.
            </p>
            <template #footer>
                <div class="flex justify-end gap-3">
                    <BaseButton variant="secondary" size="sm" @click="showDeleteModal = false">Cancel</BaseButton>
                    <BaseButton variant="danger" size="sm" :loading="deleting" @click="confirmDelete">Delete</BaseButton>
                </div>
            </template>
        </BaseModal>
    </div>
</template>
