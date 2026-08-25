<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-grade',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Grade Master"
      :info="menuInfo('masters-grade')"
      :breadcrumbs="['Masters', 'Grade Master']"
    />

    <ModulePlaceholder />
  </div>
</template>