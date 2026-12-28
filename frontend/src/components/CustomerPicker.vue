<script setup lang="ts">
import { onScopeDispose, ref, watch } from 'vue'
import FormField from '@/components/ui/FormField.vue'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import type { Customer, Paginated } from '@/types'

/** Finds one active customer by name, mobile or ID. */
const props = defineProps<{ label: string; action: string; busy?: boolean }>()
const emit = defineEmits<{ select: [customer: Customer] }>()

const search = ref('')
const results = ref<Customer[] | null>(null)
const error = ref('')
let latest = 0
let timer: ReturnType<typeof setTimeout> | undefined

async function find(term: string, request: number): Promise<void> {
  try {
    const { data } = await api.get<Paginated<Customer>>('/api/v1/customers', {
      params: { search: term, status: 'active', per_page: 8 },
    })
    if (request === latest) results.value = data.data
  } catch (thrown) {
    if (request === latest) error.value = parseError(thrown).message
  }
}

watch(search, (value) => {
  clearTimeout(timer)
  const request = ++latest
  const term = value.trim()
  results.value = null
  error.value = ''
  if (term.length >= 2) timer = setTimeout(() => find(term, request), 300)
})
onScopeDispose(() => clearTimeout(timer))

function choose(customer: Customer): void {
  search.value = ''
  emit('select', customer)
}
</script>

<template>
  <div class="max-w-xl">
    <FormField :label="props.label" :error="error" hint="Type a name, mobile number or customer ID">
      <template #default="{ id }">
        <input :id="id" v-model="search" type="search" class="input" autocomplete="off" />
      </template>
    </FormField>

    <p v-if="results && results.length === 0" class="mt-2 text-sm text-slate-500" role="status">
      No active customer matches.
    </p>
    <ul v-else-if="results" class="mt-2 divide-y divide-slate-100 rounded border border-slate-200">
      <li
        v-for="customer in results"
        :key="customer.id"
        class="flex items-center justify-between gap-3 p-2 text-sm"
      >
        <span>{{ customer.name }} · {{ customer.mobile_number }} · {{ customer.customer_id }}</span>
        <button type="button" class="btn-secondary" :disabled="busy" @click="choose(customer)">
          {{ action }}
        </button>
      </li>
    </ul>
  </div>
</template>
