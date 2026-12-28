<script setup lang="ts">
import { ref, useTemplateRef, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import MovementTable from '@/components/inventory/MovementTable.vue'
import StockForm from '@/components/inventory/StockForm.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { useActivation } from '@/composables/useActivation'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import type { InventoryItem, InventoryMovement } from '@/types'

const route = useRoute()
const auth = useAuthStore()
const item = ref<InventoryItem | null>(null)
const error = ref('')
const correcting = ref<InventoryMovement | null>(null)
const history = useTemplateRef<InstanceType<typeof MovementTable>>('history')
const { setActive } = useActivation('/api/v1/inventory-items', item, 'item')

async function load(): Promise<void> {
  const id = route.params.id
  if (!id) return
  error.value = ''
  try {
    const { data } = await api.get<{ data: InventoryItem }>(`/api/v1/inventory-items/${id}`)
    item.value = data.data
  } catch (thrown) {
    item.value = null
    error.value = parseError(thrown).message
  }
}

function saved(): void {
  void load()
  history.value?.reload()
}

watch(() => route.params.id, load, { immediate: true })
</script>

<template>
  <ErrorMessage :message="error" />
  <p v-if="!item && !error" class="text-sm text-muted" role="status">Loading...</p>

  <template v-if="item">
    <PageHeader :title="item.name" :subtitle="`${item.item_code} · ${item.category?.name}`">
      <RouterLink class="btn-secondary" to="/inventory">Back</RouterLink>
      <template v-if="item.is_active">
        <RouterLink
          v-if="auth.can('inventory.update')"
          class="btn-primary"
          :to="`/inventory/${item.id}/edit`"
          >Edit</RouterLink
        >
        <button
          v-if="auth.can('inventory.delete')"
          type="button"
          class="btn-danger"
          @click="setActive(false)"
        >
          Deactivate
        </button>
      </template>
      <button
        v-else-if="auth.can('inventory.delete')"
        type="button"
        class="btn-primary"
        @click="setActive(true)"
      >
        Reactivate
      </button>
    </PageHeader>

    <dl class="card grid gap-4 text-sm md:grid-cols-3">
      <div>
        <dt class="text-muted">In stock</dt>
        <dd class="text-3xl font-semibold">{{ item.available_quantity }} {{ item.unit }}</dd>
        <dd v-if="item.is_low" class="mt-1"><span class="badge-danger">Low stock</span></dd>
      </div>
      <div>
        <dt class="text-muted">Warn at</dt>
        <dd>{{ item.minimum_stock }} {{ item.unit }}</dd>
      </div>
      <div>
        <dt class="text-muted">Status</dt>
        <dd><StatusBadge :active="item.is_active" /></dd>
      </div>
      <div v-if="item.description" class="md:col-span-3">
        <dt class="text-muted">Description</dt>
        <dd class="whitespace-pre-line">{{ item.description }}</dd>
      </div>
    </dl>

    <StockForm
      v-if="item.is_active"
      :key="item.id"
      :item="item"
      :correcting="correcting"
      @saved="saved"
      @clear-correction="correcting = null"
    />
    <MovementTable
      ref="history"
      :key="item.id"
      :item-id="item.id"
      :can-correct="item.is_active"
      @correct="correcting = $event"
    />
  </template>
</template>
