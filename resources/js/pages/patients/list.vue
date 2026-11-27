<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'patients-list',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Patients"
      :info="menuInfo('patients-list')"
    />

    <ModulePlaceholder />
  </div>
</template>