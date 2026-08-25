<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-educationtype',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Education Type Master"
      :info="menuInfo('masters-educationtype')"
      :breadcrumbs="['Masters', 'Education Type Master']"
    />

    <ModulePlaceholder />
  </div>
</template>