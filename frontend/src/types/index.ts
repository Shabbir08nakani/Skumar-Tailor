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
  created_at: string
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
