<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'hr-employees',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Employees"
      :info="menuInfo('hr-employees')"
      :breadcrumbs="['HR & Payroll', 'Employees']"
    />

    <ModulePlaceholder />
  </div>
</template>