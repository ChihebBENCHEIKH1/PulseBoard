import api from '@/api/client';

// ── Types ──────────────────────────────────────────────────────────────────

export interface WorkflowNode {
    id: number;
    workflow_id: number;
    type: string;
    label: string;
    config: Record<string, unknown>;
    position_x: number;
    position_y: number;
    created_at: string;
    updated_at: string;
}

export interface WorkflowEdge {
    id: number;
    workflow_id: number;
    source_node_id: number;
    target_node_id: number;
    source_handle?: string;
    target_handle?: string;
    created_at: string;
    updated_at: string;
}

export interface Workflow {
    id: number;
    name: string;
    description?: string;
    status: 'draft' | 'active' | 'paused' | 'archived';
    nodes?: WorkflowNode[];
    edges?: WorkflowEdge[];
    created_at: string;
    updated_at: string;
}

export interface WorkflowRun {
    id: number;
    workflow_id: number;
    status: 'pending' | 'running' | 'completed' | 'failed';
    started_at?: string;
    finished_at?: string;
    output?: Record<string, unknown>;
    error?: string;
    created_at: string;
    updated_at: string;
}

export interface PaginatedResponse<T> {
    data: T[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
}

export interface NodeCatalogItem {
    type: string;
    label: string;
    description: string;
    category: string;
    inputs: Record<string, unknown>;
    outputs: Record<string, unknown>;
}

export interface WorkflowStats {
    total_workflows: number;
    active_workflows: number;
    total_runs: number;
    success_rate: number;
}

export interface CreateWorkflowPayload {
    name: string;
    description?: string;
    status?: Workflow['status'];
}

export interface UpdateWorkflowPayload extends Partial<CreateWorkflowPayload> {}

export interface CreateNodePayload {
    type: string;
    label: string;
    config?: Record<string, unknown>;
    position_x: number;
    position_y: number;
}

export interface UpdateNodePayload extends Partial<CreateNodePayload> {}

export interface CreateEdgePayload {
    source_node_id: number;
    target_node_id: number;
    source_handle?: string;
    target_handle?: string;
}

// ── Workflows ──────────────────────────────────────────────────────────────

export function getWorkflows(params?: Record<string, unknown>) {
    return api.get<PaginatedResponse<Workflow>>('/workflows', { params });
}

export function getWorkflow(id: number) {
    return api.get<{ data: Workflow }>(`/workflows/${id}`);
}

export function createWorkflow(payload: CreateWorkflowPayload) {
    return api.post<{ data: Workflow }>('/workflows', payload);
}

export function updateWorkflow(id: number, payload: UpdateWorkflowPayload) {
    return api.put<{ data: Workflow }>(`/workflows/${id}`, payload);
}

export function deleteWorkflow(id: number) {
    return api.delete(`/workflows/${id}`);
}

// ── Catalog & Stats ────────────────────────────────────────────────────────

export function getNodeCatalog() {
    return api.get<{ data: NodeCatalogItem[] }>('/workflows/nodes/catalog');
}

export function getStats() {
    return api.get<{ data: WorkflowStats }>('/workflows/stats');
}

// ── Nodes ──────────────────────────────────────────────────────────────────

export function createNode(workflowId: number, payload: CreateNodePayload) {
    return api.post<{ data: WorkflowNode }>(`/workflows/${workflowId}/nodes`, payload);
}

export function updateNode(workflowId: number, nodeId: number, payload: UpdateNodePayload) {
    return api.put<{ data: WorkflowNode }>(`/workflows/${workflowId}/nodes/${nodeId}`, payload);
}

export function deleteNode(workflowId: number, nodeId: number) {
    return api.delete(`/workflows/${workflowId}/nodes/${nodeId}`);
}

// ── Edges ──────────────────────────────────────────────────────────────────

export function createEdge(workflowId: number, payload: CreateEdgePayload) {
    return api.post<{ data: WorkflowEdge }>(`/workflows/${workflowId}/edges`, payload);
}

export function deleteEdge(workflowId: number, edgeId: number) {
    return api.delete(`/workflows/${workflowId}/edges/${edgeId}`);
}

// ── Runs ───────────────────────────────────────────────────────────────────

export function getWorkflowRuns(workflowId: number, params?: Record<string, unknown>) {
    return api.get<PaginatedResponse<WorkflowRun>>(`/workflows/${workflowId}/runs`, { params });
}

export function getWorkflowRun(workflowId: number, runId: number) {
    return api.get<{ data: WorkflowRun }>(`/workflows/${workflowId}/runs/${runId}`);
}

export function triggerWorkflow(workflowId: number, input?: Record<string, unknown>) {
    return api.post<{ data: WorkflowRun }>(`/workflows/${workflowId}/trigger`, { input });
}
