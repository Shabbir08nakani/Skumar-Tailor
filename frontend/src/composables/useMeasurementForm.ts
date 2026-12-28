import { ref } from 'vue'
import { useForm } from '@/composables/useForm'
import { api } from '@/services/api'
import type { Measurement, MeasurementField } from '@/types'
import { today } from '@/utils/format'

/** Field definitions plus the form state shared by the new and edit screens. */
export function useMeasurementForm() {
  const fields = ref<MeasurementField[]>([])
  const form = useForm(() => ({
    title: '',
    measured_on: today(),
    notes: '',
    values: {} as Record<string, string>,
  }))

  async function loadFields(): Promise<void> {
    const { data } = await api.get<{ data: MeasurementField[] }>('/api/v1/measurement-fields')
    fields.value = data.data
  }

  function fill(record: Measurement): void {
    form.reset({
      title: record.title ?? '',
      measured_on: record.measured_on,
      notes: record.notes ?? '',
      values: { ...record.values },
    })
  }

  return { ...form, fields, loadFields, fill }
}
