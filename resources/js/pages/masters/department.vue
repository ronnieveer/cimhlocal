<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-department',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Department Master"
      :info="menuInfo('masters-department')"
      :breadcrumbs="['Masters', 'Department Master']"
    />

    <ModulePlaceholder />
  </div>
</template>