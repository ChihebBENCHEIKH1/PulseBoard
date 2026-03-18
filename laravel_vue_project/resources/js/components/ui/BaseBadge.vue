<template>
  <span
    :class="[
      'inline-flex items-center rounded-full font-medium',
      sizeClasses[size],
      colorClasses[color],
    ]"
  >
    <slot />
  </span>
</template>

<script setup lang="ts">
export type BadgeColor = 'green' | 'yellow' | 'red' | 'gray' | 'blue' | 'indigo';
export type BadgeSize = 'sm' | 'md' | 'lg';

interface Props {
  color?: BadgeColor;
  size?: BadgeSize;
}

withDefaults(defineProps<Props>(), {
  color: 'gray',
  size: 'md',
});

const colorClasses: Record<BadgeColor, string> = {
  green: 'bg-green-900/50 text-green-300 ring-1 ring-green-500/30',
  yellow: 'bg-yellow-900/50 text-yellow-300 ring-1 ring-yellow-500/30',
  red: 'bg-red-900/50 text-red-300 ring-1 ring-red-500/30',
  gray: 'bg-gray-700 text-gray-300 ring-1 ring-gray-600',
  blue: 'bg-blue-900/50 text-blue-300 ring-1 ring-blue-500/30',
  indigo: 'bg-indigo-900/50 text-indigo-300 ring-1 ring-indigo-500/30',
};

const sizeClasses: Record<BadgeSize, string> = {
  sm: 'px-1.5 py-0.5 text-xs',
  md: 'px-2 py-0.5 text-xs',
  lg: 'px-2.5 py-1 text-sm',
};
</script>
