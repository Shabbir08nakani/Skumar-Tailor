<script setup lang="ts">
import { LOGO_NAME, LOGO_S, LOGO_TAILORS, LOGO_WIDTH } from './logoPaths'

// `inverted` is for the logo on a brand-coloured background.
defineProps<{ inverted?: boolean; markOnly?: boolean }>()
</script>

<template>
  <svg
    :viewBox="`0 0 ${markOnly ? 64 : LOGO_WIDTH} 64`"
    role="img"
    aria-label="Skumar Tailors"
    :style="{
      '--logo-bg': inverted ? 'var(--color-on-brand)' : 'var(--color-brand)',
      '--logo-fg': inverted ? 'var(--color-brand)' : 'var(--color-on-brand)',
    }"
  >
    <rect width="64" height="64" rx="15" fill="var(--logo-bg)" />
    <circle
      cx="32"
      cy="32"
      r="24"
      fill="none"
      stroke="var(--color-gold)"
      stroke-width="1.5"
      stroke-dasharray="3.6 3.2"
      stroke-linecap="round"
    />
    <path :d="LOGO_S" fill="var(--logo-fg)" />
    <path
      d="M42.5 21.5 54 10"
      stroke="var(--color-gold)"
      stroke-width="2.6"
      stroke-linecap="round"
    />
    <circle cx="51.6" cy="12.4" r="0.9" fill="var(--logo-bg)" />
    <template v-if="!markOnly">
      <path :d="LOGO_NAME" :fill="inverted ? 'var(--color-on-brand)' : 'var(--color-ink)'" />
      <path :d="LOGO_TAILORS" fill="var(--color-gold)" />
    </template>
  </svg>
</template>
