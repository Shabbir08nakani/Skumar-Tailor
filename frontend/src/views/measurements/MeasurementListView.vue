<script setup lang="ts">
import MeasurementTable from '@/components/measurements/MeasurementTable.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
</script>

<template>
  <PageHeader title="Measurements" subtitle="Open a customer's profile to add a new one." />
  <MeasurementTable url="/api/v1/measurements" show-customer searchable />
</template>
