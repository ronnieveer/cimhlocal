<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'hr-attendance',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Attendance"
      :info="menuInfo('hr-attendance')"
      :breadcrumbs="['HR & Payroll', 'Attendance']"
    />

    <ModulePlaceholder />
  </div>
</template>