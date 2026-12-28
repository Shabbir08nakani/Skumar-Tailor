<script setup lang="ts">
import SearchPicker from '@/components/SearchPicker.vue'
import type { Group } from '@/types'

/** Finds one active group by name or code. */
defineProps<{ label: string; busy?: boolean }>()
defineEmits<{ select: [group: Group] }>()

const describe = (group: Group) => `${group.name} · ${group.code}`
</script>

<template>
  <SearchPicker
    url="/api/v1/groups"
    :label="label"
    action="Add"
    :busy="busy"
    :describe="describe"
    hint="Type a group name or code"
    empty-text="No active group matches."
    @select="$emit('select', $event)"
  />
</template>
