<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-designation',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Designation Master"
      :info="menuInfo('masters-designation')"
      :breadcrumbs="['Masters', 'Designation Master']"
    />

    <ModulePlaceholder />
  </div>
</template>