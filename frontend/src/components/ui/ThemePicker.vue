<script setup lang="ts">
import { THEMES, useTheme } from '@/composables/useTheme'

const { theme, setTheme } = useTheme()
</script>

<template>
  <div class="flex items-center gap-2" role="group" aria-label="Colour theme">
    <button
      v-for="item in THEMES"
      :key="item.id"
      type="button"
      class="size-5 cursor-pointer rounded-full border border-current/40 outline-offset-2 focus-visible:outline-2 focus-visible:outline-gold"
      :class="theme === item.id ? 'ring-2 ring-gold' : ''"
      :style="{ background: item.swatch }"
      :aria-pressed="theme === item.id"
      :aria-label="`${item.label} theme`"
      :title="item.label"
      @click="setTheme(item.id)"
    />
  </div>
</template>
