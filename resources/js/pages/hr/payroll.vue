<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'hr-payroll',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Payroll"
      :info="menuInfo('hr-payroll')"
    />

    <ModulePlaceholder />
  </div>
</template>