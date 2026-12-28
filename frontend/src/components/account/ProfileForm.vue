<script setup lang="ts">
import { computed } from 'vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import FormField from '@/components/ui/FormField.vue'
import { useForm } from '@/composables/useForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import type { Admin } from '@/types'

const auth = useAuthStore()
const toast = useToast()
const current = () => ({
  name: auth.admin?.name ?? '',
  email: auth.admin?.email ?? '',
  phone: auth.admin?.phone ?? '',
  current_password: '',
})
const { values, errors, message, submitting, reset, submit } = useForm(current)
const emailChanges = computed(() => values.email !== auth.admin?.email)

async function save(): Promise<void> {
  await submit(async () => {
    const { data } = await api.patch<{ data: Admin }>('/api/v1/auth/profile', values)
    auth.admin = data.data
    reset()
    toast.success('Profile saved.')
  })
}
</script>

<template>
  <form class="card space-y-4" @submit.prevent="save">
    <h3 class="font-semibold">Profile</h3>
    <FormField label="Name" :error="errors.name">
      <template #default="{ id }">
        <input :id="id" v-model="values.name" class="input" maxlength="255" required />
      </template>
    </FormField>
    <FormField label="Email" :error="errors.email" hint="You sign in with this">
      <template #default="{ id }">
        <input :id="id" v-model="values.email" type="email" class="input" required />
      </template>
    </FormField>
    <FormField label="Phone (optional)" :error="errors.phone">
      <template #default="{ id }">
        <input :id="id" v-model="values.phone" type="tel" class="input" maxlength="20" />
      </template>
    </FormField>
    <FormField
      v-if="emailChanges"
      label="Password, to change the email"
      :error="errors.current_password"
    >
      <template #default="{ id }">
        <input
          :id="id"
          v-model="values.current_password"
          type="password"
          class="input"
          autocomplete="current-password"
          required
        />
      </template>
    </FormField>
    <ErrorMessage :message="message" />
    <button type="submit" class="btn-primary" :disabled="submitting">Save profile</button>
  </form>
</template>
