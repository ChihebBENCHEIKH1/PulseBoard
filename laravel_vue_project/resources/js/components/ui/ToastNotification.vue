<template>
  <Transition
    enter-active-class="transition duration-300 ease-out"
    enter-from-class="translate-y-2 opacity-0"
    enter-to-class="translate-y-0 opacity-100"
    leave-active-class="transition duration-200 ease-in"
    leave-from-class="translate-y-0 opacity-100"
    leave-to-class="translate-y-2 opacity-0"
  >
    <div
      v-if="visible"
      :class="[
        'pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg border p-4 shadow-lg',
        typeClasses[type],
      ]"
      role="alert"
    >
      <svg v-if="type === 'success'" class="h-5 w-5 shrink-0 text-green-400" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
      </svg>
      <svg v-else-if="type === 'error'" class="h-5 w-5 shrink-0 text-red-400" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
      </svg>
      <svg v-else class="h-5 w-5 shrink-0 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd" />
      </svg>

      <div class="flex-1 min-w-0">
        <p v-if="title" class="text-sm font-semibold text-gray-100">{{ title }}</p>
        <p :class="['text-sm', title ? 'mt-0.5 text-gray-400' : 'text-gray-200']">{{ message }}</p>
      </div>

      <button
        v-if="dismissible"
        class="shrink-0 text-gray-500 hover:text-gray-300 transition-colors"
        @click="dismiss"
      >
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
        </svg>
      </button>
    </div>
  </Transition>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';

export type ToastType = 'success' | 'error' | 'info';

interface Props {
  type?: ToastType;
  message: string;
  title?: string;
  duration?: number;
  dismissible?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  type: 'info',
  title: '',
  duration: 5000,
  dismissible: true,
});

const emit = defineEmits<{
  dismiss: [];
}>();

const visible = ref(false);
let timer: ReturnType<typeof setTimeout> | null = null;

const typeClasses: Record<ToastType, string> = {
  success: 'bg-gray-800 border-green-500/30',
  error: 'bg-gray-800 border-red-500/30',
  info: 'bg-gray-800 border-blue-500/30',
};

function dismiss() {
  visible.value = false;
  emit('dismiss');
}

function startTimer() {
  if (props.duration > 0) {
    timer = setTimeout(dismiss, props.duration);
  }
}

onMounted(() => {
  visible.value = true;
  startTimer();
});

onUnmounted(() => {
  if (timer) clearTimeout(timer);
});
</script>
