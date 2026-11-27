<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'appointments',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Appointments"
      :info="menuInfo('appointments')"
    />

    <ModulePlaceholder />
  </div>
</template>