<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-country',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Country Master"
      :info="menuInfo('masters-country')"
      :breadcrumbs="['Masters', 'Country Master']"
    />

    <ModulePlaceholder />
  </div>
</template>