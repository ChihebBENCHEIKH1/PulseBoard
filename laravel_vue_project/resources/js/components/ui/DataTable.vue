<template>
  <div class="overflow-hidden rounded-xl border border-gray-700 bg-gray-800">
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-700">
        <thead class="bg-gray-900/50">
          <tr>
            <th
              v-for="col in columns"
              :key="col.key"
              :class="[
                'px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-400',
                col.align === 'center' && 'text-center',
                col.align === 'right' && 'text-right',
                col.width,
              ]"
            >
              {{ col.label }}
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-700/50">
          <template v-if="loading">
            <tr v-for="i in skeletonRows" :key="i">
              <td v-for="col in columns" :key="col.key" class="px-4 py-3">
                <div class="h-4 w-3/4 animate-pulse rounded bg-gray-700" />
              </td>
            </tr>
          </template>
          <template v-else-if="rows.length">
            <tr
              v-for="(row, idx) in rows"
              :key="rowKey ? row[rowKey] : idx"
              class="transition-colors hover:bg-gray-700/30"
            >
              <td
                v-for="col in columns"
                :key="col.key"
                :class="[
                  'px-4 py-3 text-sm text-gray-300',
                  col.align === 'center' && 'text-center',
                  col.align === 'right' && 'text-right',
                ]"
              >
                <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">
                  {{ row[col.key] }}
                </slot>
              </td>
            </tr>
          </template>
          <tr v-else>
            <td :colspan="columns.length" class="px-4 py-12 text-center">
              <slot name="empty">
                <p class="text-sm text-gray-500">No data available.</p>
              </slot>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
export interface TableColumn {
  key: string;
  label: string;
  align?: 'left' | 'center' | 'right';
  width?: string;
}

interface Props {
  columns: TableColumn[];
  rows: Record<string, any>[];
  loading?: boolean;
  rowKey?: string;
  skeletonRows?: number;
}

withDefaults(defineProps<Props>(), {
  loading: false,
  rowKey: '',
  skeletonRows: 5,
});
</script>
