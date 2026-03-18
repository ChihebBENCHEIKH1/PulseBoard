<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { RouterLink, RouterView, useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const sidebarOpen = ref(false);
const route = useRoute();
const auth = useAuthStore();

onMounted(() => {
    auth.fetchUser();
});

const navigation = [
    { name: 'Dashboard', to: '/', icon: 'chart-bar' },
    { name: 'Workflows', to: '/workflows', icon: 'workflow' },
];
</script>

<template>
    <div class="min-h-screen bg-gray-950 text-gray-100">
        <!-- Mobile sidebar backdrop -->
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-40 bg-black/60 lg:hidden"
            @click="sidebarOpen = false"
        />

        <!-- Sidebar -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-gray-800 bg-gray-900 transition-transform lg:translate-x-0',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <!-- Logo -->
            <div class="flex h-16 items-center gap-3 border-b border-gray-800 px-6">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold">
                    FF
                </div>
                <span class="text-lg font-semibold tracking-tight">FlowForge</span>
            </div>

            <!-- Nav -->
            <nav class="flex-1 space-y-1 px-3 py-4">
                <RouterLink
                    v-for="item in navigation"
                    :key="item.name"
                    :to="item.to"
                    :class="[
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                        route.path === item.to || route.path.startsWith(item.to + '/')
                            ? 'bg-gray-800 text-white'
                            : 'text-gray-400 hover:bg-gray-800/50 hover:text-gray-200',
                    ]"
                >
                    {{ item.name }}
                </RouterLink>
            </nav>

            <!-- User section -->
            <div class="border-t border-gray-800 px-3 py-4">
                <div class="flex items-center justify-between px-3">
                    <span class="truncate text-sm text-gray-400">{{ auth.user?.name }}</span>
                    <button
                        class="text-sm text-gray-500 transition-colors hover:text-red-400"
                        @click="auth.logout()"
                    >
                        Logout
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main content -->
        <div class="lg:pl-64">
            <!-- Top bar -->
            <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-gray-800 bg-gray-950/80 px-6 backdrop-blur-sm">
                <button
                    class="text-gray-400 hover:text-white lg:hidden"
                    @click="sidebarOpen = true"
                >
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <h1 class="text-lg font-semibold">{{ route.meta.title }}</h1>
            </header>

            <!-- Page content -->
            <main class="p-6">
                <RouterView />
            </main>
        </div>
    </div>
</template>
