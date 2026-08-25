<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'pharmacy',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Pharmacy"
      :info="menuInfo('pharmacy')"
      :breadcrumbs="['Clinical', 'Pharmacy']"
    />

    <ModulePlaceholder />
  </div>
</template>