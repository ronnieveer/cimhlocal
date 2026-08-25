<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-location',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Location Master"
      :info="menuInfo('masters-location')"
      :breadcrumbs="['Masters', 'Location Master']"
    />

    <ModulePlaceholder />
  </div>
</template>