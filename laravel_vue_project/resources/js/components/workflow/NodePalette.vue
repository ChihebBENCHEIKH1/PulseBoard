<script setup lang="ts">
import { computed } from 'vue';
import type { NodeCatalogItem } from '@/api/workflows';

interface Props {
    catalog: NodeCatalogItem[];
}

const props = defineProps<Props>();

const groupedCatalog = computed(() => {
    const groups: Record<string, NodeCatalogItem[]> = {
        trigger: [],
        action: [],
        condition: [],
    };
    for (const item of props.catalog) {
        const cat = item.category?.toLowerCase() ?? 'action';
        if (cat.includes('trigger')) groups.trigger.push(item);
        else if (cat.includes('condition')) groups.condition.push(item);
        else groups.action.push(item);
    }
    return groups;
});

const sectionMeta: Record<string, { title: string; color: string; border: string }> = {
    trigger: { title: 'Triggers', color: 'text-purple-400', border: 'border-l-purple-500' },
    action: { title: 'Actions', color: 'text-blue-400', border: 'border-l-blue-500' },
    condition: { title: 'Conditions', color: 'text-green-400', border: 'border-l-green-500' },
};

function iconForCategory(category: string): string {
    if (category === 'trigger') return 'play';
    if (category === 'condition') return 'if';
    return 'act';
}

function onDragStart(event: DragEvent, item: NodeCatalogItem) {
    if (!event.dataTransfer) return;
    event.dataTransfer.setData('application/ghostwire-node', JSON.stringify(item));
    event.dataTransfer.effectAllowed = 'move';
}
</script>

<template>
    <aside class="flex h-full w-64 shrink-0 flex-col border-r border-gray-700 bg-gray-900">
        <div class="border-b border-gray-700 px-4 py-3">
            <h2 class="text-sm font-semibold text-gray-200">Node Palette</h2>
            <p class="mt-0.5 text-xs text-gray-500">Drag nodes onto the canvas</p>
        </div>
        <div class="flex-1 overflow-y-auto px-3 py-3 space-y-5">
            <div
                v-for="(items, category) in groupedCatalog"
                :key="category"
            >
                <template v-if="items.length">
                    <h3 :class="['mb-2 text-xs font-semibold uppercase tracking-wider', sectionMeta[category].color]">
                        {{ sectionMeta[category].title }}
                    </h3>
                    <div class="space-y-1.5">
                        <div
                            v-for="item in items"
                            :key="item.type"
                            draggable="true"
                            class="group flex cursor-grab items-start gap-2.5 rounded-lg border border-gray-700/60 bg-gray-800/60 px-3 py-2.5 transition-colors hover:border-gray-600 hover:bg-gray-800 active:cursor-grabbing"
                            :class="sectionMeta[category].border + ' border-l-2'"
                            @dragstart="onDragStart($event, item)"
                        >
                            <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded bg-gray-700/80 text-[10px] font-bold uppercase text-gray-400 group-hover:text-gray-300">
                                {{ iconForCategory(String(category)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-medium text-gray-200 group-hover:text-gray-100">
                                    {{ item.label }}
                                </p>
                                <p v-if="item.description" class="mt-0.5 truncate text-[11px] text-gray-500">
                                    {{ item.description }}
                                </p>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
            <div v-if="catalog.length === 0" class="py-8 text-center text-xs text-gray-500">
                No nodes available
            </div>
        </div>
    </aside>
</template>
