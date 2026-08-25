<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-leavetype',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Leave Type Master"
      :info="menuInfo('masters-leavetype')"
      :breadcrumbs="['Masters', 'Leave Type Master']"
    />

    <ModulePlaceholder />
  </div>
</template>