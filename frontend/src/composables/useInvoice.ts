import { ref } from 'vue'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'

/** Fetches an order's invoice with the signed-in session, then shows or saves it. */
export function useInvoice() {
  const toast = useToast()
  const busy = ref(false)

  async function open(orderId: number, number: string, save = false): Promise<void> {
    // The tab is opened before waiting, or the browser would block it as a pop-up.
    const tab = save ? null : window.open('', '_blank')
    busy.value = true
    try {
      const { data } = await api.get<Blob>(`/api/v1/orders/${orderId}/invoice`, {
        responseType: 'blob',
      })
      const url = URL.createObjectURL(data)
      if (tab) {
        tab.location.href = url
      } else {
        const link = document.createElement('a')
        link.href = url
        link.download = `${number.replace(/^ORD/, 'INV')}.pdf`
        link.click()
      }
      setTimeout(() => URL.revokeObjectURL(url), 60_000)
    } catch {
      tab?.close()
      toast.error('The invoice could not be created. Please try again.')
    } finally {
      busy.value = false
    }
  }

  return { busy, open }
}
