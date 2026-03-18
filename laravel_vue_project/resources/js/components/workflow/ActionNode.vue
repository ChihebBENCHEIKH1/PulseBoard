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
    if (t.includes('http') || t.includes('api')) return 'API';
    if (t.includes('email') || t.includes('mail')) return 'mail';
    if (t.includes('delay') || t.includes('wait')) return 'wait';
    if (t.includes('transform')) return 'fn';
    return 'act';
});
</script>

<template>
    <div
        :class="[
            'relative min-w-[180px] rounded-lg border-l-4 border-l-blue-500 border border-gray-700 bg-gray-800 shadow-lg transition-shadow',
            selected ? 'ring-2 ring-blue-500/60 shadow-blue-500/20' : 'hover:shadow-xl',
        ]"
    >
        <Handle
            type="target"
            :position="Position.Top"
            class="!h-3 !w-3 !rounded-full !border-2 !border-blue-500 !bg-gray-900"
        />
        <div class="flex items-center gap-3 px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-blue-900/50 text-xs font-bold uppercase text-blue-300">
                {{ iconText }}
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-gray-100">{{ data.label }}</p>
                <span class="inline-block mt-1 rounded-full bg-blue-900/40 px-2 py-0.5 text-[10px] font-medium text-blue-300 ring-1 ring-blue-500/30">
                    {{ data.type }}
                </span>
            </div>
        </div>
        <Handle
            type="source"
            :position="Position.Bottom"
            class="!h-3 !w-3 !rounded-full !border-2 !border-blue-500 !bg-gray-900"
        />
    </div>
</template>
