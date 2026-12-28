import { flushPromises, mount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import CustomerFormView from '@/views/customers/CustomerFormView.vue'
import { api } from '@/services/api'

vi.mock('@/services/api', () => ({
  api: { get: vi.fn<() => unknown>(), post: vi.fn<() => unknown>(), patch: vi.fn<() => unknown>() },
}))

async function form() {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/:any(.*)', name: 'customer-create', component: { template: '<div />' } }],
  })
  await router.push('/customers/new')
  const wrapper = mount(CustomerFormView, { global: { plugins: [router, createPinia()] } })
  const mobile = wrapper.get('input[type="tel"]')
  const save = wrapper.get('button[type="submit"]')

  return { wrapper, mobile, save }
}

describe('customer form', () => {
  beforeEach(() => vi.mocked(api.get).mockReset())

  it('names the owner of a taken number and blocks saving', async () => {
    vi.mocked(api.get).mockResolvedValue({
      data: { data: { id: 7, name: 'Asha', is_active: true } },
    })
    const { wrapper, mobile, save } = await form()

    await mobile.setValue('9812345601')
    await flushPromises()

    expect(wrapper.text()).toContain('Asha already uses this number')
    expect(save.attributes('disabled')).toBeDefined()
  })

  it('does not check until the number is complete', async () => {
    const { mobile, save } = await form()

    await mobile.setValue('98123')

    expect(api.get).not.toHaveBeenCalled()
    expect(save.attributes('disabled')).toBeUndefined()
  })
})
