import { onMounted, onScopeDispose, reactive, ref, shallowRef, watch } from 'vue'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import type { Paginated } from '@/types'

/** Search, filters, sorting and pagination for any list endpoint. */
export function useList<T>(
  url: string,
  defaultSort = 'name',
  defaultDirection: 'asc' | 'desc' = 'asc',
) {
  const query = reactive({
    search: '',
    status: '',
    role: '',
    payment_status: '',
    sort: defaultSort,
    direction: defaultDirection,
    page: 1,
  })
  const rows = shallowRef<T[]>([])
  const meta = ref<Paginated<T>['meta']>({ current_page: 1, last_page: 1, total: 0 })
  const loading = ref(false)
  const error = ref('')
  let latest = 0
  let timer: ReturnType<typeof setTimeout> | undefined

  async function load(): Promise<void> {
    const request = ++latest
    loading.value = true
    error.value = ''
    try {
      const params = Object.fromEntries(Object.entries(query).filter(([, value]) => value !== ''))
      const { data } = await api.get<Paginated<T>>(url, { params })
      // A slower, older request must not overwrite a newer result.
      if (request !== latest) return
      rows.value = data.data
      meta.value = data.meta
    } catch (thrown) {
      if (request === latest) error.value = parseError(thrown).message
    } finally {
      if (request === latest) loading.value = false
    }
  }

  function toggleSort(key: string): void {
    query.direction = query.sort === key && query.direction === 'asc' ? 'desc' : 'asc'
    query.sort = key
  }

  // Changing what is listed goes back to page one.
  watch(
    () => [
      query.search,
      query.status,
      query.role,
      query.payment_status,
      query.sort,
      query.direction,
    ],
    () => {
      clearTimeout(timer)
      timer = setTimeout(() => {
        if (query.page === 1) void load()
        else query.page = 1
      }, 300)
    },
  )
  watch(() => query.page, load)
  onMounted(load)
  onScopeDispose(() => clearTimeout(timer))

  return { query, rows, meta, loading, error, load, toggleSort }
}
