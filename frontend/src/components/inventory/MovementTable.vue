<script setup lang="ts">
import { computed } from 'vue'
import DataTable from '@/components/ui/DataTable.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import { useList } from '@/composables/useList'
import { useAuthStore } from '@/stores/auth'
import type { Column, InventoryMovement } from '@/types'
import { formatDate } from '@/utils/format'

const props = defineProps<{ itemId: number; canCorrect: boolean }>()
defineEmits<{ correct: [movement: InventoryMovement] }>()

const auth = useAuthStore()
const { query, rows, meta, loading, error, load } = useList<InventoryMovement>(
  `/api/v1/inventory-items/${props.itemId}/movements`,
)
defineExpose({ reload: () => (query.page === 1 ? load() : (query.page = 1)) })

const names = {
  in: 'Stock in',
  out: 'Stock out',
  adjust_in: 'Adjusted up',
  adjust_out: 'Adjusted down',
}
const columns = computed<Column[]>(() => [
  { key: 'moved_on', label: 'Date' },
  { key: 'type', label: 'Type' },
  { key: 'quantity', label: 'Quantity' },
  { key: 'balance_after', label: 'Balance' },
  { key: 'reason', label: 'Reason' },
  { key: 'recorded_by', label: 'By' },
  ...(props.canCorrect && auth.can('inventory.adjust') ? [{ key: 'actions', label: '' }] : []),
])
</script>

<template>
  <section class="space-y-3">
    <h3 class="text-lg font-semibold">Stock history</h3>
    <ErrorMessage :message="error" />
    <DataTable
      :columns="columns"
      :rows="rows"
      :loading="loading"
      empty-text="No stock entries yet."
    >
      <template #moved_on="{ row }">{{ formatDate(row.moved_on) }}</template>
      <template #type="{ row }">{{ names[row.type] }}</template>
      <template #reason="{ row }">
        {{ row.reason || '-' }}
        <span v-if="row.reference" class="text-muted">({{ row.reference }})</span>
      </template>
      <template #actions="{ row }">
        <button type="button" class="btn-ghost" @click="$emit('correct', row)">Correct</button>
      </template>
    </DataTable>
    <PaginationBar
      :page="meta.current_page"
      :last-page="meta.last_page"
      :total="meta.total"
      @change="query.page = $event"
    />
  </section>
</template>
