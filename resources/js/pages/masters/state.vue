<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-state',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="State Master"
      :info="menuInfo('masters-state')"
      :breadcrumbs="['Masters', 'State Master']"
    />

    <ModulePlaceholder />
  </div>
</template>