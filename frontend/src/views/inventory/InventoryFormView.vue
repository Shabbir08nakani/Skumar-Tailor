<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import FormField from '@/components/ui/FormField.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import { useForm } from '@/composables/useForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import type { InventoryItem } from '@/types'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const id = computed(() => (route.name === 'inventory-edit' ? String(route.params.id) : null))
const categories = ref<{ id: number; name: string }[]>([])
const newCategory = ref('')
const loading = ref(true)
const loadError = ref('')

const { values, errors, message, submitting, reset, submit } = useForm(() => ({
  item_code: '',
  name: '',
  category_id: '' as number | '',
  unit: 'metre',
  minimum_stock: '0',
  opening_quantity: '',
  description: '',
}))

const step = computed(() => (values.unit === 'metre' ? '0.01' : '1'))

async function load(): Promise<void> {
  reset()
  loading.value = true
  loadError.value = ''
  try {
    const { data } = await api.get<{ data: typeof categories.value }>(
      '/api/v1/inventory-categories',
    )
    categories.value = data.data
    if (id.value) {
      const response = await api.get<{ data: InventoryItem }>(`/api/v1/inventory-items/${id.value}`)
      const item = response.data.data
      reset({
        item_code: item.item_code,
        name: item.name,
        category_id: item.category?.id ?? '',
        unit: item.unit,
        minimum_stock: item.minimum_stock,
        description: item.description ?? '',
      })
    }
  } catch (thrown) {
    loadError.value = parseError(thrown).message
  } finally {
    loading.value = false
  }
}

async function addCategory(): Promise<void> {
  if (!newCategory.value.trim()) return
  try {
    const { data } = await api.post<{ data: { id: number; name: string } }>(
      '/api/v1/inventory-categories',
      { name: newCategory.value.trim() },
    )
    categories.value.push(data.data)
    values.category_id = data.data.id
    newCategory.value = ''
  } catch (thrown) {
    toast.error(parseError(thrown).fields.name ?? parseError(thrown).message)
  }
}

async function save(): Promise<void> {
  await submit(async () => {
    const { opening_quantity, ...shared } = values
    const { data } = id.value
      ? await api.patch<{ data: InventoryItem }>(`/api/v1/inventory-items/${id.value}`, shared)
      : await api.post<{ data: InventoryItem }>('/api/v1/inventory-items', {
          ...shared,
          opening_quantity: opening_quantity || null,
        })
    toast.success(id.value ? 'Item updated.' : 'Item created.')
    await router.push(`/inventory/${data.data.id}`)
  })
}

watch(() => route.fullPath, load, { immediate: true })
</script>

<template>
  <PageHeader :title="id ? 'Edit item' : 'New item'" />
  <ErrorMessage :message="loadError" />
  <p v-if="loading" class="text-sm text-muted" role="status">Loading...</p>

  <form
    v-else-if="!loadError"
    class="card grid max-w-3xl gap-4 md:grid-cols-2"
    @submit.prevent="save"
  >
    <FormField label="Name" :error="errors.name">
      <template #default="{ id: fieldId }">
        <input :id="fieldId" v-model="values.name" class="input" maxlength="255" required />
      </template>
    </FormField>
    <FormField
      label="Cloth / item number"
      :error="errors.item_code"
      hint="Leave blank to generate one"
    >
      <template #default="{ id: fieldId }">
        <input
          :id="fieldId"
          v-model="values.item_code"
          class="input"
          maxlength="30"
          :required="!!id"
        />
      </template>
    </FormField>
    <div>
      <FormField label="Category" :error="errors.category_id">
        <template #default="{ id: fieldId }">
          <select :id="fieldId" v-model="values.category_id" class="input" required>
            <option value="" disabled>Choose</option>
            <option v-for="category in categories" :key="category.id" :value="category.id">
              {{ category.name }}
            </option>
          </select>
        </template>
      </FormField>
      <div class="mt-2 flex gap-2">
        <input
          v-model="newCategory"
          class="input"
          maxlength="60"
          placeholder="New category, e.g. Cloth"
          aria-label="New category name"
          @keydown.enter.prevent="addCategory"
        />
        <button type="button" class="btn-secondary" @click="addCategory">Add</button>
      </div>
    </div>
    <FormField label="Counted in" :error="errors.unit">
      <template #default="{ id: fieldId }">
        <select :id="fieldId" v-model="values.unit" class="input">
          <option value="metre">Metres</option>
          <option value="piece">Pieces</option>
          <option value="box">Boxes</option>
          <option value="roll">Rolls</option>
        </select>
      </template>
    </FormField>
    <FormField label="Warn when stock falls to" :error="errors.minimum_stock">
      <template #default="{ id: fieldId }">
        <input
          :id="fieldId"
          v-model="values.minimum_stock"
          class="input"
          type="number"
          min="0"
          :step="step"
          required
        />
      </template>
    </FormField>
    <FormField v-if="!id" label="Stock you have now (optional)" :error="errors.opening_quantity">
      <template #default="{ id: fieldId }">
        <input
          :id="fieldId"
          v-model="values.opening_quantity"
          class="input"
          type="number"
          min="0"
          :step="step"
        />
      </template>
    </FormField>
    <FormField class="md:col-span-2" label="Description (optional)" :error="errors.description">
      <template #default="{ id: fieldId }">
        <textarea
          :id="fieldId"
          v-model="values.description"
          class="input"
          rows="3"
          maxlength="2000"
        />
      </template>
    </FormField>

    <ErrorMessage class="md:col-span-2" :message="message" />
    <div class="flex gap-2 md:col-span-2">
      <button type="submit" class="btn-primary" :disabled="submitting">
        {{ submitting ? 'Saving...' : 'Save' }}
      </button>
      <RouterLink class="btn-secondary" :to="id ? `/inventory/${id}` : '/inventory'"
        >Cancel</RouterLink
      >
    </div>
  </form>
</template>
