<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'laboratory',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Laboratory"
      :info="menuInfo('laboratory')"
      :breadcrumbs="['Clinical', 'Laboratory']"
    />

    <ModulePlaceholder />
  </div>
</template>