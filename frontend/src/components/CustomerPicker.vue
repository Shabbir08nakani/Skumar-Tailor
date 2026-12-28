<script setup lang="ts">
import SearchPicker from '@/components/SearchPicker.vue'
import type { Customer } from '@/types'

/** Finds one active customer by name, mobile or ID. */
defineProps<{ label: string; action: string; busy?: boolean }>()
defineEmits<{ select: [customer: Customer] }>()

const describe = (customer: Customer) =>
  `${customer.name} · ${customer.mobile_number} · ${customer.customer_id}`
</script>

<template>
  <SearchPicker
    url="/api/v1/customers"
    :label="label"
    :action="action"
    :busy="busy"
    :describe="describe"
    hint="Type a name, mobile number or customer ID"
    empty-text="No active customer matches."
    @select="$emit('select', $event)"
  />
</template>
