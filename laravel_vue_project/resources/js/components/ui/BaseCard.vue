<template>
  <div
    :class="[
      'rounded-xl border border-gray-700 bg-gray-800 shadow-sm',
      padding && 'overflow-hidden',
    ]"
  >
    <div v-if="$slots.header || title" class="border-b border-gray-700 px-6 py-4">
      <slot name="header">
        <div class="flex items-center justify-between">
          <div>
            <h3 v-if="title" class="text-base font-semibold text-gray-100">{{ title }}</h3>
            <p v-if="subtitle" class="mt-0.5 text-sm text-gray-400">{{ subtitle }}</p>
          </div>
          <slot name="header-actions" />
        </div>
      </slot>
    </div>
    <div :class="padding ? 'px-6 py-4' : ''">
      <slot />
    </div>
    <div v-if="$slots.footer" class="border-t border-gray-700 px-6 py-4">
      <slot name="footer" />
    </div>
  </div>
</template>

<script setup lang="ts">
interface Props {
  title?: string;
  subtitle?: string;
  padding?: boolean;
}

withDefaults(defineProps<Props>(), {
  title: '',
  subtitle: '',
  padding: true,
});
</script>
