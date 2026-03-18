import { defineStore } from 'pinia';
import { ref } from 'vue';
import * as workflowsApi from '@/api/workflows';
import type { Workflow, PaginatedResponse } from '@/api/workflows';
import { useNotificationStore } from '@/stores/notifications';

interface Pagination {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

export const useWorkflowStore = defineStore('workflows', () => {
    const workflows = ref<Workflow[]>([]);
    const currentWorkflow = ref<Workflow | null>(null);
    const loading = ref(false);
    const pagination = ref<Pagination>({
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 0,
    });

    const notifications = useNotificationStore();

    async function fetchWorkflows(params?: Record<string, unknown>) {
        loading.value = true;
        try {
            const response = await workflowsApi.getWorkflows(params);
            const paginated = response.data as PaginatedResponse<Workflow>;
            workflows.value = paginated.data;
            pagination.value = paginated.meta;
        } catch {
            notifications.error('Failed to load workflows');
        } finally {
            loading.value = false;
        }
    }

    async function fetchWorkflow(id: number) {
        loading.value = true;
        try {
            const response = await workflowsApi.getWorkflow(id);
            currentWorkflow.value = response.data.data;
            return currentWorkflow.value;
        } catch {
            notifications.error('Failed to load workflow');
            return null;
        } finally {
            loading.value = false;
        }
    }

    async function createWorkflow(payload: workflowsApi.CreateWorkflowPayload) {
        loading.value = true;
        try {
            const response = await workflowsApi.createWorkflow(payload);
            const workflow = response.data.data;
            workflows.value.unshift(workflow);
            notifications.success('Workflow created');
            return workflow;
        } catch {
            notifications.error('Failed to create workflow');
            return null;
        } finally {
            loading.value = false;
        }
    }

    async function updateWorkflow(id: number, payload: workflowsApi.UpdateWorkflowPayload) {
        loading.value = true;
        try {
            const response = await workflowsApi.updateWorkflow(id, payload);
            const updated = response.data.data;
            const index = workflows.value.findIndex((w) => w.id === id);
            if (index !== -1) workflows.value[index] = updated;
            if (currentWorkflow.value?.id === id) currentWorkflow.value = updated;
            notifications.success('Workflow updated');
            return updated;
        } catch {
            notifications.error('Failed to update workflow');
            return null;
        } finally {
            loading.value = false;
        }
    }

    async function deleteWorkflow(id: number) {
        loading.value = true;
        try {
            await workflowsApi.deleteWorkflow(id);
            workflows.value = workflows.value.filter((w) => w.id !== id);
            if (currentWorkflow.value?.id === id) currentWorkflow.value = null;
            notifications.success('Workflow deleted');
            return true;
        } catch {
            notifications.error('Failed to delete workflow');
            return false;
        } finally {
            loading.value = false;
        }
    }

    async function duplicateWorkflow(id: number) {
        const source = workflows.value.find((w) => w.id === id) ?? currentWorkflow.value;
        if (!source) {
            notifications.error('Workflow not found');
            return null;
        }
        return createWorkflow({
            name: `${source.name} (copy)`,
            description: source.description,
            status: 'draft',
        });
    }

    async function triggerWorkflow(id: number, input?: Record<string, unknown>) {
        loading.value = true;
        try {
            const response = await workflowsApi.triggerWorkflow(id, input);
            notifications.success('Workflow triggered');
            return response.data.data;
        } catch {
            notifications.error('Failed to trigger workflow');
            return null;
        } finally {
            loading.value = false;
        }
    }

    return {
        workflows,
        currentWorkflow,
        loading,
        pagination,
        fetchWorkflows,
        fetchWorkflow,
        createWorkflow,
        updateWorkflow,
        deleteWorkflow,
        duplicateWorkflow,
        triggerWorkflow,
    };
});
