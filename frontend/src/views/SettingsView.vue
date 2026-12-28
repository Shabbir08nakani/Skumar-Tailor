<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import ShopDetailsForm from '@/components/settings/ShopDetailsForm.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'

const toast = useToast()
const allowNegative = ref(false)
const loading = ref(true)
const error = ref('')

async function load(): Promise<void> {
  try {
    const { data } = await api.get<{ data: { allow_negative_stock: boolean } }>('/api/v1/settings')
    allowNegative.value = data.data.allow_negative_stock
  } catch (thrown) {
    error.value = parseError(thrown).message
  } finally {
    loading.value = false
  }
}

async function save(): Promise<void> {
  try {
    await api.patch('/api/v1/settings', { allow_negative_stock: allowNegative.value })
    toast.success('Setting saved.')
  } catch (thrown) {
    allowNegative.value = !allowNegative.value
    toast.error(parseError(thrown).message)
  }
}

onMounted(load)
</script>

<template>
  <PageHeader title="Settings" />
  <ErrorMessage :message="error" />

  <ShopDetailsForm />

  <section class="card">
    <h3 class="font-semibold">Stock</h3>
    <label class="mt-3 flex items-start gap-3 text-sm">
      <input
        v-model="allowNegative"
        type="checkbox"
        class="mt-1"
        :disabled="loading"
        @change="save"
      />
      <span>
        Allow stock to go below zero
        <span class="block text-muted">Only a Super Admin can do it, and must give a reason.</span>
      </span>
    </label>
  </section>

  <section class="card space-y-2">
    <h3 class="font-semibold">Manage</h3>
    <p><RouterLink class="link" to="/roles">Staff roles and permissions</RouterLink></p>
    <p>
      <RouterLink class="link" to="/settings/measurement-fields">Measurement fields</RouterLink>
    </p>
  </section>
</template>
