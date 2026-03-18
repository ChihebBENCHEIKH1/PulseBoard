<script setup lang="ts">
</script>

<template>
    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <div
                v-for="stat in [
                    { label: 'Total Workflows', value: '0' },
                    { label: 'Runs Today', value: '0' },
                    { label: 'Success Rate', value: '—' },
                    { label: 'Avg Duration', value: '—' },
                ]"
                :key="stat.label"
                class="rounded-xl border border-gray-800 bg-gray-900 p-6"
            >
                <p class="text-sm text-gray-400">{{ stat.label }}</p>
                <p class="mt-2 text-3xl font-bold text-white">{{ stat.value }}</p>
            </div>
        </div>
    </div>
</template>
