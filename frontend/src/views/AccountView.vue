<script setup lang="ts">
import AccessSummary from '@/components/account/AccessSummary.vue'
import ProfileForm from '@/components/account/ProfileForm.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import FormField from '@/components/ui/FormField.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import { useForm } from '@/composables/useForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const toast = useToast()
const { values, errors, message, submitting, reset, submit } = useForm(() => ({
  current_password: '',
  password: '',
  password_confirmation: '',
}))
const fields = [
  { key: 'current_password', label: 'Current password', autocomplete: 'current-password' },
  { key: 'password', label: 'New password', autocomplete: 'new-password' },
  { key: 'password_confirmation', label: 'Type it again', autocomplete: 'new-password' },
] as const

async function save(): Promise<void> {
  await submit(async () => {
    await api.post('/api/v1/auth/password', values)
    reset()
    toast.success('Password changed. Other devices have been signed out.')
  })
}
</script>

<template>
  <PageHeader title="My account" :subtitle="auth.admin?.email" />

  <div class="grid items-start gap-6 lg:grid-cols-2">
    <ProfileForm />
    <form class="card space-y-4" @submit.prevent="save">
      <h3 class="font-semibold">Change password</h3>
      <FormField
        v-for="field in fields"
        :key="field.key"
        :label="field.label"
        :error="errors[field.key]"
        :hint="
          field.key === 'password'
            ? '12+ characters with upper and lower case, a number and a symbol'
            : undefined
        "
      >
        <template #default="{ id }">
          <input
            :id="id"
            v-model="values[field.key]"
            type="password"
            class="input"
            :autocomplete="field.autocomplete"
            required
          />
        </template>
      </FormField>
      <ErrorMessage :message="message" />
      <button type="submit" class="btn-primary" :disabled="submitting">Change password</button>
    </form>
    <AccessSummary v-if="auth.admin" :admin="auth.admin" />
  </div>
</template>
