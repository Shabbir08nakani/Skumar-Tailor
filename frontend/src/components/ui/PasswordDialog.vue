<script setup lang="ts">
import { nextTick, useTemplateRef, watch } from 'vue'
import FormField from '@/components/ui/FormField.vue'
import { useForm } from '@/composables/useForm'
import { usePasswordPrompt } from '@/composables/usePasswordPrompt'
import { api } from '@/services/api'

const { pending, answer } = usePasswordPrompt()
const dialog = useTemplateRef<HTMLDialogElement>('dialog')
const { values, errors, message, submitting, reset, submit } = useForm(() => ({ password: '' }))

watch(pending, async (value) => {
  reset()
  await nextTick()
  if (value) dialog.value?.showModal()
})

async function confirm(): Promise<void> {
  await submit(async () => {
    await api.post('/api/v1/auth/confirm-password', values)
    answer(true)
  })
}
</script>

<template>
  <dialog
    v-if="pending"
    ref="dialog"
    class="m-auto w-full max-w-sm rounded-panel bg-surface p-6 text-ink shadow-xl backdrop:bg-ink/40"
    aria-labelledby="password-title"
    @cancel.prevent="answer(false)"
  >
    <form class="space-y-4" @submit.prevent="confirm">
      <h3 id="password-title" class="text-lg font-semibold">Confirm it is you</h3>
      <p class="text-sm text-muted">Enter your password to make this change.</p>
      <FormField label="Your password" :error="errors.password">
        <template #default="{ id }">
          <input
            :id="id"
            v-model="values.password"
            type="password"
            class="input"
            autocomplete="current-password"
            required
          />
        </template>
      </FormField>
      <p v-if="message && !errors.password" class="text-sm text-danger" role="alert">
        {{ message }}
      </p>
      <div class="flex justify-end gap-2">
        <button type="button" class="btn-secondary" @click="answer(false)">Cancel</button>
        <button type="submit" class="btn-primary" :disabled="submitting">Confirm</button>
      </div>
    </form>
  </dialog>
</template>
