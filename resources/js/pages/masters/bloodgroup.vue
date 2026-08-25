<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-bloodgroup',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Blood Group Master"
      :info="menuInfo('masters-bloodgroup')"
      :breadcrumbs="['Masters', 'Blood Group Master']"
    />

    <ModulePlaceholder />
  </div>
</template>