<script setup>
import { menuInfo } from '@/utils/menuInfo'

definePage({
  meta: {
    action: 'read',
    subject: 'masters-doctype',
  },
})
</script>

<template>
  <div>
    <PageTitle
      title="Document Type Master"
      :info="menuInfo('masters-doctype')"
      :breadcrumbs="['Masters', 'Document Type Master']"
    />

    <ModulePlaceholder />
  </div>
</template>