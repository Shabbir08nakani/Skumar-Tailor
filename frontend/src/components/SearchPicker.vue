<script setup lang="ts" generic="T extends { id: number }">
import { onScopeDispose, ref, shallowRef, watch } from 'vue'
import FormField from '@/components/ui/FormField.vue'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import type { Paginated } from '@/types'

/** Type to search a list endpoint and pick one active record. */
const props = defineProps<{
  url: string
  label: string
  action: string
  hint: string
  emptyText: string
  describe: (record: T) => string
  busy?: boolean
}>()
const emit = defineEmits<{ select: [record: T] }>()

const search = ref('')
const results = shallowRef<T[] | null>(null)
const error = ref('')
let latest = 0
let timer: ReturnType<typeof setTimeout> | undefined

async function find(term: string, request: number): Promise<void> {
  try {
    const { data } = await api.get<Paginated<T>>(props.url, {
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

function choose(record: T): void {
  search.value = ''
  emit('select', record)
}
</script>

<template>
  <div class="max-w-xl">
    <FormField :label="label" :error="error" :hint="hint">
      <template #default="{ id }">
        <input
          :id="id"
          v-model="search"
          type="search"
          class="input"
          autocomplete="off"
          @keydown.enter.prevent
        />
      </template>
    </FormField>

    <p v-if="results && results.length === 0" class="mt-2 text-sm text-muted" role="status">
      {{ emptyText }}
    </p>
    <ul v-else-if="results" class="mt-2 divide-y divide-line rounded-control border border-line">
      <li
        v-for="record in results"
        :key="record.id"
        class="flex items-center justify-between gap-3 p-2 text-sm"
      >
        <span>{{ describe(record) }}</span>
        <button type="button" class="btn-secondary" :disabled="busy" @click="choose(record)">
          {{ action }}
        </button>
      </li>
    </ul>
  </div>
</template>
