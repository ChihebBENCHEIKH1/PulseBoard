import { createRouter, createWebHistory } from 'vue-router';
import type { RouteRecordRaw } from 'vue-router';

const routes: RouteRecordRaw[] = [
    {
        path: '/',
        component: () => import('@/layouts/AppLayout.vue'),
        children: [
            {
                path: '',
                name: 'dashboard',
                component: () => import('@/pages/Dashboard.vue'),
                meta: { title: 'Dashboard', requiresAuth: true },
            },
            {
                path: 'workflows',
                name: 'workflows',
                component: () => import('@/pages/workflows/WorkflowIndex.vue'),
                meta: { title: 'Workflows', requiresAuth: true },
            },
            {
                path: 'workflows/:id/edit',
                name: 'workflow.edit',
                component: () => import('@/pages/workflows/WorkflowBuilder.vue'),
                meta: { title: 'Workflow Builder', requiresAuth: true },
            },
            {
                path: 'workflows/:id/runs',
                name: 'workflow.runs',
                component: () => import('@/pages/workflows/WorkflowRuns.vue'),
                meta: { title: 'Run History', requiresAuth: true },
            },
            {
                path: 'workflows/:id/runs/:runId',
                name: 'workflow.run.detail',
                component: () => import('@/pages/workflows/WorkflowRunDetail.vue'),
                meta: { title: 'Run Detail', requiresAuth: true },
            },
        ],
    },
    {
        path: '/auth',
        component: () => import('@/layouts/AuthLayout.vue'),
        children: [
            {
                path: 'login',
                name: 'login',
                component: () => import('@/pages/auth/Login.vue'),
                meta: { title: 'Sign In', guest: true },
            },
            {
                path: 'register',
                name: 'register',
                component: () => import('@/pages/auth/Register.vue'),
                meta: { title: 'Create Account', guest: true },
            },
        ],
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach((to) => {
    document.title = `${to.meta.title ?? 'FlowForge'} — FlowForge`;

    const token = localStorage.getItem('token');

    if (to.meta.requiresAuth && !token) {
        return { name: 'login' };
    }

    if (to.meta.guest && token) {
        return { name: 'dashboard' };
    }
});

export default router;
