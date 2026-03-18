<script setup lang="ts">
import { computed } from 'vue';
import { Handle, Position } from '@vue-flow/core';

interface Props {
    id: string;
    data: {
        label: string;
        type: string;
        config?: Record<string, unknown>;
    };
    selected?: boolean;
}

const props = defineProps<Props>();

const iconText = computed(() => {
    const t = props.data.type?.toLowerCase() ?? '';
    if (t.includes('webhook')) return 'webhook';
    if (t.includes('schedule') || t.includes('cron')) return 'clock';
    return 'play';
});
</script>

<template>
    <div
        :class="[
            'relative min-w-[180px] rounded-lg border-l-4 border-l-purple-500 border border-gray-700 bg-gray-800 shadow-lg transition-shadow',
            selected ? 'ring-2 ring-purple-500/60 shadow-purple-500/20' : 'hover:shadow-xl',
        ]"
    >
        <div class="flex items-center gap-3 px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-purple-900/50 text-xs font-bold uppercase text-purple-300">
                {{ iconText }}
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-gray-100">{{ data.label }}</p>
                <span class="inline-block mt-1 rounded-full bg-purple-900/40 px-2 py-0.5 text-[10px] font-medium text-purple-300 ring-1 ring-purple-500/30">
                    {{ data.type }}
                </span>
            </div>
        </div>
        <Handle
            type="source"
            :position="Position.Bottom"
            class="!h-3 !w-3 !rounded-full !border-2 !border-purple-500 !bg-gray-900"
        />
    </div>
</template>
