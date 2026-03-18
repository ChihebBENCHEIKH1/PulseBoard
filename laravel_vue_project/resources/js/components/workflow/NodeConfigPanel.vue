<script setup lang="ts">
import { ref, watch, computed } from 'vue';
import type { Node } from '@vue-flow/core';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseInput from '@/components/ui/BaseInput.vue';

interface ConfigSchemaField {
    type: 'string' | 'integer' | 'number' | 'boolean' | 'enum';
    label?: string;
    description?: string;
    default?: unknown;
    enum?: string[];
    required?: boolean;
}

interface Props {
    node: Node | null;
    open: boolean;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    save: [data: { label: string; config: Record<string, unknown> }];
    close: [];
}>();

const label = ref('');
const configValues = ref<Record<string, unknown>>({});

const configSchema = computed<Record<string, ConfigSchemaField>>(() => {
    return (props.node?.data?.configSchema as Record<string, ConfigSchemaField>) ?? {};
});

const nodeCategory = computed(() => {
    const type = props.node?.type ?? '';
    if (type.includes('trigger')) return 'trigger';
    if (type.includes('condition')) return 'condition';
    return 'action';
});

const categoryColors: Record<string, { badge: string; border: string }> = {
    trigger: { badge: 'bg-purple-900/40 text-purple-300 ring-1 ring-purple-500/30', border: 'border-l-purple-500' },
    action: { badge: 'bg-blue-900/40 text-blue-300 ring-1 ring-blue-500/30', border: 'border-l-blue-500' },
    condition: { badge: 'bg-green-900/40 text-green-300 ring-1 ring-green-500/30', border: 'border-l-green-500' },
};

watch(
    () => props.node,
    (n) => {
        if (n) {
            label.value = (n.data?.label as string) ?? '';
            const schema = configSchema.value;
            const existing = (n.data?.config as Record<string, unknown>) ?? {};
            const vals: Record<string, unknown> = {};
            for (const [key, field] of Object.entries(schema)) {
                vals[key] = existing[key] ?? field.default ?? (field.type === 'integer' || field.type === 'number' ? 0 : '');
            }
            configValues.value = vals;
        }
    },
    { immediate: true },
);

function onSave() {
    emit('save', {
        label: label.value,
        config: { ...configValues.value },
    });
}
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="duration-300 ease-out"
            enter-from-class="translate-x-full"
            enter-to-class="translate-x-0"
            leave-active-class="duration-200 ease-in"
            leave-from-class="translate-x-0"
            leave-to-class="translate-x-full"
        >
            <div
                v-if="open && node"
                class="fixed inset-y-0 right-0 z-50 flex w-96 flex-col border-l border-gray-700 bg-gray-900 shadow-2xl"
            >
                <!-- Header -->
                <div class="flex items-center justify-between border-b border-gray-700 px-5 py-4">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-semibold text-gray-100">Configure Node</h3>
                        <span
                            :class="[
                                'rounded-full px-2 py-0.5 text-[10px] font-medium',
                                categoryColors[nodeCategory].badge,
                            ]"
                        >
                            {{ node.data?.type ?? node.type }}
                        </span>
                    </div>
                    <button
                        class="rounded-md p-1 text-gray-400 hover:bg-gray-800 hover:text-gray-200 transition-colors"
                        @click="emit('close')"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </button>
                </div>

                <!-- Body -->
                <div class="flex-1 overflow-y-auto px-5 py-4 space-y-5">
                    <!-- Label -->
                    <BaseInput
                        v-model="label"
                        label="Label"
                        placeholder="Node label"
                    />

                    <!-- Dynamic config fields -->
                    <template v-if="Object.keys(configSchema).length">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500">Configuration</h4>
                        <div
                            v-for="(field, key) in configSchema"
                            :key="key"
                            class="space-y-1"
                        >
                            <!-- Enum / Select -->
                            <template v-if="field.type === 'enum' && field.enum?.length">
                                <label class="block text-sm font-medium text-gray-300">
                                    {{ field.label ?? key }}
                                    <span v-if="field.required" class="text-red-400">*</span>
                                </label>
                                <select
                                    :value="configValues[key]"
                                    class="block w-full rounded-lg border border-gray-700 bg-gray-800 px-3 py-2 text-sm text-gray-100 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1 focus:ring-offset-gray-900"
                                    @change="configValues[key] = ($event.target as HTMLSelectElement).value"
                                >
                                    <option v-for="opt in field.enum" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                                <p v-if="field.description" class="text-xs text-gray-500">{{ field.description }}</p>
                            </template>

                            <!-- Integer / Number -->
                            <template v-else-if="field.type === 'integer' || field.type === 'number'">
                                <BaseInput
                                    :model-value="String(configValues[key] ?? '')"
                                    type="number"
                                    :label="field.label ?? String(key)"
                                    :hint="field.description"
                                    :required="field.required"
                                    @update:model-value="configValues[key] = Number($event)"
                                />
                            </template>

                            <!-- String (default) -->
                            <template v-else>
                                <BaseInput
                                    :model-value="String(configValues[key] ?? '')"
                                    :label="field.label ?? String(key)"
                                    :hint="field.description"
                                    :required="field.required"
                                    @update:model-value="configValues[key] = $event"
                                />
                            </template>
                        </div>
                    </template>

                    <div v-else class="rounded-lg border border-gray-700/50 bg-gray-800/40 px-4 py-6 text-center">
                        <p class="text-xs text-gray-500">No configurable fields for this node type.</p>
                    </div>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-end gap-3 border-t border-gray-700 px-5 py-4">
                    <BaseButton variant="secondary" size="sm" @click="emit('close')">Cancel</BaseButton>
                    <BaseButton size="sm" @click="onSave">Save Changes</BaseButton>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
