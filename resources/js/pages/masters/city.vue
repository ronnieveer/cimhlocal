<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-city',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="City Master"
      :info="menuInfo('masters-city')"
      :breadcrumbs="['Masters', 'City Master']"
    />

    <ModulePlaceholder />
  </div>
</template>