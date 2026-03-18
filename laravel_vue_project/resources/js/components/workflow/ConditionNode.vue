<script setup lang="ts">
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

defineProps<Props>();
</script>

<template>
    <div
        :class="[
            'relative min-w-[180px] rounded-lg border-l-4 border-l-green-500 border border-gray-700 bg-gray-800 shadow-lg transition-shadow',
            selected ? 'ring-2 ring-green-500/60 shadow-green-500/20' : 'hover:shadow-xl',
        ]"
    >
        <Handle
            type="target"
            :position="Position.Top"
            class="!h-3 !w-3 !rounded-full !border-2 !border-green-500 !bg-gray-900"
        />
        <div class="flex items-center gap-3 px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-green-900/50">
                <!-- Diamond indicator -->
                <div class="h-4 w-4 rotate-45 rounded-sm bg-green-500/70" />
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-gray-100">{{ data.label }}</p>
                <span class="inline-block mt-1 rounded-full bg-green-900/40 px-2 py-0.5 text-[10px] font-medium text-green-300 ring-1 ring-green-500/30">
                    {{ data.type }}
                </span>
            </div>
        </div>
        <!-- True branch (left) -->
        <Handle
            id="true"
            type="source"
            :position="Position.Bottom"
            :style="{ left: '30%' }"
            class="!h-3 !w-3 !rounded-full !border-2 !border-green-500 !bg-gray-900"
        />
        <span class="absolute bottom-[-18px] text-[9px] font-medium text-green-400" style="left: calc(30% - 8px)">true</span>
        <!-- False branch (right) -->
        <Handle
            id="false"
            type="source"
            :position="Position.Bottom"
            :style="{ left: '70%' }"
            class="!h-3 !w-3 !rounded-full !border-2 !border-red-500 !bg-gray-900"
        />
        <span class="absolute bottom-[-18px] text-[9px] font-medium text-red-400" style="left: calc(70% - 10px)">false</span>
    </div>
</template>
