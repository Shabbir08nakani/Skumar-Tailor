import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import DataTable from '../ui/DataTable.vue'

const columns = [{ key: 'name', label: 'Name', sortable: true }]

describe('DataTable', () => {
  it('shows rows and asks to sort', async () => {
    const wrapper = mount(DataTable, {
      props: { columns, rows: [{ id: 1, name: 'Ravi' }], loading: false, emptyText: 'None' },
    })
    await wrapper.get('th button').trigger('click')

    expect(wrapper.text()).toContain('Ravi')
    expect(wrapper.emitted('sort')).toEqual([['name']])
  })

  it('shows the empty state', () => {
    const wrapper = mount(DataTable, {
      props: { columns, rows: [], loading: false, emptyText: 'None' },
    })

    expect(wrapper.text()).toContain('None')
  })
})
