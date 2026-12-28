export interface Admin {
  id: number
  name: string
  email: string
  is_active: boolean
  roles: string[]
  permissions: string[]
}

export interface Role {
  id: number
  name: string
  permissions: string[]
  is_editable: boolean
  is_renamable: boolean
}

export interface Customer {
  id: number
  customer_id: string
  name: string
  mobile_number: string
  alternate_mobile_number: string | null
  address: string
  notes: string | null
  is_active: boolean
  groups?: Pick<Group, 'id' | 'name' | 'code'>[]
  created_at: string
}

export interface Group {
  id: number
  group_id: string
  name: string
  code: string
  description: string | null
  contact_person: string | null
  contact_number: string | null
  address: string | null
  is_active: boolean
  customers_count: number
  created_at: string
}

export interface MeasurementField {
  id: number
  category: string
  code: string
  label: string
  data_type: 'decimal' | 'integer' | 'text'
  unit: string | null
  is_required: boolean
  is_active: boolean
  sort_order: number
}

export interface MeasurementVersion {
  id: number
  changed_at: string
  changed_by: string | null
  measured_on: string
  notes: string | null
  values: {
    field_id: number
    category: string
    label: string
    unit: string | null
    value: string
  }[]
}

export interface Measurement {
  id: number
  measured_on: string
  notes: string | null
  is_used: boolean
  customer?: Pick<Customer, 'id' | 'customer_id' | 'name' | 'is_active'>
  values?: Record<string, string>
  history?: MeasurementVersion[]
}

export interface Paginated<T> {
  data: T[]
  meta: { current_page: number; last_page: number; total: number }
}

export interface Column {
  key: string
  label: string
  sortable?: boolean
}
