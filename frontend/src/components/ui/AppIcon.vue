<script lang="ts">
// Simple line icons on a 24 x 24 grid.
const ICONS = {
  dashboard: 'M4 4h7v7H4z M13 4h7v4h-7z M13 10h7v10h-7z M4 13h7v7H4z',
  customers: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6',
  groups:
    'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z M2.5 20c0-3 3-5.5 6.5-5.5s6.5 2.5 6.5 5.5 M16 4.5a3.3 3.3 0 0 1 0 6.4 M18 14.8c2 .8 3.5 2.7 3.5 5.2',
  orders: 'M6 3h9l4 4v14H6z M15 3v4h4 M9 12h7 M9 16h7',
  measurements: 'M3 8h18v8H3z M7 8v3 M11 8v4 M15 8v3 M19 8v4',
  inventory: 'M4 8l8-4 8 4v8l-8 4-8-4z M4 8l8 4 8-4 M12 12v8',
  admins: 'M12 3l8 3v6c0 4.5-3.3 7.8-8 9-4.700-1.200-8-4.500-8-9V6z M9 12l2 2 4-4',
  settings: 'M4 7h9 M17 7h3 M15 5v4 M4 17h3 M11 17h9 M9 15v4',
  logout: 'M14 4h5v16h-5 M10 8l-4 4 4 4 M6 12h10',
  menu: 'M4 7h16 M4 12h16 M4 17h16',
  plus: 'M12 5v14 M5 12h14',
}

export type IconName = keyof typeof ICONS
</script>

<script setup lang="ts">
defineProps<{ name: IconName }>()
</script>

<template>
  <svg
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.7"
    stroke-linecap="round"
    stroke-linejoin="round"
    class="size-5 shrink-0"
    aria-hidden="true"
  >
    <path :d="ICONS[name]" />
  </svg>
</template>
