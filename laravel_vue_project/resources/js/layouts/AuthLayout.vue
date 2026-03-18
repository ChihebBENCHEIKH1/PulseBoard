<script setup lang="ts">
import { RouterView } from 'vue-router';
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-gray-950 px-4">
        <div class="w-full max-w-md">
            <div class="mb-8 text-center">
                <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-600 text-lg font-bold text-white">
                    FF
                </div>
                <h1 class="text-2xl font-bold text-white">FlowForge</h1>
                <p class="mt-1 text-sm text-gray-400">Workflow Automation Engine</p>
            </div>
            <RouterView />
        </div>
    </div>
</template>
