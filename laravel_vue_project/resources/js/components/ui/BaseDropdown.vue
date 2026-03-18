<template>
  <div class="relative inline-block text-left" ref="dropdownRef">
    <div @click="toggle">
      <slot name="trigger">
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-gray-700 bg-gray-800 px-3 py-2 text-sm font-medium text-gray-300 hover:bg-gray-700 transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 focus:ring-offset-gray-900"
        >
          {{ label }}
          <svg class="h-4 w-4 text-gray-500" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 011.06 0L10 11.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 9.28a.75.75 0 010-1.06z" clip-rule="evenodd" />
          </svg>
        </button>
      </slot>
    </div>

    <Transition
      enter-active-class="transition duration-100 ease-out"
      enter-from-class="opacity-0 scale-95"
      enter-to-class="opacity-100 scale-100"
      leave-active-class="transition duration-75 ease-in"
      leave-from-class="opacity-100 scale-100"
      leave-to-class="opacity-0 scale-95"
    >
      <div
        v-if="open"
        :class="[
          'absolute z-50 mt-1 min-w-[12rem] rounded-lg border border-gray-700 bg-gray-800 py-1 shadow-xl',
          alignRight ? 'right-0' : 'left-0',
        ]"
      >
        <template v-for="(item, idx) in items" :key="item.key ?? idx">
          <div v-if="item.divider" class="my-1 border-t border-gray-700" />
          <button
            v-else
            :disabled="item.disabled"
            :class="[
              'flex w-full items-center gap-2 px-3 py-2 text-left text-sm transition-colors',
              item.disabled
                ? 'text-gray-600 cursor-not-allowed'
                : item.danger
                  ? 'text-red-400 hover:bg-red-900/30'
                  : 'text-gray-300 hover:bg-gray-700/60',
            ]"
            @click="onSelect(item)"
          >
            <component v-if="item.icon" :is="item.icon" class="h-4 w-4 shrink-0" />
            {{ item.label }}
          </button>
        </template>
      </div>
    </Transition>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted, type Component } from 'vue';

export interface DropdownItem {
  key?: string;
  label?: string;
  icon?: Component;
  disabled?: boolean;
  danger?: boolean;
  divider?: boolean;
}

interface Props {
  items: DropdownItem[];
  label?: string;
  alignRight?: boolean;
}

withDefaults(defineProps<Props>(), {
  label: 'Options',
  alignRight: false,
});

const emit = defineEmits<{
  select: [item: DropdownItem];
}>();

const open = ref(false);
const dropdownRef = ref<HTMLElement | null>(null);

function toggle() {
  open.value = !open.value;
}

function onSelect(item: DropdownItem) {
  if (item.disabled) return;
  emit('select', item);
  open.value = false;
}

function onClickOutside(e: MouseEvent) {
  if (dropdownRef.value && !dropdownRef.value.contains(e.target as Node)) {
    open.value = false;
  }
}

onMounted(() => document.addEventListener('click', onClickOutside));
onUnmounted(() => document.removeEventListener('click', onClickOutside));
</script>
