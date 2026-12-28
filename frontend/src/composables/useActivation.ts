import type { Ref } from 'vue'
import { useConfirm } from '@/composables/useConfirm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'

/** Confirmed deactivate and reactivate for any record that has those endpoints. */
export function useActivation<T extends { id: number; name: string }>(
  url: string,
  record: Ref<T | null>,
  label: string,
) {
  const toast = useToast()
  const { confirm } = useConfirm()

  async function setActive(active: boolean): Promise<void> {
    const target = record.value
    if (!target) return
    const verb = active ? 'Reactivate' : 'Deactivate'
    const ok = await confirm({
      title: `${verb} ${label}`,
      message: active
        ? `${target.name} will be available for use again.`
        : `${target.name} will be marked inactive. The record and its history are kept.`,
      confirmLabel: verb,
      danger: !active,
    })
    if (!ok) return
    try {
      const { data } = active
        ? await api.post<{ data: T }>(`${url}/${target.id}/reactivate`)
        : await api.delete<{ data: T }>(`${url}/${target.id}`)
      record.value = { ...target, ...data.data }
      toast.success(`${target.name} ${active ? 'reactivated' : 'deactivated'}.`)
    } catch (thrown) {
      toast.error(parseError(thrown).message)
    }
  }

  return { setActive }
}
