export interface Admin {
  id: number
  name: string
  email: string
  phone: string | null
  last_login_at: string | null
  created_at: string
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
  suggestions: string[] | null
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
  title: string | null
  id: number
  measured_on: string
  notes: string | null
  is_used: boolean
  customer?: Pick<Customer, 'id' | 'customer_id' | 'name' | 'is_active'>
  values?: Record<string, string>
  history?: MeasurementVersion[]
}

export type OrderStatus =
  'received' | 'cutting' | 'stitching' | 'completed' | 'delivered' | 'cancelled'

export interface UsedCloth {
  id: number
  inventory_item_id: number
  item_code: string
  name: string
  unit: string
  quantity: string | null
}

export interface OrderItem {
  cloths: UsedCloth[]
  id: number
  garment: string
  quantity: number
  unit_price: string
  measurement_record_id: number | null
  measured_on: string | null
  measurements: { field_code: string; label: string; unit: string | null; value: string }[]
}

export interface Payment {
  id: number
  type: 'advance' | 'partial' | 'final' | 'refund'
  amount: string
  paid_on: string
  method: 'cash' | 'upi' | 'card' | 'other'
  note: string | null
  recorded_by: string | null
  voided_at: string | null
  void_reason: string | null
}

export interface Order {
  stages?: { status: OrderStatus; at: string; by: string | null }[]
  id: number
  order_number: string
  order_date: string
  expected_delivery_date: string | null
  status: OrderStatus
  total_amount: string
  paid_amount: string
  balance: string
  payment_status: 'unpaid' | 'partially_paid' | 'paid'
  notes: string | null
  delivered_at: string | null
  cancelled_by_party: 'client' | 'shop' | null
  cancel_reason: string | null
  customer?: Pick<Customer, 'id' | 'customer_id' | 'name' | 'mobile_number'>
  group?: Pick<Group, 'id' | 'name' | 'code'> | null
  quantity?: number
  items?: OrderItem[]
  payments?: Payment[]
}

export interface InventoryItem {
  id: number
  item_code: string
  name: string
  category?: { id: number; name: string }
  unit: 'metre' | 'piece' | 'box' | 'roll'
  available_quantity: string
  minimum_stock: string
  is_low: boolean
  description: string | null
  is_active: boolean
}

export interface InventoryMovement {
  id: number
  type: 'in' | 'out' | 'adjust_in' | 'adjust_out'
  quantity: string
  balance_after: string
  moved_on: string
  reason: string | null
  reference: string | null
  corrects_movement_id: number | null
  recorded_by: string | null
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
