<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'reports',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Reports"
      :info="menuInfo('reports')"
      :breadcrumbs="['Reports', 'Reports']"
    />

    <ModulePlaceholder />
  </div>
</template>