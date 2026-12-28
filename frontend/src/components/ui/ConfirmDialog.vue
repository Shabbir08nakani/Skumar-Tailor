<script setup lang="ts">
import { nextTick, useTemplateRef, watch } from 'vue'
import { useConfirm } from '@/composables/useConfirm'

const { pending, answer } = useConfirm()
const dialog = useTemplateRef<HTMLDialogElement>('dialog')

// The native dialog handles focus trapping and the Escape key.
watch(pending, async (value) => {
  await nextTick()
  if (value) dialog.value?.showModal()
})
</script>

<template>
  <dialog
    v-if="pending"
    ref="dialog"
    class="m-auto w-full max-w-md rounded-panel bg-surface p-6 text-ink shadow-xl backdrop:bg-ink/40"
    aria-labelledby="confirm-title"
    @cancel.prevent="answer(false)"
  >
    <h3 id="confirm-title" class="text-lg font-semibold text-ink">{{ pending.title }}</h3>
    <p class="mt-2 text-sm text-muted">{{ pending.message }}</p>
    <div class="mt-6 flex justify-end gap-2">
      <button type="button" class="btn-secondary" @click="answer(false)">Cancel</button>
      <button
        type="button"
        :class="pending.danger ? 'btn-danger' : 'btn-primary'"
        @click="answer(true)"
      >
        {{ pending.confirmLabel }}
      </button>
    </div>
  </dialog>
</template>
